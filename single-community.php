<?php
// Get community from URL ID BEFORE any output
$community_id = get_query_var('community_single');
$stored_communities = get_option('tgk_communities', array());
$community = null;

// Find community by ID (extracted from name-id format)
foreach ($stored_communities as $stored) {
    if ($stored['id'] == $community_id) {
        $community = $stored;
        break;
    }
}

if (!$community) {
    wp_redirect(home_url('/community'));
    exit;
}

// View tracking using transient + IP
$user_ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$transient_key = 'viewed_community_' . $community['id'] . '_' . md5($user_ip);
$has_viewed = get_transient($transient_key);

if (!$has_viewed) {
    $community_views = get_option('tgk_community_views', array());
    $current_views = isset($community_views[$community['id']]) ? (int) $community_views[$community['id']] : 0;
    $community_views[$community['id']] = $current_views + 1;
    update_option('tgk_community_views', $community_views);
    set_transient($transient_key, time(), 3600); // 1 hour
}

$community_name = isset($community['community_name']) ? $community['community_name'] : $community['name'];
$community_description = isset($community['community_description']) ? $community['community_description'] : $community['description'];
$community_category = isset($community['community_category']) ? $community['community_category'] : (isset($community['category']) ? $community['category'] : 'General');


// Get community interest count from options
$community_interests = get_option('tgk_community_interests', array());
$interested_count = isset($community_interests[$community['id']]) ? (int) $community_interests[$community['id']] : 0;

get_header(); 
?>
<link rel="stylesheet" href="<?php echo get_template_directory_uri(); ?>/assets/single-event.css">
<link rel="stylesheet" href="<?php echo get_template_directory_uri(); ?>/assets/single-community.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<?php


$community_id = 'community_' . ($community['id'] ?? uniqid());
$social_links = array();
if (!empty($community['community_website'])) $social_links['website'] = $community['community_website'];
if (!empty($community['community_twitter'])) $social_links['twitter'] = $community['community_twitter'];
if (!empty($community['community_linkedin'])) $social_links['linkedin'] = $community['community_linkedin'];
$join_link = $community['community_join_link'] ?? $community['join_link'] ?? '';
?>

