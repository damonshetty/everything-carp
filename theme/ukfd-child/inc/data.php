<?php
/**
 * Live homepage data from published gd_place venues.
 *
 * Count definitions (all: post_type gd_place, post_status publish):
 *  total  – every published venue.
 *  carp   – species field contains "carp" (includes F1, mirror, common, crucian etc.).
 *  day    – booking_type is walk_up or prebook (day tickets sold to the public).
 *  night  – night_fishing_filter = Yes, not Membership closed / Syndicate / Residents only (ukfd_night_where; same as ?night=yes).
 *  trout  – in the "Trout Fishery" category.
 *  rivers – in the "River Fishing" category.
 *  canals – water_type = canal (same as ?water=canal).
 *  stay   – accommodation_types recorded (same as ?stay=yes).
 *  match  – match_fishing recorded (same as ?match=yes).
 *  club   – in the "Club Water" category.
 *  county – grouped by the county field (each county also has a matching venue tag).
 *  town   – grouped by the city field.
 * Results are cached for 12 hours and cleared whenever a venue is saved or deleted.
 */
defined( 'ABSPATH' ) || exit;

function ukfd_table() {
	global $wpdb;
	return $wpdb->prefix . 'geodir_gd_place_detail';
}

function ukfd_join() {
	global $wpdb;
	return ukfd_table() . " d JOIN {$wpdb->posts} p ON p.ID = d.post_id AND p.post_type = 'gd_place' AND p.post_status = 'publish'";
}

function ukfd_flush_cache() {
	delete_transient( 'ukfd_home_data' );
	delete_transient( 'ukfd_home_data_v2' );
	delete_transient( 'ukfd_home_data_v3' );
	delete_transient( 'ukfd_home_data_v4' ); // 1.5.73
	delete_transient( 'ukfd_home_data_v5' ); // 1.5.88
	delete_transient( 'ukfd_ticket_tiles_v1' ); // 1.5.94 Where to fish tiles
	delete_transient( 'ukfd_map_points' );
	delete_transient( 'ukfd_map_points_v2' );
	delete_transient( 'ukfd_club_groups_v1' ); // 1.5.28 CLUB-ALSO
	delete_transient( 'ukfd_club_sidx_v1' ); // 1.5.47 CLUB-SEARCH
	delete_transient( 'ukfd_sidx_sig' );
	delete_transient( 'ukfd_guides_v1' ); // 1.5.68 GUIDES
	delete_transient( 'ukfd_commercial_ids_v1' ); // 1.5.73 COMMERCIALS-FIRST
	delete_transient( 'ukfd_commercial_ids_v2' ); // 1.6.8 COMMERCIAL-PRIORITY
	delete_transient( 'ukfd_specimen_v1' ); // 1.6.10 SPECIMEN-30
	delete_transient( 'ukfd_lx_n_v1' ); // 1.6.11 LAKE-EXCLUSIVE
	delete_transient( 'ukfd_hot_tub_n_v1' ); // 1.5.77 HOT-TUB
	update_option( 'ukfd_vl_gen', time(), false ); // 1.5.81 [venue_list] caches
	do_action( 'ukfd_cache_flushed' ); // 1.6.31: page cache too (inc/index-1631.php)
}

function ukfd_term_id( $slug, $tax = 'gd_placecategory' ) {
	$t = get_term_by( 'slug', $slug, $tax );
	return $t ? (int) $t->term_id : 0;
}

/**
 * SQL condition for "carp venue" (directory rule: crucian carp are not carp). True when species_tags names any
 * carp type: Carp, Mirror, Common, F1, Ghost, Grass or Koi Carp. Crucian Carp on its own does not count.
 * Used by the homepage counts and the ?species=carp listing filter so they always agree. $a = table alias.
 */
function ukfd_carp_where( $a ) {
	return "CONCAT(',', REPLACE(LOWER({$a}.species_tags), ', ', ','), ',') REGEXP ',(carp|mirror carp|common carp|f1 carp|ghost carp|grass carp|koi carp),'";
}

/** SQL condition for "night fishing allowed" (homepage counts and the ?night=yes filter). $a = table alias. */
function ukfd_night_where( $a ) {
	return "{$a}.night_fishing_filter = 'Yes' AND NOT FIND_IN_SET('Membership closed', {$a}.post_tags) AND NOT FIND_IN_SET('Syndicate', {$a}.post_tags) AND NOT FIND_IN_SET('Residents only', {$a}.post_tags)";
}

