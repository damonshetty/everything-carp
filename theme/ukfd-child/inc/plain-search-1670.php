<?php
/**
 * 1.6.70 PLAIN-SEARCH: plain-English venue search, built on the existing word parser (ukfd_sp_intent in inc/search-plus.php).
 * Rule-based PHP on the server, no AI service, no outside calls. A query such as
 *   "night fishing near Leeds under £20 with toilets"
 * becomes: night fishing + near Leeds + day ticket £20 or less + toilets, shown as removable chips, and any words the
 * parser could not use are listed ("Didn't understand: ...") instead of being silently searched as a keyword.
 *
 * What this file adds (everything else is the existing parser):
 *  - ukfd_ps_extract():     "under £20" / "£15 or less" / "up to 30 pounds" => ?maxp=N, "within 10 miles of X" => radius.
 *  - ukfd_ps_chip():        a label for each understood word (night fishing, toilets, Carp, Club water ...).
 *  - ukfd_ps_leftover():    words that are not noise and not part of a venue name are "not understood" (not searched).
 *  - ukfd_ps_chips_html():  removable chips for the /?s= page (each chip is a link that re-runs the query without those words).
 *  - ukfd_ps_dnu_html():    the visible "Didn't understand: ..." line (with a link to search those words as a keyword).
 * Kill switch: define( 'UKFD_PLAIN_SEARCH_OFF', true ) or add_filter( 'ukfd_plain_search_on', '__return_false' ).
 */
defined( 'ABSPATH' ) || exit;

function ukfd_ps_on() {
	return ! ( defined( 'UKFD_PLAIN_SEARCH_OFF' ) && UKFD_PLAIN_SEARCH_OFF ) && (bool) apply_filters( 'ukfd_plain_search_on', true );
}

/** Words that carry no search meaning in a sentence ("I want somewhere to fish with ...") and are dropped silently. */
function ukfd_ps_noise() {
	static $w = null;
	if ( null === $w ) {
		$w = array_flip( array( 'please', 'pls', 'me', 'my', 'i', 'im', 'ive', 'we', 'us', 'our', 'want', 'wanna', 'looking', 'look', 'find', 'show', 'need', 'needs', 'search', 'searching', 'get', 'give', 'can', 'could', 'would', 'should', 'do', 'does', 'you', 'that', 'which', 'who', 'is', 'are', 'was', 'has', 'have', 'had', 'got', 'its', 'it', 'be', 'been', 'some', 'something', 'somewhere', 'anywhere', 'anything', 'options', 'option', 'thing', 'things', 'suggest', 'recommend', 'recommended', 'ideas', 'nice', 'great', 'decent', 'ok', 'really', 'very', 'just', 'also', 'only', 'go', 'going', 'come', 'trip', 'weekend', 'tonight', 'tomorrow', 'like', 'than', 'less', 'more', 'pounds', 'pound', 'quid', 'gbp', 'per', 'day', 'a', 'an', 'the', 'of', 'out', 'up', 'off', 'from', 'by', 'to', 'for', 'with', 'without', 'in', 'near', 'around', 'at', 'on', 'and', 'or', 'but', 'then', 'there', 'here', 'where', 'what', 'how', 'any', 'all', 'few', 'lot', 'plus', 'too', 'both', 'as', 'so', 'if', 'when', 'will', 'wont', 'dont', 'not', 'no', 'yes', 'ticket', 'tickets', 'session', 'sessions', 'permit', 'permits', 'closest', 'nearest', 'nearish', 'about', 'approx', 'roughly' ) );
	}
	return $w;
}

/**
 * Pull price caps and distances out of the normalised tokens (ukfd_fz_norm words) of a query.
 * Returns array( 'tk' => remaining tokens, 'maxp' => int|null (5..200, not 10), 'le10' => bool, 'dist' => int|null,
 *                'chips' => array of chip rows ( key, label, drop => array of phrases ) ).
 * "within 10 miles of", "20 miles from", "under £20", "£15 or less", "up to 30 pounds", "no more than 25 quid".
 * A number followed by a unit that is not money or distance ("under 5 acres", "20lb") is left alone.
 */
