<?php
/**
 * 1.6.37 SAVE (mockup approved by Damon 25 Oct 2026, local only until he says yes):
 * - Save (heart) for signed-in visitors is kept on their account, in GeoDirectory's own favourites
 *   (user meta gd_user_favourite_post via GeoDir_User::add_fav / remove_fav), so it follows them across devices.
 * - Signed-out visitors who tap Save get a small prompt: create a free account or sign in
 *   (with a "save on this device only" fallback that keeps the old browser-only save).
 * - Pages stay cache-safe: the HTML is the same for everyone; the script asks admin-ajax for the
 *   signed-in list only when the body has WordPress's own "logged-in" class (WP Super Cache never caches those).
 * - Newsletter box (existing 1.5.81 double opt-in form) also under Nearby venues on venue pages and under guides.
 */
defined( 'ABSPATH' ) || exit;

/** Published, listed venue the visitor may save. */
function ukfd_sv_ok_id( $id ) {
	$id = (int) $id;
	return $id > 0 && 'gd_place' === get_post_type( $id ) && 'publish' === get_post_status( $id );
}
function ukfd_sv_ids( $uid ) {
	$f = class_exists( 'GeoDir_User' ) ? GeoDir_User::get_user_favs( $uid ) : get_user_meta( $uid, 'gd_user_favourite_post', true );
	return array_values( array_unique( array_filter( array_map( 'intval', is_array( $f ) ? $f : array() ), 'ukfd_sv_ok_id' ) ) );
}
function ukfd_sv_set( $uid, $id, $on ) {
	if ( class_exists( 'GeoDir_User' ) ) {
		return $on ? GeoDir_User::add_fav( $id, $uid ) : GeoDir_User::remove_fav( $id, $uid );
	}
	$f = ukfd_sv_ids( $uid );
	$f = $on ? array_values( array_unique( array_merge( $f, array( $id ) ) ) ) : array_values( array_diff( $f, array( $id ) ) );
	return update_user_meta( $uid, 'gd_user_favourite_post', $f );
}

/* State: signed-out gets {in:false}; signed-in gets the list + a nonce for changes. */
add_action( 'wp_ajax_nopriv_ukfd_sv_state', function () { wp_send_json( array( 'in' => false ) ); } );
add_action( 'wp_ajax_ukfd_sv_state', function () {
	nocache_headers();
	wp_send_json( array( 'in' => true, 'ids' => ukfd_sv_ids( get_current_user_id() ), 'n' => wp_create_nonce( 'ukfd_sv' ) ) );
} );
/* Change: add / remove one, or merge device saves (ids=1,2,3) after signing in. */
add_action( 'wp_ajax_ukfd_sv_set', function () {
	check_ajax_referer( 'ukfd_sv', 'n' );
	$uid = get_current_user_id();
	$ids = array_slice( array_filter( array_map( 'intval', explode( ',', (string) wp_unslash( $_POST['ids'] ?? '' ) ) ), 'ukfd_sv_ok_id' ), 0, 200 );
	$on  = ! empty( $_POST['on'] );
	foreach ( $ids as $id ) { ukfd_sv_set( $uid, $id, $on ); }
	wp_send_json( array( 'ids' => ukfd_sv_ids( $uid ) ) );
} );

/** Prompt texts + links, read by ukfd.js (same for everyone, so cached pages stay identical). */
add_action( 'wp_enqueue_scripts', function () {
	if ( ! function_exists( 'ukfd_acct_url' ) ) { return; }
	wp_localize_script( 'ukfd', 'UKFDSV', array(
		'ajax' => admin_url( 'admin-ajax.php' ),
		'reg'  => ukfd_acct_url( 'register' ),
		'in'   => ukfd_acct_url( 'signin' ),
	) );
}, 21 );

/** Newsletter box (existing form) for venue pages and guides; empty until the newsletter is switched on. */
function ukfd_sv_nl_box( $where, $h = 'Get new venues and fishing news by email' ) {
	if ( ! function_exists( 'ukfd_nl_public' ) || ! ukfd_nl_public() ) { return ''; }
	return '<section class="uf-sec uf-nl-inline" aria-labelledby="uf-nlh-' . esc_attr( $where ) . '"><div class="uf-nl-box"><div class="uf-nl-txt"><h2 id="uf-nlh-' . esc_attr( $where ) . '">' . esc_html( $h ) . '</h2><p>A short email now and then: new fisheries on the site, guides and seasonal tips. Free, and you can unsubscribe at any time.</p></div>' . ukfd_nl_form( $where ) . '</div></section>';
}
