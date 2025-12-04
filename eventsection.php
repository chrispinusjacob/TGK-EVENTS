<section id="events">
    <div class="container">
        <h2>Top Rated Events</h2>
        <p class="section-subtitle">Discover the most popular and highly-rated events in Kenya's tech community</p>
        <div class="communities-grid">
            <?php
            // Get top 3 rated upcoming events
            $top_events = tgk_get_top_rated_events(3);
            
            if (!empty($top_events)) :
                foreach ($top_events as $item) :
                    $event = $item['event'];
                    $rating = $item['rating'];
                    $event_date = get_post_meta($event->ID, 'event_date', true);
                    $event_location = get_post_meta($event->ID, 'event_location', true);
                    $event_category = get_post_meta($event->ID, 'event_category', true);
                    
                    $rating = TGK_Rating_Tracker::get_average_rating($event->ID);
                    $rating_count = TGK_Rating_Tracker::get_rating_count($event->ID);
                    $viewRecorder = new TGK_ViewRecorder();
                    $views = $viewRecorder->get_views($event->ID);
            ?>
            <div class="community-card" data-category="<?php echo esc_attr($event_category); ?>" data-timestamp="<?php echo $event_date ? strtotime($event_date) : 0; ?>">
                <div class="community-image">
                    <?php if (has_post_thumbnail($event->ID)): ?>
                        <?php echo get_the_post_thumbnail($event->ID, 'event-card'); ?>
                    <?php else: ?>
                        <div class="event-placeholder">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                    <?php endif; ?>
                    <span class="event-badge"><?php echo esc_html($event_category ?: 'Event'); ?></span>
                    <?php if ($event_date): ?>
                        <div class="event-date-badge"><?php echo date('M j', strtotime($event_date)); ?></div>

                    <?php endif; ?>
                </div>
                
                <div class="community-card-content">
                    <h3><?php echo esc_html($event->post_title); ?></h3>
                    
                    <div class="event-meta">
                        <?php if ($event_date): ?>
                            <div class="meta-item">
                                <i class="fas fa-calendar"></i>
                                <?php echo date('M j, Y - g:i A', strtotime($event_date)); ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="meta-item">
                            <?php 
                            $event_mode = get_post_meta($event->ID, 'event_mode', true);
                            $event_county = get_post_meta($event->ID, 'event_county', true);
                            ?>
                            <i class="fas fa-<?php echo ($event_mode === 'online') ? 'globe' : 'map-marker-alt'; ?>"></i>
                            <?php 
                            if ($event_mode === 'online') {
                                echo 'Online';
                            } elseif ($event_county) {
                                echo esc_html($event_county);
                            } elseif ($event_location) {
                                echo esc_html($event_location);
                            } else {
                                echo 'Nairobi County';
                            }
                            ?>
                        </div>
                    </div>
                    
                    <p><?php echo wp_trim_words($event->post_content, 15); ?></p>
                </div>
                
                <div class="community-card-footer">
                    <div class="event-rating">
                        <div class="stars">
                            <?php 
                            $rating = TGK_Rating_Tracker::get_average_rating($event->ID);
                            for ($i = 1; $i <= 5; $i++) {
                                echo '<i class="fas fa-star' . ($i <= $rating ? ' active' : '') . '"></i>';
                            }
                            ?>
                        </div>
                        <span class="rating-value"><?php echo number_format($rating ?: 0, 1); ?> (<?php echo TGK_Rating_Tracker::get_rating_count($event->ID); ?>)</span>
                        <span class="view-count"><i class="fas fa-eye"></i> <?php 
                            $viewRecorder = new TGK_ViewRecorder();
                            echo $viewRecorder->get_views($event->ID);
                        ?></span>
                    </div>
                    <a href="<?php echo get_permalink($event->ID); ?>" class="btn btn-primary btn-sm">View Details</a>
                </div>
            </div>
            <?php endforeach; endif; ?>
            
            <?php if (empty($top_events)) : ?>
            <div class="no-events">
                <p>No events available at the moment. Check back soon!</p>
            </div>
            <?php endif; ?>
        </div>
        <div class="events-cta">
            <a href="<?php echo home_url('/events'); ?>" class="btn btn-primary" style="display: inline-flex !important; visibility: visible !important; background: #ff9900 !important; color: #ffffff !important; padding: 12px 24px !important; border-radius: 8px !important; text-decoration: none !important; font-weight: 600 !important;">View All Events</a>
        </div>
    </div>
</section>