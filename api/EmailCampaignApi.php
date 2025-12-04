<?php
if (!defined('ABSPATH')) {
    exit;
}

class EmailCampaignApi {
    
    public function __construct() {
        add_action('wp_ajax_send_test_email', [$this, 'sendTestEmail']);
        add_action('wp_ajax_send_email_campaign', [$this, 'sendEmailCampaign']);
        add_action('wp_ajax_clear_email_logs', [$this, 'clearEmailLogs']);
        add_action('wp_ajax_check_recipient_count', [$this, 'checkRecipientCount']);
        add_action('wp_ajax_toggle_checkpoint', [$this, 'toggleCheckpoint']);
        add_action('wp_ajax_add_checkpoint', [$this, 'addCheckpoint']);
        add_action('wp_ajax_remove_checkpoint', [$this, 'removeCheckpoint']);
        add_action('wp_ajax_get_queue_status', [$this, 'getQueueStatus']);
        add_action('wp_ajax_get_email_analytics', [$this, 'getEmailAnalytics']);
        add_action('wp_ajax_get_email_analytics', [$this, 'getEmailAnalytics']);
    }
    
    public function sendTestEmail() {
        if (!wp_verify_nonce($_POST['nonce'], 'admin_portal_action') || !current_user_can('edit_posts')) {
            wp_die(json_encode(['success' => false, 'data' => 'Access denied']));
        }
        
        $campaign_type = sanitize_text_field($_POST['campaign_type']);
        $selected_events = explode(',', sanitize_text_field($_POST['selected_events']));
        $admin_email = get_option('admin_email');
        
        $events = $this->getEventData($selected_events);
        $email_data = $this->generateEmail($campaign_type, $events);
        
        $result = wp_mail($admin_email, $email_data['subject'], $email_data['body'], ['Content-Type: text/html; charset=UTF-8']);
        
        if ($result) {
            wp_die(json_encode(['success' => true, 'data' => 'Test email sent to ' . $admin_email]));
        } else {
            wp_die(json_encode(['success' => false, 'data' => 'Failed to send test email']));
        }
    }
    
