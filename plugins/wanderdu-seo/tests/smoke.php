<?php
// Run only in a disposable WordPress site. Editor cases temporarily change metadata on post 1 and restore it.
defined( 'ABSPATH' ) || exit;

$case = $args[0] ?? $_GET['case'] ?? 'regular';

function wanderdu_seo_test_assert( $condition, $message ) {
    if ( ! $condition ) {
        throw new RuntimeException( $message );
    }
}

function wanderdu_seo_test_meta_snapshot( $post_id, $keys ) {
    $snapshot = array();
    foreach ( $keys as $key ) {
        $snapshot[ $key ] = metadata_exists( 'post', $post_id, $key )
            ? array( true, get_post_meta( $post_id, $key, true ) )
            : array( false, null );
    }
    return $snapshot;
}

function wanderdu_seo_test_restore_meta( $post_id, $snapshot ) {
    foreach ( $snapshot as $key => $entry ) {
        if ( $entry[0] ) {
            update_post_meta( $post_id, $key, $entry[1] );
        } else {
            delete_post_meta( $post_id, $key );
        }
    }
}

if ( 'hooks' === $case ) {
    wanderdu_seo_test_assert(
        false !== has_action( 'wp_head', 'Wanderdu\\SEO\\render_head' ),
        'render_head is not registered on wp_head.'
    );
    wanderdu_seo_test_assert(
        false !== has_filter( 'pre_get_document_title', 'Wanderdu\\SEO\\document_title' ),
        'document_title is not registered on pre_get_document_title.'
    );
    wanderdu_seo_test_assert(
        false !== has_filter( 'get_canonical_url', 'Wanderdu\\SEO\\filter_canonical_url' ),
        'Canonical URL filter is not registered.'
    );
    wanderdu_seo_test_assert(
        false !== has_filter( 'wp_robots', 'Wanderdu\\SEO\\filter_robots' ),
        'Robots filter is not registered.'
    );
    wanderdu_seo_test_assert(
        false !== has_action( 'init', 'Wanderdu\\SEO\\register_editor_meta' ),
        'register_editor_meta is not registered on init.'
    );
    wanderdu_seo_test_assert(
        false !== has_action( 'save_post_post', 'Wanderdu\\SEO\\save_editor_meta' ),
        'save_editor_meta is not registered on save_post_post.'
    );
    echo "OK\n";
    return;
}

