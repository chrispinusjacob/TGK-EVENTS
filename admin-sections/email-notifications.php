<link rel="stylesheet" href="<?php echo get_template_directory_uri(); ?>/assets/email-notifications.css">
<div id="email-notifications" style="display: none;">
  <h3>Email Notifications</h3>
  
  <!-- Quick Stats -->
  <div class="stats-cards" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px;">
    <div class="card">
      <div class="title">Active Subscribers</div>
      <div class="value"><?php 
        $subscribers = TGK_Subscription_Manager::get_subscribers();
        $active = array_filter($subscribers, function($s) { return $s['status'] === 'active'; });
        echo count($active);
      ?></div>
    </div>
    <div class="card">
      <div class="title">Recent Events</div>
      <div class="value"><?php echo count($recent_events ?? []); ?></div>
    </div>
    <div class="card">
      <div class="title">Emails Sent Today</div>
      <div class="value"><?php 
        $email_logs = get_option('tgk_email_logs', []);
        $today_emails = array_filter($email_logs, function($log) {
          return date('Y-m-d', strtotime($log['sent_at'])) === date('Y-m-d');
        });
        echo array_sum(array_column($today_emails, 'emails_sent'));
      ?></div>
    </div>
    <div class="card">
      <div class="title">Success Rate</div>
      <div class="value"><?php 
        $total_sent = array_sum(array_column($email_logs, 'emails_sent'));
        $total_failed = array_sum(array_column($email_logs, 'emails_failed'));
        $rate = ($total_sent + $total_failed) > 0 ? round(($total_sent / ($total_sent + $total_failed)) * 100) : 100;
        echo $rate . '%';
      ?></div>
    </div>
  </div>

  <!-- Campaign Calendar -->  
  <div class="campaign-calendar" style="background: white; padding: 25px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 30px;">
    <h4 style="margin: 0 0 20px 0; color: #232F3E;">📅 Campaign Calendar & Checkpoints</h4>
    <div style="display: grid; grid-template-columns: 1fr 350px; gap: 25px;">
      <div id="calendar" style="background: #f8f9fa; border-radius: 8px; padding: 20px; min-height: 300px;"></div>
      <div>
        <div style="margin-bottom: 20px;">
          <h5 style="margin: 0 0 10px 0;">Campaign Checkpoints</h5>
          <div id="campaign-checkpoints" style="max-height: 200px; overflow-y: auto; border: 1px solid #e0e0e0; border-radius: 8px; padding: 10px;">
            <?php 
            $checkpoints = get_option('tgk_campaign_checkpoints', [
              ['date' => date('Y-m-d'), 'task' => 'Review subscriber list', 'completed' => false, 'type' => 'weekly'],
              ['date' => date('Y-m-d', strtotime('+2 days')), 'task' => 'Prepare weekly content', 'completed' => false, 'type' => 'weekly'],
              ['date' => date('Y-m-d', strtotime('+7 days')), 'task' => 'Send weekly campaign', 'completed' => false, 'type' => 'weekly']
            ]);
            foreach ($checkpoints as $index => $checkpoint): 
            ?>
              <div class="checkpoint-item" style="display: flex; align-items: center; gap: 10px; padding: 8px; margin-bottom: 8px; background: <?php echo $checkpoint['completed'] ? '#d4edda' : '#fff3cd'; ?>; border-radius: 6px; border-left: 3px solid <?php echo $checkpoint['completed'] ? '#28a745' : '#ffc107'; ?>;">
                <input type="checkbox" <?php echo $checkpoint['completed'] ? 'checked' : ''; ?> onchange="toggleCheckpoint(<?php echo $index; ?>)" style="margin: 0;">
                <div style="flex: 1;">
                  <div style="font-weight: 600; font-size: 0.9em; <?php echo $checkpoint['completed'] ? 'text-decoration: line-through; color: #666;' : ''; ?>"><?php echo esc_html($checkpoint['task']); ?></div>
                  <small style="color: #666;"><?php echo date('M j', strtotime($checkpoint['date'])); ?> • <?php echo ucfirst($checkpoint['type']); ?></small>
                </div>
                <button onclick="removeCheckpoint(<?php echo $index; ?>)" style="background: none; border: none; color: #dc3545; cursor: pointer; padding: 2px;">×</button>
              </div>
            <?php endforeach; ?>
          </div>
          <button onclick="addCheckpoint()" style="width: 100%; padding: 8px; background: #28a745; color: white; border: none; border-radius: 6px; cursor: pointer; margin-top: 10px; font-size: 0.9em;">
            <i class="fas fa-plus"></i> Add Checkpoint
          </button>
        </div>
        

      </div>
    </div>
  </div>

  <!-- Email Campaign Section -->
  <div class="email-campaign-section" style="background: white; padding: 25px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 30px;">
    <h4 style="margin: 0 0 20px 0; color: #232F3E;">📧 Send Email Campaign</h4>
    
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 25px;">
      <!-- Campaign Type -->
      <div>
        <label style="display: block; margin-bottom: 8px; font-weight: 600;">Campaign Type</label>
        <select id="campaign-type" onchange="updateCalendarForCampaign()" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;">
          <option value="daily">Daily Digest</option>
          <option value="weekly" selected>Weekly Roundup</option>
        </select>
      </div>
      
      <!-- Target Audience -->
      <div>
        <label style="display: block; margin-bottom: 8px; font-weight: 600;">Target Audience</label>
        <select id="target-audience" disabled style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; background: #f8f9fa; color: #6c757d;">
          <option value="daily">Daily Subscribers Only</option>
          <option value="weekly" selected>Weekly Subscribers Only</option>
        </select>
        <small style="color: #6c757d; font-size: 0.8em;">Automatically matches campaign type</small>
      </div>
    </div>
    
    <!-- Email Queue Status -->
    <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #17a2b8;">
      <h5 style="margin: 0 0 10px 0; color: #17a2b8;">📬 Email Queue Status</h5>
      <div id="queue-status">
        <?php 
        $queue = get_option('tgk_email_queue', []);
        $current_hour = date('Y-m-d H');
        $hourly_count = get_transient('tgk_emails_sent_' . $current_hour) ?: 0;
        $hourly_limit = 200;
        $remaining_capacity = $hourly_limit - $hourly_count;
        
        if (!empty($queue)) {
          $total_queued = array_sum(array_column($queue, function($item) { return count($item['subscribers']); }));
          echo '<p style="margin: 5px 0; color: #856404;"><strong>⏳ ' . count($queue) . ' campaigns queued</strong> (' . $total_queued . ' emails pending)</p>';
          echo '<p style="margin: 5px 0; color: #666; font-size: 0.9em;">Next processing: ' . date('g:i A', strtotime('+1 hour')) . '</p>';
        }
        
        echo '<p style="margin: 5px 0; color: #666;">📊 This hour: <strong>' . $hourly_count . '/200</strong> emails sent</p>';
        echo '<p style="margin: 5px 0; color: ' . ($remaining_capacity > 50 ? '#28a745' : ($remaining_capacity > 0 ? '#ffc107' : '#dc3545')) . ';">🔋 Remaining capacity: <strong>' . $remaining_capacity . '</strong> emails</p>';
        ?>
      </div>
    </div>
    
    <!-- Recipient Count Check -->
    <div style="text-align: center; margin: 20px 0;">
      <button onclick="checkRecipientCount()" class="btn" style="background: #17a2b8; color: white; padding: 10px 20px; border: none; border-radius: 8px; cursor: pointer;">
        <i class="fas fa-users"></i> Check Recipient Count
      </button>
      <div id="recipient-count-result" style="margin-top: 10px; padding: 10px; border-radius: 6px; display: none;"></div>
    </div>
    
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 25px;">
    </div>
    
    <!-- Event Selection -->
    <div style="margin-top: 20px;">
      <label style="display: block; margin-bottom: 8px; font-weight: 600;">Include Events (Future Only)</label>
      <div id="event-selection" style="max-height: 200px; overflow-y: auto; border: 1px solid #ddd; border-radius: 8px; padding: 15px;">
        <?php 
        $all_events = get_posts(['post_type' => 'event', 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'meta_value', 'meta_key' => 'event_date', 'order' => 'ASC']);
        $future_events = [];
        
        foreach ($all_events as $event) {
          $event_date = get_post_meta($event->ID, 'event_date', true);
          if (!empty($event_date) && !tgk_is_event_past($event_date)) {
            $future_events[] = $event;
          }
        }
        
        if (!empty($future_events)): 
        ?>
          <?php foreach ($future_events as $event): 
            $event_date = get_post_meta($event->ID, 'event_date', true);
          ?>
            <label style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px; padding: 10px; background: #f8f9fa; border-radius: 6px;">
              <input type="checkbox" name="selected_events[]" value="<?php echo $event->ID; ?>" checked>
              <div>
                <strong><?php echo esc_html($event->post_title); ?></strong>
                <br><small style="color: #666;"><?php echo $event_date ? date('M j, Y g:i A', strtotime($event_date)) : 'Date TBA'; ?></small>
              </div>
            </label>
          <?php endforeach; ?>
        <?php else: ?>
          <p style="color: #666; text-align: center; margin: 20px 0;">No upcoming events available</p>
        <?php endif; ?>
      </div>
    </div>
    
    <!-- Action Buttons -->
    <div style="display: flex; gap: 15px; margin-top: 25px; justify-content: center;">
      <button onclick="previewCampaign()" class="btn" style="background: #6c757d; color: white; padding: 12px 25px; border: none; border-radius: 8px; cursor: pointer;">
        <i class="fas fa-eye"></i> Preview Email
      </button>
      <button onclick="sendTestEmail()" class="btn" style="background: #17a2b8; color: white; padding: 12px 25px; border: none; border-radius: 8px; cursor: pointer;">
        <i class="fas fa-vial"></i> Send Test
      </button>
      <button onclick="sendCampaign()" class="btn" style="background: #28a745; color: white; padding: 12px 25px; border: none; border-radius: 8px; cursor: pointer;">
        <i class="fas fa-paper-plane"></i> Send Campaign
      </button>
    </div>
  </div>

  <!-- Template Previews -->
  <div class="template-previews" style="background: white; padding: 25px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 30px;">
    <h4 style="margin: 0 0 20px 0; color: #232F3E;">📋 Email Templates</h4>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px;">
      <button onclick="previewTemplate('welcome')" class="template-btn" style="padding: 15px; background: #28a745; color: white; border: none; border-radius: 8px; cursor: pointer;">
        <i class="fas fa-hand-wave"></i><br>Welcome
      </button>
      <button onclick="previewTemplate('daily')" class="template-btn" style="padding: 15px; background: #17a2b8; color: white; border: none; border-radius: 8px; cursor: pointer;">
        <i class="fas fa-sun"></i><br>Daily
      </button>
      <button onclick="previewTemplate('weekly')" class="template-btn" style="padding: 15px; background: #6f42c1; color: white; border: none; border-radius: 8px; cursor: pointer;">
        <i class="fas fa-calendar-week"></i><br>Weekly
      </button>
      <button onclick="previewTemplate('status')" class="template-btn" style="padding: 15px; background: #6c757d; color: white; border: none; border-radius: 8px; cursor: pointer;">
        <i class="fas fa-info-circle"></i><br>Status
      </button>
      <button onclick="previewTemplate('reminder')" class="template-btn" style="padding: 15px; background: #ffc107; color: #000; border: none; border-radius: 8px; cursor: pointer;">
        <i class="fas fa-bell"></i><br>Reminder
      </button>
    </div>
  </div>

  <!-- Email Campaign Analytics -->
  <div class="email-analytics" style="background: white; padding: 25px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 30px;">
    <h4 style="margin: 0 0 20px 0; color: #232F3E;">📧 Email Campaign Analytics</h4>
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 25px;">
      <div>
        <h5 style="margin: 0 0 15px 0; color: #17a2b8;">Click Sources</h5>
        <div id="click-sources" style="min-height: 150px; border: 1px solid #e0e0e0; border-radius: 8px; padding: 15px;">
          <?php 
          $clicks = get_option('tgk_email_clicks', []);
          if (!empty($clicks)) {
            $sources = [];
            foreach ($clicks as $click) {
              $source = $click['source'];
              $sources[$source] = ($sources[$source] ?? 0) + 1;
            }
            foreach ($sources as $source => $count) {
              echo '<div style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #f0f0f0;">';
              echo '<span>' . esc_html(ucwords(str_replace('_', ' ', $source))) . '</span>';
              echo '<strong>' . $count . ' clicks</strong>';
              echo '</div>';
            }
          } else {
            echo '<p style="color: #666; text-align: center; margin: 50px 0;">No email clicks tracked yet</p>';
          }
          ?>
        </div>
      </div>
      <div>
        <h5 style="margin: 0 0 15px 0; color: #17a2b8;">Top Clicked Events</h5>
        <div id="top-events" style="min-height: 150px; border: 1px solid #e0e0e0; border-radius: 8px; padding: 15px;">
          <?php 
          if (!empty($clicks)) {
            $events = [];
            foreach ($clicks as $click) {
              $event_id = $click['event_id'];
              $events[$event_id] = ($events[$event_id] ?? 0) + 1;
            }
            arsort($events);
            $top_events = array_slice($events, 0, 5, true);
            foreach ($top_events as $event_id => $count) {
              $title = get_the_title($event_id) ?: 'Unknown Event';
              echo '<div style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #f0f0f0;">';
              echo '<span style="flex: 1; margin-right: 10px;">' . esc_html($title) . '</span>';
              echo '<strong>' . $count . ' clicks</strong>';
              echo '</div>';
            }
          } else {
            echo '<p style="color: #666; text-align: center; margin: 50px 0;">No event clicks tracked yet</p>';
          }
          ?>
        </div>
      </div>
    </div>
    <div style="text-align: center; margin-top: 20px;">
      <button onclick="refreshAnalytics()" class="btn" style="background: #17a2b8; color: white; padding: 8px 15px; border: none; border-radius: 6px; cursor: pointer;">
        <i class="fas fa-sync-alt"></i> Refresh Analytics
      </button>
    </div>
  </div>

  <!-- Email Logs -->
  <div class="email-logs" style="background: white; padding: 25px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
      <h4 style="margin: 0; color: #232F3E;">📊 Email Campaign History</h4>
      <button onclick="clearEmailLogs()" class="btn" style="background: #dc3545; color: white; padding: 8px 15px; border: none; border-radius: 6px; cursor: pointer;">
        <i class="fas fa-trash"></i> Clear Logs
      </button>
    </div>
    
    <?php if (!empty($email_logs)): ?>
      <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse;">
          <thead>
            <tr style="background: #f8f9fa;">
              <th style="padding: 12px; text-align: left; border-bottom: 2px solid #dee2e6;">Date</th>
              <th style="padding: 12px; text-align: left; border-bottom: 2px solid #dee2e6;">Type</th>
              <th style="padding: 12px; text-align: left; border-bottom: 2px solid #dee2e6;">Recipients</th>
              <th style="padding: 12px; text-align: left; border-bottom: 2px solid #dee2e6;">Sent</th>
              <th style="padding: 12px; text-align: left; border-bottom: 2px solid #dee2e6;">Failed</th>
              <th style="padding: 12px; text-align: left; border-bottom: 2px solid #dee2e6;">Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach (array_slice(array_reverse($email_logs), 0, 10) as $log): ?>
              <tr>
                <td style="padding: 12px; border-bottom: 1px solid #dee2e6;"><?php echo date('M j, Y g:i A', strtotime($log['sent_at'])); ?></td>
                <td style="padding: 12px; border-bottom: 1px solid #dee2e6;">
                  <span style="background: #e9ecef; padding: 4px 8px; border-radius: 12px; font-size: 0.8em;">
                    <?php echo ucfirst($log['type'] ?? 'Newsletter'); ?>
                  </span>
                </td>
                <td style="padding: 12px; border-bottom: 1px solid #dee2e6;"><?php echo $log['total_subscribers']; ?></td>
                <td style="padding: 12px; border-bottom: 1px solid #dee2e6; color: #28a745; font-weight: bold;"><?php echo $log['emails_sent']; ?></td>
                <td style="padding: 12px; border-bottom: 1px solid #dee2e6; color: #dc3545; font-weight: bold;"><?php echo $log['emails_failed']; ?></td>
                <td style="padding: 12px; border-bottom: 1px solid #dee2e6;">
                  <?php if ($log['emails_failed'] == 0): ?>
                    <span style="background: #d4edda; color: #155724; padding: 4px 8px; border-radius: 12px; font-size: 0.8em;">✓ Success</span>
                  <?php elseif ($log['emails_sent'] > 0): ?>
                    <span style="background: #fff3cd; color: #856404; padding: 4px 8px; border-radius: 12px; font-size: 0.8em;">⚠ Partial</span>
                  <?php else: ?>
                    <span style="background: #f8d7da; color: #721c24; padding: 4px 8px; border-radius: 12px; font-size: 0.8em;">✗ Failed</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div style="text-align: center; padding: 40px; color: #666;">
        <i class="fas fa-envelope" style="font-size: 48px; margin-bottom: 15px; opacity: 0.5;"></i>
        <p>No email campaigns sent yet. Create your first campaign above!</p>
      </div>
    <?php endif; ?>
  </div>
