<link rel="stylesheet" href="<?php echo get_template_directory_uri(); ?>/assets/monitoring.css">
<div id="monitoring" style="display: none;">
  <h3>System Monitoring</h3>
  
  <div class="stats-cards">
    <div class="card">
      <div class="title">API Calls (24h)</div>
      <div class="value" id="api-calls-count"><?php 
        $api_logs = get_option('tgk_api_logs', []);
        $today_calls = array_filter($api_logs, function($log) {
          return strtotime($log['timestamp']) > strtotime('-24 hours');
        });
        echo count($today_calls);
      ?></div>
    </div>
    <div class="card">
      <div class="title">Success Rate</div>
      <div class="value" id="success-rate"><?php 
        $success_count = array_filter($today_calls, function($log) {
          return isset($log['success']) && $log['success'] === true;
        });
        $rate = count($today_calls) > 0 ? round((count($success_count) / count($today_calls)) * 100) : 100;
        echo $rate . '%';
      ?></div>
    </div>
    <div class="card">
      <div class="title">Failed Requests</div>
      <div class="value" id="failed-requests"><?php 
        $failed_count = array_filter($today_calls, function($log) {
          return isset($log['success']) && $log['success'] === false;
        });
        echo count($failed_count);
      ?></div>
    </div>
    <div class="card">
      <div class="title">Avg Response Time</div>
      <div class="value" id="avg-response"><?php 
        if (count($today_calls) > 0) {
          $times = array_filter(array_column($today_calls, 'response_time'), function($time) { return $time > 0; });
          if (!empty($times)) {
            echo round(array_sum($times) / count($times)) . 'ms';
          } else {
            echo '0ms';
          }
        } else {
          echo '0ms';
        }
      ?></div>
    </div>
  </div>
  
  <div class="section-header">
    <h4>Recent API Activity</h4>
    <div>
      <button onclick="refreshMonitoring()" class="btn btn-primary">🔄 Refresh</button>
      <button onclick="exportMonitoringLogs()" class="btn btn-secondary">📊 Export CSV</button>
      <button onclick="clearApiLogs()" class="btn btn-danger">🗑️ Clear Logs</button>
    </div>
  </div>
  
  <div class="section-header">
    <h4>Track API Usage</h4>
    <div class="stats-mini">
      <?php 
      $track_logs = get_option('tgk_track_api_logs', []);
      $today_tracks = array_filter($track_logs, function($log) {
        return strtotime($log['timestamp']) > strtotime('-24 hours');
      });
      $found_tracks = array_filter($today_tracks, function($log) {
        return $log['result'] === 'found';
      });
      ?>
      <span>Today: <?php echo count($today_tracks); ?> requests</span>
      <span>Found: <?php echo count($found_tracks); ?></span>
      <span>Success Rate: <?php echo count($today_tracks) > 0 ? round((count($found_tracks) / count($today_tracks)) * 100) : 100; ?>%</span>
    </div>
  </div>
  
  <div class="table-container">
    <?php 
    // Sort logs by timestamp (newest first) and take recent 20
    usort($api_logs, function($a, $b) {
      return strtotime($b['timestamp']) - strtotime($a['timestamp']);
    });
    $recent_logs = array_slice($api_logs, 0, 20);
    if (!empty($recent_logs)): ?>
      <table class="event-table" style="margin: 0;">
        <thead>
          <tr>
            <th>Time</th>
            <th>Endpoint</th>
            <th>Method</th>
            <th>Status</th>
            <th>Response Time</th>
            <th>User</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recent_logs as $log): ?>
            <tr>
              <td><?php echo date('M j, H:i:s', strtotime($log['timestamp'])); ?></td>
              <td><code><?php echo esc_html($log['endpoint']); ?></code></td>
              <td><span style="background: #e9ecef; padding: 2px 6px; border-radius: 4px; font-size: 0.8em;">POST</span></td>
              <td>
                <?php if (isset($log['success']) && $log['success'] === true): ?>
                  <span class="status-badge status-publish">Success</span>
                <?php else: ?>
                  <span class="status-badge status-rejected">Error</span>
                <?php endif; ?>
              </td>
              <td><?php echo isset($log['response_time']) ? $log['response_time'] . 'ms' : '-'; ?></td>
              <td><?php echo esc_html($log['user'] ?? 'Guest'); ?></td>
            </tr>
            <tr class="log-details" style="background: #f8f9fa; border-top: 1px solid #dee2e6;">
              <td style="padding: 8px; font-size: 0.75em; color: #666;">IP: <?php echo esc_html($log['ip'] ?? 'unknown'); ?></td>
              <td colspan="3" style="padding: 8px; font-size: 0.75em; color: #666;">
                <strong>Data:</strong> <code style="background: #e9ecef; padding: 2px 4px; border-radius: 3px;"><?php echo esc_html($log['data'] ?? '{}'); ?></code>
              </td>
              <td colspan="2" style="padding: 8px; font-size: 0.75em;">
                <?php if (isset($log['success']) && $log['success'] === false): ?>
                  <strong>Error:</strong> <span style="color: #dc3545;"><?php echo esc_html($log['error'] ?? 'Unknown error'); ?></span>
                <?php else: ?>
                  <span style="color: #28a745;">✓ Success</span>
                <?php endif; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php else: ?>
      <div class="no-data">
        <i class="fas fa-chart-line"></i>
        <p>No API activity recorded yet.</p>
      </div>
    <?php endif; ?>
  </div>
  
  <div class="monitoring-info">
    <h4>📊 Monitoring Information</h4>
    <ul>
      <li><strong>API Calls:</strong> Total requests to admin portal APIs</li>
      <li><strong>Success Rate:</strong> Percentage of successful API responses</li>
      <li><strong>Response Time:</strong> Average time for API responses</li>
      <li><strong>Real-time:</strong> Data updates automatically every 30 seconds</li>
    </ul>
  </div>
