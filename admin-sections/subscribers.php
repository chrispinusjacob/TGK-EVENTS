<link rel="stylesheet" href="<?php echo get_template_directory_uri(); ?>/assets/subscribers.css">
<div id="subscribers" style="display: none;">
  <div class="stats-cards">
    <div class="card">
      <div class="title">Total Subscribers</div>
      <div class="value"><?php echo count($subscribers); ?></div>
    </div>
    <div class="card">
      <div class="title">Active Subscribers</div>
      <div class="value"><?php echo count(array_filter($subscribers, function($s) { return $s['status'] === 'active'; })); ?></div>
    </div>
    <div class="card">
      <div class="title">This Month</div>
      <div class="value"><?php echo count(array_filter($subscribers, function($s) { return date('Y-m', strtotime($s['date'])) === date('Y-m'); })); ?></div>
    </div>
    <div class="card">
      <div class="title">Unsubscribes</div>
      <div class="value"><?php echo count(array_filter($subscribers, function($s) { return $s['status'] === 'inactive'; })); ?></div>
    </div>
    <div class="card">
      <div class="title">Categories</div>
      <div class="value"><?php echo count(array_unique(array_merge(...array_column($subscribers, 'categories')))); ?></div>
    </div>
  </div>
  
  <div class="admin-chart-controls" style="margin: 30px 0 10px 0;">
    <div class="admin-controls-row">
      <div class="admin-control-group">
        <label>Date Range:</label>
        <select id="subscriber-date-range-preset">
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
      <div class="admin-control-group subscriber-custom-dates" style="display: none;">
        <label>From:</label>
        <input type="date" id="subscriber-date-from" value="<?php echo date('Y-m-01'); ?>">
      </div>
      <div class="admin-control-group subscriber-custom-dates" style="display: none;">
        <label>To:</label>
        <input type="date" id="subscriber-date-to" value="<?php echo date('Y-m-d'); ?>">
      </div>
      <div class="admin-control-group">
        <label>Group by:</label>
        <select id="subscriber-group-by">
          <option value="hour">Hour</option>
          <option value="day" selected>Day</option>
          <option value="week">Week</option>
          <option value="month">Month</option>
        </select>
      </div>
    </div>
  </div>
  
  <div class="dashboard-chart" style="margin: 0 0 30px 0; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
    <h3 style="margin: 0 0 20px 0; color: #333;">Subscriber Growth</h3>
    <canvas id="subscriberGrowthChart" width="400" height="200"></canvas>
  </div>
  
  <div class="section-header">
    <div>
      <h3>Newsletter Subscribers <button class="refresh-btn" onclick="updateAllSections()" style="background: #0073aa; color: white; border: none; padding: 4px 8px; border-radius: 4px; cursor: pointer; margin-left: 10px;"><i class="fas fa-sync-alt"></i></button></h3>
      <?php
      $subscribers = TGK_Subscription_Manager::get_subscribers();
      ?>
      <p>Total Subscribers: <strong><?php echo count($subscribers); ?></strong></p>
      <p id="last-updated" style="font-size: 12px; color: #666; margin: 5px 0 0 0;">Last updated: Just now</p>
    </div>
    <div class="header-actions">
      <button onclick="exportSubscribers()" class="action-btn approve-btn">Export CSV</button>
      <label for="importFile" class="action-btn">Import CSV</label>
      <input type="file" id="importFile" accept=".csv" onchange="importSubscribers(this)">
    </div>
  </div>
  
  <?php if (!empty($subscribers)): ?>
    <table class="event-table">
      <thead>
        <tr>
          <th>Email</th>
          <th>Categories</th>
          <th>Frequency</th>
          <th>Subscribed Date</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($subscribers as $index => $subscriber): ?>
          <tr>
            <td><?php echo esc_html($subscriber['email']); ?></td>
            <td>
              <?php 
              if (!empty($subscriber['categories'])) {
                foreach ($subscriber['categories'] as $category) {
                  $display_name = ucwords(str_replace('-', ' ', $category));
                  echo '<span style="background: #f0f0f0; padding: 2px 8px; border-radius: 12px; font-size: 0.8em; margin-right: 5px;">' . esc_html($display_name) . '</span>';
                }
              } else {
                echo '<em>All categories</em>';
              }
              ?>
            </td>
            <td>
              <?php 
              $frequency = $subscriber['frequency'] ?? 'weekly';
              $frequency_labels = [
                'daily' => '📅 Daily',
                'weekly' => '📊 Weekly', 
                'all' => '🔔 All'
              ];
              echo '<span class="frequency-badge frequency-' . esc_attr($frequency) . '">' . ($frequency_labels[$frequency] ?? 'Weekly') . '</span>';
              ?>
            </td>
            <td><?php echo date('M j, Y g:i A', strtotime($subscriber['date'])); ?></td>
            <td>
              <span class="status-badge status-<?php echo $subscriber['status']; ?>">
                <?php echo ucfirst($subscriber['status']); ?>
              </span>
            </td>
            <td>
              <button type="button" class="action-btn approve-btn edit-subscriber-btn" data-index="<?php echo $index; ?>" data-email="<?php echo esc_attr($subscriber['email']); ?>" data-categories="<?php echo esc_attr(implode(';', array_map(function($cat) { return html_entity_decode($cat, ENT_QUOTES, 'UTF-8'); }, $subscriber['categories'] ?? []))); ?>" data-status="<?php echo esc_attr($subscriber['status']); ?>" data-frequency="<?php echo esc_attr($subscriber['frequency'] ?? 'weekly'); ?>">Edit</button>
              <button type="button" onclick="deleteSubscriber(<?php echo $index; ?>, '<?php echo esc_js($subscriber['email']); ?>')" class="action-btn reject-btn">Remove</button>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php else: ?>
    <div class="no-subscribers">
      <i class="fas fa-envelope"></i>
      <p>No subscribers yet.</p>
    </div>
  <?php endif; ?>
  
  <!-- Edit Subscriber Modal -->
  <div id="editSubscriberModal" class="modal">
    <div class="modal-content">
      <div class="modal-header">
        <h3>Edit Subscriber</h3>
        <span onclick="closeEditModal()" class="modal-close">&times;</span>
      </div>
      <form id="editSubscriberForm">
        <input type="hidden" id="editIndex" name="index">
        <div style="margin-bottom: 10px;">
          <label style="display: block; margin-bottom: 2px; font-weight: 600; color: #333; font-size: 12px;">Email:</label>
          <input type="email" id="editEmail" name="email" required maxlength="100" style="width: 100%; padding: 6px; border: 1px solid #ddd; border-radius: 3px; font-size: 12px;">
        </div>
        <div style="margin-bottom: 10px;">
          <label style="display: block; margin-bottom: 2px; font-weight: 600; color: #333; font-size: 12px;">Categories:</label>
          <div id="categoryCheckboxes" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap: 3px; margin-top: 3px; max-height: 60px; overflow-y: auto; font-size: 11px;"></div>
        </div>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 10px;">
          <div>
            <label style="display: block; margin-bottom: 2px; font-weight: 600; color: #333; font-size: 12px;">Frequency:</label>
            <select id="editFrequency" name="frequency" required style="width: 100%; padding: 6px; border: 1px solid #ddd; border-radius: 3px; font-size: 12px;">
              <option value="">Select frequency</option>
              <option value="daily">Daily</option>
              <option value="weekly">Weekly</option>
              <option value="all">All</option>
            </select>
          </div>
          <div>
            <label style="display: block; margin-bottom: 2px; font-weight: 600; color: #333; font-size: 12px;">Status:</label>
            <select id="editStatus" name="status" required style="width: 100%; padding: 6px; border: 1px solid #ddd; border-radius: 3px; font-size: 12px;">
              <option value="">Select status</option>
              <option value="active">Active</option>
              <option value="inactive">Inactive</option>
            </select>
          </div>
        </div>
        <div style="display: flex; gap: 6px; justify-content: flex-end; margin-top: 10px;">
          <button type="button" onclick="closeEditModal()" style="padding: 6px 12px; background: #6c757d; color: white; border: none; border-radius: 3px; cursor: pointer; font-size: 12px;">Cancel</button>
          <button type="submit" style="padding: 6px 12px; background: #28a745; color: white; border: none; border-radius: 3px; cursor: pointer; font-size: 12px;">Update</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