function ukfd_home_data() {
	$cached = get_transient( 'ukfd_home_data_v5' );
	if ( is_array( $cached ) && ( ! function_exists( 'ukfd_il_on' ) || ( $cached['il_ver'] ?? '' ) === UKFD_VER ) ) {
		return $cached;
	}
	global $wpdb;
	$J   = ukfd_join();
	$cat = function ( $slug ) use ( $wpdb, $J ) {
		$id = ukfd_term_id( $slug );
		return $id ? (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $J WHERE FIND_IN_SET(%d, d.post_category)", $id ) ) : 0;
	};
	$d = array(
		'total'  => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $J WHERE 1=1" . ( function_exists( 'ukfd_il_pub_sql' ) ? ukfd_il_pub_sql() : '' ) ), // 1.6.69.5: public total = indexable venues
		'carp'   => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $J WHERE " . ukfd_carp_where( 'd' ) ),
		'day'    => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $J WHERE d.booking_type IN ('walk_up','prebook') AND IFNULL(d.club_or_owner, '') NOT LIKE 'DAERA Public Angling Estate%'" ), // 1.5.55: same rule as ?ticket=day
		'night'  => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $J WHERE " . ukfd_night_where( 'd' ) ),
		'trout'  => $cat( 'trout-fishery' ),
		'rivers' => $cat( 'river-fishing' ),
		'club'   => $cat( 'club-water' ),
		'canals' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $J WHERE d.water_type = 'canal'" ),
		'stay'   => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $J WHERE d.accommodation_types IS NOT NULL AND d.accommodation_types <> ''" ),
		'match'  => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $J WHERE d.match_fishing IS NOT NULL AND d.match_fishing <> ''" ),
		'commercial' => $cat( 'coarse-fishery' ), // 1.5.88: same rule as ?type=commercial
		'dogs'   => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $J WHERE LOWER(d.dogs) = 'yes'" ), // 1.5.88: same rule as ?fac[]=dogs
	);
	$d['il_ver']      = UKFD_VER; // 1.6.69.5: refresh the cached totals on a new theme version
	$d['carp_venues'] = $d['carp']; // homepage stat pill; same rule as the ?species=carp listing
	$d['counties'] = $wpdb->get_results( "SELECT d.county AS name, COUNT(*) AS n FROM $J WHERE d.county <> '' GROUP BY d.county ORDER BY n DESC, d.county ASC LIMIT 12", ARRAY_A );
	$d['towns']    = $wpdb->get_results( "SELECT d.city AS name, d.county AS county, COUNT(*) AS n FROM $J WHERE d.city <> '' GROUP BY d.city, d.county ORDER BY n DESC, d.city ASC LIMIT 12", ARRAY_A ); // 1.5.55: same-name towns in different counties / nations stay apart

	// Recently checked (1.5.52): newest recorded "info last checked" date (inc/data/last-checked.php, never post_modified),
	// ties broken by most recent edit, one venue per venue type so the three cards show different kinds of water.
	$map = function_exists( 'ukfd_checked_map' ) ? ukfd_checked_map() : array();
	arsort( $map, SORT_STRING );
	$ids  = array_map( 'intval', array_slice( array_keys( $map ), 0, 300 ) );
	$rows = $ids ? $wpdb->get_results( "SELECT p.ID, p.post_title, p.post_content, p.post_modified, d.* FROM $J WHERE p.ID IN (" . implode( ',', $ids ) . ')', ARRAY_A ) : array();
	usort(
		$rows,
		function ( $a, $b ) use ( $map ) {
			return array( $map[ $b['ID'] ] ?? '', $b['post_modified'], (int) $b['ID'] ) <=> array( $map[ $a['ID'] ] ?? '', $a['post_modified'], (int) $a['ID'] );
		}
	);
	$recent = array();
	$seen   = array();
	foreach ( $rows as $r ) {
		if ( isset( $seen[ $r['venue_type'] ] ) ) {
			continue;
		}
		$ci = ukfd_closure_info( $r );
		if ( $ci && 'full' === $ci['scope'] ) {
			continue; // fully closed venues are not promoted on the homepage
		}
		if ( ukfd_membership_status( $r ) ) {
			continue; // nor are club waters that are not taking new members
		}
		$seen[ $r['venue_type'] ] = 1;
		$recent[]                 = $r; // 1.5.73: one per type across all types (was: stop at 3), then pick below
	}
	// 1.5.73 COMMERCIALS-FIRST: the most recently checked commercial fishery is always the first card, then the next
	// two most recently checked venues of other types (stable sort keeps their order).
	usort( $recent, function ( $a, $b ) { return (int) ( 'commercial_fishery' !== $a['venue_type'] ) <=> (int) ( 'commercial_fishery' !== $b['venue_type'] ); } );
	$d['recent'] = array_slice( $recent, 0, 3 );
	// 1.5.59: same live nation counts as hub uf-nations strip (snapshot with this cache).
	$d['nations'] = function_exists( 'ukfd_country_counts' ) ? ukfd_country_counts() : array();
	set_transient( 'ukfd_home_data_v5', $d, 12 * HOUR_IN_SECONDS );
	return $d;
}

/** Map points: [lat, lon, title, url, town, post ID] for every published venue with coordinates */
function ukfd_map_points() {
	$cached = get_transient( 'ukfd_map_points_v2' );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	global $wpdb;
	$J    = ukfd_join();
	$rows = $wpdb->get_results( "SELECT p.ID, p.post_title, d.latitude, d.longitude, d.city FROM $J WHERE d.latitude <> '' AND d.longitude <> ''", ARRAY_A );
	$out  = array();
	foreach ( $rows as $r ) {
		$out[] = array( round( (float) $r['latitude'], 5 ), round( (float) $r['longitude'], 5 ), html_entity_decode( $r['post_title'], ENT_QUOTES ), get_permalink( $r['ID'] ), (string) $r['city'], (int) $r['ID'] );
	}
	set_transient( 'ukfd_map_points_v2', $out, 12 * HOUR_IN_SECONDS );
	return $out;
}

/** Map points for the current listing filters (see ukfd_points_query()); no parameters = every venue (cached). */
function ukfd_map_points_filtered( $req ) {
	$f    = ukfd_active_filters(); // reads the same $_GET keys as the listing pages
	$term = (int) $req->get_param( 'term' );
	$lat  = $req->get_param( 'lat' );
	$lon  = $req->get_param( 'lon' );
	$dist = (float) $req->get_param( 'dist' );
	$geo  = is_numeric( $lat ) && is_numeric( $lon ) && $dist > 0;
	// Club hubs: exact venue IDs (may span counties).
	$idsp = (string) $req->get_param( 'ids' );
	if ( '' !== $idsp ) {
		$want = array_flip( array_filter( array_map( 'intval', explode( ',', $idsp ) ) ) );
		return array_values( array_filter( ukfd_map_points(), function ( $p ) use ( $want ) { return isset( $want[ (int) $p[5] ] ); } ) );
	}
	if ( ! $f && ! $term && ! $geo ) {
		return ukfd_map_points();
	}
	global $wpdb;
	$J     = ukfd_join();
	$where = "d.latitude <> '' AND d.longitude <> ''" . ukfd_filter_sql( $f, 'd' );
	if ( $term ) {
		$t = get_term( $term );
		if ( $t && ! is_wp_error( $t ) && 'gd_placecategory' === $t->taxonomy ) {
			$where .= $wpdb->prepare( " AND CONCAT(',', d.post_category, ',') LIKE %s", '%,' . $term . ',%' );
		} elseif ( $t && ! is_wp_error( $t ) && 'gd_place_tags' === $t->taxonomy ) {
			$where .= $wpdb->prepare( " AND p.ID IN (SELECT object_id FROM {$wpdb->term_relationships} tr JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id WHERE tt.term_id = %d)", $term );
		}
	}
	if ( $geo ) {
		$where .= $wpdb->prepare( ' AND ( 3958.8 * 2 * ASIN( SQRT( POWER( SIN( RADIANS( d.latitude - %f ) / 2 ), 2 ) + COS( RADIANS( %f ) ) * COS( RADIANS( d.latitude ) ) * POWER( SIN( RADIANS( d.longitude - %f ) / 2 ), 2 ) ) ) ) <= %f', (float) $lat, (float) $lat, (float) $lon, $dist );
	}
	$rows = $wpdb->get_results( "SELECT p.ID, p.post_title, d.latitude, d.longitude, d.city FROM $J WHERE $where", ARRAY_A );
	$out  = array();
	foreach ( $rows as $r ) {
		$out[] = array( round( (float) $r['latitude'], 5 ), round( (float) $r['longitude'], 5 ), html_entity_decode( $r['post_title'], ENT_QUOTES ), get_permalink( $r['ID'] ), (string) $r['city'], (int) $r['ID'] );
	}
	return $out;
}

/** Number of venues for the listing filters (same rules as the results page, without a keyword): the filter panel's "Show N venues". */
function ukfd_filtered_count( $req ) {
	global $wpdb;
	$f     = ukfd_active_filters();
	$term  = (int) $req->get_param( 'term' );
	$lat   = $req->get_param( 'lat' );
	$lon   = $req->get_param( 'lon' );
	$dist  = (float) $req->get_param( 'dist' );
	$where = '1=1' . ukfd_filter_sql( $f, 'd' );
	if ( $term ) {
		$t = get_term( $term );
		if ( $t && ! is_wp_error( $t ) && 'gd_placecategory' === $t->taxonomy ) {
			$where .= $wpdb->prepare( " AND CONCAT(',', d.post_category, ',') LIKE %s", '%,' . $term . ',%' );
		} elseif ( $t && ! is_wp_error( $t ) && 'gd_place_tags' === $t->taxonomy ) {
			$where .= $wpdb->prepare( " AND p.ID IN (SELECT object_id FROM {$wpdb->term_relationships} tr JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id WHERE tt.term_id = %d)", $term );
		}
	}
	if ( is_numeric( $lat ) && is_numeric( $lon ) && $dist > 0 ) {
		$where .= $wpdb->prepare( " AND d.latitude <> '' AND ( 3958.8 * 2 * ASIN( SQRT( POWER( SIN( RADIANS( d.latitude - %f ) / 2 ), 2 ) + COS( RADIANS( %f ) ) * COS( RADIANS( d.latitude ) ) * POWER( SIN( RADIANS( d.longitude - %f ) / 2 ), 2 ) ) ) ) <= %f", (float) $lat, (float) $lat, (float) $lon, $dist );
	}
	return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . ukfd_join() . " WHERE $where" );
}

