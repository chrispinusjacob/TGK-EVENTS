<?php
if (!defined('ABSPATH')) {
    exit;
}

class TGK_Email_Manager {
    
    private $from_email;
    private $from_name;
    
    public function __construct() {
        $this->from_email = get_option('admin_email', 'noreply@example.com');
        $this->from_name = get_option('blogname', 'TGK Events');
        
        add_filter('wp_mail_from', [$this, 'set_from_email']);
        add_filter('wp_mail_from_name', [$this, 'set_from_name']);
        add_filter('wp_mail_content_type', [$this, 'set_html_content_type']);
    }
    
    public function set_from_email($email) {
        return $this->from_email;
    }
    
    public function set_from_name($name) {
        return $this->from_name;
    }
    
    public function set_html_content_type() {
        return 'text/html';
    }
    
    // Debug email configuration
    public function test_email_config() {
        $test_email = get_option('admin_email');
        $subject = 'TGK Events - Email Test';
        $message = '<p>This is a test email to verify email configuration is working.</p>';
        
        $result = wp_mail($test_email, $subject, $message);
        error_log('Email test result: ' . ($result ? 'SUCCESS' : 'FAILED'));
        
        return $result;
    }
    
    // Send event notification to subscribers
    public function send_event_notification($event_id) {
        $event = get_post($event_id);
        if (!$event) return false;
        
        $subscribers = TGK_Subscription_Manager::get_subscribers();
        $event_category = get_post_meta($event_id, 'event_category', true);
        
        $subject = 'New Event: ' . $event->post_title;
        
        $sent_count = 0;
        $failed_count = 0;
        
        error_log('Event category: ' . $event_category);
        error_log('Total subscribers: ' . count($subscribers));
        
        foreach ($subscribers as $subscriber) {
            error_log('Subscriber: ' . $subscriber['email'] . ', Status: ' . $subscriber['status'] . ', Categories: ' . json_encode($subscriber['categories']));
            
            if ($subscriber['status'] === 'active') {
                // Check if subscriber is interested in this category
                // Decode HTML entities and normalize category names for matching
                $normalized_event_category = html_entity_decode($event_category, ENT_QUOTES, 'UTF-8');
                $normalized_subscriber_categories = array_map(function($cat) {
                    return html_entity_decode(trim($cat), ENT_QUOTES, 'UTF-8');
                }, $subscriber['categories'] ?? []);
                
                $category_match = empty($subscriber['categories']) || 
                    in_array('all', $normalized_subscriber_categories) || 
                    in_array($normalized_event_category, $normalized_subscriber_categories) ||
                    in_array(strtolower($normalized_event_category), array_map('strtolower', $normalized_subscriber_categories));
                    
                error_log('Category match for ' . $subscriber['email'] . ': ' . ($category_match ? 'YES' : 'NO'));
                
                if ($category_match) {
                    $message = $this->get_event_email_template($event, $subscriber['email']);
                    
                    // Anti-spam headers
                    $headers = [
                        'Content-Type: text/html; charset=UTF-8',
                        'From: TGK Events <noreply@example.com>',
                        'List-Unsubscribe: <' . TGK_Unsubscribe_Manager::get_unsubscribe_url($subscriber['email']) . '>'
                    ];
                    
                    $result = wp_mail($subscriber['email'], $subject, $message, $headers);
                    if ($result) {
                        $sent_count++;
                        error_log('Email sent successfully to: ' . $subscriber['email']);
                    } else {
                        $failed_count++;
                        error_log('Failed to send email to: ' . $subscriber['email']);
                    }
                }
            }
        }
        
        error_log('Final counts - Sent: ' . $sent_count . ', Failed: ' . $failed_count);
        return ['sent' => $sent_count, 'failed' => $failed_count];
    }
    
    // Send welcome email to new subscribers
    public function send_welcome_email($email, $categories = []) {
        $subject = 'Welcome to Tech Group Kenya Events!';
        $message = $this->get_welcome_email_template($categories, $email);
        
        $headers = [
            'Content-Type: text/html; charset=UTF-8',
            'From: TGK Events <noreply@example.com>',
            'List-Unsubscribe: <' . TGK_Unsubscribe_Manager::get_unsubscribe_url($email) . '>'
        ];
        
        return wp_mail($email, $subject, $message, $headers);
    }
    
