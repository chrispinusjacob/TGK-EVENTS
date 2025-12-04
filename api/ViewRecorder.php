<?php
if (!defined('ABSPATH')) {
    exit;
}

class TGK_ViewRecorder {

    private $cookie_expire = 3600; // 1 hour prevent repeat counts
    private $batch_size = 10;     // Sync to DB every 10 views
    private $transient_ttl = 1800; // 30 minutes

    public function __construct() {
        add_action('wp', [$this, 'record_view']);
    }

    public function record_view() {
        if (is_admin() || is_feed() || is_preview() || is_robots()) {
            return;
        }

        $post_id = get_queried_object_id();
        if (!$post_id || !is_singular()) {
            return;
        }

        // Skip bots
        if ($this->is_bot()) {
            return;
        }

        // Prevent repeat view by same visitor within 1 hour
        if ($this->has_recently_viewed($post_id)) {
            return;
        }

        // Use transient (cache) to reduce DB writes
        $key = "tgk_post_views_{$post_id}";
        $views = (int) get_transient($key);
        $views++;
        set_transient($key, $views, $this->transient_ttl);

        // Sync to DB every batch_size hits or when transient is about to expire
        if ($views % $this->batch_size === 0 || $views === 1) {
            $db_views = (int) get_post_meta($post_id, 'views', true);
            update_post_meta($post_id, 'views', $db_views + $views);
            delete_transient($key);
        }
    }

    public function get_views($post_id) {
        // Force real-time sync for display
        $this->sync_views_for_post($post_id);
        return (int) get_post_meta($post_id, 'views', true);
    }
    
    private function sync_views_for_post($post_id) {
        $cached = (int) get_transient("tgk_post_views_{$post_id}");
        if ($cached > 0) {
            $db_views = (int) get_post_meta($post_id, 'views', true);
            update_post_meta($post_id, 'views', $db_views + $cached);
            delete_transient("tgk_post_views_{$post_id}");
        }
    }
    
    // Sync all cached views to database before they expire
    public static function sync_all_views() {
        global $wpdb;
        $transients = $wpdb->get_results(
            "SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE '_transient_tgk_post_views_%'"
        );
        
        foreach ($transients as $transient) {
            $post_id = str_replace('_transient_tgk_post_views_', '', $transient->option_name);
            $cached_views = (int) $transient->option_value;
            
            if ($cached_views > 0) {
                $db_views = (int) get_post_meta($post_id, 'views', true);
                update_post_meta($post_id, 'views', $db_views + $cached_views);
                delete_transient("tgk_post_views_{$post_id}");
            }
        }
    }

    private function is_bot() {
        $ua = strtolower($_SERVER['HTTP_USER_AGENT'] ?? '');
        $bots = ['bot', 'crawl', 'slurp', 'spider', 'mediapartners'];
        foreach ($bots as $bot) {
            if (strpos($ua, $bot) !== false) {
                return true;
            }
        }
        return false;
    }

    public function has_recently_viewed($post_id) {
        $cookie_name = "tgk_viewed_" . $post_id;
        if (isset($_COOKIE[$cookie_name])) {
            return true;
        }
        // Set cookie for 1 hour
        setcookie($cookie_name, 1, time() + $this->cookie_expire, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true);
        $_COOKIE[$cookie_name] = 1;
        return false;
    }
}

new TGK_ViewRecorder();

// Schedule frequent sync to prevent data loss
if (!wp_next_scheduled('tgk_sync_views')) {
    wp_schedule_event(time(), 'hourly', 'tgk_sync_views');
}
add_action('tgk_sync_views', ['TGK_ViewRecorder', 'sync_all_views']);

// Also sync on WordPress shutdown to catch any remaining data
add_action('shutdown', ['TGK_ViewRecorder', 'sync_all_views']);
?>