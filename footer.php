    </main>
    
    <footer class="site-footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section footer-brand">
                    <h3>TGK Events</h3>
                    <p>Connecting Kenya's tech community through innovative events and meaningful experiences.</p>
                    <div class="social-icons">
                        <a href="#" target="_blank" aria-label="Linktree">
                            <i class="fas fa-link"></i>
                        </a>
                        <a href="#" target="_blank" aria-label="Twitter">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a href="#" target="_blank" aria-label="Instagram">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="#" target="_blank" aria-label="LinkedIn">
                            <i class="fab fa-linkedin-in"></i>
                        </a>
                        <a href="#" target="_blank" aria-label="WhatsApp">
                            <i class="fab fa-whatsapp"></i>
                        </a>
                    </div>
                </div>
                
                <div class="footer-section">
                    <h3>Quick Links</h3>
                    <ul class="footer-links">
                        <li><a href="<?php echo home_url(); ?>">Home</a></li>
                        <li><a href="<?php echo get_permalink(get_page_by_path('events')) ?: home_url('/events/'); ?>">Events</a></li>
                        <li><a href="<?php echo get_permalink(get_page_by_path('submit')) ?: home_url('/submit/'); ?>">Submit Event</a></li>
                        <li><a href="<?php echo get_permalink(get_page_by_path('community')) ?: home_url('/community/'); ?>">Community</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Stay Updated</h3>
                    <p>Subscribe to get notified about events in your area of interest</p>
                    <form id="newsletter-form" class="newsletter-form">
                        <?php wp_nonce_field('newsletter_subscribe', 'newsletter_nonce'); ?>
                        <div class="form-group">
                            <input type="email" name="email" placeholder="Enter your email" required maxlength="100">
                        </div>
                        <div class="form-group">
                            <select name="frequency" class="form-control" required>
                                <option value="">Select Email Frequency</option>
                                <option value="daily">📅 Daily Digest</option>
                                <option value="weekly" selected>📊 Weekly Roundup (Recommended)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <div class="multi-select-dropdown">
                                <div class="dropdown-toggle" onclick="toggleDropdown(this)">Select Interests <i class="fas fa-chevron-down"></i></div>
                                <div class="dropdown-content">
                                    <?php 
                                    // Default categories if class doesn't exist
                                    $categories = array(
                                        array('name' => 'Web Development'),
                                        array('name' => 'Mobile Development'),
                                        array('name' => 'Data Science'),
                                        array('name' => 'AI & Machine Learning'),
                                        array('name' => 'Cloud Computing'),
                                        array('name' => 'Cybersecurity')
                                    );
                                    
                                    if (class_exists('TGK_Category_Manager') && method_exists('TGK_Category_Manager', 'get_categories')) {
                                        $categories = TGK_Category_Manager::get_categories();
                                    }
                                    
                                    foreach ($categories as $category) {
                                        $category_name = $category['name'];
                                        echo '<label><input type="checkbox" name="categories[]" value="' . esc_attr($category_name) . '"> ' . esc_html($category_name) . '</label>';
                                    }
                                    ?>
                                    <label><input type="checkbox" name="categories[]" value="all"> All Categories</label>
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-envelope"></i> Subscribe
                        </button>
                    </form>
                </div>
                
                <div class="footer-section">
                    <h3>Support Us</h3>
                    <p>Help us grow Kenya's tech community</p>
                    <a href="<?php echo get_permalink(get_page_by_path('donate')) ?: home_url('/donate/'); ?>" class="btn btn-primary">
                        <i class="fas fa-heart"></i> Donate Now
                    </a>
                </div>
            </div>
            
            <div class="footer-bottom">
                <div class="footer-legal">
                    <p>&copy; <?php echo date('Y'); ?> TGK Events. All Rights Reserved.</p>
                    <div class="legal-links">
                        <a href="<?php echo home_url('/privacy/'); ?>">Privacy Policy</a>
                        <span>|</span>
                        <a href="<?php echo home_url('/terms/'); ?>">Terms of Service</a>
                    </div>
                </div>
                <p class="powered-by">
                    Powered by 
                    <a href="https://kiro.dev" target="_blank" style="display: inline-flex; align-items: center; gap: 6px; text-decoration: none;">
                        <img src="https://kiro.dev/icon.svg?fe599162bb293ea0" alt="Kiro" width="20" height="20" style="vertical-align: middle;">
                        <span style="font-weight: 600; color: #6366F1;">Kiro</span>
                    </a>
                </p>
            </div>
        </div>
    </footer>
    <script>
    // Prevent any alert popups during newsletter subscription
    let originalAlert = window.alert;
    
    // Newsletter subscription
    document.getElementById('newsletter-form').addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Temporarily disable alert function
        window.alert = function() { return true; };
        
        const email = this.querySelector('input[name="email"]').value.trim();
        const frequency = this.querySelector('select[name="frequency"]').value;
        const categories = Array.from(this.querySelectorAll('input[name="categories[]"]:checked')).map(cb => cb.value);
        const submitBtn = this.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        
        // Rate limiting
        const lastSubmission = localStorage.getItem('newsletter_last_submission');
        const now = Date.now();
        const cooldownPeriod = 60000; // 1 minute
        
        if (lastSubmission && (now - parseInt(lastSubmission)) < cooldownPeriod) {
            const remainingTime = Math.ceil((cooldownPeriod - (now - parseInt(lastSubmission))) / 1000);
            submitBtn.innerHTML = `<i class="fas fa-clock"></i> Wait ${remainingTime}s`;
            submitBtn.style.background = '#ef4444';
            setTimeout(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.style.background = '';
            }, 3000);
            return;
        }
        
        // Validation
        if (!email) {
            submitBtn.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Email required';
            submitBtn.style.background = '#ef4444';
            setTimeout(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.style.background = '';
            }, 3000);
            return;
        }
        
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            submitBtn.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Invalid email';
            submitBtn.style.background = '#ef4444';
            setTimeout(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.style.background = '';
            }, 3000);
            return;
        }
        
        if (!frequency) {
            submitBtn.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Select frequency';
            submitBtn.style.background = '#ef4444';
            setTimeout(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.style.background = '';
            }, 3000);
            return;
        }
        
        if (categories.length === 0) {
            submitBtn.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Select interests';
            submitBtn.style.background = '#ef4444';
            setTimeout(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.style.background = '';
            }, 3000);
            return;
        }
        
        // Store submission timestamp
        localStorage.setItem('newsletter_last_submission', now.toString());
        
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Subscribing...';
        submitBtn.disabled = true;
        
        const formData = new FormData();
        formData.append('action', 'newsletter_subscribe');
        formData.append('email', email);
        formData.append('frequency', frequency);
        formData.append('newsletter_nonce', this.querySelector('input[name="newsletter_nonce"]').value);
        categories.forEach(cat => formData.append('categories[]', cat));
        
        fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                submitBtn.innerHTML = '<i class="fas fa-check"></i> Subscribed!';
                submitBtn.style.background = '#10b981';
                this.reset();
            } else {
                submitBtn.innerHTML = '<i class="fas fa-exclamation-triangle"></i> ' + (data.data || 'Error');
                submitBtn.style.background = '#ef4444';
            }
            
            setTimeout(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
                submitBtn.style.background = '';
                window.alert = originalAlert;
            }, 3000);
        })
        .catch((error) => {
            console.error('Catch block triggered:', error);
            submitBtn.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Error';
            submitBtn.style.background = '#ef4444';
            setTimeout(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
                submitBtn.style.background = '';
                window.alert = originalAlert;
            }, 3000);
        });
    });
    
    function toggleDropdown(element) {
        const dropdown = element.nextElementSibling;
        const icon = element.querySelector('i');
        dropdown.classList.toggle('show');
        icon.classList.toggle('fa-chevron-down');
        icon.classList.toggle('fa-chevron-up');
    }
    
    // Handle "All Categories" checkbox - auto-select all when checked
    document.addEventListener('change', function(e) {
        if (e.target.name === 'categories[]' && e.target.value === 'all') {
            const allCheckboxes = document.querySelectorAll('input[name="categories[]"]');
            const isChecked = e.target.checked;
            allCheckboxes.forEach(checkbox => {
                checkbox.checked = isChecked;
            });
        } else if (e.target.name === 'categories[]' && e.target.value !== 'all') {
            // If any individual category is unchecked, uncheck "All Categories"
            const allCheckbox = document.querySelector('input[name="categories[]"][value="all"]');
            if (allCheckbox && !e.target.checked) {
                allCheckbox.checked = false;
            }
        }
    });
    
    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.multi-select-dropdown')) {
            document.querySelectorAll('.dropdown-content').forEach(dropdown => {
                dropdown.classList.remove('show');
            });
            document.querySelectorAll('.dropdown-toggle i').forEach(icon => {
                icon.classList.remove('fa-chevron-up');
                icon.classList.add('fa-chevron-down');
            });
        }
    });
    </script>
    
    <!-- Organization Schema -->
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "Organization",
        "name": "TGK Events",
        "url": "<?php echo home_url(); ?>",
        "logo": "<?php echo get_template_directory_uri(); ?>/assets/images/logo.png",
        "sameAs": [
            "https://linktr.ee/tgkevents",
            "https://twitter.com/tgkevents",
            "https://instagram.com/tgkevents",
            "https://linkedin.com/company/tgkevents"
        ],
        "contactPoint": {
            "@type": "ContactPoint",
            "contactType": "customer service",
            "availableLanguage": "English"
        }
    }
    </script>
    
    <?php wp_footer(); ?>
</body>
</html>