<?php
/**
 * 1.6.61 COUNTY-HUBS (Marketing Research brief carp-directory item 1, TEST COPY build 2 Nov 2026).
 * County (Location Manager region) pages:
 * - Title "Day Ticket Carp Fishing in {County}: N Lakes, Prices & Night Fishing", shortened to stay <= 60 characters.
 *   Each claim is only made when the data backs it (day-ticket venue, a price, a night-fishing venue).
 *   A Meta Title Dan types in Location Manager always wins (ukfd_location_lm_seo()).
 * - A "cheapest checked day tickets" row from ukfd_cheap_data() (official-source, dated prices > £0 only;
 *   trout-only and hidden river venues are already left out), commercial fisheries first.
 * - Venue count and FAQ already exist (location.php, ai-search.php); ItemList entries become LocalBusiness items.
 */
defined( 'ABSPATH' ) || exit;

/** Facts for the title, from the hub's own venue IDs (already trout/river filtered). */
function ukfd_ch_facts( $ids ) {
	static $m = array();
	$k = md5( implode( ',', $ids ) );
	if ( isset( $m[ $k ] ) || ! $ids ) {
		return $m[ $k ] ?? array( 'day' => 0, 'night' => 0, 'price' => 0, 'other' => 0, 'carp' => 0 );
	}
	global $wpdb;
	$rows = $wpdb->get_results( 'SELECT d.* FROM ' . ukfd_table() . " d JOIN {$wpdb->posts} p ON p.ID = d.post_id WHERE d.post_id IN (" . implode( ',', array_map( 'intval', $ids ) ) . ')', ARRAY_A );
	$f = array( 'day' => 0, 'night' => 0, 'price' => 0, 'other' => 0, 'carp' => 0 );
	foreach ( (array) $rows as $r ) {
		if ( false !== stripos( (string) $r['species'] . ' ' . (string) ( $r['species_tags'] ?? '' ), 'carp' ) ) {
			$f['carp']++; // r7 (REVIEW S3): no venue lists carp -> species-safe wording ("Fishing in Aberdeenshire")
		}
		$daera = function_exists( 'ukfd_is_daera_pae' ) && ukfd_is_daera_pae( $r );
		if ( in_array( $r['booking_type'], array( 'walk_up', 'prebook' ), true ) && ! $daera ) {
			$f['day']++;
		}
		if ( function_exists( 'ukfd_row_in_night_filter' ) ? ukfd_row_in_night_filter( $r ) : 'Yes' === $r['night_fishing_filter'] ) { // 1.6.71: public night list
			$f['night']++;
		}
		if ( ! in_array( strtolower( (string) $r['water_type'] ), array( 'lake', 'pond', 'reservoir' ), true ) ) {
			$f['other']++; // river, canal, mixed or not stated: say "Waters", not "Lakes"
		}
		$p = ukfd_min_day( $r );
		if ( null !== $p && null !== ukfd_gbp( $p ) ) {
			$f['price']++;
		}
	}
	return $m[ $k ] = $f;
}

/** Generated county title (no Meta Title set). */
function ukfd_ch_title( $loc, $ids ) {
	$n    = count( $ids );
	$c    = $loc['label'];
	$f    = ukfd_ch_facts( $ids );
	$site = ukfd_site_name();
	$w    = $f['other'] ? 'Water' : 'Lake';
	$lk   = number_format_i18n( $n ) . ' ' . $w . ( 1 === $n ? '' : 's' );
	$tail = array();
	if ( $f['price'] ) { $tail[] = 'Prices'; }
	if ( $f['night'] ) { $tail[] = 'Night Fishing'; }
	$t2   = $tail ? ( 2 === count( $tail ) ? ', ' : ' & ' ) . implode( ' & ', $tail ) : '';
	$sp   = $f['carp'] ? 'Carp Fishing in ' : 'Fishing in ';
	$pre  = $f['day'] ? 'Day Ticket ' . $sp : $sp;
	$cand = array(
		$pre . $c . ': ' . $lk . $t2 . ' | ' . $site,
		$pre . $c . ': ' . $lk . $t2,
		$pre . $c . ': ' . $lk . ( $f['price'] ? ' & Prices' : '' ),
		$pre . $c . ': ' . $lk,
		$sp . $c . ': ' . $lk . $t2,
		$sp . $c . ': ' . $lk . ( $f['price'] ? ' & Prices' : '' ),
		$sp . $c . ': ' . $lk,
	);
	foreach ( $cand as $t ) {
		if ( mb_strlen( $t ) <= 60 ) {
			return $t;
		}
	}
	return end( $cand );
}

