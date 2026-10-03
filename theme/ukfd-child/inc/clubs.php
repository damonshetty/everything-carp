<?php
/**
 * 1.5.28 (CLUB-ALSO): "Also on this membership: X, Y, Z" on club / members-only venue pages.
 *
 * Grouping is strict: two published venues are on the same membership only when BOTH the club's official
 * website host (www. dropped; first path part kept for shared hosts such as sites.google.com / facebook.com)
 * AND the normalised club_or_owner name match. Name normalising only lower-cases, turns "&" into "and",
 * drops punctuation and the words "the"/"and" ("Wigan District AA" = "Wigan & District AA"); a different
 * parenthetical ("Godalming AS (Winkworth Flyfishers)") stays a different group.
 *
 * Left out on purpose (reviewed 3 Oct 2026, see launch/club-also/club-groups-review.csv):
 * - venues that are not club waters (commercial / council / trout fisheries unless club-run members-only);
 * - Syndicate or Residents-only listings, and listings whose notes say they need a supplement, a separate
 *   section or a separate syndicate to fish at all (UKFD_CLUB_SKIP_POSTS);
 * - joint / multi-club or consortium waters (owner names with "consortium", "controlled by", "leased",
 *   " with ", "/"; notes saying the water is shared or jointly run; Chelmer & Blackwater Navigation rows);
 * - operators that sell a separate permit or membership for each water (UKFD_CLUB_SKIP_GROUPS).
 *
 * Built once into a transient (one SQL query for all venues) and rebuilt after any venue save or
 * ukfd_flush_cache(); a page view only reads the cached array and sorts a few rows by distance.
 */

defined( 'ABSPATH' ) || exit;

const UKFD_CLUB_TKEY = 'ukfd_club_groups_v1';

/** Listings a standard club membership does not fully cover (reviewed by hand). post_id => reason. */
function ukfd_club_skip_posts() {
	return array(
		129 => 'Scholes Yard needs a supplement on top of Ramsbottom AA membership',
		348 => 'Devon Road needs a supplement on top of DDAPS membership (listing shared with Presidents Lake)',
		673 => 'Maunsel Ponds: Lake 2 is a separate syndicate water',
		913 => 'Martins Lane Trout Lake: Alliance trout section only (separate membership)',
	);
}

/** Groups left out entirely (keyed "host|normalised name"). */
function ukfd_club_skip_groups() {
	return array(
		'leevalleyfisheries.co.uk|lee valley fisheries (aquamaintain ltd)' => 'Lee Valley Fisheries sells a separate season permit for each water',
		'bluelagoon.org.uk|blue green lagoon'                             => 'Blue Lagoon and Green Lagoon have separate memberships and prices',
		'liverpooldistrictangling.co.uk|liverpool district aa (controlled by newton le willows aa)' => 'Sankey Canal pounds are controlled by another club (Newton-le-Willows AA); membership cover unclear',
	);
}

/** Same club under two spellings on the same official site (reviewed). normalised name => canonical. */
function ukfd_club_aliases() {
	return array(
		'paddock wood angling association' => 'paddock wood angling conservation society',
	);
}

function ukfd_club_host( $u ) {
	$u = trim( (string) $u );
	if ( '' === $u ) {
		return '';
	}
	if ( false === strpos( $u, '//' ) ) {
		$u = 'http://' . $u;
	}
	$p = wp_parse_url( $u );
	$h = preg_replace( '/^www\d?\./', '', strtolower( $p['host'] ?? '' ) );
	if ( in_array( $h, array( 'sites.google.com', 'facebook.com', 'm.facebook.com' ), true ) || '.wixsite.com' === substr( $h, -12 ) ) {
		$seg = array_values( array_filter( explode( '/', (string) ( $p['path'] ?? '' ) ) ) );
		$n   = ( 'sites.google.com' === $h && isset( $seg[0] ) && 'site' === $seg[0] ) ? 2 : 1;
		$h  .= '/' . strtolower( implode( '/', array_slice( $seg, 0, $n ) ) );
	}
	return $h;
}

function ukfd_club_norm( $s ) {
	$s = strtolower( str_replace( array( '&', '’' ), array( ' and ', "'" ), (string) $s ) );
	$s = preg_replace( '/[^a-z0-9() ]/', ' ', $s );
	$s = preg_replace( '/\b(the|and)\b/', ' ', $s );
	$s = trim( preg_replace( '/\s+/', ' ', $s ) );
	$a = ukfd_club_aliases();
	return $a[ $s ] ?? $s;
}

/** Venue is a club water whose page may show the line (and may be listed on other pages). */
function ukfd_club_eligible( $r ) {
	$vt = (string) ( $r['venue_type'] ?? '' );
	if ( ! in_array( $vt, array( 'club_water', 'river_stretch', 'canal_crt', 'trout_fishery' ), true ) ) {
		return false;
	}
	if ( 'club_water' !== $vt && 'members_only' !== ( $r['booking_type'] ?? '' ) ) {
		return false;
	}
	$tags = ',' . str_replace( ', ', ',', (string) ( $r['post_tags'] ?? '' ) ) . ',';
	if ( false !== strpos( $tags, ',Syndicate,' ) || false !== strpos( $tags, ',Residents only,' ) ) {
		return false;
	}
	$own = (string) ( $r['club_or_owner'] ?? '' );
	if ( '' === trim( $own ) || preg_match( '~consortium|controlled by|leased~i', $own ) || preg_match( '~\swith\s|/~i', preg_replace( '/\([^()]*\)/', '', $own ) ) ) {
		return false;
	}
	if ( preg_match( '/chelmer\s*(&|and)\s*blackwater/i', (string) ( $r['post_title'] ?? '' ) ) ) {
		return false;
	}
	if ( preg_match( '/shared with|jointly (run|managed|controlled|leased)|joint water|run jointly/i', ( $r['membership_notes'] ?? '' ) . ' ' . ( $r['price_notes'] ?? '' ) ) ) {
		return false;
	}
	return '' !== ukfd_club_host( $r['website'] ?? '' );
}

