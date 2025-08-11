<?php
/**
 * Location Manager Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class Location_Manager {
    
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
            update_option('chimera_cached_locations', $locations);
            update_option('chimera_locations_last_updated', current_time('timestamp'));
            return true;
        }
        
        return false;
    }
    
    /**
     * Get cached locations
     */
    public function get_cached_locations() {
        $locations = get_option('chimera_cached_locations', []);
        $last_updated = get_option('chimera_locations_last_updated', 0);
        
        // Refresh cache if older than 1 hour
        if (empty($locations) || (current_time('timestamp') - $last_updated) > 3600) {
            $this->update_location_cache();
            $locations = get_option('chimera_cached_locations', []);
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
            'meta_key' => '_chimera_location_id',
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
