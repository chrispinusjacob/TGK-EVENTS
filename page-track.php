<?php
/*
Template Name: Track Event Page
*/
get_header(); ?>

<link rel="stylesheet" href="<?php echo get_template_directory_uri(); ?>/assets/track-page.css">

<main class="track-event-page">
    <div class="container">
        <div class="track-card">
            <div class="track-card-body">
                <div class="track-header">
                    <h1 class="track-title"><?php _e('Track Your Event', 'tgk-events'); ?></h1>
                    <p class="track-subtitle"><?php _e('Enter your tracking code to check the status of your submitted event.', 'tgk-events'); ?></p>
                </div>
                
                <form id="track-event-form" method="post" class="track-form">
                    <div id="track-messages"></div>
                    <div class="form-group">
                        <label for="tracking_code" class="form-label"><?php _e('Tracking Code', 'tgk-events'); ?> *</label>
                        <div class="input-wrapper">
                            <input type="text" id="tracking_code" name="tracking_code" 
                                   class="track-input" 
                                   placeholder="e.g., TGKE45BB14E or E45BB14E" 
                                   maxlength="15" 
                                   required>
                        </div>
                        <small class="form-help">Enter your tracking code with or without the TGK prefix</small>
                    </div>
                    
                    <div class="form-submit">
                        <button type="submit" class="track-btn">
                            <i class="fas fa-search"></i>
                            <?php _e('Track Event Status', 'tgk-events'); ?>
                        </button>
                    </div>
                </form>
                
                <div id="event-results" class="track-results"></div>
            </div>
        </div>
    </div>
</main>

