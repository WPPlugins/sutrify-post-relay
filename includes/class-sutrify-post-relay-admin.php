<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Admin Panel & Settings UI Controller
 */
class Sutrify_Post_Relay_Admin {

    public function __construct() {
        if ( is_multisite() ) {
            add_action( 'network_admin_menu', array( $this, 'register_admin_menu' ) );
        } else {
            add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
        }

        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );

        // AJAX handlers
        add_action( 'wp_ajax_sutrify_post_relay_test_connection',      array( $this, 'ajax_test_connection' ) );
        add_action( 'wp_ajax_sutrify_post_relay_retry_item',           array( $this, 'ajax_retry_item' ) );
        add_action( 'wp_ajax_sutrify_post_relay_bulk_preview',         array( $this, 'ajax_bulk_preview' ) );
        add_action( 'wp_ajax_sutrify_post_relay_bulk_dispatch_batch',  array( $this, 'ajax_bulk_dispatch_batch' ) );

        // Action handles for manual exports
        add_action( 'admin_post_sutrify_post_relay_export_logs', array( $this, 'handle_export_logs' ) );
        add_action( 'admin_post_sutrify_post_relay_clear_logs',  array( $this, 'handle_clear_logs' ) );

        // Manual post editor triggers
        add_action( 'post_submitbox_misc_actions', array( $this, 'render_inline_sync_button' ) );
        add_action( 'admin_post_sutrify_post_relay_manual_post', array( $this, 'handle_manual_post_sync' ) );
        add_action( 'admin_notices', array( $this, 'display_manual_sync_notices' ) );

