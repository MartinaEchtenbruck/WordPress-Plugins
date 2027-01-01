<?php
namespace Wanderdu\SEO;

defined( 'ABSPATH' ) || exit;

function social( $d ) {
    meta_tag( 'og:type', 'article' );
    meta_tag( 'og:site_name', $d['site'] );
    meta_tag( 'og:locale', str_replace( '-', '_', $d['language'] ) );
    meta_tag( 'og:url', ! empty( $d['canonical'] ) ? $d['canonical'] : $d['url'] );
    meta_tag( 'og:title', $d['title'] );
    meta_tag( 'og:description', $d['description'] );
    meta_tag( 'article:published_time', $d['published'] );
    meta_tag( 'article:modified_time', $d['modified'] );
    meta_tag( 'twitter:card', $d['image'] ? 'summary_large_image' : 'summary' );
    meta_tag( 'twitter:title', $d['title'] );
    meta_tag( 'twitter:description', $d['description'] );
    if ( $d['image'] ) {
        meta_tag( 'og:image', $d['image'][0] );
        meta_tag( 'og:image:width', $d['image'][1] );
        meta_tag( 'og:image:height', $d['image'][2] );
        meta_tag( 'og:image:alt', $d['alt'] );
        meta_tag( 'twitter:image', $d['image'][0] );
        meta_tag( 'twitter:image:alt', $d['alt'] );
    }
}
