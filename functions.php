<?php
/**
 * TGK Events Theme Functions
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    return;
}

// Theme setup
function tgk_events_setup()
{
    // Add theme support
    add_theme_support('post-thumbnails');
    add_theme_support('title-tag');
    add_theme_support('html5', array('search-form', 'comment-form', 'comment-list', 'gallery', 'caption'));
    add_theme_support('custom-logo');

    // Initialize SEO features
    tgk_generate_sitemap();

    // Register menus
    register_nav_menus(array(
        'primary' => __('Primary Menu', 'tgk-events'),
        'footer' => __('Footer Menu', 'tgk-events')
    ));

    // Add image sizes
    add_image_size('event-card', 400, 250, true);
    add_image_size('event-hero', 1200, 600, true);

    // Initialize database options
    tgk_init_database_options();
}
add_action('after_setup_theme', 'tgk_events_setup');

/**
 * Helper function to check if an event date is in the past
 * Handles timezone issues properly
 * 
 * @param string $event_date The event date string
 * @return bool True if the event is in the past, false otherwise
 */
function tgk_is_event_past($event_date)
{
    if (empty($event_date)) {
        return false;
    }

    // Simple and reliable approach - use WordPress's current_time function
    // which already handles timezone correctly
    $event_timestamp = strtotime($event_date);
    $current_timestamp = current_time('timestamp');
    
    $is_past = $event_timestamp < $current_timestamp;

    return $is_past;


}

/**
 * Temporary debug function to test date comparison
 * Add ?test_date_debug=1 to any URL to see date comparison results
 */
function tgk_test_date_debug() {
    if (isset($_GET['test_date_debug']) && current_user_can('manage_options')) {
        echo '<div style="background: #f0f0f0; padding: 20px; margin: 20px; border: 1px solid #ccc; font-family: monospace;">';
        echo '<h3>Date Comparison Debug Test</h3>';
        
        // Test with some sample dates
        $test_dates = [
            '2024-09-13 10:00:00',
            '2024-12-25 15:30:00',
            '2025-01-01 00:00:00',
            '2023-06-15 12:00:00'
        ];
        
        echo '<p><strong>Current WordPress Time:</strong> ' . current_time('mysql') . '</p>';
        echo '<p><strong>Current Timestamp:</strong> ' . current_time('timestamp') . '</p>';
        echo '<p><strong>WordPress Timezone:</strong> ' . get_option('timezone_string') . '</p>';
        echo '<p><strong>GMT Offset:</strong> ' . get_option('gmt_offset') . '</p>';
        echo '<hr>';
        
        foreach ($test_dates as $test_date) {
            $is_past = tgk_is_event_past($test_date);
            $timestamp = strtotime($test_date);
            
            echo '<p>';
            echo '<strong>Date:</strong> ' . $test_date . '<br>';
            echo '<strong>Timestamp:</strong> ' . $timestamp . '<br>';
            echo '<strong>Formatted:</strong> ' . date('Y-m-d H:i:s', $timestamp) . '<br>';
            echo '<strong>Is Past:</strong> ' . ($is_past ? 'YES' : 'NO') . '<br>';
            echo '</p><hr>';
        }
        
        echo '</div>';
    }
}
add_action('init', 'tgk_test_date_debug');

/**
 * Helper function to check if an event date is in the future
 * 
 * @param string $event_date The event date string
 * @return bool True if the event is in the future, false otherwise
 */
function tgk_is_event_future($event_date)
{
    return !tgk_is_event_past($event_date) && !empty($event_date);
}

/**
 * Debug function to check event date issues
 * Call this function to debug date problems
 * 
 * @param string $event_date The event date string
 * @param int $post_id Optional post ID for context
 * @return array Debug information
 */
function tgk_debug_event_date($event_date, $post_id = null)
{
    $debug_info = array(
        'raw_event_date' => $event_date,
        'wp_timezone_string' => get_option('timezone_string'),
        'wp_gmt_offset' => get_option('gmt_offset'),
        'current_time_mysql' => current_time('mysql'),
        'current_time_timestamp' => current_time('timestamp'),
        'php_date_default_timezone' => date_default_timezone_get(),
        'strtotime_result' => strtotime($event_date),
        'date_from_strtotime' => date('Y-m-d H:i:s', strtotime($event_date)),
        'is_past_helper' => tgk_is_event_past($event_date),
        'is_past_original' => strtotime($event_date) < current_time('timestamp'),
        'post_id' => $post_id ?: get_the_ID()
    );

    // Log this debug information using TGK_Error_Logger
    if (class_exists('TGK_Error_Logger')) {
        TGK_Error_Logger::log_error('Event Date Debug Information', $debug_info);
    }

    return $debug_info;
}

/**
 * Specific function to debug the September 13th issue
 * This will log detailed information about events showing as past when they shouldn't be
 */
function tgk_debug_september_13_issue()
{
    if (!class_exists('TGK_Error_Logger')) {
        return;
    }

    // Get all events
    $events = get_posts([
        'post_type' => 'event',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'meta_query' => [
            [
                'key' => 'event_date',
                'value' => '',
                'compare' => '!='
            ]
        ]
    ]);

    $september_events = [];
    $current_time_info = [
        'current_time_mysql' => current_time('mysql'),
        'current_time_timestamp' => current_time('timestamp'),
        'wp_timezone' => get_option('timezone_string'),
        'wp_gmt_offset' => get_option('gmt_offset'),
        'php_timezone' => date_default_timezone_get()
    ];

    foreach ($events as $event) {
        $event_date = get_post_meta($event->ID, 'event_date', true);

        // Check if this is a September event or around September 13th
        if (strpos($event_date, '2024-09') !== false || strpos($event_date, '2025-09') !== false) {
            $debug_info = tgk_debug_event_date($event_date, $event->ID);
            $debug_info['event_title'] = $event->post_title;
            $september_events[] = $debug_info;
        }
    }

    // Log comprehensive September 13th debug information
    TGK_Error_Logger::log_error('September 13th Date Issue Debug', [
        'current_time_info' => $current_time_info,
        'september_events_count' => count($september_events),
        'september_events' => array_slice($september_events, 0, 5) // Limit to first 5 to avoid overflow
    ]);

    return $september_events;
}

