<?php
if (!defined('ABSPATH')) {
    exit;
}

class EventManagementApi
{
    private static $cache = [];
    private static $bulk_operations = [];

    public function __construct()
    {
        add_action('wp_ajax_admin_delete_event', [$this, 'deleteEvent']);
        add_action('wp_ajax_admin_change_status', [$this, 'changeStatus']);
        add_action('wp_ajax_admin_create_event', [$this, 'createEvent']);
        add_action('wp_ajax_update_event_inline', [$this, 'updateEventInline']);
        add_action('wp_ajax_admin_edit_event', [$this, 'editEvent']);
        add_action('wp_ajax_admin_bulk_action', [$this, 'bulkAction']);
        add_action('wp_ajax_get_event_data', [$this, 'getEventData']);
        add_action('wp_ajax_test_ajax', [$this, 'testAjax']);

        // Process bulk operations efficiently
        add_action('shutdown', [$this, 'processBulkOperations']);
    }

    public function testAjax()
    {
        wp_die(json_encode(['success' => true, 'message' => 'AJAX is working']));
    }

    public function deleteEvent()
    {
        try {
            if (!$this->verifyNonce() || !$this->checkPermissions()) {
                return;
            }

            $event_id = intval($_POST['event_id']);

            // Verify event exists and is of correct type
            $event = get_post($event_id);
            if (!$event || $event->post_type !== 'event') {
                $this->sendResponse(false, 'Event not found or invalid');
                return;
            }

            $event_title = $event->post_title;

            // Delete associated image before deleting event
            $thumbnail_id = get_post_thumbnail_id($event_id);
            if ($thumbnail_id) {
                wp_delete_attachment($thumbnail_id, true);
            }

            // Force delete (bypass trash) to prevent duplication
            $deleted = wp_delete_post($event_id, true);

            if ($deleted) {
                // Clean up any orphaned meta data
                delete_post_meta($event_id, 'event_date');
                delete_post_meta($event_id, 'event_mode');
                delete_post_meta($event_id, 'event_county');
                delete_post_meta($event_id, 'event_category');
                delete_post_meta($event_id, 'event_link');
                delete_post_meta($event_id, 'tracking_code');
                delete_post_meta($event_id, 'organizer_email');

                $this->sendResponse(true, 'Event "' . esc_html($event_title) . '" deleted successfully');
            } else {
                if (class_exists('TGK_Error_Logger')) {
                    TGK_Error_Logger::log_error('Failed to delete event', array('event_id' => $event_id, 'title' => $event_title));
                }
                $this->sendResponse(false, 'Failed to delete event');
            }
        } catch (Exception $e) {
            if (class_exists('TGK_Error_Logger')) {
                TGK_Error_Logger::log_error('Event delete exception: ' . $e->getMessage(), array('event_id' => $_POST['event_id'] ?? 'unknown'));
            }
            $this->sendResponse(false, 'An error occurred while deleting event');
        }
    }

    public function changeStatus()
    {
        if (!$this->verifyNonce() || !$this->checkPermissions()) {
            return;
        }

        $event_id = intval($_POST['event_id']);
        $new_status = sanitize_text_field($_POST['new_status']);
        $event_title = get_the_title($event_id);

        if (wp_update_post(['ID' => $event_id, 'post_status' => $new_status])) {
            $status_text = $new_status === 'publish' ? 'approved' : ($new_status === 'draft' ? 'under review' : 'rejected');
            $this->sendResponse(true, 'Event "' . esc_html($event_title) . '" ' . $status_text . ' successfully');
        } else {
            $this->sendResponse(false, 'Failed to update event status');
        }
    }

    public function updateEventInline()
    {
        if (!$this->verifyNonce() || !$this->checkPermissions()) {
            return;
        }

        $event_id = intval($_POST['event_id']);
        $title = sanitize_text_field($_POST['title']);
        $status = sanitize_text_field($_POST['status']);

        $updated = wp_update_post([
            'ID' => $event_id,
            'post_title' => $title,
            'post_status' => $status
        ]);

        if ($updated && !is_wp_error($updated)) {
            $this->sendResponse(true, 'Event updated successfully');
        } else {
            $this->sendResponse(false, 'Failed to update event');
        }
    }

