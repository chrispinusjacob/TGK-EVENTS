<?php
if (!defined('ABSPATH')) {
    exit;
}

class EmailTrackingApi {
    
    public function __construct() {
        add_action('wp', [$this, 'handle_email_click']);
        add_action('wp_ajax_email_click', [$this, 'handle_ajax_click']);
        add_action('wp_ajax_nopriv_email_click', [$this, 'handle_ajax_click']);
        add_action('wp_ajax_get_email_analytics', [$this, 'getEmailAnalytics']);
        add_action('wp_ajax_nopriv_get_email_analytics', [$this, 'getEmailAnalytics']);
    }
    
    public function handle_ajax_click() {
        $event_id = intval($_POST['event_id'] ?? 0);
        $source = sanitize_text_field($_POST['source'] ?? '');
        $email = sanitize_email($_POST['email'] ?? '');
        
        if ($event_id) {
            $this->log_click($event_id, $source, $email);
            
            $event_link = get_post_meta($event_id, 'event_link', true);
            $redirect_url = $event_link ?: get_permalink($event_id);
            
            wp_redirect($redirect_url);
            exit;
        }
    }
    
    private function log_click($event_id, $source, $email) {
        $clicks = get_option('tgk_email_clicks', []);
        $clicks[] = [
            'event_id' => $event_id,
            'source' => $source,
            'email' => $email,
            'clicked_at' => current_time('mysql'),
            'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        ];
        update_option('tgk_email_clicks', $clicks);
        
        // Update event click count
        $current_clicks = get_post_meta($event_id, 'event_clicks', true) ?: 0;
        update_post_meta($event_id, 'event_clicks', $current_clicks + 1);
        
        // Log to analytics
        $analytics = get_option('tgk_analytics_logs', []);
        $analytics[] = [
            'type' => 'email_click',
            'event_id' => $event_id,
            'timestamp' => current_time('mysql'),
            'data' => ['source' => $source, 'email' => $email]
        ];
        update_option('tgk_analytics_logs', array_slice($analytics, -1000));
    }
    
    public function handle_email_click() {
        // Handle both query parameter and URL path tracking
        $tracking_code = null;
        
        if (isset($_GET['track'])) {
            $tracking_code = sanitize_text_field($_GET['track']);
        } elseif (get_query_var('tracking_code')) {
            $tracking_code = get_query_var('tracking_code');
        }
        
        if ($tracking_code) {
            // Find event by tracking code
            $events = get_posts([
                'post_type' => 'event',
                'meta_query' => [[
                    'key' => 'tracking_code',
                    'value' => $tracking_code,
                    'compare' => '='
                ]],
                'numberposts' => 1
            ]);
            
            if (!empty($events)) {
                $event_id = $events[0]->ID;
                $source = 'email_campaign';
                $email = '';
                
                $this->log_click($event_id, $source, $email);
            }
        }
    }
    
    public function getEmailAnalytics() {
        $clicks = get_option('tgk_email_clicks', []);
        
        // Group by source
        $analytics = [];
        foreach ($clicks as $click) {
            $source = $click['source'];
            if (!isset($analytics[$source])) {
                $analytics[$source] = [
                    'total_clicks' => 0,
                    'unique_emails' => [],
                    'events' => []
                ];
            }
            
            $analytics[$source]['total_clicks']++;
            $analytics[$source]['unique_emails'][] = $click['email'];
            
            $event_id = $click['event_id'];
            if (!isset($analytics[$source]['events'][$event_id])) {
                $analytics[$source]['events'][$event_id] = [
                    'title' => get_the_title($event_id),
                    'clicks' => 0
                ];
            }
            $analytics[$source]['events'][$event_id]['clicks']++;
        }
        
        // Remove duplicates and format
        foreach ($analytics as $source => &$data) {
            $data['unique_emails'] = count(array_unique($data['unique_emails']));
        }
        
        wp_die(json_encode(['success' => true, 'data' => $analytics]));
    }
    
    public static function generate_tracking_url($event_id, $source, $email = '') {
        $tracking_code = get_post_meta($event_id, 'tracking_code', true) ?: 'TGK' . str_pad($event_id, 3, '0', STR_PAD_LEFT);
        $event_slug = get_post_field('post_name', $event_id);
        
        if ($tracking_code && $event_slug) {
            $base_url = home_url('/events/' . $tracking_code . '/' . $event_slug . '/');
            return add_query_arg('track', $tracking_code, $base_url);
        }
        
        return get_permalink($event_id);
    }
}

new EmailTrackingApi();
?>