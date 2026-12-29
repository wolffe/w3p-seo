<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Auto Add Image Attributes From Image Filename
 *
 */
function w3p_auto_image_attributes( $post_id ) {
    $attachment = get_post( $post_id );

    $attachment_title = ucwords( strtr( $attachment->post_title, '-_', '  ' ) );

    wp_update_post(
        [
            'ID'           => $post_id,
            'post_title'   => $attachment_title,
            'post_excerpt' => $attachment_title,
            'post_content' => $attachment_title,
        ]
    );

    update_post_meta( $post_id, '_wp_attachment_image_alt', $attachment_title ); // Image ALT text
}

if ( (int) get_option( 'w3p_image_alt' ) === 1 ) {
    add_action( 'add_attachment', 'w3p_auto_image_attributes' );
}



/**
 * Convert filename to lowercase
 *
 */
function w3p_convert_filename_to_lowercase( $file ) {
    $image_extensions = [
        'image/jpeg',
        'image/gif',
        'image/png',
        'image/bmp',
        'image/tiff',
        'image/webp',
        'ico',
    ];

    // Return if file is not an image file
    if ( ! in_array( $file['type'], $image_extensions ) ) {
        return $file;
    }

    $image_extension = pathinfo( $file['name'] );
    $image_name      = strtolower( $image_extension['filename'] );
    $file['name']    = $image_name . '.' . $image_extension['extension'];

    return $file;
}

add_filter( 'wp_handle_upload_prefilter', 'w3p_convert_filename_to_lowercase', 20 );



// Sitemaps. WordPress' own sitemap is left alone until the setting is saved.
if ( (string) get_option( 'w3p_enable_sitemap', 'unset' ) === '0' ) {
    add_filter( 'wp_sitemaps_enabled', '__return_false' );
} elseif ( (int) get_option( 'w3p_enable_sitemap' ) === 1 ) {
    add_filter( 'wp_sitemaps_post_types', 'w3p_remove_post_type_from_wp_sitemap' );
    add_filter( 'wp_sitemaps_taxonomies', 'w3p_remove_tax_from_sitemap' );

    if ( (int) get_option( 'w3p_enable_sitemap_users' ) === 0 ) {
        add_filter( 'wp_sitemaps_add_provider', 'w3p_remove_users_from_sitemap', 10, 2 );
    }

    add_filter(
        'wp_sitemaps_posts_entry',
        function ( $entry, $post ) {
            if ( ! empty( $post->post_modified_gmt ) ) {
                $entry['lastmod'] = mysql2date( 'Y-m-d\TH:i:s+00:00', $post->post_modified_gmt, false );
            }
            return $entry;
        },
        10,
        2
    );

    add_filter(
        'wp_sitemaps_max_urls',
        function ( $limit ) {
            $sitemap_links = (int) get_option( 'w3p_sitemap_links' );
            return $sitemap_links ? $sitemap_links : $limit;
        },
        10,
        1
    );

    // Exclude posts/pages with noindex meta from sitemap
    add_filter( 'wp_sitemaps_posts_query_args', 'w3p_exclude_noindex_from_sitemap', 10, 2 );
}

/**
 * Whether a post type is switched off in the sitemap settings, which also sets it to noindex.
 *
 * @param string $post_type Post type name.
 * @return bool
 */
function w3p_is_post_type_hidden( $post_type ) {
    return (int) get_option( 'w3p_enable_sitemap' ) === 1 && (int) get_option( 'w3p_enable_sitemap_' . strtolower( $post_type ), 1 ) === 0;
}

function w3p_remove_post_type_from_wp_sitemap( $post_types ) {
    if ( empty( $post_types ) ) {
        return $post_types;
    }

    static $cached_options = [];

    $filtered_post_types = [];
    foreach ( $post_types as $type ) {
        $option_name = 'w3p_enable_sitemap_' . strtolower( $type->name );
        if ( ! isset( $cached_options[ $option_name ] ) ) {
            $cached_options[ $option_name ] = (int) get_option( $option_name, 1 );
        }
        if ( $cached_options[ $option_name ] !== 0 ) {
            $filtered_post_types[ $type->name ] = $type;
        }
    }

    return $filtered_post_types;
}