const ajaxurl = '<?php echo admin_url('admin-ajax.php'); ?>';
const availableCategories = <?php 
$categories = TGK_Category_Manager::get_categories();
$category_names = array_column($categories, 'name');
echo json_encode($category_names);
?>;

function editSubscriber(index, email, categories, status, frequency = 'weekly') {
  document.getElementById('editIndex').value = index;
  document.getElementById('editEmail').value = email;
  document.getElementById('editStatus').value = status;
  document.getElementById('editFrequency').value = frequency;
  
  // Create category checkboxes
  const categoryContainer = document.getElementById('categoryCheckboxes');
  categoryContainer.innerHTML = '';
  
  const selectedCategories = categories ? categories.split(';').map(cat => cat.trim()) : [];
  
  // Add 'All Categories' option first
  const allLabel = document.createElement('label');
  allLabel.style.cssText = 'display: flex; align-items: center; gap: 8px; padding: 8px; background: #e3f2fd; border-radius: 6px; cursor: pointer; font-weight: 600;';
  
  const allCheckbox = document.createElement('input');
  allCheckbox.type = 'checkbox';
  allCheckbox.name = 'categories[]';
  allCheckbox.value = 'all';
  allCheckbox.checked = selectedCategories.includes('all') || selectedCategories.length === 0;
  
  const allText = document.createElement('span');
  allText.textContent = 'All Categories';
  allText.style.fontSize = '13px';
  
  allLabel.appendChild(allCheckbox);
  allLabel.appendChild(allText);
  categoryContainer.appendChild(allLabel);
  
  // Add individual categories
  availableCategories.forEach(category => {
    const label = document.createElement('label');
    label.style.cssText = 'display: flex; align-items: center; gap: 8px; padding: 8px; background: #f8f9fa; border-radius: 6px; cursor: pointer;';
    
    const checkbox = document.createElement('input');
    checkbox.type = 'checkbox';
    checkbox.name = 'categories[]';
    checkbox.value = category;
    checkbox.checked = selectedCategories.includes(category);
    
    const text = document.createElement('span');
    text.textContent = category;
    text.style.fontSize = '13px';
    
    label.appendChild(checkbox);
    label.appendChild(text);
    categoryContainer.appendChild(label);
  });
  
  document.getElementById('editSubscriberModal').style.display = 'block';
}

