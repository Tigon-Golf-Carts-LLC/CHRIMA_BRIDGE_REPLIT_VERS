<?php
/**
 * Plugin Name: TIGON DMS Bridge
 * Plugin URI: https://example.com/tigon-dms-bridge
 * Description: Complete WordPress plugin that integrates vehicle inventory management with DMS Bridge API for dynamic location-aware inventory management and add-on forms
 * Version: 1.0.0
 * Author: Your Name
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: tigon-dms-bridge
 * Domain Path: /languages
 * Requires at least: 6.0
 * Tested up to: 6.4
 * Requires PHP: 8.0
 * WC requires at least: 7.0
 * WC tested up to: 8.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('TIGON_DMS_BRIDGE_VERSION', '1.0.0');
define('TIGON_DMS_BRIDGE_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('TIGON_DMS_BRIDGE_PLUGIN_URL', plugin_dir_url(__FILE__));
define('TIGON_DMS_BRIDGE_PLUGIN_FILE', __FILE__);

/**
 * DMS Bridge API Client
 */
class TIGON_DMS_Bridge_API {
    
    private $api_endpoint;
    private $api_key;
    private $timeout;
    
    public function __construct() {
        $this->api_endpoint = rtrim(get_option('tigon_api_endpoint', ''), '/');
        $this->api_key = get_option('tigon_api_key', '');
        $this->timeout = 30;
    }
    
