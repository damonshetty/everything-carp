<?php
/**
 * Listing filters. They narrow GeoDirectory's own archive/search query (no separate
 * results engine), so page counts, cards, map markers and homepage counts all agree.
 *   ?species=carp          species_tags name any carp type (crucian alone is not carp; see ukfd_carp_where)
 *   ?species=<other>       species field contains the word
 *   ?ticket=day            booking_type walk_up or prebook   (also walk_up | prebook | members)
 *   ?match=yes             match_fishing recorded (open / club / festival / carp comps / match-only lake, or yes)
 *   ?stay=yes              "Places to stay": accommodation_types recorded (lodges / camping / caravans / hook-ups / cottages & holiday lets /
 *                          B&B & rooms / holiday park), on site only (off-site wording such as "within 500 yards" is not typed)
 *   ?night=yes             night_fishing_filter = Yes, excluding Membership closed / Syndicate / Residents only (homepage night count uses the same rule)
 *   ?spec=yes             (1.5.50) Specimen waters (fishing_type includes Specimen)
 *   ?book=yes             (1.5.50) Book online (vetted booking link, as the venue page button)
 *   ?acc=camping,lodges   (1.5.50) places to stay of these types (accommodation_types)
 *   ?acc=hottub           (1.5.77) Hot tub: hot_tub = yes (the venue's own website says a place to stay on site has one).
 *                          Offered in the panel / smart search only from UKFD_HOT_TUB_MIN venues (ukfd_acc_auto_hidden()).
 *   ?lx=yes               (1.6.11) Lake exclusive: venue carries the GD tag "Lake exclusive" (official site offers the whole lake to book; inc/lake-exclusive.php)
 *   ?le10=yes             (1.5.49) £10 or less day ticket: lowest adult day-ticket price (day_per_angler / day_1rod..3rod) of £10 or less, walk-up or pre-book, not Residents only (?u10=yes from 1.5.48 still works)
 *   ?maxp=20              (1.6.70) lowest adult day-ticket price of £N or less (N 5 to 200, whole pounds), same rule and same prices as ?le10=yes
 *                          (plain-English search: "under £20"). dist / snear / sgeo_* are the existing location box fields.
 *   ?water=canal           water_type field equals the value (lake | reservoir | pond | canal | river; see ukfd_water_options) (1.5.18, all five 1.5.19)
 *   ?fac[]=parking ...     facility stored as available (parking, toilets, cafe, tackle_shop, disabled_access, showers, dogs)
 *   ?town=Burghfield       city field equals the value
 *   ?county=Kent           county field equals the value (county tags are preferred)
 *   ?nation=wales          (1.5.55) country field: england | wales | scotland | northern-ireland
 *   ?type=club | ?type=club,trout | ?type[]=club&type[]=trout
 *                          venue type = GeoDirectory category (several types = any of them)
 *   ?sort_by=az | post_modified_desc | distance_asc   (GeoDirectory sort keys)
 *   ?sort_by=commercial    (1.5.73) removed in 1.6.9: commercial fisheries come first in every sort, so an old URL with it
 *                           falls back to the default (Best match for a keyword search, nearest when located, else A–Z)
 *   ?sort_by=price_asc     cheapest adult day ticket first (lowest of day_per_angler / day_1rod..3rod); no price last (1.5.10)
 */
defined( 'ABSPATH' ) || exit;

/* 1.5.72: the *_code() lists are the defaults; labels, order, hidden options and added species come from the Filters
   settings page (inc/filter-settings.php, WP option ukfd_filter_settings). Keys and matching rules stay here. */
function ukfd_species_options() {
	return ukfd_fs_apply( 'species', ukfd_species_options_code() );
}
function ukfd_species_options_code() {
	return array( 'carp' => 'Carp', 'tench' => 'Tench', 'bream' => 'Bream', 'roach' => 'Roach', 'perch' => 'Perch', 'pike' => 'Pike', 'rudd' => 'Rudd', 'chub' => 'Chub', 'barbel' => 'Barbel', 'crucian' => 'Crucian carp', 'catfish' => 'Catfish', 'zander' => 'Zander', 'trout' => 'Trout', 'grayling' => 'Grayling' );
}
function ukfd_ticket_options() {
	return ukfd_fs_apply( 'ticket', ukfd_ticket_options_code() );
}
function ukfd_ticket_options_code() {
	return array( 'day' => 'Day ticket (walk-up or pre-book)', 'walk_up' => 'Walk-up', 'prebook' => 'Pre-book', 'members' => 'Members only' );
}
/** Venue type filter: URL key => array( label, GeoDirectory category slug ). */
function ukfd_type_map() {
	$code = ukfd_type_map_code();
	$out  = array();
	foreach ( ukfd_fs_apply( 'type', array_map( function ( $x ) { return $x[0]; }, $code ) ) as $k => $l ) {
		$out[ $k ] = array( $l, $code[ $k ][1] );
	}
	return $out;
}
function ukfd_type_map_code() {
	return array(
		'commercial' => array( 'Commercial (coarse fishery)', 'coarse-fishery' ),
		'club'       => array( 'Club water', 'club-water' ),
		'council'    => array( 'Council water', 'council-water' ),
		'crt'        => array( 'Canal & River Trust', 'canal-river-trust' ),
		'river'      => array( 'River', 'river-fishing' ),
		'trout'      => array( 'Trout fishery', 'trout-fishery' ),
		'group'      => array( 'Group booking', 'group-booking' ),
	);
}
function ukfd_type_options() {
	$o = array_map( function ( $x ) { return $x[0]; }, ukfd_type_map() );
	if ( function_exists( 'ukfd_rivers_hidden_front' ) && ukfd_rivers_hidden_front() ) { unset( $o['river'] ); } // 1.6.17 RIVER-TOGGLE
	return $o;
}
/** Water type filter (water_type field): URL key => label. "mixed" (8 venues: lakes plus river) is not offered. River (1.5.19): 38 venues, same set as ?type=river. */
function ukfd_water_options() {
	$o = ukfd_fs_apply( 'water', ukfd_water_options_code() );
	if ( function_exists( 'ukfd_rivers_hidden_front' ) && ukfd_rivers_hidden_front() ) { unset( $o['river'] ); } // 1.6.17 RIVER-TOGGLE
	return $o;
}
function ukfd_water_options_code() {
	return array( 'lake' => 'Lake', 'reservoir' => 'Reservoir', 'pond' => 'Pond', 'canal' => 'Canal', 'river' => 'River' );
}
function ukfd_fac_options() {
	return ukfd_fs_apply( 'fac', ukfd_fac_options_code() );
}
function ukfd_fac_options_code() {
	return array( 'parking' => 'Parking', 'toilets' => 'Toilets', 'cafe' => 'Café / food', 'tackle_shop' => 'Tackle shop', 'bait_on_site' => 'Bait on site', 'tackle_hire' => 'Tackle hire', 'disabled_access' => 'Disabled access', 'showers' => 'Showers', 'dogs' => 'Dogs allowed' ); // 1.5.50: + bait on site, tackle hire
}
/**
 * 1.5.50: places to stay by type (accommodation_types, confirmed by the venue): URL key => array( label, stored word ).
 * ?acc=camping or ?acc[]=camping&acc[]=lodges (every ticked type must be offered).
 */
