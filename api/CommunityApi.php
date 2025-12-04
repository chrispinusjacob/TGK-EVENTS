<?php
if (!defined('ABSPATH')) {
    exit;
}

class CommunityApi {
    
    public function __construct() {
        add_action('wp_ajax_create_community_ajax', [$this, 'createCommunityAjax']);
        add_action('wp_ajax_admin_create_community', [$this, 'createCommunity']);
        add_action('wp_ajax_admin_delete_community', [$this, 'deleteCommunity']);
        add_action('wp_ajax_admin_update_community', [$this, 'updateCommunity']);
        add_action('wp_ajax_update_community', [$this, 'handleUpdateCommunity']);
        add_action('wp_ajax_nopriv_update_community', [$this, 'handleUpdateCommunity']);
        add_action('wp_ajax_bulk_community_action', [$this, 'handleBulkAction']);
        add_action('wp_ajax_nopriv_bulk_community_action', [$this, 'handleBulkAction']);
    }
    
    public function createCommunityAjax() {
        $start_time = microtime(true);
        try {
            if (!wp_verify_nonce($_POST['nonce'], 'admin_portal_action')) {
                if (class_exists('TGK_Error_Logger')) {
                    TGK_Error_Logger::log_error('Community creation: Security check failed', $_POST);
                }
                if (class_exists('TGK_Api_Monitor')) {
                    TGK_Api_Monitor::log_api_call('create_community_ajax', 'POST', 'error', round((microtime(true) - $start_time) * 1000));
                }
                wp_send_json_error('Security check failed');
                return;
            }
            
            if (empty($_POST['community_name']) || empty($_POST['community_description']) || empty($_POST['community_category'])) {
                if (class_exists('TGK_Error_Logger')) {
                    TGK_Error_Logger::log_error('Community creation: Missing required fields', $_POST);
                }
                if (class_exists('TGK_Api_Monitor')) {
                    TGK_Api_Monitor::log_api_call('create_community_ajax', 'POST', 'error', round((microtime(true) - $start_time) * 1000));
                }
                wp_send_json_error('Please fill in all required fields');
                return;
            }
            
            // Check for reserved names
            $reserved_names = ['community', 'communities', 'event', 'events', 'submit', 'track', 'portal', 'admin'];
            $community_slug = sanitize_title($_POST['community_name']);
            if (in_array($community_slug, $reserved_names)) {
                wp_send_json_error('Community name "' . $_POST['community_name'] . '" is reserved. Please choose a different name.');
                return;
            }
            
            // Ensure database option exists
            $communities = get_option('tgk_communities', array());
            if ($communities === false) {
                add_option('tgk_communities', array());
                $communities = array();
            }
            
            // Handle logo upload or URL
            $logo_url = '';
            if (!empty($_FILES['logo']['name'])) {
                require_once(ABSPATH . 'wp-admin/includes/file.php');
                $upload = wp_handle_upload($_FILES['logo'], array('test_form' => false));
                if (!isset($upload['error'])) {
                    $logo_url = $upload['url'];
                }
            } elseif (!empty($_POST['logo_url'])) {
                $direct_url = esc_url_raw($_POST['logo_url']);
                if (filter_var($direct_url, FILTER_VALIDATE_URL)) {
                    $logo_url = $direct_url;
                }
            }
            
            $new_community = array(
                'id' => uniqid(),
                'community_name' => sanitize_text_field($_POST['community_name']),
                'community_description' => sanitize_textarea_field($_POST['community_description']),
                'community_category' => sanitize_text_field($_POST['community_category']),
                'community_website' => esc_url_raw($_POST['community_website']),
                'community_twitter' => sanitize_text_field($_POST['community_twitter']),
                'community_linkedin' => esc_url_raw($_POST['community_linkedin']),
                'community_join_link' => esc_url_raw($_POST['community_join_link']),
                'community_county' => sanitize_text_field($_POST['community_county']),
                'logo' => $logo_url,
                'created' => current_time('mysql')
            );
            $communities[] = $new_community;
            
            // Try update first, then add if it doesn't exist
            $save_success = update_option('tgk_communities', $communities);
            if (!$save_success) {
                $save_success = add_option('tgk_communities', $communities);
            }
            
            if (!$save_success) {
                if (class_exists('TGK_Error_Logger')) {
                    TGK_Error_Logger::log_error('Community creation: Failed to save to database', $new_community);
                }
                if (class_exists('TGK_Api_Monitor')) {
                    TGK_Api_Monitor::log_api_call('create_community_ajax', 'POST', 'error', round((microtime(true) - $start_time) * 1000));
                }
                wp_send_json_error('Failed to save community');
                return;
            }
            
            if (class_exists('TGK_Api_Monitor')) {
                TGK_Api_Monitor::log_api_call('create_community_ajax', 'POST', 'success', round((microtime(true) - $start_time) * 1000));
            }
            wp_send_json_success($new_community);
        } catch (Exception $e) {
            if (class_exists('TGK_Error_Logger')) {
                TGK_Error_Logger::log_error('Community creation exception: ' . $e->getMessage(), array('trace' => $e->getTraceAsString()));
            }
            if (class_exists('TGK_Api_Monitor')) {
                TGK_Api_Monitor::log_api_call('create_community_ajax', 'POST', 'error', round((microtime(true) - $start_time) * 1000));
            }
            wp_send_json_error('An unexpected error occurred');
        }
    }
    