/* ---------- URLs ---------- */
function ukfd_search_url() {
	return function_exists( 'geodir_search_page_base_url' ) ? geodir_search_page_base_url() : home_url( '/search/' );
}
function ukfd_places_url( $args = array() ) {
	$base = function_exists( 'get_post_type_archive_link' ) ? get_post_type_archive_link( 'gd_place' ) : home_url( '/places/' );
	return $args ? add_query_arg( array_map( 'rawurlencode', $args ), $base ) : $base;
}
function ukfd_term_url( $slug, $tax ) {
	$t = get_term_by( 'slug', $slug, $tax );
	if ( ! $t ) {
		return ukfd_places_url();
	}
	$l = get_term_link( $t );
	return is_wp_error( $l ) ? ukfd_places_url() : $l;
}
/* ---------- 1.5.55 NATIONS: the four UK nations (Location Manager countries) ---------- */
/** "Town, County" on cards; outside England the nation is added ("Holywood, County Down, Northern Ireland"). */
function ukfd_place_line( $r ) {
	$c = trim( (string) ( $r['country'] ?? '' ) );
	return implode( ', ', array_filter( array( $r['city'] ?? '', $r['county'] ?? '', ( '' !== $c && 'England' !== $c ) ? $c : '' ) ) );
}
/** Location Manager country slug => name, in the order shown on the site. */
function ukfd_countries() {
	return array( 'england' => 'England', 'wales' => 'Wales', 'scotland' => 'Scotland', 'northern-ireland' => 'Northern Ireland' );
}
function ukfd_country_slug( $name ) {
	$k = array_search( (string) $name, ukfd_countries(), true );
	return false === $k ? sanitize_title( (string) $name ) : $k;
}
/** What a nation calls its areas: Scotland has council areas; England, Wales and Northern Ireland counties. */
function ukfd_area_word( $country, $plural = true, $n = null ) {
	$sc = 'Scotland' === $country;
	if ( null !== $n ) {
		$plural = 1 !== (int) $n;
	}
	return $sc ? ( $plural ? 'council areas' : 'council area' ) : ( $plural ? 'counties' : 'county' );
}
/** Published venues per country (once per request): name => count, in ukfd_countries() order, zero-venue nations left out. */
function ukfd_country_counts() {
	static $out = null;
	if ( null !== $out ) {
		return $out;
	}
	global $wpdb;
	$raw = array();
	foreach ( (array) $wpdb->get_results( 'SELECT d.country, COUNT(*) AS n FROM ' . ukfd_join() . " WHERE d.country <> '' GROUP BY d.country", ARRAY_A ) as $r ) {
		$raw[ $r['country'] ] = (int) $r['n'];
	}
	foreach ( function_exists( 'ukfd_il_pub_sql' ) && '' !== ukfd_il_pub_sql() ? (array) $wpdb->get_results( 'SELECT d.country, COUNT(*) AS n FROM ' . ukfd_join() . " WHERE d.country <> ''" . ukfd_il_pub_sql() . ' GROUP BY d.country', ARRAY_A ) : array() as $r ) {
		if ( (int) $r['n'] > 0 ) {
			$raw[ $r['country'] ] = (int) $r['n']; // 1.6.69.5: indexable venues only
		}
	}
	$out = array();
	foreach ( ukfd_countries() as $name ) {
		if ( ! empty( $raw[ $name ] ) ) {
			$out[ $name ] = $raw[ $name ];
		}
	}
	return $out;
}
/** Country hub URL (/location/{country}/). */
function ukfd_country_url( $country ) {
	return home_url( user_trailingslashit( 'location/' . ukfd_country_slug( $country ) ) );
}
/**
 * County / council area page URL via Location Manager (/location/{country}/{area-slug}/).
 * $country narrows the lookup (area names are unique across the UK today, so it is optional).
 * Falls back to the old places filter if that area is not in the locations table yet.
 * Tag pages under /places/tags/{county}/ still exist but are not linked from the site.
 */