function ukfd_acc_map() {
	$code = ukfd_acc_map_code();
	$out  = array();
	foreach ( ukfd_fs_apply( 'acc', array_map( function ( $x ) { return $x[0]; }, $code ) ) as $k => $l ) {
		$out[ $k ] = array( $l, $code[ $k ][1] );
	}
	return $out;
}
function ukfd_acc_map_code() {
	return array(
		'camping'  => array( 'Camping', 'camping' ),
		'caravans' => array( 'Caravans', 'caravans' ),
		'hookups'  => array( 'Electric hook-ups', 'hook-ups' ),
		'lodges'   => array( 'Lodges', 'lodges' ),
		'cottages' => array( 'Cottages', 'cottages' ),
		'hottub'   => array( 'Hot tub', '' ), // 1.5.77: own field hot_tub (not an accommodation type), see ukfd_filter_sql()
	);
}

/* 1.5.77 HOT-TUB (Damon 12 Oct 2026): hot_tub = 'yes' only when the venue's own website says a place to stay on site has a
   hot tub (fact check: /workspace/launch/hot-tub-factcheck.csv). The filter is held back until at least this many venues
   are confirmed, so it never shows a near-empty list. Old ?acc=hottub links still work below the threshold. */
const UKFD_HOT_TUB_MIN = 5;
function ukfd_hot_tub_count() {
	global $wpdb;
	$n = get_transient( 'ukfd_hot_tub_n_v1' );
	if ( false === $n ) {
		$t = ukfd_table();
		$n = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t} JOIN {$wpdb->posts} p ON p.ID = {$t}.post_id WHERE p.post_type = 'gd_place' AND p.post_status = 'publish' AND LOWER({$t}.hot_tub) = 'yes'" ); // phpcs:ignore -- code-only SQL
		set_transient( 'ukfd_hot_tub_n_v1', $n, DAY_IN_SECONDS );
	}
	return (int) $n;
}
/** Places-to-stay options held back automatically (not a saved setting): Hot tub below UKFD_HOT_TUB_MIN venues. */
function ukfd_acc_auto_hidden( $k ) {
	return 'hottub' === (string) $k && ukfd_hot_tub_count() < UKFD_HOT_TUB_MIN;
}
function ukfd_sort_options( $located, $keyword ) {
	$o = array(); // 1.6.9: no "Commercial fisheries first" option (commercial fisheries come first in every sort)
	if ( $keyword ) {
		$o['search_best'] = 'Best match'; // 1.6.9: first and the default for a keyword search
	}
	if ( $located ) {
		$o['distance_asc'] = 'Distance';
	}
	$o['az']                 = 'Name A–Z';
	$o['price_asc']          = 'Cheapest day ticket';
	$o['post_modified_desc'] = 'Recently updated';
	return $o;
}

