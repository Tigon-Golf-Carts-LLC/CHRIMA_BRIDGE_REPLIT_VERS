/**
 * Chimera DMS Bridge Admin Scripts
 */

(function($) {
    'use strict';
    
    // Main admin object
    window.ChimeraAdmin = {
        
        init: function() {
            this.bindEvents();
            this.initTooltips();
        },
        
        bindEvents: function() {
            // Test API connection
            $('#test-api-connection').on('click', this.testConnection);
            
            // Refresh cache
            $('#refresh-cache').on('click', this.refreshCache);
            
            // Location import buttons
            $(document).on('click', '.import-location', this.importByLocation);
            
            // Clear queue
            $('#clear-queue').on('click', this.clearQueue);
            
            // Import type radio buttons
            $('input[name="import_type"]').on('change', this.toggleImportOptions);
        },
        
        initTooltips: function() {
            // Add tooltips to elements with data-tooltip attribute
            $('[data-tooltip]').each(function() {
                $(this).attr('title', $(this).data('tooltip'));
            });
        },
        
        testConnection: function(e) {
            e.preventDefault();
            
            const $button = $(this);
            const $result = $('#connection-result');
            
            $button.prop('disabled', true).text(chimeraAdmin.strings.pleaseWait);
            $result.hide();
            
            const data = {
                action: 'chimera_test_connection',
                nonce: chimeraAdmin.nonce
            };
            
            $.post(chimeraAdmin.ajaxUrl, data)
                .done(function(response) {
                    $result
                        .removeClass('success error')
                        .addClass(response.success ? 'success' : 'error')
                        .text(response.data.message)
                        .show();
                })
                .fail(function() {
                    $result
                        .removeClass('success error')
                        .addClass('error')
                        .text('Connection test failed')
                        .show();
                })
                .always(function() {
                    $button.prop('disabled', false).text('Test Connection');
                });
        },
        
        refreshCache: function(e) {
            e.preventDefault();
            
            const $button = $(this);
            const originalText = $button.text();
            
            $button.prop('disabled', true).text(chimeraAdmin.strings.pleaseWait);
            
            const data = {
                action: 'chimera_refresh_cache',
                nonce: chimeraAdmin.nonce
            };
            
            $.post(chimeraAdmin.ajaxUrl, data)
                .done(function(response) {
                    if (response.success) {
                        ChimeraAdmin.showNotice('Cache refreshed successfully', 'success');
                        // Reload page after short delay
                        setTimeout(function() {
                            window.location.reload();
                        }, 1000);
                    } else {
                        ChimeraAdmin.showNotice('Failed to refresh cache: ' + response.data.message, 'error');
                    }
                })
                .fail(function() {
                    ChimeraAdmin.showNotice('Failed to refresh cache', 'error');
                })
                .always(function() {
                    $button.prop('disabled', false).text(originalText);
                });
        },
        
        importByLocation: function(e) {
            e.preventDefault();
            
            const $button = $(this);
            const locationId = $button.data('location');
            const locationName = $button.closest('tr').find('td:first strong').text();
            
            if (!confirm(`Are you sure you want to import all vehicles from ${locationName}?`)) {
                return;
            }
            
            const originalText = $button.text();
            $button.prop('disabled', true).text(chimeraAdmin.strings.pleaseWait);
            
            const data = {
                action: 'chimera_import_vehicles',
                nonce: chimeraAdmin.nonce,
                import_type: 'location',
                location_id: locationId
            };
            
            $.post(chimeraAdmin.ajaxUrl, data)
                .done(function(response) {
                    if (response.success) {
                        ChimeraAdmin.showNotice(response.data.message, 'success');
                        ChimeraAdmin.trackImportProgress(response.data.job_id);
                    } else {
                        ChimeraAdmin.showNotice('Import failed: ' + response.data.message, 'error');
                    }
                })
                .fail(function() {
                    ChimeraAdmin.showNotice('Import request failed', 'error');
                })
                .always(function() {
                    $button.prop('disabled', false).text(originalText);
                });
        },
        
        clearQueue: function(e) {
            e.preventDefault();
            
            if (!confirm('Are you sure you want to clear the import queue? This will cancel all pending imports.')) {
                return;
            }
            
            const $button = $(this);
            const originalText = $button.text();
            
            $button.prop('disabled', true).text(chimeraAdmin.strings.pleaseWait);
            
            const data = {
                action: 'chimera_clear_queue',
                nonce: chimeraAdmin.nonce
            };
            
            $.post(chimeraAdmin.ajaxUrl, data)
                .done(function(response) {
                    if (response.success) {
                        ChimeraAdmin.showNotice('Queue cleared successfully', 'success');
                        setTimeout(function() {
                            window.location.reload();
                        }, 1000);
                    } else {
                        ChimeraAdmin.showNotice('Failed to clear queue: ' + response.data.message, 'error');
                    }
                })
                .fail(function() {
                    ChimeraAdmin.showNotice('Failed to clear queue', 'error');
                })
                .always(function() {
                    $button.prop('disabled', false).text(originalText);
                });
        },
        
        toggleImportOptions: function() {
            const type = $(this).val();
            $('#location-select, #manufacturer-select').hide();
            
            if (type === 'location') {
                $('#location-select').show();
            } else if (type === 'manufacturer') {
                $('#manufacturer-select').show();
            }
        },
        
        trackImportProgress: function(jobId) {
            // This would be called to track import progress
            // Implementation depends on the specific progress tracking requirements
            console.log('Tracking progress for job:', jobId);
        },
        
        showNotice: function(message, type) {
            const $notice = $('<div class="notice notice-' + type + ' is-dismissible"><p>' + message + '</p></div>');
            
            // Insert after h1 if exists, otherwise prepend to wrap
            const $target = $('.wrap h1').length ? $('.wrap h1') : $('.wrap');
            $target.after($notice);
            
            // Auto-dismiss after 5 seconds
            setTimeout(function() {
                $notice.fadeOut(function() {
                    $(this).remove();
                });
            }, 5000);
        },
        
        formatNumber: function(num) {
            return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
        },
        
        formatFileSize: function(bytes) {
            if (bytes === 0) return '0 Bytes';
            
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }
    };
    
    // Progress tracking functionality
    window.ChimeraProgressTracker = {
        
        activeJobs: {},
        
        start: function(jobId, options) {
            options = options || {};
            
            this.activeJobs[jobId] = {
                interval: null,
                options: options
            };
            
            this.trackJob(jobId);
        },
        
        stop: function(jobId) {
            if (this.activeJobs[jobId] && this.activeJobs[jobId].interval) {
                clearInterval(this.activeJobs[jobId].interval);
                delete this.activeJobs[jobId];
            }
        },
        
        trackJob: function(jobId) {
            const self = this;
            
            this.activeJobs[jobId].interval = setInterval(function() {
                self.checkStatus(jobId);
            }, 2000);
            
            // Initial check
            this.checkStatus(jobId);
        },
        
        checkStatus: function(jobId) {
            const self = this;
            
            $.post(chimeraAdmin.ajaxUrl, {
                action: 'chimera_check_import_status',
                nonce: chimeraAdmin.nonce,
                job_id: jobId
            })
            .done(function(response) {
                if (response.success) {
                    self.updateProgress(jobId, response.data);
                    
                    if (response.data.status === 'completed' || response.data.status === 'failed') {
                        self.stop(jobId);
                        self.onComplete(jobId, response.data);
                    }
                }
            })
            .fail(function() {
                self.stop(jobId);
                self.onError(jobId);
            });
        },
        
        updateProgress: function(jobId, data) {
            const options = this.activeJobs[jobId].options;
            
            if (options.progressCallback) {
                options.progressCallback(data);
            } else {
                // Default progress update
                this.defaultProgressUpdate(data);
            }
        },
        
        defaultProgressUpdate: function(data) {
            const $progressFill = $('#progress-fill');
            const $progressText = $('#progress-text');
            const $progressMessage = $('#progress-message');
            
            if ($progressFill.length) {
                $progressFill.css('width', data.progress + '%');
            }
            
            if ($progressText.length) {
                $progressText.text(data.progress + '%');
            }
            
            if ($progressMessage.length) {
                $progressMessage.text(data.message || '');
            }
        },
        
        onComplete: function(jobId, data) {
            const options = this.activeJobs[jobId] ? this.activeJobs[jobId].options : {};
            
            if (options.completeCallback) {
                options.completeCallback(data);
            } else {
                if (data.status === 'completed') {
                    ChimeraAdmin.showNotice('Import completed successfully', 'success');
                } else {
                    ChimeraAdmin.showNotice('Import failed: ' + data.message, 'error');
                }
            }
        },
        
        onError: function(jobId) {
            ChimeraAdmin.showNotice('Failed to track import progress', 'error');
        }
    };
    
    // Initialize when document is ready
    $(document).ready(function() {
        ChimeraAdmin.init();
    });
    
})(jQuery);
