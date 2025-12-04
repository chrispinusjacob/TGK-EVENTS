# Project Structure

## Root Level Files

- `index.php` - Theme entry point (includes landingpage.php)
- `functions.php` - Theme setup, hooks, utilities, SEO functions
- `style.css` - Main theme stylesheet with theme metadata
- `header.php` - Site header with navigation and SEO meta tags
- `footer.php` - Site footer
- `404.php` - 404 error page template

## Page Templates

Located in root directory with `page-` prefix:

- `page-community.php` - Community directory listing
- `page-donate.php` - Donation page
- `page-manage.php` - User management/login
- `page-preferences.php` - User preferences
- `page-privacy.php` - Privacy policy
- `page-submit.php` - Event submission form
- `page-terms.php` - Terms of service
- `page-track.php` - Event tracking page

## Single Templates

- `single-event.php` - Individual event detail page
- `single-community.php` - Individual community page

## Section Components

Reusable page sections in root:

- `herosection.php` - Homepage hero section
- `aboutsection.php` - About section
- `eventsection.php` - Events listing section
- `communitysection.php` - Communities section
- `faqSection.php` - FAQ accordion section
- `landingpage.php` - Homepage composition

## `/pages/` Directory

Special page templates:

- `admin-portal.php` - Main admin dashboard (requires authentication)
- `eventpage.php` - Events archive page
- `unsubscribe.php` - Email unsubscribe handler

## `/admin-sections/` Directory

Admin portal sections (included in admin-portal.php):

- `dashboard.php` - Dashboard overview
- `event-management.php` - Event CRUD operations
- `communities.php` - Community management
- `subscribers.php` - Subscriber management
- `email-notifications.php` - Email campaign management
- `categories.php` - Category management
- `analytics.php` - Analytics and reporting
- `error-logs.php` - Error log viewer
- `monitoring.php` - System monitoring
- `settings.php` - Platform settings

## `/api/` Directory

AJAX endpoint handlers (WordPress AJAX actions):

- `EventManagementApi.php` - Event CRUD operations
- `EventSubmissionApi.php` - Public event submission
- `EventDetailsApi.php` - Event detail retrieval
- `EventTrackingApi.php` - Event view/interest tracking
- `CommunityApi.php` - Community operations
- `SubscriberApi.php` - Subscription management
- `EmailCampaignApi.php` - Email campaign operations
- `EmailTrackingApi.php` - Email open/click tracking
- `CategoryApi.php` - Category operations
- `AnalyticsApi.php` - Analytics data
- `DashboardApi.php` - Dashboard stats
- `ChartApi.php` - Chart data generation
- `SearchApi.php` - Search functionality
- `RatingApi.php` - Event ratings
- `SettingsApi.php` - Settings management
- `ErrorLogApi.php` - Error log operations
- `MonitoringApi.php` - System monitoring
- `ViewRecorder.php` - Page view tracking

## `/classes/` Directory

Business logic and utility classes:

- `EmailManager.php` - Email sending and templates
- `EmailTemplates.php` - Email template generation
- `SubscriptionManager.php` - Subscription logic
- `UnsubscribeManager.php` - Unsubscribe handling
- `CategoryManager.php` - Category management logic
- `InterestTracker.php` - User interest tracking
- `RatingTracker.php` - Event rating system
- `ErrorLogger.php` - Error logging utility
- `ApiMonitor.php` - API performance monitoring
- `PerformanceOptimizer.php` - Performance optimization
- `OptimizedEventProcessor.php` - Event processing optimization
- `KenyanCounties.php` - Kenya counties data

## `/assets/` Directory

Static assets (CSS/JS):

- `header.css`, `footer.css` - Layout styles
- `herosection.css`, `aboutsection.css`, etc. - Section-specific styles
- `admin-base.css`, `dashboard.css` - Admin portal styles
- `main.js` - Main JavaScript functionality
- `admin-dashboard.js` - Admin portal JavaScript
- `typewriter.js` - Typewriter effect
- `faq.js` - FAQ accordion functionality

## `/includes/` Directory

WordPress integration utilities:

- `event-url-rewrite.php` - Custom URL rewriting for events

## Naming Conventions

- **Page templates**: `page-{name}.php`
- **Single templates**: `single-{post-type}.php`
- **API classes**: `{Feature}Api.php` with class name matching filename
- **Business classes**: `TGK_{ClassName}` prefix (e.g., `TGK_Email_Manager`)
- **CSS files**: `{section-name}.css` matching PHP component
- **AJAX actions**: `wp_ajax_{action_name}` and `wp_ajax_nopriv_{action_name}`
- **Meta keys**: `event_{field}` for event metadata
- **Options**: `tgk_{option_name}` for WordPress options
- **Transients**: `{feature}_{id}` for cache keys

## Data Storage Patterns

- **Events**: WordPress posts with `post_type = 'event'`
- **Event metadata**: Post meta (event_date, event_mode, event_county, etc.)
- **Communities**: Serialized array in `tgk_communities` option
- **Subscribers**: Serialized array in `tgk_subscribers` option
- **Categories**: Serialized array in `tgk_categories` option
- **Logs**: Serialized arrays in options (tgk_error_logs, tgk_email_logs, etc.)
- **Cache**: WordPress transients with TTL

## Security Patterns

- All AJAX endpoints verify nonces
- Permission checks using `current_user_can()`
- Input sanitization: `sanitize_text_field()`, `esc_url_raw()`, `wp_kses_post()`
- Output escaping: `esc_html()`, `esc_attr()`, `esc_url()`
- File upload validation with MIME type and extension checks
- SQL queries use `$wpdb->prepare()` for parameterization
