<?php
if (!defined('ABSPATH')) {
    exit;
}

class MonitoringApi {
    
    public function __construct() {
        add_action('wp_ajax_clear_api_logs', [$this, 'clearApiLogs']);
        add_action('wp_ajax_get_monitoring_stats', [$this, 'getMonitoringStats']);
        add_action('wp_ajax_get_api_logs', [$this, 'getApiLogs']);
    }
    
    public function logApiCall($endpoint, $data, $success, $error = null, $response_time = null) {
        $log_entry = [
            'timestamp' => current_time('mysql'),
            'endpoint' => $endpoint,
            'data' => json_encode($data),
            'success' => $success,
            'error' => $error,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'response_time' => $response_time ?? 0,
            'status' => $success ? 'success' : 'error',
            'user' => is_user_logged_in() ? wp_get_current_user()->user_login : 'Guest'
        ];
        
        $logs = get_option('tgk_api_logs', []);
        array_unshift($logs, $log_entry);
        
        // Keep only last 100 logs
        if (count($logs) > 100) {
            $logs = array_slice($logs, 0, 100);
        }
        
        update_option('tgk_api_logs', $logs);
    }
    
    public function getApiLogs() {
        if (!$this->verifyNonce() || !$this->checkPermissions()) {
            return;
        }
        
        $logs = get_option('tgk_api_logs', []);
        $this->sendResponse(true, $logs);
    }
    
    public function clearApiLogs() {
        if (!$this->verifyNonce() || !$this->checkPermissions()) {
            return;
        }
        
        delete_option('tgk_api_logs');
        $this->sendResponse(true, 'API logs cleared successfully');
    }
    
    public function getMonitoringStats() {
        if (!$this->verifyNonce() || !$this->checkPermissions()) {
            return;
        }
        
        $logs = get_option('tgk_api_logs', []);
        $today_logs = array_filter($logs, function($log) {
            return strtotime($log['timestamp']) > strtotime('-24 hours');
        });
        
        $success_logs = array_filter($today_logs, function($log) {
            return isset($log['success']) && $log['success'] === true;
        });
        
        $failed_logs = array_filter($today_logs, function($log) {
            return isset($log['success']) && $log['success'] === false;
        });
        
        $response_times = array_filter(array_column($today_logs, 'response_time'), function($time) {
            return $time > 0;
        });
        
        $stats = [
            'total_logs' => count($logs),
            'total_calls' => count($today_logs),
            'success_rate' => count($today_logs) > 0 ? round((count($success_logs) / count($today_logs)) * 100) : 100,
            'failed_calls' => count($failed_logs),
            'avg_response_time' => !empty($response_times) ? round(array_sum($response_times) / count($response_times)) : 0
        ];
        
        $this->sendResponse(true, $stats);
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

new MonitoringApi();
?>