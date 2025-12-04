<section id="communities">
    <div class="container">
        <h2>Top Rated Communities</h2>
        <p class="section-subtitle">Connect with Kenya's most popular and highly-rated tech communities</p>
        <div class="communities-grid">
            <?php
            // Get all communities and sort by rating
            $all_communities = get_option('tgk_communities', []);
            $communities_with_ratings = [];
            
            foreach ($all_communities as $community) {
                $community_id = 'community_' . $community['id'];
                $rating = class_exists('TGK_Rating_Tracker') ? TGK_Rating_Tracker::get_average_rating($community_id) : 0;
                $rating_count = class_exists('TGK_Rating_Tracker') ? TGK_Rating_Tracker::get_rating_count($community_id) : 0;
                $views = get_option('tgk_community_views', [])[$community['id']] ?? 0;
                
                $communities_with_ratings[] = array_merge($community, [
                    'rating' => $rating,
                    'rating_count' => $rating_count,
                    'views' => $views
                ]);
            }
            
            // Sort by rating (highest first), then by views if rating is same
            usort($communities_with_ratings, function($a, $b) {
                if ($a['rating'] == $b['rating']) {
                    return $b['views'] - $a['views'];
                }
                return $b['rating'] <=> $a['rating'];
            });
            
            // Get top 3 communities
            $communities = array_slice($communities_with_ratings, 0, 3);
            
            if (!empty($communities)):
                foreach ($communities as $community):
                    $member_count = isset($community['member_count']) ? $community['member_count'] : rand(50, 500);
                    $logo = isset($community['logo']) ? $community['logo'] : '';
            ?>
            <div class="community-card">
                <div class="community-image">
                    <?php if ($logo): ?>
                        <img src="<?php echo esc_url($logo); ?>" alt="<?php echo esc_attr($community['community_name']); ?>" style="width: 90px; height: 90px; border-radius: 50%; object-fit: cover; border: 3px solid white;">
                    <?php else: ?>
                        <div class="community-placeholder">
                            <div class="community-initials"><?php echo strtoupper(substr($community['community_name'], 0, 2)); ?></div>
                        </div>
                    <?php endif; ?>
                    <span class="community-badge"><?php echo esc_html($community['community_category']); ?></span>
                    <div class="member-count"><?php echo $member_count; ?>+ members</div>
                </div>
                <div class="community-card-content">
                    <h3><?php echo esc_html($community['community_name']); ?></h3>
                    <p><?php echo esc_html(wp_trim_words($community['community_description'], 20)); ?></p>
                    <div class="social-preview">
                        <?php if (!empty($community['community_twitter'])): ?>
                            <a href="<?php echo esc_url($community['community_twitter']); ?>" class="social-link"><i class="fab fa-twitter"></i></a>
                        <?php endif; ?>
                        <?php if (!empty($community['community_linkedin'])): ?>
                            <a href="<?php echo esc_url($community['community_linkedin']); ?>" class="social-link"><i class="fab fa-linkedin"></i></a>
                        <?php endif; ?>
                        <?php if (!empty($community['community_website'])): ?>
                            <a href="<?php echo esc_url($community['community_website']); ?>" class="social-link"><i class="fas fa-globe"></i></a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="community-card-footer">
                    <div class="community-rating">
                        <div class="stars">
                            <?php 
                            $community_rating = class_exists('TGK_Rating_Tracker') ? TGK_Rating_Tracker::get_average_rating('community_' . $community['id']) : 0;
                            for ($i = 1; $i <= 5; $i++) {
                                echo '<i class="fas fa-star' . ($i <= $community_rating ? ' active' : '') . '"></i>';
                            }
                            ?>
                        </div>
                        <span class="rating-value"><?php echo number_format($community_rating ?: 0, 1); ?> (<?php echo class_exists('TGK_Rating_Tracker') ? TGK_Rating_Tracker::get_rating_count('community_' . $community['id']) : 0; ?>)</span>
                        <span class="view-count"><i class="fas fa-eye"></i> <?php 
                        $community_views = get_option('tgk_community_views', array());
                        echo isset($community_views[$community['id']]) ? number_format($community_views[$community['id']]) : 0;
                        ?></span>
                    </div>
                    <a href="<?php echo home_url('/community/' . sanitize_title($community['community_name']) . '-' . $community['id']); ?>" class="btn btn-primary btn-sm">View Details</a>
                </div>
            </div>
            <?php endforeach; else: ?>
            <div class="no-communities">
                <p>No communities available at the moment. Check back soon!</p>
            </div>
            <?php endif; ?>
        </div>
        <div class="communities-cta">
            <a href="<?php echo home_url('/community'); ?>" class="btn btn-secondary">View All Communities</a>
        </div>
    </div>
</section>