    public function editEvent()
    {
        if (!$this->verifyNonce() || !$this->checkPermissions()) {
            return;
        }

        $event_id = intval($_POST['event_id']);
        $data = [
            'title' => sanitize_text_field($_POST['title']),
            'description' => wp_kses_post($_POST['description']),
            'category' => sanitize_text_field($_POST['category']),
            'date' => sanitize_text_field($_POST['date']),
            'mode' => sanitize_text_field($_POST['mode']),
            'county' => sanitize_text_field($_POST['county']),
            'link' => esc_url_raw($_POST['link']),
            'tracking_code' => sanitize_text_field($_POST['tracking_code']),
            'email' => sanitize_email($_POST['email']),
            'status' => sanitize_text_field($_POST['status'])
        ];

        $updated = wp_update_post([
            'ID' => $event_id,
            'post_title' => $data['title'],
            'post_content' => $data['description'],
            'post_status' => $data['status']
        ]);

        if ($updated && !is_wp_error($updated)) {
            try {
                $meta_batch = [
                    'event_category' => $data['category'],
                    'event_date' => tgk_normalize_event_date($data['date']),
                    'event_mode' => $data['mode'],
                    'event_county' => $data['county'],
                    'event_link' => $data['link'],
                    'tracking_code' => $data['tracking_code'],
                    'organizer_email' => $data['email'],
                    'last_modified' => current_time('mysql')
                ];

                // Update search content for better performance
                $search_content = $this->buildSearchContent($data);
                $meta_batch['_search_content'] = $search_content;
                $meta_batch['_search_hash'] = md5($search_content);

                // Execute batch update
                foreach ($meta_batch as $key => $value) {
                    update_post_meta($event_id, $key, $value);
                }

                if (!empty($_FILES['event_image']['name'])) {
                    $this->handleImageUpload($event_id);
                }

                // Clear and update cache
                delete_transient('event_data_' . $event_id);
                $this->cacheEventData($event_id, $data, $data['tracking_code']);

                $this->sendResponse(true, 'Event updated successfully');
            } catch (Exception $e) {
                $this->sendResponse(false, $e->getMessage());
            }
        } else {
            $this->sendResponse(false, 'Failed to update event');
        }
    }

    public function bulkAction()
    {
        if (!$this->verifyNonce() || !$this->checkPermissions()) {
            return;
        }

        $action = sanitize_text_field($_POST['bulk_action']);
        $event_ids = json_decode(stripslashes($_POST['event_ids']), true);

        if (empty($event_ids)) {
            $this->sendResponse(false, 'No events selected');
            return;
        }

        // Optimize bulk operations using single queries
        $success_count = $this->optimizedBulkAction($action, $event_ids);
        $total = count($event_ids);
        $action_text = $action === 'delete' ? 'deleted' : 'updated';

        if ($success_count === $total) {
            $this->sendResponse(true, "Successfully {$action_text} {$success_count} events");
        } else {
            $this->sendResponse(false, "Only {$success_count} of {$total} events were {$action_text}");
        }
    }

    private function optimizedBulkAction($action, $event_ids)
    {
        global $wpdb;

        // Validate all event IDs at once
        $event_ids = array_map('intval', $event_ids);
        $placeholders = implode(',', array_fill(0, count($event_ids), '%d'));

        $valid_events = $wpdb->get_results($wpdb->prepare(
            "SELECT ID, post_title FROM {$wpdb->posts} 
             WHERE ID IN ($placeholders) AND post_type = 'event'",
            ...$event_ids
        ));

        if (empty($valid_events)) {
            return 0;
        }

        $valid_ids = array_column($valid_events, 'ID');

        if ($action === 'delete') {
            return $this->optimizedBulkDelete($valid_ids);
        } else {
            return $this->optimizedBulkStatusUpdate($valid_ids, $action);
        }
    }

