<?php
/**
 * View template: admin-settings-page.php
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
$has_target = ! empty( $settings['target_url'] );
?>
<div class="wrap sutrify-post-relay-wrap">

    <header class="sutrify-post-relay-header">
        <h1>
            <span class="dashicons dashicons-admin-site-alt" style="font-size:28px; width:28px; height:28px;"></span>
            <?php esc_html_e( 'Sutrify Post Relay', 'sutrify-post-relay' ); ?>
            <span class="sutrify-post-relay-badge"><?php echo esc_html( SUTRIFY_POST_RELAY_VERSION ); ?></span>
        </h1>
        <div class="sutrify-post-relay-header-meta">
            <?php if ( $has_target ) : ?>
                <span class="sutrify-post-relay-header-pill connected">
                    <span class="dot"></span>
                    <?php esc_html_e( 'Target Configured', 'sutrify-post-relay' ); ?>
                </span>
                <span class="sutrify-post-relay-header-target-url"><?php echo esc_html( $settings['target_url'] ); ?></span>
            <?php else : ?>
                <span class="sutrify-post-relay-header-pill">
                    <span class="dot"></span>
                    <?php esc_html_e( 'Not Configured', 'sutrify-post-relay' ); ?>
                </span>
            <?php endif; ?>
            <?php if ( is_multisite() ) : ?>
                <span class="sutrify-post-relay-multisite-badge"><?php esc_html_e( 'Network Active', 'sutrify-post-relay' ); ?></span>
            <?php endif; ?>
        </div>
    </header>

    <h2 class="nav-tab-wrapper" style="display:none;"></h2>

    <ul class="sutrify-post-relay-tabs">
        <li><a class="sutrify-post-relay-tab-link active" data-tab="connection"><span class="dashicons dashicons-admin-network"></span><?php esc_html_e( 'Connection', 'sutrify-post-relay' ); ?></a></li>
        <li><a class="sutrify-post-relay-tab-link" data-tab="mapping"><span class="dashicons dashicons-randomize"></span><?php esc_html_e( 'Post Type Mapping', 'sutrify-post-relay' ); ?></a></li>
        <li><a class="sutrify-post-relay-tab-link" data-tab="statuses"><span class="dashicons dashicons-controls-repeat"></span><?php esc_html_e( 'Sync Rules', 'sutrify-post-relay' ); ?></a></li>
        <li><a class="sutrify-post-relay-tab-link" data-tab="logs"><span class="dashicons dashicons-list-view"></span><?php esc_html_e( 'Sync Logs', 'sutrify-post-relay' ); ?></a></li>
        <li><a class="sutrify-post-relay-tab-link" data-tab="bulk"><span class="dashicons dashicons-upload"></span><?php esc_html_e( 'Bulk Sync', 'sutrify-post-relay' ); ?></a></li>
    </ul>
    <div class="sutrify-post-relay-tab-indicator"></div>

    <form method="POST" action="">
        <?php wp_nonce_field( 'sutrify_post_relay_save_nonce', 'sutrify_post_relay_nonce' ); ?>

        <!-- ============================================================ -->
        <!-- TAB 1: Connection                                            -->
        <!-- ============================================================ -->
        <div id="tab-connection" class="sutrify-post-relay-tab-panel active">

            <?php if ( $has_target ) : ?>
                <div class="sutrify-post-relay-strip sutrify-post-relay-strip-connected">
                    <span class="dashicons dashicons-yes-alt"></span>
                    <span><?php esc_html_e( 'Syncing to:', 'sutrify-post-relay' ); ?> <strong><?php echo esc_html( $settings['target_url'] ); ?></strong></span>
                    <span class="sutrify-post-relay-strip-user"><?php
                        /* translators: %s is the WordPress username configured for the remote target site. */
                        printf( esc_html__( 'User: %s', 'sutrify-post-relay' ), esc_html( $settings['api_username'] ) );
                    ?></span>
                </div>
            <?php else : ?>
                <div class="sutrify-post-relay-strip sutrify-post-relay-strip-warning">
                    <span class="dashicons dashicons-info-outline"></span>
                    <span><?php esc_html_e( 'No target site configured yet. Fill in the fields below and save to get started.', 'sutrify-post-relay' ); ?></span>
                </div>
            <?php endif; ?>

            <div class="sutrify-post-relay-form-group">
                <label for="target_url"><?php esc_html_e( 'Target Site URL', 'sutrify-post-relay' ); ?></label>
                <input type="text" id="target_url" name="target_url" value="<?php echo esc_url( $settings['target_url'] ); ?>" placeholder="https://remote-site.com" />
                <p class="description"><?php esc_html_e( 'Must be HTTPS. The root URL of the remote WordPress installation.', 'sutrify-post-relay' ); ?></p>
            </div>

            <div class="sutrify-post-relay-form-group">
                <label for="api_username"><?php esc_html_e( 'Application Username', 'sutrify-post-relay' ); ?></label>
                <input type="text" id="api_username" name="api_username" value="<?php echo esc_attr( $settings['api_username'] ); ?>" placeholder="sync_user" autocomplete="off" />
                <p class="description"><?php esc_html_e( 'WordPress login username on the remote target site.', 'sutrify-post-relay' ); ?></p>
            </div>

            <div class="sutrify-post-relay-form-group">
                <label for="api_secret"><?php esc_html_e( 'Application Password', 'sutrify-post-relay' ); ?></label>
                <div class="sutrify-post-relay-password-wrapper">
                    <input type="password" id="api_secret" name="api_secret" value=""
                           placeholder="<?php echo $has_target ? esc_attr__( '••••••••••• (saved — leave blank to keep)', 'sutrify-post-relay' ) : 'xxxx xxxx xxxx xxxx xxxx xxxx'; ?>"
                           autocomplete="off" />
                    <button type="button" id="toggle-password" class="sutrify-post-relay-toggle-password"><?php esc_html_e( 'Show', 'sutrify-post-relay' ); ?></button>
                </div>
                <p class="description"><?php esc_html_e( 'Generate via: Target Site → Users → Profile → Application Passwords. Leave blank to keep the current saved password.', 'sutrify-post-relay' ); ?></p>
            </div>

            <div class="sutrify-post-relay-form-group">
                <label for="api_timeout"><?php esc_html_e( 'Request Timeout (seconds)', 'sutrify-post-relay' ); ?></label>
                <input type="number" id="api_timeout" name="api_timeout" value="<?php echo esc_attr( $settings['api_timeout'] ); ?>" min="5" max="120" style="width:120px;" />
                <p class="description"><?php esc_html_e( 'Allowed range: 5–120 seconds. Default: 15.', 'sutrify-post-relay' ); ?></p>
            </div>

            <div class="sutrify-post-relay-form-group">
                <label class="sutrify-post-relay-checkbox-item">
                    <input type="checkbox" id="allow_insecure_url" name="allow_insecure_url" value="1" <?php checked( ! empty( $settings['allow_insecure_url'] ) ); ?> />
                    <span>
                        <strong><?php esc_html_e( 'Allow non-HTTPS / local URLs', 'sutrify-post-relay' ); ?></strong>
                        — <?php esc_html_e( 'Skips HTTPS enforcement and private IP blocking. Enable for local development only.', 'sutrify-post-relay' ); ?>
                    </span>
                </label>
            </div>

            <div class="sutrify-post-relay-test-row">
                <button type="button" id="btn-test-connection" class="sutrify-post-relay-btn sutrify-post-relay-btn-secondary">
                    <span class="dashicons dashicons-admin-site-alt" style="font-size:16px; width:16px; height:16px; margin-right:5px;"></span>
                    <?php esc_html_e( 'Test Connection', 'sutrify-post-relay' ); ?>
                </button>
                <span id="connection-test-result"></span>
            </div>
        </div>

        <!-- ============================================================ -->
        <!-- TAB 2: Post Type Mapping                                     -->
        <!-- ============================================================ -->
        <div id="tab-mapping" class="sutrify-post-relay-tab-panel">

            <div class="sutrify-post-relay-callout">
                <span class="dashicons dashicons-info-outline"></span>
                <span><?php esc_html_e( 'Map each local post type to the corresponding post type slug registered on the remote site. The target slug must exactly match the CPT key on the remote WordPress installation.', 'sutrify-post-relay' ); ?></span>
            </div>

            <table class="sutrify-post-relay-mapping-table">
                <thead>
                    <tr>
                        <th style="width: 45%;"><?php esc_html_e( 'Source (This Site)', 'sutrify-post-relay' ); ?></th>
                        <th style="width: 45%;"><?php esc_html_e( 'Target Slug (Remote Site)', 'sutrify-post-relay' ); ?></th>
                        <th style="width: 10%; text-align: center;"><?php esc_html_e( 'Remove', 'sutrify-post-relay' ); ?></th>
                    </tr>
                </thead>
                <tbody id="mapping-table-body">
                    <?php
                    $mappings = ! empty( $settings['post_type_mapping'] ) ? $settings['post_type_mapping'] : array();
                    foreach ( $mappings as $index => $mapping ) :
                    ?>
                        <tr>
                            <td>
                                <select name="post_type_mapping[<?php echo esc_attr( $index ); ?>][source]">
                                    <?php foreach ( $post_types as $pt ) : ?>
                                        <option value="<?php echo esc_attr( $pt->name ); ?>" <?php selected( $mapping['source'], $pt->name ); ?>>
                                            <?php echo esc_html( $pt->label . ' (' . $pt->name . ')' ); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td>
                                <input type="text" name="post_type_mapping[<?php echo esc_attr( $index ); ?>][target]" value="<?php echo esc_attr( $mapping['target'] ); ?>" placeholder="e.g. post" required />
                            </td>
                            <td style="text-align: center; vertical-align: middle;">
                                <a class="sutrify-post-relay-btn-remove remove-mapping-row"><?php esc_html_e( '✕ Remove', 'sutrify-post-relay' ); ?></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <button type="button" id="add-mapping-row" class="sutrify-post-relay-btn sutrify-post-relay-btn-secondary">
                <span class="dashicons dashicons-plus-alt2" style="font-size:16px; width:16px; height:16px; margin-right:5px;"></span>
                <?php esc_html_e( 'Add Mapping Rule', 'sutrify-post-relay' ); ?>
            </button>

            <script type="text/template" id="mapping-template-row">
                <tr>
                    <td>
                        <select name="post_type_mapping[__INDEX__][source]">
                            <?php foreach ( $post_types as $pt ) : ?>
                                <option value="<?php echo esc_attr( $pt->name ); ?>">
                                    <?php echo esc_html( $pt->label . ' (' . $pt->name . ')' ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td>
                        <input type="text" name="post_type_mapping[__INDEX__][target]" value="" placeholder="e.g. post" required />
                    </td>
                    <td style="text-align: center; vertical-align: middle;">
                        <a class="sutrify-post-relay-btn-remove remove-mapping-row"><?php esc_html_e( '✕ Remove', 'sutrify-post-relay' ); ?></a>
                    </td>
                </tr>
            </script>
        </div>

        <!-- ============================================================ -->
        <!-- TAB 3: Sync Rules                                            -->
        <!-- ============================================================ -->
        <div id="tab-statuses" class="sutrify-post-relay-tab-panel">

            <!-- Status Triggers -->
            <div class="sutrify-post-relay-section">
                <div class="sutrify-post-relay-section-heading">
                    <span class="dashicons dashicons-update-alt"></span>
                    <?php esc_html_e( 'Trigger Sync on Post Status', 'sutrify-post-relay' ); ?>
                </div>
                <p class="sutrify-post-relay-section-desc"><?php esc_html_e( 'A sync is dispatched whenever a post transitions into one of the selected statuses.', 'sutrify-post-relay' ); ?></p>
                <div class="sutrify-post-relay-checkbox-list">
                    <label class="sutrify-post-relay-checkbox-item">
                        <input type="checkbox" name="status_sync[publish]" value="1" <?php checked( ! empty( $settings['status_sync']['publish'] ) ); ?> />
                        <span><strong><?php esc_html_e( 'Published', 'sutrify-post-relay' ); ?></strong> — <?php esc_html_e( 'Sync when a post is published or re-published.', 'sutrify-post-relay' ); ?></span>
                    </label>
                    <label class="sutrify-post-relay-checkbox-item">
                        <input type="checkbox" name="status_sync[draft]" value="1" <?php checked( ! empty( $settings['status_sync']['draft'] ) ); ?> />
                        <span><strong><?php esc_html_e( 'Draft', 'sutrify-post-relay' ); ?></strong> — <?php esc_html_e( 'Sync when a post is saved as a draft.', 'sutrify-post-relay' ); ?></span>
                    </label>
                    <label class="sutrify-post-relay-checkbox-item">
                        <input type="checkbox" name="status_sync[pending]" value="1" <?php checked( ! empty( $settings['status_sync']['pending'] ) ); ?> />
                        <span><strong><?php esc_html_e( 'Pending Review', 'sutrify-post-relay' ); ?></strong> — <?php esc_html_e( 'Sync when a post is submitted for review.', 'sutrify-post-relay' ); ?></span>
                    </label>
                    <label class="sutrify-post-relay-checkbox-item">
                        <input type="checkbox" name="status_sync[private]" value="1" <?php checked( ! empty( $settings['status_sync']['private'] ) ); ?> />
                        <span><strong><?php esc_html_e( 'Private', 'sutrify-post-relay' ); ?></strong> — <?php esc_html_e( 'Sync when a post is set to private visibility.', 'sutrify-post-relay' ); ?></span>
                    </label>
                    <label class="sutrify-post-relay-checkbox-item">
                        <input type="checkbox" name="status_sync[trash]" value="1" <?php checked( ! empty( $settings['status_sync']['trash'] ) ); ?> />
                        <span><strong><?php esc_html_e( 'Trashed', 'sutrify-post-relay' ); ?></strong> — <?php esc_html_e( 'Sync when a post is moved to the trash.', 'sutrify-post-relay' ); ?></span>
                    </label>
                </div>
            </div>

            <!-- Content Update Sync -->
            <div class="sutrify-post-relay-section">
                <div class="sutrify-post-relay-section-heading">
                    <span class="dashicons dashicons-edit"></span>
                    <?php esc_html_e( 'Content Update Sync', 'sutrify-post-relay' ); ?>
                </div>
                <p class="sutrify-post-relay-section-desc"><?php esc_html_e( 'Controls whether editing an already-synced post automatically pushes changes to the remote site.', 'sutrify-post-relay' ); ?></p>
                <div class="sutrify-post-relay-checkbox-list">
                    <label class="sutrify-post-relay-checkbox-item sutrify-post-relay-checkbox-featured">
                        <input type="checkbox" name="status_sync[post_update]" value="1" <?php checked( ! empty( $settings['status_sync']['post_update'] ) ); ?> />
                        <span>
                            <strong><?php esc_html_e( 'Auto-sync on Content Update', 'sutrify-post-relay' ); ?></strong><br>
                            <span style="font-weight: normal;"><?php esc_html_e( 'Whenever a post\'s title, content, excerpt, or slug is saved — without a status change — the update is automatically pushed to the remote target.', 'sutrify-post-relay' ); ?></span>
                        </span>
                    </label>
                </div>
            </div>

            <!-- Delete & Retry -->
            <div class="sutrify-post-relay-section">
                <div class="sutrify-post-relay-section-heading">
                    <span class="dashicons dashicons-trash"></span>
                    <?php esc_html_e( 'Delete & Retry Behavior', 'sutrify-post-relay' ); ?>
                </div>
                <div class="sutrify-post-relay-checkbox-list" style="margin-bottom: 16px;">
                    <label class="sutrify-post-relay-checkbox-item">
                        <input type="checkbox" name="status_sync[sync_deletes]" value="1" <?php checked( ! empty( $settings['status_sync']['sync_deletes'] ) ); ?> />
                        <span><strong><?php esc_html_e( 'Sync Deletions', 'sutrify-post-relay' ); ?></strong> — <?php esc_html_e( 'Permanently delete the remote post when the local post is deleted.', 'sutrify-post-relay' ); ?></span>
                    </label>
                    <label class="sutrify-post-relay-checkbox-item">
                        <input type="checkbox" name="status_sync[retry_failures]" value="1" <?php checked( ! empty( $settings['status_sync']['retry_failures'] ) ); ?> />
                        <span><strong><?php esc_html_e( 'Auto-retry Failed Syncs', 'sutrify-post-relay' ); ?></strong> — <?php esc_html_e( 'Failed syncs are automatically retried every 5 minutes via WP-Cron.', 'sutrify-post-relay' ); ?></span>
                    </label>
                </div>
                <div class="sutrify-post-relay-retry-row">
                    <label for="max_retries"><?php esc_html_e( 'Max retries per failure:', 'sutrify-post-relay' ); ?></label>
                    <input type="number" id="max_retries" name="max_retries" value="<?php echo esc_attr( $settings['status_sync']['max_retries'] ); ?>" min="1" max="10" style="width: 80px;" />
                    <span class="description" style="margin:0;"><?php esc_html_e( '1 – 10', 'sutrify-post-relay' ); ?></span>
                </div>
            </div>
        </div>

        <!-- Save Footer (Tabs 1–3) -->
        <div class="sutrify-post-relay-save-footer">
            <input type="submit" name="sutrify_post_relay_save_settings" class="sutrify-post-relay-btn" value="<?php esc_attr_e( 'Save Settings', 'sutrify-post-relay' ); ?>" />
            <span class="sutrify-post-relay-save-note">
                <span class="dashicons dashicons-lock" style="font-size:14px; width:14px; height:14px; vertical-align:text-bottom; margin-right:3px;"></span>
                <?php esc_html_e( 'Credentials are encrypted with AES-256-CBC before storage.', 'sutrify-post-relay' ); ?>
            </span>
        </div>
    </form>

    <!-- ============================================================ -->
    <!-- TAB 4: Sync Logs                                             -->
    <!-- ============================================================ -->
    <div id="tab-logs" class="sutrify-post-relay-tab-panel">

        <div class="sutrify-post-relay-stat-grid">
            <div class="sutrify-post-relay-stat-card stat-total">
                <div class="stat-value"><?php echo esc_html( number_format_i18n( $log_counts['total'] ) ); ?></div>
                <div class="stat-label"><?php esc_html_e( 'Total Syncs', 'sutrify-post-relay' ); ?></div>
            </div>
            <div class="sutrify-post-relay-stat-card stat-success">
                <div class="stat-value"><?php echo esc_html( number_format_i18n( $log_counts['success'] ) ); ?></div>
                <div class="stat-label"><?php esc_html_e( 'Successful', 'sutrify-post-relay' ); ?></div>
            </div>
            <div class="sutrify-post-relay-stat-card stat-failed">
                <div class="stat-value"><?php echo esc_html( number_format_i18n( $log_counts['failed'] ) ); ?></div>
                <div class="stat-label"><?php esc_html_e( 'Failed', 'sutrify-post-relay' ); ?></div>
            </div>
        </div>

        <div class="sutrify-post-relay-logs-toolbar">
            <div class="sutrify-post-relay-filters-bar" style="margin-bottom:0; border:none; padding:0; background:none;">
                <strong><?php esc_html_e( 'Filter:', 'sutrify-post-relay' ); ?></strong>
                <select id="sutrify_post_relay_filter_logs_status" onchange="location = this.value;">
                    <option value="<?php echo esc_url( remove_query_arg( 'filter_status' ) . '#logs' ); ?>"><?php esc_html_e( 'All Statuses', 'sutrify-post-relay' ); ?></option>
                    <option value="<?php echo esc_url( add_query_arg( 'filter_status', 'success' ) . '#logs' ); ?>" <?php selected( $filter_status, 'success' ); ?>><?php esc_html_e( 'Success Only', 'sutrify-post-relay' ); ?></option>
                    <option value="<?php echo esc_url( add_query_arg( 'filter_status', 'failed' ) . '#logs' ); ?>" <?php selected( $filter_status, 'failed' ); ?>><?php esc_html_e( 'Failed Only', 'sutrify-post-relay' ); ?></option>
                </select>
            </div>
            <div class="sutrify-post-relay-logs-actions">
                <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sutrify_post_relay_export_logs' ), 'sutrify_post_relay_export_logs' ) ); ?>" class="sutrify-post-relay-btn sutrify-post-relay-btn-secondary">
                    <span class="dashicons dashicons-download" style="margin-right:4px; font-size:16px; width:16px; height:16px;"></span>
                    <?php esc_html_e( 'Export CSV', 'sutrify-post-relay' ); ?>
                </a>
                <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sutrify_post_relay_clear_logs&type=failed' ), 'sutrify_post_relay_clear_logs' ) ); ?>"
                   class="sutrify-post-relay-btn sutrify-post-relay-btn-secondary"
                   onclick="return confirm('<?php esc_attr_e( 'Clear only failed records?', 'sutrify-post-relay' ); ?>');">
                    <?php esc_html_e( 'Clear Failed', 'sutrify-post-relay' ); ?>
                </a>
                <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sutrify_post_relay_clear_logs&type=all' ), 'sutrify_post_relay_clear_logs' ) ); ?>"
                   class="sutrify-post-relay-btn sutrify-post-relay-btn-danger"
                   onclick="return confirm('<?php esc_attr_e( 'Delete ALL sync log records? This cannot be undone.', 'sutrify-post-relay' ); ?>');">
                    <?php esc_html_e( 'Clear All', 'sutrify-post-relay' ); ?>
                </a>
            </div>
        </div>

        <table class="sutrify-post-relay-logs-table">
            <thead>
                <tr>
                    <th style="width:5%;"><?php esc_html_e( 'ID', 'sutrify-post-relay' ); ?></th>
                    <th style="width:15%;"><?php esc_html_e( 'Timestamp', 'sutrify-post-relay' ); ?></th>
                    <th style="width:10%;"><?php esc_html_e( 'Action', 'sutrify-post-relay' ); ?></th>
                    <th style="width:25%;"><?php esc_html_e( 'Post', 'sutrify-post-relay' ); ?></th>
                    <th style="width:10%;"><?php esc_html_e( 'Target Type', 'sutrify-post-relay' ); ?></th>
                    <th style="width:10%;"><?php esc_html_e( 'Status', 'sutrify-post-relay' ); ?></th>
                    <th style="width:5%;"><?php esc_html_e( 'HTTP', 'sutrify-post-relay' ); ?></th>
                    <th style="width:20%; text-align:center;"><?php esc_html_e( 'Actions', 'sutrify-post-relay' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if ( empty( $logs ) ) : ?>
                    <tr>
                        <td colspan="8" class="sutrify-post-relay-empty-state">
                            <span class="dashicons dashicons-database" style="font-size:36px; width:36px; height:36px; color: var(--sutrify-post-relay-border); display:block; margin: 0 auto 10px;"></span>
                            <?php esc_html_e( 'No sync log entries found.', 'sutrify-post-relay' ); ?>
                        </td>
                    </tr>
                <?php else : ?>
                    <?php foreach ( $logs as $log ) : ?>
                        <tr>
                            <td class="sutrify-post-relay-col-muted"><?php echo esc_html( $log['id'] ); ?></td>
                            <td class="sutrify-post-relay-col-muted"><?php echo esc_html( $log['timestamp'] ); ?></td>
                            <td><span class="sutrify-post-relay-chip"><?php echo esc_html( $log['action'] ); ?></span></td>
                            <td>
                                <strong><?php echo esc_html( $log['source_post_title'] ); ?></strong>
                                <span class="sutrify-post-relay-sub">ID #<?php echo intval( $log['source_post_id'] ); ?></span>
                            </td>
                            <td><span class="sutrify-post-relay-chip"><?php echo esc_html( $log['target_post_type'] ); ?></span></td>
                            <td>
                                <span class="status-badge <?php echo esc_attr( $log['status'] ); ?>">
                                    <?php echo esc_html( $log['status'] ); ?>
                                </span>
                                <?php if ( intval( $log['attempts'] ) > 1 ) : ?>
                                    <span class="sutrify-post-relay-sub"><?php
                                        /* translators: %d is the number of sync attempts made for this log entry. */
                                        printf( esc_html__( '%d attempts', 'sutrify-post-relay' ), intval( $log['attempts'] ) );
                                    ?></span>
                                <?php endif; ?>
                            </td>
                            <td><span class="sutrify-post-relay-chip"><?php echo intval( $log['status_code'] ); ?></span></td>
                            <td>
                                <div class="sutrify-post-relay-row-actions">
                                    <button class="sutrify-post-relay-btn sutrify-post-relay-btn-secondary sutrify-post-relay-action-btn btn-view-payload"
                                            data-payload="<?php echo esc_attr( $log['payload'] ); ?>"
                                            data-response="<?php echo esc_attr( $log['response'] ); ?>">
                                        <?php esc_html_e( 'Inspect', 'sutrify-post-relay' ); ?>
                                    </button>
                                    <?php if ( $log['status'] === 'failed' ) : ?>
                                        <button class="sutrify-post-relay-btn sutrify-post-relay-action-btn btn-retry-sync"
                                                data-id="<?php echo esc_attr( $log['id'] ); ?>">
                                            <?php esc_html_e( 'Retry', 'sutrify-post-relay' ); ?>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <?php if ( $total_pages > 1 ) : ?>
            <div class="tablenav" style="margin-top:15px; margin-bottom:0;">
                <div class="tablenav-pages">
                    <span class="displaying-num"><?php
                        /* translators: %s is the number of sync log transactions, formatted for the current locale. */
                        echo esc_html( sprintf( _n( '%s transaction', '%s transactions', $logs_data['total'], 'sutrify-post-relay' ), number_format_i18n( $logs_data['total'] ) ) );
                    ?></span>
                    <span class="pagination-links">
                        <?php if ( $current_page > 1 ) : ?>
                            <a class="prev-page button" href="<?php echo esc_url( add_query_arg( 'paged', $current_page - 1 ) . '#logs' ); ?>">‹</a>
                        <?php endif; ?>
                        <span class="paging-input">
                            <span class="current-page"><?php echo intval( $current_page ); ?></span>
                            <?php esc_html_e( 'of', 'sutrify-post-relay' ); ?>
                            <span class="total-pages"><?php echo intval( $total_pages ); ?></span>
                        </span>
                        <?php if ( $current_page < $total_pages ) : ?>
                            <a class="next-page button" href="<?php echo esc_url( add_query_arg( 'paged', $current_page + 1 ) . '#logs' ); ?>">›</a>
                        <?php endif; ?>
                    </span>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- ============================================================ -->
    <!-- TAB 5: Bulk Sync                                             -->
    <!-- ============================================================ -->
    <div id="tab-bulk" class="sutrify-post-relay-tab-panel">

        <div class="sutrify-post-relay-callout">
            <span class="dashicons dashicons-info-outline"></span>
            <span><?php esc_html_e( 'Bulk sync pushes existing posts to the remote site in batches of 3. Use this for initial migrations or to re-sync a content type after changing mapping rules.', 'sutrify-post-relay' ); ?></span>
        </div>

        <div class="sutrify-post-relay-steps">

            <div class="sutrify-post-relay-step">
                <div class="sutrify-post-relay-step-num">1</div>
                <div class="sutrify-post-relay-step-body">
                    <div class="sutrify-post-relay-step-title"><?php esc_html_e( 'Select content to sync', 'sutrify-post-relay' ); ?></div>
                    <div class="sutrify-post-relay-form-group" style="margin-bottom:12px;">
                        <label for="bulk_post_type"><?php esc_html_e( 'Post Type', 'sutrify-post-relay' ); ?></label>
                        <select id="bulk_post_type" style="max-width:300px;">
                            <?php foreach ( $post_types as $pt ) : ?>
                                <option value="<?php echo esc_attr( $pt->name ); ?>"><?php echo esc_html( $pt->label ); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="sutrify-post-relay-form-group" style="margin-bottom:0;">
                        <label for="bulk_post_status"><?php esc_html_e( 'Post Status', 'sutrify-post-relay' ); ?></label>
                        <select id="bulk_post_status" style="max-width:300px;">
                            <option value="any"><?php esc_html_e( 'Any Status', 'sutrify-post-relay' ); ?></option>
                            <option value="publish"><?php esc_html_e( 'Published Only', 'sutrify-post-relay' ); ?></option>
                            <option value="draft"><?php esc_html_e( 'Drafts Only', 'sutrify-post-relay' ); ?></option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="sutrify-post-relay-step">
                <div class="sutrify-post-relay-step-num">2</div>
                <div class="sutrify-post-relay-step-body">
                    <div class="sutrify-post-relay-step-title"><?php esc_html_e( 'Preview matching records', 'sutrify-post-relay' ); ?></div>
                    <button type="button" id="btn-bulk-preview" class="sutrify-post-relay-btn sutrify-post-relay-btn-secondary"><?php esc_html_e( 'Preview Match Count', 'sutrify-post-relay' ); ?></button>
                    <div id="bulk-preview-summary" style="margin-top:12px; font-size:13px;"></div>
                </div>
            </div>

            <div class="sutrify-post-relay-step">
                <div class="sutrify-post-relay-step-num">3</div>
                <div class="sutrify-post-relay-step-body">
                    <div class="sutrify-post-relay-step-title"><?php esc_html_e( 'Start the sync', 'sutrify-post-relay' ); ?></div>
                    <button type="button" id="btn-bulk-start" class="sutrify-post-relay-btn" disabled><?php esc_html_e( 'Start Bulk Sync', 'sutrify-post-relay' ); ?></button>

                    <div id="sutrify-post-relay-bulk-progress" class="sutrify-post-relay-bulk-progress-container" style="display:none;">
                        <p style="margin:0 0 12px; font-weight:600;"><?php esc_html_e( 'Sync in progress…', 'sutrify-post-relay' ); ?></p>
                        <div class="sutrify-post-relay-progress-bar-bg">
                            <div id="bulk-progressbar" class="sutrify-post-relay-progress-bar-fg"></div>
                        </div>
                        <div id="bulk-progress-text" style="font-size:12px; color:var(--sutrify-post-relay-text-muted); margin-bottom:10px;">0%</div>
                        <div id="bulk-status-summary" class="sutrify-post-relay-bulk-summary"></div>
                    </div>
                </div>
            </div>

        </div>
    </div>

</div><!-- .sutrify-post-relay-wrap -->

<!-- ============================================================ -->
<!-- Inspect Modal                                                -->
<!-- ============================================================ -->
<div id="sutrify-post-relay-inspect-modal" class="sutrify-post-relay-modal">
    <div class="sutrify-post-relay-modal-content">
        <span class="sutrify-post-relay-modal-close" tabindex="0">&times;</span>
        <h3 class="sutrify-post-relay-modal-title">
            <span class="dashicons dashicons-search" style="font-size:20px; width:20px; height:20px; margin-right:6px; color:var(--sutrify-post-relay-primary);"></span>
            <?php esc_html_e( 'Payload Inspector', 'sutrify-post-relay' ); ?>
        </h3>

        <p class="sutrify-post-relay-modal-section-label">
            <span class="dashicons dashicons-upload" style="font-size:13px; width:13px; height:13px; margin-right:3px;"></span>
            <?php esc_html_e( 'Dispatched Payload', 'sutrify-post-relay' ); ?>
        </p>
        <pre id="modal-payload"></pre>

        <p class="sutrify-post-relay-modal-section-label" style="margin-top:20px;">
            <span class="dashicons dashicons-download" style="font-size:13px; width:13px; height:13px; margin-right:3px;"></span>
            <?php esc_html_e( 'Target Response', 'sutrify-post-relay' ); ?>
        </p>
        <pre id="modal-response"></pre>
    </div>
</div>
<?php // phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound ?>