    /**
     * Make API request
     */
    private function make_request($endpoint, $method = 'GET', $data = null) {
        if (empty($this->api_endpoint) || empty($this->api_key)) {
            throw new Exception(__('API endpoint or key not configured', 'tigon-dms-bridge'));
        }
        
        $url = $this->api_endpoint . '/' . ltrim($endpoint, '/');
        
        $args = [
            'method' => $method,
            'timeout' => $this->timeout,
            'headers' => [
                'Authorization' => 'Bearer ' . $this->api_key,
                'Content-Type' => 'application/json',
                'User-Agent' => 'TIGON-DMS-Bridge/' . TIGON_DMS_BRIDGE_VERSION
            ]
        ];
        
        if ($data && in_array($method, ['POST', 'PUT', 'PATCH'])) {
            $args['body'] = json_encode($data);
        }
        
        $response = wp_remote_request($url, $args);
        
        if (is_wp_error($response)) {
            throw new Exception($response->get_error_message());
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        
        if ($status_code < 200 || $status_code >= 300) {
            $error_data = json_decode($body, true);
            $error_message = $error_data['message'] ?? "API request failed with status {$status_code}";
            throw new Exception($error_message);
        }
        
        $decoded = json_decode($body, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('Invalid JSON response from API');
        }
        
        return $decoded;
    }
    
    /**
     * Get all vehicles
     */
    public function get_vehicles($filters = []) {
        $endpoint = 'vehicles';
        
        if (!empty($filters)) {
            $endpoint .= '?' . http_build_query($filters);
        }
        
        return $this->make_request($endpoint);
    }
    
    /**
     * Get vehicles by location
     */
    public function get_vehicles_by_location($location_id, $page = 1, $limit = 50) {
        return $this->make_request("vehicles?" . http_build_query([
            'location_id' => $location_id,
            'page' => $page,
            'limit' => $limit
        ]));
    }
    
    /**
     * Get vehicles by manufacturer
     */
    public function get_vehicles_by_manufacturer($manufacturer, $page = 1, $limit = 50) {
        return $this->make_request("vehicles?" . http_build_query([
            'manufacturer' => $manufacturer,
            'page' => $page,
            'limit' => $limit
        ]));
    }
    
    /**
     * Get single vehicle
     */
    public function get_vehicle($vehicle_id) {
        return $this->make_request("vehicles/{$vehicle_id}");
    }
    
    /**
     * Get all locations
     */
    public function get_locations() {
        return $this->make_request('locations');
    }
    
    /**
     * Get location details
     */
    public function get_location($location_id) {
        return $this->make_request("locations/{$location_id}");
    }
    
    /**
     * Get manufacturers
     */
    public function get_manufacturers() {
        return $this->make_request('manufacturers');
    }
    
    /**
     * Get add-on forms for a vehicle
     */
    public function get_vehicle_addons($vehicle_id) {
        return $this->make_request("vehicles/{$vehicle_id}/addons");
    }
    
    /**
     * Update vehicle status
     */
    public function update_vehicle_status($vehicle_id, $status) {
        return $this->make_request("vehicles/{$vehicle_id}/status", 'PUT', [
            'status' => $status
        ]);
    }
    
    /**
     * Test API connection
     */
    public function test_connection() {
        try {
            $response = $this->make_request('health');
            return [
                'success' => true,
                'message' => __('API connection successful', 'tigon-dms-bridge'),
                'data' => $response
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get API statistics
     */
    public function get_statistics() {
        return $this->make_request('statistics');
    }
}

/**
 * Location Manager Class
 */
class TIGON_Location_Manager {
    
    private $api_client;
    
    public function __construct($api_client) {
        $this->api_client = $api_client;
    }
    
    /**
     * Get all locations from API
     */
    public function get_all_locations() {
        try {
            $response = $this->api_client->get_locations();
            return $response['data'] ?? [];
        } catch (Exception $e) {
            error_log('Failed to fetch locations: ' . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get location details
     */
    public function get_location($location_id) {
        try {
            return $this->api_client->get_location($location_id);
        } catch (Exception $e) {
            error_log("Failed to fetch location {$location_id}: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Update local location cache
     */
    public function update_location_cache() {
        $locations = $this->get_all_locations();
        
        if (!empty($locations)) {
            update_option('tigon_cached_locations', $locations);
            update_option('tigon_locations_last_updated', current_time('timestamp'));
            return true;
        }
        
        return false;
    }
    
    /**
     * Get cached locations
     */
    public function get_cached_locations() {
        $locations = get_option('tigon_cached_locations', []);
        $last_updated = get_option('tigon_locations_last_updated', 0);
        
        // Refresh cache if older than 1 hour
        if (empty($locations) || (current_time('timestamp') - $last_updated) > 3600) {
            $this->update_location_cache();
            $locations = get_option('tigon_cached_locations', []);
        }
        
        return $locations;
    }
    
    /**
     * Get location name by ID
     */
    public function get_location_name($location_id) {
        $locations = $this->get_cached_locations();
        
        foreach ($locations as $location) {
            if ($location['id'] == $location_id) {
                return $location['name'] ?? '';
            }
        }
        
        return '';
    }
    
    /**
     * Get vehicles count by location
     */
    public function get_location_vehicle_count($location_id) {
        $products = wc_get_products([
            'meta_key' => '_tigon_location_id',
            'meta_value' => $location_id,
            'return' => 'ids',
            'limit' => -1
        ]);
        
        return count($products);
    }
    
    /**
     * Get all location statistics
     */
    public function get_location_statistics() {
        $locations = $this->get_cached_locations();
        $stats = [];
        
        foreach ($locations as $location) {
            $stats[$location['id']] = [
                'name' => $location['name'],
                'vehicle_count' => $this->get_location_vehicle_count($location['id']),
                'address' => $location['address'] ?? '',
                'phone' => $location['phone'] ?? '',
                'email' => $location['email'] ?? ''
            ];
        }
        
        return $stats;
    }
    
    /**
     * Validate location exists
     */
    public function location_exists($location_id) {
        $locations = $this->get_cached_locations();
        
        foreach ($locations as $location) {
            if ($location['id'] == $location_id) {
                return true;
            }
        }
        
        return false;
    }
}

/**
 * Vehicle Importer Class
 */
class TIGON_Vehicle_Importer {
    
    private $api_client;
    private $location_manager;
    private $batch_size;
    
    public function __construct($api_client, $location_manager) {
        $this->api_client = $api_client;
        $this->location_manager = $location_manager;
        $this->batch_size = get_option('tigon_import_batch_size', 50);
    }
    
    /**
     * Import all vehicles
     */
    public function import_all_vehicles($job_id = null) {
        try {
            $this->log_progress($job_id, 'started', 'Starting import of all vehicles');
            
            $page = 1;
            $total_imported = 0;
            $total_updated = 0;
            $errors = [];
            
            do {
                $response = $this->api_client->get_vehicles([
                    'page' => $page,
                    'limit' => $this->batch_size
                ]);
                
                $vehicles = $response['data'] ?? [];
                $total_pages = $response['meta']['total_pages'] ?? 1;
                
                if (empty($vehicles)) {
                    break;
                }
                
                foreach ($vehicles as $vehicle_data) {
                    try {
                        $result = $this->import_single_vehicle($vehicle_data);
                        if ($result['action'] === 'created') {
                            $total_imported++;
                        } else {
                            $total_updated++;
                        }
                    } catch (Exception $e) {
                        $errors[] = "Vehicle ID {$vehicle_data['id']}: " . $e->getMessage();
                        $this->log_error("Failed to import vehicle {$vehicle_data['id']}: " . $e->getMessage());
                    }
                }
                
                // Update progress
                $progress = round(($page / $total_pages) * 100);
                $this->log_progress($job_id, 'processing', "Processed page {$page} of {$total_pages}", $progress);
                
                $page++;
                
                // Prevent memory issues
                if (function_exists('wp_suspend_cache_addition')) {
                    wp_suspend_cache_addition(true);
                }
                
            } while ($page <= $total_pages);
            
            $message = sprintf(
                __('Import completed. %d vehicles imported, %d updated. %d errors.', 'tigon-dms-bridge'),
                $total_imported,
                $total_updated,
                count($errors)
            );
            
            $this->log_progress($job_id, 'completed', $message, 100);
            
            return [
                'success' => true,
                'imported' => $total_imported,
                'updated' => $total_updated,
                'errors' => $errors
            ];
            
        } catch (Exception $e) {
            $this->log_progress($job_id, 'failed', $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Import vehicles by location
     */
    public function import_vehicles_by_location($location_id, $job_id = null) {
        try {
            $this->log_progress($job_id, 'started', "Starting import for location {$location_id}");
            
            $vehicles = $this->api_client->get_vehicles_by_location($location_id);
            return $this->process_vehicle_batch($vehicles, $job_id);
            
        } catch (Exception $e) {
            $this->log_progress($job_id, 'failed', $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Import vehicles by manufacturer
     */
    public function import_vehicles_by_manufacturer($manufacturer, $job_id = null) {
        try {
            $this->log_progress($job_id, 'started', "Starting import for manufacturer {$manufacturer}");
            
            $vehicles = $this->api_client->get_vehicles_by_manufacturer($manufacturer);
            return $this->process_vehicle_batch($vehicles, $job_id);
            
        } catch (Exception $e) {
            $this->log_progress($job_id, 'failed', $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Process a batch of vehicles
     */
    private function process_vehicle_batch($vehicles_response, $job_id = null) {
        $vehicles = $vehicles_response['data'] ?? [];
        $total_vehicles = count($vehicles);
        $imported = 0;
        $updated = 0;
        $errors = [];
        
        foreach ($vehicles as $index => $vehicle_data) {
            try {
                $result = $this->import_single_vehicle($vehicle_data);
                if ($result['action'] === 'created') {
                    $imported++;
                } else {
                    $updated++;
                }
                
                // Update progress
                $progress = round((($index + 1) / $total_vehicles) * 100);
                $this->log_progress($job_id, 'processing', "Processing vehicle " . ($index + 1) . " of {$total_vehicles}", $progress);
                
            } catch (Exception $e) {
                $errors[] = "Vehicle ID {$vehicle_data['id']}: " . $e->getMessage();
                $this->log_error("Failed to import vehicle {$vehicle_data['id']}: " . $e->getMessage());
            }
        }
        
        $message = sprintf(
            __('Batch import completed. %d vehicles imported, %d updated. %d errors.', 'tigon-dms-bridge'),
            $imported,
            $updated,
            count($errors)
        );
        
        $this->log_progress($job_id, 'completed', $message, 100);
        
        return [
            'success' => true,
            'imported' => $imported,
            'updated' => $updated,
            'errors' => $errors
        ];
    }
    
    /**
     * Import or update a single vehicle
     */
    public function import_single_vehicle($vehicle_data) {
        // Check if product already exists
        $existing_product_id = $this->find_existing_product($vehicle_data['id']);
        
        if ($existing_product_id) {
            // Update existing product
            $product = wc_get_product($existing_product_id);
            $this->update_product_data($product, $vehicle_data);
            $action = 'updated';
        } else {
            // Create new product
            $product = new WC_Product_Simple();
            $this->update_product_data($product, $vehicle_data);
            $action = 'created';
        }
        
        $product->save();
        
        // Handle add-ons
        $this->update_product_addons($product->get_id(), $vehicle_data);
        
        return [
            'product_id' => $product->get_id(),
            'action' => $action,
            'sku' => $product->get_sku()
        ];
    }
    
    /**
     * Find existing product by vehicle ID
     */
    private function find_existing_product($vehicle_id) {
        $products = wc_get_products([
            'meta_key' => '_tigon_vehicle_id',
            'meta_value' => $vehicle_id,
            'limit' => 1,
            'status' => 'any'
        ]);
        
        return !empty($products) ? $products[0]->get_id() : null;
    }
    
    /**
     * Update product data from vehicle data
     */
    private function update_product_data($product, $vehicle_data) {
        // Basic product information
        $product->set_name($vehicle_data['name'] ?? '');
        $product->set_description($vehicle_data['description'] ?? '');
        $product->set_short_description($vehicle_data['short_description'] ?? '');
        $product->set_sku($vehicle_data['sku'] ?? '');
        $product->set_price($vehicle_data['price'] ?? 0);
        $product->set_regular_price($vehicle_data['price'] ?? 0);
        
        // Stock management
        $product->set_manage_stock(true);
        $product->set_stock_quantity($vehicle_data['stock_quantity'] ?? 0);
        $product->set_stock_status($vehicle_data['stock_quantity'] > 0 ? 'instock' : 'outofstock');
        
        // Product status
        $product->set_status($vehicle_data['status'] === 'active' ? 'publish' : 'draft');
        
        // Categories
        if (!empty($vehicle_data['categories'])) {
            $category_ids = $this->get_or_create_categories($vehicle_data['categories']);
            $product->set_category_ids($category_ids);
        }
        
        // Meta data
        $product->update_meta_data('_tigon_vehicle_id', $vehicle_data['id']);
        $product->update_meta_data('_tigon_manufacturer', $vehicle_data['manufacturer'] ?? '');
        $product->update_meta_data('_tigon_model', $vehicle_data['model'] ?? '');
        $product->update_meta_data('_tigon_year', $vehicle_data['year'] ?? '');
        $product->update_meta_data('_tigon_color', $vehicle_data['color'] ?? '');
        $product->update_meta_data('_tigon_location_id', $vehicle_data['location_id'] ?? '');
        
        // Handle images
        if (!empty($vehicle_data['images'])) {
            $this->update_product_images($product, $vehicle_data['images']);
        }
        
        // Handle attributes
        if (!empty($vehicle_data['attributes'])) {
            $this->update_product_attributes($product, $vehicle_data['attributes']);
        }
    }
    
    /**
     * Get or create product categories
     */
    private function get_or_create_categories($categories) {
        $category_ids = [];
        
        foreach ($categories as $category_name) {
            $term = get_term_by('name', $category_name, 'product_cat');
            
            if (!$term) {
                $result = wp_insert_term($category_name, 'product_cat');
                if (!is_wp_error($result)) {
                    $category_ids[] = $result['term_id'];
                }
            } else {
                $category_ids[] = $term->term_id;
            }
        }
        
        return $category_ids;
    }
    
    /**
     * Update product images
     */
    private function update_product_images($product, $images) {
        $image_ids = [];
        
        foreach ($images as $image_url) {
            $attachment_id = $this->upload_image_from_url($image_url);
            if ($attachment_id) {
                $image_ids[] = $attachment_id;
            }
        }
        
        if (!empty($image_ids)) {
            $product->set_image_id($image_ids[0]);
            if (count($image_ids) > 1) {
                $product->set_gallery_image_ids(array_slice($image_ids, 1));
            }
        }
    }
    
    /**
     * Upload image from URL
     */
    private function upload_image_from_url($image_url) {
        require_once(ABSPATH . 'wp-admin/includes/media.php');
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/image.php');
        
        try {
            $temp_file = download_url($image_url);
            
            if (is_wp_error($temp_file)) {
                return false;
            }
            
            $file = array(
                'name' => basename($image_url),
                'tmp_name' => $temp_file,
                'error' => 0,
                'size' => filesize($temp_file)
            );
            
            $overrides = array(
                'test_form' => false,
                'test_size' => true,
            );
            
            $movefile = wp_handle_sideload($file, $overrides);
            unlink($temp_file);
            
            if (isset($movefile['error'])) {
                return false;
            }
            
            $attachment = array(
                'post_mime_type' => $movefile['type'],
                'post_title' => sanitize_file_name(basename($movefile['file'])),
                'post_content' => '',
                'post_status' => 'inherit'
            );
            
            $attach_id = wp_insert_attachment($attachment, $movefile['file']);
            
            if (!is_wp_error($attach_id)) {
                wp_generate_attachment_metadata($attach_id, $movefile['file']);
                return $attach_id;
            }
            
        } catch (Exception $e) {
            $this->log_error("Failed to upload image {$image_url}: " . $e->getMessage());
        }
        
        return false;
    }
    
    /**
     * Update product attributes
     */
    private function update_product_attributes($product, $attributes) {
        $product_attributes = [];
        
        foreach ($attributes as $name => $value) {
            $attribute = new WC_Product_Attribute();
            $attribute->set_name($name);
            $attribute->set_options(array($value));
            $attribute->set_visible(true);
            $attribute->set_variation(false);
            
            $product_attributes[] = $attribute;
        }
        
        $product->set_attributes($product_attributes);
    }
    
    /**
     * Update product add-ons
     */
    private function update_product_addons($product_id, $vehicle_data) {
        try {
            $addons = $this->api_client->get_vehicle_addons($vehicle_data['id']);
            
            if (!empty($addons)) {
                update_post_meta($product_id, '_tigon_vehicle_addons', $addons);
            }
        } catch (Exception $e) {
            $this->log_error("Failed to update add-ons for vehicle {$vehicle_data['id']}: " . $e->getMessage());
        }
    }
    
    /**
     * Log progress
     */
    private function log_progress($job_id, $status, $message, $progress = 0) {
        if (!$job_id) {
            return;
        }
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'tigon_import_logs';
        
        $wpdb->replace($table_name, [
            'job_id' => $job_id,
            'status' => $status,
            'message' => $message,
            'progress' => $progress
        ]);
    }
    
    /**
     * Log error
     */
    private function log_error($message) {
        error_log('TIGON DMS Bridge: ' . $message);
    }
}

/**
 * Add-on Forms Manager Class
 */
class TIGON_Addon_Forms_Manager {
    
    private $api_client;
    
    public function __construct($api_client) {
        $this->api_client = $api_client;
        $this->init_hooks();
    }
    
    /**
     * Initialize WordPress hooks
     */
    private function init_hooks() {
        add_action('woocommerce_before_add_to_cart_button', array($this, 'display_vehicle_addons'));
        add_filter('woocommerce_add_cart_item_data', array($this, 'add_addon_data_to_cart'), 10, 2);
        add_filter('woocommerce_get_item_data', array($this, 'display_addon_data_in_cart'), 10, 2);
        add_action('woocommerce_checkout_create_order_line_item', array($this, 'save_addon_data_to_order'), 10, 4);
    }
    
    /**
     * Display vehicle add-ons on product page
     */
    public function display_vehicle_addons() {
        global $product;
        
        if (!$product) {
            return;
        }
        
        $vehicle_id = $product->get_meta('_tigon_vehicle_id');
        if (!$vehicle_id) {
            return;
        }
        
        $addons = $product->get_meta('_tigon_vehicle_addons');
        if (empty($addons)) {
            return;
        }
        
        $this->render_addon_form($addons);
    }
    
    /**
     * Render add-on form
     */
    private function render_addon_form($addons) {
        echo '<div class="tigon-vehicle-addons">';
        echo '<h3>' . __('Available Add-ons', 'tigon-dms-bridge') . '</h3>';
        
        foreach ($addons as $addon) {
            $this->render_addon_field($addon);
        }
        
        echo '</div>';
        
        // Add JavaScript for dynamic pricing
        $this->render_addon_scripts();
    }
    
    /**
     * Render individual add-on field
     */
    private function render_addon_field($addon) {
        $field_id = 'tigon_addon_' . sanitize_title($addon['name']);
        $field_type = $addon['type'] ?? 'checkbox';
        $required = $addon['required'] ?? false;
        
        echo '<div class="tigon-addon-field">';
        echo '<label for="' . esc_attr($field_id) . '">';
        
        switch ($field_type) {
            case 'checkbox':
                echo '<input type="checkbox" id="' . esc_attr($field_id) . '" name="tigon_addons[' . esc_attr($addon['id']) . ']" value="1" data-price="' . esc_attr($addon['price'] ?? 0) . '"' . ($required ? ' required' : '') . '>';
                echo esc_html($addon['name']);
                if (!empty($addon['price'])) {
                    echo ' <span class="price">(+' . wc_price($addon['price']) . ')</span>';
                }
                break;
                
            case 'select':
                echo esc_html($addon['name']) . ':';
                echo '<select id="' . esc_attr($field_id) . '" name="tigon_addons[' . esc_attr($addon['id']) . ']"' . ($required ? ' required' : '') . '>';
                echo '<option value="">' . __('Select option', 'tigon-dms-bridge') . '</option>';
                
                foreach ($addon['options'] as $option) {
                    echo '<option value="' . esc_attr($option['value']) . '" data-price="' . esc_attr($option['price'] ?? 0) . '">';
                    echo esc_html($option['label']);
                    if (!empty($option['price'])) {
                        echo ' (+' . wc_price($option['price']) . ')';
                    }
                    echo '</option>';
                }
                echo '</select>';
                break;
                
            case 'radio':
                echo esc_html($addon['name']) . ':';
                foreach ($addon['options'] as $option) {
                    echo '<label>';
                    echo '<input type="radio" name="tigon_addons[' . esc_attr($addon['id']) . ']" value="' . esc_attr($option['value']) . '" data-price="' . esc_attr($option['price'] ?? 0) . '"' . ($required ? ' required' : '') . '>';
                    echo esc_html($option['label']);
                    if (!empty($option['price'])) {
                        echo ' (+' . wc_price($option['price']) . ')';
                    }
                    echo '</label>';
                }
                break;
                
            case 'text':
            case 'textarea':
                echo esc_html($addon['name']) . ':';
                if ($field_type === 'textarea') {
                    echo '<textarea id="' . esc_attr($field_id) . '" name="tigon_addons[' . esc_attr($addon['id']) . ']" placeholder="' . esc_attr($addon['placeholder'] ?? '') . '"' . ($required ? ' required' : '') . '></textarea>';
                } else {
                    echo '<input type="text" id="' . esc_attr($field_id) . '" name="tigon_addons[' . esc_attr($addon['id']) . ']" placeholder="' . esc_attr($addon['placeholder'] ?? '') . '"' . ($required ? ' required' : '') . '>';
                }
                break;
        }
        
        echo '</label>';
        
        if (!empty($addon['description'])) {
            echo '<p class="addon-description">' . esc_html($addon['description']) . '</p>';
        }
        
        echo '</div>';
    }
    
    /**
     * Render addon JavaScript
     */
    private function render_addon_scripts() {
        ?>
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            var basePrice = parseFloat($('.woocommerce-Price-amount').first().text().replace(/[^0-9.-]+/g,""));
            
            function updatePrice() {
                var additionalPrice = 0;
                
                $('.tigon-vehicle-addons input[type="checkbox"]:checked, .tigon-vehicle-addons select option:selected, .tigon-vehicle-addons input[type="radio"]:checked').each(function() {
                    var price = parseFloat($(this).data('price')) || 0;
                    additionalPrice += price;
                });
                
                var newPrice = basePrice + additionalPrice;
                $('.woocommerce-Price-amount').text(wc_price_format(newPrice));
            }
            
            $('.tigon-vehicle-addons input, .tigon-vehicle-addons select').on('change', updatePrice);
            
            function wc_price_format(price) {
                return '$' + price.toFixed(2);
            }
        });
        </script>
        <?php
    }
    
    /**
     * Add addon data to cart
     */
    public function add_addon_data_to_cart($cart_item_data, $product_id) {
        if (isset($_POST['tigon_addons']) && !empty($_POST['tigon_addons'])) {
            $cart_item_data['tigon_addons'] = sanitize_text_field($_POST['tigon_addons']);
            $cart_item_data['unique_key'] = md5(microtime() . rand());
        }
        
        return $cart_item_data;
    }
    
    /**
     * Display addon data in cart
     */
    public function display_addon_data_in_cart($item_data, $cart_item) {
        if (isset($cart_item['tigon_addons'])) {
            $addons = $cart_item['tigon_addons'];
            $product = $cart_item['data'];
            $vehicle_addons = $product->get_meta('_tigon_vehicle_addons');
            
            foreach ($addons as $addon_id => $addon_value) {
                $addon_info = $this->get_addon_info($vehicle_addons, $addon_id, $addon_value);
                
                if ($addon_info) {
                    $item_data[] = array(
                        'key' => $addon_info['name'],
                        'value' => $addon_info['display_value'],
                        'display' => ''
                    );
                }
            }
        }
        
        return $item_data;
    }
    
    /**
     * Save addon data to order
     */
    public function save_addon_data_to_order($item, $cart_item_key, $values, $order) {
        if (isset($values['tigon_addons'])) {
            $item->add_meta_data('_tigon_addons', $values['tigon_addons'], true);
        }
    }
    
    /**
     * Get addon info for display
     */
    private function get_addon_info($vehicle_addons, $addon_id, $addon_value) {
        foreach ($vehicle_addons as $addon) {
            if ($addon['id'] == $addon_id) {
                $info = [
                    'name' => $addon['name'],
                    'display_value' => $addon_value
                ];
                
                // For select/radio options, get the label
                if (isset($addon['options'])) {
                    foreach ($addon['options'] as $option) {
                        if ($option['value'] == $addon_value) {
                            $info['display_value'] = $option['label'];
                            break;
                        }
                    }
                }
                
                return $info;
            }
        }
        
        return null;
    }
    
    /**
     * Calculate addon price
     */
    public function calculate_addon_price($addons, $vehicle_addons) {
        $total_price = 0;
        
        foreach ($addons as $addon_id => $addon_value) {
            foreach ($vehicle_addons as $addon) {
                if ($addon['id'] == $addon_id) {
                    if ($addon['type'] === 'checkbox' && $addon_value) {
                        $total_price += floatval($addon['price'] ?? 0);
                    } elseif (in_array($addon['type'], ['select', 'radio']) && isset($addon['options'])) {
                        foreach ($addon['options'] as $option) {
                            if ($option['value'] == $addon_value) {
                                $total_price += floatval($option['price'] ?? 0);
                                break;
                            }
                        }
                    }
                    break;
                }
            }
        }
        
        return $total_price;
    }
}

/**
 * Background Processor Class
 */
class TIGON_Background_Processor {
    
    private $vehicle_importer;
    private $queue_option = 'tigon_import_queue';
    private $processing_option = 'tigon_import_processing';
    
    public function __construct($vehicle_importer) {
        $this->vehicle_importer = $vehicle_importer;
        $this->init_hooks();
    }
    
    /**
     * Initialize hooks
     */
    private function init_hooks() {
        add_action('wp_ajax_nopriv_tigon_process_queue', array($this, 'process_queue'));
        add_action('tigon_process_background_queue', array($this, 'process_queue'));
    }
    
    /**
     * Push item to queue
     */
    public function push_to_queue($data) {
        $job_id = $this->generate_job_id();
        $data['job_id'] = $job_id;
        
        $queue = get_option($this->queue_option, []);
        $queue[] = $data;
        update_option($this->queue_option, $queue);
        
        // Schedule immediate processing
        if (!wp_next_scheduled('tigon_process_background_queue')) {
            wp_schedule_single_event(time() + 10, 'tigon_process_background_queue');
        }
        
        return $job_id;
    }
    
    /**
     * Process queue
     */
    public function process_queue() {
        // Prevent multiple processes
        if (get_option($this->processing_option, false)) {
            return;
        }
        
        update_option($this->processing_option, true);
        
        try {
            $queue = get_option($this->queue_option, []);
            
            if (empty($queue)) {
                update_option($this->processing_option, false);
                return;
            }
            
            // Process one item at a time
            $item = array_shift($queue);
            update_option($this->queue_option, $queue);
            
            $this->process_queue_item($item);
            
            // Schedule next processing if queue is not empty
            if (!empty($queue)) {
                wp_schedule_single_event(time() + 5, 'tigon_process_background_queue');
            }
            
        } catch (Exception $e) {
            error_log('Background processing error: ' . $e->getMessage());
            $this->log_job_status($item['job_id'] ?? '', 'failed', $e->getMessage());
        } finally {
            update_option($this->processing_option, false);
        }
    }
    
    /**
     * Process individual queue item
     */
    private function process_queue_item($item) {
        $job_id = $item['job_id'] ?? '';
        $action = $item['action'] ?? '';
        
        switch ($action) {
            case 'import_vehicles':
                $this->process_vehicle_import($item);
                break;
                
            default:
                throw new Exception("Unknown action: {$action}");
        }
    }
    
    /**
     * Process vehicle import
     */
    private function process_vehicle_import($item) {
        $job_id = $item['job_id'];
        $import_type = $item['import_type'] ?? 'all';
        $location_id = $item['location_id'] ?? '';
        $manufacturer = $item['manufacturer'] ?? '';
        
        try {
            switch ($import_type) {
                case 'all':
                    $result = $this->vehicle_importer->import_all_vehicles($job_id);
                    break;
                    
                case 'location':
                    if (empty($location_id)) {
                        throw new Exception('Location ID is required for location import');
                    }
                    $result = $this->vehicle_importer->import_vehicles_by_location($location_id, $job_id);
                    break;
                    
                case 'manufacturer':
                    if (empty($manufacturer)) {
                        throw new Exception('Manufacturer is required for manufacturer import');
                    }
                    $result = $this->vehicle_importer->import_vehicles_by_manufacturer($manufacturer, $job_id);
                    break;
                    
                default:
                    throw new Exception("Unknown import type: {$import_type}");
            }
            
            $this->log_job_status($job_id, 'completed', 'Import completed successfully', 100, $result);
            
        } catch (Exception $e) {
            $this->log_job_status($job_id, 'failed', $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Generate unique job ID
     */
    private function generate_job_id() {
        return 'job_' . time() . '_' . wp_generate_password(8, false);
    }
    
    /**
     * Get job status
     */
    public function get_job_status($job_id) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'tigon_import_logs';
        
        $result = $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM {$table_name} WHERE job_id = %s ORDER BY updated_at DESC LIMIT 1", $job_id),
            ARRAY_A
        );
        
        if (!$result) {
            return [
                'status' => 'not_found',
                'message' => 'Job not found',
                'progress' => 0
            ];
        }
        
        return [
            'status' => $result['status'],
            'message' => $result['message'],
            'progress' => intval($result['progress']),
            'total_items' => intval($result['total_items']),
            'processed_items' => intval($result['processed_items']),
            'created_at' => $result['created_at'],
            'updated_at' => $result['updated_at']
        ];
    }
    
    /**
     * Log job status
     */
    private function log_job_status($job_id, $status, $message, $progress = 0, $result_data = null) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'tigon_import_logs';
        
        $data = [
            'job_id' => $job_id,
            'status' => $status,
            'message' => $message,
            'progress' => $progress
        ];
        
        if ($result_data) {
            $data['total_items'] = $result_data['imported'] + $result_data['updated'] + count($result_data['errors']);
            $data['processed_items'] = $result_data['imported'] + $result_data['updated'];
        }
        
        $wpdb->replace($table_name, $data);
    }
    
    /**
     * Clear completed jobs
     */
    public function clear_completed_jobs($older_than_days = 7) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'tigon_import_logs';
        
        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$table_name} WHERE status IN ('completed', 'failed') AND created_at < DATE_SUB(NOW(), INTERVAL %d DAY)",
                $older_than_days
            )
        );
    }
    
    /**
     * Get queue size
     */
    public function get_queue_size() {
        $queue = get_option($this->queue_option, []);
        return count($queue);
    }
    
    /**
     * Clear queue
     */
    public function clear_queue() {
        update_option($this->queue_option, []);
        update_option($this->processing_option, false);
    }
}

/**
 * Admin Interface Class
 */
class TIGON_Admin_Interface {
    
    private $vehicle_importer;
    private $location_manager;
    private $background_processor;
    
    public function __construct($vehicle_importer, $location_manager, $background_processor) {
        $this->vehicle_importer = $vehicle_importer;
        $this->location_manager = $location_manager;
        $this->background_processor = $background_processor;
        
        $this->init_hooks();
    }
    
    /**
     * Initialize hooks
     */
    private function init_hooks() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
        add_action('admin_init', array($this, 'handle_settings'));
        add_action('admin_notices', array($this, 'show_admin_notices'));
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_menu_page(
            __('TIGON DMS Bridge', 'tigon-dms-bridge'),
            __('TIGON DMS', 'tigon-dms-bridge'),
            'manage_options',
            'tigon-dms-bridge',
            array($this, 'render_main_page'),
            'dashicons-car',
            30
        );
        
        add_submenu_page(
            'tigon-dms-bridge',
            __('Import Vehicles', 'tigon-dms-bridge'),
            __('Import Vehicles', 'tigon-dms-bridge'),
            'manage_options',
            'tigon-import',
            array($this, 'render_import_page')
        );
        
        add_submenu_page(
            'tigon-dms-bridge',
            __('Locations', 'tigon-dms-bridge'),
            __('Locations', 'tigon-dms-bridge'),
            'manage_options',
            'tigon-locations',
            array($this, 'render_locations_page')
        );
        
        add_submenu_page(
            'tigon-dms-bridge',
            __('Settings', 'tigon-dms-bridge'),
            __('Settings', 'tigon-dms-bridge'),
            'manage_options',
            'tigon-settings',
            array($this, 'render_settings_page')
        );
    }
    
    /**
     * Enqueue admin assets
     */
    public function enqueue_admin_assets($hook) {
        if (strpos($hook, 'tigon') === false) {
            return;
        }
        
        wp_enqueue_style(
            'tigon-admin-styles',
            TIGON_DMS_BRIDGE_PLUGIN_URL . 'assets/admin-styles.css',
            [],
            TIGON_DMS_BRIDGE_VERSION
        );
        
        wp_enqueue_script(
            'tigon-admin-scripts',
            TIGON_DMS_BRIDGE_PLUGIN_URL . 'assets/admin-scripts.js',
            ['jquery'],
            TIGON_DMS_BRIDGE_VERSION,
            true
        );
        
        wp_localize_script('tigon-admin-scripts', 'tigonAdmin', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('tigon_import_nonce'),
            'strings' => [
                'importStarted' => __('Import started successfully', 'tigon-dms-bridge'),
                'importError' => __('Import failed', 'tigon-dms-bridge'),
                'pleaseWait' => __('Please wait...', 'tigon-dms-bridge'),
                'confirmMassImport' => __('Are you sure you want to import all vehicles? This may take a while.', 'tigon-dms-bridge')
            ]
        ]);
    }
    
    /**
     * Handle settings
     */
    public function handle_settings() {
        if (!isset($_POST['tigon_settings_nonce']) || !wp_verify_nonce($_POST['tigon_settings_nonce'], 'tigon_settings')) {
            return;
        }
        
        if (!current_user_can('manage_options')) {
            return;
        }
        
        // API Settings
        if (isset($_POST['tigon_api_endpoint'])) {
            update_option('tigon_api_endpoint', sanitize_url($_POST['tigon_api_endpoint']));
        }
        
        if (isset($_POST['tigon_api_key'])) {
            update_option('tigon_api_key', sanitize_text_field($_POST['tigon_api_key']));
        }
        
        // Import Settings
        if (isset($_POST['tigon_import_batch_size'])) {
            $batch_size = intval($_POST['tigon_import_batch_size']);
            if ($batch_size > 0 && $batch_size <= 200) {
                update_option('tigon_import_batch_size', $batch_size);
            }
        }
        
        if (isset($_POST['tigon_auto_import_enabled'])) {
            update_option('tigon_auto_import_enabled', 1);
        } else {
            update_option('tigon_auto_import_enabled', 0);
        }
        
        add_action('admin_notices', function() {
            echo '<div class="notice notice-success"><p>' . __('Settings saved successfully.', 'tigon-dms-bridge') . '</p></div>';
        });
    }
    
    /**
     * Show admin notices
     */
    public function show_admin_notices() {
        $api_endpoint = get_option('tigon_api_endpoint', '');
        $api_key = get_option('tigon_api_key', '');
        
        if (empty($api_endpoint) || empty($api_key)) {
            echo '<div class="notice notice-warning">';
            echo '<p>' . sprintf(
                __('TIGON DMS Bridge is not configured. Please <a href="%s">configure your API settings</a>.', 'tigon-dms-bridge'),
                admin_url('admin.php?page=tigon-settings')
            ) . '</p>';
            echo '</div>';
        }
    }
    
    /**
     * Render main page
     */
    public function render_main_page() {
        $api_client = new TIGON_DMS_Bridge_API();
        $connection_status = $api_client->test_connection();
        ?>
        <div class="wrap">
            <h1><?php _e('TIGON DMS Bridge', 'tigon-dms-bridge'); ?></h1>
            
            <div class="tigon-dashboard">
                <!-- Connection Status -->
                <div class="tigon-card">
                    <h2><?php _e('API Connection Status', 'tigon-dms-bridge'); ?></h2>
                    <div class="connection-status <?php echo $connection_status['success'] ? 'connected' : 'disconnected'; ?>">
                        <span class="status-indicator"></span>
                        <span class="status-text">
                            <?php echo $connection_status['success'] ? __('Connected', 'tigon-dms-bridge') : __('Disconnected', 'tigon-dms-bridge'); ?>
                        </span>
                    </div>
                    <p><?php echo esc_html($connection_status['message']); ?></p>
                    
                    <?php if (!$connection_status['success']): ?>
                        <p><a href="<?php echo admin_url('admin.php?page=tigon-settings'); ?>" class="button button-primary">
                            <?php _e('Configure Settings', 'tigon-dms-bridge'); ?>
                        </a></p>
                    <?php endif; ?>
                </div>
                
                <?php if ($connection_status['success']): ?>
                    <!-- Statistics -->
                    <div class="tigon-card">
                        <h2><?php _e('Statistics', 'tigon-dms-bridge'); ?></h2>
                        <?php
                        try {
                            $stats = $api_client->get_statistics();
                            if (isset($stats['data'])):
                        ?>
                            <div class="stats-grid">
                                <div class="stat-item">
                                    <span class="stat-number"><?php echo intval($stats['data']['total_vehicles'] ?? 0); ?></span>
                                    <span class="stat-label"><?php _e('Total Vehicles', 'tigon-dms-bridge'); ?></span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-number"><?php echo intval($stats['data']['total_locations'] ?? 0); ?></span>
                                    <span class="stat-label"><?php _e('Locations', 'tigon-dms-bridge'); ?></span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-number"><?php echo intval($stats['data']['total_manufacturers'] ?? 0); ?></span>
                                    <span class="stat-label"><?php _e('Manufacturers', 'tigon-dms-bridge'); ?></span>
                                </div>
                            </div>
                        <?php
                            endif;
                        } catch (Exception $e) {
                            echo '<p>' . __('Unable to load statistics.', 'tigon-dms-bridge') . '</p>';
                        }
                        ?>
                    </div>
                    
                    <!-- Quick Actions -->
                    <div class="tigon-card">
                        <h2><?php _e('Quick Actions', 'tigon-dms-bridge'); ?></h2>
                        <div class="quick-actions">
                            <a href="<?php echo admin_url('admin.php?page=tigon-import'); ?>" class="button button-primary button-large">
                                <?php _e('Import Vehicles', 'tigon-dms-bridge'); ?>
                            </a>
                            <a href="<?php echo admin_url('admin.php?page=tigon-locations'); ?>" class="button button-secondary button-large">
                                <?php _e('View Locations', 'tigon-dms-bridge'); ?>
                            </a>
                            <button type="button" class="button button-secondary button-large" id="refresh-cache">
                                <?php _e('Refresh Cache', 'tigon-dms-bridge'); ?>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Recent Activity -->
                    <div class="tigon-card">
                        <h2><?php _e('Recent Import Activity', 'tigon-dms-bridge'); ?></h2>
                        <?php
                        global $wpdb;
                        $table_name = $wpdb->prefix . 'tigon_import_logs';
                        $recent_jobs = $wpdb->get_results(
                            "SELECT * FROM {$table_name} ORDER BY created_at DESC LIMIT 10",
                            ARRAY_A
                        );
                        
                        if (!empty($recent_jobs)):
                        ?>
                            <table class="wp-list-table widefat">
                                <thead>
                                    <tr>
                                        <th><?php _e('Job ID', 'tigon-dms-bridge'); ?></th>
                                        <th><?php _e('Status', 'tigon-dms-bridge'); ?></th>
                                        <th><?php _e('Message', 'tigon-dms-bridge'); ?></th>
                                        <th><?php _e('Progress', 'tigon-dms-bridge'); ?></th>
                                        <th><?php _e('Date', 'tigon-dms-bridge'); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_jobs as $job): ?>
                                        <tr>
                                            <td><code><?php echo esc_html($job['job_id']); ?></code></td>
                                            <td>
                                                <span class="status-badge status-<?php echo esc_attr($job['status']); ?>">
                                                    <?php echo esc_html(ucfirst($job['status'])); ?>
                                                </span>
                                            </td>
                                            <td><?php echo esc_html($job['message']); ?></td>
                                            <td>
                                                <div class="progress-bar">
                                                    <div class="progress-fill" style="width: <?php echo intval($job['progress']); ?>%"></div>
                                                    <span class="progress-text"><?php echo intval($job['progress']); ?>%</span>
                                                </div>
                                            </td>
                                            <td><?php echo esc_html($job['created_at']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <p><?php _e('No recent import activity.', 'tigon-dms-bridge'); ?></p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <style>
        .tigon-dashboard {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .tigon-card {
            background: #fff;
            border: 1px solid #ccd0d4;
            border-radius: 4px;
            padding: 20px;
            box-shadow: 0 1px 1px rgba(0,0,0,.04);
        }
        
        .tigon-card h2 {
            margin-top: 0;
            margin-bottom: 15px;
            font-size: 18px;
            font-weight: 600;
        }
        
        .connection-status {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .status-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            margin-right: 8px;
        }
        
        .connection-status.connected .status-indicator {
            background-color: #46b450;
        }
        
        .connection-status.disconnected .status-indicator {
            background-color: #dc3232;
        }
        
        .status-text {
            font-weight: 600;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 15px;
        }
        
        .stat-item {
            text-align: center;
            padding: 15px;
            background: #f6f7f7;
            border-radius: 4px;
        }
        
        .stat-number {
            display: block;
            font-size: 24px;
            font-weight: 600;
            color: #23282d;
            margin-bottom: 5px;
        }
        
        .stat-label {
            display: block;
            font-size: 12px;
            color: #646970;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .quick-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .quick-actions .button-large {
            padding: 8px 16px;
            height: auto;
            line-height: 1.4;
        }
        
        .progress-bar {
            width: 100%;
            height: 20px;
            background: #f0f0f1;
            border-radius: 10px;
            overflow: hidden;
            position: relative;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #00a32a 0%, #46b450 100%);
            transition: width 0.3s ease;
            border-radius: 10px;
        }
        
        .progress-text {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 12px;
            font-weight: 600;
            color: #fff;
            text-shadow: 0 1px 2px rgba(0,0,0,0.3);
        }
        
        .status-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .status-badge.status-completed {
            background: #d4f4dd;
            color: #00a32a;
        }
        
        .status-badge.status-processing {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-badge.status-failed {
            background: #f8d7da;
            color: #721c24;
        }
        
        .status-badge.status-started {
            background: #cce5ff;
            color: #004085;
        }
        </style>
        <?php
    }
    
    /**
     * Render import page
     */
    public function render_import_page() {
        $locations = $this->location_manager->get_cached_locations();
        $manufacturers = $this->get_manufacturers();
        $queue_size = $this->background_processor->get_queue_size();
        ?>
        <div class="wrap">
            <h1><?php _e('Import Vehicles', 'tigon-dms-bridge'); ?></h1>
            
            <!-- Import Controls -->
            <div class="tigon-card">
                <h2><?php _e('Import Options', 'tigon-dms-bridge'); ?></h2>
                
                <form id="tigon-import-form">
                    <table class="form-table">
                        <tr>
                            <th scope="row"><?php _e('Import Type', 'tigon-dms-bridge'); ?></th>
                            <td>
                                <fieldset>
                                    <label>
                                        <input type="radio" name="import_type" value="all" checked>
                                        <?php _e('All Vehicles', 'tigon-dms-bridge'); ?>
                                    </label><br>
                                    <label>
                                        <input type="radio" name="import_type" value="location">
                                        <?php _e('By Location', 'tigon-dms-bridge'); ?>
                                    </label><br>
                                    <label>
                                        <input type="radio" name="import_type" value="manufacturer">
                                        <?php _e('By Manufacturer', 'tigon-dms-bridge'); ?>
                                    </label>
                                </fieldset>
                            </td>
                        </tr>
                        
                        <tr id="location-select" style="display: none;">
                            <th scope="row"><?php _e('Select Location', 'tigon-dms-bridge'); ?></th>
                            <td>
                                <select name="location_id" id="location_id">
                                    <option value=""><?php _e('Select a location...', 'tigon-dms-bridge'); ?></option>
                                    <?php foreach ($locations as $location): ?>
                                        <option value="<?php echo esc_attr($location['id']); ?>">
                                            <?php echo esc_html($location['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                        </tr>
                        
                        <tr id="manufacturer-select" style="display: none;">
                            <th scope="row"><?php _e('Select Manufacturer', 'tigon-dms-bridge'); ?></th>
                            <td>
                                <select name="manufacturer" id="manufacturer">
                                    <option value=""><?php _e('Select a manufacturer...', 'tigon-dms-bridge'); ?></option>
                                    <?php foreach ($manufacturers as $manufacturer): ?>
                                        <option value="<?php echo esc_attr($manufacturer['name']); ?>">
                                            <?php echo esc_html($manufacturer['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                        </tr>
                    </table>
                    
                    <p class="submit">
                        <button type="submit" class="button button-primary button-large" id="start-import">
                            <?php _e('Start Import', 'tigon-dms-bridge'); ?>
                        </button>
                        <span class="spinner" id="import-spinner"></span>
                    </p>
                </form>
            </div>
            
            <!-- Queue Status -->
            <?php if ($queue_size > 0): ?>
                <div class="tigon-card">
                    <h2><?php _e('Import Queue', 'tigon-dms-bridge'); ?></h2>
                    <p><?php printf(__('There are %d jobs in the import queue.', 'tigon-dms-bridge'), $queue_size); ?></p>
                    <button type="button" class="button button-secondary" id="clear-queue">
                        <?php _e('Clear Queue', 'tigon-dms-bridge'); ?>
                    </button>
                </div>
            <?php endif; ?>
            
            <!-- Import Progress -->
            <div class="tigon-card" id="import-progress" style="display: none;">
                <h2><?php _e('Import Progress', 'tigon-dms-bridge'); ?></h2>
                <div id="progress-container">
                    <div class="progress-bar-wrapper">
                        <div class="progress-bar">
                            <div class="progress-fill" id="progress-fill"></div>
                        </div>
                        <span class="progress-text" id="progress-text">0%</span>
                    </div>
                    <div id="progress-message"></div>
                    <div id="progress-details"></div>
                </div>
            </div>
            
            <!-- Import Results -->
            <div class="tigon-card" id="import-results" style="display: none;">
                <h2><?php _e('Import Results', 'tigon-dms-bridge'); ?></h2>
                <div id="results-container"></div>
            </div>
        </div>
        
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            // Show/hide conditional fields
            $('input[name="import_type"]').change(function() {
                const type = $(this).val();
                $('#location-select, #manufacturer-select').hide();
                
                if (type === 'location') {
                    $('#location-select').show();
                } else if (type === 'manufacturer') {
                    $('#manufacturer-select').show();
                }
            });
            
            // Handle import form submission
            $('#tigon-import-form').on('submit', function(e) {
                e.preventDefault();
                
                const importType = $('input[name="import_type"]:checked').val();
                let confirmMessage = 'Are you sure you want to import vehicles? This may take a while.';
                
                if (importType === 'location') {
                    const locationName = $('#location_id option:selected').text();
                    confirmMessage = `Are you sure you want to import all vehicles from ${locationName}?`;
                } else if (importType === 'manufacturer') {
                    const manufacturerName = $('#manufacturer option:selected').text();
                    confirmMessage = `Are you sure you want to import all vehicles from ${manufacturerName}?`;
                }
                
                if (!confirm(confirmMessage)) {
                    return;
                }
                
                const formData = {
                    action: 'tigon_import_vehicles',
                    nonce: tigonAdmin.nonce,
                    import_type: importType,
                    location_id: $('#location_id').val(),
                    manufacturer: $('#manufacturer').val()
                };
                
                $('#start-import').prop('disabled', true);
                $('#import-spinner').addClass('is-active');
                $('#import-progress').show();
                
                $.post(tigonAdmin.ajaxUrl, formData, function(response) {
                    if (response.success) {
                        alert(response.data.message);
                        startProgressTracking(response.data.job_id);
                    } else {
                        alert('Import Error: ' + response.data.message);
                        $('#start-import').prop('disabled', false);
                        $('#import-spinner').removeClass('is-active');
                    }
                }).fail(function() {
                    alert('Import request failed');
                    $('#start-import').prop('disabled', false);
                    $('#import-spinner').removeClass('is-active');
                });
            });
            
            // Progress tracking
            let progressInterval;
            
            function startProgressTracking(jobId) {
                progressInterval = setInterval(function() {
                    checkImportStatus(jobId);
                }, 2000);
            }
            
            function checkImportStatus(jobId) {
                $.post(tigonAdmin.ajaxUrl, {
                    action: 'tigon_check_import_status',
                    nonce: tigonAdmin.nonce,
                    job_id: jobId
                }, function(response) {
                    if (response.success) {
                        updateProgressDisplay(response.data);
                        
                        if (response.data.status === 'completed' || response.data.status === 'failed') {
                            clearInterval(progressInterval);
                            $('#start-import').prop('disabled', false);
                            $('#import-spinner').removeClass('is-active');
                            
                            if (response.data.status === 'completed') {
                                showImportResults(response.data);
                            }
                        }
                    }
                });
            }
            
            function updateProgressDisplay(data) {
                $('#progress-fill').css('width', data.progress + '%');
                $('#progress-text').text(data.progress + '%');
                $('#progress-message').text(data.message);
                
                if (data.total_items && data.processed_items) {
                    $('#progress-details').html(
                        `<p>Processed ${data.processed_items} of ${data.total_items} items</p>`
                    );
                }
            }
            
            function showImportResults(data) {
                $('#import-results').show();
                $('#results-container').html(
                    `<div class="notice notice-success"><p>${data.message}</p></div>`
                );
            }
        });
        </script>
        
        <style>
        .tigon-card {
            background: #fff;
            border: 1px solid #ccd0d4;
            border-radius: 4px;
            padding: 20px;
            box-shadow: 0 1px 1px rgba(0,0,0,.04);
            margin-bottom: 20px;
        }
        
        .tigon-card h2 {
            margin-top: 0;
            margin-bottom: 15px;
            font-size: 18px;
            font-weight: 600;
        }
        
        .progress-bar-wrapper {
            position: relative;
            margin-bottom: 10px;
        }
        
        .progress-bar {
            width: 100%;
            height: 20px;
            background: #f0f0f1;
            border-radius: 10px;
            overflow: hidden;
            position: relative;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #00a32a 0%, #46b450 100%);
            transition: width 0.3s ease;
            border-radius: 10px;
        }
        
        .progress-text {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 12px;
            font-weight: 600;
            color: #fff;
            text-shadow: 0 1px 2px rgba(0,0,0,0.3);
        }
        
        .spinner.is-active {
            visibility: visible;
            margin-left: 10px;
        }
        </style>
        <?php
    }
    
    /**
     * Render locations page
     */
    public function render_locations_page() {
        $locations = $this->location_manager->get_location_statistics();
        
        echo '<div class="wrap">';
        echo '<h1>' . __('Dealership Locations', 'tigon-dms-bridge') . '</h1>';
        
        if (empty($locations)) {
            echo '<p>' . __('No locations found. Please check your API configuration.', 'tigon-dms-bridge') . '</p>';
            return;
        }
        
        echo '<table class="wp-list-table widefat fixed striped">';
        echo '<thead><tr>';
        echo '<th>' . __('Name', 'tigon-dms-bridge') . '</th>';
        echo '<th>' . __('Address', 'tigon-dms-bridge') . '</th>';
        echo '<th>' . __('Contact', 'tigon-dms-bridge') . '</th>';
        echo '<th>' . __('Vehicles', 'tigon-dms-bridge') . '</th>';
        echo '<th>' . __('Actions', 'tigon-dms-bridge') . '</th>';
        echo '</tr></thead><tbody>';
        
        foreach ($locations as $location_id => $location) {
            echo '<tr>';
            echo '<td><strong>' . esc_html($location['name']) . '</strong></td>';
            echo '<td>' . esc_html($location['address']) . '</td>';
            echo '<td>';
            if (!empty($location['phone'])) {
                echo __('Phone:', 'tigon-dms-bridge') . ' ' . esc_html($location['phone']) . '<br>';
            }
            if (!empty($location['email'])) {
                echo __('Email:', 'tigon-dms-bridge') . ' ' . esc_html($location['email']);
            }
            echo '</td>';
            echo '<td>' . intval($location['vehicle_count']) . '</td>';
            echo '<td>';
            echo '<button class="button button-secondary import-location" data-location="' . esc_attr($location_id) . '">';
            echo __('Import Vehicles', 'tigon-dms-bridge');
            echo '</button>';
            echo '</td>';
            echo '</tr>';
        }
        
        echo '</tbody></table>';
        echo '</div>';
    }
    
    /**
     * Render settings page
     */
    public function render_settings_page() {
        $api_endpoint = get_option('tigon_api_endpoint', '');
        $api_key = get_option('tigon_api_key', '');
        $batch_size = get_option('tigon_import_batch_size', 50);
        $auto_import = get_option('tigon_auto_import_enabled', false);
        
        echo '<div class="wrap">';
        echo '<h1>' . __('TIGON DMS Bridge Settings', 'tigon-dms-bridge') . '</h1>';
        
        echo '<form method="post" action="">';
        wp_nonce_field('tigon_settings', 'tigon_settings_nonce');
        
        echo '<table class="form-table">';
        
        // API Settings
        echo '<tr><th colspan="2"><h2>' . __('API Configuration', 'tigon-dms-bridge') . '</h2></th></tr>';
        
        echo '<tr>';
        echo '<th scope="row"><label for="tigon_api_endpoint">' . __('API Endpoint', 'tigon-dms-bridge') . '</label></th>';
        echo '<td><input type="url" id="tigon_api_endpoint" name="tigon_api_endpoint" value="' . esc_attr($api_endpoint) . '" class="regular-text" required>';
        echo '<p class="description">' . __('The DMS Bridge API endpoint URL.', 'tigon-dms-bridge') . '</p></td>';
        echo '</tr>';
        
        echo '<tr>';
        echo '<th scope="row"><label for="tigon_api_key">' . __('API Key', 'tigon-dms-bridge') . '</label></th>';
        echo '<td><input type="password" id="tigon_api_key" name="tigon_api_key" value="' . esc_attr($api_key) . '" class="regular-text" required>';
        echo '<p class="description">' . __('Your DMS Bridge API key.', 'tigon-dms-bridge') . '</p></td>';
        echo '</tr>';
        
        // Import Settings
        echo '<tr><th colspan="2"><h2>' . __('Import Settings', 'tigon-dms-bridge') . '</h2></th></tr>';
        
        echo '<tr>';
        echo '<th scope="row"><label for="tigon_import_batch_size">' . __('Batch Size', 'tigon-dms-bridge') . '</label></th>';
        echo '<td><input type="number" id="tigon_import_batch_size" name="tigon_import_batch_size" value="' . esc_attr($batch_size) . '" min="1" max="200" class="small-text">';
        echo '<p class="description">' . __('Number of vehicles to process in each batch.', 'tigon-dms-bridge') . '</p></td>';
        echo '</tr>';
        
        echo '<tr>';
        echo '<th scope="row">' . __('Auto Import', 'tigon-dms-bridge') . '</th>';
        echo '<td><label for="tigon_auto_import_enabled">';
        echo '<input type="checkbox" id="tigon_auto_import_enabled" name="tigon_auto_import_enabled" value="1"' . checked($auto_import, true, false) . '>';
        echo ' ' . __('Enable automatic hourly imports', 'tigon-dms-bridge');
        echo '</label></td>';
        echo '</tr>';
        
        echo '</table>';
        
        submit_button();
        echo '</form>';
        
        // Test connection
        echo '<div class="tigon-test-connection">';
        echo '<h2>' . __('Test API Connection', 'tigon-dms-bridge') . '</h2>';
        echo '<button type="button" class="button button-secondary" id="test-api-connection">' . __('Test Connection', 'tigon-dms-bridge') . '</button>';
        echo '<div id="connection-result"></div>';
        echo '</div>';
        
        echo '</div>';
    }
    
    /**
     * Get manufacturers from API
     */
    private function get_manufacturers() {
        try {
            $api_client = new TIGON_DMS_Bridge_API();
            $response = $api_client->get_manufacturers();
            return $response['data'] ?? [];
        } catch (Exception $e) {
            return [];
        }
    }
}

/**
 * Main plugin class
 */
class TIGON_DMS_Bridge {
    
    private $api_client;
    private $vehicle_importer;
    private $location_manager;
    private $addon_forms_manager;
    private $background_processor;
    private $admin_interface;
    
    public function __construct() {
        $this->init_hooks();
    }
    
    /**
     * Initialize the plugin
     */
    public function init() {
        // Initialize components
        $this->api_client = new TIGON_DMS_Bridge_API();
        $this->location_manager = new TIGON_Location_Manager($this->api_client);
        $this->vehicle_importer = new TIGON_Vehicle_Importer($this->api_client, $this->location_manager);
        $this->addon_forms_manager = new TIGON_Addon_Forms_Manager($this->api_client);
        $this->background_processor = new TIGON_Background_Processor($this->vehicle_importer);
        
        if (is_admin()) {
            $this->admin_interface = new TIGON_Admin_Interface(
                $this->vehicle_importer,
                $this->location_manager,
                $this->background_processor
            );
        }
        
        // Initialize scheduled tasks
        $this->init_cron_tasks();
    }
    
    /**
     * Initialize WordPress hooks
     */
    private function init_hooks() {
        add_action('init', array($this, 'load_textdomain'));
        add_action('wp_ajax_tigon_import_vehicles', array($this, 'ajax_import_vehicles'));
        add_action('wp_ajax_tigon_check_import_status', array($this, 'ajax_check_import_status'));
        add_action('tigon_scheduled_import', array($this, 'scheduled_import'));
    }
    
    /**
     * Load plugin text domain
     */
    public function load_textdomain() {
        load_plugin_textdomain(
            'tigon-dms-bridge',
            false,
            dirname(plugin_basename(TIGON_DMS_BRIDGE_PLUGIN_FILE)) . '/languages/'
        );
    }
    
    /**
     * Initialize cron tasks
     */
    private function init_cron_tasks() {
        if (!wp_next_scheduled('tigon_scheduled_import')) {
            wp_schedule_event(time(), 'hourly', 'tigon_scheduled_import');
        }
    }
    
    /**
     * Handle AJAX import request
     */
    public function ajax_import_vehicles() {
        check_ajax_referer('tigon_import_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions', 'tigon-dms-bridge'));
        }
        
        $import_type = sanitize_text_field($_POST['import_type'] ?? 'all');
        $location_id = sanitize_text_field($_POST['location_id'] ?? '');
        $manufacturer = sanitize_text_field($_POST['manufacturer'] ?? '');
        
        try {
            $job_id = $this->background_processor->push_to_queue([
                'action' => 'import_vehicles',
                'import_type' => $import_type,
                'location_id' => $location_id,
                'manufacturer' => $manufacturer
            ]);
            
            wp_send_json_success([
                'message' => __('Import started successfully', 'tigon-dms-bridge'),
                'job_id' => $job_id
            ]);
        } catch (Exception $e) {
            wp_send_json_error([
                'message' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * Check import status via AJAX
     */
    public function ajax_check_import_status() {
        check_ajax_referer('tigon_import_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions', 'tigon-dms-bridge'));
        }
        
        $job_id = sanitize_text_field($_POST['job_id'] ?? '');
        $status = $this->background_processor->get_job_status($job_id);
        
        wp_send_json_success($status);
    }
    
    /**
     * Handle scheduled import
     */
    public function scheduled_import() {
        $auto_import_enabled = get_option('tigon_auto_import_enabled', false);
        
        if ($auto_import_enabled) {
            $this->background_processor->push_to_queue([
                'action' => 'import_vehicles',
                'import_type' => 'all',
                'scheduled' => true
            ]);
        }
    }
    
    /**
     * Plugin activation
     */
    public static function activate() {
        // Create plugin options
        add_option('tigon_dms_bridge_version', TIGON_DMS_BRIDGE_VERSION);
        add_option('tigon_api_endpoint', '');
        add_option('tigon_api_key', '');
        add_option('tigon_auto_import_enabled', false);
        add_option('tigon_import_batch_size', 50);
        
        // Create custom tables if needed
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'tigon_import_logs';
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            job_id varchar(255) NOT NULL,
            status varchar(50) NOT NULL,
            message text,
            progress int(3) DEFAULT 0,
            total_items int(11) DEFAULT 0,
            processed_items int(11) DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY job_id (job_id)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    /**
     * Plugin deactivation
     */
    public static function deactivate() {
        // Clear scheduled events
        wp_clear_scheduled_hook('tigon_scheduled_import');
    }
}

// Check if WooCommerce is active
function tigon_dms_bridge_check_woocommerce() {
    if (!class_exists('WooCommerce')) {
        add_action('admin_notices', function() {
            echo '<div class="error notice"><p>';
            echo __('TIGON DMS Bridge requires WooCommerce to be installed and active.', 'tigon-dms-bridge');
            echo '</p></div>';
        });
        return false;
    }
    return true;
}

// Initialize the plugin
function tigon_dms_bridge_init() {
    if (!tigon_dms_bridge_check_woocommerce()) {
        return;
    }
    
    // Initialize the plugin
    $tigon_dms_bridge = new TIGON_DMS_Bridge();
    $tigon_dms_bridge->init();
}

// Hook into WordPress
add_action('plugins_loaded', 'tigon_dms_bridge_init');

// Activation hook
register_activation_hook(__FILE__, function() {
    if (!tigon_dms_bridge_check_woocommerce()) {
        wp_die(__('WooCommerce must be installed and active to use TIGON DMS Bridge.', 'tigon-dms-bridge'));
    }
    
    // Create necessary database tables and options
    TIGON_DMS_Bridge::activate();
});

// Deactivation hook
register_deactivation_hook(__FILE__, function() {
    TIGON_DMS_Bridge::deactivate();
});