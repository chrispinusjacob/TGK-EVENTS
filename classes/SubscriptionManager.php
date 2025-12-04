<?php
if (!defined('ABSPATH')) {
    exit;
}

class TGK_Subscription_Manager {
    
    public function __construct() {
        add_action('wp_ajax_newsletter_subscribe', [$this, 'handle_subscription']);
        add_action('wp_ajax_nopriv_newsletter_subscribe', [$this, 'handle_subscription']);
    }
    
    public function handle_subscription() {
        $start_time = microtime(true);
        
        try {
            // Log API request
            $this->log_api_request('newsletter_subscribe', $_POST);
            
            // Rate limiting
            $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            $rate_limit_key = 'newsletter_rate_limit_' . md5($ip);
            $last_submission = get_transient($rate_limit_key);
            
            if ($last_submission) {
                $this->log_error('Newsletter subscription: Rate limit exceeded for IP ' . $ip);
                $this->log_api_response('newsletter_subscribe', false, microtime(true) - $start_time, 'Rate limit exceeded');
                wp_send_json_error('Please wait before subscribing again');
                return;
            }
            
            // Set rate limit (1 minute)
            set_transient($rate_limit_key, time(), 60);
            
            // Verify nonce
            if (!wp_verify_nonce($_POST['newsletter_nonce'] ?? '', 'newsletter_subscribe')) {
                $this->log_error('Newsletter subscription: Security check failed');
                $this->log_api_response('newsletter_subscribe', false, microtime(true) - $start_time, 'Security check failed');
                wp_send_json_error('Security check failed');
                return;
            }
            
            $email = sanitize_email($_POST['email'] ?? '');
            $frequency = sanitize_text_field($_POST['frequency'] ?? 'weekly');
            $categories = array_map(function($cat) {
                return html_entity_decode(sanitize_text_field($cat), ENT_QUOTES, 'UTF-8');
            }, $_POST['categories'] ?? []);
            
            if (!is_email($email)) {
                $this->log_error('Newsletter subscription: Invalid email - ' . $email);
                $this->log_api_response('newsletter_subscribe', false, microtime(true) - $start_time, 'Invalid email');
                wp_send_json_error('Invalid email address');
                return;
            }
            
            if (empty($frequency)) {
                $this->log_error('Newsletter subscription: Empty frequency for ' . $email);
                $this->log_api_response('newsletter_subscribe', false, microtime(true) - $start_time, 'Empty frequency');
                wp_send_json_error('Please select email frequency');
                return;
            }
            
            // Check if already subscribed
            if ($this->is_subscribed($email)) {
                $this->log_error('Newsletter subscription: Email already subscribed - ' . $email);
                $this->log_api_response('newsletter_subscribe', false, microtime(true) - $start_time, 'Already subscribed');
                wp_send_json_error('Email already subscribed');
                return;
            }
            
            // Add new subscriber
            $this->add_subscriber($email, $categories, $frequency);
            
            // Log successful response
            $this->log_api_response('newsletter_subscribe', true, microtime(true) - $start_time);
            
            wp_send_json_success([
                'total' => $this->get_subscriber_count()
            ]);
            
        } catch (Exception $e) {
            $this->log_error('Newsletter subscription failed: ' . $e->getMessage());
            $this->log_api_response('newsletter_subscribe', false, microtime(true) - $start_time, $e->getMessage());
            wp_send_json_error('Subscription failed');
        }
    }
    
    private function log_error($message) {
        try {
            if (class_exists('TGK_Error_Logger')) {
                TGK_Error_Logger::log_error($message);
            }
        } catch (Exception $e) {
            error_log('TGK Newsletter: ' . $message);
        }
    }
    
    private function log_api_request($endpoint, $data) {
        try {
            $api_logs = get_option('tgk_api_logs', []);
            $api_logs[] = [
                'timestamp' => current_time('mysql'),
                'endpoint' => $endpoint,
                'data' => json_encode($data),
                'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                'user' => is_user_logged_in() ? wp_get_current_user()->user_login : 'Guest'
            ];
            
            // Keep only last 100 logs
            if (count($api_logs) > 100) {
                $api_logs = array_slice($api_logs, -100);
            }
            
            update_option('tgk_api_logs', $api_logs);
        } catch (Exception $e) {
            error_log('API logging failed: ' . $e->getMessage());
        }
    }
    
