<?php
/**
 * ideas-1101 (Marketing Research idea, TEST COPY build): "Cheapest carp day tickets by county".
 * Shortcode [ukfd_cheapest_county] on page /cheapest-carp-day-tickets/.
 * - Only prices we already hold from official sources (ukfd_min_day(): >0 only, so the £0 guards hold; no DAERA permits).
 * - Each row shows the venue's recorded check date and its official source link. No check date = not listed.
 * - Prices whose own notes date them before 2023 (latest year mentioned <= 2022; "2022/23" counts as 2023) go in a separate,
 *   labelled group under each county and never count as "cheapest".
 * - Counties with fewer than 3 current priced venues are skipped. Trout-only and hidden river venues are left out.
 * - Order: price, then commercial-first, then name.
 */
defined( 'ABSPATH' ) || exit;

function ukfd_cheap_latest_year( $notes ) {
	$y = 0;
	if ( preg_match_all( '/\b(20\d\d)(?:\s*\/\s*(\d\d))?\b/', (string) $notes, $m, PREG_SET_ORDER ) ) {
		foreach ( $m as $x ) {
			$y = max( $y, (int) $x[1], ! empty( $x[2] ) ? 2000 + (int) $x[2] : 0 );
		}
	}
	return $y;
}

function ukfd_cheap_data() {
	$c = get_transient( 'ukfd_cheap_v1' );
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
		$yr  = ukfd_cheap_latest_year( $r['price_notes'] ?? '' );
		$out[ $cty ][] = array(
			'id' => $id, 'name' => get_the_title( $id ), 'url' => get_permalink( $id ), 'price' => (float) $p,
			'chk' => $chk, 'src' => $src, 'old' => ( $yr && $yr < 2023 ) ? $yr : 0,
			'com' => function_exists( 'ukfd_is_commercial_first' ) && ukfd_is_commercial_first( $id ) ? 0 : 1,
			'country' => (string) ( $r['country'] ?? '' ),
		);
	}
	ksort( $out );
	set_transient( 'ukfd_cheap_v1', $out, 6 * HOUR_IN_SECONDS );
	return $out;
}

add_shortcode( 'ukfd_cheapest_county', function () {
	$sort = function ( &$a ) {
		usort( $a, function ( $x, $y ) {
			return array( $x['price'], $x['com'], $x['name'] ) <=> array( $y['price'], $y['com'], $y['name'] );
		} );
	};
	$row = function ( $v ) {
		return '<li><a href="' . esc_url( $v['url'] ) . '">' . esc_html( $v['name'] ) . '</a> <b>' . esc_html( ukfd_gbp( $v['price'] ) ) . '</b>'
			. '<span class="uf-chmeta">Checked ' . esc_html( ukfd_date( $v['chk'] ) ) . ' · <a href="' . esc_url( $v['src'] ) . '" rel="nofollow noopener" target="_blank">Official source (' . esc_html( ukfd_domain( $v['src'] ) ) . ')</a>'
			. ( $v['old'] ? ' · price dated ' . (int) $v['old'] . ' on the official site' : '' ) . '</span></li>';
	};
	$h = '<p class="uf-chintro">Lowest standard day-ticket price we hold for each venue, taken from the venue&rsquo;s own website and shown with the date we checked it. Prices change, so always confirm with the venue before you go. Counties with fewer than three priced venues are not shown.</p>';
	$toc = array();
	$body = '';
	foreach ( ukfd_cheap_data() as $cty => $vs ) {
		$cur = array_values( array_filter( $vs, function ( $v ) { return ! $v['old']; } ) );
		$old = array_values( array_filter( $vs, function ( $v ) { return $v['old']; } ) );
		if ( count( $cur ) < 3 ) {
			continue;
		}
		$sort( $cur );
		$sort( $old );
		$slug  = 'c-' . sanitize_title( $cty );
		$toc[] = '<a href="#' . esc_attr( $slug ) . '">' . esc_html( $cty ) . '</a>';
		$body .= '<section class="uf-chc" id="' . esc_attr( $slug ) . '"><h2>' . esc_html( $cty ) . '</h2><ol class="uf-chl">' . implode( '', array_map( $row, $cur ) ) . '</ol>';
		if ( $old ) {
			$body .= '<h3 class="uf-chold">Older prices (dated before 2023 on the venue&rsquo;s site)</h3><ul class="uf-chl">' . implode( '', array_map( $row, $old ) ) . '</ul>';
		}
		$body .= '<p class="uf-chmore"><a href="' . esc_url( ukfd_county_url( $cty, $vs[0]['country'] ) ) . '">All venues in ' . esc_html( $cty ) . '</a></p></section>';
	}
	if ( ! $toc ) {
		return '<p>No counties have enough checked prices yet.</p>';
	}
	return '<div class="uf-cheap">' . $h . '<nav class="uf-chtoc" aria-label="Counties">' . implode( '', $toc ) . '</nav>' . $body . '</div>';
} );