</div>

<script>
function previewTemplate(type) {
  const previewWindow = window.open('', '_blank', 'width=800,height=600,scrollbars=yes');
  let emailHtml = '';
  
  const templates = {
    welcome: `<?php if(class_exists('TGK_Email_Templates')) { $email = TGK_Email_Templates::welcome('user@example.com', ['Web Development', 'AI & Machine Learning']); echo addslashes($email['body']); } ?>`,
    daily: `<?php if(class_exists('TGK_Email_Templates')) { $sample_events = [['post_title' => 'Daily Tech Meetup', 'post_content' => 'Join us for today\'s exciting tech discussion.', 'event_date' => date('Y-m-d H:i:s'), 'event_county' => 'Nairobi', 'event_mode' => 'physical', 'event_link' => '#']]; $email = TGK_Email_Templates::daily_digest($sample_events); echo addslashes($email['body']); } ?>`,
    weekly: `<?php if(class_exists('TGK_Email_Templates')) { $sample_events = [['post_title' => 'Weekly Tech Conference', 'post_content' => 'This week\'s featured tech event.', 'event_date' => date('Y-m-d H:i:s'), 'event_county' => 'Nairobi', 'event_mode' => 'online', 'event_link' => '#']]; $email = TGK_Email_Templates::weekly_roundup($sample_events); echo addslashes($email['body']); } ?>`,
    status: `<html><body style='font-family: Inter, sans-serif; background: #f0f0f0; padding: 20px;'><h1 style='text-align: center; margin-bottom: 30px;'>Status Email Templates Preview</h1><div style='max-width: 600px; margin: 0 auto 30px auto; background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.1);'><div style='background: #ffc107; padding: 30px; text-align: center;'><h1 style='color: white; margin: 0; font-size: 28px;'>⏳ Event Submission Received</h1></div><div style='padding: 30px;'><h2 style='color: #232F3E; margin: 0 0 20px 0;'>Sample Event Title</h2><p style='color: #666; margin-bottom: 25px; line-height: 1.6;'>Thank you for submitting your event to TGK Events! We have successfully received your submission and assigned it the tracking code below. Our team will review your event within 24 hours and notify you of any updates.</p><div style='background: #f8f9fb; padding: 20px; border-radius: 8px; margin: 25px 0; border-left: 4px solid #ffc107;'><p style='margin: 0; color: #232F3E;'><strong>📋 Tracking Code:</strong> <code style='background: rgba(0,0,0,0.1); padding: 4px 8px; border-radius: 4px; font-family: monospace;'>TGK12345678</code></p></div></div></div></body></html>`,
    reminder: `<?php if(class_exists('TGK_Email_Templates')) { $event_data = ['title' => 'Tech Meetup Tomorrow', 'date' => date('Y-m-d H:i:s', strtotime('+1 day')), 'location' => 'Nairobi, Kenya', 'link' => '#']; $email = TGK_Email_Templates::event_reminder($event_data); echo addslashes($email['body']); } ?>`
  };
  
  emailHtml = templates[type] || templates.weekly;
  
  previewWindow.document.write(emailHtml);
  previewWindow.document.close();
}

