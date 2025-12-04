// Admin Dashboard JavaScript
document.addEventListener('DOMContentLoaded', function() {
  // Initialize dashboard
  initializeDashboard();
  
  // Handle responsive sidebar
  handleResponsiveSidebar();
  
  // Initialize charts with responsive options
  initializeCharts();
  
  // Handle table overflow
  handleTableOverflow();
  
  // Auto-update charts on control change
  setupAutoUpdate();
});

function initializeDashboard() {
  const links = document.querySelectorAll('.admin-sidebar ul li a.nav-link');
  const dashboardContent = document.getElementById('dashboard-content');

  links.forEach(link => {
    link.addEventListener('click', (e) => {
      e.preventDefault();
      
      // Remove active class from all links
      links.forEach(l => l.classList.remove('active'));
      link.classList.add('active');
      
      // Get section to show
      const section = link.getAttribute('data-section');
      const allSections = [
        'dashboard-content', 'event-management', 'community-management', 
        'subscribers', 'email-notifications', 'category-management', 
        'analytics', 'error-logs', 'monitoring', 'settings'
      ];
      
      // Hide all sections
      allSections.forEach(sectionId => {
        const element = document.getElementById(sectionId);
        if (element) {
          element.style.display = 'none';
        }
      });
      
      // Show target section
      if (section === 'dashboard') {
        if (dashboardContent) {
          dashboardContent.style.display = 'block';
        }
      } else {
        const targetSection = document.getElementById(section);
        if (targetSection) {
          targetSection.style.display = 'block';
        }
      }
      
      // Auto-close sidebar on mobile
      const sidebar = document.querySelector('.admin-sidebar');
      const overlay = document.querySelector('.sidebar-overlay');
      if (window.innerWidth <= 768 && sidebar && overlay) {
        sidebar.classList.remove('show');
        overlay.classList.remove('show');
      }
      
      // Scroll to top of content area
      const contentArea = document.querySelector('.admin-content-area');
      if (contentArea) {
        contentArea.scrollTop = 0;
      }
    });
  });
}

function handleResponsiveSidebar() {
  const sidebar = document.querySelector('.admin-sidebar');
  const toggleBtn = document.getElementById('sidebar-toggle');
  
  if (!sidebar) return;
  
  // Create overlay for mobile
  const overlay = document.createElement('div');
  overlay.className = 'sidebar-overlay';
  document.body.appendChild(overlay);
  
  // Toggle sidebar
  if (toggleBtn) {
    toggleBtn.addEventListener('click', function() {
      sidebar.classList.toggle('show');
      overlay.classList.toggle('show');
    });
  }
  
  // Close sidebar when clicking overlay
  overlay.addEventListener('click', function() {
    sidebar.classList.remove('show');
    overlay.classList.remove('show');
  });
  
  // Handle window resize
  window.addEventListener('resize', function() {
    if (window.innerWidth > 768) {
      sidebar.classList.remove('show');
      overlay.classList.remove('show');
    }
    
    // Refresh charts on resize
    setTimeout(() => {
      if (window.Chart) {
        Object.values(Chart.instances).forEach(chart => {
          chart.resize();
        });
      }
    }, 100);
  });
}

let eventChart, statusChart;

function initializeCharts() {
  // Use immediate fallback data first
  const fallbackData = {
    labels: ['Day 1', 'Day 2', 'Day 3', 'Day 4', 'Day 5', 'Day 6', 'Day 7'],
    growth_data: [1, 2, 1, 3, 2, 1, 4],
    published_count: window.dashboardData?.published_count || 0,
    pending_count: window.dashboardData?.pending_count || 0,
    draft_count: window.dashboardData?.draft_count || 0
  };
  renderCharts(fallbackData);
  
  // Then try to update with real data
  setTimeout(updateCharts, 100);
}

function updateCharts() {
  const dateFromEl = document.getElementById('chart-date-from');
  const dateToEl = document.getElementById('chart-date-to');
  const groupByEl = document.getElementById('chart-group-by');
  
  if (!dateFromEl || !dateToEl || !groupByEl) {
    console.log('Chart elements not found, skipping update');
    return;
  }
  
  const dateFrom = dateFromEl.value;
  const dateTo = dateToEl.value;
  const groupBy = groupByEl.value;
  
  fetch(ajaxurl, {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: new URLSearchParams({
      action: 'get_chart_data',
      date_from: dateFrom,
      date_to: dateTo,
      group_by: groupBy,
      nonce: window.adminNonce || ''
    })
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      renderCharts(data.data);
    }
  })
  .catch(error => {
    console.error('Error:', error);
    // Use fallback data immediately
    const fallbackData = {
      labels: generateLabels(dateFrom, dateTo, groupBy),
      growth_data: [1, 2, 1, 3, 2, 1, 4],
      published_count: window.dashboardData?.published_count || 0,
      pending_count: window.dashboardData?.pending_count || 0,
      draft_count: window.dashboardData?.draft_count || 0
    };
    console.log('Using fallback data:', fallbackData);
    renderCharts(fallbackData);
  });
}