function closeEditModal() {
  document.getElementById('editSubscriberModal').style.display = 'none';
}

document.getElementById('editSubscriberForm').addEventListener('submit', function(e) {
  e.preventDefault();
  
  // Validation
  const email = document.getElementById('editEmail').value.trim();
  const frequency = document.getElementById('editFrequency').value;
  const status = document.getElementById('editStatus').value;
  
  if (!email) {
    showNotification('Email is required', 'error');
    return;
  }
  
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
    showNotification('Please enter a valid email address', 'error');
    return;
  }
  
  if (!frequency) {
    showNotification('Please select email frequency', 'error');
    return;
  }
  
  if (!status) {
    showNotification('Please select status', 'error');
    return;
  }
  
  const formData = new FormData();
  formData.append('action', 'update_subscriber');
  formData.append('index', document.getElementById('editIndex').value);
  formData.append('email', email);
  formData.append('status', status);
  
  // Get selected categories
  const selectedCategories = [];
  document.querySelectorAll('input[name="categories[]"]').forEach(checkbox => {
    if (checkbox.checked) {
      selectedCategories.push(checkbox.value);
    }
  });
  formData.append('categories', selectedCategories.join(';'));
  formData.append('frequency', document.getElementById('editFrequency').value);
  formData.append('nonce', '<?php echo wp_create_nonce('admin_portal_action'); ?>');
  
  const submitBtn = this.querySelector('button[type="submit"]');
  submitBtn.textContent = 'Updating...';
  submitBtn.disabled = true;
  
  fetch(ajaxurl, {
    method: 'POST',
    body: formData
  })
  .then(response => {
    console.log('Response status:', response.status);
    if (!response.ok) {
      throw new Error('HTTP ' + response.status);
    }
    return response.json();
  })
  .then(data => {
    if (data.success) {
      showNotification('Subscriber updated successfully!', 'success');
      updateSubscriberRow();
      closeEditModal();
    } else {
      showNotification('Error: ' + data.data, 'error');
    }
  })
  .catch(error => {
    console.error('AJAX Error:', error);
    showNotification('Network error: ' + error.message, 'error');
  })
  .finally(() => {
    submitBtn.textContent = 'Update';
    submitBtn.disabled = false;
  });
});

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
  }, 3000);
}

