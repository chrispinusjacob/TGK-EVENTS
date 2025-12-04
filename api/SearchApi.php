<?php
if (!defined('ABSPATH')) {
    exit;
}

class SearchApi {
    
    public function __construct() {
        // Ensure dependencies are available
        $this->initializeDependencies();
        
        add_action('wp_ajax_search_events', [$this, 'searchEvents']);
        add_action('wp_ajax_nopriv_search_events', [$this, 'searchEvents']);
        add_action('wp_ajax_search_communities', [$this, 'searchCommunities']);
        add_action('wp_ajax_nopriv_search_communities', [$this, 'searchCommunities']);
        add_action('wp_ajax_autocomplete_search', [$this, 'autocompleteSearch']);
        add_action('wp_ajax_nopriv_autocomplete_search', [$this, 'autocompleteSearch']);
    }
    
    private function initializeDependencies() {
        // Ensure search options exist
        if (get_option('tgk_search_logs') === false) {
            add_option('tgk_search_logs', []);
        }
        if (get_option('tgk_search_cache') === false) {
            add_option('tgk_search_cache', []);
        }
        
        // Start session if needed for rate limiting
        if (!session_id() && !headers_sent()) {
            session_start();
        }
    }
    
    public function searchEvents() {
        $start_time = microtime(true);
        
        // Rate limiting with session-based tracking for anonymous users
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        
        // Create unique session identifier
        if (!session_id()) {
            session_start();
        }
        
        $session_id = session_id();
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $session_key = 'search_rate_limit_session_' . md5($session_id . $user_agent);
        
        // Session-based rate limiting (per individual user session)
        $session_requests = get_transient($session_key) ?: 0;
        
        if ($session_requests >= 30) { // 30 requests per minute per session
            $this->logError('Session search rate limit exceeded', ['session' => substr($session_id, 0, 8), 'ip' => $ip]);
            $this->logApiCall('search_events', $_POST, false, 'Session rate limit exceeded', microtime(true) - $start_time);
            
            // Log to monitoring API
            $monitoringApi = new MonitoringApi();
            $monitoringApi->logApiCall('search_events', $_POST, false, 'Rate limit exceeded', round((microtime(true) - $start_time) * 1000));
            
            wp_send_json_error('Rate limit exceeded. Please wait before searching again.');
            return;
        }
        
        set_transient($session_key, $session_requests + 1, 60);
        
        // IP-based rate limiting (higher limit for shared IPs)
        $ip_key = 'search_rate_limit_ip_' . md5($ip);
        $ip_requests = get_transient($ip_key) ?: 0;
        
        if ($ip_requests >= 100) { // 100 requests per minute per IP (for shared connections)
            $this->logError('IP search rate limit exceeded', ['ip' => $ip]);
            $this->logApiCall('search_events', $_POST, false, 'IP rate limit exceeded', microtime(true) - $start_time);
            wp_send_json_error('Rate limit exceeded. Please wait before searching again.');
            return;
        }
        
        set_transient($ip_key, $ip_requests + 1, 60);
        
        // Input validation and sanitization
        try {
            $search_term = $this->validateSearchTerm($_POST['search'] ?? '');
            $category = $this->validateCategory($_POST['category'] ?? '');
            $county = $this->validateCounty($_POST['county'] ?? '');
            $mode = $this->validateMode($_POST['mode'] ?? '');
            $time_filter = $this->validateTimeFilter($_POST['time_filter'] ?? '');
        } catch (Exception $e) {
            $this->logError('Search validation failed', ['error' => $e->getMessage(), 'data' => $_POST]);
            $this->logApiCall('search_events', $_POST, false, $e->getMessage(), microtime(true) - $start_time);
            
            // Log to monitoring API
            $monitoringApi = new MonitoringApi();
            $monitoringApi->logApiCall('search_events', $_POST, false, $e->getMessage(), round((microtime(true) - $start_time) * 1000));
            
            wp_send_json_error($e->getMessage());
            return;
        }
        
        $args = [
            'post_type' => 'event',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'orderby' => 'date',
            'order' => 'DESC'
        ];
        
        // Add search query
        if (!empty($search_term)) {
            $args['s'] = $search_term;
        }
        
        $events = get_posts($args);
        $filtered_events = [];
        
        foreach ($events as $event) {
            $event_category = get_post_meta($event->ID, 'event_category', true);
            $event_county = get_post_meta($event->ID, 'event_county', true) ?: 'Nairobi';
            $event_mode = get_post_meta($event->ID, 'event_mode', true) ?: 'physical';
            $event_date = get_post_meta($event->ID, 'event_date', true);
            $event_timestamp = $event_date ? strtotime($event_date) : 0;
            $now = time();
            
            // Apply filters
            if (!empty($category) && $event_category !== $category) continue;
            if (!empty($county) && $event_county !== $county) continue;
            if (!empty($mode) && $event_mode !== $mode) continue;
            
            // Time filter
            if (!empty($time_filter) && $time_filter !== 'all') {
                $event_timestamp = $event_date ? strtotime($event_date) : 0;
                $now = time();
                
                switch ($time_filter) {
                    case 'today':
                        $today_start = strtotime('today');
                        $today_end = strtotime('tomorrow') - 1;
                        if ($event_timestamp < $today_start || $event_timestamp > $today_end) continue 2;
                        break;
                    case 'week':
                        $week_start = strtotime('monday this week');
                        $week_end = strtotime('sunday this week') + 86399;
                        if ($event_timestamp < $week_start || $event_timestamp > $week_end) continue 2;
                        break;
                    case 'month':
                        $month_start = strtotime('first day of this month');
                        $month_end = strtotime('last day of this month') + 86399;
                        if ($event_timestamp < $month_start || $event_timestamp > $month_end) continue 2;
                        break;
                    case 'upcoming':
                        if ($event_timestamp < $now) continue 2;
                        break;
                    case 'past':
                        if ($event_timestamp >= $now) continue 2;
                        break;
                }
            }
            
            // Additional fuzzy search on content (with XSS protection)
            if (!empty($search_term)) {
                $content = wp_strip_all_tags(strtolower($event->post_title . ' ' . $event->post_content . ' ' . $event_category . ' ' . $event_county));
                if (!$this->fuzzyMatch(strtolower($search_term), $content)) continue;
            }
            
            // Highlight search terms
            $highlighted_title = $event->post_title;
            $highlighted_content = wp_trim_words($event->post_content, 20);
            
            if (!empty($search_term)) {
                $highlighted_title = $this->highlightKeywords($event->post_title, $search_term);
                $highlighted_content = $this->highlightKeywords(wp_trim_words($event->post_content, 20), $search_term);
            }
            
            $filtered_events[] = [
                'id' => $event->ID,
                'title' => $highlighted_title,
                'content' => $highlighted_content,
                'category' => $event_category,
                'county' => $event_county,
                'mode' => $event_mode,
                'date' => $event_date,
                'timestamp' => $event_timestamp,
                'is_past' => $event_timestamp > 0 && $event_timestamp < $now,
                'permalink' => get_permalink($event->ID),
                'thumbnail' => get_the_post_thumbnail_url($event->ID, 'event-card'),
                'rating' => class_exists('TGK_Rating_Tracker') ? TGK_Rating_Tracker::get_average_rating($event->ID) : 0,
                'views' => class_exists('TGK_ViewRecorder') ? (new TGK_ViewRecorder())->get_views($event->ID) : 0
            ];
        }
        
        // Log successful API call
        $this->logApiCall('search_events', $_POST, true, null, microtime(true) - $start_time);
        
        // Log to monitoring API
        $monitoringApi = new MonitoringApi();
        $monitoringApi->logApiCall('search_events', $_POST, true, null, round((microtime(true) - $start_time) * 1000));
        
        wp_send_json_success([
            'events' => $filtered_events,
            'total' => count($filtered_events)
        ]);
    }
    