function ukfd_county_url( $county, $country = '' ) {
	global $wpdb;
	$county = trim( (string) $county );
	if ( '' === $county ) {
		return ukfd_places_url();
	}
	$row = '' !== $country
		? $wpdb->get_row( $wpdb->prepare( 'SELECT country_slug, region_slug FROM ' . $wpdb->prefix . 'geodir_post_locations WHERE region = %s AND country = %s LIMIT 1', $county, $country ) )
		: $wpdb->get_row( $wpdb->prepare( 'SELECT country_slug, region_slug FROM ' . $wpdb->prefix . 'geodir_post_locations WHERE region = %s ORDER BY country_slug = %s DESC LIMIT 1', $county, 'england' ) );
	if ( $row && $row->region_slug ) {
		return home_url( user_trailingslashit( 'location/' . $row->country_slug . '/' . $row->region_slug ) );
	}
	return ukfd_places_url( array( 'county' => $county ) );
}

/**
 * Town page URL via Location Manager (/location/{country}/{area-slug}/{town-slug}/).
 * $county is the county / council area (region) the town sits in: it keeps towns with the same name apart
 * (Bangor, Gwynedd and Bangor, County Down).
 */
function ukfd_town_url( $town, $county = '' ) {
	global $wpdb;
	$town = trim( (string) $town );
	if ( '' === $town ) {
		return ukfd_places_url();
	}
	if ( '' !== trim( (string) $county ) ) {
		$row = $wpdb->get_row( $wpdb->prepare(
			'SELECT country_slug, region_slug, city_slug FROM ' . $wpdb->prefix . 'geodir_post_locations' . ' WHERE region = %s AND city = %s LIMIT 1',
			$county,
			$town
		) );
	} else {
		$row = $wpdb->get_row( $wpdb->prepare(
			'SELECT country_slug, region_slug, city_slug FROM ' . $wpdb->prefix . 'geodir_post_locations' . ' WHERE city = %s ORDER BY country_slug = %s DESC LIMIT 1',
			$town,
			'england'
		) );
	}
	if ( $row && $row->city_slug ) {
		return home_url( user_trailingslashit( 'location/' . $row->country_slug . '/' . $row->region_slug . '/' . $row->city_slug ) );
	}
	$args = array( 'town' => $town );
	if ( '' !== trim( (string) $county ) ) {
		$args['county'] = $county;
	}
	return ukfd_places_url( $args );
}
function ukfd_links() {
	return array(
		'places' => ukfd_places_url(),
		'carp'   => ukfd_places_url( array( 'species' => 'carp' ) ),
		'day'    => ukfd_places_url( array( 'ticket' => 'day' ) ),
		'trout'  => ukfd_term_url( 'trout-fishery', 'gd_placecategory' ),
		'rivers' => ukfd_term_url( 'river-fishing', 'gd_placecategory' ),
		'club'   => ukfd_term_url( 'club-water', 'gd_placecategory' ),
		'night'  => ukfd_places_url( array( 'night' => 'yes' ) ), // 1.6.70 NIGHT-PARITY: same list as ?night=yes (the tag URL 301s here)
		'nightf' => ukfd_places_url( array( 'night' => 'yes' ) ), // every night link (header nav, hero chip, tile, night section; 1.5.20): same rule as the homepage count
		'canals' => ukfd_places_url( array( 'water' => 'canal' ) ),
		'stay'   => ukfd_places_url( array( 'stay' => 'yes' ) ),
		'match'  => ukfd_places_url( array( 'match' => 'yes' ) ),
		'add'    => function_exists( 'geodir_add_listing_page_url' ) ? geodir_add_listing_page_url( 'gd_place' ) : home_url( '/add-listing/' ),
	);
}

