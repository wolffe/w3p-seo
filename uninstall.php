<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

$w3p_delete_site_data = static function () {
    global $wpdb;

    delete_transient( 'w3p_llms_txt' );

    $logo_url = get_option( 'w3p_kg_logo' );
    if ( is_string( $logo_url ) && $logo_url !== '' ) {
        delete_transient( 'w3p_kg_logo_dimensions_' . md5( $logo_url ) );
        delete_transient( 'w3p_kg_logo_attachment_id_' . md5( $logo_url ) );
    }

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall: find this plugin's transients.
    $transient_names = $wpdb->get_col(
        $wpdb->prepare(
            "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
            $wpdb->esc_like( '_transient_w3p_' ) . '%',
            $wpdb->esc_like( '_transient_timeout_w3p_' ) . '%'
        )
    );

    foreach ( $transient_names as $option_name ) {
        if ( strpos( $option_name, '_transient_timeout_' ) === 0 ) {
            $transient_name = substr( $option_name, strlen( '_transient_timeout_' ) );
        } else {
            $transient_name = substr( $option_name, strlen( '_transient_' ) );
        }

        delete_transient( $transient_name );
    }

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall: remove this plugin's options.
    $wpdb->query(
        $wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name = %s",
            $wpdb->esc_like( 'w3p_' ) . '%',
            'wot-verification'
        )
    );

    foreach ( [ '_w3p_title', '_w3p_excerpt', '_w3p_og_type', '_w3p_noindex' ] as $meta_key ) {
        delete_post_meta_by_key( $meta_key );
    }
};

if ( ! is_multisite() ) {
    $w3p_delete_site_data();
    return;
}

$sites_per_page = 100;
$page           = 1;

do {
    $site_ids = get_sites(
        [
            'fields' => 'ids',
            'number' => $sites_per_page,
            'offset' => ( $page - 1 ) * $sites_per_page,
        ]
    );

    foreach ( $site_ids as $site_id ) {
        switch_to_blog( (int) $site_id );

        try {
            $w3p_delete_site_data();
        } finally {
            restore_current_blog();
        }
    }

    ++$page;
} while ( count( $site_ids ) === $sites_per_page );