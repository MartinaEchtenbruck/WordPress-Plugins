<?php
/**
 * Plugin Name: Wander Dude SEO
 * Description: Meta-Beschreibung, Open Graph, X Cards und BlogPosting aus WordPress-Beiträgen.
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

function render_head() {
    static $done = false;
    if ( $done || is_admin() || ! is_singular( 'post' ) || is_feed() || is_preview()
        || is_embed() || is_trackback() || is_paged() || get_query_var( 'page' ) > 1 ) {
        return;
    }
    $post = get_queried_object();
    if ( ! ( $post instanceof \WP_Post ) || 'publish' !== $post->post_status || '' !== $post->post_password ) {
        return;
    }
    if ( defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'THE_SEO_FRAMEWORK_VERSION' )
        || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' )
        || ! apply_filters( 'wanderdu_seo_enabled', true, $post ) ) {
        return;
    }
    $done = true;
    $data = metadata( $post );
    if ( ! $data['title'] || ! $data['url'] ) {
        return;
    }
    meta_tag( 'description', $data['description'] );
    social( $data );
    schema( $data, $post );
}

add_action( 'wp_head', __NAMESPACE__ . '\\render_head', 5 );
