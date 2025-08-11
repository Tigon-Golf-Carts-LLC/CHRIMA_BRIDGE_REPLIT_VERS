<?php
/**
 * Vehicle Importer Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class Vehicle_Importer {
    
    private $api_client;
    private $location_manager;
    private $batch_size;
    
    public function __construct($api_client, $location_manager) {
        $this->api_client = $api_client;
        $this->location_manager = $location_manager;
        $this->batch_size = get_option('chimera_import_batch_size', 50);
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
                __('Import completed. %d vehicles imported, %d updated. %d errors.', 'chimera-dms-bridge'),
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
            __('Batch import completed. %d vehicles imported, %d updated. %d errors.', 'chimera-dms-bridge'),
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
            'meta_key' => '_chimera_vehicle_id',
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
        $product->update_meta_data('_chimera_vehicle_id', $vehicle_data['id']);
        $product->update_meta_data('_chimera_manufacturer', $vehicle_data['manufacturer'] ?? '');
        $product->update_meta_data('_chimera_model', $vehicle_data['model'] ?? '');
        $product->update_meta_data('_chimera_year', $vehicle_data['year'] ?? '');
        $product->update_meta_data('_chimera_color', $vehicle_data['color'] ?? '');
        $product->update_meta_data('_chimera_location_id', $vehicle_data['location_id'] ?? '');
        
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
                update_post_meta($product_id, '_chimera_vehicle_addons', $addons);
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
        $table_name = $wpdb->prefix . 'chimera_import_logs';
        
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
        error_log('Chimera DMS Bridge: ' . $message);
    }
}
