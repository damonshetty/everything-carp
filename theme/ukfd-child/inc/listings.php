<?php
/**
 * Listings / search results (GeoDirectory archive, category, tag and search pages).
 * Rendered by the ukfd/listings block in templates/gd-archive.html and gd-search.html.
 * The current page of results is GeoDirectory's own main query; the full result set
 * (for the map, counts and intro) is the same SQL without the LIMIT, so every number agrees.
 */
defined( 'ABSPATH' ) || exit;

function ukfd_is_listing() {
	if ( is_admin() ) {
		return false;
	}
	return is_post_type_archive( 'gd_place' ) || is_tax( array( 'gd_placecategory', 'gd_place_tags' ) ) || ( function_exists( 'geodir_is_page' ) && geodir_is_page( 'search' ) );
}

/* ---------- context ---------- */
function ukfd_listing_ctx() {
	static $c = null;
	if ( null !== $c ) {
		return $c;
	}
	global $wp_the_query, $wpdb, $geodirectory;
	$q      = $wp_the_query;
	$f      = ukfd_active_filters();
	$term   = get_queried_object();
	$term   = ( $term instanceof WP_Term ) ? $term : null;
	$search = function_exists( 'geodir_is_page' ) && geodir_is_page( 'search' );
	$latlon = ( $search && isset( $geodirectory->location ) ) ? $geodirectory->location->get_latlon() : array();
	$lat    = isset( $latlon['lat'] ) && '' !== $latlon['lat'] ? (float) $latlon['lat'] : null;
	$lon    = isset( $latlon['lon'] ) && '' !== $latlon['lon'] ? (float) $latlon['lon'] : null;
	$loc    = null !== $lat && null !== $lon;
	$kw     = $search ? trim( (string) get_search_query( false ) ) : '';
	$near   = $search ? trim( sanitize_text_field( wp_unslash( $_GET['snear'] ?? '' ) ) ) : '';
	$dist   = ( isset( $_GET['dist'] ) && (float) $_GET['dist'] > 0 ) ? (float) $_GET['dist'] : (float) geodir_get_option( 'search_radius', 7 );

	// Full result set in the order GeoDirectory returns it (same WHERE / ORDER BY, no LIMIT).
	$ids = array();
	if ( ! empty( $q->request ) ) {
		$t   = ukfd_table();
		$sql = preg_replace( '/\s+LIMIT\s+\d+\s*(,\s*\d+)?\s*$/i', '', $q->request );
		$sql = str_replace( array( 'SQL_CALC_FOUND_ROWS', "{$wpdb->posts}.*", "{$t}.*" ), array( '', "{$wpdb->posts}.ID", "{$t}.latitude" ), $sql );
		$ids = array_map( 'intval', (array) $wpdb->get_col( $sql ) );
	}
	// 1.5.59: ambiguous place only (two Bangors) — area cards stay; no fuzzy free-text venue list.
	if ( ! empty( $GLOBALS['ukfd_intent']['ambig_only'] ) ) {
		$ids = array();
	}
	$total = count( $ids );

	// Stats for the intro (only stored facts).
	$st = array( 'min' => null, 'min_n' => 0, 'night' => 0, 'night_ns' => 0, 'members' => 0 );
	if ( $ids ) {
		$rows = $wpdb->get_results( 'SELECT post_id,day_per_angler,day_1rod,day_2rod,day_3rod,night_fishing_filter,booking_type,post_tags,club_or_owner FROM ' . ukfd_table() . ' WHERE post_id IN (' . implode( ',', $ids ) . ')', ARRAY_A );
		$mins = array();
		foreach ( $rows as $r ) {
			$v = array();
			foreach ( array( 'day_per_angler', 'day_1rod', 'day_2rod', 'day_3rod' ) as $k ) {
				if ( is_numeric( $r[ $k ] ) && (float) $r[ $k ] > 0 && ! ukfd_is_daera_pae( $r ) && ukfd_is_day_ticket_field( $r, $k ) ) { // 1.5.68: not Straid's family session // 1.5.55: not DAERA 3-day permits
					$v[] = (float) $r[ $k ];
				}
			}
			if ( $v ) {
				$mins[] = min( $v );
			}
			if ( 'Yes' === $r['night_fishing_filter'] && false === strpos( (string) $r['post_tags'], 'Membership closed' ) && ! in_array( 'Syndicate', explode( ',', (string) $r['post_tags'] ), true ) && false === strpos( (string) $r['post_tags'], 'Residents only' ) ) {
				$st['night']++;
			} elseif ( '' === trim( (string) $r['night_fishing_filter'] ) ) {
				$st['night_ns']++;
			}
			if ( 'members_only' === $r['booking_type'] ) {
				$st['members']++;
			}
		}
		if ( $mins ) {
			$st['min']   = min( $mins );
			$st['min_n'] = count( array_filter( $mins, function ( $m ) use ( $st ) { return abs( $m - $st['min'] ) < 0.001; } ) );
		}
	}

	$c = compact( 'q', 'f', 'term', 'search', 'lat', 'lon', 'loc', 'kw', 'near', 'dist', 'ids', 'total', 'st' );
	$c['paged']    = max( 1, (int) get_query_var( 'paged' ) );
	$c['per_page'] = max( 1, (int) $q->get( 'posts_per_page' ) );
	$c['pages']    = max( 1, (int) ceil( $total / $c['per_page'] ) );
	$c['ptotal']   = function_exists( 'ukfd_il_pub_count' ) ? ukfd_il_pub_count( $ids, $total ) : $total; // 1.6.69.5: titles count indexable venues only
	$c['labels']   = ukfd_listing_labels( $c );
	return $c;
}

