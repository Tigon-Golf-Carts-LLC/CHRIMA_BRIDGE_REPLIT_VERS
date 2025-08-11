<?php
/**
 * Plugin Name: Chimera DMS Bridge
 * Plugin URI: https://example.com/chimera-dms-bridge
 * Description: WordPress plugin that integrates Chimera vehicle import functionality with DMS Bridge API for dynamic location-aware inventory management
 * Version: 1.0.0
 * Author: Your Name
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: chimera-dms-bridge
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
define('CHIMERA_DMS_BRIDGE_VERSION', '1.0.0');
define('CHIMERA_DMS_BRIDGE_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('CHIMERA_DMS_BRIDGE_PLUGIN_URL', plugin_dir_url(__FILE__));
define('CHIMERA_DMS_BRIDGE_PLUGIN_FILE', __FILE__);

// Check if WooCommerce is active
function chimera_dms_bridge_check_woocommerce() {
    if (!class_exists('WooCommerce')) {
        add_action('admin_notices', function() {
            echo '<div class="error notice"><p>';
            echo __('Chimera DMS Bridge requires WooCommerce to be installed and active.', 'chimera-dms-bridge');
            echo '</p></div>';
        });
        return false;
    }
    return true;
}

// Initialize the plugin
function chimera_dms_bridge_init() {
    if (!chimera_dms_bridge_check_woocommerce()) {
        return;
    }
    
    // Load main plugin class
    require_once CHIMERA_DMS_BRIDGE_PLUGIN_DIR . 'includes/class-chimera-dms-bridge.php';
    
    // Initialize the plugin
    $chimera_dms_bridge = new Chimera_DMS_Bridge();
    $chimera_dms_bridge->init();
}

// Hook into WordPress
add_action('plugins_loaded', 'chimera_dms_bridge_init');

// Activation hook
register_activation_hook(__FILE__, function() {
    if (!chimera_dms_bridge_check_woocommerce()) {
        wp_die(__('WooCommerce must be installed and active to use Chimera DMS Bridge.', 'chimera-dms-bridge'));
    }
    
    // Create necessary database tables and options
    require_once CHIMERA_DMS_BRIDGE_PLUGIN_DIR . 'includes/class-chimera-dms-bridge.php';
    Chimera_DMS_Bridge::activate();
});

// Deactivation hook
register_deactivation_hook(__FILE__, function() {
    require_once CHIMERA_DMS_BRIDGE_PLUGIN_DIR . 'includes/class-chimera-dms-bridge.php';
    Chimera_DMS_Bridge::deactivate();
});
