<?php
/*
Template Name: Admin Portal
*/
if (!defined('ABSPATH')) {
    exit;
}

if (!is_user_logged_in()) {
    wp_redirect(home_url('/manage'));
    exit();
}

$current_user = wp_get_current_user();

if (!current_user_can('edit_posts')) {
    wp_redirect(home_url());
    exit;
}

$full_name = get_user_meta($current_user->ID, 'full_name', true);
if (empty($full_name)) {
    $full_name = $current_user->display_name;
}
$profile_image = get_avatar_url($current_user->ID, array('size' => 40));

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['_wpnonce']) || !wp_verify_nonce($_POST['_wpnonce'], 'admin_portal_action')) {
        $message = '<div class="alert error">Security check failed. Please try again.</div>';
        if (class_exists('TGK_Error_Handler')) {
            TGK_Error_Handler::log_error('Portal nonce verification failed', array('user_id' => $current_user->ID));
        }
    } else {
        if (isset($_POST['create_event'])) {
            $title = sanitize_text_field($_POST['event_title']);
            $description = wp_kses_post($_POST['event_description']);
            $event_date = sanitize_text_field($_POST['event_date']);
            $event_mode = sanitize_text_field($_POST['event_mode'] ?? 'online');
            $event_county = sanitize_text_field($_POST['event_county'] ?? '');
            $event_category = sanitize_text_field($_POST['event_category']);
            
            // Enhanced validation
            $event_link = esc_url_raw($_POST['event_link'] ?? '');
            
            if (empty($title) || strlen($title) < 5) {
                $message = '<div class="alert error">Event title must be at least 5 characters long.</div>';
            } elseif (empty($description) || strlen($description) < 20) {
                $message = '<div class="alert error">Event description must be at least 20 characters long.</div>';
            } elseif (empty($event_date) || !strtotime($event_date)) {
                $message = '<div class="alert error">Please provide a valid event date.</div>';
            } elseif (strtotime($event_date) < time()) {
                $message = '<div class="alert error">Event date cannot be in the past.</div>';
            } elseif (empty($event_category)) {
                $message = '<div class="alert error">Please select an event category.</div>';
            } elseif (($event_mode === 'physical' || $event_mode === 'hybrid') && empty($event_county)) {
                $message = '<div class="alert error">County is required for physical and hybrid events.</div>';
            } elseif (empty($event_link) || !filter_var($event_link, FILTER_VALIDATE_URL)) {
                $message = '<div class="alert error">Please provide a valid event registration URL.</div>';
            } else {
                $event_id = wp_insert_post([
                    'post_title' => $title,
                    'post_content' => $description,
                    'post_status' => 'publish',
                    'post_type' => 'event',
                    'post_author' => $current_user->ID
                ]);
                
                if ($event_id && !is_wp_error($event_id)) {
                    update_post_meta($event_id, 'event_date', $event_date);
                    update_post_meta($event_id, 'event_mode', $event_mode);
                    update_post_meta($event_id, 'event_county', $event_county);
                    update_post_meta($event_id, 'event_category', $event_category);
                    update_post_meta($event_id, 'event_link', $event_link);
                    update_post_meta($event_id, 'created_by_admin', true);
                    update_post_meta($event_id, 'organizer_email', $current_user->user_email);
                    update_post_meta($event_id, 'tracking_code', 'ADM-' . strtoupper(substr(uniqid(), -6)));
                    update_post_meta($event_id, 'creation_date', current_time('mysql'));
                    
                    if (!empty($_FILES['event_image']['name'])) {
                        // Validate image
                        $allowed_types = array('image/jpeg', 'image/png', 'image/gif', 'image/webp');
                        $max_size = 5 * 1024 * 1024; // 5MB
                        
                        if (!in_array($_FILES['event_image']['type'], $allowed_types)) {
                            $message = '<div class="alert error">Only JPEG, PNG, GIF, and WebP images are allowed.</div>';
                        } elseif ($_FILES['event_image']['size'] > $max_size) {
                            $message = '<div class="alert error">Image size must be less than 5MB.</div>';
                        } else {
                            require_once(ABSPATH . 'wp-admin/includes/image.php');
                            require_once(ABSPATH . 'wp-admin/includes/file.php');
                            require_once(ABSPATH . 'wp-admin/includes/media.php');
                            
                            $attachment_id = media_handle_upload('event_image', $event_id);
                            if (!is_wp_error($attachment_id)) {
                                set_post_thumbnail($event_id, $attachment_id);
                            } else {
                                if (class_exists('TGK_Error_Handler')) {
                                    TGK_Error_Handler::log_error('Image upload failed', array('error' => $attachment_id->get_error_message()));
                                }
                            }
                        }
                    }
                    
                    $message = '<div class="alert success">Event "' . esc_html($title) . '" created successfully.</div>';
                } else {
                    $message = '<div class="alert error">Failed to create event. Please try again.</div>';
                }
            }
        }
        
        if (isset($_POST['delete_event'])) {
            $event_id = intval($_POST['delete_event_id']);
            $event_title = get_the_title($event_id);
            
            // Verify the event exists and user has permission
            if (get_post($event_id) && get_post_type($event_id) === 'event') {
                // Force delete (bypass trash)
                $deleted = wp_delete_post($event_id, true);
                if ($deleted) {
                    $message = '<div class="alert success">Event "' . esc_html($event_title) . '" deleted successfully.</div>';
                } else {
                    $message = '<div class="alert error">Failed to delete event. Please try again.</div>';
                }
            } else {
                $message = '<div class="alert error">Event not found or invalid.</div>';
            }
        }
        
        if (isset($_POST['change_status'])) {
            $event_id = intval($_POST['change_status_id']);
            $new_status = sanitize_text_field($_POST['new_status']);
            $event_title = get_the_title($event_id);
            
            if (wp_update_post(['ID' => $event_id, 'post_status' => $new_status])) {
                $status_text = $new_status === 'publish' ? 'approved' : ($new_status === 'draft' ? 'under review' : 'rejected');
                $message = '<div class="alert success">Event "' . esc_html($event_title) . '" ' . $status_text . ' successfully.</div>';
            } else {
                $message = '<div class="alert error">Failed to update event status.</div>';
            }
        }
        
        if (isset($_POST['create_community'])) {
            $communities = get_option('tgk_communities', array());
            $new_community = array(
                'id' => uniqid(),
                'community_name' => sanitize_text_field($_POST['community_name']),
                'community_description' => sanitize_textarea_field($_POST['community_description']),
                'community_category' => sanitize_text_field($_POST['community_category']),
                'community_website' => esc_url_raw($_POST['community_website']),
                'community_twitter' => sanitize_text_field($_POST['community_twitter']),
                'community_linkedin' => esc_url_raw($_POST['community_linkedin']),
                'community_join_link' => esc_url_raw($_POST['community_join_link']),
                'created' => current_time('mysql')
            );
            $communities[] = $new_community;
            update_option('tgk_communities', $communities);
            $message = '<div class="alert success">Community created successfully.</div>';
        }
        
        if (isset($_POST['send_event_notifications'])) {
            // Get recent events
            $recent_events = get_posts([
                'post_type' => 'event',
                'post_status' => 'publish',
                'posts_per_page' => -1,
                'date_query' => [
                    'after' => '7 days ago'
                ],
                'orderby' => 'date',
                'order' => 'DESC'
            ]);
            
            if (!empty($recent_events)) {
                $emailManager = new TGK_Email_Manager();
                $total_sent = 0;
                $total_failed = 0;
                
                foreach ($recent_events as $event) {
                    $result = $emailManager->send_event_notification($event->ID);
                    if (is_array($result)) {
                        $total_sent += $result['sent'];
                        $total_failed += $result['failed'];
                    }
                }
                
                // Log email sending
                $email_logs = get_option('tgk_email_logs', []);
                $email_logs[] = [
                    'sent_at' => current_time('mysql'),
                    'total_events' => count($recent_events),
                    'total_subscribers' => TGK_Subscription_Manager::get_subscriber_count(),
                    'emails_sent' => $total_sent,
                    'emails_failed' => $total_failed
                ];
                update_option('tgk_email_logs', $email_logs);
                
                if ($total_failed == 0 && $total_sent > 0) {
                    $message = '<div class="alert success">Successfully sent ' . $total_sent . ' email notifications!</div>';
                } elseif ($total_sent > 0) {
                    $message = '<div class="alert error">Sent ' . $total_sent . ' emails, ' . $total_failed . ' failed. Check email settings.</div>';
                } else {
                    $message = '<div class="alert error">No emails were sent. Check if you have active subscribers or email configuration.</div>';
                }
            } else {
                $message = '<div class="alert error">No recent events found to send notifications for.</div>';
            }
        }
        
        if (isset($_POST['save_settings'])) {
            // Save portal settings
            update_option('tgk_events_per_page', intval($_POST['events_per_page']));
            update_option('tgk_auto_approve_events', isset($_POST['auto_approve_events']));
            update_option('tgk_notify_new_events', isset($_POST['notify_new_events']));
            update_option('tgk_notify_event_approved', isset($_POST['notify_event_approved']));
            update_option('tgk_weekly_digest', isset($_POST['weekly_digest']));
            update_option('tgk_notification_email', sanitize_email($_POST['notification_email']));
            update_option('tgk_max_image_size', intval($_POST['max_image_size']));
            update_option('tgk_enable_analytics', isset($_POST['enable_analytics']));
            update_option('tgk_enable_social_sharing', isset($_POST['enable_social_sharing']));
            update_option('tgk_cache_duration', intval($_POST['cache_duration']));
            update_option('tgk_maintenance_mode', isset($_POST['maintenance_mode']));
            update_option('tgk_debug_mode', isset($_POST['debug_mode']));
            
            $message = '<div class="alert success">Settings saved successfully.</div>';
        }
        
        if (isset($_POST['test_email_config'])) {
            $emailManager = new TGK_Email_Manager();
            if ($emailManager->test_email_config()) {
                $message = '<div class="alert success">Test email sent successfully! Check your admin email inbox.</div>';
            } else {
                $message = '<div class="alert error">Test email failed. Check your WordPress email configuration or server settings.</div>';
            }
        }
        
        if (isset($_POST['send_test_notification'])) {
            $subscribers = TGK_Subscription_Manager::get_subscribers();
            $active_subscribers = array_filter($subscribers, function($sub) { return $sub['status'] === 'active'; });
            
            if (!empty($active_subscribers)) {
                $sent = 0;
                $failed = 0;
                
                foreach ($active_subscribers as $subscriber) {
                    $result = wp_mail($subscriber['email'], 'Test Notification - TGK Events', '<p>This is a test notification to verify you can receive emails from TGK Events.</p>');
                    if ($result) {
                        $sent++;
                    } else {
                        $failed++;
                    }
                }
                
                $message = '<div class="alert success">Test sent to ' . $sent . ' subscribers. Failed: ' . $failed . '</div>';
            } else {
                $message = '<div class="alert error">No active subscribers found to send test to.</div>';
            }
        }
    }
}

