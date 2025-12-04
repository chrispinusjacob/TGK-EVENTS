<?php
if (!defined('ABSPATH')) {
    exit;
}

class TGK_Rating_Tracker {
    
    public static function add_rating($event_id, $rating, $user_ip = null) {
        // Validate event_id parameter
        if (empty($event_id) || !is_numeric($event_id) && !is_string($event_id)) {
            error_log('RatingTracker: Invalid event_id provided: ' . var_export($event_id, true));
            return false;
        }
        
        // For numeric IDs, verify post exists (skip for community_ prefixed IDs)
        if (is_numeric($event_id) && !get_post($event_id)) {
            error_log('RatingTracker: Post does not exist for event_id: ' . $event_id);
            return false;
        }
        
        $user_ip = $user_ip ?: self::get_real_ip();
        $user_id = get_current_user_id();
        $session_id = self::get_session_id();
        $fingerprint = self::get_browser_fingerprint();
        
        // Validate rating
        $rating = max(1, min(5, (float)$rating));
        
        // Get existing ratings
        if (strpos($event_id, 'community_') === 0) {
            $ratings = get_option('tgk_community_ratings_' . $event_id, []);
        } else {
            $ratings = get_post_meta($event_id, 'event_ratings', true) ?: [];
        }
        
        // Multi-layer duplicate prevention
        foreach ($ratings as $key => $existing) {
            $is_duplicate = false;
            
            // Check by user ID (logged in users)
            if ($user_id && $existing['user_id'] && $existing['user_id'] === $user_id) {
                $is_duplicate = true;
            }
            // Check by IP + fingerprint (anonymous users)
            elseif ($existing['ip'] === $user_ip && $existing['fingerprint'] === $fingerprint) {
                $is_duplicate = true;
            }
            // Check by session ID
            elseif ($existing['session_id'] === $session_id) {
                $is_duplicate = true;
            }
            
            if ($is_duplicate) {
                // Update existing rating instead of creating duplicate
                $ratings[$key]['rating'] = $rating;
                $ratings[$key]['timestamp'] = current_time('mysql');
                if (strpos($event_id, 'community_') === 0) {
                    update_option('tgk_community_ratings_' . $event_id, $ratings);
                } else {
                    update_post_meta($event_id, 'event_ratings', $ratings);
                }
                self::update_average_rating($event_id);
                self::log_rating_activity($event_id, $rating, 'updated', $user_ip);
                return true;
            }
        }
        
        // Add new rating
        $ratings[] = [
            'rating' => $rating,
            'ip' => $user_ip,
            'timestamp' => current_time('mysql'),
            'user_id' => $user_id,
            'session_id' => $session_id,
            'fingerprint' => $fingerprint,
            'user_agent' => sanitize_text_field($_SERVER['HTTP_USER_AGENT'] ?? 'unknown')
        ];
        
        // Save new rating
        if (strpos($event_id, 'community_') === 0) {
            update_option('tgk_community_ratings_' . $event_id, $ratings);
        } else {
            update_post_meta($event_id, 'event_ratings', $ratings);
        }
        self::update_average_rating($event_id);
        self::log_rating_activity($event_id, $rating, 'added', $user_ip);
        
        return true;
    }
    
    public static function get_average_rating($event_id) {
        if (strpos($event_id, 'community_') === 0) {
            return (float)get_option('tgk_community_rating_' . $event_id, 0);
        }
        return (float)get_post_meta($event_id, 'event_rating', true) ?: 0;
    }
    
    public static function get_rating_count($event_id) {
        if (strpos($event_id, 'community_') === 0) {
            $ratings = get_option('tgk_community_ratings_' . $event_id, []);
        } else {
            $ratings = get_post_meta($event_id, 'event_ratings', true) ?: [];
        }
        return count($ratings);
    }
    
