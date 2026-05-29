<?php
/**
 * REST API Dispatcher to synchronize and update remote WordPress posts.
 */
class Sutrify_Post_Relay_API {

    /**
     * Performs remote REST network calls cleanly inside WordPress HTTP APIs.
     */
    public static function dispatch_sync( $post, $target_type, $new_status ) {
        $settings = Sutrify_Post_Relay_Crypto::get_decrypted_settings();

        $api_username = $settings['api_username'];
        $api_secret   = $settings['api_secret'];
        $target_url   = rtrim( $settings['target_url'], '/' );

        $allow_insecure = ! empty( $settings['allow_insecure_url'] );
        if ( ! self::is_safe_target_url( $settings['target_url'], $allow_insecure ) ) {
            Sutrify_Post_Relay_Logger::log_attempt( 'create_or_update', $post->ID, $post->post_title, $target_type, 'failed', 0, array(), 'Invalid or unsafe target URL.' );
            return false;
        }
        $timeout = isset( $settings['api_timeout'] ) ? intval( $settings['api_timeout'] ) : 15;

        // Assemble post data payload matching WordPress WP-JSON API schemas
        $body = array(
            'title'   => $post->post_title,
            'content' => $post->post_content,
            'excerpt' => $post->post_excerpt,
            'slug'    => $post->post_name,
            'status'  => $new_status,
            'meta'    => array(
                '_sutrify_post_relay_from_source_id' => $post->ID,
            ),
        );

        // Setup Authorization (Using Basic Auth Application Passwords scheme)
        $headers = array(
            'Content-Type'  => 'application/json; charset=utf-8',
            'Authorization' => 'Basic ' . base64_encode( $api_username . ':' . $api_secret ),
        );

        // Check if we previously synced this item to update it
        $rest_base      = self::get_rest_base( $target_type );
        $target_post_id = get_post_meta( $post->ID, '_sutrify_post_relay_target_post_id', true );
        if ( ! empty( $target_post_id ) ) {
            $request_url = $target_url . '/wp-json/wp/v2/' . $rest_base . '/' . intval( $target_post_id );
        } else {
            $request_url = $target_url . '/wp-json/wp/v2/' . $rest_base;
        }

        // Prepare context args for WP HTTP request
        $args = array(
            'method'      => 'POST',
            'timeout'     => $timeout,
            'headers'     => $headers,
            'body'        => wp_json_encode( $body ),
            'data_format' => 'body',
            'blocking'    => true,
        );

        // Call remote server securely
        $response = wp_remote_post( $request_url, $args );

        // Handle error output or positive logging states
        if ( is_wp_error( $response ) ) {
            Sutrify_Post_Relay_Logger::log_attempt(
                'create_or_update',
                $post->ID,
                $post->post_title,
                $target_type,
                'failed',
                500,
                $body,
                $response->get_error_message()
            );
            return false;
        }

        $status_code   = wp_remote_retrieve_response_code( $response );
        $response_body = wp_remote_retrieve_body( $response );

        if ( $status_code >= 200 && $status_code < 300 ) {
            $response_data = json_decode( $response_body, true );
            if ( isset( $response_data['id'] ) ) {
                update_post_meta( $post->ID, '_sutrify_post_relay_target_post_id', intval( $response_data['id'] ) );
            }

            Sutrify_Post_Relay_Logger::log_attempt(
                'create_or_update',
                $post->ID,
                $post->post_title,
                $target_type,
                'success',
                $status_code,
                $body,
                $response_body
            );
            return true;
        } else {
            Sutrify_Post_Relay_Logger::log_attempt(
                'create_or_update',
                $post->ID,
                $post->post_title,
                $target_type,
                'failed',
                $status_code,
                $body,
                $response_body
            );
            return false;
        }
    }