$events = get_posts([
    'post_type' => 'event',
    'posts_per_page' => -1,
    'post_status' => array('publish', 'pending', 'draft'),
    'orderby' => 'date',
    'order' => 'DESC'
]);

// Get real event counts
$event_counts = wp_count_posts('event');
$pending_count = isset($event_counts->pending) ? (int)$event_counts->pending : 0;
$published_count = isset($event_counts->publish) ? (int)$event_counts->publish : 0;
$draft_count = isset($event_counts->draft) ? (int)$event_counts->draft : 0;
$total_events = $pending_count + $published_count + $draft_count;

// Get subscriber count directly from options
$subscribers = get_option('tgk_subscribers', []);
$subscriber_count = 0;
if (is_array($subscribers)) {
    foreach ($subscribers as $sub) {
        if (isset($sub['status']) && $sub['status'] === 'active') {
            $subscriber_count++;
        }
    }
}

// Debug: Check if we have any events at all
$all_events = get_posts([
    'post_type' => 'event',
    'post_status' => 'any',
    'posts_per_page' => -1
]);
$debug_total = count($all_events);

// If no events exist, create sample data for testing
if ($debug_total === 0 && current_user_can('manage_options')) {
    // Create a sample event for testing
    $sample_event = wp_insert_post([
        'post_title' => 'Sample Tech Meetup',
        'post_content' => 'This is a sample event for testing the dashboard.',
        'post_status' => 'publish',
        'post_type' => 'event',
        'post_author' => $current_user->ID
    ]);
    
    if ($sample_event) {
        update_post_meta($sample_event, 'event_date', date('Y-m-d H:i:s', strtotime('+1 week')));
        update_post_meta($sample_event, 'event_location', 'Nairobi, Kenya');
        update_post_meta($sample_event, 'event_category', 'Tech Meetups');
        
        // Refresh counts
        $event_counts = wp_count_posts('event');
        $pending_count = isset($event_counts->pending) ? (int)$event_counts->pending : 0;
        $published_count = isset($event_counts->publish) ? (int)$event_counts->publish : 0;
        $draft_count = isset($event_counts->draft) ? (int)$event_counts->draft : 0;
        $total_events = $pending_count + $published_count + $draft_count;
    }
}