/* ---------- venue formatting (matches the approved card rules) ---------- */
/** 1.5.98: night prices are never shown when night_fishing is "no". */
function ukfd_night_ok( $r ) {
	return 'no' !== strtolower( trim( (string) ( $r['night_fishing'] ?? '' ) ) );
}
function ukfd_gbp( $v ) {
	if ( null === $v || '' === trim( (string) $v ) || ! is_numeric( $v ) ) {
		return null;
	}
	$f = (float) $v;
	if ( $f <= 0 ) {
		return null; // 1.5.98: 0.00 / negative = no price stored (wp-admin saves wrote 0.00 into empty price fields)
	}
	return floor( $f ) == $f ? '£' . (int) $f : '£' . number_format( $f, 2 );
}
function ukfd_vtype( $r ) {
	$vt = array( 'commercial_fishery' => 'Commercial fishery', 'club_water' => 'Club water', 'council_water' => 'Council water', 'canal_crt' => 'Canal & River Trust', 'river_stretch' => 'River stretch', 'trout_fishery' => 'Trout fishery', 'public_water' => 'Public angling water' ); // 1.5.55: public_water = DAERA Public Angling Estate (NI)
	return $vt[ $r['venue_type'] ] ?? '';
}
/** Plural of ukfd_vtype() for similar-venue sublines. */
function ukfd_vtype_plural( $r ) {
	$p = array(
		'commercial_fishery' => 'Commercial fisheries',
		'club_water'         => 'Club waters',
		'council_water'      => 'Council waters',
		'canal_crt'          => 'Canal & River Trust waters',
		'river_stretch'      => 'River stretches',
		'trout_fishery'      => 'Trout fisheries',
		'public_water'       => 'Public angling waters',
	);
	$t = (string) ( $r['venue_type'] ?? '' );
	if ( isset( $p[ $t ] ) ) {
		return $p[ $t ];
	}
	$vt = ukfd_vtype( $r );
	return $vt ? $vt : 'Venues';
}
/**
 * Per-venue access wording where one booking type is not accurate for every lake (1.5.22). Keys: post ID.
 * 'chip' replaces the booking chip (venue page, cards); 'desc' replaces it in the meta description. Filters still use booking_type.
 */