if ( in_array( $case, array( 'editor-save', 'editor-invalid-nonce', 'editor-no-capability' ), true ) ) {
    $post_id = 1;
    $keys = array( '_wanderdu_seo_title', '_wanderdu_seo_description', '_wanderdu_seo_focus_keyword', '_wanderdu_seo_canonical_url', '_wanderdu_seo_noindex', '_wanderdu_seo_social_image_id' );
    $snapshot = wanderdu_seo_test_meta_snapshot( $post_id, $keys );
    $old_user = get_current_user_id();
    $post = get_post( $post_id );
    wanderdu_seo_test_assert( $post && 'post' === $post->post_type, 'Test post ID 1 must be a standard post.' );

    try {
        wp_set_current_user( (int) $post->post_author );
        if ( 'editor-save' === $case ) {
            wanderdu_seo_test_assert( current_user_can( 'edit_post', $post_id ), 'Test user cannot edit post 1.' );
            $_POST = array(
                'wanderdu_seo_nonce' => wp_create_nonce( 'wanderdu_seo_save' ),
                'wanderdu_seo_title' => '  SEO <b>Titel</b>  ',
                'wanderdu_seo_description' => "  Beschreibung\nmit <b>HTML</b>  ",
                'wanderdu_seo_focus_keyword' => '  Fokus <i>Wort</i>  ',
                'wanderdu_seo_canonical_url' => 'https://example.com/kanonische-seite/',
                'wanderdu_seo_noindex' => '1',
                'wanderdu_seo_social_image_id' => (string) get_post_thumbnail_id( $post_id ),
            );
            call_user_func( 'Wanderdu\\SEO\\save_editor_meta', $post_id );
            wanderdu_seo_test_assert( 'SEO Titel' === get_post_meta( $post_id, '_wanderdu_seo_title', true ), 'SEO title was not sanitized and saved.' );
            wanderdu_seo_test_assert( "Beschreibung\nmit HTML" === get_post_meta( $post_id, '_wanderdu_seo_description', true ), 'SEO description was not sanitized and saved.' );
            wanderdu_seo_test_assert( 'Fokus Wort' === get_post_meta( $post_id, '_wanderdu_seo_focus_keyword', true ), 'Focus keyword was not sanitized and saved.' );
            wanderdu_seo_test_assert( 'https://example.com/kanonische-seite/' === get_post_meta( $post_id, '_wanderdu_seo_canonical_url', true ), 'Canonical URL was not saved.' );
            wanderdu_seo_test_assert( '1' === (string) get_post_meta( $post_id, '_wanderdu_seo_noindex', true ), 'Noindex flag was not saved.' );
            wanderdu_seo_test_assert( (string) get_post_thumbnail_id( $post_id ) === (string) get_post_meta( $post_id, '_wanderdu_seo_social_image_id', true ), 'Social image attachment ID was not saved.' );

            $_POST = array(
                'wanderdu_seo_nonce' => wp_create_nonce( 'wanderdu_seo_save' ),
                'wanderdu_seo_title' => '',
                'wanderdu_seo_description' => '',
                'wanderdu_seo_focus_keyword' => '',
                'wanderdu_seo_canonical_url' => '',
                'wanderdu_seo_noindex' => '',
            );
            call_user_func( 'Wanderdu\\SEO\\save_editor_meta', $post_id );
            foreach ( $keys as $key ) {
                wanderdu_seo_test_assert( ! metadata_exists( 'post', $post_id, $key ), 'Empty editor field did not delete ' . $key . '.' );
            }
        } elseif ( 'editor-invalid-nonce' === $case ) {
            $_POST = array(
                'wanderdu_seo_nonce' => 'invalid',
                'wanderdu_seo_title' => 'Must not be saved',
            );
            call_user_func( 'Wanderdu\\SEO\\save_editor_meta', $post_id );
            wanderdu_seo_test_assert(
                $snapshot['_wanderdu_seo_title'] === ( metadata_exists( 'post', $post_id, '_wanderdu_seo_title' )
                    ? array( true, get_post_meta( $post_id, '_wanderdu_seo_title', true ) )
                    : array( false, null ) ),
                'Invalid nonce changed the SEO title.'
            );
        } else {
            wp_set_current_user( 0 );
            $_POST = array(
                'wanderdu_seo_nonce' => wp_create_nonce( 'wanderdu_seo_save' ),
                'wanderdu_seo_title' => 'Must not be saved',
            );
            call_user_func( 'Wanderdu\\SEO\\save_editor_meta', $post_id );
            wanderdu_seo_test_assert(
                $snapshot['_wanderdu_seo_title'] === ( metadata_exists( 'post', $post_id, '_wanderdu_seo_title' )
                    ? array( true, get_post_meta( $post_id, '_wanderdu_seo_title', true ) )
                    : array( false, null ) ),
                'User without edit capability changed the SEO title.'
            );
        }
    } finally {
        wanderdu_seo_test_restore_meta( $post_id, $snapshot );
        $_POST = array();
        wp_set_current_user( $old_user );
    }
    echo "OK\n";
    return;
}


if ( 'social-image' === $case ) {
    $post = get_post( 1 );
    wanderdu_seo_test_assert( $post instanceof WP_Post, 'Test post ID 1 must be a standard post.' );
    $key = '_wanderdu_seo_social_image_id';
    $snapshot = wanderdu_seo_test_meta_snapshot( $post->ID, array( $key ) );
    $featured = (int) get_post_thumbnail_id( $post );
    try {
        wanderdu_seo_test_assert( 0 === \Wanderdu\SEO\sanitize_social_image_id( 0 ), 'Empty social image ID should clear the override.' );
        if ( $featured ) {
            wanderdu_seo_test_assert( $featured === \Wanderdu\SEO\sanitize_social_image_id( $featured ), 'A valid image attachment was rejected.' );
            update_post_meta( $post->ID, $key, $featured );
            wanderdu_seo_test_assert( $featured === \Wanderdu\SEO\social_image_id( $post ), 'Custom social image was not selected.' );
        }
        delete_post_meta( $post->ID, $key );
        wanderdu_seo_test_assert( $featured === \Wanderdu\SEO\social_image_id( $post ), 'Featured-image fallback was not restored.' );
    } finally {
        wanderdu_seo_test_restore_meta( $post->ID, $snapshot );
    }
    echo "OK\\n";
    return;
}

