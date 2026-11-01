<?php
/**
 * Typo-tolerant venue search (approved 29 Sep 2026, step FS).
 *
 * - Compact JSON index of published venues: /wp-json/ukfd/v1/search-index?v=<sig>
 *   { v, b (venue URL base), c [counties], t [type labels], r [[id, name, town, county#, outward postcode, type#, slug], ...],
 *     k (1.5.47 club hubs: { tw, ta, gw, l [[slug, name, waters, hub path, core, alt, type words, type initials, abbreviations, counties]] }),
 *     l (1.5.48 lakes: [[row index, lake name, distinctive words]]), lg (ignored lake words), a (1.5.48 areas: [[name, county, path, venues, 0 county / 1 town]]) }
 *   Built live from the database and cached (transient). The version <sig> is a checksum of the indexed columns of every
 *   published venue, re-checked at most once a minute and immediately when a venue is saved/deleted, so venues added by any
 *   route (admin, import, WP-CLI or SQL) appear without a manual rebuild. Browsers cache the index per version (HTTP cache only since 1.5.31).
 * - assets/js/fuzzy.js (matcher, no library) + assets/js/search.js (as-you-type suggestions, ARIA combobox) in both search boxes.
 * - ukfd_fuzzy_suggest(): the same matcher in PHP, used for "Did you mean …?" on a search with no results.
 * Postcode, town and near-me search are untouched: the suggestions only act when the user picks one.
 * 1.5.48 (inc/search-plus.php): lake names, typo matches, areas and local postcode lookup.
 */
defined( 'ABSPATH' ) || exit;

/** Checksum of what the index contains (published venues' ID, title, slug, town, county, postcode, type). */
function ukfd_sidx_sig() {
	$sig = get_transient( 'ukfd_sidx_sig' );
	if ( is_string( $sig ) && '' !== $sig ) {
		return $sig;
	}
	global $wpdb;
	$J   = ukfd_join();
	$row = $wpdb->get_row( "SELECT COUNT(*) AS n, BIT_XOR(CRC32(CONCAT_WS('|', p.ID, p.post_title, p.post_name, d.city, d.county, d.zip, d.venue_type, d.lake_names, d.region, d.river_name, d.water_type))) AS x FROM $J", ARRAY_A );
	// 1.5.47: the club index (club hubs, inc/club-search.php) rides in the same file, so its checksum is part of the version.
	$ch  = function_exists( 'ukfd_club_search_index' ) ? ukfd_club_search_index()['h'] : '';
	$gz  = UKFD_DIR . '/inc/data/uk-places-nations.php'; // 1.5.55: the places gazetteer rides in the index too
	$sig = substr( md5( ( $row['n'] ?? 0 ) . ':' . ( $row['x'] ?? 0 ) . ':10:' . ( ukfd_sidx_trout_hidden() ? 't' : '' ) . ':' . $ch . ':' . ( is_file( $gz ) ? filemtime( $gz ) : 0 ) . ':' . get_option( 'ukfd_vl_gen', 0 ) . ':' . get_option( 'ukfd_nb_gen', 0 ) . ':' . get_option( 'ukfd_nb_cgen', 0 ) ), 0, 10 ); // 1.5.48: ':4:' = index with lakes, areas and search synonyms; 1.5.55 ':6:' = 1.5.59 NI short county aliases (Down, Antrim); 1.6.26 ':7:' = town nearby counts (+ cache generations: filter / river settings)
	set_transient( 'ukfd_sidx_sig', $sig, MINUTE_IN_SECONDS );
	return $sig;
}

/**
 * 1.6.28 TROUT-SIDX: while "Trout fishery" is hidden in Settings > Filters (default), trout fisheries (venue_type
 * trout_fishery, the same rule as the site search, Near sections and venue-page nearby list) are left out of the
 * as-you-type search index (venue and lake rows), so "Rutland" no longer suggests Rutland Water Trout Fishery.
 * Typing trout / fly / game still offers the "Trout fisheries" row, and the full search still finds them by name.
 */
function ukfd_sidx_trout_hidden() {
	return function_exists( 'ukfd_trout_hidden_front' ) && ukfd_trout_hidden_front(); // 1.6.29: trout-only only (carp + trout venues stay)
}

function ukfd_sidx_flush() {
	delete_transient( 'ukfd_sidx_sig' );
}
foreach ( array( 'save_post_gd_place', 'deleted_post', 'trashed_post', 'untrashed_post', 'transition_post_status', 'geodir_post_saved' ) as $ukfd_h ) {
	add_action( $ukfd_h, 'ukfd_sidx_flush' );
}
unset( $ukfd_h );