/**
 * Temporary hook to debug date issues on single event pages
 * Remove this after debugging is complete
 */
function tgk_debug_single_event_dates()
{
    if (is_singular('event') && class_exists('TGK_Error_Logger')) {
        $event_date = get_post_meta(get_the_ID(), 'event_date', true);
        if ($event_date) {
            // Debug this specific event
            $debug_info = tgk_debug_event_date($event_date, get_the_ID());
            $debug_info['event_title'] = get_the_title();
            $debug_info['event_url'] = get_permalink();

            TGK_Error_Logger::log_error('Single Event Date Debug', $debug_info);
        }
    }
}
add_action('wp', 'tgk_debug_single_event_dates');

/**
 * Manual trigger function to debug September 13th issue
 * Call this function via URL parameter or admin action
 */
function tgk_trigger_september_debug()
{
    if (isset($_GET['debug_september']) && current_user_can('manage_options')) {
        $results = tgk_debug_september_13_issue();

        if (class_exists('TGK_Error_Logger')) {
            TGK_Error_Logger::log_error('Manual September Debug Triggered', [
                'user_id' => get_current_user_id(),
                'events_found' => count($results),
                'trigger_time' => current_time('mysql'),
                'trigger_url' => $_SERVER['REQUEST_URI'] ?? 'unknown'
            ]);
        }

        // Display results immediately
        echo '<div style="background: #f0f0f0; padding: 20px; margin: 20px; border: 1px solid #ccc;">';
        echo '<h3>September 13th Debug Results</h3>';
        echo '<p>Found ' . count($results) . ' September events. Check Error Logs for detailed information.</p>';
        echo '<pre>' . print_r($results, true) . '</pre>';
        echo '</div>';
    }
}
add_action('init', 'tgk_trigger_september_debug');

// SEO Meta Tags - Simplified to prevent conflicts
function tgk_add_meta_tags()
{
    // Skip if already handled in header.php
    return;
}

// Custom Title optimized for search terms
function tgk_custom_title($title)
{
    if (is_singular('event')) {
        $event_date = get_post_meta(get_the_ID(), 'event_date', true);
        $event_county = get_post_meta(get_the_ID(), 'event_county', true);
        $year = $event_date ? date('Y', strtotime($event_date)) : date('Y');
        $location = $event_county ? ' in ' . $event_county : ' in Kenya';
        $title['title'] = get_the_title() . ' - Tech Event' . $location . ' ' . $year;
    } elseif (is_singular('community')) {
        $title['title'] = get_the_title() . ' - Tech Community in Kenya';
    } elseif (is_home() || is_front_page()) {
        $title['title'] = 'Tech Events in Kenya ' . date('F Y') . ' - Kenya Tech Summit & Conferences Today';
    } elseif (is_page('events')) {
        $title['title'] = 'Tech Events in Kenya ' . date('F Y') . ' - Today, This Weekend & Upcoming Tech Events';
    } elseif (is_page('community')) {
        $title['title'] = 'Tech Communities in Kenya - Join Developer Groups & Tech Meetups';
    } elseif (is_404()) {
        $title['title'] = 'Page Not Found - Tech Events Kenya ' . date('Y');
    }
    return $title;
}

// Add canonical URLs and social meta tags
function tgk_add_canonical_url()
{
    if (is_singular()) {
        echo '<link rel="canonical" href="' . esc_url(get_permalink()) . '">' . "\n";

        // Add Open Graph meta tags for social sharing
        if (is_singular('event')) {
            $title = get_the_title();
            $description = wp_trim_words(get_the_content(), 20);
            $image = get_the_post_thumbnail_url(get_the_ID(), 'large');

            echo '<meta property="og:title" content="' . esc_attr($title) . '">' . "\n";
            echo '<meta property="og:description" content="' . esc_attr($description) . '">' . "\n";
            echo '<meta property="og:url" content="' . esc_url(get_permalink()) . '">' . "\n";
            echo '<meta property="og:type" content="event">' . "\n";

            if ($image) {
                echo '<meta property="og:image" content="' . esc_url($image) . '">' . "\n";
                echo '<meta property="og:image:width" content="1200">' . "\n";
                echo '<meta property="og:image:height" content="630">' . "\n";
            }

            // Twitter Card
            echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
            echo '<meta name="twitter:title" content="' . esc_attr($title) . '">' . "\n";
            echo '<meta name="twitter:description" content="' . esc_attr($description) . '">' . "\n";
            if ($image) {
                echo '<meta name="twitter:image" content="' . esc_url($image) . '">' . "\n";
            }
        }
    } elseif (is_home() || is_front_page()) {
        echo '<link rel="canonical" href="' . esc_url(home_url('/')) . '">' . "\n";
    } elseif (is_page()) {
        echo '<link rel="canonical" href="' . esc_url(get_permalink()) . '">' . "\n";
    }
}

// Generate XML Sitemap
function tgk_generate_sitemap()
{
    add_rewrite_rule('^sitemap\.xml$', 'index.php?sitemap=1', 'top');
    add_rewrite_rule('^robots\.txt$', 'index.php?robots=1', 'top');
}
add_action('init', 'tgk_generate_sitemap');

// Flush rewrite rules on theme activation
function tgk_maybe_flush_rules() {
    if (get_option('tgk_flush_rewrite_rules') !== 'done') {
        tgk_generate_sitemap();
        flush_rewrite_rules();
        update_option('tgk_flush_rewrite_rules', 'done');
    }
}
add_action('init', 'tgk_maybe_flush_rules', 999);

