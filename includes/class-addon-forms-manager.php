<?php
/**
 * Add-on Forms Manager Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class Addon_Forms_Manager {
    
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
        
        $vehicle_id = $product->get_meta('_chimera_vehicle_id');
        if (!$vehicle_id) {
            return;
        }
        
        $addons = $product->get_meta('_chimera_vehicle_addons');
        if (empty($addons)) {
            return;
        }
        
        $this->render_addon_form($addons);
    }
    
    /**
     * Render add-on form
     */
    private function render_addon_form($addons) {
        echo '<div class="chimera-vehicle-addons">';
        echo '<h3>' . __('Available Add-ons', 'chimera-dms-bridge') . '</h3>';
        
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
        $field_id = 'chimera_addon_' . sanitize_title($addon['name']);
        $field_type = $addon['type'] ?? 'checkbox';
        $required = $addon['required'] ?? false;
        
        echo '<div class="chimera-addon-field">';
        echo '<label for="' . esc_attr($field_id) . '">';
        
        switch ($field_type) {
            case 'checkbox':
                echo '<input type="checkbox" id="' . esc_attr($field_id) . '" name="chimera_addons[' . esc_attr($addon['id']) . ']" value="1" data-price="' . esc_attr($addon['price'] ?? 0) . '"' . ($required ? ' required' : '') . '>';
                echo esc_html($addon['name']);
                if (!empty($addon['price'])) {
                    echo ' <span class="price">(+' . wc_price($addon['price']) . ')</span>';
                }
                break;
                
            case 'select':
                echo esc_html($addon['name']) . ':';
                echo '<select id="' . esc_attr($field_id) . '" name="chimera_addons[' . esc_attr($addon['id']) . ']"' . ($required ? ' required' : '') . '>';
                echo '<option value="">' . __('Select option', 'chimera-dms-bridge') . '</option>';
                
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
                    echo '<input type="radio" name="chimera_addons[' . esc_attr($addon['id']) . ']" value="' . esc_attr($option['value']) . '" data-price="' . esc_attr($option['price'] ?? 0) . '"' . ($required ? ' required' : '') . '>';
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
                    echo '<textarea id="' . esc_attr($field_id) . '" name="chimera_addons[' . esc_attr($addon['id']) . ']" placeholder="' . esc_attr($addon['placeholder'] ?? '') . '"' . ($required ? ' required' : '') . '></textarea>';
                } else {
                    echo '<input type="text" id="' . esc_attr($field_id) . '" name="chimera_addons[' . esc_attr($addon['id']) . ']" placeholder="' . esc_attr($addon['placeholder'] ?? '') . '"' . ($required ? ' required' : '') . '>';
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
                
                $('.chimera-vehicle-addons input[type="checkbox"]:checked, .chimera-vehicle-addons select option:selected, .chimera-vehicle-addons input[type="radio"]:checked').each(function() {
                    var price = parseFloat($(this).data('price')) || 0;
                    additionalPrice += price;
                });
                
                var newPrice = basePrice + additionalPrice;
                $('.woocommerce-Price-amount').text(wc_price_format(newPrice));
            }
            
            $('.chimera-vehicle-addons input, .chimera-vehicle-addons select').on('change', updatePrice);
            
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
        if (isset($_POST['chimera_addons']) && !empty($_POST['chimera_addons'])) {
            $cart_item_data['chimera_addons'] = sanitize_text_field($_POST['chimera_addons']);
            $cart_item_data['unique_key'] = md5(microtime() . rand());
        }
        
        return $cart_item_data;
    }
    
    /**
     * Display addon data in cart
     */
    public function display_addon_data_in_cart($item_data, $cart_item) {
        if (isset($cart_item['chimera_addons'])) {
            $addons = $cart_item['chimera_addons'];
            $product = $cart_item['data'];
            $vehicle_addons = $product->get_meta('_chimera_vehicle_addons');
            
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
        if (isset($values['chimera_addons'])) {
            $item->add_meta_data('_chimera_addons', $values['chimera_addons'], true);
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