/** Outward code ("OX5 2RG" -> "OX5"); '' when the postcode is not a UK format. */
function ukfd_outward( $zip ) {
	$z = strtoupper( preg_replace( '/\s+/', '', (string) $zip ) );
	return preg_match( '/^([A-Z]{1,2}\d[A-Z\d]?)(\d[A-Z]{2})$/', $z, $m ) ? $m[1] : ( preg_match( '/^[A-Z]{1,2}\d[A-Z\d]?$/', $z ) ? $z : '' );
}

/**
 * 1.5.48: file copy of a cached table, as a PHP file under wp-content/cache/ukfd/ named by its version, so PHP's opcode
 * cache keeps it in memory and a search page reads it almost free (unserializing the transient took 3+ ms per table).
 * Falls back to the transient when the folder is not writable. Old versions are deleted when a new one is written.
 */
function ukfd_fc_file( $name, $ver ) {
	return WP_CONTENT_DIR . '/cache/ukfd/' . $name . '-' . preg_replace( '/[^a-z0-9]/', '', strtolower( (string) $ver ) ) . '.php';
}
function ukfd_fc_get( $name, $ver ) {
	$f = ukfd_fc_file( $name, $ver );
	if ( is_file( $f ) ) {
		$d = include $f;
		if ( is_array( $d ) ) {
			return $d;
		}
	}
	return null;
}
function ukfd_fc_put( $name, $ver, $data ) {
	$dir = WP_CONTENT_DIR . '/cache/ukfd';
	if ( ! wp_mkdir_p( $dir ) || ! is_writable( $dir ) ) {
		return;
	}
	if ( ! is_file( $dir . '/index.php' ) ) {
		@file_put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore
	}
	$f   = ukfd_fc_file( $name, $ver );
	$tmp = $f . '.' . wp_generate_password( 6, false, false ) . '.tmp';
	if ( false === @file_put_contents( $tmp, "<?php\ndefined( 'ABSPATH' ) || exit;\nreturn " . var_export( $data, true ) . ";\n" ) ) { // phpcs:ignore
		return;
	}
	@rename( $tmp, $f ); // phpcs:ignore
	foreach ( (array) glob( $dir . '/' . $name . '-*.php' ) as $old ) {
		if ( $old !== $f ) {
			@unlink( $old ); // phpcs:ignore
		}
	}
}

