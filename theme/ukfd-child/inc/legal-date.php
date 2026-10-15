<?php
/**
 * 1.5.96 LEGAL-DATE (approved by Damon): automatic "Last updated: 16 October 2026" line just under the title on legal pages,
 * from the page's own post_modified date, so it only moves when the page itself is edited. Skipped when the content
 * already has a typed "Last updated" line. Theme code only; page content untouched.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function ukfd_legal_date_slugs() {
	return apply_filters( 'ukfd_legal_date_slugs', array( 'disclaimer', 'terms-and-conditions', 'privacy-policy', 'privacy', 'about' ) );
}

add_filter( 'the_content', function ( $content ) {
	if ( is_admin() || ! is_singular( 'page' ) || ! in_the_loop() || ! is_main_query() ) { return $content; }
	$post = get_post();
	if ( ! $post || ! in_array( $post->post_name, ukfd_legal_date_slugs(), true ) ) { return $content; }
	if ( false !== stripos( wp_strip_all_tags( $content ), 'last updated' ) ) { return $content; }
	$ts = get_post_modified_time( 'U', false, $post );
	if ( ! $ts ) { return $content; }
	$line = '<p class="ec-last-updated"><time datetime="' . esc_attr( get_post_modified_time( 'Y-m-d', false, $post ) ) . '">Last updated: ' . esc_html( wp_date( 'j F Y', $ts ) ) . '</time></p>';
	return $line . $content;
}, 5 );

add_action( 'wp_head', function () {
	if ( ! is_singular( 'page' ) ) { return; }
	$post = get_post();
	if ( ! $post || ! in_array( $post->post_name, ukfd_legal_date_slugs(), true ) ) { return; }
	echo '<style>.ec-last-updated{font-size:.875rem;color:#6b7280;margin:-.25rem 0 1.25rem}</style>' . "\n";
} );
