<?php
if (!defined('ABSPATH')) {
    exit;
}

class RatingApi {
    
    public function __construct() {
        add_action('wp_ajax_submit_rating', [$this, 'submitRating']);
        add_action('wp_ajax_nopriv_submit_rating', [$this, 'submitRatingPublic']);
    }
    
    public function submitRatingPublic() {
        // Rate limiting for anonymous users
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $rate_limit_key = 'rating_rate_limit_' . md5($ip);
        $requests = get_transient($rate_limit_key) ?: 0;
        
        if ($requests >= 5) {
            $this->logApiCall('submit_rating', ['ip' => $ip], false, 'Rate limit exceeded');
            wp_send_json_error('Too many rating attempts. Please try again later.');
            return;
        }
        
        set_transient($rate_limit_key, $requests + 1, 300); // 5 minutes
        $this->submitRating();
    }
    
    public function submitRating() {
        $start_time = microtime(true);
        
        try {
            $event_id = sanitize_text_field($_POST['event_id'] ?? '');
            $rating = (float)($_POST['rating'] ?? 0);
            
            if (empty($event_id) || $rating < 1 || $rating > 5) {
                $this->logApiCall('submit_rating', ['event_id' => $event_id], false, 'Invalid parameters');
                wp_send_json_error('Invalid rating data');
                return;
            }
            
            error_log('RatingApi: Attempting to add rating - Event ID: ' . $event_id . ', Rating: ' . $rating);
            
            $success = TGK_Rating_Tracker::add_rating($event_id, $rating);
            
            error_log('RatingApi: Rating add result: ' . ($success ? 'success' : 'failed'));
            
            if ($success) {
                $stats = TGK_Rating_Tracker::get_rating_stats($event_id);
                $response_time = round((microtime(true) - $start_time) * 1000);
                $this->logApiCall('submit_rating', ['event_id' => $event_id, 'rating' => $rating], true, null, $response_time);
                
                wp_send_json_success([
                    'average' => $stats['average'],
                    'count' => $stats['count'],
                    'user_rating' => $rating
                ]);
            } else {
                $this->logApiCall('submit_rating', ['event_id' => $event_id], false, 'Rating failed');
                wp_send_json_error('Failed to save rating');
            }
            
        } catch (Exception $e) {
            $response_time = round((microtime(true) - $start_time) * 1000);
            error_log('RatingApi Exception: ' . $e->getMessage() . ' in ' . $e->getFile() . ' on line ' . $e->getLine());
            $this->logApiCall('submit_rating', ['error' => 'exception'], false, $e->getMessage(), $response_time);
            wp_send_json_error('An error occurred: ' . $e->getMessage());
        }
    }
    
    private function logApiCall($endpoint, $data, $success, $error = null, $response_time = null) {
        if (class_exists('MonitoringApi')) {
            $monitoring = new MonitoringApi();
            $monitoring->logApiCall($endpoint, $data, $success, $error, $response_time);
        }
    }
}

new RatingApi();
?>