<?php
/**
 * 1.6.62 GUIDES (Marketing Research brief items 3 and 6, TEST COPY build 2 Nov 2026).
 * [ukfd_first_lake]        "First carp lake under £10": current, dated, official day-ticket prices above £0 and up to £10
 *                          (from ukfd_cheap_data(): trout-only and hidden river venues already removed), commercial fisheries
 *                          first, plus a first-session checklist and GOV.UK rod-licence links (no licence prices written here).
 * [ukfd_hot_tubs_lodges]   Venues whose own website confirms a hot tub (hot_tub = yes + hot_tub_source) or lodges
 *                          (accommodation_types has "lodge" + an onsite_sources URL), each with its checked date.
 * Rows without a checked date or an official source URL are never shown.
 */
defined( 'ABSPATH' ) || exit;

define( 'UKFD_FIRST_MAX', 10 );

function ukfd_first_rows() {
	$out = array();
	foreach ( ukfd_cheap_data() as $cty => $vs ) {
		foreach ( $vs as $v ) {
			if ( ! $v['old'] && ! $v['ended'] && $v['price'] > 0 && $v['price'] <= UKFD_FIRST_MAX ) {
				$out[] = $v + array( 'county' => $cty );
			}
		}
	}
	usort( $out, function ( $x, $y ) {
		return array( $x['com'], $x['price'], $x['name'] ) <=> array( $y['com'], $y['price'], $y['name'] );
	} );
	return $out;
}

function ukfd_g_src( $s ) {
	foreach ( preg_split( '/[\s;,|]+/', (string) $s ) as $u ) {
		$u = rtrim( trim( $u ), '.;,()' );
		if ( preg_match( '#^https?://#', $u ) && ukfd_url_ok( $u ) ) {
			return $u;
		}
	}
	return '';
}

function ukfd_hl_rows() {
	$c = get_transient( 'ukfd_hl_v1' );
	if ( is_array( $c ) ) {
		return $c;
	}
	global $wpdb;
	$skip = array_flip( array_merge( ukfd_trout_only_ids(), ( function_exists( 'ukfd_rivers_hidden_front' ) && ukfd_rivers_hidden_front() ) ? ukfd_river_ids() : array() ) );
	$rs   = $wpdb->get_results( 'SELECT d.post_id, d.region, d.country, d.hot_tub, d.hot_tub_source, d.accommodation_types, d.onsite_sources FROM ' . ukfd_table() . " d JOIN {$wpdb->posts} p ON p.ID = d.post_id WHERE p.post_type = 'gd_place' AND p.post_status = 'publish' AND ( LOWER(d.hot_tub) = 'yes' OR d.accommodation_types LIKE '%lodge%' )", ARRAY_A ); // phpcs:ignore
	$out  = array();
	foreach ( (array) $rs as $r ) {
		$id = (int) $r['post_id'];
		if ( isset( $skip[ $id ] ) ) { continue; }
		$chk = ukfd_checked_date( $id );
		if ( ! preg_match( '/^\d{4}-\d\d-\d\d$/', $chk ) || '' === trim( (string) $r['region'] ) ) { continue; }
		$ht = 'yes' === strtolower( (string) $r['hot_tub'] ) ? ukfd_g_src( $r['hot_tub_source'] ) : '';
		$lg = false !== stripos( (string) $r['accommodation_types'], 'lodge' ) ? ukfd_g_src( $r['onsite_sources'] ) : '';
		if ( '' === $ht && '' === $lg ) { continue; }
		$out[] = array(
			'id' => $id, 'name' => get_the_title( $id ), 'url' => get_permalink( $id ), 'county' => $r['region'], 'country' => $r['country'],
			'ht' => $ht, 'lg' => $lg, 'chk' => $chk, 'com' => ukfd_is_commercial_first( $id ) ? 0 : 1,
		);
	}
	usort( $out, function ( $x, $y ) {
		return array( $x['com'], '' === $x['ht'], $x['county'], $x['name'] ) <=> array( $y['com'], '' === $y['ht'], $y['county'], $y['name'] );
	} );
	set_transient( 'ukfd_hl_v1', $out, 6 * HOUR_IN_SECONDS );
	return $out;
}

function ukfd_g_src_link( $u ) {
	return '<a href="' . esc_url( $u ) . '" rel="nofollow noopener" target="_blank">Official source (' . esc_html( ukfd_domain( $u ) ) . ')</a>';
}