    public static function user_has_rated($event_id, $user_ip = null) {
        $user_ip = $user_ip ?: self::get_real_ip();
        $user_id = get_current_user_id();
        $session_id = self::get_session_id();
        $fingerprint = self::get_browser_fingerprint();
        
        if (strpos($event_id, 'community_') === 0) {
            $ratings = get_option('tgk_community_ratings_' . $event_id, []);
        } else {
            $ratings = get_post_meta($event_id, 'event_ratings', true) ?: [];
        }
        
        foreach ($ratings as $rating) {
            // Check multiple identifiers
            if (($user_id && $rating['user_id'] && $rating['user_id'] === $user_id) ||
                ($rating['ip'] === $user_ip && $rating['fingerprint'] === $fingerprint) ||
                ($rating['session_id'] === $session_id)) {
                return $rating['rating'];
            }
        }
        
        return false;
    }
    
    public static function get_rating_stats($event_id) {
        if (strpos($event_id, 'community_') === 0) {
            $ratings = get_option('tgk_community_ratings_' . $event_id, []);
        } else {
            $ratings = get_post_meta($event_id, 'event_ratings', true) ?: [];
        }
        
        if (empty($ratings)) {
            return [
                'average' => 0,
                'count' => 0,
                'distribution' => [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0]
            ];
        }
        
        $distribution = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
        foreach ($ratings as $rating) {
            $star = (int)$rating['rating'];
            $distribution[$star]++;
        }
        
        return [
            'average' => self::get_average_rating($event_id),
            'count' => count($ratings),
            'distribution' => $distribution
        ];
    }
    
    private static function get_real_ip() {
        $ip_keys = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 'HTTP_X_CLUSTER_CLIENT_IP', 'HTTP_CLIENT_IP', 'REMOTE_ADDR'];
        
        foreach ($ip_keys as $key) {
            if (array_key_exists($key, $_SERVER) === true) {
                $ip = $_SERVER[$key];
                if (strpos($ip, ',') !== false) {
                    $ip = explode(',', $ip)[0];
                }
                $ip = trim($ip);
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }
        
        return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }
    
    private static function get_session_id() {
        if (!isset($_COOKIE['tgk_rating_session'])) {
            $id = wp_generate_uuid4();
            // Only set cookie if headers haven't been sent
            if (!headers_sent()) {
                setcookie('tgk_rating_session', $id, time() + 3600 * 24 * 365, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true);
            }
            $_COOKIE['tgk_rating_session'] = $id;
        }
        return sanitize_text_field($_COOKIE['tgk_rating_session']);
    }
    
    private static function get_browser_fingerprint() {
        $data = [
            sanitize_text_field($_SERVER['HTTP_USER_AGENT'] ?? ''),
            sanitize_text_field($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''),
            sanitize_text_field($_SERVER['HTTP_ACCEPT_ENCODING'] ?? ''),
            sanitize_text_field($_SERVER['HTTP_ACCEPT'] ?? '')
        ];
        
        return hash('sha256', implode('|', $data));
    }
    
    private static function log_rating_activity($event_id, $rating, $action, $ip) {
        $logs = get_option('tgk_rating_logs', []);
        
        $logs[] = [
            'event_id' => $event_id,
            'rating' => $rating,
            'action' => $action,
            'ip' => $ip,
            'timestamp' => current_time('mysql'),
            'user_id' => get_current_user_id()
        ];
        
        // Keep only last 1000 logs
        if (count($logs) > 1000) {
            $logs = array_slice($logs, -1000);
        }
        
        update_option('tgk_rating_logs', $logs);
    }
    
    private static function update_average_rating($event_id) {
        if (strpos($event_id, 'community_') === 0) {
            $ratings = get_option('tgk_community_ratings_' . $event_id, []);
        } else {
            $ratings = get_post_meta($event_id, 'event_ratings', true) ?: [];
        }
        
        if (empty($ratings)) {
            if (strpos($event_id, 'community_') === 0) {
                update_option('tgk_community_rating_' . $event_id, 0);
            } else {
                update_post_meta($event_id, 'event_rating', 0);
            }
            return;
        }
        
        $total = array_sum(array_column($ratings, 'rating'));
        $average = $total / count($ratings);
        
        if (strpos($event_id, 'community_') === 0) {
            update_option('tgk_community_rating_' . $event_id, round($average, 1));
        } else {
            update_post_meta($event_id, 'event_rating', round($average, 1));
        }
    }
}
?>