<?php 
/*
Template Name: Submit Event Page
*/
get_header(); 
?>
<link rel="stylesheet" href="<?php echo get_template_directory_uri(); ?>/assets/submitpage.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<main class="submit-page">
    <div class="container" style="padding-top: 100px; padding-bottom: 60px;">
        <!-- Hero Section -->
        <section class="submit-hero">
            <div class="hero-content">
                <h1>Submit Your Event</h1>
                <p>Share your tech event with Kenya's vibrant tech community. Get discovered by thousands of developers, designers, and tech enthusiasts.</p>

            </div>
        </section>

        <!-- Submit Form -->
        <section class="submit-form-section">
            <div class="submit-layout">
                <div class="form-container">
                    <div class="form-header">
                        <h2>Event Details</h2>
                        <p>Fill in the details below to submit your event for review</p>
                    </div>
                    
                    <form id="submit-event-form" class="event-form">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="event_title">Event Title *</label>
                                <input type="text" id="event_title" name="event_title" required>
                            </div>
                            <div class="form-group">
                                <label for="event_category">Category *</label>
                                <select id="event_category" name="event_category" required>
                                    <option value="">Select Category</option>
                                    <?php 
                                    $categories = TGK_Category_Manager::get_categories();
                                    foreach ($categories as $category) {
                                        echo '<option value="' . esc_attr($category['name']) . '">' . esc_html($category['name']) . '</option>';
                                    }
                                    ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="event_description">Event Description *</label>
                            <textarea id="event_description" name="event_description" rows="5" required placeholder="Describe your event, what attendees will learn, and why they should attend..." minlength="20" maxlength="1000"></textarea>
                            <small style="color: rgba(255, 255, 255, 0.6); margin-top: 0.5rem; display: block;">20-1000 characters</small>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="event_date">Event Date *</label>
                                <input type="datetime-local" id="event_date" name="event_date" required>
                            </div>
                            <div class="form-group">
                                <label for="event_mode">Event Mode *</label>
                                <select id="event_mode" name="event_mode" required>
                                    <option value="">Select Mode</option>
                                    <option value="online">Online</option>
                                    <option value="physical">Physical</option>
                                    <option value="hybrid">Hybrid</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group" id="county-group" style="display: none;">
                            <label for="event_county">County *</label>
                            <select id="event_county" name="event_county">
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
                        
                        <div class="form-group">
                            <label for="event_link">Registration/Event Link *</label>
                            <input type="url" id="event_link" name="event_link" required placeholder="https://...">
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="organizer_email">Contact Email *</label>
                                <input type="email" id="organizer_email" name="organizer_email" required>
                                <small>Used only to notify event status until published, then erased</small>
                            </div>
                            <div class="form-group">
                                <label for="event_image">Event Image</label>
                                <input type="file" id="event_image" name="event_image" accept="image/jpeg,image/png,image/webp">
                                <small>Optional: Upload JPEG, PNG, or WebP image (max 2MB, min 50x50px)</small>
                                <img id="image-preview" style="display: none; max-width: 200px; height: auto; margin-top: 10px; border-radius: 4px; border: 1px solid #ddd;">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="checkbox-label">
                                <input type="checkbox" id="agree_terms" name="agree_terms" required>
                                I agree to the <a href="<?php echo home_url('/terms'); ?>" target="_blank">Terms of Service</a> by submitting this event
                            </label>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-paper-plane"></i>
                                Submit Event
                            </button>
                            <p class="form-note">
                                <i class="fas fa-info-circle"></i>
                                Your event will be reviewed within 24 hours and published if approved.
                            </p>
                        </div>
                    </form>
                </div>
                
                <!-- Guidelines Sidebar -->
                <div class="guidelines-sidebar">
                    <div class="guidelines-card">
                        <h3><i class="fas fa-lightbulb"></i> Submission Guidelines</h3>
                        <ul>
                            <li><strong>Tech Focus:</strong> Events should be technology-related</li>
                            <li><strong>Clear Details:</strong> Provide comprehensive event information</li>
                            <li><strong>Valid Links:</strong> Ensure registration links work properly</li>
                            <li><strong>Appropriate Content:</strong> Keep descriptions professional</li>
                            <li><strong>Accurate Dates:</strong> Double-check event date and time</li>
                        </ul>
                    </div>
                    
                    <div class="guidelines-card">
                        <h3><i class="fas fa-clock"></i> What Happens Next?</h3>
                        <div class="timeline">
                            <div class="timeline-item">
                                <div class="timeline-icon">1</div>
                                <div class="timeline-content">
                                    <h4>Submission</h4>
                                    <p>Your event is submitted for review</p>
                                </div>
                            </div>
                            <div class="timeline-item">
                                <div class="timeline-icon">2</div>
                                <div class="timeline-content">
                                    <h4>Review</h4>
                                    <p>Our team reviews within 24 hours</p>
                                </div>
                            </div>
                            <div class="timeline-item">
                                <div class="timeline-icon">3</div>
                                <div class="timeline-content">
                                    <h4>Publication</h4>
                                    <p>Approved events go live immediately</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="guidelines-card">
                        <h3><i class="fas fa-question-circle"></i> Need Help?</h3>
                        <p>Having trouble submitting your event? Contact our support team.</p>
                        <a href="mailto:support@example.com" class="btn btn-outline btn-sm">
                            <i class="fas fa-envelope"></i>
                            Contact Support
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </div>
</main>

