<?php
class TGK_Email_Templates {
    
    public static function welcome($subscriber_email, $categories) {
        $categories_text = implode(', ', $categories);
        return [
            'subject' => 'Welcome to TGK Events! 🎉',
            'body' => self::get_template('welcome', [
                'categories' => $categories_text
            ])
        ];
    }
    
    public static function daily_digest($events, $subscriber_email = '') {
        return [
            'subject' => 'Daily Tech Events - ' . date('M j, Y'),
            'body' => self::get_template('digest', [
                'title' => 'Today\'s Tech Events',
                'subtitle' => 'Don\'t miss these exciting opportunities',
                'events' => $events,
                'frequency' => 'daily',
                'subscriber_email' => $subscriber_email
            ])
        ];
    }
    
    public static function weekly_roundup($events, $subscriber_email = '') {
        return [
            'subject' => 'Weekly Tech Roundup - ' . date('M j, Y'),
            'body' => self::get_template('digest', [
                'title' => 'This Week\'s Tech Events',
                'subtitle' => 'Your weekly dose of tech community events',
                'events' => $events,
                'frequency' => 'weekly',
                'subscriber_email' => $subscriber_email
            ])
        ];
    }
    
    public static function monthly_highlights($events, $subscriber_email = '') {
        return [
            'subject' => 'Monthly Tech Highlights - ' . date('F Y'),
            'body' => self::get_template('digest', [
                'title' => 'This Month\'s Tech Highlights',
                'subtitle' => 'The best tech events happening this month',
                'events' => $events,
                'frequency' => 'monthly',
                'subscriber_email' => $subscriber_email
            ])
        ];
    }
    
    public static function submission_status($event_title, $status, $tracking_code, $organizer_email = null) {
        $status_messages = [
            'pending' => ['title' => 'Event Submission Received', 'message' => 'Thank you for submitting your event to TGK Events! We have successfully received your submission and assigned it the tracking code below. Our team will review your event within 24 hours and notify you of any updates.'],
            'draft' => ['title' => 'Event Under Review', 'message' => 'Your event is currently being reviewed by our moderation team. We are checking the details to ensure it meets our community guidelines and quality standards. You will receive another update once the review is complete.'],
            'publish' => ['title' => 'Event Approved & Live!', 'message' => 'Excellent news! Your event has been approved and is now live on TGK Events. Tech enthusiasts across Kenya can now discover and register for your event. This is your final notification - no further emails will be sent for this submission.'],
            'trash' => ['title' => 'Event Needs Revision', 'message' => 'Your event submission requires some modifications before it can be published. Please review our guidelines and submit a new event with the necessary updates. You can use the same tracking code to reference this submission.']
        ];
        
        return [
            'subject' => $status_messages[$status]['title'] . ' - ' . $event_title,
            'body' => self::get_template('status', [
                'event_title' => $event_title,
                'status' => $status,
                'status_title' => $status_messages[$status]['title'],
                'status_message' => $status_messages[$status]['message'],
                'tracking_code' => $tracking_code,
                'organizer_email' => $organizer_email
            ])
        ];
    }
    
    public static function event_reminder($event) {
        return [
            'subject' => 'Reminder: ' . $event['title'] . ' - Tomorrow!',
            'body' => self::get_template('reminder', [
                'event' => $event
            ])
        ];
    }
    