function previewCampaign() {
  const campaignType = document.getElementById('campaign-type').value;
  const selectedEvents = Array.from(document.querySelectorAll('input[name="selected_events[]"]:checked')).map(cb => cb.value);
  
  if (selectedEvents.length === 0) {
    alert('Please select at least one event to include in the campaign.');
    return;
  }
  
  previewTemplate(campaignType);
}

function sendTestEmail() {
  const campaignType = document.getElementById('campaign-type').value;
  const selectedEvents = Array.from(document.querySelectorAll('input[name="selected_events[]"]:checked')).map(cb => cb.value);
  
  if (selectedEvents.length === 0) {
    alert('Please select at least one event to include in the test email.');
    return;
  }
  
  const formData = new FormData();
  formData.append('action', 'send_test_email');
  formData.append('campaign_type', campaignType);
  formData.append('selected_events', selectedEvents.join(','));
  formData.append('nonce', '<?php echo wp_create_nonce('admin_portal_action'); ?>');
  
  const btn = event.target;
  const originalText = btn.innerHTML;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
  btn.disabled = true;
  
  fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
    method: 'POST',
    body: formData
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      showNotification('Test email sent successfully!', 'success');
    } else {
      showNotification('Failed to send test email: ' + data.data, 'error');
    }
  })
  .catch(error => {
    showNotification('Error sending test email: ' + error.message, 'error');
  })
  .finally(() => {
    btn.innerHTML = originalText;
    btn.disabled = false;
  });
}