<script>
document.getElementById('submit-event-form').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalContent = submitBtn.innerHTML;
    
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';
    submitBtn.disabled = true;
    
    const formData = new FormData(this);
    formData.append('action', 'submit_event');
    formData.append('nonce', '<?php echo wp_create_nonce('submit_event_nonce'); ?>');
    
    fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        return response.text();
    })
    .then(text => {
        let data;
        try {
            data = JSON.parse(text);
        } catch (e) {
            console.error('Invalid JSON response:', text);
            throw new Error('Invalid server response');
        }
        
        if (data.success) {
            showSuccessMessage(data.data.tracking_code);
            this.reset();
        } else {
            showErrorMessage(data.data || 'Submission failed. Please try again.');
        }
        
        submitBtn.innerHTML = originalContent;
        submitBtn.disabled = false;
    })
    .catch(error => {
        console.error('Submission error:', error);
        showErrorMessage('Network error. Please check your connection and try again.');
        submitBtn.innerHTML = originalContent;
        submitBtn.disabled = false;
    });
});

function showSuccessMessage(trackingCode) {
    trackingCode = trackingCode || 'TGK' + Date.now().toString().slice(-8) + Math.random().toString(36).substr(2, 4).toUpperCase();
    const message = document.createElement('div');
    message.className = 'success-message';
    message.innerHTML = `
        <div class="success-content">
            <i class="fas fa-check-circle"></i>
            <h3>Event Submitted Successfully!</h3>
            <p>Thank you for submitting your event. We'll review it within 24 hours and notify you once it's approved.</p>
            <div style="margin: 15px 0; padding: 10px; background: rgba(255,255,255,0.1); border-radius: 5px;">
                <p style="margin: 0 0 5px 0; font-size: 0.9rem;">Your tracking code:</p>
                <div style="display: flex; align-items: center; gap: 10px;">
                    <code id="tracking-code" style="background: rgba(0,0,0,0.3); padding: 8px 12px; border-radius: 4px; font-family: monospace; flex: 1;">${trackingCode}</code>
                    <button onclick="copyTrackingCode()" class="btn btn-outline btn-sm" style="padding: 8px 12px;">
                        <i class="fas fa-copy"></i> Copy
                    </button>
                </div>
            </div>
            <button onclick="this.parentElement.parentElement.remove()" class="btn btn-primary">Close</button>
        </div>
    `;
    document.body.appendChild(message);
}

function copyTrackingCode() {
    const codeElement = document.getElementById('tracking-code');
    if (codeElement) {
        const code = codeElement.textContent;
        navigator.clipboard.writeText(code).then(() => {
            const btn = event.target.closest('button');
            const original = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-check"></i> Copied!';
            setTimeout(() => btn.innerHTML = original, 2000);
        });
    }
}

function showErrorMessage(error) {
    const message = document.createElement('div');
    message.className = 'error-message';
    message.innerHTML = `
        <div class="error-content">
            <i class="fas fa-exclamation-triangle"></i>
            <h3>Submission Failed</h3>
            <p>${error}</p>
            <button onclick="this.parentElement.parentElement.remove()" class="btn btn-primary">Close</button>
        </div>
    `;
    document.body.appendChild(message);
}

document.getElementById('event_date').min = new Date().toISOString().slice(0, 16);

