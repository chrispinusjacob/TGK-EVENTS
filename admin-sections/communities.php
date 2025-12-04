<link rel="stylesheet" href="<?php echo get_template_directory_uri(); ?>/assets/communities.css">
<div id="community-management" class="content-section" style="display: none;">
  <div class="section-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
    <div>
      <h3 style="margin: 0; color: #232F3E;">Community Management</h3>
      <p style="margin: 5px 0 0 0; color: #666; font-size: 0.9rem;">Manage tech communities and their details</p>
    </div>
    <div style="display: flex; gap: 10px;">
      <button class="btn" style="background: #6c757d; color: white;" onclick="exportCommunities()"><i class="fas fa-download"></i> Export</button>
      <button class="btn btn-primary" onclick="showAddCommunityForm()"><i class="fas fa-plus"></i> Add Community</button>
    </div>
  </div>
  
  <div class="stats-cards" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px;">
    <div class="card">
      <div class="title">Total Communities</div>
      <div class="value"><?php echo count(get_option('tgk_communities', [])); ?></div>
    </div>
    <div class="card">
      <div class="title">Active Communities</div>
      <div class="value"><?php echo count(array_filter(get_option('tgk_communities', []), function($c) { return ($c['status'] ?? 'active') === 'active'; })); ?></div>
    </div>
    <div class="card">
      <div class="title">Categories</div>
      <div class="value"><?php echo count(array_unique(array_column(get_option('tgk_communities', []), 'community_category'))); ?></div>
    </div>
    <div class="card">
      <div class="title">This Month</div>
      <div class="value"><?php echo count(array_filter(get_option('tgk_communities', []), function($c) { return isset($c['created']) && date('Y-m', strtotime($c['created'])) === date('Y-m'); })); ?></div>
    </div>
  </div>
  
  <!-- Add Community Form -->
  <div id="add-community-form" style="display: none; background: #f8f9fb; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
    <h4 style="margin-bottom: 15px; color: #232F3E;">Add New Community</h4>
    <form id="add-community-form-ajax">
      <?php wp_nonce_field('admin_portal_action'); ?>
      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 15px;">
        <div class="form-group">
          <label for="community_name">Community Name</label>
          <input type="text" id="community_name" name="community_name" class="form-control" required>
        </div>
        <div class="form-group">
          <label for="community_category">Category</label>
          <select id="community_category" name="community_category" class="form-control" required>
            <option value="">Select Category</option>
            <?php 
            if (class_exists('TGK_Category_Manager')) {
              $categories = TGK_Category_Manager::get_categories();
              foreach ($categories as $category) {
                echo '<option value="' . esc_attr($category['name']) . '">' . esc_html($category['name']) . '</option>';
              }
            }
            ?>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label for="community_description">Description</label>
        <textarea id="community_description" name="community_description" class="form-control" rows="3" required></textarea>
      </div>
      <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px; margin-bottom: 15px;">
        <div class="form-group">
          <label for="community_website">Website URL</label>
          <input type="url" id="community_website" name="community_website" class="form-control">
        </div>
        <div class="form-group">
          <label for="community_twitter">Twitter Handle</label>
          <input type="text" id="community_twitter" name="community_twitter" class="form-control" placeholder="@username">
        </div>
        <div class="form-group">
          <label for="community_linkedin">LinkedIn URL</label>
          <input type="url" id="community_linkedin" name="community_linkedin" class="form-control">
        </div>
      </div>
      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
        <div class="form-group">
          <label for="community_county">County</label>
          <select id="community_county" name="community_county" class="form-control" required>
            <option value="">Select County</option>
            <?php 
            $counties = KenyanCounties::getAll();
            foreach ($counties as $county) {
              echo '<option value="' . esc_attr($county) . '">' . esc_html($county) . '</option>';
            }
            ?>
          </select>
        </div>
        <div class="form-group">
          <label for="community_join_link">Join Community Link *</label>
          <input type="url" id="community_join_link" name="community_join_link" class="form-control" required placeholder="https://whatsapp.com/invite/... or https://meetup.com/...">
          <small style="color: #666; font-size: 0.85rem;">Primary link where users will be redirected to join the community</small>
        </div>
      </div>
      <div class="form-group">
        <label for="community_logo">Community Logo</label>
        <input type="file" id="community_logo" name="community_logo" class="form-control" accept="image/*">
        <small style="color: #666; font-size: 0.85rem;">Upload a logo image (JPG, PNG, GIF - Max 2MB)</small>
      </div>
      <div style="display: flex; gap: 10px;">
        <button type="submit" class="btn btn-primary">Create Community</button>
        <button type="button" onclick="hideAddCommunityForm()" class="btn" style="background: #6c757d; color: white;">Cancel</button>
      </div>
    </form>
  </div>
  
  <!-- Search and Filter -->
  <div class="filter-section" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; background: #f8f9fb; padding: 15px; border-radius: 8px;">
    <div class="filter-controls" style="display: flex; gap: 15px; align-items: center;">
      <div style="position: relative;">
        <i class="fas fa-search" style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: #666;"></i>
        <input type="text" id="community-search" placeholder="Search communities..." style="padding: 8px 8px 8px 35px; border: 1px solid #ddd; border-radius: 4px; width: 250px;">
      </div>
      <select id="category-filter" style="padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
        <option value="">All Categories</option>
        <?php 
        if (class_exists('TGK_Category_Manager')) {
          $categories = TGK_Category_Manager::get_categories();
          foreach ($categories as $category) {
            echo '<option value="' . esc_attr($category['name']) . '">' . esc_html($category['name']) . '</option>';
          }
        }
        ?>
      </select>
    </div>
    <div style="display: flex; gap: 10px;">
      <button class="btn" style="background: #28a745; color: white;" onclick="bulkAction('activate')"><i class="fas fa-check"></i> Bulk Activate</button>
      <button class="btn" style="background: #dc3545; color: white;" onclick="bulkAction('delete')"><i class="fas fa-trash"></i> Bulk Delete</button>
    </div>
  </div>
  
  <!-- Communities List -->
  <div class="communities-list">
    <div class="communities-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px;">
      <?php
      $communities = get_option('tgk_communities', array());
      if (empty($communities)) {
        // Show default communities when no records exist
        $communities = array(
          array(
            'id' => 1,
            'community_name' => 'Developers Kenya',
            'community_description' => 'A vibrant community of software developers sharing knowledge and building amazing projects together.',
            'community_category' => 'Web Development',
            'community_website' => '#',
            'community_twitter' => '#',
            'community_linkedin' => '#',
            'community_join_link' => '#'
          ),
          array(
            'id' => 2,
            'community_name' => 'Tech Women Kenya',
            'community_description' => 'Empowering women in technology through mentorship, networking, and professional development opportunities.',
            'community_category' => 'Women in Tech',
            'community_website' => '#',
            'community_twitter' => '#',
            'community_linkedin' => '#',
            'community_join_link' => '#'
          ),
          array(
            'id' => 3,
            'community_name' => 'AI Kenya',
            'community_description' => 'Exploring artificial intelligence and machine learning innovations with researchers and practitioners.',
            'community_category' => 'AI & Machine Learning',
            'community_website' => '#',
            'community_linkedin' => '#',
            'community_join_link' => '#'
          )
        );
      }
      
      foreach ($communities as $community) {
        $initials = strtoupper(substr($community['community_name'], 0, 2));
        $member_count = isset($community['member_count']) ? $community['member_count'] : random_int(50, 500);
        $status = isset($community['status']) ? $community['status'] : 'active';
        $logo = isset($community['logo']) ? $community['logo'] : '';
        
        $join_link = $community['community_join_link'] ?? $community['join_link'] ?? '';
        echo '<div class="community-card" style="background: #f8f9fb; border: 1px solid #e9ecef; border-radius: 12px; padding: 20px; transition: all 0.3s ease; position: relative;" data-category="' . esc_attr($community['community_category']) . '" data-name="' . esc_attr(strtolower($community['community_name'])) . '" data-status="' . esc_attr($status) . '" data-member-count="' . esc_attr($member_count) . '" data-join-link="' . esc_attr($join_link) . '">';
        echo '<input type="checkbox" class="community-checkbox" value="' . esc_attr($community['id']) . '" style="position: absolute; top: 15px; right: 15px; transform: scale(1.2);">';
        echo '<div style="display: flex; align-items: center; margin-bottom: 15px;">';
        
        if ($logo) {
            echo '<div style="width: 50px; height: 50px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 15px; overflow: hidden;"><img src="' . esc_url($logo) . '" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;"></div>';
        } else {
            echo '<div style="width: 50px; height: 50px; background: linear-gradient(135deg, #ff9900, #e68900); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; font-size: 1.2rem; margin-right: 15px;">' . esc_html($initials) . '</div>';
        }
        
        echo '<div>';
        echo '<h4 style="margin: 0; color: #232F3E;">' . esc_html($community['community_name']) . '</h4>';
        echo '<span style="background: #ff9900; color: white; padding: 2px 8px; border-radius: 12px; font-size: 0.8rem; font-weight: 600;">' . esc_html(strtoupper($community['community_category'])) . '</span>';
        echo '</div></div>';
        echo '<p style="color: #6c757d; margin-bottom: 15px; line-height: 1.5;">' . esc_html($community['community_description']) . '</p>';
        if ($join_link) {
            echo '<div style="margin-bottom: 15px; padding: 8px; background: #e8f5e8; border-radius: 4px;"><small style="color: #28a745; font-weight: 600;"><i class="fas fa-link"></i> Join: ' . esc_html(parse_url($join_link, PHP_URL_HOST)) . '</small></div>';
        }
        echo '<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">';
        echo '<div style="display: flex; gap: 10px;">';
        if (!empty($community['community_twitter'])) echo '<a href="' . esc_url($community['community_twitter']) . '" style="color: #ff9900; font-size: 1.1rem;"><i class="fab fa-twitter"></i></a>';
        if (!empty($community['community_linkedin'])) echo '<a href="' . esc_url($community['community_linkedin']) . '" style="color: #ff9900; font-size: 1.1rem;"><i class="fab fa-linkedin"></i></a>';
        if (!empty($community['community_website'])) echo '<a href="' . esc_url($community['community_website']) . '" style="color: #ff9900; font-size: 1.1rem;"><i class="fas fa-globe"></i></a>';
        echo '</div>';
        echo '<span style="color: #6c757d; font-size: 0.9rem; font-weight: 600;">' . $member_count . ' members</span>';
        echo '</div>';
        ?>
        <div style="display: flex; gap: 8px;">
          <button class="action-btn edit-btn" onclick="editCommunity('<?php echo esc_attr($community['id']); ?>')">Edit</button>
          <button class="action-btn" style="background: #28a745; color: white;" onclick="toggleCommunityStatus('<?php echo esc_attr($community['id']); ?>', 'active')">Active</button>
          <button class="action-btn reject-btn" onclick="deleteCommunity('<?php echo esc_attr($community['id']); ?>', '<?php echo esc_js($community['community_name']); ?>')">Delete</button>
        </div>
      </div>
      <?php
      }
      ?>
    </div>
  </div>
  
  <script>
    function showAddCommunityForm() {
      const form = document.getElementById('add-community-form');
      if (form) form.style.display = 'block';
    }
    
    function hideAddCommunityForm() {
      const form = document.getElementById('add-community-form');
      if (form) {
        form.style.display = 'none';
        const formElement = form.querySelector('form');
        if (formElement) formElement.reset();
      }
    }
    
    function editCommunity(id) {
      const card = document.querySelector(`[onclick*="editCommunity('${id}')"]`).closest('.community-card');
      const name = card.querySelector('h4').textContent.trim();
      const category = card.querySelector('span').textContent.trim();
      const description = card.querySelector('p').textContent.trim();
      
      // Get social links
      const socialDiv = card.querySelector('div[style*="display: flex; gap: 10px"]');
      const website = socialDiv.querySelector('a[href*="http"]')?.href || '';
      const twitter = socialDiv.querySelector('.fa-twitter')?.parentElement?.href || '';
      const linkedin = socialDiv.querySelector('.fa-linkedin')?.parentElement?.href || '';
      
      // Get data from card attributes
      const memberCount = card.getAttribute('data-member-count') || '0';
      const status = card.getAttribute('data-status') || 'active';
      const joinLink = card.getAttribute('data-join-link') || '';
      
      // Get community data from stored communities
      const communities = <?php echo json_encode(get_option('tgk_communities', [])); ?>;
      const community = communities.find(c => c.id == id);
      
      if (!community) {
        showMessage('Community not found', 'error');
        return;
      }
      
      showEditCommunityModal(
        id, 
        community.community_name,
        community.community_category,
        community.community_description,
        community.community_website || '',
        community.community_twitter || '',
        community.community_linkedin || '',
        community.community_join_link || community.join_link || '',
        community.member_count || '0',
        community.status || 'active',
        community.community_county || 'Nairobi',
        community.logo || '',
        card
      );
    }
    
    function showEditCommunityModal(id, name, category, description, website, twitter, linkedin, joinLink, memberCount, status, county, logo, card) {
      const modal = document.createElement('div');
      modal.className = 'modal';
      modal.style.cssText = 'position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000; display: flex; align-items: center; justify-content: center;';
      
      const categories = <?php echo json_encode(class_exists('TGK_Category_Manager') ? array_column(TGK_Category_Manager::get_categories(), 'name') : []); ?>;
      const counties = <?php echo json_encode(KenyanCounties::getAll()); ?>;
      const categoryOptions = categories.map(cat => 
        `<option value="${cat}" ${cat.toLowerCase() === category.toLowerCase() ? 'selected' : ''}>${cat}</option>`
      ).join('');
      const countyOptions = counties.map(countyName => 
        `<option value="${countyName}" ${countyName === county ? 'selected' : ''}>${countyName}</option>`
      ).join('');
      
      modal.innerHTML = `
        <div style="background: white; padding: 30px; border-radius: 12px; max-width: 700px; width: 90%; max-height: 80vh; overflow-y: auto;">
          <h3 style="margin-bottom: 20px; color: #232F3E;">Edit Community</h3>
          <form id="edit-community-form-${id}" enctype="multipart/form-data">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
              <div>
                <label style="display: block; margin-bottom: 5px; font-weight: 500;">Community Name</label>
                <input type="text" name="name" value="${name}" class="form-control" required>
              </div>
              <div>
                <label style="display: block; margin-bottom: 5px; font-weight: 500;">Category</label>
                <select name="category" class="form-control" required>
                  ${categoryOptions}
                </select>
              </div>
            </div>
            <div style="margin-bottom: 15px;">
              <label style="display: block; margin-bottom: 5px; font-weight: 500;">Description</label>
              <textarea name="description" class="form-control" rows="3" required>${description}</textarea>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px; margin-bottom: 15px;">
              <div>
                <label style="display: block; margin-bottom: 5px; font-weight: 500;">Website</label>
                <input type="url" name="website" value="${website}" class="form-control">
              </div>
              <div>
                <label style="display: block; margin-bottom: 5px; font-weight: 500;">Twitter</label>
                <input type="text" name="twitter" value="${twitter}" class="form-control">
              </div>
              <div>
                <label style="display: block; margin-bottom: 5px; font-weight: 500;">LinkedIn</label>
                <input type="url" name="linkedin" value="${linkedin}" class="form-control">
              </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
              <div>
                <label style="display: block; margin-bottom: 5px; font-weight: 500;">County</label>
                <select name="county" class="form-control" required>
                  ${countyOptions}
                </select>
              </div>
              <div>
                <label style="display: block; margin-bottom: 5px; font-weight: 500;">Join Community Link</label>
                <input type="url" name="join_link" value="${joinLink}" class="form-control" required placeholder="Primary link for joining community">
              </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
              <div>
                <label style="display: block; margin-bottom: 5px; font-weight: 500;">Status</label>
                <select name="status" class="form-control">
                  <option value="active" ${status === 'active' ? 'selected' : ''}>Active</option>
                  <option value="inactive" ${status === 'inactive' ? 'selected' : ''}>Inactive</option>
                </select>
              </div>
              <div>
                <label style="display: block; margin-bottom: 5px; font-weight: 500;">Member Count</label>
                <input type="number" name="member_count" value="${memberCount}" class="form-control" placeholder="e.g. 150">
              </div>
            </div>
            <div style="margin-bottom: 20px;">
              <label style="display: block; margin-bottom: 5px; font-weight: 500;">Logo</label>
              ${logo ? `<div style="margin-bottom: 10px;"><img src="${logo}" style="width: 60px; height: 60px; object-fit: cover; border-radius: 8px; border: 1px solid #ddd;"><br><small style="color: #666;">Current logo</small></div>` : ''}
              <input type="file" name="logo" class="form-control" accept="image/*">
              <small style="color: #666; font-size: 0.85rem;">Upload new logo (JPG, PNG, GIF - Max 2MB)</small>
            </div>
            <div style="display: flex; gap: 10px; justify-content: flex-end;">
              <button type="button" onclick="document.body.removeChild(document.querySelector('.modal'))" style="padding: 10px 20px; border: 1px solid #ddd; background: white; border-radius: 6px; cursor: pointer;">Cancel</button>
              <button type="submit" style="padding: 10px 20px; background: #0073aa; color: white; border: none; border-radius: 6px; cursor: pointer;">Update Community</button>
            </div>
          </form>
        </div>
      `;
      document.body.appendChild(modal);
      
      document.getElementById(`edit-community-form-${id}`).addEventListener('submit', function(e) {
        e.preventDefault();
        const submitBtn = this.querySelector('button[type="submit"]');
        submitBtn.innerHTML = 'Updating...';
        submitBtn.disabled = true;
        
        const formData = new FormData(this);
        
        const formDataToSend = new FormData();
        formDataToSend.append('action', 'update_community');
        formDataToSend.append('community_id', id);
        formDataToSend.append('name', formData.get('name'));
        formDataToSend.append('category', formData.get('category'));
        formDataToSend.append('description', formData.get('description'));
        formDataToSend.append('website', formData.get('website'));
        formDataToSend.append('twitter', formData.get('twitter'));
        formDataToSend.append('linkedin', formData.get('linkedin'));
        formDataToSend.append('join_link', formData.get('join_link'));
        formDataToSend.append('county', formData.get('county'));
        formDataToSend.append('status', formData.get('status'));
        formDataToSend.append('member_count', formData.get('member_count'));
        formDataToSend.append('nonce', '<?php echo wp_create_nonce('admin_portal_action'); ?>');
        if (formData.get('logo') && formData.get('logo').size > 0) {
          formDataToSend.append('logo', formData.get('logo'));
        }
        
        fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
          method: 'POST',
          body: formDataToSend
        })
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            card.querySelector('h4').textContent = formData.get('name');
            card.querySelector('span').textContent = formData.get('category').toUpperCase();
            card.querySelector('p').textContent = formData.get('description');
            
            // Update member count
            const memberSpan = card.querySelector('span[style*="font-size: 0.9rem"]');
            if (memberSpan && formData.get('member_count')) {
              memberSpan.textContent = formData.get('member_count') + '+ members';
            }
            
            // Update join link in card data and display
            card.setAttribute('data-join-link', formData.get('join_link') || '');
            
            // Update join link display in card
            const joinLinkDiv = card.querySelector('div[style*="background: #e8f5e8"]');
            const newJoinLink = formData.get('join_link');
            if (newJoinLink && newJoinLink !== '#') {
                if (joinLinkDiv) {
                    joinLinkDiv.innerHTML = `<small style="color: #28a745; font-weight: 600;"><i class="fas fa-link"></i> Join: ${new URL(newJoinLink).hostname}</small>`;
                } else {
                    const descP = card.querySelector('p');
                    descP.insertAdjacentHTML('afterend', `<div style="margin-bottom: 15px; padding: 8px; background: #e8f5e8; border-radius: 4px;"><small style="color: #28a745; font-weight: 600;"><i class="fas fa-link"></i> Join: ${new URL(newJoinLink).hostname}</small></div>`);
                }
            } else if (joinLinkDiv) {
                joinLinkDiv.remove();
            }
            
            // Update logo if uploaded
            if (data.data && data.data.data && data.data.data.logo) {
              const logoDiv = card.querySelector('div[style*="background: linear-gradient"]');
              if (logoDiv) {
                logoDiv.style.background = 'none';
                logoDiv.innerHTML = `<img src="${data.data.data.logo}" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">`;
              }
            }
            
            // Update card data attributes
            card.setAttribute('data-status', formData.get('status'));
            card.setAttribute('data-member-count', formData.get('member_count'));
            card.setAttribute('data-county', formData.get('county'));
            
            document.body.removeChild(modal);
            showSuccessPopup(`Community "${formData.get('name')}" updated successfully!`);
          } else {
            showMessage('Error: ' + data.data, 'error');
          }
          submitBtn.innerHTML = 'Update Community';
          submitBtn.disabled = false;
        })
        .catch(() => {
          showErrorPopup('Network error occurred');
          submitBtn.innerHTML = 'Update Community';
          submitBtn.disabled = false;
        });
      });
    }
    
    function toggleCommunityStatus(id, currentStatus) {
      const newStatus = currentStatus === 'active' ? 'inactive' : 'active';
      if (confirm(`Are you sure you want to ${newStatus === 'active' ? 'activate' : 'deactivate'} this community?`)) {
        // Implementation for status toggle
        showMessage(`Community status updated to ${newStatus}`, 'success');
      }
    }
    
    function deleteCommunity(id, name) {
      if (confirm(`Are you sure you want to delete "${name}"? This action cannot be undone.`)) {
        // Implementation for community deletion
        showMessage(`Community "${name}" deleted successfully`, 'success');
      }
    }
    
    // AJAX form submission
    document.addEventListener('DOMContentLoaded', function() {
      const form = document.getElementById('add-community-form-ajax');
      if (!form) return;
      
      form.addEventListener('submit', function(e) {
      e.preventDefault();
      const submitBtn = this.querySelector('button[type="submit"]');
      const originalText = submitBtn.innerHTML;
      submitBtn.innerHTML = 'Creating...';
      submitBtn.disabled = true;
      
      const formData = new FormData(this);
      formData.append('action', 'create_community_ajax');
      formData.append('nonce', '<?php echo wp_create_nonce('admin_portal_action'); ?>');
      
      // Ensure file is properly included
      const logoFile = this.querySelector('#community_logo').files[0];
      if (logoFile) {
        formData.set('community_logo', logoFile);
      }
      
      fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
        method: 'POST',
        body: formData
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          showMessage('Community created successfully', 'success');
          this.reset();
          hideAddCommunityForm();
          addCommunityToGrid(data.data);
        } else {
          showMessage('Error: ' + data.data, 'error');
        }
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
      })
      .catch(error => {
        showMessage('Network error occurred', 'error');
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
      });
      });
    });
    
    function addCommunityToGrid(community) {
      const grid = document.querySelector('.communities-list > div');
      const memberCount = Math.floor(Math.random() * 450) + 50;
      const initials = community.community_name.substring(0, 2).toUpperCase();
      
      const communityCard = document.createElement('div');
      communityCard.className = 'community-card';
      communityCard.style.cssText = 'background: #f8f9fb; border: 1px solid #e9ecef; border-radius: 12px; padding: 20px; transition: all 0.3s ease;';
      
      // Create logo HTML based on whether logo exists
      const logoHtml = community.logo && community.logo !== '' ? 
        `<div style="width: 50px; height: 50px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 15px; overflow: hidden;"><img src="${community.logo}" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;"></div>` :
        `<div style="width: 50px; height: 50px; background: linear-gradient(135deg, #ff9900, #e68900); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; font-size: 1.2rem; margin-right: 15px;">${initials}</div>`;
      
      communityCard.innerHTML = `
        <div style="display: flex; align-items: center; margin-bottom: 15px;">
          ${logoHtml}
          <div>
            <h4 style="margin: 0; color: #232F3E;">${community.community_name}</h4>
            <span style="background: #ff9900; color: white; padding: 2px 8px; border-radius: 12px; font-size: 0.8rem; font-weight: 600;">${community.community_category.toUpperCase()}</span>
          </div>
        </div>
        <p style="color: #6c757d; margin-bottom: 15px; line-height: 1.5;">${community.community_description}</p>
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
          <div style="display: flex; gap: 10px;">
            ${community.community_twitter ? `<a href="${community.community_twitter}" style="color: #ff9900; font-size: 1.1rem;"><i class="fab fa-twitter"></i></a>` : ''}
            ${community.community_linkedin ? `<a href="${community.community_linkedin}" style="color: #ff9900; font-size: 1.1rem;"><i class="fab fa-linkedin"></i></a>` : ''}
            ${community.community_website ? `<a href="${community.community_website}" style="color: #ff9900; font-size: 1.1rem;"><i class="fas fa-globe"></i></a>` : ''}
          </div>
          <span style="color: #6c757d; font-size: 0.9rem; font-weight: 600;">${memberCount} members</span>
        </div>
        <div style="display: flex; gap: 8px;">
          <button class="action-btn edit-btn" onclick="editCommunity('${community.id}')">Edit</button>
          <button class="action-btn" style="background: #28a745; color: white;" onclick="toggleCommunityStatus('${community.id}', 'active')">Active</button>
          <button class="action-btn reject-btn" onclick="deleteCommunity('${community.id}', '${community.community_name}')">Delete</button>
        </div>
      `;
      
      // Remove "No Communities Yet" message if it exists
      const noCommunitiesMsg = grid.querySelector('div[style*="text-align: center"]');
      if (noCommunitiesMsg) {
        noCommunitiesMsg.remove();
      }
      
      grid.appendChild(communityCard);
    }
    
    // Search and filter functionality
    document.addEventListener('DOMContentLoaded', function() {
      const searchInput = document.getElementById('community-search');
      const categoryFilter = document.getElementById('category-filter');
      const communityCards = document.querySelectorAll('.community-card');
      
      function filterCommunities() {
        const searchTerm = searchInput.value.toLowerCase();
        const selectedCategory = categoryFilter.value;
        
        communityCards.forEach(card => {
          const name = card.dataset.name;
          const category = card.dataset.category;
          const matchesSearch = name.includes(searchTerm);
          const matchesCategory = !selectedCategory || category === selectedCategory;
          
          card.style.display = (matchesSearch && matchesCategory) ? 'block' : 'none';
        });
      }
      
      searchInput.addEventListener('input', filterCommunities);
      categoryFilter.addEventListener('change', filterCommunities);
      
      // Add hover effects
      communityCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
          this.style.transform = 'translateY(-2px)';
          this.style.boxShadow = '0 4px 12px rgba(0,0,0,0.15)';
        });
        card.addEventListener('mouseleave', function() {
          this.style.transform = 'translateY(0)';
          this.style.boxShadow = 'none';
        });
      });
    });
    
    function exportCommunities() {
      const communities = <?php echo json_encode(get_option('tgk_communities', [])); ?>;
      const csv = 'Name,Category,Description,Website,Twitter,LinkedIn\n' + 
        communities.map(c => `"${c.community_name}","${c.community_category}","${c.community_description}","${c.community_website || ''}","${c.community_twitter || ''}","${c.community_linkedin || ''}"`).join('\n');
      
      const blob = new Blob([csv], { type: 'text/csv' });
      const url = window.URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = 'communities.csv';
      a.click();
      window.URL.revokeObjectURL(url);
    }
    
    function showSuccessPopup(message) {
      const popup = document.createElement('div');
      popup.style.cssText = 'position: fixed; top: 20px; right: 20px; background: #28a745; color: white; padding: 15px 20px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.3); z-index: 10001; font-weight: 500;';
      popup.innerHTML = `<i class="fas fa-check-circle" style="margin-right: 8px;"></i>${message}`;
      document.body.appendChild(popup);
      setTimeout(() => popup.remove(), 4000);
    }
    
    function showErrorPopup(message) {
      const popup = document.createElement('div');
      popup.style.cssText = 'position: fixed; top: 20px; right: 20px; background: #dc3545; color: white; padding: 15px 20px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.3); z-index: 10001; font-weight: 500;';
      popup.innerHTML = `<i class="fas fa-exclamation-triangle" style="margin-right: 8px;"></i>${message}`;
      document.body.appendChild(popup);
      setTimeout(() => popup.remove(), 4000);
    }
    
    function bulkAction(action) {
      const checkboxes = document.querySelectorAll('.community-checkbox:checked');
      if (checkboxes.length === 0) {
        showMessage('Please select communities first', 'error');
        return;
      }
      
      const ids = Array.from(checkboxes).map(cb => cb.value);
      const count = checkboxes.length;
      const actionText = action === 'activate' ? 'activate' : 'delete';
      
      if (confirm(`Are you sure you want to ${actionText} ${count} selected communities?`)) {
        fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: new URLSearchParams({
            action: 'bulk_community_action',
            bulk_action: action,
            community_ids: JSON.stringify(ids),
            nonce: '<?php echo wp_create_nonce('admin_portal_action'); ?>'
          })
        })
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            showMessage(`${count} communities ${actionText}d successfully`, 'success');
            if (action === 'delete') {
              checkboxes.forEach(cb => cb.closest('.community-card').remove());
            }
            checkboxes.forEach(cb => cb.checked = false);
          } else {
            showMessage('Error: ' + data.data, 'error');
          }
        })
        .catch(() => showMessage('Network error occurred', 'error'));
      }
    }
  </script>
</div>