function w3p_remove_tax_from_sitemap( $taxonomies ) {
    if ( empty( $taxonomies ) ) {
        return $taxonomies;
    }

    static $cached_options = [];

    $filtered_taxonomies = [];
    foreach ( $taxonomies as $taxonomy ) {
        $option_name = 'w3p_enable_sitemap_' . $taxonomy->name;
        if ( ! isset( $cached_options[ $option_name ] ) ) {
            $cached_options[ $option_name ] = (int) get_option( $option_name, 1 );
        }
        if ( $cached_options[ $option_name ] !== 0 ) {
            $filtered_taxonomies[ $taxonomy->name ] = $taxonomy;
        }
    }

    return $filtered_taxonomies;
}

function w3p_remove_users_from_sitemap( $provider, $name ) {
    return ( $name === 'users' ) ? false : $provider;
}

function w3p_exclude_noindex_from_sitemap( $args, $post_type ) {
    if ( ! isset( $args['meta_query'] ) ) {
        // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Required to exclude noindex content from the sitemap query.
        $args['meta_query'] = [];
    }

    $args['meta_query'][] = [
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
    ];

    if ( $post_type === 'page' ) {
        $exclude_ids = [];

        static $has_edd  = null;
        static $has_wc   = null;
        static $has_mepr = null;

        if ( $has_edd === null ) {
            $has_edd = function_exists( 'edd_get_option' );
        }
        if ( $has_wc === null ) {
            $has_wc = function_exists( 'wc_get_page_id' );
        }
        if ( $has_mepr === null ) {
            $has_mepr = function_exists( 'mepr_get_option' );
        }

        // Easy Digital Downloads
        if ( $has_edd ) {
            $edd_noindex_pages = [
                edd_get_option( 'purchase_page', 0 ),
                edd_get_option( 'success_page', 0 ),
                edd_get_option( 'failure_page', 0 ),
                edd_get_option( 'purchase_history_page', 0 ),
            ];

            foreach ( $edd_noindex_pages as $page_id ) {
                if ( $page_id ) {
                    $exclude_ids[] = $page_id;
                }
            }
        }

        // WooCommerce
        if ( $has_wc ) {
            $wc_noindex_pages = [
                wc_get_page_id( 'checkout' ),
                wc_get_page_id( 'cart' ),
                wc_get_page_id( 'myaccount' ),
            ];

            foreach ( $wc_noindex_pages as $page_id ) {
                if ( $page_id ) {
                    $exclude_ids[] = $page_id;
                }
            }
        }

        // MemberPress
        if ( $has_mepr ) {
            $mepr_noindex_pages = [
                mepr_get_option( 'account_page_id' ),
                mepr_get_option( 'login_page_id' ),
                mepr_get_option( 'thankyou_page_id' ),
            ];

            foreach ( $mepr_noindex_pages as $page_id ) {
                if ( $page_id ) {
                    $exclude_ids[] = $page_id;
                }
            }
        }

        if ( ! empty( $exclude_ids ) ) {
            $args['post__not_in'] = isset( $args['post__not_in'] ) ? array_merge( $args['post__not_in'], $exclude_ids ) : $exclude_ids;
        }
    }

    return $args;
}



function w3p_theme_slug_setup() {
    add_theme_support( 'title-tag' );
}
add_action( 'after_setup_theme', 'w3p_theme_slug_setup' );

/**
 * The post the current page is about, or null on archives, search and a latest-posts home page,
 * where the global $post is only the first (newest) post of the loop.
 *
 * @return WP_Post|null
 */
function w3p_get_queried_post() {
    $object = get_queried_object();

    return $object instanceof WP_Post ? $object : null;
}

/**
 * Title and description of a listing page (archive, search or latest-posts home page).
 *
 * @return array{title: string, description: string}
 */
function w3p_get_listing_meta() {
    $description = '';

    if ( is_front_page() ) {
        $title = get_bloginfo( 'name' );
    } elseif ( is_category() || is_tag() || is_tax() ) {
        $title       = single_term_title( '', false );
        $description = term_description();
    } elseif ( is_author() ) {
        $title       = get_the_author_meta( 'display_name', get_queried_object_id() );
        $description = get_the_author_meta( 'description', get_queried_object_id() );
    } elseif ( is_search() ) {
        /* translators: %s: search query */
        $title = sprintf( __( 'Search results for "%s"', 'w3p-seo' ), get_search_query( false ) );
    } else {
        $title = get_the_archive_title();
    }

    $description = wp_strip_all_tags( (string) $description );

    return [
        'title'       => wp_strip_all_tags( (string) $title ),
        'description' => $description !== '' ? $description : get_bloginfo( 'description' ),
    ];
}