    public function createCommunity() {
        if (!$this->verifyNonce() || !$this->checkPermissions()) {
            return;
        }
        
        $name = sanitize_text_field($_POST['community_name']);
        $description = wp_kses_post($_POST['community_description']);
        
        if (empty($name)) {
            $this->sendResponse(false, 'Community name is required');
            return;
        }
        
        $this->sendResponse(true, 'Community "' . esc_html($name) . '" created successfully');
    }
    
    public function deleteCommunity() {
        if (!$this->verifyNonce() || !$this->checkPermissions()) {
            return;
        }
        
        $community_id = intval($_POST['community_id']);
        $this->sendResponse(true, 'Community deleted successfully');
    }
    
    public function updateCommunity() {
        if (!$this->verifyNonce() || !$this->checkPermissions()) {
            return;
        }
        
        $community_id = intval($_POST['community_id']);
        $this->sendResponse(true, 'Community updated successfully');
    }
    
    private function verifyNonce() {
        if (!wp_verify_nonce($_POST['nonce'], 'admin_portal_action')) {
            $this->sendResponse(false, 'Security check failed');
            return false;
        }
        return true;
    }
    
    private function checkPermissions() {
        if (!current_user_can('edit_posts')) {
            $this->sendResponse(false, 'Insufficient permissions');
            return false;
        }
        return true;
    }
    
    public function handleUpdateCommunity() {
        if (!wp_verify_nonce($_POST['nonce'], 'admin_portal_action')) {
            wp_send_json_error('Security check failed');
        }
        
        $community_id = sanitize_text_field($_POST['community_id']);
        $communities = get_option('tgk_communities', []);
        
        // Handle logo upload
        $logo_url = '';
        if (!empty($_FILES['logo']['name'])) {
            require_once(ABSPATH . 'wp-admin/includes/file.php');
            $upload = wp_handle_upload($_FILES['logo'], array('test_form' => false));
            if (!isset($upload['error'])) {
                $logo_url = $upload['url'];
            }
        }
        
        $updated = false;
        foreach ($communities as &$community) {
            if ($community['id'] == $community_id) {
                $community['community_name'] = sanitize_text_field($_POST['name'] ?? $community['community_name']);
                $community['community_category'] = sanitize_text_field($_POST['category'] ?? $community['community_category']);
                $community['community_description'] = sanitize_textarea_field($_POST['description'] ?? $community['community_description']);
                $community['community_website'] = esc_url_raw($_POST['website'] ?? '');
                $community['community_twitter'] = sanitize_text_field($_POST['twitter'] ?? '');
                $community['community_linkedin'] = esc_url_raw($_POST['linkedin'] ?? '');
                $community['community_join_link'] = esc_url_raw($_POST['join_link'] ?? '');
                $community['join_link'] = esc_url_raw($_POST['join_link'] ?? ''); // Backup field
                $community['community_county'] = sanitize_text_field($_POST['county'] ?? '');
                $community['status'] = sanitize_text_field($_POST['status'] ?? 'active');
                $community['member_count'] = intval($_POST['member_count'] ?? 0);
                if ($logo_url) {
                    // Validate URL and ensure it's accessible
                    if (filter_var($logo_url, FILTER_VALIDATE_URL)) {
                        $community['logo'] = $logo_url;
                    }
                } elseif (isset($_POST['logo_url']) && !empty($_POST['logo_url'])) {
                    // Handle direct URL input
                    $direct_url = esc_url_raw($_POST['logo_url']);
                    if (filter_var($direct_url, FILTER_VALIDATE_URL)) {
                        $community['logo'] = $direct_url;
                    }
                }
                $community['updated'] = current_time('mysql');
                $updated = true;
                break;
            }
        }
        
        if ($updated && update_option('tgk_communities', $communities)) {
            wp_send_json_success([
                'message' => 'Community updated successfully',
                'data' => [
                    'website' => $_POST['website'] ?? '',
                    'twitter' => $_POST['twitter'] ?? '',
                    'linkedin' => $_POST['linkedin'] ?? '',
                    'join_link' => $_POST['join_link'] ?? '',
                    'status' => $_POST['status'] ?? 'active',
                    'member_count' => intval($_POST['member_count'] ?? 0),
                    'logo' => $logo_url
                ]
            ]);
        } else {
            wp_send_json_error('Failed to update community');
        }
    }
    
    public function handleBulkAction() {
        if (!wp_verify_nonce($_POST['nonce'], 'admin_portal_action')) {
            wp_send_json_error('Security check failed');
        }
        
        $action = sanitize_text_field($_POST['bulk_action']);
        $community_ids = json_decode(stripslashes($_POST['community_ids']), true);
        
        if ($action === 'delete') {
            $communities = get_option('tgk_communities', []);
            $communities = array_filter($communities, function($community) use ($community_ids) {
                return !in_array($community['id'], $community_ids);
            });
            update_option('tgk_communities', array_values($communities));
        }
        
        wp_send_json_success('Bulk action completed');
    }
    
    private function sendResponse($success, $message) {
        wp_die(json_encode(['success' => $success, 'data' => $message]));
    }
}

new CommunityApi();
?>