    public function sendEmailCampaign() {
        if (!wp_verify_nonce($_POST['nonce'], 'admin_portal_action') || !current_user_can('edit_posts')) {
            wp_die(json_encode(['success' => false, 'data' => 'Access denied']));
        }
        
        $campaign_type = sanitize_text_field($_POST['campaign_type']);
        $target_audience = sanitize_text_field($_POST['target_audience']);
        $selected_events = explode(',', sanitize_text_field($_POST['selected_events']));
        
        $subscribers = $this->getTargetSubscribers($target_audience);
        $events = $this->getEventData($selected_events);
        
        // Filter subscribers by event categories
        $subscribers = $this->filterSubscribersByEventCategories($subscribers, $events);
        
        $email_data = $this->generateEmail($campaign_type, $events);
        
        $sent = 0;
        $failed = 0;
        
        // Rate limiting: 15 emails per minute, 200 per hour
        $batch_size = 15;
        $delay_seconds = 60;
        $hourly_limit = 200;
        $current_hour = date('Y-m-d H');
        $hourly_count = get_transient('tgk_emails_sent_' . $current_hour) ?: 0;
        
        // Queue remaining emails if limit reached
        if ($hourly_count >= $hourly_limit) {
            $this->queueRemainingEmails($campaign_type, $target_audience, $selected_events, $subscribers, $events);
            wp_die(json_encode(['success' => true, 'data' => ['sent' => 0, 'failed' => 0, 'message' => 'Hourly limit reached. ' . count($subscribers) . ' emails queued for next hour.']]));
        }
        
        $batches = array_chunk($subscribers, $batch_size);
        
        foreach ($batches as $batch_index => $batch) {
            // Check if we would exceed hourly limit
            if (($hourly_count + count($batch)) > $hourly_limit) {
                $remaining = $hourly_limit - $hourly_count;
                $batch = array_slice($batch, 0, $remaining);
            }
            
            foreach ($batch as $subscriber) {
                // Generate personalized email with tracking
                $personalized_email = $this->generateEmailWithTracking($campaign_type, $events, $subscriber['email']);
                
                // Anti-spam headers
                $headers = [
                    'Content-Type: text/html; charset=UTF-8',
                    'From: TGK Events <noreply@example.com>',
                    'X-Mailer: TGK Events System',
                    'List-Unsubscribe: <' . TGK_Unsubscribe_Manager::get_unsubscribe_url($subscriber['email']) . '>',
                    'Precedence: bulk'
                ];
                
                $result = wp_mail($subscriber['email'], $personalized_email['subject'], $personalized_email['body'], $headers);
                if ($result) {
                    $sent++;
                    $hourly_count++;
                } else {
                    $failed++;
                }
                
                // 3 second delay between individual emails for safety
                sleep(3);
            }
            
            // Update hourly counter
            set_transient('tgk_emails_sent_' . $current_hour, $hourly_count, HOUR_IN_SECONDS);
            
            // Stop if we've reached hourly limit
            if ($hourly_count >= $hourly_limit) {
                break;
            }
            
            // 1 minute delay between batches (except last batch)
            if ($batch_index < count($batches) - 1) {
                sleep($delay_seconds);
            }
        }
        
        // Queue remaining emails if we hit the limit
        $remaining_subscribers = [];
        $total_processed = 0;
        foreach ($batches as $batch_index => $batch) {
            if ($batch_index * $batch_size < $sent + $failed) {
                $total_processed += count($batch);
            } else {
                $remaining_subscribers = array_merge($remaining_subscribers, array_slice($subscribers, $total_processed));
                break;
            }
        }
        
        if (!empty($remaining_subscribers)) {
            $this->queueRemainingEmails($campaign_type, $target_audience, $selected_events, $remaining_subscribers, $events);
        }
        
        // Log campaign
        $email_logs = get_option('tgk_email_logs', []);
        $email_logs[] = [
            'sent_at' => current_time('mysql'),
            'type' => $campaign_type,
            'total_events' => count($events),
            'total_subscribers' => count($subscribers),
            'emails_sent' => $sent,
            'emails_failed' => $failed,
            'queued' => count($remaining_subscribers)
        ];
        update_option('tgk_email_logs', $email_logs);
        
        $message = "Campaign completed: {$sent} sent, {$failed} failed";
        if (!empty($remaining_subscribers)) {
            $message .= ". " . count($remaining_subscribers) . " emails queued for next hour.";
        }
        
        wp_die(json_encode(['success' => true, 'data' => ['sent' => $sent, 'failed' => $failed, 'message' => $message]]));
    }
    
    private function queueRemainingEmails($campaign_type, $target_audience, $selected_events, $subscribers, $events) {
        $queue = get_option('tgk_email_queue', []);
        $queue[] = [
            'campaign_type' => $campaign_type,
            'target_audience' => $target_audience,
            'selected_events' => $selected_events,
            'subscribers' => $subscribers,
            'events' => $events,
            'queued_at' => current_time('mysql'),
            'scheduled_for' => date('Y-m-d H:i:s', strtotime('+1 hour'))
        ];
        update_option('tgk_email_queue', $queue);
        
        // Schedule processing if not already scheduled
        if (!wp_next_scheduled('tgk_process_email_queue')) {
            wp_schedule_event(strtotime('+1 hour'), 'hourly', 'tgk_process_email_queue');
        }
    }
    
    public function processEmailQueue() {
        $queue = get_option('tgk_email_queue', []);
        if (empty($queue)) return;
        
        $current_hour = date('Y-m-d H');
        $hourly_count = get_transient('tgk_emails_sent_' . $current_hour) ?: 0;
        $hourly_limit = 200;
        
        if ($hourly_count >= $hourly_limit) return; // Still at limit
        
        $processed_queue = [];
        foreach ($queue as $index => $queued_campaign) {
            if (strtotime($queued_campaign['scheduled_for']) <= time()) {
                // Process this queued campaign
                $remaining_capacity = $hourly_limit - $hourly_count;
                $subscribers_to_send = array_slice($queued_campaign['subscribers'], 0, $remaining_capacity);
                
                $sent = $this->sendQueuedEmails($queued_campaign, $subscribers_to_send);
                $hourly_count += $sent;
                
                // Update queue - remove sent subscribers
                if (count($queued_campaign['subscribers']) > $remaining_capacity) {
                    $queued_campaign['subscribers'] = array_slice($queued_campaign['subscribers'], $remaining_capacity);
                    $queued_campaign['scheduled_for'] = date('Y-m-d H:i:s', strtotime('+1 hour'));
                    $processed_queue[] = $queued_campaign;
                }
                
                set_transient('tgk_emails_sent_' . $current_hour, $hourly_count, HOUR_IN_SECONDS);
                
                if ($hourly_count >= $hourly_limit) break;
            } else {
                $processed_queue[] = $queued_campaign;
            }
        }
        
        update_option('tgk_email_queue', $processed_queue);
    }
    
