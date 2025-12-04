<?php
if (!defined('ABSPATH')) {
    exit;
}

class DashboardApi {
    
    public function __construct() {
        add_action('wp_ajax_get_dashboard_data', [$this, 'getDashboardData']);
    }
    
    public function getDashboardData() {
        if (!$this->verifyNonce() || !$this->checkPermissions()) {
            return;
        }
        
        $data = [
            'total_events' => $this->getTotalEvents(),
            'published_count' => $this->getPublishedCount(),
            'pending_count' => $this->getPendingCount(),
            'draft_count' => $this->getDraftCount(),
            'subscriber_count' => $this->getSubscriberCount(),
            'growth_labels' => $this->getGrowthLabels(),
            'growth_data' => $this->getGrowthData(),
            'recent_activity' => $this->getRecentActivity()
        ];
        
        $this->sendResponse(true, $data);
    }
    
    private function getTotalEvents() {
        $counts = wp_count_posts('event');
        return $counts->publish + $counts->pending + $counts->draft;
    }
    
    private function getPublishedCount() {
        $counts = wp_count_posts('event');
        return $counts->publish;
    }
    
    private function getPendingCount() {
        $counts = wp_count_posts('event');
        return $counts->pending;
    }
    
    private function getDraftCount() {
        $counts = wp_count_posts('event');
        return $counts->draft;
    }
    
    private function getSubscriberCount() {
        return TGK_Subscription_Manager::get_subscriber_count();
    }
    
    private function getGrowthLabels() {
        $labels = [];
        for ($i = 5; $i >= 0; $i--) {
            $labels[] = date('M', strtotime("-$i months"));
        }
        return $labels;
    }
    
    private function getGrowthData() {
        $data = [];
        for ($i = 5; $i >= 0; $i--) {
            $start_date = date('Y-m-01', strtotime("-$i months"));
            $end_date = date('Y-m-t', strtotime("-$i months"));
            
            $events = get_posts([
                'post_type' => 'event',
                'post_status' => 'publish',
                'posts_per_page' => -1,
                'date_query' => [
                    'after' => $start_date,
                    'before' => $end_date,
                    'inclusive' => true
                ]
            ]);
            
            $data[] = count($events);
        }
        return $data;
    }
    
    private function getRecentActivity() {
        $recent_events = get_posts([
            'post_type' => 'event',
            'posts_per_page' => 5,
            'post_status' => ['publish', 'pending', 'draft'],
            'orderby' => 'date',
            'order' => 'DESC'
        ]);
        
        $activity = [];
        foreach ($recent_events as $event) {
            $activity[] = [
                'title' => $event->post_title,
                'status' => $event->post_status,
                'date' => get_the_date('M j, Y', $event->ID),
                'author' => get_the_author_meta('display_name', $event->post_author)
            ];
        }
        
        return $activity;
    }
    
    private function verifyNonce() {
        if (!wp_verify_nonce($_POST['nonce'], 'admin_portal_action')) {
            $this->sendResponse(false, 'Security check failed');
            return false;
        }
        return true;
    }
    
    private function checkPermissions() {
        if (!current_user_can('edit_posts')) {
            $this->sendResponse(false, 'Insufficient permissions');
            return false;
        }
        return true;
    }
    
    private function sendResponse($success, $data) {
        wp_die(json_encode(['success' => $success, 'data' => $data]));
    }
}

new DashboardApi();
?>