/* ---------- headings, titles ---------- */
function ukfd_county_names() {
	static $names = null;
	if ( null === $names ) {
		global $wpdb;
		$names = array_map( 'strtolower', (array) $wpdb->get_col( 'SELECT DISTINCT county FROM ' . ukfd_table() . " WHERE county <> ''" ) );
	}
	return $names;
}
function ukfd_listing_labels( $c ) {
	$f      = $c['f'];
	$noun   = 'fishing venues';
	$quals  = array();
	$place  = '';
	$crumb  = array();
	$catmap = array( 'coarse-fishery' => 'coarse fishing venues', 'club-water' => 'club waters', 'day-ticket-carp' => 'day ticket carp venues', 'council-water' => 'council waters', 'canal-river-trust' => 'Canal & River Trust waters', 'group-booking' => 'group booking venues', 'river-fishing' => 'river fishing venues', 'trout-fishery' => 'trout fisheries' );
	if ( $c['term'] ) {
		$tn      = html_entity_decode( $c['term']->name, ENT_QUOTES );
		$crumb[] = array( $tn, get_term_link( $c['term'] ) );
		if ( 'gd_placecategory' === $c['term']->taxonomy ) {
			$noun = $catmap[ $c['term']->slug ] ?? strtolower( $tn ) . ' venues';
		} elseif ( in_array( strtolower( $tn ), ukfd_county_names(), true ) ) {
			$place = 'in ' . $tn;
		} else {
			$tagq = array( 'night-fishing' => 'with night fishing', 'walk-up' => 'with walk-up day tickets', 'pre-book' => 'with pre-book tickets', 'group-booking' => 'for group bookings', 'lake-exclusive' => 'with lake exclusive bookings' );
			if ( 'members-only' === $c['term']->slug ) {
				$noun = 'members-only waters';
			} elseif ( isset( $tagq[ $c['term']->slug ] ) ) {
				$quals[] = $tagq[ $c['term']->slug ];
			} else {
				$quals[] = 'tagged ' . $tn;
			}
		}
	}
	if ( ! empty( $f['type'] ) ) {
		$tpl = array( 'commercial' => 'commercial coarse fisheries', 'club' => 'club waters', 'council' => 'council waters', 'crt' => 'Canal & River Trust waters', 'river' => 'river fishing venues', 'trout' => 'trout fisheries', 'group' => 'group booking venues' );
		$tn  = array_map( function ( $k ) use ( $tpl ) { return $tpl[ $k ]; }, $f['type'] );
		$tl  = count( $tn ) > 1 ? implode( ', ', array_slice( $tn, 0, -1 ) ) . ' and ' . end( $tn ) : $tn[0];
		if ( 'fishing venues' === $noun ) {
			$noun = $tl;
		} else {
			$quals[] = 'also listed as ' . $tl;
		}
	}
	if ( isset( $f['water'] ) ) {
		$wn = array( 'lake' => array( 'lake fishing venues', 'on lakes' ), 'reservoir' => array( 'reservoir fishing venues', 'on reservoirs' ), 'pond' => array( 'pond fishing venues', 'on ponds' ), 'canal' => array( 'canal fishing venues', 'on canals' ), 'river' => array( 'river fishing venues', 'on rivers' ) )[ $f['water'] ];
		if ( 'fishing venues' === $noun ) {
			$noun = $wn[0];
		} else {
			$quals[] = $wn[1];
		}
	}
	if ( isset( $f['species'] ) ) {
		$sp   = ukfd_species_options()[ $f['species'] ] ?? ucfirst( $f['species'] );
		$noun = 'fishing venues' === $noun ? strtolower( $sp ) . ' fishing venues' : $noun . ' with ' . strtolower( $sp );
	}
	if ( isset( $f['ticket'] ) ) {
		$tq = array( 'day' => 'with day tickets', 'walk_up' => 'with walk-up day tickets', 'prebook' => 'with pre-book tickets', 'members' => 'for club members only' );
		if ( isset( $f['le10'] ) && 'day' === $f['ticket'] && ( 'fishing venues' !== $noun || $quals ) ) {
			// "with day tickets of £10 or less" (le10 below) already says it
		} elseif ( ! in_array( $tq[ $f['ticket'] ], $quals, true ) ) {
			if ( 'day' === $f['ticket'] && 'fishing venues' === $noun && ! $quals ) {
				$noun = 'day ticket venues';
			} else {
				$quals[] = $tq[ $f['ticket'] ];
			}
		}
	}
	if ( isset( $f['le10'] ) ) { // 1.5.48
		$quals[] = ( isset( $f['ticket'] ) && 'day' !== $f['ticket'] ) || 'day ticket venues' === $noun ? 'at £10 or less' : 'with day tickets of £10 or less';
	}
	if ( isset( $f['maxp'] ) ) { // 1.6.70 PLAIN-SEARCH
		$quals[] = ( isset( $f['ticket'] ) && 'day' !== $f['ticket'] ) || 'day ticket venues' === $noun ? 'at £' . (int) $f['maxp'] . ' or less' : 'with day tickets of £' . (int) $f['maxp'] . ' or less';
	}
	if ( isset( $f['lx'] ) && ! in_array( 'with lake exclusive bookings', $quals, true ) ) { // 1.6.11
		$quals[] = 'with lake exclusive bookings';
	}
	if ( isset( $f['spec'] ) ) { // 1.5.50
		$quals[] = 'with specimen fish';
	}
	if ( isset( $f['book'] ) ) {
		$quals[] = 'you can book online';
	}
	if ( isset( $f['night'] ) && ! in_array( 'with night fishing', $quals, true ) ) {
		$quals[] = 'with night fishing';
	}
	// Facility filters (matches, places to stay, facilities): one reads "with café / food"; two or more go after a colon,
	// "Carp fishing venues: matches, places to stay, café" (kept under 60 characters; the rest as "+N more").
	$facw = ukfd_facility_words( $f );
	$fac_colon = '';
	if ( 1 === count( $facw ) ) {
		$quals[] = ( $quals && 0 === strpos( end( $quals ), 'with ' ) ? 'and ' : 'with ' ) . $facw[0];
	} elseif ( count( $facw ) > 1 ) {
		$fac_colon = $facw;
	}
	// Location Manager path on archive/category (/places/.../england/{county}/[{town}/]).
	$lm = function_exists( 'ukfd_lm_place_from_global' ) ? ukfd_lm_place_from_global() : null;
	if ( $lm && ! $place ) {
		$place = 'in ' . $lm['label'];
	}
	if ( isset( $f['town'] ) ) {
		$place = 'in ' . $f['town'];
	} elseif ( isset( $f['county'] ) && ! isset( $f['town'] ) ) {
		$place = 'in ' . $f['county'];
	} elseif ( isset( $f['nation'] ) ) {
		$place = 'in ' . ukfd_countries()[ $f['nation'] ]; // 1.5.55
	}
	$near = '';
	if ( $c['loc'] ) {
		$where = '' !== $c['near'] ? $c['near'] : 'you';
		$near  = 'near ' . $where;
		$radius_phrase = sprintf( 'within %s miles of %s', ukfd_num( $c['dist'] ), '' !== $c['near'] ? $c['near'] : 'your location' );
	}
	// "... with carp with night fishing" -> "... with carp and night fishing"
	if ( $quals && preg_match( '/\bwith [^,]+$/', $noun ) && 0 === strpos( $quals[0], 'with ' ) ) {
		$quals[0] = 'and ' . substr( $quals[0], 5 );
	}
	// 1.5.48: "with walk-up day tickets with night fishing" -> "with walk-up day tickets and night fishing"
	for ( $qi = 1; $qi < count( $quals ); $qi++ ) {
		if ( 0 === strpos( $quals[ $qi ], 'with ' ) && preg_match( '/^(with|and) /', $quals[ $qi - 1 ] ) ) {
			$quals[ $qi ] = 'and ' . substr( $quals[ $qi ], 5 );
		}
	}
	$phrase = trim( preg_replace( '/\s+/', ' ', $noun . ' ' . implode( ' ', $quals ) . ' ' . $place . ( $near ? ' ' . $near : '' ) ) );
	if ( $c['loc'] && 'fishing venues' === $noun && ! $quals && ! $place ) {
		$phrase = 'fishing ' . $near; // "Fishing near DN9 3NT"
	}
	// 1.5.50: a typed "carp newton-le-willows" / "tench essex" reads "Carp fishing near Newton-le-Willows" / "Tench fishing in Essex".
	if ( ! empty( $GLOBALS['ukfd_intent'] ) && ! $quals && ! $fac_colon && ( $near || $place ) && preg_match( '/^(.+) fishing venues$/', $noun, $nm_ ) ) {
		$phrase = $nm_[1] . ' fishing ' . trim( $place . ( $near ? ' ' . $near : '' ) );
	}
	if ( $fac_colon ) {
		$base = $phrase;
		$list = '';
		foreach ( $fac_colon as $i => $w ) {
			$try = '' === $list ? $w : $list . ', ' . $w;
			$rest = count( $fac_colon ) - $i - 1;
			if ( mb_strlen( $base . ': ' . $try . ( $rest ? ' +' . $rest . ' more' : '' ) ) > 59 && '' !== $list ) {
				$list .= ' +' . ( count( $fac_colon ) - $i ) . ' more';
				break;
			}
			$list = $try;
		}
		$phrase = $base . ': ' . $list;
	}
	$h1     = ukfd_ucfirst( $phrase );
	$h1_sub = '';
	// 1.6.70 review MUST-1: on a typed /search/ (or an understood phrase) the H1 is the main filter plus the place;
	// the count, radius and the other filters go on a subline, e.g. "Night fishing near Leeds" / "1 venue within 25 miles with day tickets of £20 or less and toilets."
	$short = ( ! empty( $GLOBALS['ukfd_intent'] ) || ! empty( $c['search'] ) ) && '' === $c['kw'] && ( $c['loc'] || $place );
	if ( $short ) {
		$main = 'Fishing';
		$skip = array();
		if ( isset( $f['night'] ) || ( $c['term'] && 'night-fishing' === $c['term']->slug ) ) {
			$main  = isset( $f['species'] ) ? strtolower( ukfd_species_options()[ $f['species'] ] ?? $f['species'] ) . ' night fishing' : 'Night fishing';
			$skip  = array( 'with night fishing', 'and night fishing' );
			if ( isset( $f['species'] ) ) {
				$skip[] = 'with ' . strtolower( ukfd_species_options()[ $f['species'] ] ?? $f['species'] );
			}
		} elseif ( isset( $f['species'] ) ) {
			$main = strtolower( ukfd_species_options()[ $f['species'] ] ?? $f['species'] ) . ' fishing';
		} elseif ( isset( $f['ticket'] ) ) {
			$main = array( 'day' => 'Day ticket venues', 'walk_up' => 'Walk-up day ticket venues', 'prebook' => 'Pre-book ticket venues', 'members' => 'Members-only waters' )[ $f['ticket'] ] ?? 'Fishing venues';
			$skip = array( 'with day tickets', 'with walk-up day tickets', 'with pre-book tickets', 'for club members only' );
		} elseif ( isset( $f['water'] ) ) {
			$main = ucfirst( $f['water'] ) . ' fishing';
			$skip = array( 'on lakes', 'on reservoirs', 'on ponds', 'on canals', 'on rivers' );
		} elseif ( ! empty( $f['type'] ) && 1 === count( $f['type'] ) ) {
			$main = array( 'commercial' => 'Commercial fisheries', 'club' => 'Club waters', 'council' => 'Council waters', 'crt' => 'Canal & River Trust waters', 'river' => 'River fishing', 'trout' => 'Trout fisheries', 'group' => 'Group booking venues' )[ $f['type'][0] ] ?? 'Fishing venues';
		} elseif ( isset( $f['le10'] ) || isset( $f['maxp'] ) ) {
			$n    = isset( $f['maxp'] ) ? (int) $f['maxp'] : 10;
			$main = 'Day tickets of £' . $n . ' or less';
			$skip = array( 'with day tickets of £' . $n . ' or less', 'at £' . $n . ' or less' );
		} elseif ( isset( $f['camp'] ) ) {
			$main = 'Camping and tourer venues';
		} elseif ( isset( $f['roof'] ) ) {
			$main = 'Lodges and cabins';
		} elseif ( isset( $f['stay'] ) ) {
			$main = 'Places to stay';
		}
		$where      = trim( $place . ( $near ? ' ' . $near : '' ) );
		$h1         = ukfd_ucfirst( trim( $main . ' ' . $where ) );
		$rest       = array();
		foreach ( $quals as $q ) {
			if ( ! in_array( $q, $skip, true ) ) {
				$rest[] = $q;
			}
		}
		$tail = trim( implode( ' ', $rest ) . ( $fac_colon ? ' with ' . implode( ', ', $fac_colon ) : '' ) );
		$bits = array( ukfd_venues( $c['ptotal'] ?? $c['total'] ) );
		if ( $c['loc'] ) {
			$bits[] = 'within ' . ukfd_num( $c['dist'] ) . ' miles';
		}
		if ( '' !== $tail ) {
			$bits[] = $tail;
		}
		$h1_sub = implode( ' ', $bits ) . '.';
	} elseif ( $c['loc'] && '' === $c['kw'] ) {
		// "Fishing near DN9 3NT: 14 venues within 25 miles"
		$h1 .= ': ' . ukfd_venues( $c['ptotal'] ?? $c['total'] ) . ' within ' . ukfd_num( $c['dist'] ) . ' miles';
	} elseif ( ! empty( $GLOBALS['ukfd_intent'] ) && ! $c['loc'] && '' === $c['kw'] && ( isset( $f['county'] ) || isset( $f['nation'] ) || $c['total'] ) ) {
		if ( 'fishing venues' === $phrase ) {
			$h1 = 'All fishing venues'; // "fishing", "fishing near me"
		}
		// "Tench fishing in Essex: 23 venues", "Carp fishing venues with camping: 49"
		$h1 .= ': ' . ( preg_match( '/venues$/', $h1 ) ? number_format_i18n( $c['ptotal'] ?? $c['total'] ) : ukfd_venues( $c['ptotal'] ?? $c['total'] ) );
	}
	if ( '' !== $c['kw'] ) {
		$h1 = sprintf( 'Results for “%s”', $c['kw'] ) . ( $phrase !== 'fishing venues' ? ' – ' . $phrase : '' );
	}
	// Intro phrase: "42 carp fishing venues within 25 miles of Coventry"
	$intro_phrase = trim( preg_replace( '/\s+/', ' ', $noun . ' ' . implode( ' ', $quals ) . ( $fac_colon ? ' with ' . implode( ', ', $fac_colon ) : '' ) . ' ' . $place . ( $c['loc'] ? ' ' . $radius_phrase : '' ) ) );
	$crumb_last   = $h1;
	return array( 'h1' => $h1, 'h1_sub' => $h1_sub, 'phrase' => $phrase, 'intro_phrase' => $intro_phrase, 'crumb' => $crumb, 'radius_phrase' => $radius_phrase ?? '' );
}
/** Short words for the active facility filters, in a fixed order (headings, chips). */
function ukfd_facility_words( $f ) {
	$w = array();
	if ( isset( $f['match'] ) ) {
		$w['match'] = 'matches';
	}
	if ( isset( $f['stay'] ) ) {
		$w['stay'] = 'places to stay';
	}
	if ( isset( $f['roof'] ) ) { // 1.5.79
		$w['roof'] = 'lodges, cabins or B&B';
	}
	if ( isset( $f['glamp'] ) ) { // 1.6.17
		$w['glamp'] = 'glamping or pods';
	}
	if ( isset( $f['camp'] ) ) { // 1.6.16
		$w['camp'] = 'camping or tourers';
	}
	$short = array( 'parking' => 'parking', 'toilets' => 'toilets', 'cafe' => 'café', 'tackle_shop' => 'tackle shop', 'disabled_access' => 'disabled access', 'showers' => 'showers', 'dogs' => 'dogs allowed', 'bait_on_site' => 'bait on site', 'tackle_hire' => 'tackle hire' );
	foreach ( $f['acc'] ?? array() as $k ) { // 1.5.50
		$w[ 'acc_' . $k ] = 'hottub' === $k ? 'a hot tub' : strtolower( ukfd_acc_map()[ $k ][0] ); // 1.5.77
	}
	foreach ( $f['fac'] ?? array() as $k ) {
		$w[ $k ] = $short[ $k ];
	}
	return array_values( $w );
}
/** Removable chips for the active filters (above the results). */
function ukfd_active_chips( $c ) {
	$f   = $c['f'];
	$out = array();
	$x   = function ( $label, $changes ) use ( &$out ) {
		$out[] = '<a class="uf-achip" href="' . esc_url( ukfd_listing_url( $changes ) ) . '">' . esc_html( $label ) . '<span class="uf-sr"> – remove this filter</span><span class="x" aria-hidden="true">×</span></a>';
	};
	// 1.6.70 PLAIN-SEARCH: a place read from the typed words ("near Leeds", "in Kent") is a chip too, so it can be removed.
	$ix = $GLOBALS['ukfd_intent'] ?? array();
	if ( ! empty( $ix['place'] ) && function_exists( 'ukfd_ps_place_label' ) ) {
		$x( ukfd_ps_place_label( $ix ), array( 'snear' => null, 'sgeo_lat' => null, 'sgeo_lon' => null, 'dist' => null, 'county' => null, 'nation' => null ) );
	}
	foreach ( $f['type'] ?? array() as $k ) {
		$x( ukfd_type_options()[ $k ], array( 'type' => implode( ',', array_diff( $f['type'], array( $k ) ) ) ?: null ) );
	}
	if ( isset( $f['water'] ) ) {
		$x( ukfd_water_options()[ $f['water'] ], array( 'water' => null ) );
	}
	if ( isset( $f['species'] ) ) {
		$x( ukfd_species_options()[ $f['species'] ], array( 'species' => null ) );
	}
	if ( isset( $f['ticket'] ) ) {
		$x( ukfd_ticket_options()[ $f['ticket'] ], array( 'ticket' => null ) );
	}
	if ( isset( $f['le10'] ) ) {
		$x( ukfd_fs_toggle_label( 'le10' ), array( 'le10' => null ) );
	}
	if ( isset( $f['maxp'] ) ) { // 1.6.70 PLAIN-SEARCH
		$x( 'Day ticket £' . (int) $f['maxp'] . ' or less', array( 'maxp' => null ) );
	}
	if ( isset( $f['spec'] ) ) {
		$x( ukfd_fs_toggle_label( 'spec' ), array( 'spec' => null ) );
	}
	if ( isset( $f['lx'] ) ) { // 1.6.11
		$x( UKFD_LX_LABEL, array( 'lx' => null ) );
	}
	if ( isset( $f['book'] ) ) {
		$x( ukfd_fs_toggle_label( 'book' ), array( 'book' => null ) );
	}
	if ( isset( $f['night'] ) ) {
		$x( ukfd_fs_toggle_label( 'night' ), array( 'night' => null ) );
	}
	if ( isset( $f['match'] ) ) {
		$x( ukfd_fs_toggle_label( 'match' ), array( 'match' => null ) );
	}
	if ( isset( $f['stay'] ) ) {
		$x( ukfd_fs_toggle_label( 'stay' ), array( 'stay' => null ) );
	}
	if ( isset( $f['roof'] ) ) { // 1.5.79
		$x( ukfd_stay_group_label( 'roof' ), array( 'roof' => null ) );
	}
	if ( isset( $f['camp'] ) ) { // 1.6.16
		$x( ukfd_stay_group_label( 'camp' ), array( 'camp' => null ) );
	}
	if ( isset( $f['glamp'] ) ) { // 1.6.17
		$x( ukfd_stay_group_label( 'glamp' ), array( 'glamp' => null ) );
	}
	foreach ( $f['acc'] ?? array() as $k ) { // 1.5.50
		$x( ukfd_acc_map()[ $k ][0], array( 'acc' => implode( ',', array_diff( $f['acc'], array( $k ) ) ) ?: null ) );
	}
	foreach ( $f['fac'] ?? array() as $k ) {
		$x( ukfd_fac_options()[ $k ], array( 'fac' => array_values( array_diff( $f['fac'], array( $k ) ) ) ?: null ) );
	}
	return $out ? '<div class="uf-achips" aria-label="Active filters" role="group">' . implode( '', $out ) . '</div>' : '';
}
function ukfd_ucfirst( $s ) {
	return mb_strtoupper( mb_substr( $s, 0, 1 ) ) . mb_substr( $s, 1 );
}
function ukfd_num( $n ) {
	return ( floor( $n ) == $n ) ? (string) (int) $n : rtrim( rtrim( number_format( $n, 1 ), '0' ), '.' );
}
function ukfd_venues( $n ) {
	return number_format_i18n( $n ) . ( 1 === (int) $n ? ' venue' : ' venues' );
}

