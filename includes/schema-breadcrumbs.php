<?php
// Breadcrumbs: one trail, rendered as JSON-LD (head), content microdata (setting) and w3p_breadcrumbs() (theme).

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Build the breadcrumb trail for the current request.
 *
 * @return array[] List of [ name, url ] pairs starting with Home, or an empty array on the front page.
 */
function w3p_get_breadcrumb_trail() {
    if ( is_front_page() ) {
        return [];
    }

    $trail  = [ [ __( 'Home', 'w3p-seo' ), home_url( '/' ) ] ];
    $object = get_queried_object();

    if ( is_singular() ) {
        $post_type = get_post_type( $object );

        if ( $post_type === 'page' ) {
            foreach ( array_reverse( get_post_ancestors( $object ) ) as $ancestor_id ) {
                $trail[] = [ get_the_title( $ancestor_id ), get_permalink( $ancestor_id ) ];
            }
        } elseif ( $post_type === 'post' ) {
            $categories = get_the_category( $object->ID );

            if ( $categories ) {
                $trail = array_merge( $trail, w3p_get_term_crumbs( $categories[0] ) );
            }
        } else {
            $trail = array_merge( $trail, w3p_get_post_type_crumbs( $post_type ) );

            if ( $post_type === 'product' ) {
                $terms = get_the_terms( $object, 'product_cat' );

                if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
                    $trail = array_merge( $trail, w3p_get_term_crumbs( $terms[0] ) );
                }
            }
        }

        $trail[] = [ get_the_title( $object ), get_permalink( $object ) ];
    } elseif ( is_home() ) {
        $trail[] = [ get_the_title( $object ), get_permalink( $object ) ];
    } elseif ( $object instanceof WP_Term ) {
        $object_types = get_taxonomy( $object->taxonomy )->object_type ?? [];

        if ( count( $object_types ) === 1 ) {
            $trail = array_merge( $trail, w3p_get_post_type_crumbs( $object_types[0] ) );
        }

        $trail = array_merge( $trail, w3p_get_term_crumbs( $object ) );
    } elseif ( is_post_type_archive() ) {
        $post_type = get_query_var( 'post_type' );
        $trail     = array_merge( $trail, w3p_get_post_type_crumbs( is_array( $post_type ) ? reset( $post_type ) : $post_type ) );
    } elseif ( is_author() && $object instanceof WP_User ) {
        $trail[] = [ $object->display_name, get_author_posts_url( $object->ID ) ];
    } elseif ( is_date() ) {
        // Every post in a date archive falls inside its period, so the first post's date identifies it.
        $year    = get_the_date( 'Y' );
        $month   = get_the_date( 'm' );
        $trail[] = [ $year, get_year_link( $year ) ];

        if ( is_month() || is_day() ) {
            $trail[] = [ get_the_date( 'F' ), get_month_link( $year, $month ) ];
        }
        if ( is_day() ) {
            $trail[] = [ get_the_date( 'j' ), get_day_link( $year, $month, get_the_date( 'd' ) ) ];
        }
    } elseif ( is_search() ) {
        /* translators: %s: search query */
        $trail[] = [ sprintf( __( 'Search results for "%s"', 'w3p-seo' ), get_search_query( false ) ), get_search_link() ];
    } elseif ( is_404() ) {
        $trail[] = [ __( 'Page not found', 'w3p-seo' ), '' ];
    } else {
        return [];
    }

    $crumbs = [];

    foreach ( $trail as [ $name, $url ] ) {
        if ( is_wp_error( $url ) ) {
            continue;
        }

        $crumbs[] = [ trim( wp_strip_all_tags( html_entity_decode( (string) $name, ENT_QUOTES, 'UTF-8' ) ) ), (string) $url ];
    }

    return $crumbs;
}

/**
 * Crumbs for a term and its ancestors, top-level first.
 *
 * @param WP_Term $term The term.
 * @return array[]
 */
function w3p_get_term_crumbs( $term ) {
    $crumbs = [];

    foreach ( array_reverse( get_ancestors( $term->term_id, $term->taxonomy, 'taxonomy' ) ) as $ancestor_id ) {
        $ancestor = get_term( $ancestor_id, $term->taxonomy );

        if ( $ancestor instanceof WP_Term ) {
            $crumbs[] = [ $ancestor->name, get_term_link( $ancestor ) ];
        }
    }

    $crumbs[] = [ $term->name, get_term_link( $term ) ];

    return $crumbs;
}

