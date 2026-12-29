<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// phpcs:disable WordPress.Security.NonceVerification.Missing -- Each helper is called only after its settings form's nonce has been verified.
function w3p_get_post_text( $key, $fallback = '' ) {
    if ( ! isset( $_POST[ $key ] ) || ! is_scalar( $_POST[ $key ] ) ) {
        return $fallback;
    }

    return sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
}

function w3p_get_post_textarea( $key, $fallback = '' ) {
    if ( ! isset( $_POST[ $key ] ) || ! is_scalar( $_POST[ $key ] ) ) {
        return $fallback;
    }

    return sanitize_textarea_field( wp_unslash( $_POST[ $key ] ) );
}

function w3p_get_post_url( $key, $fallback = '' ) {
    if ( ! isset( $_POST[ $key ] ) || ! is_scalar( $_POST[ $key ] ) ) {
        return $fallback;
    }

    return esc_url_raw( wp_unslash( $_POST[ $key ] ) );
}

function w3p_get_post_checkbox( $key ) {
    return '1' === w3p_get_post_text( $key ) ? 1 : 0;
}
// phpcs:enable WordPress.Security.NonceVerification.Missing

function w3p_settings() {
    ?>
    <div class="wrap wrap--w3p">
        <h2><?php esc_html_e( 'W3P SEO Settings', 'w3p-seo' ); ?></h2>

        <?php $tab = isset( $_GET['tab'] ) && is_string( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'settings'; ?>

        <h2 class="nav-tab-wrapper">
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=w3p&amp;tab=settings' ) ); ?>" class="nav-tab <?php echo $tab === 'settings' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Settings', 'w3p-seo' ); ?></a>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=w3p&amp;tab=console' ) ); ?>" class="nav-tab <?php echo $tab === 'console' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Search Engine Console', 'w3p-seo' ); ?></a>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=w3p&amp;tab=meta' ) ); ?>" class="nav-tab <?php echo $tab === 'meta' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Meta Report (Pages)', 'w3p-seo' ); ?></a>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=w3p&amp;tab=meta-posts' ) ); ?>" class="nav-tab <?php echo $tab === 'meta-posts' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Meta Report (Posts)', 'w3p-seo' ); ?></a>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=w3p&amp;tab=tools' ) ); ?>" class="nav-tab <?php echo $tab === 'tools' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Tools', 'w3p-seo' ); ?></a>
        </h2>

        <?php if ( $tab === 'settings' ) {
            if ( isset( $_POST['info_update1'] ) && current_user_can( 'manage_options' ) ) {
                if ( ! isset( $_POST['w3p_settings_nonce'] ) || ! check_admin_referer( 'save_w3p_settings_action', 'w3p_settings_nonce' ) ) {
                    wp_die( esc_html__( 'Nonce verification failed. Please try again.', 'w3p-seo' ) );
                }

                update_option( 'w3p_enable_title_description', w3p_get_post_checkbox( 'w3p_enable_title_description' ) );
                update_option( 'w3p_enable_sitemap', w3p_get_post_checkbox( 'w3p_enable_sitemap' ) );
                update_option( 'w3p_enable_yoast_migrator', w3p_get_post_checkbox( 'w3p_enable_yoast_migrator' ) );
                update_option( 'w3p_enable_rankmath_migrator', w3p_get_post_checkbox( 'w3p_enable_rankmath_migrator' ) );

                update_option( 'w3p_schema_breadcrumbs', w3p_get_post_checkbox( 'w3p_schema_breadcrumbs' ) );
                update_option( 'w3p_image_alt', w3p_get_post_checkbox( 'w3p_image_alt' ) );

                delete_option( 'w3p_image_license_url' );
                delete_option( 'w3p_image_acquire_license_url' );
                delete_option( 'w3p_module_mat' );
                delete_option( 'w3p_module_seo' );
                delete_option( 'w3p_sitemap_types' );
                delete_option( 'wot-verification' );
                delete_option( 'w3p_topic_clustering' );
                delete_option( 'w3p_enable_link_whisper' );
                delete_option( 'w3p_link_repeater' );

                echo '<div class="updated notice is-dismissible"><p>Settings updated!</p></div>';
            }
            ?>
            <div class="w3p-intro">
                <img src="<?php echo esc_url( W3P_URL ); ?>/assets/images/w3p-logo.svg" width="72" alt="">
                <b>W3P</b> SEO <span class="w3p-intro--version"><?php echo esc_attr( W3P_VERSION ); ?></span>
            </div>

            <div class="w3p-ui-panel">
                <h3>Thank you for using W3P SEO!</h3>
                <p>W3P SEO aims to provide the required SEO options for any web developer.</p>
                <p style="font-size:14px">
                    <b>Featured plugin:</b>&#32;
                    🚀 <a href="https://getbutterfly.com/wordpress-plugins/lighthouse/" target="_blank" rel="external noopener">WP Lighthouse</a>.&#32;
                    Have you tried our other <a href="https://getbutterfly.com/wordpress-plugins/">WordPress plugins</a> or <a href="https://directory.classicpress.net/developer/getbutterfly/">ClassicPress plugins</a>?
                </p>
            </div>

            <form method="post" action="">
                <?php wp_nonce_field( 'save_w3p_settings_action', 'w3p_settings_nonce' ); ?>

                <table class="form-table">
                    <tbody>
                        <tr>
                            <th scope="row"><label>Titles and Descriptions</label></th>
                            <td>
                                <p>
                                    <input name="w3p_enable_title_description" id="w3p_enable_title_description" type="checkbox" value="1" <?php checked( 1, (int) get_option( 'w3p_enable_title_description' ) ); ?>> <label for="w3p_enable_title_description">Enable custom SEO titles and descriptions</label>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label>Sitemap</label></th>
                            <td>
                                <p>
                                    <input name="w3p_enable_sitemap" id="w3p_enable_sitemap" type="checkbox" value="1" <?php checked( 1, (int) get_option( 'w3p_enable_sitemap', 1 ) ); ?>> <label for="w3p_enable_sitemap">Enable XML sitemap</label>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label>Schema</label></th>
                            <td>
                                <p>
                                    <input name="w3p_schema_breadcrumbs" id="w3p_schema_breadcrumbs" type="checkbox" value="1" <?php checked( 1, (int) get_option( 'w3p_schema_breadcrumbs' ) ); ?>>
                                    <label for="w3p_schema_breadcrumbs">Enable Schema breadcrumbs</label>
                                    <br><small>This option will add breadcrumbs before content for posts and pages.</small>
                                </p>
                                <p>
                                    <b>Note:</b> Use the <code>&lt;php if ( function_exists( 'w3p_breadcrumbs' ) ) { w3p_breadcrumbs(); } ?&gt;</code> template function to display microdata breadcrumbs. Note that they are displayed as an <code>ol/li</code> list, and are unstyled.
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label>Image SEO</label></th>
                            <td>
                                <p>
                                    <input name="w3p_image_alt" id="w3p_image_alt" type="checkbox" value="1" <?php checked( 1, (int) get_option( 'w3p_image_alt' ) ); ?>>
                                    <label for="w3p_image_alt">Auto add image attributes (<code>ALT</code>) from image filename</label>
                                    <br><small>Automatically add image caption, description and ALT text from image title for all new uploads.</small>
                                </p>
                            </td>
                        </tr>
                        <tr><td colspan="2"><hr></td></tr>

                        <tr>
                            <th scope="row"><label>Advanced Settings</label></th>
                            <td>
                                <p>
                                    <input name="w3p_enable_yoast_migrator" id="w3p_enable_yoast_migrator" type="checkbox" value="1" <?php checked( 1, (int) get_option( 'w3p_enable_yoast_migrator' ) ); ?>> <label for="w3p_enable_yoast_migrator">Enable Yoast migrator</label>
                                    <br><small>Show Yoast's title and description next to W3P's title and description</small>
                                </p>
                                <p>
                                    <input name="w3p_enable_rankmath_migrator" id="w3p_enable_rankmath_migrator" type="checkbox" value="1" <?php checked( 1, (int) get_option( 'w3p_enable_rankmath_migrator' ) ); ?>> <label for="w3p_enable_rankmath_migrator">Enable Rank Math migrator</label>
                                    <br><small>Show Rank Math's title and description next to W3P's title and description</small>
                                </p>
                            </td>
                        </tr>

                        <tr><td colspan="2"><hr></td></tr>

                        <tr>
                            <th scope="row"><label><?php esc_html_e( 'Shortcodes', 'w3p-seo' ); ?></label></th>
                            <td>
                                <p>
                                    <strong>List Subpages</strong>
                                    <br>Use the <code>[subpages]</code> shortcode to list the published subpages of a page, allowing you to use parent pages in a similar way to categories. Each subpage is shown as a <code>div</code> with its title (linked), last modified date and excerpt.
                                </p>
                                <ul>
                                    <li><code>parent-id="42"</code> &ndash; list the subpages of page 42 instead of the current page.</li>
                                    <li><code>orderby="menu_order"</code> (default, page order ascending) or <code>orderby="modified"</code> (last updated first).</li>
                                    <li><code>hide="date"</code>, <code>hide="excerpt"</code> or <code>hide="date, excerpt"</code> &ndash; leave out the date and/or the excerpt.</li>
                                </ul>
                                <p>Example: <code>[subpages parent-id="42" orderby="modified" hide="date"]</code></p>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <p>
                    <input type="submit" name="info_update1" class="button button-primary" value="<?php esc_html_e( 'Save Changes', 'w3p-seo' ); ?>">
                </p>
            </form>

            <hr>
            <p>&copy;<?php echo esc_attr( wp_date( 'Y' ) ); ?> <a href="https://getbutterfly.com/" rel="external"><strong>getButterfly</strong>.com</a> &middot; <small>Code wrangling since 2005</small></p>
            <?php
        } elseif ( $tab === 'console' ) {
            $sub_tab = isset( $_GET['tab2'] ) && is_string( $_GET['tab2'] ) ? sanitize_key( wp_unslash( $_GET['tab2'] ) ) : 'verification';
            ?>
            <h2>Search Engine Console Settings</h2>

            <h3 class="nav-tab-wrapper">
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=w3p&tab=console&tab2=verification' ) ); ?>" class="nav-tab <?php echo $sub_tab === 'verification' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Verification and Relationships', 'w3p-seo' ); ?></a>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=w3p&tab=console&tab2=local' ) ); ?>" class="nav-tab <?php echo $sub_tab === 'local' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Local', 'w3p-seo' ); ?></a>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=w3p&tab=console&tab2=kg' ) ); ?>" class="nav-tab <?php echo $sub_tab === 'kg' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Knowledge Panel', 'w3p-seo' ); ?></a>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=w3p&tab=console&tab2=opengraph' ) ); ?>" class="nav-tab <?php echo $sub_tab === 'opengraph' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Open Graph', 'w3p-seo' ); ?></a>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=w3p&tab=console&tab2=crawl' ) ); ?>" class="nav-tab <?php echo $sub_tab === 'crawl' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Crawl Optimization', 'w3p-seo' ); ?></a>

                <?php if ( (int) get_option( 'w3p_enable_sitemap' ) === 1 ) { ?>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=w3p&tab=console&tab2=sitemap-cpt' ) ); ?>" class="nav-tab <?php echo $sub_tab === 'sitemap-cpt' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'XML Sitemaps (Post Types)', 'w3p-seo' ); ?></a>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=w3p&tab=console&tab2=sitemap-tax' ) ); ?>" class="nav-tab <?php echo $sub_tab === 'sitemap-tax' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'XML Sitemaps (Taxonomies)', 'w3p-seo' ); ?></a>
                <?php } ?>
            </h3>

            <?php
            if ( $sub_tab === 'verification' ) {
                if ( isset( $_POST['info_update1'] ) && current_user_can( 'manage_options' ) ) {
                    if ( ! isset( $_POST['w3p_settings_nonce'] ) || ! check_admin_referer( 'save_w3p_settings_action', 'w3p_settings_nonce' ) ) {
                        wp_die( esc_html__( 'Nonce verification failed. Please try again.', 'w3p-seo' ) );
                    }

                    update_option( 'w3p_google_webmaster', w3p_get_post_text( 'w3p_google_webmaster' ) );
                    update_option( 'w3p_bing_webmaster', w3p_get_post_text( 'w3p_bing_webmaster' ) );
                    update_option( 'w3p_pinterest_webmaster', w3p_get_post_text( 'w3p_pinterest_webmaster' ) );

                    delete_option( 'w3p_yandex_webmaster' );
                    delete_option( 'w3p_baidu_webmaster' );

                    update_option( 'w3p_twitter_author', w3p_get_post_text( 'w3p_twitter_author' ) );

                    delete_option( 'w3p_wot_webmaster' );
                    delete_option( 'w3p_majestic_webmaster' );

                    echo '<div class="updated notice is-dismissible"><p>Settings updated!</p></div>';
                }
                ?>
                <form method="post" action="">
                    <?php wp_nonce_field( 'save_w3p_settings_action', 'w3p_settings_nonce' ); ?>

                    <h3><?php esc_html_e( 'Search Engine Verification And Link Relationships', 'w3p-seo' ); ?></h3>

                    <p><span class="dashicons dashicons-editor-help"></span> This section allows you to verify ownership of your site with Google Search Console, Bing Webmaster Tools, and Pinterest.</p>
                    <p>
                        <input name="w3p_google_webmaster" type="text" class="regular-text" value="<?php echo esc_attr( get_option( 'w3p_google_webmaster' ) ); ?>"> <label>Google Search Console</label>
                        <br><small>&lt;meta name="google-site-verification" content="Volxdfasfasd3i3e_wATasfdsSDb0uFqvNVhLk7ZVY"&gt;</small>
                    </p>
                    <p>
                        <input name="w3p_bing_webmaster" type="text" class="regular-text" value="<?php echo esc_attr( get_option( 'w3p_bing_webmaster' ) ); ?>"> <label>Bing Webmaster Tools</label>
                        <br><small>&lt;meta name="msvalidate.01" content="ASBKDW71D43Z67AB2D39636C89B88A"&gt;</small>
                    </p>
                    <p>
                        <input name="w3p_pinterest_webmaster" type="text" class="regular-text" value="<?php echo esc_attr( get_option( 'w3p_pinterest_webmaster' ) ); ?>"> <label>Pinterest Verification</label>
                        <br><small>&lt;meta name="p:domain_verify" content="3d392d258cd7fb8a5676ba12d06be0c6"&gt;</small>
                    </p>

                    <hr>
                    <p><span class="dashicons dashicons-editor-help"></span> This section allows you to specify link relationships with X (Twitter).</p>
                    <p>
                        @<input name="w3p_twitter_author" type="text" class="regular-text" value="<?php echo esc_attr( get_option( 'w3p_twitter_author' ) ); ?>"> <label>X (Twitter) Username</label>
                        <br><small>e.g. <span>getButterfly</span></small>
                    </p>

                    <p><input type="submit" name="info_update1" class="button button-primary" value="<?php esc_html_e( 'Save Changes', 'w3p-seo' ); ?>"></p>
                </form>
                <?php
            } elseif ( (string) $sub_tab === 'local' ) {
                wp_enqueue_media();

                if ( isset( $_POST['info_update1'] ) && current_user_can( 'manage_options' ) ) {
                    if ( ! isset( $_POST['w3p_settings_nonce'] ) || ! check_admin_referer( 'save_w3p_settings_action', 'w3p_settings_nonce' ) ) {
                        wp_die( esc_html__( 'Nonce verification failed. Please try again.', 'w3p-seo' ) );
                    }

                    update_option( 'w3p_local', w3p_get_post_checkbox( 'w3p_local' ) );

                    update_option( 'w3p_local_locality', w3p_get_post_text( 'w3p_local_locality' ) );
                    update_option( 'w3p_local_region', w3p_get_post_text( 'w3p_local_region' ) );
                    update_option( 'w3p_local_address', w3p_get_post_text( 'w3p_local_address' ) );
                    update_option( 'w3p_local_postal_code', w3p_get_post_text( 'w3p_local_postal_code' ) );
                    update_option( 'w3p_local_country', w3p_get_post_text( 'w3p_local_country' ) );
                    update_option( 'w3p_local_country_code', substr( strtoupper( w3p_get_post_text( 'w3p_local_country_code' ) ), 0, 2 ) );
                    update_option( 'w3p_telephone', w3p_get_post_text( 'w3p_telephone' ) );

                    update_option( 'w3p_local_image_1', w3p_get_post_url( 'w3p_local_image_1' ) );
                    update_option( 'w3p_local_image_2', w3p_get_post_url( 'w3p_local_image_2' ) );

                    echo '<div class="updated notice is-dismissible"><p>Settings updated!</p></div>';
                }
                ?>
                <form method="post" action="">
                    <?php wp_nonce_field( 'save_w3p_settings_action', 'w3p_settings_nonce' ); ?>

                    <h3>Local Business Details</h3>
                    <p><span class="dashicons dashicons-editor-help"></span> This section allows you to control your local listing, your Knowledge Panel and various site schemas, such as <code>Organization</code> and <code>LocalBusiness</code>.</p>
                    <p>Note that all fields below are mandatory for search engines to display your local listing.</p>

                    <table class="form-table">
                        <tbody>
                            <tr>
                                <th scope="row"><label>Local Info</label></th>
                                <td>
                                    <p>
                                        <input name="w3p_local" id="w3p_local" type="checkbox" value="1" <?php checked( 1, (int) get_option( 'w3p_local' ) ); ?>> <label for="w3p_local">Enable Local Info</label>
                                        <br><small>Only check this box if you have a physical address/business location.</small>
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label>Postal Address: Street Address</label></th>
                                <td>
                                    <p>
                                        <input name="w3p_local_address" type="text" class="regular-text" value="<?php echo esc_attr( get_option( 'w3p_local_address' ) ); ?>">
                                        <br><small>e.g. <span>1600 Amphitheatre Parkway</span></small>
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label>Postal Address: Locality</label></th>
                                <td>
                                    <p>
                                        <input name="w3p_local_locality" type="text" class="regular-text" value="<?php echo esc_attr( get_option( 'w3p_local_locality' ) ); ?>">
                                        <br><small>e.g. <span>Mountain View</span></small>
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label>Postal Address: Region</label></th>
                                <td>
                                    <p>
                                        <input name="w3p_local_region" type="text" class="regular-text" value="<?php echo esc_attr( get_option( 'w3p_local_region' ) ); ?>">
                                        <br><small>e.g. <span>CA</span></small>
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label>Postal Address: Postal Code</label></th>
                                <td>
                                    <p>
                                        <input name="w3p_local_postal_code" type="text" class="regular-text" value="<?php echo esc_attr( get_option( 'w3p_local_postal_code' ) ); ?>">
                                        <br><small>e.g. <span>94043</span></small>
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label>Postal Address: Country</label></th>
                                <td>
                                    <p>
                                        <input name="w3p_local_country" type="text" class="regular-text" value="<?php echo esc_attr( get_option( 'w3p_local_country' ) ); ?>">
                                        <br><small>e.g. <span>United States of America</span></small>
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label>Postal Address: Country Code</label></th>
                                <td>
                                    <p>
                                        <input name="w3p_local_country_code" type="text" class="regular-text" maxlength="2" value="<?php echo esc_attr( get_option( 'w3p_local_country_code' ) ); ?>">
                                        <br><small>ISO 3166-1 alpha-2 code, e.g. <span>IE</span> for Ireland, <span>GB</span> for United Kingdom, <span>US</span> for United States.</small>
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label>Telephone</label></th>
                                <td>
                                    <p>
                                        <input name="w3p_telephone" type="text" class="regular-text" value="<?php echo esc_attr( get_option( 'w3p_telephone' ) ); ?>">
                                        <br><small>e.g. <span>+1 650-253-0000</span></small>
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label>Image 1</label></th>
                                <td>
                                    <div>
                                        <?php
                                        if ( get_option( 'w3p_local_image_1' ) ) {
                                            $image_url = esc_url( get_option( 'w3p_local_image_1' ) );
                                            echo '<p><img src="' . esc_url( $image_url ) . '" style="max-width: 400px;" alt=""></p>';
                                        } else {
                                            echo '<p>No image selected.</p>';
                                        }

                                        ?>
                                        <input id="w3p-image-url-1" type="hidden" name="w3p_local_image_1" value="<?php echo esc_url( get_option( 'w3p_local_image_1' ) ); ?>">
                                        <input id="w3p-upload-image-btn-1" type="button" class="button button-secondary" value="Upload or Select Image">
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label>Image 2</label></th>
                                <td>
                                    <div>
                                        <?php
                                        if ( get_option( 'w3p_local_image_2' ) ) {
                                            $image_url = esc_url( get_option( 'w3p_local_image_2' ) );
                                            echo '<p><img src="' . esc_url( $image_url ) . '" style="max-width: 400px;" alt=""></p>';
                                        } else {
                                            echo '<p>No image selected.</p>';
                                        }

                                        ?>
                                        <input id="w3p-image-url-2" type="hidden" name="w3p_local_image_2" value="<?php echo esc_url( get_option( 'w3p_local_image_2' ) ); ?>">
                                        <input id="w3p-upload-image-btn-2" type="button" class="button button-secondary" value="Upload or Select Image">
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>

                    <p><input type="submit" name="info_update1" class="button button-primary" value="<?php esc_html_e( 'Save Changes', 'w3p-seo' ); ?>"></p>
                </form>

                <script>
                jQuery(document).ready(function () {
                    var mediaUploader;

                    jQuery('#w3p-upload-image-btn-1').click(function (e) {
                        e.preventDefault();

                        // If the uploader object has already been created, reopen the dialog
                        if (mediaUploader) {
                            mediaUploader.open();
                            return;
                        }
                        // Extend the wp.media object
                        mediaUploader = wp.media.frames.file_frame = wp.media({
                            title: 'Choose Image',
                            button: {
                                text: 'Choose Image'
                            },
                            multiple: false
                        });

                        // When a file is selected, grab the URL and set it as the text field's value
                        mediaUploader.on('select', function () {
                            var attachment = mediaUploader.state().get('selection').first().toJSON();
                            jQuery('#w3p-image-url-1').val(attachment.url);
                        });

                        // Open the uploader dialog
                        mediaUploader.open();
                    });

                    jQuery('#w3p-upload-image-btn-2').click(function (e) {
                        e.preventDefault();

                        // If the uploader object has already been created, reopen the dialog
                        if (mediaUploader) {
                            mediaUploader.open();
                            return;
                        }
                        // Extend the wp.media object
                        mediaUploader = wp.media.frames.file_frame = wp.media({
                            title: 'Choose Image',
                            button: {
                                text: 'Choose Image'
                            },
                            multiple: false
                        });

                        // When a file is selected, grab the URL and set it as the text field's value
                        mediaUploader.on('select', function () {
                            var attachment = mediaUploader.state().get('selection').first().toJSON();
                            jQuery('#w3p-image-url-2').val(attachment.url);
                        });

                        // Open the uploader dialog
                        mediaUploader.open();
                    });
                });
                </script>
                <?php
            } elseif ( (string) $sub_tab === 'kg' ) {
                if ( isset( $_POST['info_update'] ) && current_user_can( 'manage_options' ) ) {
                    if ( ! isset( $_POST['w3p_settings_nonce'] ) || ! check_admin_referer( 'save_w3p_settings_action', 'w3p_settings_nonce' ) ) {
                        wp_die( esc_html__( 'Nonce verification failed. Please try again.', 'w3p-seo' ) );
                    }

                    $w3p_kg_type = w3p_get_post_text( 'w3p_kg_type' );
                    update_option( 'w3p_kg_type', in_array( $w3p_kg_type, [ 'organization', 'person' ], true ) ? $w3p_kg_type : 'organization' );
                    update_option( 'w3p_kg_name', w3p_get_post_text( 'w3p_kg_name' ) );
                    
                    $old_logo = get_option( 'w3p_kg_logo' );
                    $new_logo = w3p_get_post_url( 'w3p_kg_logo' );
                    update_option( 'w3p_kg_logo', $new_logo );
                    
                    // Clear transients if logo changed
                    if ( $old_logo !== $new_logo ) {
                        if ( $old_logo ) {
                            delete_transient( 'w3p_kg_logo_dimensions_' . md5( $old_logo ) );
                            delete_transient( 'w3p_kg_logo_attachment_id_' . md5( $old_logo ) );
                        }
                        if ( $new_logo ) {
                            delete_transient( 'w3p_kg_logo_dimensions_' . md5( $new_logo ) );
                            delete_transient( 'w3p_kg_logo_attachment_id_' . md5( $new_logo ) );
                        }
                    }

                    $w3p_kg_same_as = w3p_get_post_textarea( 'w3p_kg_same_as' );
                    update_option( 'w3p_kg_same_as', $w3p_kg_same_as );

                    update_option( 'w3p_disable_search_action', w3p_get_post_checkbox( 'w3p_disable_search_action' ) );

                    echo '<div class="updated notice is-dismissible"><p>Settings updated successfully!</p></div>';
                }
                ?>
                <form method="post" action="">
                    <?php wp_nonce_field( 'save_w3p_settings_action', 'w3p_settings_nonce' ); ?>

                    <table class="form-table">
                        <tbody>
                            <tr>
                                <th scope="row" colspan="2"><h3><?php esc_html_e( 'Knowledge Panel &amp; Schema.org', 'w3p-seo' ); ?></h3></th>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="w3p_kg_type">
                                        <?php esc_html_e( 'Website Type', 'w3p-seo' ); ?>
                                    </label>
                                </th>
                                <td>
                                    <p><?php esc_html_e( 'Choose whether the website represents an organization or a person.', 'w3p-seo' ); ?></p>

                                    <select name="w3p_kg_type" id="w3p_kg_type">
                                        <option value="organization" <?php selected( 'organization', get_option( 'w3p_kg_type' ) ); ?>><?php esc_html_e( 'Organization', 'w3p-seo' ); ?></option>
                                        <option value="person" <?php selected( 'person', get_option( 'w3p_kg_type' ) ); ?>><?php esc_html_e( 'Person', 'w3p-seo' ); ?></option>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="w3p_kg_name">
                                        <?php esc_html_e( 'Organization/Person Name', 'w3p-seo' ); ?>
                                    </label>
                                </th>
                                <td>
                                    <input type="text" name="w3p_kg_name" id="w3p_kg_name" class="regular-text" value="<?php echo esc_attr( get_option( 'w3p_kg_name' ) ); ?>">
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label>Logo</label></th>
                                <td>
                                    <div>
                                        <?php
                                        if ( get_option( 'w3p_kg_logo' ) ) {
                                            $image_url = esc_url( get_option( 'w3p_kg_logo' ) );
                                            echo '<p><img src="' . esc_url( $image_url ) . '" style="max-width: 400px;" alt=""></p>';
                                        } else {
                                            echo '<p>No image selected.</p>';
                                        }

                                        wp_enqueue_media();
                                        ?>
                                        <input id="w3p-image-url" type="hidden" name="w3p_kg_logo" value="<?php echo esc_url( get_option( 'w3p_kg_logo' ) ); ?>">
                                        <input id="w3p-upload-image-btn" type="button" class="button button-secondary" value="Upload or Select Logo">
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label>Social Links</label></th>
                                <td>
                                    <p>
                                        <textarea class="large-text" rows="6" name="w3p_kg_same_as"><?php echo esc_attr( get_option( 'w3p_kg_same_as' ) ); ?></textarea>
                                        <br><small>Add one or more social links (Facebook, X (Twitter), LinkedIn, Instagram, YouTube, one URL per line).</small>
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label>Sitelinks Search</label></th>
                                <td>
                                    <p>
                                        <input name="w3p_disable_search_action" id="w3p_disable_search_action" type="checkbox" value="1" <?php checked( 1, (int) get_option( 'w3p_disable_search_action' ) ); ?>>
                                        <label for="w3p_disable_search_action">Disable sitelinks search action (<code>SearchAction</code>)</label>
                                        <br><small>Removes <code>potentialAction</code> from the <code>WebSite</code> schema. Use this if your site does not handle the search URL.</small>
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"></th>
                                <td>
                                    <p>
                                        <input type="submit" name="info_update" class="button button-primary" value="<?php esc_html_e( 'Save Changes', 'w3p-seo' ); ?>">
                                    </p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </form>

                <script>
                jQuery(document).ready(function () {
                    var mediaUploader;

                    jQuery('#w3p-upload-image-btn').click(function (e) {
                        e.preventDefault();

                        // If the uploader object has already been created, reopen the dialog
                        if (mediaUploader) {
                            mediaUploader.open();
                            return;
                        }
                        // Extend the wp.media object
                        mediaUploader = wp.media.frames.file_frame = wp.media({
                            title: 'Choose Image',
                            button: {
                                text: 'Choose Image'
                            },
                            multiple: false
                        });

                        // When a file is selected, grab the URL and set it as the text field's value
                        mediaUploader.on('select', function () {
                            var attachment = mediaUploader.state().get('selection').first().toJSON();
                            jQuery('#w3p-image-url').val(attachment.url);
                        });

                        // Open the uploader dialog
                        mediaUploader.open();
                    });
                });
                </script>
                <?php
            } elseif ( (string) $sub_tab === 'opengraph' ) {
                if ( isset( $_POST['info_update1'] ) && current_user_can( 'manage_options' ) ) {
                    if ( ! isset( $_POST['w3p_settings_nonce'] ) || ! check_admin_referer( 'save_w3p_settings_action', 'w3p_settings_nonce' ) ) {
                        wp_die( esc_html__( 'Nonce verification failed. Please try again.', 'w3p-seo' ) );
                    }

                    update_option( 'w3p_og', w3p_get_post_checkbox( 'w3p_og' ) );
                    update_option( 'w3p_fb_default_image', w3p_get_post_url( 'w3p_fb_default_image' ) );

                    delete_option( 'w3p_fb_app_id' );

                    delete_option( 'w3p_homepage_description' );
                    delete_option( 'w3p_fb_admin_id' );
                    delete_option( 'w3p_od' );

                    delete_option( 'w3p_google_analytics' );
                    delete_option( 'w3p_google_tag_manager' );
                    delete_option( 'w3p_head_section' );
                    delete_option( 'w3p_footer_section' );

                    echo '<div class="updated notice is-dismissible"><p>Settings updated!</p></div>';
                }
                ?>
                <h3>Open Graph</h3>

                <p><span class="dashicons dashicons-editor-help"></span> This section allows you to enable/disable automatic Open Graph tags. Open Graph data is used primarily for Facebook, X (Twitter) and Pinterest.</p>
                <p><span class="dashicons dashicons-lightbulb"></span> Debug your Open Graph details by using the <a href="https://developers.facebook.com/tools/debug/" rel="external noopener">Facebook Sharing Debugger</a> tool or the <a href="https://www.linkedin.com/post-inspector/inspect/" rel="external noopener">LinkedIn Inspector</a>.</p>

                <form method="post" action="">
                    <?php wp_nonce_field( 'save_w3p_settings_action', 'w3p_settings_nonce' ); ?>

                    <table class="form-table">
                        <tbody>
                            <tr>
                                <th scope="row"><label>Open Graph</label></th>
                                <td>
                                    <p>
                                        <input name="w3p_og" id="w3p_og" type="checkbox" value="1" <?php checked( 1, (int) get_option( 'w3p_og' ) ); ?>> <label for="w3p_og">Enable Open Graph</label>
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label>Default Open Graph image</label></th>
                                <td>
                                    <div id="w3p-default-image-preview">
                                        <?php
                                        if ( get_option( 'w3p_fb_default_image' ) ) {
                                            $image_url = get_option( 'w3p_fb_default_image' );
                                            echo '<p><img src="' . esc_url( $image_url ) . '" style="max-width: 400px;" alt=""></p>';
                                        } else {
                                            echo '<p>No image selected.</p>';
                                        }
                                        ?>
                                    </div>
                                    <?php wp_enqueue_media(); ?>
                                    <div>
                                        <input id="w3p-image-url" type="hidden" name="w3p_fb_default_image" value="<?php echo esc_url( get_option( 'w3p_fb_default_image' ) ); ?>">
                                        <input id="w3p-upload-image-btn" type="button" class="button button-secondary" value="Upload or Select Image">
                                        <input id="w3p-clear-image-btn" type="button" class="button button-secondary" value="Remove Image">
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>

                    <p><input type="submit" name="info_update1" class="button button-primary" value="<?php esc_html_e( 'Save Changes', 'w3p-seo' ); ?>"></p>
                </form>

                <script>
                jQuery(document).ready(function () {
                    var mediaUploader;

                    jQuery('#w3p-upload-image-btn').click(function (e) {
                        e.preventDefault();

                        // If the uploader object has already been created, reopen the dialog
                        if (mediaUploader) {
                            mediaUploader.open();
                            return;
                        }
                        // Extend the wp.media object
                        mediaUploader = wp.media.frames.file_frame = wp.media({
                            title: 'Choose Image',
                            button: {
                                text: 'Choose Image'
                            },
                            multiple: false
                        });

                        // When a file is selected, grab the URL and set it as the text field's value
                        mediaUploader.on('select', function () {
                            var attachment = mediaUploader.state().get('selection').first().toJSON();
                            jQuery('#w3p-image-url').val(attachment.url);
                        });

                        // Open the uploader dialog
                        mediaUploader.open();
                    });
                });

                document.getElementById('w3p-clear-image-btn').addEventListener('click', () => {
                    document.getElementById('w3p-image-url').value = '';
                    document.getElementById('w3p-default-image-preview').innerHTML = '<p>No image selected.</p>';
                });
                </script>
                <?php
            } elseif ( $sub_tab === 'crawl' ) {
                if ( isset( $_POST['crawl_update'] ) && current_user_can( 'manage_options' ) ) {
                    if ( ! isset( $_POST['w3p_settings_nonce'] ) || ! check_admin_referer( 'save_w3p_settings_action', 'w3p_settings_nonce' ) ) {
                        wp_die( esc_html__( 'Nonce verification failed. Please try again.', 'w3p-seo' ) );
                    }

                    update_option( 'w3p_noindex_queries', w3p_get_post_checkbox( 'w3p_noindex_queries' ) );

                    $available_bots = array_keys( w3p_ai_bots() );
                    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value is checked against the crawler allowlist below.
                    $posted_bots  = isset( $_POST['w3p_block_ai_bots'] ) && is_array( $_POST['w3p_block_ai_bots'] ) ? array_filter( wp_unslash( $_POST['w3p_block_ai_bots'] ), 'is_string' ) : [];
                    $blocked_bots = array_values( array_intersect( array_slice( $posted_bots, 0, count( $available_bots ) ), $available_bots ) );
                    update_option( 'w3p_block_ai_bots', $blocked_bots );
                    update_option( 'w3p_llms_txt', w3p_get_post_checkbox( 'w3p_llms_txt' ) );
                    delete_option( 'w3p_faq_schema' ); // FAQ schema was removed
                    w3p_flush_llms_txt();

                    echo '<div class="updated notice is-dismissible"><p>Settings updated!</p></div>';
                }
                ?>
                <form method="post" action="">
                    <?php wp_nonce_field( 'save_w3p_settings_action', 'w3p_settings_nonce' ); ?>

                    <table class="form-table">
                        <tbody>
                            <tr>
                                <th scope="row" colspan="2"><h3>General Settings</h3></th>
                            </tr>
                            <tr>
                                <th scope="row"><label>Crawl Optimization</label></th>
                                <td>
                                    <p>
                                        <input name="w3p_noindex_queries" id="w3p_noindex_queries" type="checkbox" value="1" <?php checked( 1, (int) get_option( 'w3p_noindex_queries' ) ); ?>> <label for="w3p_noindex_queries">Noindex URLs with parameters</label>
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row" colspan="2"><h3>AI Search</h3></th>
                            </tr>
                            <tr>
                                <th scope="row"><label>Block AI crawlers</label></th>
                                <td>
                                    <?php $w3p_blocked = (array) get_option( 'w3p_block_ai_bots', [] ); ?>
                                    <?php foreach ( w3p_ai_bots() as $w3p_bot => $w3p_bot_label ) { ?>
                                        <p>
                                            <input name="w3p_block_ai_bots[]" id="w3p_bot_<?php echo esc_attr( $w3p_bot ); ?>" type="checkbox" value="<?php echo esc_attr( $w3p_bot ); ?>" <?php checked( in_array( $w3p_bot, $w3p_blocked, true ) ); ?>> <label for="w3p_bot_<?php echo esc_attr( $w3p_bot ); ?>"><code><?php echo esc_html( $w3p_bot ); ?></code> – <?php echo esc_html( $w3p_bot_label ); ?></label>
                                        </p>
                                    <?php } ?>
                                    <p class="description">Adds <code>Disallow: /</code> rules to your <a href="<?php echo esc_url( home_url( '/robots.txt' ) ); ?>" target="_blank">robots.txt</a>. Blocking a crawler also keeps your content out of that service's answers. Regular search engines are not affected. A physical robots.txt file on the server overrides this.</p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label for="w3p_llms_txt">llms.txt</label></th>
                                <td>
                                    <p>
                                        <input name="w3p_llms_txt" id="w3p_llms_txt" type="checkbox" value="1" <?php checked( 1, (int) get_option( 'w3p_llms_txt' ) ); ?>> <label for="w3p_llms_txt">Publish <a href="<?php echo esc_url( home_url( '/llms.txt' ) ); ?>" target="_blank">/llms.txt</a></label>
                                        <br><small>A plain-text summary of your site (name, tagline, pages and recent posts with their descriptions) for AI tools. Noindexed content is left out.</small>
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"></th>
                                <td>
                                    <p>
                                        <input type="submit" name="crawl_update" class="button button-primary" value="<?php esc_html_e( 'Save Changes', 'w3p-seo' ); ?>">
                                    </p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </form>
                <?php
            } elseif ( $sub_tab === 'sitemap-cpt' ) {
                $get_cpt_args = [
                    'public' => true,
                ];

                $post_types = get_post_types( $get_cpt_args, 'object' );

                if ( isset( $_POST['info_update1'] ) && current_user_can( 'manage_options' ) ) {
                    if ( ! isset( $_POST['w3p_settings_nonce'] ) || ! check_admin_referer( 'save_w3p_settings_action', 'w3p_settings_nonce' ) ) {
                        wp_die( esc_html__( 'Nonce verification failed. Please try again.', 'w3p-seo' ) );
                    }

                    update_option( 'w3p_sitemap_links', absint( w3p_get_post_text( 'w3p_sitemap_links' ) ) );

                    if ( $post_types ) {
                        foreach ( $post_types as $type ) {
                            $value = ( isset( $_POST[ 'w3p_enable_sitemap_' . $type->name ] ) ) ? 1 : 0;

                            update_option( 'w3p_enable_sitemap_' . strtolower( $type->name ), $value );
                        }
                    }
                    w3p_flush_llms_txt();

                    echo '<div class="updated notice is-dismissible"><p>Settings updated!</p></div>';
                }
                ?>
                <p>This section allows you to customize which post types you want displayed in your XML sitemap.</p>
                <p>All post types are included by default. Untick a post type to leave it out of the sitemap and set it to noindex.</p>

                <p><a href="<?php echo esc_url( trailingslashit( home_url( '/' ) ) ); ?>wp-sitemap.xml">See your sitemap here.</a></p>

                <form method="post" action="">
                    <?php wp_nonce_field( 'save_w3p_settings_action', 'w3p_settings_nonce' ); ?>

                    <table class="form-table">
                        <tbody>
                            <tr>
                                <th scope="row" colspan="2"><h3>General Settings</h3></th>
                            </tr>
                            <tr>
                                <th scope="row"><label>Links per sitemap</label></th>
                                <td>
                                    <p>
                                        <input name="w3p_sitemap_links" id="w3p_sitemap_links" type="number" value="<?php echo intval( get_option( 'w3p_sitemap_links' ) ); ?>" placeholder="2000"> <label for="w3p_sitemap_links">Links per sitemap (default is 2000)</label>
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row" colspan="2">
                                    <h3>Post Types</h3>
                                </th>
                            </tr>
                            <tr>
                                <th scope="row"><label>Post types</label></th>
                                <td>
                                    <?php
                                    if ( $post_types ) {
                                        foreach ( $post_types as $type ) {
                                            echo '<details open>
                                                <summary>
                                                    <span class="summary-title">' . esc_html( $type->label ) . ' (<code>' . esc_html( $type->name ) . '</code>)</span>
                                                    <div class="summary-chevron-up">
                                                        <svg xmlns="https://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-chevron-down"><polyline points="6 9 12 15 18 9"></polyline></svg>
                                                    </div>
                                                </summary>
                                                <div class="summary-content">
                                                    <p>
                                                        <input name="w3p_enable_sitemap_' . esc_attr( strtolower( $type->name ) ) . '" id="w3p_enable_sitemap_' . esc_attr( strtolower( $type->name ) ) . '" type="checkbox" value="1" ' . checked( 1, (int) get_option( 'w3p_enable_sitemap_' . strtolower( $type->name ), 1 ), false ) . '> <label for="w3p_enable_sitemap_' . esc_attr( strtolower( $type->name ) ) . '">Show <b>' . esc_html( $type->label ) . '</b> in sitemap</label>
                                                    </p>
                                                </div>
                                            </details>';
                                        }
                                    }
                                    ?>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"></th>
                                <td>
                                    <p>
                                        <input type="submit" name="info_update1" class="button button-primary" value="<?php esc_html_e( 'Save Changes', 'w3p-seo' ); ?>">
                                    </p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </form>
                <?php
            } elseif ( $sub_tab === 'sitemap-tax' ) {
                $get_tax_args = [
                    'public' => true,
                ];

                $taxonomies = get_taxonomies( $get_tax_args, 'object', 'and' );

                if ( isset( $_POST['info_update1'] ) && current_user_can( 'manage_options' ) ) {
                    if ( ! isset( $_POST['w3p_settings_nonce'] ) || ! check_admin_referer( 'save_w3p_settings_action', 'w3p_settings_nonce' ) ) {
                        wp_die( esc_html__( 'Nonce verification failed. Please try again.', 'w3p-seo' ) );
                    }

                    update_option( 'w3p_enable_sitemap_users', w3p_get_post_checkbox( 'w3p_enable_sitemap_users' ) );

                    if ( $taxonomies ) {
                        foreach ( $taxonomies as $taxonomy ) {
                            $value = ( isset( $_POST[ 'w3p_enable_sitemap_' . $taxonomy->name ] ) ) ? 1 : 0;

                            update_option( 'w3p_enable_sitemap_' . $taxonomy->name, $value );
                        }
                    }

                    echo '<div class="updated notice is-dismissible"><p>Settings updated!</p></div>';
                }
                ?>
                <p>This section allows you to customize which taxonomies you want displayed in your XML sitemap.</p>
                <p>By default, when you install W3P, all taxonomies are hidden. You can include taxonomies by ticking the boxes below.</p>

                <form method="post" action="">
                    <?php wp_nonce_field( 'save_w3p_settings_action', 'w3p_settings_nonce' ); ?>

                    <table class="form-table">
                        <tbody>
                            <tr>
                                <th scope="row" colspan="2">
                                    <h3>Taxonomies</h3>
                                </th>
                            </tr>
                            <tr>
                                <th scope="row"><label>Taxonomies</label></th>
                                <td>
                                    <?php
                                    if ( $taxonomies ) {
                                        foreach ( $taxonomies  as $taxonomy ) {
                                            echo '<details open>
                                                <summary>
                                                    <span class="summary-title">' . esc_html( $taxonomy->label ) . ' (<code>' . esc_attr( $taxonomy->name ) . '</code>)</span>
                                                    <div class="summary-chevron-up">
                                                        <svg xmlns="https://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-chevron-down"><polyline points="6 9 12 15 18 9"></polyline></svg>
                                                    </div>
                                                </summary>
                                                <div class="summary-content">
                                                    <p>
                                                        <input name="w3p_enable_sitemap_' . esc_attr( $taxonomy->name ) . '" id="w3p_enable_sitemap_' . esc_attr( $taxonomy->name ) . '" type="checkbox" value="1" ' . checked( 1, (int) get_option( 'w3p_enable_sitemap_' . $taxonomy->name, 1 ), false ) . '> <label for="w3p_enable_sitemap_' . esc_attr( $taxonomy->name ) . '">Show <b>' . esc_html( $taxonomy->label ) . '</b> in sitemap</label>
                                                    </p>
                                                </div>
                                            </details>';
                                        }
                                    }
                                    ?>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">Users</th>
                                <td>
                                    <p>
                                        <input name="w3p_enable_sitemap_users" id="w3p_enable_sitemap_users" type="checkbox" value="1" <?php checked( 1, (int) get_option( 'w3p_enable_sitemap_users' ) ); ?>> <label for="w3p_enable_sitemap_users">Show <b>Users</b> in sitemap</label>
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"></th>
                                <td>
                                    <p>
                                        <input type="submit" name="info_update1" class="button button-primary" value="<?php esc_html_e( 'Save Changes', 'w3p-seo' ); ?>">
                                    </p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </form>
                <?php
            }
        } elseif ( in_array( (string) $tab, [ 'meta', 'meta-posts' ], true ) ) {
            $post_type      = $tab === 'meta' ? 'page' : 'post';
            $page_var       = $tab === 'meta' ? 'w3p_page_report' : 'w3p_post_report';
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only page number for the report.
            $report_page    = isset( $_GET[ $page_var ] ) && is_scalar( $_GET[ $page_var ] ) ? max( 1, absint( wp_unslash( $_GET[ $page_var ] ) ) ) : 1;
            $show_yoast     = (int) get_option( 'w3p_enable_yoast_migrator' ) === 1;
            $show_rank_math = (int) get_option( 'w3p_enable_rankmath_migrator' ) === 1;
            $report         = new WP_Query(
                [
                    'post_type'              => $post_type,
                    'post_status'            => 'publish',
                    'posts_per_page'         => 100,
                    'paged'                  => $report_page,
                    'update_post_meta_cache' => true,
                    'update_post_term_cache' => false,
                ]
            );
            ?>
            <h3>Meta Report</h3>

            <table data-replace="jtable" data-search="true" data-locale="en">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Title</th>
                        <th>SEO Title</th>
                        <th>SEO Description (excerpt)</th>
                    </tr>
                </thead>
                <tbody>

                <?php
                foreach ( $report->posts as $report_post ) {
                    $page_id   = (int) $report_post->ID;
                    $permalink = get_permalink( $report_post );
                    $edit_link = admin_url( 'post.php?post=' . $page_id . '&action=edit' );

                    echo '<tr>';
                    echo '<td><small><code>' . esc_html( (string) $page_id ) . '</code></small></td>';
                    echo '<td><b>' . esc_html( get_the_title( $report_post ) ) . '</b>';
                    echo '<br><small><a href="' . esc_url( $permalink ) . '">' . esc_html( $permalink ) . '</a></small>';
                    echo '<br><a href="' . esc_url( $permalink ) . '">View</a> <a href="' . esc_url( $edit_link ) . '">Edit</a></td>';
                    echo '<td>' . esc_html( get_post_meta( $page_id, '_w3p_title', true ) );

                    if ( $show_yoast ) {
                        echo '<br><small><b>Yoast Migrator:</b> ' . esc_html( get_post_meta( $page_id, '_yoast_wpseo_title', true ) ) . '</small>';
                    }
                    if ( $show_rank_math ) {
                        echo '<br><small><b>Rank Math Migrator:</b> ' . esc_html( get_post_meta( $page_id, 'rank_math_title', true ) ) . '</small>';
                    }

                    echo '</td><td>' . w3p_get_excerpt( $page_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- w3p_get_excerpt() returns an esc_attr()'d string.

                    if ( $show_yoast ) {
                        echo '<br><small><b>Yoast Migrator:</b> ' . esc_html( get_post_meta( $page_id, '_yoast_wpseo_metadesc', true ) ) . '</small>';
                    }
                    if ( $show_rank_math ) {
                        echo '<br><small><b>Rank Math Migrator:</b> ' . esc_html( get_post_meta( $page_id, 'rank_math_description', true ) ) . '</small>';
                    }

                    echo '</td></tr>';
                }
                ?>

                </tbody>
            </table>

            <?php
            $pagination = paginate_links(
                [
                    'base'    => add_query_arg( $page_var, '%#%' ),
                    'format'  => '',
                    'current' => $report_page,
                    'total'   => $report->max_num_pages,
                    'type'    => 'list',
                ]
            );

            if ( $pagination ) {
                echo '<nav class="tablenav"><div class="tablenav-pages">' . wp_kses_post( $pagination ) . '</div></nav>';
            }
        } elseif ( (string) $tab === 'tools' ) {
            include 'w3p-settings-tools.php';
        }
        ?>
    </div>
    <?php
}