/** 1.6.30: "1 fishing venue" / "2 fishing venues". */
function ukfd_fishing_venues( $n ) {
	return number_format_i18n( $n ) . ( 1 === (int) $n ? ' fishing venue' : ' fishing venues' );
}

function ukfd_listing_intro( $c ) {
	$L  = $c['labels'];
	$st = $c['st'];
	$n  = (int) $c['total']; // 1.6.30: int so 1 === $n singular works
	if ( ! $n ) {
		return '' !== $c['kw'] ? sprintf( 'No venues match “%s”. Try a town, postcode or venue name, or remove a filter.', esc_html( $c['kw'] ) ) : 'No venues match these filters. Remove a filter to see more.';
	}
	if ( ! empty( $L['h1_sub'] ) ) {
		$first = ''; // 1.6.70 review MUST-1: the count and leftover filters are already on the H1 subline
	} elseif ( '' !== $c['kw'] ) {
		$first = sprintf( 'We found %s matching “%s”%s.', ukfd_venues( $n ), esc_html( $c['kw'] ), 'fishing venues' !== $L['intro_phrase'] ? ' (' . esc_html( $L['intro_phrase'] ) . ')' : '' );
	} else {
		$ph = $L['intro_phrase'];
		if ( 1 === $n ) {
			$ph = preg_replace( '/^(\S+ )?(fishing venues|venues|waters|fisheries)/', '$1$2', $ph );
			$ph = str_replace( array( 'fishing venues', 'day ticket venues', 'waters', 'fisheries' ), array( 'fishing venue', 'day ticket venue', 'water', 'fishery' ), $ph );
		}
		$first = sprintf( 'We list %s %s.', number_format_i18n( $n ), esc_html( $ph ) );
		// 1.6.27 TOWN-INTRO: the /places/ town list (no filters) says the venues within 10 miles too, same count as /location/.
		$lmt = ( function_exists( 'ukfd_nb_count' ) && ! $c['term'] && ! $c['loc'] && ! array_diff( array_keys( (array) $c['f'] ), array( 'sort' ) ) && function_exists( 'ukfd_lm_place_from_global' ) ) ? ukfd_lm_place_from_global() : null;
		if ( $lmt && 'city' === $lmt['type'] && ( $nbm = ukfd_nb_count( $lmt ) ) ) {
			$first = rtrim( $first, '.' ) . sprintf( ', and <a href="%s">%s more within %d miles</a>.', esc_url( ukfd_nb_search_url( $lmt, ukfd_nb_data( $lmt, ukfd_location_venue_ids( $lmt ) )['c'] ) ), esc_html( number_format_i18n( $nbm ) ), UKFD_NB_MILES );
		}
	}
	if ( function_exists( 'ukfd_nb_search_line' ) && '' !== ( $nbl = ukfd_nb_search_line( $c ) ) ) { // 1.6.27: town / postcode searches
		$first .= ' ' . $nbl;
	}
	$out = array_values( array_filter( array( $first ) ) );
	if ( function_exists( 'ukfd_lx_intro' ) && '' !== ( $lxi = ukfd_lx_intro( $c ) ) ) { // 1.6.11 LAKE-EXCLUSIVE
		$out[] = esc_html( $lxi );
	}
	if ( ! empty( $GLOBALS['ukfd_geo_fail'] ) ) {
		array_unshift( $out, sprintf( 'We couldn’t find “%s”, showing all venues.', esc_html( $GLOBALS['ukfd_geo_fail'] ) ) );
	}
	if ( null !== $st['min'] && 'members' !== ( $c['f']['ticket'] ?? '' ) ) { // 1.5.94: no day-ticket line on members-only results
		$out[] = sprintf( 'The cheapest day ticket we have is %s, at %s.', ukfd_gbp( $st['min'] ), ukfd_venues( $st['min_n'] ) );
	}
	$bits = array();
	if ( ! isset( $c['f']['night'] ) && ! ( $c['term'] && 'night-fishing' === $c['term']->slug ) ) {
		if ( $st['night'] ) {
			$bits[] = sprintf( '%s night fishing', $st['night'] === $n ? ( 1 === $n ? 'It allows' : 'All allow' ) : number_format_i18n( $st['night'] ) . ( 1 === $st['night'] ? ' allows' : ' allow' ) );
		}
		// 1.5.11 (SORT-LABEL-INTRO): no "N do not state a night fishing policy" count in the intro.
	}
	// 1.5.12 (SMALL-PHONE-INTRO): no members-only count on pages that are about membership (Members-only / Membership closed tags),
	// where it only repeated the headline; elsewhere, if every venue is members-only, say "all" rather than repeat the total.
	$mpage = ( isset( $c['f']['ticket'] ) && 'members' === $c['f']['ticket'] ) || ( $c['term'] && false !== strpos( $c['term']->slug, 'member' ) );
	if ( $st['members'] && ! $mpage ) {
		if ( $st['members'] === $n ) {
			$bits[] = 1 === $n ? 'it is a members-only club water' : 'all are members-only club waters';
		} else {
			$bits[] = sprintf( '%s members-only club %s', number_format_i18n( $st['members'] ) . ( 1 === $st['members'] ? ' is a' : ' are' ), 1 === $st['members'] ? 'water' : 'waters' );
		}
	}
	if ( $bits ) {
		$last  = array_pop( $bits );
		$out[] = ukfd_ucfirst( ( $bits ? implode( ', ', $bits ) . ' and ' : '' ) . $last ) . '.';
	}
	return implode( ' ', $out );
}

