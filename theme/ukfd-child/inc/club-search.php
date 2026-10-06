<?php
/**
 * 1.5.47 (CLUB-SEARCH): club hubs in every search path.
 *
 * - ukfd_club_search_index(): small cached index of the club hubs (clubs with 2+ waters, ukfd_club_hub_index()):
 *   name, hub URL, number of waters, "core" name words (town/place words), club-type words and their initials,
 *   and abbreviations the club itself uses on its official website. Rebuilt with the club groups (ukfd_club_flush()).
 * - ukfd_club_search_match(): forgiving match (case, "&"/"and", punctuation, typos, FA/AA/AC/AS/DAA… short forms,
 *   official abbreviations such as NAFA or BAA). Same rules as UKFDFuzzy.clubSearch() in assets/js/fuzzy.js.
 *   At most 2 clubs; a club only matches when every place word typed is in its name, and a word such as "park" or
 *   "water" on its own (ukfd_club_generic_words()) does not bring up a club.
 * - Results page (GeoDirectory search, used by the home box, /search/, the night page box and the 404 box): a club
 *   card above the venue results on page 1. Suggestions dropdown (assets/js/search.js): club rows first, tagged "Club".
 */
defined( 'ABSPATH' ) || exit;

const UKFD_CLUB_SIDX_TKEY = 'ukfd_club_sidx_v1';

/** Words that describe the kind of club, not where it is. */
function ukfd_club_type_words() {
	return array( 'angling', 'anglers', 'angler', 'association', 'associations', 'club', 'clubs', 'society', 'fishing', 'fishery', 'fisheries', 'federation', 'alliance', 'preservation', 'conservation', 'district', 'ltd', 'limited', 'coarse', 'freshwater', 'fish' );
}

/** Name words too general to bring up a club on their own (they still count when the rest of the name is typed). */
function ukfd_club_generic_words() {
	return array( 'park', 'water', 'valley', 'bank', 'works', 'garden', 'city', 'spa', 'royal', 'earl', 'south', 'north', 'east', 'west', 'new', 'great', 'little', 'community', 'civil', 'service', 'victory', 'rovers', 'progressive', 'freeliners', 'central', 'provincial', 'london', 'le', 'upon', 'on', 'in', 'nene', 'bay', 'cross', 'lake', 'lakes', 'river', 'town', 'saint' );
}

/** Short forms people type for the club type (always treated as type words, never as place words). */
function ukfd_club_common_type_abbrevs() {
	return array( 'aa', 'ac', 'as', 'fa', 'fc', 'af', 'aps', 'acs', 'das', 'daa', 'dac', 'daps', 'dfc', 'dfa' );
}

/**
 * Abbreviations the club uses itself on its official website (homepage read 6 Oct 2026;
 * evidence in launch/club-search/acronym-scan.json, NAFA read via WebFetch). Bracketed abbreviations in the club
 * name (TWAPS, MVAS, CSAS, CALPAC, BRPS) are added automatically. slug => list.
 */
function ukfd_club_official_abbrevs() {
	return array(
		'reading-district-angling-association'           => array( 'rdaa' ),
		'abingdon-oxford-anglers-alliance'               => array( 'aoaa' ),
		'winsford-district-angling-association'          => array( 'wdaa' ),
		'bury-district-angling-society'                  => array( 'bdas' ),
		'godalming-angling-society'                      => array( 'gas' ),
		'milton-keynes-angling-association'              => array( 'mkaa' ),
		'marlow-angling-club'                            => array( 'mac' ),
		'south-cerney-angling-club'                      => array( 'scac' ),
		'twyford-district-fishing-club'                  => array( 'tdfc' ),
		'tarporley-district-angling-club'                => array( 'tdac' ),
		'dartford-district-angling-preservation-society' => array( 'ddaps' ),
		'linton-angling-society'                         => array( 'las' ),
		'chelmsford-angling-association'                 => array( 'caa' ),
		'kelvedon-district-angling-association'          => array( 'kdaa' ),
		'colchester-angling-preservation-society'        => array( 'caps' ),
		'saffron-walden-angling-club'                    => array( 'swac' ),
		'bishop-s-stortford-district-angling-society'    => array( 'bsdas' ),
		'astwood-bank-angling-club'                      => array( 'abac' ),
		'fenton-district-angling-society'                => array( 'fdas' ),
		'cambridge-fish-preservation-angling-society'    => array( 'cfpas' ),
		'boxmoor-district-angling-society'               => array( 'bdas' ),
		'birmingham-anglers-association'                 => array( 'baa' ),
		'telford-angling-association'                    => array( 'taa' ),
		'ferryhill-district-angling-club'                => array( 'fdac' ),
		'langley-park-angling-association'               => array( 'lpaa' ),
		'wellingborough-district-nene-angling-club'      => array( 'wdnac' ),
		'newton-abbot-fishing-association'               => array( 'nafa' ),
	);
}

