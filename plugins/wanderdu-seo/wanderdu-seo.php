<?php
/**
 * Plugin Name: Wander Dude SEO
 * Description: SEO-Titel, Meta-Beschreibung, Open Graph, X Cards und BlogPosting für WordPress-Beiträge.
 * Version: 1.0.2
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author: Wander Dude
 * License: GPL-2.0-or-later
 * Update URI: https://github.com/MartinaEchtenbruck/WordPress-Plugins/tree/main/plugins/wanderdu-seo
 */
namespace Wanderdu\SEO;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/metadata.php';
require_once __DIR__ . '/includes/social.php';
require_once __DIR__ . '/includes/schema.php';
require_once __DIR__ . '/includes/editor.php';
require_once __DIR__ . '/includes/abilities.php';

function eligible_post( $post ) {
    return $post instanceof \WP_Post
        && 'post' === $post->post_type
        && 'publish' === $post->post_status
        && '' === $post->post_password
        && ! is_preview()
        && ! is_feed()
        && ! is_embed()
        && ! is_paged()
        && ! defined( 'WPSEO_VERSION' )
        && ! defined( 'RANK_MATH_VERSION' )
        && ! defined( 'THE_SEO_FRAMEWORK_VERSION' )
        && ! defined( 'AIOSEO_VERSION' )
        && ! defined( 'SEOPRESS_VERSION' )
        && apply_filters( 'wanderdu_seo_enabled', true, $post );
}

function render_head() {
    static $done = false;
    if ( $done || is_admin() || ! is_singular( 'post' ) || is_feed() || is_preview()
        || is_embed() || is_trackback() || is_paged() || get_query_var( 'page' ) > 1 ) {
        return;
    }
    $post = get_queried_object();
    if ( ! eligible_post( $post ) ) {
        return;
    }
    $data = metadata( $post );
    if ( ! $data['title'] || ! $data['url'] ) {
        return;
    }
    $done = true;
    meta_tag( 'description', $data['description'] );
    social( $data );
    schema( $data, $post );
}

/**
 * Use the optional editorial canonical URL on eligible single posts.
 *
 * @param string  $canonical_url Core canonical URL.
 * @param WP_Post $post Post object.
 * @return string
 */
function filter_canonical_url( $canonical_url, $post ) {
    if ( ! eligible_post( $post ) ) {
        return $canonical_url;
    }
    return canonical_url( $post );
}

/**
 * Add noindex only when a post has been explicitly marked by an editor.
 * The default remains WordPress' normal index/follow behavior.
 *
 * @param array $robots Robots directives.
 * @return array
 */
function filter_robots( $robots ) {
    if ( ! is_singular( 'post' ) ) {
        return $robots;
    }
    $post = get_queried_object();
    if ( eligible_post( $post ) && is_noindex( $post ) ) {
        $robots['noindex'] = true;
        unset( $robots['index'] );
    }
    return $robots;
}

function document_title( $title ) {
    if ( is_admin() || ! is_singular( 'post' ) ) {
        return $title;
    }
    $post = get_queried_object();
    if ( ! eligible_post( $post ) ) {
        return $title;
    }
    $custom = trim( (string) get_post_meta( $post->ID, '_wanderdu_seo_title', true ) );
    return '' !== $custom ? $custom : $title;
}

add_filter( 'pre_get_document_title', __NAMESPACE__ . '\\document_title', 20 );
add_filter( 'get_canonical_url', __NAMESPACE__ . '\\filter_canonical_url', 10, 2 );
add_filter( 'wp_robots', __NAMESPACE__ . '\\filter_robots', 20 );
add_action( 'wp_head', __NAMESPACE__ . '\\render_head', 5 );