function ukfd_search_index() {
	static $mem = null; // 1.5.48: once per request, from the opcode-cached file copy when there is one
	$sig = ukfd_sidx_sig();
	if ( null !== $mem && $mem['v'] === $sig ) {
		return $mem;
	}
	$fc = ukfd_fc_get( 'sidx', $sig );
	if ( $fc && ( $fc['v'] ?? '' ) === $sig ) {
		return $mem = $fc;
	}
	$cached = get_transient( 'ukfd_search_index' );
	if ( is_array( $cached ) && ( $cached['v'] ?? '' ) === $sig ) {
		ukfd_fc_put( 'sidx', $sig, $cached );
		return $mem = $cached;
	}
	global $wpdb;
	$J     = ukfd_join();
	$rows  = $wpdb->get_results( "SELECT p.ID, p.post_title, p.post_name, d.city, d.county, d.zip, d.venue_type, d.lake_names, d.river_name, d.water_type FROM $J ORDER BY p.post_title ASC, p.ID ASC", ARRAY_A );
	if ( ukfd_sidx_trout_hidden() ) { // 1.6.28 TROUT-SIDX
		$rows = array_values( array_filter( $rows, function ( $x ) { return ! in_array( (int) $x['ID'], ukfd_trout_only_ids(), true ); } ) );
	}
	$types = array( 'commercial_fishery' => 'Commercial fishery', 'club_water' => 'Club water', 'council_water' => 'Council water', 'canal_crt' => 'Canal & River Trust', 'river_stretch' => 'River', 'trout_fishery' => 'Trout fishery', 'public_water' => 'Public angling water' );
	$c     = array();
	$t     = array();
	$r     = array();
	$rv    = array(); // 1.6.40 RIVERS: river names (row[7] = index into idx.rv), so "Trent" finds the Trent stretches
	foreach ( $rows as $row ) {
		$county = trim( (string) $row['county'] );
		$type   = $types[ $row['venue_type'] ] ?? '';
		if ( '' !== $county && ! isset( $c[ $county ] ) ) {
			$c[ $county ] = count( $c );
		}
		if ( '' !== $type && ! isset( $t[ $type ] ) ) {
			$t[ $type ] = count( $t );
		}
		$r[] = array(
			(int) $row['ID'],
			html_entity_decode( $row['post_title'], ENT_QUOTES, 'UTF-8' ),
			trim( (string) $row['city'] ),
			'' !== $county ? $c[ $county ] : -1,
			ukfd_outward( $row['zip'] ),
			'' !== $type ? $t[ $type ] : -1,
			rawurldecode( (string) $row['post_name'] ),
		);
		$rn = trim( html_entity_decode( preg_replace( '/\s*\([^)]*\)/', '', (string) ( $row['river_name'] ?? '' ) ), ENT_QUOTES, 'UTF-8' ) );
		if ( '' !== $rn && ( 'river' === ( $row['water_type'] ?? '' ) || 'river_stretch' === $row['venue_type'] ) ) {
			if ( ! isset( $rv[ $rn ] ) ) {
				$rv[ $rn ] = count( $rv );
			}
			$r[ count( $r ) - 1 ][] = $rv[ $rn ];
		}
	}
	$base = trailingslashit( wp_make_link_relative( get_post_type_archive_link( 'gd_place' ) ?: home_url( '/places/' ) ) );
	$idx  = array( 'v' => $sig, 'b' => $base, 'c' => array_keys( $c ), 't' => array_keys( $t ), 'r' => $r, 'rv' => array_keys( $rv ) );
	if ( function_exists( 'ukfd_sp_lake_rows' ) ) { // 1.5.48 SEARCH-UPGRADE: lakes (l, lg) and town/county pages (a), inc/search-plus.php
		$idx['l']  = ukfd_sp_lake_rows( $rows );
		$idx['lg'] = ukfd_sp_lake_generic();
		$idx['a']  = ukfd_sp_area_rows();
		if ( function_exists( 'ukfd_nb_town_counts' ) && ukfd_nb_on() ) { // 1.6.26: "48 within 10 miles" on town suggestions
			$nb = ukfd_nb_town_counts();
			$idx['an'] = array();
			foreach ( $idx['a'] as $i => $e ) {
				if ( 1 === (int) $e[4] && ! isset( $e[8] ) ) {
					$idx['an'][ $i ] = (int) ( $nb[ strtolower( $e[5] . '|' . $e[1] . '|' . $e[0] ) ] ?? 0 );
				}
			}
		}
	}
	if ( function_exists( 'ukfd_club_search_index' ) ) { // 1.5.47: club hubs for the suggestions ("Club" rows)
		$k = ukfd_club_search_index();
		unset( $k['h'] );
		$idx['k'] = $k;
	}
	$mem = $idx; // CITY-LABELS: the city counts below use ukfd_ws_venues(), which reads this index, so it must be in memory first
	if ( function_exists( 'ukfd_city_sugg_rows' ) ) { // CITY-LABELS mockup: "Manchester · City · N venues nearby" rows
		$idx['cy'] = ukfd_city_sugg_rows();
	}
	set_transient( 'ukfd_search_index', $idx, DAY_IN_SECONDS );
	ukfd_fc_put( 'sidx', $sig, $idx );
	return $mem = $idx;
}

/** Venue URL from an index row (permalinks are /places/<slug>/; falls back to get_permalink for anything else). */
function ukfd_sidx_url( $idx, $row ) {
	return '' !== $row[6] ? home_url( $idx['b'] . rawurlencode( $row[6] ) . '/' ) : get_permalink( $row[0] );
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'ukfd/v1', '/search-index', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function ( $req ) {
			$idx = ukfd_search_index();
			$res = new WP_REST_Response( function_exists( 'ukfd_sp_js_index' ) ? ukfd_sp_js_index( $idx ) : $idx ); // 1.5.48: compact lakes / areas for the browser
			// Versioned URL: cache for a long time when ?v= is the current version, otherwise briefly.
			$res->header( 'Cache-Control', $req->get_param( 'v' ) === $idx['v'] ? 'public, max-age=2592000, immutable' : 'public, max-age=60' );
			$res->header( 'Vary', 'Accept-Encoding' );
			return $res;
		},
	) );
} );

/**
 * gzip the index response (Apache here only deflates text types); skipped if the client does not accept gzip.
 * 1.5.45 (REVIEW-1544 SHOULD-8): the map points feed too (about 5x smaller), unless the server already compresses it.
 */
