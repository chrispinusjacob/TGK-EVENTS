<link rel="stylesheet" href="<?php echo get_template_directory_uri(); ?>/assets/event-management.css">
<div id="event-management" style="display: none;">
  <h3>Event Management</h3>
  
  <div style="margin-bottom: 30px;">
    <h4 style="margin-bottom: 15px;">Create New Event</h4>
    <form id="admin-event-form" enctype="multipart/form-data">
      <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
        <div class="form-group">
          <label for="event_title">Event Title *</label>
          <input type="text" id="event_title" name="event_title" class="form-control" required minlength="5">
        </div>
        <div class="form-group">
          <label for="event_category">Category *</label>
          <select id="event_category" name="event_category" class="form-control" required>
            <option value="">Select Category</option>
            <?php echo TGK_Category_Manager::get_category_options(); ?>
          </select>
        </div>
      </div>
      
      <div class="form-group">
        <label for="event_description">Description *</label>
        <textarea id="event_description" name="event_description" class="form-control" required placeholder="Enter event description..." minlength="20" rows="4" maxlength="1000"></textarea>
        <small style="color: #666; font-size: 0.9rem; margin-top: 5px; display: block;">20-1000 characters</small>
      </div>
      
      <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
        <div class="form-group">
          <label for="event_date">Event Date & Time *</label>
          <input type="datetime-local" id="event_date" name="event_date" class="form-control" required min="<?php echo date('Y-m-d\TH:i'); ?>">
        </div>
        <div class="form-group">
          <label for="event_mode">Event Mode *</label>
          <select id="event_mode" name="event_mode" class="form-control" required>
            <option value="">Select Mode</option>
            <option value="online">Online</option>
            <option value="physical">Physical</option>
            <option value="hybrid">Hybrid</option>
          </select>
        </div>
      </div>
      
      <div class="form-group" id="admin-county-group" style="display: none;">
        <label for="event_county">County *</label>
        <select id="event_county" name="event_county" class="form-control">
          <option value="">Select County</option>
          <?php 
          require_once get_template_directory() . '/classes/KenyanCounties.php';
          $counties = KenyanCounties::getAll();
          foreach ($counties as $county) {
              echo '<option value="' . esc_attr($county) . '">' . esc_html($county) . '</option>';
          }
          ?>
        </select>
      </div>
      
      <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
        <div class="form-group">
          <label for="event_link">Event Registration Link *</label>
          <input type="url" id="event_link" name="event_link" class="form-control" required placeholder="https://example.com/register">
          <small style="color: #666; font-size: 0.9rem; margin-top: 5px; display: block;">Link where people can register for your event</small>
        </div>
        <div class="form-group">
          <label for="event_image">Event Image</label>
          <input type="file" id="event_image" name="event_image" class="form-control" accept="image/jpeg,image/png,image/webp">
          <small style="color: #666; font-size: 0.9rem; margin-top: 5px; display: block;">JPEG, PNG, or WebP (max 2MB)</small>
        </div>
      </div>
      
      <button type="submit" class="btn btn-primary" style="padding: 10px 30px; font-size: 16px;">
        <i class="fas fa-plus"></i> Create Event
      </button>
    </form>
    
    <script>
    // Admin form event mode handling
    document.getElementById('event_mode').addEventListener('change', function() {
        const countyGroup = document.getElementById('admin-county-group');
        const countySelect = document.getElementById('event_county');
        
        if (this.value === 'physical' || this.value === 'hybrid') {
            countyGroup.style.display = 'block';
            countySelect.required = true;
            // Add visual indicator
            countyGroup.style.animation = 'fadeIn 0.3s ease-in';
        } else {
            countyGroup.style.display = 'none';
            countySelect.required = false;
            countySelect.value = '';
        }
    });
    
    // Trigger change event on page load to set initial state
    document.addEventListener('DOMContentLoaded', function() {
        const modeSelect = document.getElementById('event_mode');
        if (modeSelect) {
            modeSelect.dispatchEvent(new Event('change'));
        }
    });
    
    // Admin form validation
    document.getElementById('admin-event-form').addEventListener('submit', function(e) {
        const submitBtn = this.querySelector('button[type="submit"]');
        const title = document.getElementById('event_title').value.trim();
        const description = document.getElementById('event_description').value.trim();
        const mode = document.getElementById('event_mode').value;
        const county = document.getElementById('event_county').value;
        const file = document.getElementById('event_image').files[0];
        
        // Prevent double submission
        if (submitBtn.disabled) {
            e.preventDefault();
            return;
        }
        
        // Prevent default form submission
        e.preventDefault();
        
        if (title.length < 5) {
            alert('Event title must be at least 5 characters long.');
            return;
        }
        
        if (description.length < 20) {
            alert('Event description must be at least 20 characters long.');
            return;
        }
        
        const eventDate = new Date(document.getElementById('event_date').value);
        const now = new Date();
        if (eventDate <= now) {
            alert('Event date must be in the future.');
            return;
        }
        
        if ((mode === 'physical' || mode === 'hybrid') && !county) {
            alert('County is required for physical and hybrid events.');
            document.getElementById('event_county').focus();
            return;
        }
        
        if (file) {
            const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
            const maxSize = 2 * 1024 * 1024; // 2MB
            const minSize = 1024; // 1KB minimum
            
            // Check file type
            if (!allowedTypes.includes(file.type)) {
                alert('Invalid image format. Please select a JPEG, PNG, or WebP image.');
                return;
            }
            
            // Check file size
            if (file.size > maxSize) {
                alert('Image file is too large. Maximum size allowed is 2MB.');
                return;
            }
            
            if (file.size < minSize) {
                alert('Image file is too small. Please select a valid image file.');
                return;
            }
            
            // Check dimensions using FileReader and Image
            const reader = new FileReader();
            reader.onload = function(e) {
                const img = new Image();
                img.onload = function() {
                    if (this.width < 50 || this.height < 50) {
                        alert('Image is too small. Minimum dimensions are 50x50 pixels.');
                        document.getElementById('event_image').value = '';
                        return;
                    }
                };
                img.onerror = function() {
                    alert('Invalid image file. Please upload a valid JPEG, PNG, or WebP image.');
                    document.getElementById('event_image').value = '';
                };
                img.src = e.target.result;
            };
            reader.readAsDataURL(file);
        }
        
        // If validation passes, submit via AJAX
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating Event...';
        
        const formData = new FormData(this);
        formData.append('action', 'admin_create_event');
        formData.append('nonce', '<?php echo wp_create_nonce('admin_portal_action'); ?>');
        
        console.log('Submitting event creation form...');
        
        fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
            method: 'POST',
            body: formData
        })
        .then(response => {
            console.log('Response status:', response.status);
            console.log('Response headers:', response.headers);
            if (!response.ok) {
                throw new Error('Network response was not ok: ' + response.status);
            }
            return response.text().then(text => {
                console.log('Raw response:', text);
                try {
                    return JSON.parse(text);
                } catch (e) {
                    console.error('JSON parse error:', e);
                    console.error('Response text:', text);
                    throw new Error('Invalid JSON response');
                }
            });
        })
        .then(data => {
            console.log('Response data:', data);
            if (data.success) {
                // Show success message
                const successDiv = document.createElement('div');
                successDiv.className = 'alert success';
                successDiv.innerHTML = data.data;
                successDiv.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 9999; padding: 10px 15px; background: #d4edda; color: #155724; border: 1px solid #c3e6cb; border-radius: 4px;';
                document.body.appendChild(successDiv);
                setTimeout(() => successDiv.remove(), 3000);
                
                // Reset form
                document.getElementById('admin-event-form').reset();
                document.getElementById('admin-county-group').style.display = 'none';
                document.getElementById('event_county').required = false;
                
                // Update events count in dashboard if visible
                const totalEventsEl = document.getElementById('total-events');
                const publishedEventsEl = document.getElementById('published-events');
                if (totalEventsEl) {
                    totalEventsEl.textContent = parseInt(totalEventsEl.textContent) + 1;
                }
                if (publishedEventsEl) {
                    publishedEventsEl.textContent = parseInt(publishedEventsEl.textContent) + 1;
                }
            } else {
                alert('Error: ' + (data.data || 'Unknown error'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while creating the event. Check console for details.');
        })
        .finally(() => {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-plus"></i> Create Event';
        });
    });
    </script>
    

    
    <script>

    

    
    window.changeEventStatus = function(eventId, status) {
        const formData = new FormData();
        formData.append('action', 'admin_change_status');
        formData.append('event_id', eventId);
        formData.append('new_status', status);
        formData.append('nonce', '<?php echo wp_create_nonce('admin_portal_action'); ?>');
        
        fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error: ' + (data.data || 'Unknown error'));
            }
        });
    };
    
    window.openFullEdit = function(eventId) {
        const row = document.querySelector(`input[value="${eventId}"]`).closest('tr');
        const title = row.querySelector('td:nth-child(3) strong').textContent;
        const category = row.querySelector('td:nth-child(4) span')?.textContent || '';
        const dateText = row.querySelector('td:nth-child(5)').textContent.trim();
        const mode = row.querySelector('td:nth-child(6) span')?.textContent || '';
        const county = row.querySelector('td:nth-child(6) small')?.textContent || '';
        const link = row.querySelector('td:nth-child(7) a')?.href || '';
        const trackingCode = row.querySelector('td:nth-child(8) code')?.textContent || '';
        const email = row.querySelector('td:nth-child(9) a')?.textContent || '';
        const status = row.querySelector('.status-badge').textContent.toLowerCase();
        const imageUrl = row.querySelector('td:nth-child(2) img')?.src || '';
        
        // Get event data via AJAX to get proper date format
        fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({
                action: 'get_event_data',
                event_id: eventId,
                nonce: '<?php echo wp_create_nonce('admin_portal_action'); ?>'
            })
        })
        .then(response => response.json())
        .then(eventData => {
            const dateValue = eventData.success ? eventData.data.date : '';
            const currentCounty = eventData.success ? eventData.data.county : county;
        
        const modal = document.createElement('div');
        modal.id = 'full-edit-modal-' + eventId;
        modal.style.cssText = 'position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; display: flex; align-items: center; justify-content: center;';
        
        modal.innerHTML = `
            <div style="background: white; padding: 30px; border-radius: 8px; width: 90%; max-width: 700px; max-height: 90%; overflow-y: auto;">
                <h3>Edit Event: ${title}</h3>
                <form id="full-edit-form-${eventId}">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                        <div>
                            <label>Title</label>
                            <input type="text" id="full-title-${eventId}" value="${title}" style="width: 100%; padding: 8px;">
                        </div>
                        <div>
                            <label>Category</label>
                            <select id="full-category-${eventId}" style="width: 100%; padding: 8px;">
                                <option value="">Select Category</option>
                                <?php echo TGK_Category_Manager::get_category_options(); ?>
                            </select>
                        </div>
                    </div>
                    <div style="margin-bottom: 15px;">
                        <label>Description</label>
                        <textarea id="full-description-${eventId}" style="width: 100%; padding: 8px; height: 80px;">${eventData.success ? eventData.data.description : ''}</textarea>
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                        <div>
                            <label>Date & Time</label>
                            <input type="datetime-local" id="full-date-${eventId}" value="${dateValue}" style="width: 100%; padding: 8px;">
                        </div>
                        <div>
                            <label>Mode</label>
                            <select id="full-mode-${eventId}" style="width: 100%; padding: 8px;">
                                <option value="online" ${mode === 'online' ? 'selected' : ''}>Online</option>
                                <option value="physical" ${mode === 'physical' ? 'selected' : ''}>Physical</option>
                                <option value="hybrid" ${mode === 'hybrid' ? 'selected' : ''}>Hybrid</option>
                            </select>
                        </div>
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                        <div id="county-group-${eventId}" style="display: ${mode === 'online' ? 'none' : 'block'};">
                            <label>County</label>
                            <select id="full-county-${eventId}" style="width: 100%; padding: 8px;">
                                <option value="">Select County</option>
                                <?php 
                                require_once get_template_directory() . '/classes/KenyanCounties.php';
                                $counties = KenyanCounties::getAll();
                                foreach ($counties as $countyOption) {
                                    echo '<option value="' . esc_attr($countyOption) . '">' . esc_html($countyOption) . '</option>';
                                }
                                ?>
                            </select>
                        </div>
                        <div style="${mode === 'online' ? 'grid-column: 1 / -1;' : ''}">
                            <label>Registration Link</label>
                            <input type="url" id="full-link-${eventId}" value="${link}" style="width: 100%; padding: 8px;">
                        </div>
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                        <div>
                            <label>Tracking Code</label>
                            <input type="text" id="full-tracking-${eventId}" value="${trackingCode}" style="width: 100%; padding: 8px;">
                        </div>
                        <div>
                            <label>Submitter Email</label>
                            <input type="email" id="full-email-${eventId}" value="${email}" style="width: 100%; padding: 8px;">
                        </div>
                    </div>
                    <div style="margin-bottom: 15px;">
                        <label>Status</label>
                        <select id="full-status-${eventId}" style="width: 100%; padding: 8px;">
                            <option value="pending" ${status.includes('submitted') ? 'selected' : ''}>Pending</option>
                            <option value="draft" ${status.includes('review') ? 'selected' : ''}>Draft</option>
                            <option value="publish" ${status.includes('approved') ? 'selected' : ''}>Published</option>
                        </select>
                    </div>
                    <div style="margin-bottom: 15px;">
                        <label>Event Image</label>
                        ${imageUrl ? `<div style="margin-bottom: 10px;"><img src="${imageUrl}" style="max-width: 100px; height: auto; border-radius: 4px;"><br><small>Current image</small></div>` : ''}
                        <input type="file" id="full-image-${eventId}" accept="image/*" style="width: 100%; padding: 8px;">
                    </div>
                    <div style="text-align: right;">
                        <button type="button" onclick="window.saveFullEdit(${eventId})" style="background: #0073aa; color: white; padding: 10px 20px; border: none; border-radius: 4px; margin-right: 10px;">Save Changes</button>
                        <button type="button" onclick="window.closeFullEdit(${eventId})" style="background: #666; color: white; padding: 10px 20px; border: none; border-radius: 4px;">Cancel</button>
                    </div>
                </form>
            </div>
        `;
        
        document.body.appendChild(modal);
        
        // Set current county selection
        const countySelect = document.getElementById('full-county-' + eventId);
        if (county) {
            for (let option of countySelect.options) {
                if (option.value === county) {
                    option.selected = true;
                    break;
                }
            }
        }
        
        // Set current category selection
        const categorySelect = document.getElementById('full-category-' + eventId);
        if (category) {
            for (let option of categorySelect.options) {
                if (option.value === category) {
                    option.selected = true;
                    break;
                }
            }
        }
        
        // Add event listener for mode change
        document.getElementById('full-mode-' + eventId).addEventListener('change', function() {
            const countyGroup = document.getElementById('county-group-' + eventId);
            const linkDiv = countyGroup.nextElementSibling;
            if (this.value === 'online') {
                countyGroup.style.display = 'none';
                linkDiv.style.gridColumn = '1 / -1';
            } else {
                countyGroup.style.display = 'block';
                linkDiv.style.gridColumn = '';
            }
        });
        });
    };
    
    window.saveFullEdit = function(eventId) {
        const formData = new FormData();
        formData.append('action', 'admin_edit_event');
        formData.append('event_id', eventId);
        formData.append('title', document.getElementById('full-title-' + eventId).value);
        formData.append('description', document.getElementById('full-description-' + eventId).value);
        formData.append('category', document.getElementById('full-category-' + eventId).value);
        formData.append('date', document.getElementById('full-date-' + eventId).value);
        formData.append('mode', document.getElementById('full-mode-' + eventId).value);
        formData.append('county', document.getElementById('full-county-' + eventId).value);
        formData.append('link', document.getElementById('full-link-' + eventId).value);
        formData.append('tracking_code', document.getElementById('full-tracking-' + eventId).value);
        formData.append('email', document.getElementById('full-email-' + eventId).value);
        formData.append('status', document.getElementById('full-status-' + eventId).value);
        
        const imageFile = document.getElementById('full-image-' + eventId).files[0];
        if (imageFile) {
            formData.append('event_image', imageFile);
        }
        
        formData.append('nonce', '<?php echo wp_create_nonce('admin_portal_action'); ?>');
        
        fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const row = document.querySelector(`input[value="${eventId}"]`).closest('tr');
                const newTitle = document.getElementById('full-title-' + eventId).value;
                const newCategory = document.getElementById('full-category-' + eventId).value;
                const newDate = document.getElementById('full-date-' + eventId).value;
                const newMode = document.getElementById('full-mode-' + eventId).value;
                const newCounty = document.getElementById('full-county-' + eventId).value;
                const newLink = document.getElementById('full-link-' + eventId).value;
                const newTracking = document.getElementById('full-tracking-' + eventId).value;
                const newEmail = document.getElementById('full-email-' + eventId).value;
                const newStatus = document.getElementById('full-status-' + eventId).value;
                
                window.closeFullEdit(eventId);
                
                // Update all row data
                row.querySelector('td:nth-child(3) strong').textContent = newTitle;
                row.querySelector('td:nth-child(4)').innerHTML = newCategory ? `<span style="background: #f0f0f0; padding: 2px 6px; border-radius: 8px; font-size: 0.75em;">${newCategory}</span>` : '<em>Not set</em>';
                row.querySelector('td:nth-child(5)').textContent = newDate ? new Date(newDate).toLocaleDateString('en-US', {month: 'short', day: 'numeric', year: 'numeric'}) : 'Not set';
                
                const modeCell = row.querySelector('td:nth-child(6)');
                let modeHtml = newMode ? `<span style="background: #e3f2fd; padding: 1px 4px; border-radius: 4px; font-size: 0.7em; text-transform: capitalize;">${newMode}</span>` : '<em>Not set</em>';
                if (newCounty && (newMode === 'physical' || newMode === 'hybrid')) {
                    modeHtml += `<br><small style="color: #666; font-size: 0.7em;">${newCounty}</small>`;
                }
                modeCell.innerHTML = modeHtml;
                
                row.querySelector('td:nth-child(7)').innerHTML = newLink ? `<a href="${newLink}" target="_blank" style="color: #0073aa; text-decoration: none; font-size: 0.8em;">Link</a>` : '<em>Not set</em>';
                row.querySelector('td:nth-child(8)').innerHTML = newTracking ? `<code style="background: #f8f9fa; padding: 2px 6px; border-radius: 4px; font-size: 0.8em; color: #d63384;">${newTracking}</code>` : '<em>No code</em>';
                row.querySelector('td:nth-child(9)').innerHTML = newEmail ? `<a href="mailto:${newEmail}" style="color: #0073aa; text-decoration: none; font-size: 0.85em;">${newEmail}</a>` : '<em>Admin</em>';
                
                const statusText = newStatus === 'pending' ? 'Submitted' : (newStatus === 'draft' ? 'Under Review' : 'Approved');
                const statusClass = newStatus === 'pending' ? 'status-pending' : (newStatus === 'draft' ? 'status-draft' : 'status-publish');
                row.querySelector('td:nth-child(10)').innerHTML = `<span class="status-badge ${statusClass}" style="font-size: 0.75em; padding: 2px 6px;">${statusText}</span>`;
                
                // Show success message
                const successDiv = document.createElement('div');
                successDiv.className = 'alert success';
                successDiv.innerHTML = 'Event updated successfully';
                successDiv.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 9999; padding: 10px 15px; background: #d4edda; color: #155724; border: 1px solid #c3e6cb; border-radius: 4px;';
                document.body.appendChild(successDiv);
                setTimeout(() => successDiv.remove(), 3000);
            } else {
                alert('Error: ' + (data.data || 'Unknown error'));
            }
        });
    };
    
    window.closeFullEdit = function(eventId) {
        const modal = document.getElementById('full-edit-modal-' + eventId);
        if (modal) modal.remove();
    };
    
    window.deleteEvent = function(eventId, title) {
        if (confirm('Are you sure you want to permanently delete event "' + title + '"? This action cannot be undone.')) {
            // Disable the delete button to prevent double-clicks
            const deleteBtn = event.target;
            deleteBtn.disabled = true;
            deleteBtn.innerHTML = 'Deleting...';
            
            const formData = new FormData();
            formData.append('action', 'admin_delete_event');
            formData.append('event_id', eventId);
            formData.append('nonce', '<?php echo wp_create_nonce('admin_portal_action'); ?>');
            
            fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Remove the row from the table instead of reloading
                    const row = deleteBtn.closest('tr');
                    if (row) {
                        row.style.transition = 'opacity 0.3s';
                        row.style.opacity = '0';
                        setTimeout(() => row.remove(), 300);
                    }
                    
                    // Show success message
                    const successDiv = document.createElement('div');
                    successDiv.className = 'alert success';
                    successDiv.innerHTML = data.data;
                    successDiv.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 9999; padding: 10px 15px; background: #d4edda; color: #155724; border: 1px solid #c3e6cb; border-radius: 4px;';
                    document.body.appendChild(successDiv);
                    setTimeout(() => successDiv.remove(), 3000);
                } else {
                    alert('Error: ' + (data.data || 'Unknown error'));
                    deleteBtn.disabled = false;
                    deleteBtn.innerHTML = 'Delete';
                }
            })
            .catch(error => {
                console.error('Delete error:', error);
                alert('An error occurred while deleting the event.');
                deleteBtn.disabled = false;
                deleteBtn.innerHTML = 'Delete';
            });
        }
    };
    </script>
  </div>
  
  <div class="section-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
    <h4 style="margin: 0;">Existing Events (<?php echo count($events); ?>)</h4>
    <div class="bulk-actions" style="display: flex; gap: 10px;">
      <select id="bulk-action" style="padding: 5px; margin-right: 10px;">
        <option value="">Bulk Actions</option>
        <option value="publish">Publish</option>
        <option value="draft">Set to Draft</option>
        <option value="delete">Delete</option>
      </select>
      <button type="button" onclick="applyBulkAction()" class="btn btn-primary" style="padding: 5px 10px;">Apply</button>
    </div>
  </div>
  
  <script>
    const selectAll = document.getElementById('select-all');
    if (selectAll) {
        selectAll.addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('input[name="selected_events[]"]');
            checkboxes.forEach(cb => cb.checked = this.checked);
        });
    }
    
    function applyBulkAction() {
        const action = document.getElementById('bulk-action').value;
        const selected = Array.from(document.querySelectorAll('input[name="selected_events[]"]:checked')).map(cb => cb.value);
        
        if (!action) {
            alert('Please select an action');
            return;
        }
        
        if (selected.length === 0) {
            alert('Please select at least one event');
            return;
        }
        
        const actionText = action === 'delete' ? 'delete' : 'update status of';
        if (!confirm(`Are you sure you want to ${actionText} ${selected.length} event(s)?`)) {
            return;
        }
        
        const formData = new FormData();
        formData.append('action', 'admin_bulk_action');
        formData.append('bulk_action', action);
        formData.append('event_ids', JSON.stringify(selected));
        formData.append('nonce', '<?php echo wp_create_nonce('admin_portal_action'); ?>');
        
        fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error: ' + (data.data || 'Unknown error'));
            }
        });
    }
  </script>
  <?php if (!empty($events)): ?>
    <form method="post" id="events-form">
      <?php wp_nonce_field('admin_portal_action'); ?>
      <div class="table-responsive">
      <table class="event-table">
        <thead>
          <tr>
            <th><input type="checkbox" id="select-all"></th>
            <th>Image</th>
            <th>Event</th>
            <th>Category</th>
            <th>Date</th>
            <th>Mode/County</th>
            <th>Event Link</th>
            <th>Tracking Code</th>
            <th>Submitter Email</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
      <tbody>
        <?php foreach ($events as $event): 
          $event_date = get_post_meta($event->ID, 'event_date', true);
          $event_mode = get_post_meta($event->ID, 'event_mode', true);
          $event_county = get_post_meta($event->ID, 'event_county', true);
          $event_category = get_post_meta($event->ID, 'event_category', true);
          $tracking_code = get_post_meta($event->ID, 'tracking_code', true);
          $organizer_email = get_post_meta($event->ID, 'organizer_email', true);
          // Use helper function for consistent date comparison
          $is_past = tgk_is_event_past($event_date);
        ?>
          <tr class="<?php echo $is_past ? 'event-past' : ''; ?>">
            <td style="padding: 8px; text-align: center;"><input type="checkbox" name="selected_events[]" value="<?php echo $event->ID; ?>"></td>
            <td style="padding: 8px; text-align: center;"><?php 
              $thumbnail = get_the_post_thumbnail($event->ID, 'thumbnail');
              if ($thumbnail) {
                  echo '<img src="' . esc_url(get_the_post_thumbnail_url($event->ID, 'thumbnail')) . '" style="width: 40px; height: 40px; object-fit: cover; border-radius: 4px;" alt="Event thumbnail">';
              } else {
                  echo '<div style="width: 40px; height: 40px; background: #f0f0f0; border-radius: 4px; display: flex; align-items: center; justify-content: center; font-size: 0.7em; color: #999;">No Image</div>';
              }
            ?></td>
            <td style="padding: 8px;">
              <strong><?php echo esc_html($event->post_title); ?></strong>
              <?php if ($is_past): ?><span style="color: #999; font-size: 0.8em;">(Past)</span><?php endif; ?>
            </td>
            <td style="padding: 8px;"><?php echo $event_category ? '<span style="background: #f0f0f0; padding: 2px 6px; border-radius: 8px; font-size: 0.75em;">' . esc_html($event_category) . '</span>' : '<em>Not set</em>'; ?></td>
            <td style="padding: 8px;"><?php echo $event_date ? date('M j, Y - g:i A', strtotime($event_date)) : '<em>Not set</em>'; ?></td>
            <td style="padding: 8px;"><?php 
              if ($event_mode) {
                  echo '<span style="background: #e3f2fd; padding: 1px 4px; border-radius: 4px; font-size: 0.7em; text-transform: capitalize;">' . esc_html($event_mode) . '</span>';
                  if ($event_county && ($event_mode === 'physical' || $event_mode === 'hybrid')) {
                      echo '<br><small style="color: #666; font-size: 0.7em;">' . esc_html($event_county) . '</small>';
                  }
              } else {
                  echo '<em>Not set</em>';
              }
            ?></td>
            <td style="padding: 8px;"><?php 
              $event_link = get_post_meta($event->ID, 'event_link', true);
              echo $event_link ? '<a href="' . esc_url($event_link) . '" target="_blank" style="color: #0073aa; text-decoration: none; font-size: 0.8em;">Link</a>' : '<em>Not set</em>'; 
            ?></td>
            <td style="padding: 8px;"><?php 
              if ($tracking_code) {
                  echo '<code style="background: #f8f9fa; padding: 2px 6px; border-radius: 4px; font-size: 0.8em; color: #d63384;">' . esc_html($tracking_code) . '</code>';
              } else {
                  echo '<em>No code</em>';
              }
            ?></td>
            <td style="padding: 8px;"><?php 
              if ($organizer_email) {
                  echo '<a href="mailto:' . esc_attr($organizer_email) . '" style="color: #0073aa; text-decoration: none; font-size: 0.85em;">' . esc_html($organizer_email) . '</a>';
              } else {
                  echo '<em>Admin</em>';
              }
            ?></td>
            <td style="padding: 8px;">
              <?php 
              $status_text = $event->post_status === 'pending' ? 'Submitted' : 
                            ($event->post_status === 'draft' ? 'Under Review' : 
                            ($event->post_status === 'publish' ? 'Approved' : 'Rejected'));
              $status_class = $event->post_status === 'pending' ? 'status-pending' : 
                             ($event->post_status === 'draft' ? 'status-draft' : 
                             ($event->post_status === 'publish' ? 'status-publish' : 'status-rejected'));
              ?>
              <span class="status-badge <?php echo $status_class; ?>" style="font-size: 0.75em; padding: 2px 6px;">
                <?php echo $status_text; ?>
              </span>
            </td>
            <td style="padding: 8px;">
              <button type="button" onclick="window.openFullEdit(<?php echo $event->ID; ?>)" class="action-btn edit-btn" style="padding: 3px 6px; font-size: 0.7em; margin: 1px;" title="Edit Event">Edit</button>
              <a href="<?php echo get_permalink($event->ID); ?>" target="_blank" class="action-btn" style="padding: 3px 6px; font-size: 0.7em; margin: 1px; text-decoration: none;" title="View Event">View</a>
              <?php if ($event->post_status === 'pending'): ?>
                <button type="button" onclick="window.changeEventStatus(<?php echo $event->ID; ?>, 'draft')" class="action-btn" style="background: #ffc107; color: #000; padding: 3px 6px; font-size: 0.7em; margin: 1px;" title="Mark Under Review">Review</button>
                <button type="button" onclick="window.changeEventStatus(<?php echo $event->ID; ?>, 'publish')" class="action-btn approve-btn" style="padding: 3px 6px; font-size: 0.7em; margin: 1px;" title="Approve Event">Approve</button>
                <button type="button" onclick="window.changeEventStatus(<?php echo $event->ID; ?>, 'trash')" class="action-btn reject-btn" style="padding: 3px 6px; font-size: 0.7em; margin: 1px;" title="Reject Event">Reject</button>
              <?php elseif ($event->post_status === 'draft'): ?>
                <button type="button" onclick="window.changeEventStatus(<?php echo $event->ID; ?>, 'publish')" class="action-btn approve-btn" style="padding: 3px 6px; font-size: 0.7em; margin: 1px;" title="Approve Event">Approve</button>
                <button type="button" onclick="window.changeEventStatus(<?php echo $event->ID; ?>, 'trash')" class="action-btn reject-btn" style="padding: 3px 6px; font-size: 0.7em; margin: 1px;" title="Reject Event">Reject</button>
              <?php else: ?>
                <button type="button" onclick="window.deleteEvent(<?php echo $event->ID; ?>, '<?php echo esc_js($event->post_title); ?>')" class="action-btn reject-btn" style="padding: 3px 6px; font-size: 0.7em; margin: 1px;" title="Delete Event">Delete</button>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    </div>
    </form>
  <?php else: ?>
    <div style="text-align: center; padding: 40px; color: #666;">
      <i class="fas fa-calendar-times" style="font-size: 48px; margin-bottom: 15px; opacity: 0.5;"></i>
      <p>No events created yet. Create your first event above!</p>
    </div>
  <?php endif; ?>
</div>