if ( 'rest-canonical-sanitizer' === $case ) {
    wanderdu_seo_test_assert( 'https://example.com/canonical/' === \Wanderdu\SEO\sanitize_canonical_url( 'https://example.com/canonical/' ), 'Valid HTTPS canonical URL was rejected.' );
    wanderdu_seo_test_assert( 'http://example.com/canonical' === \Wanderdu\SEO\sanitize_canonical_url( 'http://example.com/canonical' ), 'Valid HTTP canonical URL was rejected.' );
    foreach ( array( 'javascript:alert(1)', '/relative/path/', 'https://user:pass@example.com/' ) as $invalid ) {
        wanderdu_seo_test_assert( '' === \Wanderdu\SEO\sanitize_canonical_url( $invalid ), 'Invalid canonical URL was accepted: ' . $invalid );
    }
    echo "OK\n";
    return;
}

if ( 'rest-canonical' === $case ) {
    $post_id = 1;
    $key = '_wanderdu_seo_canonical_url';
    $snapshot = wanderdu_seo_test_meta_snapshot( $post_id, array( $key ) );
    $post = get_post( $post_id );
    wanderdu_seo_test_assert( $post && 'post' === $post->post_type, 'Test post ID 1 must be a standard post.' );
    $old_user = get_current_user_id();
    try {
        wp_set_current_user( (int) $post->post_author );
        wanderdu_seo_test_assert( current_user_can( 'edit_post', $post_id ), 'Test user cannot edit post 1.' );
        $request = new \WP_REST_Request( 'POST', '/wp/v2/posts/' . $post_id );
        $request->set_param( 'meta', array( $key => 'https://example.com/rest-canonical/' ) );
        $response = rest_do_request( $request );
        wanderdu_seo_test_assert( ! is_wp_error( $response ) && 200 === $response->get_status(), 'REST API rejected a valid canonical URL.' );
        wanderdu_seo_test_assert( 'https://example.com/rest-canonical/' === get_post_meta( $post_id, $key, true ), 'REST API did not save the valid canonical URL.' );

        $request = new \WP_REST_Request( 'POST', '/wp/v2/posts/' . $post_id );
        $request->set_param( 'meta', array( $key => 'javascript:alert(1)' ) );
        $response = rest_do_request( $request );
        wanderdu_seo_test_assert( ! is_wp_error( $response ) && 200 === $response->get_status(), 'REST API request failed unexpectedly for a sanitized invalid URL.' );
        wanderdu_seo_test_assert( '' === get_post_meta( $post_id, $key, true ), 'REST API persisted an invalid canonical URL.' );
    } finally {
        wanderdu_seo_test_restore_meta( $post_id, $snapshot );
        wp_set_current_user( $old_user );
    }
    echo "OK\n";
    return;
}

if ( 'schema-article' === $case ) {
    $post = get_post( 1 );
    wanderdu_seo_test_assert( $post instanceof WP_Post && 'post' === $post->post_type, 'Test post ID 1 must be a standard post.' );
    $data = \Wanderdu\SEO\metadata( $post );
    ob_start();
    \Wanderdu\SEO\schema( $data, $post );
    $html = ob_get_clean();
    preg_match( '~<script type="application/ld\\+json">(.*?)</script>~s', $html, $matches );
    $json = json_decode( $matches[1] ?? '', true );
    $author_url = get_author_posts_url( (int) $post->post_author );
    wanderdu_seo_test_assert( is_array( $json ), 'BlogPosting JSON-LD is not valid JSON.' );
    wanderdu_seo_test_assert( 'BlogPosting' === ( $json['@type'] ?? '' ), 'Structured data type must be BlogPosting.' );
    wanderdu_seo_test_assert( $data['canonical'] === ( $json['url'] ?? '' ), 'BlogPosting URL must use the canonical URL.' );
    wanderdu_seo_test_assert(
        'WebPage' === ( $json['mainEntityOfPage']['@type'] ?? '' )
        && $data['canonical'] === ( $json['mainEntityOfPage']['@id'] ?? '' ),
        'mainEntityOfPage must identify the canonical WebPage.'
    );
    wanderdu_seo_test_assert( ! empty( $json['author']['name'] ) && $author_url === ( $json['author']['url'] ?? '' ), 'Author name and profile URL must be present.' );
    wanderdu_seo_test_assert( ! empty( $json['publisher']['name'] ) && ! empty( $json['publisher']['@id'] ), 'Publisher organization identity must be present.' );
    wanderdu_seo_test_assert( ! empty( $json['datePublished'] ) && ! empty( $json['dateModified'] ), 'Publication and modification dates must be present.' );
    wanderdu_seo_test_assert( ! empty( $json['inLanguage'] ) && false === strpos( $json['inLanguage'], '_' ), 'Language must be present.' );
    echo "OK\\n";
    return;
}

