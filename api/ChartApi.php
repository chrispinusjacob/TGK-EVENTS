<?php
if (!defined('ABSPATH')) {
    exit;
}

class ChartApi {
    
    public function __construct() {
        add_action('wp_ajax_get_chart_data', [$this, 'getChartData']);
    }
    
    public function getChartData() {
        if (!wp_verify_nonce($_POST['nonce'], 'admin_portal_action') || !current_user_can('edit_posts')) {
            wp_die(json_encode(['success' => false, 'data' => 'Access denied']));
        }
        
        $date_from = sanitize_text_field($_POST['date_from']);
        $date_to = sanitize_text_field($_POST['date_to']);
        $group_by = sanitize_text_field($_POST['group_by']);
        
        $data = [
            'labels' => $this->generateLabels($date_from, $date_to, $group_by),
            'growth_data' => $this->getGrowthData($date_from, $date_to, $group_by),
            'unsubscribe_data' => $this->getUnsubscribeData($date_from, $date_to, $group_by),
            'published_count' => wp_count_posts('event')->publish,
            'pending_count' => wp_count_posts('event')->pending,
            'draft_count' => wp_count_posts('event')->draft
        ];
        
        wp_die(json_encode(['success' => true, 'data' => $data]));
    }
    
    private function generateLabels($date_from, $date_to, $group_by) {
        $labels = [];
        $start = new DateTime($date_from);
        $end = new DateTime($date_to);
        
        switch ($group_by) {
            case 'hour':
                for ($h = 0; $h < 24; $h++) {
                    $labels[] = sprintf('%02d:00', $h);
                }
                break;
                
            case 'day':
                $current = clone $start;
                while ($current <= $end) {
                    $labels[] = $current->format('M j');
                    $current->add(new DateInterval('P1D'));
                }
                break;
                
            case 'week':
                $current = clone $start;
                $week = 1;
                while ($current <= $end) {
                    $labels[] = 'Week ' . $week;
                    $current->add(new DateInterval('P7D'));
                    $week++;
                }
                break;
                
            case 'month':
                $current = clone $start;
                while ($current <= $end) {
                    $labels[] = $current->format('M Y');
                    $current->add(new DateInterval('P1M'));
                }
                break;
        }
        
        return $labels;
    }
    
    private function getGrowthData($date_from, $date_to, $group_by) {
        $data = [];
        $start = new DateTime($date_from);
        $end = new DateTime($date_to);
        
        switch ($group_by) {
            case 'hour':
                for ($h = 0; $h < 24; $h++) {
                    $hour_start = $start->format('Y-m-d') . ' ' . sprintf('%02d:00:00', $h);
                    $hour_end = $start->format('Y-m-d') . ' ' . sprintf('%02d:59:59', $h);
                    $data[] = $this->getEventCount($hour_start, $hour_end);
                }
                break;
                
            case 'day':
                $current = clone $start;
                while ($current <= $end) {
                    $day_start = $current->format('Y-m-d 00:00:00');
                    $day_end = $current->format('Y-m-d 23:59:59');
                    $data[] = $this->getEventCount($day_start, $day_end);
                    $current->add(new DateInterval('P1D'));
                }
                break;
                
            case 'week':
                $current = clone $start;
                while ($current <= $end) {
                    $week_start = $current->format('Y-m-d 00:00:00');
                    $week_end = (clone $current)->add(new DateInterval('P6D'))->format('Y-m-d 23:59:59');
                    $data[] = $this->getEventCount($week_start, $week_end);
                    $current->add(new DateInterval('P7D'));
                }
                break;
                
            case 'month':
                $current = clone $start;
                while ($current <= $end) {
                    $month_start = $current->format('Y-m-01 00:00:00');
                    $month_end = $current->format('Y-m-t 23:59:59');
                    $data[] = $this->getEventCount($month_start, $month_end);
                    $current->add(new DateInterval('P1M'));
                }
                break;
        }
        
        return $data;
    }
    
    private function getEventCount($start, $end) {
        $events = get_posts([
            'post_type' => 'event',
            'post_status' => ['publish', 'pending', 'draft'],
            'posts_per_page' => -1,
            'date_query' => [
                'after' => $start,
                'before' => $end,
                'inclusive' => true
            ]
        ]);
        
        return count($events);
    }
    
    private function getUnsubscribeData($date_from, $date_to, $group_by) {
        $data = [];
        $start = new DateTime($date_from);
        $end = new DateTime($date_to);
        
        switch ($group_by) {
            case 'day':
                $current = clone $start;
                while ($current <= $end) {
                    $day_start = $current->format('Y-m-d 00:00:00');
                    $day_end = $current->format('Y-m-d 23:59:59');
                    $data[] = $this->getUnsubscribeCount($day_start, $day_end);
                    $current->add(new DateInterval('P1D'));
                }
                break;
                
            case 'week':
                $current = clone $start;
                while ($current <= $end) {
                    $week_start = $current->format('Y-m-d 00:00:00');
                    $week_end = (clone $current)->add(new DateInterval('P6D'))->format('Y-m-d 23:59:59');
                    $data[] = $this->getUnsubscribeCount($week_start, $week_end);
                    $current->add(new DateInterval('P7D'));
                }
                break;
                
            case 'month':
                $current = clone $start;
                while ($current <= $end) {
                    $month_start = $current->format('Y-m-01 00:00:00');
                    $month_end = $current->format('Y-m-t 23:59:59');
                    $data[] = $this->getUnsubscribeCount($month_start, $month_end);
                    $current->add(new DateInterval('P1M'));
                }
                break;
                
            default:
                $data[] = $this->getUnsubscribeCount($date_from, $date_to);
        }
        
        return $data;
    }
    
    private function getUnsubscribeCount($start, $end) {
        $subscribers = TGK_Subscription_Manager::get_subscribers();
        $count = 0;
        
        foreach ($subscribers as $subscriber) {
            if ($subscriber['status'] === 'inactive' && isset($subscriber['unsubscribed_date'])) {
                $unsub_date = $subscriber['unsubscribed_date'];
                if ($unsub_date >= $start && $unsub_date <= $end) {
                    $count++;
                }
            }
        }
        
        return $count;
    }
}

new ChartApi();
?>