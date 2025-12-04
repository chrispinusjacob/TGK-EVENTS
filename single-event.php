<?php
get_header();
?>
<link rel="stylesheet" href="<?php echo get_template_directory_uri(); ?>/assets/single-event.css?v=<?php echo time(); ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<style>
/* Countdown Timer Fallback Styles */
.countdown-card {
    background: rgba(35, 47, 62, 0.9) !important;
    backdrop-filter: blur(15px) !important;
    padding: 2.5rem !important;
    border-radius: 20px !important;
    box-shadow: 0 20px 40px rgba(0,0,0,0.3) !important;
    border: 1px solid rgba(255, 153, 0, 0.2) !important;
    margin-bottom: 2rem !important;
    transition: all 0.3s ease !important;
    position: relative !important;
    overflow: hidden !important;
    text-align: center !important;
}
.countdown-card::before {
    content: '' !important;
    position: absolute !important;
    top: 0 !important;
    left: 0 !important;
    width: 100% !important;
    height: 4px !important;
    background: linear-gradient(90deg, #ff9900, #e68900) !important;
}
.countdown-card h3 {
    color: #ffffff !important;
    margin-bottom: 2rem !important;
    font-size: 1.4rem !important;
    font-weight: 700 !important;
    text-align: center !important;
}
.countdown-timer {
    display: grid !important;
    grid-template-columns: repeat(4, 1fr) !important;
    gap: 1rem !important;
    margin-bottom: 1.5rem !important;
}
.countdown-item {
    display: flex !important;
    flex-direction: column !important;
    align-items: center !important;
    padding: 1.5rem 0.5rem !important;
    background: rgba(255, 153, 0, 0.1) !important;
    border-radius: 16px !important;
    border: 1px solid rgba(255, 153, 0, 0.2) !important;
    transition: all 0.3s ease !important;
    position: relative !important;
    overflow: hidden !important;
}
.countdown-number {
    font-size: 2.5rem !important;
    font-weight: 800 !important;
    background: linear-gradient(135deg, #ff9900, #e68900) !important;
    -webkit-background-clip: text !important;
    -webkit-text-fill-color: transparent !important;
    background-clip: text !important;
    line-height: 1 !important;
    margin-bottom: 0.5rem !important;
}
.countdown-label {
    font-size: 0.8rem !important;
    color: #cbd5e0 !important;
    text-transform: uppercase !important;
    font-weight: 600 !important;
    letter-spacing: 0.5px !important;
}
.countdown-message {
    display: none !important;
    margin-top: 1rem !important;
    padding: 1rem !important;
    border-radius: 12px !important;
    font-weight: 600 !important;
    text-align: center !important;
}
.countdown-urgent {
    background: linear-gradient(135deg, rgba(239, 68, 68, 0.2), rgba(220, 38, 38, 0.2)) !important;
    color: #fca5a5 !important;
    border: 1px solid rgba(239, 68, 68, 0.3) !important;
}
.countdown-today {
    background: linear-gradient(135deg, rgba(245, 158, 11, 0.2), rgba(217, 119, 6, 0.2)) !important;
    color: #fbbf24 !important;
    border: 1px solid rgba(245, 158, 11, 0.3) !important;
}
.countdown-tomorrow {
    background: linear-gradient(135deg, rgba(59, 130, 246, 0.2), rgba(37, 99, 235, 0.2)) !important;
    color: #93c5fd !important;
    border: 1px solid rgba(59, 130, 246, 0.3) !important;
}
.event-live {
    background: linear-gradient(135deg, rgba(16, 185, 129, 0.2), rgba(5, 150, 105, 0.2)) !important;
    color: #6ee7b7 !important;
    border: 1px solid rgba(16, 185, 129, 0.3) !important;
}

/* Mobile Responsive */
@media (max-width: 768px) {
    .countdown-card {
        padding: 2rem !important;
    }
    .countdown-timer {
        gap: 0.75rem !important;
    }
    .countdown-item {
        padding: 1.25rem 0.5rem !important;
    }
    .countdown-number {
        font-size: 2rem !important;
    }
    .countdown-label {
        font-size: 0.75rem !important;
    }
}

@media (max-width: 480px) {
    .countdown-card {
        padding: 1.5rem !important;
    }
    .countdown-timer {
        grid-template-columns: repeat(2, 1fr) !important;
        gap: 1rem !important;
    }
    .countdown-item {
        padding: 1rem 0.5rem !important;
    }
    .countdown-number {
        font-size: 1.8rem !important;
    }
    .countdown-label {
        font-size: 0.7rem !important;
    }
}

</style>



<?php

// Ensure we have the correct post ID
global $post;
wp_reset_postdata();
$current_post_id = get_queried_object_id();
if (!$current_post_id) {
    $current_post_id = get_the_ID();
}

// Get event metadata using the correct post ID
$event_date = get_post_meta($current_post_id, 'event_date', true);
$event_location = get_post_meta($current_post_id, 'event_location', true);
$event_category = get_post_meta($current_post_id, 'event_category', true);
// Use helper function for consistent date comparison
$is_past = tgk_is_event_past($event_date);
?>

<main class="single-event-page">
    <?php while (have_posts()):
        the_post(); ?>
        <div class="container" style="padding-top: 100px; padding-bottom: 60px;">
            <!-- Breadcrumb Navigation -->
            <nav class="breadcrumb" aria-label="breadcrumb">
                <ol class="breadcrumb-list">
                    <li><a href="<?php echo home_url(); ?>">Home</a></li>
                    <li><a href="<?php echo home_url('/events'); ?>">Events</a></li>
                    <li class="current"><?php the_title(); ?></li>
                </ol>
            </nav>

            <div class="event-layout">
                <div class="event-main">
                    <!-- Event Header -->
                    <header class="event-header">
                        <?php if (has_post_thumbnail()): ?>
                            <div class="event-image">
                                <?php
                                $alt_text = get_the_title() . ' - Tech Event in Kenya';
                                the_post_thumbnail('large', array('alt' => $alt_text, 'loading' => 'eager'));
                                ?>
                                <?php if ($is_past): ?>
                                    <div class="event-status past">Past Event</div>
                                <?php else: ?>
                                    <div class="event-status upcoming">Upcoming</div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <div class="event-details">

                            <h1 class="event-title"><?php the_title(); ?></h1>
                            <?php
                            // Add event schema breadcrumb
                            $event_category = get_post_meta(get_the_ID(), 'event_category', true);
                            if ($event_category) {
                                echo '<div class="event-category-tag" style="display: inline-block; background: #ff9900; color: white; padding: 4px 12px; border-radius: 12px; font-size: 0.8rem; margin-bottom: 1rem;">' . esc_html(ucwords(str_replace('-', ' ', $event_category))) . '</div>';
                            }
                            ?>

                            <div class="event-meta">
                                <?php if ($event_date): ?>
                                    <div class="meta-item primary">
                                        <i class="fas fa-calendar" aria-hidden="true"></i>
                                        <div>
                                            <?php 
                                            $timestamp = strtotime($event_date);
                                            if ($timestamp !== false) {
                                                echo date('M j, Y - g:i A', $timestamp);
                                            } else {
                                                echo esc_html($event_date);
                                            }
                                            ?>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <div class="meta-item">
                                    <?php
                                    $event_mode = get_post_meta(get_the_ID(), 'event_mode', true);
                                    $event_county = get_post_meta(get_the_ID(), 'event_county', true);
                                    ?>
                                    <i class="fas fa-<?php echo ($event_mode === 'online') ? 'globe' : 'map-marker-alt'; ?>"
                                        aria-hidden="true"></i>
                                    <span><?php
                                    if ($event_mode === 'online') {
                                        echo 'Online';
                                    } elseif ($event_county) {
                                        echo esc_html($event_county);
                                    } elseif ($event_location) {
                                        echo esc_html($event_location);
                                    } else {
                                        echo 'Nairobi County';
                                    }
                                    ?></span>
                                </div>

                                <?php if ($event_category): ?>
                                    <div class="meta-item">
                                        <i class="fas fa-tag" aria-hidden="true"></i>
                                        <span
                                            class="category"><?php echo esc_html(ucwords(str_replace('-', ' ', $event_category))); ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </header>

                    <!-- Event Content -->
                    <section class="event-content" aria-labelledby="event-description">
                        <h2 id="event-description" class="section-heading">About This Event</h2>
                        <div class="content-text">
                            <?php the_content(); ?>
                        </div>
                    </section>
                </div>

                <!-- Event Sidebar -->
                <aside class="event-sidebar">
                    <?php if ($event_date): ?>
                        <!-- Second Date Box -->

                    <?php endif; ?>
                    
                    <?php if (!$is_past && $event_date): ?>
                        <!-- Countdown Timer -->
                        <div class="countdown-card">
                            <h3>Event Starts In</h3>
                            <div class="countdown-timer" data-event-date="<?php echo esc_attr($event_date); ?>">
                                <div class="countdown-item">
                                    <span class="countdown-number" id="days">00</span>
                                    <span class="countdown-label">Days</span>
                                </div>
                                <div class="countdown-item">
                                    <span class="countdown-number" id="hours">00</span>
                                    <span class="countdown-label">Hours</span>
                                </div>
                                <div class="countdown-item">
                                    <span class="countdown-number" id="minutes">00</span>
                                    <span class="countdown-label">Minutes</span>
                                </div>
                                <div class="countdown-item">
                                    <span class="countdown-number" id="seconds">00</span>
                                    <span class="countdown-label">Seconds</span>
                                </div>
                            </div>
                            <div class="countdown-message" id="countdown-message"></div>
                        </div>
                    <?php endif; ?>

                    <div class="action-card">
                        <?php if (!$is_past): ?>
                            <h3>Join This Event</h3>
                            <p>Don't miss this opportunity to connect and learn!</p>

                            <div class="action-buttons">
                                <button class="btn btn-primary" onclick="registerInterest()" aria-describedby="interest-help">
                                    <i class="fas fa-heart" aria-hidden="true"></i>
                                    <span>I'm Interested</span>
                                </button>
                                <small id="interest-help" class="help-text">Click interested to be redirected to the event</small>
                            </div>
                        <?php else: ?>
                            <h3>Event Completed</h3>
                            <p>This event has already taken place. Check out other upcoming events!</p>
                            <a href="<?php echo home_url('/events'); ?>" class="btn btn-outline">
                                <i class="fas fa-calendar" aria-hidden="true"></i>
                                Browse Events
                            </a>
                        <?php endif; ?>

                        <div class="share-section">
                            <h4>Share This Event</h4>
                            <div class="share-buttons">
                                <button class="share-btn twitter" data-platform="twitter" aria-label="Share on X">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor">
                                        <path
                                            d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z" />
                                    </svg>
                                </button>
                                <button class="share-btn facebook" data-platform="facebook" aria-label="Share on Facebook">
                                    <i class="fab fa-facebook"></i>
                                </button>
                                <button class="share-btn linkedin" data-platform="linkedin" aria-label="Share on LinkedIn">
                                    <i class="fab fa-linkedin"></i>
                                </button>
                                <button class="share-btn whatsapp" data-platform="whatsapp" aria-label="Share on WhatsApp">
                                    <i class="fab fa-whatsapp"></i>
                                </button>
                                <button class="share-btn copy" onclick="copyLink()" aria-label="Copy link">
                                    <i class="fas fa-link"></i>
                                </button>
                            </div>
                        </div>

                        <div class="rating-section">
                            <h4>Rate This Event</h4>
                            <p class="rating-instruction">Click a star to rate this event</p>
                            <div class="rating-buttons">
                                <?php
                                $rating = TGK_Rating_Tracker::get_average_rating(get_the_ID());
                                for ($i = 1; $i <= 5; $i++):
                                    ?>
                                    <button class="rating-btn" data-rating="<?php echo $i; ?>"
                                        data-event-id="<?php echo get_the_ID(); ?>">
                                        <i class="fas fa-star<?php echo ($i <= $rating) ? ' rated' : ''; ?>"></i>
                                    </button>
                                <?php endfor; ?>
                            </div>
                            <div class="rating-info">
                                <span class="rating-value"><?php echo number_format($rating ?: 0, 1); ?></span>
                                <span
                                    class="rating-count">(<?php echo TGK_Rating_Tracker::get_rating_count(get_the_ID()); ?>
                                    ratings)</span>
                            </div>
                        </div>

                        <style>
                            .rating-section {
                                background: rgba(255, 255, 255, 0.05);
                                padding: 20px;
                                border-radius: 12px;
                                border: 1px solid rgba(255, 255, 255, 0.1);
                                margin-top: 20px;
                            }

                            .rating-instruction {
                                font-size: 0.9rem;
                                color: #999;
                                margin-bottom: 12px;
                            }

                            .rating-buttons {
                                display: flex;
                                gap: 8px;
                                margin-bottom: 12px;
                            }

                            .rating-btn {
                                width: 40px;
                                height: 40px;
                                border: 2px solid rgba(255, 255, 255, 0.2);
                                background: rgba(255, 255, 255, 0.05);
                                border-radius: 50%;
                                color: #666;
                                cursor: pointer;
                                transition: all 0.3s ease;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                            }

                            .rating-btn:hover {
                                border-color: #ff9900;
                                background: rgba(255, 153, 0, 0.1);
                                color: #ff9900;
                            }

                            .rating-btn .fa-star.rated {
                                color: #ffd700;
                            }

                            .rating-info {
                                font-size: 0.9rem;
                                color: #999;
                                text-align: center;
                            }

                            .rating-value {
                                font-weight: 600;
                                color: #ffd700;
                            }
                        </style>

                        <script>
                            document.addEventListener('DOMContentLoaded', function () {
                                document.querySelectorAll('.rating-btn').forEach(btn => {
                                    btn.addEventListener('click', function () {
                                        const rating = this.dataset.rating;
                                        const eventId = this.dataset.eventId;

                                        fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
                                            method: 'POST',
                                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                                            body: new URLSearchParams({
                                                action: 'submit_rating',
                                                event_id: eventId,
                                                rating: rating
                                            })
                                        })
                                            .then(response => response.json())
                                            .then(data => {
                                                if (data.success) {
                                                    document.querySelector('.rating-value').textContent = data.data.average.toFixed(1);
                                                    document.querySelector('.rating-count').textContent = `(${data.data.count})`;

                                                    document.querySelectorAll('.rating-btn .fa-star').forEach((star, index) => {
                                                        star.classList.remove('rated');
                                                        if (index < Math.ceil(data.data.average)) {
                                                            star.classList.add('rated');
                                                        }
                                                    });
                                                }
                                            });
                                    });
                                });
                            });
                        </script>
                    </div>

                    <!-- Event Stats -->
                    <div class="stats-card">
                        <h4>Event Stats</h4>
                        <div class="stats">
                            <div class="stat">
                                <span class="stat-number"><?php
                                $viewRecorder = new TGK_ViewRecorder();
                                echo $viewRecorder->get_views(get_the_ID());
                                ?></span>
                                <span class="stat-label">Views</span>
                            </div>
                            <div class="stat">
                                <span
                                    class="stat-number"><?php echo TGK_Interest_Tracker::get_interest_count(get_the_ID()); ?></span>
                                <span class="stat-label">Interested</span>
                            </div>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    <?php endwhile; ?>