// Don't add sample subscribers anymore

// Get recent events for email notifications
$recent_events = get_posts([
    'post_type' => 'event',
    'post_status' => 'publish',
    'posts_per_page' => -1,
    'date_query' => [
        'after' => '24 hours ago'
    ],
    'orderby' => 'date',
    'order' => 'DESC'
]);

?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Admin Dashboard – TGK Events</title>
  <link rel="stylesheet" href="https://pro.fontawesome.com/releases/v5.10.0/css/all.css">
  <link rel="stylesheet" href="<?php echo get_template_directory_uri(); ?>/assets/admin-base.css">
</head>
<body>
  <div class="admin-container">
    <div class="admin-sidebar">
      <h2>TGK Events</h2>
      <ul>
        <li><a href="#" class="nav-link active" data-section="dashboard"><i class="fas fa-home"></i> Dashboard</a></li>
        <li><a href="#" class="nav-link" data-section="event-management"><i class="fas fa-calendar"></i> Event Management</a></li>
        <li><a href="#" class="nav-link" data-section="community-management"><i class="fas fa-users"></i> Communities</a></li>
        <li><a href="#" class="nav-link" data-section="subscribers"><i class="fas fa-envelope"></i> Subscribers</a></li>
        <li><a href="#" class="nav-link" data-section="email-notifications"><i class="fas fa-paper-plane"></i> Email Notifications</a></li>
        <li><a href="#" class="nav-link" data-section="category-management"><i class="fas fa-tags"></i> Categories</a></li>
        <li><a href="#" class="nav-link" data-section="analytics"><i class="fas fa-chart-bar"></i> Analytics</a></li>
        <li><a href="#" class="nav-link" data-section="error-logs"><i class="fas fa-bug"></i> Error Logs</a></li>
        <li><a href="#" class="nav-link" data-section="monitoring"><i class="fas fa-chart-line"></i> Monitoring</a></li>
        <li><a href="#" class="nav-link" data-section="settings"><i class="fas fa-cogs"></i> Settings</a></li>
      </ul>
    </div>
    <div class="admin-main">
      <div class="admin-topbar">
        <div style="display: flex; align-items: center; gap: 15px;">
          <button id="sidebar-toggle" class="admin-sidebar-toggle">
            <i class="fas fa-bars"></i>
          </button>
          <h2>TGK Events Admin Portal</h2>
        </div>
        <div style="display: flex; align-items: center; gap: 10px;">
          <a href="<?php echo wp_logout_url(home_url()); ?>" class="admin-logout-btn">Logout</a>
          <img src="<?php echo esc_url($profile_image); ?>" alt="<?php echo esc_attr($full_name); ?>" class="admin-user-img" />
        </div>
      </div>
      <div class="admin-content-area">
        <?php if (!empty($message)) echo $message; ?>
      
      <div id="dashboard-content">
        <div class="dashboard-cards">
          <div class="dashboard-card">
            <div class="title">Total Events</div>
            <div class="value" id="total-events"><?php echo $total_events; ?></div>
          </div>
          <div class="dashboard-card">
            <div class="title">Published Events</div>
            <div class="value" id="published-events"><?php echo $published_count; ?></div>
          </div>
          <div class="dashboard-card">
            <div class="title">Pending Events</div>
            <div class="value" id="pending-events"><?php echo $pending_count; ?></div>
          </div>
          <div class="dashboard-card">
            <div class="title">Subscribers</div>
            <div class="value" id="subscriber-count"><?php echo $subscriber_count; ?></div>
          </div>
        </div>
        <div class="admin-chart-controls">
          <div class="admin-controls-row">
            <div class="admin-control-group">
              <label>Date Range:</label>
              <select id="date-range-preset">
                <option value="today">Today</option>
                <option value="yesterday">Yesterday</option>
                <option value="last7days" selected>Last 7 Days</option>
                <option value="lastweek">Last Week</option>
                <option value="last30days">Last 30 Days</option>
                <option value="thismonth">This Month</option>
                <option value="lastmonth">Previous Month</option>
                <option value="beginning">From Beginning</option>
                <option value="custom">Custom Range</option>
              </select>
            </div>
            <div class="admin-control-group custom-dates" style="display: none;">
              <label>From:</label>
              <input type="date" id="chart-date-from" value="<?php echo date('Y-m-01'); ?>">
            </div>
            <div class="admin-control-group custom-dates" style="display: none;">
              <label>To:</label>
              <input type="date" id="chart-date-to" value="<?php echo date('Y-m-d'); ?>">
            </div>
            <div class="admin-control-group">
              <label>Group by:</label>
              <select id="chart-group-by">
                <option value="hour">Hour</option>
                <option value="day" selected>Day</option>
                <option value="week">Week</option>
                <option value="month">Month</option>
              </select>
            </div>
          </div>
        </div>
        <div class="dashboard-charts">
          <div class="dashboard-chart">
            <h3>Event Growth</h3>
            <canvas id="eventChart"></canvas>
          </div>
          <div class="dashboard-chart">
            <h3>Event Status</h3>
            <canvas id="statusChart"></canvas>
          </div>
        </div>
      </div>
      
      <?php
      // Include all admin sections inside content area
      include get_template_directory() . '/admin-sections/event-management.php';
      include get_template_directory() . '/admin-sections/communities.php';
      include get_template_directory() . '/admin-sections/subscribers.php';
      include get_template_directory() . '/admin-sections/email-notifications.php';
      // Category Management Section
      if (!class_exists('TGK_Category_Manager')) {
          include get_template_directory() . '/classes/CategoryManager.php';
      }
      TGK_Category_Manager::render_category_management();
      include get_template_directory() . '/admin-sections/analytics.php';
      include get_template_directory() . '/admin-sections/error-logs.php';
      include get_template_directory() . '/admin-sections/monitoring.php';
      include get_template_directory() . '/admin-sections/settings.php';
      ?>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/chart.js@3.5.1/dist/chart.min.js"></script>
  <script>
    // Global variables for WordPress
    window.ajaxurl = '<?php echo admin_url('admin-ajax.php'); ?>';
    window.adminNonce = '<?php echo wp_create_nonce('admin_portal_action'); ?>';
    // Dashboard data
    window.dashboardData = {
      total_events: <?php echo $total_events; ?>,
      published_count: <?php echo $published_count; ?>,
      pending_count: <?php echo $pending_count; ?>,
      draft_count: <?php echo $draft_count; ?>,
      subscriber_count: <?php echo $subscriber_count; ?>
    };
    
    // Real-time update function
    function updateAllSections() {
      var btn = document.querySelectorAll('.refresh-btn');
      btn.forEach(function(b) {
        b.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        b.disabled = true;
      });
      
      fetch(ajaxurl, {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'action=get_admin_realtime_data'
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          var stats = data.data;
          var totalEl = document.getElementById('total-events');
          var publishedEl = document.getElementById('published-events');
          var pendingEl = document.getElementById('pending-events');
          var subscriberEl = document.getElementById('subscriber-count');
          
          if (totalEl) totalEl.textContent = stats.total_events;
          if (publishedEl) publishedEl.textContent = stats.published_count;
          if (pendingEl) pendingEl.textContent = stats.pending_count;
          if (subscriberEl) subscriberEl.textContent = stats.subscriber_count;
          
          // Update stats cards
          var statsCards = document.querySelectorAll('.stats-cards .card .value');
          if (statsCards[0]) statsCards[0].textContent = stats.subscriber_count;
          if (statsCards[1]) statsCards[1].textContent = stats.active_subscribers;
          if (statsCards[4]) statsCards[4].textContent = stats.category_count;
        }
        
        btn.forEach(function(b) {
          b.innerHTML = '<i class="fas fa-sync-alt"></i>';
          b.disabled = false;
        });
      });
    }
  </script>
  <script src="<?php echo get_template_directory_uri(); ?>/assets/admin-dashboard.js"></script>
</body>
</html>