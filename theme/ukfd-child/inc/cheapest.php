<?php
/**
 * ideas-1101 (Marketing Research idea, TEST COPY build): "Cheapest carp day tickets by county".
 * Shortcode [ukfd_cheapest_county] on page /cheapest-carp-day-tickets/.
 * - Only prices we already hold from official sources (ukfd_min_day(): >0 only, so the £0 guards hold; no DAERA permits).
 * - Each row shows the venue's recorded check date and its official source link. No check date = not listed.
 * - Prices whose own notes date them before 2023 (latest year mentioned <= 2022; "2022/23" counts as 2023) go in a separate,
 *   labelled group under each county and never count as "cheapest".
 * - Counties with fewer than 3 current priced venues are skipped. Trout-only and hidden river venues are left out.
 * - Order (r4, Damon 2 Nov): commercial-first, then price, then name. ?sort=price = cheapest first (price, commercial, name).
 *   Plain links (no JS), so each order is its own cacheable URL; canonical stays the page URL.
 */
defined( 'ABSPATH' ) || exit;

/**
 * S3: a price counts as Older when its own notes (a) date it before 2023, matching only years next to price words
 * ("2020 prices", "prices from 1 January 2021", "tariff 2022/23"), or (b) give a price period whose end date has passed
 * ("apply between 1st April 2025 to 31st March 2026"). Returns array( year_or_0, ended_ymd_or_'' ).
 */
function ukfd_cheap_age( $notes, $price = null ) {
	$n  = (string) $notes;
	// r3: end dates only count in a sentence that holds the day-ticket price being shown, and never in an offer / half-day
	// sentence. (Winter is not excluded: Foxhills' only tariff is a winter list "the latest on the site".)
	$ends = '';
	if ( null !== $price ) {
		$pr = preg_quote( rtrim( rtrim( number_format( (float) $price, 2, '.', '' ), '0' ), '.' ), '/' );
		foreach ( preg_split( '/(?<=\.)\s+(?=[A-Z])/u', $n ) as $sent ) {
			if ( preg_match( '/£' . $pr . '(?:\.00)?\b/u', $sent ) && ! preg_match( '/\b(?:offer|half[- ]day)\b/i', $sent ) ) {
				$ends .= ' ' . $sent;
			}
		}
	}
	$pw = '(?:price|prices|priced|ticket|tickets|tariff|season|charges?|fees?|from|dated|headed|list)';
	$y  = 0;
	if ( preg_match_all( '/\b' . $pw . '\b[^.;()]{0,40}?\b(20\d\d)(?:\s*\/\s*(\d\d))?\b|\b(20\d\d)(?:\s*\/\s*(\d\d))?\s+' . $pw . '\b/iu', $n, $m, PREG_SET_ORDER ) ) {
		foreach ( $m as $x ) {
			$a = (int) ( $x[1] ?: ( $x[3] ?? 0 ) );
			$b = ! empty( $x[2] ) ? 2000 + (int) $x[2] : ( ! empty( $x[4] ) ? 2000 + (int) $x[4] : 0 );
			$y = max( $y, $a, $b );
		}
	}
	$end = '';
	if ( preg_match_all( '/\b(?:to|until|till|valid until|expires?|ends?)\s+(?:the\s+)?(\d{1,2})(?:st|nd|rd|th)?\s+(January|February|March|April|May|June|July|August|September|October|November|December)\s+(20\d\d)\b/iu', $ends, $m, PREG_SET_ORDER ) ) {
		foreach ( $m as $x ) {
			$t = strtotime( $x[1] . ' ' . $x[2] . ' ' . $x[3] );
			if ( $t && $t < strtotime( 'today' ) ) {
				$end = max( $end, gmdate( 'Y-m-d', $t ) );
			} elseif ( $t ) {
				return array( 0, '' ); // a period still running wins
			}
		}
	}
	return array( ( $y && $y < 2023 ) ? $y : 0, $end );
}
/** S2: which ticket the price is for: "1 rod", "per rod" or "" (per angler / not stated). */
function ukfd_cheap_rodlabel( $r, $p ) {
	if ( is_numeric( $r['day_per_angler'] ?? '' ) && abs( (float) $r['day_per_angler'] - $p ) < 0.001 ) {
		if ( function_exists( 'ukfd_rod_note' ) && ukfd_rod_note( $r ) ) {
			return ukfd_rod_note( $r ); // 1.6.62
		}
		return preg_match( '/\bper rod\b/i', (string) ( $r['price_notes'] ?? '' ) ) ? 'per rod' : '';
	}
	if ( is_numeric( $r['day_1rod'] ?? '' ) && abs( (float) $r['day_1rod'] - $p ) < 0.001 ) {
		return preg_match( '/\bper rod\b/i', (string) ( $r['price_notes'] ?? '' ) ) ? 'per rod' : '1 rod';
	}
	if ( is_numeric( $r['day_2rod'] ?? '' ) && abs( (float) $r['day_2rod'] - $p ) < 0.001 ) {
		return '2 rods';
	}
	if ( is_numeric( $r['day_3rod'] ?? '' ) && abs( (float) $r['day_3rod'] - $p ) < 0.001 ) {
		return '3 rods';
	}
	return '';
}