add_shortcode( 'ukfd_first_lake', function () {
	$rows = ukfd_first_rows();
	$cl   = array(
		'A rod licence for every angler who needs one (see GOV.UK above), on your phone or printed.',
		'Book or check the day ticket with the fishery, and read its rules before you go (hook sizes, barbless, nets, bait bans).',
		'Rod, reel and line to suit the venue, with spare hooks, leads and hooklinks.',
		'A landing net and an unhooking mat. Many fisheries insist on both for carp.',
		'Fish-care kit if the venue asks for it, such as antiseptic for mouth wounds.',
		'Disgorger or forceps, scissors or line cutter, and a bucket for bait.',
		'Bait the venue allows. Ask what is working when you arrive.',
		'Warm and waterproof clothes, a seat or chair, food, drink and a phone charger.',
		'Take all your litter and line home.',
	);
	$h  = '<div class="uf-first"><p class="uf-chintro">Carp fisheries where the adult day ticket on the venue&rsquo;s own website is £' . UKFD_FIRST_MAX . ' or less, with the date we checked it. ' . count( $rows ) . ' venues are listed, commercial fisheries first. Prices change, so confirm with the venue before you go.</p>';
	$h .= '<h2>Rod licence</h2><p>Rod licence rules, who needs one and current prices are on GOV.UK: <a href="https://www.gov.uk/fishing-licences">Fishing licences (GOV.UK)</a> and <a href="https://www.gov.uk/fishing-licences/buy-a-fishing-licence">Buy a rod fishing licence (GOV.UK)</a>.</p>';
	$h .= '<h2>First-session checklist</h2><ul class="uf-firstcl">' . implode( '', array_map( function ( $s ) { return '<li>' . esc_html( $s ) . '</li>'; }, $cl ) ) . '</ul>';
	$h .= '<h2>Carp lakes with a day ticket of £' . UKFD_FIRST_MAX . ' or less</h2>';
	if ( ! $rows ) {
		return $h . '<p>No venues have a checked price this low yet.</p></div>';
	}
	$h .= '<ol class="uf-chl">';
	foreach ( $rows as $v ) {
		$h .= '<li><a href="' . esc_url( $v['url'] ) . '">' . esc_html( $v['name'] ) . '</a> <b>' . esc_html( ukfd_gbp( $v['price'] ) ) . '</b>'
			. ( $v['rod'] && '1 rod' !== $v['rod'] ? ' <span class="uf-chrod">(' . esc_html( $v['rod'] ) . ')</span>' : '' )
			. '<span class="uf-chmeta">Adult day ticket · ' . esc_html( $v['county'] ) . ' · Checked ' . esc_html( ukfd_date( $v['chk'] ) ) . ' · ' . ukfd_g_src_link( $v['src'] ) . '</span></li>';
	}
	return $h . '</ol><p class="uf-chmore"><a href="' . esc_url( home_url( '/cheapest-carp-day-tickets/' ) ) . '">Cheapest day tickets in every county</a></p></div>';
} );

add_shortcode( 'ukfd_hot_tubs_lodges', function () {
	$rows = ukfd_hl_rows();
	$nh   = count( array_filter( wp_list_pluck( $rows, 'ht' ) ) );
	$nl   = count( array_filter( wp_list_pluck( $rows, 'lg' ) ) );
	$h    = '<div class="uf-hl"><p class="uf-chintro">Carp fisheries whose own website confirms a hot tub (' . $nh . ' venues) or lodges to stay in (' . $nl . ' venues), with the date we checked. Commercial fisheries are first. Hot tubs are usually only with some lodges, so check with the venue when you book.</p><ol class="uf-chl">';
	foreach ( $rows as $v ) {
		$t = array_filter( array( $v['ht'] ? 'Hot tub' : '', $v['lg'] ? 'Lodges' : '' ) );
		$s = array_unique( array_filter( array( $v['ht'], $v['lg'] ) ) );
		$h .= '<li><a href="' . esc_url( $v['url'] ) . '">' . esc_html( $v['name'] ) . '</a> <b>' . esc_html( implode( ' + ', $t ) ) . '</b>'
			. '<span class="uf-chmeta">' . esc_html( $v['county'] ) . ' · Checked ' . esc_html( ukfd_date( $v['chk'] ) ) . ' · ' . implode( ' · ', array_map( 'ukfd_g_src_link', $s ) ) . '</span></li>';
	}
	return $h . '</ol></div>';
} );

add_filter( 'wpseo_metadesc', function ( $d ) {
	if ( '' !== trim( (string) $d ) ) { return $d; }
	if ( is_page( 'first-carp-lake-under-10' ) ) { return 'Carp lakes with a day ticket of £10 or less, from venues\' own websites with checked dates, plus a first-session checklist and rod licence links.'; }
	if ( is_page( 'carp-lakes-hot-tubs-lodges' ) ) { return 'UK carp fisheries whose own websites confirm hot tubs or lodges, with the date we checked each one.'; }
	return $d;
}, 20 );
