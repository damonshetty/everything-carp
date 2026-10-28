<?php
/**
 * TRIAL trip planner (test copy only until Damon says yes). /trip-planner/
 * Plans 1-5 days from our own venue data (official-sourced fields only; £0 guards via ukfd_gbp, commercial-first,
 * trout-only hidden, syndicate / closed / members-only / residents left out because there is no ticket to buy).
 * Nearby amenities: OpenStreetMap (ODbL), precomputed into inc/data/trip-osm.json by scripts/trip-osm-build.py.
 * Stores nothing: the plan is built from the URL each time. Every planner URL is noindex.
 */
defined( 'ABSPATH' ) || exit;
defined( 'UKFD_TRIP_TRIAL' ) || define( 'UKFD_TRIP_TRIAL', true );

function ukfd_trip_url( $args = array() ) { return add_query_arg( $args, home_url( '/trip-planner/' ) ); }

add_action( 'init', function () { add_rewrite_rule( '^trip-planner/?$', 'index.php?ukfd_trip=1', 'top' ); }, 20 );
add_action( 'wp_loaded', function () { $r = get_option( 'rewrite_rules' ); if ( is_array( $r ) && ! isset( $r['^trip-planner/?$'] ) ) { flush_rewrite_rules( false ); } } );
add_filter( 'query_vars', function ( $v ) { $v[] = 'ukfd_trip'; return $v; } );

/* ---------- input (all whitelisted) ---------- */
function ukfd_trip_in() {
	$g = function ( $k, $d = '' ) { return isset( $_GET[ $k ] ) ? sanitize_text_field( wp_unslash( $_GET[ $k ] ) ) : $d; }; // phpcs:ignore
	$in = array(
		'q' => mb_substr( trim( $g( 'q' ) ), 0, 60 ),
		'r' => (int) $g( 'r', 20 ),
		'd' => max( 1, min( 5, (int) $g( 'd', 2 ) ) ),
		'b' => max( 0, min( 500, (int) $g( 'b', 0 ) ) ),
		'm' => 'long' === $g( 'm' ) ? 'long' : 'hop',
		'n' => in_array( $g( 'n' ), array( 'day', 'night' ), true ) ? $g( 'n' ) : 'any',
		's' => in_array( $g( 's' ), array( 'lodge', 'bivvy' ), true ) ? $g( 's' ) : 'any',
		'w' => 'yes' === $g( 'w' ) ? 'yes' : '',
	);
	if ( ! in_array( $in['r'], array( 10, 20, 30, 50 ), true ) ) { $in['r'] = 20; }
	return $in;
}