function w3p_document_title( $title ) {
    $post = w3p_get_queried_post();

    if ( ! $post ) {
        return $title;
    }

    $custom_title = get_post_meta( $post->ID, '_w3p_title', true );
    if ( (string) $custom_title !== '' ) {
        $title = $custom_title;
    }

    return $title;
}



function w3p_get_og_types() {
    return [
        'website'     => 'Website',
        'article'     => 'Article',
        'product'     => 'Product',
        'book'        => 'Book',
        'profile'     => 'Profile',
        'video.other' => 'Video',
    ];
}

/**
 * Open Graph type for a post: its own choice, else article for posts and website for everything else.
 * The front page is always website unless the static front page has its own choice.
 *
 * @param int $post_id Post ID.
 * @return string
 */
function w3p_get_og_type( $post_id ) {
    $types   = w3p_get_og_types();
    $og_type = get_post_meta( $post_id, '_w3p_og_type', true );

    if ( is_front_page() ) {
        $front_id = (int) get_option( 'page_on_front' );
        if ( $front_id && (int) $post_id === $front_id && isset( $types[ $og_type ] ) ) {
            return $og_type;
        }

        return 'website';
    }

    if ( isset( $types[ $og_type ] ) ) {
        return $og_type;
    }

    return get_post_type( $post_id ) === 'post' ? 'article' : 'website';
}

/**
 * Remove every shortcode-like tag. strip_shortcodes() only removes registered tags, so tags left behind by
 * deactivated plugins would otherwise leak into descriptions.
 *
 * @param string $text Text.
 * @return string
 */
function w3p_strip_all_shortcodes( $text ) {
    return preg_replace( '/\[\/?[a-zA-Z][\w-]*(?:\s[^\]]*)?\/?\]/', '', strip_shortcodes( (string) $text ) );
}

function w3p_get_excerpt( $post_id ) {
    $custom_excerpt = get_post_meta( $post_id, '_w3p_excerpt', true );
    if ( (string) $custom_excerpt !== '' ) {
        return esc_attr( $custom_excerpt );
    }

    $post = get_post( $post_id );
    if ( ! $post ) {
        return '';
    }

    // Password-protected posts: like WordPress itself, show neither the excerpt nor the content until the
    // password is entered. A custom SEO description (above) is written to be public, so it is still used.
    if ( post_password_required( $post ) ) {
        return '';
    }

    if ( ! empty( $post->post_excerpt ) ) {
        return esc_attr( wp_strip_all_tags( w3p_strip_all_shortcodes( $post->post_excerpt ) ) );
    }

    $content = w3p_strip_all_shortcodes( $post->post_content );
    $content = sanitize_text_field( $content );
    $content = str_replace( [ '&nbsp;', "\xC2\xA0" ], ' ', $content );

    if ( mb_strlen( $content ) > 155 ) {
        $excerpt = mb_substr( $content, 0, 155 ) . '...';
    } else {
        $excerpt = $content;
    }

    return esc_attr( $excerpt );
}



if ( (int) get_option( 'w3p_enable_title_description' ) === 1 ) {
    add_filter( 'pre_get_document_title', 'w3p_document_title', 10 );
}



function w3p_wp_head() {
    remove_action( 'wp_head', 'rel_canonical' );

    w3p_add_canonical_link();

    if ( (int) get_option( 'w3p_enable_title_description' ) === 1 ) {
        $post    = w3p_get_queried_post();
        $excerpt = $post ? w3p_get_excerpt( $post->ID ) : '';

        // Archives, search, and a blog page without a description of its own
        if ( $excerpt === '' && ! is_singular() ) {
            $excerpt = w3p_get_listing_meta()['description'];
        }

        echo '<meta name="description" content="' . esc_html( $excerpt ) . '">';
    }

    if ( (int) get_option( 'w3p_og' ) === 1 ) {
        w3p_head_og();
    }

    w3p_add_kg_schema();

    w3p_search_console_head();
}
add_action( 'wp_head', 'w3p_wp_head', 1 );



/**
 * Add canonical link to head section
 *
 * @return void
 */
function w3p_add_canonical_link() {
    $canonical_url = w3p_get_canonical_url();

    if ( $canonical_url !== '' ) {
        echo '<link rel="canonical" href="' . esc_url( $canonical_url ) . '">' . "\n";
    }
}

/**
 * Canonical URL of the current page, or an empty string when there is none.
 *
 * @return string
 */
