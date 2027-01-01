<?php
namespace Wanderdu\SEO;

defined( 'ABSPATH' ) || exit;

function register_editor_meta() {
    foreach ( array( '_wanderdu_seo_title', '_wanderdu_seo_description', '_wanderdu_seo_focus_keyword', '_wanderdu_seo_canonical_url', '_wanderdu_seo_noindex' ) as $key ) {
        register_post_meta( 'post', $key, array(
            'type'              => '_wanderdu_seo_noindex' === $key ? 'boolean' : 'string',
            'single'            => true,
            'show_in_rest'      => true,
            'sanitize_callback' => '_wanderdu_seo_description' === $key ? 'sanitize_textarea_field' : ( '_wanderdu_seo_noindex' === $key ? 'rest_sanitize_boolean' : ( '_wanderdu_seo_canonical_url' === $key ? __NAMESPACE__ . '\\sanitize_canonical_url' : 'sanitize_text_field' ) ),
            'auth_callback'     => function( $allowed, $meta_key, $post_id ) {
                return current_user_can( 'edit_post', $post_id );
            },
        ) );
    }
}
add_action( 'init', __NAMESPACE__ . '\\register_editor_meta' );

function add_editor_box() {
    add_meta_box( 'wanderdu-seo', __( 'SweetChaos SEO', 'wanderdu-seo' ), __NAMESPACE__ . '\\render_editor_box', 'post', 'normal', 'high' );
}
add_action( 'add_meta_boxes_post', __NAMESPACE__ . '\\add_editor_box' );