/* ---------- data ---------- */
function ukfd_trip_osm() {
	static $o = null;
	if ( null === $o ) { $f = __DIR__ . '/data/trip-osm.json'; $o = is_readable( $f ) ? (array) json_decode( (string) file_get_contents( $f ), true ) : array(); }
	return $o;
}
function ukfd_trip_rows() {
	global $wpdb;
	$sql = 'SELECT d.* FROM ' . ukfd_join() . ' WHERE ' . ukfd_carp_where( 'd' ) . ( function_exists( 'ukfd_trout_and_not' ) ? ukfd_trout_and_not( 'd' ) : '' ) . " AND d.latitude <> '' AND d.longitude <> ''";
	return $wpdb->get_results( $sql, ARRAY_A ); // phpcs:ignore
}
/** True when an angler can buy a ticket: not syndicate / closed / residents / members-only / group-only. */
function ukfd_trip_bookable( $r ) {
	$tags = array_map( 'trim', explode( ',', (string) $r['post_tags'] ) );
	foreach ( array( 'Syndicate', 'Membership closed', 'Residents only' ) as $t ) { if ( in_array( $t, $tags, true ) ) { return false; } }
	if ( in_array( (string) $r['booking_type'], array( 'members_only', 'group_only' ), true ) ) { return false; }
	if ( ukfd_is_daera_pae( $r ) ) { return true; }
	return in_array( (string) $r['booking_type'], array( 'walk_up', 'prebook' ), true );
}
function ukfd_trip_price( $r, $k ) { $p = ukfd_gbp( $r[ $k ] ?? '' ); return $p ? (float) $r[ $k ] : null; }
function ukfd_trip_day_price( $r ) {
	foreach ( array( 'day_per_angler', 'day_2rod', 'day_1rod', 'day_3rod' ) as $k ) {
		if ( null !== ( $p = ukfd_trip_price( $r, $k ) ) && ( ! function_exists( 'ukfd_is_day_ticket_field' ) || ukfd_is_day_ticket_field( $r, $k ) ) ) { return $p; }
	}
	return null;
}
/** Cost estimate for $days at one venue: array( total|null, label ). Night prices only when night fishing is allowed. */
function ukfd_trip_cost( $r, $days, $mode, $n ) {
	$night = ukfd_night_ok( $r ) && 'Yes' === (string) $r['night_fishing_filter'];
	$p24 = $night ? ukfd_trip_price( $r, 'night_24h' ) : null; $p48 = $night ? ukfd_trip_price( $r, 'night_48h' ) : null; $pn = $night ? ukfd_trip_price( $r, 'night_session' ) : null;
	$day = ukfd_trip_day_price( $r );
	if ( 'long' === $mode || 'night' === $n ) {
		if ( $days >= 2 && $p48 ) { $t = floor( $days / 2 ) * $p48 + ( $days % 2 ) * ( $p24 ?: $p48 / 2 ); return array( $t, $days * 24 . 'h session (48h tickets' . ( $days % 2 ? ' + 24h' : '' ) . ')' ); }
		if ( $p24 ) { return array( $days * $p24, $days . ' × 24h ticket' ); }
		if ( $pn && $day ) { return array( $days * ( $pn + $day ), $days . ' × day + night ticket' ); }
		if ( 'night' === $n || 'long' === $mode ) { return array( null, 'night price not listed' ); }
	}
	if ( $day ) { return array( $days * $day, ( $days > 1 ? $days . ' × ' : '' ) . 'day ticket' ); }
	return array( null, 'price not listed' );
}
function ukfd_trip_has_lodge( $r ) { return '' !== trim( (string) $r['accommodation_types'] ) || '' !== trim( (string) $r['accommodation'] ); }

/** Resolve the place: array( 'kind'=>point|county|nation|ambig|none, ... ). Reuses the search box matching. */
function ukfd_trip_place( $q ) {
	if ( '' === $q ) { return array( 'kind' => 'none' ); }
	if ( function_exists( 'ukfd_pc_parse' ) && ukfd_pc_parse( $q ) ) {
		$g = ukfd_geocode( $q );
		return $g ? array( 'kind' => 'point', 'lat' => $g[0], 'lon' => $g[1], 'label' => strtoupper( $q ) ) : array( 'kind' => 'bad' );
	}
	$n = function_exists( 'ukfd_near_resolve' ) ? ukfd_near_resolve( $q ) : null;
	if ( ! $n ) { return array( 'kind' => 'bad' ); }
	if ( 'point' === $n['type'] ) { return array( 'kind' => 'point', 'lat' => $n['lat'], 'lon' => $n['lon'], 'label' => $n['label'] ); }
	if ( 'county' === $n['type'] || 'nation' === $n['type'] ) { return array( 'kind' => $n['type'], 'label' => $n['label'] ); }
	if ( 'ambig' === $n['type'] ) { return array( 'kind' => 'ambig', 'opts' => $n['opts'] ); }
	return array( 'kind' => 'bad' );
}

