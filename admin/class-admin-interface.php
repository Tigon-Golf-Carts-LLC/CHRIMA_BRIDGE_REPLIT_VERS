<?php
/**
 * Admin Interface Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class Admin_Interface {
    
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
            __('Chimera DMS Bridge', 'chimera-dms-bridge'),
            __('Chimera DMS', 'chimera-dms-bridge'),
            'manage_options',
            'chimera-dms-bridge',
            array($this, 'render_main_page'),
            'dashicons-car',
            30
        );
        
        add_submenu_page(
            'chimera-dms-bridge',
            __('Import Vehicles', 'chimera-dms-bridge'),
            __('Import Vehicles', 'chimera-dms-bridge'),
            'manage_options',
            'chimera-import',
            array($this, 'render_import_page')
        );
        
        add_submenu_page(
            'chimera-dms-bridge',
            __('Locations', 'chimera-dms-bridge'),
            __('Locations', 'chimera-dms-bridge'),
            'manage_options',
            'chimera-locations',
            array($this, 'render_locations_page')
        );
        
        add_submenu_page(
            'chimera-dms-bridge',
            __('Settings', 'chimera-dms-bridge'),
            __('Settings', 'chimera-dms-bridge'),
            'manage_options',
            'chimera-settings',
            array($this, 'render_settings_page')
        );
    }
    
    /**
     * Enqueue admin assets
     */
    public function enqueue_admin_assets($hook) {
        if (strpos($hook, 'chimera') === false) {
            return;
        }
        
        wp_enqueue_style(
            'chimera-admin-styles',
            CHIMERA_DMS_BRIDGE_PLUGIN_URL . 'admin/assets/admin-styles.css',
            [],
            CHIMERA_DMS_BRIDGE_VERSION
        );
        
        wp_enqueue_script(
            'chimera-admin-scripts',
            CHIMERA_DMS_BRIDGE_PLUGIN_URL . 'admin/assets/admin-scripts.js',
            ['jquery'],
            CHIMERA_DMS_BRIDGE_VERSION,
            true
        );
        
        wp_localize_script('chimera-admin-scripts', 'chimeraAdmin', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('chimera_import_nonce'),
            'strings' => [
                'importStarted' => __('Import started successfully', 'chimera-dms-bridge'),
                'importError' => __('Import failed', 'chimera-dms-bridge'),
                'pleaseWait' => __('Please wait...', 'chimera-dms-bridge'),
                'confirmMassImport' => __('Are you sure you want to import all vehicles? This may take a while.', 'chimera-dms-bridge')
            ]
        ]);
    }
    
    /**
     * Handle settings
     */
    public function handle_settings() {
        if (!isset($_POST['chimera_settings_nonce']) || !wp_verify_nonce($_POST['chimera_settings_nonce'], 'chimera_settings')) {
            return;
        }
        
        if (!current_user_can('manage_options')) {
            return;
        }
        
        // API Settings
        if (isset($_POST['chimera_api_endpoint'])) {
            update_option('chimera_api_endpoint', sanitize_url($_POST['chimera_api_endpoint']));
        }
        
        if (isset($_POST['chimera_api_key'])) {
            update_option('chimera_api_key', sanitize_text_field($_POST['chimera_api_key']));
        }
        
        // Import Settings
        if (isset($_POST['chimera_import_batch_size'])) {
            $batch_size = intval($_POST['chimera_import_batch_size']);
            if ($batch_size > 0 && $batch_size <= 200) {
                update_option('chimera_import_batch_size', $batch_size);
            }
        }
        
        if (isset($_POST['chimera_auto_import_enabled'])) {
            update_option('chimera_auto_import_enabled', 1);
        } else {
            update_option('chimera_auto_import_enabled', 0);
        }
        
        add_action('admin_notices', function() {
            echo '<div class="notice notice-success"><p>' . __('Settings saved successfully.', 'chimera-dms-bridge') . '</p></div>';
        });
    }
    
    /**
     * Show admin notices
     */
    public function show_admin_notices() {
        $api_endpoint = get_option('chimera_api_endpoint', '');
        $api_key = get_option('chimera_api_key', '');
        
        if (empty($api_endpoint) || empty($api_key)) {
            echo '<div class="notice notice-warning">';
            echo '<p>' . sprintf(
                __('Chimera DMS Bridge is not configured. Please <a href="%s">configure your API settings</a>.', 'chimera-dms-bridge'),
                admin_url('admin.php?page=chimera-settings')
            ) . '</p>';
            echo '</div>';
        }
    }
    
    /**
     * Render main page
     */
    public function render_main_page() {
        require_once CHIMERA_DMS_BRIDGE_PLUGIN_DIR . 'admin/views/admin-page.php';
    }
    
    /**
     * Render import page
     */
    public function render_import_page() {
        $locations = $this->location_manager->get_cached_locations();
        $manufacturers = $this->get_manufacturers();
        $queue_size = $this->background_processor->get_queue_size();
        
        require_once CHIMERA_DMS_BRIDGE_PLUGIN_DIR . 'admin/views/import-status.php';
    }
    
    /**
     * Render locations page
     */
    public function render_locations_page() {
        $locations = $this->location_manager->get_location_statistics();
        
        echo '<div class="wrap">';
        echo '<h1>' . __('Dealership Locations', 'chimera-dms-bridge') . '</h1>';
        
        if (empty($locations)) {
            echo '<p>' . __('No locations found. Please check your API configuration.', 'chimera-dms-bridge') . '</p>';
            return;
        }
        
        echo '<table class="wp-list-table widefat fixed striped">';
        echo '<thead><tr>';
        echo '<th>' . __('Name', 'chimera-dms-bridge') . '</th>';
        echo '<th>' . __('Address', 'chimera-dms-bridge') . '</th>';
        echo '<th>' . __('Contact', 'chimera-dms-bridge') . '</th>';
        echo '<th>' . __('Vehicles', 'chimera-dms-bridge') . '</th>';
        echo '<th>' . __('Actions', 'chimera-dms-bridge') . '</th>';
        echo '</tr></thead><tbody>';
        
        foreach ($locations as $location_id => $location) {
            echo '<tr>';
            echo '<td><strong>' . esc_html($location['name']) . '</strong></td>';
            echo '<td>' . esc_html($location['address']) . '</td>';
            echo '<td>';
            if (!empty($location['phone'])) {
                echo __('Phone:', 'chimera-dms-bridge') . ' ' . esc_html($location['phone']) . '<br>';
            }
            if (!empty($location['email'])) {
                echo __('Email:', 'chimera-dms-bridge') . ' ' . esc_html($location['email']);
            }
            echo '</td>';
            echo '<td>' . intval($location['vehicle_count']) . '</td>';
            echo '<td>';
            echo '<button class="button button-secondary import-location" data-location="' . esc_attr($location_id) . '">';
            echo __('Import Vehicles', 'chimera-dms-bridge');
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
        $api_endpoint = get_option('chimera_api_endpoint', '');
        $api_key = get_option('chimera_api_key', '');
        $batch_size = get_option('chimera_import_batch_size', 50);
        $auto_import = get_option('chimera_auto_import_enabled', false);
        
        echo '<div class="wrap">';
        echo '<h1>' . __('Chimera DMS Bridge Settings', 'chimera-dms-bridge') . '</h1>';
        
        echo '<form method="post" action="">';
        wp_nonce_field('chimera_settings', 'chimera_settings_nonce');
        
        echo '<table class="form-table">';
        
        // API Settings
        echo '<tr><th colspan="2"><h2>' . __('API Configuration', 'chimera-dms-bridge') . '</h2></th></tr>';
        
        echo '<tr>';
        echo '<th scope="row"><label for="chimera_api_endpoint">' . __('API Endpoint', 'chimera-dms-bridge') . '</label></th>';
        echo '<td><input type="url" id="chimera_api_endpoint" name="chimera_api_endpoint" value="' . esc_attr($api_endpoint) . '" class="regular-text" required>';
        echo '<p class="description">' . __('The DMS Bridge API endpoint URL.', 'chimera-dms-bridge') . '</p></td>';
        echo '</tr>';
        
        echo '<tr>';
        echo '<th scope="row"><label for="chimera_api_key">' . __('API Key', 'chimera-dms-bridge') . '</label></th>';
        echo '<td><input type="password" id="chimera_api_key" name="chimera_api_key" value="' . esc_attr($api_key) . '" class="regular-text" required>';
        echo '<p class="description">' . __('Your DMS Bridge API key.', 'chimera-dms-bridge') . '</p></td>';
        echo '</tr>';
        
        // Import Settings
        echo '<tr><th colspan="2"><h2>' . __('Import Settings', 'chimera-dms-bridge') . '</h2></th></tr>';
        
        echo '<tr>';
        echo '<th scope="row"><label for="chimera_import_batch_size">' . __('Batch Size', 'chimera-dms-bridge') . '</label></th>';
        echo '<td><input type="number" id="chimera_import_batch_size" name="chimera_import_batch_size" value="' . esc_attr($batch_size) . '" min="1" max="200" class="small-text">';
        echo '<p class="description">' . __('Number of vehicles to process in each batch.', 'chimera-dms-bridge') . '</p></td>';
        echo '</tr>';
        
        echo '<tr>';
        echo '<th scope="row">' . __('Auto Import', 'chimera-dms-bridge') . '</th>';
        echo '<td><label for="chimera_auto_import_enabled">';
        echo '<input type="checkbox" id="chimera_auto_import_enabled" name="chimera_auto_import_enabled" value="1"' . checked($auto_import, true, false) . '>';
        echo ' ' . __('Enable automatic hourly imports', 'chimera-dms-bridge');
        echo '</label></td>';
        echo '</tr>';
        
        echo '</table>';
        
        submit_button();
        echo '</form>';
        
        // Test connection
        echo '<div class="chimera-test-connection">';
        echo '<h2>' . __('Test API Connection', 'chimera-dms-bridge') . '</h2>';
        echo '<button type="button" class="button button-secondary" id="test-api-connection">' . __('Test Connection', 'chimera-dms-bridge') . '</button>';
        echo '<div id="connection-result"></div>';
        echo '</div>';
        
        echo '</div>';
    }
    
    /**
     * Get manufacturers from API
     */
    private function get_manufacturers() {
        try {
            $api_client = new DMS_Bridge_API();
            $response = $api_client->get_manufacturers();
            return $response['data'] ?? [];
        } catch (Exception $e) {
            return [];
        }
    }
}