/* ---------- document title, meta description, robots, canonical, breadcrumbs ---------- */
function ukfd_listing_title() {
	$c = ukfd_listing_ctx();
	$h = $c['labels']['h1'];
	if ( '' !== $c['kw'] && function_exists( 'ukfd_search_title' ) ) {
		// 1.6.8 DAN-SEARCH-TITLE: Settings > Homepage > Search results title (default "Results for “{search}”: {count} venues").
		$t = ukfd_search_title( $c['kw'], $c['total'] ) . ( $c['loc'] ? ' within ' . ukfd_num( $c['dist'] ) . ' miles' : '' );
	} elseif ( $c['loc'] && '' === $c['kw'] ) {
		$t = $h; // already "…: 14 venues within 25 miles"
	} else {
		// 1.5.90 (REVIEW-1589 SHOULD-8): the heading may already end with the count ("…: 56 venues"); don't repeat it.
		$t = false !== strpos( $h, ukfd_venues( $c['ptotal'] ) ) ? $h : $h . ( false !== strpos( $h, ':' ) ? ' – ' : ': ' ) . ukfd_venues( $c['ptotal'] ) . ( $c['loc'] ? ' within ' . ukfd_num( $c['dist'] ) . ' miles' : '' );
	}
	if ( $c['paged'] > 1 ) {
		$t .= ' (page ' . $c['paged'] . ')';
	}
	$t .= ' | ' . ukfd_site_name();
	return function_exists( 'ukfd_s18_short_title' ) ? ukfd_s18_short_title( $t ) : $t; // 1.6.18 S3
}
/* 1.6.18 M2: noindex listings through wp_robots (Yoast prints it once). */
add_filter( 'wp_robots', function ( $r ) {
	if ( defined( 'WPSEO_VERSION' ) && function_exists( 'ukfd_is_listing' ) && ukfd_is_listing() && ! ukfd_listing_indexable( ukfd_listing_ctx() ) ) {
		unset( $r['index'] );
		$r['noindex'] = true;
		$r['follow']  = true;
	}
	return $r;
}, 100 );
function ukfd_listing_meta_description() {
	$c  = ukfd_listing_ctx();
	$st = $c['st'];
	$d0 = $c['loc'] && '' === $c['kw'] ? preg_replace( '/:.*$/', '', $c['labels']['h1'] ) : $c['labels']['h1'];
	$d  = false !== strpos( $d0, ukfd_venues( $c['ptotal'] ) ) ? $d0 . ' listed' : $d0 . ( false !== strpos( $d0, ':' ) ? ' – ' : ': ' ) . ukfd_venues( $c['ptotal'] ) . ' listed';
	if ( $c['loc'] ) {
		$d .= ' ' . $c['labels']['radius_phrase'];
	}
	$d .= '.';
	if ( null !== $st['min'] ) {
		$d .= ' Day tickets from ' . ukfd_gbp( $st['min'] ) . '.';
	}
	if ( $st['night'] && ! isset( $c['f']['night'] ) ) {
		$d .= ' ' . number_format_i18n( $st['night'] ) . ' allow night fishing.';
	}
	return $d . ' Prices, rules and a map, with the date each venue\'s details were last checked.';
}
/** Indexable = at most one simple filter, no sort / facilities / radius / search. */
function ukfd_listing_indexable( $c ) {
	if ( function_exists( 'ukfd_thin_on' ) && ukfd_thin_on() && ukfd_thin_is_town_list( $c ) && (int) $c['total'] < UKFD_THIN_MIN ) {
		return false; // 1.6.18 THIN-PAGES
	}
	if ( $c['search'] || ! empty( $_GET['sort_by'] ) || ! empty( $c['f']['fac'] ) || ! empty( $c['f']['match'] ) || ! empty( $c['f']['stay'] ) || ! empty( $c['f']['roof'] ) || ! empty( $c['f']['camp'] ) || ! empty( $c['f']['glamp'] ) || ! empty( $c['f']['le10'] ) || ! empty( $c['f']['maxp'] ) || ! empty( $c['f']['spec'] ) || ! empty( $c['f']['lx'] ) || ! empty( $c['f']['book'] ) || ! empty( $c['f']['acc'] ) || ! empty( $c['f']['type'] ) || isset( $_GET['dist'] ) || ! $c['total'] ) {
		return false;
	}
	$n = count( array_intersect( array_keys( $c['f'] ), array( 'species', 'ticket', 'night', 'water', 'town', 'county', 'nation' ) ) );
	$ok = $n <= 1 && ( ! isset( $c['f']['ticket'] ) || 'day' === $c['f']['ticket'] );
	return (bool) apply_filters( 'ukfd_listing_indexable', $ok, $c ); // 1.6.31 INDEX: category/tag combo rule (inc/index-1631.php)
}
function ukfd_listing_base_url() {
	$c = ukfd_listing_ctx();
	if ( $c['term'] ) {
		return get_term_link( $c['term'] );
	}
	return $c['search'] ? ukfd_search_url() : ukfd_places_url();
}
/** Current URL with page reset and optional changes (used for canonical, filters, pagination). */
/**
 * 1.6.14 LINK-404-AUDIT: page 1 of any paginated list links to the list itself, never .../page/1/ (which 301-redirects).
 * paginate_links() builds the "1" and "‹ Previous" links from a base that holds page/%#%/ (listings) and leaves page/1/ in;
 * this applies to every paginate_links() call (venue lists: category, tag, location, search; site search; news/posts).
 */
function ukfd_strip_page_one( $link ) {
	return preg_replace( '#/page/1/?(?=$|[?\#])#', '/', (string) $link );
}
add_filter( 'paginate_links', 'ukfd_strip_page_one' );

function ukfd_listing_url( $changes = array(), $page = 1 ) {
	$args = array();
	foreach ( $_GET as $k => $v ) {
		if ( in_array( $k, array( 'paged', 'pg' ), true ) ) { // 1.6.42: ?pg is the /location/ page number; never carry it into list links
			continue;
		}
		$args[ $k ] = is_array( $v ) ? array_map( 'sanitize_text_field', wp_unslash( $v ) ) : sanitize_text_field( wp_unslash( $v ) );
	}
	foreach ( $changes as $k => $v ) {
		if ( null === $v ) {
			unset( $args[ $k ] );
		} else {
			$args[ $k ] = $v;
		}
	}
	$base = ukfd_listing_base_url();
	if ( $page > 1 ) {
		$base = trailingslashit( $base ) . 'page/' . (int) $page . '/';
	}
	return $args ? $base . '?' . http_build_query( $args, '', '&', PHP_QUERY_RFC3986 ) : $base;
}
function ukfd_listing_breadcrumbs( $c ) {
	$items = array( array( 'Home', home_url( '/' ) ), array( 'Venues', function_exists( 'ukfd_il_venues_crumb_url' ) ? ukfd_il_venues_crumb_url() : home_url( '/places/' ) ) /* 1.6.69.5 /venues/; 1.6.31 LINKS: plain /places/ (GD adds the current area to the archive link) */ );
	$lm = function_exists( 'ukfd_lm_place_from_global' ) ? ukfd_lm_place_from_global() : null;
	if ( $lm ) {
		if ( ! empty( $lm['country'] ) && function_exists( 'ukfd_country_url' ) ) { // 1.5.55: Venues > country > county > town
			$items[] = array( $lm['country'], ukfd_country_url( $lm['country'] ) );
		}
		if ( ! empty( $lm['region'] ) ) {
			$items[] = array( $lm['region'], function_exists( 'ukfd_county_url' ) ? ukfd_county_url( $lm['region'], $lm['country'] ?? '' ) : '' );
		}
		if ( ! empty( $lm['city'] ) ) {
			// 1.6.21 B1: link the town only when its page is indexable; a thin town level is left out.
			$tu = function_exists( 'ukfd_crumb_town_url' ) ? ukfd_crumb_town_url( $lm['country'] ?? '', $lm['region'] ?? '', $lm['city'] ) : '';
			if ( $tu ) {
				$items[] = array( $lm['city'], $tu );
			}
		}
	}
	foreach ( $c['labels']['crumb'] as $cr ) {
		// Avoid duplicating county/town when the term itself is a leftover county tag.
		if ( $lm && in_array( strtolower( $cr[0] ), array( strtolower( $lm['region'] ), strtolower( $lm['city'] ), strtolower( $lm['country'] ?? '' ) ), true ) ) {
			continue;
		}
		$items[] = $cr;
	}
	$is_plain_places = ! $c['term'] && ! $c['search'] && ! $c['f'];
	$is_plain_term   = $c['term'] && ! $c['f'] && ! $c['search'];
	if ( $c['search'] ) {
		$items[] = array( 'Search results', '' );
	} elseif ( ! $is_plain_places && ! $is_plain_term ) {
		$items[] = array( $c['labels']['h1'], '' );
	}
	$n = count( $items );
	// last item is the current page: no link
	$items[ $n - 1 ][1] = '';
	return $items;
}

add_action( 'wp', function () {
	if ( ! ukfd_is_listing() ) {
		return;
	}
	add_filter( 'body_class', function ( $cl ) { $cl[] = 'uf-listing-body'; return $cl; } );
	remove_action( 'wp_head', 'blockstrap_default_meta_description' );
	remove_action( 'wp_head', array( 'GeoDir_SEO', 'output_description' ) );
	add_filter( 'pre_get_document_title', 'ukfd_listing_title', 2000 );
	add_action( 'wp_head', function () {
		$c = ukfd_listing_ctx();
		if ( apply_filters( 'ukfd_listing_print_desc', true ) ) { // 1.6.18 M2: Dan's Yoast term description wins on the plain archive
			printf( '<meta name="description" content="%s">' . "\n", esc_attr( ukfd_listing_meta_description() ) );
		}
		if ( ukfd_listing_indexable( $c ) ) {
			// 1.5.55: /places/england/ is its own list again (Wales, Scotland and Northern Ireland have venues too).
			$cu = apply_filters( 'ukfd_listing_canonical', ukfd_listing_url( array( 'sort_by' => null ), $c['paged'] ), $c ); // 1.6.31: /places/ area twins -> /location/
			printf( '<link rel="canonical" href="%s">' . "\n", esc_url( $cu ) );
		} else {
			// 1.6.69.10: filtered /places/ area lists (?night=yes etc.) were missing a theme canonical on the test copy.
			// Existing pattern (seo-1642, and live via Yoast) is the /location/ twin, not a self-canonical with the filter.
			$twin = function_exists( 'ukfd_ix31_places_twin_loc' ) ? ukfd_ix31_places_twin_loc() : '';
			if ( '' !== $twin ) {
				printf( '<link rel="canonical" href="%s">' . "\n", esc_url( apply_filters( 'ukfd_listing_canonical', $twin, $c ) ) );
			}
			if ( ! defined( 'WPSEO_VERSION' ) ) { // 1.6.18 M2: with Yoast the wp_robots filter below prints the one robots tag
				echo '<meta name="robots" content="noindex, follow">' . "\n";
			}
		}
		if ( $c['paged'] > 1 ) {
			printf( '<link rel="prev" href="%s">' . "\n", esc_url( ukfd_listing_url( array(), $c['paged'] - 1 ) ) );
		}
		if ( $c['paged'] < $c['pages'] ) {
			printf( '<link rel="next" href="%s">' . "\n", esc_url( ukfd_listing_url( array(), $c['paged'] + 1 ) ) );
		}
		$list = array();
		foreach ( ukfd_listing_breadcrumbs( $c ) as $i => $b ) {
			$it = array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => $b[0] );
			if ( $b[1] ) {
				$it['item'] = $b[1];
			}
			$list[] = $it;
		}
		echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $list ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
		// ItemList: the venues on this page, in the order shown (positions match the card numbers).
		$off   = ( $c['paged'] - 1 ) * $c['per_page'];
		$items = array();
		foreach ( array_slice( $c['ids'], $off, $c['per_page'] ) as $i => $pid ) {
			$items[] = array( '@type' => 'ListItem', 'position' => $off + $i + 1, 'url' => get_permalink( $pid ), 'name' => html_entity_decode( get_the_title( $pid ), ENT_QUOTES ) );
		}
		if ( $items ) {
			echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => wp_strip_all_tags( $c['labels']['h1'] ), 'numberOfItems' => $c['total'], 'itemListElement' => $items ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . "</script>\n";
		}
	}, 3 );
	add_action( 'wp_enqueue_scripts', function () {
		ukfd_enqueue_js( 'ukfd-listings', 'assets/js/listings.js', array( 'ukfd' ) );
	}, 30 );
} );