function renderCharts(data) {
  // Destroy existing charts
  if (eventChart) eventChart.destroy();
  if (statusChart) statusChart.destroy();
  
  // Event Growth Chart
  const eventCtx = document.getElementById('eventChart');
  if (eventCtx && window.Chart) {
    eventChart = new Chart(eventCtx, {
      type: 'line',
      data: {
        labels: data.labels || [],
        datasets: [{
          label: 'Events Created',
          data: data.growth_data || [],
          borderColor: '#0073aa',
          backgroundColor: 'rgba(0, 115, 170, 0.1)',
          tension: 0.4,
          fill: true
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
          y: {
            beginAtZero: true,
            ticks: { stepSize: 1 }
          }
        }
      }
    });
  }
  
  // Event Status Chart
  const statusCtx = document.getElementById('statusChart');
  if (statusCtx && window.Chart) {
    statusChart = new Chart(statusCtx, {
      type: 'doughnut',
      data: {
        labels: ['Published', 'Pending', 'Draft'],
        datasets: [{
          data: [data.published_count || 0, data.pending_count || 0, data.draft_count || 0],
          backgroundColor: ['#28a745', '#ffc107', '#6c757d'],
          borderWidth: 0
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false
      }
    });
  }
}

function generateLabels(dateFrom, dateTo, groupBy) {
  const labels = [];
  const start = new Date(dateFrom);
  const end = new Date(dateTo);
  
  if (groupBy === 'hour') {
    for (let h = 0; h < 24; h++) {
      labels.push(h + ':00');
    }
  } else if (groupBy === 'day') {
    const current = new Date(start);
    while (current <= end) {
      labels.push(current.toLocaleDateString());
      current.setDate(current.getDate() + 1);
    }
  } else if (groupBy === 'week') {
    const current = new Date(start);
    let week = 1;
    while (current <= end) {
      labels.push('Week ' + week);
      current.setDate(current.getDate() + 7);
      week++;
    }
  } else if (groupBy === 'month') {
    const current = new Date(start);
    while (current <= end) {
      labels.push(current.toLocaleDateString('en-US', { month: 'short', year: 'numeric' }));
      current.setMonth(current.getMonth() + 1);
    }
  }
  
  return labels;
}

function setupAutoUpdate() {
  const preset = document.getElementById('date-range-preset');
  const dateFrom = document.getElementById('chart-date-from');
  const dateTo = document.getElementById('chart-date-to');
  const groupBy = document.getElementById('chart-group-by');
  const customDates = document.querySelectorAll('.custom-dates');
  
  if (!preset || !dateFrom || !dateTo || !groupBy) {
    console.log('Chart control elements not found');
    return;
  }
  
  if (preset) {
    preset.addEventListener('change', function() {
      if (this.value === 'custom') {
        customDates.forEach(el => el.style.display = 'flex');
      } else {
        customDates.forEach(el => el.style.display = 'none');
        setDateRange(this.value);
        updateCharts();
      }
    });
  }
  
  if (dateFrom) dateFrom.addEventListener('change', updateCharts);
  if (dateTo) dateTo.addEventListener('change', updateCharts);
  if (groupBy) groupBy.addEventListener('change', updateCharts);
  
  // Set initial date range
  setDateRange('last7days');
}

function setDateRange(preset) {
  const dateFrom = document.getElementById('chart-date-from');
  const dateTo = document.getElementById('chart-date-to');
  
  if (!dateFrom || !dateTo) return;
  
  const today = new Date();
  let from, to;
  
  switch(preset) {
    case 'today':
      from = to = today.toISOString().split('T')[0];
      break;
    case 'yesterday':
      const yesterday = new Date(today);
      yesterday.setDate(yesterday.getDate() - 1);
      from = to = yesterday.toISOString().split('T')[0];
      break;
    case 'last7days':
      const week = new Date(today);
      week.setDate(week.getDate() - 7);
      from = week.toISOString().split('T')[0];
      to = today.toISOString().split('T')[0];
      break;
    case 'lastweek':
      const lastWeekEnd = new Date(today);
      lastWeekEnd.setDate(lastWeekEnd.getDate() - lastWeekEnd.getDay());
      const lastWeekStart = new Date(lastWeekEnd);
      lastWeekStart.setDate(lastWeekStart.getDate() - 6);
      from = lastWeekStart.toISOString().split('T')[0];
      to = lastWeekEnd.toISOString().split('T')[0];
      break;
    case 'last30days':
      const month = new Date(today);
      month.setDate(month.getDate() - 30);
      from = month.toISOString().split('T')[0];
      to = today.toISOString().split('T')[0];
      break;
    case 'thismonth':
      from = new Date(today.getFullYear(), today.getMonth(), 1).toISOString().split('T')[0];
      to = today.toISOString().split('T')[0];
      break;
    case 'lastmonth':
      const lastMonth = new Date(today.getFullYear(), today.getMonth() - 1, 1);
      const lastMonthEnd = new Date(today.getFullYear(), today.getMonth(), 0);
      from = lastMonth.toISOString().split('T')[0];
      to = lastMonthEnd.toISOString().split('T')[0];
      break;
    case 'beginning':
      from = '2020-01-01';
      to = today.toISOString().split('T')[0];
      break;
  }
  
  if (dateFrom) dateFrom.value = from;
  if (dateTo) dateTo.value = to;
}

function handleTableOverflow() {
  const tables = document.querySelectorAll('.event-table');
  
  tables.forEach(table => {
    // Wrap table in scrollable container if not already wrapped
    if (!table.parentElement.classList.contains('table-wrapper')) {
      const wrapper = document.createElement('div');
      wrapper.className = 'table-wrapper';
      wrapper.style.overflowX = 'auto';
      wrapper.style.marginTop = '20px';
      
      table.parentNode.insertBefore(wrapper, table);
      wrapper.appendChild(table);
    }
  });
}

// Utility functions
function showMessage(message, type = 'success') {
  const alertDiv = document.createElement('div');
  alertDiv.className = `alert ${type}`;
  alertDiv.innerHTML = message;
  
  const contentArea = document.querySelector('.content-area');
  if (contentArea) {
    contentArea.insertBefore(alertDiv, contentArea.firstChild);
  }
  
  // Auto-remove after 5 seconds
  setTimeout(() => {
    if (alertDiv.parentNode) {
      alertDiv.remove();
    }
  }, 5000);
}

function showLoading(element) {
  if (element) {
    element.classList.add('loading');
    const spinner = document.createElement('span');
    spinner.className = 'spinner';
    element.prepend(spinner);
  }
}

function hideLoading(element) {
  if (element) {
    element.classList.remove('loading');
    const spinner = element.querySelector('.spinner');
    if (spinner) {
      spinner.remove();
    }
  }
}

// Refresh dashboard by reloading page
function refreshDashboard() {
  location.reload();
}

// Global functions for backward compatibility
window.deleteEvent = function(eventId, eventTitle) {
  if (!confirm(`Are you sure you want to delete "${eventTitle}"?`)) return;
  
  const adminNonce = document.querySelector('input[name="_wpnonce"]')?.value || '';
  
  fetch(ajaxurl || '/wp-admin/admin-ajax.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: new URLSearchParams({
      action: 'admin_delete_event',
      event_id: eventId,
      nonce: adminNonce
    })
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      showMessage(data.data, 'success');
      setTimeout(() => location.reload(), 1000);
    } else {
      showMessage(data.data, 'error');
    }
  })
  .catch(error => {
    console.error('Error:', error);
    showMessage('Network error occurred', 'error');
  });
};

