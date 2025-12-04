<?php
if (!defined('ABSPATH')) {
    exit;
}

class TGK_Interest_Tracker {
    
    public function __construct() {
        add_action('wp_ajax_register_interest', [$this, 'register_interest']);
        add_action('wp_ajax_nopriv_register_interest', [$this, 'register_interest']);
    }
    
    public function register_interest() {
        $event_id = intval($_POST['event_id'] ?? 0);
        
        if (!$event_id) {
            wp_send_json_error('Invalid event ID');
            return;
        }
        
        $user_ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $interest_key = "interest_{$event_id}_{$user_ip}";
        
        // Prevent duplicate interests from same IP
        if (get_transient($interest_key)) {
            wp_send_json_error('Already registered interest');
            return;
        }
        
        // Increment interest count
        $current_count = get_post_meta($event_id, 'interested_count', true) ?: 0;
        update_post_meta($event_id, 'interested_count', $current_count + 1);
        
        // Set transient to prevent duplicates (24 hours) and sync immediately
        set_transient($interest_key, 1, DAY_IN_SECONDS);
        
        // Also store in database immediately to prevent loss
        $interest_log = get_option('tgk_interest_log', array());
        $interest_log[] = array(
            'event_id' => $event_id,
            'ip' => $user_ip,
            'timestamp' => time()
        );
        update_option('tgk_interest_log', $interest_log);
        
        $final_count = self::get_interest_count($event_id);
        wp_send_json_success([
            'count' => $final_count,
            'message' => 'Interest registered successfully'
        ]);
    }
    
    public static function get_interest_count($event_id) {
        $db_count = (int) get_post_meta($event_id, 'interested_count', true);
        
        // Also count from interest log as backup
        $interest_log = get_option('tgk_interest_log', array());
        $log_count = 0;
        foreach ($interest_log as $entry) {
            if ($entry['event_id'] == $event_id) {
                $log_count++;
            }
        }
        
        // Return the higher count to ensure accuracy
        return max($db_count, $log_count);
    }
}

new TGK_Interest_Tracker();
?>