/* ---------- rendering ---------- */
/**
 * Running water (river or canal) for listings, venue page and nearby cards.
 * 1. water_type field (set from venue type, category and the official description; see launch/prelaunch/water-type-report.csv).
 * 2. Fallback when water_type is blank: venue_type / river_name / CRT or River Fishing category.
 * 3. Last resort: the venue name (Canal, River, Navigation), ignoring "Canal & River Trust".
 */
function ukfd_is_running_water( $r ) {
	$wt = strtolower( trim( (string) ( $r['water_type'] ?? '' ) ) );
	if ( '' !== $wt ) {
		return in_array( $wt, array( 'river', 'canal' ), true );
	}
	$cats = array_map( 'intval', explode( ',', (string) $r['post_category'] ) );
	$crt  = ukfd_term_id( 'canal-river-trust' );
	$riv  = ukfd_term_id( 'river-fishing' );
	if ( '' !== trim( (string) ( $r['river_name'] ?? '' ) ) || in_array( $r['venue_type'], array( 'canal_crt', 'river_stretch' ), true ) || ( $crt && in_array( $crt, $cats, true ) ) || ( $riv && in_array( $riv, $cats, true ) ) ) {
		return true;
	}
	$title = str_ireplace( 'Canal & River Trust', '', html_entity_decode( $r['post_title'], ENT_QUOTES ) );
	return (bool) preg_match( '/\b(Canal|River|Navigation)\b/i', $title );
}
function ukfd_haversine( $la1, $lo1, $la2, $lo2 ) {
	$r = 3958.8;
	$a = sin( deg2rad( $la2 - $la1 ) / 2 ) ** 2 + cos( deg2rad( $la1 ) ) * cos( deg2rad( $la2 ) ) * sin( deg2rad( $lo2 - $lo1 ) / 2 ) ** 2;
	return 2 * $r * asin( min( 1, sqrt( $a ) ) );
}
/** 1.5.73: labels for the stored accommodation_types words (venue's own source), in stored order. */
function ukfd_stay_type_labels( $r ) {
	$map = array( 'lodges' => 'Lodges', 'cottages' => 'Cottages', 'caravans' => 'Caravans', 'camping' => 'Camping', 'hook-ups' => 'Electric hook-ups', 'rooms' => 'Rooms', 'holiday-park' => 'Holiday park', 'shepherds hut' => 'Shepherd’s huts', 'statics' => 'Static caravans to rent', 'pods' => 'Glamping pods', 'yurts' => 'Yurts', 'bell-tents' => 'Bell tents' ); // 1.6.17
	$out = array();
	foreach ( array_filter( array_map( 'trim', explode( ',', strtolower( (string) ( $r['accommodation_types'] ?? '' ) ) ) ) ) as $w ) {
		if ( isset( $map[ $w ] ) ) {
			$out[ $w ] = $map[ $w ];
		}
	}
	return array_values( $out );
}

function ukfd_result_card( $r, $num, $c ) {
	$r = function_exists( 'ukfd_agg_row' ) ? ukfd_agg_row( $r ) : $r; // 1.6.54 HIDE-AGGREGATORS: result-card summary too
	list( $ic, $cls ) = ukfd_type_icon( $r );
	$ci    = ukfd_closure_info( $r );
	$cfull = $ci && 'full' === $ci['scope'];
	$chips = ukfd_closure_chip( $r ) . ukfd_membership_chip( $r );
	$mcl   = (bool) ukfd_membership_status( $r );
	if ( ukfd_vtype( $r ) ) {
		$chips .= '<span class="uf-chip g">' . esc_html( ukfd_vtype( $r ) ) . '</span>';
	}
	if ( ukfd_book( $r ) && ! $cfull && ! $mcl ) {
		$chips .= '<span class="uf-chip y">' . esc_html( ukfd_book( $r ) ) . '</span>';
	}
	if ( function_exists( 'ukfd_booking_url' ) && ukfd_booking_url( $r ) ) {
		$chips .= '<span class="uf-chip bk">' . ukfd_icon( 'ticket' ) . 'Book online</span>';
	}
	// Facilities being filtered on (up to 3), so each card shows why it matched.
	$fch = array();
	$ff  = $c['f'];
	if ( isset( $ff['match'] ) ) {
		$fch[] = array( 'trophy', 'Matches & comps' );
	}
	if ( ! empty( $c['stay_types'] ) ) { // 1.5.73: accommodation guide shows each type the venue says it has
		foreach ( ukfd_stay_type_labels( $r ) as $l ) {
			$fch[] = array( 'bed', $l );
		}
	} elseif ( isset( $ff['stay'] ) || isset( $ff['roof'] ) || isset( $ff['camp'] ) || isset( $ff['glamp'] ) ) {
		$fch[] = array( 'bed', 'Places to stay' );
	}
	$ficon = array( 'parking' => 'parking', 'toilets' => 'wc', 'cafe' => 'cafe', 'tackle_shop' => 'shop', 'disabled_access' => 'access', 'showers' => 'shower', 'dogs' => 'dog', 'bait_on_site' => 'shop', 'tackle_hire' => 'shop' );
	foreach ( $ff['acc'] ?? array() as $k ) { // 1.5.50
		$fch[] = array( 'bed', ukfd_acc_map()[ $k ][0] );
	}
	foreach ( $ff['fac'] ?? array() as $k ) {
		$fch[] = array( $ficon[ $k ] ?? 'shop', ukfd_fac_options()[ $k ] );
	}
	foreach ( array_slice( $fch, 0, 3 ) as $x ) {
		$chips .= '<span class="uf-chip fc">' . ukfd_icon( $x[0] ) . esc_html( $x[1] ) . '</span>';
	}
	$nf = ( $cfull || $mcl ) ? '' : trim( (string) $r['night_fishing'] );
	if ( '' !== $nf && 'unclear' !== strtolower( $nf ) ) {
		if ( 'yes' === strtolower( $nf ) ) {
			$chips .= '<span class="uf-chip n">' . ukfd_icon( 'night' ) . 'Night fishing allowed</span>';
		} elseif ( 'no' === strtolower( $nf ) ) {
			$chips .= '<span class="uf-chip">No night fishing</span>';
		} else {
			$chips .= '<span class="uf-chip n">' . ukfd_icon( 'night' ) . 'Night fishing: ' . esc_html( $nf ) . '</span>';
		}
	}
	$facts = '';
	foreach ( ukfd_price_rows( $r ) as $row ) {
		if ( 'Prices' === $row[0] ) {
			$facts .= '<div class="np"><dt>Prices:</dt> <dd>see venue website</dd></div>';
		} else {
			$facts .= '<div><dt>' . esc_html( $row[0] ) . '</dt><dd>' . wp_kses( $row[1], array( 'small' => array() ) ) . '</dd></div>';
		}
	}
	if ( ukfd_is_running_water( $r ) ) {
		$sd = trim( (string) $r['stretch_description'] );
		if ( '' !== $sd ) {
			$facts .= '<div class="wide"><dt>Stretch</dt><dd title="' . esc_attr( $sd ) . '">' . esc_html( $sd ) . '</dd></div>';
		}
	} elseif ( is_numeric( $r['lake_count'] ) && (int) $r['lake_count'] > 0 ) {
		$facts .= '<div><dt>Lakes</dt><dd>' . (int) $r['lake_count'] . '</dd></div>';
	}
	$dist = '';
	if ( $c['loc'] && is_numeric( $r['latitude'] ) ) {
		$mi   = ukfd_haversine( $c['lat'], $c['lon'], (float) $r['latitude'], (float) $r['longitude'] );
		$dist = '<span class="uf-dist">' . esc_html( function_exists( 'ukfd_miles_away' ) ? ukfd_miles_away( $mi ) : number_format( $mi, 1 ) . ' mi' ) . '</span>'; // 1.5.48: "2.3 miles away"
	}
	$sp      = trim( (string) $r['species'] ) !== '' ? '<p class="uf-sp"><b>Species:</b> ' . esc_html( ukfd_species_list( $r['species'] ) ) . '</p>' : ( function_exists( 'ukfd_species_not_listed' ) && ukfd_species_not_listed( $r ) ? '<p class="uf-sp"><b>Species:</b> not yet listed</p>' : '' );
	$summary = trim( wp_strip_all_tags( (string) $r['post_content'] ) );
	$summary = '' !== $summary ? '<p class="uf-sum">' . esc_html( wp_trim_words( $summary, 45, '…' ) ) . '</p>' : '';
	$place   = ukfd_place_line( $r );
	$title   = html_entity_decode( $r['post_title'], ENT_QUOTES );
	$url     = get_permalink( $r['post_id'] );
	return sprintf(
		'<li class="uf-row" id="v-%1$d" data-id="%1$d"><span class="uf-num" aria-hidden="true">%2$d</span><div class="uf-rh"><span class="uf-ticon %3$s" aria-hidden="true">%4$s</span><div class="uf-tt"><div class="uf-top"><h2><a class="uf-rlink" href="%5$s"><span class="uf-sr">%2$d. </span>%6$s</a></h2>%7$s</div><p class="uf-rloc">%8$s</p>%13$s</div></div><div class="uf-tags">%9$s</div>%10$s%11$s%12$s<div class="uf-rf">%14$s<span class="uf-vlink" aria-hidden="true">View venue ›</span></div></li>',
		(int) $r['post_id'], $num, $cls, ukfd_icon( $ic ), esc_url( $url ), esc_html( $title ), $dist, esc_html( $place ), $chips,
		$facts ? '<dl class="uf-facts">' . $facts . '</dl>' : '', $sp, $summary,
		function_exists( 'ukfd_sp_lake_note' ) ? ukfd_sp_lake_note( $r['post_id'], $c ) : '', // 1.5.48 "Has a lake called …"
		ukfd_card_tools( $r['post_id'], $title ) // 1.5.51 Save / Compare
	);
}

