<?php
if (!defined('ABSPATH')) {
    throw new Exception('Direct access not allowed');
}

class EventTrackingApi {
    
    public function __construct() {
        add_action('wp_ajax_tgk_track_events', [$this, 'trackEvent']);
        add_action('wp_ajax_nopriv_tgk_track_events', [$this, 'trackEventPublic']);
    }
    
    public function trackEventPublic() {
        // Rate limiting for anonymous users
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $rate_limit_key = 'track_rate_limit_' . md5($ip);
        $requests = get_transient($rate_limit_key) ?: 0;
        
        if ($requests >= 10) {
            $this->logApiCall('track_event', ['ip' => $ip], false, 'Rate limit exceeded');
            $this->sendResponse(false, 'Too many requests. Please try again later.');
            return;
        }
        
        set_transient($rate_limit_key, $requests + 1, 300); // 5 minutes
        $this->trackEvent();
    }
    
    private function logApiCall($endpoint, $data, $success, $error = null, $response_time = null) {
        if (class_exists('MonitoringApi')) {
            $monitoring = new MonitoringApi();
            $monitoring->logApiCall($endpoint, $data, $success, $error, $response_time);
        }
    }
    
    public function trackEvent() {
        $start_time = microtime(true);
        $tracking_code = isset($_POST['tracking_code']) ? sanitize_text_field($_POST['tracking_code']) : '';
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        
        // Log API usage
        $this->logTrackApiUsage($tracking_code, $ip, 'attempt');
        
        try {
            if (empty($tracking_code)) {
                $this->logApiCall('track_event', ['tracking_code' => ''], false, 'Empty tracking code');
                $this->logTrackApiUsage($tracking_code, $ip, 'failed_empty');
                $this->sendResponse(false, 'Tracking code is required');
                return;
            }
            
            // Clean tracking code
            $tracking_code = strtoupper(str_replace(' ', '', $tracking_code));
            if (!str_starts_with($tracking_code, 'TGK')) {
                $tracking_code = 'TGK' . $tracking_code;
            }
            
            // Query events by tracking code
            $events = get_posts([
                'post_type' => 'event',
                'post_status' => ['pending', 'draft', 'publish', 'trash'],
                'meta_query' => [
                    [
                        'key' => 'tracking_code',
                        'value' => $tracking_code,
                        'compare' => '='
                    ]
                ],
                'numberposts' => 1
            ]);
            
            if (empty($events)) {
                $this->logApiCall('track_event', ['tracking_code' => $tracking_code], false, 'Event not found');
                $this->logTrackApiUsage($tracking_code, $ip, 'not_found');
                $this->sendResponse(false, 'No event found with this tracking code');
                return;
            }
            
            $event = $events[0];
            $submission_date = get_post_meta($event->ID, 'submission_date', true);
            $formatted_date = $submission_date ? date('M j, Y', strtotime($submission_date)) : '';
            
            $event_data = [
                'title' => $event->post_title,
                'status' => $this->getStatusText($event->post_status),
                'date' => $formatted_date,
                'tracking_code' => $tracking_code,
                'raw_status' => $event->post_status
            ];
            
            $response_time = round((microtime(true) - $start_time) * 1000);
            $this->logApiCall('track_event', ['tracking_code' => $tracking_code, 'event_id' => $event->ID], true, null, $response_time);
            $this->logTrackApiUsage($tracking_code, $ip, 'found', $event->ID);
            $this->sendResponse(true, [$event_data]);
            
        } catch (Throwable $e) {
            error_log('EventTrackingApi Error: ' . $e->getMessage() . ' in ' . $e->getFile() . ' on line ' . $e->getLine());
            $this->logApiCall('track_event', ['tracking_code' => $tracking_code ?? ''], false, $e->getMessage());
            $this->logTrackApiUsage($tracking_code ?? '', $ip, 'error');
            $this->sendResponse(false, 'An error occurred while tracking your event');
        }
    }
    
    private function logTrackApiUsage($tracking_code, $ip, $result, $event_id = null) {
        $logs = get_option('tgk_track_api_logs', []);
        $logs[] = [
            'timestamp' => current_time('mysql'),
            'tracking_code' => sanitize_text_field($tracking_code),
            'result' => sanitize_text_field($result),
            'event_id' => $event_id,
            'ip' => sanitize_text_field($ip),
            'user_agent' => sanitize_text_field($_SERVER['HTTP_USER_AGENT'] ?? 'unknown')
        ];
        
        // Keep only last 1000 entries
        if (count($logs) > 1000) {
            $logs = array_slice($logs, -1000);
        }
        
        update_option('tgk_track_api_logs', $logs);
    }
    
    private function getStatusText($status) {
        switch ($status) {
            case 'pending':
                return 'Submitted';
            case 'draft':
                return 'Under Review';
            case 'publish':
                return 'Approved';
            case 'trash':
                return 'Rejected';
            default:
                return 'Unknown';
        }
    }
    
    private function sendResponse($success, $data) {
        $response = ['success' => $success, 'data' => $data];
        
        // Log response for monitoring
        if (!$success && is_string($data)) {
            error_log('EventTrackingApi Error: ' . $data);
        }
        
        header('Content-Type: application/json');
        $json = json_encode($response);
        if ($json === false) {
            echo json_encode(['success' => false, 'data' => 'JSON encoding error']);
        } else {
            echo $json;
        }
        wp_die();
    }
}

new EventTrackingApi();
?>