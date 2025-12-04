<?php
/*
Template Name: Manage Login Page
*/

// Check if user is already logged in
if (is_user_logged_in()) {
    wp_redirect(home_url('/portal/'));
    exit;
}

// Rate limiting
$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$rate_limit_key = 'login_attempts_' . md5($ip);
$attempts = get_transient($rate_limit_key) ?: 0;

// Login logging function
function logLoginAttempt($username, $ip, $status) {
    // Use MonitoringApi for API logging
    if (class_exists('MonitoringApi')) {
        $monitoring = new MonitoringApi();
        $monitoring->logApiCall('manage_login', ['username' => $username], $status === 'success', $status === 'failed' ? 'Invalid credentials' : null);
    }
    
    // Use TGK_Error_Logger for error logging
    if (class_exists('TGK_Error_Logger')) {
        TGK_Error_Logger::log_error('Login attempt: ' . $username . ' - ' . $status, ['file' => 'page-manage.php', 'ip' => $ip]);
    }
}

if ($attempts >= 5) {
    logLoginAttempt('rate_limited', $ip, 'blocked');
    $login_error = 'Too many login attempts. Please try again in 15 minutes.';
} elseif ($_POST && isset($_POST['login_nonce']) && wp_verify_nonce($_POST['login_nonce'], 'manage_login')) {
    $username = sanitize_user($_POST['username']);
    $password = $_POST['password'];
    
    // Input validation
    if (empty($username) || empty($password)) {
        $login_error = 'Username and password are required.';
    } elseif (strlen($password) > 100) {
        $login_error = 'Invalid credentials.';
    } else {
        $user = wp_authenticate($username, $password);
        
        if (!is_wp_error($user) && user_can($user, 'manage_options')) {
            delete_transient($rate_limit_key);
            logLoginAttempt($username, $ip, 'success');
            wp_set_current_user($user->ID);
            wp_set_auth_cookie($user->ID, true);
            wp_redirect(home_url('/portal/'));
            exit;
        } else {
            set_transient($rate_limit_key, $attempts + 1, 900);
            logLoginAttempt($username, $ip, 'failed');
            $login_error = 'Invalid credentials.';
        }
    }
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin Login - TGK Events</title>
    <?php
    // Security headers
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #232F3E;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .manage-login {
            background: white;
            padding: 50px 40px;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            width: 100%;
            max-width: 450px;
        }
        .login-header {
            text-align: center;
            margin-bottom: 40px;
        }
        .login-header h1 {
            color: #232F3E;
            font-size: 2rem;
            margin-bottom: 8px;
            font-weight: 700;
        }
        .login-header p {
            color: #666;
            font-size: 1rem;
        }
        .form-group {
            margin-bottom: 25px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #232F3E;
            font-size: 14px;
        }
        .form-group input {
            width: 100%;
            padding: 15px 18px;
            border: 2px solid #e1e5e9;
            border-radius: 12px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: #f8f9fa;
        }
        .form-group input:focus {
            outline: none;
            border-color: #ff9900;
            background: white;
            box-shadow: 0 0 0 3px rgba(255, 153, 0, 0.1);
        }
        .login-btn {
            width: 100%;
            padding: 15px;
            background: #ff9900;
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
        }
        .login-btn:hover {
            background: #e68900;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(255, 153, 0, 0.3);
        }
        .error-message {
            background: #fee2e2;
            color: #dc2626;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 25px;
            text-align: center;
            border: 1px solid #fecaca;
        }
        .back-link {
            text-align: center;
            margin-top: 30px;
        }
        .back-link a {
            color: #ff9900;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
        }
        .back-link a:hover {
            color: #e68900;
        }
    </style>
</head>
<body>

<div class="manage-login">
    <div class="login-header">
        <h1>TGK Events</h1>
        <p>Admin Portal Access</p>
    </div>
    
    <?php if (isset($login_error)): ?>
        <div class="error-message">
            <?php echo esc_html($login_error); ?>
        </div>
    <?php endif; ?>
    
    <form method="post">
        <?php wp_nonce_field('manage_login', 'login_nonce'); ?>
        
        <div class="form-group">
            <label for="username">Username or Email</label>
            <input type="text" id="username" name="username" required maxlength="60" autocomplete="username">
        </div>
        
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required maxlength="100" autocomplete="current-password">
        </div>
        
        <button type="submit" class="login-btn">
            <i class="fas fa-sign-in-alt"></i> Login to Portal
        </button>
    </form>
    
    <div class="back-link">
        <a href="<?php echo home_url(); ?>">← Back to Home</a>
    </div>
</div>

</body>
</html>