    private function validateSearchTerm($term) {
        $term = sanitize_text_field($term);
        if (strlen($term) > 100) {
            throw new Exception('Search term too long');
        }
        // Remove potentially dangerous characters
        $term = preg_replace('/[<>"\'\/\\\[\]]/', '', $term);
        return $term;
    }
    
    private function validateCategory($category) {
        $category = sanitize_text_field($category);
        if (!empty($category)) {
            $valid_categories = array_column(TGK_Category_Manager::get_categories(), 'name');
            if (!in_array($category, $valid_categories)) {
                throw new Exception('Invalid category');
            }
        }
        return $category;
    }
    
    private function validateCounty($county) {
        $county = sanitize_text_field($county);
        if (!empty($county) && !KenyanCounties::exists($county)) {
            throw new Exception('Invalid county');
        }
        return $county;
    }
    
    private function validateMode($mode) {
        $mode = sanitize_text_field($mode);
        $valid_modes = ['online', 'physical', 'hybrid'];
        if (!empty($mode) && !in_array($mode, $valid_modes)) {
            throw new Exception('Invalid mode');
        }
        return $mode;
    }
    
    private function validateTimeFilter($filter) {
        $filter = sanitize_text_field($filter);
        $valid_filters = ['all', 'today', 'week', 'month', 'upcoming', 'past'];
        if (!empty($filter) && !in_array($filter, $valid_filters)) {
            throw new Exception('Invalid time filter');
        }
        return $filter;
    }
    
