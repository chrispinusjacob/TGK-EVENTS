<?php
/*
Template Name: Events Page
*/
if (!defined('ABSPATH')) {
    exit;
}

// Load required classes
if (!class_exists('KenyanCounties')) {
    include get_template_directory() . '/classes/KenyanCounties.php';
}

$events = get_posts([
    'post_type' => 'event',
    'post_status' => 'publish',
    'posts_per_page' => -1,
    'orderby' => 'date',
    'order' => 'DESC'
]);

$categories = TGK_Category_Manager::get_categories();
?>

<?php get_header(); ?>
<link rel="stylesheet" href="<?php echo get_template_directory_uri(); ?>/assets/eventpage.css">
<style>
.filter-dropdowns select,
#category-filter,
#county-filter,
#mode-filter {
    min-width: 180px;
    padding: 12px 15px;
    border: 2px solid rgba(255, 255, 255, 0.2);
    background: rgba(255, 255, 255, 0.1);
    color: #ffffff;
    border-radius: 25px;
    font-size: 1rem;
    cursor: pointer;
    transition: all 0.3s ease;
}
.filter-dropdowns select:focus,
#category-filter:focus,
#county-filter:focus,
#mode-filter:focus {
    outline: none;
    border-color: #ff9900;
    background: rgba(255, 255, 255, 0.15);
}
.filter-dropdowns select option,
#category-filter option,
#county-filter option,
#mode-filter option {
    background: #16202b;
    color: #ffffff;
}
</style>

