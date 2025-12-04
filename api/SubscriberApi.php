<?php
if (!defined('ABSPATH')) {
    exit;
}

class SubscriberApi {
    
    public function __construct() {
        add_action('wp_ajax_admin_edit_subscriber', [$this, 'editSubscriber']);
        add_action('wp_ajax_admin_delete_subscriber', [$this, 'deleteSubscriber']);
        add_action('wp_ajax_admin_add_subscriber', [$this, 'addSubscriber']);
        add_action('wp_ajax_update_subscriber', [$this, 'updateSubscriber']);
        add_action('wp_ajax_delete_subscriber', [$this, 'deleteSubscriberByIndex']);
        add_action('wp_ajax_export_subscribers', [$this, 'exportSubscribers']);
        add_action('wp_ajax_import_subscribers', [$this, 'importSubscribers']);
    }
    
    public function editSubscriber() {
        if (!$this->verifyNonce() || !$this->checkPermissions()) {
            return;
        }
        
        $subscriber_id = intval($_POST['subscriber_id']);
        $email = sanitize_email($_POST['email']);
        
        if (!is_email($email)) {
            $this->sendResponse(false, 'Invalid email address');
            return;
        }
        
        $this->sendResponse(true, 'Subscriber "' . esc_html($email) . '" updated successfully');
    }
    
    public function deleteSubscriber() {
        if (!$this->verifyNonce() || !$this->checkPermissions()) {
            return;
        }
        
        $subscriber_id = intval($_POST['subscriber_id']);
        $subscriber_email = get_post_meta($subscriber_id, 'subscriber_email', true);
        
        if (wp_delete_post($subscriber_id, true)) {
            $this->sendResponse(true, 'Subscriber "' . esc_html($subscriber_email) . '" removed successfully');
        } else {
            $this->sendResponse(false, 'Failed to remove subscriber');
        }
    }
    
    public function addSubscriber() {
        if (!$this->verifyNonce() || !$this->checkPermissions()) {
            return;
        }
        
        $email = sanitize_email($_POST['email']);
        
        if (!is_email($email)) {
            $this->sendResponse(false, 'Invalid email address');
            return;
        }
        
        $this->sendResponse(true, 'Subscriber "' . esc_html($email) . '" added successfully');
    }
    
    public function updateSubscriber() {
        if (!wp_verify_nonce($_POST['nonce'], 'admin_portal_action')) {
            wp_send_json_error('Security check failed');
            return;
        }
        
        $index = intval($_POST['index']);
        $email = sanitize_email($_POST['email']);
        $categories = $_POST['categories'] ?? '';
        $frequency = sanitize_text_field($_POST['frequency']);
        $status = sanitize_text_field($_POST['status']);
        
        if (!is_email($email)) {
            wp_send_json_error('Invalid email address');
            return;
        }
        
        // Handle categories properly - decode HTML entities and split by semicolon instead of comma
        $category_array = [];
        if (!empty($categories)) {
            if (is_array($categories)) {
                $category_array = array_map(function($cat) {
                    return html_entity_decode(trim($cat), ENT_QUOTES, 'UTF-8');
                }, $categories);
            } else {
                $category_array = array_map(function($cat) {
                    return html_entity_decode(trim($cat), ENT_QUOTES, 'UTF-8');
                }, explode(';', $categories));
            }
        }
        
        $subscribers = get_option('tgk_subscribers', []);
        
        if (isset($subscribers[$index])) {
            $subscribers[$index]['email'] = $email;
            $subscribers[$index]['categories'] = $category_array;
            $subscribers[$index]['frequency'] = $frequency;
            $subscribers[$index]['status'] = $status;
            
            update_option('tgk_subscribers', $subscribers);
            wp_send_json_success('Subscriber updated successfully');
        } else {
            wp_send_json_error('Subscriber not found');
        }
    }
    
    public function deleteSubscriberByIndex() {
        if (!wp_verify_nonce($_POST['nonce'], 'admin_portal_action')) {
            wp_send_json_error('Security check failed');
            return;
        }
        
        $index = intval($_POST['index']);
        $subscribers = get_option('tgk_subscribers', []);
        
        if (isset($subscribers[$index])) {
            array_splice($subscribers, $index, 1);
            update_option('tgk_subscribers', $subscribers);
            wp_send_json_success('Subscriber deleted successfully');
        } else {
            wp_send_json_error('Subscriber not found');
        }
    }
    
    private function verifyNonce() {
        if (!wp_verify_nonce($_POST['nonce'], 'admin_portal_action')) {
            $this->sendResponse(false, 'Security check failed');
            return false;
        }
        return true;
    }
    
    private function checkPermissions() {
        if (!current_user_can('edit_posts')) {
            $this->sendResponse(false, 'Insufficient permissions');
            return false;
        }
        return true;
    }
    
    public function exportSubscribers() {
        if (!wp_verify_nonce($_POST['nonce'], 'admin_portal_action')) {
            wp_send_json_error('Security check failed');
            return;
        }
        
        $subscribers = get_option('tgk_subscribers', []);
        
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="subscribers.csv"');
        
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Email', 'Categories', 'Frequency', 'Status', 'Date']);
        
        foreach ($subscribers as $subscriber) {
            fputcsv($output, [
                $subscriber['email'],
                implode(';', $subscriber['categories'] ?? []),
                $subscriber['frequency'] ?? 'weekly',
                $subscriber['status'] ?? 'active',
                $subscriber['date'] ?? date('Y-m-d H:i:s')
            ]);
        }
        
        fclose($output);
        exit;
    }
    
    public function importSubscribers() {
        if (!wp_verify_nonce($_POST['nonce'], 'admin_portal_action')) {
            wp_send_json_error('Security check failed');
            return;
        }
        
        if (!isset($_FILES['csv_file'])) {
            wp_send_json_error('No file uploaded');
            return;
        }
        
        $file = $_FILES['csv_file']['tmp_name'];
        $subscribers = get_option('tgk_subscribers', []);
        $imported = 0;
        
        if (($handle = fopen($file, 'r')) !== FALSE) {
            $header = fgetcsv($handle);
            
            while (($data = fgetcsv($handle)) !== FALSE) {
                if (count($data) >= 1 && is_email($data[0])) {
                    $email = sanitize_email($data[0]);
                    $categories = isset($data[1]) ? explode(';', $data[1]) : [];
                    $frequency = isset($data[2]) ? sanitize_text_field($data[2]) : 'weekly';
                    $status = isset($data[3]) ? sanitize_text_field($data[3]) : 'active';
                    $date = isset($data[4]) ? sanitize_text_field($data[4]) : current_time('mysql');
                    
                    $exists = false;
                    foreach ($subscribers as $existing) {
                        if ($existing['email'] === $email) {
                            $exists = true;
                            break;
                        }
                    }
                    
                    if (!$exists) {
                        $subscribers[] = [
                            'email' => $email,
                            'categories' => $categories,
                            'frequency' => $frequency,
                            'status' => $status,
                            'date' => $date
                        ];
                        $imported++;
                    }
                }
            }
            fclose($handle);
        }
        
        update_option('tgk_subscribers', $subscribers);
        wp_send_json_success(['count' => $imported]);
    }
    
    private function sendResponse($success, $message) {
        wp_die(json_encode(['success' => $success, 'data' => $message]));
    }
}

new SubscriberApi();
?>