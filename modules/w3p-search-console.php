<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

function w3p_search_console_head() {
    $w3p_google_meta    = get_option( 'w3p_google_webmaster' );
    $w3p_bing_meta      = get_option( 'w3p_bing_webmaster' );
    $w3p_pinterest_meta = get_option( 'w3p_pinterest_webmaster' );

    $twitter_author_rel = get_option( 'w3p_twitter_author' );

    /**
     * Add search engine meta verification tags
     */
    if ( ! empty( $w3p_google_meta ) ) {
        echo '<meta name="google-site-verification" content="' . esc_attr( $w3p_google_meta ) . '">';
    }
    if ( ! empty( $w3p_bing_meta ) ) {
        echo '<meta name="msvalidate.01" content="' . esc_attr( $w3p_bing_meta ) . '">';
    }
    if ( ! empty( $w3p_pinterest_meta ) ) {
        echo '<meta name="p:domain_verify" content="' . esc_attr( $w3p_pinterest_meta ) . '">';
    }

    /**
     * Add custom social relationship
     */
    if ( ! empty( $twitter_author_rel ) ) {
        echo '<link rel="me" href="https://twitter.com/' . esc_attr( $twitter_author_rel ) . '">';
    }
}



function w3p_search_console_footer() {
    $out          = '';
    $json_options = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;

    $w3p_local = get_option( 'w3p_local' );

    if ( (int) $w3p_local === 1 ) {
        $w3p_local_locality    = get_option( 'w3p_local_locality' );
        $w3p_local_region      = get_option( 'w3p_local_region' );
        $w3p_local_address     = get_option( 'w3p_local_address' );
        $w3p_local_postal_code = get_option( 'w3p_local_postal_code' );
        $w3p_local_country     = get_option( 'w3p_local_country' );
        $w3p_local_country_code = get_option( 'w3p_local_country_code' );
        $w3p_telephone         = get_option( 'w3p_telephone' );

        $twitter_author_rel = get_option( 'w3p_twitter_author' );

        $name = get_bloginfo( 'name' );
        $url  = get_bloginfo( 'url' );

        // Create Organization schema
        $organization_schema = [
            '@context'    => 'https://schema.org',
            '@type'       => 'Organization',
            'image'       => [
                esc_url( get_option( 'w3p_local_image_1' ) ),
                esc_url( get_option( 'w3p_local_image_2' ) ),
            ],
            'name'        => esc_html( $name ),
            'url'         => esc_url( $url ),
            'description' => esc_html( get_bloginfo( 'description' ) ),
            'address'     => [
                '@type'           => 'PostalAddress',
                'streetAddress'   => esc_html( $w3p_local_address ),
                'addressLocality' => esc_html( $w3p_local_locality ),
                'addressRegion'   => esc_html( $w3p_local_region ),
                'postalCode'      => esc_html( $w3p_local_postal_code ),
                'addressCountry'  => $w3p_local_country_code ? strtoupper( $w3p_local_country_code ) : esc_html( $w3p_local_country ),
            ],
            'telephone'   => esc_html( $w3p_telephone ),
        ];

        // Create LocalBusiness schema
        $local_business_schema = [
            '@context'   => 'https://schema.org',
            '@type'      => 'LocalBusiness',
            'image'      => [
                esc_url( get_option( 'w3p_local_image_1' ) ),
                esc_url( get_option( 'w3p_local_image_2' ) ),
            ],
            'name'       => esc_html( $name ),
            'url'        => esc_url( $url ),
            'address'    => [
                '@type'           => 'PostalAddress',
                'streetAddress'   => esc_html( $w3p_local_address ),
                'addressLocality' => esc_html( $w3p_local_locality ),
                'addressRegion'   => esc_html( $w3p_local_region ),
                'postalCode'      => esc_html( $w3p_local_postal_code ),
                'addressCountry'  => $w3p_local_country_code ? strtoupper( $w3p_local_country_code ) : esc_html( $w3p_local_country ),
            ],
            'telephone'  => esc_html( $w3p_telephone ),
            'priceRange' => '$$',
            'sameAs'     => [
                esc_url( $twitter_author_rel ),
            ],
        ];

        // Add Country schema if code is set
        if ( $w3p_local_country_code ) {
            $country_schema = [
                '@context' => 'https://schema.org',
                '@type'    => 'Country',
                'name'     => esc_html( $w3p_local_country ),
                'identifier' => strtoupper( $w3p_local_country_code ),
            ];
            $out .= '<script type="application/ld+json">' . wp_json_encode( $country_schema, $json_options ) . '</script>';
        }

        // Output the JSON-LD Organization and LocalBusiness
        $out .= '<script type="application/ld+json">' . wp_json_encode( $organization_schema, $json_options ) . '</script>';
        $out .= '<script type="application/ld+json">' . wp_json_encode( $local_business_schema, $json_options ) . '</script>';
    }

    echo wp_kses( $out, [ 'script' => [ 'type' => true ] ] );
}



// Add Open Graph language attributes
function w3p_opengraph_doctype( $output ) {
    return $output . ' prefix="og: https://ogp.me/ns# fb: https://ogp.me/ns/fb#"';
}

if ( (int) get_option( 'w3p_og' ) === 1 ) {
    add_filter( 'language_attributes', 'w3p_opengraph_doctype' );
}



/**
 * Remove HTML comments
 *
 * @param string $content
 * @return string
 */