function ukfd_trip_candidates( $in, $pl ) {
	$out = array();
	foreach ( ukfd_trip_rows() as $r ) {
		if ( ! ukfd_trip_bookable( $r ) ) { continue; }
		$lat = (float) $r['latitude']; $lon = (float) $r['longitude'];
		if ( 'point' === $pl['kind'] ) {
			$mi = ukfd_near_mi( $pl['lat'], $pl['lon'], $lat, $lon );
			if ( $mi > $in['r'] ) { continue; }
		} elseif ( 'county' === $pl['kind'] ) {
			$l = strtolower( $pl['label'] );
			if ( strtolower( (string) $r['county'] ) !== $l && strtolower( (string) $r['region'] ) !== $l && strtolower( 'County ' . $r['county'] ) !== $l ) { continue; }
			$mi = null;
		} elseif ( 'nation' === $pl['kind'] ) {
			if ( strtolower( (string) $r['country'] ) !== strtolower( $pl['label'] ) ) { continue; }
			$mi = null;
		} else { continue; }
		$night = ukfd_night_ok( $r ) && 'Yes' === (string) $r['night_fishing_filter'];
		if ( ( 'night' === $in['n'] || 'long' === $in['m'] || 'bivvy' === $in['s'] ) && ! $night ) { continue; }
		if ( 'lodge' === $in['s'] && ! ukfd_trip_has_lodge( $r ) ) { continue; }
		if ( 'yes' === $in['w'] && 'yes' !== (string) $r['winter_open'] ) { continue; }
		$days = 'long' === $in['m'] ? $in['d'] : 1;
		list( $cost, $clab ) = ukfd_trip_cost( $r, $days, $in['m'], $in['n'] );
		if ( $in['b'] && null !== $cost && $cost / $days > $in['b'] ) { continue; }
		$out[] = array( 'r' => $r, 'mi' => $mi, 'cost' => $cost, 'clab' => $clab, 'cf' => ukfd_is_commercial_first( $r['post_id'] ) ? 0 : 1 );
	}
	usort( $out, function ( $a, $b ) {
		if ( $a['cf'] !== $b['cf'] ) { return $a['cf'] - $b['cf']; } // commercial first, always
		if ( ( null === $a['cost'] ) !== ( null === $b['cost'] ) ) { return null === $a['cost'] ? 1 : -1; } // listed price before unlisted
		if ( null !== $a['mi'] && null !== $b['mi'] ) { return $a['mi'] <=> $b['mi']; }
		return strcmp( $a['r']['post_title'], $b['r']['post_title'] );
	} );
	return $out;
}

/* ---------- page ---------- */
add_action( 'wp', function () {
	if ( '' === (string) get_query_var( 'ukfd_trip' ) ) { return; }
	add_filter( 'pre_get_document_title', function () { return 'Carp Fishing Trip Planner | ' . ukfd_site_name(); }, 2000 );
	add_filter( 'wpseo_title', function () { return 'Carp Fishing Trip Planner | ' . ukfd_site_name(); }, 100 );
	foreach ( array( 'wpseo_canonical', 'wpseo_metadesc', 'wpseo_json_ld_output' ) as $f ) { add_filter( $f, '__return_false', 100 ); }
	remove_action( 'wp_head', 'blockstrap_default_meta_description' );
	add_filter( 'wp_robots', function () { return array( 'noindex' => true, 'follow' => true ); }, 9999 ); // trial + plan URLs: never indexed
	add_action( 'wp_head', function () { echo '<meta name="description" content="Plan a 1 to 5 day carp fishing trip: venues with official prices, night fishing, nearby tackle shops, food and places to stay.">' . "\n"; }, 3 );
	add_action( 'wp_enqueue_scripts', function () { list( $u, $v ) = ukfd_asset( 'assets/css/trip.css' ); wp_enqueue_style( 'ukfd-trip', $u, array( 'ukfd' ), $v ); }, 30 );
} );
add_action( 'template_redirect', function () {
	if ( '' === (string) get_query_var( 'ukfd_trip' ) ) { return; }
	status_header( 200 ); nocache_headers();
	$out  = do_blocks( '<!-- wp:template-part {"slug":"header","tagName":"header","className":"site-header uf-site-header"} /-->' );
	$out .= '<main class="wp-block-group uf-main" id="main">' . ukfd_trip_render() . '</main>' . do_blocks( '<!-- wp:ukfd/site-footer /-->' );
	echo '<!DOCTYPE html><html ' . get_language_attributes() . '><head><meta charset="' . esc_attr( get_bloginfo( 'charset' ) ) . '"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . esc_html( wp_get_document_title() ) . '</title>'; // phpcs:ignore
	wp_head();
	echo '</head><body class="' . esc_attr( implode( ' ', get_body_class( 'uf-listing-body uf-trip-body' ) ) ) . '">';
	wp_body_open(); echo $out; wp_footer(); // phpcs:ignore
	echo '</body></html>'; exit;
}, 5 );

