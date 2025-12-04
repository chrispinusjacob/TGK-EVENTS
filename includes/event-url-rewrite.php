<?php
if (!defined('ABSPATH')) {
    exit;
}

class EventUrlRewrite {
    public function __construct() {
        add_action('init', [$this, 'addRewriteRules']);
        add_filter('post_type_link', [$this, 'customEventPermalink'], 10, 2);
        add_filter('query_vars', [$this, 'addQueryVars']);
        add_action('template_redirect', [$this, 'handleEventRedirect']);
        add_action('init', [$this, 'autoFlushRewriteRules']);
    }
    
    public function addRewriteRules() {
        add_rewrite_rule(
            '^events/([^/]+)/([^/]+)/?$',
            'index.php?post_type=event&tracking_code=$matches[1]&event_slug=$matches[2]',
            'top'
        );
    }
    
    public function addQueryVars($vars) {
        $vars[] = 'tracking_code';
        $vars[] = 'event_slug';
        return $vars;
    }
    
    public function handleEventRedirect() {
        $tracking_code = get_query_var('tracking_code');
        $event_slug = get_query_var('event_slug');
        
        if ($tracking_code) {
            $events = get_posts([
                'post_type' => 'event',
                'meta_query' => [
                    [
                        'key' => 'tracking_code',
                        'value' => $tracking_code,
                        'compare' => '='
                    ]
                ],
                'posts_per_page' => 1,
                'post_status' => 'any'
            ]);
            
            if (!empty($events)) {
                $event = $events[0];
                global $post, $wp_query;
                $post = $event;
                $wp_query->is_single = true;
                $wp_query->is_singular = true;
                $wp_query->is_404 = false;
                setup_postdata($post);
                include get_template_directory() . '/single-event.php';
                exit;
            }
        }
    }
    
    public function autoFlushRewriteRules() {
        $rules_version = get_option('event_rewrite_rules_version', 0);
        $current_version = 4; // Increment this when rules change
        
        if ($rules_version < $current_version) {
            $this->fixExistingEvents();
            flush_rewrite_rules(true);
            update_option('event_rewrite_rules_version', $current_version);
        }
    }
    
    private function fixExistingEvents() {
        $events = get_posts([
            'post_type' => 'event',
            'post_status' => 'any',
            'numberposts' => -1,
            'meta_query' => [
                [
                    'key' => 'tracking_code',
                    'compare' => 'NOT EXISTS'
                ]
            ]
        ]);
        
        foreach ($events as $event) {
            $tracking_code = 'EVT-' . strtoupper(substr(uniqid(), -6));
            update_post_meta($event->ID, 'tracking_code', $tracking_code);
        }
    }
    
    public function customEventPermalink($url, $post) {
        if ($post->post_type === 'event') {
            $tracking_code = get_post_meta($post->ID, 'tracking_code', true);
            if ($tracking_code) {
                $event_title_slug = sanitize_title($post->post_title);
                return home_url("/events/{$tracking_code}/{$event_title_slug}/");
            }
        }
        return $url;
    }
}

new EventUrlRewrite();


?>