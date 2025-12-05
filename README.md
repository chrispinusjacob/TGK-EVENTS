# TGK Events - WordPress Theme

A modern WordPress theme for managing tech events and communities in Kenya. Built with performance, security, and user experience in mind.

## Features

### Event Management
- Create, edit, and manage tech events
- Event categories and filtering
- Location-based search (Kenyan counties)
- Event modes: Online, Physical, Hybrid
- Unique tracking codes for each event
- Event ratings and interest tracking
- SEO-optimized event pages with structured data

### Community Directory
- Tech community listings
- Community interest tracking
- Category-based filtering
- Social media integration

### Email Notifications
- Newsletter subscription system
- Category-based preferences
- Daily and Weekly digest options
- Email campaign management
- Click tracking and analytics
- Secure unsubscribe with HMAC tokens

### Admin Portal
- Real-time dashboard with statistics
- Event management (CRUD operations)
- Subscriber management
- Email campaign tools
- Analytics and reporting
- System monitoring
- Error logging

### Search & Discovery
- Fast autocomplete search with TF-IDF scoring
- Advanced filtering (category, location, date, mode)
- Real-time search suggestions

### Security Features
- CSRF protection with WordPress nonces
- Rate limiting on API endpoints
- Secure token generation for unsubscribe links
- Input sanitization and validation
- SQL injection prevention
- XSS protection

## Installation

1. Upload the theme folder to `/wp-content/themes/`
2. Activate the theme in WordPress Admin → Appearance → Themes
3. The theme will automatically:
   - Register the `event` custom post type
   - Initialize database options
   - Generate SEO sitemap
   - Set up URL rewriting

### Required Pages Setup

After activating the theme, create the following pages in WordPress Admin → Pages → Add New:

| Page Title | Slug |
|------------|------|
| Events | `events` |
| Community | `community` |
| Submit Event | `submit` |
| Track Event | `track` |
| Manage | `manage` |
| Preferences | `preferences` |
| Donate | `donate` |
| Privacy Policy | `privacy` |
| Terms of Service | `terms` |

**Steps to create each page:**
1. Go to WordPress Admin → Pages → Add New
2. Enter the Page Title from the table above
3. Set the slug (Permalink) to match the slug column
4. Leave the Template as "Default Template"
5. Click Publish

**Note:** 
- All pages use the Default Template - the theme automatically applies the correct template based on the page slug
- The homepage uses `index.php` automatically and doesn't require a separate page creation

## URL Structure

### Public Pages
- `/` - Homepage with hero section and featured events
- `/events` - Events listing page
- `/community` - Community directory
- `/submit` - Event submission form
- `/track` - Track event by tracking code
- `/donate` - Donation page
- `/privacy` - Privacy policy
- `/terms` - Terms of service
- `/preferences` - User email preferences

### Single Pages
- `/events/{tracking-code}/{event-slug}/` - Individual event page
- `/community/{community-name}-{id}` - Individual community page

### Admin Pages
- `/manage` - Login page (redirects to admin portal)
- `/portal` or `?portal=1` - Admin portal dashboard (requires authentication)
- `/unsubscribe?email={email}&token={token}` - Email unsubscribe page

### Admin Portal Sections
Once logged in to `/portal`:
- Dashboard - Overview statistics
- Event Management - Create, edit, delete events
- Communities - Manage tech communities
- Subscribers - View and manage newsletter subscribers
- Email Notifications - Send campaigns and view analytics
- Categories - Manage event categories
- Analytics - View detailed analytics and charts
- Error Logs - System error tracking
- Monitoring - API usage and performance monitoring
- Settings - Portal configuration

## Configuration

### Initial Setup

1. Go to Settings → Permalinks and save to flush rewrite rules
2. Access the Admin Portal at `/portal` (requires login)
3. Configure categories in Admin Portal → Categories
4. Set up email preferences in Admin Portal → Email Notifications

### Testing Credentials

For testing the live demo:
- **URL**: http://52.207.235.153/manage
- **Username**: test
- **Password**: @1234

Note: This is a demo environment for testing purposes only.

### Email Configuration

