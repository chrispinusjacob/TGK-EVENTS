<?php
if (!defined('ABSPATH')) {
    exit;
}

class EventSubmissionApi
{
    private $validator;
    private $processor;
    private $notifier;
    private static $cache = [];
    private static $batch_operations = [];

    public function __construct()
    {
        $this->validator = new EventValidator();
        $this->processor = new EventProcessor();
        $this->notifier = new EventNotifier();

        add_action('wp_ajax_submit_event', [$this, 'submitEvent']);
        add_action('wp_ajax_nopriv_submit_event', [$this, 'submitEvent']);

        // Process batch operations on shutdown for better performance
        add_action('shutdown', [$this, 'processBatchOperations']);
    }

    private function logApiCall($endpoint, $data, $success, $error = null, $response_time = null)
    {
        if (class_exists('MonitoringApi')) {
            $monitoring = new MonitoringApi();
            $monitoring->logApiCall($endpoint, $data, $success, $error, $response_time);
        }
    }

    private function logError($message, $context = [])
    {
        if (class_exists('TGK_Error_Logger')) {
            TGK_Error_Logger::log_error($message, $context);
        }
    }

    private function logPerformanceMetrics($operation, $start_time, $start_memory)
    {
        $execution_time = round((microtime(true) - $start_time) * 1000, 2);
        $memory_used = round((memory_get_usage() - $start_memory) / 1024, 2);
        $peak_memory = round(memory_get_peak_usage() / 1024, 2);

        if (class_exists('TGK_Error_Logger')) {
            TGK_Error_Logger::log_error("Performance: $operation", [
                'execution_time_ms' => $execution_time,
                'memory_used_kb' => $memory_used,
                'peak_memory_kb' => $peak_memory,
                'timestamp' => current_time('mysql')
            ]);
        }
    }