function updateSubscriberRow() {
  const index = document.getElementById('editIndex').value;
  const email = document.getElementById('editEmail').value;
  const frequency = document.getElementById('editFrequency').value;
  const status = document.getElementById('editStatus').value;
  
  console.log('Updating row:', {index, email, frequency, status});
  
  const selectedCategories = [];
  document.querySelectorAll('input[name="categories[]"]').forEach(checkbox => {
    if (checkbox.checked) {
      selectedCategories.push(checkbox.value);
    }
  });
  
  console.log('Selected categories:', selectedCategories);
  
  const tbody = document.querySelector('#subscribers .event-table tbody');
  const row = tbody ? tbody.children[parseInt(index)] : null;
  
  console.log('Table found:', !!tbody, 'Row count:', tbody ? tbody.children.length : 0);
  
  if (!row) {
    console.error('Row not found at index:', index);
    return;
  }
  
  console.log('Found row, updating...');
  
  // Safely update email
  if (row.cells[0]) {
    console.log('Updating email from', row.cells[0].textContent, 'to', email);
    row.cells[0].textContent = email;
    console.log('Email updated to:', row.cells[0].textContent);
  }
  
  // Safely update categories
  if (row.cells[1]) {
    const categoryCell = row.cells[1];
    categoryCell.innerHTML = '';
    if (selectedCategories.length > 0 && !selectedCategories.includes('all')) {
      selectedCategories.forEach(cat => {
        if (cat !== 'all') {
          const span = document.createElement('span');
          span.style.cssText = 'background: #f0f0f0; padding: 2px 8px; border-radius: 12px; font-size: 0.8em; margin-right: 5px;';
          span.textContent = cat.replace(/-/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
          categoryCell.appendChild(span);
        }
      });
    } else {
      categoryCell.innerHTML = '<em>All categories</em>';
    }
  }
  
  // Safely update frequency
  if (row.cells[2]) {
    const frequencyLabels = {
      'daily': '📅 Daily',
      'weekly': '📊 Weekly', 
      'all': '🔔 All'
    };
    const oldFrequency = row.cells[2].innerHTML;
    const newFrequencyHTML = `<span class="frequency-badge frequency-${frequency}">${frequencyLabels[frequency] || 'Weekly'}</span>`;
    console.log('Updating frequency from', oldFrequency, 'to', newFrequencyHTML);
    row.cells[2].innerHTML = newFrequencyHTML;
    console.log('Frequency updated to:', row.cells[2].innerHTML);
  }
  
  // Safely update status
  if (row.cells[4]) {
    const statusBadge = row.cells[4].querySelector('.status-badge');
    if (statusBadge) {
      const oldStatus = statusBadge.textContent;
      const newStatus = status.charAt(0).toUpperCase() + status.slice(1);
      console.log('Updating status from', oldStatus, 'to', newStatus);
      statusBadge.className = `status-badge status-${status}`;
      statusBadge.textContent = newStatus;
      console.log('Status updated to:', statusBadge.textContent, 'with class:', statusBadge.className);
    }
  }
  
  // Safely update edit button data attributes
  if (row.cells[5]) {
    const editBtn = row.cells[5].querySelector('.edit-subscriber-btn');
    if (editBtn) {
      editBtn.dataset.email = email;
      editBtn.dataset.categories = selectedCategories.join(';');
      editBtn.dataset.status = status;
      editBtn.dataset.frequency = frequency;
    }
  }
  
  console.log('Row update completed successfully');
  
  // Update timestamp
  const lastUpdated = document.getElementById('last-updated');
  if (lastUpdated) {
    lastUpdated.textContent = 'Last updated: 0 seconds ago';
    
    // Start countdown
    let seconds = 0;
    const interval = setInterval(() => {
      seconds++;
      if (seconds < 60) {
        lastUpdated.textContent = `Last updated: ${seconds} second${seconds === 1 ? '' : 's'} ago`;
      } else {
        const minutes = Math.floor(seconds / 60);
        lastUpdated.textContent = `Last updated: ${minutes} minute${minutes === 1 ? '' : 's'} ago`;
      }
    }, 1000);
    
    // Clear any existing interval
    if (window.updateInterval) {
      clearInterval(window.updateInterval);
    }
    window.updateInterval = interval;
  }
}

function updateSubscriberCount() {
  const rows = document.querySelectorAll('.event-table tbody tr');
  const totalElement = document.querySelector('p strong');
  if (totalElement) {
    totalElement.textContent = rows.length;
  }
}

function addNewSubscriberRow(subscriber, index) {
  const tbody = document.querySelector('.event-table tbody');
  if (!tbody) return;
  
  const row = document.createElement('tr');
  row.innerHTML = `
    <td>${subscriber.email}</td>
    <td><em>All categories</em></td>
    <td>${new Date().toLocaleDateString('en-US', {month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit'})}</td>
    <td><span class="status-badge status-active">Active</span></td>
    <td>
      <button type="button" onclick="editSubscriber(${index}, '${subscriber.email}', '', 'active')" class="action-btn approve-btn">Edit</button>
      <button type="button" onclick="deleteSubscriber(${index}, '${subscriber.email}')" class="action-btn reject-btn">Remove</button>
    </td>
  `;
  tbody.appendChild(row);
  updateSubscriberCount();
}

function deleteSubscriber(index, email) {
  if (!confirm('Are you sure you want to remove this subscriber?')) {
    return;
  }
  
  const formData = new FormData();
  formData.append('action', 'delete_subscriber');
  formData.append('index', index);
  formData.append('nonce', '<?php echo wp_create_nonce('admin_portal_action'); ?>');
  
  fetch(ajaxurl, {
    method: 'POST',
    body: formData
  })
  .then(response => {
    if (!response.ok) {
      throw new Error('HTTP ' + response.status);
    }
    return response.json();
  })
  .then(data => {
    if (data.success) {
      showNotification('Subscriber deleted successfully!', 'success');
      const tbody = document.querySelector('#subscribers .event-table tbody');
      const row = tbody ? tbody.children[parseInt(index)] : null;
      if (row) {
        row.style.transition = 'opacity 0.3s ease';
        row.style.opacity = '0';
        setTimeout(() => {
          row.remove();
          updateSubscriberCount();
        }, 300);
      }
    } else {
      showNotification('Error: ' + data.data, 'error');
    }
  })
  .catch(error => {
    console.error('Delete Error:', error);
    showNotification('Network error: ' + error.message, 'error');
  });
}

function exportSubscribers() {
  const formData = new FormData();
  formData.append('action', 'export_subscribers');
  formData.append('nonce', '<?php echo wp_create_nonce('admin_portal_action'); ?>');
  
  fetch(ajaxurl, {
    method: 'POST',
    body: formData
  })
  .then(response => response.blob())
  .then(blob => {
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'subscribers_' + new Date().toISOString().split('T')[0] + '.csv';
    a.click();
    window.URL.revokeObjectURL(url);
    showNotification('Subscribers exported successfully!', 'success');
  })
  .catch(error => {
    showNotification('Export failed: ' + error.message, 'error');
  });
}

function importSubscribers(input) {
  const file = input.files[0];
  if (!file) return;
  
  const formData = new FormData();
  formData.append('action', 'import_subscribers');
  formData.append('csv_file', file);
  formData.append('nonce', '<?php echo wp_create_nonce('admin_portal_action'); ?>');
  
  showNotification('Importing subscribers...', 'success');
  
  fetch(ajaxurl, {
    method: 'POST',
    body: formData
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      showNotification('Imported ' + data.data.count + ' subscribers successfully!', 'success');
      // Update chart data and refresh
      setTimeout(() => {
        location.reload();
      }, 1000);
    } else {
      showNotification('Import failed: ' + data.data, 'error');
    }
  })
  .catch(error => {
    showNotification('Import failed: ' + error.message, 'error');
  });
  
  input.value = '';
}

