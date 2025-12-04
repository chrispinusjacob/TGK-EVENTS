# Technology Stack

## Platform

- **WordPress**: Custom theme-based implementation (not a plugin)
- **PHP**: Server-side logic and WordPress integration
- **MySQL**: Database via WordPress (wp_posts, wp_postmeta, wp_options)

## Frontend

- **HTML5**: Semantic markup with accessibility features
- **CSS3**: Custom stylesheets with responsive design
- **JavaScript**: Vanilla JS and jQuery for interactivity
- **Chart.js**: Analytics visualization in admin portal
- **Font Awesome**: Icon library (v6.0.0)

## WordPress Integration

- **Custom Post Types**: `event` post type for events
- **Custom Meta Fields**: Event metadata (date, location, category, tracking codes)
- **WordPress Options API**: Storing communities, subscribers, categories, logs
- **WordPress AJAX**: Real-time updates and API endpoints
- **WordPress Transients**: Caching for performance optimization
- **Custom URL Rewriting**: SEO-friendly event URLs with tracking codes

## Key Libraries & APIs

- WordPress core functions (wp_mail, wp_insert_post, etc.)
- WordPress REST API patterns via AJAX handlers
- Custom PHP classes for business logic

## Architecture Patterns

- **MVC-inspired**: Separation of templates (views), API classes (controllers), and business logic classes
- **AJAX-driven**: Admin portal uses AJAX for real-time updates
- **Transient caching**: Aggressive caching for performance (sitemaps, stats, event data)
- **Batch operations**: Optimized bulk database queries
- **Error logging**: Custom error logger class for debugging

## Common Commands

Since this is a WordPress theme, there are no build commands. Development workflow:

- **Activate theme**: WordPress Admin → Appearance → Themes
- **Clear cache**: Delete transients via WordPress admin or code
- **Flush rewrite rules**: Visit Settings → Permalinks in WordPress admin
- **View error logs**: Admin Portal → Error Logs section
- **Test email**: Admin Portal → Email Notifications → Test Email Config

## Development Notes

- Theme version: `1.0.0.0` (defined as `TGK_THEME_VERSION`)
- No build process - direct PHP/CSS/JS editing
- Assets are versioned using theme version constant
- Use WordPress coding standards for PHP
- Nonce verification required for all AJAX endpoints
- Permission checks (`current_user_can`) on admin operations
