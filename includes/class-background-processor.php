<?php
/**
 * Background Processor Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class Background_Processor {
    
    private $vehicle_importer;
    private $queue_option = 'chimera_import_queue';
    private $processing_option = 'chimera_import_processing';
    
    public function __construct($vehicle_importer) {
        $this->vehicle_importer = $vehicle_importer;
        $this->init_hooks();
    }
    
    /**
     * Initialize hooks
     */
    private function init_hooks() {
        add_action('wp_ajax_nopriv_chimera_process_queue', array($this, 'process_queue'));
        add_action('chimera_process_background_queue', array($this, 'process_queue'));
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
        if (!wp_next_scheduled('chimera_process_background_queue')) {
            wp_schedule_single_event(time() + 10, 'chimera_process_background_queue');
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
                wp_schedule_single_event(time() + 5, 'chimera_process_background_queue');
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
        $table_name = $wpdb->prefix . 'chimera_import_logs';
        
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
        $table_name = $wpdb->prefix . 'chimera_import_logs';
        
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
        $table_name = $wpdb->prefix . 'chimera_import_logs';
        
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
