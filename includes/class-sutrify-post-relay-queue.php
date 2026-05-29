<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Cron queue retry scheduler
 */
class Sutrify_Post_Relay_Queue {

    /**
     * Initializes hooks
     */
    public static function init() {
        add_filter( 'cron_schedules', array( __CLASS__, 'add_cron_intervals' ) );
        add_action( 'sutrify_post_relay_cron_event', array( __CLASS__, 'dispatch_queue_retry' ) );
    }

    /**
     * Set customized schedule cycles
     */
    public static function add_cron_intervals( $schedules ) {
        $schedules['sutrify_post_relay_every_five_minutes'] = array(
            'interval' => 300,
            'display'  => esc_html__( 'Every 5 Minutes', 'sutrify-post-relay' ),
        );
        return $schedules;
    }

    /**
     * Process retry runs for outstanding failed log transactions
     */
    public static function dispatch_queue_retry() {
        // Read retry threshold
        $settings = Sutrify_Post_Relay_Crypto::get_decrypted_settings();
        if ( empty( $settings ) || empty( $settings['status_sync']['retry_failures'] ) ) {
            return;
        }

        $max_retries = isset( $settings['status_sync']['max_retries'] ) ? intval( $settings['status_sync']['max_retries'] ) : 3;

        // Fetch failed logs
        $failed_logs = Sutrify_Post_Relay_Logger::get_failed_logs( $max_retries );
        if ( empty( $failed_logs ) ) {
            return;
        }

        foreach ( $failed_logs as $log ) {
            $success = Sutrify_Post_Relay_API::retry_log_sync( $log['id'] );
            if ( ! $success ) {
                // Throttle execution so we don't hammer the database
                usleep( 100000 ); // 100ms
            }
        }
    }

    /**
     * Activates Cron
     */
    public static function schedule_event() {
        if ( ! wp_next_scheduled( 'sutrify_post_relay_cron_event' ) ) {
            wp_schedule_event( time(), 'sutrify_post_relay_every_five_minutes', 'sutrify_post_relay_cron_event' );
        }
    }

    /**
     * Deactivates Cron
     */
    public static function clear_scheduled_event() {
        $timestamp = wp_next_scheduled( 'sutrify_post_relay_cron_event' );
        if ( $timestamp ) {
            wp_unschedule_event( $timestamp, 'sutrify_post_relay_cron_event' );
        }
    }
}