/** H1: "Carp Fishing in Kent: Day Tickets & Prices" (only the parts the data backs). Dan's LM Meta Title wins. */
function ukfd_ch_h1( $loc, $ids ) {
	$lm = ukfd_location_lm_seo( $loc );
	if ( '' !== $lm['title'] ) {
		return trim( preg_replace( '/\s*\|\s*' . preg_quote( ukfd_site_name(), '/' ) . '\s*$/u', '', $lm['title'] ) );
	}
	$f = ukfd_ch_facts( $ids );
	$p = array();
	if ( $f['day'] ) { $p[] = 'Day Tickets'; }
	if ( $f['price'] ) { $p[] = 'Prices'; }
	if ( count( $p ) < 2 && $f['night'] ) { $p[] = 'Night Fishing'; }
	return ( $f['carp'] ? 'Carp Fishing in ' : 'Fishing in ' ) . $loc['label'] . ( $p ? ': ' . implode( ' & ', $p ) : '' );
}

/** Cheapest page URL for one county (?county=slug#c-slug), or '' when the page is not published or the county has no current price. */
function ukfd_ch_cheap_url( $loc, $ids ) {
	$pg = get_page_by_path( 'cheapest-carp-day-tickets' );
	if ( ! $pg || 'publish' !== $pg->post_status || ! ukfd_ch_cheapest( $ids ) ) {
		return '';
	}
	$sl = sanitize_title( $loc['region'] );
	return add_query_arg( 'county', $sl, get_permalink( $pg ) ) . '#c-' . $sl;
}

/** Current, dated, official-source day-ticket prices for the hub's venues: commercial first, then price, then name. */
function ukfd_ch_cheapest( $ids ) {
	if ( ! function_exists( 'ukfd_cheap_data' ) || ! $ids ) {
		return array();
	}
	$in  = array_flip( $ids );
	$out = array();
	foreach ( ukfd_cheap_data() as $vs ) {
		foreach ( $vs as $v ) {
			if ( isset( $in[ $v['id'] ] ) && ! $v['old'] && ! $v['ended'] && $v['price'] > 0 ) {
				$out[] = $v;
			}
		}
	}
	usort( $out, function ( $x, $y ) {
		return array( $x['com'], $x['price'], $x['name'] ) <=> array( $y['com'], $y['price'], $y['name'] );
	} );
	return $out;
}

function ukfd_ch_cheapest_html( $loc, $ids ) {
	if ( 'city' === ( $loc['type'] ?? '' ) ) {
		return ukfd_ch_town_cheap_html( $loc, $ids );
	}
	if ( 'region' !== ( $loc['type'] ?? '' ) ) {
		return '';
	}
	$all = ukfd_ch_cheapest( $ids );
	if ( ! $all ) {
		return '';
	}
	list( $h, $li, $note ) = ukfd_ch_box_parts( $all, null );
	$pg   = get_page_by_path( 'cheapest-carp-day-tickets' );
	$cu   = ukfd_ch_cheap_url( $loc, $ids );
	$more = $cu ? ' <a href="' . esc_url( $cu ) . '">Cheapest day tickets in ' . esc_html( $loc['label'] ) . '</a>' : '';
	$more .= $pg && 'publish' === $pg->post_status ? ' <a href="' . esc_url( get_permalink( $pg ) ) . '">Every county</a>' : '';
	return '<section class="uf-chub" aria-labelledby="uf-chub-h"><h2 id="uf-chub-h">' . esc_html( $h ) . ' in ' . esc_html( $loc['label'] ) . '</h2>'
		. '<ol class="uf-chub-l">' . $li . '</ol>' . $note . '<p class="uf-chub-n">Lowest adult day ticket from each venue&rsquo;s own website or official source. Prices change, so confirm with the venue.</p>' . ( $more ? '<p class="uf-chub-more">' . $more . '</p>' : '' ) . '</section>';
}

