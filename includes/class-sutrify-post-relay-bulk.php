<?php
/**
 * Bulk post sync processor
 */
class Sutrify_Post_Relay_Bulk {

    /**
     * Resolves local IDs matching post type and status configurations
     */
    public static function get_matching_post_ids( $post_type, $post_status ) {
        $args = array(
            'post_type'      => $post_type,
            'post_status'    => ( $post_status === 'any' ) ? array( 'publish', 'draft', 'pending', 'private' ) : array( $post_status ),
            'posts_per_page' => 1000,
            'fields'         => 'ids',
        );

        $query = new WP_Query( $args );
        return $query->posts;
    }

    /**
     * Synthesize bulk queue batch runs
     */
    public static function sync_batch_posts( $post_ids ) {
        $success_count = 0;
        $failed_count  = 0;

        $settings = Sutrify_Post_Relay_Crypto::get_decrypted_settings();
        if ( ! $settings ) {
            return array( 'success' => 0, 'failed' => count( $post_ids ) );
        }

        foreach ( $post_ids as $id ) {
            $post = get_post( $id );
            if ( ! $post ) {
                $failed_count++;
                continue;
            }

            // Find CPT mapping rules
            $target_type = '';
            foreach ( $settings['post_type_mapping'] as $mapping ) {
                if ( $mapping['source'] === $post->post_type ) {
                    $target_type = $mapping['target'];
                    break;
                }
            }

            if ( empty( $target_type ) ) {
                // If no mapping is present, fallback directly to matching names
                $target_type = $post->post_type;
            }

            $success = Sutrify_Post_Relay_API::dispatch_sync( $post, $target_type, $post->post_status );
            if ( $success ) {
                $success_count++;
            } else {
                $failed_count++;
            }
        }

        return array(
            'success' => $success_count,
            'failed'  => $failed_count,
        );
    }
}