function sendCampaign() {
  const campaignType = document.getElementById('campaign-type').value;
  const targetAudience = document.getElementById('target-audience').value;
  const selectedEvents = Array.from(document.querySelectorAll('input[name="selected_events[]"]:checked')).map(cb => cb.value);
  
  if (selectedEvents.length === 0) {
    alert('Please select at least one event to include in the campaign.');
    return;
  }
  
  if (!confirm(`Send ${campaignType} campaign to ${targetAudience} subscribers?`)) {
    return;
  }
  
  const formData = new FormData();
  formData.append('action', 'send_email_campaign');
  formData.append('campaign_type', campaignType);
  formData.append('target_audience', targetAudience);
  formData.append('selected_events', selectedEvents.join(','));
  formData.append('nonce', '<?php echo wp_create_nonce('admin_portal_action'); ?>');
  
  const btn = event.target;
  const originalText = btn.innerHTML;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
  btn.disabled = true;
  
  fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
    method: 'POST',
    body: formData
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      const message = data.data.message || `Campaign sent successfully! ${data.data.sent} emails sent, ${data.data.failed} failed.`;
      showNotification(message, 'success');
    } else {
      showNotification('Failed to send campaign: ' + data.data, 'error');
    }
  })
  .catch(error => {
    showNotification('Error sending campaign: ' + error.message, 'error');
  })
  .finally(() => {
    btn.innerHTML = originalText;
    btn.disabled = false;
  });
}

