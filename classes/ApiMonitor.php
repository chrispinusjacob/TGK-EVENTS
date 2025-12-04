<?php
class TGK_Api_Monitor {
    
    public static function log_api_call($endpoint, $method, $status, $response_time = 0) {
        $api_logs = get_option('tgk_api_logs', array());
        
        $log_entry = array(
            'timestamp' => current_time('mysql'),
            'endpoint' => $endpoint,
            'method' => $method,
            'status' => $status,
            'response_time' => $response_time,
            'user' => wp_get_current_user()->display_name ?? 'Guest',
            'user_id' => get_current_user_id(),
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        );
        
        array_unshift($api_logs, $log_entry);
        
        // Keep only last 200 API calls
        if (count($api_logs) > 200) {
            $api_logs = array_slice($api_logs, 0, 200);
        }
        
        update_option('tgk_api_logs', $api_logs);
    }
    
    public static function get_api_logs() {
        return get_option('tgk_api_logs', array());
    }
    
    public static function clear_api_logs() {
        delete_option('tgk_api_logs');
    }
    
    public static function get_stats() {
        $logs = self::get_api_logs();
        $today_logs = array_filter($logs, function($log) {
            return strtotime($log['timestamp']) > strtotime('-24 hours');
        });
        
        $success_count = array_filter($today_logs, function($log) {
            return $log['status'] === 'success';
        });
        
        $total_calls = count($today_logs);
        $success_rate = $total_calls > 0 ? round((count($success_count) / $total_calls) * 100) : 100;
        $avg_response_time = $total_calls > 0 ? round(array_sum(array_column($today_logs, 'response_time')) / $total_calls) : 0;
        
        return array(
            'total_calls' => $total_calls,
            'success_rate' => $success_rate,
            'failed_calls' => $total_calls - count($success_count),
            'avg_response_time' => $avg_response_time
        );
    }
}
?>