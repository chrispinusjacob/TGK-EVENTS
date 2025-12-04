<?php
if (!defined('ABSPATH')) {
    exit;
}

class EventDetailsApi {
    
    public function __construct() {
        add_action('wp_ajax_get_event_details', [$this, 'getEventDetails']);
        add_action('wp_ajax_nopriv_get_event_details', [$this, 'getEventDetails']);
    }
    
    public function getEventDetails() {
        if (!wp_verify_nonce($_POST['nonce'], 'event_details')) {
            wp_send_json_error('Security check failed');
            return;
        }
        
        $event_id = intval($_POST['event_id']);
        $event = get_post($event_id);
        
        if (!$event || $event->post_type !== 'event') {
            wp_send_json_error('Event not found');
            return;
        }
        
        $event_date = get_post_meta($event_id, 'event_date', true);
        $event_location = get_post_meta($event_id, 'event_location', true);
        $event_category = get_post_meta($event_id, 'event_category', true);
        $event_link = get_post_meta($event_id, 'event_link', true);
        $is_past = $event_date && strtotime($event_date) < time();
        
        $categories = TGK_Category_Manager::get_categories();
        $category_color = '#007bff';
        foreach ($categories as $cat) {
            if ($cat['name'] === $event_category) {
                $category_color = $cat['color'];
                break;
            }
        }
        
        ob_start();
        ?>
        <div class="event-modal-content">
            <?php if (has_post_thumbnail($event_id)): ?>
                <div class="modal-event-image">
                    <?php echo get_the_post_thumbnail($event_id, 'event-hero'); ?>
                </div>
            <?php endif; ?>
            
            <div class="modal-event-info">
                <div class="modal-event-category" style="background-color: <?php echo esc_attr($category_color); ?>;">
                    <?php echo esc_html($event_category); ?>
                </div>
                
                <h2 class="modal-event-title"><?php echo esc_html($event->post_title); ?></h2>
                
                <div class="modal-event-meta">
                    <?php if ($event_date): ?>
                        <div class="modal-meta-item">
                            <i class="fas fa-calendar"></i>
                            <strong>Date:</strong> <?php echo date('F j, Y - g:i A', strtotime($event_date)); ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($event_location): ?>
                        <div class="modal-meta-item">
                            <i class="fas fa-map-marker-alt"></i>
                            <strong>Location:</strong> <?php echo esc_html($event_location); ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="modal-meta-item">
                        <i class="fas fa-user"></i>
                        <strong>Organizer:</strong> <?php echo get_the_author_meta('display_name', $event->post_author); ?>
                    </div>
                </div>
                
                <div class="modal-event-description">
                    <?php echo wpautop($event->post_content); ?>
                </div>
                
                <?php if ($event_link && !$is_past): ?>
                    <div class="modal-event-actions">
                        <a href="<?php echo esc_url($event_link); ?>" target="_blank" class="modal-register-btn">
                            <i class="fas fa-external-link-alt"></i> Register for Event
                        </a>
                    </div>
                <?php elseif ($is_past): ?>
                    <div class="modal-event-actions">
                        <div class="past-event-notice">
                            <i class="fas fa-clock"></i> This event has already passed
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <style>
        .event-modal-content {
            padding: 0;
        }
        
        .modal-event-image {
            height: 250px;
            overflow: hidden;
        }
        
        .modal-event-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .modal-event-info {
            padding: 30px;
        }
        
        .modal-event-category {
            display: inline-block;
            padding: 6px 15px;
            border-radius: 20px;
            color: white;
            font-size: 0.9rem;
            font-weight: 600;
            margin-bottom: 20px;
        }
        
        .modal-event-title {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 25px;
            color: #232F3E;
            line-height: 1.3;
        }
        
        .modal-event-meta {
            margin-bottom: 25px;
        }
        
        .modal-meta-item {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 12px;
            color: #666;
        }
        
        .modal-meta-item i {
            color: #0073aa;
            width: 20px;
            text-align: center;
        }
        
        .modal-event-description {
            line-height: 1.7;
            color: #444;
            margin-bottom: 30px;
        }
        
        .modal-event-actions {
            text-align: center;
        }
        
        .modal-register-btn {
            background: #28a745;
            color: white;
            padding: 15px 30px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: background 0.3s ease;
        }
        
        .modal-register-btn:hover {
            background: #218838;
            color: white;
        }
        
        .past-event-notice {
            background: #f8d7da;
            color: #721c24;
            padding: 15px 20px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        </style>
        <?php
        $html = ob_get_clean();
        
        wp_send_json_success($html);
    }
}

new EventDetailsApi();
?>