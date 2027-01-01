<?php
namespace Wanderdu\\SEO;

defined( 'ABSPATH' ) || exit;

/**
 * Output BlogPosting structured data for the current post.
 *
 * @param array   $d    Resolved SEO metadata.
 * @param WP_Post $post Current post.
 */
function schema( $d, $post ) {
    $canonical = ! empty( $d['canonical'] ) ? $d['canonical'] : $d['url'];
    $json = array(
        '@context'         => 'https://schema.org',
        '@type'            => 'BlogPosting',
        '@id'              => $canonical . '#article',
        'url'              => $canonical,
        'mainEntityOfPage' => array(
            '@type' => 'WebPage',
            '@id'   => $canonical,
        ),
        'headline'         => plain( $post->post_title ),
        'description'      => $d['description'],
        'datePublished'    => $d['published'],
        'dateModified'     => $d['modified'],
        'inLanguage'       => str_replace( '_', '-', $d['language'] ),
    );

    $author_id = (int) $post->post_author;
    $author    = plain( get_the_author_meta( 'display_name', $author_id ) );
    if ( $author ) {
        $json['author'] = array(
            '@type' => 'Person',
            'name'  => $author,
            'url'   => esc_url_raw( get_author_posts_url( $author_id ) ),
        );
    }

    if ( $d['site'] ) {
        $json['publisher'] = array(
            '@type' => 'Organization',
            '@id'   => home_url( '/#organization' ),
            'name'  => $d['site'],
        );
        $logo_id = (int) get_theme_mod( 'custom_logo' );
        $logo    = $logo_id ? wp_get_attachment_image_url( $logo_id, 'full' ) : false;
        if ( $logo ) {
            $json['publisher']['logo'] = array(
                '@type' => 'ImageObject',
                'url'   => $logo,
            );
        }
    }

    if ( ! empty( $d['image'][0] ) ) {
        $json['image'] = $d['image'][0];
    }


    foreach ( array( 'category' => 'articleSection', 'post_tag' => 'keywords' ) as $tax => $key ) {
        $terms = get_the_terms( $post, $tax );
        if ( is_array( $terms ) ) {
            $json[ $key ] = array_map( __NAMESPACE__ . '\\\\plain', wp_list_pluck( $terms, 'name' ) );
        }
    }

    $encoded = wp_json_encode( array_filter( $json ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
    if ( false !== $encoded ) {
        echo '<script type="application/ld+json">' . $encoded . "</script>\\n";
    }
}