    private function logError($message, $data = []) {
        $logs = get_option('tgk_error_logs', []);
        $logs[] = [
            'timestamp' => current_time('mysql'),
            'message' => $message,
            'data' => $data,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ];
        
        // Keep only last 100 errors
        if (count($logs) > 100) {
            $logs = array_slice($logs, -100);
        }
        
        update_option('tgk_error_logs', $logs);
    }
    
    private function logApiCall($endpoint, $data, $success, $error = null, $response_time = null) {
        $log_entry = [
            'timestamp' => current_time('mysql'),
            'endpoint' => $endpoint,
            'data' => json_encode($data),
            'success' => $success,
            'error' => $error,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'response_time' => round($response_time * 1000), // Convert to milliseconds
            'status' => $success ? 'success' : 'error'
        ];
        
        $logs = get_option('tgk_api_logs', []);
        array_unshift($logs, $log_entry);
        
        // Keep only last 100 logs
        if (count($logs) > 100) {
            $logs = array_slice($logs, 0, 100);
        }
        
        update_option('tgk_api_logs', $logs);
    }
    
    private function fuzzyMatch($needle, $haystack) {
        if (!$needle || !$haystack) return false;
        
        // Escape special regex characters
        $needle = preg_quote($needle, '/');
        
        // Direct substring match
        if (strpos($haystack, $needle) !== false) return true;
        
        // Split search term into words and check each
        $words = array_filter(explode(' ', trim($needle)));
        foreach ($words as $word) {
            $word = preg_quote($word, '/');
            if (strpos($haystack, $word) === false) return false;
        }
        
        return true;
    }
    