<div class="events-page">
    <div class="events-hero">
        <div class="container">
            <h1>Upcoming Events</h1>
            <p>Discover amazing tech events and join our community</p>
        </div>
    </div>

    <div class="events-filters">
        <div class="container">
            <div class="search-section">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" id="event-search" placeholder="Search events..." autocomplete="off">
                    <button type="button" id="clear-search" style="display: none;">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="filter-dropdowns">
                    <select id="category-filter">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?php echo esc_attr($category['name']); ?>"><?php echo esc_html($category['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                    
                    <select id="county-filter">
                        <option value="">All Counties</option>
                        <?php 
                        $counties = KenyanCounties::getAll();
                        foreach ($counties as $county): ?>
                            <option value="<?php echo esc_attr($county); ?>"><?php echo esc_html($county); ?></option>
                        <?php endforeach; ?>
                    </select>
                    
                    <select id="mode-filter">
                        <option value="">All Modes</option>
                        <option value="online">Online</option>
                        <option value="physical">Physical</option>
                        <option value="hybrid">Hybrid</option>
                    </select>
                </div>
            </div>
            <div class="filter-tabs">
                <button class="filter-btn" data-filter="all">All Events</button>
                <button class="filter-btn" data-filter="today">Today</button>
                <button class="filter-btn" data-filter="week">This Week</button>
                <button class="filter-btn" data-filter="month">This Month</button>
                <button class="filter-btn active" data-filter="upcoming">Upcoming</button>
                <button class="filter-btn" data-filter="past">Past Events</button>
            </div>
        </div>
    </div>

    <div class="events-grid">
        <div class="container">
            <?php if (!empty($events)): ?>
                <?php foreach ($events as $event): 
                    $event_date = get_post_meta($event->ID, 'event_date', true);
                    $event_location = get_post_meta($event->ID, 'event_location', true);
                    $event_category = get_post_meta($event->ID, 'event_category', true);
                    $event_link = get_post_meta($event->ID, 'event_link', true);
                    $is_past = tgk_is_event_past($event_date);
                    $category_color = '#007bff';
                    foreach ($categories as $cat) {
                        if ($cat['name'] === $event_category) {
                            $category_color = $cat['color'];
                            break;
                        }
                    }
                ?>
                    <div class="event-card <?php echo $is_past ? 'past-event' : 'upcoming-event'; ?>" 
                         data-event-id="<?php echo $event->ID; ?>"
                         data-category="<?php echo esc_attr($event_category); ?>" 
                         data-timestamp="<?php echo $event_date ? strtotime($event_date) : 0; ?>"
                         data-county="<?php echo esc_attr(get_post_meta($event->ID, 'event_county', true) ?: 'Nairobi'); ?>"
                         data-mode="<?php echo esc_attr(get_post_meta($event->ID, 'event_mode', true) ?: 'physical'); ?>">
                        <?php if (has_post_thumbnail($event->ID)): ?>
                            <div class="event-image">
                                <?php echo get_the_post_thumbnail($event->ID, 'event-card'); ?>

                            </div>
                        <?php endif; ?>
                        
                        <div class="event-content">
                            <div class="event-category" style="background-color: <?php echo esc_attr($category_color); ?>;">
                                <?php echo esc_html($event_category); ?>
                            </div>
                            
                            <h3 class="event-title"><?php echo esc_html($event->post_title); ?></h3>
                            
                            <div class="event-meta">
                                <?php if ($event_date): ?>
                                    <div class="event-date">
                                        <i class="fas fa-calendar"></i>
                                        <?php echo date('M j, Y - g:i A', strtotime($event_date)); ?>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="event-location">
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
                                        echo 'Nairobi';
                                    }
                                    ?>
                                </div>
                            </div>
                            
                            <div class="event-description">
                                <?php echo wp_trim_words($event->post_content, 20); ?>
                            </div>
                            
                            <div class="event-footer">
                                <div class="event-stats">
                                    <div class="event-rating" data-event-id="<?php echo $event->ID; ?>">
                                        <div class="stars rating-display">
                                            <?php 
                                            $rating = TGK_Rating_Tracker::get_average_rating($event->ID);
                                            $user_rating = TGK_Rating_Tracker::user_has_rated($event->ID);
                                            for ($i = 1; $i <= 5; $i++) {
                                                echo '<i class="fas fa-star' . ($i <= $rating ? ' active' : '') . '"></i>';
                                            }
                                            ?>
                                        </div>
                                        <div class="stars rating-input" style="display: none;">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <i class="fas fa-star" data-rating="<?php echo $i; ?>"></i>
                                            <?php endfor; ?>
                                        </div>
                                        <span class="rating-value"><?php echo number_format($rating ?: 0, 1); ?></span>
                                        <span class="rating-count">(<?php echo TGK_Rating_Tracker::get_rating_count($event->ID); ?>)</span>
                                        <?php if ($user_rating): ?>
                                            <span class="user-rating" style="display: none;">Your rating: <?php echo $user_rating; ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="event-views">
                                        <i class="fas fa-eye"></i>
                                        <span><?php 
                                            $viewRecorder = new TGK_ViewRecorder();
                                            echo $viewRecorder->get_views($event->ID);
                                        ?></span>
                                    </div>
                                </div>
                                <div class="event-actions">
                                    <a href="<?php echo get_permalink($event->ID); ?>" class="details-btn btn-sm">
                                        Details
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-events">
                    <i class="fas fa-calendar-times"></i>
                    <h3>No Events Found</h3>
                    <p>Check back soon for upcoming events!</p>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="pagination-container">
            <div class="pagination-info">
                <span id="events-count">Showing <span id="visible-count">0</span> of <span id="total-count"><?php echo count($events); ?></span> events</span>
            </div>
            <div class="pagination-controls">
                <button id="prev-page" class="pagination-btn" disabled>
                    <i class="fas fa-chevron-left"></i> Previous
                </button>
                <div class="page-numbers" id="page-numbers"></div>
                <button id="next-page" class="pagination-btn">
                    Next <i class="fas fa-chevron-right"></i>
                </button>
            </div>
        </div>
    </div>
</div>