    /**
     * Move remote post to trash (DELETE without force=true)
     */
    public static function dispatch_trash( $post, $target_type ) {
        $target_post_id = get_post_meta( $post->ID, '_sutrify_post_relay_target_post_id', true );
        if ( empty( $target_post_id ) ) {
            return false;
        }

        $settings = Sutrify_Post_Relay_Crypto::get_decrypted_settings();

        $allow_insecure = ! empty( $settings['allow_insecure_url'] );
        if ( ! self::is_safe_target_url( $settings['target_url'], $allow_insecure ) ) {
            return false;
        }

        $api_username = $settings['api_username'];
        $api_secret   = $settings['api_secret'];
        $target_url   = rtrim( $settings['target_url'], '/' );
        $timeout      = isset( $settings['api_timeout'] ) ? intval( $settings['api_timeout'] ) : 15;

        $headers = array(
            'Content-Type'  => 'application/json; charset=utf-8',
            'Authorization' => 'Basic ' . base64_encode( $api_username . ':' . $api_secret ),
        );

        $rest_base   = self::get_rest_base( $target_type );
        $request_url = $target_url . '/wp-json/wp/v2/' . $rest_base . '/' . intval( $target_post_id );

        $args = array(
            'method'   => 'DELETE',
            'timeout'  => $timeout,
            'headers'  => $headers,
            'blocking' => true,
        );

        $response = wp_remote_request( $request_url, $args );

        if ( is_wp_error( $response ) ) {
            Sutrify_Post_Relay_Logger::log_attempt(
                'trash',
                $post->ID,
                $post->post_title,
                $target_type,
                'failed',
                500,
                array( 'id' => $target_post_id ),
                $response->get_error_message()
            );
            return false;
        }

        $status_code   = wp_remote_retrieve_response_code( $response );
        $response_body = wp_remote_retrieve_body( $response );

        if ( $status_code >= 200 && $status_code < 300 ) {
            Sutrify_Post_Relay_Logger::log_attempt(
                'trash',
                $post->ID,
                $post->post_title,
                $target_type,
                'success',
                $status_code,
                array( 'id' => $target_post_id ),
                $response_body
            );
            return true;
        } else {
            Sutrify_Post_Relay_Logger::log_attempt(
                'trash',
                $post->ID,
                $post->post_title,
                $target_type,
                'failed',
                $status_code,
                array( 'id' => $target_post_id ),
                $response_body
            );
            return false;
        }
    }

    /**
     * Delete post from target server securely
     */
    public static function dispatch_delete( $post, $target_type ) {
        $target_post_id = get_post_meta( $post->ID, '_sutrify_post_relay_target_post_id', true );
        if ( empty( $target_post_id ) ) {
            return false;
        }

        $settings = Sutrify_Post_Relay_Crypto::get_decrypted_settings();

        $allow_insecure = ! empty( $settings['allow_insecure_url'] );
        if ( ! self::is_safe_target_url( $settings['target_url'], $allow_insecure ) ) {
            return false;
        }

        $api_username = $settings['api_username'];
        $api_secret   = $settings['api_secret'];
        $target_url   = rtrim( $settings['target_url'], '/' );
        $timeout      = isset( $settings['api_timeout'] ) ? intval( $settings['api_timeout'] ) : 15;

        $headers = array(
            'Content-Type'  => 'application/json; charset=utf-8',
            'Authorization' => 'Basic ' . base64_encode( $api_username . ':' . $api_secret ),
        );

        $rest_base   = self::get_rest_base( $target_type );
        $request_url = $target_url . '/wp-json/wp/v2/' . $rest_base . '/' . intval( $target_post_id ) . '?force=true';

        $args = array(
            'method'   => 'DELETE',
            'timeout'  => $timeout,
            'headers'  => $headers,
            'blocking' => true,
        );

        $response = wp_remote_request( $request_url, $args );

        if ( is_wp_error( $response ) ) {
            Sutrify_Post_Relay_Logger::log_attempt(
                'delete',
                $post->ID,
                $post->post_title,
                $target_type,
                'failed',
                500,
                array( 'id' => $target_post_id ),
                $response->get_error_message()
            );
            return false;
        }

        $status_code   = wp_remote_retrieve_response_code( $response );
        $response_body = wp_remote_retrieve_body( $response );

        if ( $status_code >= 200 && $status_code < 300 ) {
            Sutrify_Post_Relay_Logger::log_attempt(
                'delete',
                $post->ID,
                $post->post_title,
                $target_type,
                'success',
                $status_code,
                array( 'id' => $target_post_id ),
                $response_body
            );
            delete_post_meta( $post->ID, '_sutrify_post_relay_target_post_id' );
            return true;
        } else {
            Sutrify_Post_Relay_Logger::log_attempt(
                'delete',
                $post->ID,
                $post->post_title,
                $target_type,
                'failed',
                $status_code,
                array( 'id' => $target_post_id ),
                $response_body
            );
            return false;
        }
    }

