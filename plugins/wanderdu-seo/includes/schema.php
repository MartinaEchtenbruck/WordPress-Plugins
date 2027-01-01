<?php
namespace Wanderdu\SEO;

defined( 'ABSPATH' ) || exit;

function schema( $d, $post ) {
    $json = array(
        '@context'         => 'https://schema.org',
        '@type'            => 'BlogPosting',
        '@id'              => ( ! empty( $d['canonical'] ) ? $d['canonical'] : $d['url'] ) . '#article',
        'mainEntityOfPage' => ! empty( $d['canonical'] ) ? $d['canonical'] : $d['url'],
        'headline'         => plain( $post->post_title ),
        'description'      => $d['description'],
        'datePublished'    => $d['published'],
        'dateModified'     => $d['modified'],
        'inLanguage'       => $d['language'],
    );
    $author = plain( get_the_author_meta( 'display_name', $post->post_author ) );
    if ( $author ) {
        $json['author'] = array( '@type' => 'Person', 'name' => $author );
    }
    if ( $d['site'] ) {
        $json['publisher'] = array( '@type' => 'Organization', 'name' => $d['site'] );
        $logo = get_theme_mod( 'custom_logo' );
        $url = $logo ? wp_get_attachment_image_url( $logo, 'full' ) : false;
        if ( $url ) {
            $json['publisher']['logo'] = array( '@type' => 'ImageObject', 'url' => $url );
        }
    }
    if ( $d['image'] ) {
        $json['image'] = $d['image'][0];
    }
    foreach ( array( 'category' => 'articleSection', 'post_tag' => 'keywords' ) as $tax => $key ) {
        $terms = get_the_terms( $post, $tax );
        if ( is_array( $terms ) ) {
            $json[ $key ] = array_map( __NAMESPACE__ . '\\plain', wp_list_pluck( $terms, 'name' ) );
        }
    }
    $encoded = wp_json_encode( array_filter( $json ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
    if ( false !== $encoded ) {
        echo '<script type="application/ld+json">' . $encoded . "</script>\n";
    }
}