function ukfd_ps_extract( $tk ) {
	$res = array( 'tk' => $tk, 'maxp' => null, 'le10' => false, 'dist' => null, 'chips' => array() );
	$s   = ' ' . implode( ' ', $tk ) . ' ';
	$unit = '(?!\s+(?:acres?|lbs?|rods?|people|anglers?|fish|years?|hours?|hrs?|km|kilometres?|metres?|meters?|m|nights|days|weeks)\b)';
	// 1. distance: "within 10 miles of", "20 miles from", "10 mile radius"
	if ( preg_match( '/\s((?:within|inside|up to|around|about|under|less than)\s+)?(\d{1,3})\s+(?:miles?|mi)(?:\s+(?:radius|away))?(?:\s+(?:of|from|around|near))?(?=\s)/', $s, $m ) ) {
		$d = (int) $m[2];
		if ( $d >= 1 && $d <= 100 ) {
			$res['dist']    = max( 5, $d );
			$res['chips'][] = array( 'key' => 'dist', 'label' => '', 'drop' => array( trim( $m[0] ) ), 'dist' => $res['dist'] );
			$s              = str_replace( $m[0], ' ', $s );
		}
	}
	// 2. a price cap with a lead word ("under 20", "up to 30 pounds", "no more than 25 quid", "cheaper than 15")
	$lead = '(?:under|below|beneath|less than|up to|upto|max|maximum|no more than|not more than|at most|cheaper than|for under|for less than|within|budget of|budget|spend)';
	$pat1 = '/\s(' . $lead . '\s+(?:a\s+)?(\d{1,3})(?:\s+(?:pounds?|quid|gbp))?(?:\s+(?:a|per)\s+(?:day|ticket|session))?' . $unit . ')(?=\s)/';
	$pat2 = '/\s((\d{1,3})(?:\s+(?:pounds?|quid|gbp))?\s+(?:or\s+(?:less|under|below|cheaper|fewer)|and\s+(?:under|below)|max|maximum|tops|or\s+so\s+max))(?=\s)/';
	foreach ( array( $pat1, $pat2 ) as $pat ) {
		if ( null === $res['maxp'] && ! $res['le10'] && preg_match( $pat, $s, $m ) ) {
			$v = (int) $m[2];
			if ( $v >= 5 && $v <= 200 ) {
				if ( 10 === $v ) {
					$res['le10'] = true; // the existing "£10 or less" filter
				} else {
					$res['maxp'] = $v;
				}
				$res['chips'][] = array( 'key' => 10 === $v ? 'le10' : 'maxp', 'label' => '', 'drop' => array( trim( $m[1] ) ), 'maxp' => $v );
				$s              = str_replace( $m[1], ' ', $s );
			}
		}
	}
	$res['tk'] = array_values( array_filter( explode( ' ', $s ), 'strlen' ) );
	return $res;
}

/** A chip row for one understood word: key (for de-duplication), label (shown), drop (phrases to remove from the query). */
function ukfd_ps_chip( $kind, $value, $phrase ) {
	$label = '';
	switch ( $kind ) {
		case 'sp':
			$label = ukfd_species_options()[ $value ] ?? ucfirst( $value );
			break;
		case 'spc':
			$label = 'Specimen waters';
			break;
		case 'wt':
			$label = ukfd_water_options()[ $value ] ?? ucfirst( $value );
			break;
		case 'ty':
			$label = ukfd_type_options()[ $value ] ?? ucfirst( $value );
			break;
		case 'tk':
			$label = ukfd_ticket_options()[ $value ] ?? ucfirst( $value );
			break;
		case 'yes':
			$label = ( 'lx' === $value && defined( 'UKFD_LX_LABEL' ) ) ? UKFD_LX_LABEL : ( ( function_exists( 'ukfd_fs_toggle_label' ) && 'lx' !== $value ) ? ukfd_fs_toggle_label( $value ) : ucfirst( $value ) );
			if ( 'night' === $value ) {
				$label = 'Night fishing';
			}
			break;
		case 'fac':
			$label = ukfd_fac_options()[ $value ] ?? ucfirst( $value );
			break;
		case 'acc':
			$label = ukfd_acc_map()[ $value ][0] ?? ucfirst( $value );
			break;
		case 'nm':
			$label = 'Near me';
			break;
	}
	return array( 'key' => $kind . ':' . $value, 'label' => $label, 'drop' => array( $phrase ) );
}