The theme uses WordPress's `wp_mail()` function. For production:
- Install an SMTP plugin (e.g., WP Mail SMTP)
- Configure your email service provider
- Test email delivery in Admin Portal → Email Notifications

## File Structure

```
/
├── api/                    # AJAX endpoint handlers
├── admin-sections/         # Admin portal sections
├── assets/                 # CSS and JavaScript files
├── classes/                # Business logic classes
├── includes/               # WordPress integration utilities
├── pages/                  # Special page templates
├── functions.php           # Theme setup and utilities
├── header.php             # Site header with SEO meta tags
├── footer.php             # Site footer
├── style.css              # Main stylesheet
└── page-*.php             # Page templates
```

## Key Components

### Custom Post Type
- **Event**: Main post type for tech events

### WordPress Options
- `tgk_subscribers` - Newsletter subscribers
- `tgk_communities` - Community directory
- `tgk_categories` - Event categories
- `tgk_interest_log` - Event interest tracking
- `tgk_community_interests` - Community interest tracking
- `tgk_email_logs` - Email campaign logs
- `tgk_api_logs` - API monitoring logs
- `tgk_error_logs` - Error tracking

### Meta Fields (Events)
- `event_date` - Event date and time
- `event_mode` - online/physical/hybrid
- `event_county` - Location (Kenyan county)
- `event_category` - Event category
- `event_link` - Registration/event URL
- `tracking_code` - Unique tracking identifier
- `organizer_email` - Event organizer contact
- `view_count` - Page views
- `interested_count` - Interest clicks
- `event_rating` - Average rating

## API Endpoints

All endpoints use WordPress AJAX (`admin-ajax.php`):

### Public Endpoints
- `search_events` - Search and filter events
- `autocomplete_search` - Fast search suggestions
- `search_communities` - Search communities
- `register_interest` - Track event interest
- `register_community_interest` - Track community interest
- `newsletter_subscribe` - Subscribe to newsletter
- `unsubscribe_email` - Unsubscribe from newsletter

### Admin Endpoints (require authentication)
- `admin_create_event` - Create new event
- `admin_delete_event` - Delete event
- `admin_change_status` - Update event status
- `admin_edit_event` - Edit event details
- `admin_bulk_action` - Bulk operations
- `create_community_ajax` - Create community
- `admin_update_community` - Update community
- `send_email_campaign` - Send email campaign

## Security

### Rate Limiting
- Search: 30 requests/minute per session
- Autocomplete: 60 requests/minute per session
- Unsubscribe: 5 requests/hour per IP

### Token Security
- HMAC-based token generation
- Timing-safe comparison (`hash_equals`)
- Cryptographically secure random bytes
- Secure salt storage

### Input Validation
- Email validation with `is_email()`
- URL validation with `filter_var()`
- Text sanitization with `sanitize_text_field()`
- HTML sanitization with `wp_kses_post()`

## Performance

### Caching
- Transient caching for search results (5 minutes)
- Event data caching (1 hour)
- Sitemap caching (5 minutes)
- Top rated events caching (30 minutes)

### Optimization
- Batch database queries
- Optimized SQL with JOINs
- Lazy loading of images
- Minified assets with versioning

## SEO Features

- Automatic XML sitemap generation
- Structured data (Schema.org)
- Open Graph meta tags
- Twitter Card support
- Canonical URLs
- Custom title optimization
- Meta descriptions
- Google/Bing sitemap ping

## Browser Support

- Chrome (latest)
- Firefox (latest)
- Safari (latest)
- Edge (latest)
- Mobile browsers (iOS Safari, Chrome Mobile)

## Requirements

- WordPress 5.0 or higher
- PHP 7.4 or higher
- MySQL 5.6 or higher

## Development

### Theme Version
Current version: `1.0.0.0` (defined as `TGK_THEME_VERSION`)

### Debugging
- Enable debug mode in Admin Portal → Settings
- View error logs in Admin Portal → Error Logs
- Check API monitoring in Admin Portal → Monitoring

## License

This theme is proprietary software. All rights reserved.

## Support

For support and questions, contact: support@example.com

## Credits

Built with:
- WordPress
- Chart.js for analytics
- Font Awesome for icons
- Powered by Kiro
