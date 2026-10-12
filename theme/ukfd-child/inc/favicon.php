<?php
/**
 * 1.5.83: gold carp icons (logo-v1, approved by Damon 13 Oct 2026) replace the mascot badge; hard-coded, no DB change.
 * Site icon (approved 29 Sep 2026, step FS): mascot badge from launch/art-drafts/mascot-favicon.png.
 * - assets/icons/favicon.ico (16/32/48, tight face crop so it reads at 16 px), icon-192/512.png, icon-maskable-512.png,
 *   apple-touch-icon.png (180, opaque cream), site.webmanifest. Copies of favicon.ico and apple-touch-icon.png sit in the
 *   docroot because browsers ask for /favicon.ico and /apple-touch-icon.png directly.
 * - site_icon (Settings) is set to the 512 badge too; these tags replace WordPress's resized ones on the front end.
 */
defined( 'ABSPATH' ) || exit;

function ukfd_icon_tags() {
	$u = UKFD_URI . '/assets/icons/';
	$v = '?v=' . UKFD_VER;
	printf( '<link rel="icon" href="%s" sizes="16x16 32x32 48x48">' . "\n", esc_url( $u . 'favicon.ico' . $v ) );
	printf( '<link rel="icon" type="image/png" sizes="32x32" href="%s">' . "\n", esc_url( $u . 'favicon-32.png' . $v ) ); // 1.5.83 gold carp
	printf( '<link rel="icon" type="image/png" sizes="192x192" href="%s">' . "\n", esc_url( $u . 'icon-192.png' . $v ) );
	printf( '<link rel="apple-touch-icon" sizes="180x180" href="%s">' . "\n", esc_url( $u . 'apple-touch-icon.png' . $v ) );
	printf( '<link rel="manifest" href="%s">' . "\n", esc_url( $u . 'site.webmanifest' . $v ) );
	echo '<meta name="theme-color" content="#2f7a4a">' . "\n";
}
add_action( 'init', function () {
	remove_action( 'wp_head', 'wp_site_icon', 99 );
} );
add_action( 'wp_head', 'ukfd_icon_tags', 99 );