// Clear sitemap cache and notify Google when events are updated
function tgk_clear_sitemap_cache($post_id) {
    if (get_post_type($post_id) === 'event') {
        delete_transient('tgk_sitemap_cache');
        
        // Immediate Google ping for new/updated events
        wp_remote_get('https://www.google.com/ping?sitemap=' . urlencode(home_url('/sitemap.xml')));
        
        // Also ping Bing
        wp_remote_get('https://www.bing.com/ping?sitemap=' . urlencode(home_url('/sitemap.xml')));
        
        // Force immediate sitemap regeneration
        delete_transient('tgk_sitemap_generating');
    }
}
add_action('save_post', 'tgk_clear_sitemap_cache');
add_action('delete_post', 'tgk_clear_sitemap_cache');
add_action('wp_insert_post', 'tgk_clear_sitemap_cache');
add_action('publish_event', 'tgk_clear_sitemap_cache');

// Virtual robots.txt and sitemap handler
function tgk_virtual_robots_txt()
{
    if (get_query_var('robots')) {
        header('Content-Type: text/plain; charset=UTF-8');
        echo "User-agent: *\n";
        echo "Allow: /\n";
        echo "Disallow: /wp-admin/\n";
        echo "Disallow: /wp-includes/\n";
        echo "Disallow: /wp-content/plugins/\n";
        echo "Disallow: /wp-content/themes/*/\n";
        echo "Allow: /wp-content/themes/*/assets/\n";
        echo "Sitemap: " . home_url('/sitemap.xml') . "\n";
        exit;
    }

    if (get_query_var('sitemap')) {
        header('Content-Type: application/xml; charset=UTF-8');
        header('X-Robots-Tag: noindex');
        tgk_output_sitemap();
        exit;
    }
}
add_action('template_redirect', 'tgk_virtual_robots_txt');

// Output XML sitemap
function tgk_output_sitemap()
{
    // Check cache first
    $cache_key = 'tgk_sitemap_cache';
    $cached_sitemap = get_transient($cache_key);

    if ($cached_sitemap !== false) {
        echo $cached_sitemap;
        return;
    }

    // Limit sitemap generation frequency
    if (get_transient('tgk_sitemap_generating')) {
        echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"></urlset>';
        return;
    }
    set_transient('tgk_sitemap_generating', true, 60);

    ob_start();
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

    // Homepage
    echo '<url><loc>' . home_url('/') . '</loc><changefreq>daily</changefreq><priority>1.0</priority><lastmod>' . date('c') . '</lastmod></url>' . "\n";

    // Main pages (exclude admin/internal pages)
    $pages = ['events', 'community'];
    foreach ($pages as $page) {
        echo '<url><loc>' . home_url('/' . $page . '/') . '</loc><changefreq>daily</changefreq><priority>0.8</priority><lastmod>' . date('c') . '</lastmod></url>' . "\n";
    }

    // Events (high priority for Google ranking)
    $events = get_posts([
        'post_type' => 'event', 
        'numberposts' => 500, // Limit for performance
        'post_status' => 'publish', 
        'orderby' => 'date', 
        'order' => 'DESC',
        'suppress_filters' => false
    ]);
    foreach ($events as $event) {
        $event_date = get_post_meta($event->ID, 'event_date', true);
        $is_upcoming = $event_date && strtotime($event_date) > time();
        $priority = $is_upcoming ? '0.9' : '0.7';
        $last_modified = get_the_modified_date('c', $event->ID);
        
        // Use custom tracking code URL if available
        $tracking_code = get_post_meta($event->ID, 'tracking_code', true);
        $event_slug = get_post_field('post_name', $event->ID);
        
        if ($tracking_code && $event_slug) {
            $event_url = home_url('/events/' . $tracking_code . '/' . $event_slug . '/');
        } else {
            $event_url = get_permalink($event->ID);
        }
        
        echo '<url><loc>' . esc_url($event_url) . '</loc><changefreq>daily</changefreq><priority>' . $priority . '</priority><lastmod>' . $last_modified . '</lastmod></url>' . "\n";
    }

    // Communities (medium priority)
    $communities = get_option('tgk_communities', []);
    foreach ($communities as $community) {
        if (isset($community['id'])) {
            $community_url = home_url('/community/' . sanitize_title($community['community_name'] ?? $community['name']) . '-' . $community['id']);
            echo '<url><loc>' . $community_url . '</loc><changefreq>daily</changefreq><priority>0.8</priority><lastmod>' . date('c') . '</lastmod></url>' . "\n";
        }
    }

    echo '</urlset>';

    $sitemap_content = ob_get_clean();

    // Cache for 5 minutes for faster Google indexing
    set_transient($cache_key, $sitemap_content, 5 * MINUTE_IN_SECONDS);

    // Remove generation lock
    delete_transient('tgk_sitemap_generating');

    echo $sitemap_content;
}

// Enhanced robots meta
function tgk_robots_txt($robots)
{
    if (is_admin() || is_login()) {
        $robots['noindex'] = true;
        $robots['nofollow'] = true;
    }
    return $robots;
}

// Theme version constant
define('TGK_THEME_VERSION', '1.0.0.0');

