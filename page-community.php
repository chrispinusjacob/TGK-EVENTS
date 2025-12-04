<?php 
/*
Template Name: Community Page
*/
get_header();
require_once get_template_directory() . '/classes/KenyanCounties.php';
require_once get_template_directory() . '/classes/CategoryManager.php';
?>
<link rel="stylesheet" href="<?php echo get_template_directory_uri(); ?>/assets/community-page.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<main class="community-page">
    <div class="container" style="padding-top: 100px; padding-bottom: 60px;">
        <!-- Hero Section -->
        <section class="community-hero">
            <div class="hero-content">
                <h1>Tech Communities in Kenya</h1>
                <p>Connect, learn, and grow with Kenya's most vibrant tech communities. Join thousands of developers, designers, and tech enthusiasts.</p>

            </div>
        </section>

        <!-- Filter Section -->
        <section class="community-filters">
            <div class="filter-tabs">
                <button class="filter-tab active" data-filter="all">All Communities</button>
            </div>
            <div class="filter-controls" style="display: flex; gap: 1rem; align-items: center; flex-wrap: wrap;">
                <div class="category-filter">
                    <select id="categoryFilter" style="padding: 0.75rem 1rem; background: rgba(15, 20, 25, 0.8); border: 2px solid rgba(255, 153, 0, 0.3); border-radius: 12px; color: #ffffff; font-size: 0.95rem; min-width: 180px; cursor: pointer; flex: 1;">
                        <option value="all">All Categories</option>
                        <?php
                        if (class_exists('TGK_Category_Manager')) {
                            echo TGK_Category_Manager::get_category_options();
                        }
                        ?>
                    </select>
                </div>
                <div class="county-filter">
                    <select id="countyFilter" style="padding: 0.75rem 1rem; background: rgba(15, 20, 25, 0.8); border: 2px solid rgba(255, 153, 0, 0.3); border-radius: 12px; color: #ffffff; font-size: 0.95rem; min-width: 180px; cursor: pointer; flex: 1;">
                        <option value="all">All Counties</option>
                        <?php
                        if (class_exists('KenyanCounties')) {
                            $counties = KenyanCounties::getAll();
                            foreach ($counties as $county) {
                                echo '<option value="' . esc_attr($county) . '">' . esc_html($county) . '</option>';
                            }
                        }
                        ?>
                    </select>
                </div>
                <div class="search-bar">
                    <i class="fas fa-search"></i>
                    <input type="text" placeholder="Search communities..." id="communitySearch">
                </div>
            </div>
        </section>

        <!-- Communities Grid -->
        <section class="communities-showcase">
            <div class="communities-grid" id="communitiesGrid">
                <?php
                // Get communities from database (stored from admin portal)
                $stored_communities = get_option('tgk_communities', array());
                
                // Convert stored communities to display format
                $communities = array();
                foreach ($stored_communities as $stored) {
                    $communities[] = array(
                        'id' => isset($stored['id']) ? $stored['id'] : uniqid(),
                        'name' => isset($stored['community_name']) ? $stored['community_name'] : $stored['name'],
                        'description' => isset($stored['community_description']) ? $stored['community_description'] : $stored['description'],
                        'category' => isset($stored['community_category']) ? $stored['community_category'] : (isset($stored['category']) ? $stored['category'] : 'General'),
                        'member_count' => isset($stored['member_count']) ? $stored['member_count'] : rand(50, 500),
                        'rating' => isset($stored['rating']) ? $stored['rating'] : round(rand(35, 50) / 10, 1),
                        'reviews' => isset($stored['reviews']) ? $stored['reviews'] : rand(10, 100),
                        'initials' => strtoupper(substr($stored['community_name'] ?? $stored['name'], 0, 2)),
                        'county' => isset($stored['community_county']) ? $stored['community_county'] : 'Nairobi County',
                        'logo' => isset($stored['logo']) ? $stored['logo'] : '',
                        'social' => array('twitter', 'linkedin')
                    );
                }
                
                // If no communities exist, show sample data
                if (empty($communities)) {
                    $communities = array(
                        array(
                            'id' => 1,
                            'name' => 'Developers Kenya',
                            'description' => 'A vibrant community of software developers sharing knowledge, building amazing projects, and advancing Kenya\'s tech ecosystem.',
                            'category' => 'Web Development',
                            'member_count' => '2.5K',
                            'rating' => 4.5,
                            'reviews' => 124,
                            'initials' => 'DK',
                            'county' => 'Nairobi County',
                            'social' => array('twitter', 'linkedin', 'github')
                        ),
                        array(
                            'id' => 2,
                            'name' => 'Tech Women Kenya',
                            'description' => 'Empowering women in technology through mentorship, networking, and professional development opportunities.',
                            'category' => 'Women in Tech',
                            'member_count' => '1.8K',
                            'rating' => 4.8,
                            'reviews' => 89,
                            'initials' => 'TW',
                            'county' => 'Kiambu County',
                            'social' => array('twitter', 'linkedin', 'instagram')
                        ),
                        array(
                            'id' => 3,
                            'name' => 'AI Kenya',
                            'description' => 'Exploring artificial intelligence and machine learning innovations with researchers and practitioners across Kenya.',
                            'category' => 'AI & Machine Learning',
                            'member_count' => '950',
                            'rating' => 4.3,
                            'reviews' => 67,
                            'initials' => 'AI',
                            'county' => 'Nakuru County',
                            'social' => array('github', 'linkedin', 'globe')
                        )
                    );
                }
                
                foreach ($communities as $community):
                    $category = isset($community['category']) ? $community['category'] : 'General';
                    $category_slug = strtolower(str_replace(' ', '-', $category));
                    $initials = isset($community['initials']) ? $community['initials'] : strtoupper(substr($community['name'], 0, 2));
                    $member_count = isset($community['member_count']) ? $community['member_count'] : '0';
                    $rating = isset($community['rating']) ? $community['rating'] : 4.0;
                    $reviews = isset($community['reviews']) ? $community['reviews'] : 0;
                    $county = isset($community['county']) ? $community['county'] : 'Nairobi';
                    $logo = !empty($community['logo']) ? $community['logo'] : '';
                ?>
                <div class="community-card" 
                     data-community-id="<?php echo esc_attr($community['id']); ?>"
                     data-category="<?php echo esc_attr(strtolower(str_replace(' ', '-', $community['category']))); ?>">
                    <div class="community-image">
                        <div class="community-placeholder">
                            <?php if ($logo && filter_var($logo, FILTER_VALIDATE_URL)): ?>
                                <img src="<?php echo esc_url($logo); ?>" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;" alt="<?php echo esc_attr($community['name']); ?>" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                <div class="community-initials" style="display: none;"><?php echo esc_html($initials); ?></div>
                            <?php else: ?>
                                <div class="community-initials"><?php echo esc_html($initials); ?></div>
                            <?php endif; ?>
                        </div>
                        <span class="community-badge"><?php echo esc_html($category); ?></span>
                        <div class="member-count"><?php echo esc_html($member_count); ?>+ members</div>
                    </div>
                    <div class="community-card-content">
                        <h3><?php echo esc_html($community['name']); ?></h3>
                        <p><?php echo esc_html($community['description']); ?></p>
                        <div class="community-tags">
                            <span class="tag"><?php echo esc_html($county); ?></span>
                        </div>
                    </div>
                    <div class="community-card-footer">
                        <div class="event-rating community-rating" data-event-id="community_<?php echo $community['id']; ?>">
                            <div class="stars">
                                <?php 
                                $community_rating = class_exists('TGK_Rating_Tracker') ? TGK_Rating_Tracker::get_average_rating('community_' . $community['id']) : 0;
                                for ($i = 1; $i <= 5; $i++) {
                                    echo '<i class="fas fa-star' . ($i <= $community_rating ? ' active' : '') . '" data-rating="' . $i . '"></i>';
                                }
                                ?>
                            </div>
                            <span class="rating-value"><?php echo number_format($community_rating ?: 0, 1); ?></span>
                            <span class="rating-count">(<?php echo class_exists('TGK_Rating_Tracker') ? TGK_Rating_Tracker::get_rating_count('community_' . $community['id']) : 0; ?>)</span>
                        </div>
                        <div class="card-actions">
                            <a href="<?php echo home_url('/community/' . sanitize_title($community['name']) . '-' . $community['id']); ?>" class="btn btn-primary btn-sm">View Details</a>
                            <span class="views-count" style="color: #cbd5e0; font-size: 0.75rem; font-weight: 600; display: flex; align-items: center; gap: 4px;"><i class="fas fa-eye"></i><?php 
                            $community_views = get_option('tgk_community_views', array());
                            echo isset($community_views[$community['id']]) ? (int) $community_views[$community['id']] : 0;
                            ?> views</span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="pagination-container" style="margin-top: 40px; padding: 30px 0; border-top: 1px solid rgba(255, 255, 255, 0.1);">
                <div class="pagination-info" style="text-align: center; color: #d1d5db; margin-bottom: 20px; font-size: 0.9rem;">
                    <span id="communities-count">Showing <span id="visible-count">0</span> of <span id="total-count">0</span> communities</span>
                </div>
                <div class="pagination-controls" style="display: flex; justify-content: center; align-items: center; gap: 15px; flex-wrap: wrap;">
                    <button id="prev-page" class="pagination-btn" disabled style="padding: 10px 20px; background: rgba(255, 255, 255, 0.1); border: 2px solid rgba(255, 255, 255, 0.2); color: #ffffff; border-radius: 25px; cursor: pointer; transition: all 0.3s ease; font-size: 0.9rem;">
                        <i class="fas fa-chevron-left"></i> Previous
                    </button>
                    <div class="page-numbers" id="page-numbers" style="display: flex; gap: 8px; align-items: center;"></div>
                    <button id="next-page" class="pagination-btn" style="padding: 10px 20px; background: rgba(255, 255, 255, 0.1); border: 2px solid rgba(255, 255, 255, 0.2); color: #ffffff; border-radius: 25px; cursor: pointer; transition: all 0.3s ease; font-size: 0.9rem;">
                        Next <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
            </div>
        </section>

        <!-- Call to Action -->
        <section class="community-cta">
            <div class="cta-content">
                <h2>Can't Find Your Community?</h2>
                <p>Start your own tech community and connect with like-minded individuals</p>
                <button onclick="showCreateCommunityModal()" class="btn btn-primary btn-lg">Create Community</button>
            </div>
        </section>
    </div>