/**
 * r7 (REVIEW S1): the box lists up to 3 commercial fisheries (headed "Cheapest commercial fisheries"), then a separate
 * line for the cheapest club, council and river waters, so a cheaper club water is never silently left out.
 * A county with no commercial price lists its other waters under "Day ticket prices". $mi = miles by ID (town pages) or null.
 */
function ukfd_ch_box_parts( $all, $mi, $in = '' ) {
	$row = function ( $x ) use ( $mi, $in ) {
		$m = null === $mi ? null : ( $mi[ $x['id'] ] ?? 0 );
		return '<a href="' . esc_url( $x['url'] ) . '">' . esc_html( html_entity_decode( $x['name'], ENT_QUOTES ) ) . '</a> <b>' . esc_html( ukfd_gbp( $x['price'] ) ) . '</b>'
			. ( $x['rod'] ? ' <span class="uf-chrod">(' . esc_html( $x['rod'] ) . ')</span>' : '' ) // r8: "(1 rod)" shown too
			. ' <span class="uf-chmeta">' . ( null === $m ? '' : ( $m > 0 ? esc_html( number_format_i18n( $m, 1 ) ) . ' miles · ' : 'in ' . esc_html( $in ) . ' · ' ) ) . 'checked ' . esc_html( ukfd_date( $x['chk'] ) ) . '</span>';
	};
	$com = array_values( array_filter( $all, function ( $x ) { return ! $x['com']; } ) );
	$oth = array_values( array_filter( $all, function ( $x ) { return (bool) $x['com']; } ) );
	usort( $oth, function ( $x, $y ) { return array( $x['price'], $x['name'] ) <=> array( $y['price'], $y['name'] ); } );
	$li = '';
	if ( $com ) {
		foreach ( array_slice( $com, 0, 3 ) as $x ) { $li .= '<li>' . $row( $x ) . '</li>'; }
		$note = '';
		if ( $oth ) {
			$note = '<p class="uf-chub-o"><b>Club, council and river waters:</b></p><ul class="uf-chub-l uf-chub-ol">';
			foreach ( array_slice( $oth, 0, 2 ) as $x ) { $note .= '<li>' . $row( $x ) . '</li>'; }
			$note .= '</ul>';
		}
		return array( 'Cheapest commercial fisheries', $li, $note );
	}
	foreach ( array_slice( $oth, 0, 3 ) as $x ) { $li .= '<li>' . $row( $x ) . '</li>'; }
	return array( 'Day ticket prices', $li, '' );
}

/**
 * r3: town pages, "Cheap day tickets near {Town}": the same county price box, built from the town's own venues plus the
 * venues within UKFD_NB_MILES that the "Near {Town}" list uses (same centre, same hidden-venue rules). Up to 3 venues,
 * commercial first, then price, with the distance. Only current, dated, official prices above £0 (ukfd_ch_cheapest()).
 */