function w3p_get_canonical_url() {
    $canonical_url = '';
    $request_uri   = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';

    if ( is_singular() ) {
        // Posts, pages and a static front page, with the page number of multi-page posts
        return (string) wp_get_canonical_url();
    }

    if ( is_front_page() ) {
        $canonical_url = home_url( '/' );
    } elseif ( is_category() || is_tag() || is_tax() ) {
        $term = get_queried_object();
        if ( $term && ! is_wp_error( $term ) ) {
            $canonical_url = get_term_link( $term );

            if ( is_wp_error( $canonical_url ) ) {
                $current_url   = home_url( $request_uri );
                $canonical_url = strtok( $current_url, '?' );
            }
        }
    } elseif ( is_author() ) {
        $author_id = get_queried_object_id();
        if ( $author_id ) {
            $canonical_url = get_author_posts_url( $author_id );
        }
    } elseif ( is_date() ) {
        $year = get_query_var( 'year' );
        if ( is_year() ) {
            $canonical_url = get_year_link( $year );
        } elseif ( is_month() ) {
            $monthnum      = get_query_var( 'monthnum' );
            $canonical_url = get_month_link( $year, $monthnum );
        } elseif ( is_day() ) {
            $monthnum      = get_query_var( 'monthnum' );
            $day           = get_query_var( 'day' );
            $canonical_url = get_day_link( $year, $monthnum, $day );
        }
    } elseif ( is_home() && ! is_front_page() ) {
        $page_for_posts = get_option( 'page_for_posts' );
        if ( $page_for_posts ) {
            $canonical_url = get_permalink( $page_for_posts );
        }
    } elseif ( is_search() ) {
        $canonical_url = get_search_link();
    }

    if ( empty( $canonical_url ) || is_wp_error( $canonical_url ) ) {
        return '';
    }

    // Page 2 and later of a listing
    $paged = (int) get_query_var( 'paged' );
    if ( $paged > 1 ) {
        global $wp_rewrite;

        $canonical_url = $wp_rewrite->using_permalinks() && ! str_contains( $canonical_url, '?' )
            ? user_trailingslashit( trailingslashit( $canonical_url ) . $wp_rewrite->pagination_base . '/' . $paged, 'paged' )
            : add_query_arg( 'paged', $paged, $canonical_url );
    }

    return (string) $canonical_url;
}



/**
 * Knowledge Panel & Schema.org
 *
 * @todo https://issemantic.net/schema-markup-validator
 * @todo https://validator.schema.org/
 */