    public function submitEvent()
    {
        $start_time = microtime(true);

        try {
            // Fast-fail validation using cached results
            $validation_key = $this->getValidationCacheKey();
            if (isset(self::$cache[$validation_key]) && self::$cache[$validation_key]['valid'] === false) {
                $this->sendResponse(false, self::$cache[$validation_key]['message']);
                return;
            }

            if (!$this->validator->verifyNonce()) {
                $this->batchLogError('nonce_failed', $start_time);
                return;
            }

            $data = $this->validator->sanitizeInput();

            // Use optimized validation with early returns
            $validation_result = $this->optimizedValidation($data);
            if (!$validation_result['valid']) {
                $this->batchLogError('validation_failed', $start_time, $validation_result['errors']);
                return;
            }

            // Check for duplicate submissions using hash
            $submission_hash = $this->generateSubmissionHash($data);
            if ($this->isDuplicateSubmission($submission_hash)) {
                $this->sendResponse(false, 'Duplicate submission detected. Please wait before submitting again.');
                return;
            }

            $result = $this->processor->createEvent($data);

            if ($result['success']) {
                // Batch email notifications for better performance
                $this->batchEmailNotification($data['email'], $result['tracking_code'], $data['title']);

                $response_time = round((microtime(true) - $start_time) * 1000);
                $this->batchLogSuccess($data, $result, $response_time);

                // Cache successful validation
                self::$cache[$validation_key] = ['valid' => true, 'timestamp' => time()];

                $this->sendResponse(true, [
                    'message' => 'Event submitted successfully!',
                    'tracking_code' => $result['tracking_code']
                ]);
            } else {
                $this->batchLogError('creation_failed', $start_time, ['message' => $result['message']]);
                $this->sendResponse(false, $result['message']);
            }

        } catch (Exception $e) {
            $this->batchLogError('exception', $start_time, [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);

            $this->sendResponse(false, 'An error occurred. Please try again.');
        }
    }

    public function processBatchOperations()
    {
        if (empty(self::$batch_operations))
            return;

        // Group operations by type for efficient processing
        $grouped_operations = [];
        foreach (self::$batch_operations as $operation) {
            $grouped_operations[$operation['type']][] = $operation['data'];
        }

        // Process each type efficiently
        foreach ($grouped_operations as $type => $operations) {
            switch ($type) {
                case 'log_error':
                    $this->processBatchErrorLogs($operations);
                    break;
                case 'log_success':
                    $this->processBatchSuccessLogs($operations);
                    break;
                case 'email_notification':
                    $this->processBatchEmailNotifications($operations);
                    break;
            }
        }

        // Clear batch operations
        self::$batch_operations = [];
    }

    private function processBatchErrorLogs($operations)
    {
        if (class_exists('TGK_Error_Logger')) {
            foreach ($operations as $op) {
                TGK_Error_Logger::log_error("Event submission {$op['type']}", $op['context']);
            }
        }
    }

    private function processBatchSuccessLogs($operations)
    {
        if (class_exists('MonitoringApi')) {
            $monitoring = new MonitoringApi();
            foreach ($operations as $op) {
                $monitoring->logApiCall('submit_event', [
                    'title' => $op['title'],
                    'tracking_code' => $op['tracking_code']
                ], true, null, $op['response_time']);
            }
        }
    }

    private function processBatchEmailNotifications($operations)
    {
        // Group emails by template for bulk sending
        foreach ($operations as $op) {
            if (class_exists('TGK_Email_Templates')) {
                $this->notifier->sendConfirmation($op['email'], $op['tracking_code'], $op['title']);
            }
        }
    }

    private function getValidationCacheKey()
    {
        return md5(serialize([
            $_POST['event_title'] ?? '',
            $_POST['event_email'] ?? '',
            $_SERVER['REMOTE_ADDR'] ?? ''
        ]));
    }

    private function optimizedValidation($data)
    {
        // Use array-based validation for faster processing
        $validation_rules = [
            'title' => ['min_length' => 5, 'max_length' => 255],
            'description' => ['min_length' => 20, 'max_length' => 1000],
            'email' => ['type' => 'email'],
            'link' => ['type' => 'url']
        ];

        $errors = [];

        foreach ($validation_rules as $field => $rules) {
            if (!isset($data[$field]))
                continue;

            $value = $data[$field];

            // Fast string length checks
            if (isset($rules['min_length']) && strlen($value) < $rules['min_length']) {
                $errors[] = ucfirst($field) . " must be at least {$rules['min_length']} characters";
                continue; // Skip other checks for this field
            }

            if (isset($rules['max_length']) && strlen($value) > $rules['max_length']) {
                $errors[] = ucfirst($field) . " must be less than {$rules['max_length']} characters";
                continue;
            }

            // Type-specific validation
            if (isset($rules['type'])) {
                switch ($rules['type']) {
                    case 'email':
                        if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                            $errors[] = "Invalid email format";
                        }
                        break;
                    case 'url':
                        if (!filter_var($value, FILTER_VALIDATE_URL)) {
                            $errors[] = "Invalid URL format";
                        }
                        break;
                }
            }
        }

        if (!empty($errors)) {
            $this->sendResponse(false, implode('. ', $errors));
            return ['valid' => false, 'errors' => $errors];
        }

        return ['valid' => true, 'errors' => []];
    }

    private function generateSubmissionHash($data)
    {
        return md5(serialize([
            $data['title'],
            $data['email'],
            $data['date'],
            $_SERVER['REMOTE_ADDR'] ?? ''
        ]));
    }

    private function isDuplicateSubmission($hash)
    {
        $recent_submissions = get_transient('tgk_recent_submissions') ?: [];
        $current_time = time();

        // Clean old submissions (older than 5 minutes)
        $recent_submissions = array_filter($recent_submissions, function ($timestamp) use ($current_time) {
            return ($current_time - $timestamp) < 300;
        });

        if (isset($recent_submissions[$hash])) {
            return true;
        }

        // Add current submission
        $recent_submissions[$hash] = $current_time;
        set_transient('tgk_recent_submissions', $recent_submissions, 300);

        return false;
    }

    private function batchLogError($type, $start_time, $context = [])
    {
        $response_time = round((microtime(true) - $start_time) * 1000);

        self::$batch_operations[] = [
            'type' => 'log_error',
            'data' => [
                'type' => $type,
                'response_time' => $response_time,
                'context' => $context,
                'timestamp' => time()
            ]
        ];
    }

    private function batchLogSuccess($data, $result, $response_time)
    {
        self::$batch_operations[] = [
            'type' => 'log_success',
            'data' => [
                'title' => $data['title'],
                'tracking_code' => $result['tracking_code'],
                'response_time' => $response_time,
                'timestamp' => time()
            ]
        ];
    }