if ( 'canonical' === $case ) {
    $post_id = 1;
    $key = '_wanderdu_seo_canonical_url';
    $snapshot = wanderdu_seo_test_meta_snapshot( $post_id, array( $key ) );
    $post = get_post( $post_id );
    wanderdu_seo_test_assert( $post && 'post' === $post->post_type, 'Test post ID 1 must be a standard post.' );
    try {
        $custom = 'https://example.com/canonical-target/';
        update_post_meta( $post_id, $key, $custom );
        $data = \Wanderdu\SEO\metadata( $post );
        wanderdu_seo_test_assert( $custom === $data['canonical'], 'Custom canonical URL was not used in metadata.' );
        wanderdu_seo_test_assert( $custom === \Wanderdu\SEO\filter_canonical_url( get_permalink( $post ), $post ), 'WordPress Core canonical filter does not use the custom canonical URL.' );
        ob_start();
        \Wanderdu\SEO\social( $data );
        \Wanderdu\SEO\schema( $data, $post );
        $html = ob_get_clean();
        wanderdu_seo_test_assert( false !== strpos( $html, 'property="og:url" content="' . $custom . '"' ), 'Open Graph URL does not use the canonical URL.' );
        wanderdu_seo_test_assert( false !== strpos( $html, '"mainEntityOfPage":{"@type":"WebPage","@id":"' . $custom . '"}' ), 'BlogPosting mainEntityOfPage does not use the canonical URL.' );
        delete_post_meta( $post_id, $key );
        wanderdu_seo_test_assert( get_permalink( $post ) === \Wanderdu\SEO\canonical_url( $post ), 'Canonical fallback does not use the WordPress permalink.' );
    } finally {
        wanderdu_seo_test_restore_meta( $post_id, $snapshot );
    }
    echo "OK\n";
    return;
}

if ( 'robots-noindex' === $case ) {
    global $wp_query;
    $wp_query = new WP_Query( array( 'p' => 1, 'post_type' => 'post' ) );
    $post = $wp_query->get_queried_object();
    wanderdu_seo_test_assert( $post instanceof WP_Post, 'Test post ID 1 must be a standard post.' );
    $snapshot = wanderdu_seo_test_meta_snapshot( $post->ID, array( '_wanderdu_seo_noindex' ) );
    try {
        delete_post_meta( $post->ID, '_wanderdu_seo_noindex' );
        $default = \Wanderdu\SEO\filter_robots( array( 'index' => true, 'follow' => true ) );
        wanderdu_seo_test_assert( ! isset( $default['noindex'] ) && ! empty( $default['index'] ) && ! empty( $default['follow'] ), 'Default robots behavior must remain index,follow.' );
        update_post_meta( $post->ID, '_wanderdu_seo_noindex', '1' );
        $marked = \Wanderdu\SEO\filter_robots( array( 'index' => true, 'follow' => true ) );
        wanderdu_seo_test_assert( ! isset( $marked['index'] ) && ! empty( $marked['noindex'] ) && ! empty( $marked['follow'] ), 'Noindex must not disable follow.' );
    } finally {
        wanderdu_seo_test_restore_meta( $post->ID, $snapshot );
    }
    echo "OK\n";
    return;
}