    public function searchCommunities() {
        $start_time = microtime(true);
        
        // Rate limiting (same as events)
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        
        if (!session_id()) {
            session_start();
        }
        
        $session_id = session_id();
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $session_key = 'search_rate_limit_session_' . md5($session_id . $user_agent);
        
        $session_requests = get_transient($session_key) ?: 0;
        
        if ($session_requests >= 30) {
            $this->logError('Community search rate limit exceeded', ['session' => substr($session_id, 0, 8), 'ip' => $ip]);
            $this->logApiCall('search_communities', $_POST, false, 'Session rate limit exceeded', microtime(true) - $start_time);
            wp_send_json_error('Rate limit exceeded. Please wait before searching again.');
            return;
        }
        
        set_transient($session_key, $session_requests + 1, 60);
        
        // Input validation
        try {
            $search_term = $this->validateSearchTerm($_POST['search'] ?? '');
            $category = sanitize_text_field($_POST['category'] ?? '');
            $county = $this->validateCounty($_POST['county'] ?? '');
        } catch (Exception $e) {
            $this->logError('Community search validation failed', ['error' => $e->getMessage(), 'data' => $_POST]);
            $this->logApiCall('search_communities', $_POST, false, $e->getMessage(), microtime(true) - $start_time);
            wp_send_json_error($e->getMessage());
            return;
        }
        
        // Get communities from database
        $stored_communities = get_option('tgk_communities', array());
        $filtered_communities = [];
        
        foreach ($stored_communities as $community) {
            $community_name = $community['community_name'] ?? $community['name'] ?? '';
            $community_description = $community['community_description'] ?? $community['description'] ?? '';
            $community_category = $community['community_category'] ?? $community['category'] ?? 'General';
            $community_county = $community['community_county'] ?? $community['county'] ?? 'Nairobi';
            
            // Apply filters
            if (!empty($category) && $category !== 'all' && stripos($community_category, $category) === false) continue;
            if (!empty($county) && $county !== 'all' && stripos($community_county, $county) === false) continue;
            
            // Fuzzy search on content
            if (!empty($search_term)) {
                $content = wp_strip_all_tags(strtolower($community_name . ' ' . $community_description . ' ' . $community_category));
                if (!$this->fuzzyMatch(strtolower($search_term), $content)) continue;
            }
            
            $filtered_communities[] = [
                'id' => $community['id'] ?? uniqid(),
                'name' => $community_name,
                'description' => $community_description,
                'category' => $community_category,
                'county' => $community_county
            ];
        }
        
        // Log successful API call
        $this->logApiCall('search_communities', $_POST, true, null, microtime(true) - $start_time);
        
        wp_send_json_success([
            'communities' => $filtered_communities,
            'total' => count($filtered_communities)
        ]);
    }
    
    private function highlightKeywords($text, $keywords) {
        if (empty($keywords) || empty($text)) {
            return $text;
        }
        
        $words = array_filter(explode(' ', trim($keywords)));
        foreach ($words as $word) {
            $word = preg_quote($word, '/');
            $text = preg_replace('/(' . $word . ')/i', '<mark style="background: #ffeb3b; padding: 1px 2px; border-radius: 2px;">$1</mark>', $text);
        }
        
        return $text;
    }
    
    /**
     * Fast autocomplete search with TF-IDF-like relevance scoring
     * Returns suggestions as user types
     */
    public function autocompleteSearch() {
        $start_time = microtime(true);
        
        // Aggressive rate limiting for autocomplete (more frequent calls)
        if (!session_id()) {
            session_start();
        }
        
        $session_id = session_id();
        $session_key = 'autocomplete_rate_limit_' . md5($session_id);
        $requests = get_transient($session_key) ?: 0;
        
        if ($requests >= 60) { // 60 requests per minute
            wp_send_json_error('Rate limit exceeded');
            return;
        }
        
        set_transient($session_key, $requests + 1, 60);
        
        // Validate input
        $query = sanitize_text_field($_POST['query'] ?? '');
        $query = trim($query);
        
        if (strlen($query) < 2) {
            wp_send_json_success(['suggestions' => []]);
            return;
        }
        
        if (strlen($query) > 50) {
            wp_send_json_error('Query too long');
            return;
        }
        
        // Check cache first (5 minute cache)
        $cache_key = 'autocomplete_' . md5(strtolower($query));
        $cached = get_transient($cache_key);
        
        if ($cached !== false) {
            wp_send_json_success(['suggestions' => $cached, 'cached' => true]);
            return;
        }
        
        // Build search index with TF-IDF scoring
        $suggestions = $this->buildAutocompleteIndex($query);
        
        // Cache results
        set_transient($cache_key, $suggestions, 5 * MINUTE_IN_SECONDS);
        
        $response_time = round((microtime(true) - $start_time) * 1000);
        
        wp_send_json_success([
            'suggestions' => $suggestions,
            'cached' => false,
            'response_time' => $response_time
        ]);
    }
    
