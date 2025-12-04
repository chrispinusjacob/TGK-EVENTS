<link rel="stylesheet" href="<?php echo get_template_directory_uri(); ?>/assets/settings.css">
<div id="settings" style="display: none;">
  <h3>Portal Settings</h3>
  
  <form method="post" id="settings-form">
    <?php wp_nonce_field('admin_portal_action'); ?>
    
    <div class="settings-grid">
      <div class="form-section">
        <h4>General Settings</h4>
        
        <div class="form-group">
          <label for="site_title">Site Title</label>
          <input type="text" id="site_title" name="site_title" class="form-control" value="<?php echo esc_attr(get_bloginfo('name')); ?>" readonly>
          <small>Managed in WordPress General Settings</small>
        </div>
      </div>
    </div>
  </form>
</div>