/** Search words: ukfd_fz_norm() (case, accents, apostrophes, "&" = "and", punctuation) without "and"/"the"/"of". */
function ukfd_club_stoks( $s ) {
	return array_values( array_filter( explode( ' ', ukfd_fz_norm( $s ) ), function ( $w ) {
		return '' !== $w && ! in_array( $w, array( 'and', 'the', 'of' ), true );
	} ) );
}

/** Split name words into place ("core") words and the club-type sequence; initials of the type sequence. */
function ukfd_club_name_parts( $name ) {
	$tw   = ukfd_club_type_words();
	$core = array();
	$seq  = array();
	foreach ( ukfd_club_stoks( $name ) as $w ) {
		if ( in_array( $w, $tw, true ) ) {
			$seq[] = $w;
		} else {
			$core[] = $w;
		}
	}
	$acr = array();
	if ( $seq ) {
		$ini   = function ( $a ) { return implode( '', array_map( function ( $w ) { return $w[0]; }, $a ) ); };
		$acr[] = $ini( $seq );
		$nd    = array_values( array_diff( $seq, array( 'district' ) ) );
		if ( $nd ) {
			$acr[] = $ini( $nd );
		}
		if ( count( $seq ) > 2 ) {
			$acr[] = $ini( array_slice( $seq, -2 ) );
		}
	}
	return array( $core, array_values( array_unique( $seq ) ), array_values( array_unique( array_filter( $acr, function ( $a ) { return strlen( $a ) >= 2; } ) ) ) );
}

/** Cached club index: list of [slug, name, waters, hub path, core, alt core, type words, type initials, abbreviations, counties]. */
function ukfd_club_search_index() {
	static $mem = null;
	if ( null !== $mem ) {
		return $mem;
	}
	$c = get_transient( UKFD_CLUB_SIDX_TKEY );
	if ( is_array( $c ) && isset( $c['l'] ) ) {
		return ( $mem = $c );
	}
	global $wpdb;
	$groups = ukfd_club_groups();
	$hubs   = ukfd_club_hub_index();
	$first  = array();
	$all    = array();
	foreach ( $hubs as $slug => $gi ) {
		$ids            = array_map( 'intval', array_keys( $groups['g'][ $gi ]['m'] ) );
		$first[ $slug ] = $ids[0];
		$all            = array_merge( $all, $ids );
	}
	$det = array();
	if ( $all ) {
		foreach ( (array) $wpdb->get_results( 'SELECT post_id, club_or_owner, county FROM ' . ukfd_table() . ' WHERE post_id IN (' . implode( ',', array_unique( $all ) ) . ')', ARRAY_A ) as $r ) { // phpcs:ignore
			$det[ (int) $r['post_id'] ] = $r;
		}
	}
	$off = ukfd_club_official_abbrevs();
	$l   = array();
	foreach ( $hubs as $slug => $gi ) {
		$ids  = array_map( 'intval', array_keys( $groups['g'][ $gi ]['m'] ) );
		$name = trim( (string) ( $det[ $first[ $slug ] ]['club_or_owner'] ?? '' ) );
		if ( '' === $name ) {
			continue;
		}
		$name  = html_entity_decode( $name, ENT_QUOTES, 'UTF-8' );
		$plain = trim( preg_replace( '/\s*\([^()]*\)\s*/', ' ', $name ) );
		$abbr  = $off[ $slug ] ?? array();
		$alt   = array();
		if ( preg_match_all( '/\(([^()]*)\)/', $name, $m ) ) {
			foreach ( $m[1] as $p ) {
				if ( preg_match( '/^[A-Z]{3,8}$/', trim( $p ) ) ) {
					$abbr[] = strtolower( trim( $p ) );
				} else {
					$alt = array_merge( $alt, ukfd_club_name_parts( $p )[0] );
				}
			}
		}
		list( $core, $types, $acr ) = ukfd_club_name_parts( $plain );
		if ( 1 === count( $core ) && preg_match( '/^[A-Z]{3,8}$/', $plain ) ) { // "CALPAC (Central Association …)", "BRPS (…)"
			$abbr[] = $core[0];
		}
		$co = array();
		foreach ( $ids as $id ) {
			$cty = trim( (string) ( $det[ $id ]['county'] ?? '' ) );
			if ( '' !== $cty ) {
				$co[ $cty ] = ( $co[ $cty ] ?? 0 ) + 1;
			}
		}
		arsort( $co );
		$l[] = array( $slug, $name, count( $ids ), wp_make_link_relative( home_url( user_trailingslashit( 'club/' . $slug ) ) ), $core, array_values( array_unique( $alt ) ), $types, $acr, array_values( array_unique( $abbr ) ), implode( ', ', array_slice( array_keys( $co ), 0, 3 ) ) );
	}
	$ta = ukfd_club_common_type_abbrevs();
	foreach ( $l as $e ) {
		$ta = array_merge( $ta, $e[7] );
	}
	$idx = array(
		'tw' => ukfd_club_type_words(),
		'ta' => array_values( array_unique( $ta ) ),
		'gw' => ukfd_club_generic_words(),
		'l'  => $l,
	);
	$idx['h'] = substr( md5( wp_json_encode( $idx ) ), 0, 8 );
	set_transient( UKFD_CLUB_SIDX_TKEY, $idx, 12 * HOUR_IN_SECONDS );
	return ( $mem = $idx );
}

