<?php
if (!defined('ABSPATH')) {
    exit;
}

class ErrorLogApi {
    
    public function __construct() {
        add_action('wp_ajax_get_error_logs', [$this, 'getErrorLogs']);
        add_action('wp_ajax_clear_error_logs', [$this, 'clearErrorLogs']);
        add_action('wp_ajax_filter_error_logs', [$this, 'filterErrorLogs']);
    }
    
    public function getErrorLogs() {
        if (!$this->verifyNonce() || !$this->checkPermissions()) {
            return;
        }
        
        $logs = TGK_Error_Logger::get_error_logs();
        $this->sendResponse(true, $logs);
    }
    
    public function clearErrorLogs() {
        if (!$this->verifyNonce() || !$this->checkPermissions()) {
            return;
        }
        
        TGK_Error_Logger::clear_error_logs();
        $this->sendResponse(true, 'Error logs cleared successfully');
    }
    
    public function filterErrorLogs() {
        if (!$this->verifyNonce() || !$this->checkPermissions()) {
            return;
        }
        
        $filter_type = sanitize_text_field($_POST['filter_type']);
        $this->sendResponse(true, 'Logs filtered by: ' . $filter_type);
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

new ErrorLogApi();
?>