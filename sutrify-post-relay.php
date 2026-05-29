<?php
/**
 * Plugin Name: Sutrify Post Relay
 * Plugin URI: https://wordpress.org/plugins/sutrify-post-relay/
 * Description: Automatically pushes posts from one WordPress site to another via secure REST API with AES-256-CBC database encryption, transaction log, and multisite compatibility.
 * Version: 1.0.0
 * Author: Aayush Shrestha
 * Author URI: https://profiles.wordpress.org/aayushshrestha/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: sutrify-post-relay
 * Domain Path: /languages
 * Requires at least: 6.2
 * Requires PHP: 8.0
 */

// Block direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Define Constants
define( 'SUTRIFY_POST_RELAY_VERSION', '1.0.0' );
define( 'SUTRIFY_POST_RELAY_DIR', plugin_dir_path( __FILE__ ) );

// Lifecycle activations
register_activation_hook( __FILE__, 'sutrify_post_relay_activate' );
register_deactivation_hook( __FILE__, 'sutrify_post_relay_deactivate' );

/**
 * Handle activation and setup required custom DB tables for logs.
 */
function sutrify_post_relay_activate() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'sutrify_post_relay_logs';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $table_name (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        timestamp datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
        action varchar(50) NOT NULL,
        source_post_id bigint(20) NOT NULL,
        source_post_title text NOT NULL,
        target_post_type varchar(100) NOT NULL,
        status varchar(20) NOT NULL,
        status_code int(5) DEFAULT NULL,
        payload longtext NOT NULL,
        response text,
        attempts int(2) DEFAULT 1 NOT NULL,
        PRIMARY KEY  (id),
        KEY status (status)
    ) $charset_collate;";

    require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
    dbDelta( $sql );

    // Register CRON event
    require_once plugin_dir_path( __FILE__ ) . 'includes/class-sutrify-post-relay-queue.php';
    Sutrify_Post_Relay_Queue::schedule_event();
}

function sutrify_post_relay_deactivate() {
    // Unschedule cron
    require_once plugin_dir_path( __FILE__ ) . 'includes/class-sutrify-post-relay-queue.php';
    Sutrify_Post_Relay_Queue::clear_scheduled_event();
}

// Initialize classes
require_once SUTRIFY_POST_RELAY_DIR . 'includes/class-sutrify-post-relay-crypto.php';
require_once SUTRIFY_POST_RELAY_DIR . 'includes/class-sutrify-post-relay-api.php';
require_once SUTRIFY_POST_RELAY_DIR . 'includes/class-sutrify-post-relay-logger.php';
require_once SUTRIFY_POST_RELAY_DIR . 'includes/class-sutrify-post-relay-admin.php';
require_once SUTRIFY_POST_RELAY_DIR . 'includes/class-sutrify-post-relay-queue.php';
require_once SUTRIFY_POST_RELAY_DIR . 'includes/class-sutrify-post-relay-bulk.php';

// Launch cron scheduling hooks
Sutrify_Post_Relay_Queue::init();

// Initialize Admin UI
if ( is_admin() ) {
    new Sutrify_Post_Relay_Admin();
}

/**
 * Capture post status transitions and forward to target REST sync logic if needed
 */
add_action( 'transition_post_status', 'sutrify_post_relay_trigger', 10, 3 );

function sutrify_post_relay_trigger( $new_status, $old_status, $post ) {
    // Avoid recursion trigger
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }

    // Check if revision or menu item
    if ( in_array( $post->post_type, array( 'revision', 'nav_menu_item', 'attachment' ), true ) ) {
        return;
    }

    // Determine config context (Multisite or Single site)
    $settings = Sutrify_Post_Relay_Crypto::get_decrypted_settings();
    if ( ! $settings || empty( $settings['target_url'] ) ) {
        return;
    }

    // Check if updates are disabled when this is an update transition
    if ( $new_status === $old_status ) {
        $update_enabled = isset( $settings['status_sync']['post_update'] ) ? $settings['status_sync']['post_update'] === true : true;
        if ( ! $update_enabled ) {
            return;
        }
    }

    // Check status sync setting mapping rules
    $status_enabled = isset( $settings['status_sync'][ $new_status ] ) && $settings['status_sync'][ $new_status ] === true;
    if ( ! $status_enabled ) {
        return;
    }

    // Find custom post type mappings
    $target_type = '';
    foreach ( $settings['post_type_mapping'] as $mapping ) {
        if ( $mapping['source'] === $post->post_type ) {
            $target_type = $mapping['target'];
            break;
        }
    }

    if ( empty( $target_type ) ) {
        return; // No mapping defined for this post type
    }

    // Trash transitions use DELETE (no force) on the remote instead of a status update
    if ( $new_status === 'trash' ) {
        Sutrify_Post_Relay_API::dispatch_trash( $post, $target_type );
        return;
    }

    // Hand over to the API module for asynchronous dispatching
    Sutrify_Post_Relay_API::dispatch_sync( $post, $target_type, $new_status );
}

// Hook deletion action
add_action( 'before_delete_post', 'sutrify_post_relay_handle_delete' );
function sutrify_post_relay_handle_delete( $post_id ) {
    $post = get_post( $post_id );
    if ( ! $post || in_array( $post->post_type, array( 'revision', 'nav_menu_item', 'attachment' ), true ) ) {
        return;
    }

    $settings = Sutrify_Post_Relay_Crypto::get_decrypted_settings();
    if ( empty( $settings ) || empty( $settings['status_sync']['sync_deletes'] ) ) {
        return;
    }

    // Check mapped target type
    $target_type = '';
    foreach ( $settings['post_type_mapping'] as $mapping ) {
        if ( $mapping['source'] === $post->post_type ) {
            $target_type = $mapping['target'];
            break;
        }
    }

    if ( empty( $target_type ) ) {
        return;
    }

    Sutrify_Post_Relay_API::dispatch_delete( $post, $target_type );
}