function w3p_remove_html_comments( $content = '' ) {
    return preg_replace( '/<!--(.|\s)*?-->/', '', $content );
}



/**
 * Add Open Graph meta info
 *
 * @return void
 */
function w3p_head_og() {
    // Archives, search and a latest-posts home page describe the listing, never its newest post
    $post = w3p_get_queried_post();

    $out = '';

    if ( $post ) {
        $w3p_excerpt = w3p_get_excerpt( $post->ID );
        $w3p_excerpt = w3p_strip_all_shortcodes( $w3p_excerpt );
        $w3p_excerpt = wp_strip_all_tags( $w3p_excerpt );

        if ( empty( $w3p_excerpt ) && ! post_password_required( $post ) ) {
            $w3p_excerpt = w3p_remove_html_comments( get_the_content( '', '', $post ) );
            $w3p_excerpt = w3p_strip_all_shortcodes( $w3p_excerpt );
            $w3p_excerpt = wp_strip_all_tags( $w3p_excerpt );
            $w3p_excerpt = mb_substr( $w3p_excerpt, 0, 300 );
        }

        $og_type   = w3p_get_og_type( $post->ID );
        $title     = get_the_title( $post );
        $permalink = get_permalink( $post );
    } else {
        $listing     = w3p_get_listing_meta();
        $w3p_excerpt = $listing['description'];
        $og_type     = 'website';
        $title       = $listing['title'];
        $permalink   = w3p_get_canonical_url();
    }

    $out .= '<meta property="og:type" content="' . esc_attr( $og_type ) . '">';

    $title      = esc_html( wp_strip_all_tags( $title ) );
    $permalink  = esc_url( $permalink );
    $home_url   = esc_url( home_url() );
    $parsed_url = wp_parse_url( $home_url );
    $domain_url = esc_attr( str_replace( 'www.', '', $parsed_url['host'] ) );

    // Open Graph
    $out .= '<meta property="og:locale" content="' . esc_attr( get_locale() ) . '">
    <meta property="og:url" content="' . $permalink . '">
    <meta property="og:site_name" content="' . esc_html( get_bloginfo( 'name' ) ) . '">
    <meta property="og:title" content="' . $title . '">
    <meta property="og:description" content="' . esc_attr( $w3p_excerpt ) . '">';

    // Add logo if available
    $w3p_kg_logo = get_option( 'w3p_kg_logo' );
    if ( $w3p_kg_logo ) {
        $out .= '<meta property="og:logo" content="' . esc_url( $w3p_kg_logo ) . '">';
    }

    if ( $post ) {
        $out .= '<meta property="article:published_time" content="' . esc_attr( get_the_date( 'c', $post ) ) . '">
        <meta property="article:modified_time" content="' . esc_attr( get_the_modified_date( 'c', $post ) ) . '">';
    }

    // Only output author on singular content to avoid empty /author/ on homepage or archives
    if ( $post && is_singular() && ! is_front_page() ) {
        $out .= '<meta property="article:author" content="' . esc_url( get_author_posts_url( (int) $post->post_author ) ) . '">';
    }

    $out .= '<meta name="pinterest-rich-pin" content="true">

    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:domain" content="' . $domain_url . '">
    <meta property="twitter:url" content="' . $permalink . '">

    <meta property="twitter:site" content="@' . esc_attr( get_option( 'w3p_twitter_author' ) ) . '">
    <meta property="twitter:creator" content="@' . esc_attr( get_option( 'w3p_twitter_author' ) ) . '">
    <meta property="twitter:title" content="' . $title . '">
    <meta property="twitter:description" content="' . esc_attr( $w3p_excerpt ) . '">';

    // Facebook
    if ( ! $post || ! has_post_thumbnail( $post->ID ) ) {
        $fb_default_image = get_option( 'w3p_fb_default_image' );
        if ( ! empty( $fb_default_image ) ) {
            $out .= '<meta property="og:image" content="' . esc_url( $fb_default_image ) . '">';
        }
    } else {
        // Get thumbnail ID once and reuse it
        $thumbnail_id = get_post_thumbnail_id( $post->ID );
        if ( $thumbnail_id ) {
            $thumbnail_src = wp_get_attachment_image_src( $thumbnail_id, 'full' );
            if ( $thumbnail_src ) {
                // Get alt text using the same thumbnail ID (avoid duplicate query)
                $thumbnail_alt = esc_attr( get_post_meta( $thumbnail_id, '_wp_attachment_image_alt', true ) );
                $out .= '<meta property="og:image" content="' . esc_url( $thumbnail_src[0] ) . '">
                <meta property="og:image:width" content="' . esc_attr( $thumbnail_src[1] ) . '">
                <meta property="og:image:height" content="' . esc_attr( $thumbnail_src[2] ) . '">
                <meta property="og:image:alt" content="' . $thumbnail_alt . '">
                <meta property="twitter:image" content="' . esc_url( $thumbnail_src[0] ) . '">';
            }
        }
    }

    // Define allowed tags and attributes
    $allowed_tags         = wp_kses_allowed_html( 'post' );
    $allowed_tags['meta'] = [
        'property' => true,
        'content'  => true,
        'name'     => true,
    ];

    // Output sanitized HTML
    echo wp_kses( $out, $allowed_tags );
}




add_action( 'wp_footer', 'w3p_search_console_footer' );