function ukfd_club_sidx_flush() {
	delete_transient( UKFD_CLUB_SIDX_TKEY );
}
foreach ( array( 'save_post_gd_place', 'deleted_post', 'trashed_post', 'untrashed_post', 'transition_post_status', 'geodir_post_saved' ) as $ukfd_h ) {
	add_action( $ukfd_h, 'ukfd_club_sidx_flush' );
}
unset( $ukfd_h );

/** Word similarity for club names: exact 1; prefix of the last word while typing 0.9; one typo (5+ letters) 0.85; two (8+) 0.75. */
function ukfd_club_wsim( $t, $w, $prefix ) {
	if ( $t === $w ) {
		return 1.0;
	}
	$lt = strlen( $t );
	$lw = strlen( $w );
	if ( $prefix && $lt >= 3 && $lw > $lt && 0 === strncmp( $w, $t, $lt ) ) {
		return 0.9;
	}
	if ( $lt >= 5 && ! preg_match( '/\d/', $t . $w ) ) {
		$max = $lt >= 8 ? 2 : 1;
		if ( abs( $lt - $lw ) <= $max ) {
			$d = ukfd_fz_osa( $t, $w, $max );
			if ( $d <= $max ) {
				return 1 === $d ? 0.85 : 0.75;
			}
		}
	}
	return 0.0;
}

/**
 * Clubs for a query, best first: list of [entry, score]. $suggest = as-you-type (prefix allowed on the last word).
 * Max 2; a second club only when it scores within 0.1 of the first; typo matches only when nothing matched exactly.
 */