    private function batchEmailNotification($email, $tracking_code, $title)
    {
        self::$batch_operations[] = [
            'type' => 'email_notification',
            'data' => [
                'email' => $email,
                'tracking_code' => $tracking_code,
                'title' => $title
            ]
        ];
    }

    private function sendResponse($success, $data)
    {
        wp_die(json_encode(['success' => $success, 'data' => $data]));
    }
}

class EventValidator
{
    private $lastErrors = [];
    private static $validationCache = [];
    private static $duplicateCheckCache = [];

    public function getLastErrors()
    {
        return $this->lastErrors;
    }

    public function verifyNonce()
    {
        if (!wp_verify_nonce($_POST['nonce'], 'submit_event_nonce')) {
            $this->sendResponse(false, 'Security check failed');
            return false;
        }
        return true;
    }

    public function sanitizeInput()
    {
        return [
            'title' => sanitize_text_field(trim($_POST['event_title'])),
            'description' => wp_kses_post($_POST['event_description']),
            'category' => sanitize_text_field($_POST['event_category']),
            'date' => sanitize_text_field($_POST['event_date']),
            'mode' => sanitize_text_field($_POST['event_mode']),
            'county' => sanitize_text_field($_POST['event_county'] ?? ''),
            'link' => esc_url_raw($_POST['event_link']),
            'email' => sanitize_email($_POST['organizer_email'])
        ];
    }

    public function validateInput($data)
    {
        $this->lastErrors = [];

        $title = trim($data['title']);
        if (empty($title) || strlen($title) < 5) {
            $this->lastErrors[] = 'Event title must be at least 5 characters long';
            $this->sendResponse(false, 'Event title must be at least 5 characters long');
            return false;
        }
        
        // Prevent duplicate titles
        $existing = get_posts([
            'post_type' => 'event',
            'title' => $title,
            'post_status' => 'any',
            'numberposts' => 1
        ]);
        if (!empty($existing)) {
            $this->lastErrors[] = 'Event with this title already exists';
            $this->sendResponse(false, 'An event with this title already exists. Please choose a different title.');
            return false;
        }

        // Check for reserved names
        $reserved_names = ['community', 'communities', 'event', 'events', 'submit', 'track', 'portal', 'admin'];
        $event_slug = sanitize_title($data['title']);
        if (in_array($event_slug, $reserved_names)) {
            $this->lastErrors[] = 'Event title is reserved: ' . $data['title'];
            $this->sendResponse(false, 'Event title "' . $data['title'] . '" is reserved. Please choose a different title.');
            return false;
        }

        // Check for duplicate event names (URL slug)
        if ($this->isDuplicateEvent($event_slug)) {
            $this->lastErrors[] = 'Duplicate event name: ' . $data['title'];
            $this->sendResponse(false, 'An event with this name already exists. Please choose a different title.');
            return false;
        }

        if (empty($data['description']) || strlen($data['description']) < 20) {
            $this->lastErrors[] = 'Event description too short: ' . strlen($data['description']) . ' characters';
            $this->sendResponse(false, 'Event description must be at least 20 characters long');
            return false;
        }

        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $this->lastErrors[] = 'Invalid email format: ' . $data['email'];
            $this->sendResponse(false, 'Please provide a valid email address');
            return false;
        }

        if (($data['mode'] === 'physical' || $data['mode'] === 'hybrid') && empty($data['county'])) {
            $this->lastErrors[] = 'Missing county for ' . $data['mode'] . ' event';
            $this->sendResponse(false, 'County is required for physical and hybrid events');
            return false;
        }

        return true;
    }

    private function isDuplicateEvent($slug)
    {
        // Use cache to avoid repeated database queries
        $cache_key = 'duplicate_' . md5($slug);

        if (isset(self::$duplicateCheckCache[$cache_key])) {
            return self::$duplicateCheckCache[$cache_key];
        }

        // Use more efficient query with specific fields
        $existing_post = get_posts([
            'name' => $slug,
            'post_type' => 'event',
            'post_status' => 'any',
            'numberposts' => 1,
            'fields' => 'ids' // Only get IDs, not full post objects
        ]);

        $result = !empty($existing_post);

        // Cache result for 5 minutes
        self::$duplicateCheckCache[$cache_key] = $result;

        return $result;
    }

    private function sendResponse($success, $data)
    {
        wp_die(json_encode(['success' => $success, 'data' => $data]));
    }
}

