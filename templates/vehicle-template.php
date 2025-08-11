<?php
/**
 * Vehicle Product Template
 * This template can be used to customize the display of vehicle products
 */

if (!defined('ABSPATH')) {
    exit;
}

global $product;

// Get vehicle-specific meta data
$vehicle_id = $product->get_meta('_chimera_vehicle_id');
$manufacturer = $product->get_meta('_chimera_manufacturer');
$model = $product->get_meta('_chimera_model');
$year = $product->get_meta('_chimera_year');
$color = $product->get_meta('_chimera_color');
$location_id = $product->get_meta('_chimera_location_id');

// Get location info
$location_manager = new Location_Manager(new DMS_Bridge_API());
$location_name = $location_manager->get_location_name($location_id);
?>

<div class="chimera-vehicle-details">
    <?php if ($manufacturer || $model || $year): ?>
        <div class="vehicle-specs">
            <h3><?php _e('Vehicle Specifications', 'chimera-dms-bridge'); ?></h3>
            <table class="vehicle-specs-table">
                <?php if ($manufacturer): ?>
                    <tr>
                        <td><strong><?php _e('Manufacturer:', 'chimera-dms-bridge'); ?></strong></td>
                        <td><?php echo esc_html($manufacturer); ?></td>
                    </tr>
                <?php endif; ?>
                
                <?php if ($model): ?>
                    <tr>
                        <td><strong><?php _e('Model:', 'chimera-dms-bridge'); ?></strong></td>
                        <td><?php echo esc_html($model); ?></td>
                    </tr>
                <?php endif; ?>
                
                <?php if ($year): ?>
                    <tr>
                        <td><strong><?php _e('Year:', 'chimera-dms-bridge'); ?></strong></td>
                        <td><?php echo esc_html($year); ?></td>
                    </tr>
                <?php endif; ?>
                
                <?php if ($color): ?>
                    <tr>
                        <td><strong><?php _e('Color:', 'chimera-dms-bridge'); ?></strong></td>
                        <td><?php echo esc_html($color); ?></td>
                    </tr>
                <?php endif; ?>
                
                <?php if ($location_name): ?>
                    <tr>
                        <td><strong><?php _e('Location:', 'chimera-dms-bridge'); ?></strong></td>
                        <td><?php echo esc_html($location_name); ?></td>
                    </tr>
                <?php endif; ?>
            </table>
        </div>
    <?php endif; ?>
    
    <?php
    // Display vehicle add-ons if they exist
    $addons = $product->get_meta('_chimera_vehicle_addons');
    if (!empty($addons)):
    ?>
        <div class="vehicle-addons-info">
            <h3><?php _e('Available Options', 'chimera-dms-bridge'); ?></h3>
            <ul class="addons-list">
                <?php foreach ($addons as $addon): ?>
                    <li>
                        <strong><?php echo esc_html($addon['name']); ?></strong>
                        <?php if (!empty($addon['description'])): ?>
                            <p><?php echo esc_html($addon['description']); ?></p>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
</div>

<style>
.chimera-vehicle-details {
    margin: 20px 0;
    padding: 20px;
    background: #f9f9f9;
    border: 1px solid #ddd;
    border-radius: 4px;
}

.vehicle-specs-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 10px;
}

.vehicle-specs-table td {
    padding: 8px 12px;
    border-bottom: 1px solid #eee;
}

.vehicle-specs-table td:first-child {
    width: 30%;
    background: #f5f5f5;
}

.addons-list {
    list-style: none;
    padding: 0;
}

.addons-list li {
    margin-bottom: 10px;
    padding: 10px;
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 4px;
}

.addons-list li p {
    margin: 5px 0 0 0;
    font-size: 14px;
    color: #666;
}
</style>