/** Query string for /ukfd/v1/points so the map endpoint returns the same filtered set as the page. */
function ukfd_points_query( $c ) {
	$f = $c['f'];
	$a = array();
	foreach ( array( 'species', 'ticket', 'water', 'night', 'match', 'stay', 'roof', 'camp', 'glamp', 'le10', 'maxp', 'spec', 'lx', 'book', 'town', 'county', 'nation' ) as $k ) {
		if ( isset( $f[ $k ] ) ) {
			$a[ $k ] = $f[ $k ];
		}
	}
	if ( ! empty( $f['fac'] ) ) {
		$a['fac'] = $f['fac'];
	}
	if ( ! empty( $f['acc'] ) ) {
		$a['acc'] = implode( ',', $f['acc'] );
	}
	if ( ! empty( $f['type'] ) ) {
		$a['type'] = implode( ',', $f['type'] );
	}
	if ( $c['term'] ) {
		$a['term'] = (int) $c['term']->term_id;
	}
	if ( $c['loc'] ) {
		$a['lat']  = round( $c['lat'], 5 );
		$a['lon']  = round( $c['lon'], 5 );
		$a['dist'] = $c['dist'];
	}
	return http_build_query( $a, '', '&', PHP_QUERY_RFC3986 );
}

/** $short: optional value => shorter label used on phones (narrow layout, swapped in by listings.js via data-short).
 *  $xs: optional value => shortest label for very narrow phones (≤380px, data-xs). */
function ukfd_select( $name, $label, $opts, $cur, $any, $short = array(), $xs = array() ) {
	$h = sprintf( '<label class="uf-dd%s"><span class="uf-sr">%s</span><select name="%s" data-autosubmit>', '' !== (string) $cur ? ' on' : '', esc_html( $label ), esc_attr( $name ) );
	if ( null !== $any ) {
		$h .= '<option value="">' . esc_html( $any ) . '</option>';
	}
	foreach ( $opts as $v => $t ) {
		$h .= sprintf( '<option value="%s"%s%s>%s</option>', esc_attr( $v ), selected( (string) $cur, (string) $v, false ), ( isset( $short[ $v ] ) ? ' data-short="' . esc_attr( $short[ $v ] ) . '"' : '' ) . ( isset( $xs[ $v ] ) ? ' data-xs="' . esc_attr( $xs[ $v ] ) . '"' : '' ), esc_html( $t ) );
	}
	return $h . '</select></label>';
}

/** 1.5.72: a select for a settings-driven group (heading, labels, order, hidden options from the Filters page). */
function ukfd_fs_select( $g, $cur ) {
	$all  = array( 'species' => 'ukfd_species_options', 'ticket' => 'ukfd_ticket_options', 'water' => 'ukfd_water_options' )[ $g ]();
	$opts = ukfd_fs_visible( $g, $all, '' !== (string) $cur ? array( $cur ) : array() );
	if ( ! $opts || ( ukfd_fs_section_hidden( $g ) && '' === (string) $cur ) ) {
		return '';
	}
	$h = ukfd_fs_heading( $g );
	return ukfd_select( $g, $h, $opts, $cur, 'Any ' . ukfd_lcfirst_label( $h ) );
}
/** "Ticket type" => "ticket type"; names starting with two capitals ("UK ...") are kept as they are. */
function ukfd_lcfirst_label( $s ) {
	return preg_match( '/^\p{Lu}\p{Lu}/u', $s ) ? $s : mb_strtolower( mb_substr( $s, 0, 1 ) ) . mb_substr( $s, 1 );
}
/** 1.5.72: a yes/no toggle with its label from the Filters page; left out when hidden, unless it is already on. */
function ukfd_fs_toggle( $k, $on ) {
	return ! ukfd_fs_toggle_hidden( $k ) || $on ? ukfd_toggle( $k, ukfd_fs_toggle_label( $k ), $on ) : '';
}

/** Yes/any filter as a checkbox toggle (ticked = yes). */
function ukfd_toggle( $name, $label, $on, $any_hidden = false ) {
	return ( $any_hidden ? '<input type="hidden" name="' . esc_attr( $name ) . '" value="any">' : '' ) .
		'<label class="uf-tog' . ( $on ? ' on' : '' ) . '"><input type="checkbox" name="' . esc_attr( $name ) . '" value="yes"' . checked( $on, true, false ) . ' data-autosubmit><span>' . esc_html( $label ) . '</span></label>';
}

