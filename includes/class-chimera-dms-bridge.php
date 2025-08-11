<?php
/**
 * Main plugin class
 */

if (!defined('ABSPATH')) {
    exit;
}

class Chimera_DMS_Bridge {
    
    private $api_client;
    private $vehicle_importer;
    private $location_manager;
    private $addon_forms_manager;
    private $background_processor;
    private $admin_interface;
    
    public function __construct() {
        $this->load_dependencies();
        $this->init_hooks();
    }
    
    /**
     * Initialize the plugin
     */
    public function init() {
        // Initialize components
        $this->api_client = new DMS_Bridge_API();
        $this->location_manager = new Location_Manager($this->api_client);
        $this->vehicle_importer = new Vehicle_Importer($this->api_client, $this->location_manager);
        $this->addon_forms_manager = new Addon_Forms_Manager($this->api_client);
        $this->background_processor = new Background_Processor($this->vehicle_importer);
        
        if (is_admin()) {
            $this->admin_interface = new Admin_Interface(
                $this->vehicle_importer,
                $this->location_manager,
                $this->background_processor
            );
        }
        
        // Initialize scheduled tasks
        $this->init_cron_tasks();
    }
    
    /**
     * Load plugin dependencies
     */
    private function load_dependencies() {
        require_once CHIMERA_DMS_BRIDGE_PLUGIN_DIR . 'includes/class-dms-bridge-api.php';
        require_once CHIMERA_DMS_BRIDGE_PLUGIN_DIR . 'includes/class-vehicle-importer.php';
        require_once CHIMERA_DMS_BRIDGE_PLUGIN_DIR . 'includes/class-location-manager.php';
        require_once CHIMERA_DMS_BRIDGE_PLUGIN_DIR . 'includes/class-addon-forms-manager.php';
        require_once CHIMERA_DMS_BRIDGE_PLUGIN_DIR . 'includes/class-background-processor.php';
        
        if (is_admin()) {
            require_once CHIMERA_DMS_BRIDGE_PLUGIN_DIR . 'admin/class-admin-interface.php';
        }
    }
    
    /**
     * Initialize WordPress hooks
     */
    private function init_hooks() {
        add_action('init', array($this, 'load_textdomain'));
        add_action('wp_ajax_chimera_import_vehicles', array($this, 'ajax_import_vehicles'));
        add_action('wp_ajax_chimera_check_import_status', array($this, 'ajax_check_import_status'));
        add_action('chimera_scheduled_import', array($this, 'scheduled_import'));
    }
    
    /**
     * Load plugin text domain
     */
    public function load_textdomain() {
        load_plugin_textdomain(
            'chimera-dms-bridge',
            false,
            dirname(plugin_basename(CHIMERA_DMS_BRIDGE_PLUGIN_FILE)) . '/languages/'
        );
    }
    
    /**
     * Initialize cron tasks
     */
    private function init_cron_tasks() {
        if (!wp_next_scheduled('chimera_scheduled_import')) {
            wp_schedule_event(time(), 'hourly', 'chimera_scheduled_import');
        }
    }
    
    /**
     * Handle AJAX import request
     */
    public function ajax_import_vehicles() {
        check_ajax_referer('chimera_import_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions', 'chimera-dms-bridge'));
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
                'message' => __('Import started successfully', 'chimera-dms-bridge'),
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
        check_ajax_referer('chimera_import_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions', 'chimera-dms-bridge'));
        }
        
        $job_id = sanitize_text_field($_POST['job_id'] ?? '');
        $status = $this->background_processor->get_job_status($job_id);
        
        wp_send_json_success($status);
    }
    
    /**
     * Handle scheduled import
     */
    public function scheduled_import() {
        $auto_import_enabled = get_option('chimera_auto_import_enabled', false);
        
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
        add_option('chimera_dms_bridge_version', CHIMERA_DMS_BRIDGE_VERSION);
        add_option('chimera_api_endpoint', '');
        add_option('chimera_api_key', '');
        add_option('chimera_auto_import_enabled', false);
        add_option('chimera_import_batch_size', 50);
        
        // Create custom tables if needed
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'chimera_import_logs';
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
        wp_clear_scheduled_hook('chimera_scheduled_import');
    }
}