function ukfd_access_overrides() {
	return array(
		// Gwinear: Pleasure Lake tickets from the tackle shop; Specimen Lake "must be booked in advance" (gwinear.com fishing page, read 1 Oct 2026). Damon 1 Oct 2026.
		727 => array( 'chip' => 'Book ahead for the Specimen Lake', 'desc' => 'Pleasure Lake walk-up, Specimen Lake booked ahead' ),
		46 => array( 'chip' => 'Book ahead for Manor Farm, Hunts & Tar Farm', 'desc' => 'walk-up, Manor Farm, Hunts Corner and Tar Farm booked online' ), // "MANOR FARM, HUNTS CORNER & THE TAR FARM LAKES (Available through on-line bookings only" (prices page); official site re-read 1 Oct 2026, step WALKUP-FIX
		124 => array( 'chip' => 'Book ahead for Alice Springs, Long Island & Folly', 'desc' => 'walk-up, Alice Springs, Long Island and Folly booking only' ), // Alice Springs, Long Island and Folly each "(Booking only)" (about page); official site re-read 1 Oct 2026, step WALKUP-FIX
		126 => array( 'chip' => 'Booking needed', 'desc' => 'booking needed' ), // "All sessions must be booked in advance" (every page); booking_type prebook; official site re-read 1 Oct 2026, step WALKUP-FIX
		333 => array( 'chip' => 'Book ahead for the Mallard lake', 'desc' => 'walk-up, Mallard lake booked ahead' ), // Mallard: "Prior booking is essential" (the-lakes), "Prior booking only" (rules); official site re-read 1 Oct 2026, step WALKUP-FIX
		335 => array( 'chip' => 'Book ahead for Lake Amy', 'desc' => 'walk-up, Lake Amy booked ahead' ), // "Lake Amy (pre-book only)" (prices page); official site re-read 1 Oct 2026, step WALKUP-FIX
		393 => array( 'chip' => 'Book ahead for Main Lake & Lily Lake', 'desc' => 'walk-up, Main Lake and Lily Lake booked ahead' ), // Main Lake and Lily Lake "BOOKINGS ONLY"; Car Park Lake priced per 12 hours; official site re-read 1 Oct 2026, step WALKUP-FIX
		397 => array( 'chip' => 'Book ahead for the Specimen Lake', 'desc' => 'walk-up, Specimen Lake booked ahead' ), // Specimen Lake "Bookings are required"; Match Lake "No booking required"; official site re-read 1 Oct 2026, step WALKUP-FIX
		594 => array( 'chip' => 'Booking needed', 'desc' => 'booking needed' ), // FAQ: "Booking is required, especially for night fishing"; booking_type prebook; official site re-read 1 Oct 2026, step WALKUP-FIX
		614 => array( 'chip' => 'Book ahead for Mario\'s Lake', 'desc' => 'walk-up, Mario\'s Lake booked ahead' ), // "Marios lake must be booked prior to arrival on gocatch.fish"; official site re-read 1 Oct 2026, step WALKUP-FIX
		695 => array( 'chip' => 'Book ahead for Cat & Carp and Specimen lakes', 'desc' => 'walk-up, Cat & Carp and Specimen lakes booked ahead' ), // Cat & Carp and Specimen Carp: "All spaces on this lake must be pre booked in advance"; official site re-read 1 Oct 2026, step WALKUP-FIX
		734 => array( 'chip' => 'Book ahead for the Carp Lake', 'desc' => 'walk-up, Carp Lake booked ahead' ), // "Booking is optional on the Main Lake and Jubilee, however essential on the Carp Lake"; official site re-read 1 Oct 2026, step WALKUP-FIX
		753 => array( 'chip' => 'Book ahead for Willows Pool', 'desc' => 'walk-up, Willows Pool booked ahead' ), // Willows Specimen Pool "Bookings essential"; other pools "no booking required"; official site re-read 1 Oct 2026, step WALKUP-FIX
	);
}
/**
 * 1.5.55 NATIONS: Northern Ireland DAERA Public Angling Estate waters (club_or_owner "DAERA Public Angling Estate").
 * day_per_angler holds the DAERA 3-day permit, membership_adult / _junior / _concession the DAERA season permit
 * (nidirect permit price pages, read 7 Oct 2026).
 */
function ukfd_is_daera_pae( $r ) {
	return 0 === strpos( (string) ( $r['club_or_owner'] ?? '' ), 'DAERA Public Angling Estate' );
}
/** NI rod licence area for a venue: 'loughs' (Loughs Agency: Foyle and Carlingford), 'daera', or '' outside NI. */
function ukfd_ni_licence_area( $r ) {
	if ( 'Northern Ireland' !== ( $r['country'] ?? '' ) ) {
		return '';
	}
	return false !== stripos( (string) ( $r['key_rules'] ?? '' ), 'Loughs Agency area' ) ? 'loughs' : 'daera';
}
/**
 * NI rod licence prices (nidirect DAERA game / coarse / short-term rod licence price pages and the endorsement page,
 * read 7 Oct 2026): array( label, £, key ). In the Loughs Agency area a DAERA licence works only as a full season game
 * licence with the £1 Loughs Agency endorsement (or buy a Loughs Agency licence).
 */