function w3p_add_kg_schema() {
    $post = w3p_get_queried_post();

    add_filter( 'excerpt_more', '__return_empty_string' );

    $w3p_kg_type = get_option( 'w3p_kg_type' );
    $w3p_kg_name = get_option( 'w3p_kg_name' );
    $w3p_kg_logo = get_option( 'w3p_kg_logo' );

    if ( ! $w3p_kg_type || ! $w3p_kg_name || ! $w3p_kg_logo ) {
        return;
    }

    $home_url            = trailingslashit( get_home_url() );
    $website_name        = get_bloginfo( 'name' );
    $website_language    = get_bloginfo( 'language' );
    $website_description = get_bloginfo( 'description' );

    $w3p_kg_logo_width  = 0;
    $w3p_kg_logo_height = 0;
    if ( $w3p_kg_logo ) {
        $transient_key     = 'w3p_kg_logo_dimensions_' . md5( $w3p_kg_logo );
        $cached_dimensions = get_transient( $transient_key );

        if ( false !== $cached_dimensions ) {
            $w3p_kg_logo_width  = (int) $cached_dimensions['width'];
            $w3p_kg_logo_height = (int) $cached_dimensions['height'];
        } else {
            $attachment_id_transient_key = 'w3p_kg_logo_attachment_id_' . md5( $w3p_kg_logo );
            $attachment_id               = get_transient( $attachment_id_transient_key );

            if ( false === $attachment_id ) {
                $attachment_id = attachment_url_to_postid( $w3p_kg_logo );
                set_transient( $attachment_id_transient_key, $attachment_id, WEEK_IN_SECONDS );
            }

            if ( $attachment_id ) {
                $metadata = wp_get_attachment_metadata( $attachment_id );
                if ( $metadata && isset( $metadata['width'] ) && isset( $metadata['height'] ) ) {
                    $w3p_kg_logo_width  = (int) $metadata['width'];
                    $w3p_kg_logo_height = (int) $metadata['height'];
                }
            }

            set_transient(
                $transient_key,
                [
                    'width'  => $w3p_kg_logo_width,
                    'height' => $w3p_kg_logo_height,
                ],
                WEEK_IN_SECONDS
            );
        }
    }

    // Get sameAs URLs
    $w3p_kg_same_as = [];
    if ( get_option( 'w3p_kg_same_as' ) !== '' ) {
        $w3p_kg_same_as = array_map( 'trim', explode( PHP_EOL, get_option( 'w3p_kg_same_as' ) ) );
        $w3p_kg_same_as = array_unique( array_filter( $w3p_kg_same_as ) );
    }

    $schema = [
        '@context' => 'https://schema.org',
        '@graph'   => [],
    ];

    $publisher_id = $home_url . ( $w3p_kg_type === 'person' ? '#/schema/person/befdcbacc39f99e9674d54b0979b20b6' : '#organization' );
    $logo         = [
        '@type'      => 'ImageObject',
        '@id'        => $home_url . '#logo',
        'inLanguage' => $website_language,
        'url'        => $w3p_kg_logo,
        'contentUrl' => $w3p_kg_logo,
        'width'      => $w3p_kg_logo_width,
        'height'     => $w3p_kg_logo_height,
        'caption'    => $w3p_kg_name,
    ];

    // Organization Schema
    if ( $w3p_kg_type === 'organization' ) {
        $organization       = [
            '@type'  => 'Organization',
            '@id'    => $publisher_id,
            'name'   => $w3p_kg_name,
            'url'    => $home_url,
            'sameAs' => $w3p_kg_same_as,
            'logo'   => $logo,
            'image'  => [
                '@id' => $home_url . '#logo',
            ],
        ];
        $schema['@graph'][] = $organization;
    }

    // Person Schema
    if ( $w3p_kg_type === 'person' ) {
        $person             = [
            '@type' => [ 'Person', 'Organization' ],
            '@id'   => $publisher_id,
            'name'  => $w3p_kg_name,
            'logo'  => $logo,
        ];
        $schema['@graph'][] = $person;
    }

    // Website Schema
    $website            = [
        '@type'           => 'WebSite',
        '@id'             => $home_url . '#website',
        'url'             => $home_url,
        'name'            => $website_name,
        'description'     => $website_description,
        'publisher'       => [
            '@id' => $publisher_id,
        ],
        'inLanguage'      => $website_language,
    ];
    if ( (int) get_option( 'w3p_disable_search_action' ) !== 1 ) {
        // ClassicPress searches with ?s=
        $website['potentialAction'] = [
            [
                '@type'       => 'SearchAction',
                'target'      => [
                    '@type'       => 'EntryPoint',
                    'urlTemplate' => $home_url . '?s={search_term_string}',
                ],
                'query-input' => 'required name=search_term_string',
            ],
        ];
    }
    $schema['@graph'][] = $website;

    // Image Schema if a featured image exists
    if ( $post && has_post_thumbnail( $post->ID ) ) {
        $image_attributes = wp_get_attachment_image_src( get_post_thumbnail_id( $post->ID ), 'full' );
        if ( $image_attributes ) {
            $image_schema       = [
                '@type'      => 'ImageObject',
                '@id'        => $home_url . '#primaryimage',
                'inLanguage' => $website_language,
                'url'        => get_the_post_thumbnail_url( $post->ID ),
                'contentUrl' => get_the_post_thumbnail_url( $post->ID ),
                'width'      => $image_attributes[1],
                'height'     => $image_attributes[2],
            ];
            $schema['@graph'][] = $image_schema;
        }
    }

    // WebPage Schema for taxonomy archives
    if ( is_category() || is_tag() || is_tax() ) {
        $term = get_queried_object();
        if ( $term && ! is_wp_error( $term ) ) {
            $term_name          = $term->name;
            $term_url           = get_term_link( $term );
            $term_desc          = $term->description ? wp_strip_all_tags( $term->description ) : $website_description;
            $taxonomy_webpage   = [
                '@type'       => 'WebPage',
                '@id'         => $term_url . '#webpage',
                'url'         => $term_url,
                'name'        => $term_name,
                'isPartOf'    => [ '@id' => $home_url . '#website' ],
                'about'       => [ '@id' => $publisher_id ],
                'description' => $term_desc,
                'inLanguage'  => $website_language,
            ];
            $schema['@graph'][] = $taxonomy_webpage;
        }
    } elseif ( ! $post ) {
        // Author, date and search pages and a latest-posts home page: describe the listing, not its newest post
        $listing_url = w3p_get_canonical_url();
        if ( $listing_url !== '' ) {
            $listing            = w3p_get_listing_meta();
            $schema['@graph'][] = [
                '@type'       => 'WebPage',
                '@id'         => $listing_url . '#webpage',
                'url'         => $listing_url,
                'name'        => $listing['title'],
                'isPartOf'    => [ '@id' => $home_url . '#website' ],
                'about'       => [ '@id' => $publisher_id ],
                'description' => $listing['description'],
                'inLanguage'  => $website_language,
            ];
        }
    } else {
        $webpage            = [
            '@type'              => 'WebPage',
            '@id'                => get_permalink( $post->ID ) . '#webpage',
            'url'                => get_permalink( $post->ID ),
            'name'               => get_the_title( $post->ID ),
            'isPartOf'           => [ '@id' => $home_url . '#website' ],
            'about'              => [ '@id' => $publisher_id ],
            'datePublished'      => get_the_date( 'c', $post->ID ),
            'dateModified'       => get_the_modified_time( 'c', $post->ID ),
            'description'        => w3p_get_excerpt( $post->ID ),
            'inLanguage'         => $website_language,
            'potentialAction'    => [
                '@type'  => 'ReadAction',
                'target' => [
                    '@type'          => 'EntryPoint',
                    'urlTemplate'    => get_permalink( $post->ID ),
                    'actionPlatform' => [
                        'https://schema.org/DesktopWebPlatform',
                        'https://schema.org/IOSPlatform',
                        'https://schema.org/AndroidPlatform',
                    ],
                ],
            ],
        ];
        if ( ! empty( $image_attributes ) ) {
            $webpage['primaryImageOfPage'] = [ '@id' => $home_url . '#primaryimage' ];
        }
        $schema['@graph'][] = $webpage;
    }

    // JSON holds plain text, not HTML entities
    array_walk_recursive(
        $schema,
        static function ( &$value ) {
            $value = is_string( $value ) ? html_entity_decode( $value, ENT_QUOTES, 'UTF-8' ) : $value;
        }
    );

    // Output JSON-LD script
    echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . '</script>';
}