</main>

<!-- Create Community Modal -->
<div id="createCommunityModal" class="modal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5);">
    <div class="modal-content" style="background-color: #16202b; margin: 5% auto; padding: 30px; border-radius: 12px; width: 90%; max-width: 600px; color: white; position: relative;">
        <span class="close" onclick="closeCreateCommunityModal()" style="position: absolute; right: 20px; top: 15px; color: #aaa; font-size: 28px; font-weight: bold; cursor: pointer;">&times;</span>
        <h2 style="color: #ff9900; margin-bottom: 20px;">How to Add Your Community</h2>
        <div style="line-height: 1.6; font-size: 1rem;">
            <p>To add your community to our platform, please email us at:</p>
            <p style="background: rgba(255, 153, 0, 0.1); padding: 15px; border-radius: 8px; border-left: 4px solid #ff9900; margin: 20px 0;">
                <strong style="color: #ff9900;">events@test.com</strong>
            </p>
            <p><strong>Please include the following information:</strong></p>
            <ul style="margin: 15px 0; padding-left: 20px;">
                <li>Community name and description</li>
                <li>Community logo (high quality image)</li>
                <li>Social media links (Twitter, LinkedIn, etc.)</li>
                <li>Total member count</li>
                <li>Primary focus/category (e.g., Web Development, AI, etc.)</li>
                <li>Location/County</li>
            </ul>
            <p style="color: #d1d5db; font-size: 0.9rem; margin-top: 20px;">Once approved, your community will be published on the platform and visible to thousands of tech enthusiasts across Kenya.</p>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Filter functionality
    const filterTabs = document.querySelectorAll('.filter-tab');
    const communityCards = document.querySelectorAll('.community-card');
    const searchInput = document.getElementById('communitySearch');
    const countyFilter = document.getElementById('countyFilter');
    const categoryFilter = document.getElementById('categoryFilter');
    
    // Pagination variables
    let currentPage = 1;
    const communitiesPerPage = 9;
    let filteredCommunities = [];

    filterTabs.forEach(tab => {
        tab.addEventListener('click', function() {
            // Update active tab
            filterTabs.forEach(t => t.classList.remove('active'));
            this.classList.add('active');
            
            const filter = this.dataset.filter;
            if (filter === 'all') {
                categoryFilter.value = 'all';
                countyFilter.value = 'all';
                searchInput.value = '';
            }
            filterCommunities(filter, searchInput.value, countyFilter.value);
        });
    });

    // Search functionality with API
    let searchTimeout;
    searchInput.addEventListener('input', function() {
        const searchValue = this.value;
        
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            performCommunitySearch();
        }, 200);
    });

    // Filter functionality with API
    countyFilter.addEventListener('change', performCommunitySearch);
    categoryFilter.addEventListener('change', performCommunitySearch);

    // Community search function
    function performCommunitySearch() {
        showSpinner();
        
        setTimeout(() => {
            filterCommunities();
            hideSpinner();
        }, 300);
    }
    
    function filterCommunities() {
        const searchTerm = searchInput.value.toLowerCase();
        const category = categoryFilter.value;
        const county = countyFilter.value;
        
        filteredCommunities = [];
        
        communityCards.forEach(card => {
            const cardCategory = card.querySelector('.community-badge').textContent.trim();
            const cardTitle = card.querySelector('h3').textContent.toLowerCase();
            const cardDescription = card.querySelector('p').textContent.toLowerCase();
            const cardCounty = card.querySelector('.tag').textContent.trim();
            
            const matchesCategory = category === 'all' || cardCategory.toLowerCase().includes(category.toLowerCase());
            const matchesSearch = searchTerm === '' || 
                cardTitle.includes(searchTerm) || 
                cardDescription.includes(searchTerm);
            const matchesCounty = county === 'all' || cardCounty.includes(county);
            
            if (matchesCategory && matchesSearch && matchesCounty) {
                filteredCommunities.push(card);
            }
        });
        
        currentPage = 1;
        updatePagination();
    }
    
    // Pagination event listeners
    document.getElementById('prev-page').addEventListener('click', () => {
        if (currentPage > 1) {
            currentPage--;
            updatePagination();
        }
    });
    
    document.getElementById('next-page').addEventListener('click', () => {
        const totalPages = Math.ceil(filteredCommunities.length / communitiesPerPage);
        if (currentPage < totalPages) {
            currentPage++;
            updatePagination();
        }
    });
    
    function updatePagination() {
        const totalPages = Math.ceil(filteredCommunities.length / communitiesPerPage);
        const startIndex = (currentPage - 1) * communitiesPerPage;
        const endIndex = startIndex + communitiesPerPage;
        
        // Hide all cards first
        communityCards.forEach(card => card.style.display = 'none');
        
        // Show only current page cards
        filteredCommunities.slice(startIndex, endIndex).forEach(card => {
            card.style.display = 'block';
            card.style.animation = 'fadeInUp 0.5s ease-out';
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
                pageBtn.style.cssText = 'width: 40px; height: 40px; border: 2px solid rgba(255, 255, 255, 0.2); background: rgba(255, 255, 255, 0.1); color: #ffffff; border-radius: 50%; cursor: pointer; transition: all 0.3s ease; font-size: 0.9rem;';
                if (i === currentPage) {
                    pageBtn.style.background = '#ff9900';
                    pageBtn.style.borderColor = '#ff9900';
                }
                pageBtn.addEventListener('click', () => {
                    currentPage = i;
                    updatePagination();
                });
                pageNumbers.appendChild(pageBtn);
            } else if (i === currentPage - 3 || i === currentPage + 3) {
                const dots = document.createElement('span');
                dots.textContent = '...';
                dots.style.cssText = 'color: #d1d5db; padding: 0 5px;';
                pageNumbers.appendChild(dots);
            }
        }
        
        // Update counts
        document.getElementById('visible-count').textContent = Math.min(endIndex, filteredCommunities.length);
        document.getElementById('total-count').textContent = filteredCommunities.length;
    }
    
    // Spinner functions
    function showSpinner() {
        hideSpinner();
        
        const spinner = document.createElement('div');
        spinner.id = 'community-search-spinner';
        spinner.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Searching communities...';
        spinner.style.cssText = 'text-align: center; color: #ff9900; margin-top: 10px; font-size: 0.9rem;';
        document.querySelector('.filter-controls').appendChild(spinner);
    }
    
    function hideSpinner() {
        const spinner = document.getElementById('community-search-spinner');
        if (spinner) spinner.remove();
    }
    
    // Initialize search
    performCommunitySearch();

    // Initialize rating system
    initRatingSystem();
    
    // Animate stats on scroll
    const observerOptions = {
        threshold: 0.5,
        rootMargin: '0px 0px -100px 0px'
    };

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const statNumbers = entry.target.querySelectorAll('.stat-number');
                statNumbers.forEach(stat => {
                    animateNumber(stat);
                });
            }
        });
    }, observerOptions);

    const heroStats = document.querySelector('.hero-stats');
    if (heroStats) {
        observer.observe(heroStats);
    }

    function animateNumber(element) {
        const target = parseInt(element.textContent.replace(/[^0-9]/g, ''));
        const duration = 2000;
        const step = target / (duration / 16);
        let current = 0;
        
        const timer = setInterval(() => {
            current += step;
            if (current >= target) {
                current = target;
                clearInterval(timer);
            }
            
            const suffix = element.textContent.includes('K') ? 'K+' : '+';
            element.textContent = Math.floor(current) + suffix;
        }, 16);
    }
});