function ukfd_active_filters() {
	static $f = null;
	if ( null !== $f ) {
		return $f;
	}
	$f = array();
	if ( ! empty( $_GET['species'] ) ) {
		$v = strtolower( sanitize_text_field( wp_unslash( $_GET['species'] ) ) );
		if ( isset( ukfd_species_options()[ $v ] ) ) { // only species we list; unknown values are ignored
			$f['species'] = $v;
		}
	}
	if ( ! empty( $_GET['ticket'] ) && isset( ukfd_ticket_options()[ $_GET['ticket'] ] ) ) {
		$f['ticket'] = sanitize_key( $_GET['ticket'] );
	}
	if ( ! empty( $_GET['water'] ) && is_string( $_GET['water'] ) && isset( ukfd_water_options()[ $_GET['water'] ] ) ) {
		$f['water'] = sanitize_key( $_GET['water'] );
	}
	if ( isset( $_GET['night'] ) && 'yes' === $_GET['night'] ) {
		$f['night'] = 'yes';
	}
	if ( isset( $_GET['match'] ) && 'yes' === $_GET['match'] ) {
		$f['match'] = 'yes';
	}
	if ( isset( $_GET['stay'] ) && 'yes' === $_GET['stay'] ) {
		$f['stay'] = 'yes';
	}
	if ( isset( $_GET['roof'] ) && 'yes' === $_GET['roof'] ) { // 1.5.79: lodges, cabins or cottages on site (same rule as the guide)
		$f['roof'] = 'yes';
	}
	if ( isset( $_GET['glamp'] ) && 'yes' === $_GET['glamp'] ) { // 1.6.17 GLAMP: pods, shepherd's huts, yurts, bell tents
		$f['glamp'] = 'yes';
	}
	if ( isset( $_GET['camp'] ) && 'yes' === $_GET['camp'] ) { // 1.6.16 STAY-SPLIT: tents, touring caravans, campervans
		$f['camp'] = 'yes';
	}
	if ( ( isset( $_GET['le10'] ) && 'yes' === $_GET['le10'] ) || ( isset( $_GET['u10'] ) && 'yes' === $_GET['u10'] ) ) { // 1.5.49: £10 or less day ticket (u10 = the 1.5.48 name)
		$f['le10'] = 'yes';
	}
	if ( isset( $_GET['maxp'] ) && is_scalar( $_GET['maxp'] ) && preg_match( '/^\d{1,3}$/', (string) $_GET['maxp'] ) && (int) $_GET['maxp'] >= 5 && (int) $_GET['maxp'] <= 200 ) { // 1.6.70 PLAIN-SEARCH: "under £20"
		$f['maxp'] = (int) $_GET['maxp'];
	}
	if ( isset( $_GET['lx'] ) && 'yes' === $_GET['lx'] && function_exists( 'ukfd_lx_sql' ) ) { // 1.6.11 LAKE-EXCLUSIVE
		$f['lx'] = 'yes';
	}
	foreach ( array( 'spec', 'book' ) as $k ) { // 1.5.50: specimen waters, book online
		if ( isset( $_GET[ $k ] ) && 'yes' === $_GET[ $k ] ) {
			$f[ $k ] = 'yes';
		}
	}
	if ( ! empty( $_GET['fac'] ) && is_array( $_GET['fac'] ) ) {
		$fac = array_values( array_intersect( array_map( 'sanitize_key', wp_unslash( $_GET['fac'] ) ), array_keys( ukfd_fac_options() ) ) );
		if ( $fac ) {
			$f['fac'] = $fac;
		}
	}
	if ( ! empty( $_GET['acc'] ) ) { // 1.5.50
		$raw = is_array( $_GET['acc'] ) ? wp_unslash( $_GET['acc'] ) : explode( ',', (string) wp_unslash( $_GET['acc'] ) );
		$acc = array_values( array_unique( array_intersect( array_map( 'sanitize_key', $raw ), array_keys( ukfd_acc_map() ) ) ) );
		if ( $acc ) {
			$f['acc'] = $acc;
		}
	}
	if ( ! empty( $_GET['type'] ) ) {
		$raw  = is_array( $_GET['type'] ) ? wp_unslash( $_GET['type'] ) : explode( ',', (string) wp_unslash( $_GET['type'] ) );
		$type = array_values( array_unique( array_intersect( array_map( 'sanitize_key', $raw ), array_keys( ukfd_type_map() ) ) ) );
		if ( $type ) {
			$f['type'] = $type;
		}
	}
	foreach ( array( 'town', 'county' ) as $k ) {
		if ( ! empty( $_GET[ $k ] ) ) {
			$f[ $k ] = sanitize_text_field( wp_unslash( $_GET[ $k ] ) );
		}
	}
	if ( ! empty( $_GET['nation'] ) && is_string( $_GET['nation'] ) && isset( ukfd_countries()[ sanitize_title( wp_unslash( $_GET['nation'] ) ) ] ) ) { // 1.5.55
		$f['nation'] = sanitize_title( wp_unslash( $_GET['nation'] ) );
	}
	return $f;
}

add_filter( 'geodir_main_query_posts_where', function ( $where, $query, $post_type ) {
	if ( 'gd_place' !== $post_type ) {
		return $where;
	}
	$f = ukfd_active_filters();
	if ( ! $f ) {
		return $where;
	}
	return $where . ukfd_filter_sql( $f, ukfd_table() );
}, 20, 3 );

