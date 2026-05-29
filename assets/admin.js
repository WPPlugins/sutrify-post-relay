jQuery(document).ready(function ($) {
    // ----------------------------------------------------
    // Tab Navigation Switcher
    // ----------------------------------------------------
    var settingsTabs = ['connection', 'mapping'];

    function toggleSaveFooter(tabId) {
        console.log(tabId);
        if (settingsTabs.indexOf(tabId) !== -1) {
            $('.sutrify-post-relay-save-footer').show();
        } else {
            $('.sutrify-post-relay-save-footer').hide();
        }
    }
    $('.sutrify-post-relay-tab-link').on('click', function (e) {
        e.preventDefault();
        var tabId = $(this).data('tab');

        $('.sutrify-post-relay-tab-link').removeClass('active');
        $(this).addClass('active');

        $('.sutrify-post-relay-tab-panel').removeClass('active');
        $('#tab-' + tabId).addClass('active');
        toggleSaveFooter(tabId);
        // Update URL hash state
        window.location.hash = tabId;
    });

    // Handle incoming deep links (hash urls)
    if (window.location.hash) {
        var hash = window.location.hash.substring(1);
        var $hashTab = $('.sutrify-post-relay-tab-link[data-tab="' + hash + '"]');
        if ($hashTab.length) {
            $hashTab.trigger('click');
        } else {
            toggleSaveFooter('connection');
        }
    } else {
        toggleSaveFooter('connection');
    }

    // Show/Hide Application Password Option
    $('#toggle-password').on('click', function () {
        var input = $('#api_secret');
        var type = input.attr('type') === 'password' ? 'text' : 'password';
        input.attr('type', type);
        $(this).text(type === 'password' ? 'Show' : 'Hide');
    });

    // ----------------------------------------------------
    // Dynamic Mapping Matrix Tables
    // ----------------------------------------------------
    $('#add-mapping-row').on('click', function () {
        var tableBody = $('#mapping-table-body');
        var rowCount = tableBody.children('tr').length;

        // Grab template mapping options
        var template = $('#mapping-template-row').html();
        if (template) {
            // Replace dummy index keys with unique sequence index
            var rowHtml = template.replace(/__INDEX__/g, rowCount);
            tableBody.append(rowHtml);
        }
    });

    $(document).on('click', '.remove-mapping-row', function (e) {
        e.preventDefault();
        $(this).closest('tr').remove();
    });

    // ----------------------------------------------------
    // REST API Endpoint Verification Pinger
    // ----------------------------------------------------
    $('#btn-test-connection').on('click', function (e) {
        e.preventDefault();
        var $btn = $(this);
        var $status = $('#connection-test-result');

        $status.removeClass('sutrify-post-relay-status-active sutrify-post-relay-status-inactive')
            .addClass('sutrify-post-relay-status-pending')
            .text('Pinging Target System...');

        $btn.prop('disabled', true);

        var data = {
            action: 'sutrify_post_relay_test_connection',
            security: sutrify_post_relay_admin.nonce,
            target_url: $('#target_url').val(),
            api_username: $('#api_username').val(),
            api_secret: $('#api_secret').val(),
            allow_insecure_url: $('#allow_insecure_url').is(':checked') ? 1 : 0
        };

        $.post(sutrify_post_relay_admin.ajax_url, data, function (response) {
            $btn.prop('disabled', false);
            if (response.success) {
                $status.removeClass('sutrify-post-relay-status-pending sutrify-post-relay-status-inactive')
                    .addClass('sutrify-post-relay-status-active')
                    .text('✅ Success: Connected to Target Site!');
            } else {
                $status.removeClass('sutrify-post-relay-status-pending sutrify-post-relay-status-active')
                    .addClass('sutrify-post-relay-status-inactive')
                    .text('❌ Error: ' + (response.data ? response.data : 'Could not reach target system.'));
            }
        }).fail(function () {
            $btn.prop('disabled', false);
            $status.removeClass('sutrify-post-relay-status-pending sutrify-post-relay-status-active')
                .addClass('sutrify-post-relay-status-inactive')
                .text('❌ Server HTTP Error. Verify settings.');
        });
    });

    // ----------------------------------------------------
    // Individual Logger Re-Dispatch (Retry) Operation
    // ----------------------------------------------------
    $(document).on('click', '.btn-retry-sync', function (e) {
        e.preventDefault();
        var $btn = $(this);
        var logId = $btn.data('id');

        $btn.text('Queueing...').prop('disabled', true);

        var data = {
            action: 'sutrify_post_relay_retry_item',
            security: sutrify_post_relay_admin.nonce,
            log_id: logId
        };

        $.post(sutrify_post_relay_admin.ajax_url, data, function (response) {
            if (response.success) {
                $btn.text('Synced!').removeClass('sutrify-post-relay-btn-secondary').css('background', '#46b450');
                setTimeout(function () {
                    window.location.reload();
                }, 1000);
            } else {
                $btn.text('Failed').prop('disabled', false);
                alert('Retry failed: ' + (response.data ? response.data : 'Network response failed.'));
            }
        }).fail(function () {
            $btn.text('Failed').prop('disabled', false);
            alert('Encountered Server Error during retry dispatch.');
        });
    });

    // ----------------------------------------------------
    // Logger Inspect Modal
    // ----------------------------------------------------
    $(document).on('click', '.btn-view-payload', function (e) {
        e.preventDefault();
        var payload = $(this).data('payload');
        var response = $(this).data('response');

        $('#modal-payload').text(JSON.stringify(payload, null, 4));
        $('#modal-response').text(response);
        $('#sutrify-post-relay-inspect-modal').addClass('show');
        // Move focus to close button for accessibility
        $('.sutrify-post-relay-modal-close').focus();
    });

    $('.sutrify-post-relay-modal-close, #sutrify-post-relay-inspect-modal').on('click', function (e) {
        if (e.target === this || $(e.target).hasClass('sutrify-post-relay-modal-close')) {
            $('#sutrify-post-relay-inspect-modal').removeClass('show');
        }
    });

    // ----------------------------------------------------
    // Dynamic Bulk Transfer Controller
    // ----------------------------------------------------
    var bulkRunning = false;
    var bulkPosts = [];
    var bulkTotal = 0;
    var bulkSuccess = 0;
    var bulkFailed = 0;

    $('#btn-bulk-preview').on('click', function (e) {
        e.preventDefault();
        var $btn = $(this);
        var postType = $('#bulk_post_type').val();
        var postStatus = $('#bulk_post_status').val();

        $btn.text('Analyzing...').prop('disabled', true);

        var data = {
            action: 'sutrify_post_relay_bulk_preview',
            security: sutrify_post_relay_admin.nonce,
            post_type: postType,
            post_status: postStatus
        };

        $.post(sutrify_post_relay_admin.ajax_url, data, function (response) {
            $btn.text('Preview Match Count').prop('disabled', false);
            if (response.success) {
                bulkPosts = response.data.ids || [];
                bulkTotal = bulkPosts.length;
                $('#bulk-preview-summary').html('🔍 Matches Identified: <strong>' + bulkTotal + '</strong> record(s) queued for sync dispatch.');
                if (bulkTotal > 0) {
                    $('#btn-bulk-start').prop('disabled', false);
                } else {
                    $('#btn-bulk-start').prop('disabled', true);
                }
            } else {
                alert('Analysis failed: ' + response.data);
            }
        });
    });

    $('#btn-bulk-start').on('click', function (e) {
        e.preventDefault();
        if (bulkRunning || bulkPosts.length === 0) return;

        bulkRunning = true;
        $(this).prop('disabled', true);
        $('#btn-bulk-preview').prop('disabled', true);
        $('#sutrify-post-relay-bulk-progress').fadeIn(200);

        bulkSuccess = 0;
        bulkFailed = 0;
        updateBulkProgress();

        processNextBulkBatch();
    });

    function processNextBulkBatch() {
        if (bulkPosts.length === 0) {
            completeBulkSync();
            return;
        }

        // Pop the first 3 items (batch run)
        var batch = bulkPosts.splice(0, 3);
        var data = {
            action: 'sutrify_post_relay_bulk_dispatch_batch',
            security: sutrify_post_relay_admin.nonce,
            post_ids: batch
        };

        $.post(sutrify_post_relay_admin.ajax_url, data, function (response) {
            if (response.success) {
                bulkSuccess += response.data.success || 0;
                bulkFailed += response.data.failed || 0;
            } else {
                bulkFailed += batch.length;
            }
            updateBulkProgress();

            // Loop step with yielding
            setTimeout(processNextBulkBatch, 300);
        }).fail(function () {
            bulkFailed += batch.length;
            updateBulkProgress();
            setTimeout(processNextBulkBatch, 300);
        });
    }

    function updateBulkProgress() {
        var processed = bulkSuccess + bulkFailed;
        var percentage = bulkTotal > 0 ? Math.round((processed / bulkTotal) * 100) : 0;

        $('#bulk-progressbar').css('width', percentage + '%');
        $('#bulk-progress-text').text(percentage + '% (' + processed + ' / ' + bulkTotal + ' entries processed)');
        $('#bulk-status-summary').html('🟢 Dispatched Succeeded: ' + bulkSuccess + ' | 🔴 Failures Recorded: ' + bulkFailed);
    }

    function completeBulkSync() {
        bulkRunning = false;
        $('#btn-bulk-preview').prop('disabled', false);
        $('#bulk-status-summary').append('<br><strong>🎉 Bulk Synchronization Execution Completed! Review Sync Logs.</strong>');
    }
});