function ukfd_ni_licence_rows( $r ) {
	if ( 'loughs' === ukfd_ni_licence_area( $r ) ) {
		return array(
			array( 'DAERA season game licence (19–59)', '£17', 'nil_season' ),
			array( 'DAERA season game licence, 12–18', '£2', 'nil_junior' ),
			array( 'DAERA season game licence, 60+ and disability', '£5', 'nil_conc' ),
			array( 'Loughs Agency endorsement (added to it)', '£1', 'nil_endorse' ),
		);
	}
	return array(
		array( '3-day rod licence', '£3.50', 'nil_3day' ),
		array( '14-day rod licence', '£9', 'nil_14day' ),
		array( 'Season rod licence (19–59)', '£17', 'nil_season' ),
		array( 'Season rod licence, 12–18', '£2', 'nil_junior' ),
		array( 'Season rod licence, 60+ and disability', '£5', 'nil_conc' ),
	);
}
function ukfd_access_override( $r, $k ) {
	if ( 'desc' === $k && ukfd_is_daera_pae( $r ) ) {
		return 'DAERA permit and NI rod licence bought before fishing';
	}
	$o = ukfd_access_overrides();
	$id = (int) ( $r['post_id'] ?? 0 );
	return isset( $o[ $id ][ $k ] ) ? $o[ $id ][ $k ] : null;
}
function ukfd_book( $r ) {
	if ( null !== ( $ov = ukfd_access_override( $r, 'chip' ) ) ) {
		return $ov;
	}
	if ( ukfd_is_daera_pae( $r ) ) {
		return 'DAERA permit + rod licence'; // 1.5.55: no booking, but both are bought before fishing
	}
	$bk = array( 'walk_up' => 'Walk-up', 'prebook' => 'Pre-book', 'members_only' => 'Members only', 'group_only' => 'Group booking only' );
	return $bk[ $r['booking_type'] ] ?? '';
}
/**
 * Club water whose membership is not open to new anglers (closed / suspended / full / sold out / at capacity).
 * Flag: the "Membership closed" tag. Wording + date: a strict prefix of membership_notes, e.g.
 * "Membership currently suspended (checked 29 Sep 2026). ...". Returns null when not flagged.
 * Rechecked monthly (manual-work-master.csv); remove the tag and prefix when membership reopens.
 */