function render_editor_box( $post ) {
    wp_nonce_field( 'wanderdu_seo_save', 'wanderdu_seo_nonce' );
    $title = get_post_meta( $post->ID, '_wanderdu_seo_title', true );
    $description = get_post_meta( $post->ID, '_wanderdu_seo_description', true );
    $keyword = get_post_meta( $post->ID, '_wanderdu_seo_focus_keyword', true );
    $canonical_override = get_post_meta( $post->ID, '_wanderdu_seo_canonical_url', true );
    $canonical = canonical_url( $post );
    $noindex = is_noindex( $post );
    $fallback_title = get_the_title( $post );
    $fallback_description = description( $post );
    $url = get_permalink( $post );
    $image = get_the_post_thumbnail_url( $post, 'medium' );
    ?>
    <div class="wanderdu-seo-editor">
        <p><label for="wanderdu-seo-title"><strong><?php esc_html_e( 'SEO-Titel', 'wanderdu-seo' ); ?></strong></label><br>
        <input class="widefat" type="text" id="wanderdu-seo-title" name="wanderdu_seo_title" maxlength="200" value="<?php echo esc_attr( $title ); ?>">
        <span class="description"><?php esc_html_e( 'Leer lassen, um den WordPress-Beitragstitel zu verwenden.', 'wanderdu-seo' ); ?></span></p>
        <p><label for="wanderdu-seo-description"><strong><?php esc_html_e( 'Meta Description', 'wanderdu-seo' ); ?></strong></label><br>
        <textarea class="widefat" rows="3" id="wanderdu-seo-description" name="wanderdu_seo_description" maxlength="300"><?php echo esc_textarea( $description ); ?></textarea>
        <span class="description"><?php esc_html_e( 'Leer lassen, um Textauszug oder automatische Rückfallbeschreibung zu verwenden.', 'wanderdu-seo' ); ?></span></p>
        <p><label for="wanderdu-seo-keyword"><strong><?php esc_html_e( 'Fokus-Schlüsselwort', 'wanderdu-seo' ); ?></strong></label><br>
        <input class="widefat" type="text" id="wanderdu-seo-keyword" name="wanderdu_seo_focus_keyword" maxlength="100" value="<?php echo esc_attr( $keyword ); ?>">
        <span class="description"><?php esc_html_e( 'Nur redaktionelle Orientierung; wird nicht als Meta-Keyword ausgegeben.', 'wanderdu-seo' ); ?></span></p>
        <p><strong><?php esc_html_e( 'Aktuell verwendete Canonical-URL', 'wanderdu-seo' ); ?></strong><br>
        <code style="display:block;overflow-wrap:anywhere;padding:8px 10px;background:#f6f7f7"><?php echo esc_html( $canonical ); ?></code>
        <span class="description"><?php esc_html_e( 'Standardmäßig wird automatisch die aktuelle WordPress-Beitrags-URL verwendet.', 'wanderdu-seo' ); ?></span></p>
        <p><label for="wanderdu-seo-canonical"><strong><?php esc_html_e( 'Abweichende Canonical-URL (optional)', 'wanderdu-seo' ); ?></strong></label><br>
        <input class="widefat" type="url" id="wanderdu-seo-canonical" name="wanderdu_seo_canonical_url" value="<?php echo esc_attr( $canonical_override ); ?>" placeholder="<?php esc_attr_e( 'Leer lassen, um die automatische URL zu verwenden', 'wanderdu-seo' ); ?>">
        <span class="description"><?php esc_html_e( 'Nur ausfüllen, wenn derselbe Inhalt unter einer anderen maßgeblichen URL erreichbar ist. Wird der Wert gelöscht, verwendet das Plugin wieder automatisch die WordPress-Beitrags-URL.', 'wanderdu-seo' ); ?></span></p>
        <p><label><input type="checkbox" name="wanderdu_seo_noindex" value="1" <?php checked( $noindex ); ?>>
        <?php esc_html_e( 'Diesen Beitrag nicht in Suchmaschinen indexieren (noindex)', 'wanderdu-seo' ); ?></label><br>
        <span class="description"><?php esc_html_e( 'Der Beitrag bleibt öffentlich erreichbar. Diese Einstellung ist kein Zugriffsschutz. Links bleiben standardmäßig crawlbar (follow).', 'wanderdu-seo' ); ?></span></p>
        <hr>
        <h3><?php esc_html_e( 'Google-Suchergebnis (Vorschau)', 'wanderdu-seo' ); ?></h3>
        <div class="wanderdu-seo-serp" style="max-width:620px;padding:12px;border:1px solid #dcdcde;border-radius:4px">
            <div style="font-size:13px;color:#202124;overflow-wrap:anywhere"><?php echo esc_html( wp_parse_url( $url, PHP_URL_HOST ) . ( wp_parse_url( $url, PHP_URL_PATH ) ?: '/' ) ); ?></div>
            <div id="wanderdu-seo-serp-title" style="font-size:20px;color:#1a0dab;margin:4px 0"><?php echo esc_html( $title ?: $fallback_title ); ?></div>
            <div id="wanderdu-seo-serp-description" style="font-size:14px;color:#4d5156"><?php echo esc_html( $description ?: $fallback_description ); ?></div>
        </div>
        <h3><?php esc_html_e( 'Social-Media-Vorschau', 'wanderdu-seo' ); ?></h3>
        <div style="max-width:620px;border:1px solid #dcdcde;border-radius:4px;overflow:hidden">
            <?php if ( $image ) : ?><img src="<?php echo esc_url( $image ); ?>" alt="" style="display:block;width:100%;height:180px;object-fit:cover"><?php endif; ?>
            <div style="padding:12px">
                <strong id="wanderdu-seo-social-title"><?php echo esc_html( $title ?: $fallback_title ); ?></strong>
                <p id="wanderdu-seo-social-description" style="margin:5px 0 0"><?php echo esc_html( $description ?: $fallback_description ); ?></p>
            </div>
        </div>
    </div>
    <script>
    (function(){
        const title=document.getElementById('wanderdu-seo-title');
        const desc=document.getElementById('wanderdu-seo-description');
        const fallbackTitle=<?php echo wp_json_encode( $fallback_title, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
        const fallbackDesc=<?php echo wp_json_encode( $fallback_description, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
        function update(){
            const t=title.value.trim()||fallbackTitle, d=desc.value.trim()||fallbackDesc;
            ['wanderdu-seo-serp-title','wanderdu-seo-social-title'].forEach(id=>{document.getElementById(id).textContent=t;});
            ['wanderdu-seo-serp-description','wanderdu-seo-social-description'].forEach(id=>{document.getElementById(id).textContent=d;});
        }
        title.addEventListener('input',update); desc.addEventListener('input',update);
    }());
    </script>
    <?php
}

function save_editor_meta( $post_id ) {
    if ( ! isset( $_POST['wanderdu_seo_nonce'] )
        || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wanderdu_seo_nonce'] ) ), 'wanderdu_seo_save' )
        || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE )
        || wp_is_post_revision( $post_id )
        || 'post' !== get_post_type( $post_id )
        || ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }
    $fields = array(
        'wanderdu_seo_title' => array( '_wanderdu_seo_title', 'sanitize_text_field' ),
        'wanderdu_seo_description' => array( '_wanderdu_seo_description', 'sanitize_textarea_field' ),
        'wanderdu_seo_focus_keyword' => array( '_wanderdu_seo_focus_keyword', 'sanitize_text_field' ),
        'wanderdu_seo_canonical_url' => array( '_wanderdu_seo_canonical_url', 'esc_url_raw' ),
        'wanderdu_seo_noindex' => array( '_wanderdu_seo_noindex', 'rest_sanitize_boolean' ),
    );
    foreach ( $fields as $input => $config ) {
        $value = isset( $_POST[ $input ] ) ? call_user_func( $config[1], wp_unslash( $_POST[ $input ] ) ) : '';
        if ( 'wanderdu_seo_noindex' === $input ) {
            $value = $value ? '1' : '';
        }
        if ( 'wanderdu_seo_canonical_url' === $input ) {
            $value = sanitize_canonical_url( $value );
        }
        if ( '' === trim( $value ) ) {
            delete_post_meta( $post_id, $config[0] );
        } else {
            update_post_meta( $post_id, $config[0], $value );
        }
    }
}
add_action( 'save_post_post', __NAMESPACE__ . '\\save_editor_meta' );