    // Send event reminder
    public function send_event_reminder($event_id) {
        $event = get_post($event_id);
        if (!$event) return false;
        
        $interested_users = get_post_meta($event_id, 'interested_users', true) ?: [];
        
        $subject = 'Reminder: ' . $event->post_title . ' is tomorrow!';
        $message = $this->get_reminder_email_template($event);
        
        foreach ($interested_users as $user_email) {
            wp_mail($user_email, $subject, $message);
        }
        
        return true;
    }
    
    private function get_event_email_template($event, $subscriber_email = '') {
        $event_date = get_post_meta($event->ID, 'event_date', true);
        $event_location = get_post_meta($event->ID, 'event_location', true);
        $event_link = get_post_meta($event->ID, 'event_link', true);
        
        // Generate tracking URL
        $tracking_url = class_exists('EmailTrackingApi') ? 
            EmailTrackingApi::generate_tracking_url($event->ID, 'email_notification', $subscriber_email) : 
            ($event_link ?: get_permalink($event->ID));
        
        return "
        <html>
        <body style='font-family: Segoe UI, Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; background: #f8f9fb;'>
            <div style='max-width: 600px; margin: 0 auto; background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.1);'>
                <div style='background: linear-gradient(135deg, #ff9900 0%, #e68900 100%); padding: 30px; text-align: center;'>
                    <h1 style='color: white; margin: 0; font-size: 28px; font-weight: 600;'>TGK Events</h1>
                    <p style='color: rgba(255,255,255,0.9); margin: 5px 0 0 0; font-size: 16px;'>Connecting Tech Minds Across Kenya</p>
                </div>
                <div style='padding: 30px;'>
                    <h2 style='color: #232F3E; margin: 0 0 20px 0; font-size: 24px;'>🚀 New Tech Event Alert!</h2>
                    <h3 style='color: #ff9900; margin: 0 0 15px 0; font-size: 20px;'>{$event->post_title}</h3>
                    <p style='color: #666; margin-bottom: 25px;'>{$event->post_content}</p>
                    
                    <div style='background: #f8f9fb; padding: 20px; border-radius: 8px; margin: 25px 0; border-left: 4px solid #ff9900;'>
                        <p style='margin: 0 0 10px 0; color: #232F3E;'><strong>📅 Date:</strong> " . ($event_date ? date('F j, Y g:i A', strtotime($event_date)) : 'TBA') . "</p>
                        <p style='margin: 0; color: #232F3E;'><strong>📍 Location:</strong> " . ($event_location ?: 'TBA') . "</p>
                    </div>
                    
                    " . ($event_link ? "<div style='text-align: center; margin: 30px 0;'><a href='{$tracking_url}' style='background: #ff9900; color: white; padding: 15px 30px; text-decoration: none; border-radius: 50px; display: inline-block; font-weight: 600;'>Register Now →</a></div>" : '') . "
                </div>
                <div style='background: #232F3E; padding: 20px; text-align: center;'>
                    <p style='margin: 0; font-size: 12px; color: rgba(255,255,255,0.7);'>
                        You received this email because you subscribed to TGK Events newsletter.<br>
                        <a href='" . home_url() . "' style='color: #ff9900; text-decoration: none;'>Visit our website</a>
                    </p>
                </div>
            </div>
        </body>
        </html>";
    }
    