    private function sendQueuedEmails($campaign, $subscribers) {
        $sent = 0;
        foreach ($subscribers as $subscriber) {
            $personalized_email = $this->generateEmailWithTracking($campaign['campaign_type'], $campaign['events'], $subscriber['email']);
            
            $headers = [
                'Content-Type: text/html; charset=UTF-8',
                'From: TGK Events <noreply@example.com>',
                'X-Mailer: TGK Events System',
                'List-Unsubscribe: <' . TGK_Unsubscribe_Manager::get_unsubscribe_url($subscriber['email']) . '>',
                'Precedence: bulk'
            ];
            
            if (wp_mail($subscriber['email'], $personalized_email['subject'], $personalized_email['body'], $headers)) {
                $sent++;
            }
            
            sleep(3); // Rate limiting
        }
        return $sent;
    }
    
    public function clearEmailLogs() {
        if (!wp_verify_nonce($_POST['nonce'], 'admin_portal_action') || !current_user_can('edit_posts')) {
            wp_die(json_encode(['success' => false, 'data' => 'Access denied']));
        }
        
        delete_option('tgk_email_logs');
        wp_die(json_encode(['success' => true, 'data' => 'Email logs cleared']));
    }
    
    public function checkRecipientCount() {
        if (!wp_verify_nonce($_POST['nonce'], 'admin_portal_action') || !current_user_can('edit_posts')) {
            wp_die(json_encode(['success' => false, 'data' => 'Access denied']));
        }
        
        $target_audience = sanitize_text_field($_POST['target_audience']);
        $selected_events = explode(',', sanitize_text_field($_POST['selected_events']));
        
        $subscribers = $this->getTargetSubscribers($target_audience);
        $events = $this->getEventData($selected_events);
        
        // Filter subscribers by event categories
        $filtered_subscribers = $this->filterSubscribersByEventCategories($subscribers, $events);
        
        // Get unique categories from events
        $categories = [];
        foreach ($events as $event) {
            $category = get_post_meta($event['ID'] ?? 0, 'event_category', true);
            if ($category && !in_array($category, $categories)) {
                $categories[] = $category;
            }
        }
        
        // Get detailed recipient info
        $recipient_details = [];
        foreach ($filtered_subscribers as $subscriber) {
            $subscriber_categories = array_map(function($cat) {
                return html_entity_decode(trim($cat), ENT_QUOTES, 'UTF-8');
            }, $subscriber['categories'] ?? []);
            
            $recipient_details[] = [
                'email' => $subscriber['email'],
                'categories' => empty($subscriber_categories) || in_array('all', $subscriber_categories) ? 'All Categories' : implode(', ', $subscriber_categories),
                'frequency' => $subscriber['frequency'] ?? 'weekly'
            ];
        }
        
        wp_die(json_encode([
            'success' => true, 
            'data' => [
                'total_recipients' => count($filtered_subscribers),
                'categories' => $categories,
                'frequency_filter' => $target_audience,
                'recipients' => $recipient_details
            ]
        ]));
    }
    
    private function getTargetSubscribers($target_audience) {
        $subscribers = TGK_Subscription_Manager::get_subscribers();
        
        // Filter by status - only active subscribers
        $active_subscribers = array_filter($subscribers, function($s) { 
            return $s['status'] === 'active'; 
        });
        
        // Filter by frequency
        if ($target_audience !== 'all') {
            $active_subscribers = array_filter($active_subscribers, function($s) use ($target_audience) {
                $subscriber_frequency = $s['frequency'] ?? 'weekly';
                return $subscriber_frequency === $target_audience;
            });
        }
        
        return $active_subscribers;
    }
    
