<?php
/**
 * Live homepage data from published gd_place venues.
 *
 * Count definitions (all: post_type gd_place, post_status publish):
 *  total  – every published venue.
 *  carp   – species field contains "carp" (includes F1, mirror, common, crucian etc.).
 *  day    – booking_type is walk_up or prebook (day tickets sold to the public).
 *  night  – tagged "Night fishing" (same set as night_fishing_filter = Yes).
 *  trout  – in the "Trout Fishery" category.
 *  rivers – in the "River Fishing" category.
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
	delete_transient( 'ukfd_map_points' );
	delete_transient( 'ukfd_map_points_v2' );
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

function ukfd_home_data() {
	$cached = get_transient( 'ukfd_home_data' );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	global $wpdb;
	$J   = ukfd_join();
	$cat = function ( $slug ) use ( $wpdb, $J ) {
		$id = ukfd_term_id( $slug );
		return $id ? (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $J WHERE FIND_IN_SET(%d, d.post_category)", $id ) ) : 0;
	};
	$d = array(
		'total'  => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $J" ),
		'carp'   => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $J WHERE " . ukfd_carp_where( 'd' ) ),
		'day'    => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $J WHERE d.booking_type IN ('walk_up','prebook')" ),
		'night'  => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $J WHERE FIND_IN_SET('Night fishing', d.post_tags) AND NOT FIND_IN_SET('Membership closed', d.post_tags) AND NOT FIND_IN_SET('Syndicate', d.post_tags) AND NOT FIND_IN_SET('Residents only', d.post_tags)" ),
		'trout'  => $cat( 'trout-fishery' ),
		'rivers' => $cat( 'river-fishing' ),
		'club'   => $cat( 'club-water' ),
	);
	$d['carp_venues'] = $d['carp']; // homepage stat pill; same rule as the ?species=carp listing
	$d['counties'] = $wpdb->get_results( "SELECT d.county AS name, COUNT(*) AS n FROM $J WHERE d.county <> '' GROUP BY d.county ORDER BY n DESC, d.county ASC LIMIT 12", ARRAY_A );
	$d['towns']    = $wpdb->get_results( "SELECT d.city AS name, MAX(d.county) AS county, COUNT(*) AS n FROM $J WHERE d.city <> '' GROUP BY d.city ORDER BY n DESC, d.city ASC LIMIT 12", ARRAY_A );

	// Recently updated: newest post_modified, one venue per venue type so the three cards show different kinds of water.
	$rows   = $wpdb->get_results( "SELECT p.ID, p.post_title, p.post_content, p.post_modified, d.* FROM $J ORDER BY p.post_modified DESC, p.ID DESC LIMIT 60", ARRAY_A );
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
		$recent[]                 = $r;
		if ( count( $recent ) === 3 ) {
			break;
		}
	}
	$d['recent'] = $recent;
	set_transient( 'ukfd_home_data', $d, 12 * HOUR_IN_SECONDS );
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
function ukfd_county_url( $county ) {
	$t = get_term_by( 'name', $county, 'gd_place_tags' );
	if ( $t ) {
		$l = get_term_link( $t );
		if ( ! is_wp_error( $l ) ) {
			return $l;
		}
	}
	return ukfd_places_url( array( 'county' => $county ) );
}
function ukfd_links() {
	return array(
		'places' => ukfd_places_url(),
		'carp'   => ukfd_places_url( array( 'species' => 'carp' ) ),
		'day'    => ukfd_places_url( array( 'ticket' => 'day' ) ),
		'trout'  => ukfd_term_url( 'trout-fishery', 'gd_placecategory' ),
		'rivers' => ukfd_term_url( 'river-fishing', 'gd_placecategory' ),
		'club'   => ukfd_term_url( 'club-water', 'gd_placecategory' ),
		'night'  => ukfd_term_url( 'night-fishing', 'gd_place_tags' ),
		'add'    => function_exists( 'geodir_add_listing_page_url' ) ? geodir_add_listing_page_url( 'gd_place' ) : home_url( '/add-listing/' ),
	);
}

/* ---------- venue formatting (matches the approved card rules) ---------- */
function ukfd_gbp( $v ) {
	if ( null === $v || '' === trim( (string) $v ) || ! is_numeric( $v ) ) {
		return null;
	}
	$f = (float) $v;
	return floor( $f ) == $f ? '£' . (int) $f : '£' . number_format( $f, 2 );
}
function ukfd_vtype( $r ) {
	$vt = array( 'commercial_fishery' => 'Commercial fishery', 'club_water' => 'Club water', 'council_water' => 'Council water', 'canal_crt' => 'Canal & River Trust', 'river_stretch' => 'River stretch', 'trout_fishery' => 'Trout fishery' );
	return $vt[ $r['venue_type'] ] ?? '';
}
function ukfd_book( $r ) {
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
	foreach ( array( 'day_per_angler' => 'per angler', 'day_1rod' => '1 rod', 'day_2rod' => '2 rods', 'day_3rod' => '3 rods' ) as $k => $lab ) {
		if ( ukfd_gbp( $r[ $k ] ?? '' ) ) {
			$out[] = array( 'Day ticket', ( 'day_per_angler' === $k ? '' : 'from ' ) . ukfd_gbp( $r[ $k ] ) . ' <small>(' . $lab . ')</small>' );
			break;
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
	foreach ( array( 'night_24h' => '24h', 'night_session' => 'night', 'night_48h' => '48h' ) as $k => $lab ) {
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