function ukfd_membership_status( $r ) {
	$tags = array_map( 'trim', explode( ',', (string) ( $r['post_tags'] ?? '' ) ) );
	$synd = in_array( 'Syndicate', $tags, true );
	$resi = in_array( 'Residents only', $tags, true );
	if ( ! $synd && ! $resi && ! in_array( 'Membership closed', $tags, true ) ) {
		return null;
	}
	$notes = trim( (string) ( $r['membership_notes'] ?? '' ) );
	// Residents only (approved 29 Sep 2026): tag "Residents only" + membership_notes prefix
	// "Residents only: <the owner's own wording> (checked 29 Sep 2026). ..." -- kept out of the day-ticket and night filters.
	if ( $resi ) {
		$m = array();
		preg_match( '/^Residents only:\s*(.+?)\s*\((checked [^)]+)\)\.\s*/su', $notes, $m );
		return array(
			'kind'    => 'residents',
			'label'   => 'Residents only',
			'word'    => 'residents only',
			'wording' => $m ? trim( $m[1] ) : '',
			'detail'  => $m ? $m[2] : '',
			'rest'    => $m ? trim( substr( $notes, strlen( $m[0] ) ) ) : $notes,
			'wl'      => null,
		);
	}
	// Waiting list: only when waiting_list starts "Yes" (the club's official site says it has one); text after "Yes:" says how to join.
	// Any other waiting_list text (e.g. "the waiting list has closed") is shown as a plain note, never as "has a waiting list".
	$wlr = trim( (string) ( $r['waiting_list'] ?? '' ) );
	$wl  = preg_match( '/^yes\b[\s:;,.\-–]*(.*)$/isu', $wlr, $wm ) ? array( 'open' => true, 'how' => trim( $wm[1] ) ) : ( '' !== $wlr ? array( 'open' => false, 'how' => $wlr ) : null );
	// Syndicate (approved 29 Sep 2026): tag "Syndicate" + membership_notes prefix
	// "Syndicate: <the syndicate's own wording> (checked 29 Sep 2026). ..." -- listed only when advertised on an official site.
	if ( $synd ) {
		$m = array();
		preg_match( '/^Syndicate:\s*(.+?)\s*\((checked [^)]+)\)\.\s*/su', $notes, $m );
		return array(
			'kind'    => 'syndicate',
			'label'   => 'Syndicate',
			'word'    => 'syndicate',
			'wording' => $m ? trim( $m[1] ) : '',
			'detail'  => $m ? $m[2] : '',
			'rest'    => $m ? trim( substr( $notes, strlen( $m[0] ) ) ) : $notes,
			'wl'      => $wl,
		);
	}
	if ( preg_match( '/^(Membership (?:currently )?(closed|suspended|full|sold out|at capacity))(?: \(([^)]+)\))?\.\s*/', $notes, $m ) ) {
		return array(
			'kind'   => 'membership',
			'label'  => $m[1],
			'word'   => $m[2],
			'detail' => $m[3] ?? '',
			'rest'   => trim( substr( $notes, strlen( $m[0] ) ) ),
			'wl'     => $wl,
		);
	}
	return array( 'kind' => 'membership', 'label' => 'Membership currently closed', 'word' => 'closed', 'detail' => '', 'rest' => $notes, 'wl' => $wl );
}
/** Chip for cards and the venue header. */
function ukfd_membership_chip( $r ) {
	$ms = ukfd_membership_status( $r );
	if ( ! $ms ) {
		return '';
	}
	return '<span class="uf-chip ' . ( 'syndicate' === $ms['kind'] ? 'p' : 'x' ) . '">' . esc_html( $ms['label'] ) . '</span>' . ( ! empty( $ms['wl']['open'] ) ? '<span class="uf-chip y">Waiting list</span>' : '' );
}
/** Price rows: day ticket / members access / night ticket; one neutral line when nothing is stored. */
function ukfd_price_rows( $r ) {
	$out = array();
	if ( ukfd_is_daera_pae( $r ) ) { // 1.5.55: '3-day permit £6', the season permit and the NI rod licence
		if ( ukfd_gbp( $r['day_per_angler'] ?? '' ) ) {
			$out[] = array( 'Permit', '3-day permit ' . ukfd_gbp( $r['day_per_angler'] ) );
		}
		if ( ukfd_gbp( $r['membership_adult'] ?? '' ) ) {
			$out[] = array( 'Season permit', ukfd_gbp( $r['membership_adult'] ) . ' <small>(age 19–59)</small>' );
		}
		$out[] = array( 'Rod licence', 'loughs' === ukfd_ni_licence_area( $r ) ? 'Loughs Agency area <small>(see venue)</small>' : 'NI licence from £3.50 <small>(3-day)</small>' );
		return $out;
	}
	foreach ( array( 'day_per_angler' => 'per angler', 'day_1rod' => '1 rod', 'day_2rod' => '2 rods', 'day_3rod' => '3 rods' ) as $k => $lab ) {
		if ( ukfd_gbp( $r[ $k ] ?? '' ) && ( ! function_exists( 'ukfd_is_day_ticket_field' ) || ukfd_is_day_ticket_field( $r, $k ) ) ) { // 1.5.68
			$lab   = ( 'day_per_angler' === $k && function_exists( 'ukfd_rod_note' ) && ukfd_rod_note( $r ) ) ? ukfd_rod_note( $r ) : $lab; // 1.6.62
			$out[] = array( 'Day ticket', ( 'day_per_angler' === $k ? '' : 'from ' ) . ukfd_gbp( $r[ $k ] ) . ' <small>(' . $lab . ')</small>' );
			break;
		}
	}
	// 1.6.69.8: Grooby's Pit — show the guest/park fishing price, not a "Day ticket" row.
	if ( ! $out && function_exists( 'ukfd_is_guest_fishing' ) && ukfd_is_guest_fishing( $r ) ) {
		foreach ( array( 'day_per_angler' => 'per angler', 'day_1rod' => '1 rod', 'day_2rod' => '2 rods', 'day_3rod' => '3 rods' ) as $k => $lab ) {
			if ( ukfd_gbp( $r[ $k ] ?? '' ) ) {
				$out[] = array( 'Guest fishing', ( 'day_per_angler' === $k ? '' : 'from ' ) . ukfd_gbp( $r[ $k ] ) . ' <small>(' . $lab . ')</small>' );
				break;
			}
		}
	}
	$ms = ukfd_membership_status( $r );
	if ( ! $out && $ms ) {
		$extra = ukfd_gbp( $r['membership_adult'] ?? '' ) ? ' <small>(latest listed adult membership ' . ukfd_gbp( $r['membership_adult'] ) . ')</small>' : '';
		$out[] = array( 'Access', esc_html( 'syndicate' === $ms['kind'] ? 'Syndicate – no day tickets' : ( 'residents' === $ms['kind'] ? 'Residents only – no day tickets' : $ms['label'] ) ) . ( 'syndicate' === $ms['kind'] ? str_replace( 'latest listed adult membership', 'listed syndicate price', $extra ) : $extra ) );
		return $out;
	}
	if ( ! $out && 'members_only' === $r['booking_type'] ) {
		$extra = ukfd_gbp( $r['membership_adult'] ?? '' ) ? ' <small>(adult membership ' . ukfd_gbp( $r['membership_adult'] ) . ')</small>' : '';
		$out[] = array( 'Access', 'Members only – see club for permits' . $extra );
	}
	foreach ( ( ukfd_night_ok( $r ) ? array( 'night_24h' => '24h', 'night_session' => 'night', 'night_48h' => '48h' ) : array() ) as $k => $lab ) { // 1.5.98
		if ( ukfd_gbp( $r[ $k ] ?? '' ) ) {
			$out[] = array( 'Night ticket', ukfd_gbp( $r[ $k ] ) . ' <small>(' . $lab . ')</small>' );
			break;
		}
	}
	if ( ! $out ) {
		$out[] = array( 'Prices', 'see venue website' );
	}
	return $out;
}
function ukfd_type_icon( $r ) {
	$t  = $r['venue_type'];
	$sp = ( $r['species'] ?? '' ) . ( $r['fishing_type'] ?? '' );
	if ( 'trout_fishery' === $t ) {
		return array( 'trout', 'ti-trout' );
	}
	$wt = strtolower( trim( (string) ( $r['water_type'] ?? '' ) ) );
	if ( in_array( $wt, array( 'river', 'canal' ), true ) || ( '' === $wt && in_array( $t, array( 'river_stretch', 'canal_crt' ), true ) ) ) {
		return array( 'river', 'ti-river' );
	}
	if ( 'club_water' === $t ) {
		return array( 'club', 'ti-club' );
	}
	return stripos( $sp, 'carp' ) !== false ? array( 'carp', 'ti-carp' ) : array( 'lake', 'ti-lake' );
}
function ukfd_species_list( $s ) {
	$parts = array_filter( array_map( 'trim', preg_split( '/[;,]/', (string) $s ) ) );
	return implode( ', ', $parts );
}
