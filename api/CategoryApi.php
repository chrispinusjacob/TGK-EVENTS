<?php
if (!defined('ABSPATH')) {
    exit;
}

class CategoryApi {
    
    public function __construct() {
        add_action('wp_ajax_tgk_add_category', [$this, 'addCategory']);
        add_action('wp_ajax_tgk_delete_category', [$this, 'deleteCategory']);
        add_action('wp_ajax_tgk_update_category', [$this, 'updateCategory']);
    }
    
    private function logApiCall($endpoint, $data, $success, $error = null) {
        if (class_exists('MonitoringApi')) {
            $monitoring = new MonitoringApi();
            $monitoring->logApiCall($endpoint, $data, $success, $error);
        }
    }
    
    public function addCategory() {
        try {
            if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'tgk_category_nonce')) {
                $this->logApiCall('tgk_add_category', ['name' => $_POST['name'] ?? ''], false, 'Unauthorized');
                wp_send_json_error('Unauthorized');
                return;
            }
            
            if (empty($_POST['name'])) {
                $this->logApiCall('tgk_add_category', ['name' => ''], false, 'Category name required');
                wp_send_json_error('Category name is required');
                return;
            }
            
            $categories = get_option('tgk_categories', array());
            $new_category = array(
                'id' => uniqid(),
                'name' => html_entity_decode(sanitize_text_field($_POST['name']), ENT_QUOTES, 'UTF-8'),
                'color' => sanitize_hex_color($_POST['color']) ?: '#007bff',
                'created' => current_time('mysql')
            );
            
            $categories[] = $new_category;
            update_option('tgk_categories', $categories);
            
            $this->logApiCall('tgk_add_category', ['name' => $new_category['name']], true);
            wp_send_json_success($new_category);
        } catch (Exception $e) {
            $this->logApiCall('tgk_add_category', ['error' => 'exception'], false, $e->getMessage());
            wp_send_json_error('An error occurred while adding category');
        }
    }
    
    public function deleteCategory() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'tgk_category_nonce')) {
            $this->logApiCall('tgk_delete_category', ['id' => $_POST['id'] ?? ''], false, 'Unauthorized');
            wp_send_json_error('Unauthorized');
            return;
        }
        
        $categories = get_option('tgk_categories', array());
        $category_id = sanitize_text_field($_POST['id']);
        
        $categories = array_filter($categories, function($category) use ($category_id) {
            return $category['id'] !== $category_id;
        });
        
        update_option('tgk_categories', array_values($categories));
        $this->logApiCall('tgk_delete_category', ['id' => $category_id], true);
        wp_send_json_success();
    }
    
    public function updateCategory() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'tgk_category_nonce')) {
            $this->logApiCall('tgk_update_category', ['id' => $_POST['id'] ?? ''], false, 'Unauthorized');
            wp_send_json_error('Unauthorized');
            return;
        }
        
        $categories = get_option('tgk_categories', array());
        $category_id = sanitize_text_field($_POST['id']);
        
        foreach ($categories as &$category) {
            if ($category['id'] === $category_id) {
                $category['name'] = html_entity_decode(sanitize_text_field($_POST['name']), ENT_QUOTES, 'UTF-8');
                $category['color'] = sanitize_hex_color($_POST['color']) ?: '#007bff';
                break;
            }
        }
        
        update_option('tgk_categories', $categories);
        $this->logApiCall('tgk_update_category', ['id' => $category_id, 'name' => $_POST['name']], true);
        wp_send_json_success();
    }
}

new CategoryApi();
?>