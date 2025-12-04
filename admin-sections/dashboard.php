<div id="dashboard-content">
  <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
    <h2>Dashboard Overview</h2>
    <button class="refresh-btn" onclick="updateAllSections()" style="background: #0073aa; color: white; border: none; padding: 8px 16px; border-radius: 4px; cursor: pointer;"><i class="fas fa-sync-alt"></i></button>
  </div>
  <div class="cards">
    <div class="card">
      <div class="title">Total Events</div>
      <div class="value"><?php echo $total_events; ?></div>
    </div>
    <div class="card">
      <div class="title">Published Events</div>
      <div class="value"><?php echo $published_count; ?></div>
    </div>
    <div class="card">
      <div class="title">Pending Events</div>
      <div class="value"><?php echo $pending_count; ?></div>
    </div>
    <div class="card">
      <div class="title">Subscribers</div>
      <div class="value"><?php echo TGK_Subscription_Manager::get_subscriber_count(); ?></div>
    </div>
  </div>

  <div class="charts">
    <div class="chart">
      <h3>Event Growth</h3>
      <canvas id="eventChart" style="max-height: 300px;"></canvas>
    </div>
    <div class="chart">
      <h3>Event Status</h3>
      <canvas id="statusChart" style="max-height: 300px;"></canvas>
    </div>
  </div>
</div>