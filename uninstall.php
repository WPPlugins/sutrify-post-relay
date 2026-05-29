<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

global $wpdb;

// Remove encrypted settings (single site and multisite)
delete_option( 'sutrify_post_relay_secured_options' );
delete_site_option( 'sutrify_post_relay_secured_options' );

// Drop the custom sync log table
$sutrify_post_relay_table = esc_sql( $wpdb->prefix . 'sutrify_post_relay_logs' );
$wpdb->query( "DROP TABLE IF EXISTS {$sutrify_post_relay_table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