/** SQL (" AND ...") for the active filters, on the detail table alias $t. Shared by the results query and the map points endpoint. */
function ukfd_filter_sql( $f, $t ) {
	global $wpdb;
	$where = '';
	if ( ! empty( $f['type'] ) ) {
		$or = array();
		foreach ( $f['type'] as $k ) {
			$tid = ukfd_term_id( ukfd_type_map()[ $k ][1] );
			if ( $tid ) {
				$or[] = $wpdb->prepare( "CONCAT(',', {$t}.post_category, ',') LIKE %s", '%,' . $tid . ',%' );
			}
		}
		$where .= $or ? ' AND (' . implode( ' OR ', $or ) . ')' : ' AND 0';
	}
	if ( isset( $f['species'] ) && 'carp' === $f['species'] ) {
		$where .= ' AND ' . ukfd_carp_where( $t ); // any carp type; crucian-only venues are not carp (same rule as the homepage counts)
	} elseif ( isset( $f['species'] ) && isset( ukfd_fs_custom_species()[ $f['species'] ] ) ) {
		// 1.5.72: species added on the Filters settings page: that word in the Species list ("Carp; Ide; Roach").
		$w      = preg_quote( ukfd_fs_custom_species()[ $f['species'] ][1] );
		$where .= $wpdb->prepare( " AND LOWER({$t}.species) REGEXP %s", '(^|[^a-z])' . $w . '([^a-z]|$)' );
	} elseif ( isset( $f['species'] ) ) {
		$where .= $wpdb->prepare( " AND {$t}.species LIKE %s", '%' . $wpdb->esc_like( $f['species'] ) . '%' );
	}
	if ( isset( $f['ticket'] ) ) {
		$map    = array( 'day' => "'walk_up','prebook'", 'walk_up' => "'walk_up'", 'prebook' => "'prebook'", 'members' => "'members_only'" );
		$where .= " AND {$t}.booking_type IN (" . $map[ $f['ticket'] ] . ')';
		if ( 'members' !== $f['ticket'] ) {
			$where .= " AND NOT FIND_IN_SET('Residents only', {$t}.post_tags)"; // residents-only waters never count as day-ticket venues
		}
		if ( 'day' === $f['ticket'] ) {
			$where .= " AND IFNULL({$t}.club_or_owner, '') NOT LIKE 'DAERA Public Angling Estate%'"; // 1.5.55: DAERA sells 3-day and season permits, not day tickets
		}
	}
	if ( isset( $f['water'] ) ) {
		$where .= $wpdb->prepare( " AND {$t}.water_type = %s", $f['water'] );
	}
	if ( isset( $f['le10'] ) ) { // 1.5.49: lowest adult day-ticket price of £10 or less (same prices as the "Cheapest day ticket" sort) on a day-ticket venue
		$m = array();
		foreach ( array( 'day_per_angler', 'day_1rod', 'day_2rod', 'day_3rod' ) as $k ) {
			$m[] = 'IF(' . ukfd_day_col_sql( $t, $k ) . ' > 0, ' . ukfd_day_col_sql( $t, $k ) . ', 999999)'; // 1.5.68: not Straid's family session
		}
		$where .= " AND {$t}.booking_type IN ('walk_up','prebook') AND NOT FIND_IN_SET('Residents only', {$t}.post_tags) AND IFNULL({$t}.club_or_owner, '') NOT LIKE 'DAERA Public Angling Estate%' AND LEAST(" . implode( ', ', $m ) . ') <= 10'; // 1.5.55: not DAERA 3-day permits
	}
	if ( isset( $f['maxp'] ) ) { // 1.6.70 PLAIN-SEARCH: same rule as le10, with the visitor's own cap (whole pounds, 5 to 200)
		$m = array();
		foreach ( array( 'day_per_angler', 'day_1rod', 'day_2rod', 'day_3rod' ) as $k ) {
			$m[] = 'IF(' . ukfd_day_col_sql( $t, $k ) . ' > 0, ' . ukfd_day_col_sql( $t, $k ) . ', 999999)';
		}
		$where .= " AND {$t}.booking_type IN ('walk_up','prebook') AND NOT FIND_IN_SET('Residents only', {$t}.post_tags) AND IFNULL({$t}.club_or_owner, '') NOT LIKE 'DAERA Public Angling Estate%' AND LEAST(" . implode( ', ', $m ) . ') <= ' . (int) $f['maxp'];
	}
	if ( isset( $f['lx'] ) ) { // 1.6.11 LAKE-EXCLUSIVE: tagged Lake exclusive
		$where .= ' AND ' . ukfd_lx_sql( $t );
	}
	if ( isset( $f['spec'] ) ) { // 1.5.50: venue lists Specimen among its fishing types
		$where .= " AND FIND_IN_SET('Specimen', REPLACE({$t}.fishing_type, ' ', ''))";
	}
	if ( isset( $f['book'] ) ) { // 1.5.50: the same vetted booking links as the "Book online" button
		$pairs = array();
		foreach ( ( function_exists( 'ukfd_booking_vetted' ) ? ukfd_booking_vetted() : array() ) as $pid => $url ) {
			$pairs[] = $wpdb->prepare( '%s', (int) $pid . '|' . $url );
		}
		$where .= $pairs ? " AND CONCAT({$t}.post_id, '|', {$t}.booking_url) IN (" . implode( ',', $pairs ) . ')' : ' AND 0';
	}
	if ( isset( $f['night'] ) ) {
		$where .= ' AND ' . ukfd_night_where( $t );
	}
	if ( isset( $f['match'] ) ) {
		$where .= " AND {$t}.match_fishing IS NOT NULL AND {$t}.match_fishing <> ''"; // matches, festivals or comps confirmed by the venue
	}
	if ( isset( $f['stay'] ) ) {
		$where .= " AND {$t}.accommodation_types IS NOT NULL AND {$t}.accommodation_types <> ''"; // places to stay on site, confirmed by the venue
	}
	if ( isset( $f['roof'] ) ) { // 1.5.79: lodges OR cottages, the Lodges & cabins guide rule (ukfd_guide_roof_sql)
		$where .= ' AND ' . ukfd_stay_group_sql( $t, 'roof' ); // 1.6.16: Lodges, cabins & B&B
	}
	if ( isset( $f['glamp'] ) ) { // 1.6.17
		$where .= ' AND ' . ukfd_stay_group_sql( $t, 'glamp' );
	}
	if ( isset( $f['camp'] ) ) {
		$where .= ' AND ' . ukfd_stay_group_sql( $t, 'camp' ); // 1.6.16: Camping & caravans
	}
	foreach ( $f['acc'] ?? array() as $k ) { // 1.5.50: e.g. "camping, caravans, hook-ups"
		if ( 'hottub' === $k ) { // 1.5.77: confirmed by the venue's own website
			$where .= " AND LOWER({$t}.hot_tub) = 'yes'";
			continue;
		}
		$where .= $wpdb->prepare( " AND FIND_IN_SET(%s, REPLACE(LOWER({$t}.accommodation_types), ' ', ''))", ukfd_acc_map()[ $k ][1] );
	}
	foreach ( $f['fac'] ?? array() as $col ) {
		$has = "({$t}.{$col} <> '' AND LOWER({$t}.{$col}) <> 'no')";
		if ( 'parking' === $col ) { // venue page shows "Park behind peg" / "Drive to your peg" as the Parking row (from barrow_walk)
			$has = "({$has} OR LOWER({$t}.barrow_walk) REGEXP '^(park(ing)? (behind|next to|by) (the |your )?(pegs?|swims?)|drive to (your |the )?pegs?)')";
		} elseif ( 'disabled_access' === $col ) { // venue page shows the Disabled / Wheelchair access row when disabled_pegs is set
			$has = "({$has} OR {$t}.disabled_pegs <> '')";
		}
		$where .= in_array( $col, array( 'parking', 'disabled_access' ), true ) ? " AND {$has}" : " AND LOWER({$t}.{$col}) = 'yes'"; // 1.5.50: yes/no fields count a confirmed 'yes' only
	}
	if ( isset( $f['town'] ) ) {
		$where .= $wpdb->prepare( " AND {$t}.city = %s", $f['town'] );
	}
	if ( isset( $f['county'] ) ) {
		$where .= $wpdb->prepare( " AND {$t}.county = %s", $f['county'] );
	}
	if ( isset( $f['nation'] ) ) {
		$where .= $wpdb->prepare( " AND {$t}.country = %s", ukfd_countries()[ $f['nation'] ] );
	}
	return $where;
}