/**
 * Robots meta handling using WordPress 5.7+ native filter.
 *
 * This sets:
 * - noindex (for query-string pages when enabled, or per-post/post-type rules)
 * - nofollow (for per-post/post-type noindex case)
 * - Default preview/snippet directives when no other conditions are met
 */
function w3p_filter_wp_robots( $robots ) {
    if ( is_admin() ) {
        return $robots;
    }

    if ( (int) get_option( 'w3p_noindex_queries' ) === 1 && ! empty( $_SERVER['QUERY_STRING'] ) ) {
        $robots['noindex'] = true;

        return $robots;
    }

    // Posts, pages and a static blog page
    $post = w3p_get_queried_post();
    if ( $post ) {
        if ( (int) get_post_meta( $post->ID, '_w3p_noindex', true ) === 1 || w3p_is_post_type_hidden( $post->post_type ) ) {
            $robots['noindex']  = true;
            $robots['nofollow'] = true;

            return $robots;
        }
    }

    // WooCommerce noindex. This inspects query keys only and does not mutate state.
    if ( function_exists( 'WC' ) ) {
        $blocked_params = [
            'add-to-cart',
            'variation_id',
            'attribute_',
            'wc-ajax',
        ];

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Query keys determine robots metadata only; no request data is stored or acted on.
        $get_keys = array_keys( $_GET );

        if ( $get_keys !== [] ) {
            foreach ( $blocked_params as $param ) {
                foreach ( $get_keys as $key ) {
                    if ( stripos( $key, $param ) !== false ) {
                        $robots['noindex'] = true;

                        return $robots;
                    }
                }
            }
        }
    }

    if ( ! array_key_exists( 'max-image-preview', $robots ) ) {
        $robots['max-image-preview'] = 'large';
    }
    if ( ! array_key_exists( 'max-snippet', $robots ) ) {
        $robots['max-snippet'] = '-1';
    }
    if ( ! array_key_exists( 'max-video-preview', $robots ) ) {
        $robots['max-video-preview'] = '-1';
    }

    return $robots;
}
add_filter( 'wp_robots', 'w3p_filter_wp_robots', 99 );