</div>

<script>
function refreshMonitoring() {
  const formData = new FormData();
  formData.append('action', 'get_monitoring_stats');
  formData.append('nonce', '<?php echo wp_create_nonce('admin_portal_action'); ?>');
  
  fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
    method: 'POST',
    body: formData
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      document.getElementById('api-calls-count').textContent = data.data.total_calls;
      document.getElementById('success-rate').textContent = data.data.success_rate + '%';
      document.getElementById('failed-requests').textContent = data.data.failed_calls;
      document.getElementById('avg-response').textContent = data.data.avg_response_time + 'ms';
      showMessage('Monitoring data refreshed', 'success');
    }
  })
  .catch(error => {
    showMessage('Failed to refresh monitoring data', 'error');
  });
}

function clearApiLogs() {
  if (!confirm('Clear all API monitoring logs?')) return;
  
  const formData = new FormData();
  formData.append('action', 'clear_api_logs');
  formData.append('nonce', '<?php echo wp_create_nonce('admin_portal_action'); ?>');
  
  fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
    method: 'POST',
    body: formData
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      showMessage('API logs cleared successfully', 'success');
      // Reset counters
      document.getElementById('api-calls-count').textContent = '0';
      document.getElementById('success-rate').textContent = '100%';
      document.getElementById('failed-requests').textContent = '0';
      document.getElementById('avg-response').textContent = '0ms';
      // Clear table
      const tbody = document.querySelector('#monitoring tbody');
      if (tbody) tbody.innerHTML = '<tr><td colspan="6" style="text-align: center; padding: 40px; color: #666;">No API activity recorded yet.</td></tr>';
    } else {
      showMessage('Error clearing logs', 'error');
    }
  });
}

// Auto-refresh every 30 seconds
setInterval(() => {
  if (document.getElementById('monitoring').style.display !== 'none') {
    refreshMonitoring();
  }
}, 30000);

function exportMonitoringLogs() {
  const apiLogs = <?php echo json_encode(get_option('tgk_api_logs', [])); ?>;
  
  if (apiLogs.length === 0) {
    showMessage('No monitoring data to export', 'error');
    return;
  }
  
  const csvHeader = 'Timestamp,Endpoint,Method,Status,Response Time (ms),User,IP Address,Data,Error\n';
  const csvRows = apiLogs.map(log => {
    const timestamp = log.timestamp || '';
    const endpoint = (log.endpoint || '').replace(/"/g, '""');
    const method = 'POST';
    const status = (log.success === true) ? 'Success' : 'Error';
    const responseTime = log.response_time || '0';
    const user = (log.user || 'Guest').replace(/"/g, '""');
    const ip = log.ip || 'unknown';
    const data = (log.data || '{}').replace(/"/g, '""');
    const error = (log.error || '').replace(/"/g, '""');
    
    return `"${timestamp}","${endpoint}","${method}","${status}","${responseTime}","${user}","${ip}","${data}","${error}"`;
  }).join('\n');
  
  const csvContent = csvHeader + csvRows;
  const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
  const link = document.createElement('a');
  
  if (link.download !== undefined) {
    const url = URL.createObjectURL(blob);
    link.setAttribute('href', url);
    link.setAttribute('download', `monitoring_logs_${new Date().toISOString().split('T')[0]}.csv`);
    link.style.visibility = 'hidden';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    showMessage('Monitoring logs exported successfully', 'success');
  } else {
    showMessage('CSV export not supported in this browser', 'error');
  }
}

function showMessage(message, type) {
  const alertDiv = document.createElement('div');
  alertDiv.className = `alert ${type}`;
  alertDiv.innerHTML = message;
  alertDiv.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 9999; padding: 15px 20px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.15);';
  if (type === 'success') { alertDiv.style.background = '#d4edda'; alertDiv.style.color = '#155724'; }
  if (type === 'error') { alertDiv.style.background = '#f8d7da'; alertDiv.style.color = '#721c24'; }
  document.body.appendChild(alertDiv);
  setTimeout(() => alertDiv.remove(), 3000);
}
</script>