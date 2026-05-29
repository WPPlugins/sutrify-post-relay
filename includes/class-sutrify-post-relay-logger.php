<?php
/**
 * Detailed Transaction Logging and CSV Data Exporter for Compliance Audits.
 */
class Sutrify_Post_Relay_Logger {

    /**
     * Records a synchronization attempt into the custom DB logger table.
     * Updates previous entries if they match post type, action, and ID.
     */
    public static function log_attempt( $action, $post_id, $title, $target_type, $status, $status_code, $payload, $response ) {
        global $wpdb;
        $table_name = esc_sql( $wpdb->prefix . 'sutrify_post_relay_logs' );

        // Check if an entry already exists for this post + action
        $existing = $wpdb->get_row( $wpdb->prepare( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            "SELECT id, attempts FROM {$table_name} WHERE source_post_id = %d AND action = %s AND target_post_type = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $post_id,
            $action,
            $target_type
        ) );

        if ( $existing ) {
            $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                $table_name,
                array(
                    'timestamp'        => current_time( 'mysql' ),
                    'status'           => $status,
                    'status_code'      => intval( $status_code ),
                    'payload'          => wp_json_encode( $payload ),
                    'response'         => is_string( $response ) ? $response : wp_json_encode( $response ),
                    'attempts'         => intval( $existing->attempts ) + 1,
                ),
                array( 'id' => $existing->id ),
                array( '%s', '%s', '%d', '%s', '%s', '%d' ),
                array( '%d' )
            );
        } else {
            $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
                $table_name,
                array(
                    'timestamp'         => current_time( 'mysql' ),
                    'action'            => $action,
                    'source_post_id'    => $post_id,
                    'source_post_title' => sanitize_text_field( $title ),
                    'target_post_type'  => sanitize_text_field( $target_type ),
                    'status'            => $status,
                    'status_code'       => intval( $status_code ),
                    'payload'           => wp_json_encode( $payload ),
                    'response'          => is_string( $response ) ? $response : wp_json_encode( $response ),
                    'attempts'          => 1,
                ),
                array( '%s', '%s', '%d', '%s', '%s', '%s', '%d', '%s', '%s', '%d' )
            );
        }
    }

    /**
     * Get paginated and filtered list of logs
     */
    public static function get_logs( $page = 1, $per_page = 20, $status = '' ) {
        global $wpdb;
        $table_name = esc_sql( $wpdb->prefix . 'sutrify_post_relay_logs' );
        $offset = ( $page - 1 ) * $per_page;

        if ( empty( $status ) ) {
            $results = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table_name} ORDER BY timestamp DESC LIMIT %d OFFSET %d", $per_page, $offset ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $total   = $wpdb->get_var( "SELECT COUNT(*) FROM {$table_name}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        } else {
            $results = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table_name} WHERE status = %s ORDER BY timestamp DESC LIMIT %d OFFSET %d", $status, $per_page, $offset ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $total   = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table_name} WHERE status = %s", $status ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        }

        return array(
            'results' => $results,
            'total'   => intval( $total ),
        );
    }

    /**
     * Returns total, success, and failed log counts for the dashboard stat cards.
     */
    public static function get_summary_counts() {
        global $wpdb;
        $table_name = esc_sql( $wpdb->prefix . 'sutrify_post_relay_logs' );
        $total   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table_name}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $success = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table_name} WHERE status = %s", 'success' ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $failed  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table_name} WHERE status = %s", 'failed' ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        return array( 'total' => $total, 'success' => $success, 'failed' => $failed );
    }

    /**
     * Fetches failed entries that haven't hit maximum retry caps
     */
    public static function get_failed_logs( $max_retries = 3 ) {
        global $wpdb;
        $table_name = esc_sql( $wpdb->prefix . 'sutrify_post_relay_logs' );

        return $wpdb->get_results( $wpdb->prepare( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            "SELECT * FROM {$table_name} WHERE status = 'failed' AND attempts < %d ORDER BY timestamp ASC LIMIT 20", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $max_retries
        ), ARRAY_A );
    }

    /**
     * Delete log records
     */
    public static function delete_logs( $failed_only = false ) {
        global $wpdb;
        $table_name = esc_sql( $wpdb->prefix . 'sutrify_post_relay_logs' );

        if ( $failed_only ) {
            $wpdb->delete( $table_name, array( 'status' => 'failed' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        } else {
            $wpdb->query( "TRUNCATE TABLE {$table_name}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
        }
    }

    /**
     * Exports raw sync logs as standard, secure, CSV document for compliance reporting.
     */
    public static function generate_csv_export() {
        if ( is_multisite() ) {
            if ( ! current_user_can( 'manage_network_options' ) ) {
                wp_die( esc_html__( 'Unauthorized credential access attempts recorded.', 'sutrify-post-relay' ) );
            }
        } else {
            if ( ! current_user_can( 'manage_options' ) ) {
                wp_die( esc_html__( 'Unauthorized credential access attempts recorded.', 'sutrify-post-relay' ) );
            }
        }

        global $wpdb;
        $table_name = esc_sql( $wpdb->prefix . 'sutrify_post_relay_logs' );
        $results = $wpdb->get_results( "SELECT * FROM {$table_name} ORDER BY timestamp DESC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

        // Force browser to compile dynamic file transmission header stream
        header( 'Content-Type: text/csv; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename=sutrify_post_relay_audit_log_' . gmdate( 'Y-m-d' ) . '.csv' );

        $output = fopen( 'php://output', 'w' );

        // Write headers
        fputcsv( $output, array( 'Log ID', 'Timestamp', 'Action Type', 'Source Post ID', 'Post Title', 'Target Post Type', 'Sync Status', 'HTTP Code', 'Payload Data', 'Target Result' ) );

        if ( ! empty( $results ) ) {
            foreach ( $results as $row ) {
                fputcsv( $output, array(
                    $row['id'],
                    $row['timestamp'],
                    $row['action'],
                    $row['source_post_id'],
                    $row['source_post_title'],
                    $row['target_post_type'],
                    $row['status'],
                    $row['status_code'],
                    $row['payload'],
                    $row['response']
                ) );
            }
        }
        fclose( $output ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
        exit;
    }
}