/**
 * Archive crumb for a custom post type, if it has an archive.
 *
 * @param string $post_type Post type name.
 * @return array[]
 */
function w3p_get_post_type_crumbs( $post_type ) {
    // Posts have no post type archive; get_post_type_archive_link( 'post' ) returns the blog or home URL.
    $object = $post_type === 'post' ? null : get_post_type_object( (string) $post_type );
    $link   = $object ? get_post_type_archive_link( $object->name ) : false;

    return $link ? [ [ $object->labels->name, $link ] ] : [];
}



/**
 * Breadcrumb JSON-LD in the document head
 */
function w3p_schema_breadcrumbs() {
    if ( is_search() || is_404() ) {
        return;
    }

    $items = [];

    foreach ( w3p_get_breadcrumb_trail() as $i => [ $name, $url ] ) {
        $items[] = [
            '@type'    => 'ListItem',
            'position' => $i + 1,
            'name'     => $name,
            'item'     => esc_url_raw( $url ),
        ];
    }

    if ( count( $items ) < 2 ) {
        return;
    }

    $breadcrumbs = [
        '@context'        => 'https://schema.org',
        '@type'           => 'BreadcrumbList',
        'name'            => __( 'Breadcrumbs', 'w3p-seo' ),
        'itemListElement' => $items,
    ];

    echo '<script type="application/ld+json">' . wp_json_encode( $breadcrumbs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . '</script>';
}
add_action( 'wp_head', 'w3p_schema_breadcrumbs' );



/**
 * Visible breadcrumb navigation with microdata
 *
 * @return string Escaped HTML, or an empty string when there is no trail.
 */
function w3p_get_breadcrumbs_html() {
    $trail = w3p_get_breadcrumb_trail();
    $last  = count( $trail ) - 1;

    if ( $last < 1 ) {
        return '';
    }

    $html = '<nav aria-label="' . esc_attr__( 'Breadcrumbs', 'w3p-seo' ) . '"><ol class="w3p-breadcrumbs" itemscope itemtype="https://schema.org/BreadcrumbList">';

    foreach ( $trail as $i => [ $name, $url ] ) {
        $class = $i === 0 ? 'item-home' : ( $i === $last ? 'item-current' : 'item-parent' );

        $html .= '<li class="' . $class . '" itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">';

        if ( $i === $last || $url === '' ) {
            $html .= '<span itemprop="name"' . ( $i === $last ? ' aria-current="page"' : '' ) . '>' . esc_html( $name ) . '</span>';
        } else {
            $html .= '<a href="' . esc_url( $url ) . '" itemprop="item"><span itemprop="name">' . esc_html( $name ) . '</span></a>';
        }

        $html .= '<meta itemprop="position" content="' . ( $i + 1 ) . '"></li>';
    }

    return $html . '</ol></nav>';
}

/**
 * Theme template function: echo the breadcrumb navigation
 */
function w3p_breadcrumbs() {
    echo w3p_get_breadcrumbs_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in w3p_get_breadcrumbs_html().
}

/**
 * Prepend breadcrumbs to the main post or page content
 *
 * @param string $content Post content.
 * @return string
 */
function w3p_breadcrumbs_filter( $content ) {
    if ( ! is_singular() || ! in_the_loop() || ! is_main_query() ) {
        return $content;
    }

    $breadcrumbs = w3p_get_breadcrumbs_html();

    if ( $breadcrumbs === '' ) {
        return $content;
    }

    return $breadcrumbs . '<style>.w3p-breadcrumbs{display:flex;flex-wrap:wrap;margin:16px 0;padding:0;list-style:none;font-size:13px}.w3p-breadcrumbs li:not(:last-child)::after{content:"›"/"";padding:0 6px}.w3p-breadcrumbs .item-current{font-weight:500}</style>' . $content;
}

if ( (int) get_option( 'w3p_schema_breadcrumbs' ) === 1 ) {
    add_filter( 'the_content', 'w3p_breadcrumbs_filter' );
}