/** Add $row to $chips, merging the drop phrases when the same filter was typed twice ("toilets" and "loos"). */
function ukfd_ps_chip_add( &$chips, $row ) {
	foreach ( $chips as $i => $c ) {
		if ( $c['key'] === $row['key'] ) {
			$chips[ $i ]['drop'] = array_merge( $c['drop'], $row['drop'] );
			return;
		}
	}
	$chips[] = $row;
}

/** Words of the town, county and nearest-town fields of every venue (one query per request): typed words that are part of a place we list stay a keyword. */
function ukfd_ps_place_words() {
	static $w = null;
	if ( null === $w ) {
		global $wpdb;
		$w = array();
		foreach ( (array) $wpdb->get_results( 'SELECT DISTINCT city, region, nearest_town FROM ' . ukfd_table() . " WHERE post_status = 'publish'", ARRAY_N ) as $row ) {
			foreach ( $row as $cell ) {
				foreach ( explode( ' ', ukfd_fz_norm( (string) $cell ) ) as $t ) {
					if ( '' !== $t ) {
						$w[ $t ] = true;
					}
				}
			}
		}
	}
	return $w;
}

/** True when $word is part of a venue, club or lake name, or of a town or county we list (so it may be searched as a keyword). */
function ukfd_ps_in_names( $word ) {
	if ( ! function_exists( 'ukfd_sp_vdata' ) ) {
		return false;
	}
	if ( strlen( $word ) >= 2 && isset( ukfd_ps_place_words()[ $word ] ) ) {
		return true;
	}
	if ( strlen( $word ) < 3 ) {
		return false;
	}
	$pad = ' ' . $word . ' ';
	foreach ( ukfd_sp_vdata()['rn'] as $rn ) {
		if ( false !== strpos( $rn, $pad ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Split the leftover words of a structured query into: noise (dropped quietly), venue-name words (kept as the keyword)
 * and "not understood" words. Returns array( keyword words, not-understood words ).
 */
function ukfd_ps_leftover( $kw ) {
	$keep = array();
	$dnu  = array();
	$nz   = ukfd_ps_noise();
	foreach ( $kw as $w ) {
		if ( isset( $nz[ $w ] ) ) {
			continue;
		}
		if ( ukfd_ps_in_names( $w ) ) {
			$keep[] = $w;
		} else {
			$dnu[] = $w;
		}
	}
	return array( $keep, $dnu );
}

/** Remove one phrase (normalised words) from a normalised query, whole words only. */
function ukfd_ps_without( $n, $phrases ) {
	$s = ' ' . $n . ' ';
	foreach ( $phrases as $p ) {
		$s = preg_replace( '/\s' . preg_quote( $p, '/' ) . '(?=\s)/', ' ', $s, 1 );
	}
	return trim( preg_replace( '/\s+/', ' ', $s ) );
}

/** Label for the place chip. */
function ukfd_ps_place_label( $x ) {
	$p = $x['place'] ?? null;
	if ( ! $p ) {
		return ! empty( $x['nm'] ) ? 'Near me' : '';
	}
	if ( 'country' === $p['type'] ) {
		return 'In ' . $p['label'];
	}
	if ( 'county' === $p['type'] ) {
		return 'In ' . $p['label'];
	}
	if ( isset( $p['lat'] ) ) {
		return 'Within ' . (int) ( $p['dist'] ?? 25 ) . ' miles of ' . $p['label'];
	}
	return 'Near ' . $p['label'];
}

/** The chips as data: array of array( label, drop phrases ) including the place. */
function ukfd_ps_chip_rows( $x ) {
	$rows = array();
	if ( ! $x ) {
		return $rows;
	}
	if ( ! empty( $x['place'] ) || ! empty( $x['nm'] ) ) {
		$rows[] = array( 'label' => ukfd_ps_place_label( $x ), 'drop' => (array) ( $x['place_drop'] ?? array() ), 'key' => 'place' );
	}
	foreach ( (array) ( $x['chips'] ?? array() ) as $c ) {
		if ( 'dist' === $c['key'] ) {
			continue; // shown inside the place chip
		}
		if ( 'maxp' === $c['key'] ) {
			$c['label'] = 'Day ticket £' . (int) $c['maxp'] . ' or less';
		} elseif ( 'le10' === $c['key'] ) {
			$c['label'] = function_exists( 'ukfd_fs_toggle_label' ) ? ukfd_fs_toggle_label( 'le10' ) : '£10 or less day ticket';
		}
		if ( '' !== $c['label'] ) {
			$rows[] = $c;
		}
	}
	return $rows;
}

/**
 * Removable chips for the /?s= page. Each chip links to the same page with the words behind it taken out of the query.
 * Returns '' when there is nothing understood.
 */
function ukfd_ps_chips_html( $q, $x ) {
	$rows = ukfd_ps_chip_rows( $x );
	if ( ! $rows ) {
		return '';
	}
	$n   = ukfd_fz_norm( $q );
	$out = '';
	foreach ( $rows as $r ) {
		$rest = ukfd_ps_without( $n, (array) $r['drop'] );
		$url  = add_query_arg( 's', rawurlencode( $rest ), home_url( '/' ) );
		$out .= '<a class="uf-achip" href="' . esc_url( $url ) . '">' . esc_html( $r['label'] ) . '<span class="uf-sr"> – remove this</span><span class="x" aria-hidden="true">×</span></a>';
	}
	return '<div class="uf-ps"><p class="uf-ps-h">We understood:</p><div class="uf-achips" aria-label="What we understood from your search" role="group">' . $out . '</div>' . ukfd_ps_dnu_html( $x ) . '</div>';
}

/** "Didn't understand: x, y." with a way to search those words as a keyword. Escaped here; '' when nothing was left over. */
function ukfd_ps_dnu_html( $x ) {
	$d = array_values( array_filter( (array) ( $x['dnu'] ?? array() ) ) );
	if ( ! $d ) {
		return '';
	}
	$txt = implode( ' ', $d );
	return '<p class="uf-ps-dnu" role="status"><b>Didn’t understand:</b> ' . esc_html( implode( ', ', $d ) ) . '. Showing results without ' . ( count( $d ) > 1 ? 'those words' : 'that word' ) . '. <a href="' . esc_url( add_query_arg( 's', rawurlencode( $txt ), home_url( '/' ) ) ) . '">Search for “' . esc_html( $txt ) . '” as a keyword</a></p>';
}

/** Small stylesheet, printed once with the first chips block. */
add_action( 'wp_head', function () {
	if ( ! ukfd_ps_on() ) {
		return;
	}
	echo '<style id="ukfd-ps-css">.uf-ps{margin:10px 0 12px}.uf-ps-h{margin:0 0 4px;font-weight:700}.uf-ps-dnu{background:#fff6dc;color:#2a2010;border-radius:12px;padding:8px 12px;margin:8px 0;line-height:1.45}.uf-ps-dnu a{color:var(--uf-green,#2f7a4a);font-weight:700;text-decoration:underline;text-underline-offset:2px;text-decoration-thickness:1px;display:inline-flex;align-items:center;min-height:44px}</style>' . "\n";
}, 40 );