// Join community functionality
function joinCommunity(button) {
    const originalContent = button.innerHTML;
    
    // Show loading state
    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Joining...';
    button.disabled = true;
    
    // Simulate API call
    setTimeout(() => {
        button.innerHTML = '<i class="fas fa-check"></i> Joined!';
        button.classList.remove('btn-outline');
        button.classList.add('btn-success');
        
        // Update member count
        const memberCount = button.closest('.community-card').querySelector('.member-count');
        const currentCount = parseInt(memberCount.textContent.replace(/[^0-9]/g, ''));
        memberCount.textContent = (currentCount + 1) + ' members';
        
        setTimeout(() => {
            button.innerHTML = '<i class="fas fa-users"></i> Member';
            button.disabled = false;
        }, 2000);
    }, 1500);
}

function initRatingSystem() {
    document.querySelectorAll('.community-rating').forEach(ratingContainer => {
        const eventId = ratingContainer.dataset.eventId;
        const stars = ratingContainer.querySelector('.stars');
        
        // Handle star clicks
        stars.querySelectorAll('.fa-star').forEach(star => {
            star.addEventListener('click', () => {
                const rating = star.dataset.rating;
                submitRating(eventId, rating, ratingContainer);
            });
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
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            const ratingValue = container.querySelector('.rating-value');
            const ratingCount = container.querySelector('.rating-count');
            const stars = container.querySelector('.stars');
            
            // Update text values
            if (ratingValue) ratingValue.textContent = data.data.average.toFixed(1);
            if (ratingCount) ratingCount.textContent = `(${data.data.count})`;
            
            // Update star display
            const allStars = container.querySelectorAll('.fa-star');
            allStars.forEach((star, index) => {
                star.classList.remove('active');
                if (index < Math.round(data.data.average)) {
                    star.classList.add('active');
                }
            });
            
            console.log('Updated rating:', data.data.average, 'Count:', data.data.count);
            
            showMessage('Rating submitted successfully!', 'success');
        } else {
            showMessage('Failed to submit rating', 'error');
        }
    })
    .catch(() => showMessage('Error submitting rating', 'error'));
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

function showCreateCommunityModal() {
    document.getElementById('createCommunityModal').style.display = 'block';
}

function closeCreateCommunityModal() {
    document.getElementById('createCommunityModal').style.display = 'none';
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('createCommunityModal');
    if (event.target == modal) {
        modal.style.display = 'none';
    }
}
</script>

<?php get_footer(); ?>