/**
 * Server-side geocoding for ?snear= without coordinates (no-JS searches, shared links, typed postcodes).
 * postcodes.io: full postcode, outcode, or an exact place name (city/town/village). Results are cached in an option
 * (30 days; failures 1 day), so each place is looked up once.
 * Returns array( lat, lon, label ) or null.
 */
function ukfd_geocode( $q ) {
	$q   = trim( preg_replace( '/\s+/', ' ', (string) $q ) );
	$key = strtoupper( $q );
	if ( '' === $q || mb_strlen( $q ) > 60 ) {
		return null;
	}
	// 1.5.48 SEARCH-UPGRADE: postcodes (full, partial or outward) come from the local sector/district table, never postcodes.io.
	if ( function_exists( 'ukfd_pc_parse' ) && ukfd_pc_parse( $q ) ) {
		return ukfd_pc_locate( $q );
	}
	$cache = get_option( 'ukfd_geocode_cache', array() );
	if ( isset( $cache[ $key ] ) && ( time() - $cache[ $key ]['t'] ) < ( $cache[ $key ]['r'] ? 30 : 1 ) * DAY_IN_SECONDS ) {
		return $cache[ $key ]['r'];
	}
	$get = function ( $path ) {
		$res = wp_remote_get( 'https://api.postcodes.io/' . $path, array( 'timeout' => 5, 'user-agent' => 'EverythingCarp/1.0 (' . home_url( '/' ) . ')' ) );
		if ( is_wp_error( $res ) ) {
			return false; // network error: not cached
		}
		$j = json_decode( wp_remote_retrieve_body( $res ), true );
		return 200 === (int) wp_remote_retrieve_response_code( $res ) && ! empty( $j['result'] ) ? $j['result'] : null;
	};
	$r   = null;
	$err = false;
	if ( preg_match( '/^([A-Z]{1,2}\d[A-Z\d]?)\s*(\d[A-Z]{2})$/i', $q, $m ) ) {
		$j = $get( 'postcodes/' . rawurlencode( strtoupper( $m[1] . $m[2] ) ) );
		$err = false === $j;
		if ( $j && isset( $j['latitude'] ) ) {
			$r = array( (float) $j['latitude'], (float) $j['longitude'], $j['postcode'] );
		}
	} elseif ( preg_match( '/^[A-Z]{1,2}\d[A-Z\d]?$/i', $q ) ) {
		$j = $get( 'outcodes/' . rawurlencode( strtoupper( $q ) ) );
		$err = false === $j;
		if ( $j && isset( $j['latitude'] ) ) {
			$r = array( (float) $j['latitude'], (float) $j['longitude'], $j['outcode'] );
		}
	} elseif ( preg_match( '/^[\p{L} .\'’-]{2,}$/u', $q ) ) {
		$j = $get( 'places?limit=20&q=' . rawurlencode( $q ) );
		$err = false === $j;
		$rank = array( 'City' => 1, 'Town' => 2, 'Village' => 3, 'Suburban Area' => 4, 'Hamlet' => 5, 'Other Settlement' => 6 );
		$best = null;
		foreach ( (array) $j as $p ) {
			if ( 0 !== strcasecmp( $p['name_1'] ?? '', $q ) || ! isset( $rank[ $p['local_type'] ?? '' ] ) ) {
				continue; // exact name only; no guessing from partial matches
			}
			if ( ! $best || $rank[ $p['local_type'] ] < $rank[ $best['local_type'] ] ) {
				$best = $p;
			}
		}
		if ( $best ) {
			$r = array( (float) $best['latitude'], (float) $best['longitude'], $best['name_1'] );
		}
	}
	if ( ! $err ) {
		$cache[ $key ] = array( 't' => time(), 'r' => $r );
		if ( count( $cache ) > 2000 ) {
			$cache = array_slice( $cache, -1500, null, true );
		}
		update_option( 'ukfd_geocode_cache', $cache, false );
	}
	return $r;
}