    private static function get_template($type, $data) {
        $base_style = "font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; background: #f8f9fb;";
        $container = "max-width: 600px; margin: 0 auto; background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.1);";
        $header = "background: linear-gradient(135deg, #ff9900 0%, #e68900 100%); padding: 30px; text-align: center;";
        $content = "padding: 30px;";
        $footer = "background: #232F3E; padding: 20px; text-align: center;";
        
        switch($type) {
            case 'welcome':
                return "<html><body style='$base_style'><div style='$container'><div style='$header'><h1 style='color: white; margin: 0; font-size: 28px;'>Welcome to TGK Events! 🎉</h1><p style='color: rgba(255,255,255,0.9); margin: 10px 0 0 0;'>Connecting Tech Minds Across Kenya</p></div><div style='$content'><h2 style='color: #232F3E; margin: 0 0 20px 0;'>Thank you for subscribing!</h2><p>You'll receive notifications about: <strong style='color: #ff9900;'>{$data['categories']}</strong></p><div style='background: #f8f9fb; padding: 25px; border-radius: 8px; margin: 25px 0; border-left: 4px solid #ff9900;'><h3 style='margin: 0 0 15px 0;'>What to expect:</h3><ul style='margin: 0; padding-left: 20px;'><li>🚀 Latest tech events in Kenya</li><li>💡 Networking opportunities</li><li>🎯 Events matching your interests</li><li>📅 Early access to registrations</li></ul></div><div style='text-align: center; margin: 30px 0;'><a href='" . home_url('/events') . "' style='background: #ff9900; color: white; padding: 15px 30px; text-decoration: none; border-radius: 50px; display: inline-block; font-weight: 600;'>Browse Events →</a></div></div><div style='$footer'><p style='margin: 0; font-size: 12px; color: rgba(255,255,255,0.7);'>Tech Group Kenya Events<br><a href='" . home_url('/unsubscribe') . "' style='color: #ff9900;'>Unsubscribe</a></p></div></div></body></html>";
                
            case 'digest':
                $events_html = '';
                $subscriber_email = $data['subscriber_email'] ?? '';
                foreach($data['events'] as $event) {
                    $event_date = isset($event['event_date']) ? date('M j, Y g:i A', strtotime($event['event_date'])) : 'Date TBA';
                    $event_location = $event['event_mode'] === 'online' ? 'Online' : ($event['event_county'] ?? 'Location TBA');
                    
                    // Use tracking URL if available, otherwise fallback to event link
                    $tracking_url = isset($event['tracking_url']) ? $event['tracking_url'] : $event['event_link'];
                    
                    $events_html .= "<div style='border: 1px solid #e1e5e9; border-radius: 8px; padding: 20px; margin-bottom: 20px;'><h3 style='color: #ff9900; margin: 0 0 10px 0;'>{$event['post_title']}</h3><p style='color: #666; margin-bottom: 15px;'>" . wp_trim_words($event['post_content'], 25) . "</p><p style='margin: 5px 0; color: #232F3E;'><strong>📅</strong> $event_date</p><p style='margin: 5px 0; color: #232F3E;'><strong>📍</strong> $event_location</p><div style='margin-top: 15px;'><a href='$tracking_url' style='background: #ff9900; color: white; padding: 10px 20px; text-decoration: none; border-radius: 25px; font-size: 14px; font-weight: 600;'>Register →</a></div></div>";
                }
                $subscriber_email = $data['subscriber_email'] ?? '';
                $token = $subscriber_email ? hash('sha256', $subscriber_email . get_option('tgk_unsubscribe_salt', wp_generate_password(32, false))) : '';
                $unsubscribe_url = $subscriber_email ? home_url('/unsubscribe/?email=' . urlencode($subscriber_email) . '&token=' . $token) : home_url('/unsubscribe');
                return "<html><body style='$base_style'><div style='$container'><div style='$header'><h1 style='color: white; margin: 0; font-size: 28px;'>{$data['title']}</h1><p style='color: rgba(255,255,255,0.9); margin: 5px 0 0 0;'>{$data['subtitle']}</p></div><div style='$content'><h2 style='color: #232F3E; margin: 0 0 25px 0;'>🚀 Featured Events</h2>$events_html</div><div style='$footer'><p style='margin: 0; font-size: 12px; color: rgba(255,255,255,0.7);'>Tech Group Kenya Events<br><a href='$unsubscribe_url' style='color: #ff9900;'>Unsubscribe</a> | <a href='" . home_url() . "' style='color: #ff9900;'>Visit Website</a></p></div></div></body></html>";
                
            case 'status':
                $status_colors = ['pending' => '#ffc107', 'draft' => '#6c757d', 'publish' => '#28a745', 'trash' => '#dc3545'];
                $status_icons = ['pending' => '⏳', 'draft' => '🔍', 'publish' => '✅', 'trash' => '❌'];
                $color = $status_colors[$data['status']];
                $icon = $status_icons[$data['status']];
                $final_notice = $data['status'] === 'publish' ? '<div style="background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin: 25px 0; border-left: 4px solid #28a745;"><p style="margin: 0; font-weight: 600;">📧 Final Notice: This is your last email for this event submission. No further notifications will be sent.</p></div>' : '';
                return "<html><body style='$base_style'><div style='$container'><div style='background: $color; padding: 30px; text-align: center;'><h1 style='color: white; margin: 0; font-size: 28px;'>$icon {$data['status_title']}</h1></div><div style='$content'><h2 style='color: #232F3E; margin: 0 0 20px 0;'>{$data['event_title']}</h2><p style='color: #666; margin-bottom: 25px; line-height: 1.6;'>{$data['status_message']}</p><div style='background: #f8f9fb; padding: 20px; border-radius: 8px; margin: 25px 0; border-left: 4px solid $color;'><p style='margin: 0; color: #232F3E;'><strong>📋 Tracking Code:</strong> <code style='background: rgba(0,0,0,0.1); padding: 4px 8px; border-radius: 4px; font-family: monospace;'>{$data['tracking_code']}</code></p></div>$final_notice<div style='text-align: center; margin: 30px 0;'><a href='" . home_url('/track') . "' style='background: $color; color: white; padding: 15px 30px; text-decoration: none; border-radius: 50px; display: inline-block; font-weight: 600;'>Track Status →</a></div></div><div style='$footer'><p style='margin: 0; font-size: 12px; color: rgba(255,255,255,0.7);'>Tech Group Kenya Events<br><a href='" . home_url() . "' style='color: #ff9900; text-decoration: none;'>Visit Website</a></p></div></div></body></html>";
                
            case 'reminder':
                $event = $data['event'];
                $event_date = date('l, M j, Y g:i A', strtotime($event['date']));
                return "<html><body style='$base_style'><div style='$container'><div style='$header'><h1 style='color: white; margin: 0; font-size: 28px;'>⏰ Event Reminder</h1><p style='color: rgba(255,255,255,0.9); margin: 5px 0 0 0;'>Don't miss out!</p></div><div style='$content'><h2 style='color: #232F3E; margin: 0 0 20px 0;'>Event Tomorrow!</h2><h3 style='color: #ff9900; margin: 0 0 15px 0;'>{$event['title']}</h3><p style='color: #666; margin-bottom: 25px;'>Don't forget! The event you showed interest in is happening tomorrow.</p><div style='background: #fff3cd; padding: 20px; border-radius: 8px; margin: 25px 0; border-left: 4px solid #ff9900;'><p style='margin: 0 0 10px 0; color: #232F3E;'><strong>📅 Date:</strong> $event_date</p><p style='margin: 0; color: #232F3E;'><strong>📍 Location:</strong> {$event['location']}</p></div><div style='text-align: center; margin: 30px 0;'><a href='{$event['link']}' style='background: #ff9900; color: white; padding: 15px 30px; text-decoration: none; border-radius: 50px; display: inline-block; font-weight: 600;'>Join Event →</a></div><p style='text-align: center; color: #666; font-size: 18px;'>See you there! 🚀</p></div><div style='$footer'><p style='margin: 0; font-size: 12px; color: rgba(255,255,255,0.7);'>Tech Group Kenya Events</p></div></div></body></html>";
        }
    }
}
?>