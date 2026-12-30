<?php
// Run only in a disposable WordPress site. No changes to stored posts.
defined( 'ABSPATH' ) || exit;
$case = $args[0] ?? $_GET['case'] ?? 'regular';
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
Wanderdu\SEO\render_head();
Wanderdu\SEO\render_head();
$html = ob_get_clean();
if ( in_array( $case, array( 'password', 'conflict' ), true ) ) {
    if ( '' !== $html ) {
        throw new RuntimeException( 'Unexpected metadata.' );
    }
} else {
    preg_match( '~<script type="application/ld\\+json">(.*?)</script>~s', $html, $matches );
    $schema = json_decode( $matches[1] ?? '', true );
    $expected = 'fallback' === $case ? 'Dieser Absatz' : 'Ein Test & </script>';
    if ( 1 !== substr_count( $html, 'name="description"' )
        || 1 !== substr_count( $html, '</script>' )
        || false === strpos( $html, 'property="og:title"' )
        || false === strpos( $html, 'name="twitter:card"' )
        || 'BlogPosting' !== ( $schema['@type'] ?? '' )
        || 'Tokio & „Angkor“' !== ( $schema['headline'] ?? '' )
        || 0 !== strpos( $schema['description'] ?? '', $expected ) ) {
        throw new RuntimeException( 'Invalid metadata.' );
    }
}
echo "OK\n";