    private function filterSubscribersByEventCategories($subscribers, $events) {
        $event_categories = [];
        foreach ($events as $event) {
            $category = get_post_meta($event['ID'] ?? 0, 'event_category', true);
            if ($category) {
                // Normalize event category - decode HTML entities
                $event_categories[] = html_entity_decode(trim($category), ENT_QUOTES, 'UTF-8');
            }
        }
        
        if (empty($event_categories)) {
            return $subscribers; // No category filtering if no event categories
        }
        
        return array_filter($subscribers, function($subscriber) use ($event_categories) {
            $subscriber_categories = $subscriber['categories'] ?? [];
            
            // Normalize subscriber categories - decode HTML entities
            $normalized_subscriber_categories = array_map(function($cat) {
                return html_entity_decode(trim($cat), ENT_QUOTES, 'UTF-8');
            }, $subscriber_categories);
            
            // If subscriber selected 'all' categories or has empty categories, send everything
            if (in_array('all', $normalized_subscriber_categories) || empty($subscriber_categories)) {
                return true;
            }
            
            // Check if subscriber is interested in any of the event categories (case-insensitive)
            $normalized_event_categories = array_map('strtolower', $event_categories);
            $normalized_subscriber_lower = array_map('strtolower', $normalized_subscriber_categories);
            
            return !empty(array_intersect($normalized_subscriber_lower, $normalized_event_categories));
        });
    }
    
    private function getEventData($event_ids) {
        $events = [];
        foreach ($event_ids as $event_id) {
            $event = get_post($event_id);
            if ($event) {
                $events[] = [
                    'ID' => $event->ID,
                    'post_title' => $event->post_title,
                    'post_content' => wp_trim_words($event->post_content, 30),
                    'event_date' => get_post_meta($event->ID, 'event_date', true),
                    'event_county' => get_post_meta($event->ID, 'event_county', true),
                    'event_mode' => get_post_meta($event->ID, 'event_mode', true),
                    'event_link' => get_post_meta($event->ID, 'event_link', true)
                ];
            }
        }
        return $events;
    }
    
    private function generateEmail($campaign_type, $events, $subscriber_email = '') {
        if (!class_exists('TGK_Email_Templates')) {
            return ['subject' => 'TGK Events Newsletter', 'body' => 'Email template not available'];
        }
        
        switch ($campaign_type) {
            case 'daily':
                return TGK_Email_Templates::daily_digest($events, $subscriber_email);
            case 'weekly':
                return TGK_Email_Templates::weekly_roundup($events, $subscriber_email);
            case 'monthly':
                return TGK_Email_Templates::monthly_highlights($events, $subscriber_email);
            default:
                return TGK_Email_Templates::weekly_roundup($events, $subscriber_email);
        }
    }
    
    private function generateEmailWithTracking($campaign_type, $events, $subscriber_email = '') {
        // Add tracking parameters to events
        foreach ($events as &$event) {
            if (class_exists('EmailTrackingApi') && isset($event['ID'])) {
                $event['tracking_url'] = EmailTrackingApi::generate_tracking_url($event['ID'], $campaign_type . '_campaign', $subscriber_email);
            }
        }
        
        return $this->generateEmail($campaign_type, $events, $subscriber_email);
    }
    
    public function toggleCheckpoint() {
        if (!wp_verify_nonce($_POST['nonce'], 'admin_portal_action') || !current_user_can('edit_posts')) {
            wp_die(json_encode(['success' => false, 'data' => 'Access denied']));
        }
        
        $index = intval($_POST['index']);
        $checkpoints = get_option('tgk_campaign_checkpoints', []);
        
        if (isset($checkpoints[$index])) {
            $checkpoints[$index]['completed'] = !$checkpoints[$index]['completed'];
            update_option('tgk_campaign_checkpoints', $checkpoints);
            wp_die(json_encode(['success' => true]));
        }
        
        wp_die(json_encode(['success' => false, 'data' => 'Checkpoint not found']));
    }
    
