<?php
if (!defined('ABSPATH')) {
    exit;
}

class TGK_Unsubscribe_Manager {
    
    public function __construct() {
        add_action('wp_ajax_unsubscribe_email', [$this, 'handle_unsubscribe']);
        add_action('wp_ajax_nopriv_unsubscribe_email', [$this, 'handle_unsubscribe']);
        add_action('wp', [$this, 'cleanup_inactive_subscribers']);
        
        // Initialize secure salt on first load
        $this->initialize_salt();
    }
    
    /**
     * Initialize secure salt for token generation
     */
    private function initialize_salt() {
        if (!get_option('tgk_unsubscribe_salt')) {
            // Generate cryptographically secure salt
            $salt = bin2hex(random_bytes(32));
            add_option('tgk_unsubscribe_salt', $salt, '', 'no'); // autoload = no for security
        }
    }
    
    public function handle_unsubscribe() {
        // Rate limiting to prevent abuse
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $rate_key = 'unsubscribe_rate_' . md5($ip);
        $attempts = get_transient($rate_key) ?: 0;
        
        if ($attempts >= 5) { // Max 5 attempts per hour
            wp_send_json_error('Too many requests. Please try again later.');
            return;
        }
        
        set_transient($rate_key, $attempts + 1, HOUR_IN_SECONDS);
        
        $email = sanitize_email($_POST['email'] ?? '');
        $token = sanitize_text_field($_POST['token'] ?? '');
        
        if (!$email || !$token) {
            wp_send_json_error('Invalid request');
            return;
        }
        
        // Validate email format
        if (!is_email($email)) {
            wp_send_json_error('Invalid email address');
            return;
        }
        
        // Verify token with timing-safe comparison
        $expected_token = self::generate_token($email);
        if (!hash_equals($expected_token, $token)) {
            wp_send_json_error('Invalid or expired token');
            return;
        }
        
        $subscribers = get_option('tgk_subscribers', []);
        $found = false;
        
        foreach ($subscribers as $index => $subscriber) {
            if ($subscriber['email'] === $email) {
                // Record unsubscribe with additional metadata
                $unsubscribes = get_option('tgk_unsubscribes', []);
                $unsubscribes[] = [
                    'email' => $email,
                    'date' => current_time('mysql'),
                    'categories' => $subscriber['categories'] ?? [],
                    'frequency' => $subscriber['frequency'] ?? 'weekly',
                    'subscribed_date' => $subscriber['date'] ?? '',
                    'ip_address' => $ip,
                    'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
                ];
                update_option('tgk_unsubscribes', $unsubscribes);
                
                $subscribers[$index]['status'] = 'inactive';
                $subscribers[$index]['unsubscribed_date'] = current_time('mysql');
                $found = true;
                break;
            }
        }
        
        if (!$found) {
            wp_send_json_error('Email not found in subscriber list');
            return;
        }
        
        update_option('tgk_subscribers', $subscribers);
        
        // Log the unsubscribe action
        if (class_exists('TGK_Error_Logger')) {
            TGK_Error_Logger::log_error('User unsubscribed', [
                'email' => $email,
                'ip' => $ip,
                'timestamp' => current_time('mysql')
            ]);
        }
        
        wp_send_json_success('Unsubscribed successfully');
    }
    
    public function cleanup_inactive_subscribers() {
        // Only run cleanup once per day
        $last_cleanup = get_transient('tgk_last_cleanup');
        if ($last_cleanup) {
            return;
        }
        
        set_transient('tgk_last_cleanup', time(), DAY_IN_SECONDS);
        
        $subscribers = get_option('tgk_subscribers', []);
        $updated = false;
        
        foreach ($subscribers as $index => $subscriber) {
            if ($subscriber['status'] === 'inactive' && isset($subscriber['unsubscribed_date'])) {
                $unsubscribed_date = strtotime($subscriber['unsubscribed_date']);
                $thirty_days_ago = strtotime('-30 days');
                
                // Remove inactive subscribers after 30 days (GDPR compliance)
                if ($unsubscribed_date <= $thirty_days_ago) {
                    unset($subscribers[$index]);
                    $updated = true;
                }
            }
        }
        
        if ($updated) {
            update_option('tgk_subscribers', array_values($subscribers));
        }
    }
    
    /**
     * Generate secure token using HMAC
     * @param string $email
     * @return string
     */
    public static function generate_token($email) {
        $salt = get_option('tgk_unsubscribe_salt');
        
        if (!$salt) {
            // Fallback: generate and save salt if it doesn't exist
            $salt = bin2hex(random_bytes(32));
            update_option('tgk_unsubscribe_salt', $salt, 'no');
        }
        
        // Use HMAC for secure token generation
        return hash_hmac('sha256', $email, $salt);
    }
    
    /**
     * Generate secure unsubscribe URL
     * @param string $email
     * @return string
     */
    public static function get_unsubscribe_url($email) {
        $token = self::generate_token($email);
        return home_url('/unsubscribe?email=' . urlencode($email) . '&token=' . $token);
    }
}

new TGK_Unsubscribe_Manager();
?>