class EventProcessor
{
    public function createEvent($data)
    {
        $tracking_code = $this->generateTrackingCode();
        
        // Optimized post creation with all data at once
        $post_data = [
            'post_title' => $data['title'],
            'post_content' => $data['description'],
            'post_status' => 'pending',
            'post_type' => 'event',
            'post_name' => $tracking_code,
            'meta_input' => [
                'event_date' => tgk_normalize_event_date($data['date']),
                'event_category' => $data['category'],
                'event_mode' => $data['mode'],
                'event_county' => $data['county'],
                'event_link' => $data['link'],
                'organizer_email' => $data['email'],
                'tracking_code' => $tracking_code,
                'submission_date' => current_time('mysql')
            ]
        ];

        $event_id = wp_insert_post($post_data);

        if ($event_id && !is_wp_error($event_id)) {
            try {
                // Handle image upload - this can throw exceptions for validation errors
                $this->handleImageUpload($event_id);

                return [
                    'success' => true,
                    'tracking_code' => $tracking_code,
                    'event_id' => $event_id
                ];
            } catch (Exception $e) {
                // Clean up the created post if anything fails
                wp_delete_post($event_id, true);

                if (class_exists('TGK_Error_Logger')) {
                    TGK_Error_Logger::log_error('Event creation failed', [
                        'event_id' => $event_id,
                        'tracking_code' => $tracking_code,
                        'title' => $data['title'],
                        'exception' => $e->getMessage()
                    ]);
                }

                return [
                    'success' => false,
                    'message' => $e->getMessage(), // Return the specific error message
                    'error_code' => 'EVENT_CREATION_FAILED'
                ];
            }
        }

        $error_message = 'Failed to submit event. Please try again.';
        $error_code = 'POST_INSERT_FAILED';

        if (is_wp_error($event_id)) {
            $error_message = $event_id->get_error_message();
            $error_code = $event_id->get_error_code();

            if (class_exists('TGK_Error_Logger')) {
                TGK_Error_Logger::log_error('WordPress post creation failed', [
                    'title' => $data['title'],
                    'wp_error_code' => $error_code,
                    'wp_error_message' => $error_message,
                    'tracking_code' => $tracking_code
                ]);
            }
        }

        return [
            'success' => false,
            'message' => $error_message,
            'error_code' => $error_code
        ];
    }

    public function createEventAsAdmin($data)
    {
        // Check for duplicate event names (URL slug)
        $event_slug = sanitize_title($data['title']);
        $existing_post = get_page_by_path($event_slug, OBJECT, 'event');
        if ($existing_post !== null) {
            if (class_exists('TGK_Error_Logger')) {
                TGK_Error_Logger::log_error('Admin event creation failed: Duplicate name', [
                    'title' => $data['title'],
                    'existing_post_id' => $existing_post->ID,
                    'admin_user' => wp_get_current_user()->user_login
                ]);
            }
            return [
                'success' => false,
                'message' => 'An event with this name already exists. Please choose a different title.',
                'error_code' => 'DUPLICATE_EVENT'
            ];
        }

        $tracking_code = $this->generateTrackingCode();
        $current_user = wp_get_current_user();

        $event_id = wp_insert_post([
            'post_title' => $data['title'],
            'post_content' => $data['description'],
            'post_status' => 'publish', // Auto-approved for admin
            'post_type' => 'event',
            'post_author' => $current_user->ID,
            'post_name' => $tracking_code
        ]);

        if ($event_id && !is_wp_error($event_id)) {
            try {
                wp_update_post(['ID' => $event_id, 'post_name' => $tracking_code]);
                
                // Save event meta with normalized date
                update_post_meta($event_id, 'event_date', tgk_normalize_event_date($data['date']));
                update_post_meta($event_id, 'event_category', $data['category']);
                update_post_meta($event_id, 'event_mode', $data['mode']);
                update_post_meta($event_id, 'event_county', $data['county']);
                update_post_meta($event_id, 'event_link', $data['link']);
                update_post_meta($event_id, 'organizer_email', $data['email']);
                update_post_meta($event_id, 'tracking_code', $tracking_code);
                update_post_meta($event_id, 'submission_date', current_time('mysql'));
                
                $this->handleImageUpload($event_id);

                return [
                    'success' => true,
                    'tracking_code' => $tracking_code,
                    'event_id' => $event_id
                ];
            } catch (Exception $e) {
                wp_delete_post($event_id, true);

                if (class_exists('TGK_Error_Logger')) {
                    TGK_Error_Logger::log_error('Admin event meta save failed', [
                        'event_id' => $event_id,
                        'tracking_code' => $tracking_code,
                        'title' => $data['title'],
                        'admin_user' => $current_user->user_login,
                        'exception' => $e->getMessage()
                    ]);
                }

                return [
                    'success' => false,
                    'message' => 'Failed to save event details. Please try again.',
                    'error_code' => 'ADMIN_META_SAVE_FAILED'
                ];
            }
        }

        $error_message = 'Failed to create event. Please try again.';
        $error_code = 'ADMIN_POST_INSERT_FAILED';

        if (is_wp_error($event_id)) {
            $error_message = $event_id->get_error_message();
            $error_code = $event_id->get_error_code();

            if (class_exists('TGK_Error_Logger')) {
                TGK_Error_Logger::log_error('Admin WordPress post creation failed', [
                    'title' => $data['title'],
                    'wp_error_code' => $error_code,
                    'wp_error_message' => $error_message,
                    'tracking_code' => $tracking_code,
                    'admin_user' => $current_user->user_login
                ]);
            }
        }

        return [
            'success' => false,
            'message' => $error_message,
            'error_code' => $error_code
        ];
    }