// Enqueue scripts and styles
function tgk_events_scripts()
{
    $version = TGK_THEME_VERSION;

    // Main stylesheet
    wp_enqueue_style('tgk-events-style', get_stylesheet_uri(), array(), $version);

    // Header and Footer styles
    wp_enqueue_style('tgk-header', get_template_directory_uri() . '/assets/header.css', array('tgk-events-style'), $version);
    wp_enqueue_style('tgk-footer', get_template_directory_uri() . '/assets/footer.css', array('tgk-events-style'), $version);
    wp_enqueue_style('tgk-hero', get_template_directory_uri() . '/assets/herosection.css', array('tgk-events-style'), $version);
    wp_enqueue_style('tgk-about', get_template_directory_uri() . '/assets/aboutsection.css', array('tgk-events-style'), $version);
    wp_enqueue_style('tgk-events', get_template_directory_uri() . '/assets/eventsection.css', array('tgk-events-style'), $version);
    wp_enqueue_style('tgk-community', get_template_directory_uri() . '/assets/communitysection.css', array('tgk-events-style'), $version);
    wp_enqueue_style('tgk-faq', get_template_directory_uri() . '/assets/faqsection.css', array('tgk-events-style'), $version);
    wp_enqueue_style('tgk-rating', get_template_directory_uri() . '/assets/rating.css', array('tgk-events-style'), $version);

    // Font Awesome
    wp_enqueue_style('font-awesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css', array(), '6.0.0');

    // Admin real-time updates
    if (is_admin() || get_query_var('portal') || (isset($_GET['portal']) && $_GET['portal'] == '1')) {
        wp_add_inline_script('jquery', '
            function updateAllSections() {
                var btn = jQuery(".refresh-btn");
                btn.html("<i class=\"fas fa-spinner fa-spin\"></i>").prop("disabled", true);
                
                jQuery.post(ajaxurl, {
                    action: "get_admin_realtime_data"
                }, function(response) {
                    if (response.success) {
                        var data = response.data;
                        jQuery("#total-events").text(data.total_events);
                        jQuery("#published-events").text(data.published_count);
                        jQuery("#pending-events").text(data.pending_count);
                        jQuery("#subscriber-count").text(data.subscriber_count);
                        jQuery(".stats-cards .card .value").eq(0).text(data.subscriber_count);
                        jQuery(".stats-cards .card .value").eq(1).text(data.active_subscribers);
                        jQuery(".stats-cards .card .value").eq(4).text(data.category_count);
                        jQuery(".event-stats .stat-number").eq(0).text(data.total_events);
                        jQuery(".event-stats .stat-number").eq(1).text(data.published_count);
                        jQuery(".event-stats .stat-number").eq(2).text(data.pending_count);
                        jQuery(".community-stats .value").text(data.community_count);
                        jQuery(".error-stats .count").text(data.error_count);
                    }
                    btn.html("<i class=\"fas fa-sync-alt\"></i>").prop("disabled", false);
                });
            }
            
            jQuery(document).ready(function($) {
                setInterval(updateAllSections, 10000);
                $(document).on("click", ".action-btn, .approve-btn, .reject-btn", function() {
                    setTimeout(updateAllSections, 500);
                });
            });
        ');
    }

    // Main JavaScript
    wp_enqueue_script('tgk-events-main', get_template_directory_uri() . '/assets/main.js', array('jquery'), $version, true);
    wp_enqueue_script('tgk-typewriter', get_template_directory_uri() . '/assets/typewriter.js', array(), $version, true);
    wp_enqueue_script('tgk-faq', get_template_directory_uri() . '/assets/faq.js', array(), $version, true);

    // Real-time stats updater
    if (is_singular(['event', 'community']) || is_home() || is_page(['events', 'community'])) {
        wp_add_inline_script('jquery', '
            jQuery(document).ready(function($) {
                function updateStats() {
                    $(".event-card, .community-card, .stats-card").each(function() {
                        var postId = $(this).data("post-id") || $(this).find("[data-event-id]").data("event-id");
                        if (postId) {
                            $.post(tgk_ajax.url, {
                                action: "get_realtime_stats",
                                post_id: postId
                            }, function(response) {
                                if (response.success) {
                                    var stats = response.data;
                                    $(".stat-number").eq(0).text(stats.views);
                                    $(".stat-number").eq(1).text(stats.interested);
                                    $(".rating-value").text(stats.rating.toFixed(1));
                                    $(".rating-count").text("(" + stats.rating_count + ")");
                                }
                            });
                        }
                    });
                }
                
                // Update stats every 30 seconds
                setInterval(updateStats, 30000);
                
                // Update immediately after user interactions
                $(document).on("click", ".btn-primary, .share-btn, .rating-input .fa-star", function() {
                    setTimeout(updateStats, 1000);
                });
            });
        ');
    }

    // Mobile responsive fixes for single event pages only
    if (is_singular('event')) {
        wp_add_inline_style('tgk-events-style', '
            @media (max-width: 768px) {
                .single-event-page .container {
                    max-width: 100%;
                    padding: 80px 15px 40px 15px !important;
                    margin: 0 auto;
                }
                .single-event-page .event-layout {
                    display: block !important;
                    grid-template-columns: none !important;
                }
                .single-event-page .event-main,
                .single-event-page .event-sidebar {
                    width: 100% !important;
                    max-width: 100% !important;
                    margin: 0 auto;
                }
                .single-event-page .event-sidebar {
                    margin-top: 2rem;
                }
                .single-event-page img {
                    max-width: 100%;
                    height: auto;
                }
                .single-event-page .breadcrumb {
                    overflow-x: auto;
                    white-space: nowrap;
                }
            }
        ');
    }
}
add_action('wp_enqueue_scripts', 'tgk_events_scripts');

// AJAX localization for production
function tgk_localize_ajax()
{
    if (!is_admin()) {
        wp_localize_script('jquery', 'tgk_ajax', [
            'url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('tgk_ajax_nonce')
        ]);
    }
}
add_action('wp_enqueue_scripts', 'tgk_localize_ajax');

// Optimized real-time stats with caching
function tgk_get_realtime_stats()
{
    $post_id = intval($_POST['post_id'] ?? 0);
    if (!$post_id) {
        wp_send_json_error('Invalid post ID');
        return;
    }

    // Use cache to reduce database queries
    $cache_key = 'stats_' . $post_id;
    $cached_stats = get_transient($cache_key);

    if ($cached_stats !== false) {
        wp_send_json_success($cached_stats);
        return;
    }

    // Batch all stat queries for efficiency
    $stats = tgk_get_batch_stats($post_id);

    // Cache for 5 minutes
    set_transient($cache_key, $stats, 5 * MINUTE_IN_SECONDS);

    wp_send_json_success($stats);
}

// Optimized batch stats collection
function tgk_get_batch_stats($post_id)
{
    static $batch_cache = [];

    if (isset($batch_cache[$post_id])) {
        return $batch_cache[$post_id];
    }

    $stats = [
        'views' => get_post_meta($post_id, 'view_count', true) ?: 0,
        'interested' => get_post_meta($post_id, 'interested_count', true) ?: 0,
        'rating' => (float) get_post_meta($post_id, 'event_rating', true) ?: 0.0,
        'rating_count' => get_post_meta($post_id, 'rating_count', true) ?: 0
    ];

    $batch_cache[$post_id] = $stats;
    return $stats;
}
add_action('wp_ajax_get_realtime_stats', 'tgk_get_realtime_stats');
add_action('wp_ajax_nopriv_get_realtime_stats', 'tgk_get_realtime_stats');

// Real-time admin dashboard data
function tgk_get_admin_realtime_data()
{
    if (!current_user_can('edit_posts')) {
        wp_send_json_error('Insufficient permissions');
        return;
    }

    $counts = wp_count_posts('event');
    $subscribers = get_option('tgk_subscribers', []);
    $communities = get_option('tgk_communities', []);
    $categories = get_option('tgk_categories', []);
    $error_logs = get_option('tgk_error_logs', []);

    $data = [
        'total_events' => $counts->publish + $counts->pending + $counts->draft,
        'published_count' => $counts->publish,
        'pending_count' => $counts->pending,
        'draft_count' => $counts->draft,
        'subscriber_count' => count($subscribers),
        'active_subscribers' => count(array_filter($subscribers, function ($s) {
            return $s['status'] === 'active'; })),
        'community_count' => count($communities),
        'category_count' => count($categories),
        'error_count' => count($error_logs),
        'timestamp' => current_time('mysql')
    ];

    wp_send_json_success($data);
}
add_action('wp_ajax_get_admin_realtime_data', 'tgk_get_admin_realtime_data');

// Optimized top rated events with efficient queries and caching
function tgk_get_top_rated_events($limit = 3)
{
    $cache_key = 'top_rated_events_' . $limit;
    $cached_events = get_transient($cache_key);

    if ($cached_events !== false) {
        return $cached_events;
    }

    global $wpdb;

    // Use optimized SQL query with JOIN for better performance
    $results = $wpdb->get_results($wpdb->prepare("
        SELECT p.ID, p.post_title, p.post_content, p.post_date,
               COALESCE(rating.meta_value, 0) as rating,
               COALESCE(date_meta.meta_value, '') as event_date
        FROM {$wpdb->posts} p
        LEFT JOIN {$wpdb->postmeta} rating ON p.ID = rating.post_id AND rating.meta_key = 'event_rating'
        LEFT JOIN {$wpdb->postmeta} date_meta ON p.ID = date_meta.post_id AND date_meta.meta_key = 'event_date'
        WHERE p.post_type = 'event' 
        AND p.post_status = 'publish'
        AND (date_meta.meta_value IS NULL OR date_meta.meta_value >= %s)
        ORDER BY CAST(rating.meta_value AS DECIMAL(3,2)) DESC, p.post_date DESC
        LIMIT %d
    ", current_time('mysql'), $limit));

    $events = [];
    foreach ($results as $result) {
        $events[] = [
            'event' => get_post($result->ID),
            'rating' => (float) $result->rating
        ];
    }

    // Cache for 30 minutes
    set_transient($cache_key, $events, 30 * MINUTE_IN_SECONDS);

    return $events;
}

// Initialize database options
function tgk_init_database_options()
{
    $options = [
        'tgk_interest_log' => [],
        'tgk_community_interests' => [],
        'tgk_rating_logs' => [],
        'tgk_communities' => [],
        'tgk_categories' => [],
        'tgk_subscribers' => [],
        'tgk_api_logs' => [],
        'tgk_error_logs' => [],
        'tgk_email_logs' => [],
        'tgk_email_clicks' => [],
        'tgk_track_api_logs' => [],
        'tgk_unsubscribes' => [],
        'tgk_community_views' => [],
        'tgk_page_views' => [],
        'tgk_unique_visitors' => [],
        'tgk_bounce_rate' => [],
        'tgk_traffic_sources' => [],
        'tgk_campaign_checkpoints' => [],
        'tgk_newsletter_subscribers' => [],
        'tgk_events_per_page' => 12,
        'tgk_auto_approve_events' => false,
        'tgk_notify_new_events' => true,
        'tgk_notify_event_approved' => true,
        'tgk_weekly_digest' => false,
        'tgk_max_image_size' => 5,
        'tgk_enable_analytics' => true,
        'tgk_enable_social_sharing' => true,
        'tgk_cache_duration' => 24,
        'tgk_maintenance_mode' => false,
        'tgk_debug_mode' => false,
        'tgk_search_logs' => [],
        'tgk_search_cache' => [],
        'tgk_search_settings' => [
            'enabled' => true,
            'cache_duration' => 300
        ]
    ];

    foreach ($options as $option_name => $default_value) {
        if (get_option($option_name) === false) {
            add_option($option_name, $default_value);
        }
    }
}

// SEO hooks - header.php handles most meta tags
add_filter('document_title_parts', 'tgk_custom_title');
add_filter('wp_robots', 'tgk_robots_txt');

// Initialize virtual robots
add_action('init', 'tgk_virtual_robots_txt');

// Add all rewrite rules
function tgk_add_rewrite_rules()
{
    add_rewrite_rule('^portal/?$', 'index.php?portal=1', 'top');
    add_rewrite_rule('^events/?$', 'index.php?events=1', 'top');
    add_rewrite_rule('^events/([^/]+)/([^/]+)/?$', 'index.php?tracking_code=$matches[1]&event_slug=$matches[2]', 'top');
    add_rewrite_rule('^submit/?$', 'index.php?submit=1', 'top');
    add_rewrite_rule('^track/?$', 'index.php?track=1', 'top');
    add_rewrite_rule('^manage/?$', 'index.php?manage=1', 'top');
}
add_action('init', 'tgk_add_rewrite_rules');



// Prevent slug conflicts and enforce templates
function tgk_prevent_slug_conflicts()
{
    // Only run once per day to avoid performance issues
    if (get_transient('tgk_slug_conflicts_checked')) {
        return;
    }

    $reserved_slugs = ['community', 'events', 'submit', 'track', 'portal', 'donate'];

    // Get all pages at once to reduce queries
    $pages = get_posts([
        'post_type' => 'page',
        'post_name__in' => $reserved_slugs,
        'post_status' => 'publish',
        'numberposts' => -1,
        'fields' => 'ids'
    ]);

    $existing_slugs = [];
    foreach ($pages as $page_id) {
        $slug = get_post_field('post_name', $page_id);
        $existing_slugs[$slug] = $page_id;
    }

    foreach ($reserved_slugs as $slug) {
        if (isset($existing_slugs[$slug])) {
            // Page exists, check template
            $current_template = get_page_template_slug($existing_slugs[$slug]);
            $required_template = $slug === 'events' ? 'pages/eventpage.php' : "page-{$slug}.php";

            if ($current_template !== $required_template) {
                update_post_meta($existing_slugs[$slug], '_wp_page_template', $required_template);
            }
        }
    }

    // Cache for 24 hours
    set_transient('tgk_slug_conflicts_checked', true, DAY_IN_SECONDS);
}
add_action('wp_loaded', 'tgk_prevent_slug_conflicts');

// Hook into page save to enforce templates
function tgk_enforce_page_templates($post_id)
{
    if (get_post_type($post_id) !== 'page')
        return;

    $post = get_post($post_id);
    $reserved_slugs = ['community', 'events', 'submit', 'track', 'portal'];

    if (in_array($post->post_name, $reserved_slugs)) {
        update_post_meta($post_id, '_wp_page_template', "page-{$post->post_name}.php");
    }
}
add_action('save_post', 'tgk_enforce_page_templates');

// Consolidated rewrite rules
function tgk_add_all_rewrite_rules()
{
    // Community rules
    add_rewrite_rule('^community/?$', 'index.php?community=1', 'top');
    add_rewrite_rule('^community/([^/]+)-([a-zA-Z0-9]+)/?$', 'index.php?community_single=$matches[2]', 'top');

    // Legal pages
    add_rewrite_rule('^privacy/?$', 'index.php?privacy=1', 'top');
    add_rewrite_rule('^terms/?$', 'index.php?terms=1', 'top');
    add_rewrite_rule('^unsubscribe/?$', 'index.php?unsubscribe=1', 'top');
}
add_action('init', 'tgk_add_all_rewrite_rules');

// Force flush rewrite rules and fix existing event slugs
function tgk_force_flush_rules()
{
    if (!get_option('tgk_rules_flushed_v8')) {
        flush_rewrite_rules(true);
        update_option('tgk_rules_flushed_v8', true);
    }
}
add_action('wp_loaded', 'tgk_force_flush_rules');

// Force flush on theme activation
function tgk_flush_on_activation()
{
    delete_option('tgk_rules_flushed_v6');
    flush_rewrite_rules(true);
}
add_action('after_switch_theme', 'tgk_flush_on_activation');

// Add query vars
function tgk_add_query_vars($vars)
{
    $vars[] = 'portal';
    $vars[] = 'events';
    $vars[] = 'submit';
    $vars[] = 'track';
    $vars[] = 'manage';
    $vars[] = 'community';
    $vars[] = 'community_single';
    $vars[] = 'privacy';
    $vars[] = 'terms';
    $vars[] = 'unsubscribe';
    $vars[] = 'sitemap';
    $vars[] = 'robots';
    $vars[] = 'tracking_code';
    $vars[] = 'event_slug';

    return $vars;
}
add_filter('query_vars', 'tgk_add_query_vars');

// Handle event URL redirects
function tgk_handle_event_redirect()
{
    $tracking_code = get_query_var('tracking_code');
    if ($tracking_code) {
        $events = get_posts([
            'post_type' => 'event',
            'meta_query' => [
                [
                    'key' => 'tracking_code',
                    'value' => $tracking_code,
                    'compare' => '='
                ]
            ],
            'posts_per_page' => 1,
            'post_status' => 'any'
        ]);

        if (!empty($events)) {
            $event = $events[0];
            global $post, $wp_query;

            // Create new query with proper args
            $wp_query = new WP_Query([
                'p' => $event->ID,
                'post_type' => 'event',
                'fields' => '',
                'update_post_term_cache' => true,
                'update_post_meta_cache' => true
            ]);

            $post = $event;
            setup_postdata($post);
        }
    }
}
add_action('wp', 'tgk_handle_event_redirect', 1);

// Template include
function tgk_template_include($template)
{
    // Handle custom query vars
    if (get_query_var('community')) {
        return get_template_directory() . '/page-community.php';
    }
    if (get_query_var('community_single')) {
        return get_template_directory() . '/single-community.php';
    }
    if (get_query_var('portal')) {
        return get_template_directory() . '/pages/admin-portal.php';
    }
    if (get_query_var('events')) {
        return get_template_directory() . '/pages/eventpage.php';
    }
    if (get_query_var('submit')) {
        return get_template_directory() . '/page-submit.php';
    }
    if (get_query_var('track')) {
        return get_template_directory() . '/page-track.php';
    }
    if (get_query_var('manage')) {
        return get_template_directory() . '/page-manage.php';
    }
    if (get_query_var('privacy')) {
        return get_template_directory() . '/page-privacy.php';
    }
    if (get_query_var('terms')) {
        return get_template_directory() . '/page-terms.php';
    }
    if (get_query_var('unsubscribe')) {
        return get_template_directory() . '/pages/unsubscribe.php';
    }


    // Handle WordPress pages with reserved slugs
    if (is_page()) {
        $page_slug = get_post_field('post_name', get_queried_object_id());
        $reserved_templates = [
            'community' => 'page-community.php',
            'events' => 'pages/eventpage.php',
            'submit' => 'page-submit.php',
            'track' => 'page-track.php',
            'portal' => 'pages/admin-portal.php'
        ];

        if (isset($reserved_templates[$page_slug])) {
            return get_template_directory() . '/' . $reserved_templates[$page_slug];
        }
    }

    return $template;
}
add_filter('template_include', 'tgk_template_include');

// Helper function
function tgk_get_url($path)
{
    return home_url($path);
}

// Legacy helper functions for backward compatibility
function tgk_get_submit_url()
{
    return tgk_get_url('/submit/');
}
function tgk_get_events_url()
{
    return tgk_get_url('/events/');
}
function tgk_get_admin_url()
{
    return tgk_get_url('/admin-portal/');
}
function tgk_get_community_url()
{
    return tgk_get_url('/community/');
}

// Custom post types
function tgk_register_post_types()
{
    register_post_type('event', array(
        'labels' => array(
            'name' => 'Events',
            'singular_name' => 'Event',
        ),
        'public' => true,
        'has_archive' => true,
        'supports' => array('title', 'editor', 'thumbnail', 'excerpt'),
        'menu_icon' => 'dashicons-calendar-alt',
        'rewrite' => array('slug' => 'event'),
    ));

    register_post_type('community', array(
        'labels' => array(
            'name' => 'Communities',
            'singular_name' => 'Community',
        ),
        'public' => true,
        'has_archive' => true,
        'supports' => array('title', 'editor', 'thumbnail', 'excerpt'),
        'menu_icon' => 'dashicons-groups',
        'rewrite' => array('slug' => 'community'),
    ));
}
add_action('init', 'tgk_register_post_types');

// Add custom meta box for event date
function tgk_add_event_meta_boxes() {
    add_meta_box(
        'event_date_meta',
        'Event Date & Time',
        'tgk_event_date_meta_box',
        'event',
        'side',
        'high'
    );
}
add_action('add_meta_boxes', 'tgk_add_event_meta_boxes');

// Meta box callback
function tgk_event_date_meta_box($post) {
    wp_nonce_field('tgk_event_date_nonce', 'tgk_event_date_nonce_field');
    $event_date = get_post_meta($post->ID, 'event_date', true);
    $formatted_date = '';
    if ($event_date) {
        $timestamp = strtotime($event_date);
        if ($timestamp !== false) {
            $formatted_date = date('Y-m-d\TH:i', $timestamp);
        }
    }
    
    echo '<label for="event_date">Date & Time:</label>';
    echo '<input type="datetime-local" id="event_date" name="event_date" value="' . esc_attr($formatted_date) . '" style="width: 100%;" />';
}

// Save meta box data
function tgk_save_event_date_meta($post_id) {
    if (!isset($_POST['tgk_event_date_nonce_field']) || !wp_verify_nonce($_POST['tgk_event_date_nonce_field'], 'tgk_event_date_nonce')) {
        return;
    }
    
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }
    
    if (isset($_POST['event_date'])) {
        $normalized_date = tgk_normalize_event_date($_POST['event_date']);
        update_post_meta($post_id, 'event_date', $normalized_date);
    }
}
add_action('save_post', 'tgk_save_event_date_meta');

// Date normalization function - ensures consistent date format without timezone conversion
function tgk_normalize_event_date($date_input) {
    if (empty($date_input)) {
        return '';
    }
    
    // Handle datetime-local input format (Y-m-d\TH:i)
    if (strpos($date_input, 'T') !== false) {
        $date_input = str_replace('T', ' ', $date_input);
    }
    
    $timestamp = strtotime($date_input);
    if ($timestamp === false) {
        return '';
    }
    
    // Always use date() instead of wp_date() to avoid timezone conversion issues
    return date('Y-m-d H:i:s', $timestamp);
}

// One-time fix for existing event dates
function tgk_fix_existing_event_dates() {
    if (get_option('tgk_dates_normalized')) {
        return;
    }
    
    global $wpdb;
    $results = $wpdb->get_results(
        "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = 'event_date' AND meta_value != ''"
    );
    
    foreach ($results as $row) {
        $normalized = tgk_normalize_event_date($row->meta_value);
        if ($normalized && $normalized !== $row->meta_value) {
            update_post_meta($row->post_id, 'event_date', $normalized);
        }
    }
    
    update_option('tgk_dates_normalized', true);
}
add_action('init', 'tgk_fix_existing_event_dates');

// Fix empty slugs for events
function tgk_fix_empty_event_slugs() {
    if (get_option('tgk_slugs_fixed')) {
        return;
    }
    
    global $wpdb;
    $events = $wpdb->get_results(
        "SELECT ID, post_title FROM {$wpdb->posts} WHERE post_type = 'event' AND (post_name = '' OR post_name IS NULL)"
    );
    
    foreach ($events as $event) {
        $slug = sanitize_title($event->post_title);
        if (empty($slug)) {
            $slug = 'event-' . $event->ID;
        }
        
        // Ensure unique slug
        $original_slug = $slug;
        $counter = 1;
        while ($wpdb->get_var($wpdb->prepare(
            "SELECT ID FROM {$wpdb->posts} WHERE post_name = %s AND ID != %d",
            $slug, $event->ID
        ))) {
            $slug = $original_slug . '-' . $counter;
            $counter++;
        }
        
        wp_update_post([
            'ID' => $event->ID,
            'post_name' => $slug
        ]);
    }
    
    update_option('tgk_slugs_fixed', true);
}
add_action('init', 'tgk_fix_empty_event_slugs');

// Auto-generate tracking code and flush rules for new events
function tgk_generate_event_tracking_code($post_id)
{
    if (get_post_type($post_id) !== 'event')
        return;

    $tracking_code = get_post_meta($post_id, 'tracking_code', true);
    if (empty($tracking_code)) {
        $tracking_code = 'EVT-' . strtoupper(bin2hex(random_bytes(3)));
        update_post_meta($post_id, 'tracking_code', $tracking_code);

        // Flush rewrite rules when new event is created
        flush_rewrite_rules();
    }
}
add_action('save_post', 'tgk_generate_event_tracking_code');
add_action('wp_insert_post', 'tgk_generate_event_tracking_code');

// Force immediate Google indexing for new events
function tgk_request_google_indexing($post_id) {
    if (get_post_type($post_id) !== 'event' || get_post_status($post_id) !== 'publish') {
        return;
    }
    
    $tracking_code = get_post_meta($post_id, 'tracking_code', true);
    $event_slug = get_post_field('post_name', $post_id);
    
    if ($tracking_code && $event_slug) {
        $event_url = home_url('/events/' . $tracking_code . '/' . $event_slug . '/');
    } else {
        $event_url = get_permalink($post_id);
    }
    
    // Request immediate indexing via Google's IndexNow API
    wp_remote_post('https://api.indexnow.org/indexnow', [
        'body' => json_encode([
            'host' => parse_url(home_url(), PHP_URL_HOST),
            'key' => hash('sha256', home_url()),
            'urlList' => [$event_url]
        ]),
        'headers' => ['Content-Type' => 'application/json']
    ]);
}
add_action('publish_event', 'tgk_request_google_indexing');
add_action('save_post', 'tgk_request_google_indexing');





// Function to manually flush rewrite rules if needed
function tgk_flush_rewrite_rules_if_needed()
{
    $last_flush = get_option('tgk_rewrite_rules_flushed', 0);
    $current_time = time();

    // Flush if it's been more than 24 hours or if option doesn't exist
    if (($current_time - $last_flush) > 86400 || !$last_flush) {
        flush_rewrite_rules();
        update_option('tgk_rewrite_rules_flushed', $current_time);
    }
}

// Add admin action to manually flush rewrite rules
function tgk_add_flush_rewrite_admin_action()
{
    if (isset($_GET['tgk_flush_rewrite']) && current_user_can('manage_options')) {
        flush_rewrite_rules();
        update_option('tgk_rewrite_rules_flushed', time());
        wp_safe_redirect(admin_url('admin.php?page=tgk-settings&flushed=1'));
        exit;
    }
}
add_action('admin_init', 'tgk_add_flush_rewrite_admin_action');

// Load AJAX handlers globally
function tgk_load_ajax_handlers()
{
    $theme_dir = get_template_directory();
    $allowed_files = [
        '/api/EventManagementApi.php',
        '/api/CategoryApi.php',
        '/api/CommunityApi.php',
        '/api/SubscriberApi.php',
        '/api/AnalyticsApi.php',
        '/api/ErrorLogApi.php',
        '/api/SettingsApi.php',
        '/api/DashboardApi.php',
        '/api/ChartApi.php',
        '/classes/ErrorLogger.php',
        '/classes/ApiMonitor.php',
        '/classes/CategoryManager.php',
        '/classes/RatingTracker.php',
        '/api/MonitoringApi.php',
        '/api/EventDetailsApi.php',
        '/api/EventSubmissionApi.php',
        '/api/EventTrackingApi.php',
        '/api/RatingApi.php',
        '/api/ViewRecorder.php',
        '/classes/InterestTracker.php',
        '/classes/SubscriptionManager.php',
        '/classes/EmailManager.php',
        '/classes/UnsubscribeManager.php',
        '/api/SearchApi.php',
        '/classes/EmailTemplates.php',
        '/api/EmailCampaignApi.php',
        '/api/EmailTrackingApi.php',
        '/classes/KenyanCounties.php',
        '/includes/event-url-rewrite.php'
    ];

    foreach ($allowed_files as $file) {
        $file_path = $theme_dir . $file;
        if (file_exists($file_path) && is_readable($file_path)) {
            include $file_path;
        }
    }
}
add_action('init', 'tgk_load_ajax_handlers');

// Community interest handler
function handle_community_interest()
{
    // Verify nonce for security
    if (!wp_verify_nonce($_POST['nonce'] ?? '', 'community_interest_nonce')) {
        wp_send_json_error('Security check failed');
        return;
    }

    $community_id = sanitize_text_field($_POST['community_id'] ?? '');

    if (!$community_id) {
        wp_send_json_error('Invalid community ID');
        return;
    }

    $user_ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $interest_key = "community_interest_{$community_id}_{$user_ip}";

    if (get_transient($interest_key)) {
        wp_send_json_error('Already registered interest');
        return;
    }

    $community_interests = get_option('tgk_community_interests', array());
    $current_count = isset($community_interests[$community_id]) ? (int) $community_interests[$community_id] : 0;
    $community_interests[$community_id] = $current_count + 1;
    update_option('tgk_community_interests', $community_interests);

    set_transient($interest_key, 1, DAY_IN_SECONDS);

    wp_send_json_success([
        'count' => $community_interests[$community_id],
        'message' => 'Interest registered successfully'
    ]);
}
add_action('wp_ajax_register_community_interest', 'handle_community_interest');
add_action('wp_ajax_nopriv_register_community_interest', 'handle_community_interest');

// Maintenance mode functionality
function tgk_maintenance_mode()
{
    if (get_option('tgk_maintenance_mode', false) && !current_user_can('manage_options')) {
        get_header();
        echo '<div style="text-align: center; padding: 100px 20px; min-height: 60vh;">';
        echo '<h1 style="font-size: 3rem; margin-bottom: 20px; color: #232F3E;">🔧 Under Maintenance</h1>';
        echo '<p style="font-size: 1.2rem; color: #666; margin-bottom: 30px;">We are currently performing scheduled maintenance. Please check back soon!</p>';
        echo '<a href="' . home_url() . '" class="btn" style="background: #ff9900; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px;">← Back to Home</a>';
        echo '</div>';
        get_footer();
        http_response_code(503);
        wp_die();
    }
}
add_action('wp_loaded', 'tgk_maintenance_mode');

// Schedule cleanup job for inactive subscribers
if (!wp_next_scheduled('tgk_cleanup_subscribers')) {
    wp_schedule_event(time(), 'daily', 'tgk_cleanup_subscribers');
}

add_action('tgk_cleanup_subscribers', 'tgk_cleanup_inactive_subscribers');

function tgk_cleanup_inactive_subscribers()
{
    $subscribers = get_option('tgk_subscribers', []);
    $updated = false;

    foreach ($subscribers as $index => $subscriber) {
        if ($subscriber['status'] === 'inactive' && isset($subscriber['unsubscribed_date'])) {
            $unsubscribed_date = strtotime($subscriber['unsubscribed_date']);

            // Skip if date is invalid
            if ($unsubscribed_date === false) {
                continue;
            }

            $thirty_days_ago = strtotime('-30 days');

            if ($unsubscribed_date <= $thirty_days_ago) {
                unset($subscribers[$index]);
                $updated = true;
            }
        }
    }

    if ($updated) {
        update_option('tgk_subscribers', array_values($subscribers));
    }
}