function ukfd_render_listings() {
	if ( ! ukfd_is_listing() ) {
		return '';
	}
	global $wpdb;
	$c   = ukfd_listing_ctx();
	$f   = $c['f'];
	$L   = $c['labels'];
	$q   = $c['q'];
	$off = ( $c['paged'] - 1 ) * $c['per_page'];

	// Page rows (GeoDirectory's own page of results, in its order).
	// (With a block theme GD swaps the main query's posts for its archive page, so slice the full ID list.)
	$page_ids = array_slice( $c['ids'], $off, $c['per_page'] );
	$rows     = array();
	if ( $page_ids ) {
		$res = $wpdb->get_results( 'SELECT d.*, p.post_title, p.post_content, p.post_modified FROM ' . ukfd_table() . " d JOIN {$wpdb->posts} p ON p.ID = d.post_id WHERE d.post_id IN (" . implode( ',', $page_ids ) . ')', ARRAY_A );
		foreach ( $res as $r ) {
			$rows[ (int) $r['post_id'] ] = $r;
		}
	}
	// Numbers follow the position in the full result set.
	$pos   = array_flip( $c['ids'] );
	$cards = '';
	$pnum  = array();
	// 1.6.9 HUBS-AFTER-COMMERCIAL: $cards_a = the leading commercial group on page 1, $cards_b = the rest. The club and
	// area cards go between them (see the list column below); $hub_start = number of the first $cards_b result.
	$cards_a   = '';
	$cards_b   = '';
	$hub_start = 0;
	$in_lead   = true;
	foreach ( $page_ids as $i => $id ) {
		if ( ! isset( $rows[ $id ] ) ) {
			continue;
		}
		$num         = isset( $pos[ $id ] ) ? $pos[ $id ] + 1 : $off + $i + 1;
		$pnum[ $id ] = $num;
		$card        = ukfd_result_card( $rows[ $id ], $num, $c );
		$cards      .= $card;
		if ( $in_lead && ! ( function_exists( 'ukfd_is_commercial_first' ) && ukfd_is_commercial_first( $id ) ) ) {
			$in_lead   = false;
			$hub_start = $num;
		}
		if ( $in_lead ) {
			$cards_a .= $card;
		} else {
			$cards_b .= $card;
		}
	}

	// Breadcrumbs.
	$bc = array();
	foreach ( ukfd_listing_breadcrumbs( $c ) as $b ) {
		$bc[] = $b[1] ? '<a href="' . esc_url( $b[1] ) . '">' . esc_html( $b[0] ) . '</a>' : '<span aria-current="page">' . esc_html( $b[0] ) . '</span>';
	}

	// Search box (keeps the typed keyword or place).
	$sval = '' !== $c['kw'] ? $c['kw'] : $c['near'];
	if ( '' === (string) $sval && ! empty( $GLOBALS['ukfd_near_ambig']['q'] ) ) {
		$sval = $GLOBALS['ukfd_near_ambig']['q']; // 1.5.70: keep "Bangor" in the box while the visitor picks one
	}
	if ( ! empty( $GLOBALS['ukfd_intent']['orig'] ) ) {
		$sval = $GLOBALS['ukfd_intent']['orig']; // 1.5.50: the words as typed ("carp newton-le-willows")
	}

	// Filter form.
	$hidden = '';
	if ( $c['search'] ) {
		foreach ( array( 'geodir_search' => '1', 'stype' => 'gd_place', 's' => $c['kw'], 'snear' => $c['near'], 'sgeo_lat' => $c['loc'] ? $c['lat'] : '', 'sgeo_lon' => $c['loc'] ? $c['lon'] : '' ) as $k => $v ) {
			$hidden .= sprintf( '<input type="hidden" name="%s" value="%s">', esc_attr( $k ), esc_attr( $v ) );
		}
	}
	foreach ( array( 'town', 'county', 'nation', 'lx' ) as $k ) { // 1.6.11: lx kept when the panel is submitted
		if ( isset( $f[ $k ] ) ) {
			$hidden .= sprintf( '<input type="hidden" name="%s" value="%s">', $k, esc_attr( $f[ $k ] ) );
		}
	}
	// On the night-fishing tag page night fishing is applied by the page itself: show it as the active filter.
	$night_term = $c['term'] && 'night-fishing' === $c['term']->slug;
	$nf    = count( array_intersect( array_keys( $f ), array( 'species', 'ticket', 'water', 'night', 'match', 'stay', 'roof', 'camp', 'glamp', 'le10', 'maxp', 'spec', 'lx', 'book' ) ) ) + count( $f['fac'] ?? array() ) + count( $f['acc'] ?? array() ) + count( $f['type'] ?? array() ) + ( $night_term && ! isset( $f['night'] ) ? 1 : 0 );
	$types = '';
	// 1.5.72: labels, order and hidden options come from the Filters settings page (inc/filter-settings.php).
	foreach ( ukfd_fs_visible( 'type', ukfd_type_options(), $f['type'] ?? array() ) as $k => $t ) {
		$types .= sprintf( '<label class="uf-cb"><input type="checkbox" name="type[]" value="%s"%s> %s</label>', esc_attr( $k ), checked( in_array( $k, $f['type'] ?? array(), true ), true, false ), esc_html( $t ) );
	}
	$ntype = count( $f['type'] ?? array() );
	$facs  = '';
	foreach ( ukfd_fs_visible( 'fac', ukfd_fac_options(), $f['fac'] ?? array() ) as $k => $t ) {
		$facs .= sprintf( '<label class="uf-cb"><input type="checkbox" name="fac[]" value="%s"%s> %s</label>', esc_attr( $k ), checked( in_array( $k, $f['fac'] ?? array(), true ), true, false ), esc_html( $t ) );
	}
	$facs  = ukfd_fs_section_hidden( 'fac' ) && empty( $f['fac'] ) ? '' : $facs;
	$accs  = '';
	foreach ( ukfd_fs_visible( 'acc', ukfd_acc_map(), $f['acc'] ?? array() ) as $k => $x ) {
		$accs .= sprintf( '<label class="uf-cb"><input type="checkbox" name="acc[]" value="%s"%s> %s</label>', esc_attr( $k ), checked( in_array( $k, $f['acc'] ?? array(), true ), true, false ), esc_html( $x[0] ) );
	}
	if ( '' !== $accs && ( ! ukfd_fs_section_hidden( 'acc' ) || ! empty( $f['acc'] ) ) ) {
		$facs .= '<p class="uf-note">' . esc_html( ukfd_fs_heading( 'acc' ) ) . '</p>' . $accs; // 1.5.50: accommodation types confirmed by the venue
	}
	$nfac  = count( $f['fac'] ?? array() ) + count( $f['acc'] ?? array() );
	$sorts = ukfd_sort_options( $c['loc'], '' !== $c['kw'] );
	$scur  = sanitize_key( $_GET['sort_by'] ?? '' );
	if ( '' === $scur || ! isset( $sorts[ $scur ] ) ) {
		$scur = $c['loc'] ? 'distance_asc' : ( '' !== $c['kw'] ? 'search_best' : 'az' ); // 1.6.9: same defaults as parse_request (inc/filters.php)
	}
	$radius = '';
	if ( $c['loc'] ) {
		$ro = array();
		foreach ( array( 5, 10, 25, 50 ) as $m ) {
			$ro[ $m ] = 'Within ' . $m . ' miles';
		}
		$dcur = (string) ukfd_num( $c['dist'] );
		if ( ! isset( $ro[ $dcur ] ) ) {
			$ro[ $dcur ] = 'Within ' . $dcur . ' miles';
		}
		$radius = ukfd_select( 'dist', 'Distance', $ro, $dcur, null );
	}
	$clear_url = ukfd_listing_url( array( 'species' => null, 'ticket' => null, 'water' => null, 'night' => null, 'match' => null, 'stay' => null, 'roof' => null, 'camp' => null, 'glamp' => null, 'fac' => null, 'acc' => null, 'type' => null, 'le10' => null, 'maxp' => null, 'spec' => null, 'lx' => null, 'book' => null ) );
	if ( $night_term ) { // clearing removes night fishing too, so leave the tag page for /places/ (keyword/location kept)
		$clear_url = ukfd_places_url() . ( false !== strpos( $clear_url, '?' ) ? substr( $clear_url, strpos( $clear_url, '?' ) ) : '' );
	}
	$clear = $nf ? '<a class="uf-clear" href="' . esc_url( $clear_url ) . '">Clear filters</a>' : '';
	$form  = '<form class="uf-filters" method="get" action="' . esc_url( ukfd_listing_base_url() ) . '" data-uf-filters>' . $hidden
		. '<button type="button" class="uf-fbtn" aria-expanded="false" aria-controls="uf-fpanel">' . ukfd_icon( 'filter' ) . 'Filters' . ( $nf ? ' <b>' . $nf . '</b>' : '' ) . '</button>'
		. '<div class="uf-fpanel" id="uf-fpanel" role="group" aria-labelledby="uf-fhead"><div class="uf-fhead"><p id="uf-fhead">Filters</p><button type="button" class="uf-fclose">Close<span class="uf-sr"> filters</span></button></div>'
		. ( '' !== $types && ( ! ukfd_fs_section_hidden( 'type' ) || $ntype ) ? '<details class="uf-dd uf-facd' . ( $ntype ? ' on' : '' ) . '"><summary>' . esc_html( ukfd_fs_heading( 'type' ) ) . ( $ntype ? ' (' . $ntype . ')' : '' ) . '</summary><div class="uf-facl"><p class="uf-note">Tick one or more. Matches the venue category pages.</p>' . $types . '<button type="submit" class="uf-apply-s">Apply</button></div></details>' : '' )
		. ukfd_fs_select( 'species', $f['species'] ?? '' )
		. ukfd_fs_select( 'ticket', $f['ticket'] ?? '' )
		. ukfd_fs_select( 'water', $f['water'] ?? '' )
		. '<div class="uf-togs">'
		// On the night-fishing tag page an unticked box sends night=any (hidden field first; a ticked box overrides it); filters.php redirects that to /places/.
		. ( ! ukfd_fs_toggle_hidden( 'night' ) || $night_term || isset( $f['night'] ) ? ukfd_toggle( 'night', ukfd_fs_toggle_label( 'night' ), $night_term || isset( $f['night'] ), $night_term ) : '' )
		. ukfd_fs_toggle( 'match', isset( $f['match'] ) )
		. ( isset( $f['stay'] ) ? ukfd_fs_toggle( 'stay', true ) : '' ) // 1.6.16 STAY-SPLIT: the two groups below replace "any"; old ?stay=yes links can still be switched off
		. ukfd_toggle( 'roof', ukfd_stay_group_label( 'roof' ), isset( $f['roof'] ) ) // 1.5.79, 1.6.16
		. ukfd_toggle( 'camp', ukfd_stay_group_label( 'camp' ), isset( $f['camp'] ) ) // 1.6.16
		. ukfd_toggle( 'glamp', ukfd_stay_group_label( 'glamp' ), isset( $f['glamp'] ) ) // 1.6.17
		. ukfd_fs_toggle( 'le10', isset( $f['le10'] ) ) // 1.5.48
		. ukfd_fs_toggle( 'spec', isset( $f['spec'] ) ) // 1.5.50
		. ukfd_fs_toggle( 'book', isset( $f['book'] ) )
		. '</div>'
		. ( '' !== $facs ? '<details class="uf-dd uf-facd' . ( $nfac ? ' on' : '' ) . '"><summary>' . esc_html( ukfd_fs_heading( 'fac' ) ) . ( $nfac ? ' (' . $nfac . ')' : '' ) . '</summary><div class="uf-facl"><p class="uf-note">Only venues where the facility is recorded.</p>' . $facs . '<button type="submit" class="uf-apply-s">Apply</button></div></details>' : '' )
		. $radius
		. '<div class="uf-factions"><button type="submit" class="uf-apply" data-kw="' . ( '' !== $c['kw'] ? '1' : '' ) . '">' . esc_html( '' !== $c['kw'] ? 'Show venues' : 'Show ' . ukfd_venues( $c['total'] ) ) . '</button>' . $clear . '</div></div>'
		. '<div class="uf-sortw">' . ukfd_select( 'sort_by', 'Sort by', $sorts, $scur, null, array( 'price_asc' => 'Cheapest' ), array( 'az' => 'A–Z', 'post_modified_desc' => 'Recent', 'search_best' => 'Best', 'price_asc' => 'Cheapest' ) ) . '</div>'
		. '</form>';

	// Count line.
	$from = $c['total'] ? $off + 1 : 0;
	$to   = min( $c['total'], $off + $c['per_page'] );
	$cnt  = '<b>' . ukfd_venues( $c['total'] ) . '</b>' . ( $c['loc'] ? ' within ' . ukfd_num( $c['dist'] ) . ' miles' : '' ) . ' · ' . esc_html( 'commercial fisheries first, then ' . ( array( 'distance_asc' => 'nearest', 'az' => 'A–Z', 'search_best' => 'best match' )[ $scur ] ?? strtolower( $sorts[ $scur ] ) ) ); // 1.6.8 COMMERCIAL-PRIORITY: every sort

	// Pagination (real links).
	$pag = '';
	if ( $c['pages'] > 1 ) {
		$links = paginate_links( array(
			'base'      => str_replace( 999999999, '%#%', ukfd_listing_url( array(), 999999999 ) ), // paginate_links() escapes it
			'format'    => '',
			'current'   => $c['paged'],
			'total'     => $c['pages'],
			'mid_size'  => 1,
			'end_size'  => 1,
			'prev_text' => '‹ Previous',
			'next_text' => 'Next ›',
			'type'      => 'array',
		) );
		$pag = '<nav class="uf-pag" aria-label="Pages"><p>Showing ' . $from . '–' . $to . ' of ' . number_format_i18n( $c['total'] ) . '</p><ul><li>' . implode( '</li><li>', $links ) . '</li></ul></nav>';
		// JS may enhance this later (load next page in place + history.pushState), keeping these links as the fallback.
	} elseif ( $c['total'] ) {
		$pag = '<nav class="uf-pag" aria-label="Pages"><p>Showing ' . $from . '–' . $to . ' of ' . number_format_i18n( $c['total'] ) . '</p></nav>';
	}

	$mapdata = array(
		'ids'    => $c['ids'],
		'page'   => (object) $pnum,
		'center' => $c['loc'] ? array( $c['lat'], $c['lon'] ) : null,
		'radius' => $c['loc'] ? $c['dist'] : null,
		'q'      => ukfd_points_query( $c ),
	);

	// Filters kept when "Near me" switches to a distance search.
	$keepa = array_filter( array( 'species' => $f['species'] ?? '', 'ticket' => $f['ticket'] ?? '', 'water' => $f['water'] ?? '', 'night' => $f['night'] ?? '', 'match' => $f['match'] ?? '', 'stay' => $f['stay'] ?? '', 'roof' => $f['roof'] ?? '', 'camp' => $f['camp'] ?? '', 'glamp' => $f['glamp'] ?? '', 'le10' => $f['le10'] ?? '', 'maxp' => $f['maxp'] ?? '', 'spec' => $f['spec'] ?? '', 'lx' => $f['lx'] ?? '', 'book' => $f['book'] ?? '', 'type' => implode( ',', $f['type'] ?? array() ), 'acc' => implode( ',', $f['acc'] ?? array() ), 'fac' => $f['fac'] ?? '' ) );
	$keep  = $keepa ? http_build_query( $keepa ) : '';

	// Slim night-fishing banner: the night-fishing tag page, or night fishing as the only content filter
	// (location and venue-type wording are kept; species, ticket, facilities, town, county or a keyword turn it off).
	$is_night_term = $c['term'] && 'night-fishing' === $c['term']->slug;
	$nban = ( $is_night_term || isset( $f['night'] ) ) && '' === $c['kw']
		&& ! array_intersect( array_keys( $f ), array( 'species', 'ticket', 'fac', 'acc', 'roof', 'camp', 'glamp', 'stay', 'town', 'county', 'nation', 'le10', 'maxp', 'spec', 'lx', 'book' ) )
		&& ( ! $c['term'] || $is_night_term || 'gd_placecategory' === $c['term']->taxonomy );
	$im   = get_stylesheet_directory_uri() . '/assets/img/';

	ob_start();
	?>
<div class="uf uf-list-page<?php echo $nban ? ' has-nban' : ''; ?>">
	<?php if ( $nban ) : ?>
	<section class="uf-nban" aria-labelledby="uf-lh1">
		<img class="uf-nban-bg" src="<?php echo esc_url( $im . 'night-lake-1280.webp' ); ?>" srcset="<?php echo esc_url( $im . 'night-lake-640.webp' ); ?> 640w, <?php echo esc_url( $im . 'night-lake-1280.webp' ); ?> 1280w" sizes="100vw" width="1280" height="720" alt="" fetchpriority="high" decoding="async">
		<div class="uf-wrap">
			<nav class="uf-crumb" aria-label="Breadcrumb"><?php echo implode( ' <span aria-hidden="true">›</span> ', $bc ); // phpcs:ignore ?></nav>
			<h1 id="uf-lh1"><?php echo esc_html( $L['h1'] ); ?></h1>
			<?php if ( ! empty( $L['h1_sub'] ) ) : ?><p class="uf-h1sub uf-nban-sub"><?php echo esc_html( $L['h1_sub'] ); ?></p><?php endif; ?>
			<?php if ( ! $c['loc'] && empty( $L['h1_sub'] ) ) : ?><p class="uf-nban-n"><?php echo ukfd_icon( 'night' ); ?><span><b><?php echo esc_html( ukfd_venues( $c['total'] ) ); ?></b> listed</span></p><?php endif; ?>
		</div>
	</section>
	<?php endif; ?>
	<div class="uf-wrap">
		<?php if ( ! $nban ) : ?>
		<nav class="uf-crumb" aria-label="Breadcrumb"><?php echo implode( ' <span aria-hidden="true">›</span> ', $bc ); // phpcs:ignore ?></nav>
		<div class="uf-ttl"><span class="uf-ttl-ic" aria-hidden="true"><?php echo ukfd_icon( isset( $f['species'] ) && 'carp' === $f['species'] ? 'carp' : ( ( $c['term'] && 'trout-fishery' === $c['term']->slug ) ? 'trout' : ( ( isset( $f['night'] ) || ( $c['term'] && 'night-fishing' === $c['term']->slug ) ) ? 'night' : 'pin' ) ) ); ?></span><h1><?php echo esc_html( $L['h1'] ); ?></h1></div>
		<?php endif; ?>
		<?php if ( ! empty( $L['h1_sub'] ) ) : ?><p class="uf-h1sub"><?php echo esc_html( $L['h1_sub'] ); ?></p><?php endif; ?>
		<p class="uf-intro"><?php echo ukfd_listing_intro( $c ); // escaped inside ?></p>
		<?php echo function_exists( 'ukfd_b39_cat_top' ) ? ukfd_b39_cat_top( $c ) : ''; // phpcs:ignore -- 1.6.39 BOUNCE mockup ?>
		<div class="uf-lbar">
			<form class="uf-search uf-search-sm" role="search" action="<?php echo esc_url( ukfd_search_url() ); ?>" method="get" data-uf-search>
				<input type="hidden" name="geodir_search" value="1"><input type="hidden" name="stype" value="gd_place"><input type="hidden" name="snear" value=""><input type="hidden" name="sgeo_lat" value=""><input type="hidden" name="sgeo_lon" value="">
				<label class="uf-sr" for="uf-s">Search venues, towns or postcodes</label><?php echo ukfd_icon( 'search' ); ?>
				<input id="uf-s" type="search" name="s" value="<?php echo esc_attr( $sval ); ?>"<?php echo ( is_post_type_archive( 'gd_place' ) && ! is_tax() && ( empty( $_GET ) || array( 'night' => 'yes' ) === $_GET ) ) ? ' data-uf-af' : ''; // bare /places/ or /places/?night=yes only: desktop autofocus (listings.js) ?> placeholder="Search venues, towns or postcodes" autocomplete="off">
				<button type="submit">Search</button>
			</form>
			<button type="button" class="uf-nearbtn" data-uf-near data-uf-keep="<?php echo esc_attr( $keep ); ?>"><?php echo ukfd_icon( 'pin' ); ?>Near me</button>
		</div>
		<?php if ( ! empty( $GLOBALS['ukfd_near_ambig'] ) && function_exists( 'ukfd_near_ambig_msg' ) ) : ?>
		<p class="uf-msg" role="status" aria-live="polite"><?php echo esc_html( ukfd_near_ambig_msg() ); ?></p>
		<?php elseif ( ! empty( $GLOBALS['ukfd_geo_fail'] ) ) : ?>
		<p class="uf-msg" role="status" aria-live="polite">We couldn’t find “<?php echo esc_html( $GLOBALS['ukfd_geo_fail'] ); ?>”, showing all venues. Check the postcode or try a nearby town.</p>
		<?php else : ?>
		<p class="uf-msg" role="status" aria-live="polite" hidden></p>
		<?php endif; ?>
		<?php echo function_exists( 'ukfd_quick_chips' ) ? ukfd_quick_chips( $c ) : ''; // 1.5.48 quick filter chips (escaped inside) ?>
		<?php echo function_exists( 'ukfd_sp_stay_guide_note' ) ? ukfd_sp_stay_guide_note( $c ) : ''; // 1.5.74: carp accommodation guide link for stay / holiday / lodge / hot tub searches (escaped inside) ?>
		<?php
		// 1.5.50: typed "… near me" → Near me prompt (asks for the location once); filters typed without a place → "add a town".
		$inote = function_exists( 'ukfd_sp_intent_note' ) ? ukfd_sp_intent_note( $c, $keep ) : '';
		$inm   = ! empty( $GLOBALS['ukfd_intent']['nm'] );
		if ( '' !== $inote && ( $inm || ! isset( $f['species'] ) ) ) {
			echo $inote; // escaped inside
		}
		?>
		<?php if ( isset( $f['species'] ) && ! $c['loc'] && ! $inm ) : ?>
		<div class="uf-nearp"><p><b><?php echo esc_html( ukfd_ucfirst( strtolower( ukfd_species_options()[ $f['species'] ] ) ) ); ?> fishing near you?</b> Share your location to sort these venues by distance, or type a postcode in the search box.</p><button type="button" class="uf-btn green" data-uf-near data-uf-keep="<?php echo esc_attr( $keep ); ?>"><?php echo ukfd_icon( 'pin' ); ?>Use my location</button></div>
		<?php endif; ?>
		<?php echo $form; // phpcs:ignore ?>
		<?php echo ukfd_active_chips( $c ); // escaped inside ?>
		<?php echo function_exists( 'ukfd_ps_dnu_html' ) ? ukfd_ps_dnu_html( $GLOBALS['ukfd_intent'] ?? array() ) : ''; // phpcs:ignore -- 1.6.70 PLAIN-SEARCH: "Didn't understand: ...", escaped inside ?>
		<p class="uf-count" id="uf-count"><?php echo $cnt; // phpcs:ignore ?></p>
		<button type="button" class="uf-maptog" aria-pressed="false"><span class="im"><?php echo ukfd_icon( 'map' ); ?>Map</span><span class="il"><?php echo ukfd_icon( 'list' ); ?>List</span></button>
		<div class="uf-lay">
			<div class="uf-listcol">
				<?php
				// 1.6.9 HUBS-AFTER-COMMERCIAL (Damon, 17 Oct 2026): the club card ("Warrington Anglers Association, 13 waters") and
				// the town / county area card come after the commercial fisheries on page 1: just before the first other result,
				// at the top when page 1 starts with another result, at the end of page 1 when every result on it is commercial.
				$hubs = ( $c['search'] && '' !== $c['kw'] && 1 === $c['paged'] ) ? ukfd_club_search_html( $c['kw'] ) : ''; // 1.5.47 CLUB-SEARCH (escaped inside)
				// 1.5.48 town / county page card (escaped inside). 1.5.55: also for a place typed on its own ("Fife", "Wales"),
				// and "Bangor" cards keep the typed filters ("carp bangor" => carp within 25 miles of either Bangor).
				if ( $c['search'] && 1 === $c['paged'] && function_exists( 'ukfd_sp_area_cards' ) ) {
					$ix = $GLOBALS['ukfd_intent'] ?? array();
					$ca = array();
					foreach ( (array) ( $ix['f'] ?? array() ) as $fk => $fv ) {
						$ca[ $fk ] = ( is_array( $fv ) && 'fac' !== $fk ) ? implode( ',', $fv ) : $fv;
					}
					$hubs .= '' !== $c['kw'] ? ukfd_sp_area_cards( $c['kw'], $ca ) : ( ! empty( $ix['card'] ) ? ukfd_sp_area_cards( $ix['card'] ) : '' );
				}
				echo ( 1 === $c['paged'] && function_exists( 'ukfd_near_cards' ) ) ? ukfd_near_cards() : ''; // 1.5.70 "did you mean" for a typed place with more than one match (escaped inside)
				echo function_exists( 'ukfd_sp_fix_note' ) ? ukfd_sp_fix_note( $c ) : ''; // 1.5.48 close spellings (escaped inside)
				echo ukfd_hubs_layout( $cards, $cards_a, $cards_b, $hub_start, $hubs, 1 === $c['paged'] ); // phpcs:ignore -- escaped inside the cards
				if ( ! $cards ) {
					echo ukfd_no_results( $c['kw'], $c ); // escaped inside (inc/search.php)
				}
				?>
				<?php echo $pag; // phpcs:ignore ?>
			</div>
			<aside class="uf-mapcol" aria-label="Map of results">
				<button type="button" class="uf-keyb" aria-expanded="false" aria-controls="uf-key">Key</button>
				<div class="uf-key" id="uf-key" hidden><span><i class="k1"></i>Results on this page (numbered)</span><span><i class="k2"></i>Other results (all pages)</span><span><i class="k1 kk"></i>Numbered results close together – select to spread out</span><span><i class="k3"></i>Group of other results – select to zoom in</span></div>
				<div class="uf-lmap" data-uf-lmap>
					<p class="uf-map-ph">Map of <?php echo esc_html( ukfd_venues( $c['total'] ) ); ?> loads here.</p>
				</div>
			</aside>
		</div>
	</div>
	<script type="application/json" id="uf-mapdata"><?php echo wp_json_encode( $mapdata ); ?></script>
</div>
	<?php
	return ob_get_clean();
}

/**
 * 1.6.9 HUBS-AFTER-COMMERCIAL: list column markup. $hubs (club / area cards, page 1 only) sit between the leading
 * commercial group ($a) and the rest ($b, first number $start). No results: hubs only (the no-results help follows).
 */
function ukfd_hubs_layout( $cards, $a, $b, $start, $hubs, $page1 ) {
	$ol = function ( $html, $first = 0 ) {
		return '' === $html ? '' : '<ol class="uf-list" aria-labelledby="uf-count"' . ( $first > 1 ? ' start="' . (int) $first . '"' : '' ) . '>' . $html . '</ol>';
	};
	if ( '' === $hubs || ! $page1 || '' === $cards || '' === $a ) {
		return $hubs . $ol( $cards ); // no hubs / not page 1 / no results / page starts with another result: hubs on top
	}
	return $ol( $a ) . $hubs . $ol( $b, $start ); // after the commercial group ($b empty = all commercial: hubs at the end)
}