/** 1.6.69.6: hand-picked price lists never link noindexed venues (the venue itself is not touched). */
function ukfd_cheap_data() {
	$all = ukfd_cheap_data_raw();
	if ( ! function_exists( 'ukfd_il_public_rows' ) ) {
		return $all;
	}
	foreach ( $all as $cty => $vs ) {
		$all[ $cty ] = ukfd_il_public_rows( $vs );
		if ( ! $all[ $cty ] ) {
			unset( $all[ $cty ] );
		}
	}
	return $all;
}
function ukfd_cheap_data_raw() {
	$c = get_transient( 'ukfd_cheap_v3' );
	if ( is_array( $c ) ) {
		return $c;
	}
	global $wpdb;
	$ids  = $wpdb->get_col( 'SELECT d.post_id FROM ' . ukfd_table() . " d JOIN {$wpdb->posts} p ON p.ID = d.post_id WHERE p.post_type = 'gd_place' AND p.post_status = 'publish'" );
	$skip = array_flip( array_merge(
		function_exists( 'ukfd_trout_only_ids' ) ? ukfd_trout_only_ids() : array(),
		( function_exists( 'ukfd_rivers_hidden_front' ) && ukfd_rivers_hidden_front() ) ? ukfd_river_ids() : array()
	) );
	$out = array();
	foreach ( $ids as $id ) {
		$id = (int) $id;
		if ( isset( $skip[ $id ] ) ) {
			continue;
		}
		$r = ukfd_venue_row( $id );
		if ( ! $r ) {
			continue;
		}
		$p   = ukfd_min_day( $r );
		$cty = trim( (string) ( $r['county'] ?? '' ) );
		$chk = ukfd_checked_date( $id );
		$src = '';
		foreach ( array( $r['website'] ?? '', strtok( (string) ( $r['source_urls'] ?? '' ), " \n,|" ) ) as $u ) {
			if ( ukfd_url_ok( $u ) ) { $src = trim( $u ); break; }
		}
		if ( null === $p || null === ukfd_gbp( $p ) || '' === $cty || ! preg_match( '/^\d{4}-\d\d-\d\d$/', $chk ) || '' === $src ) {
			continue;
		}
		list( $yr, $ended ) = ukfd_cheap_age( $r['price_notes'] ?? '', (float) $p );
		$out[ $cty ][] = array(
			'id' => $id, 'name' => get_the_title( $id ), 'url' => get_permalink( $id ), 'price' => (float) $p,
			'chk' => $chk, 'src' => $src, 'old' => $yr, 'ended' => $ended, 'rod' => ukfd_cheap_rodlabel( $r, (float) $p ),
			'com' => function_exists( 'ukfd_is_commercial_first' ) && ukfd_is_commercial_first( $id ) ? 0 : 1,
			'country' => (string) ( $r['country'] ?? '' ),
		);
	}
	ksort( $out );
	set_transient( 'ukfd_cheap_v3', $out, 6 * HOUR_IN_SECONDS );
	return $out;
}