    /**
     * Validates that a URL is safe to use as a remote target.
     * When $skip_strict is true (dev mode), only basic URL validity is checked.
     */
    private static function is_safe_target_url( $url, $skip_strict = false ) {
        if ( $skip_strict ) {
            // Dev mode: skip WordPress's SSRF guard (which also blocks local IPs).
            // filter_var only validates URL format.
            return (bool) filter_var( $url, FILTER_VALIDATE_URL );
        }
        if ( ! wp_http_validate_url( $url ) ) {
            return false;
        }
        if ( wp_parse_url( $url, PHP_URL_SCHEME ) !== 'https' ) {
            return false;
        }
        $host = wp_parse_url( $url, PHP_URL_HOST );
        if ( empty( $host ) ) {
            return false;
        }
        $blocked = array( 'localhost', '127.0.0.1', '::1', '0.0.0.0' );
        if ( in_array( strtolower( $host ), $blocked, true ) ) {
            return false;
        }
        $ip = gethostbyname( $host );
        if ( ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
            return false;
        }
        return true;
    }

    /**
     * Test connection to remote endpoint using basic credentials
     */
    public static function test_connection( $target_url, $username, $secret, $allow_insecure = false ) {
        if ( ! self::is_safe_target_url( $target_url, $allow_insecure ) ) {
            return __( 'Target URL must use HTTPS and point to a publicly reachable host.', 'sutrify-post-relay' );
        }
        $target_url  = rtrim( $target_url, '/' );
        $request_url = $target_url . '/wp-json/wp/v2/users/me';

        $headers = array(
            'Authorization' => 'Basic ' . base64_encode( $username . ':' . $secret ),
        );

        $args = array(
            'method'   => 'GET',
            'timeout'  => 15,
            'headers'  => $headers,
            'blocking' => true,
        );

        $response = wp_remote_get( $request_url, $args );

        if ( is_wp_error( $response ) ) {
            return $response->get_error_message();
        }

        $code = wp_remote_retrieve_response_code( $response );
        if ( $code >= 200 && $code < 300 ) {
            return true;
        }

        if ( $code === 401 || $code === 403 ) {
            return __( 'Authentication failed. Please verify Application Username and Password.', 'sutrify-post-relay' );
        }

        /* translators: %d is the HTTP status code returned by the remote server. */
        return sprintf( __( 'Target returned HTTP Code %d', 'sutrify-post-relay' ), $code );
    }

    /**
     * Retry network synchronization for specific log table entries
     */
    public static function retry_log_sync( $log_id ) {
        global $wpdb;
        $table_name = esc_sql( $wpdb->prefix . 'sutrify_post_relay_logs' );

        $log = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table_name} WHERE id = %d", $log_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        if ( ! $log ) {
            return __( 'Log entry not found.', 'sutrify-post-relay' );
        }

        $post_id = intval( $log['source_post_id'] );
        $post    = get_post( $post_id );
        if ( ! $post ) {
            return __( 'Original source post no longer exists.', 'sutrify-post-relay' );
        }

        // Run dispatch sweep again
        $success = self::dispatch_sync( $post, $log['target_post_type'], $post->post_status );
        if ( ! $success ) {
            $updated_log = $wpdb->get_row( $wpdb->prepare( "SELECT response FROM {$table_name} WHERE id = %d", $log_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            if ( $updated_log && ! empty( $updated_log->response ) ) {
                /* translators: %s is the error message returned by the failed sync attempt. */
                return sprintf( __( 'Failed: %s', 'sutrify-post-relay' ), $updated_log->response );
            }
            return __( 'Failed to dispatch post payload.', 'sutrify-post-relay' );
        }
        return true;
    }

    /**
     * Resolves the REST API endpoint base slug, pluralizing default types
     */
    private static function get_rest_base( $target_type ) {
        $base = sanitize_key( $target_type );
        if ( $base === 'post' ) {
            return 'posts';
        }
        if ( $base === 'page' ) {
            return 'pages';
        }
        return $base;
    }
}
