<?php
/*
Template Name: Email Preferences
*/

if (!defined('ABSPATH')) {
    exit;
}

$email = sanitize_email($_GET['email'] ?? '');
$token = sanitize_text_field($_GET['token'] ?? '');
$message = '';

if (empty($email) || empty($token)) {
    wp_redirect(home_url());
    exit;
}

// Verify token
$stored_token = get_option('tgk_subscriber_token_' . md5($email));
if ($stored_token !== $token) {
    wp_redirect(home_url());
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $frequency = sanitize_text_field($_POST['frequency'] ?? 'weekly');
    
    // Update subscriber preferences
    $subscribers = get_option('tgk_subscribers', []);
    foreach ($subscribers as &$subscriber) {
        if ($subscriber['email'] === $email) {
            $subscriber['frequency'] = $frequency;
            break;
        }
    }
    update_option('tgk_subscribers', $subscribers);
    
    // Delete the token after use
    delete_option('tgk_subscriber_token_' . md5($email));
    
    $message = '<div class="alert success">Your email preferences have been updated successfully!</div>';
}

get_header();
?>

<section class="hero-section">
    <div class="hero-content">
        <div class="hero-badge">Email Preferences</div>
        <h1>Customize Your Tech Journey</h1>
        <p>Choose how you want to stay connected with Kenya's most vibrant tech community</p>
    </div>
</section>

<?php if ($message) echo $message; ?>

<section class="preferences-section">
    <div class="container">
        <div class="section-intro">
            <h2>How often would you like to hear from us?</h2>
            <p>We respect your inbox. Pick the frequency that works best for your lifestyle.</p>
        </div>
        
        <form method="post" class="preferences-form">
            <div class="frequency-grid">
                <div class="frequency-card" data-value="daily">
                    <input type="radio" name="frequency" value="daily" id="daily">
                    <label for="daily">
                        <div class="card-icon">🌅</div>
                        <h3>Daily Pulse</h3>
                        <p>Fresh opportunities every morning</p>
                        <div class="card-features">
                            <span>• New events</span>
                            <span>• Tech news</span>
                            <span>• Quick reads</span>
                        </div>
                    </label>
                </div>
                
                <div class="frequency-card recommended" data-value="weekly">
                    <input type="radio" name="frequency" value="weekly" id="weekly" checked>
                    <label for="weekly">
                        <div class="card-icon">⭐</div>
                        <h3>Weekly Digest</h3>
                        <p>Perfect balance of staying informed</p>
                        <div class="card-features">
                            <span>• Curated events</span>
                            <span>• Community highlights</span>
                            <span>• Trending topics</span>
                        </div>
                        <div class="recommended-tag">Most Popular</div>
                    </label>
                </div>
                
                <div class="frequency-card" data-value="all">
                    <input type="radio" name="frequency" value="all" id="all">
                    <label for="all">
                        <div class="card-icon">🚀</div>
                        <h3>Real-time</h3>
                        <p>Never miss a beat in tech</p>
                        <div class="card-features">
                            <span>• Instant alerts</span>
                            <span>• Breaking news</span>
                            <span>• Live updates</span>
                        </div>
                    </label>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="cta-button">
                    <span>Save My Preferences</span>
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                        <path d="M5 12h14m-7-7l7 7-7 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </button>
            </div>
        </form>
    </div>
</section>

<section class="support-section">
    <div class="container">
        <div class="support-content">
            <h3>Need help?</h3>
            <p>Questions about your preferences? We're here to help.</p>
            <a href="mailto:<?php echo get_option('admin_email'); ?>" class="support-link">
                Contact Support
            </a>
        </div>
    </div>
</section>

<style>
/* Hero Section */
.hero-section {
    background: linear-gradient(135deg, #ff9900 0%, #e68900 100%);
    padding: 80px 20px;
    text-align: center;
    color: white;
    position: relative;
    overflow: hidden;
}

.hero-section::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="50" cy="50" r="1" fill="%23ffffff" opacity="0.1"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>') repeat;
    opacity: 0.3;
}

.hero-content {
    position: relative;
    z-index: 2;
    max-width: 600px;
    margin: 0 auto;
}

.hero-badge {
    display: inline-block;
    background: rgba(255,255,255,0.2);
    padding: 8px 20px;
    border-radius: 50px;
    font-size: 14px;
    font-weight: 600;
    margin-bottom: 20px;
    backdrop-filter: blur(10px);
}

.hero-content h1 {
    font-size: 48px;
    font-weight: 700;
    margin: 0 0 20px 0;
    line-height: 1.2;
}

.hero-content p {
    font-size: 20px;
    opacity: 0.9;
    margin: 0;
    line-height: 1.5;
}

