<?php
/**
 * 1.6.34 BOUNCE (mockup for Damon, not live): keep Google landing visitors clicking.
 * - Venue page "Next step" box under About: 3 closest venues (commercial first, trout hidden, same ukfd_venue_nearby list)
 *   with their cheapest real day ticket (no £0: ukfd_min_day only returns prices > 0) + "See all venues in {County}" button.
 * - "Similar venues" under Nearby: same venue type and same night-fishing status within 30 miles, not already in Nearby.
 * - Mobile quick bar gets a "Nearby" jump button. Reviews box moves below Nearby (an empty form mid-page was a dead end).
 * - Empty /search/ (no query): a "Where do you want to fish?" box with the busiest counties and the four nations.
 * No canonicals, Yoast data, titles or indexing rules are touched.
 */
defined( 'ABSPATH' ) || exit;

function ukfd_b34_county( $r ) {
	$c = trim( (string) ( $r['county'] ?? '' ) );
	return '' !== $c ? $c : trim( (string) ( $r['region'] ?? '' ) );
}
function ukfd_b34_town( $r ) {
	$p = array_values( array_filter( array_map( 'trim', explode( ',', (string) ( $r['city'] ?? '' ) ) ), 'strlen' ) );
	return $p ? end( $p ) : '';
}
function ukfd_b34_price( $n ) {
	if ( function_exists( 'ukfd_is_members_only' ) && ukfd_is_members_only( $n ) ) {
		return 'Members only';
	}
	if ( function_exists( 'ukfd_card_day_price' ) ) {
		$p = ukfd_card_day_price( $n );
		if ( '' !== $p ) {
			return $p;
		}
	}
	$d = ukfd_min_day( $n );
	return ( null !== $d && $d > 0 ) ? 'Day ticket from £' . ( floor( $d ) == $d ? (int) $d : number_format( $d, 2 ) ) : 'Prices on venue website';
}
function ukfd_b34_county_count( $county ) {
	global $wpdb;
	return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . ukfd_join() . ' WHERE (d.county = %s OR (d.county = \'\' AND d.region = %s)) AND NOT ' . ukfd_trout_only_sql( 'd' ), $county, $county ) );
}

/** Next-step box (venue page, under About). */
function ukfd_b34_next( $r, $near ) {
	$county = ukfd_b34_county( $r );
	$cu     = '' !== $county ? ukfd_county_url( $county, $r['country'] ?? '' ) : '';
	if ( ! $near && ! $cu ) {
		return '';
	}
	$town = ukfd_b34_town( $r );
	$h    = '<section class="uf-box uf-b34next" aria-labelledby="uf-b34n-h"><h2 id="uf-b34n-h">' . ukfd_icon( 'pin' ) . esc_html( 'More carp lakes near ' . ( $town ? $town : $county ) ) . '</h2>';
	if ( $near ) {
		$h .= '<ul class="uf-b34l">';
		foreach ( array_slice( $near, 0, 3 ) as $n ) {
			$h .= '<li><a href="' . esc_url( get_permalink( $n['post_id'] ) ) . '"><b>' . esc_html( html_entity_decode( $n['post_title'], ENT_QUOTES ) ) . '</b><span>' . esc_html( number_format( (float) $n['mi'], 1 ) . ' miles · ' . ukfd_b34_price( $n ) ) . '</span></a></li>';
		}
		$h .= '</ul><a class="uf-b34more" href="#uf-nb-h">See all nearby venues ›</a>';
	}
	if ( $cu && false !== strpos( $cu, '/location/' ) ) {
		$cnt = ukfd_b34_county_count( $county );
		$h  .= '<a class="uf-b34btn" href="' . esc_url( $cu ) . '">See all ' . ( $cnt > 1 ? number_format_i18n( $cnt ) . ' ' : '' ) . 'venues in ' . esc_html( $county ) . ' ›</a>';
	}
	return $h . '</section>';
}

/** Similar venues: same type + night status, 30 miles, not in Nearby. */
function ukfd_b34_similar( $r, $near ) {
	global $wpdb;
	if ( ! is_numeric( $r['latitude'] ) ) {
		return '';
	}
	$skip = function_exists( 'ukfd_ix_trout_ids' ) ? array_map( 'intval', ukfd_ix_trout_ids() ) : array();
	$skip[] = (int) $r['post_id'];
	foreach ( $near as $n ) {
		$skip[] = (int) $n['post_id'];
	}
	$la  = (float) $r['latitude'];
	$lo  = (float) $r['longitude'];
	$nf  = (string) ( $r['night_fishing_filter'] ?? '' );
	$sql = $wpdb->prepare( 'SELECT d.*, ( 3958.8 * 2 * ASIN( SQRT( POWER( SIN( RADIANS( d.latitude - %f ) / 2 ), 2 ) + COS( RADIANS( %f ) ) * COS( RADIANS( d.latitude ) ) * POWER( SIN( RADIANS( d.longitude - %f ) / 2 ), 2 ) ) ) ) AS mi FROM ' . ukfd_join() . ' WHERE d.post_id NOT IN (' . implode( ',', $skip ) . ") AND d.latitude <> '' AND d.night_fishing_filter = %s AND NOT " . ukfd_trout_only_sql( 'd' ) . ' HAVING mi <= 30 ORDER BY mi ASC LIMIT 40', $la, $la, $lo, $nf );
	$vt  = ukfd_vtype( $r );
	$out = array();
	foreach ( (array) $wpdb->get_results( $sql, ARRAY_A ) as $x ) {
		if ( function_exists( 'ukfd_il_noindex_ids' ) && ukfd_il_on() && isset( ukfd_il_noindex_ids()[ (int) $x['post_id'] ] ) ) { // 1.6.69.5: no noindexed venues
			continue;
		}
		if ( ukfd_vtype( $x ) === $vt && ! ( function_exists( 'ukfd_membership_status' ) && ukfd_membership_status( $x ) ) ) {
			$out[] = $x;
		}
		if ( count( $out ) >= 4 ) {
			break;
		}
	}
	if ( ! $out ) {
		return '';
	}
	$why = array_filter( array( $vt ? preg_replace( array( '/y$/', '/([^s])$/' ), array( 'ies', '$1s' ), strtolower( $vt ), 1 ) : 'venues', 'Yes' === $nf ? 'with night fishing' : '' ) );
	$h   = '<section class="uf-sec uf-b34sim" aria-labelledby="uf-b34s-h"><h2 id="uf-b34s-h">Similar venues</h2><p class="uf-sub">' . esc_html( ukfd_ucfirst( implode( ' ', $why ) ) . ' within 30 miles.' ) . '</p><ul class="uf-b34l uf-b34g">';
	foreach ( $out as $n ) {
		$h .= '<li><a href="' . esc_url( get_permalink( $n['post_id'] ) ) . '"><b>' . esc_html( html_entity_decode( get_the_title( $n['post_id'] ), ENT_QUOTES ) ) . '</b><span>' . esc_html( trim( (string) $n['city'] ) . ' · ' . number_format( (float) $n['mi'], 1 ) . ' miles' ) . '</span><span>' . esc_html( ukfd_b34_price( $n ) ) . '</span></a></li>';
	}
	return $h . '</ul></section>';
}

