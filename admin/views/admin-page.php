<?php
/**
 * Main Admin Page Template
 */

if (!defined('ABSPATH')) {
    exit;
}

$api_client = new DMS_Bridge_API();
$connection_status = $api_client->test_connection();
?>

<div class="wrap">
    <h1><?php _e('Chimera DMS Bridge', 'chimera-dms-bridge'); ?></h1>
    
    <div class="chimera-dashboard">
        <!-- Connection Status -->
        <div class="chimera-card">
            <h2><?php _e('API Connection Status', 'chimera-dms-bridge'); ?></h2>
            <div class="connection-status <?php echo $connection_status['success'] ? 'connected' : 'disconnected'; ?>">
                <span class="status-indicator"></span>
                <span class="status-text">
                    <?php echo $connection_status['success'] ? __('Connected', 'chimera-dms-bridge') : __('Disconnected', 'chimera-dms-bridge'); ?>
                </span>
            </div>
            <p><?php echo esc_html($connection_status['message']); ?></p>
            
            <?php if (!$connection_status['success']): ?>
                <p><a href="<?php echo admin_url('admin.php?page=chimera-settings'); ?>" class="button button-primary">
                    <?php _e('Configure Settings', 'chimera-dms-bridge'); ?>
                </a></p>
            <?php endif; ?>
        </div>
        
        <?php if ($connection_status['success']): ?>
            <!-- Statistics -->
            <div class="chimera-card">
                <h2><?php _e('Statistics', 'chimera-dms-bridge'); ?></h2>
                <?php
                try {
                    $stats = $api_client->get_statistics();
                    if (isset($stats['data'])):
                ?>
                    <div class="stats-grid">
                        <div class="stat-item">
                            <span class="stat-number"><?php echo intval($stats['data']['total_vehicles'] ?? 0); ?></span>
                            <span class="stat-label"><?php _e('Total Vehicles', 'chimera-dms-bridge'); ?></span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number"><?php echo intval($stats['data']['total_locations'] ?? 0); ?></span>
                            <span class="stat-label"><?php _e('Locations', 'chimera-dms-bridge'); ?></span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number"><?php echo intval($stats['data']['total_manufacturers'] ?? 0); ?></span>
                            <span class="stat-label"><?php _e('Manufacturers', 'chimera-dms-bridge'); ?></span>
                        </div>
                    </div>
                <?php
                    endif;
                } catch (Exception $e) {
                    echo '<p>' . __('Unable to load statistics.', 'chimera-dms-bridge') . '</p>';
                }
                ?>
            </div>
            
            <!-- Quick Actions -->
            <div class="chimera-card">
                <h2><?php _e('Quick Actions', 'chimera-dms-bridge'); ?></h2>
                <div class="quick-actions">
                    <a href="<?php echo admin_url('admin.php?page=chimera-import'); ?>" class="button button-primary button-large">
                        <?php _e('Import Vehicles', 'chimera-dms-bridge'); ?>
                    </a>
                    <a href="<?php echo admin_url('admin.php?page=chimera-locations'); ?>" class="button button-secondary button-large">
                        <?php _e('View Locations', 'chimera-dms-bridge'); ?>
                    </a>
                    <button type="button" class="button button-secondary button-large" id="refresh-cache">
                        <?php _e('Refresh Cache', 'chimera-dms-bridge'); ?>
                    </button>
                </div>
            </div>
            
            <!-- Recent Activity -->
            <div class="chimera-card">
                <h2><?php _e('Recent Import Activity', 'chimera-dms-bridge'); ?></h2>
                <?php
                global $wpdb;
                $table_name = $wpdb->prefix . 'chimera_import_logs';
                $recent_jobs = $wpdb->get_results(
                    "SELECT * FROM {$table_name} ORDER BY created_at DESC LIMIT 10",
                    ARRAY_A
                );
                
                if (!empty($recent_jobs)):
                ?>
                    <table class="wp-list-table widefat">
                        <thead>
                            <tr>
                                <th><?php _e('Job ID', 'chimera-dms-bridge'); ?></th>
                                <th><?php _e('Status', 'chimera-dms-bridge'); ?></th>
                                <th><?php _e('Message', 'chimera-dms-bridge'); ?></th>
                                <th><?php _e('Progress', 'chimera-dms-bridge'); ?></th>
                                <th><?php _e('Date', 'chimera-dms-bridge'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_jobs as $job): ?>
                                <tr>
                                    <td><code><?php echo esc_html($job['job_id']); ?></code></td>
                                    <td>
                                        <span class="status-badge status-<?php echo esc_attr($job['status']); ?>">
                                            <?php echo esc_html(ucfirst($job['status'])); ?>
                                        </span>
                                    </td>
                                    <td><?php echo esc_html($job['message']); ?></td>
                                    <td>
                                        <div class="progress-bar">
                                            <div class="progress-fill" style="width: <?php echo intval($job['progress']); ?>%"></div>
                                            <span class="progress-text"><?php echo intval($job['progress']); ?>%</span>
                                        </div>
                                    </td>
                                    <td><?php echo esc_html($job['created_at']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p><?php _e('No recent import activity.', 'chimera-dms-bridge'); ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