// Handle event mode change
document.getElementById('event_mode').addEventListener('change', function() {
    const countyGroup = document.getElementById('county-group');
    const countySelect = document.getElementById('event_county');
    
    if (this.value === 'physical' || this.value === 'hybrid') {
        countyGroup.style.display = 'block';
        countySelect.required = true;
    } else {
        countyGroup.style.display = 'none';
        countySelect.required = false;
        countySelect.value = '';
    }
});

// Enhanced image validation
document.getElementById('event_image').addEventListener('change', function() {
    const file = this.files[0];
    if (file) {
        const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        const maxSize = 2 * 1024 * 1024; // 2MB
        const minSize = 1024; // 1KB minimum
        
        // Check file type
        if (!allowedTypes.includes(file.type)) {
            alert('Invalid image format. Please select a JPEG, PNG, or WebP image.');
            this.value = '';
            return;
        }
        
        // Check file size
        if (file.size > maxSize) {
            alert('Image file is too large. Maximum size allowed is 2MB.');
            this.value = '';
            return;
        }
        
        if (file.size < minSize) {
            alert('Image file is too small. Please select a valid image file.');
            this.value = '';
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
                
                // Show preview if validation passes
                const preview = document.getElementById('image-preview');
                if (preview) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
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
});

// Optimized real-time validation with debouncing
function validateForm() {
    // Use cached DOM elements for better performance
    if (!validateForm.elements) {
        validateForm.elements = {
            title: document.getElementById('event_title'),
            category: document.getElementById('event_category'),
            description: document.getElementById('event_description'),
            date: document.getElementById('event_date'),
            mode: document.getElementById('event_mode'),
            county: document.getElementById('event_county'),
            link: document.getElementById('event_link'),
            email: document.getElementById('organizer_email'),
            terms: document.getElementById('agree_terms'),
            submitBtn: document.querySelector('button[type="submit"]')
        };
    }
    
    const el = validateForm.elements;
    
    // Batch validation checks for efficiency
    const validations = [
        el.title.value.trim().length >= 5,
        el.category.value !== '',
        el.description.value.trim().length >= 20,
        el.date.value !== '',
        el.mode.value !== '',
        (el.mode.value !== 'physical' && el.mode.value !== 'hybrid') || el.county.value !== '',
        el.link.value.trim() !== '',
        el.email.value.includes('@'),
        el.terms.checked
    ];
    
    const isValid = validations.every(Boolean);
    
    // Use requestAnimationFrame for smooth UI updates
    requestAnimationFrame(() => {
        el.submitBtn.disabled = !isValid;
        el.submitBtn.style.opacity = isValid ? '1' : '0.5';
    });
}

// Debounced validation to reduce CPU usage
const debouncedValidate = debounce(validateForm, 150);

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Optimized event listeners with debouncing
['event_title', 'event_category', 'event_description', 'event_date', 'event_mode', 'event_county', 'event_link', 'organizer_email', 'agree_terms'].forEach(id => {
    const element = document.getElementById(id);
    if (element) {
        // Use debounced validation for input events, immediate for change events
        element.addEventListener('input', debouncedValidate);
        element.addEventListener('change', validateForm);
    }
});

// Initial validation
validateForm();

// Form validation
document.getElementById('submit-event-form').addEventListener('submit', function(e) {
    const title = document.getElementById('event_title').value.trim();
    const description = document.getElementById('event_description').value.trim();
    const email = document.getElementById('organizer_email').value.trim();
    const mode = document.getElementById('event_mode').value;
    const county = document.getElementById('event_county').value;
    
    if (title.length < 5) {
        e.preventDefault();
        alert('Event title must be at least 5 characters long.');
        return;
    }
    
    if (description.length < 20) {
        e.preventDefault();
        alert('Event description must be at least 20 characters long.');
        return;
    }
    
    if (!email.includes('@')) {
        e.preventDefault();
        alert('Please provide a valid email address.');
        return;
    }
    
    if ((mode === 'physical' || mode === 'hybrid') && !county) {
        e.preventDefault();
        alert('County is required for physical and hybrid events.');
        return;
    }
    
    if (!document.getElementById('agree_terms').checked) {
        e.preventDefault();
        alert('You must agree to the Terms of Service to submit an event.');
        return;
    }
    
    const eventDate = new Date(document.getElementById('event_date').value);
    const now = new Date();
    if (eventDate <= now) {
        e.preventDefault();
        alert('Event date must be in the future.');
        return;
    }
});
</script>

<?php get_footer(); ?>