/** Only allow known sort keys; default to name A–Z when there is no location or keyword. */
add_action( 'parse_request', function ( $wp ) {
	if ( isset( $_REQUEST['sort_by'] ) ) {
		$ok = array( 'az', 'post_modified_desc', 'distance_asc', 'search_best', 'price_asc' ); // 1.6.9: 'commercial' dropped (old URLs fall back to the default)
		if ( ! in_array( $_REQUEST['sort_by'], $ok, true ) ) {
			unset( $_REQUEST['sort_by'], $_GET['sort_by'] );
		}
	}
	$GLOBALS['ukfd_geo_fail'] = '';
	if ( isset( $_REQUEST['geodir_search'] ) ) {
		// 1.5.50: "carp newton-le-willows", "cheap carp fishing", "fishing with toilets": place + filters + leftover words.
		if ( function_exists( 'ukfd_sp_apply_intent' ) ) {
			ukfd_sp_apply_intent( $wp );
		}
		// A postcode typed into the keyword box (no JavaScript): search near it instead.
		$sq = trim( (string) wp_unslash( $_REQUEST['s'] ?? '' ) );
		// 1.5.48: also a partial postcode ("OX29 7", "OX29 7XX").
		if ( '' !== $sq && empty( $_REQUEST['snear'] ) && ( function_exists( 'ukfd_pc_parse' ) ? ukfd_pc_parse( $sq ) : preg_match( '/^[A-Z]{1,2}\d[A-Z\d]?(?:\s*\d[A-Z]{2})?$/i', $sq ) ) ) {
			$_REQUEST['snear'] = $_GET['snear'] = $sq;
			$_REQUEST['s']     = $_GET['s'] = '';
			if ( isset( $wp->query_vars['s'] ) ) {
				$wp->query_vars['s'] = '';
			}
		}
		$near = trim( sanitize_text_field( wp_unslash( $_REQUEST['snear'] ?? '' ) ) );
		if ( '' !== $near && ( empty( $_REQUEST['sgeo_lat'] ) || empty( $_REQUEST['sgeo_lon'] ) ) ) {
			// 1.5.70 NEAR-NI: our own towns first, all nations (inc/near.php); postcodes and names we do not have go to
			// ukfd_geocode() exactly as before.
			$r    = function_exists( 'ukfd_near_resolve' ) ? ukfd_near_resolve( $near ) : null;
			$g    = null;
			$dist = '25';
			if ( $r && 'point' === $r['type'] ) {
				$g    = array( $r['lat'], $r['lon'], $r['label'] );
				$dist = (string) ( (int) $r['dist'] ?: 25 );
				if ( '' !== (string) ( $r['fix'] ?? '' ) && ukfd_fz_norm( $r['fix'] ) !== ukfd_fz_norm( $r['label'] ) ) {
					$GLOBALS['ukfd_near_fix'] = array( 'from' => $near, 'to' => $r['label'] );
				}
			} elseif ( $r && in_array( $r['type'], array( 'county', 'nation' ), true ) ) {
				// A county or nation typed on its own ("Kent", "Fermanagh", "Wales"): that area's venues, not a same-named hamlet.
				$fk = 'county' === $r['type'] ? 'county' : 'nation';
				if ( empty( $_GET[ $fk ] ) ) {
					$_REQUEST[ $fk ] = $_GET[ $fk ] = 'county' === $r['type'] ? $r['label'] : ukfd_country_slug( $r['label'] );
				}
				unset( $_REQUEST['snear'], $_GET['snear'] );
				$wp->query_vars['snear'] = '';
				$near = '';
			} elseif ( $r && 'ambig' === $r['type'] ) {
				$GLOBALS['ukfd_near_ambig'] = array( 'q' => $near, 'opts' => $r['opts'], 'fix' => (string) ( $r['fix'] ?? '' ) );
				unset( $_REQUEST['snear'], $_GET['snear'] ); // all venues, with a card for each place of that name
				$wp->query_vars['snear'] = '';
				$near = '';
			} else {
				$g = ukfd_geocode( $near );
			}
			if ( '' === $near ) {
				// handled above (area filter or "did you mean")
			} elseif ( $g ) {
				$_REQUEST['sgeo_lat'] = $_GET['sgeo_lat'] = (string) round( $g[0], 5 );
				$_REQUEST['sgeo_lon'] = $_GET['sgeo_lon'] = (string) round( $g[1], 5 );
				$_REQUEST['snear']    = $_GET['snear'] = $g[2];
				if ( empty( $_REQUEST['dist'] ) ) {
					$_REQUEST['dist'] = $_GET['dist'] = $dist;
				}
				// GeoDirectory reads these through get_query_var() too, and WP has already parsed the query vars.
				foreach ( array( 'sgeo_lat', 'sgeo_lon', 'snear', 'dist' ) as $qv ) {
					$wp->query_vars[ $qv ] = $_REQUEST[ $qv ];
				}
			} else {
				$GLOBALS['ukfd_geo_fail'] = $near;
				unset( $_REQUEST['snear'], $_GET['snear'] ); // show all venues rather than an unfiltered "near" page
			}
		}
	}
	$located = ! empty( $_REQUEST['sgeo_lat'] ) && ! empty( $_REQUEST['sgeo_lon'] );
	if ( $located && empty( $_REQUEST['sort_by'] ) ) {
		$_REQUEST['sort_by'] = 'distance_asc';
	}
	$keyword = isset( $_REQUEST['s'] ) && '' !== trim( (string) $_REQUEST['s'] );
	if ( empty( $_REQUEST['sort_by'] ) && ! $located && ! $keyword ) {
		$_REQUEST['sort_by'] = 'az'; // read by GeoDirectory's posts_orderby
	}
}, 1 );

/**
 * A location or keyword typed onto the /places/ archive URL (e.g. /places/?snear=DN9+3NT or ?s=DN9 3NT)
 * is sent to the GeoDirectory search page, which is where the postcode/radius search runs.
 */
add_action( 'template_redirect', function () {
	if ( is_admin() || ! is_post_type_archive( 'gd_place' ) || is_tax() ) {
		return;
	}
	$near = isset( $_GET['snear'] ) ? trim( wp_unslash( $_GET['snear'] ) ) : '';
	$s    = isset( $_GET['s'] ) ? trim( wp_unslash( $_GET['s'] ) ) : '';
	if ( '' === $near && '' === $s ) {
		return;
	}
	$args = array_map( 'wp_unslash', $_GET );
	$args['stype']          = 'gd_place';
	$args['geodir_search']  = 1;
	if ( ! isset( $args['s'] ) ) {
		$args['s'] = '';
	}
	wp_safe_redirect( add_query_arg( array_map( 'rawurlencode_deep', $args ), home_url( '/search/' ) ), 302 );
	exit;
}, 1 );

/**
 * Night-fishing tag page: choosing "Night fishing: any" (night=any) leaves the tag for /places/,
 * keeping every other filter, keyword, location and sort.
 */
add_action( 'template_redirect', function () {
	if ( ! isset( $_GET['night'] ) || 'any' !== $_GET['night'] || ! is_tax( 'gd_place_tags', 'night-fishing' ) ) {
		return;
	}
	$args = array();
	foreach ( $_GET as $k => $v ) {
		if ( in_array( $k, array( 'night', 'paged' ), true ) ) {
			continue;
		}
		$v = is_array( $v ) ? array_values( array_filter( array_map( 'sanitize_text_field', wp_unslash( $v ) ), 'strlen' ) ) : sanitize_text_field( wp_unslash( $v ) );
		if ( '' !== $v && array() !== $v ) {
			$args[ $k ] = $v;
		}
	}
	$url = ukfd_places_url();
	if ( $args ) {
		$url .= '?' . http_build_query( $args, '', '&', PHP_QUERY_RFC3986 );
	}
	wp_safe_redirect( $url, 302 );
	exit;
}, 1 );

