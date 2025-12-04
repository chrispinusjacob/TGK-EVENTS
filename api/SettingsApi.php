<?php
if (!defined('ABSPATH')) {
    exit;
}

class SettingsApi {
    
    public function __construct() {
        add_action('wp_ajax_save_portal_settings', [$this, 'saveSettings']);
        add_action('wp_ajax_export_settings', [$this, 'exportSettings']);
        add_action('wp_ajax_clear_cache', [$this, 'clearCache']);
    }
    
    public function saveSettings() {
        if (!$this->verifyNonce() || !$this->checkPermissions()) {
            return;
        }
        
        update_option('tgk_events_per_page', intval($_POST['events_per_page']));
        update_option('tgk_auto_approve_events', isset($_POST['auto_approve_events']));
        update_option('tgk_notify_new_events', isset($_POST['notify_new_events']));
        update_option('tgk_notification_email', sanitize_email($_POST['notification_email']));
        
        $this->sendResponse(true, 'Settings saved successfully');
    }
    
    public function exportSettings() {
        if (!$this->verifyNonce() || !$this->checkPermissions()) {
            return;
        }
        
        $settings = [
            'events_per_page' => get_option('tgk_events_per_page', 12),
            'auto_approve_events' => get_option('tgk_auto_approve_events', false),
            'notify_new_events' => get_option('tgk_notify_new_events', true)
        ];
        
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="tgk-settings.json"');
        echo json_encode($settings, JSON_PRETTY_PRINT);
        exit;
    }
    
    public function clearCache() {
        if (!$this->verifyNonce() || !$this->checkPermissions()) {
            return;
        }
        
        if (function_exists('wp_cache_flush')) {
            wp_cache_flush();
        }
        
        $this->sendResponse(true, 'Cache cleared successfully');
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
    
    private function sendResponse($success, $message) {
        wp_die(json_encode(['success' => $success, 'data' => $message]));
    }
}

new SettingsApi();
?>