if ( in_array( $case, array( 'ability-update', 'ability-invalid-social-image', 'ability-forbidden' ), true ) ) {
    $post_id = 1;
    $keys = array( '_wanderdu_seo_title', '_wanderdu_seo_description', '_wanderdu_seo_focus_keyword', '_wanderdu_seo_canonical_url', '_wanderdu_seo_noindex', '_wanderdu_seo_social_image_id' );
    $snapshot = wanderdu_seo_test_meta_snapshot( $post_id, $keys );
    $post = get_post( $post_id );
    wanderdu_seo_test_assert( $post && 'post' === $post->post_type, 'Test post ID 1 must be a standard post.' );
    $old_user = get_current_user_id();
    $attachment_id = 0;

    try {
        if ( 'ability-forbidden' === $case ) {
            wp_set_current_user( 0 );
            $result = \Wanderdu\SEO\get_post_seo_ability( array( 'post_id' => $post_id ) );
            wanderdu_seo_test_assert( is_wp_error( $result ) && 'wanderdu_seo_forbidden' === $result->get_error_code(), 'Read ability did not reject a user without edit_post capability.' );
            $result = \Wanderdu\SEO\update_post_seo_ability( array( 'post_id' => $post_id, 'seo_title' => 'Must not be saved' ) );
            wanderdu_seo_test_assert( is_wp_error( $result ) && 'wanderdu_seo_forbidden' === $result->get_error_code(), 'Update ability did not reject a user without edit_post capability.' );
            $listed = \Wanderdu\SEO\list_posts_seo_ability( array( 'post_status' => get_post_status( $post_id ), 'per_page' => 50 ) );
            wanderdu_seo_test_assert(
                ! is_wp_error( $listed ) && 0 === count( $listed['items'] ),
                'List ability returned a post the current user cannot edit.'
            );
        } else {
            wp_set_current_user( (int) $post->post_author );
            wanderdu_seo_test_assert( current_user_can( 'edit_post', $post_id ), 'Test user cannot edit post 1.' );

            if ( 'ability-update' === $case ) {
                update_post_meta( $post_id, '_wanderdu_seo_title', 'Existing title' );
                update_post_meta( $post_id, '_wanderdu_seo_description', 'Keep this description' );
                $attachment_id = wp_insert_post( array(
                    'post_type'      => 'attachment',
                    'post_status'    => 'inherit',
                    'post_mime_type' => 'image/jpeg',
                    'post_title'     => 'SEO smoke test image',
                ), true );
                wanderdu_seo_test_assert( ! is_wp_error( $attachment_id ) && $attachment_id, 'Could not create temporary image attachment.' );
                wanderdu_seo_test_assert( wp_attachment_is_image( $attachment_id ), 'Temporary attachment is not recognized as an image.' );

                $result = \Wanderdu\SEO\update_post_seo_ability( array(
                    'post_id'         => $post_id,
                    'seo_title'       => 'Updated title',
                    'noindex'         => true,
                    'social_image_id' => $attachment_id,
                ) );
                wanderdu_seo_test_assert( ! is_wp_error( $result ), 'Valid multi-field Ability update failed.' );
                wanderdu_seo_test_assert( 'Updated title' === get_post_meta( $post_id, '_wanderdu_seo_title', true ), 'SEO title was not updated.' );
                wanderdu_seo_test_assert( 'Keep this description' === get_post_meta( $post_id, '_wanderdu_seo_description', true ), 'An omitted description field was changed.' );
                wanderdu_seo_test_assert( '1' === get_post_meta( $post_id, '_wanderdu_seo_noindex', true ), 'Noindex was not saved.' );
                wanderdu_seo_test_assert( (string) $attachment_id === get_post_meta( $post_id, '_wanderdu_seo_social_image_id', true ), 'Social image attachment ID was not saved.' );

                $result = \Wanderdu\SEO\update_post_seo_ability( array( 'post_id' => $post_id, 'seo_title' => '' ) );
                wanderdu_seo_test_assert( ! is_wp_error( $result ), 'Explicitly clearing an SEO title failed.' );
                wanderdu_seo_test_assert( ! metadata_exists( 'post', $post_id, '_wanderdu_seo_title' ), 'Explicitly empty SEO title was not cleared.' );
                wanderdu_seo_test_assert( 'Keep this description' === get_post_meta( $post_id, '_wanderdu_seo_description', true ), 'Clearing one field changed an omitted field.' );
            } else {
                $result = \Wanderdu\SEO\update_post_seo_ability( array(
                    'post_id'         => $post_id,
                    'seo_title'       => 'Must not be partially saved',
                    'social_image_id' => 99999999,
                ) );
                wanderdu_seo_test_assert( is_wp_error( $result ) && 'wanderdu_seo_invalid_social_image' === $result->get_error_code(), 'Invalid social image did not return the expected error.' );
                wanderdu_seo_test_assert(
                    $snapshot['_wanderdu_seo_title'] === ( metadata_exists( 'post', $post_id, '_wanderdu_seo_title' )
                        ? array( true, get_post_meta( $post_id, '_wanderdu_seo_title', true ) )
                        : array( false, null ) ),
                    'An earlier field was written before the invalid social image was rejected.'
                );
            }
        }
    } finally {
        wanderdu_seo_test_restore_meta( $post_id, $snapshot );
        if ( $attachment_id && ! is_wp_error( $attachment_id ) ) {
            wp_delete_attachment( $attachment_id, true );
        }
        wp_set_current_user( $old_user );
    }
    echo "OK\n";
    return;
}