function ukfd_trip_sel( $name, $opts, $cur, $label ) {
	$h = '<label class="uf-tp-f"><span>' . esc_html( $label ) . '</span><select name="' . esc_attr( $name ) . '">';
	foreach ( $opts as $v => $t ) { $h .= '<option value="' . esc_attr( $v ) . '"' . selected( (string) $cur, (string) $v, false ) . '>' . esc_html( $t ) . '</option>'; }
	return $h . '</select></label>';
}
function ukfd_trip_form( $in ) {
	$h  = '<form class="uf-tp-form" method="get" action="' . esc_url( ukfd_trip_url() ) . '" role="search">';
	$h .= '<label class="uf-tp-f uf-tp-q"><span>Where from? Town, county or postcode</span><input name="q" value="' . esc_attr( $in['q'] ) . '" placeholder="e.g. Maidstone, Kent, BT1 or LE12" required autocomplete="off" maxlength="60"></label>';
	$h .= ukfd_trip_sel( 'r', array( 10 => 'Within 10 miles', 20 => 'Within 20 miles', 30 => 'Within 30 miles', 50 => 'Within 50 miles' ), $in['r'], 'Travel range' );
	$h .= ukfd_trip_sel( 'd', array( 1 => '1 day', 2 => '2 days', 3 => '3 days', 4 => '4 days', 5 => '5 days' ), $in['d'], 'How long?' );
	$h .= ukfd_trip_sel( 'm', array( 'hop' => 'Lake-hop: a new venue each day', 'long' => 'One long session at one venue' ), $in['m'], 'Trip style' );
	$h .= ukfd_trip_sel( 'n', array( 'any' => 'Days or nights', 'day' => 'Day tickets only', 'night' => 'Night fishing (24–48h)' ), $in['n'], 'Fishing' );
	$h .= ukfd_trip_sel( 's', array( 'any' => 'No preference', 'bivvy' => 'Bivvy on the bank', 'lodge' => 'Lodge or on-site stay' ), $in['s'], 'Where will you sleep?' );
	$h .= ukfd_trip_sel( 'b', array( 0 => 'Any budget', 10 => 'Up to £10 a day', 15 => 'Up to £15 a day', 20 => 'Up to £20 a day', 30 => 'Up to £30 a day', 50 => 'Up to £50 a day' ), $in['b'], 'Ticket budget' );
	$h .= '<label class="uf-tp-chk"><input type="checkbox" name="w" value="yes"' . checked( $in['w'], 'yes', false ) . '> Winter: only venues that say they open all year</label>';
	return $h . '<button class="uf-btn green" type="submit">Plan my trip</button></form>';
}

