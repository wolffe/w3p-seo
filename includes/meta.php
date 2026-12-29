<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Add meta box.
 */
function w3p_add_meta_boxes() {
    add_meta_box( 'w3p_meta_box', __( 'W3P SEO Settings', 'w3p-seo' ), 'w3p_build_meta_box', [ 'post', 'page', 'faq' ], 'normal', 'high' );
}

if ( (int) get_option( 'w3p_enable_title_description' ) === 1 ) {
    add_action( 'add_meta_boxes', 'w3p_add_meta_boxes', 10, 0 );
}



/**
 * Build custom field meta box
 *
 * @param post $post The post object
 */
function w3p_build_meta_box( $post ) {
    wp_nonce_field( basename( __FILE__ ), 'w3p_meta_box_nonce' );

    $w3p_title   = get_post_meta( $post->ID, '_w3p_title', true );
    $w3p_excerpt = get_post_meta( $post->ID, '_w3p_excerpt', true );
    $w3p_og_type = get_post_meta( $post->ID, '_w3p_og_type', true );
    $og_types    = w3p_get_og_types();

    if ( ! isset( $og_types[ $w3p_og_type ] ) ) {
        $w3p_og_type = ( $post->post_type === 'post' ) ? 'article' : 'website';
    }

    $enable_yoast_migrator    = (int) get_option( 'w3p_enable_yoast_migrator' );
    $enable_rankmath_migrator = (int) get_option( 'w3p_enable_rankmath_migrator' );
    ?>
    <p>
        <label for="w3p-title">SEO Title</label>
        <input type="text" name="w3p_title" id="w3p-title" class="regular-text" style="width: 100%;" value="<?php echo esc_html( $w3p_title ); ?>">
    </p>

    <?php if ( $enable_yoast_migrator === 1 ) { ?>
        <p><b>Yoast Migrator:</b> <?php echo esc_html( get_post_meta( $post->ID, '_yoast_wpseo_title', true ) ); ?></p>
    <?php } ?>
    <?php if ( $enable_rankmath_migrator === 1 ) { ?>
        <p><b>Rank Math Migrator:</b> <?php echo esc_html( get_post_meta( $post->ID, 'rank_math_title', true ) ); ?></p>
    <?php } ?>

    <div class="meter-container">
        <span class="meter-counter" id="w3p-title-counter"><span class="meter-current">0</span>/60</span>
    </div>

    <p>
        <label for="w3p-excerpt">SEO Meta Description</label>
        <textarea type="text" name="w3p_excerpt" id="w3p-excerpt" class="regular-text large" style="width: 100%;" rows="4"><?php echo esc_html( $w3p_excerpt ); ?></textarea>
        <br><small>This description is used for SEO meta description(s), Open Graph tags and post excerpt.</small>
    </p>

    <?php if ( $enable_yoast_migrator === 1 ) { ?>
        <p><b>Yoast Migrator:</b> <?php echo esc_html( get_post_meta( $post->ID, '_yoast_wpseo_metadesc', true ) ); ?></p>
    <?php } ?>
    <?php if ( $enable_rankmath_migrator === 1 ) { ?>
        <p><b>Rank Math Migrator:</b> <?php echo esc_html( get_post_meta( $post->ID, 'rank_math_description', true ) ); ?></p>
    <?php } ?>

    <div class="meter-container">
        <span class="meter-counter" id="w3p-excerpt-counter"><span class="meter-current">0</span>/160</span>
    </div>

    <p>
        <label for="w3p-og-type">Open Graph Type</label>
        <select name="w3p_og_type" id="w3p-og-type">
            <?php foreach ( $og_types as $value => $label ) { ?>
                <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $w3p_og_type, $value ); ?>><?php echo esc_html( $label ); ?></option>
            <?php } ?>
        </select>
        <br><small>Used for the <code>og:type</code> meta tag.</small>
    </p>

    <p>
        <input name="w3p_noindex" id="w3p-noindex" type="checkbox" value="1" <?php checked( 1, (int) get_post_meta( $post->ID, '_w3p_noindex', true ) ); ?>>
        <label for="w3p-noindex">Hide from search engines (noindex, nofollow)</label>
        <br><small>Check this box to prevent search engines from indexing this page and following links on it.</small>
    </p>

    <h4>Search result preview</h4>
    <div class="w3p-serp" style="max-width:600px;padding:12px 16px;border:1px solid #dcdcde;border-radius:8px;font-family:arial,sans-serif;background:#fff">
        <div style="font-size:12px;color:#202124"><?php echo esc_html( wp_parse_url( home_url(), PHP_URL_HOST ) ); ?></div>
        <div id="w3p-serp-title" style="font-size:20px;line-height:1.3;color:#1a0dab;margin:4px 0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"></div>
        <div id="w3p-serp-description" style="font-size:14px;line-height:1.58;color:#4d5156"></div>
    </div>

    <h4>AI-overview readiness <small style="font-weight:400">(based on the last saved version)</small></h4>
    <ul class="w3p-readiness">
        <?php foreach ( w3p_ai_readiness( $post ) as [ $w3p_passed, $w3p_message ] ) { ?>
            <li><span aria-hidden="true"><?php echo $w3p_passed ? '&#10003;' : '&#9675;'; ?></span> <span class="screen-reader-text"><?php echo $w3p_passed ? 'Passed:' : 'To improve:'; ?></span> <?php echo esc_html( $w3p_message ); ?></li>
        <?php } ?>
    </ul>
    <script>
    (function() {
        const title = document.getElementById('w3p-title');
        const excerpt = document.getElementById('w3p-excerpt');
        const titleCounter = document.querySelector('#w3p-title-counter .meter-current');
        const excerptCounter = document.querySelector('#w3p-excerpt-counter .meter-current');
        const serpTitle = document.getElementById('w3p-serp-title');
        const serpDescription = document.getElementById('w3p-serp-description');
        const fallbackTitle = <?php echo wp_json_encode( wp_strip_all_tags( get_the_title( $post ) ) . ' | ' . get_bloginfo( 'name' ), JSON_HEX_TAG | JSON_HEX_AMP ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON with HTML characters hex-escaped. ?>;
        const fallbackDescription = <?php echo wp_json_encode( html_entity_decode( w3p_get_excerpt( $post->ID ), ENT_QUOTES ), JSON_HEX_TAG | JSON_HEX_AMP ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON with HTML characters hex-escaped. ?>;

        const update = () => {
            titleCounter.textContent = title.value.length;
            excerptCounter.textContent = excerpt.value.length;
            serpTitle.textContent = title.value || fallbackTitle;
            serpDescription.textContent = (excerpt.value || fallbackDescription).slice(0, 160);
        };

        title.addEventListener('input', update);
        excerpt.addEventListener('input', update);
        update();
    })();
    </script>
    <?php
}



/**
 * Store custom field meta box data
 *
 * @param int $post_id The post ID.
 */
function w3p_save_meta_box_data( $post_id ) {
    if ( ! isset( $_POST['w3p_meta_box_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['w3p_meta_box_nonce'] ) ), basename( __FILE__ ) ) ) {
        return;
    }
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }
    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    $w3p_title   = isset( $_POST['w3p_title'] ) ? sanitize_text_field( wp_unslash( $_POST['w3p_title'] ) ) : esc_html( get_the_title( $post_id ) );
    $w3p_excerpt = isset( $_POST['w3p_excerpt'] ) ? sanitize_textarea_field( wp_unslash( $_POST['w3p_excerpt'] ) ) : esc_textarea( w3p_get_excerpt( $post_id ) );
    $w3p_noindex = isset( $_POST['w3p_noindex'] ) ? 1 : 0;
    $og_types    = w3p_get_og_types();
    $w3p_og_type = isset( $_POST['w3p_og_type'] ) ? sanitize_text_field( wp_unslash( $_POST['w3p_og_type'] ) ) : '';

    if ( ! isset( $og_types[ $w3p_og_type ] ) ) {
        $w3p_og_type = ( get_post_type( $post_id ) === 'post' ) ? 'article' : 'website';
    }

    update_post_meta( $post_id, '_w3p_title', $w3p_title );
    update_post_meta( $post_id, '_w3p_excerpt', $w3p_excerpt );
    update_post_meta( $post_id, '_w3p_noindex', $w3p_noindex );
    update_post_meta( $post_id, '_w3p_og_type', $w3p_og_type );
}

add_action( 'save_post', 'w3p_save_meta_box_data' );
