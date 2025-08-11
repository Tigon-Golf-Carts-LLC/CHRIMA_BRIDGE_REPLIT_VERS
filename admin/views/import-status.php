<?php
/**
 * Import Status Page Template
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap">
    <h1><?php _e('Import Vehicles', 'chimera-dms-bridge'); ?></h1>
    
    <!-- Import Controls -->
    <div class="chimera-card">
        <h2><?php _e('Import Options', 'chimera-dms-bridge'); ?></h2>
        
        <form id="chimera-import-form">
            <table class="form-table">
                <tr>
                    <th scope="row"><?php _e('Import Type', 'chimera-dms-bridge'); ?></th>
                    <td>
                        <fieldset>
                            <label>
                                <input type="radio" name="import_type" value="all" checked>
                                <?php _e('All Vehicles', 'chimera-dms-bridge'); ?>
                            </label><br>
                            <label>
                                <input type="radio" name="import_type" value="location">
                                <?php _e('By Location', 'chimera-dms-bridge'); ?>
                            </label><br>
                            <label>
                                <input type="radio" name="import_type" value="manufacturer">
                                <?php _e('By Manufacturer', 'chimera-dms-bridge'); ?>
                            </label>
                        </fieldset>
                    </td>
                </tr>
                
                <tr id="location-select" style="display: none;">
                    <th scope="row"><?php _e('Select Location', 'chimera-dms-bridge'); ?></th>
                    <td>
                        <select name="location_id" id="location_id">
                            <option value=""><?php _e('Select a location...', 'chimera-dms-bridge'); ?></option>
                            <?php foreach ($locations as $location): ?>
                                <option value="<?php echo esc_attr($location['id']); ?>">
                                    <?php echo esc_html($location['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
                
                <tr id="manufacturer-select" style="display: none;">
                    <th scope="row"><?php _e('Select Manufacturer', 'chimera-dms-bridge'); ?></th>
                    <td>
                        <select name="manufacturer" id="manufacturer">
                            <option value=""><?php _e('Select a manufacturer...', 'chimera-dms-bridge'); ?></option>
                            <?php foreach ($manufacturers as $manufacturer): ?>
                                <option value="<?php echo esc_attr($manufacturer['name']); ?>">
                                    <?php echo esc_html($manufacturer['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
            </table>
            
            <p class="submit">
                <button type="submit" class="button button-primary button-large" id="start-import">
                    <?php _e('Start Import', 'chimera-dms-bridge'); ?>
                </button>
                <span class="spinner" id="import-spinner"></span>
            </p>
        </form>
    </div>
    
    <!-- Queue Status -->
    <?php if ($queue_size > 0): ?>
        <div class="chimera-card">
            <h2><?php _e('Import Queue', 'chimera-dms-bridge'); ?></h2>
            <p><?php printf(__('There are %d jobs in the import queue.', 'chimera-dms-bridge'), $queue_size); ?></p>
            <button type="button" class="button button-secondary" id="clear-queue">
                <?php _e('Clear Queue', 'chimera-dms-bridge'); ?>
            </button>
        </div>
    <?php endif; ?>
    
    <!-- Import Progress -->
    <div class="chimera-card" id="import-progress" style="display: none;">
        <h2><?php _e('Import Progress', 'chimera-dms-bridge'); ?></h2>
        <div id="progress-container">
            <div class="progress-bar-wrapper">
                <div class="progress-bar">
                    <div class="progress-fill" id="progress-fill"></div>
                </div>
                <span class="progress-text" id="progress-text">0%</span>
            </div>
            <div id="progress-message"></div>
            <div id="progress-details"></div>
        </div>
    </div>
    
    <!-- Import Results -->
    <div class="chimera-card" id="import-results" style="display: none;">
        <h2><?php _e('Import Results', 'chimera-dms-bridge'); ?></h2>
        <div id="results-container"></div>
    </div>
    
    <!-- Active Imports -->
    <div class="chimera-card">
        <h2><?php _e('Active Imports', 'chimera-dms-bridge'); ?></h2>
        <div id="active-imports">
            <p><?php _e('Loading active imports...', 'chimera-dms-bridge'); ?></p>
        </div>
        <button type="button" class="button button-secondary" id="refresh-active-imports">
            <?php _e('Refresh', 'chimera-dms-bridge'); ?>
        </button>
    </div>
</div>

<script type="text/javascript">
jQuery(document).ready(function($) {
    // Show/hide conditional fields
    $('input[name="import_type"]').change(function() {
        const type = $(this).val();
        $('#location-select, #manufacturer-select').hide();
        
        if (type === 'location') {
            $('#location-select').show();
        } else if (type === 'manufacturer') {
            $('#manufacturer-select').show();
        }
    });
    
    // Handle import form submission
    $('#chimera-import-form').on('submit', function(e) {
        e.preventDefault();
        
        const importType = $('input[name="import_type"]:checked').val();
        let confirmMessage = chimeraAdmin.strings.confirmMassImport;
        
        if (importType === 'location') {
            const locationName = $('#location_id option:selected').text();
            confirmMessage = `Are you sure you want to import all vehicles from ${locationName}?`;
        } else if (importType === 'manufacturer') {
            const manufacturerName = $('#manufacturer option:selected').text();
            confirmMessage = `Are you sure you want to import all vehicles from ${manufacturerName}?`;
        }
        
        if (!confirm(confirmMessage)) {
            return;
        }
        
        const formData = {
            action: 'chimera_import_vehicles',
            nonce: chimeraAdmin.nonce,
            import_type: importType,
            location_id: $('#location_id').val(),
            manufacturer: $('#manufacturer').val()
        };
        
        $('#start-import').prop('disabled', true);
        $('#import-spinner').addClass('is-active');
        $('#import-progress').show();
        
        $.post(chimeraAdmin.ajaxUrl, formData, function(response) {
            if (response.success) {
                alert(response.data.message);
                startProgressTracking(response.data.job_id);
            } else {
                alert(chimeraAdmin.strings.importError + ': ' + response.data.message);
                $('#start-import').prop('disabled', false);
                $('#import-spinner').removeClass('is-active');
            }
        }).fail(function() {
            alert(chimeraAdmin.strings.importError);
            $('#start-import').prop('disabled', false);
            $('#import-spinner').removeClass('is-active');
        });
    });
    
    // Progress tracking
    let progressInterval;
    
    function startProgressTracking(jobId) {
        progressInterval = setInterval(function() {
            checkImportStatus(jobId);
        }, 2000);
    }
    
    function checkImportStatus(jobId) {
        $.post(chimeraAdmin.ajaxUrl, {
            action: 'chimera_check_import_status',
            nonce: chimeraAdmin.nonce,
            job_id: jobId
        }, function(response) {
            if (response.success) {
                updateProgressDisplay(response.data);
                
                if (response.data.status === 'completed' || response.data.status === 'failed') {
                    clearInterval(progressInterval);
                    $('#start-import').prop('disabled', false);
                    $('#import-spinner').removeClass('is-active');
                    
                    if (response.data.status === 'completed') {
                        showImportResults(response.data);
                    }
                }
            }
        });
    }
    
    function updateProgressDisplay(data) {
        $('#progress-fill').css('width', data.progress + '%');
        $('#progress-text').text(data.progress + '%');
        $('#progress-message').text(data.message);
        
        if (data.total_items && data.processed_items) {
            $('#progress-details').html(
                `<p>Processed ${data.processed_items} of ${data.total_items} items</p>`
            );
        }
    }
    
    function showImportResults(data) {
        $('#import-results').show();
        $('#results-container').html(
            `<div class="notice notice-success"><p>${data.message}</p></div>`
        );
    }
    
    // Load active imports
    function loadActiveImports() {
        $('#active-imports').html('<p>Loading...</p>');
        // Implementation for loading active imports would go here
    }
    
    $('#refresh-active-imports').click(loadActiveImports);
    
    // Clear queue
    $('#clear-queue').click(function() {
        if (confirm('Are you sure you want to clear the import queue?')) {
            // Implementation for clearing queue would go here
        }
    });
    
    // Initial load
    loadActiveImports();
});
</script>
