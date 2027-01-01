<?php
namespace Wanderdu\SEO;

defined( 'ABSPATH' ) || exit;

function plain( $html ) {
    $text = wp_strip_all_tags( strip_shortcodes( (string) $html ), true );
    $text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
    return trim( (string) preg_replace( '/[\s\p{Z}]+/u', ' ', $text ) );
}

function description( $post ) {
    $custom = plain( get_post_meta( $post->ID, '_wanderdu_seo_description', true ) );
    if ( '' !== $custom ) {
        return wp_html_excerpt( $custom, 300, '…' );
    }
    $manual = plain( $post->post_excerpt );
    if ( '' !== $manual ) {
        return $manual;
    }
    // Read stored text only. Never run dynamic blocks, shortcodes or the_content.
    $html = preg_replace( '~<(figure|script|style|table|nav|aside|pre|form|blockquote)\b[^>]*>.*?</\1>~is', '', $post->post_content );
    $html = preg_replace( '~<!--.*?-->~s', '', $html );
    preg_match_all( '~<p\b[^>]*>(.*?)</p>~is', wpautop( $html ), $matches );
    foreach ( $matches[1] as $paragraph ) {
        $text = plain( $paragraph );
        if ( preg_match( '/^.{60}/us', $text ) && ! preg_match( '~^(https?://|\[|Inhaltsverzeichnis\b)~iu', $text ) ) {
            return wp_html_excerpt( $text, 165, '…' );
        }
    }
    return '';
}

/**
 * Validate an absolute HTTP(S) canonical URL.
 *
 * @param string $value Candidate URL.
 * @return bool
 */
function is_valid_canonical_url( $value ) {
    $value = trim( (string) $value );
    if ( '' === $value ) {
        return false;
    }
    $url   = esc_url_raw( $value, array( 'http', 'https' ) );
    $parts = $url ? wp_parse_url( $url ) : false;
    return $parts
        && ! empty( $parts['scheme'] )
        && ! empty( $parts['host'] )
        && ! isset( $parts['user'] )
        && ! isset( $parts['pass'] )
        && in_array( strtolower( $parts['scheme'] ), array( 'http', 'https' ), true );
}

/**
 * Sanitize a canonical URL for WordPress post meta and REST updates.
 * Invalid values are rejected by storing an empty value, which restores
 * the normal WordPress permalink fallback.
 *
 * @param mixed $value Candidate URL.
 * @return string
 */
function sanitize_canonical_url( $value ) {
    $value = trim( (string) $value );
    if ( '' === $value ) {
        return '';
    }
    $url = esc_url_raw( $value, array( 'http', 'https' ) );
    return is_valid_canonical_url( $url ) ? $url : '';
}

/**
 * Return a validated canonical URL, falling back to the WordPress permalink.
 *
 * @param WP_Post $post Post object.
 * @return string
 */
function canonical_url( $post ) {
    $custom = trim( (string) get_post_meta( $post->ID, '_wanderdu_seo_canonical_url', true ) );
    if ( is_valid_canonical_url( $custom ) ) {
        return esc_url_raw( $custom, array( 'http', 'https' ) );
    }
    return esc_url_raw( get_permalink( $post ) );
}

/**
 * Whether a post has explicitly been marked noindex.
 *
 * @param WP_Post $post Post object.
 * @return bool
 */
function is_noindex( $post ) {
    return '1' === (string) get_post_meta( $post->ID, '_wanderdu_seo_noindex', true );
}

/**
 * Sanitize a custom social image attachment ID.
 *
 * @param mixed $value Attachment ID.
 * @return int
 */
function sanitize_social_image_id( $value ) {
    $id = absint( $value );
    return $id && wp_attachment_is_image( $id ) ? $id : 0;
}

/**
 * Resolve the custom social image, falling back to the featured image.
 *
 * @param WP_Post $post Post object.
 * @return int
 */
function social_image_id( $post ) {
    $custom = sanitize_social_image_id( get_post_meta( $post->ID, '_wanderdu_seo_social_image_id', true ) );
    return $custom ? $custom : (int) get_post_thumbnail_id( $post );
}

function metadata( $post ) {
    $id = social_image_id( $post );
    $custom_title = plain( get_post_meta( $post->ID, '_wanderdu_seo_title', true ) );
    return array(
        'title'       => '' !== $custom_title ? $custom_title : plain( $post->post_title ),
        'description' => description( $post ),
        'focus_keyword' => plain( get_post_meta( $post->ID, '_wanderdu_seo_focus_keyword', true ) ),
        'url'         => esc_url_raw( get_permalink( $post ) ),
        'canonical'   => canonical_url( $post ),
        'noindex'     => is_noindex( $post ),
        'site'        => plain( get_bloginfo( 'name' ) ),
        'language'    => get_bloginfo( 'language' ),
        'published'   => get_post_time( DATE_W3C, true, $post ),
        'modified'    => get_post_modified_time( DATE_W3C, true, $post ),
        'image'       => $id ? wp_get_attachment_image_src( $id, 'full' ) : false,
        'alt'         => $id ? plain( get_post_meta( $id, '_wp_attachment_image_alt', true ) ) : '',
    );
}

function meta_tag( $name, $value ) {
    if ( '' === (string) $value ) {
        return;
    }
    $attr = preg_match( '/^(og|article):/', $name ) ? 'property' : 'name';
    printf( "<meta %s=\"%s\" content=\"%s\" />\n", $attr, esc_attr( $name ), esc_attr( $value ) );
}