    public function addCheckpoint() {
        if (!wp_verify_nonce($_POST['nonce'], 'admin_portal_action') || !current_user_can('edit_posts')) {
            wp_die(json_encode(['success' => false, 'data' => 'Access denied']));
        }
        
        $task = sanitize_text_field($_POST['task']);
        $date = sanitize_text_field($_POST['date']);
        $type = sanitize_text_field($_POST['type']);
        
        $checkpoints = get_option('tgk_campaign_checkpoints', []);
        $checkpoints[] = [
            'date' => $date,
            'task' => $task,
            'type' => $type,
            'completed' => false
        ];
        
        update_option('tgk_campaign_checkpoints', $checkpoints);
        wp_die(json_encode(['success' => true]));
    }
    
    public function removeCheckpoint() {
        if (!wp_verify_nonce($_POST['nonce'], 'admin_portal_action') || !current_user_can('edit_posts')) {
            wp_die(json_encode(['success' => false, 'data' => 'Access denied']));
        }
        
        $index = intval($_POST['index']);
        $checkpoints = get_option('tgk_campaign_checkpoints', []);
        
        if (isset($checkpoints[$index])) {
            unset($checkpoints[$index]);
            $checkpoints = array_values($checkpoints); // Re-index array
            update_option('tgk_campaign_checkpoints', $checkpoints);
            wp_die(json_encode(['success' => true]));
        }
        
        wp_die(json_encode(['success' => false, 'data' => 'Checkpoint not found']));
    }
    
    public function getQueueStatus() {
        if (!wp_verify_nonce($_POST['nonce'], 'admin_portal_action') || !current_user_can('edit_posts')) {
            wp_die(json_encode(['success' => false, 'data' => 'Access denied']));
        }
        
        $queue = get_option('tgk_email_queue', []);
        $current_hour = date('Y-m-d H');
        $hourly_count = get_transient('tgk_emails_sent_' . $current_hour) ?: 0;
        $hourly_limit = 200;
        $remaining_capacity = $hourly_limit - $hourly_count;
        
        $status_html = '';
        
        if (!empty($queue)) {
            $total_queued = 0;
            foreach ($queue as $item) {
                $total_queued += count($item['subscribers']);
            }
            $status_html .= '<p style="margin: 5px 0; color: #856404;"><strong>⏳ ' . count($queue) . ' campaigns queued</strong> (' . $total_queued . ' emails pending)</p>';
            $status_html .= '<p style="margin: 5px 0; color: #666; font-size: 0.9em;">Next processing: ' . date('g:i A', strtotime('+1 hour')) . '</p>';
        }
        
        $status_html .= '<p style="margin: 5px 0; color: #666;">📊 This hour: <strong>' . $hourly_count . '/200</strong> emails sent</p>';
        $color = $remaining_capacity > 50 ? '#28a745' : ($remaining_capacity > 0 ? '#ffc107' : '#dc3545');
        $status_html .= '<p style="margin: 5px 0; color: ' . $color . ';">🔋 Remaining capacity: <strong>' . $remaining_capacity . '</strong> emails</p>';
        
        wp_die(json_encode(['success' => true, 'data' => $status_html]));
    }
    
    public function getEmailAnalytics() {
        if (!wp_verify_nonce($_POST['nonce'], 'admin_portal_action') || !current_user_can('edit_posts')) {
            wp_die(json_encode(['success' => false, 'data' => 'Access denied']));
        }
        
        $email_clicks = get_option('tgk_email_clicks', []);
        
        // Group by source
        $sources = [];
        $events = [];
        
        foreach ($email_clicks as $click) {
            $source = $click['source'];
            $sources[$source] = ($sources[$source] ?? 0) + 1;
            
            $event_id = $click['event_id'];
            $event_title = get_the_title($event_id) ?: 'Unknown Event';
            $events[$event_title] = ($events[$event_title] ?? 0) + 1;
        }
        
        // Sort events by clicks
        arsort($events);
        $events = array_slice($events, 0, 5, true);
        
        wp_die(json_encode([
            'success' => true, 
            'data' => [
                'sources' => $sources,
                'events' => $events
            ]
        ]));
    }
}

new EmailCampaignApi();

// Schedule email queue processing
add_action('tgk_process_email_queue', function() {
    $api = new EmailCampaignApi();
    $api->processEmailQueue();
});

// Initialize queue processing on theme load
add_action('init', function() {
    if (!wp_next_scheduled('tgk_process_email_queue')) {
        wp_schedule_event(time() + 3600, 'hourly', 'tgk_process_email_queue');
    }
});
?>