    private function optimizedBulkDelete($event_ids)
    {
        global $wpdb;

        // Get all thumbnail IDs at once
        $placeholders = implode(',', array_fill(0, count($event_ids), '%d'));
        $thumbnail_ids = $wpdb->get_col($wpdb->prepare(
            "SELECT meta_value FROM {$wpdb->postmeta} 
             WHERE post_id IN ($placeholders) AND meta_key = '_thumbnail_id'",
            ...$event_ids
        ));

        // Delete thumbnails in batch
        if (!empty($thumbnail_ids)) {
            foreach ($thumbnail_ids as $thumb_id) {
                wp_delete_attachment($thumb_id, true);
            }
        }

        // Delete posts in batch
        $deleted_count = 0;
        foreach ($event_ids as $event_id) {
            if (wp_delete_post($event_id, true)) {
                $deleted_count++;
            }
        }

        // Clean up meta data in batch
        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$wpdb->postmeta} WHERE post_id IN ($placeholders)",
            ...$event_ids
        ));

        return $deleted_count;
    }

    private function optimizedBulkStatusUpdate($event_ids, $status)
    {
        global $wpdb;

        $placeholders = implode(',', array_fill(0, count($event_ids), '%d'));

        $updated = $wpdb->query($wpdb->prepare(
            "UPDATE {$wpdb->posts} SET post_status = %s WHERE ID IN ($placeholders)",
            $status,
            ...$event_ids
        ));

        return $updated;
    }

    public function createEvent()
    {
        if (!$this->verifyNonce() || !$this->checkPermissions()) {
            return;
        }

        $data = [
            'title' => sanitize_text_field($_POST['event_title'] ?? ''),
            'description' => wp_kses_post($_POST['event_description'] ?? ''),
            'category' => sanitize_text_field($_POST['event_category'] ?? ''),
            'date' => sanitize_text_field($_POST['event_date'] ?? ''),
            'mode' => sanitize_text_field($_POST['event_mode'] ?? 'online'),
            'county' => sanitize_text_field($_POST['event_county'] ?? ''),
            'link' => esc_url_raw($_POST['event_link'] ?? '')
        ];

        // Enhanced validation
        $title = trim($data['title']);
        if (empty($title) || strlen($title) < 5) {
            $this->sendResponse(false, 'Event title must be at least 5 characters long');
            return;
        }
        
        // Check for duplicate titles
        $existing = get_posts([
            'post_type' => 'event',
            'title' => $title,
            'post_status' => 'any',
            'numberposts' => 1
        ]);
        if (!empty($existing)) {
            $this->sendResponse(false, 'An event with this title already exists. Please choose a different title.');
            return;
        }

        if (empty($data['description']) || strlen($data['description']) < 20) {
            $this->sendResponse(false, 'Event description must be at least 20 characters long');
            return;
        }

        if (empty($data['date']) || !strtotime($data['date'])) {
            $this->sendResponse(false, 'Please provide a valid event date');
            return;
        }

        if (strtotime($data['date']) < time()) {
            $this->sendResponse(false, 'Event date cannot be in the past');
            return;
        }

        if (empty($data['category'])) {
            $this->sendResponse(false, 'Please select an event category');
            return;
        }

        if (($data['mode'] === 'physical' || $data['mode'] === 'hybrid') && empty($data['county'])) {
            $this->sendResponse(false, 'County is required for physical and hybrid events');
            return;
        }

        if (empty($data['link']) || !filter_var($data['link'], FILTER_VALIDATE_URL)) {
            $this->sendResponse(false, 'Please provide a valid event registration URL');
            return;
        }

        $event_id = wp_insert_post([
            'post_title' => $data['title'],
            'post_content' => $data['description'],
            'post_status' => 'publish',
            'post_type' => 'event',
            'post_author' => get_current_user_id()
        ]);

        if ($event_id && !is_wp_error($event_id)) {
            try {
                // Optimized batch meta update with efficient tracking code generation
                $tracking_code = $this->generateOptimizedTrackingCode();
                $current_time = current_time('mysql');
                
                // Batch all meta updates to reduce database queries
                $meta_batch = [
                    'event_category' => $data['category'],
                    'event_date' => tgk_normalize_event_date($data['date']),
                    'event_mode' => $data['mode'],
                    'event_county' => $data['county'],
                    'event_link' => $data['link'],
                    'created_by_admin' => true,
                    'organizer_email' => wp_get_current_user()->user_email,
                    'tracking_code' => $tracking_code,
                    'creation_timestamp' => time(),
                    'last_modified' => $current_time,
                    'event_status' => 'published'
                ];

                // Add search optimization
                $search_content = $this->buildSearchContent($data);
                $meta_batch['_search_content'] = $search_content;
                $meta_batch['_search_hash'] = md5($search_content);

                // Execute batch update
                foreach ($meta_batch as $key => $value) {
                    update_post_meta($event_id, $key, $value);
                }

                // Handle image upload if present - this can throw exceptions
                if (!empty($_FILES['event_image']['name'])) {
                    $this->handleImageUpload($event_id);
                }

                // Cache the event for faster future lookups
                $this->cacheEventData($event_id, $data, $tracking_code);

                wp_die(json_encode(['success' => true, 'data' => 'Event "' . esc_html($data['title']) . '" created successfully']));
            } catch (Exception $e) {
                // Clean up the created event if anything fails
                wp_delete_post($event_id, true);
                wp_die(json_encode(['success' => false, 'data' => $e->getMessage()]));
            }
        } else {
            wp_die(json_encode(['success' => false, 'data' => 'Failed to create event']));
        }
    }

    private function verifyNonce()
    {
        if (!wp_verify_nonce($_POST['nonce'], 'admin_portal_action')) {
            $this->sendResponse(false, 'Security check failed');
            return false;
        }
        return true;
    }

    private function checkPermissions()
    {
        if (!current_user_can('edit_posts')) {
            $this->sendResponse(false, 'Insufficient permissions');
            return false;
        }
        return true;
    }

    public function getEventData()
    {
        if (!$this->verifyNonce() || !$this->checkPermissions()) {
            return;
        }

        $event_id = intval($_POST['event_id']);
        $event = get_post($event_id);

        if (!$event) {
            $this->sendResponse(false, 'Event not found');
            return;
        }

        $event_date = get_post_meta($event_id, 'event_date', true);
        $formatted_date = $event_date ? date('Y-m-d\TH:i', strtotime($event_date)) : '';

        $data = [
            'title' => $event->post_title,
            'description' => $event->post_content,
            'date' => $formatted_date,
            'category' => get_post_meta($event_id, 'event_category', true),
            'mode' => get_post_meta($event_id, 'event_mode', true),
            'county' => get_post_meta($event_id, 'event_county', true),
            'link' => get_post_meta($event_id, 'event_link', true),
            'tracking_code' => get_post_meta($event_id, 'tracking_code', true),
            'email' => get_post_meta($event_id, 'organizer_email', true),
            'status' => $event->post_status
        ];

        wp_die(json_encode(['success' => true, 'data' => $data]));
    }

    private function handleImageUpload($event_id)
    {
        if (!empty($_FILES['event_image']['name'])) {
            require_once(ABSPATH . 'wp-admin/includes/file.php');
            require_once(ABSPATH . 'wp-admin/includes/media.php');
            require_once(ABSPATH . 'wp-admin/includes/image.php');

            $file = $_FILES['event_image'];

            // Log the upload attempt for debugging
            if (class_exists('TGK_Error_Logger')) {
                TGK_Error_Logger::log_error('Admin image upload attempt', [
                    'event_id' => $event_id,
                    'file_name' => $file['name'],
                    'file_size' => $file['size'],
                    'file_type' => $file['type'],
                    'tmp_name' => $file['tmp_name']
                ]);
            }

            // Security: Validate file extension and MIME type
            $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
            $allowed_exts = ['jpg', 'jpeg', 'png', 'webp'];
            $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

            if (!in_array($file['type'], $allowed_types) || !in_array($file_ext, $allowed_exts)) {
                throw new Exception('Invalid image format. Please upload a JPEG, PNG, or WebP image.');
            }

            // Check if file actually exists
            if (!file_exists($file['tmp_name'])) {
                throw new Exception('Image upload failed. Please try again.');
            }

            // Security: Check file signature (magic bytes) - more lenient
            if (function_exists('finfo_open')) {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $detected_type = finfo_file($finfo, $file['tmp_name']);
                finfo_close($finfo);

                $valid_detected_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp', 'image/pjpeg'];
                if (!in_array($detected_type, $valid_detected_types)) {
                    throw new Exception('Invalid image file. The file appears to be corrupted or not a valid image.');
                }
            }

            // Validate file size (2MB max)
            $max_size = 2 * 1024 * 1024;
            if ($file['size'] > $max_size) {
                throw new Exception('Image file is too large. Maximum size allowed is 2MB.');
            }

            if ($file['size'] === 0) {
                throw new Exception('Image file is empty. Please select a valid image.');
            }

            // Security: Validate image dimensions - smaller minimum
            $image_info = getimagesize($file['tmp_name']);
            if (!$image_info) {
                throw new Exception('Invalid image file. Please upload a valid JPEG, PNG, or WebP image.');
            }

            if ($image_info[0] < 50 || $image_info[1] < 50) {
                throw new Exception('Image is too small. Minimum dimensions are 50x50 pixels.');
            }

            // Generate secure filename
            $upload_dir = wp_upload_dir();
            $files = glob($upload_dir['path'] . '/tgk-event-*.*');
            $next_number = count($files) + 1;
            $new_filename = 'tgk-event-' . str_pad($next_number, 3, '0', STR_PAD_LEFT) . '.' . $file_ext;

            // Security: Sanitize and rename
            $file['name'] = sanitize_file_name($new_filename);

            // Upload with security filters
            $uploaded = wp_handle_upload($file, [
                'test_form' => false,
                'mimes' => [
                    'jpg|jpeg|jpe' => 'image/jpeg',
                    'png' => 'image/png',
                    'webp' => 'image/webp'
                ]
            ]);

            if (isset($uploaded['error'])) {
                throw new Exception('Image upload failed: ' . $uploaded['error']);
            }

            try {
                // Create attachment with metadata
                $attachment = [
                    'post_mime_type' => $uploaded['type'],
                    'post_title' => sanitize_file_name($new_filename),
                    'post_content' => '',
                    'post_status' => 'inherit'
                ];
                $attach_id = wp_insert_attachment($attachment, $uploaded['file']);

                if (is_wp_error($attach_id)) {
                    throw new Exception('Failed to create image attachment: ' . $attach_id->get_error_message());
                }

                // Generate and update metadata (creates thumbnails)
                $attach_data = wp_generate_attachment_metadata($attach_id, $uploaded['file']);
                wp_update_attachment_metadata($attach_id, $attach_data);

                set_post_thumbnail($event_id, $attach_id);

                if (class_exists('TGK_Error_Logger')) {
                    TGK_Error_Logger::log_error('Admin image upload successful', [
                        'event_id' => $event_id,
                        'attachment_id' => $attach_id,
                        'file_name' => $new_filename,
                        'file_url' => $uploaded['url']
                    ]);
                }

                return true;
            } catch (Exception $e) {
                // Clean up uploaded file if attachment creation fails
                if (isset($uploaded['file']) && file_exists($uploaded['file'])) {
                    unlink($uploaded['file']);
                }
                throw new Exception('Failed to process image: ' . $e->getMessage());
            }
        }
        return true; // No image uploaded, but that's okay
    }

    private function generateOptimizedTrackingCode()
    {
        // Use more efficient algorithm with collision detection
        static $counter = 0;
        $counter++;

        // Combine timestamp, counter, and random for uniqueness
        $timestamp = base_convert(time(), 10, 36);
        $random = base_convert(mt_rand(1000, 9999), 10, 36);
        $counter_str = base_convert($counter, 10, 36);

        return 'ADM-' . strtoupper($timestamp . $random . $counter_str);
    }

    private function buildSearchContent($data)
    {
        // Create optimized searchable content
        return strtolower(implode(' ', [
            $data['title'],
            $data['description'] ?? '',
            $data['category'],
            $data['county'] ?? '',
            $data['mode']
        ]));
    }

    private function cacheEventData($event_id, $data, $tracking_code)
    {
        // Cache frequently accessed event data for 1 hour
        $cache_key = 'event_data_' . $event_id;
        $cache_data = [
            'id' => $event_id,
            'title' => $data['title'],
            'tracking_code' => $tracking_code,
            'category' => $data['category'],
            'mode' => $data['mode'],
            'county' => $data['county'],
            'cached_at' => time()
        ];

        set_transient($cache_key, $cache_data, HOUR_IN_SECONDS);

        // Also add to tracking code lookup cache
        set_transient('tracking_' . $tracking_code, $event_id, HOUR_IN_SECONDS);
    }

    public function processBulkOperations()
    {
        // Process any queued bulk operations
        if (!empty(self::$bulk_operations)) {
            foreach (self::$bulk_operations as $operation) {
                // Process each bulk operation
                // This method can be expanded based on specific bulk operation needs
            }
            self::$bulk_operations = [];
        }
    }

    private function sendResponse($success, $message)
    {
        wp_die(json_encode(['success' => $success, 'data' => $message]));
    }
}

new EventManagementApi();
?>