<?php
class TGK_Error_Logger {
    
    public static function log_error($message, $context = array()) {
        // Limit context data to prevent option_value overflow
        $safe_context = self::sanitize_context($context);
        
        $error_log = get_option('tgk_error_logs', array());
        
        $error_entry = array(
            'timestamp' => current_time('mysql'),
            'message' => substr($message, 0, 255), // Limit message length
            'context' => $safe_context,
            'type' => 'error',
            'user_id' => get_current_user_id(),
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        );
        
        array_unshift($error_log, $error_entry);
        
        // Keep only last 50 errors to reduce size
        if (count($error_log) > 50) {
            $error_log = array_slice($error_log, 0, 50);
        }
        
        update_option('tgk_error_logs', $error_log);
    }
    
    private static function sanitize_context($context) {
        $safe_context = [];
        foreach ($context as $key => $value) {
            if (is_string($value)) {
                $safe_context[$key] = substr($value, 0, 100); // Limit string length
            } elseif (is_array($value)) {
                $safe_context[$key] = count($value) . ' items'; // Just show count for arrays
            } elseif (is_object($value)) {
                $safe_context[$key] = get_class($value); // Just show class name
            } else {
                $safe_context[$key] = $value;
            }
        }
        return $safe_context;
    }
    
    public static function get_error_logs() {
        return get_option('tgk_error_logs', array());
    }
    
    public static function clear_error_logs() {
        delete_option('tgk_error_logs');
    }
}
?>