<div id="event-modal" class="modal">
    <div class="modal-content">
        <span class="close">&times;</span>
        <div id="modal-body"></div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Filter functionality
    const filterBtns = document.querySelectorAll('.filter-btn');
    const eventCards = document.querySelectorAll('.event-card');
    const searchInput = document.getElementById('event-search');
    const categorySelect = document.getElementById('category-filter');
    const countySelect = document.getElementById('county-filter');
    const modeSelect = document.getElementById('mode-filter');
    const clearSearchBtn = document.getElementById('clear-search');
    
    let currentTimeFilter = 'upcoming';
    let currentCategoryFilter = '';
    let currentCountyFilter = '';
    let currentModeFilter = '';
    let currentSearchTerm = '';
    
    // Pagination variables
    let currentPage = 1;
    const eventsPerPage = 12;
    let filteredEvents = [];
    

    
    // Real-time search
    let searchTimeout;
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const searchValue = this.value.toLowerCase();
            if (clearSearchBtn) {
                clearSearchBtn.style.display = searchValue ? 'block' : 'none';
            }
            
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                performSearch();
            }, 200);
        });
    }
    
    if (clearSearchBtn) {
        clearSearchBtn.addEventListener('click', function() {
            if (searchInput) {
                searchInput.value = '';
            }
            this.style.display = 'none';
            clearTimeout(searchTimeout);
            performSearch();
        });
    }
    
    // Filter dropdowns
    if (categorySelect) {
        categorySelect.addEventListener('change', performSearch);
    }
    if (countySelect) {
        countySelect.addEventListener('change', performSearch);
    }
    if (modeSelect) {
        modeSelect.addEventListener('change', function() {
            if (this.value === 'online' && countySelect) {
                countySelect.style.display = 'none';
                countySelect.value = '';
            } else if (countySelect) {
                countySelect.style.display = 'block';
            }
            performSearch();
        });
    }
    
    if (modeSelect.value === 'online') {
        countySelect.style.display = 'none';
    }
    
    // Time filter buttons
    filterBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            filterBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            
            currentTimeFilter = this.dataset.filter;
            performSearch();
        });
    });
    

    
    // Spinner functions
    function showSpinner() {
        // Remove existing spinner first
        hideSpinner();
        
        const spinner = document.createElement('div');
        spinner.id = 'search-spinner';
        spinner.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Searching...';
        spinner.style.cssText = 'text-align: center; color: #ff9900; margin-top: 10px; font-size: 0.9rem;';
        document.querySelector('.search-section').appendChild(spinner);
    }
    
    function hideSpinner() {
        const spinner = document.getElementById('search-spinner');
        if (spinner) spinner.remove();
    }
    
    // Search API function
    function performSearch() {
        showSpinner();
        
        const formData = new FormData();
        formData.append('action', 'search_events');
        formData.append('search', searchInput ? searchInput.value : '');
        formData.append('category', categorySelect ? categorySelect.value : '');
        formData.append('county', countySelect ? countySelect.value : '');
        formData.append('mode', modeSelect ? modeSelect.value : '');
        formData.append('time_filter', currentTimeFilter);
        
        fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displaySearchResults(data.data.events);
                const totalCountEl = document.getElementById('total-count');
                if (totalCountEl) {
                    totalCountEl.textContent = data.data.total;
                }
            } else {
                const errorData = new FormData();
                errorData.append('action', 'log_search_error');
                errorData.append('error', data.data || 'Unknown search error');
                errorData.append('context', 'search_frontend');
                fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
                    method: 'POST',
                    body: errorData
                });
            }
            hideSpinner();
        })
        .catch(error => {
            const errorData = new FormData();
            errorData.append('action', 'log_search_error');
            errorData.append('error', 'Network error: ' + error.message);
            errorData.append('context', 'search_network');
            fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
                method: 'POST',
                body: errorData
            });
            hideSpinner();
        });
    }
    
    function displaySearchResults(events) {
        // Remove existing no-results message
        const existingMessage = document.querySelector('.no-search-results');
        if (existingMessage) {
            existingMessage.remove();
        }
        
        // Hide all cards first
        eventCards.forEach(card => card.style.display = 'none');
        
        if (events.length === 0) {
            // Show no results message
            const noResultsDiv = document.createElement('div');
            noResultsDiv.className = 'no-search-results';
            noResultsDiv.innerHTML = `
                <div style="text-align: center; padding: 60px 20px; color: #666;">
                    <i class="fas fa-search" style="font-size: 3rem; margin-bottom: 20px; opacity: 0.3;"></i>
                    <h3 style="margin-bottom: 10px;">No Events Found</h3>
                    <p>Try adjusting your search criteria or filters</p>
                </div>
            `;
            document.querySelector('.events-grid .container').appendChild(noResultsDiv);
        } else {
            // Show matching cards with highlighted content
            events.forEach(event => {
                const card = document.querySelector(`[data-event-id="${event.id}"]`);
                if (card) {
                    // Update title and content with highlights
                    const titleEl = card.querySelector('.event-title');
                    const contentEl = card.querySelector('.event-description');
                    
                    if (titleEl) titleEl.innerHTML = event.title;
                    if (contentEl) contentEl.innerHTML = event.content;
                    
                    card.style.display = 'block';
                }
            });
        }
        
        // Update pagination
        filteredEvents = Array.from(document.querySelectorAll('.event-card[style*="block"]'));
        currentPage = 1;
        updatePagination();
    }
    
    // Apply default search on page load
    performSearch();
    
    // Pagination event listeners
    document.getElementById('prev-page').addEventListener('click', () => {
        if (currentPage > 1) {
            currentPage--;
            updatePagination();
        }
    });
    
    document.getElementById('next-page').addEventListener('click', () => {
        const totalPages = Math.ceil(filteredEvents.length / eventsPerPage);
        if (currentPage < totalPages) {
            currentPage++;
            updatePagination();
        }
    });
    
    function updatePagination() {
        const totalPages = Math.ceil(filteredEvents.length / eventsPerPage);
        const startIndex = (currentPage - 1) * eventsPerPage;
        const endIndex = startIndex + eventsPerPage;
        
        // Hide all cards first
        eventCards.forEach(card => card.style.display = 'none');
        
        // Show only current page cards
        filteredEvents.slice(startIndex, endIndex).forEach(card => {
            card.style.display = 'block';
        });
        
        // Update pagination controls
        document.getElementById('prev-page').disabled = currentPage === 1;
        document.getElementById('next-page').disabled = currentPage === totalPages || totalPages === 0;
        
        // Update page numbers
        const pageNumbers = document.getElementById('page-numbers');
        pageNumbers.innerHTML = '';
        
        for (let i = 1; i <= totalPages; i++) {
            if (i === 1 || i === totalPages || (i >= currentPage - 2 && i <= currentPage + 2)) {
                const pageBtn = document.createElement('button');
                pageBtn.textContent = i;
                pageBtn.className = 'page-number' + (i === currentPage ? ' active' : '');
                pageBtn.addEventListener('click', () => {
                    currentPage = i;
                    updatePagination();
                });
                pageNumbers.appendChild(pageBtn);
            } else if (i === currentPage - 3 || i === currentPage + 3) {
                const dots = document.createElement('span');
                dots.textContent = '...';
                dots.className = 'page-dots';
                pageNumbers.appendChild(dots);
            }
        }
        
        // Update counts
        document.getElementById('visible-count').textContent = Math.min(endIndex, filteredEvents.length);
        document.getElementById('total-count').textContent = filteredEvents.length;
    }
    
    // Rating system
    initRatingSystem();
    
    // Modal functionality
    const modal = document.getElementById('event-modal');
    const closeBtn = document.querySelector('.close');
    
    closeBtn.onclick = function() {
        modal.style.display = 'none';
    }
    
    window.onclick = function(event) {
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    }
});