function clearEmailLogs() {
  if (!confirm('Clear all email logs? This cannot be undone.')) return;
  
  const formData = new FormData();
  formData.append('action', 'clear_email_logs');
  formData.append('nonce', '<?php echo wp_create_nonce('admin_portal_action'); ?>');
  
  fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
    method: 'POST',
    body: formData
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      showNotification('Email logs cleared successfully!', 'success');
      setTimeout(() => location.reload(), 1000);
    } else {
      showNotification('Failed to clear logs: ' + data.data, 'error');
    }
  });
}

function checkRecipientCount() {
  const campaignType = document.getElementById('campaign-type').value;
  const targetAudience = document.getElementById('target-audience').value;
  const selectedEvents = Array.from(document.querySelectorAll('input[name="selected_events[]"]:checked')).map(cb => cb.value);
  
  if (selectedEvents.length === 0) {
    showNotification('Please select at least one event first', 'error');
    return;
  }
  
  const btn = event.target;
  const originalText = btn.innerHTML;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Checking...';
  btn.disabled = true;
  
  const formData = new FormData();
  formData.append('action', 'check_recipient_count');
  formData.append('campaign_type', campaignType);
  formData.append('target_audience', targetAudience);
  formData.append('selected_events', selectedEvents.join(','));
  formData.append('nonce', '<?php echo wp_create_nonce('admin_portal_action'); ?>');
  
  fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
    method: 'POST',
    body: formData
  })
  .then(response => response.json())
  .then(data => {
    const resultDiv = document.getElementById('recipient-count-result');
    if (data.success) {
      const result = data.data;
      let recipientList = '';
      if (result.recipients && result.recipients.length > 0) {
        recipientList = '<div style="margin-top: 10px; max-height: 200px; overflow-y: auto; border: 1px solid #c3e6cb; border-radius: 4px; padding: 10px; background: #f8fff9;">';
        result.recipients.forEach(recipient => {
          recipientList += `<div style="display: flex; justify-content: space-between; padding: 5px 0; border-bottom: 1px solid #e9ecef;"><span><strong>${recipient.email}</strong></span><small>${recipient.categories} (${recipient.frequency})</small></div>`;
        });
        recipientList += '</div>';
      }
      
      resultDiv.innerHTML = `
        <div style="background: #d4edda; color: #155724; border: 1px solid #c3e6cb;">
          <strong>📧 ${result.total_recipients} people</strong> will receive this ${campaignType} campaign<br>
          <small>Categories: ${result.categories.join(', ') || 'All'} | Frequency: ${targetAudience === 'all' ? 'All frequencies' : targetAudience}</small>
          ${recipientList}
        </div>
      `;
      resultDiv.style.display = 'block';
    } else {
      resultDiv.innerHTML = `
        <div style="background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb;">
          <strong>⚠️ Error:</strong> ${data.data}
        </div>
      `;
      resultDiv.style.display = 'block';
    }
  })
  .catch(error => {
    const resultDiv = document.getElementById('recipient-count-result');
    resultDiv.innerHTML = `
      <div style="background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb;">
        <strong>⚠️ Error:</strong> ${error.message}
      </div>
    `;
    resultDiv.style.display = 'block';
  })
  .finally(() => {
    btn.innerHTML = originalText;
    btn.disabled = false;
  });
}

