<!DOCTYPE html>
<html <?php language_attributes(); ?>>

<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">   
    <meta name="format-detection" content="telephone=no">

    <!-- Preconnect for performance -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com">
    <link rel="dns-prefetch" href="//fonts.googleapis.com">
    <link rel="dns-prefetch" href="//cdnjs.cloudflare.com">

    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 36 36'%3E%3Ccircle cx='18' cy='18' r='18' fill='%23ff9900'/%3E%3Cpath d='M12 10h12v2H12v-2zm0 4h12v2H12v-2zm0 4h8v2h-8v-2zm0 4h10v2H12v-2zm0 4h6v2h-6v-2z' fill='white'/%3E%3Ccircle cx='26' cy='12' r='3' fill='white'/%3E%3C/svg%3E">
    <link rel="apple-touch-icon" sizes="180x180" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 36 36'%3E%3Ccircle cx='18' cy='18' r='18' fill='%23ff9900'/%3E%3Cpath d='M12 10h12v2H12v-2zm0 4h12v2H12v-2zm0 4h8v2h-8v-2zm0 4h10v2H12v-2zm0 4h6v2h-6v-2z' fill='white'/%3E%3Ccircle cx='26' cy='12' r='3' fill='white'/%3E%3C/svg%3E">
    
    <!-- SEO Meta Tags -->
    <?php
    // Initialize page title and description
    $page_title = '';
    $page_description = '';
    
    // Enhanced meta descriptions
    if (is_front_page()) {
        $page_description = 'Discover amazing tech events in Kenya. Join our community of developers, designers, and tech enthusiasts. Find meetups, conferences, and workshops near you.';
        $page_title = get_bloginfo('name');
    } elseif (is_singular('event')) {
        // Handle custom event URLs with tracking codes
        $tracking_code = get_query_var('tracking_code');
        $current_event_id = null;
        
        // Fallback: Parse URL directly if query var is empty
        if (empty($tracking_code)) {
            $request_uri = sanitize_text_field($_SERVER['REQUEST_URI'] ?? '');
            if (preg_match('/\/events\/([A-Z0-9-]+)\//i', $request_uri, $matches)) {
                $tracking_code = sanitize_text_field($matches[1]);
            }
        }
        
        if ($tracking_code) {
            global $wpdb;
            $event_id = $wpdb->get_var($wpdb->prepare(
                "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = 'tracking_code' AND meta_value = %s LIMIT 1",
                $tracking_code
            ));
            $current_event_id = $event_id ? (int)$event_id : get_the_ID();
        } else {
            $current_event_id = get_queried_object_id() ?: get_the_ID();
        }
        

        

        $event_date = get_post_meta($current_event_id, 'event_date', true);
        $event_location = get_post_meta($current_event_id, 'event_location', true);
        $event_county = get_post_meta($current_event_id, 'event_county', true);
        $event_content = get_post_field('post_content', $current_event_id);
        
        // Clean and get actual event content
        $clean_content = strip_tags($event_content);
        $clean_content = trim($clean_content);
        
        $event_title = get_the_title($current_event_id);
        $page_title = $event_title . ' - Tech Event in Kenya';
        
        // Generate description from event content
        if (!empty($clean_content) && $clean_content !== 'Welcome to WordPress. This is your first post. Edit or delete it, then start writing!') {
            $page_description = wp_trim_words($clean_content, 25);
        } else {
            $page_description = $event_title . ' - Tech Event in Kenya';
            if ($event_date) $page_description .= ' on ' . date('F j, Y', strtotime($event_date));
            if ($event_county) $page_description .= ' in ' . $event_county;
            elseif ($event_location) $page_description .= ' in ' . $event_location;
            $page_description .= ". Join Kenya's premier tech community for this exciting event.";
        }
    } elseif (get_query_var('community_single')) {
        $community_id = get_query_var('community_single');
        $communities = get_option('tgk_communities', []);
        foreach ($communities as $community) {
            if ($community['id'] == $community_id) {
                $community_name = $community['community_name'] ?? $community['name'] ?? 'Tech Community';
                $page_title = $community_name . ' - Tech Community in Kenya';
                $page_description = 'Join ' . $community_name . ' - A vibrant tech community in Kenya. Connect with like-minded developers and tech enthusiasts.';
                break;
            }
        }
    } elseif (is_page('events')) {
        $page_title = 'Tech Events in Kenya - Upcoming Conferences & Meetups';
        $page_description = 'Browse upcoming tech events in Kenya. Find conferences, meetups, workshops, and networking opportunities for developers and tech professionals.';
    } elseif (is_page('community')) {
        $page_title = 'Tech Communities in Kenya - Join Developer Groups';
        $page_description = 'Discover tech communities in Kenya. Join developer groups, programming communities, and connect with fellow tech enthusiasts across the country.';
    } elseif (is_page('submit')) {
        $page_title = 'Submit Your Tech Event - TGK Events';
        $page_description = 'Submit your tech event to reach thousands of developers and tech enthusiasts in Kenya. Share your meetup, conference, or workshop with our community.';
    } elseif (is_404()) {
        $page_title = 'Page Not Found - TGK Events';
        $page_description = 'Page not found. Explore our tech events, communities, and opportunities for developers in Kenya.';
    } elseif (is_singular('post')) {
        $page_title = get_the_title() . ' - TGK Events';
        $post_excerpt = get_the_excerpt();
        $page_description = $post_excerpt 
            ? $post_excerpt 
            : wp_trim_words(strip_tags(get_the_content()), 25);
    } else {
        $page_title = wp_get_document_title();
        $page_description = get_bloginfo('description');
    }
    
    if (is_front_page()) {
        $page_url = home_url();
    } elseif (is_singular('event') && isset($current_event_id)) {
        $tracking_code = get_post_meta($current_event_id, 'tracking_code', true);
        $event_slug = get_post_field('post_name', $current_event_id);
        if ($tracking_code && $event_slug) {
            $page_url = home_url('/events/' . $tracking_code . '/' . $event_slug . '/');
        } else {
            $page_url = get_permalink($current_event_id);
        }
    } else {
        $page_url = get_permalink();
    }
    $page_image = (is_singular('event') && isset($current_event_id) && has_post_thumbnail($current_event_id)) ? get_the_post_thumbnail_url($current_event_id, 'large') : (has_post_thumbnail() ? get_the_post_thumbnail_url(null, 'large') : get_template_directory_uri() . '/assets/images/default-og-image.jpg');
    ?>

    <link rel="canonical" href="<?php echo esc_url($page_url); ?>">
    <title><?php echo esc_html($page_title); ?></title>
    <meta name="description" content="<?php echo esc_attr($page_description); ?>">
    <?php 
    $keywords = 'Kenya tech events, technology meetups, developer community, tech conferences, programming workshops';
    if (is_singular('event') && isset($current_event_id)) {
        $event_category = get_post_meta($current_event_id, 'event_category', true);
        $keywords = $event_category ? $event_category . ', ' . $keywords : $keywords;
    } elseif (is_page('community')) {
        $keywords = 'tech communities Kenya, developer groups, programming communities, ' . $keywords;
    }
    ?>
    <meta name="keywords" content="<?php echo esc_attr($keywords); ?>">
    <meta name="author" content="TGK Events">
    <meta name="robots" content="index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1">
    
    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="<?php echo is_singular('event') ? 'event' : (is_single() ? 'article' : 'website'); ?>">
    <meta property="og:url" content="<?php echo esc_url($page_url); ?>">
    <meta property="og:title" content="<?php echo esc_attr($page_title); ?>">
    <meta property="og:description" content="<?php echo esc_attr($page_description); ?>">
    <meta property="og:image" content="<?php echo esc_url($page_image); ?>">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="<?php echo esc_attr($page_title); ?>">
    <meta property="og:site_name" content="<?php bloginfo('name'); ?>">
    <meta property="og:locale" content="<?php echo get_locale(); ?>">

    <!-- Twitter -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:site" content="@test">
    <meta name="twitter:url" content="<?php echo esc_url($page_url); ?>">
    <meta name="twitter:title" content="<?php echo esc_attr($page_title); ?>">
    <meta name="twitter:description" content="<?php echo esc_attr($page_description); ?>">
    <meta name="twitter:image" content="<?php echo esc_url($page_image); ?>">
    <meta name="twitter:image:alt" content="<?php echo esc_attr($page_title); ?>">

    <!-- Structured Data -->
    <?php if (is_singular('event')) : 
        $struct_event_id = $current_event_id ?? get_the_ID();
        $event_date = get_post_meta($struct_event_id, 'event_date', true);
        $event_location = get_post_meta($struct_event_id, 'event_location', true);
        $event_mode = get_post_meta($struct_event_id, 'event_mode', true);
        $event_county = get_post_meta($struct_event_id, 'event_county', true);
        $event_link = get_post_meta($struct_event_id, 'event_link', true);
        $is_past = $event_date && strtotime($event_date) < time();
        
        // Prepare structured data
        $struct_tracking_code = get_post_meta($struct_event_id, 'tracking_code', true);
        $struct_event_slug = get_post_field('post_name', $struct_event_id);
        $event_url = ($struct_tracking_code && $struct_event_slug) 
            ? home_url('/events/' . $struct_tracking_code . '/' . $struct_event_slug . '/')
            : get_permalink($struct_event_id);
        
        $structured_data = [
            '@context' => 'https://schema.org',
            '@type' => 'Event',
            'name' => get_the_title($struct_event_id),
            'description' => wp_trim_words(strip_tags(get_post_field('post_content', $struct_event_id)), 30),
            'url' => $event_url,
            'image' => get_the_post_thumbnail_url($struct_event_id, 'large') ?: get_template_directory_uri() . '/assets/images/default-event-image.jpg',
            'startDate' => $event_date && strtotime($event_date) ? date('c', strtotime($event_date)) : date('c'),
            'endDate' => $event_date && strtotime($event_date) ? date('c', strtotime($event_date . ' +2 hours')) : date('c', strtotime('+2 hours')),
            'eventStatus' => 'https://schema.org/EventScheduled',
            'eventAttendanceMode' => $event_mode === 'online' ? 'https://schema.org/OnlineEventAttendanceMode' : 'https://schema.org/OfflineEventAttendanceMode',
            'performer' => [
                '@type' => 'Organization',
                'name' => 'TGK Events',
                'url' => home_url(),
                'logo' => get_template_directory_uri() . '/assets/images/logo.png'
            ],
            'organizer' => [
                '@type' => 'Organization',
                'name' => 'TGK Events',
                'url' => home_url(),
                'logo' => get_template_directory_uri() . '/assets/images/logo.png'
            ],
            'offers' => [
                '@type' => 'Offer',
                'price' => '0',
                'priceCurrency' => 'KES',
                'availability' => 'https://schema.org/InStock',
                'url' => $event_link ?: $event_url,
                'validFrom' => date('c')
            ],
            'keywords' => 'Kenya tech events, technology meetups, developer community, tech conferences, programming workshops'
        ];
        
        if ($event_mode === 'online') {
            $structured_data['location'] = [
                '@type' => 'VirtualLocation',
                'url' => $event_link ?: $event_url
            ];
        } else {
            $structured_data['location'] = [
                '@type' => 'Place',
                'name' => $event_county ?: ($event_location ?: 'Nairobi, Kenya'),
                'address' => [
                    '@type' => 'PostalAddress',
                    'addressLocality' => $event_county ?: 'Nairobi',
                    'addressCountry' => 'Kenya'
                ]
            ];
        }
    ?>
    <script type="application/ld+json">
    <?php echo wp_json_encode($structured_data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>
    </script>
    <?php else : 
        $org_data = [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => get_bloginfo('name'),
            'url' => home_url(),
            'logo' => get_template_directory_uri() . '/assets/images/logo.png',
            'description' => get_bloginfo('description'),
            'sameAs' => [
                'https://twitter.com/tech',
                'https://linkedin.com/company/tech'
            ],
            'contactPoint' => [
                '@type' => 'ContactPoint',
                'contactType' => 'customer service',
                'email' => 'support@example.com'
            ]
        ];
    ?>
    <script type="application/ld+json">
    <?php echo wp_json_encode($org_data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>
    </script>
    <?php endif; ?>

    <!-- Theme Color -->
    <meta name="theme-color" content="#232f3e">
    <meta name="msapplication-navbutton-color" content="#232f3e">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-capable" content="yes">

    <?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
    <a class="skip-link screen-reader-text" href="#main">Skip to content</a>

    <!-- Scroll Progress Bar -->
    <div class="scroll-progress-bar" aria-hidden="true"></div>

    <header class="site-header" id="site-header" role="banner">
        <div class="header-container">
            <!-- Logo Section -->
            <div class="header-logo">
                <?php if (is_home() || is_front_page()): ?>
                    <h1 class="logo-title">
                        <a href="<?php echo home_url(); ?>" aria-label="<?php bloginfo('name'); ?> - Go to homepage">
                            <svg class="logo-icon" width="36" height="36" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                <circle cx="18" cy="18" r="18" fill="url(#logoGradient)"/>
                                <path d="M12 10h12v2H12v-2zm0 4h12v2H12v-2zm0 4h8v2h-8v-2zm0 4h10v2H12v-2zm0 4h6v2h-6v-2z" fill="white"/>
                                <circle cx="26" cy="12" r="3" fill="white"/>
                                <defs>
                                    <linearGradient id="logoGradient" x1="0" y1="0" x2="36" y2="36" gradientUnits="userSpaceOnUse">
                                        <stop stop-color="#ff9900"/>
                                        <stop offset="1" stop-color="#e68900"/>
                                    </linearGradient>
                                </defs>
                            </svg>
                            <span class="logo-text">TGK Events</span>
                        </a>
                    </h1>
                <?php else: ?>
                    <div class="logo-title">
                        <a href="<?php echo home_url(); ?>" aria-label="<?php bloginfo('name'); ?> - Go to homepage">
                            <svg class="logo-icon" width="36" height="36" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                <circle cx="18" cy="18" r="18" fill="url(#logoGradient2)"/>
                                <path d="M12 10h12v2H12v-2zm0 4h12v2H12v-2zm0 4h8v2h-8v-2zm0 4h10v2H12v-2zm0 4h6v2h-6v-2z" fill="white"/>
                                <circle cx="26" cy="12" r="3" fill="white"/>
                                <defs>
                                    <linearGradient id="logoGradient2" x1="0" y1="0" x2="36" y2="36" gradientUnits="userSpaceOnUse">
                                        <stop stop-color="#ff9900"/>
                                        <stop offset="1" stop-color="#e68900"/>
                                    </linearGradient>
                                </defs>
                            </svg>
                            <span class="logo-text">TGK Events</span>
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Navigation Section -->
            <nav class="header-nav" role="navigation" aria-label="Main navigation">
                <!-- Mobile Menu Toggle -->
                <button class="mobile-menu-toggle"
                        aria-label="Toggle navigation menu"
                        aria-expanded="false"
                        aria-controls="primary-menu"
                        type="button">
                    <span class="hamburger-line"></span>
                    <span class="hamburger-line"></span>
                    <span class="hamburger-line"></span>
                    <span class="sr-only">Menu</span>
                </button>

                <!-- Navigation Menu -->
                <ul class="nav-menu" role="menubar">
                    <?php
                    // Get current page info for navigation highlighting
                    $current_url = $_SERVER['REQUEST_URI'];
                    $is_events = (is_post_type_archive('event') || is_singular('event') || strpos($current_url, '/events') !== false);
                    $is_community = (is_page('community') || strpos($current_url, '/community') !== false);
                    $is_submit = (is_page('submit') || strpos($current_url, '/submit') !== false);
                    $is_track = (is_page('track') || strpos($current_url, '/track') !== false);
                    $is_home = (is_front_page() || is_home()) && !$is_events && !$is_community && !$is_submit && !$is_track;
                    ?>
                    <li class="nav-item" role="none">
                        <a href="<?php echo home_url(); ?>"
                           class="nav-link <?php echo $is_home ? 'current' : ''; ?>"
                           role="menuitem"
                           aria-current="<?php echo $is_home ? 'page' : 'false'; ?>">
                            Home
                        </a>
                    </li>
                    <li class="nav-item" role="none">
                        <a href="<?php echo get_permalink(get_page_by_path('events')) ?: home_url('/events/'); ?>"
                           class="nav-link <?php echo $is_events ? 'current' : ''; ?>"
                           role="menuitem"
                           aria-current="<?php echo $is_events ? 'page' : 'false'; ?>">
                            Events
                        </a>
                    </li>
                    <li class="nav-item" role="none">
                        <a href="<?php echo get_permalink(get_page_by_path('community')) ?: home_url('/community/'); ?>"
                           class="nav-link <?php echo $is_community ? 'current' : ''; ?>"
                           role="menuitem"
                           aria-current="<?php echo $is_community ? 'page' : 'false'; ?>">
                            Community
                        </a>
                    </li>
                    <li class="nav-item" role="none">
                        <a href="<?php echo get_permalink(get_page_by_path('submit')) ?: home_url('/submit/'); ?>"
                           class="nav-link <?php echo $is_submit ? 'current' : ''; ?>"
                           role="menuitem"
                           aria-current="<?php echo $is_submit ? 'page' : 'false'; ?>">
                            Submit
                        </a>
                    </li>
                    <li class="nav-item" role="none">
                        <a href="<?php echo get_permalink(get_page_by_path('track')) ?: home_url('/track/'); ?>"
                           class="nav-link <?php echo $is_track ? 'current' : ''; ?>"
                           role="menuitem"
                           aria-current="<?php echo $is_track ? 'page' : 'false'; ?>">
                            Track
                        </a>
                    </li>
                    <li class="nav-item nav-cta" role="none">
                        <a href="<?php echo get_permalink(get_page_by_path('donate')) ?: home_url('/donate/'); ?>"
                           class="nav-cta-btn"
                           role="menuitem"
                           aria-label="Support TGK Events">
                            <span>Donate</span>
                            <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                <path d="M8 2.5c1.5-1.5 4-1.5 5.5 0s1.5 4 0 5.5L8 13.5 2.5 8c-1.5-1.5-1.5-4 0-5.5s4-1.5 5.5 0z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
    </header>

    <div id="loading-spinner" class="loading-spinner">
    <div class="spinner"></div>
</div>

<main id="main" class="site-main">

        <script>
            // Hide loading spinner when page loads
            window.addEventListener('load', function () {
                const spinner = document.getElementById('loading-spinner');
                if (spinner) {
                    spinner.classList.add('fade-out');
                    setTimeout(() => {
                        spinner.style.display = 'none';
                    }, 500);
                }
            });

            // Mobile menu toggle
            document.addEventListener('DOMContentLoaded', function() {
                const mobileToggle = document.querySelector('.mobile-menu-toggle');
                const navMenu = document.querySelector('.nav-menu');

                if (mobileToggle && navMenu) {
                    mobileToggle.addEventListener('click', function() {
                        const isExpanded = mobileToggle.getAttribute('aria-expanded') === 'true';
                        
                        mobileToggle.setAttribute('aria-expanded', !isExpanded);
                        navMenu.classList.toggle('active');
                    });

                    // Close menu when clicking outside
                    document.addEventListener('click', function(e) {
                        if (!mobileToggle.contains(e.target) && !navMenu.contains(e.target)) {
                            mobileToggle.setAttribute('aria-expanded', 'false');
                            navMenu.classList.remove('active');
                        }
                    });
                }
            });
        </script>