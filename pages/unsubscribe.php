<?php
if (!defined('ABSPATH')) {
    exit;
}

$message = '';
$email = '';
$success = false;

if (isset($_GET['email']) && isset($_GET['token'])) {
    $email = sanitize_email($_GET['email']);
    $token = sanitize_text_field($_GET['token']);
    
    // Validate email format
    if (!is_email($email)) {
        $message = 'Invalid email address.';
    } else {
        // Use secure token verification from UnsubscribeManager
        $expected_token = TGK_Unsubscribe_Manager::generate_token($email);
        
        // Use timing-safe comparison to prevent timing attacks
        if (hash_equals($expected_token, $token)) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_unsubscribe'])) {
                // Verify CSRF token
                if (!isset($_POST['_wpnonce']) || !wp_verify_nonce($_POST['_wpnonce'], 'unsubscribe_' . $email)) {
                    $message = 'Security verification failed. Please try again.';
                } else {
                    $subscribers = get_option('tgk_subscribers', []);
                    $found = false;
                    
                    foreach ($subscribers as $index => $subscriber) {
                        if ($subscriber['email'] === $email) {
                            // Record unsubscribe before marking inactive
                            $unsubscribes = get_option('tgk_unsubscribes', []);
                            $unsubscribes[] = [
                                'email' => $email,
                                'date' => current_time('mysql'),
                                'categories' => $subscriber['categories'] ?? [],
                                'frequency' => $subscriber['frequency'] ?? 'weekly',
                                'subscribed_date' => $subscriber['date'] ?? '',
                                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
                            ];
                            update_option('tgk_unsubscribes', $unsubscribes);
                            
                            $subscribers[$index]['status'] = 'inactive';
                            $subscribers[$index]['unsubscribed_date'] = current_time('mysql');
                            $found = true;
                            break;
                        }
                    }
                    
                    if ($found) {
                        update_option('tgk_subscribers', $subscribers);
                        $success = true;
                        $message = 'You have been successfully unsubscribed from TGK Events newsletter.';
                    } else {
                        $message = 'Email not found in our subscriber list.';
                    }
                }
            }
        } else {
            $message = 'Invalid or expired unsubscribe link.';
        }
    }
} else {
    $message = 'Invalid unsubscribe request.';
}

get_header();
?>

<style>
body { background: #f5f5f5; }
.unsubscribe-container {
    max-width: 600px;
    margin: 50px auto;
    padding: 40px;
    background: #232F3E;
    border-radius: 12px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.2);
    text-align: center;
    color: white;
}
.unsubscribe-container h2 {
    color: #ff9900;
    margin-bottom: 30px;
    font-size: 28px;
}
.unsubscribe-container p {
    color: #e0e0e0;
    font-size: 16px;
    line-height: 1.6;
    margin: 15px 0;
}
.unsubscribe-container strong {
    color: #ff9900;
}
.alert {
    padding: 20px;
    border-radius: 8px;
    margin: 25px 0;
}
.alert.success {
    background: #10b981;
    color: white;
}
.alert.error {
    background: #ef4444;
    color: white;
}
.btn {
    padding: 15px 30px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
    margin: 10px 15px;
    font-size: 16px;
    font-weight: 600;
    transition: all 0.3s ease;
    min-width: 140px;
}
.button-group {
    margin-top: 30px;
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 20px;
    flex-wrap: wrap;
}
.btn-danger {
    background: #ef4444;
    color: white;
}
.btn-danger:hover {
    background: #dc2626;
}
.btn-secondary {
    background: #6b7280;
    color: white;
}
.btn-secondary:hover {
    background: #4b5563;
}
</style>

<div class="unsubscribe-container">
    <h2>📧 Newsletter Unsubscribe</h2>
    
    <?php if ($success): ?>
        <div class="alert success">
            <h3>✅ Unsubscribed Successfully</h3>
            <p><?php echo esc_html($message); ?></p>
            <p>We're sorry to see you go! You can always resubscribe anytime.</p>
        </div>
        <a href="<?php echo home_url(); ?>" class="btn btn-secondary">← Back to Home</a>
    <?php elseif (!empty($message)): ?>
        <div class="alert error">
            <h3>❌ Error</h3>
            <p><?php echo esc_html($message); ?></p>
        </div>
        <div class="button-group">
            <a href="<?php echo home_url(); ?>" class="btn btn-secondary">← Back to Home</a>
            <a href="<?php echo home_url('/events'); ?>" class="btn" style="background: #ff9900; color: white;">Browse Events</a>
        </div>
    <?php elseif (!empty($email)): ?>
        <p>Are you sure you want to unsubscribe <strong><?php echo esc_html($email); ?></strong> from TGK Events newsletter?</p>
        <p><small>You'll no longer receive updates about tech events in Kenya.</small></p>
        
        <form method="POST">
            <?php wp_nonce_field('unsubscribe_' . $email); ?>
            <div class="button-group">
                <button type="submit" name="confirm_unsubscribe" class="btn btn-danger">
                    🚫 Yes, Unsubscribe
                </button>
                <a href="<?php echo home_url(); ?>" class="btn btn-secondary">
                    ← Cancel
                </a>
            </div>
        </form>
    <?php endif; ?>
</div>

<?php get_footer(); ?>