function ukfd_trip_osm_list( $items, $max = 3 ) {
	if ( ! $items ) { return '<li class="uf-meta">None found in OpenStreetMap nearby</li>'; }
	$h = '';
	foreach ( array_slice( $items, 0, $max ) as $i ) {
		$map = 'https://www.openstreetmap.org/?mlat=' . $i[2] . '&mlon=' . $i[3] . '#map=17/' . $i[2] . '/' . $i[3];
		$h  .= '<li><a href="' . esc_url( $map ) . '" rel="noopener nofollow" target="_blank">' . esc_html( $i[0] ) . '</a> <small>' . esc_html( number_format( $i[1], 1 ) ) . ' km</small></li>';
	}
	return $h;
}
function ukfd_trip_day_card( $c, $label, $in, $wx ) {
	$r = $c['r']; $id = (int) $r['post_id']; $url = get_permalink( $id );
	$osm = ukfd_trip_osm()[ $id ] ?? array();
	$h  = '<article class="uf-tp-day"><p class="uf-tp-dlab">' . esc_html( $label ) . '</p>';
	$h .= '<h3><a href="' . esc_url( $url ) . '">' . esc_html( html_entity_decode( $r['post_title'] ) ) . '</a></h3>';
	$h .= '<p class="uf-meta">' . esc_html( trim( $r['city'] . ', ' . $r['county'], ', ' ) ) . ( $r['zip'] ? ' · ' . esc_html( $r['zip'] ) : '' ) . ( null !== $c['mi'] ? ' · ' . esc_html( number_format( $c['mi'], 1 ) ) . ' miles away' : '' ) . '</p>';
	$chips = array();
	if ( $b = ukfd_book( $r ) ) { $chips[] = $b; }
	if ( ukfd_night_ok( $r ) && 'Yes' === (string) $r['night_fishing_filter'] ) { $chips[] = 'Night fishing'; }
	if ( ukfd_trip_has_lodge( $r ) ) { $chips[] = 'Stay on site'; }
	if ( 'yes' === (string) $r['winter_open'] ) { $chips[] = 'Open all year'; }
	if ( ! $c['cf'] ) { $chips[] = ucfirst( ukfd_venue_class( $r )[0] ) . ' water'; }
	$h .= '<p class="uf-tp-chips">' . implode( '', array_map( function ( $x ) { return '<span>' . esc_html( $x ) . '</span>'; }, $chips ) ) . '</p>';
	$h .= '<dl class="uf-tp-dl">';
	foreach ( ukfd_price_rows( $r ) as $pr ) { $h .= '<dt>' . esc_html( $pr[0] ) . '</dt><dd>' . wp_kses( $pr[1], array( 'small' => array() ) ) . '</dd>'; }
	if ( '' !== trim( (string) $r['max_rods'] ) ) { $h .= '<dt>Max rods</dt><dd>' . esc_html( $r['max_rods'] ) . '</dd>'; }
	if ( '' !== trim( (string) $r['close_season'] ) ) { $h .= '<dt>Close season</dt><dd>See venue page</dd>'; }
	$h .= '</dl>';
	$h .= '<p class="uf-tp-acts"><a class="uf-btn" href="' . esc_url( $url ) . '">Venue details and rules ›</a>';
	$bu = $r['booking_url'] ?: ( $r['permit_online_url'] ?: '' );
	if ( $bu ) { $h .= ' <a class="uf-btn green" href="' . esc_url( $bu ) . '" rel="noopener nofollow" target="_blank">Book or buy online<span class="uf-sr"> (opens in a new tab)</span></a>'; }
	$h .= '</p>';
	if ( $wx ) { $h .= ukfd_weather_box( $r ); }
	$h .= '<details class="uf-tp-near"' . ( $osm ? ' open' : '' ) . '><summary>Nearby: tackle, food, pubs and stays</summary>';
	if ( ukfd_trip_has_lodge( $r ) ) { $h .= '<p><b>Stay at the venue first:</b> this venue lists on-site accommodation (' . esc_html( $r['accommodation_types'] ?: 'see venue' ) . '). Check and book with the venue.</p>'; }
	$h .= '<div class="uf-tp-ngrid">';
	foreach ( array( 't' => 'Tackle and bait shops', 'f' => 'Takeaways and cafés', 'p' => 'Pubs', 's' => 'Places to stay' ) as $k => $t ) { $h .= '<div><h4>' . esc_html( $t ) . '</h4><ul>' . ukfd_trip_osm_list( $osm[ $k ] ?? array() ) . '</ul></div>'; }
	$h .= '</div><p class="uf-meta">Within about 8 km, straight-line. Not checked by us: opening hours and bait stock can change, so call ahead.</p></details>';
	return $h . '</article>';
}

