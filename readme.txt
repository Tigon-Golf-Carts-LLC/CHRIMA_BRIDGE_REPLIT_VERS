=== TIGON DMS Bridge ===
Contributors: yourname
Tags: woocommerce, vehicles, inventory, dms, import, tigon
Requires at least: 6.0
Tested up to: 6.4
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Complete WordPress plugin that integrates vehicle inventory management with DMS Bridge API for dynamic location-aware inventory management and add-on forms.

== Description ==

TIGON DMS Bridge is a powerful, lightweight WordPress plugin that seamlessly integrates with the DMS Bridge API to provide comprehensive vehicle inventory management for WooCommerce stores. Perfect for golf cart dealerships, vehicle rental companies, and multi-location automotive businesses.

**Key Features:**

* **Complete DMS Bridge API Integration** - Full integration with DMS Bridge API for real-time vehicle data
* **Dynamic Location Management** - Location-aware inventory with automatic dealership updates
* **Mass Import Capabilities** - Import all vehicles, by location, or by manufacturer
* **WooCommerce Integration** - Creates and updates WooCommerce products automatically
* **Add-on Forms Management** - Dynamic product add-ons based on vehicle specifications
* **Background Processing** - Heavy operations run in the background without affecting site performance
* **Error Handling & Recovery** - Robust error handling with detailed logging and crash resistance
* **Progress Tracking** - Real-time progress tracking for import operations
* **Lightweight Operation** - Optimized to minimize database calls and memory usage
* **Single File Plugin** - All functionality contained in one file for easy installation and management

**Perfect For:**

* Golf cart dealerships
* Vehicle rental companies  
* Multi-location automotive businesses
* Any business selling vehicles through WooCommerce

**Technical Highlights:**

* Modern PHP 8+ compatibility
* WordPress 6.x support
* Memory-efficient batch processing
* Comprehensive error logging
* Background job processing
* RESTful API integration
* Responsive admin interface
* Single-file architecture

== Installation ==

1. Upload the `tigon-dms-bridge.php` file to the `/wp-content/plugins/` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress
3. Make sure WooCommerce is installed and activated
4. Go to TIGON DMS > Settings to configure your DMS Bridge API credentials
5. Test your API connection
6. Navigate to TIGON DMS > Import Vehicles to begin importing your inventory

== Configuration ==

After installation, you'll need to configure the plugin:

1. **API Settings**
   - Set your DMS Bridge API endpoint URL
   - Enter your API key
   - Test the connection

2. **Import Settings**
   - Configure batch size (default: 50)
   - Enable/disable automatic hourly imports
   - Set up location preferences

3. **Test Import**
   - Start with a small location-based import to test functionality
   - Monitor the import progress and results
   - Review created WooCommerce products

== Frequently Asked Questions ==

= What is the DMS Bridge API? =

The DMS Bridge API is a service that provides standardized access to dealership management system data, allowing for real-time synchronization of vehicle inventory, pricing, and specifications.

= Can I import vehicles from multiple locations? =

Yes! The plugin supports multi-location imports and can filter imports by specific dealership locations.

= Will this work with my existing WooCommerce products? =

The plugin intelligently detects existing products and updates them rather than creating duplicates, based on the vehicle ID from the DMS Bridge API.

= How does background processing work? =

Large imports are processed in the background using WordPress cron jobs, preventing timeouts and allowing you to continue using your site while imports run.

= What happens if an import fails? =

The plugin includes comprehensive error handling and logging. Failed imports can be retried, and detailed error messages help identify and resolve issues.

= Can I customize the vehicle product display? =

Yes! The plugin integrates seamlessly with WooCommerce's existing customization options and includes built-in vehicle specifications display.

= Why is this a single-file plugin? =

The single-file architecture makes installation, management, and updates extremely simple while maintaining all the advanced functionality of a multi-file plugin.

== Screenshots ==

1. Main dashboard showing API connection status and quick actions
2. Import interface with options for different import types
3. Location management with vehicle counts and import controls
4. Settings page for API and import configuration
5. Progress tracking during vehicle imports
6. Vehicle product page with specifications and add-ons

== Changelog ==

= 1.0.0 =
* Initial release
* Complete DMS Bridge API integration
* Mass import functionality (all vehicles, by location, by manufacturer)
* Background processing with progress tracking
* Location-aware inventory management
* Add-on forms integration
* Comprehensive error handling and logging
* WordPress 6.x and PHP 8+ compatibility
* WooCommerce integration with automatic product creation/updates
* Single-file plugin architecture for easy management

== Upgrade Notice ==

= 1.0.0 =
Initial release of TIGON DMS Bridge - requires WooCommerce and DMS Bridge API access.

== Support ==

For support, feature requests, or bug reports, please contact [your support information].

== Credits ==

This plugin integrates with the DMS Bridge API and requires valid API credentials. WooCommerce integration provides seamless e-commerce functionality.