    private function log_api_response($endpoint, $success, $response_time, $error = null) {
        try {
            $api_logs = get_option('tgk_api_logs', []);
            
            // Update the last log entry with response data
            if (!empty($api_logs)) {
                $last_key = count($api_logs) - 1;
                if ($api_logs[$last_key]['endpoint'] === $endpoint) {
                    $api_logs[$last_key]['success'] = $success;
                    $api_logs[$last_key]['response_time'] = round($response_time * 1000); // Convert to ms
                    if ($error) {
                        $api_logs[$last_key]['error'] = $error;
                    }
                    update_option('tgk_api_logs', $api_logs);
                }
            }
        } catch (Exception $e) {
            error_log('API response logging failed: ' . $e->getMessage());
        }
    }
    
    public function add_subscriber($email, $categories = [], $frequency = 'weekly') {
        // Block test emails
        if ($email === 'test@example.com') {
            return false;
        }
        
        $subscribers = get_option('tgk_subscribers', []);
        $subscribers[] = [
            'email' => $email,
            'categories' => $categories,
            'frequency' => $frequency,
            'date' => current_time('mysql'),
            'status' => 'active',
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ];
        update_option('tgk_subscribers', $subscribers);
        
        // Send welcome email
        if (class_exists('TGK_Email_Manager')) {
            $email_manager = new TGK_Email_Manager();
            $email_manager->send_welcome_email($email, $categories);
        }
        
        // Notify admin of new subscription
        $this->notify_admin_new_subscription($email, $categories, $frequency);
        
        return true;
    }
    
    public function is_subscribed($email) {
        $subscribers = get_option('tgk_subscribers', []);
        foreach ($subscribers as $subscriber) {
            if ($subscriber['email'] === $email && $subscriber['status'] === 'active') {
                return true;
            }
        }
        return false;
    }
    
    public static function get_subscribers() {
        return get_option('tgk_subscribers', []);
    }
    
    public static function get_subscriber_count() {
        $subscribers = self::get_subscribers();
        return count(array_filter($subscribers, function($sub) {
            return $sub['status'] === 'active';
        }));
    }
    
    // Legacy methods for compatibility
    public static function get_newsletter_subscribers() {
        return get_option('tgk_newsletter_subscribers', []);
    }
    
    public static function get_newsletter_subscriber_count() {
        $subscribers = self::get_newsletter_subscribers();
        return count(array_filter($subscribers, function($sub) {
            return $sub['status'] === 'active';
        }));
    }
    
    private function notify_admin_new_subscription($email, $categories, $frequency) {
        $admin_email = get_option('admin_email');
        $site_name = get_bloginfo('name');
        
        $subject = "New Newsletter Subscription - {$site_name}";
        
        $message = "<h3>New Newsletter Subscription</h3>";
        $message .= "<p><strong>Email:</strong> {$email}</p>";
        $message .= "<p><strong>Frequency:</strong> {$frequency}</p>";
        $category_display = 'All categories';
        if (!empty($categories)) {
            if (in_array('all', $categories)) {
                $category_display = 'All categories';
            } else {
                $category_display = implode(', ', array_map('ucwords', str_replace('-', ' ', $categories)));
            }
        }
        $message .= "<p><strong>Categories:</strong> {$category_display}</p>";
        $message .= "<p><strong>Date:</strong> " . current_time('F j, Y g:i A') . "</p>";
        $message .= "<p><strong>Total Subscribers:</strong> " . $this->get_subscriber_count() . "</p>";
        
        $headers = ['Content-Type: text/html; charset=UTF-8'];
        
        wp_mail($admin_email, $subject, $message, $headers);
    }
}

new TGK_Subscription_Manager();
?>