// Add event listener for edit buttons with data attributes
document.addEventListener('click', function(e) {
  if (e.target.classList.contains('edit-subscriber-btn')) {
    const index = e.target.dataset.index;
    const email = e.target.dataset.email;
    const categories = e.target.dataset.categories;
    const status = e.target.dataset.status;
    const frequency = e.target.dataset.frequency;
    editSubscriber(index, email, categories, status, frequency);
  }
});

let subscriberChart = null;
const subscriberData = <?php echo json_encode($subscribers); ?>;

// Initialize subscriber growth chart
function initSubscriberChart() {
  const ctx = document.getElementById('subscriberGrowthChart');
  if (!ctx) return;
  
  updateSubscriberChart();
  
  // Add event listeners for controls
  document.getElementById('subscriber-date-range-preset').addEventListener('change', function() {
    if (this.value === 'custom') {
      document.querySelectorAll('.subscriber-custom-dates').forEach(el => el.style.display = 'block');
    } else {
      document.querySelectorAll('.subscriber-custom-dates').forEach(el => el.style.display = 'none');
    }
    updateSubscriberChart();
  });
  
  document.getElementById('subscriber-date-from').addEventListener('change', updateSubscriberChart);
  document.getElementById('subscriber-date-to').addEventListener('change', updateSubscriberChart);
  document.getElementById('subscriber-group-by').addEventListener('change', updateSubscriberChart);
}

