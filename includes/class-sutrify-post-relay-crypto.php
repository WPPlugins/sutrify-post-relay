<?php
/**
 * Cryptographic Handler for Secure Database Storage of Credentials (Encryption at Rest)
 */
class Sutrify_Post_Relay_Crypto {

    /**
     * Synthesize secure salt from WordPress configuration key if available, otherwise generates static seed
     */
    private static function get_encryption_key() {
        if ( defined( 'SECURE_AUTH_KEY' ) ) {
            return substr( hash( 'sha256', SECURE_AUTH_KEY ), 0, 32 );
        }
        return substr( hash( 'sha256', 'POST_RELAY_DEFAULT_CIPHER_SALT' ), 0, 32 );
    }

    /**
     * Performs secure AES-256-CBC encryption of settings value inside database
     */
    public static function encrypt_settings( $data ) {
        $key = self::get_encryption_key();
        $plaintext = wp_json_encode( $data );
        $iv_length = openssl_cipher_iv_length( 'aes-256-cbc' );
        $iv = openssl_random_pseudo_bytes( $iv_length );

        $ciphertext = openssl_encrypt( $plaintext, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv );

        // Bundle IV with payload
        $payload = base64_encode( $iv . $ciphertext );
        return $payload;
    }

    /**
     * Decrypts database values securely
     */
    public static function decrypt_settings( $payload ) {
        $key = self::get_encryption_key();
        $payload_decoded = base64_decode( $payload );
        $iv_length = openssl_cipher_iv_length( 'aes-256-cbc' );

        if ( strlen( $payload_decoded ) < $iv_length ) {
            return false;
        }

        $iv = substr( $payload_decoded, 0, $iv_length );
        $ciphertext = substr( $payload_decoded, $iv_length );

        $plaintext = openssl_decrypt( $ciphertext, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv );
        return json_decode( $plaintext, true );
    }

    /**
     * Get decrypted plugin settings, respecting WordPress multisite hierarchies
     */
    public static function get_decrypted_settings() {
        if ( is_multisite() ) {
            $raw = get_network_option( null, 'sutrify_post_relay_secured_options', '' );
        } else {
            $raw = get_option( 'sutrify_post_relay_secured_options', '' );
        }

        if ( empty( $raw ) ) {
            return self::get_default_settings();
        }

        return self::decrypt_settings( $raw );
    }

    /**
     * Save settings securely with encryption at rest
     */
    public static function save_settings( $settings ) {
        $encrypted = self::encrypt_settings( $settings );
        if ( is_multisite() ) {
            return update_network_option( null, 'sutrify_post_relay_secured_options', $encrypted );
        } else {
            return update_option( 'sutrify_post_relay_secured_options', $encrypted );
        }
    }

    private static function get_default_settings() {
        return array(
            'target_url'        => '',
            'api_username'      => '',
            'api_secret'        => '',
            'api_timeout'       => 15,
            'status_sync'       => array(
                'publish'        => true,
                'draft'          => false,
                'pending'        => false,
                'private'        => false,
                'post_update'    => true,
                'sync_deletes'   => false,
                'retry_failures' => true,
                'max_retries'    => 3,
            ),
            'post_type_mapping' => array(
                array( 'source' => 'post', 'target' => 'post' ),
            ),
        );
    }
}