add_shortcode( 'ukfd_cheapest_county', function () {
	$byp  = 'price' === sanitize_key( $_GET['sort'] ?? '' );
	$sort = function ( &$a ) use ( $byp ) {
		usort( $a, function ( $x, $y ) use ( $byp ) {
			return $byp
				? array( $x['price'], $x['com'], $x['name'] ) <=> array( $y['price'], $y['com'], $y['name'] )
				: array( $x['com'], $x['price'], $x['name'] ) <=> array( $y['com'], $y['price'], $y['name'] );
		} );
	};
	$base = remove_query_arg( 'sort', get_permalink() );
	$cq   = sanitize_title( wp_unslash( $_GET['county'] ?? '' ) );
	$sb   = '' !== $cq ? add_query_arg( 'county', $cq, $base ) : $base; // 1.6.61: the order buttons keep ?county=
	$tg   = '<nav class="uf-chsort" aria-label="Order of venues"><span class="uf-chsortl">Order:</span> '
		. '<a href="' . esc_url( $sb ) . '"' . ( $byp ? '' : ' aria-current="true"' ) . '>Commercial fisheries first</a> '
		. '<a href="' . esc_url( add_query_arg( 'sort', 'price', $sb ) ) . '"' . ( $byp ? ' aria-current="true"' : '' ) . '>Cheapest first</a></nav>';
	$row = function ( $v ) {
		return '<li><a href="' . esc_url( $v['url'] ) . '">' . esc_html( $v['name'] ) . '</a> <b>' . esc_html( ukfd_gbp( $v['price'] ) ) . '</b>' . ( $v['rod'] && '1 rod' !== $v['rod'] ? ' <span class="uf-chrod">(' . esc_html( $v['rod'] ) . ')</span>' : '' )
			. '<span class="uf-chmeta">Checked ' . esc_html( ukfd_date( $v['chk'] ) ) . ' · <a href="' . esc_url( $v['src'] ) . '" rel="nofollow noopener" target="_blank">Official source (' . esc_html( ukfd_domain( $v['src'] ) ) . ')</a>'
			. ( $v['ended'] ? ' · price period ended ' . esc_html( ukfd_date( $v['ended'] ) ) : ( $v['old'] ? ' · price dated ' . (int) $v['old'] . ' on the official site' : '' ) ) . '</span></li>';
	};
	$h = '<p class="uf-chintro">The lowest adult day ticket at each venue, from its own website, with the date we checked it. Only venues where we have checked a price on the venue&rsquo;s own website are listed. Prices are for one rod unless stated. Prices change, so confirm with the venue before you go. Counties with fewer than three priced venues are not shown.</p>';
	$toc = array();
	$body = '';
	$one = sanitize_title( wp_unslash( $_GET['county'] ?? '' ) ); // 1.6.61: ?county=kent shows that county only (from its county page)
	$all = ukfd_cheap_data();
	if ( '' !== $one ) {
		$all = array_filter( $all, function ( $k ) use ( $one ) { return sanitize_title( $k ) === $one; }, ARRAY_FILTER_USE_KEY );
		if ( $all ) {
			$tg  = '<p class="uf-chone"><a href="' . esc_url( $base ) . '">Show every county</a></p>' . $tg;
		} else {
			$all = ukfd_cheap_data();
			$one = '';
		}
	}
	foreach ( $all as $cty => $vs ) {
		$cur = array_values( array_filter( $vs, function ( $v ) { return ! $v['old'] && ! $v['ended']; } ) );
		$old = array_values( array_filter( $vs, function ( $v ) { return $v['old'] || $v['ended']; } ) );
		if ( count( $cur ) < ( '' !== $one ? 1 : 3 ) ) {
			continue;
		}
		$sort( $cur );
		$sort( $old );
		$slug  = 'c-' . sanitize_title( $cty );
		$toc[] = '<a href="#' . esc_attr( $slug ) . '">' . esc_html( $cty ) . '</a>';
		$body .= '<section class="uf-chc" id="' . esc_attr( $slug ) . '"><h2>' . esc_html( $cty ) . '</h2><ol class="uf-chl">' . implode( '', array_map( $row, $cur ) ) . '</ol>';
		if ( $old ) {
			$body .= '<h3 class="uf-chold">Older prices (dated before 2023, or the price period has ended)</h3><ul class="uf-chl">' . implode( '', array_map( $row, $old ) ) . '</ul>';
		}
		$body .= '<p class="uf-chmore"><a href="' . esc_url( ukfd_county_url( $cty, $vs[0]['country'] ) ) . '">All venues in ' . esc_html( $cty ) . '</a></p></section>';
	}
	if ( ! $toc ) {
		return '<p>No counties have enough checked prices yet.</p>';
	}
		$opts = implode( '', array_map( function ( $a ) { return preg_replace( '#<a href="([^"]+)">(.*)</a>#', '<option value="$1">$2</option>', $a ); }, $toc ) );
	$jump = '<form class="uf-chjump" onsubmit="return false"><label for="uf-chsel">Jump to a county</label><select id="uf-chsel" onchange="if(this.value)location.hash=this.value.slice(1)"><option value="">Choose a county</option>' . $opts . '</select></form>'; // N1: phones
	return '<div class="uf-cheap">' . $h . $tg . $jump . '<nav class="uf-chtoc" aria-label="Counties">' . implode( '', $toc ) . '</nav>' . $body . '</div>';
} );

/* M1: meta description for this page only (theme fallback; Yoast's own field wins when set). */
function ukfd_cheap_desc() {
	return 'The cheapest carp day tickets in each county, from venues\' own websites, with the date we checked each price. Always confirm with the venue.';
}
add_filter( 'wpseo_metadesc', function ( $d ) {
	return ( '' === trim( (string) $d ) && is_page( 'cheapest-carp-day-tickets' ) ) ? ukfd_cheap_desc() : $d;
}, 20 );
add_action( 'wp_head', function () {
	if ( is_page( 'cheapest-carp-day-tickets' ) && ! defined( 'WPSEO_VERSION' ) ) {
		echo '<meta name="description" content="' . esc_attr( ukfd_cheap_desc() ) . '">' . "\n";
	}
}, 2 );
/* r4: ?sort=price is the same list in another order: no separate indexing. */
add_action( 'wp_head', function () {
	if ( is_page( 'cheapest-carp-day-tickets' ) && ( isset( $_GET['sort'] ) || isset( $_GET['county'] ) ) && ! defined( 'WPSEO_VERSION' ) ) {
		echo '<link rel="canonical" href="' . esc_url( get_permalink() ) . '">' . "\n";
	}
}, 3 );
