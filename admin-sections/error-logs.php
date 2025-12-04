<link rel="stylesheet" href="<?php echo get_template_directory_uri(); ?>/assets/error-logs.css">
<div id="error-logs" style="display: none;">
  <h3>System Error Logs</h3>
  
  <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
    <div>
      <button onclick="refreshErrorLogs()" class="btn btn-primary" style="margin-right: 10px;">🔄 Refresh</button>
      <button onclick="clearErrorLogs()" class="btn" style="background: #dc3545; color: white;">🗑️ Clear Logs</button>
    </div>
    <div>
      <select id="log-filter" onchange="filterLogs()" style="padding: 5px; border: 1px solid #ddd; border-radius: 4px;">
        <option value="">All Logs</option>
        <option value="error">Errors Only</option>
        <option value="warning">Warnings Only</option>
        <option value="email">Email Logs</option>
        <option value="ajax">AJAX Logs</option>
        <option value="track">Track API Logs</option>
      </select>
    </div>
  </div>
  
  <div id="error-logs-content" style="background: #f8f9fa; border: 1px solid #ddd; border-radius: 6px; padding: 15px; max-height: 600px; overflow-y: auto; font-family: monospace; font-size: 0.9rem; line-height: 1.4;">
    <div id="loading-logs" style="text-align: center; color: #666; padding: 20px;">
      <i class="fas fa-spinner fa-spin"></i> Loading error logs...
    </div>
    <div id="logs-display" style="display: none;"></div>
    <div id="track-logs-display" style="display: none;">
      <?php 
      $track_logs = get_option('tgk_track_api_logs', []);
      if (!empty($track_logs)): 
        $recent_tracks = array_slice(array_reverse($track_logs), 0, 50);
      ?>
        <h4>Recent Track API Requests (Last 50)</h4>
        <?php foreach ($recent_tracks as $log): ?>
          <div class="log-entry log-track" data-type="track">
            <div class="log-header">
              <span class="log-time"><?php echo esc_html($log['timestamp']); ?></span>
              <span class="log-type log-type-<?php echo $log['result'] === 'found' ? 'success' : 'error'; ?>"><?php echo strtoupper($log['result']); ?></span>
            </div>
            <div class="log-message">Tracking Code: <?php echo esc_html($log['tracking_code']); ?> | IP: <?php echo esc_html($log['ip']); ?></div>
            <?php if (!empty($log['event_id'])): ?>
              <div class="log-file">Event ID: <?php echo esc_html($log['event_id']); ?></div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div style="text-align: center; color: #666; padding: 20px;">📝 No track API logs found</div>
      <?php endif; ?>
    </div>
  </div>
  
  <div style="margin-top: 15px; padding: 15px; background: #e8f4fd; border-radius: 6px; border-left: 4px solid #0073aa;">
    <h4 style="margin-top: 0; color: #0073aa;">📋 Log Information</h4>
    <ul style="margin: 0; padding-left: 20px; color: #666;">
      <li><strong>Email Logs:</strong> Newsletter and notification sending attempts</li>
      <li><strong>AJAX Logs:</strong> Form submissions and API calls</li>
      <li><strong>Error Logs:</strong> PHP errors and warnings</li>
      <li><strong>System Logs:</strong> General application events</li>
    </ul>
  </div>
</div>

<script>
function refreshErrorLogs() {
    const loading = document.getElementById('loading-logs');
    const display = document.getElementById('logs-display');
    
    loading.style.display = 'block';
    display.style.display = 'none';
    
    fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=get_error_logs&nonce=<?php echo wp_create_nonce('admin_portal_action'); ?>'
    })
    .then(response => response.json())
    .then(data => {
        loading.style.display = 'none';
        display.style.display = 'block';
        
        if (data.success) {
            displayLogs(data.data);
        } else {
            display.innerHTML = '<div style="color: #dc3545; text-align: center; padding: 20px;">❌ Failed to load error logs</div>';
        }
    })
    .catch(error => {
        loading.style.display = 'none';
        display.style.display = 'block';
        display.innerHTML = '<div style="color: #dc3545; text-align: center; padding: 20px;">❌ Error loading logs: ' + error.message + '</div>';
    });
}

function displayLogs(logs) {
    const display = document.getElementById('logs-display');
    
    if (!logs || logs.length === 0) {
        display.innerHTML = '<div style="text-align: center; color: #666; padding: 20px;">📝 No error logs found</div>';
        return;
    }
    
    let html = '';
    logs.forEach(log => {
        const logClass = log.type === 'error' ? 'log-error' : 
                       (log.type === 'warning' ? 'log-warning' : 'log-info');
        
        html += `<div class="log-entry ${logClass}" data-type="${log.type}">`;
        html += `<div class="log-header">`;
        html += `<span class="log-time">${log.timestamp}</span>`;
        html += `<span class="log-type log-type-${log.type}">${log.type.toUpperCase()}</span>`;
        html += `</div>`;
        html += `<div class="log-message">${log.message}</div>`;
        if (log.file) {
            html += `<div class="log-file">File: ${log.file}</div>`;
        }
        html += `</div>`;
    });
    
    display.innerHTML = html;
}

function clearErrorLogs() {
    if (confirm('Are you sure you want to clear all error logs?')) {
        fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=clear_error_logs&nonce=<?php echo wp_create_nonce('admin_portal_action'); ?>'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                refreshErrorLogs();
            } else {
                alert('Failed to clear logs');
            }
        });
    }
}

function filterLogs() {
    const filter = document.getElementById('log-filter').value;
    const logsDisplay = document.getElementById('logs-display');
    const trackLogsDisplay = document.getElementById('track-logs-display');
    
    if (filter === 'track') {
        logsDisplay.style.display = 'none';
        trackLogsDisplay.style.display = 'block';
    } else {
        logsDisplay.style.display = 'block';
        trackLogsDisplay.style.display = 'none';
        
        const entries = document.querySelectorAll('.log-entry');
        entries.forEach(entry => {
            if (!filter || entry.dataset.type === filter) {
                entry.style.display = 'block';
            } else {
                entry.style.display = 'none';
            }
        });
    }
}

// Auto-refresh logs when section is shown
document.addEventListener('DOMContentLoaded', function() {
    const observer = new MutationObserver(function(mutations) {
        mutations.forEach(function(mutation) {
            if (mutation.type === 'attributes' && mutation.attributeName === 'style') {
                const errorLogsDiv = document.getElementById('error-logs');
                if (errorLogsDiv && errorLogsDiv.style.display !== 'none') {
                    refreshErrorLogs();
                }
            }
        });
    });
    
    const errorLogsDiv = document.getElementById('error-logs');
    if (errorLogsDiv) {
        observer.observe(errorLogsDiv, { attributes: true });
    }
});
</script>