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
/* Review SHOULD-9: server-rendered page, so no jQuery / Bootstrap / GeoDirectory / map scripts. */
add_filter( 'ukfd_lean_js', function ( $l ) { return $l || '' !== (string) get_query_var( 'ukfd_trip' ); } );
add_filter( 'ukfd_lean_css', function ( $l ) { return $l || '' !== (string) get_query_var( 'ukfd_trip' ); } );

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
		// review-1101 (d): stay choice is ?sl= (was ?s=, which WordPress reads as a site search and so set a /search/ canonical).
		'sl' => in_array( $g( 'sl' ), array( 'lodge', 'bivvy' ), true ) ? $g( 'sl' ) : 'any',
		'w' => 'yes' === $g( 'w' ) ? 'yes' : '',
	);
	if ( ! in_array( $in['r'], array( 10, 20, 30, 50 ), true ) ) { $in['r'] = 20; }
	// Review MUST-3: a full postcode can point to a home, so only the first part (ME14) is ever used, shown or shared.
	if ( function_exists( 'ukfd_pc_parse' ) && ( $pc = ukfd_pc_parse( $in['q'] ) ) ) { $in['full_pc'] = '' !== $pc[1]; $in['q'] = $pc[0]; }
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
	foreach ( array( 'day_per_angler', 'day_1rod', 'day_2rod', 'day_3rod' ) as $k ) { // review MUST-1: same field and order as ukfd_price_rows (the card)
		if ( null !== ( $p = ukfd_trip_price( $r, $k ) ) && ( ! function_exists( 'ukfd_is_day_ticket_field' ) || ukfd_is_day_ticket_field( $r, $k ) ) ) { return array( $p, 'day_per_angler' !== $k ); }
	}
	return null;
}
/**
 * Cost for $days at one venue (review MUST-1): array( total|null, working label, from?, extra card rows ).
 * Uses only prices the card shows; a 48h / night ticket that the card would not list is added as its own row.
 */
function ukfd_trip_cost( $r, $days, $mode, $n ) {
	$night = ukfd_night_ok( $r ) && 'Yes' === (string) $r['night_fishing_filter'];
	$p24 = $night ? ukfd_trip_price( $r, 'night_24h' ) : null; $p48 = $night ? ukfd_trip_price( $r, 'night_48h' ) : null; $pn = $night ? ukfd_trip_price( $r, 'night_session' ) : null;
	$dp = ukfd_trip_day_price( $r ); $day = $dp ? $dp[0] : null; $from = $dp ? $dp[1] : false;
	$g = function ( $v ) { return '£' . ( floor( $v ) == $v ? (int) $v : number_format( $v, 2 ) ); };
	if ( 'long' === $mode || 'night' === $n ) {
		if ( $days >= 2 && $p48 && ( 0 === $days % 2 || $p24 ) ) {
			$k = intdiv( $days, 2 ); $parts = array_fill( 0, $k, $p48 ); if ( $days % 2 ) { $parts[] = $p24; }
			return array( array_sum( $parts ), ( $k > 1 ? $k . ' × ' : '' ) . '48h ticket ' . $g( $p48 ) . ( $days % 2 ? ' + 24h ' . $g( $p24 ) : '' ), false, array( array( '48h ticket', $g( $p48 ) ) ) );
		}
		if ( $p24 ) { return array( $days * $p24, ( $days > 1 ? $days . ' × ' : '' ) . '24h ticket ' . $g( $p24 ), false, array( array( '24h ticket', $g( $p24 ) ) ) ); }
		if ( $pn && $day ) { return array( $days * ( $pn + $day ), ( $days > 1 ? $days . ' × ' : '' ) . '(day ' . $g( $day ) . ' + night ' . $g( $pn ) . ')', $from, array( array( 'Night session', $g( $pn ) ) ) ); }
		return array( null, 'night price not listed', false, array() );
	}
	if ( $day ) { return array( $days * $day, ( $days > 1 ? $days . ' × ' : '' ) . ( $from ? 'from ' : '' ) . $g( $day ) . ' day ticket', $from, array() ); }
	return array( null, 'price not listed', false, array() );
}
function ukfd_trip_has_lodge( $r ) { return '' !== trim( (string) $r['accommodation_types'] ) || '' !== trim( (string) $r['accommodation'] ); }