    private function get_welcome_email_template($categories, $email) {
        $category_list = 'All categories';
        if (!empty($categories)) {
            $decoded_categories = array_map(function($cat) {
                return ucwords(str_replace('-', ' ', html_entity_decode(trim($cat), ENT_QUOTES, 'UTF-8')));
            }, $categories);
            $category_list = implode(', ', $decoded_categories);
        }
        $unsubscribe_url = TGK_Unsubscribe_Manager::get_unsubscribe_url($email);
        
        return "
        <html>
        <body style='font-family: Segoe UI, Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; background: #f8f9fb;'>
            <div style='max-width: 600px; margin: 0 auto; background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.1);'>
                <div style='background: linear-gradient(135deg, #ff9900 0%, #e68900 100%); padding: 30px; text-align: center;'>
                    <h1 style='color: white; margin: 0; font-size: 28px; font-weight: 600;'>Welcome to TGK Events! 🎉</h1>
                    <p style='color: rgba(255,255,255,0.9); margin: 10px 0 0 0; font-size: 16px;'>Connecting Tech Minds Across Kenya</p>
                </div>
                <div style='padding: 30px;'>
                    <h2 style='color: #232F3E; margin: 0 0 20px 0; font-size: 22px;'>Thank you for subscribing!</h2>
                    <p style='color: #666; margin-bottom: 20px;'>You'll receive notifications about: <strong style='color: #ff9900;'>{$category_list}</strong></p>
                    
                    <div style='background: #f8f9fb; padding: 25px; border-radius: 8px; margin: 25px 0; border-left: 4px solid #ff9900;'>
                        <h3 style='color: #232F3E; margin: 0 0 15px 0;'>What to expect:</h3>
                        <ul style='margin: 0; padding-left: 20px; color: #666;'>
                            <li style='margin-bottom: 8px;'>🚀 Latest tech events in Kenya</li>
                            <li style='margin-bottom: 8px;'>💡 Networking opportunities</li>
                            <li style='margin-bottom: 8px;'>🎯 Events matching your interests</li>
                            <li style='margin-bottom: 8px;'>📅 Early access to event registrations</li>
                        </ul>
                    </div>
                    
                    <div style='text-align: center; margin: 30px 0;'>
                        <a href='" . home_url('/events') . "' style='background: #ff9900; color: white; padding: 15px 30px; text-decoration: none; border-radius: 50px; display: inline-block; font-weight: 600;'>Browse Current Events →</a>
                    </div>
                </div>
                <div style='background: #232F3E; padding: 20px; text-align: center;'>
                    <p style='margin: 0; font-size: 12px; color: rgba(255,255,255,0.7);'>
                        Tech Group Kenya Events - Connecting Tech Minds Across Kenya<br>
                        <a href='" . home_url() . "' style='color: #ff9900; text-decoration: none;'>Visit our website</a> | 
                        <a href='{$unsubscribe_url}' style='color: #ff9900; text-decoration: none;'>Unsubscribe</a>
                    </p>
                </div>
            </div>
        </body>
        </html>";
    }
    
    private function get_reminder_email_template($event) {
        $event_date = get_post_meta($event->ID, 'event_date', true);
        $event_location = get_post_meta($event->ID, 'event_location', true);
        $event_link = get_post_meta($event->ID, 'event_link', true);
        
        return "
        <html>
        <body style='font-family: Segoe UI, Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; background: #f8f9fb;'>
            <div style='max-width: 600px; margin: 0 auto; background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.1);'>
                <div style='background: linear-gradient(135deg, #ff9900 0%, #e68900 100%); padding: 30px; text-align: center;'>
                    <h1 style='color: white; margin: 0; font-size: 28px; font-weight: 600;'>⏰ Event Reminder</h1>
                    <p style='color: rgba(255,255,255,0.9); margin: 5px 0 0 0; font-size: 16px;'>Don't miss out!</p>
                </div>
                <div style='padding: 30px;'>
                    <h2 style='color: #232F3E; margin: 0 0 20px 0; font-size: 24px;'>Event Tomorrow!</h2>
                    <h3 style='color: #ff9900; margin: 0 0 15px 0; font-size: 20px;'>{$event->post_title}</h3>
                    <p style='color: #666; margin-bottom: 25px;'>Don't forget! The event you showed interest in is happening tomorrow.</p>
                    
                    <div style='background: #fff3cd; padding: 20px; border-radius: 8px; margin: 25px 0; border-left: 4px solid #ff9900;'>
                        <p style='margin: 0 0 10px 0; color: #232F3E;'><strong>📅 Date:</strong> " . ($event_date ? date('F j, Y g:i A', strtotime($event_date)) : 'TBA') . "</p>
                        <p style='margin: 0; color: #232F3E;'><strong>📍 Location:</strong> " . ($event_location ?: 'TBA') . "</p>
                    </div>
                    
                    " . ($event_link ? "<div style='text-align: center; margin: 30px 0;'><a href='{$event_link}' style='background: #ff9900; color: white; padding: 15px 30px; text-decoration: none; border-radius: 50px; display: inline-block; font-weight: 600;'>Join Event →</a></div>" : '') . "
                    
                    <p style='text-align: center; color: #666; font-size: 18px;'>See you there! 🚀</p>
                </div>
                <div style='background: #232F3E; padding: 20px; text-align: center;'>
                    <p style='margin: 0; font-size: 12px; color: rgba(255,255,255,0.7);'>
                        Tech Group Kenya Events<br>
                        <a href='" . home_url() . "' style='color: #ff9900; text-decoration: none;'>Visit our website</a>
                    </p>
                </div>
            </div>
        </body>
        </html>";
    }
}

new TGK_Email_Manager();
?>