function loadSectionContent(section) {
  const targetSection = document.getElementById(section);
  if (!targetSection) return;
  
  // Show loading state
  targetSection.innerHTML = '<div style="text-align: center; padding: 40px;"><div class="spinner"></div> Loading...</div>';
  targetSection.style.display = 'block';
  
  // Make AJAX call to get fresh content
  fetch(ajaxurl || '/wp-admin/admin-ajax.php', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/x-www-form-urlencoded',
    },
    body: new URLSearchParams({
      action: 'load_admin_section',
      section: section,
      nonce: window.adminNonce || ''
    })
  })
  .then(response => response.text())
  .then(html => {
    targetSection.innerHTML = html;
    targetSection.style.display = 'block';
  })
  .catch(error => {
    console.error('Error loading section:', error);
    targetSection.innerHTML = '<div style="text-align: center; padding: 40px; color: #dc3545;">Error loading content. Please refresh the page.</div>';
  });
}

// Export for module use
if (typeof module !== 'undefined' && module.exports) {
  module.exports = {
    showMessage,
    showLoading,
    hideLoading,
    loadSectionContent
  };
}
// Analytics functions
function refreshAnalytics() {
    const dateFrom = document.getElementById('date-from').value || new Date(new Date().getFullYear(), new Date().getMonth(), 1).toISOString().split('T')[0];
    const dateTo = document.getElementById('date-to').value || new Date().toISOString().split('T')[0];
    
    jQuery.post(ajaxurl, {
        action: 'get_analytics_data',
        date_from: dateFrom,
        date_to: dateTo,
        nonce: jQuery('#admin-nonce').val()
    }, function(response) {
        if (response.success) {
            updateAnalyticsDisplay(response.data);
        }
    });
}

function exportAnalytics() {
    window.open(ajaxurl + '?action=export_analytics&nonce=' + jQuery('#admin-nonce').val());
}

function updateAnalyticsDisplay(data) {
    if (data.event_analytics) {
        jQuery('#total-views').text(data.event_analytics.total_event_views.toLocaleString());
        jQuery('#email-clicks').text(data.event_analytics.total_event_clicks.toLocaleString());
    }
}

// Initialize date inputs
jQuery(document).ready(function($) {
    const today = new Date().toISOString().split('T')[0];
    const firstDay = new Date(new Date().getFullYear(), new Date().getMonth(), 1).toISOString().split('T')[0];
    
    $('#date-from').val(firstDay);
    $('#date-to').val(today);
});