/** Short name for the link: drops a trailing "(Club)" part, e.g. "Ackers Pit (Warrington AA)" -> "Ackers Pit". */
function ukfd_club_short( $t ) {
	$s = trim( preg_replace( '/\s*\([^()]*\)\s*$/', '', (string) $t ) );
	return '' !== $s ? $s : (string) $t;
}

function ukfd_club_groups() {
	$c = get_transient( UKFD_CLUB_TKEY );
	if ( is_array( $c ) ) {
		return $c;
	}
	global $wpdb;
	$t    = $wpdb->prefix . 'geodir_gd_place_detail';
	$rows = $wpdb->get_results( "SELECT d.post_id, p.post_title, d.club_or_owner, d.website, d.venue_type, d.booking_type, d.post_tags, d.membership_notes, d.price_notes, d.latitude, d.longitude FROM $t d JOIN {$wpdb->posts} p ON p.ID = d.post_id WHERE p.post_type = 'gd_place' AND p.post_status = 'publish'", ARRAY_A ); // phpcs:ignore
	$skip = ukfd_club_skip_posts();
	$sg   = ukfd_club_skip_groups();
	$g    = array();
	foreach ( (array) $rows as $r ) {
		$id = (int) $r['post_id'];
		if ( isset( $skip[ $id ] ) || ! ukfd_club_eligible( $r ) ) {
			continue;
		}
		$k = ukfd_club_host( $r['website'] ) . '|' . ukfd_club_norm( $r['club_or_owner'] );
		if ( isset( $sg[ $k ] ) ) {
			continue;
		}
		$g[ $k ][ $id ] = array( ukfd_club_short( $r['post_title'] ), (float) $r['latitude'], (float) $r['longitude'] );
	}
	$out = array( 'by' => array(), 'g' => array() );
	$gi  = 0;
	foreach ( $g as $k => $members ) {
		if ( count( $members ) < 2 ) {
			continue;
		}
		_prime_post_caches( array_keys( $members ), false, false );
		foreach ( $members as $id => $m ) {
			$members[ $id ][] = get_permalink( $id );
			$out['by'][ $id ] = $gi;
		}
		$out['g'][ $gi ] = array( 'k' => $k, 'm' => $members );
		$gi++;
	}
	set_transient( UKFD_CLUB_TKEY, $out, 12 * HOUR_IN_SECONDS );
	return $out;
}

function ukfd_club_flush() {
	delete_transient( UKFD_CLUB_TKEY );
}
foreach ( array( 'save_post_gd_place', 'deleted_post', 'trashed_post', 'untrashed_post', 'transition_post_status', 'geodir_post_saved' ) as $ukfd_h ) {
	add_action( $ukfd_h, 'ukfd_club_flush' );
}
unset( $ukfd_h );

/** Other venues on this venue's membership, nearest first: array of [name, url, miles]. */
function ukfd_club_others( $r ) {
	$id = (int) ( $r['post_id'] ?? 0 );
	if ( ! $id || ! ukfd_club_eligible( $r ) ) {
		return array();
	}
	$c = ukfd_club_groups();
	if ( ! isset( $c['by'][ $id ] ) ) {
		return array();
	}
	$lat = (float) $r['latitude'];
	$lng = (float) $r['longitude'];
	$o   = array();
	foreach ( $c['g'][ $c['by'][ $id ] ]['m'] as $oid => $m ) {
		if ( $oid === $id ) {
			continue;
		}
		$dl  = deg2rad( $m[1] - $lat );
		$dn  = deg2rad( $m[2] - $lng );
		$a   = sin( $dl / 2 ) ** 2 + cos( deg2rad( $lat ) ) * cos( deg2rad( $m[1] ) ) * sin( $dn / 2 ) ** 2;
		$o[] = array( $m[0], $m[3], 3958.8 * 2 * atan2( sqrt( $a ), sqrt( 1 - $a ) ) );
	}
	usort( $o, function ( $x, $y ) {
		return $x[2] <=> $y[2];
	} );
	return $o;
}

/** The compact line; '' when the club has no other published venue on the site. */
function ukfd_club_also_html( $r ) {
	$o = ukfd_club_others( $r );
	if ( ! $o ) {
		return '';
	}
	$more = count( $o ) > 6 ? count( $o ) - 5 : 0;
	$show = $more ? array_slice( $o, 0, 5 ) : $o;
	$l    = array();
	foreach ( $show as $x ) {
		$l[] = '<a href="' . esc_url( $x[1] ) . '">' . esc_html( $x[0] ) . '</a>';
	}
	// Names can contain commas and "and" ("Little Mill Pool, Cotebrook", "Westhorpe Lake and Ski Lake"), so a dot separates them.
	$sep = '<span class="uf-also-sep" aria-hidden="true"> · </span><span class="uf-sr">, </span>';
	$txt = implode( $sep, $l ) . ( $more ? ' <span class="uf-also-more">and ' . $more . ' more</span>' : '' );
	return '<p class="uf-also">' . ukfd_icon( 'user' ) . '<span><b>Also on this membership:</b> ' . $txt . '</span></p>';
}
