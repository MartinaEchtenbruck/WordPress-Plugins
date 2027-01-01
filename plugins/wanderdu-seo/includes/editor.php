<?php
namespace Wanderdu\SEO;

defined( 'ABSPATH' ) || exit;

function register_editor_meta() {
    foreach ( array( '_wanderdu_seo_title', '_wanderdu_seo_description', '_wanderdu_seo_focus_keyword', '_wanderdu_seo_canonical_url', '_wanderdu_seo_noindex', '_wanderdu_seo_social_image_id' ) as $key ) {
        register_post_meta( 'post', $key, array(
            'type'              => '_wanderdu_seo_noindex' === $key ? 'boolean' : ( '_wanderdu_seo_social_image_id' === $key ? 'integer' : 'string' ),
            'single'            => true,
            'show_in_rest'      => true,
            'sanitize_callback' => '_wanderdu_seo_description' === $key ? 'sanitize_textarea_field' : ( '_wanderdu_seo_noindex' === $key ? 'rest_sanitize_boolean' : ( '_wanderdu_seo_social_image_id' === $key ? __NAMESPACE__ . '\\sanitize_social_image_id' : ( '_wanderdu_seo_canonical_url' === $key ? __NAMESPACE__ . '\\sanitize_canonical_url' : 'sanitize_text_field' ) ) ),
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

function enqueue_editor_media( $hook ) {
    if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
        return;
    }
    $screen = get_current_screen();
    if ( $screen && 'post' === $screen->post_type ) {
        wp_enqueue_media();
    }
}
add_action( 'admin_enqueue_scripts', __NAMESPACE__ . '\\enqueue_editor_media' );

function render_editor_box( $post ) {
    wp_nonce_field( 'wanderdu_seo_save', 'wanderdu_seo_nonce' );
    $title = get_post_meta( $post->ID, '_wanderdu_seo_title', true );
    $description = get_post_meta( $post->ID, '_wanderdu_seo_description', true );
    $keyword = get_post_meta( $post->ID, '_wanderdu_seo_focus_keyword', true );
    $canonical_override = get_post_meta( $post->ID, '_wanderdu_seo_canonical_url', true );
    $canonical = canonical_url( $post );
    $noindex = is_noindex( $post );
    $social_image_id = (int) get_post_meta( $post->ID, '_wanderdu_seo_social_image_id', true );
    $featured_image_id = (int) get_post_thumbnail_id( $post );
    $featured_image = $featured_image_id ? wp_get_attachment_image_url( $featured_image_id, 'large' ) : '';
    $effective_image_id = social_image_id( $post );
    $image = $effective_image_id ? wp_get_attachment_image_url( $effective_image_id, 'large' ) : '';
    $fallback_title = get_the_title( $post );
    $fallback_description = description( $post );
    $url = get_permalink( $post );
    ?>
    <div class="wanderdu-seo-editor">
        <p><label for="wanderdu-seo-title"><strong><?php esc_html_e( 'SEO-Titel', 'wanderdu-seo' ); ?></strong></label><br>
        <input class="widefat" type="text" id="wanderdu-seo-title" name="wanderdu_seo_title" maxlength="200" value="<?php echo esc_attr( $title ); ?>">
        <span class="description" id="wanderdu-seo-title-status"><?php echo $title ? esc_html__( 'Eigener SEO-Titel wird verwendet.', 'wanderdu-seo' ) : esc_html__( 'Automatisch: WordPress-Beitragstitel.', 'wanderdu-seo' ); ?></span><br>
        <span class="description" id="wanderdu-seo-title-count" aria-live="polite"></span><br>
        <span class="description"><?php esc_html_e( 'Etwa 50–60 Zeichen sind ein Richtwert, keine feste Grenze. Leer lassen, um den WordPress-Beitragstitel zu verwenden.', 'wanderdu-seo' ); ?></span></p>
        <p><label for="wanderdu-seo-description"><strong><?php esc_html_e( 'Meta Description', 'wanderdu-seo' ); ?></strong></label><br>
        <textarea class="widefat" rows="3" id="wanderdu-seo-description" name="wanderdu_seo_description" maxlength="300"><?php echo esc_textarea( $description ); ?></textarea>
        <span class="description" id="wanderdu-seo-description-status"><?php echo $description ? esc_html__( 'Eigene Meta Description wird verwendet.', 'wanderdu-seo' ) : esc_html__( 'Automatisch: WordPress-Textauszug oder geeigneter Absatz.', 'wanderdu-seo' ); ?></span><br>
        <span class="description" id="wanderdu-seo-description-count" aria-live="polite"></span><br>
        <span class="description"><?php esc_html_e( 'Etwa 120–160 Zeichen sind ein Richtwert. Leer lassen, um die automatische Beschreibung zu verwenden.', 'wanderdu-seo' ); ?></span></p>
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
        <p><strong><?php esc_html_e( 'Social-Media-Bild', 'wanderdu-seo' ); ?></strong><br>
        <input type="hidden" id="wanderdu-seo-social-image-id" name="wanderdu_seo_social_image_id" value="<?php echo esc_attr( $social_image_id ); ?>">
        <button type="button" class="button" id="wanderdu-seo-select-social-image"><?php esc_html_e( 'Eigenes Social-Media-Bild auswählen', 'wanderdu-seo' ); ?></button>
        <button type="button" class="button" id="wanderdu-seo-clear-social-image" <?php disabled( ! $social_image_id ); ?>><?php esc_html_e( 'Eigenes Bild entfernen', 'wanderdu-seo' ); ?></button>
        <span class="description" id="wanderdu-seo-social-image-source"><?php echo $social_image_id ? esc_html__( 'Eigenes Social-Media-Bild', 'wanderdu-seo' ) : ( $featured_image ? esc_html__( 'Automatisch verwendetes Beitragsbild', 'wanderdu-seo' ) : esc_html__( 'Kein Bild ausgewählt', 'wanderdu-seo' ) ); ?></span></p>
        <div id="wanderdu-seo-social-image-preview" style="max-width:620px;margin:8px 0 16px">
            <?php if ( $image ) : ?><img src="<?php echo esc_url( $image ); ?>" alt="" style="display:block;width:100%;max-width:620px;height:180px;object-fit:cover"><?php else : ?><p class="description"><?php esc_html_e( 'Kein Social-Media-Bild verfügbar. Wähle ein eigenes Bild oder lege ein Beitragsbild fest.', 'wanderdu-seo' ); ?></p><?php endif; ?>
        </div>
        <hr>
        <h3><?php esc_html_e( 'Google-Suchergebnis (Vorschau)', 'wanderdu-seo' ); ?></h3>
        <div class="wanderdu-seo-serp" style="max-width:620px;padding:12px;border:1px solid #dcdcde;border-radius:4px">
            <div style="font-size:13px;color:#202124;overflow-wrap:anywhere"><?php echo esc_html( wp_parse_url( $url, PHP_URL_HOST ) . ( wp_parse_url( $url, PHP_URL_PATH ) ?: '/' ) ); ?></div>
            <div id="wanderdu-seo-serp-title" style="font-size:20px;color:#1a0dab;margin:4px 0"><?php echo esc_html( $title ?: $fallback_title ); ?></div>
            <div id="wanderdu-seo-serp-description" style="font-size:14px;color:#4d5156"><?php echo esc_html( $description ?: $fallback_description ); ?></div>
        </div>
        <h3><?php esc_html_e( 'Social-Media-Vorschau', 'wanderdu-seo' ); ?></h3>
        <div style="max-width:620px;border:1px solid #dcdcde;border-radius:4px;overflow:hidden">
            <div id="wanderdu-seo-social-card-image"><?php if ( $image ) : ?><img src="<?php echo esc_url( $image ); ?>" alt="" style="display:block;width:100%;height:180px;object-fit:cover"><?php endif; ?></div>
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
        const titleStatus=document.getElementById('wanderdu-seo-title-status');
        const titleCount=document.getElementById('wanderdu-seo-title-count');
        const descStatus=document.getElementById('wanderdu-seo-description-status');
        const descCount=document.getElementById('wanderdu-seo-description-count');
        function update(){
            const customTitle=title.value.trim(), customDesc=desc.value.trim();
            const t=customTitle||fallbackTitle, d=customDesc||fallbackDesc;
            ['wanderdu-seo-serp-title','wanderdu-seo-social-title'].forEach(id=>{document.getElementById(id).textContent=t;});
            ['wanderdu-seo-serp-description','wanderdu-seo-social-description'].forEach(id=>{document.getElementById(id).textContent=d;});
            titleStatus.textContent=customTitle?'Eigener SEO-Titel wird verwendet.':'Automatisch: WordPress-Beitragstitel.';
            titleCount.textContent=title.value.length+' Zeichen (Richtwert: 50–60)';
            descStatus.textContent=customDesc?'Eigene Meta Description wird verwendet.':'Automatisch: WordPress-Textauszug oder geeigneter Absatz.';
            descCount.textContent=desc.value.length+' Zeichen (Richtwert: 120–160)';
        }
        title.addEventListener('input',update); desc.addEventListener('input',update);
        update();
        const imageId=document.getElementById('wanderdu-seo-social-image-id');
        const imagePreview=document.getElementById('wanderdu-seo-social-image-preview');
        const cardImage=document.getElementById('wanderdu-seo-social-card-image');
        const source=document.getElementById('wanderdu-seo-social-image-source');
        const clearButton=document.getElementById('wanderdu-seo-clear-social-image');
        const fallbackImage=<?php echo wp_json_encode( $featured_image, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
        function showImage(url,isCustom){
            const markup=url?'<img src="'+String(url).replace(/&/g,'&amp;').replace(/"/g,'&quot;')+'" alt="" style="display:block;width:100%;height:180px;object-fit:cover">':'<p class="description">Kein Social-Media-Bild verfügbar. Wähle ein eigenes Bild oder lege ein Beitragsbild fest.</p>';
            imagePreview.innerHTML=markup; cardImage.innerHTML=url?markup:'';
            source.textContent=isCustom?'Eigenes Social-Media-Bild':(url?'Automatisch verwendetes Beitragsbild':'Kein Bild ausgewählt');
            clearButton.disabled=!isCustom;
        }
        document.getElementById('wanderdu-seo-select-social-image').addEventListener('click',function(){
            if(!window.wp || !wp.media){return;}
            const frame=wp.media({title:'Social-Media-Bild auswählen',button:{text:'Bild verwenden'},multiple:false,library:{type:'image'}});
            frame.on('select',function(){
                const attachment=frame.state().get('selection').first().toJSON();
                imageId.value=attachment.id;
                showImage((attachment.sizes && attachment.sizes.large ? attachment.sizes.large.url : attachment.url),true);
            });
            frame.open();
        });
        clearButton.addEventListener('click',function(){
            imageId.value='';
            showImage(fallbackImage,false);
        });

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
        'wanderdu_seo_social_image_id' => array( '_wanderdu_seo_social_image_id', __NAMESPACE__ . '\\sanitize_social_image_id' ),
    );
    foreach ( $fields as $input => $config ) {
        $value = isset( $_POST[ $input ] ) ? call_user_func( $config[1], wp_unslash( $_POST[ $input ] ) ) : '';
        if ( 'wanderdu_seo_social_image_id' === $input ) {
            $value = sanitize_social_image_id( $value );
            $value = $value ? (string) $value : '';
        }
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