function showEventDetails(eventId) {
    const modal = document.getElementById('event-modal');
    const modalBody = document.getElementById('modal-body');
    
    modalBody.innerHTML = '<div class="loading">Loading...</div>';
    modal.style.display = 'block';
    
    // Fetch event details via AJAX
    fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({
            action: 'get_event_details',
            event_id: eventId,
            nonce: '<?php echo wp_create_nonce('event_details'); ?>'
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            modalBody.innerHTML = data.data;
        } else {
            modalBody.innerHTML = '<div class="error">Failed to load event details</div>';
        }
    });
}

function initRatingSystem() {
    document.querySelectorAll('.event-rating').forEach(ratingContainer => {
        const eventId = ratingContainer.dataset.eventId;
        const displayStars = ratingContainer.querySelector('.rating-display');
        const inputStars = ratingContainer.querySelector('.rating-input');
        const ratingValue = ratingContainer.querySelector('.rating-value');
        const ratingCount = ratingContainer.querySelector('.rating-count');
        
        // Show input on hover
        ratingContainer.addEventListener('mouseenter', () => {
            displayStars.style.display = 'none';
            inputStars.style.display = 'flex';
        });
        
        ratingContainer.addEventListener('mouseleave', () => {
            displayStars.style.display = 'flex';
            inputStars.style.display = 'none';
        });
        
        // Handle star clicks
        inputStars.querySelectorAll('.fa-star').forEach(star => {
            star.addEventListener('click', () => {
                const rating = star.dataset.rating;
                submitRating(eventId, rating, ratingContainer);
            });
            
            star.addEventListener('mouseenter', () => {
                const rating = star.dataset.rating;
                highlightStars(inputStars, rating);
            });
        });
        
        inputStars.addEventListener('mouseleave', () => {
            inputStars.querySelectorAll('.fa-star').forEach(s => s.classList.remove('hover'));
        });
    });
}