/** Resolve the place: array( 'kind'=>point|county|nation|ambig|none, ... ). Reuses the search box matching. */
function ukfd_trip_place( $q ) {
	if ( '' === $q ) { return array( 'kind' => 'none' ); }
	$split = array( 'yorkshire' => array( 'North Yorkshire', 'South Yorkshire', 'West Yorkshire', 'East Riding of Yorkshire' ), 'sussex' => array( 'East Sussex', 'West Sussex' ), 'glamorgan' => array( 'Vale of Glamorgan', 'Glamorgan' ), 'midlands' => array( 'West Midlands' ), 'lothian' => array( 'East Lothian', 'West Lothian', 'Midlothian' ) );
	$k = strtolower( trim( $q ) );
	if ( isset( $split[ $k ] ) ) { return array( 'kind' => 'ambig', 'opts' => $split[ $k ] ); }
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
		if ( ( 'night' === $in['n'] || 'long' === $in['m'] || 'bivvy' === $in['sl'] ) && ! $night ) { continue; }
		if ( 'lodge' === $in['sl'] && ! ukfd_trip_has_lodge( $r ) ) { continue; }
		if ( 'yes' === $in['w'] && 'yes' !== (string) $r['winter_open'] ) { continue; }
		$days = 'long' === $in['m'] ? $in['d'] : 1;
		list( $cost, $clab, $cfrom, $crows ) = ukfd_trip_cost( $r, $days, $in['m'], $in['n'] );
		if ( $in['b'] && null !== $cost && $cost / $days > $in['b'] ) { continue; }
		$out[] = array( 'r' => $r, 'mi' => $mi, 'cost' => $cost, 'clab' => $clab, 'from' => $cfrom, 'rows' => $crows, 'cf' => ukfd_is_commercial_first( $r['post_id'] ) ? 0 : 1 );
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
	foreach ( array( 'wpseo_metadesc', 'wpseo_json_ld_output' ) as $f ) { add_filter( $f, '__return_false', 100 ); }
	add_filter( 'wpseo_canonical', function () { return home_url( '/trip-planner/' ); }, 100 ); // review-1101 (d): every plan URL points at the planner itself
	remove_action( 'wp_head', 'blockstrap_default_meta_description' );
	add_filter( 'wp_robots', function () { return array( 'noindex' => true, 'follow' => true ); }, 9999 ); // trial + plan URLs: never indexed
	add_action( 'wp_head', function () { echo '<meta name="description" content="Plan a 1 to 5 day carp fishing trip: venues with official prices, night fishing, nearby tackle shops, food and places to stay.">' . "\n"; }, 3 );
	add_action( 'wp_enqueue_scripts', function () { list( $u, $v ) = ukfd_asset( 'assets/css/trip.css' ); wp_enqueue_style( 'ukfd-trip', $u, array( 'ukfd' ), $v ); }, 30 );
} );
add_action( 'template_redirect', function () {
	if ( '' === (string) get_query_var( 'ukfd_trip' ) ) { return; }
	// review-1101 (d): old shared links used ?s=lodge|bivvy. Move them to ?sl= so WordPress search never runs here.
	if ( isset( $_GET['s'] ) ) { $q = array_filter( wp_unslash( $_GET ), 'is_scalar' ); $sv = sanitize_text_field( (string) ( $q['s'] ?? '' ) ); unset( $q['s'] ); if ( in_array( $sv, array( 'lodge', 'bivvy' ), true ) ) { $q['sl'] = $sv; } wp_safe_redirect( add_query_arg( array_map( 'sanitize_text_field', array_map( 'strval', $q ) ), home_url( '/trip-planner/' ) ), 301 ); exit; } // phpcs:ignore
	$in = ukfd_trip_in();
	if ( ! empty( $in['full_pc'] ) ) { unset( $in['full_pc'] ); wp_safe_redirect( ukfd_trip_url( array_filter( $in ) ), 302 ); exit; }
	status_header( 200 ); nocache_headers();
	$out  = do_blocks( '<!-- wp:template-part {"slug":"header","tagName":"header","className":"site-header uf-site-header"} /-->' );
	$out .= '<main class="wp-block-group uf-main" id="main">' . ukfd_trip_render() . '</main>' . do_blocks( '<!-- wp:ukfd/site-footer /-->' );
	echo '<!DOCTYPE html><html ' . get_language_attributes() . '><head><meta charset="' . esc_attr( get_bloginfo( 'charset' ) ) . '"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . esc_html( wp_get_document_title() ) . '</title>'; // phpcs:ignore
	wp_head();
	echo '</head><body class="' . esc_attr( implode( ' ', get_body_class( 'uf-listing-body uf-trip-body' ) ) ) . '">';
	wp_body_open(); echo $out; wp_footer(); // phpcs:ignore
	echo '</body></html>'; exit;
}, 11 ); // 1.6.69.8: after Site Kit register_tag (priority 10)