<script>
jQuery(document).ready(function($) {
    // Auto-format tracking code input with security
    $('#tracking_code').on('input', function() {
        var value = $(this).val().toUpperCase();
        
        // Security: Remove all non-alphanumeric characters
        value = value.replace(/[^A-Z0-9]/g, '');
        
        // Remove duplicate TGK prefix if user enters it
        if (value.startsWith('TGKTGK')) {
            value = value.substring(3);
        }
        
        // Security: Strict length limit
        if (value.length > 11) value = value.substring(0, 11);
        
        // Security: Additional XSS prevention
        value = value.replace(/[<>"'&]/g, '').replace(/javascript:/gi, '').replace(/on\w+=/gi, '');
        
        $(this).val(value);
    });
    
    // Prevent paste of malicious content
    $('#tracking_code').on('paste', function(e) {
        e.preventDefault();
        var paste = (e.originalEvent.clipboardData || window.clipboardData).getData('text');
        var cleaned = paste.toUpperCase().replace(/[^A-Z0-9]/g, '').substring(0, 11);
        $(this).val(cleaned).trigger('input');
    });
    
    $('#track-event-form').on('submit', function(e) {
        e.preventDefault();
        
        var trackingCode = $('input[name="tracking_code"]').val().trim().toUpperCase().replace(/[^A-Z0-9]/g, '');
        var $results = $('#event-results');
        var $messages = $('#track-messages');
        var $submitBtn = $(this).find('button[type="submit"]');
        var originalText = $submitBtn.html();
        
        // Clean up tracking code - remove duplicate TGK prefix
        if (trackingCode.startsWith('TGKTGK')) {
            trackingCode = trackingCode.substring(3);
        }
        
        // Ensure it starts with TGK
        if (!trackingCode.startsWith('TGK')) {
            trackingCode = 'TGK' + trackingCode;
        }
        
        // Security validation
        if (!trackingCode || trackingCode.length < 8 || trackingCode.length > 15) {
            $messages.html('<div style="background: #dc3545; color: white; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;"><i class="fas fa-exclamation-triangle"></i> Please enter a valid tracking code (8-15 characters).</div>');
            return;
        }
        
        // Additional security check
        if (!/^[A-Z0-9]+$/.test(trackingCode)) {
            $messages.html('<div style="background: #dc3545; color: white; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;"><i class="fas fa-exclamation-triangle"></i> Tracking code can only contain letters and numbers.</div>');
            return;
        }
        
        var fullTrackingCode = trackingCode;
        
        $messages.empty();
        $submitBtn.html('<i class="fas fa-spinner fa-spin"></i> Checking...').prop('disabled', true);
        // Multi-step progress bar component
        var stepsHtml = '<div class="progress-container">';
        
        // Header section
        stepsHtml += '<div class="progress-header">';
        stepsHtml += '<h3 class="progress-title">Tracking Your Event</h3>';
        stepsHtml += '<p class="progress-subtitle">Please wait while we locate your submission</p>';
        stepsHtml += '</div>';
        
        // Step indicators - Event lifecycle
        stepsHtml += '<div class="step-indicators">';
        stepsHtml += '<div class="step completed" data-step="1"><span class="step-number">1</span><span class="step-label">Search</span></div>';
        stepsHtml += '<div class="step active" data-step="2"><span class="step-number">2</span><span class="step-label">Submitted</span></div>';
        stepsHtml += '<div class="step" data-step="3"><span class="step-number">3</span><span class="step-label">Under Review</span></div>';
        stepsHtml += '<div class="step" data-step="4"><span class="step-number">4</span><span class="step-label">Approved</span></div>';
        stepsHtml += '</div>';
        
        // Progress bar
        stepsHtml += '<div class="progress-bar-wrapper">';
        stepsHtml += '<div class="progress-bar">';
        stepsHtml += '<div class="progress-fill" data-progress="33"></div>';
        stepsHtml += '</div>';
        stepsHtml += '<div class="progress-info">';
        stepsHtml += '<span class="progress-label">Progress</span>';
        stepsHtml += '<span class="progress-percentage">33%</span>';
        stepsHtml += '</div>';
        stepsHtml += '</div>';
        
        // Status section
        stepsHtml += '<div class="status-section">';
        stepsHtml += '<div class="status-icon"><i class="fas fa-search fa-spin"></i></div>';
        stepsHtml += '<h4 class="status-title">Searching Database</h4>';
        stepsHtml += '<p class="status-description">Looking through our records for your event...</p>';
        stepsHtml += '</div>';
        
        stepsHtml += '</div>';
        
        // Add CSS class instead of inline styles
        if (!$('#track-progress-styles').length) {
            $('<link>', {
                id: 'track-progress-styles',
                rel: 'stylesheet',
                href: '<?php echo get_template_directory_uri(); ?>/assets/track-progress.css'
            }).appendTo('head');
        }
        
        $results.html(stepsHtml).show();
        
        // No fake progress text updates
        
        $.ajax({
            url: '<?php echo admin_url('admin-ajax.php'); ?>',
            type: 'POST',
            dataType: 'json',
            timeout: 10000,
            data: {
                action: 'tgk_track_events',
                tracking_code: fullTrackingCode
            },
            success: function(response) {
                
                // Parse JSON response if it's a string
                if (typeof response === 'string') {
                    try {
                        response = JSON.parse(response);
                    } catch (e) {
                        console.error('JSON parse error:', e);
                        display.innerHTML = '<div style="color: #dc3545; text-align: center; padding: 20px;">❌ Invalid response format</div>';
                        return;
                    }
                }
                
                // Skip the fake completion step and go directly to results
                
                setTimeout(function() {
                    if (response.success && response.data && response.data.length > 0) {
                        var event = response.data[0];
                        
                        // Reset everything first
                        $('.step').removeClass('active completed error');
                        $('.progress-fill').css('width', '0%');
                        
                        var currentStep = 1;
                        var progressWidth = '0%';
                        
                        // Determine current step based on raw status
                        switch(event.raw_status) {
                            case 'pending':
                                currentStep = 2;
                                progressWidth = '33%';
                                break;
                            case 'draft':
                                currentStep = 3;
                                progressWidth = '66%';
                                break;
                            case 'publish':
                                currentStep = 4;
                                progressWidth = '100%';
                                break;
                            case 'trash':
                                currentStep = 2;
                                progressWidth = '33%';
                                break;
                        }
                        
                        // Mark completed steps
                        for (var i = 1; i < currentStep; i++) {
                            $('.step[data-step="' + i + '"]').addClass('completed');
                        }
                        
                        // Mark current step and set progress
                        if (event.raw_status === 'trash') {
                            $('.step[data-step="2"]').addClass('error');
                            $('.progress-fill').css({'width': progressWidth, 'background': '#dc3545'});
                        } else if (event.raw_status === 'publish') {
                            $('.step').addClass('completed');
                            $('.progress-fill').css({'width': progressWidth, 'background': '#10b981'});
                        } else {
                            $('.step[data-step="' + currentStep + '"]').addClass('active');
                            $('.progress-fill').css({'width': progressWidth, 'background': 'linear-gradient(90deg, #10b981, #f59e0b)'});
                        }
                        
                        $('.progress-percentage').text(progressWidth);
                        
                        // Force update with delay to ensure DOM is ready
                        setTimeout(function() {
                            $('.progress-fill').css('width', progressWidth);
                        }, 100);
                        
                        // Update status section
                        var iconClass = event.raw_status === 'publish' ? 'fa-check-circle' : 
                                       (event.raw_status === 'trash' ? 'fa-times-circle' : 'fa-clock');
                        var iconColor = event.raw_status === 'publish' ? '#10b981' : 
                                       (event.raw_status === 'trash' ? '#dc3545' : '#f59e0b');
                        
                        $('.status-icon i').removeClass('fa-spin fa-search fa-clock').addClass(iconClass).css('color', iconColor);
                        $('.status-title').text(event.title).css('color', iconColor);
                        $('.status-description').text('Status: ' + event.status + (event.date ? ' • Submitted: ' + event.date : ''));
                        
                        // Update header
                        $('.progress-title').text('Event Status: ' + event.status);
                        $('.progress-subtitle').text('Tracking Code: ' + event.tracking_code);
                        
                        // Update status section background
                        var bgColor = event.raw_status === 'publish' ? 'rgba(16, 185, 129, 0.1)' : 
                                     (event.raw_status === 'trash' ? 'rgba(220, 53, 69, 0.1)' : 'rgba(245, 158, 11, 0.1)');
                        var borderColor = event.raw_status === 'publish' ? 'rgba(16, 185, 129, 0.2)' : 
                                         (event.raw_status === 'trash' ? 'rgba(220, 53, 69, 0.2)' : 'rgba(245, 158, 11, 0.2)');
                        $('.status-section').css({'background': bgColor, 'border-color': borderColor});
                        
                    } else {
                        
                        // Show error state - stop at search step with red color
                        $('.step[data-step="1"]').removeClass('completed').addClass('error');
                        $('.progress-fill').css({'width': '0%', 'background': '#dc3545'});
                        $('.progress-percentage').text('0%');
                        
                        $('.status-icon i').removeClass('fa-spin fa-search').addClass('fa-times-circle').css('color', '#dc3545');
                        $('.status-title').text('Event Not Found').css('color', '#dc3545');
                        $('.status-description').text('No event found with tracking code: ' + fullTrackingCode);
                        $('.status-section').css({'background': 'rgba(220, 53, 69, 0.1)', 'border-color': 'rgba(220, 53, 69, 0.2)'});
                        
                        $('.progress-title').text('Tracking Failed');
                        $('.progress-subtitle').text('Invalid tracking code provided');
                    }
                }, 100);
            },
            error: function(xhr, status, error) {
                console.log('AJAX Error Details:', {
                    status: xhr.status,
                    statusText: xhr.statusText,
                    responseText: xhr.responseText,
                    readyState: xhr.readyState,
                    error: error
                });
                
                $results.html('<div style="background: rgba(220, 53, 69, 0.1); border: 1px solid #dc3545; border-radius: 8px; padding: 2rem; text-align: center;"><i class="fas fa-exclamation-triangle" style="font-size: 3rem; color: #dc3545; margin-bottom: 1rem;"></i><h4 style="color: var(--text-white); margin-bottom: 0.5rem;">Connection Error</h4><p style="color: var(--text-muted); margin: 0;">Status: ' + xhr.status + ' - ' + error + '</p></div>');
            },
            complete: function() {
                $submitBtn.html(originalText).prop('disabled', false);
            }
        });
    });
});
</script>

<?php get_footer(); ?>