function highlightStars(container, rating) {
    container.querySelectorAll('.fa-star').forEach((star, index) => {
        star.classList.toggle('hover', index < rating);
    });
}

function submitRating(eventId, rating, container) {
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
            const ratingValue = container.querySelector('.rating-value');
            const ratingCount = container.querySelector('.rating-count');
            const displayStars = container.querySelector('.rating-display');
            const userRatingSpan = container.querySelector('.user-rating');
            
            // Update values
            ratingValue.textContent = data.data.average.toFixed(1);
            ratingCount.textContent = `(${data.data.count})`;
            
            // Update display stars immediately
            if (displayStars) {
                displayStars.querySelectorAll('.fa-star').forEach((star, index) => {
                    star.classList.remove('active');
                    if (index < Math.ceil(data.data.average)) {
                        star.classList.add('active');
                    }
                });
            }
            
            // Show/update user rating
            if (userRatingSpan) {
                userRatingSpan.textContent = `Your rating: ${data.data.user_rating}`;
            } else {
                const newUserRating = document.createElement('span');
                newUserRating.className = 'user-rating';
                newUserRating.textContent = `Your rating: ${data.data.user_rating}`;
                ratingCount.parentNode.insertBefore(newUserRating, ratingCount.nextSibling);
            }
            
            // Show success message
            showMessage('Rating submitted successfully!', 'success');
        } else {
            showMessage('Failed to submit rating: ' + data.data, 'error');
        }
    })
    .catch(() => {
        showMessage('Error submitting rating', 'error');
    });
}

function showMessage(message, type) {
    const div = document.createElement('div');
    div.className = `rating-message ${type}`;
    div.textContent = message;
    div.style.cssText = 'position: fixed; top: 20px; right: 20px; padding: 10px 20px; border-radius: 5px; z-index: 9999; color: white;';
    div.style.background = type === 'success' ? '#28a745' : '#dc3545';
    document.body.appendChild(div);
    setTimeout(() => div.remove(), 3000);
}
</script>
<?php get_footer(); ?>