add_filter( 'rest_pre_serve_request', function ( $served, $result, $request ) {
	if ( $served || ! in_array( $request->get_route(), array( '/ukfd/v1/search-index', '/ukfd/v1/points' ), true ) || headers_sent() || ! function_exists( 'gzencode' ) ) {
		return $served;
	}
	if ( ! ( $result instanceof WP_REST_Response ) || 200 !== $result->get_status() ) {
		return $served;
	}
	header( 'Vary: Accept-Encoding', false );
	if ( false === stripos( (string) ( $_SERVER['HTTP_ACCEPT_ENCODING'] ?? '' ), 'gzip' ) || ini_get( 'zlib.output_compression' ) ) {
		return $served;
	}
	$body = wp_json_encode( $result->get_data(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	header( 'Content-Encoding: gzip' );
	header( 'Content-Type: application/json; charset=UTF-8' );
	echo gzencode( $body, 6 ); // phpcs:ignore
	return true;
}, 10, 3 );

/** Scripts: fuzzy matcher + suggestions, on every front-end page that has a search box (they are only ~10 KB and load the index on first use). */
add_action( 'wp_enqueue_scripts', function () {
	ukfd_enqueue_js( 'ukfd-fuzzy', 'assets/js/fuzzy.js' );
	ukfd_enqueue_js( 'ukfd-search', 'assets/js/search.js', array( 'ukfd-fuzzy' ) );
	$v = ukfd_sidx_sig();
	wp_localize_script( 'ukfd-search', 'UKFDS', array(
		'v'   => $v,
		'url' => add_query_arg( 'v', $v, rest_url( 'ukfd/v1/search-index' ) ),
		'hide' => function_exists( 'ukfd_fs_js_hidden' ) ? ukfd_fs_js_hidden() : array(), // 1.5.72: filters hidden on the Filters page
		'lx'   => function_exists( 'ukfd_lx_search_on' ) && ukfd_lx_search_on() ? 1 : 0, // 1.6.13 LX-SEARCH: lake-exclusive words are a filter only while venues are tagged
	) );
}, 25 );

/* ---------- matcher (same rules as assets/js/fuzzy.js) ---------- */

function ukfd_fz_norm( $s ) {
	$s = html_entity_decode( (string) $s, ENT_QUOTES, 'UTF-8' );
	$s = function_exists( 'remove_accents' ) ? remove_accents( $s ) : $s;
	$s = mb_strtolower( $s, 'UTF-8' );
	$s = preg_replace( "/['’‘`´]/u", '', $s );
	$s = str_replace( '&', ' and ', $s );
	$s = preg_replace( '/[^a-z0-9]+/', ' ', $s );
	return trim( $s );
}
function ukfd_fz_tokens( $s, $keep_stop = false ) {
	$out = array();
	foreach ( preg_split( '/\s+/', ukfd_fz_norm( $s ), -1, PREG_SPLIT_NO_EMPTY ) as $w ) {
		if ( 'st' === $w ) {
			$w = 'saint';
		}
		if ( ! $keep_stop && in_array( $w, array( 'and', 'the', 'of' ), true ) ) {
			continue;
		}
		$out[] = $w;
	}
	return $out;
}
/** Optimal string alignment distance, stops early above $max. */
function ukfd_fz_osa( $a, $b, $max ) {
	$la = strlen( $a );
	$lb = strlen( $b );
	if ( abs( $la - $lb ) > $max ) {
		return $max + 1;
	}
	$pp = array();
	$p  = range( 0, $lb );
	for ( $i = 1; $i <= $la; $i++ ) {
		$c   = array( $i );
		$min = $i;
		for ( $j = 1; $j <= $lb; $j++ ) {
			$cost = $a[ $i - 1 ] === $b[ $j - 1 ] ? 0 : 1;
			$v    = min( $p[ $j ] + 1, $c[ $j - 1 ] + 1, $p[ $j - 1 ] + $cost );
			if ( $i > 1 && $j > 1 && $a[ $i - 1 ] === $b[ $j - 2 ] && $a[ $i - 2 ] === $b[ $j - 1 ] ) {
				$v = min( $v, $pp[ $j - 2 ] + 1 );
			}
			$c[ $j ] = $v;
			$min     = min( $min, $v );
		}
		if ( $min > $max ) {
			return $max + 1;
		}
		$pp = $p;
		$p  = $c;
	}
	return $p[ $lb ];
}
function ukfd_fz_subseq( $q, $t ) {
	$lq = strlen( $q );
	$lt = strlen( $t );
	if ( $lq >= $lt ) {
		return false;
	}
	for ( $i = 0, $j = 0; $j < $lt && $i < $lq; $j++ ) {
		if ( $q[ $i ] === $t[ $j ] ) {
			$i++;
		}
	}
	return $i === $lq;
}
function ukfd_fz_maxed( $n ) {
	return $n <= 3 ? 0 : ( $n <= 5 ? 1 : ( $n <= 8 ? 2 : 3 ) );
}
/** Similarity of a query word to an index word: 1 exact, ~0.9 prefix, 0.73/0.61/0.49 for 1/2/3 typos. */
function ukfd_fz_sim( $q, $t ) {
	if ( $q === $t ) {
		return 1.0;
	}
	$lq = strlen( $q );
	$lt = strlen( $t );
	if ( $lq >= 2 && $lt > $lq && 0 === strncmp( $t, $q, $lq ) ) {
		return 0.9 - min( 0.1, ( $lt - $lq ) * 0.01 );
	}
	if ( $lq < 4 || preg_match( '/\d/', $q . $t ) ) {
		return 0.0;
	}
	$m    = ukfd_fz_maxed( $lq );
	$best = 0.0;
	if ( abs( $lt - $lq ) <= $m ) {
		$d = ukfd_fz_osa( $q, $t, $m );
		if ( $d <= $m ) {
			$best = 0.85 - 0.12 * $d;
		}
	}
	if ( $lt > $lq ) {
		for ( $L = $lq - 1; $L <= $lq + 1; $L++ ) {
			if ( $L < 3 || $L >= $lt ) {
				continue;
			}
			$d = ukfd_fz_osa( $q, substr( $t, 0, $L ), $m );
			if ( $d <= $m ) {
				$best = max( $best, 0.8 - 0.12 * $d );
			}
		}
	}
	if ( $best > 0 ) {
		if ( $q[0] !== $t[0] ) {
			$best -= 0.05;
		}
		// Ties: a dropped letter ("orchrd" -> orchard) or swapped letters ("lakse" -> lakes) beat a changed letter.
		if ( ukfd_fz_subseq( $q, $t ) || ukfd_fz_subseq( $t, $q ) || ( $lq === $lt && count_chars( $q, 1 ) === count_chars( $t, 1 ) ) ) {
			$best += 0.02;
		}
	}
	return $best;
}

/** Prepared matcher data for the index (vocabulary -> postings), built once per request. */
function ukfd_fz_prepare( $idx ) {
	$vocab = array(); // token => list of [rec, weight, name position or -1]
	$recs  = array();
	$add   = function ( $tok, $ri, $w, $pos ) use ( &$vocab ) {
		$vocab[ $tok ][] = array( $ri, $w, $pos );
	};
	foreach ( $idx['r'] as $ri => $row ) {
		$nt = ukfd_fz_tokens( $row[1] );
		foreach ( $nt as $i => $w ) {
			$add( $w, $ri, 1.0, $i );
			if ( isset( $nt[ $i + 1 ] ) ) {
				$add( $w . $nt[ $i + 1 ], $ri, 1.0, $i ); // "shear water" <-> "shearwater"
			}
		}
		foreach ( ukfd_fz_tokens( $row[2] ) as $w ) {
			$add( $w, $ri, 0.85, -1 );
		}
		$county = $row[3] >= 0 ? $idx['c'][ $row[3] ] : '';
		foreach ( ukfd_fz_tokens( $county ) as $w ) {
			$add( $w, $ri, 0.7, -1 );
		}
		if ( '' !== $row[4] ) {
			$add( strtolower( $row[4] ), $ri, 0.9, -1 );
		}
		$type = $row[5] >= 0 ? $idx['t'][ $row[5] ] : '';
		foreach ( ukfd_fz_tokens( $type ) as $w ) {
			$add( $w, $ri, 0.5, -1 );
		}
		$recs[ $ri ] = max( 1, count( $nt ) );
	}
	return array( 'vocab' => $vocab, 'nlen' => $recs );
}

/** Best matches for $q: list of [row, score], best first. */
function ukfd_fuzzy_suggest( $q, $limit = 5, $min = 0.5 ) {
	$idx = ukfd_search_index();
	static $prep = null;
	if ( null === $prep || $prep['v'] !== $idx['v'] ) {
		$prep      = ukfd_fz_prepare( $idx );
		$prep['v'] = $idx['v'];
	}
	$qt = ukfd_fz_tokens( $q );
	if ( ! $qt ) {
		$qt = ukfd_fz_tokens( $q, true );
	}
	$qt = array_slice( $qt, 0, 6 );
	if ( ! $qt ) {
		return array();
	}
	$variants = array( $qt );
	for ( $i = 0; $i + 1 < count( $qt ); $i++ ) { // "pans hill" -> "panshill"
		$v = $qt;
		array_splice( $v, $i, 2, array( $qt[ $i ] . $qt[ $i + 1 ] ) );
		$variants[] = $v;
	}
	$simc  = array();
	$score = array();
	foreach ( $variants as $vt ) {
		$nq  = count( $vt );
		$per = array(); // rec => [sum, matched tokens, name positions]
		foreach ( $vt as $k => $w ) {
			if ( ! isset( $simc[ $w ] ) ) {
				$hits = array();
				foreach ( $prep['vocab'] as $tok => $posts ) {
					$s = ukfd_fz_sim( $w, (string) $tok );
					if ( $s > 0 ) {
						foreach ( $posts as $p ) {
							$sc = $s * $p[1];
							if ( ! isset( $hits[ $p[0] ] ) || $sc > $hits[ $p[0] ][0] ) {
								$hits[ $p[0] ] = array( $sc, $p[2] );
							}
						}
					}
				}
				$simc[ $w ] = $hits;
			}
			foreach ( $simc[ $w ] as $ri => $h ) {
				if ( ! isset( $per[ $ri ] ) ) {
					$per[ $ri ] = array( 0.0, 0, array(), false );
				}
				$per[ $ri ][0] += $h[0];
				$per[ $ri ][1]++;
				if ( $h[1] >= 0 ) {
					$per[ $ri ][2][ $h[1] ] = 1;
					if ( 0 === $k && 0 === $h[1] ) {
						$per[ $ri ][3] = true;
					}
				}
			}
		}
		foreach ( $per as $ri => $p ) {
			$miss = $nq - $p[1];
			if ( $miss > ( $nq >= 3 ? 1 : 0 ) ) {
				continue;
			}
			$s = $p[0] / $nq * ( $miss ? 0.85 : 1 );
			$s += 0.05 * min( 1, count( $p[2] ) / $prep['nlen'][ $ri ] ) + ( $p[3] ? 0.02 : 0 );
			if ( ! isset( $score[ $ri ] ) || $s > $score[ $ri ] ) {
				$score[ $ri ] = $s;
			}
		}
	}
	$score = array_filter( $score, function ( $s ) use ( $min ) { return $s >= $min; } );
	$ids   = array_keys( $score );
	usort( $ids, function ( $a, $b ) use ( $score, $idx ) {
		if ( abs( $score[ $a ] - $score[ $b ] ) > 1e-9 ) {
			return $score[ $b ] <=> $score[ $a ];
		}
		$la = mb_strlen( $idx["r"][ $a ][1] );
		$lb = mb_strlen( $idx["r"][ $b ][1] );
		return $la !== $lb ? $la <=> $lb : strcmp( $idx['r'][ $a ][1], $idx['r'][ $b ][1] );
	} );
	$out = array();
	foreach ( array_slice( $ids, 0, $limit ) as $ri ) {
		$out[] = array( $idx['r'][ $ri ], round( $score[ $ri ], 3 ) );
	}
	return $out;
}

/** "Did you mean …?" block for a keyword search with no results (listings empty state). */
function ukfd_did_you_mean( $kw ) {
	if ( '' === trim( (string) $kw ) ) {
		return '';
	}
	$idx = ukfd_search_index();
	$sug = ukfd_fuzzy_suggest( $kw, 5 );
	if ( ! $sug ) {
		return '';
	}
	$top = $sug[0][1];
	$sug = array_filter( $sug, function ( $s ) use ( $top ) { return $s[1] >= $top - 0.15; } ); // only the close ones
	$li = '';
	foreach ( $sug as $s ) {
		$row  = $s[0];
		$meta = array_filter( array( $row[2], $row[3] >= 0 ? $idx['c'][ $row[3] ] : '' ) );
		$li  .= sprintf( '<li><a href="%s">%s</a>%s</li>', esc_url( ukfd_sidx_url( $idx, $row ) ), esc_html( $row[1] ), $meta ? ' <span>' . esc_html( implode( ', ', $meta ) ) . '</span>' : '' );
	}
	return '<div class="uf-dym"><h2>Did you mean…?</h2><ul>' . $li . '</ul></div>';
}

/** Empty results: mascot + short message (+ "Did you mean" for a keyword search). 1.5.48: ukfd_sp_no_results() (spelling, areas, nearest/popular venues). */
function ukfd_no_results( $kw, $c = null ) {
	if ( function_exists( 'ukfd_sp_no_results' ) ) {
		return ukfd_sp_no_results( $kw, $c );
	}
	$im = UKFD_URI . '/assets/img/';
	return '<div class="uf-empty uf-nores">'
		. '<img class="uf-mascot" src="' . esc_url( $im . 'mascot-noresults.webp' ) . '" srcset="' . esc_url( $im . 'mascot-noresults.webp' ) . ' 280w, ' . esc_url( $im . 'mascot-noresults-400.webp' ) . ' 400w, ' . esc_url( $im . 'mascot-noresults-2x.webp' ) . ' 560w" sizes="(max-width: 600px) 170px, 200px" width="280" height="316" alt="" decoding="async">'
		. '<div class="uf-nores-t"><p class="uf-nores-h">No bites here. Try a different spelling or widen your filters.</p>'
		. ukfd_did_you_mean( $kw )
		. '<p><a href="' . esc_url( ukfd_places_url() ) . '">See all venues</a></p></div></div>';
}

/* ---------- 404 page ---------- */
add_action( 'init', function () {
	register_block_type( 'ukfd/not-found', array(
		'render_callback' => 'ukfd_render_not_found',
		'supports'        => array( 'html' => false ),
	) );
} );
function ukfd_render_not_found() {
	$im = UKFD_URI . '/assets/img/';
	ob_start();
	?>
<div class="uf uf-404"><div class="uf-wrap">
	<img class="uf-mascot" src="<?php echo esc_url( $im . 'mascot-404.webp' ); ?>" srcset="<?php echo esc_url( $im . 'mascot-404.webp' ); ?> 280w, <?php echo esc_url( $im . 'mascot-404-400.webp' ); ?> 400w, <?php echo esc_url( $im . 'mascot-404-2x.webp' ); ?> 560w" sizes="(max-width: 760px) 190px, 280px" width="280" height="344" alt="" fetchpriority="high" decoding="async">
	<div class="uf-404-t">
		<h1>This page has slipped the hook.</h1>
		<p>We can’t find that page. Search for a venue, town or postcode instead.</p>
		<form class="uf-search uf-search-sm" role="search" action="<?php echo esc_url( ukfd_search_url() ); ?>" method="get" data-uf-search>
			<input type="hidden" name="geodir_search" value="1"><input type="hidden" name="stype" value="gd_place"><input type="hidden" name="snear" value=""><input type="hidden" name="sgeo_lat" value=""><input type="hidden" name="sgeo_lon" value="">
			<label class="uf-sr" for="uf-s">Search venues, towns or postcodes</label><?php echo ukfd_icon( 'search' ); // phpcs:ignore ?>
			<input id="uf-s" type="search" name="s" placeholder="Search venues, towns or postcodes" autocomplete="off">
			<button type="submit">Search</button>
		</form>
		<p class="uf-msg" role="status" aria-live="polite" hidden></p>
		<p class="uf-404-links"><a class="uf-btn green" href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a> <a class="uf-btn" href="<?php echo esc_url( ukfd_places_url() ); ?>">Browse venues</a></p>
	</div>
</div></div>
	<?php
	return ob_get_clean();
}
add_filter( 'pre_get_document_title', function ( $t ) {
	return is_404() ? 'Page not found – ' . get_bloginfo( 'name' ) : $t;
}, 2100 );

/**
 * Keyword ranking (review item 19): GeoDirectory's "Best match" scores any single word, so a search for "charity farm"
 * mixed Charity Farm with every other "… Farm" venue. Put venues in tiers first — whole phrase in the title, then
 * whole phrase in the description, then every word in the title — and keep GeoDirectory's score (then A–Z) inside a tier.
 */
function ukfd_kw_tier_orderby( $orderby, $q ) {
	if ( is_admin() || ! $q->is_main_query() || ! isset( $_GET['geodir_search'] ) ) {
		return $orderby;
	}
	$sort = sanitize_key( $_GET['sort_by'] ?? '' );
	if ( '' !== $sort && 'search_best' !== $sort ) { // 1.6.9: 'commercial' is no longer a sort (dropped in parse_request)
		return $orderby;
	}
	if ( ! empty( $_GET['sgeo_lat'] ) && '' === $sort ) {
		return $orderby; // location searches default to nearest first
	}
	$kw = trim( preg_replace( '/\s+/', ' ', (string) get_search_query( false ) ) );
	if ( '' === $kw ) {
		return $orderby;
	}
	global $wpdb;
	$like  = '%' . $wpdb->esc_like( $kw ) . '%';
	$words = array_filter( explode( ' ', $kw ), function ( $w ) { return strlen( $w ) > 1; } );
	$all   = array();
	foreach ( $words as $w ) {
		$all[] = $wpdb->prepare( "{$wpdb->posts}.post_title LIKE %s", '%' . $wpdb->esc_like( $w ) . '%' );
	}
	// 1.5.48: venues found through a lake name or a close spelling (inc/search-plus.php) rank just below a title match.
	//         Close spellings of a venue name first, then lake names.
	$xt    = function_exists( 'ukfd_kw_extra' ) ? ukfd_kw_extra( $kw ) : array( 'typo' => array(), 'lake' => array() );
	$typo  = array_map( 'intval', array_merge( array_keys( $xt['typo'] ), array_keys( $xt['syn'] ?? array() ) ) ); // + synonym venues ("game" => trout fisheries)
	$lake  = array_map( 'intval', array_merge( array_keys( $xt['lake'] ), array_keys( $xt['river'] ?? array() ) ) ); // 1.6.40: + river name
	$addr  = array_map( 'intval', array_keys( $xt['addr'] ?? array() ) ); // 1.6.0 NEARBY-TOWNS: town in the address
	$ntwn  = array_map( 'intval', array_keys( $xt['near'] ?? array() ) ); // then town in nearby_towns
	// 1.6.0 NEARBY-TOWNS: a town search lists the exact venue name, then venues in the town (address), then venues near
	// it (nearby_towns), then other venues with the town in their name (club waters such as "… Warrington AA").
	// 1.6.3b (Damon, 16 Oct 2026): exact name (or the full multi-word query in the name), then town in the address, then
	// nearby_towns, then name contains a one-word query (club lists); commercials first inside each tier. Keeps Partridge
	// Lakes and Meadow View on page 1 for "Warrington" instead of 13 Warrington AA waters.
	$tier  = ( ( $addr || $ntwn ) ? $wpdb->prepare( "CASE WHEN {$wpdb->posts}.post_title = %s THEN 9", $kw )
			. ( false !== strpos( $kw, ' ' ) ? $wpdb->prepare( " WHEN {$wpdb->posts}.post_title LIKE %s THEN 9", $like ) : '' ) // full multi-word query in the name ("Warrington AA") counts as exact
			. ( $addr ? " WHEN {$wpdb->posts}.ID IN (" . implode( ',', $addr ) . ') THEN 8' : '' )
			. ( $ntwn ? " WHEN {$wpdb->posts}.ID IN (" . implode( ',', $ntwn ) . ') THEN 7' : '' ) // commercials first inside each tier (below)
			. $wpdb->prepare( " WHEN {$wpdb->posts}.post_title LIKE %s THEN 6", $like ) // club lists such as "… (Warrington AA)" last
		: $wpdb->prepare( "CASE WHEN {$wpdb->posts}.post_title LIKE %s THEN 5", $like ) )
		. ( $typo ? " WHEN {$wpdb->posts}.ID IN (" . implode( ',', $typo ) . ') THEN 4' : '' )
		. ( $lake ? " WHEN {$wpdb->posts}.ID IN (" . implode( ',', $lake ) . ') THEN 3' : '' )
		// One word: GeoDirectory's WHERE already matched it in the title or description, so a description tier adds
		// nothing but cost (a LIKE over every matching description); keep it for phrases ("charity farm").
		. ( false !== strpos( $kw, ' ' ) ? $wpdb->prepare( " WHEN {$wpdb->posts}.post_content LIKE %s THEN 2", $like ) : '' )
		. ( count( $all ) > 1 ? ' WHEN ' . implode( ' AND ', $all ) . ' THEN 1' : '' ) . ' ELSE 0 END DESC';
	// 1.6.8 COMMERCIAL-PRIORITY: the commercial group comes first (ukfd_commercial_orderby, priority 40, put in front of
	// these tiers); an exact venue name still stays on top. Inside each group these match levels keep their order.
	return $tier . ( '' !== trim( $orderby ) ? ', ' . $orderby : '' ) . ", {$wpdb->posts}.post_title ASC";
}
// 1.5.48: GeoDirectory's pre_get_posts runs remove_all_filters( 'posts_orderby' ), which had been dropping this filter on
// the search page since it was added; attach it after GeoDirectory has set up its own (as the price sort does).
add_action( 'geodir_after_pre_get_posts', function () {
	if ( ! has_filter( 'posts_orderby', 'ukfd_kw_tier_orderby' ) ) {
		add_filter( 'posts_orderby', 'ukfd_kw_tier_orderby', 20, 2 );
	}
} );