<main class="single-event-page">

        <div class="container" style="padding-top: 100px; padding-bottom: 60px;">
            <!-- Breadcrumb Navigation -->
            <nav class="breadcrumb" aria-label="breadcrumb">
                <ol class="breadcrumb-list">
                    <li><a href="<?php echo home_url(); ?>">Home</a></li>
                    <li><a href="<?php echo home_url('/community'); ?>">Communities</a></li>
                    <li class="current"><?php echo esc_html($community_name); ?></li>
                </ol>
            </nav>
            
            <div class="event-layout">
                <div class="event-main">
                    <!-- Community Header -->
                    <header class="event-header">
                        <div class="event-image">
                            <?php if (!empty($community['logo']) && filter_var($community['logo'], FILTER_VALIDATE_URL)) : ?>
                                <img src="<?php echo esc_url($community['logo']); ?>" alt="<?php echo esc_attr($community_name . ' - Tech Community Logo'); ?>" style="width: 100%; height: 100%; object-fit: cover;" loading="eager" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                <div class="community-placeholder-large" style="display: none;">
                                    <div class="community-initials-large"><?php echo strtoupper(substr($community_name, 0, 2)); ?></div>
                                </div>
                            <?php else : ?>
                                <div class="community-placeholder-large">
                                    <div class="community-initials-large"><?php echo strtoupper(substr($community_name, 0, 2)); ?></div>
                                </div>
                            <?php endif; ?>
                            <div class="event-status upcoming">Active Community</div>
                        </div>
                        
                        <div class="event-details">
                            <h1 class="event-title"><?php echo esc_html($community_name); ?></h1>
                            <?php 
                            // Add community category tag
                            if ($community_category) {
                                echo '<div class="community-category-tag" style="display: inline-block; background: #ff9900; color: white; padding: 4px 12px; border-radius: 12px; font-size: 0.8rem; margin-bottom: 1rem;">' . esc_html(ucwords(str_replace('-', ' ', $community_category))) . '</div>';
                            }
                            ?>
                            
                            <div class="event-meta">
                                <div class="meta-item primary">
                                    <i class="fas fa-users" aria-hidden="true"></i>
                                    <div>
                                        <strong><?php echo number_format($interested_count); ?> Interested</strong>
                                        <span>Active Community</span>
                                    </div>
                                </div>
                                
                                <?php if ($community_category) : ?>
                                    <div class="meta-item">
                                        <i class="fas fa-tag" aria-hidden="true"></i>
                                        <span class="category"><?php echo esc_html(ucwords(str_replace('-', ' ', $community_category))); ?></span>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="meta-item">
                                    <i class="fas fa-map-marker-alt" aria-hidden="true"></i>
                                    <span><?php 
                                    $county = isset($community['community_county']) ? $community['community_county'] : 'Nairobi County';
                                    echo esc_html($county);

                                    ?></span>
                                </div>
                            </div>
                        </div>
                    </header>
                    
                    <!-- Community Content -->
                    <section class="event-content" aria-labelledby="community-description">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                            <h2 id="community-description" class="section-heading">About This Community</h2>
                            <div style="display: flex; align-items: center; background: #ff9900; color: white; padding: 8px 15px; border-radius: 20px; font-size: 1rem; font-weight: 600;">
                                <i class="fas fa-map-marker-alt" style="margin-right: 8px;"></i>
                                <span><?php 
                                $county = isset($community['community_county']) ? $community['community_county'] : 'Nairobi County';
                                echo esc_html($county);
                                ?></span>
                            </div>
                        </div>
                        <div class="content-text">
                            <p><?php echo esc_html($community_description); ?></p>
                        </div>
                    </section>
                </div>
                
                <!-- Community Sidebar -->
                <aside class="event-sidebar">
                    <div class="action-card">
                        <h3>Join This Community</h3>
                        <p>Connect with like-minded tech enthusiasts!</p>
                        
                        <div class="action-buttons">
                            <button class="btn btn-primary" onclick="registerInterest()" aria-describedby="interest-help">
                                <i class="fas fa-heart" aria-hidden="true"></i>
                                <span>I'm Interested</span>
                            </button>
                            <small id="interest-help" class="help-text">We'll notify you of updates</small>
                        </div>
                        
                        <?php if (!empty($social_links)) : ?>
                        <div class="share-section">
                            <h4>Connect With Community</h4>
                            <p style="color: #cbd5e0; font-size: 0.9rem; margin-bottom: 1.5rem; text-align: center;">Join our community through these platforms</p>
                            <div class="share-buttons">
                                <?php foreach ($social_links as $platform => $url) : ?>
                                <a href="<?php echo esc_url($url); ?>" class="share-btn" target="_blank" aria-label="Visit <?php echo ucfirst($platform); ?>">
                                    <?php 
                                    if (strpos($url, 'meetup.com') !== false) {
                                        echo '<i class="fab fa-meetup"></i>';
                                    } elseif (strpos($url, 'whatsapp.com') !== false || strpos($url, 'wa.me') !== false) {
                                        echo '<i class="fab fa-whatsapp"></i>';
                                    } elseif (strpos($url, 'linkedin.com') !== false) {
                                        echo '<i class="fab fa-linkedin"></i>';
                                    } else {
                                        echo '<i class="fas fa-link"></i>';
                                    }
                                    ?>
                                </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Community Stats -->
                    <div class="stats-card">
                        <h4>Community Stats</h4>
                        <div class="stats">
                            <div class="stat">
                                <span class="stat-number"><?php 
                                $community_views = get_option('tgk_community_views', array());
                                echo isset($community_views[$community['id']]) ? (int) $community_views[$community['id']] : 0;
                                ?></span>
                                <span class="stat-label">Views</span>
                            </div>
                            <div class="stat">
                                <span class="stat-number"><?php echo number_format($interested_count); ?></span>
                                <span class="stat-label">Interested</span>
                            </div>
                        </div>
                    </div>
                </aside>
            </div>
        </div>

</main>



<script>
const communityInterestNonce = '<?php echo wp_create_nonce('community_interest_nonce'); ?>';

function registerInterest() {
    const btn = event.target.closest('.btn');
    const originalContent = btn.innerHTML;
    
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <span>Registering...</span>';
    btn.disabled = true;
    
    fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
            action: 'register_community_interest',
            community_id: '<?php echo $community['id']; ?>',
            nonce: communityInterestNonce
        })
    })
    .then(response => response.json())
    .then(data => {
        btn.innerHTML = '<i class="fas fa-external-link-alt"></i> <span>Redirecting...</span>';
        btn.style.background = '#10b981';
        
        const interestedCount = document.querySelectorAll('.stat-number')[1];
        if (interestedCount && data.success && data.data.count) {
            interestedCount.textContent = data.data.count;
        }
        
        setTimeout(() => {
            const joinLink = '<?php echo esc_js($join_link); ?>';
            if (joinLink && joinLink !== '#') {
                window.open(joinLink, '_blank');
            }
        }, 2000);
    })
    .catch(() => {
        btn.innerHTML = '<i class="fas fa-exclamation-triangle"></i> <span>Try Again</span>';
        btn.style.background = '#ef4444';
        
        setTimeout(() => {
            btn.innerHTML = originalContent;
            btn.disabled = false;
            btn.style.background = '';
        }, 3000);
    });
}
</script>

<?php get_footer(); ?>