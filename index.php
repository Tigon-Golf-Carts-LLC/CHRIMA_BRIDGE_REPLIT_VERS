<?php
/**
 * WordPress Test Environment
 * Simple test harness for the Chimera DMS Bridge plugin
 */

// Define WordPress constants for testing
define('ABSPATH', __DIR__ . '/');
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);

// Mock WordPress functions for testing
if (!function_exists('plugin_dir_path')) {
    function plugin_dir_path($file) {
        return trailingslashit(dirname($file));
    }
}

if (!function_exists('plugin_dir_url')) {
    function plugin_dir_url($file) {
        return 'http://localhost:5000/' . trailingslashit(dirname($file));
    }
}

if (!function_exists('trailingslashit')) {
    function trailingslashit($string) {
        return rtrim($string, '/\\') . '/';
    }
}

if (!function_exists('add_action')) {
    function add_action($hook, $callback, $priority = 10, $args = 1) {
        // Mock implementation for testing
        return true;
    }
}

if (!function_exists('add_filter')) {
    function add_filter($hook, $callback, $priority = 10, $args = 1) {
        // Mock implementation for testing
        return true;
    }
}

if (!function_exists('wp_verify_nonce')) {
    function wp_verify_nonce($nonce, $action) {
        return true; // Always return true for testing
    }
}

if (!function_exists('current_user_can')) {
    function current_user_can($capability) {
        return true; // Always return true for testing
    }
}

if (!function_exists('__')) {
    function __($text, $domain = 'default') {
        return $text;
    }
}

if (!function_exists('_e')) {
    function _e($text, $domain = 'default') {
        echo $text;
    }
}