function ukfd_trip_checklist( $nations, $in ) {
	$night = 'night' === $in['n'] || 'long' === $in['m'] || 'bivvy' === $in['s'];
	$h  = '<section class="uf-box uf-tp-check" aria-labelledby="tp-ck"><h2 id="tp-ck">Session checklist</h2><ul class="uf-tp-cl">';
	$items = array( 'Ticket or permit booked (or cash/card for walk-up, check the venue page)', 'Rods, reels, landing net (check the minimum net size in the venue rules)', 'Unhooking mat or cradle, forceps, fish care kit', 'Bait that the venue allows (some ban nuts or high-oil baits)', 'Warm and waterproof layers, food and drink, phone charged' );
	if ( $night ) { array_push( $items, 'Bivvy, bedchair and sleeping bag', 'Head torch (red light keeps the bank dark for others)', 'Gas cooker only where allowed: many venues ban fires and BBQs' ); }
	foreach ( $items as $i ) { $h .= '<li><label><input type="checkbox"> ' . esc_html( $i ) . '</label></li>'; }
	$h .= '</ul><h3>Licences</h3><ul>';
	if ( array_intersect( array( 'England', 'Wales' ), $nations ) ) { $h .= '<li>England and Wales: anglers 13 and over need a rod fishing licence. <a href="https://www.gov.uk/fishing-licences/buy-a-fishing-licence" rel="noopener" target="_blank">Buy one on GOV.UK<span class="uf-sr"> (opens in a new tab)</span></a></li>'; }
	if ( in_array( 'Northern Ireland', $nations, true ) ) { $h .= '<li>Northern Ireland: you need an NI rod licence (DAERA or Loughs Agency area) and often a permit. <a href="https://www.nidirect.gov.uk/articles/angling-permits-and-licences" rel="noopener" target="_blank">nidirect angling licences<span class="uf-sr"> (opens in a new tab)</span></a></li>'; }
	if ( in_array( 'Scotland', $nations, true ) ) { $h .= '<li>Scotland: no national rod licence, but you always need the venue’s permission or permit.</li>'; }
	$h .= '</ul><p class="uf-tp-safe">Under 16? We recommend you fish with a responsible adult. Some venues set their own age rules for night fishing, so check the venue page.</p>';
	$h .= '<h3>Brush up before you go</h3><ul class="uf-tp-learn">';
	$ls = array( array( 'beginner', 'handling-carp-safely', 'Handling carp safely' ), array( 'beginner', 'rod-licences-and-rules', 'Rod licences and rules' ) );
	if ( $night || $in['w'] ) { $ls[] = array( 'advanced', 'seasonal-carp-tactics', 'Season-by-season tactics' ); }
	foreach ( $ls as $l ) { $h .= '<li><a href="' . esc_url( function_exists( 'ukfd_learn_url' ) ? ukfd_learn_url( $l[0], $l[1] ) : home_url( '/learn/' ) ) . '">' . esc_html( $l[2] ) . ' ›</a></li>'; }
	return $h . '</ul></section>';
}