function showNotification(message, type) {
  const notification = document.createElement('div');
  notification.style.cssText = `
    position: fixed; top: 20px; right: 20px; z-index: 10000;
    padding: 15px 20px; border-radius: 8px; color: white;
    font-weight: 600; box-shadow: 0 4px 12px rgba(0,0,0,0.3);
    background: ${type === 'success' ? '#28a745' : '#dc3545'};
    transform: translateX(400px); transition: transform 0.3s ease;
  `;
  notification.textContent = message;
  
  document.body.appendChild(notification);
  
  setTimeout(() => notification.style.transform = 'translateX(0)', 100);
  setTimeout(() => {
    notification.style.transform = 'translateX(400px)';
    setTimeout(() => notification.remove(), 300);
  }, 4000);
  
  // Refresh queue status after notification
  setTimeout(() => refreshQueueStatus(), 1000);
}

function refreshQueueStatus() {
  fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: new URLSearchParams({
      action: 'get_queue_status',
      nonce: '<?php echo wp_create_nonce('admin_portal_action'); ?>'
    })
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      document.getElementById('queue-status').innerHTML = data.data;
    }
  })
  .catch(error => console.log('Queue status refresh failed:', error));
}

// Auto-refresh queue status every 30 seconds
setInterval(refreshQueueStatus, 30000);