function ukfd_ch_town_cheap_html( $loc, $ids ) {
	if ( ! function_exists( 'ukfd_nb_for_page' ) ) {
		return '';
	}
	$d  = ukfd_nb_for_page( $loc, $ids );
	$mi = array_fill_keys( array_map( 'intval', $ids ), 0 );
	if ( $d && $d['c'] && function_exists( 'ukfd_nb_within' ) ) {
		foreach ( ukfd_nb_within( $d['c'], strtolower( $loc['country'] . '|' . $loc['region'] . '|' . $loc['city'] ), array_flip( $ids ) ) as $w ) {
			$mi[ $w[0] ] = $w[1];
		}
	}
	$all = ukfd_ch_cheapest( array_keys( $mi ) );
	if ( ! $all ) {
		return '';
	}
	list( $h, $li, $note ) = ukfd_ch_box_parts( $all, $mi, $loc['label'] );
	$pg = get_page_by_path( 'cheapest-carp-day-tickets' );
	$cu = $pg && 'publish' === $pg->post_status ? add_query_arg( 'county', sanitize_title( $loc['region'] ), get_permalink( $pg ) ) . '#c-' . sanitize_title( $loc['region'] ) : '';
	$more = $cu ? '<p class="uf-chub-more"><a href="' . esc_url( $cu ) . '">Cheapest day tickets in ' . esc_html( $loc['region'] ) . '</a></p>' : '';
	return '<section class="uf-chub" aria-labelledby="uf-chub-h"><h2 id="uf-chub-h">' . esc_html( $h ) . ' near ' . esc_html( $loc['label'] ) . '</h2>'
		. '<ol class="uf-chub-l">' . $li . '</ol>' . $note . '<p class="uf-chub-n">Lowest adult day ticket from each venue&rsquo;s own website or official source, within ' . (int) UKFD_NB_MILES . ' miles. Prices change, so confirm with the venue.</p>' . $more . '</section>';
}

/** LocalBusiness item for an ItemList entry (address and pin only from the listing's own fields). */
function ukfd_ch_lb( $pid ) {
	$r = ukfd_venue_row( $pid );
	$u = get_permalink( $pid );
	$a = array_filter( array(
		'@type'           => 'PostalAddress',
		'addressLocality' => trim( (string) ( $r['city'] ?? '' ) ) ?: null,
		'addressRegion'   => trim( (string) ( $r['region'] ?? '' ) ) ?: null,
		'postalCode'      => trim( (string) ( $r['zip'] ?? '' ) ) ?: null,
		'addressCountry'  => 'GB',
	) );
	$lb = array( '@type' => 'LocalBusiness', '@id' => $u . '#venue', 'name' => html_entity_decode( get_the_title( $pid ), ENT_QUOTES ), 'url' => $u, 'address' => $a );
	if ( is_numeric( $r['latitude'] ?? '' ) && is_numeric( $r['longitude'] ?? '' ) ) {
		$lb['geo'] = array( '@type' => 'GeoCoordinates', 'latitude' => (float) $r['latitude'], 'longitude' => (float) $r['longitude'] );
	}
	return $lb;
}

add_action( 'wp_head', function () {
	if ( function_exists( 'ukfd_is_location_hub' ) && ukfd_is_location_hub() ) {
		echo '<style>.uf-chub{margin:1rem 0;padding:.75rem 1rem;border:1px solid #d9e2d5;border-radius:8px;background:#f7faf5}.uf-chub h2{font-size:1.1rem;margin:0 0 .4rem}.uf-chub-l{margin:0 0 .4rem 1.2rem;padding:0}.uf-chub-l li{margin:0}.uf-chub-l li>a{display:inline-block;padding:11px 0;min-height:44px;box-sizing:border-box}.uf-chub-l.uf-chub-ol{list-style:none;margin-left:0}.uf-chub-o{margin:.4rem 0 0;font-size:.95em}.uf-chub-more a{display:inline-block;padding:11px 12px 11px 0;min-height:44px;box-sizing:border-box}.uf-chub-l .uf-chmeta{color:#555;font-size:.9em}.uf-chub-n{font-size:.9em;color:#444;margin:0}@media (max-width:600px){.uf-loc-page .uf-loc-map{height:180px}.uf-loc-mapwrap{padding:8px;margin-bottom:14px}.uf-loc-mapwrap .uf-loc-mapcap{font-size:14px;margin-bottom:4px}.uf-chub{padding:.5rem .75rem}}</style>' . "\n";
	}
}, 20 );