function ukfd_trip_sel( $name, $opts, $cur, $label ) {
	$h = '<label class="uf-tp-f"><span>' . esc_html( $label ) . '</span><select name="' . esc_attr( $name ) . '">';
	foreach ( $opts as $v => $t ) { $h .= '<option value="' . esc_attr( $v ) . '"' . selected( (string) $cur, (string) $v, false ) . '>' . esc_html( $t ) . '</option>'; }
	return $h . '</select></label>';
}
function ukfd_trip_form( $in ) {
	$h  = '<form class="uf-tp-form" method="get" action="' . esc_url( ukfd_trip_url() ) . '" role="search">';
	$h .= '<label class="uf-tp-f uf-tp-q"><span>Where from? Town, county or postcode</span><input name="q" value="' . esc_attr( $in['q'] ) . '" placeholder="e.g. Maidstone, Kent, BT1 or LE12" aria-describedby="tp-qh" required autocomplete="off" maxlength="60"><small id="tp-qh">For a postcode we only use the first part (e.g. ME14), never your full address.</small></label>';
	$h .= ukfd_trip_sel( 'r', array( 10 => 'Within 10 miles', 20 => 'Within 20 miles', 30 => 'Within 30 miles', 50 => 'Within 50 miles' ), $in['r'], 'Travel range' );
	$h .= ukfd_trip_sel( 'd', array( 1 => '1 day', 2 => '2 days', 3 => '3 days', 4 => '4 days', 5 => '5 days' ), $in['d'], 'How long?' );
	$h .= ukfd_trip_sel( 'm', array( 'hop' => 'Lake-hop: a new venue each day', 'long' => 'One long session at one venue' ), $in['m'], 'Trip style' );
	$h .= ukfd_trip_sel( 'n', array( 'any' => 'Days or nights', 'day' => 'Day tickets only', 'night' => 'Night fishing (24–48h)' ), $in['n'], 'Fishing' );
	$h .= ukfd_trip_sel( 'sl', array( 'any' => 'No preference', 'bivvy' => 'Bivvy on the bank', 'lodge' => 'Lodge or on-site stay' ), $in['sl'], 'Where will you sleep?' );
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
	$r = ukfd_agg_row( $c['r'] ); $id = (int) $r['post_id']; $url = get_permalink( $id );
	$osm = ukfd_trip_osm()[ $id ] ?? array();
	$h  = '<article class="uf-tp-day"><p class="uf-tp-dlab">' . esc_html( $label ) . '</p>';
	$h .= '<h3><a href="' . esc_url( $url ) . '">' . esc_html( html_entity_decode( $r['post_title'] ) ) . '</a></h3>';
	if ( ukfd_trip_has_lodge( $r ) ) { // review SHOULD-7: the venue's own stay comes first, before any OSM stays
		$lu = ukfd_agg_url( $r['booking_url'] ) ?: $r['website'];
		$h .= '<div class="uf-tp-lodge"><p><b>🏠 Stay on site</b> ' . esc_html( $r['accommodation_types'] ? ucfirst( $r['accommodation_types'] ) : 'Accommodation listed by the venue' ) . '</p>' . ( $lu ? '<a class="uf-btn" href="' . esc_url( $lu ) . '" rel="noopener nofollow" target="_blank">Check stays with the venue<span class="uf-sr"> (opens in a new tab)</span></a>' : '' ) . '</div>';
	}
	$h .= '<p class="uf-meta">' . esc_html( trim( $r['city'] . ', ' . $r['county'], ', ' ) ) . ( $r['zip'] ? ' · ' . esc_html( $r['zip'] ) : '' ) . ( null !== $c['mi'] ? ' · ' . esc_html( number_format( $c['mi'], 1 ) ) . ' miles away' : '' ) . '</p>';
	$chips = array();
	if ( $b = ukfd_book( $r ) ) { $chips[] = $b; }
	if ( ukfd_night_ok( $r ) && 'Yes' === (string) $r['night_fishing_filter'] ) { $chips[] = 'Night fishing'; }
	if ( ukfd_trip_has_lodge( $r ) ) { $chips[] = 'Stay on site'; }
	if ( 'yes' === (string) $r['winter_open'] ) { $chips[] = 'Open all year'; }
	if ( ! $c['cf'] ) { $chips[] = ucfirst( ukfd_venue_class( $r )[0] ) . ' water'; }
	$h .= '<p class="uf-tp-chips">' . implode( '', array_map( function ( $x ) { return '<span>' . esc_html( $x ) . '</span>'; }, $chips ) ) . '</p>';
	$h .= '<dl class="uf-tp-dl">';
	$shown = array();
	foreach ( ukfd_price_rows( $r ) as $pr ) { $shown[] = wp_strip_all_tags( $pr[1] ); $h .= '<dt>' . esc_html( $pr[0] ) . '</dt><dd>' . wp_kses( $pr[1], array( 'small' => array() ) ) . '</dd>'; }
	foreach ( $c['rows'] as $xr ) { // the ticket used in the total, when the card would not list it (review MUST-1)
		$dup = false; foreach ( $shown as $t ) { if ( 0 === strpos( $t, $xr[1] ) && false !== stripos( $t, substr( $xr[0], 0, 3 ) ) ) { $dup = true; } }
		if ( ! $dup ) { $h .= '<dt>' . esc_html( $xr[0] ) . '</dt><dd>' . esc_html( $xr[1] ) . '</dd>'; }
	}
	if ( '' !== trim( (string) $r['max_rods'] ) ) { $h .= '<dt>Max rods</dt><dd>' . esc_html( $r['max_rods'] ) . '</dd>'; }
	if ( '' !== trim( (string) $r['close_season'] ) ) { $h .= '<dt>Close season</dt><dd>See venue page</dd>'; }
	$h .= '</dl>';
	if ( $lc = strtotime( (string) $r['last_checked'] ) ) { $h .= '<p class="uf-meta">Prices checked ' . esc_html( gmdate( 'j M Y', $lc ) ) . ' on the venue’s website</p>'; } // review SHOULD-5
	$h .= '<p class="uf-tp-acts"><a class="uf-btn" href="' . esc_url( $url ) . '">Venue details and rules ›</a>';
	$bu = ukfd_agg_url( $r['booking_url'] ) ?: ( ukfd_agg_url( $r['permit_online_url'] ) ?: '' );
	if ( $bu ) { $h .= ' <a class="uf-btn green" href="' . esc_url( $bu ) . '" rel="noopener nofollow" target="_blank">Book or buy online<span class="uf-sr"> (opens in a new tab)</span></a>'; }
	$h .= '</p>';
	if ( $wx && ( $wb = ukfd_weather_box( $r, true ) ) ) { $h .= '<p class="uf-tp-wxnote"><b>Forecast for the next 3 days</b> near this venue. Your trip dates may differ, so check again before you go.</p>' . $wb; } // review SHOULD-11: once per plan; compact stack matches the venue box
	$h .= '<details class="uf-tp-near"' . ( $osm ? ' open' : '' ) . '><summary>Nearby: tackle, food, pubs and stays</summary>';
	$h .= '<div class="uf-tp-ngrid">';
	foreach ( array( 't' => 'Tackle and bait shops', 'f' => 'Takeaways and cafés', 'p' => 'Pubs', 's' => 'Places to stay' ) as $k => $t ) { $h .= '<div><h4>' . esc_html( $t ) . '</h4><ul>' . ukfd_trip_osm_list( $osm[ $k ] ?? array() ) . '</ul></div>'; }
	$h .= '</div><p class="uf-meta">Within about 8 km, straight-line. Not checked by us: opening hours and bait stock can change, so call ahead.</p></details>';
	return $h . '</article>';
}