// Calendar functionality
function initCalendar() {
  const calendar = document.getElementById('calendar');
  if (!calendar) return;
  
  const today = new Date();
  const currentMonth = today.getMonth();
  const currentYear = today.getFullYear();
  
  calendar.innerHTML = generateCalendarHTML(currentYear, currentMonth);
}

function generateCalendarHTML(year, month) {
  const firstDay = new Date(year, month, 1).getDay();
  const daysInMonth = new Date(year, month + 1, 0).getDate();
  const monthNames = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
  const campaignType = document.getElementById('campaign-type')?.value || 'weekly';
  
  let html = `<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
    <button onclick="changeMonth(-1)" style="background: none; border: none; font-size: 18px; cursor: pointer;">←</button>
    <h3 style="margin: 0;">${monthNames[month]} ${year}</h3>
    <button onclick="changeMonth(1)" style="background: none; border: none; font-size: 18px; cursor: pointer;">→</button>
  </div>`;
  
  html += `<div style="display: grid; grid-template-columns: repeat(7, 1fr); gap: 2px; text-align: center;">`;
  
  // Day headers
  const dayHeaders = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
  dayHeaders.forEach(day => {
    html += `<div style="padding: 8px; font-weight: bold; color: #666;">${day}</div>`;
  });
  
  // Empty cells for days before month starts
  for (let i = 0; i < firstDay; i++) {
    html += `<div style="padding: 8px;"></div>`;
  }
  
  // Days of the month
  for (let day = 1; day <= daysInMonth; day++) {
    const currentDate = new Date(year, month, day);
    const isToday = new Date().toDateString() === currentDate.toDateString();
    const isRelevantDay = isRelevantForCampaign(currentDate, campaignType);
    
    let dayStyle = 'padding: 8px; cursor: pointer; border-radius: 4px;';
    if (isToday) {
      dayStyle += ' background: #ff9900; color: white;';
    } else if (isRelevantDay) {
      dayStyle += ' background: #e8f5e8; border: 2px solid #28a745; color: #155724;';
    }
    
    html += `<div style="${dayStyle}" onclick="selectDate(${year}, ${month}, ${day})">${day}</div>`;
  }
  
  html += `</div>`;
  return html;
}

function isRelevantForCampaign(date, campaignType) {
  switch(campaignType) {
    case 'daily':
      return true; // Every day is relevant for daily
    case 'weekly':
      return date.getDay() === 1; // Mondays for weekly
    default:
      return false;
  }
}

function updateCalendarForCampaign() {
  const campaignType = document.getElementById('campaign-type').value;
  const targetAudience = document.getElementById('target-audience');
  
  // Auto-match audience with campaign type
  if (targetAudience) {
    targetAudience.value = campaignType;
  }
  
  const calendar = document.getElementById('calendar');
  if (calendar) {
    calendar.innerHTML = generateCalendarHTML(currentCalendarYear, currentCalendarMonth);
  }
  

}



