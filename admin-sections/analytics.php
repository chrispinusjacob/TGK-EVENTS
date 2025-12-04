<div id="analytics" class="content-section" style="background: #fff; padding: 20px 30px; margin: 20px 30px; border-radius: 12px; box-shadow: 0 2px 6px rgba(0,0,0,0.1); display: none;">
  <h3>Comprehensive Analytics Dashboard</h3>
  
  <!-- Date Range Filter -->
  <div style="margin-bottom: 30px; padding: 15px; background: #f8f9fb; border-radius: 8px;">
    <div style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
      <div>
        <label style="font-weight: 500; margin-right: 5px;">From:</label>
        <input type="date" id="date-from" style="padding: 5px; border: 1px solid #ddd; border-radius: 4px;">
      </div>
      <div>
        <label style="font-weight: 500; margin-right: 5px;">To:</label>
        <input type="date" id="date-to" style="padding: 5px; border: 1px solid #ddd; border-radius: 4px;">
      </div>
      <button onclick="refreshAnalytics()" class="btn btn-primary" style="padding: 5px 15px;">Update</button>
      <button onclick="exportAnalytics()" class="btn" style="background: #28a745; color: white; padding: 5px 15px;">Export</button>
    </div>
  </div>
  
  <!-- Key Metrics -->
  <div class="analytics-section" style="margin-bottom: 40px;">
    <h4 style="margin-bottom: 25px; color: #232F3E; border-bottom: 3px solid #667eea; padding-bottom: 8px; font-size: 1.4rem;">📊 Key Performance Metrics</h4>
    <div class="analytics-cards stats-cards" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px;">
      <div class="card">
        <div class="icon">👁️</div>
        <div class="title">Total Event Views</div>
        <div class="value" id="total-views"><?php 
          $total_views = 0;
          $events = get_posts(['post_type' => 'event', 'numberposts' => -1]);
          foreach($events as $event) {
            $viewRecorder = new TGK_ViewRecorder();
            $total_views += $viewRecorder->get_views($event->ID);
          }
          echo number_format($total_views);
        ?></div>
        <div class="trend"><?php 
          $this_month_views = 0;
          $last_month_views = 0;
          foreach($events as $event) {
            $viewRecorder = new TGK_ViewRecorder();
            $event_views = $viewRecorder->get_views($event->ID);
            if(strtotime($event->post_date) >= strtotime('first day of this month')) {
              $this_month_views += $event_views;
            } elseif(strtotime($event->post_date) >= strtotime('first day of last month')) {
              $last_month_views += $event_views;
            }
          }
          $views_change = $last_month_views > 0 ? round((($this_month_views - $last_month_views) / $last_month_views) * 100) : 0;
          echo ($views_change >= 0 ? '+' : '') . $views_change . '% this month';
        ?></div>
      </div>
      <div class="card">
        <div class="icon">❤️</div>
        <div class="title">Community Interest</div>
        <div class="value" id="community-interest"><?php 
          $community_interests = get_option('tgk_community_interests', []);
          echo number_format(array_sum($community_interests));
        ?></div>
        <div class="trend"><?php 
          $interest_logs = get_option('tgk_interest_logs', []);
          $this_month = array_filter($interest_logs, function($log) {
            return strtotime($log['date'] ?? '2024-01-01') >= strtotime('first day of this month');
          });
          $last_month = array_filter($interest_logs, function($log) {
            return strtotime($log['date'] ?? '2024-01-01') >= strtotime('first day of last month') && 
                   strtotime($log['date'] ?? '2024-01-01') < strtotime('first day of this month');
          });
          $interest_change = count($last_month) > 0 ? round(((count($this_month) - count($last_month)) / count($last_month)) * 100) : 0;
          echo ($interest_change >= 0 ? '+' : '') . $interest_change . '% this month';
        ?></div>
      </div>
      <div class="card">
        <div class="icon">📧</div>
        <div class="title">Email Clicks</div>
        <div class="value" id="email-clicks"><?php 
          $email_clicks = get_option('tgk_email_clicks', []);
          echo number_format(count($email_clicks));
        ?></div>
        <div class="trend"><?php 
          $this_month_clicks = array_filter($email_clicks, function($click) {
            return strtotime($click['clicked_at']) >= strtotime('first day of this month');
          });
          $last_month_clicks = array_filter($email_clicks, function($click) {
            return strtotime($click['clicked_at']) >= strtotime('first day of last month') && 
                   strtotime($click['clicked_at']) < strtotime('first day of this month');
          });
          $click_change = count($last_month_clicks) > 0 ? round(((count($this_month_clicks) - count($last_month_clicks)) / count($last_month_clicks)) * 100) : 0;
          echo ($click_change >= 0 ? '+' : '') . $click_change . '% this month';
        ?></div>
      </div>
      <div class="card">
        <div class="icon">🔍</div>
        <div class="title">Track Requests</div>
        <div class="value" id="track-requests"><?php 
          $track_logs = get_option('tgk_track_api_logs', []);
          echo number_format(count($track_logs));
        ?></div>
        <div class="trend"><?php 
          $this_month_tracks = array_filter($track_logs, function($log) {
            return strtotime($log['timestamp'] ?? '2024-01-01') >= strtotime('first day of this month');
          });
          $last_month_tracks = array_filter($track_logs, function($log) {
            return strtotime($log['timestamp'] ?? '2024-01-01') >= strtotime('first day of last month') && 
                   strtotime($log['timestamp'] ?? '2024-01-01') < strtotime('first day of this month');
          });
          $track_change = count($last_month_tracks) > 0 ? round(((count($this_month_tracks) - count($last_month_tracks)) / count($last_month_tracks)) * 100) : 0;
          echo ($track_change >= 0 ? '+' : '') . $track_change . '% this month';
        ?></div>
      </div>
    </div>
    
    <!-- Quick Stats Row -->
    <div class="quick-stats" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; margin-top: 20px;">
      <div class="stat-item">
        <span class="stat-label">Active Events</span>
        <span class="stat-value"><?php echo count(get_posts(['post_type' => 'event', 'post_status' => 'publish', 'numberposts' => -1])); ?></span>
      </div>
      <div class="stat-item">
        <span class="stat-label">Avg. Views/Event</span>
        <span class="stat-value"><?php echo count($events) > 0 ? number_format($total_views / count($events)) : '0'; ?></span>
      </div>
      <div class="stat-item">
        <span class="stat-label">Track Success Rate</span>
        <span class="stat-value"><?php 
          $track_logs = get_option('tgk_track_api_logs', []);
          $found_tracks = array_filter($track_logs, function($log) {
            return $log['result'] === 'found';
          });
          echo count($track_logs) > 0 ? round((count($found_tracks) / count($track_logs)) * 100) : 100;
        ?>%</span>
      </div>
      <div class="stat-item">
        <span class="stat-label">Email Success</span>
        <span class="stat-value"><?php 
          $email_logs = get_option('tgk_email_logs', []);
          $sent_emails = array_filter($email_logs, function($log) {
            return isset($log['status']) && $log['status'] === 'sent';
          });
          echo count($email_logs) > 0 ? round((count($sent_emails) / count($email_logs)) * 100) : 100;
        ?>%</span>
      </div>
    </div>
  </div>
  
  <!-- Email Analytics Section -->
  <div class="email-analytics-section" style="margin-bottom: 40px;">
    <h4 style="margin-bottom: 25px; color: #232F3E; border-bottom: 3px solid #667eea; padding-bottom: 8px; font-size: 1.4rem;">📧 Email Campaign Analytics</h4>
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 25px; margin-bottom: 30px;">
      <div style="background: white; padding: 20px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
        <h5 style="margin: 0 0 15px 0; color: #232F3E;">Click Sources</h5>
        <div id="email-sources">
          <?php 
          $email_clicks = get_option('tgk_email_clicks', []);
          $sources = [];
          foreach ($email_clicks as $click) {
            $source = $click['source'];
            if (!isset($sources[$source])) {
              $sources[$source] = 0;
            }
            $sources[$source]++;
          }
          foreach ($sources as $source => $count): 
          ?>
            <div style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #eee;">
              <span><?php echo ucwords(str_replace('_', ' ', $source)); ?></span>
              <strong><?php echo $count; ?> clicks</strong>
            </div>
          <?php endforeach; ?>
          <?php if (empty($sources)): ?>
            <p style="color: #666; text-align: center; margin: 20px 0;">No email clicks tracked yet</p>
          <?php endif; ?>
        </div>
      </div>
      
      <div style="background: white; padding: 20px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
        <h5 style="margin: 0 0 15px 0; color: #232F3E;">Top Clicked Events</h5>
        <div id="top-events">
          <?php 
          $event_clicks = [];
          foreach ($email_clicks as $click) {
            $event_id = $click['event_id'];
            if (!isset($event_clicks[$event_id])) {
              $event_clicks[$event_id] = 0;
            }
            $event_clicks[$event_id]++;
          }
          arsort($event_clicks);
          $top_events = array_slice($event_clicks, 0, 5, true);
          foreach ($top_events as $event_id => $clicks): 
            $event_title = get_the_title($event_id);
          ?>
            <div style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #eee;">
              <span style="flex: 1; margin-right: 10px;"><?php echo esc_html($event_title); ?></span>
              <strong><?php echo $clicks; ?> clicks</strong>
            </div>
          <?php endforeach; ?>
          <?php if (empty($top_events)): ?>
            <p style="color: #666; text-align: center; margin: 20px 0;">No event clicks tracked yet</p>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
  
  <!-- Charts Section -->
  <div class="charts-section" style="margin-bottom: 40px;">
    <h4 style="margin-bottom: 25px; color: #232F3E; border-bottom: 3px solid #667eea; padding-bottom: 8px; font-size: 1.4rem;">📈 Analytics Charts</h4>
    <div class="charts" style="display: grid; grid-template-columns: 1fr 1fr; gap: 25px; margin-bottom: 30px;">
      <div class="chart" style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
        <h4 style="margin-bottom: 20px; color: #232F3E;">Event Views by Category</h4>
        <canvas id="categoryChart" style="max-height: 300px;"></canvas>
      </div>
      
      <div class="chart" style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
        <h4 style="margin-bottom: 20px; color: #232F3E;">Track API Usage</h4>
        <canvas id="trackChart" style="max-height: 300px;"></canvas>
      </div>
    </div>
    
    <div class="chart" style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
      <h4 style="margin-bottom: 20px; color: #232F3E;">Monthly Activity Trends</h4>
      <canvas id="trendsChart" style="max-height: 400px;"></canvas>
    </div>
  </div>
  
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script>
  // Category Views Chart
  const categoryData = <?php 
    $categories = TGK_Category_Manager::get_categories();
    $category_views = [];
    foreach($categories as $category) {
      $cat_events = get_posts(['post_type' => 'event', 'meta_key' => 'event_category', 'meta_value' => $category['name'], 'numberposts' => -1]);
      $views = 0;
      foreach($cat_events as $event) {
        $viewRecorder = new TGK_ViewRecorder();
        $views += $viewRecorder->get_views($event->ID);
      }
      $category_views[] = ['name' => $category['name'], 'views' => $views, 'color' => $category['color']];
    }
    echo json_encode($category_views);
  ?>;
  
  new Chart(document.getElementById('categoryChart'), {
    type: 'doughnut',
    data: {
      labels: categoryData.map(c => c.name),
      datasets: [{
        data: categoryData.map(c => c.views),
        backgroundColor: categoryData.map(c => c.color),
        borderWidth: 2,
        borderColor: '#fff'
      }]
    },
    options: {
      responsive: true,
      plugins: {
        legend: { position: 'bottom' }
      }
    }
  });
  
  // Track API Chart
  const trackData = <?php 
    $track_logs = get_option('tgk_track_api_logs', []);
    $results = ['found' => 0, 'not_found' => 0, 'error' => 0];
    foreach($track_logs as $log) {
      if(isset($results[$log['result']])) $results[$log['result']]++;
    }
    echo json_encode($results);
  ?>;
  
  new Chart(document.getElementById('trackChart'), {
    type: 'pie',
    data: {
      labels: ['Found', 'Not Found', 'Error'],
      datasets: [{
        data: [trackData.found, trackData.not_found, trackData.error],
        backgroundColor: ['#43e97b', '#f5576c', '#ffa726'],
        borderWidth: 2,
        borderColor: '#fff'
      }]
    },
    options: {
      responsive: true,
      plugins: {
        legend: { position: 'bottom' }
      }
    }
  });
  
  // Monthly Trends Chart
  const trendsData = <?php 
    $months = [];
    for($i = 5; $i >= 0; $i--) {
      $month = date('M Y', strtotime("-$i months"));
      $month_start = date('Y-m-01', strtotime("-$i months"));
      $month_end = date('Y-m-t', strtotime("-$i months"));
      
      $month_events = get_posts([
        'post_type' => 'event',
        'date_query' => [[
          'after' => $month_start,
          'before' => $month_end,
          'inclusive' => true
        ]],
        'numberposts' => -1
      ]);
      
      $months[] = [
        'month' => $month,
        'events' => count($month_events),
        'views' => array_sum(array_map(function($e) {
          $viewRecorder = new TGK_ViewRecorder();
          return $viewRecorder->get_views($e->ID);
        }, $month_events))
      ];
    }
    echo json_encode($months);
  ?>;
  
  new Chart(document.getElementById('trendsChart'), {
    type: 'line',
    data: {
      labels: trendsData.map(m => m.month),
      datasets: [{
        label: 'Events Published',
        data: trendsData.map(m => m.events),
        borderColor: '#667eea',
        backgroundColor: 'rgba(102, 126, 234, 0.1)',
        tension: 0.4
      }, {
        label: 'Total Views',
        data: trendsData.map(m => m.views),
        borderColor: '#f093fb',
        backgroundColor: 'rgba(240, 147, 251, 0.1)',
        tension: 0.4,
        yAxisID: 'y1'
      }]
    },
    options: {
      responsive: true,
      scales: {
        y: { beginAtZero: true, position: 'left' },
        y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false } }
      },
      plugins: {
        legend: { position: 'top' }
      }
    }
  });
  </script>
</div>