        // Settings link in the plugins list
        add_filter( 'plugin_action_links_sutrify-post-relay/sutrify-post-relay.php', array( $this, 'add_plugin_action_links' ) );
    }

    /**
     * Registers settings menu
     */
    public function register_admin_menu() {
        $parent = is_multisite() ? 'settings.php' : 'options-general.php';
        $cap    = is_multisite() ? 'manage_network_options' : 'manage_options';

        add_submenu_page(
            $parent,
            __( 'Sutrify Post Relay', 'sutrify-post-relay' ),
            __( 'Sutrify Post Relay', 'sutrify-post-relay' ),
            $cap,
            'sutrify-post-relay',
            array( $this, 'render_admin_page' )
        );
    }

    /**
     * Enqueue stylesheets and custom script handlers
     */
    public function enqueue_assets( $hook ) {
        // Enqueue only on plugin settings page
        if ( strpos( $hook, 'sutrify-post-relay' ) === false ) {
            return;
        }

        wp_enqueue_style(
            'sutrify-post-relay-admin-css',
            plugin_dir_url( dirname( __FILE__ ) ) . 'assets/admin.css',
            array(),
            SUTRIFY_POST_RELAY_VERSION
        );

        wp_enqueue_script(
            'sutrify-post-relay-admin-js',
            plugin_dir_url( dirname( __FILE__ ) ) . 'assets/admin.js',
            array( 'jquery' ),
            SUTRIFY_POST_RELAY_VERSION,
            true
        );

        wp_localize_script( 'sutrify-post-relay-admin-js', 'sutrify_post_relay_admin', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'sutrify_post_relay_admin_nonce' ),
        ) );
    }

    /**
     * Renders settings manager markup with tabbed navigation panes
     */
    public function render_admin_page() {
        if ( ! $this->current_user_can_manage() ) {
            wp_die( esc_html__( 'Insufficient permissions to view this resource.', 'sutrify-post-relay' ) );
        }

        // Handle settings save if post dispatch matches
        if ( isset( $_POST['sutrify_post_relay_save_settings'] ) && check_admin_referer( 'sutrify_post_relay_save_nonce', 'sutrify_post_relay_nonce' ) ) {
            $this->save_settings_from_post();
            echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Plugin settings secured & updated successfully.', 'sutrify-post-relay' ) . '</p></div>';
        }

        $settings = Sutrify_Post_Relay_Crypto::get_decrypted_settings();

        // Grab registered post types to map
        $post_types = get_post_types( array( 'public' => true ), 'objects' );

        // Pagination logic for audit logs
        $current_page  = isset( $_GET['paged'] ) ? max( 1, intval( $_GET['paged'] ) ) : 1;
        $filter_status = isset( $_GET['filter_status'] ) ? sanitize_text_field( wp_unslash( $_GET['filter_status'] ) ) : '';
        $per_page      = 20;

        $logs_data   = Sutrify_Post_Relay_Logger::get_logs( $current_page, $per_page, $filter_status );
        $logs        = $logs_data['results'];
        $total_pages = ceil( $logs_data['total'] / $per_page );
        $log_counts  = Sutrify_Post_Relay_Logger::get_summary_counts();

        include SUTRIFY_POST_RELAY_DIR . 'views/admin-settings-page.php';
    }

    /**
     * Encrypt and save settings from POST payload
     */
    private function save_settings_from_post() {
        check_admin_referer( 'sutrify_post_relay_save_nonce', 'sutrify_post_relay_nonce' );

        $target_url = esc_url_raw( wp_unslash( $_POST['target_url'] ?? '' ) );
        $username   = sanitize_text_field( wp_unslash( $_POST['api_username'] ?? '' ) );

        // Preserve the existing secret when the field is left blank (e.g. user didn't re-enter it)
        $submitted_secret = sanitize_text_field( wp_unslash( $_POST['api_secret'] ?? '' ) );
        if ( $submitted_secret !== '' ) {
            $secret = $submitted_secret;
        } else {
            $existing = Sutrify_Post_Relay_Crypto::get_decrypted_settings();
            $secret   = $existing['api_secret'] ?? '';
        }
        $timeout = max( 5, min( 120, intval( $_POST['api_timeout'] ?? 15 ) ) );

        // Parse Status Sync
        $statuses    = array( 'publish', 'draft', 'pending', 'private', 'trash' );
        $status_sync = array();
        foreach ( $statuses as $st ) {
            $status_sync[ $st ] = isset( $_POST['status_sync'][ $st ] );
        }
        $status_sync['post_update']    = isset( $_POST['status_sync']['post_update'] );
        $status_sync['sync_deletes']   = isset( $_POST['status_sync']['sync_deletes'] );
        $status_sync['retry_failures'] = isset( $_POST['status_sync']['retry_failures'] );
        $status_sync['max_retries']    = max( 1, min( 10, intval( $_POST['max_retries'] ?? 3 ) ) );

        // Parse Post Type Mapping rows safely
        $post_type_mapping = array();
        if ( isset( $_POST['post_type_mapping'] ) && is_array( $_POST['post_type_mapping'] ) ) {
            foreach ( wp_unslash( $_POST['post_type_mapping'] ) as $row ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
                if ( ! empty( $row['source'] ) && ! empty( $row['target'] ) ) {
                    $post_type_mapping[] = array(
                        'source' => sanitize_text_field( $row['source'] ),
                        'target' => sanitize_text_field( $row['target'] ),
                    );
                }
            }
        }

        $new_settings = array(
            'target_url'         => $target_url,
            'api_username'       => $username,
            'api_secret'         => $secret,
            'api_timeout'        => $timeout,
            'status_sync'        => $status_sync,
            'post_type_mapping'  => $post_type_mapping,
            'allow_insecure_url' => isset( $_POST['allow_insecure_url'] ) ? 1 : 0,
        );

        Sutrify_Post_Relay_Crypto::save_settings( $new_settings );
    }

    /**
     * AJAX action to test target server credentials
     */
    public function ajax_test_connection() {
        check_ajax_referer( 'sutrify_post_relay_admin_nonce', 'security' );
        if ( ! $this->current_user_can_manage() ) {
            wp_send_json_error( __( 'Unauthorized permission action.', 'sutrify-post-relay' ) );
        }

        $target_url = esc_url_raw( wp_unslash( $_POST['target_url'] ?? '' ) );
        $username   = sanitize_text_field( wp_unslash( $_POST['api_username'] ?? '' ) );
        $secret     = sanitize_text_field( wp_unslash( $_POST['api_secret'] ?? '' ) );

        if ( empty( $target_url ) || empty( $username ) || empty( $secret ) ) {
            wp_send_json_error( __( 'Missing connection parameter fields.', 'sutrify-post-relay' ) );
        }

        $allow_insecure = ! empty( $_POST['allow_insecure_url'] );
        $connected      = Sutrify_Post_Relay_API::test_connection( $target_url, $username, $secret, $allow_insecure );
        if ( $connected === true ) {
            wp_send_json_success();
        } else {
            wp_send_json_error( $connected );
        }
    }

    /**
     * AJAX action to retry sync for single failed log entry
     */
    public function ajax_retry_item() {
        check_ajax_referer( 'sutrify_post_relay_admin_nonce', 'security' );
        if ( ! $this->current_user_can_manage() ) {
            wp_send_json_error( __( 'Unauthorized permission action.', 'sutrify-post-relay' ) );
        }

        $log_id = isset( $_POST['log_id'] ) ? intval( $_POST['log_id'] ) : 0;
        $result = Sutrify_Post_Relay_API::retry_log_sync( $log_id );

        if ( $result === true ) {
            wp_send_json_success();
        } else {
            wp_send_json_error( is_string( $result ) ? $result : __( 'Failed to dispatch post payload.', 'sutrify-post-relay' ) );
        }
    }

    /**
     * AJAX action to preview how many items will be bulk-synced
     */
    public function ajax_bulk_preview() {
        check_ajax_referer( 'sutrify_post_relay_admin_nonce', 'security' );
        if ( ! $this->current_user_can_manage() ) {
            wp_send_json_error( __( 'Unauthorized permission action.', 'sutrify-post-relay' ) );
        }

        $post_type   = sanitize_text_field( wp_unslash( $_POST['post_type'] ?? '' ) );
        $post_status = sanitize_text_field( wp_unslash( $_POST['post_status'] ?? '' ) );

        $ids = Sutrify_Post_Relay_Bulk::get_matching_post_ids( $post_type, $post_status );
        wp_send_json_success( array( 'ids' => $ids ) );
    }

    /**
     * AJAX action to run micro-batch sync on bulk posts
     */
    public function ajax_bulk_dispatch_batch() {
        check_ajax_referer( 'sutrify_post_relay_admin_nonce', 'security' );
        if ( ! $this->current_user_can_manage() ) {
            wp_send_json_error( __( 'Unauthorized permission action.', 'sutrify-post-relay' ) );
        }

        $post_ids = isset( $_POST['post_ids'] ) ? array_map( 'intval', (array) $_POST['post_ids'] ) : array();
        $post_ids = array_slice( $post_ids, 0, 10 ); // Server-side cap: never process more than 10 per batch

        $results = Sutrify_Post_Relay_Bulk::sync_batch_posts( $post_ids );
        wp_send_json_success( $results );
    }

    /**
     * Handle CSV Exporter streams
     */
    public function handle_export_logs() {
        if ( ! $this->current_user_can_manage() ) {
            wp_die( esc_html__( 'Unauthorized permission action.', 'sutrify-post-relay' ) );
        }
        check_admin_referer( 'sutrify_post_relay_export_logs' );
        Sutrify_Post_Relay_Logger::generate_csv_export();
    }

    /**
     * Clears all log entries from the database
     */
    public function handle_clear_logs() {
        if ( ! $this->current_user_can_manage() ) {
            wp_die( esc_html__( 'Unauthorized permission action.', 'sutrify-post-relay' ) );
        }

        if ( isset( $_GET['_wpnonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'sutrify_post_relay_clear_logs' ) ) {
            $clear_type = isset( $_GET['type'] ) ? sanitize_text_field( wp_unslash( $_GET['type'] ) ) : 'all';
            Sutrify_Post_Relay_Logger::delete_logs( $clear_type === 'failed' );
        }

        wp_safe_redirect( remove_query_arg( array( 'action', '_wpnonce', 'type' ), wp_get_referer() ) . '#logs' );
        exit;
    }

    /**
     * Verifies capabilities considering multisite networks
     */
    private function current_user_can_manage() {
        if ( is_multisite() ) {
            return current_user_can( 'manage_network_options' );
        }
        return current_user_can( 'manage_options' );
    }

    /**
     * Renders an inline Sync Now action button into the Publish metabox sidebar
     */
    public function render_inline_sync_button( $post ) {
        // Only show for mapped post types
        $settings = Sutrify_Post_Relay_Crypto::get_decrypted_settings();
        if ( empty( $settings ) || empty( $settings['target_url'] ) ) {
            return;
        }

        $is_mapped = false;
        foreach ( $settings['post_type_mapping'] as $mapping ) {
            if ( $mapping['source'] === $post->post_type ) {
                $is_mapped = true;
                break;
            }
        }

        if ( ! $is_mapped ) {
            return;
        }

        $target_id = get_post_meta( $post->ID, '_sutrify_post_relay_target_post_id', true );
        $nonce     = wp_create_nonce( 'sutrify_post_relay_manual_nonce_' . $post->ID );
        ?>
        <div class="misc-pub-section misc-pub-post-relay" style="border-top: 1px solid #eee; padding-top: 10px; margin-top: 10px;">
            <span class="dashicons dashicons-admin-site-alt" style="color: var(--sutrify-post-relay-gray-text); font-size: 18px; width: 18px; height: 18px; vertical-align: text-top; margin-right: 4px;"></span>
            <?php esc_html_e( 'REST API Sync:', 'sutrify-post-relay' ); ?>
            <strong>
                <?php if ( $target_id ) : ?>
                    <span style="color: var(--sutrify-post-relay-success);"><?php
                        /* translators: %d is the remote post ID on the target site. */
                        printf( esc_html__( 'Synced (ID: %d)', 'sutrify-post-relay' ), intval( $target_id ) );
                    ?></span>
                <?php else : ?>
                    <span style="color: var(--sutrify-post-relay-error);"><?php esc_html_e( 'Not Synced', 'sutrify-post-relay' ); ?></span>
                <?php endif; ?>
            </strong>
            <div style="margin-top: 8px;">
                <a href="<?php echo esc_url( admin_url( 'admin-post.php?action=sutrify_post_relay_manual_post&post_id=' . $post->ID . '&_wpnonce=' . $nonce ) ); ?>"
                   class="button button-small"
                   style="vertical-align: middle;">
                    <?php esc_html_e( 'Sync Now', 'sutrify-post-relay' ); ?>
                </a>
            </div>
        </div>
        <?php
    }

    /**
     * Handle manual post sync dispatch redirects
     */
    public function handle_manual_post_sync() {
        if ( ! current_user_can( 'publish_posts' ) ) {
            wp_die( esc_html__( 'Insufficient permissions to perform this action.', 'sutrify-post-relay' ) );
        }

        $post_id = isset( $_GET['post_id'] ) ? intval( $_GET['post_id'] ) : 0;
        if ( ! $post_id ) {
            wp_die( esc_html__( 'Invalid Post ID.', 'sutrify-post-relay' ) );
        }

        check_admin_referer( 'sutrify_post_relay_manual_nonce_' . $post_id );

        $post = get_post( $post_id );
        if ( ! $post ) {
            wp_die( esc_html__( 'Post not found.', 'sutrify-post-relay' ) );
        }

        $settings    = Sutrify_Post_Relay_Crypto::get_decrypted_settings();
        $target_type = '';
        foreach ( $settings['post_type_mapping'] as $mapping ) {
            if ( $mapping['source'] === $post->post_type ) {
                $target_type = $mapping['target'];
                break;
            }
        }

        if ( empty( $target_type ) ) {
            $target_type = $post->post_type;
        }

        $success = Sutrify_Post_Relay_API::dispatch_sync( $post, $target_type, $post->post_status );

        if ( $success ) {
            wp_safe_redirect( add_query_arg( 'sutrify_post_relay_notice', 'success', get_edit_post_link( $post_id, 'raw' ) ) );
        } else {
            wp_safe_redirect( add_query_arg( 'sutrify_post_relay_notice', 'failed', get_edit_post_link( $post_id, 'raw' ) ) );
        }
        exit;
    }

    /**
     * Add Settings link to the plugin row on the Plugins screen
     */
    public function add_plugin_action_links( $links ) {
        $settings_url = is_multisite()
            ? network_admin_url( 'settings.php?page=sutrify-post-relay' )
            : admin_url( 'options-general.php?page=sutrify-post-relay' );

        $settings_link = '<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Settings', 'sutrify-post-relay' ) . '</a>';
        array_unshift( $links, $settings_link );
        return $links;
    }

    /**
     * Display notices confirming sync completion or errors
     */
    public function display_manual_sync_notices() {
        if ( isset( $_GET['sutrify_post_relay_notice'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $status = sanitize_text_field( wp_unslash( $_GET['sutrify_post_relay_notice'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            if ( $status === 'success' ) {
                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Post successfully synchronized with remote target REST API!', 'sutrify-post-relay' ) . '</p></div>';
            } elseif ( $status === 'failed' ) {
                echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'REST API Synchronization failed. Please review the Sutrify Post Relay error logs.', 'sutrify-post-relay' ) . '</p></div>';
            }
        }
    }
}