/**
 * "Cheapest day ticket" sort (approved by Damon 30 Sep 2026, step PRICE-SORT, v1.5.10). Orders by the lowest adult
 * day-ticket price the venue page shows as "Day from £N" (ukfd_min_day: day_per_angler, day_1rod, day_2rod, day_3rod,
 * values above zero). Venues without a day-ticket price stay in the list, after the priced ones, A–Z. Runs after
 * GeoDirectory's own ordering and replaces it, so filters, location radius, pagination and the mobile sheet are unchanged.
 */
function ukfd_price_sort_orderby( $orderby, $q ) {
	if ( is_admin() || ! $q->is_main_query() || 'price_asc' !== sanitize_key( $_GET['sort_by'] ?? '' ) ) {
		return $orderby;
	}
	global $wpdb;
	$t = ukfd_table();
	$m = array();
	foreach ( array( 'day_per_angler', 'day_1rod', 'day_2rod', 'day_3rod' ) as $k ) {
		$m[] = 'IF(' . ukfd_day_col_sql( $t, $k ) . ' > 0, ' . ukfd_day_col_sql( $t, $k ) . ', 999999)'; // 1.5.68: not Straid's family session
	}
	$min = "IF(IFNULL({$t}.club_or_owner, '') LIKE 'DAERA Public Angling Estate%', 999999, LEAST(" . implode( ', ', $m ) . '))'; // 1.5.55: a DAERA 3-day permit is not a day ticket
	$rank = ukfd_commercial_rank_sql( "{$wpdb->posts}.ID" ); // 1.6.8 COMMERCIAL-PRIORITY: commercial group first, then cheapest inside each group
	return ( '' !== $rank ? ukfd_commercial_exact_sql() . "{$rank} ASC, " : '' ) . "({$min} >= 999999) ASC, {$min} ASC, {$wpdb->posts}.post_title ASC";
}
// GeoDirectory's pre_get_posts calls remove_all_filters( 'posts_orderby' ), so attach after it has set up its own.
add_action( 'geodir_after_pre_get_posts', function ( $q ) {
	if ( ! has_filter( 'posts_orderby', 'ukfd_price_sort_orderby' ) ) {
		add_filter( 'posts_orderby', 'ukfd_price_sort_orderby', 50, 2 );
	}
} );

/*
 * 1.5.73 COMMERCIALS-FIRST (Damon/Daniel 11 Oct 2026), widened in 1.6.8 COMMERCIAL-PRIORITY (Damon, 17 Oct 2026):
 * commercial fisheries come first in every venue list (Find a venue results, near me, town / county / country pages,
 * /places/, category and tag pages, guides, the [venue_list] shortcode and the venue cards of the plain site search),
 * whatever sort the visitor picks. Inside each group the visitor's order is kept (nearest, cheapest day ticket, A–Z,
 * best match, recently updated). Nothing is hidden, filtered out or re-counted: only the ORDER BY changes, so
 * pagination, counts, the map and the filters stay exactly as they were.
 *
 * "Commercial" (Damon): any venue that is NOT a club water, a syndicate or a council water — see ukfd_venue_class().
 * Not lifted (they keep their place in the "others" group, still listed): venues we list as fully closed,
 * residents-only waters and waters whose membership is closed (same rule as 1.5.73, guides and homepage cards).
 * One exception to the group order: on a keyword search, a venue whose name is exactly the words typed stays on top.
 */

/**
 * 1.6.8: class of one venue row (needs venue_type, club_or_owner, post_tags): array( class, reason ).
 * class: 'commercial' | 'club' | 'syndicate' | 'council'.
 *  1. tag Syndicate -> syndicate.
 *  2. venue_type club_water -> club; council_water -> council; commercial_fishery -> commercial (our researched type
 *     wins over the owner's name: "Aylesbury Angling", "… Golf & Country Club" are commercial businesses).
 *  3. Other types (Canal & River Trust, river stretch, trout fishery, public angling water) by who runs it
 *     (club_or_owner): a council / public body (council, borough, corporation, authority, DAERA) -> council; an
 *     angling club, association or society -> club; anyone else (Canal & River Trust's own day-ticket waters, private
 *     estates and fishery businesses) -> commercial.
 */