let currentCalendarMonth = new Date().getMonth();
let currentCalendarYear = new Date().getFullYear();

function changeMonth(direction) {
  currentCalendarMonth += direction;
  if (currentCalendarMonth > 11) {
    currentCalendarMonth = 0;
    currentCalendarYear++;
  } else if (currentCalendarMonth < 0) {
    currentCalendarMonth = 11;
    currentCalendarYear--;
  }
  
  const calendar = document.getElementById('calendar');
  calendar.innerHTML = generateCalendarHTML(currentCalendarYear, currentCalendarMonth);
}

function selectDate(year, month, day) {
  const selectedDate = new Date(year, month, day);
  showNotification(`Selected: ${selectedDate.toLocaleDateString()}`, 'success');
}



function toggleCheckpoint(index) {
  const formData = new FormData();
  formData.append('action', 'toggle_checkpoint');
  formData.append('index', index);
  formData.append('nonce', '<?php echo wp_create_nonce('admin_portal_action'); ?>');
  
  fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
    method: 'POST',
    body: formData
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      showNotification('Checkpoint updated!', 'success');
    }
  });
}

function removeCheckpoint(index) {
  if (!confirm('Remove this checkpoint?')) return;
  
  const formData = new FormData();
  formData.append('action', 'remove_checkpoint');
  formData.append('index', index);
  formData.append('nonce', '<?php echo wp_create_nonce('admin_portal_action'); ?>');
  
  fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
    method: 'POST',
    body: formData
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      showNotification('Checkpoint removed!', 'success');
      setTimeout(() => location.reload(), 1000);
    }
  });
}

function addCheckpoint() {
  const modal = document.createElement('div');
  modal.style.cssText = 'position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000; display: flex; align-items: center; justify-content: center;';
  
  modal.innerHTML = `
    <div style="background: white; padding: 25px; border-radius: 12px; width: 350px;">
      <h3 style="margin: 0 0 15px 0;">Add Campaign Checkpoint</h3>
      <div style="margin-bottom: 12px;">
        <label style="display: block; margin-bottom: 5px; font-weight: 600;">Task:</label>
        <input type="text" id="checkpoint-task" placeholder="e.g., Review content drafts" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 6px;">
      </div>
      <div style="margin-bottom: 12px;">
        <label style="display: block; margin-bottom: 5px; font-weight: 600;">Date:</label>
        <input type="date" id="checkpoint-date" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 6px;">
      </div>
      <div style="margin-bottom: 15px;">
        <label style="display: block; margin-bottom: 5px; font-weight: 600;">Type:</label>
        <select id="checkpoint-type" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 6px;">
          <option value="daily">Daily</option>
          <option value="weekly">Weekly</option>
        </select>
      </div>
      <div style="display: flex; gap: 10px; justify-content: flex-end;">
        <button onclick="this.closest('div').parentElement.remove()" style="padding: 8px 15px; background: #6c757d; color: white; border: none; border-radius: 6px; cursor: pointer;">Cancel</button>
        <button onclick="saveCheckpoint(this)" style="padding: 8px 15px; background: #28a745; color: white; border: none; border-radius: 6px; cursor: pointer;">Add</button>
      </div>
    </div>
  `;
  
  document.body.appendChild(modal);
}

function saveCheckpoint(btn) {
  const task = document.getElementById('checkpoint-task').value;
  const date = document.getElementById('checkpoint-date').value;
  const type = document.getElementById('checkpoint-type').value;
  
  if (!task || !date) {
    alert('Please fill in all fields');
    return;
  }
  
  const formData = new FormData();
  formData.append('action', 'add_checkpoint');
  formData.append('task', task);
  formData.append('date', date);
  formData.append('type', type);
  formData.append('nonce', '<?php echo wp_create_nonce('admin_portal_action'); ?>');
  
  fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
    method: 'POST',
    body: formData
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      showNotification('Checkpoint added!', 'success');
      btn.closest('div').parentElement.remove();
      setTimeout(() => location.reload(), 1000);
    }
  });
}

// Initialize calendar when email notifications section is shown
const emailSection = document.getElementById('email-notifications');
if (emailSection) {
  const observer = new MutationObserver(function(mutations) {
    mutations.forEach(function(mutation) {
      if (mutation.type === 'attributes' && mutation.attributeName === 'style') {
        if (emailSection.style.display !== 'none') {
          setTimeout(initCalendar, 100);
        }
      }
    });
  });
  observer.observe(emailSection, { attributes: true });
}
</script>