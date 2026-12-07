<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

function w3p_subpages( $atts ) {
    global $post;

    $default_parent_id = 0;
    if ( isset( $post ) && isset( $post->ID ) ) {
        $default_parent_id = $post->ID;
    }

    $attributes = shortcode_atts(
        [
            'orderby'   => 'menu_order',
            'parent-id' => $default_parent_id,
            'hide'      => '',
        ],
        $atts
    );

    // Parts to leave out, e.g. hide="date" or hide="date, excerpt".
    $hide = is_string( $attributes['hide'] ) ? array_filter( array_map( 'sanitize_key', explode( ',', strtolower( $attributes['hide'] ) ) ) ) : [];
    $hide = array_intersect( $hide, [ 'date', 'excerpt' ] );

    $parent_id = is_scalar( $attributes['parent-id'] ) ? absint( $attributes['parent-id'] ) : $default_parent_id;
    $orderby   = is_string( $attributes['orderby'] ) ? sanitize_key( $attributes['orderby'] ) : '';

    if ( ! in_array( $orderby, [ 'menu_order', 'modified' ], true ) ) {
        $orderby = 'menu_order';
    }

    $args = [
        'post_type'      => 'page',
        'posts_per_page' => -1,
        'post_parent'    => $parent_id,
        'post_status'    => 'publish',
        'orderby'        => $orderby,
        'no_found_rows'  => true,
    ];

    if ( $orderby === 'menu_order' ) {
        $args['order'] = 'ASC';
    } elseif ( $orderby === 'modified' ) {
        $args['order'] = 'DESC';
    }

    $parent = new WP_Query( $args );
    $out    = '';

    if ( $parent->have_posts() ) {
        while ( $parent->have_posts() ) {
            $parent->the_post();
            $post_id   = (int) $post->ID;
            $title     = get_the_title( $post_id );
            $permalink = get_permalink( $post_id );

            $out .= '<div id="post-' . $post_id . '" class="post-' . $post_id . ' post type-page status-publish format-standard hentry">
                <h2><a href="' . esc_url( $permalink ) . '" rel="bookmark" title="' . esc_attr( $title ) . '">' . esc_html( $title ) . '</a></h2>';

            if ( ! in_array( 'date', $hide, true ) ) {
                $out .= '<p class="has-small-font-size" style="line-height:1">
                    ' . esc_html( get_the_modified_date( get_option( 'date_format' ) ) ) . '
                </p>';
            }

            if ( ! in_array( 'excerpt', $hide, true ) ) {
                $out .= '<div class="entry">
                    <p>' . w3p_get_excerpt( $post_id ) . '</p>
                </div>';
            }

            $out .= '</div>';
        }
    }

    wp_reset_postdata();

    return $out;
}

add_shortcode( 'subpages', 'w3p_subpages' );
