<?php
/**
 * AI search: crawler controls in robots.txt, /llms.txt and a readiness check.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function w3p_ai_bots() {
    return [
        'GPTBot'            => 'OpenAI (ChatGPT training)',
        'OAI-SearchBot'     => 'OpenAI (ChatGPT search)',
        'ClaudeBot'         => 'Anthropic (Claude)',
        'PerplexityBot'     => 'Perplexity',
        'Google-Extended'   => 'Google (Gemini training, not Search)',
        'Applebot-Extended' => 'Apple (AI training, not Search)',
        'CCBot'             => 'Common Crawl',
    ];
}

/**
 * Append Disallow rules for blocked AI crawlers to the virtual robots.txt.
 *
 * @param string $output    robots.txt content.
 * @param bool   $is_public Whether the site is public.
 * @return string
 */
function w3p_robots_txt( $output, $is_public ) {
    $blocked = array_intersect( (array) get_option( 'w3p_block_ai_bots', [] ), array_keys( w3p_ai_bots() ) );

    if ( ! $is_public || ! $blocked ) {
        return $output;
    }

    foreach ( $blocked as $bot ) {
        $output .= "\nUser-agent: {$bot}\nDisallow: /\n";
    }

    return $output;
}
add_filter( 'robots_txt', 'w3p_robots_txt', 20, 2 );

/**
 * Serve /llms.txt (https://llmstxt.org/) when enabled.
 */
function w3p_serve_llms_txt() {
    if ( (int) get_option( 'w3p_llms_txt' ) !== 1 ) {
        return;
    }

    $request = wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '', PHP_URL_PATH );

    if ( $request !== wp_parse_url( home_url( '/llms.txt' ), PHP_URL_PATH ) ) {
        return;
    }

    header( 'Content-Type: text/plain; charset=utf-8' );
    header( 'X-Robots-Tag: noindex' );

    echo w3p_build_llms_txt(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain-text response.
    exit;
}
add_action( 'init', 'w3p_serve_llms_txt', 1 );

function w3p_build_llms_txt() {
    $cached = get_transient( 'w3p_llms_txt' );

    if ( is_string( $cached ) ) {
        return $cached;
    }

    $line = static function ( $post ) {
        $description = trim( preg_replace( '/\s+/', ' ', html_entity_decode( w3p_get_excerpt( $post->ID ), ENT_QUOTES ) ) );

        return '- [' . wp_strip_all_tags( get_the_title( $post ) ) . '](' . get_permalink( $post ) . ')' . ( $description !== '' ? ': ' . $description : '' ) . "\n";
    };

    $text  = '# ' . wp_strip_all_tags( get_bloginfo( 'name' ) ) . "\n\n";
    $text .= get_bloginfo( 'description' ) !== '' ? '> ' . wp_strip_all_tags( get_bloginfo( 'description' ) ) . "\n\n" : '';

    $sections = [
        'Pages' => [
            'post_type'      => 'page',
            'posts_per_page' => 50,
            'orderby'        => 'menu_order title',
            'order'          => 'ASC',
        ],
        'Posts' => [
            'post_type'      => 'post',
            'posts_per_page' => 30,
        ],
    ];

    foreach ( $sections as $heading => $args ) {
        if ( w3p_is_post_type_hidden( $args['post_type'] ) ) {
            continue;
        }

        $posts = get_posts(
            $args + [
                'post_status'   => 'publish',
                'has_password'  => false,
                'no_found_rows' => true,
                // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Leaves noindexed content out; cached for a day.
                'meta_query'    => [
                    'relation' => 'OR',
                    [
                        'key'     => '_w3p_noindex',
                        'compare' => 'NOT EXISTS',
                    ],
                    [
                        'key'     => '_w3p_noindex',
                        'value'   => '1',
                        'compare' => '!=',
                    ],
                ],
            ]
        );

        if ( $posts ) {
            $text .= "## {$heading}\n\n" . implode( '', array_map( $line, $posts ) ) . "\n";
        }
    }

    if ( apply_filters( 'wp_sitemaps_enabled', (bool) get_option( 'blog_public' ) ) ) {
        $text .= "## Optional\n\n- [XML sitemap](" . home_url( '/wp-sitemap.xml' ) . ")\n";
    }

    set_transient( 'w3p_llms_txt', $text, DAY_IN_SECONDS );

    return $text;
}

function w3p_flush_llms_txt() {
    delete_transient( 'w3p_llms_txt' );
}
add_action( 'save_post', 'w3p_flush_llms_txt' );
add_action( 'update_option_blogname', 'w3p_flush_llms_txt' );
add_action( 'update_option_blogdescription', 'w3p_flush_llms_txt' );

/**
 * Heuristic checks for how easily search and AI answers can quote a post.
 *
 * @param WP_Post $post Post.
 * @return array<int, array{0: bool, 1: string}> [ passed, message ]
 */
function w3p_ai_readiness( $post ) {
    // The editor saves paragraphs as blank lines, not <p> tags, so add them before looking for the opening paragraph.
    $html        = wpautop( (string) $post->post_content );
    $description = (string) get_post_meta( $post->ID, '_w3p_excerpt', true );
    $first       = preg_match( '~<p[^>]*>(.*?)</p>~s', $html, $match ) ? wp_strip_all_tags( $match[1] ) : '';
    $words       = str_word_count( $first );
    $h2          = preg_match_all( '~<h2[\s>]~', $html );

    return [
        [ $words >= 15 && $words <= 60, __( 'The opening paragraph answers the topic directly in 15 to 60 words.', 'w3p-seo' ) ],
        [ $h2 >= 2, __( 'The content is split into sections with at least two H2 headings.', 'w3p-seo' ) ],
        [ (bool) preg_match( '~<(ul|ol|table)[\s>]~', $html ), __( 'The content has a list or table that is easy to quote.', 'w3p-seo' ) ],
        [ mb_strlen( $description ) >= 70 && mb_strlen( $description ) <= 160, __( 'The SEO meta description is between 70 and 160 characters.', 'w3p-seo' ) ],
    ];
}