function ukfd_venue_class( $r ) {
	$tags  = array_map( 'trim', explode( ',', (string) ( $r['post_tags'] ?? '' ) ) );
	$type  = (string) ( $r['venue_type'] ?? '' );
	$owner = html_entity_decode( trim( (string) ( $r['club_or_owner'] ?? '' ) ), ENT_QUOTES, 'UTF-8' );
	if ( in_array( 'Syndicate', $tags, true ) ) {
		return array( 'syndicate', 'Syndicate tag' );
	}
	if ( 'club_water' === $type ) {
		return array( 'club', 'Venue type: club water' );
	}
	if ( 'council_water' === $type ) {
		return array( 'council', 'Venue type: council water' );
	}
	if ( 'commercial_fishery' === $type ) {
		return array( 'commercial', 'Venue type: commercial fishery' );
	}
	$tl = array( 'canal_crt' => 'Canal & River Trust', 'river_stretch' => 'River stretch', 'trout_fishery' => 'Trout fishery', 'public_water' => 'Public angling water' )[ $type ] ?? ( '' !== $type ? $type : 'No venue type' );
	if ( 'public_water' === $type || preg_match( '/\b(?:council|borough|corporation|authority|DAERA)\b/i', $owner ) ) {
		return array( 'council', $tl . ', run by a council or public body' . ( '' !== $owner ? ' (' . $owner . ')' : '' ) );
	}
	$o = preg_replace( '/\b(?:angling centre|golf (?:&|and) country club|country club|golf club)\b/i', '', $owner );
	if ( preg_match( '/\b(?:angling|anglers?|anglers\'|club|society|association|alliance|amalgamated|preservation|fly ?fishers\'?|AA|AC|AS|APS|DAA|DAC|DNAC|AACS|FC)\b/iu', $o ) ) {
		return array( 'club', $tl . ', run by a club (' . $owner . ')' );
	}
	return array( 'commercial', $tl . ( '' !== $owner ? ', run by ' . $owner : '' ) . ' (not a club or council)' );
}
/** 1.6.8: why a commercial venue is not lifted ('' = lifted): fully closed, residents only, membership closed. */
function ukfd_commercial_hold( $r ) {
	// Damon 17 Oct 2026: boost carp commercials only. Trout fisheries are not lifted (they sort with the others);
	// filter ukfd_commercial_trout true lifts commercial trout fisheries too.
	if ( 'trout_fishery' === ( $r['venue_type'] ?? '' ) && ! apply_filters( 'ukfd_commercial_trout', false ) ) {
		return 'trout fishery';
	}
	$ci = function_exists( 'ukfd_closure_info' ) ? ukfd_closure_info( $r ) : null;
	if ( $ci && 'full' === $ci['scope'] ) {
		return 'listed as closed';
	}
	$ms = function_exists( 'ukfd_membership_status' ) ? ukfd_membership_status( $r ) : null;
	if ( $ms ) {
		return 'residents' === ( $ms['kind'] ?? '' ) ? 'residents only' : ( 'Syndicate' === ( $ms['label'] ?? '' ) ? 'syndicate' : 'membership closed' );
	}
	return '';
}
function ukfd_commercial_ids() {
	static $ids = null;
	if ( null !== $ids ) {
		return $ids;
	}
	$c = get_transient( 'ukfd_commercial_ids_v2' ); // 1.6.8: v2 = Damon's wider rule (v1 was venue_type commercial_fishery only)
	if ( is_array( $c ) ) {
		return $ids = $c;
	}
	global $wpdb;
	$ids = array();
	foreach ( $wpdb->get_results( 'SELECT d.*, p.post_title, p.post_content FROM ' . ukfd_join(), ARRAY_A ) as $r ) {
		if ( 'commercial' !== ukfd_venue_class( $r )[0] || '' !== ukfd_commercial_hold( $r ) ) {
			continue;
		}
		$ids[] = (int) $r['post_id'];
	}
	sort( $ids );
	set_transient( 'ukfd_commercial_ids_v2', $ids, 12 * HOUR_IN_SECONDS );
	return $ids;
}
function ukfd_is_commercial_first( $id ) {
	static $set = null;
	if ( null === $set ) {
		$set = array_flip( ukfd_commercial_ids() );
	}
	return isset( $set[ (int) $id ] );
}
/** SQL rank (0 = commercial, 1 = other) for an ID column, or '' when there are none. */
function ukfd_commercial_rank_sql( $idcol ) {
	$ids = ukfd_commercial_ids();
	return $ids ? "CASE WHEN {$idcol} IN (" . implode( ',', $ids ) . ') THEN 0 ELSE 1 END' : '';
}
/** Sort mode of the current listing request: 'first' (commercials first) or '' (none). 1.6.8: always 'first'. */
function ukfd_commercial_mode() {
	return (string) ( $GLOBALS['ukfd_commercial_mode'] ?? '' );
}
// Runs after the sort_by checks above (priority 1): decide the mode and give GeoDirectory its own key for the second-level order.
add_action( 'parse_request', function () {
	if ( is_admin() ) {
		return;
	}
	$req     = sanitize_key( $_GET['sort_by'] ?? '' );
	$located = ! empty( $_REQUEST['sgeo_lat'] ) && ! empty( $_REQUEST['sgeo_lon'] );
	$keyword = isset( $_REQUEST['s'] ) && '' !== trim( (string) $_REQUEST['s'] );
	$GLOBALS['ukfd_commercial_mode'] = 'first'; // 1.6.8: every sort (was: tie-break only for the sorts a visitor picks)
	if ( '' === $req && ( $located || ! $keyword ) ) { // keyword without a place: GeoDirectory's Best match (tiers in inc/search.php)
		$_REQUEST['sort_by'] = $located ? 'distance_asc' : ( $keyword ? 'search_best' : 'az' );
	}
}, 2 );
/** 1.6.8: on a keyword search, a venue named exactly as typed stays above the groups (SQL CASE, '' when no keyword). */
function ukfd_commercial_exact_sql() {
	if ( ! isset( $_GET['geodir_search'] ) ) {
		return '';
	}
	$kw = trim( preg_replace( '/\s+/', ' ', (string) get_search_query( false ) ) );
	if ( '' === $kw ) {
		return '';
	}
	global $wpdb;
	return $wpdb->prepare( "CASE WHEN {$wpdb->posts}.post_title = %s THEN 0 ELSE 1 END ASC, ", $kw );
}
function ukfd_commercial_orderby( $orderby, $q ) {
	if ( is_admin() || ! $q->is_main_query() ) {
		return $orderby;
	}
	global $wpdb;
	$rank = ukfd_commercial_rank_sql( "{$wpdb->posts}.ID" );
	if ( '' === $rank || 'first' !== ukfd_commercial_mode() || 'price_asc' === sanitize_key( $_GET['sort_by'] ?? '' ) ) {
		return $orderby; // the price sort (priority 50) puts the groups first itself
	}
	return ukfd_commercial_exact_sql() . "{$rank} ASC" . ( '' !== trim( $orderby ) ? ', ' . $orderby : '' );
}
add_action( 'geodir_after_pre_get_posts', function () {
	if ( ! has_filter( 'posts_orderby', 'ukfd_commercial_orderby' ) ) {
		add_filter( 'posts_orderby', 'ukfd_commercial_orderby', 40, 2 );
	}
} );