function ukfd_trip_checklist( $nations, $in ) {
	$night = 'night' === $in['n'] || 'long' === $in['m'] || 'bivvy' === $in['sl'];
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
	if ( ! $cands ) { return $h . '<div class="uf-box"><p>No venues match those choices ' . esc_html( $where ) . '. Try a longer travel range, or <a href="' . esc_url( ukfd_trip_url( array_merge( $in, array( 'w' => '', 'sl' => 'any', 'b' => 0 ) ) ) ) . '">the same trip without the winter, stay and budget filters</a>.</p></div></div></div>'; }
	$plan = array(); $days = $in['d'];
	if ( 'long' === $in['m'] ) { $plan[] = array( $cands[0], 1 === $days ? 'Your session' : 'Days 1–' . $days . ': one long session' ); }
	else { for ( $i = 0; $i < $days && $i < count( $cands ); $i++ ) { $plan[] = array( $cands[ $i ], 'Day ' . ( $i + 1 ) ); } }
	$total = 0; $unknown = 0; $nations = array();
	foreach ( $plan as $p ) { $nations[] = (string) $p[0]['r']['country']; if ( null === $p[0]['cost'] ) { $unknown++; } else { $total += $p[0]['cost']; } }
	$h .= '<section class="uf-tp-plan" aria-labelledby="tp-h"><h2 id="tp-h">Your ' . $days . '-day plan ' . esc_html( $where ) . '</h2>';
	$g = function ( $v ) { return '£' . ( floor( $v ) == $v ? (int) $v : number_format( $v, 2 ) ); };
	$any_from = false; $work = array(); $nums = array();
	foreach ( $plan as $p ) { $any_from = $any_from || $p[0]['from']; $work[] = html_entity_decode( $p[0]['r']['post_title'] ) . ': ' . $p[0]['clab']; if ( null !== $p[0]['cost'] ) { $nums[] = $g( $p[0]['cost'] ); } }
	$h .= '<div class="uf-tp-sum"><p class="uf-tp-sumh"><span class="uf-tp-est">Estimate</span> <b>Tickets ' . ( $total ? ( $any_from ? 'from ' : '' ) . esc_html( $g( $total ) ) : '—' ) . '</b> per angler' . ( count( $nums ) > 1 ? ' <span class="uf-tp-work">(' . esc_html( implode( ' + ', $nums ) . ' = ' . $g( $total ) ) . ')</span>' : '' ) . '</p>';
	$h .= '<p>' . esc_html( implode( ' · ', $work ) ) . '.' . ( $unknown ? ' ' . $unknown . ' venue' . ( $unknown > 1 ? 's have' : ' has' ) . ' no listed price, so ' . ( $unknown > 1 ? 'they are' : 'it is' ) . ' not in the total.' : '' ) . ( $any_from ? ' “From” means the cheapest listed ticket (fewest rods).' : '' ) . ' Prices from the venues’ own websites on the dates shown; confirm before you go. Rod licence not included.</p></div>';
	if ( count( $cands ) < $days + 1 && ( $in['w'] || 'any' !== $in['sl'] || $in['b'] ) ) { $h .= '<p class="uf-meta">Few venues match. Try <a href="' . esc_url( ukfd_trip_url( array_merge( $in, array( 'w' => '', 'sl' => 'any', 'b' => 0 ) ) ) ) . '">the same trip without the winter, stay and budget filters</a>.</p>'; }
	if ( 'hop' === $in['m'] && count( $plan ) < $days ) { $h .= '<p class="uf-meta">Only ' . count( $plan ) . ' venue' . ( count( $plan ) > 1 ? 's' : '' ) . ' matched, so the plan is shorter. Try “One long session” or a longer range.</p>'; }
	$h .= '<p class="uf-tp-tools"><button type="button" class="uf-btn" data-tp-share>Copy share link</button> <button type="button" class="uf-btn" onclick="window.print()">Print plan</button> <span class="uf-meta" data-tp-msg role="status"></span></p>';
	foreach ( $plan as $i => $p ) { $h .= ukfd_trip_day_card( $p[0], $p[1], $in, 0 === $i ); }
	$alts = array_slice( $cands, count( $plan ), 4 );
	if ( $alts ) {
		$h .= '<div class="uf-box uf-tp-alts uf-tp-noprint"><h3>Swap a day: other venues that fit</h3><ul>';
		foreach ( $alts as $a ) { $h .= '<li><a href="' . esc_url( get_permalink( $a['r']['post_id'] ) ) . '">' . esc_html( html_entity_decode( $a['r']['post_title'] ) ) . '</a> <small>' . esc_html( ( null !== $a['mi'] ? number_format( $a['mi'], 1 ) . ' mi · ' : '' ) . ( null !== $a['cost'] ? '£' . ( $a['cost'] == floor( $a['cost'] ) ? (int) $a['cost'] : number_format( $a['cost'], 2 ) ) . ' ' . $a['clab'] : $a['clab'] ) ) . '</small></li>'; }
		$h .= '</ul></div>';
	}
	$h .= '</section>' . ukfd_trip_checklist( array_unique( $nations ), $in );
	$h .= '<p class="uf-meta uf-tp-credit">Venues, prices and rules: Everything Carp, from each venue’s official website. Nearby places: © <a href="https://www.openstreetmap.org/copyright" rel="noopener" target="_blank">OpenStreetMap contributors</a>, ODbL, data from 28 Oct 2026. Nothing you type here is saved.</p>';
	$h .= '<script>document.addEventListener("click",function(e){var b=e.target.closest("[data-tp-share]");if(!b)return;var m=document.querySelector("[data-tp-msg]"),u=location.href;if(navigator.share){navigator.share({title:document.title,url:u}).catch(function(){});return;}navigator.clipboard&&navigator.clipboard.writeText(u).then(function(){m.textContent="Link copied";});});</script>';
	return $h . '</div></div>';
}