/* Preferences Section */
.preferences-section {
    padding: 80px 20px;
    background: #f8f9fb;
}

.container {
    max-width: 1200px;
    margin: 0 auto;
}

.section-intro {
    text-align: center;
    margin-bottom: 60px;
}

.section-intro h2 {
    font-size: 36px;
    font-weight: 600;
    color: #232F3E;
    margin: 0 0 16px 0;
}

.section-intro p {
    font-size: 18px;
    color: #666;
    margin: 0;
    max-width: 500px;
    margin: 0 auto;
}

/* Frequency Grid */
.frequency-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 24px;
    margin-bottom: 60px;
}

.frequency-card {
    position: relative;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.frequency-card input[type="radio"] {
    position: absolute;
    opacity: 0;
    pointer-events: none;
}

.frequency-card label {
    display: block;
    background: white;
    border: 2px solid #e5e7eb;
    border-radius: 16px;
    padding: 32px 24px;
    cursor: pointer;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    height: 100%;
    position: relative;
    overflow: hidden;
}

.frequency-card:hover label {
    transform: translateY(-4px);
    box-shadow: 0 20px 40px rgba(0,0,0,0.1);
    border-color: #ff9900;
}

.frequency-card input:checked + label {
    border-color: #ff9900;
    background: linear-gradient(135deg, #fff8f0 0%, #ffffff 100%);
    box-shadow: 0 8px 32px rgba(255,153,0,0.2);
}

.frequency-card input:checked + label::before {
    content: '✓';
    position: absolute;
    top: 16px;
    right: 16px;
    width: 24px;
    height: 24px;
    background: #ff9900;
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    font-weight: bold;
}

.card-icon {
    font-size: 32px;
    margin-bottom: 16px;
    display: block;
}

.frequency-card h3 {
    font-size: 20px;
    font-weight: 600;
    color: #232F3E;
    margin: 0 0 8px 0;
}

.frequency-card p {
    color: #666;
    margin: 0 0 20px 0;
    line-height: 1.5;
}

.card-features {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.card-features span {
    font-size: 14px;
    color: #888;
}

.recommended {
    position: relative;
}

.recommended-tag {
    position: absolute;
    top: -8px;
    right: 16px;
    background: linear-gradient(135deg, #ff9900 0%, #e68900 100%);
    color: white;
    padding: 4px 12px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 600;
    z-index: 1;
}

/* Form Actions */
.form-actions {
    text-align: center;
}

.cta-button {
    background: linear-gradient(135deg, #ff9900 0%, #e68900 100%);
    color: white;
    border: none;
    padding: 16px 32px;
    border-radius: 50px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 0 4px 20px rgba(255,153,0,0.3);
}

.cta-button:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 30px rgba(255,153,0,0.4);
}

/* Support Section */
.support-section {
    padding: 60px 20px;
    background: white;
    border-top: 1px solid #e5e7eb;
}

.support-content {
    text-align: center;
    max-width: 400px;
    margin: 0 auto;
}

.support-content h3 {
    font-size: 24px;
    font-weight: 600;
    color: #232F3E;
    margin: 0 0 12px 0;
}

.support-content p {
    color: #666;
    margin: 0 0 24px 0;
}

.support-link {
    color: #ff9900;
    text-decoration: none;
    font-weight: 600;
    padding: 12px 24px;
    border: 2px solid #ff9900;
    border-radius: 50px;
    display: inline-block;
    transition: all 0.3s ease;
}

.support-link:hover {
    background: #ff9900;
    color: white;
}

/* Alert Styles */
.alert {
    max-width: 600px;
    margin: 20px auto;
    padding: 16px 20px;
    border-radius: 12px;
    border-left: 4px solid #ff9900;
}

.alert.success {
    background: #d4edda;
    color: #155724;
    border-left-color: #28a745;
}

/* Responsive Design */
@media (max-width: 768px) {
    .hero-content h1 {
        font-size: 36px;
    }
    
    .hero-content p {
        font-size: 18px;
    }
    
    .section-intro h2 {
        font-size: 28px;
    }
    
    .frequency-grid {
        grid-template-columns: 1fr;
        gap: 16px;
    }
    
    .frequency-card label {
        padding: 24px 20px;
    }
    
    .preferences-section {
        padding: 60px 20px;
    }
}

@media (max-width: 480px) {
    .hero-section {
        padding: 60px 20px;
    }
    
    .hero-content h1 {
        font-size: 28px;
    }
    
    .section-intro h2 {
        font-size: 24px;
    }
    
    .frequency-card label {
        padding: 20px 16px;
    }
}
</style>

<?php get_footer(); ?>