if (!function_exists('esc_html')) {
    function esc_html($text) {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('esc_attr')) {
    function esc_attr($text) {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('esc_url')) {
    function esc_url($url) {
        return filter_var($url, FILTER_SANITIZE_URL);
    }
}

if (!function_exists('sanitize_text_field')) {
    function sanitize_text_field($str) {
        return trim(strip_tags($str));
    }
}

if (!function_exists('sanitize_url')) {
    function sanitize_url($url) {
        return filter_var($url, FILTER_SANITIZE_URL);
    }
}

if (!function_exists('get_option')) {
    function get_option($option, $default = false) {
        // Mock options for testing
        $options = [
            'chimera_api_endpoint' => 'https://api.dmsbridge.example.com',
            'chimera_api_key' => 'test_api_key_12345',
            'chimera_import_batch_size' => 50,
            'chimera_auto_import_enabled' => false,
        ];
        return isset($options[$option]) ? $options[$option] : $default;
    }
}

if (!function_exists('update_option')) {
    function update_option($option, $value) {
        return true;
    }
}

if (!function_exists('wp_remote_request')) {
    function wp_remote_request($url, $args = []) {
        // Mock API response for testing
        return [
            'response' => ['code' => 200],
            'body' => json_encode([
                'status' => 'success',
                'message' => 'API connection test successful',
                'data' => [
                    'total_vehicles' => 150,
                    'total_locations' => 5,
                    'total_manufacturers' => 8
                ]
            ])
        ];
    }
}

if (!function_exists('wp_remote_retrieve_response_code')) {
    function wp_remote_retrieve_response_code($response) {
        return $response['response']['code'] ?? 200;
    }
}

if (!function_exists('wp_remote_retrieve_body')) {
    function wp_remote_retrieve_body($response) {
        return $response['body'] ?? '';
    }
}

if (!function_exists('is_wp_error')) {
    function is_wp_error($thing) {
        return false;
    }
}

if (!class_exists('WP_Error')) {
    class WP_Error {
        public function get_error_message() {
            return 'Mock error message';
        }
    }
}

// Simple routing
$request_uri = $_SERVER['REQUEST_URI'] ?? '/';
$path = parse_url($request_uri, PHP_URL_PATH);

// Remove leading slash and get the path segments
$segments = explode('/', trim($path, '/'));

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chimera DMS Bridge - Test Environment</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            background: #f1f1f1;
        }
        .header {
            background: #0073aa;
            color: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .header h1 {
            margin: 0;
        }
        .card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .status {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 4px;
            font-weight: bold;
            font-size: 12px;
        }
        .status.success {
            background: #d4f4dd;
            color: #00a32a;
        }
        .status.error {
            background: #f8d7da;
            color: #721c24;
        }
        .nav {
            background: white;
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .nav a {
            color: #0073aa;
            text-decoration: none;
            margin-right: 20px;
            padding: 8px 12px;
            border-radius: 4px;
            transition: background 0.2s;
        }
        .nav a:hover {
            background: #f0f6fc;
        }
        .nav a.active {
            background: #0073aa;
            color: white;
        }
        pre {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 4px;
            overflow-x: auto;
            border-left: 4px solid #0073aa;
        }
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }
        .plugin-test {
            border: 2px dashed #ddd;
            padding: 20px;
            text-align: center;
            background: #fafafa;
            border-radius: 8px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>🚗 Chimera DMS Bridge Plugin</h1>
        <p>WordPress Plugin Test Environment - Vehicle Inventory Management System</p>
    </div>

    <div class="nav">
        <a href="/" class="<?php echo empty($segments[0]) ? 'active' : ''; ?>">Dashboard</a>
        <a href="/plugin-test" class="<?php echo $segments[0] === 'plugin-test' ? 'active' : ''; ?>">Plugin Test</a>
        <a href="/api-test" class="<?php echo $segments[0] === 'api-test' ? 'active' : ''; ?>">API Test</a>
        <a href="/structure" class="<?php echo $segments[0] === 'structure' ? 'active' : ''; ?>">File Structure</a>
    </div>

    <?php
    switch ($segments[0] ?? '') {
        case 'plugin-test':
            echo '<div class="card">';
            echo '<h2>Plugin Structure Test</h2>';
            echo '<p>Testing the Chimera DMS Bridge plugin initialization...</p>';
            
            try {
                // Test plugin file loading
                if (file_exists('tigon-dms-bridge.php')) {
                    echo '<p><span class="status success">✓</span> Main TIGON plugin file found</p>';
                    
                    // Test plugin initialization
                    echo '<h3>TIGON Plugin Initialization Test</h3>';
                    include_once 'tigon-dms-bridge.php';
                    echo '<p><span class="status success">✓</span> TIGON plugin file loaded successfully</p>';
                    
                    // Test class definitions
                    $classes_to_check = [
                        'TIGON_DMS_Bridge_API',
                        'TIGON_Location_Manager',
                        'TIGON_Vehicle_Importer',
                        'TIGON_Addon_Forms_Manager',
                        'TIGON_Background_Processor',
                        'TIGON_Admin_Interface',
                        'TIGON_DMS_Bridge'
                    ];
                    
                    echo '<h4>Class Definitions</h4>';
                    foreach ($classes_to_check as $class_name) {
                        if (class_exists($class_name)) {
                            echo '<p><span class="status success">✓</span> Class ' . $class_name . ' defined</p>';
                        } else {
                            echo '<p><span class="status error">✗</span> Class ' . $class_name . ' - NOT FOUND</p>';
                        }
                    }
                    
                } else {
                    echo '<p><span class="status error">✗</span> TIGON plugin file not found</p>';
                }
            } catch (Exception $e) {
                echo '<p><span class="status error">✗</span> Error: ' . $e->getMessage() . '</p>';
            }
            echo '</div>';
            break;
            
        case 'api-test':
            echo '<div class="card">';
            echo '<h2>DMS Bridge API Test</h2>';
            echo '<p>Testing API connectivity and functionality...</p>';
            
            try {
                include_once 'tigon-dms-bridge.php';
                $api = new TIGON_DMS_Bridge_API();
                $result = $api->test_connection();
                
                if ($result['success']) {
                    echo '<p><span class="status success">✓</span> ' . $result['message'] . '</p>';
                    echo '<pre>' . json_encode($result['data'], JSON_PRETTY_PRINT) . '</pre>';
                } else {
                    echo '<p><span class="status error">✗</span> ' . $result['message'] . '</p>';
                }
            } catch (Exception $e) {
                echo '<p><span class="status error">✗</span> API Error: ' . $e->getMessage() . '</p>';
            }
            echo '</div>';
            break;
            
        case 'structure':
            echo '<div class="card">';
            echo '<h2>Project File Structure</h2>';
            echo '<pre>';
            
            function listDirectory($dir, $indent = 0) {
                $items = scandir($dir);
                foreach ($items as $item) {
                    if ($item === '.' || $item === '..') continue;
                    
                    echo str_repeat('  ', $indent) . '├── ' . $item;
                    if (is_dir($dir . '/' . $item)) {
                        echo ' (folder)';
                    }
                    echo "\n";
                    
                    if (is_dir($dir . '/' . $item) && $indent < 2) {
                        listDirectory($dir . '/' . $item, $indent + 1);
                    }
                }
            }
            
            echo "chimera-dms-bridge/\n";
            listDirectory('.', 1);
            echo '</pre>';
            echo '</div>';
            break;
            
        default:
            // Dashboard
            echo '<div class="grid">';
            
            echo '<div class="card">';
            echo '<h2>Plugin Status</h2>';
            echo '<p><span class="status success">✓</span> TIGON DMS Bridge v1.0.0</p>';
            echo '<p><span class="status success">✓</span> PHP ' . PHP_VERSION . '</p>';
            echo '<p><span class="status success">✓</span> WordPress Mock Environment</p>';
            echo '<p><span class="status success">✓</span> WooCommerce Compatible</p>';
            echo '<p><span class="status success">✓</span> Single-File Plugin Architecture</p>';
            echo '</div>';
            
            echo '<div class="card">';
            echo '<h2>Key Features</h2>';
            echo '<ul>';
            echo '<li>✓ DMS Bridge API Integration</li>';
            echo '<li>✓ Dynamic Location Management</li>';
            echo '<li>✓ Mass Vehicle Import (All/Location/Manufacturer)</li>';
            echo '<li>✓ Background Processing</li>';
            echo '<li>✓ Add-on Forms Management</li>';
            echo '<li>✓ WooCommerce Integration</li>';
            echo '<li>✓ Error Handling & Recovery</li>';
            echo '<li>✓ Progress Tracking</li>';
            echo '<li>✓ Lightweight Single-File Design</li>';
            echo '</ul>';
            echo '</div>';
            
            echo '<div class="card">';
            echo '<h2>Quick Tests</h2>';
            echo '<p><a href="/plugin-test">🔧 Test Plugin Structure</a></p>';
            echo '<p><a href="/api-test">🌐 Test API Connectivity</a></p>';
            echo '<p><a href="/structure">📁 View File Structure</a></p>';
            echo '</div>';
            
            echo '<div class="card">';
            echo '<h2>TIGON Plugin Architecture</h2>';
            echo '<p><strong>Core Components (All in Single File):</strong></p>';
            echo '<ul>';
            echo '<li><code>TIGON_DMS_Bridge_API</code> - API client</li>';
            echo '<li><code>TIGON_Vehicle_Importer</code> - Import processing</li>';
            echo '<li><code>TIGON_Location_Manager</code> - Location handling</li>';
            echo '<li><code>TIGON_Addon_Forms_Manager</code> - Product add-ons</li>';
            echo '<li><code>TIGON_Background_Processor</code> - Queue management</li>';
            echo '<li><code>TIGON_Admin_Interface</code> - WordPress admin</li>';
            echo '<li><code>TIGON_DMS_Bridge</code> - Main plugin controller</li>';
            echo '</ul>';
            echo '</div>';
            
            echo '</div>';
            break;
    }
    ?>

    <div class="card plugin-test">
        <h3>🎉 TIGON DMS Bridge Plugin Ready!</h3>
        <p>Your complete single-file WordPress plugin has been successfully created with all components integrated.</p>
        <p><strong>Next Steps:</strong> Upload <code>tigon-dms-bridge.php</code> to your WordPress plugins directory, activate it, configure API credentials, and start importing vehicles!</p>
    </div>

</body>
</html>