    /**
     * Build autocomplete index with TF-IDF-like scoring
     */
    private function buildAutocompleteIndex($query) {
        global $wpdb;
        
        $query_lower = strtolower($query);
        $query_words = array_filter(explode(' ', $query_lower));
        
        // Get all published events with minimal data
        $events = $wpdb->get_results($wpdb->prepare(
            "SELECT p.ID, p.post_title, p.post_content, p.post_date,
                    MAX(CASE WHEN pm.meta_key = 'event_category' THEN pm.meta_value END) as category,
                    MAX(CASE WHEN pm.meta_key = 'event_county' THEN pm.meta_value END) as county,
                    MAX(CASE WHEN pm.meta_key = 'event_date' THEN pm.meta_value END) as event_date,
                    MAX(CASE WHEN pm.meta_key = 'view_count' THEN pm.meta_value END) as views
             FROM {$wpdb->posts} p
             LEFT JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
             WHERE p.post_type = 'event' 
             AND p.post_status = 'publish'
             AND (LOWER(p.post_title) LIKE %s 
                  OR LOWER(p.post_content) LIKE %s
                  OR pm.meta_value LIKE %s)
             GROUP BY p.ID
             ORDER BY p.post_date DESC
             LIMIT 50",
            '%' . $wpdb->esc_like($query_lower) . '%',
            '%' . $wpdb->esc_like($query_lower) . '%',
            '%' . $wpdb->esc_like($query_lower) . '%'
        ));
        
        $scored_results = [];
        $total_docs = count($events);
        
        if ($total_docs === 0) {
            return [];
        }
        
        // Calculate document frequency for each query word
        $doc_freq = [];
        foreach ($query_words as $word) {
            $doc_freq[$word] = 0;
            foreach ($events as $event) {
                $doc_text = strtolower($event->post_title . ' ' . $event->post_content . ' ' . $event->category . ' ' . $event->county);
                if (strpos($doc_text, $word) !== false) {
                    $doc_freq[$word]++;
                }
            }
        }
        
        // Score each event using TF-IDF-like algorithm
        foreach ($events as $event) {
            $doc_text = strtolower($event->post_title . ' ' . $event->post_content . ' ' . $event->category . ' ' . $event->county);
            $title_text = strtolower($event->post_title);
            
            $score = 0;
            
            foreach ($query_words as $word) {
                // Term Frequency (TF) - count occurrences in document
                $tf = substr_count($doc_text, $word);
                
                // Inverse Document Frequency (IDF)
                $idf = $doc_freq[$word] > 0 ? log($total_docs / $doc_freq[$word]) : 0;
                
                // TF-IDF score
                $tfidf = $tf * $idf;
                
                // Boost score if word appears in title (title is more important)
                if (strpos($title_text, $word) !== false) {
                    $tfidf *= 3;
                }
                
                // Boost score if word appears at start of title
                if (strpos($title_text, $word) === 0) {
                    $tfidf *= 2;
                }
                
                // Boost score for exact phrase match
                if (strpos($doc_text, $query_lower) !== false) {
                    $tfidf *= 2;
                }
                
                $score += $tfidf;
            }
            
            // Boost recent events
            $days_old = (time() - strtotime($event->post_date)) / 86400;
            $recency_boost = max(0, 1 - ($days_old / 365)); // Decay over a year
            $score *= (1 + $recency_boost);
            
            // Boost popular events (by views)
            $views = intval($event->views ?? 0);
            if ($views > 0) {
                $popularity_boost = log($views + 1) / 10;
                $score *= (1 + $popularity_boost);
            }
            
            // Check if event is upcoming
            $is_upcoming = false;
            if ($event->event_date) {
                $event_timestamp = strtotime($event->event_date);
                $is_upcoming = $event_timestamp > time();
            }
            
            // Boost upcoming events
            if ($is_upcoming) {
                $score *= 1.5;
            }
            
            $scored_results[] = [
                'id' => $event->ID,
                'title' => $event->post_title,
                'category' => $event->category ?? 'General',
                'county' => $event->county ?? 'Nairobi',
                'date' => $event->event_date,
                'is_upcoming' => $is_upcoming,
                'score' => $score,
                'type' => 'event'
            ];
        }
        
        // Sort by score (highest first)
        usort($scored_results, function($a, $b) {
            return $b['score'] <=> $a['score'];
        });
        
        // Return top 10 suggestions
        return array_slice($scored_results, 0, 10);
    }
    