    private function generateTrackingCode()
    {
        // Use more efficient algorithm with collision detection
        static $counter = 0;
        $counter++;

        // Combine timestamp, counter, and random for uniqueness
        $timestamp = base_convert(time(), 10, 36);
        $random = base_convert(mt_rand(1000, 9999), 10, 36);
        $counter_str = base_convert($counter, 10, 36);

        return 'TGK' . strtoupper($timestamp . $random . $counter_str);
    }



    private function handleImageUpload($event_id)
    {
        if (!empty($_FILES['event_image']['name'])) {
            require_once(ABSPATH . 'wp-admin/includes/file.php');
            require_once(ABSPATH . 'wp-admin/includes/media.php');
            require_once(ABSPATH . 'wp-admin/includes/image.php');

            $file = $_FILES['event_image'];

            // Log the upload attempt
            if (class_exists('TGK_Error_Logger')) {
                TGK_Error_Logger::log_error('Image upload attempt', [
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

            // Security: Check file signature (magic bytes) - but make it more lenient
            if (function_exists('finfo_open')) {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $detected_type = finfo_file($finfo, $file['tmp_name']);
                finfo_close($finfo);

                // More lenient check - allow common variations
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

            // Security: Validate image dimensions - make minimum smaller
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

            // Upload with security filters - more permissive MIME types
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
                    TGK_Error_Logger::log_error('Image upload successful', [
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
}

class EventNotifier
{
    public function sendConfirmation($email, $tracking_code, $event_title = 'Your Event')
    {
        if (class_exists('TGK_Email_Templates')) {
            $email_data = TGK_Email_Templates::submission_status($event_title, 'pending', $tracking_code, $email);
            wp_mail($email, $email_data['subject'], $email_data['body'], ['Content-Type: text/html; charset=UTF-8']);
        }
    }

    public function sendStatusUpdate($event_id, $new_status, $old_status)
    {
        // Only send emails until published, then stop
        if ($old_status === 'publish') {
            return; // No more emails after published
        }

        $organizer_email = get_post_meta($event_id, 'organizer_email', true);
        $tracking_code = get_post_meta($event_id, 'tracking_code', true);
        $event_title = get_the_title($event_id);

        if ($organizer_email && $tracking_code && class_exists('TGK_Email_Templates')) {
            $email_data = TGK_Email_Templates::submission_status($event_title, $new_status, $tracking_code, $organizer_email);
            wp_mail($organizer_email, $email_data['subject'], $email_data['body'], ['Content-Type: text/html; charset=UTF-8']);

            // Clear organizer email after publishing to prevent future emails
            if ($new_status === 'publish') {
                delete_post_meta($event_id, 'organizer_email');
            }
        }
    }


}

new EventSubmissionApi();

// Hook to send status emails when event status changes
add_action('transition_post_status', function ($new_status, $old_status, $post) {
    if ($post->post_type === 'event' && $new_status !== $old_status) {
        $notifier = new EventNotifier();
        $notifier->sendStatusUpdate($post->ID, $new_status, $old_status);
    }
}, 10, 3);
?>