function updateSubscriberChart() {
  const ctx = document.getElementById('subscriberGrowthChart');
  if (!ctx) return;
  
  const dateRange = document.getElementById('subscriber-date-range-preset').value;
  const groupBy = document.getElementById('subscriber-group-by').value;
  
  // Filter data based on date range
  const filteredData = filterSubscriberData(subscriberData, dateRange);
  
  // Group data
  const groupedData = groupSubscriberData(filteredData, groupBy);
  
  if (subscriberChart) {
    subscriberChart.destroy();
  }
  
  subscriberChart = new Chart(ctx, {
    type: 'line',
    data: {
      labels: groupedData.labels,
      datasets: [{
        label: 'Subscribers Created',
        data: groupedData.values,
        borderColor: '#0073aa',
        backgroundColor: 'rgba(0, 115, 170, 0.1)',
        tension: 0.4,
        fill: true
      }, {
        label: 'Unsubscribes',
        data: groupedData.unsubscribes,
        borderColor: '#dc3545',
        backgroundColor: 'rgba(220, 53, 69, 0.1)',
        tension: 0.4,
        fill: true
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      scales: {
        x: {
          title: {
            display: true,
            text: 'Date'
          },
          ticks: {
            autoSkip: false,
            maxRotation: 45
          }
        },
        y: {
          beginAtZero: true,
          title: {
            display: true,
            text: 'Number of Subscribers'
          },
          ticks: { 
            stepSize: 1,
            callback: function(value) {
              return Number.isInteger(value) ? value : '';
            }
          }
        }
      }
    }
  });
}

function filterSubscriberData(data, range) {
  const now = new Date();
  let startDate;
  
  switch(range) {
    case 'today':
      startDate = new Date(now.getFullYear(), now.getMonth(), now.getDate());
      break;
    case 'yesterday':
      startDate = new Date(now.getFullYear(), now.getMonth(), now.getDate() - 1);
      break;
    case 'last7days':
      startDate = new Date(now.getTime() - 7 * 24 * 60 * 60 * 1000);
      break;
    case 'last30days':
      startDate = new Date(now.getTime() - 30 * 24 * 60 * 60 * 1000);
      break;
    case 'custom':
      startDate = new Date(document.getElementById('subscriber-date-from').value);
      break;
    default:
      return data;
  }
  
  return data.filter(sub => new Date(sub.date || sub.subscribed_date) >= startDate);
}

function groupSubscriberData(data, groupBy) {
  const grouped = {};
  const unsubscribed = {};
  const dateRange = document.getElementById('subscriber-date-range-preset').value;
  
  data.forEach(sub => {
    const date = new Date(sub.date || sub.subscribed_date);
    let key;
    
    switch(groupBy) {
      case 'hour':
        key = date.toISOString().substring(0, 13) + ':00';
        break;
      case 'day':
        key = date.toISOString().substring(0, 10);
        break;
      case 'week':
        const startOfWeek = new Date(date.getTime() - date.getDay() * 24 * 60 * 60 * 1000);
        key = startOfWeek.toISOString().substring(0, 10);
        break;
      case 'month':
        key = date.toISOString().substring(0, 7);
        break;
    }
    
    grouped[key] = (grouped[key] || 0) + 1;
    
  });
  
  // Get unsubscribe data from separate log
  const unsubscribeData = <?php echo json_encode(get_option('tgk_unsubscribes', [])); ?>;
  unsubscribeData.forEach(unsub => {
    const unsubDate = new Date(unsub.date);
    let unsubKey;
    
    switch(groupBy) {
      case 'hour':
        unsubKey = unsubDate.toISOString().substring(0, 13) + ':00';
        break;
      case 'day':
        unsubKey = unsubDate.toISOString().substring(0, 10);
        break;
      case 'week':
        const unsubStartOfWeek = new Date(unsubDate.getTime() - unsubDate.getDay() * 24 * 60 * 60 * 1000);
        unsubKey = unsubStartOfWeek.toISOString().substring(0, 10);
        break;
      case 'month':
        unsubKey = unsubDate.toISOString().substring(0, 7);
        break;
    }
    
    unsubscribed[unsubKey] = (unsubscribed[unsubKey] || 0) + 1;
  });
  
  // Add all hours for today when viewing today by hour
  if (dateRange === 'today' && groupBy === 'hour') {
    const today = new Date();
    for (let hour = 0; hour < 24; hour++) {
      const hourKey = new Date(today.getFullYear(), today.getMonth(), today.getDate(), hour).toISOString().substring(0, 13) + ':00';
      if (!grouped[hourKey]) {
        grouped[hourKey] = 0;
      }
    }
  } else if (dateRange === 'today') {
    const today = new Date().toISOString().substring(0, 10);
    if (!grouped[today]) {
      grouped[today] = 0;
    }
  }
  
  const allKeys = new Set([...Object.keys(grouped), ...Object.keys(unsubscribed)]);
  const sortedKeys = Array.from(allKeys).sort();
  
  const labels = sortedKeys.map(key => {
    const date = new Date(key);
    switch(groupBy) {
      case 'hour': return date.toLocaleDateString('en-US', {month: 'short', day: 'numeric'}) + ' ' + date.getHours() + ':00';
      case 'day': return date.toLocaleDateString('en-US', {month: 'short', day: 'numeric'});
      case 'week': return 'Week ' + date.toLocaleDateString('en-US', {month: 'short', day: 'numeric'});
      case 'month': return date.toLocaleDateString('en-US', {month: 'short', year: 'numeric'});
      default: return key;
    }
  });
  const values = sortedKeys.map(key => grouped[key] || 0);
  const unsubscribes = sortedKeys.map(key => unsubscribed[key] || 0);
  
  return { labels, values, unsubscribes };
}

// Initialize chart when subscribers section becomes visible
const subscribersSection = document.getElementById('subscribers');
if (subscribersSection) {
  const observer = new MutationObserver(function(mutations) {
    mutations.forEach(function(mutation) {
      if (mutation.type === 'attributes' && mutation.attributeName === 'style') {
        if (subscribersSection.style.display !== 'none') {
          setTimeout(initSubscriberChart, 100);
        }
      }
    });
  });
  observer.observe(subscribersSection, { attributes: true });
}
</script>