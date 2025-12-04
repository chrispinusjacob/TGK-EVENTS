<?php
class TGK_Category_Manager {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->init_hooks();
        $this->init_default_categories();
    }
    
    private function init_hooks() {
        // Remove CategoryManager hooks since CategoryApi handles them
    }
    
    private function init_default_categories() {
        if (!get_option('tgk_categories_initialized') && empty($this->get_categories())) {
            $default_categories = array(
                array('id' => uniqid(), 'name' => 'Web Development', 'color' => '#17a2b8', 'created' => current_time('mysql')),
                array('id' => uniqid(), 'name' => 'Mobile Development', 'color' => '#ffc107', 'created' => current_time('mysql')),
                array('id' => uniqid(), 'name' => 'Data Science', 'color' => '#28a745', 'created' => current_time('mysql')),
                array('id' => uniqid(), 'name' => 'AI & Machine Learning', 'color' => '#007bff', 'created' => current_time('mysql')),
                array('id' => uniqid(), 'name' => 'Cloud Computing', 'color' => '#6f42c1', 'created' => current_time('mysql')),
                array('id' => uniqid(), 'name' => 'Cybersecurity', 'color' => '#dc3545', 'created' => current_time('mysql'))
            );
            update_option('tgk_categories', $default_categories);
        }
        update_option('tgk_categories_initialized', true);
    }
    
    public function add_category() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'tgk_category_nonce') || !current_user_can('edit_posts')) {
            wp_send_json_error('Unauthorized');
            return;
        }
        
        if (empty($_POST['name'])) {
            wp_send_json_error('Category name is required');
            return;
        }
        
        $categories = $this->get_categories();
        $new_category = array(
            'id' => uniqid(),
            'name' => sanitize_text_field($_POST['name']),
            'color' => sanitize_hex_color($_POST['color']) ?: '#007bff',
            'created' => current_time('mysql')
        );
        
        $categories[] = $new_category;
        update_option('tgk_categories', $categories);
        
        wp_send_json_success($new_category);
    }
    
    public function delete_category() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'tgk_category_nonce') || !current_user_can('edit_posts')) {
            wp_send_json_error('Unauthorized');
            return;
        }
        
        $categories = $this->get_categories();
        $category_id = sanitize_text_field($_POST['id']);
        
        $categories = array_filter($categories, function($category) use ($category_id) {
            return $category['id'] !== $category_id;
        });
        
        update_option('tgk_categories', array_values($categories));
        wp_send_json_success();
    }
    
    public function update_category() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'tgk_category_nonce') || !current_user_can('edit_posts')) {
            wp_send_json_error('Unauthorized');
            return;
        }
        
        $categories = $this->get_categories();
        $category_id = sanitize_text_field($_POST['id']);
        
        foreach ($categories as &$category) {
            if ($category['id'] === $category_id) {
                $category['name'] = sanitize_text_field($_POST['name']);
                $category['color'] = sanitize_hex_color($_POST['color']);
                break;
            }
        }
        
        update_option('tgk_categories', $categories);
        wp_send_json_success();
    }
    
    public static function get_categories() {
        return get_option('tgk_categories', array());
    }
    
    public static function get_category_options() {
        $categories = self::get_categories();
        $options = '';
        foreach ($categories as $category) {
            $options .= '<option value="' . esc_attr($category['name']) . '">' . esc_html($category['name']) . '</option>';
        }
        return $options;
    }
    
    public static function render_category_management() {
        $categories = self::get_categories();
        ?>
        <link rel="stylesheet" href="<?php echo get_template_directory_uri(); ?>/assets/categories.css">
        <div id="category-management" style="display: none;">
            <h3>Category Management</h3>
            
            <div style="background: #f8f9fb; padding: 25px; border-radius: 8px; margin-bottom: 30px;">
                <h4 style="margin-bottom: 20px; color: #232F3E;">Add New Category</h4>
                <form id="add-category-form" style="display: grid; grid-template-columns: 2fr 1fr auto; gap: 15px; align-items: end;">
                    <div class="form-group">
                        <label style="font-weight: 600; margin-bottom: 8px; display: block;">Category Name *</label>
                        <input type="text" name="name" class="form-control" placeholder="e.g., Blockchain Technology" required>
                    </div>
                    <div class="form-group">
                        <label style="font-weight: 600; margin-bottom: 8px; display: block;">Color *</label>
                        <input type="color" name="color" class="form-control" value="#007bff" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Add</button>
                </form>
            </div>
            
            <div id="categories-list">
                <?php if (empty($categories)): ?>
                    <div style="text-align: center; padding: 60px 20px; color: #666;">
                        <h4>No Categories Yet</h4>
                        <p>Add your first category using the form above.</p>
                    </div>
                <?php else: ?>
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 15px;">
                        <?php foreach ($categories as $category): ?>
                            <div class="category-item" data-id="<?php echo esc_attr($category['id']); ?>" style="border: 1px solid #eee; border-radius: 8px; padding: 15px;">
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <div style="width: 20px; height: 20px; border-radius: 50%; background: <?php echo esc_attr($category['color']); ?>;"></div>
                                        <span style="font-weight: 600;"><?php echo esc_html($category['name']); ?></span>
                                    </div>
                                    <div style="display: flex; gap: 5px;">
                                        <button class="action-btn edit-btn" onclick="editCategory('<?php echo esc_js($category['id']); ?>')">Edit</button>
                                        <button class="action-btn reject-btn" onclick="deleteCategory('<?php echo esc_js($category['id']); ?>', '<?php echo esc_js($category['name']); ?>')">Delete</button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <script>
        const categoryNonce = '<?php echo wp_create_nonce('tgk_category_nonce'); ?>';
        
        document.getElementById('add-category-form').addEventListener('submit', function(e) {
            e.preventDefault();
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = 'Adding...';
            submitBtn.disabled = true;
            
            const formData = new FormData(this);
            formData.append('action', 'tgk_add_category');
            formData.append('nonce', categoryNonce);
            
            fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showMessage('Category added successfully', 'success');
                    this.reset();
                    addCategoryToList(data.data);
                } else {
                    showMessage('Error: ' + (data.data || 'Unknown error'), 'error');
                }
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            })
            .catch(error => {
                showMessage('Network error', 'error');
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        });
        
        function deleteCategory(id, name) {
            showConfirm(`Delete "${name}" category?`, () => {
                const formData = new FormData();
                formData.append('action', 'tgk_delete_category');
                formData.append('nonce', categoryNonce);
                formData.append('id', id);
                
                fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showMessage('Category deleted successfully', 'success');
                        document.querySelector(`[data-id="${id}"]`).remove();
                    } else {
                        showMessage('Error deleting category', 'error');
                    }
                });
            });
        }
        
        function editCategory(id) {
            const item = document.querySelector(`.category-item[data-id="${id}"]`);
            const currentName = item.querySelector('span').textContent.trim();
            const currentColor = item.querySelector('div[style*="background"]').style.background.match(/#[0-9a-f]{6}/i)?.[0] || '#007bff';
            
            showEditModal(currentName, currentColor, (name, color) => {
                const formData = new FormData();
                formData.append('action', 'tgk_update_category');
                formData.append('nonce', categoryNonce);
                formData.append('id', id);
                formData.append('name', name);
                formData.append('color', color);
                
                fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showMessage('Category updated successfully', 'success');
                        item.querySelector('span').textContent = name;
                        item.querySelector('div[style*="background"]').style.background = color;
                    } else {
                        showMessage('Error updating category', 'error');
                    }
                });
            });
        }
        
        function showMessage(message, type) {
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert ${type}`;
            alertDiv.innerHTML = message;
            alertDiv.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 9999; padding: 15px 20px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.15); animation: slideIn 0.3s ease;';
            if (type === 'success') alertDiv.style.background = '#d4edda'; alertDiv.style.color = '#155724';
            if (type === 'error') alertDiv.style.background = '#f8d7da'; alertDiv.style.color = '#721c24';
            document.body.appendChild(alertDiv);
            setTimeout(() => alertDiv.remove(), 3000);
        }
        
        function showConfirm(message, callback) {
            const modal = document.createElement('div');
            modal.style.cssText = 'position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000; display: flex; align-items: center; justify-content: center;';
            modal.innerHTML = `
                <div style="background: white; padding: 30px; border-radius: 12px; max-width: 400px; text-align: center; box-shadow: 0 8px 32px rgba(0,0,0,0.3);">
                    <h3 style="margin-bottom: 20px; color: #232F3E;">Confirm Action</h3>
                    <p style="margin-bottom: 30px; color: #666;">${message}</p>
                    <div style="display: flex; gap: 15px; justify-content: center;">
                        <button onclick="this.closest('div').parentElement.remove()" style="padding: 10px 20px; border: 1px solid #ddd; background: white; border-radius: 6px; cursor: pointer;">Cancel</button>
                        <button onclick="confirmAction()" style="padding: 10px 20px; background: #dc3545; color: white; border: none; border-radius: 6px; cursor: pointer;">Delete</button>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);
            window.confirmAction = () => { modal.remove(); callback(); };
        }
        
        function showEditModal(name, color, callback) {
            const modal = document.createElement('div');
            modal.style.cssText = 'position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000; display: flex; align-items: center; justify-content: center;';
            modal.innerHTML = `
                <div style="background: white; padding: 30px; border-radius: 12px; max-width: 500px; box-shadow: 0 8px 32px rgba(0,0,0,0.3);">
                    <h3 style="margin-bottom: 20px; color: #232F3E;">Edit Category</h3>
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 500;">Category Name</label>
                        <input type="text" id="edit-name" value="${name}" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px;">
                    </div>
                    <div style="margin-bottom: 30px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 500;">Color</label>
                        <input type="color" id="edit-color" value="${color}" style="width: 100%; padding: 5px; border: 1px solid #ddd; border-radius: 6px; height: 45px;">
                    </div>
                    <div style="display: flex; gap: 15px; justify-content: flex-end;">
                        <button onclick="this.closest('div').parentElement.remove()" style="padding: 10px 20px; border: 1px solid #ddd; background: white; border-radius: 6px; cursor: pointer;">Cancel</button>
                        <button onclick="saveEdit()" style="padding: 10px 20px; background: #0073aa; color: white; border: none; border-radius: 6px; cursor: pointer;">Update</button>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);
            window.saveEdit = () => {
                const newName = document.getElementById('edit-name').value;
                const newColor = document.getElementById('edit-color').value;
                if (newName.trim()) {
                    modal.remove();
                    callback(newName, newColor);
                }
            };
        }
        
        function addCategoryToList(category) {
            const list = document.getElementById('categories-list');
            if (list.querySelector('h4')) list.innerHTML = '<div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 15px;"></div>';
            const grid = list.querySelector('div');
            const item = document.createElement('div');
            item.className = 'category-item';
            item.setAttribute('data-id', category.id);
            item.style.cssText = 'border: 1px solid #eee; border-radius: 8px; padding: 15px;';
            item.innerHTML = `
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <div style="width: 20px; height: 20px; border-radius: 50%; background: ${category.color};"></div>
                        <span style="font-weight: 600;">${category.name}</span>
                    </div>
                    <div style="display: flex; gap: 5px;">
                        <button class="action-btn edit-btn" onclick="editCategory('${category.id}')">Edit</button>
                        <button class="action-btn reject-btn" onclick="deleteCategory('${category.id}', '${category.name}')">Delete</button>
                    </div>
                </div>
            `;
            grid.appendChild(item);
        }
        </script>
        <?php
    }
}

TGK_Category_Manager::get_instance();
?>