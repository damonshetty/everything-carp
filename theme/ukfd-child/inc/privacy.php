<?php
/**
 * 1.5.31 (LEGAL-PAGES): keep the site free of non-essential cookies / browser storage, so no cookie banner is needed
 * (ICO "Guidance on the use of storage and access technologies", final 29 Apr 2026).
 *
 * - GeoDirectory's "recently viewed" script writes the list of venues you looked at to localStorage (gd_recently_viewed)
 *   on every venue page. The site never shows a "recently viewed" widget, so this storage served no purpose: removed.
 * - GeoDirectory sets a _gd_logged_out_post_author cookie on the Add a venue page for signed-out visitors (for guest
 *   submissions). Guests cannot submit here (inc/account.php asks them to sign in), so the cookie is not set.
 * - The Privacy page button ([data-uf-stats-optout], assets/js/ukfd.js) stores localStorage "ukfd-stats-optout".
 *   Only the cookieless daily counter in mu-plugins/ukfd-stats.php reads that key. The consent banner
 *   (mu-plugins/ukfd-iawp-privacy.php) does not, and the button does not switch off Independent Analytics or Google Analytics.
 */
defined( 'ABSPATH' ) || exit;

/* Drop GeoDirectory's recently-viewed inline script (attached to the 'geodir' handle). */
add_action( 'wp_print_scripts', function () {
	$s = wp_scripts();
	if ( empty( $s->registered['geodir'] ) || empty( $s->registered['geodir']->extra['after'] ) ) {
		return;
	}
	$s->registered['geodir']->extra['after'] = array_values( array_filter( (array) $s->registered['geodir']->extra['after'], function ( $js ) {
		return false === strpos( (string) $js, 'gd_recently_viewed' );
	} ) );
}, 1 );

/* No guest-author cookie: guests cannot submit venues on this site. */
add_action( 'init', function () {
	if ( class_exists( 'GeoDir_Post_Data' ) ) {
		remove_action( 'pre_get_posts', array( 'GeoDir_Post_Data', 'setup_guest_cookie' ), 1 );
	}
}, 99 );