function ukfd_club_search_match( $q, $suggest = false ) {
	$qt = array_slice( ukfd_club_stoks( $q ), 0, 8 );
	if ( ! $qt ) {
		return array();
	}
	$I = ukfd_club_search_index();
	// As you type, a half-typed last word ("telford a", "colne w", "telford ang") is ignored until it is complete.
	if ( $suggest && count( $qt ) > 1 ) {
		$last = end( $qt );
		if ( ! in_array( $last, $I['tw'], true ) && ! in_array( $last, $I['ta'], true ) ) {
			$part = strlen( $last ) < 3;
			foreach ( $I['tw'] as $w ) {
				$part = $part || 0 === strncmp( $w, $last, strlen( $last ) );
			}
			if ( $part ) {
				array_pop( $qt );
			}
		}
	}
	$joined = implode( '', $qt );
	$core   = array();
	$typ    = array();
	foreach ( $qt as $t ) {
		if ( in_array( $t, $I['tw'], true ) || in_array( $t, $I['ta'], true ) ) {
			$typ[] = $t;
		} else {
			$core[] = $t;
		}
	}
	$out = array();
	foreach ( $I['l'] as $e ) {
		$score = 0.0;
		$typo  = false;
		if ( strlen( $joined ) >= 3 && in_array( $joined, $e[8], true ) ) {
			$score = 1.2;
		} elseif ( $core ) {
			$best = null;
			$bty  = false;
			foreach ( array( $e[4], $e[5] ) as $set ) {
				if ( ! $set ) {
					continue;
				}
				$used = array();
				$sum  = 0.0;
				$ty   = false;
				$ok   = true;
				$nc   = count( $core );
				foreach ( $core as $i => $t ) {
					$m  = 0.0;
					$mj = -1;
					foreach ( $set as $j => $w ) {
						if ( isset( $used[ $j ] ) ) {
							continue;
						}
						$s = ukfd_club_wsim( $t, $w, $suggest && $i === $nc - 1 && ! $typ );
						if ( $s > $m ) {
							$m  = $s;
							$mj = $j;
						}
					}
					if ( $m <= 0 ) {
						$ok = false;
						break;
					}
					$used[ $mj ] = $set[ $mj ];
					$sum        += $m;
					$ty          = $ty || $m < 0.9;
				}
				if ( ! $ok ) {
					continue;
				}
				$cov = count( $used ) / count( $set );
				if ( $cov < 1 && ! array_diff( $used, $I['gw'] ) ) {
					continue; // only general words ("park", "water") typed
				}
				$sc = ( $sum / $nc ) * ( 0.75 + 0.25 * $cov );
				if ( null === $best || $sc > $best ) {
					$best = $sc;
					$bty  = $ty;
				}
			}
			if ( null === $best ) {
				continue;
			}
			foreach ( $typ as $t ) {
				$best += ( in_array( $t, $e[6], true ) || in_array( $t, $e[7], true ) ) ? 0.05 : -0.08;
			}
			$score = $best;
			$typo  = $bty;
		}
		if ( $score >= 0.6 ) {
			$out[] = array( $e, round( $score, 3 ), $typo );
		}
	}
	// A spelling-slip match ("harrington" -> Warrington) only shows when no club matched the words as typed.
	if ( array_filter( $out, function ( $x ) { return ! $x[2]; } ) ) {
		$out = array_filter( $out, function ( $x ) { return ! $x[2]; } );
	}
	usort( $out, function ( $a, $b ) {
		return abs( $a[1] - $b[1] ) > 1e-9 ? $b[1] <=> $a[1] : ( $b[0][2] <=> $a[0][2] ?: strcmp( $a[0][1], $b[0][1] ) );
	} );
	if ( ! $out ) {
		return array();
	}
	$top = $out[0][1];
	return array_slice( array_values( array_filter( $out, function ( $x ) use ( $top ) { return $x[1] >= $top - 0.1; } ) ), 0, 2 );
}

/** "both waters" / "all N waters". */
function ukfd_club_waters_phrase( $n ) {
	return 2 === (int) $n ? 'both waters' : 'all ' . number_format_i18n( (int) $n ) . ' waters';
}

/** Club cards above the venue results (search results, page 1). */
function ukfd_club_search_html( $kw ) {
	$hits = ukfd_club_search_match( $kw );
	if ( ! $hits ) {
		return '';
	}
	$li = '';
	foreach ( $hits as $h ) {
		$e    = $h[0];
		$li  .= sprintf(
			'<li class="uf-row uf-clubhit"><div class="uf-rh"><span class="uf-ticon ti-club" aria-hidden="true">%1$s</span><div class="uf-tt"><div class="uf-top"><h2><a class="uf-rlink" href="%2$s">%3$s: club page with %4$s</a></h2></div><p class="uf-rloc">%5$s</p></div></div><div class="uf-tags"><span class="uf-chip g">Club</span></div><div class="uf-rf"><span class="uf-vlink" aria-hidden="true">View club ›</span></div></li>',
			ukfd_icon( 'club' ),
			esc_url( home_url( $e[3] ) ),
			esc_html( $e[1] ),
			esc_html( ukfd_club_waters_phrase( $e[2] ) ),
			esc_html( '' !== $e[9] ? 'Waters in ' . $e[9] : 'Club waters' )
		);
	}
	return '<section class="uf-clubhits" aria-label="Matching ' . ( count( $hits ) > 1 ? 'clubs' : 'club' ) . '"><ul class="uf-list">' . $li . '</ul></section>';
}