function ukfd_trip_render() {
	$in = ukfd_trip_in();
	$h  = '<div class="uf uf-trip"><div class="uf-wrap"><nav class="uf-crumb" aria-label="Breadcrumb"><a href="' . esc_url( home_url( '/' ) ) . '">Home</a> › <span aria-current="page">Trip planner</span></nav>';
	$h .= '<p class="uf-tp-trial">Trial version: please tell us what you think.</p><h1>Carp fishing trip planner</h1>';
	$h .= '<p class="uf-lead">Tell us where you’re starting from, how far you’ll travel and for how long. We’ll pick a venue for each day, add the prices we have from the venue’s own website, and show tackle shops, food and places to stay nearby.</p>';
	$h .= ukfd_trip_form( $in );
	if ( '' === $in['q'] ) { return $h . '</div></div>'; }
	$pl = ukfd_trip_place( $in['q'] );
	if ( 'ambig' === $pl['kind'] ) {
		$h .= '<div class="uf-box"><h2>Which one did you mean?</h2><ul>';
		foreach ( $pl['opts'] as $o ) { $lab = is_array( $o ) ? ( $o['label'] ?? reset( $o ) ) : $o; $h .= '<li><a href="' . esc_url( ukfd_trip_url( array_merge( $in, array( 'q' => $lab ) ) ) ) . '">' . esc_html( $lab ) . '</a></li>'; }
		return $h . '</ul></div></div></div>';
	}
	if ( ! in_array( $pl['kind'], array( 'point', 'county', 'nation' ), true ) ) { return $h . '<div class="uf-box"><p>We couldn’t find “' . esc_html( $in['q'] ) . '”. Try a town, a county or the first part of a postcode.</p></div></div></div>'; }
	$cands = ukfd_trip_candidates( $in, $pl );
	$where = 'point' === $pl['kind'] ? 'within ' . $in['r'] . ' miles of ' . $pl['label'] : 'in ' . $pl['label'];
	if ( ! $cands ) { return $h . '<div class="uf-box"><p>No venues match those choices ' . esc_html( $where ) . '. Try a longer travel range, a bigger budget or “No preference”.</p></div></div></div>'; }
	$plan = array(); $days = $in['d'];
	if ( 'long' === $in['m'] ) { $plan[] = array( $cands[0], 1 === $days ? 'Your session' : 'Days 1–' . $days . ': one long session' ); }
	else { for ( $i = 0; $i < $days && $i < count( $cands ); $i++ ) { $plan[] = array( $cands[ $i ], 'Day ' . ( $i + 1 ) ); } }
	$total = 0; $unknown = 0; $nations = array();
	foreach ( $plan as $p ) { $nations[] = (string) $p[0]['r']['country']; if ( null === $p[0]['cost'] ) { $unknown++; } else { $total += $p[0]['cost']; } }
	$h .= '<section class="uf-tp-plan" aria-labelledby="tp-h"><h2 id="tp-h">Your ' . $days . '-day plan ' . esc_html( $where ) . '</h2>';
	$h .= '<p class="uf-tp-sum"><b>Estimated tickets: ' . ( $total ? '£' . esc_html( number_format( $total, $total == floor( $total ) ? 0 : 2 ) ) : '—' ) . '</b> per angler' . ( $unknown ? ' (plus ' . $unknown . ' venue' . ( $unknown > 1 ? 's' : '' ) . ' with no listed price)' : '' ) . '. ' . esc_html( implode( '; ', array_map( function ( $p ) { return $p[0]['clab']; }, $plan ) ) ) . '. Prices from the venues’ own websites when we last checked; confirm before you go.</p>';
	if ( 'hop' === $in['m'] && count( $plan ) < $days ) { $h .= '<p class="uf-meta">Only ' . count( $plan ) . ' venue' . ( count( $plan ) > 1 ? 's' : '' ) . ' matched, so the plan is shorter. Try “One long session” or a longer range.</p>'; }
	$h .= '<p class="uf-tp-tools"><button type="button" class="uf-btn" data-tp-share>Copy share link</button> <button type="button" class="uf-btn" onclick="window.print()">Print plan</button> <span class="uf-meta" data-tp-msg role="status"></span></p>';
	foreach ( $plan as $i => $p ) { $h .= ukfd_trip_day_card( $p[0], $p[1], $in, $i < 2 ); }
	$alts = array_slice( $cands, count( $plan ), 4 );
	if ( $alts ) {
		$h .= '<div class="uf-box uf-tp-alts"><h3>Swap a day: other venues that fit</h3><ul>';
		foreach ( $alts as $a ) { $h .= '<li><a href="' . esc_url( get_permalink( $a['r']['post_id'] ) ) . '">' . esc_html( html_entity_decode( $a['r']['post_title'] ) ) . '</a> <small>' . esc_html( ( null !== $a['mi'] ? number_format( $a['mi'], 1 ) . ' mi · ' : '' ) . ( null !== $a['cost'] ? '£' . ( $a['cost'] == floor( $a['cost'] ) ? (int) $a['cost'] : number_format( $a['cost'], 2 ) ) . ' ' . $a['clab'] : $a['clab'] ) ) . '</small></li>'; }
		$h .= '</ul></div>';
	}
	$h .= '</section>' . ukfd_trip_checklist( array_unique( $nations ), $in );
	$h .= '<p class="uf-meta uf-tp-credit">Venues, prices and rules: Everything Carp, from each venue’s official website. Nearby places: © <a href="https://www.openstreetmap.org/copyright" rel="noopener" target="_blank">OpenStreetMap contributors</a>, ODbL. Nothing you type here is saved.</p>';
	$h .= '<script>document.addEventListener("click",function(e){var b=e.target.closest("[data-tp-share]");if(!b)return;var m=document.querySelector("[data-tp-msg]"),u=location.href;if(navigator.share){navigator.share({title:document.title,url:u}).catch(function(){});return;}navigator.clipboard&&navigator.clipboard.writeText(u).then(function(){m.textContent="Link copied";});});</script>';
	return $h . '</div></div>';
}