</main>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Countdown Timer Functionality
        const countdownTimer = document.querySelector('.countdown-timer');
        console.log('Countdown timer element:', countdownTimer);
        if (countdownTimer) {
            const eventDateString = countdownTimer.dataset.eventDate;
            console.log('Event date string:', eventDateString);
            if (!eventDateString) {
                console.log('No event date provided');
                return;
            }
            const eventDate = new Date(eventDateString.replace(' ', 'T')).getTime();
            console.log('Event date timestamp:', eventDate);
            if (isNaN(eventDate)) {
                console.log('Invalid event date');
                return;
            }
            const countdownMessage = document.getElementById('countdown-message');

            function updateCountdown() {
                const now = new Date().getTime();
                const distance = eventDate - now;

                if (distance < 0) {
                    // Event has started or passed
                    countdownTimer.style.display = 'none';
                    countdownMessage.innerHTML = '<div class="event-live">🔴 Event is Live!</div>';
                    countdownMessage.style.display = 'block';
                    return;
                }

                // Calculate time units
                const days = Math.floor(distance / (1000 * 60 * 60 * 24));
                const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                const seconds = Math.floor((distance % (1000 * 60)) / 1000);

                // Update display
                document.getElementById('days').textContent = days.toString().padStart(2, '0');
                document.getElementById('hours').textContent = hours.toString().padStart(2, '0');
                document.getElementById('minutes').textContent = minutes.toString().padStart(2, '0');
                document.getElementById('seconds').textContent = seconds.toString().padStart(2, '0');

                // Show urgency messages
                if (days === 0 && hours < 1) {
                    countdownMessage.innerHTML = '<div class="countdown-urgent">⚡ Event starting very soon!</div>';
                    countdownMessage.style.display = 'block';
                } else if (days === 0) {
                    countdownMessage.innerHTML = '<div class="countdown-today">🚀 Event is today!</div>';
                    countdownMessage.style.display = 'block';
                } else if (days === 1) {
                    countdownMessage.innerHTML = '<div class="countdown-tomorrow">📅 Event is tomorrow!</div>';
                    countdownMessage.style.display = 'block';
                } else {
                    countdownMessage.style.display = 'none';
                }
            }

            // Update countdown immediately and then every second
            updateCountdown();
            setInterval(updateCountdown, 1000);
        }

        // Social sharing functionality
        document.querySelectorAll('.share-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                const platform = this.dataset.platform;
                const url = encodeURIComponent(window.location.href);
                const eventTitle = '<?php echo esc_js(get_the_title()); ?>';
                const shareText = `🚀 Don't miss this incredible tech event: ${eventTitle} - Join Kenya's top tech community!`;
                const title = encodeURIComponent(shareText);
                const description = encodeURIComponent('<?php echo esc_js(wp_trim_words(get_the_content(), 20)); ?>');
                const image = encodeURIComponent('<?php echo esc_js(get_the_post_thumbnail_url(get_the_ID(), 'large') ?: get_template_directory_uri() . '/assets/images/default-event.jpg'); ?>');

                let shareUrl = '';

                switch (platform) {
                    case 'twitter':
                        shareUrl = `https://twitter.com/intent/tweet?url=${url}&text=${title}&hashtags=tgkEvents,Kenyatechcommunity`;
                        break;
                    case 'facebook':
                        shareUrl = `https://www.facebook.com/sharer/sharer.php?u=${url}&quote=${title}&picture=${image}`;
                        break;
                    case 'linkedin':
                        shareUrl = `https://www.linkedin.com/sharing/share-offsite/?url=${url}&title=${encodeURIComponent(eventTitle)}&summary=${encodeURIComponent(shareText)}&source=${image}`;
                        break;
                    case 'whatsapp':
                        shareUrl = `https://wa.me/?text=${title}%20${url}`;
                        break;
                }

                if (shareUrl) {
                    window.open(shareUrl, '_blank', 'width=600,height=500');
                }
            });
        });
    });

    // Copy link functionality
    function copyLink() {
        const url = window.location.href;
        const btn = event.target.closest('.share-btn');
        const originalIcon = btn.innerHTML;

        // Try modern clipboard API first
        if (navigator.clipboard) {
            navigator.clipboard.writeText(url).then(() => {
                btn.innerHTML = '<i class="fas fa-check"></i>';
                btn.style.background = '#10b981';
                setTimeout(() => {
                    btn.innerHTML = originalIcon;
                    btn.style.background = '';
                }, 2000);
            }).catch(() => {
                fallbackCopy(url, btn, originalIcon);
            });
        } else {
            fallbackCopy(url, btn, originalIcon);
        }
    }

    function fallbackCopy(text, btn, originalIcon) {
        const textArea = document.createElement('textarea');
        textArea.value = text;
        textArea.style.position = 'absolute';
        textArea.style.left = '-9999px';
        document.body.appendChild(textArea);
        textArea.select();
        document.execCommand('copy');
        document.body.removeChild(textArea);

        btn.innerHTML = '<i class="fas fa-check"></i>';
        btn.style.background = '#10b981';
        setTimeout(() => {
            btn.innerHTML = originalIcon;
            btn.style.background = '';
        }, 2000);
    }

    // Register interest functionality
    function registerInterest() {
        const btn = event.target.closest('.btn');
        const originalContent = btn.innerHTML;

        // Show loading state
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <span>Registering...</span>';
        btn.disabled = true;

        // Record interest
        fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=register_interest&event_id=<?php echo get_the_ID(); ?>'
        })
            .then(response => response.json())
            .then(data => {
                // Show success state briefly
                btn.innerHTML = '<i class="fas fa-external-link-alt"></i> <span>Redirecting...</span>';
                btn.style.background = '#10b981';

                // Update interested count if element exists
                const interestedCount = document.querySelectorAll('.stat-number')[1];
                if (interestedCount && data.success && data.data.count) {
                    interestedCount.textContent = data.data.count;
                }

                // Redirect to event link after 2 seconds
                setTimeout(() => {
                    const eventLink = '<?php echo get_post_meta(get_the_ID(), 'event_link', true); ?>';
                    if (eventLink) {
                        const urlWithUTM = eventLink + (eventLink.includes('?') ? '&' : '/?') + 'utm_source=Tech Group Kenya Events Website';
                        window.open(urlWithUTM, '_blank');
                    }
                }, 2000);
            })
            .catch(() => {
                // Show error state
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