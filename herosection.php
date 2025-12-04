<section class="hero hero-debug" aria-labelledby="hero-title" style="--hero-bg-image: url('<?php echo get_template_directory_uri(); ?>/assets/images/hero-bg.jpg')">
    <div class="container">
            <h1 id="hero-title">
                Discover Top Kenya Tech <span class="typewriter" data-words="Events,Opportunities,Communities,Meetups,Conferences,Hackathons,Workshops,Summits,Bootcamps,Trainings,Talks,Forums,Launches,Incubators,Pitch Nights,Networking,Tech Fairs,Demos,Panels,Sessions"></span>
            </h1>
            
            <p class="hero-subtitle">
                <?php _e('Join Kenya\'s vibrant tech community. Explore workshops, conferences, and networking events that shape the future.', 'tgk-events'); ?>
            </p>
            
            <div class="hero-buttons">
                <a href="<?php echo tgk_get_events_url(); ?>" class="btn btn-primary btn-large">
                    <?php _e('View Events', 'tgk-events'); ?>
                </a>
                <a href="<?php echo tgk_get_submit_url(); ?>" class="btn btn-primary btn-large submit-btn">
                    <?php _e('Submit Event', 'tgk-events'); ?>
                </a>
            </div>
            
            <div class="hero-stats">
                <div class="hero-stat">
                    <span class="hero-stat-number"><?php echo wp_count_posts('event')->publish; ?>+</span>
                    <span class="hero-stat-title">Events Listed</span>
                </div>
                <div class="hero-stat">
                    <span class="hero-stat-number"><?php echo count(get_option('tgk_communities', [])); ?>+</span>
                    <span class="hero-stat-title">Communities</span>
                </div>
                <div class="hero-stat">
                    <span class="hero-stat-number"><?php 
                        $events = get_posts(['post_type' => 'event', 'post_status' => 'publish', 'posts_per_page' => -1]);
                        $counties = [];
                        foreach ($events as $event) {
                            $county = get_post_meta($event->ID, 'event_county', true);
                            if ($county && !in_array($county, $counties)) {
                                $counties[] = $county;
                            }
                        }
                        echo max(count($counties), 1);
                    ?>+</span>
                    <span class="hero-stat-title">Cities Covered</span>
                </div>
            </div>
    </div>
</section>