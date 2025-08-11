<?php
/**
 * DMS Bridge API Client
 */

if (!defined('ABSPATH')) {
    exit;
}

class DMS_Bridge_API {
    
    private $api_endpoint;
    private $api_key;
    private $timeout;
    
    public function __construct() {
        $this->api_endpoint = rtrim(get_option('chimera_api_endpoint', ''), '/');
        $this->api_key = get_option('chimera_api_key', '');
        $this->timeout = 30;
    }
    
    /**
     * Make API request
     */
    private function make_request($endpoint, $method = 'GET', $data = null) {
        if (empty($this->api_endpoint) || empty($this->api_key)) {
            throw new Exception(__('API endpoint or key not configured', 'chimera-dms-bridge'));
        }
        
        $url = $this->api_endpoint . '/' . ltrim($endpoint, '/');
        
        $args = [
            'method' => $method,
            'timeout' => $this->timeout,
            'headers' => [
                'Authorization' => 'Bearer ' . $this->api_key,
                'Content-Type' => 'application/json',
                'User-Agent' => 'Chimera-DMS-Bridge/' . CHIMERA_DMS_BRIDGE_VERSION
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
        return $this->make_request("vehicles", 'GET', null, [
            'location_id' => $location_id,
            'page' => $page,
            'limit' => $limit
        ]);
    }
    
    /**
     * Get vehicles by manufacturer
     */
    public function get_vehicles_by_manufacturer($manufacturer, $page = 1, $limit = 50) {
        return $this->make_request("vehicles", 'GET', null, [
            'manufacturer' => $manufacturer,
            'page' => $page,
            'limit' => $limit
        ]);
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
                'message' => __('API connection successful', 'chimera-dms-bridge'),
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