if ( 'ability-invalid-canonical' === $case ) {
    $post_id = 1;
    $keys = array( '_wanderdu_seo_title', '_wanderdu_seo_canonical_url' );
    $snapshot = wanderdu_seo_test_meta_snapshot( $post_id, $keys );
    $post = get_post( $post_id );
    wanderdu_seo_test_assert( $post && 'post' === $post->post_type, 'Test post ID 1 must be a standard post.' );
    $old_user = get_current_user_id();
    try {
        wp_set_current_user( (int) $post->post_author );
        wanderdu_seo_test_assert( current_user_can( 'edit_post', $post_id ), 'Test user cannot edit post 1.' );
        $result = \Wanderdu\SEO\update_post_seo_ability( array(
            'post_id' => $post_id,
            'seo_title' => 'Must not be partially saved',
            'canonical_url' => 'javascript:alert(1)',
        ) );
        wanderdu_seo_test_assert( is_wp_error( $result ) && 'wanderdu_seo_invalid_canonical' === $result->get_error_code(), 'Invalid canonical URL did not return the expected error.' );
        wanderdu_seo_test_assert(
            $snapshot['_wanderdu_seo_title'] === ( metadata_exists( 'post', $post_id, '_wanderdu_seo_title' )
                ? array( true, get_post_meta( $post_id, '_wanderdu_seo_title', true ) )
                : array( false, null ) ),
            'An earlier field was written before the invalid canonical URL was rejected.'
        );
    } finally {
        wanderdu_seo_test_restore_meta( $post_id, $snapshot );
        wp_set_current_user( $old_user );
    }
    echo "OK\n";
    return;
}

global $wp_query;
$wp_query = new WP_Query( array( 'p' => 1, 'post_type' => 'post' ) );
$sample = clone $wp_query->get_queried_object();
$wp_query->queried_object = $sample;
$sample->post_title = 'Tokio &amp; „Angkor“';
$sample->post_excerpt = '<b>Ein Test</b> &amp; &lt;/script&gt;';
if ( 'password' === $case ) {
    $sample->post_password = 'protected';
} elseif ( 'conflict' === $case ) {
    define( 'WPSEO_VERSION', 'test' );
} elseif ( 'fallback' === $case ) {
    $sample->post_excerpt = '';
    $sample->post_content = '<!-- wp:paragraph --><p>Dieser Absatz enthält eine längere Beschreibung und sollte automatisch als Vorschau dienen.</p><!-- /wp:paragraph -->';
}
ob_start();
call_user_func( 'Wanderdu\\SEO\\render_head' );
call_user_func( 'Wanderdu\\SEO\\render_head' );
$html = ob_get_clean();
if ( in_array( $case, array( 'password', 'conflict' ), true ) ) {
    wanderdu_seo_test_assert( '' === $html, 'Unexpected metadata.' );
} else {
    preg_match( '~<script type="application/ld\\+json">(.*?)</script>~s', $html, $matches );
    $schema = json_decode( $matches[1] ?? '', true );
    $expected = 'fallback' === $case ? 'Dieser Absatz' : 'Ein Test & </script>';
    wanderdu_seo_test_assert(
        1 === substr_count( $html, 'name="description"' )
        && 1 === substr_count( $html, '</script>' )
        && false !== strpos( $html, 'property="og:title"' )
        && false !== strpos( $html, 'name="twitter:card"' )
        && 'BlogPosting' === ( $schema['@type'] ?? '' )
        && 'Tokio & „Angkor“' === ( $schema['headline'] ?? '' )
        && 0 === strpos( $schema['description'] ?? '', $expected ),
        'Invalid metadata.'
    );
}
echo "OK\n";