    /**
     * Build autocomplete index for communities with TF-IDF scoring
     */
    private function buildCommunityAutocompleteIndex($query) {
        $query_lower = strtolower($query);
        $query_words = array_filter(explode(' ', $query_lower));
        
        // Get communities from options
        $communities = get_option('tgk_communities', []);
        
        if (empty($communities)) {
            return [];
        }
        
        $scored_results = [];
        $total_docs = count($communities);
        
        // Calculate document frequency for each query word
        $doc_freq = [];
        foreach ($query_words as $word) {
            $doc_freq[$word] = 0;
            foreach ($communities as $community) {
                $name = strtolower($community['community_name'] ?? $community['name'] ?? '');
                $description = strtolower($community['community_description'] ?? $community['description'] ?? '');
                $category = strtolower($community['community_category'] ?? $community['category'] ?? '');
                $doc_text = $name . ' ' . $description . ' ' . $category;
                
                if (strpos($doc_text, $word) !== false) {
                    $doc_freq[$word]++;
                }
            }
        }
        
        // Score each community using TF-IDF
        foreach ($communities as $community) {
            $name = strtolower($community['community_name'] ?? $community['name'] ?? '');
            $description = strtolower($community['community_description'] ?? $community['description'] ?? '');
            $category = strtolower($community['community_category'] ?? $community['category'] ?? '');
            $county = $community['community_county'] ?? $community['county'] ?? 'Nairobi';
            $doc_text = $name . ' ' . $description . ' ' . $category;
            
            $score = 0;
            
            foreach ($query_words as $word) {
                // Term Frequency
                $tf = substr_count($doc_text, $word);
                
                // Inverse Document Frequency
                $idf = $doc_freq[$word] > 0 ? log($total_docs / $doc_freq[$word]) : 0;
                
                // TF-IDF score
                $tfidf = $tf * $idf;
                
                // Boost if word appears in name (name is most important)
                if (strpos($name, $word) !== false) {
                    $tfidf *= 4;
                }
                
                // Boost if word appears at start of name
                if (strpos($name, $word) === 0) {
                    $tfidf *= 2;
                }
                
                // Boost for exact phrase match
                if (strpos($doc_text, $query_lower) !== false) {
                    $tfidf *= 2;
                }
                
                $score += $tfidf;
            }
            
            // Boost by member count if available
            $member_count = intval($community['member_count'] ?? 0);
            if ($member_count > 0) {
                $popularity_boost = log($member_count + 1) / 10;
                $score *= (1 + $popularity_boost);
            }
            
            $scored_results[] = [
                'id' => $community['id'] ?? uniqid(),
                'name' => $community['community_name'] ?? $community['name'] ?? 'Unknown',
                'category' => $community['community_category'] ?? $community['category'] ?? 'General',
                'county' => $county,
                'member_count' => $member_count,
                'score' => $score,
                'type' => 'community'
            ];
        }
        
        // Sort by score (highest first)
        usort($scored_results, function($a, $b) {
            return $b['score'] <=> $a['score'];
        });
        
        // Return top 10 suggestions
        return array_slice($scored_results, 0, 10);
    }
}

// Add AJAX handler for frontend error logging
add_action('wp_ajax_log_search_error', 'handle_search_error_logging');
add_action('wp_ajax_nopriv_log_search_error', 'handle_search_error_logging');

function handle_search_error_logging() {
    $error = sanitize_text_field($_POST['error'] ?? 'Unknown error');
    $context = sanitize_text_field($_POST['context'] ?? 'search');
    
    if (class_exists('TGK_Error_Logger')) {
        TGK_Error_Logger::log_error($error, [
            'context' => $context,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ]);
    }
    
    wp_send_json_success('Error logged');
}

new SearchApi();
?>