/* Empty search state. */
add_filter( 'render_block', function ( $html, $b ) {
	if ( 'ukfd/listings' !== ( $b['blockName'] ?? '' ) || ! is_search() && false === strpos( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), '/search/' ) ) {
		return $html;
	}
	if ( '' !== trim( (string) ( $_GET['s'] ?? '' ) ) || ! empty( $_GET['snear'] ) || ! empty( $_GET['sgeo_lat'] ) ) {
		return $html;
	}
	global $wpdb;
	$rows = get_transient( 'ukfd_b34_topc' );
	if ( false === $rows ) {
		$rows = (array) $wpdb->get_results( "SELECT IF(d.county<>'',d.county,d.region) c, d.country k, COUNT(*) n FROM " . ukfd_join() . ' WHERE NOT ' . ukfd_trout_only_sql( 'd' ) . " GROUP BY c,k HAVING c<>'' ORDER BY n DESC LIMIT 10", ARRAY_A );
		set_transient( 'ukfd_b34_topc', $rows, 12 * HOUR_IN_SECONDS );
	}
	$ch = '';
	foreach ( $rows as $x ) {
		$u = ukfd_county_url( $x['c'], $x['k'] );
		if ( $u ) {
			$ch .= '<a class="uf-chip" href="' . esc_url( $u ) . '">' . esc_html( $x['c'] ) . ' <small>(' . (int) $x['n'] . ')</small></a>';
		}
	}
	$na = '';
	foreach ( array( 'England', 'Scotland', 'Wales', 'Northern Ireland' ) as $c ) {
		$na .= '<a class="uf-chip g" href="' . esc_url( home_url( '/location/' . sanitize_title( $c ) . '/' ) ) . '">' . esc_html( $c ) . '</a>';
	}
	$box = '<div class="uf-wrap"><section class="uf-box uf-b34empty"><h2>Where do you want to fish?</h2><p>Type a town, postcode or venue name above, press <b>Near me</b>, or pick an area:</p><p class="uf-tags">' . $ch . '</p><p class="uf-tags">' . $na . ' <a class="uf-chip" href="' . esc_url( home_url( '/guides/' ) ) . '">Guides</a></p></section></div>';
	// Shown straight after the listings search box (moved there by a tiny script; without JS it sits under the list).
	return $html . str_replace( '<section class="uf-box uf-b34empty">', '<section class="uf-box uf-b34empty" id="uf-b34e">', $box ) . '<script>(function(){var b=document.getElementById("uf-b34e"),f=document.querySelector("main form");if(b&&f){var w=f.closest(".uf-box")||f;w.after(b)}})();</script>';
}, 20, 2 );

add_action( 'wp_head', function () {
	?>
<style id="ukfd-b34">
.uf-b34next{margin:18px 0}
.uf-b34l{list-style:none;margin:10px 0 0;padding:0;display:grid;gap:8px}
.uf-b34l a{display:flex;flex-direction:column;gap:2px;padding:10px 14px;border:2px solid var(--uf-line,#23361f);border-radius:14px;background:#fff;text-decoration:none;color:inherit}
.uf-b34l a:hover{background:#fff6dc}
.uf-b34l b{font-size:1.02rem}
.uf-b34l span{font-size:.9rem;opacity:.8}
.uf-b34more{display:inline-block;margin:10px 0 0;font-weight:700}
.uf-b34btn{display:block;margin:12px 0 0;padding:12px 16px;text-align:center;border-radius:999px;background:var(--uf-green,#2f7a46);color:#fff!important;font-weight:800;text-decoration:none;border:2px solid var(--uf-line,#23361f)}
.uf-b34g{grid-template-columns:repeat(auto-fill,minmax(230px,1fr))}
.uf-b34empty{margin:16px auto}
.uf-b34empty .uf-tags{display:flex;flex-wrap:wrap;gap:8px}
.uf-b34empty .uf-chip{text-decoration:none}
@media (min-width:900px){.uf-b34next .uf-b34l{grid-template-columns:repeat(3,1fr)}}
</style>
	<?php
}, 30 );
