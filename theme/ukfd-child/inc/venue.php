<?php
/**
 * Venue detail page (single gd_place): data, SEO (title, description, JSON-LD) and the ukfd/venue block.
 * Only stored facts are shown. Admin-only fields (venue_id, pin_source, coords_source, data_gaps, source_urls,
 * source_type, source_official) are never printed; pin_source and source_type only choose a caption / label.
 */
defined( 'ABSPATH' ) || exit;

function ukfd_is_venue() {
	return is_singular( 'gd_place' );
}

function ukfd_venue_row( $id = 0 ) {
	static $cache = array();
	global $wpdb;
	$id = $id ? (int) $id : (int) get_queried_object_id();
	if ( ! isset( $cache[ $id ] ) ) {
		$cache[ $id ] = ukfd_agg_row( $wpdb->get_row( $wpdb->prepare( 'SELECT d.*, p.post_content, p.post_title AS title, p.post_status AS pstatus FROM ' . ukfd_table() . " d JOIN {$wpdb->posts} p ON p.ID = d.post_id WHERE d.post_id = %d", $id ), ARRAY_A ) );
	}
	return $cache[ $id ];
}

/**
 * 1.5.63: format-only URL check for links we print. ukfd_url_ok() does a live DNS lookup and rejects
 * hosts that resolve to private/reserved IPs, so behind a proxy/fake-IP DNS it failed for every venue and hid
 * every Official website link (and cost a DNS lookup per link per page view). We never fetch these URLs.
 */
function ukfd_url_ok( $u ) {
	$u = trim( (string) $u );
	if ( '' === $u || strlen( $u ) > 2000 || ! preg_match( '#^https?://#i', $u ) || preg_match( '/\s/', $u ) ) {
		return false;
	}
	$h = wp_parse_url( $u, PHP_URL_HOST );
	return is_string( $h ) && (bool) preg_match( '/^([a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,}$/i', $h );
}

function ukfd_has( $v ) {
	return null !== $v && '' !== trim( (string) $v );
}
function ukfd_date( $s ) {
	$t = strtotime( (string) $s );
	return $t ? wp_date( 'j M Y', $t, new DateTimeZone( 'Europe/London' ) ) : '';
}
function ukfd_venue_source( $r ) {
	$m = array( 'official_fishery' => 'official website', 'official_club' => 'club website', 'official_council' => 'council website', 'official_crt' => 'Canal & River Trust website' );
	if ( false !== strpos( (string) ( $r['source_urls'] ?? '' ), 'daera-ni.gov.uk' ) && 0 === strpos( trim( (string) $r['source_urls'] ), 'https://www.daera-ni.gov.uk' ) ) {
		return 'DAERA (NI government) website'; // 1.5.55: DAERA is a government department, not a council
	}
	return $m[ $r['source_type'] ?? '' ] ?? '';
}
function ukfd_domain( $url ) {
	$h = wp_parse_url( $url, PHP_URL_HOST );
	return $h ? preg_replace( '/^www\./', '', $h ) : '';
}
/**
 * 1.6.69.10: true when a "Not yet listed" field is already covered by other text shown on the venue page
 * (for example bait, tackle or close-season wording inside Key rules).
 */
function ukfd_gap_already_shown( $gap, $text ) {
	$t = strtolower( trim( wp_strip_all_tags( html_entity_decode( (string) $text, ENT_QUOTES, 'UTF-8' ) ) ) );
	if ( '' === $t ) {
		return false;
	}
	$gap = strtolower( trim( (string) $gap ) );
	switch ( $gap ) {
		case 'bait rules':
			return (bool) preg_match( '/\b(bait|boilies?|pellets?|particles?|pop-?ups?|tiger nuts?|sweetcorn|maggots?)\b/i', $t );
		case 'tackle rules':
			return (bool) preg_match( '/\b(hooks?|leadcore|leaders?|braid(?:ed)?|rig tubing|barbed|barbless|hooklinks?|hooklengths?|mainline)\b/i', $t );
		case 'close season':
			return (bool) preg_match( '/\b(close[d]? season|pike season|close-season|open season|season from)\b/i', $t );
	}
	return false !== strpos( $t, $gap );
}

/** Basic listing whose official source names no species (data_gaps "species not stated"): shown as "Species not yet listed". */
function ukfd_species_not_listed( $r ) {
	return '' === trim( (string) ( $r['species'] ?? '' ) ) && '' === trim( (string) ( $r['species_tags'] ?? '' ) ) && false !== stripos( (string) ( $r['data_gaps'] ?? '' ), 'species not stated' );
}
function ukfd_venue_species( $r ) {
	$src = ukfd_has( $r['species_tags'] ) ? $r['species_tags'] : $r['species'];
	$out = ukfd_species_list( $src );
	// 1.5.45 (REVIEW-1544 NICE-7): plain "Carp" is a filter tag; when named carp types are listed it only repeats them.
	$l = explode( ', ', $out );
	if ( preg_grep( '/^(?:common|mirror|ghost|f1|grass|koi|leather|linear)\s+carp$/i', $l ) ) {
		$l   = array_values( array_filter( $l, function ( $x ) { return 0 !== strcasecmp( $x, 'carp' ); } ) );
		$out = implode( ', ', $l );
	}
	return $out;
}
/**
 * 1.5.68: day-price fields that hold something other than a day ticket, so titles, "Day from", cards, the cheapest sort
 * and the £10 filter never call them a day ticket (the price still shows in Key facts under its own label, ukfd_venue_prices()).
 * Straid (1399): day_per_angler = "Discovery Lake family session (90 min)" £30, families/groups only, pre-book; the official
 * Facilities & Prices page (re-read 8 Oct 2026) sells no day tickets (Main Lake and Horsetail are annual tickets only).
 */
function ukfd_not_day_ticket_fields() {
	return array(
		1399 => array( 'day_per_angler' ),
		591  => array( 'day_per_angler', 'day_1rod', 'day_2rod', 'day_3rod' ), // 1.6.69.8: Grooby's Pit — park-guest fishing, not a public day ticket
	);
}
/** 1.6.69.8: Grooby's Pit (591) — fishing is for park guests, not a public day ticket. */
function ukfd_is_guest_fishing( $r ) {
	return 591 === (int) ( $r['post_id'] ?? 0 );
}
/** Lowest stored guest-fishing price for 591, even though those fields are not public day tickets. */
function ukfd_guest_fishing_min( $r ) {
	if ( ! ukfd_is_guest_fishing( $r ) ) {
		return null;
	}
	$v = array();
	foreach ( array( 'day_per_angler', 'day_1rod', 'day_2rod', 'day_3rod' ) as $k ) {
		if ( is_numeric( $r[ $k ] ?? '' ) && (float) $r[ $k ] > 0 ) {
			$v[] = (float) $r[ $k ];
		}
	}
	return $v ? min( $v ) : null;
}
function ukfd_is_day_ticket_field( $r, $k ) {
	return ! in_array( $k, ukfd_not_day_ticket_fields()[ (int) ( $r['post_id'] ?? 0 ) ] ?? array(), true );
}
/** SQL: the day-price column, or 0 where that field is not a day ticket for the venue (ukfd_not_day_ticket_fields()). */
function ukfd_day_col_sql( $t, $k ) {
	$ids = array();
	foreach ( ukfd_not_day_ticket_fields() as $pid => $fields ) {
		if ( in_array( $k, $fields, true ) ) {
			$ids[] = (int) $pid;
		}
	}
	return $ids ? "IF({$t}.post_id IN (" . implode( ',', $ids ) . "), 0, {$t}.{$k})" : "{$t}.{$k}";
}

function ukfd_min_day( $r ) {
	if ( function_exists( 'ukfd_is_daera_pae' ) && ukfd_is_daera_pae( $r ) ) {
		return null; // 1.5.55: a DAERA 3-day permit is not a day ticket (ukfd_daera_permit())
	}
	$v = array();
	foreach ( array( 'day_per_angler', 'day_1rod', 'day_2rod', 'day_3rod' ) as $k ) {
		if ( is_numeric( $r[ $k ] ?? '' ) && (float) $r[ $k ] > 0 && ukfd_is_day_ticket_field( $r, $k ) ) {
			$v[] = (float) $r[ $k ];
		}
	}
	return $v ? min( $v ) : null;
}
/** 1.5.55: the DAERA 3-day permit price (day_per_angler on a DAERA Public Angling Estate water), or null. */
function ukfd_daera_permit( $r ) {
	return ( ukfd_is_daera_pae( $r ) && is_numeric( $r['day_per_angler'] ?? '' ) && (float) $r['day_per_angler'] > 0 ) ? (float) $r['day_per_angler'] : null;
}
function ukfd_night_price( $r ) {
	if ( ! ukfd_night_ok( $r ) ) {
		return null; // 1.5.98
	}
	foreach ( array( 'night_24h' => '24h', 'night_session' => 'night', 'night_48h' => '48h' ) as $k => $lab ) {
		if ( ukfd_gbp( $r[ $k ] ) ) {
			return array( ukfd_gbp( $r[ $k ] ), $lab );
		}
	}
	return null;
}

/** 1.6.62: rod wording for a per-angler day price, from the venue's own price page (Chiddingstone: "£10 per person, up to 2 rods"). '' = none. */
function ukfd_rod_note( $r ) {
	$m = array( 952 => 'up to 2 rods' );
	return $m[ (int) ( $r['post_id'] ?? 0 ) ] ?? '';
}

/** Members-only: booking_type, or a syndicate / residents / membership-closed status. */
function ukfd_is_members_only( $r ) {
	if ( function_exists( 'ukfd_membership_status' ) && ukfd_membership_status( $r ) ) {
		return true;
	}
	return 'members_only' === ( $r['booking_type'] ?? '' );
}

/**
 * Day-ticket label for venue cards. Keeps "from" and "(per angler)" / "(1 rod)" notes
 * from ukfd_price_rows(). Empty when there is no day price, or the water is members-only.
 */
function ukfd_card_day_price( $r ) {
	if ( ukfd_is_members_only( $r ) || ! function_exists( 'ukfd_price_rows' ) ) {
		return '';
	}
	foreach ( ukfd_price_rows( $r ) as $row ) {
		if ( 'Day ticket' === $row[0] || 'Guest fishing' === $row[0] ) { // 1.6.69.8
			return $row[0] . ' ' . trim( wp_strip_all_tags( $row[1] ) );
		}
	}
	return '';
}

/** Price table rows from the numeric price fields: array( label, £value, group ). */
function ukfd_venue_prices( $r ) {
	$f    = array(
		'day_per_angler'        => array( 'Day ticket (per angler)', 'Day' ),
		'day_1rod'              => array( 'Day ticket, 1 rod', 'Day' ),
		'day_2rod'              => array( 'Day ticket, 2 rods', 'Day' ),
		'day_3rod'              => array( 'Day ticket, 3 rods', 'Day' ),
		'half_day'              => array( 'Half day', 'Day' ),
		'concession_price'      => array( 'Concession ticket', 'Day' ),
		'guest_ticket'          => array( 'Guest ticket', 'Day' ),
		'night_session'         => array( 'Night session', 'Night' ),
		'night_24h'             => array( '24 hours', 'Night' ),
		'night_48h'             => array( '48 hours', 'Night' ),
		'season_ticket'         => array( 'Season ticket', 'Season' ),
		'membership_adult'      => array( 'Membership, adult', 'Club' ),
		'membership_junior'     => array( 'Membership, junior', 'Club' ),
		'membership_concession' => array( 'Membership, concession', 'Club' ),
		'joining_fee'           => array( 'Joining fee', 'Club' ),
	);
	// 1.5.45 (REVIEW-1544 SHOULD-3): official wording where the club's page was read (post ID => field => label).
	// Earl of Harrington AC tickets--outlets.html (read 6 Oct 2026): "Junior Day Ticket (age 12 - 16 years) £1.00";
	// its 65+/disabled concession is a season rate, not a £1 day ticket.
	$lbl = array(
		641  => array( 'concession_price' => 'Junior day ticket (12–16)' ),
		742  => array( 'concession_price' => 'Father and son (under 16)' ), // 1.6.64: owner-reported 4 Nov 2026 (Damon approved)
		1183 => array( 'concession_price' => 'Junior day ticket (12–16)' ),
		1184 => array( 'concession_price' => 'Junior day ticket (12–16)' ),
		// 1.5.46 (TROUT-RESERVOIRS): Sutton Bingham (Wessex Water page, read 6 Oct 2026) sells trout and coarse tickets side by side.
		952  => array( 'day_per_angler' => 'Day ticket (up to 2 rods)' ), // 1.6.62
		1215 => array( 'day_per_angler' => 'Trout day ticket (5 fish)', 'concession_price' => 'Trout concession day', 'day_1rod' => 'Coarse day ticket, 1 rod', 'day_2rod' => 'Coarse day ticket, 2 rods', 'season_ticket' => 'Trout season (100 fish)' ),
		// 1.5.59 REVIEW-1557: Straid Fishery Facilities & Prices (straidfishery.com, read 7 Oct 2026).
		1399 => array(
			'season_ticket'    => 'Main Lake annual, boat and bank',
			'membership_adult' => 'Horsetail Retreat annual',
			'day_per_angler'   => 'Discovery Lake family session (90 min)',
		),
		// 1.6.69.8: Grooby's Pit official touring-prices page — guest/park fishing, not a public day ticket.
		591  => array(
			'day_per_angler' => 'Guest fishing',
			'day_1rod'       => 'Guest fishing, 1 rod',
			'day_2rod'       => 'Guest fishing, 2 rods',
			'day_3rod'       => 'Guest fishing, 3 rods',
		),
	);
	$pid  = (int) ( $r['post_id'] ?? 0 );
	if ( ukfd_is_daera_pae( $r ) ) {
		// 1.5.55: DAERA Public Angling Estate (nidirect permit prices, read 7 Oct 2026). Labels exactly as approved:
		// "3-day permit £6"; the season permit shown as the membership-style price.
		$f['day_per_angler']        = array( '3-day permit', 'Permit' );
		$f['membership_adult']      = array( 'Season permit (19–59)', 'SeasonPermit' );
		$f['membership_junior']     = array( 'Season permit, under 19', 'SeasonPermit' );
		$f['membership_concession'] = array( 'Season permit, 60+ and disability', 'SeasonPermit' );
	}
	$rows = array();
	foreach ( $f as $k => $d ) {
		if ( ukfd_gbp( $r[ $k ] ?? null ) && ( 'Night' !== $d[1] || ukfd_night_ok( $r ) ) ) { // 1.5.98
			$rows[] = array( $lbl[ $pid ][ $k ] ?? $d[0], ukfd_gbp( $r[ $k ] ), $d[1], $k );
		}
	}
	// 1.5.59: Straid Main Lake bank-only annual (£270) — no second season field; official Facilities & Prices.
	if ( 1399 === $pid ) {
		$ins = array();
		foreach ( $rows as $row ) {
			$ins[] = $row;
			if ( 'season_ticket' === ( $row[3] ?? '' ) ) {
				$ins[] = array( 'Main Lake annual, bank only', ukfd_gbp( 270 ), 'Season', 'straid_bank_only' );
			}
		}
		$rows = $ins;
	}
	if ( ukfd_ni_licence_area( $r ) ) { // 1.5.55: the separate Northern Ireland rod licence, with its own heading
		foreach ( ukfd_ni_licence_rows( $r ) as $x ) {
			$rows[] = array( $x[0], $x[1], 'NILicence', $x[2] );
		}
	}
	// 1.5.4: on members-only waters with no real day ticket, the guest price gets its own "Guest ticket (with a member)" heading.
	$day = array_filter( $rows, function ( $x ) { return 'Day' === $x[2]; } );
	if ( 'members_only' === ( $r['booking_type'] ?? '' ) && 1 === count( $day ) && 'guest_ticket' === reset( $day )[3] ) {
		foreach ( $rows as $i => $x ) {
			if ( 'guest_ticket' === $x[3] ) {
				$rows[ $i ][2] = 'Guest';
			}
		}
	}
	// 1.6.69.8: Grooby's Pit guest/park fishing sits under "Guest fishing", not "Day tickets".
	if ( ukfd_is_guest_fishing( $r ) ) {
		foreach ( $rows as $i => $x ) {
			if ( in_array( $x[3] ?? '', array( 'day_per_angler', 'day_1rod', 'day_2rod', 'day_3rod' ), true ) ) {
				$rows[ $i ][2] = 'GuestFishing';
			}
		}
	}
	return $rows;
}

/** Sentences from stored text that report a closure (quoted as stored, never rewritten). */
function ukfd_venue_closures( $r ) {
	$out = array();
	foreach ( array( 'post_content', 'price_notes', 'open_hours' ) as $k ) {
		$t = wp_strip_all_tags( (string) ( $r[ $k ] ?? '' ) ); // 1.6.21: rows without post_content no longer log a warning
		foreach ( preg_split( '/(?<=[.;])\s+/u', $t ) as $s ) {
			if ( preg_match( '/\b(?:closed\s+(?:for|until)\s+(?:20\d\d|further notice|day tickets)|(?:fishing|fishery|lake|lakes) (?:is |are )?suspended until further notice|temporarily closed|permanently closed|no longer (?:open|operat)|^(?:all\s+)?(?:fishing|the fishery|fishery|the venue|venue|the site|site)\s+(?:is\s+|are\s+)?currently\s+closed\b(?!\s+(?:to|on|for)\b)|\b(?!(?:the|a|one|each|every|this|that|any)\s)\w[\w\'’]*\s+(?:lake|pool|pond)\s+(?:is\s+)?currently\s+closed\b(?!\s+(?:to|on)\b))/i', $s ) // 1.5.14; 1.5.15: named lake "currently closed" (e.g. "Tench Lake is currently closed"): "Fishing currently closed" (whole venue, sentence start only)
				&& ! preg_match( '/membership|waiting list|season ticket|also has/i', $s ) ) {
				// 1.5.15: a listing for one named water ("Birkenhead Park Lower Lake") does not carry a "currently closed" notice about a different named water.
				if ( preg_match( '/\b(\w+)\s+(?:lake|pool|pond)\s+(?:is\s+)?currently\s+closed\b/i', $s, $cm )
					&& preg_match( '/\b(\w+)\s+(?:Lake|Pool|Pond)\b/', (string) ( $r['post_title'] ?? get_the_title( (int) ( $r['post_id'] ?? 0 ) ) ), $tm )
					&& 0 !== strcasecmp( $cm[1], $tm[1] ) ) {
					continue;
				}
				$out[] = rtrim( trim( $s ), ';' );
			}
		}
	}
	return array_values( array_unique( $out ) );
}

/**
 * Closure summary built from the stored closure sentences (never reworded beyond dropping "is/are"):
 *  chip  – the source's own words, e.g. "All fishing suspended until further notice", "Top Lake closed for 2026-27".
 *  scope – 'full' when the whole venue (or its only lake, or all fishing) is closed and it is not conditional;
 *          'partial' for one named lake, "all day fishing lakes" (other lakes may still open), or "during high temperatures".
 *  from  – Y-m-d when the notice gives a start date ("from 27 August 2026"), else the last-checked date for full closures.
 */
function ukfd_closure_info( $r ) {
	static $cache = array();
	$key = (int) ( $r['post_id'] ?? 0 );
	if ( $key && isset( $cache[ $key ] ) ) {
		return $cache[ $key ];
	}
	$sent = ukfd_venue_closures( $r );
	$info = null;
	if ( $sent ) {
		$s    = $sent[0];
		$chip = '';
		$subj = '';
		$qual = '';
		if ( preg_match( '/\b((?i:all\s+)?(?i:day fishing lakes|fishing)|(?:[Tt]he\s+)?[A-Z][\w\'’]*(?:\s+[A-Z][\w\'’]*)*\s+(?:Lake|Pool|Pond)|(?i:the\s+)?(?i:lake|lakes|pools?|ponds?|fishery|venue|site))\s+(?i:is|are|was|were|has been|have been)\s+((?i:temporarily|permanently|currently)\s+)?((?i:closed|suspended))((?:\s+(?i:for|until|during)\s+[^.,;()]+?)?)(?=\s+(?i:due|because)\b|\s*[.,;()]|$)/u', $s, $m ) ) {
			$subj = preg_replace( '/^the\s+/i', '', trim( $m[1] ) );
			$qual = trim( $m[4] );
			$chip = ukfd_ucfirst( trim( preg_replace( '/\s+/', ' ', $subj . ' ' . trim( $m[2] ) . ' ' . strtolower( $m[3] ) . ' ' . $qual ) ) );
		} elseif ( preg_match( '/\b((?i:front|back|top|bottom|middle|upper|lower|main|old|new|small|big)\s+(?i:lake|pool|pond))\s+(?:(?i:is)\s+)?(?i:currently)\s+(?i:closed)((?:\s+(?i:for|until|during)\s+[^.,;()]+?)?)(?=\s*[.,;()]|$)/u', $s, $m ) ) {
			// 1.5.15 (PARTIAL-CLOSURE): "back pond currently closed for maintenance" – one lake of several, so a partial notice.
			$subj = trim( $m[1] );
			$qual = trim( $m[2] );
			$chip = ukfd_ucfirst( trim( strtolower( $subj ) . ' currently closed ' . $qual ) );
		} elseif ( preg_match( '/^((?i:all\s+)?(?i:fishing|fishery|venue|site)|(?i:the)\s+(?i:fishery|venue|site))\s+(?:(?i:is|are)\s+)?(?i:currently)\s+(?i:closed)\b/u', $s, $m ) ) {
			// 1.5.14 (CLOSED-BANNER): "Fishing currently closed" – whole-venue closure worded without "is"/"until".
			$subj = preg_replace( '/^the\s+/i', '', trim( $m[1] ) );
			$chip = ukfd_ucfirst( strtolower( $subj ) . ' currently closed' );
		} elseif ( preg_match( '/\b(closed\s+(?:for|until)\s+(?:20\d\d(?:-\d\d)?|further notice|day tickets)|temporarily closed|permanently closed|no longer (?:open|operating))/i', $s, $m ) ) {
			$chip = ukfd_ucfirst( strtolower( $m[1] ) );
		}
		if ( '' === $chip ) {
			$chip = 'Closure notice';
		}
		$single = ! is_numeric( $r['lake_count'] ?? '' ) || (int) $r['lake_count'] <= 1;
		$full   = preg_match( '/permanently|no longer/i', $chip )
			|| ( preg_match( '/^(?:all fishing|fishing|fishery|venue|site)$/i', $subj ) && ! preg_match( '/^during/i', $qual ) )
			|| ( preg_match( '/^(?:lake|pond)$/i', $subj ) && $single && ! preg_match( '/^during/i', $qual ) );
		$from = '';
		if ( preg_match( '/\bfrom\s+(\d{1,2}\s+(?:January|February|March|April|May|June|July|August|September|October|November|December)\s+20\d\d)/i', implode( ' ', $sent ), $dm ) ) {
			$t    = strtotime( $dm[1] );
			$from = $t ? gmdate( 'Y-m-d', $t ) : '';
		}
		if ( ! $from && $full && preg_match( '/\bchecked\s+(\d{1,2}\s+(?:January|February|March|April|May|June|July|August|September|October|November|December)\s+20\d\d)/i', implode( ' ', $sent ), $dm ) ) {
			$t    = strtotime( $dm[1] );
			$from = $t ? gmdate( 'Y-m-d', $t ) : '';
		}
		if ( ! $from && $full && ukfd_has( $r['last_checked'] ?? '' ) ) {
			$t    = strtotime( $r['last_checked'] );
			$from = $t ? gmdate( 'Y-m-d', $t ) : '';
		}
		$info = array( 'scope' => $full ? 'full' : 'partial', 'chip' => $chip, 'sentences' => $sent, 'from' => $from );
	}
	if ( $key ) {
		$cache[ $key ] = $info;
	}
	return $info;
}
/** Lower-case the first word only when it is a common word ("All fishing…" -> "all fishing…", "Top Lake…" unchanged). */
function ukfd_closure_lc( $chip ) {
	return preg_match( '/^(?:All|Lake|Lakes|Pool|Pools|Pond|Fishing|Fishery|Closed|Temporarily|Permanently|Venue|Site)\b/', $chip ) ? lcfirst( $chip ) : $chip;
}
/** Red closure chip for cards and the venue header ('' when no closure). */
function ukfd_closure_chip( $r ) {
	$ci = ukfd_closure_info( $r );
	return $ci ? '<span class="uf-chip x">' . ukfd_icon( 'close' ) . esc_html( $ci['chip'] ) . '</span>' : '';
}

/**
 * Nearby venues (1.6.15 SEO internal links): the $n closest by pin, trout fisheries and hidden trout venues left out,
 * commercial fisheries first (Damon's commercial-first rule), then the rest, each group by distance.
 * Candidates are the 15 closest so a far-away commercial never jumps a much closer water.
 */
function ukfd_venue_land( $r ) {
	$c = strtolower( trim( (string) ( $r['country'] ?? '' ) ) );
	if ( 'northern ireland' === $c ) {
		return 'NI';
	}
	if ( in_array( $c, array( 'england', 'scotland', 'wales' ), true ) ) {
		return 'GB';
	}
	return '';
}

function ukfd_venue_nearby( $r, $n = 6, &$dropped_cross_sea = null ) {
	global $wpdb;
	$dropped_cross_sea = false;
	if ( ! is_numeric( $r['latitude'] ) ) {
		return array();
	}
	$la   = (float) $r['latitude'];
	$lo   = (float) $r['longitude'];
	$skip = function_exists( 'ukfd_ix_trout_ids' ) ? array_map( 'intval', ukfd_ix_trout_ids() ) : array();
	$skip[] = (int) $r['post_id'];
	// Fetch a wider distance pool so a GB/NI filter can still fill the usual window.
	$sql  = $wpdb->prepare(
		'SELECT d.*, p.post_content, ( 3958.8 * 2 * ASIN( SQRT( POWER( SIN( RADIANS( d.latitude - %f ) / 2 ), 2 ) + COS( RADIANS( %f ) ) * COS( RADIANS( d.latitude ) ) * POWER( SIN( RADIANS( d.longitude - %f ) / 2 ), 2 ) ) ) ) AS mi FROM ' . ukfd_join() . " WHERE d.post_id NOT IN (" . implode( ',', $skip ) . ") AND d.latitude <> '' AND NOT " . ukfd_trout_only_sql( 'd' ) . " ORDER BY mi ASC LIMIT %d",
		$la, $la, $lo, max( 40, (int) $n * 6 )
	);
	$rows = (array) $wpdb->get_results( $sql, ARRAY_A );
	$land = ukfd_venue_land( $r );
	if ( $land ) {
		$same = array();
		foreach ( $rows as $x ) {
			$xl = ukfd_venue_land( $x );
			if ( '' === $xl || $xl === $land ) {
				$same[] = $x;
			}
		}
		// Leave waters across the Irish Sea out when at least 3 venues sit on the same side.
		if ( count( $same ) >= 3 && count( $same ) < count( $rows ) ) {
			$dropped_cross_sea = true;
			$rows = $same;
		}
	}
	// Same distance window as before, so commercial-first does not reach much farther.
	$rows = array_slice( $rows, 0, max( 15, (int) $n ) );
	if ( function_exists( 'ukfd_is_commercial_first' ) ) {
		$i = 0;
		foreach ( $rows as &$x ) {
			$x['_o'] = $i++;
		}
		unset( $x );
		usort( $rows, function ( $a, $b ) {
			$ca = ukfd_is_commercial_first( $a['post_id'] ) ? 0 : 1;
			$cb = ukfd_is_commercial_first( $b['post_id'] ) ? 0 : 1;
			return $ca === $cb ? $a['_o'] <=> $b['_o'] : $ca <=> $cb;
		} );
	}
	return array_slice( $rows, 0, $n );
}

/** 1.6.15: "More carp fishing in {town} / {county}" links under Nearby venues (only pages that exist). */
function ukfd_venue_area_links( $r ) {
	$out    = array();
	$county = trim( (string) ( $r['county'] ?? '' ) );
	if ( '' === $county ) {
		$county = trim( (string) ( $r['region'] ?? '' ) ); // 1.6.31: county field blank, the location's region is the county page
	}
	$parts  = array_values( array_filter( array_map( 'trim', explode( ',', (string) ( $r['city'] ?? '' ) ) ), 'strlen' ) );
	$town   = $parts ? end( $parts ) : '';
	if ( '' !== $town && function_exists( 'ukfd_town_url' ) ) {
		// 1.6.31: the town page is GeoDirectory's location (city + region); "Village, Town" is one town page.
		$full = trim( (string) ( $r['city'] ?? '' ) );
		$reg  = trim( (string) ( $r['region'] ?? '' ) );
		$u    = '';
		foreach ( array_unique( array( $town . '|' . $county, $town . '|' . $reg, $full . '|' . $reg, $full . '|' . $county ) ) as $try ) {
			list( $tt, $tc ) = explode( '|', $try, 2 );
			if ( '' === $tt || '' === $tc ) {
				continue;
			}
			$u = function_exists( 'ukfd_s42_town_url' ) ? ukfd_s42_town_url( $r['country'] ?? '', $tc, $tt ) : ukfd_town_url( $tt, $tc ); // 1.6.42: indexable town pages only
			if ( $u && false !== strpos( $u, '/location/' ) ) {
				$town = $tt;
				break;
			}
		}
		if ( $u && false !== strpos( $u, '/location/' ) ) {
			$out[] = '<a href="' . esc_url( $u ) . '">Fishing near ' . esc_html( $town ) . '</a>';
		}
	}
	if ( '' !== $county ) {
		$u = ukfd_county_url( $county, $r['country'] ?? '' );
		if ( $u && false !== strpos( $u, '/location/' ) ) {
			$out[] = '<a href="' . esc_url( $u ) . '">All venues in ' . esc_html( $county ) . '</a>';
		}
	}
	return $out ? '<p class="uf-arealinks"><b>More fishing:</b> ' . implode( ' · ', $out ) . '</p>' : '';
}

function ukfd_directions_url( $r ) {
	// 1.5.51: only to a confirmed pin (official map / official postcode / grid ref ...); none for approximate OSM pins.
	// ukfd.js swaps this for maps.apple.com on Apple devices.
	if ( ! ukfd_pin_confirmed( $r ) ) {
		return '';
	}
	$dest = round( (float) $r['latitude'], 6 ) . ',' . round( (float) $r['longitude'], 6 );
	return 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode( $dest );
}
function ukfd_tel( $p ) {
	$d = preg_replace( '/[^\d+]/', '', (string) $p );
	return strlen( $d ) >= 9 ? 'tel:' . $d : '';
}

/** UK phone number in the usual spaced format ("07759 129800", "0121 234 5678", "020 7946 0000", "01865 123456"); anything else as stored. */
function ukfd_phone_display( $p ) {
	$raw = trim( (string) $p );
	$d   = preg_replace( '/\D/', '', preg_replace( '/^\s*\+44\s*\(?0?\)?/', '0', $raw ) );
	if ( ! preg_match( '/^[\d\s()+-]+$/', $raw ) || 11 !== strlen( $d ) || '0' !== $d[0] ) {
		return $raw;
	}
	if ( preg_match( '/^(02\d)(\d{4})(\d{4})$/', $d, $m ) || preg_match( '/^(01\d1|011\d|0[389]\d\d)(\d{3})(\d{4})$/', $d, $m ) ) {
		return $m[1] . ' ' . $m[2] . ' ' . $m[3];
	}
	return substr( $d, 0, 5 ) . ' ' . substr( $d, 5 ); // mobiles (07) and 5-digit area codes
}

/* ---------- SEO ---------- */
function ukfd_venue_title() {
	$r = ukfd_venue_row();
	return $r ? ukfd_venue_title_for( $r ) : '';
}

/**
 * Venue <title> (1.5.22, approved by Damon 1 Oct 2026): "{Name}, {town} | {one key fact}", plus " | Everything Carp"
 * only when the whole title fits in 60 characters. {town} is the last part of the city field ("Cubert, Newquay" -> Newquay).
 * Key fact, first that applies: closure label, membership status (closed / syndicate / residents), "Day ticket £x",
 * "Members only", else "Prices, rules and map". Night fishing is left to the meta description.
 * Over 60: drop the site name, then the town; a status label (closure, membership, syndicate) is never dropped,
 * while a plain day-ticket / members fact gives way to the name and town.
 */
function ukfd_venue_title_for( $r ) {
	return ukfd_venue_titles_for( $r )['title'];
}

/**
 * 1.6.23 TITLES (Damon 22 Oct 2026). [ 'title' => Google <title>, 'social' => og:title / twitter:title ].
 * <title>, first that fits 60 characters: "{Venue}, {Town}: Carp Fishing | Everything Carp", "{Venue}, {Town} | Everything Carp",
 * "{Venue}, {Town}", "{Venue}". Social: "{Venue}, {Town}: carp fishing & prices | Everything Carp" (no cap).
 * Town is left out when the venue name already contains it. "Carp" only when carp is listed (else "Fishing").
 * A closure / membership status still leads, as before: "{Venue}, {Town} | {Status} | Everything Carp", dropping the
 * site name, then the town; the status is never dropped. Dan's typed Yoast title wins (see the 'wp' hook below).
 */
function ukfd_venue_titles_for( $r ) {
	$name  = trim( html_entity_decode( $r['title'], ENT_QUOTES ) );
	$parts = array_values( array_filter( array_map( 'trim', explode( ',', (string) $r['city'] ) ), 'strlen' ) );
	$town  = $parts ? end( $parts ) : '';
	$head  = $name . ( '' !== $town && false === stripos( $name, $town ) ? ', ' . $town : '' );
	$brand = ' | ' . ukfd_site_name();
	// 1.6.53 (Damon 30 Oct 2026): when "{Venue}, {Town}" is too long, drop trailing "(club / owner)" groups so the town
	// fits. Titles that already show the town or county are left exactly as they were.
	$nb = $name;
	while ( preg_match( '/^(.+?)\s*\([^()]*\)$/u', $nb, $m ) ) {
		$nb = trim( $m[1] );
	}
	$cty = trim( (string) ( $r['region'] ?? '' ) );
	$hnb = ( '' !== $town && $nb !== $name && false === stripos( $nb, $town ) ) ? $nb . ', ' . $town : '';
	$noloc = function ( $t ) use ( $town, $cty ) { // only titles that show neither town nor county are changed
		return '' !== $town && false === stripos( $t, $town ) && ( '' === $cty || false === stripos( $t, $cty ) );
	};
	$fit   = function ( $tries ) {
		foreach ( $tries as $t ) {
			if ( mb_strlen( $t ) <= 60 ) {
				return $t;
			}
		}
		// Venue name alone over 60: drop trailing "(…)" groups (club / owner), then cut at a word, so the shared
		// cap in seo-caps.php never splits the name at a ":" or " - " inside it.
		$n = end( $tries );
		while ( mb_strlen( $n ) > 60 && preg_match( '/^(.+?)\s*\([^()]*\)$/u', $n, $m ) ) {
			$n = $m[1];
		}
		return mb_strlen( $n ) <= 60 ? $n : ukfd_cap_words( $n, 60 );
	};
	$ci = ukfd_closure_info( $r );
	$ms = ukfd_membership_status( $r );
	if ( $ci || $ms ) {
		$fact = $ci ? ( ( 'full' === $ci['scope'] && false === stripos( $ci['chip'], 'closed' ) ) ? 'Closed: ' . ukfd_closure_lc( $ci['chip'] ) : $ci['chip'] ) : $ms['label'];
		// 1.6.32 TITLES: before the name is cut ("Trows Lane Lodges (Rochdale… | Membership currently closed"), try a
		// shorter status ("Membership closed", "Closed"), then the short venue name; the status is still never dropped.
		$sf    = ukfd_title_short_fact( $fact, $ci );
		$sn    = ukfd_title_short_name( $name );
		$tries = array( $head . ' | ' . $fact . $brand, $head . ' | ' . $fact, $name . ' | ' . $fact );
		foreach ( array_unique( array( $sf, $ci ? ( 'full' === $ci['scope'] ? 'Closed' : 'Partly closed' ) : $sf ) ) as $f2 ) {
			$tries[] = $name . ' | ' . $f2 . $brand;
			$tries[] = $name . ' | ' . $f2;
			$tries[] = $sn . ' | ' . $f2;
		}
		$tries[] = ukfd_cap_words( $sn, max( 20, 60 - mb_strlen( ' | ' . $sf ) ) ) . ' | ' . $sf;
		$t = $fit( $tries );
		// 1.6.53: a status title that lost the town gets it back when it fits, with the same status wording.
		if ( $noloc( $t ) ) {
			foreach ( array_unique( array( $name, $sn ) ) as $nm ) {
				if ( 0 !== strpos( $t, $nm . ' | ' ) ) { continue; }
				$rest = mb_substr( $t, mb_strlen( $nm ) );
				$bare = ( $brand === mb_substr( $rest, -mb_strlen( $brand ) ) ) ? mb_substr( $rest, 0, -mb_strlen( $brand ) ) : $rest;
				foreach ( array_filter( array( $head !== $name ? $head : '', $hnb ) ) as $h2 ) {
					foreach ( array( $h2 . $rest, $h2 . $bare ) as $c ) {
						if ( mb_strlen( $c ) <= 60 ) { $t = $c; break 3; }
					}
				}
			}
		}
		return array(
			'title'  => $t, // status never dropped
			'social' => $head . ' | ' . $fact . $brand,
		);
	}
	$carp = false !== stripos( (string) ( $r['species'] ?? '' ), 'carp' );
	$sn   = ukfd_title_short_name( $name );
	$t    = $fit( array( $head . ': ' . ( $carp ? 'Carp Fishing' : 'Fishing' ) . $brand, $head . $brand, $head, $name, $sn . $brand, $sn ) );
	if ( '' !== $hnb && $noloc( $t ) ) { // 1.6.53: bracket-free name + town, when it fits
		foreach ( array( $hnb . $brand, $hnb ) as $c ) {
			if ( mb_strlen( $c ) <= 60 ) { $t = $c; break; }
		}
	}
	return array(
		'title'  => $t,
		'social' => $head . ': ' . ( $carp ? 'carp fishing & prices' : 'fishing & prices' ) . $brand,
	);
}

/** 1.6.32: "Membership currently closed" -> "Membership closed"; long closure chips -> "Closed" / "Partly closed". */
function ukfd_title_short_fact( $fact, $ci = null ) {
	$f = trim( preg_replace( '/\s+/u', ' ', preg_replace( '/\b(?:currently|temporarily|at present)\s+/iu', '', (string) $fact ) ) );
	if ( $ci && mb_strlen( $f ) > 22 ) {
		$f = 'full' === ( $ci['scope'] ?? '' ) ? 'Closed' : 'Partly closed';
	}
	return '' !== $f ? mb_strtoupper( mb_substr( $f, 0, 1 ) ) . mb_substr( $f, 1 ) : (string) $fact;
}
/**
 * 1.6.32: a shorter venue name for titles, keeping the first water: "(club)" groups dropped, club words shortened
 * (Angling Association -> AA, Angling Club -> AC, Angling Society -> AS), and after " - " only the first water
 * ("Wansbeck & Cramlington AC - QEII Lake, Brenkley, …" -> "Wansbeck & Cramlington AC - QEII Lake").
 */
function ukfd_title_short_name( $name ) {
	$n = (string) $name;
	if ( mb_strlen( $n ) <= 40 ) {
		return $n;
	}
	$n = str_ireplace( array( 'Angling Association', 'Angling Club', 'Angling Society', 'District Angling Society' ), array( 'AA', 'AC', 'AS', 'DAS' ), $n );
	if ( preg_match( '/^(.+?)\s[-–]\s(.+)$/u', $n, $m ) ) {
		$first = trim( preg_split( '/\s*(?:,|\/|&| and )\s*/u', $m[2] )[0] );
		$n     = $m[1] . ' - ' . $first;
	}
	while ( mb_strlen( $n ) > 40 && preg_match( '/^(.+?)\s*\([^()]*\)$/u', $n, $m ) ) {
		$n = $m[1];
	}
	return trim( $n );
}

/** 1.6.23: og:title / twitter:title for the current venue. Yoast fields typed by Dan win (Yoast's own value is kept). */
function ukfd_venue_social_filter( $t, $key ) {
	$r = ukfd_venue_row();
	if ( ! $r ) {
		return $t;
	}
	$vid = (int) $r['post_id'];
	$own = trim( (string) get_post_meta( $vid, $key, true ) );
	if ( '' !== $own ) { // seo-caps.php (99) may have swapped Yoast's value for the <title>; put Dan's back
		return function_exists( 'wpseo_replace_vars' ) ? wpseo_replace_vars( $own, get_post( $vid ) ) : $own;
	}
	if ( '' !== trim( (string) get_post_meta( $vid, '_yoast_wpseo_title', true ) ) ) {
		return $t;
	}
	return ukfd_venue_titles_for( $r )['social'];
}

function ukfd_venue_description( $r = null ) {
	$r = $r ? $r : ukfd_venue_row(); // 1.6.15: optional row (SEO audit script)
	if ( ! $r ) {
		return '';
	}
	$name  = html_entity_decode( $r['title'], ENT_QUOTES );
	$where = ukfd_place_line( $r ); // 1.5.55: adds the nation outside England
	$vt    = ukfd_vtype( $r );
	$vt    = 'canal_crt' === $r['venue_type'] ? $vt . ' water' : $vt;
	$acc   = ukfd_access_override( $r, 'desc' );
	$kind  = implode( ', ', array_filter( array( $vt, null !== $acc ? $acc : lcfirst( ukfd_book( $r ) ) ) ) );
	$s     = $name . ( $where ? ', ' . $where : '' ) . ( $kind ? ': ' . $kind . '.' : '.' );
	$ci    = ukfd_closure_info( $r );
	if ( $ci ) {
		$s = $name . ( $where ? ', ' . $where : '' ) . ': ' . ( ( 'full' === $ci['scope'] && false === stripos( $ci['chip'], 'closed' ) ) ? 'closed – ' : '' ) . ukfd_closure_lc( $ci['chip'] ) . '. Check the venue website before you travel.';
	}
	$md    = ukfd_min_day( $r );
	$np    = ukfd_night_price( $r );
	if ( null !== ukfd_daera_permit( $r ) ) {
		$s .= ' 3-day permit ' . ukfd_gbp( ukfd_daera_permit( $r ) ) . ( ukfd_gbp( $r['membership_adult'] ?? '' ) ? ', season permit ' . ukfd_gbp( $r['membership_adult'] ) : '' ) . ', plus an NI rod licence.'; // 1.5.55
	} elseif ( null !== ukfd_guest_fishing_min( $r ) ) {
		$s .= ' Guest fishing from ' . ukfd_gbp( ukfd_guest_fishing_min( $r ) ) . ( $np ? ', night ' . $np[0] . ' (' . $np[1] . ')' : '' ) . '.';
	} elseif ( null !== $md ) {
		$s .= ' Day tickets from ' . ukfd_gbp( $md ) . ( $np ? ', night ' . $np[0] . ' (' . $np[1] . ')' : '' ) . '.';
	} elseif ( ukfd_membership_status( $r ) ) {
		$s .= 'syndicate' === ukfd_membership_status( $r )['kind'] ? ' Syndicate water: no day tickets.' : ( 'residents' === ukfd_membership_status( $r )['kind'] ? ' Residents only: no day tickets.' : ' ' . ukfd_membership_status( $r )['label'] . ': not open to new members.' . ( ukfd_gbp( $r['membership_adult'] ) ? ' Latest listed adult membership ' . ukfd_gbp( $r['membership_adult'] ) . '.' : '' ) );
	} elseif ( 'members_only' === $r['booking_type'] ) {
		$s .= ' Members only' . ( ukfd_gbp( $r['membership_adult'] ) ? ', adult membership ' . ukfd_gbp( $r['membership_adult'] ) : '' ) . '.';
	}
	if ( ! ukfd_is_running_water( $r ) && is_numeric( $r['lake_count'] ) && (int) $r['lake_count'] > 0 ) {
		$s .= ' ' . (int) $r['lake_count'] . ( 1 === (int) $r['lake_count'] ? ' lake.' : ' lakes.' );
	}
	$nf = strtolower( trim( (string) $r['night_fishing'] ) );
	if ( 'yes' === $nf ) {
		$s .= ' Night fishing allowed.';
	} elseif ( 'no' === $nf ) {
		$s .= ' No night fishing.';
	}
	$sp = ukfd_venue_species( $r );
	if ( $sp ) {
		$s .= ' Species: ' . $sp . '.';
	}
	if ( mb_strlen( $s ) > 230 ) {
		$s = mb_substr( $s, 0, 227 );
		$s = preg_replace( '/[,;]?\s+\S*$/u', '', $s ) . '…';
	}
	return $s;
}

/** 1.6.15: accommodation text that says the venue has none ("No accommodation on site"). Never counts as a place to stay. */
function ukfd_acc_none( $t ) {
	// "No accommodation ...", "No caravans or lodges on site, but ...", "None". A later "but" about night fishing / bivvies is fine.
	return (bool) preg_match( '/^\s*(?:none\b|no\s+(?:accommodation|caravans?|lodges?|cabins?|camping|places to stay)\b)/i', (string) $t );
}

/**
 * 1.6.15 SEO draft: the meta description, made to fit 150 characters without a mid-sentence cut where possible.
 * Same facts as ukfd_venue_description() (other callers keep the full text); in order, until it fits:
 * drop the repeated "Members only" sentence, then the species list, then the lake count.
 * Price, night fishing and county are kept; seo-caps.php still cuts anything left over 150 at a word.
 */
function ukfd_venue_meta_description( $r = null ) {
	$s = ukfd_venue_description( $r );
	$s = preg_replace( '/(members only\.) Members only(?=[.,])/u', '$1 Adult membership', $s );
	$s = str_replace( 'Adult membership, adult membership', 'Adult membership', $s );
	$s = preg_replace( '/\. Adult membership\./u', '.', $s );
	if ( false !== strpos( $s, ', night £' ) ) {
		$s = str_replace( ' Night fishing allowed.', '', $s ); // the night price already says so
	}
	$steps = array(
		'/ Species: [^.]*\.?$/u',
		'/ \d+ lakes?\./u',
	);
	foreach ( $steps as $re ) {
		if ( mb_strlen( $s ) <= 150 ) {
			break;
		}
		$s = preg_replace( $re, '', $s );
	}
	return trim( $s );
}

function ukfd_venue_crumbs( $r ) {
	$c = array( array( 'Home', home_url( '/' ) ), array( 'Venues', function_exists( 'ukfd_il_venues_crumb_url' ) ? ukfd_il_venues_crumb_url() : home_url( '/places/' ) ) ); // 1.6.69.5 /venues/; 1.5.67: all venues (the archive link carried this venue's town, so "Venues" opened a one-town list)
	$nat = ukfd_has( $r['country'] ?? '' ) ? $r['country'] : 'England';
	$c[] = array( $nat, ukfd_country_url( $nat ) ); // 1.5.55 nation outside England; 1.6.21 every nation (as on county and town pages)
	if ( ukfd_has( $r['county'] ) ) {
		$u = ukfd_county_url( $r['county'], $r['country'] ?? '' );
		$c[] = array( $r['county'], $u ? $u : '' );
		// 1.6.21 B1: the town, only when its page exists and is indexable (never a noindexed thin town page).
		$tu = function_exists( 'ukfd_crumb_town_url' ) && ukfd_has( $r['city'] ?? '' ) ? ukfd_crumb_town_url( $nat, $r['county'], $r['city'] ) : '';
		if ( $tu ) {
			$c[] = array( $r['city'], $tu );
		}
	}
	$c[] = array( html_entity_decode( $r['title'], ENT_QUOTES ), get_permalink( $r['post_id'] ) );
	return $c;
}

/**
 * schema.org openingHours only when the stored text is one clean weekly rule, e.g. "Mon-Sun 8am-7.30pm",
 * "Mon-Sat 8am-5pm; Sun 7am-5pm", "7am-7pm daily". Anything with seasons, dusk, exceptions or notes returns ''.
 */
function ukfd_opening_hours_ld( $txt ) {
	$txt = trim( (string) $txt );
	if ( '' === $txt || preg_match( '/dusk|dawn|sun(?:rise|set)|dark|summer|winter|season|close|except|night|lake|gate|ticket|café|cafe|shop|\(|[A-Z][a-z]{2}\s*[-–]\s*(?:Oct|Sep|Mar|Apr)/i', $txt ) ) {
		return '';
	}
	$days = array( 'mon' => 'Mo', 'tue' => 'Tu', 'wed' => 'We', 'thu' => 'Th', 'fri' => 'Fr', 'sat' => 'Sa', 'sun' => 'Su' );
	$time = function ( $t ) {
		if ( ! preg_match( '/^(\d{1,2})(?:[:.](\d{2}))?\s*(am|pm)?$/i', trim( $t ), $m ) ) {
			return null;
		}
		$h = (int) $m[1];
		$i = isset( $m[2] ) && '' !== $m[2] ? (int) $m[2] : 0;
		$ap = strtolower( $m[3] ?? '' );
		if ( '' === $ap && ! isset( $m[2] ) ) {
			return null; // bare "7" is not clean
		}
		if ( 'pm' === $ap && $h < 12 ) {
			$h += 12;
		} elseif ( 'am' === $ap && 12 === $h ) {
			$h = 0;
		}
		return ( $h > 23 || $i > 59 ) ? null : sprintf( '%02d:%02d', $h, $i );
	};
	$out = array();
	foreach ( array_map( 'trim', explode( ';', $txt ) ) as $part ) {
		if ( preg_match( '/^(?:(mon|tue|wed|thu|fri|sat|sun)[a-z]*\s*[-–]\s*(mon|tue|wed|thu|fri|sat|sun)[a-z]*|(mon|tue|wed|thu|fri|sat|sun)[a-z]*)\s+(\S+)\s*[-–]\s*(\S+)$/i', $part, $m ) ) {
			$d = '' !== $m[1] ? $days[ strtolower( $m[1] ) ] . '-' . $days[ strtolower( $m[2] ) ] : $days[ strtolower( $m[3] ) ];
			$a = $time( $m[4] );
			$b = $time( $m[5] );
		} elseif ( preg_match( '/^(\S+)\s*[-–]\s*(\S+)\s+daily$/i', $part, $m ) || preg_match( '/^daily\s+(\S+)\s*[-–]\s*(\S+)$/i', $part, $m ) ) {
			$d = 'Mo-Su';
			$a = $time( $m[1] );
			$b = $time( $m[2] );
		} else {
			return '';
		}
		if ( ! $a || ! $b ) {
			return '';
		}
		$out[] = $d . ' ' . $a . '-' . $b;
	}
	return 1 === count( $out ) ? $out[0] : $out;
}

function ukfd_venue_jsonld( $r ) {
	$url  = get_permalink( $r['post_id'] );
	$desc = trim( wp_strip_all_tags( (string) $r['post_content'] ) );
	$ld   = array(
		'@context' => 'https://schema.org',
		'@type'    => 'SportsActivityLocation',
		'@id'      => $url . '#venue',
		'name'     => html_entity_decode( $r['title'], ENT_QUOTES ),
		'url'      => $url,
	);
	if ( $desc ) {
		$ld['description'] = $desc;
	}
	$addr = array( '@type' => 'PostalAddress' );
	foreach ( array( 'streetAddress' => 'street', 'addressLocality' => 'city', 'addressRegion' => 'county', 'postalCode' => 'zip' ) as $k => $f ) {
		if ( ukfd_has( $r[ $f ] ) ) {
			$addr[ $k ] = trim( $r[ $f ] );
		}
	}
	$addr['addressCountry'] = 'GB';
	$ld['address']          = $addr;
	if ( is_numeric( $r['latitude'] ) && is_numeric( $r['longitude'] ) ) {
		$ld['geo'] = array( '@type' => 'GeoCoordinates', 'latitude' => (float) $r['latitude'], 'longitude' => (float) $r['longitude'] );
	}
	// 1.6.36 (review-seo-1635): only a real number ("Contact the venue through its website" is not a telephone).
	if ( ukfd_has( $r['phone'] ) && preg_match( '#^[+()0-9][0-9 ()+\-./]{8,}$#', trim( $r['phone'] ) ) && strlen( preg_replace( '/\D/', '', $r['phone'] ) ) >= 10 ) {
		$ld['telephone'] = trim( $r['phone'] );
	}
	// 1.6.36: image = the venue's own photo when it has one, else the site's default social image.
	$img = get_the_post_thumbnail_url( (int) $r['post_id'], 'large' );
	if ( ! $img && ! empty( $r['featured_image'] ) && ! preg_match( '#^https?://#', (string) $r['featured_image'] ) ) {
		$img = wp_upload_dir()['baseurl'] . '/' . ltrim( (string) $r['featured_image'], '/' );
	}
	$ld['image'] = $img ? $img : UKFD_URI . '/assets/img/social-share-1200x630.jpg';
	if ( ukfd_has( $r['email'] ) && is_email( trim( $r['email'] ) ) ) {
		$ld['email'] = trim( $r['email'] );
	}
	$same = array();
	foreach ( array( 'website', 'facebook', 'social_instagram' ) as $k ) {
		if ( ukfd_has( $r[ $k ] ) && ukfd_url_ok( trim( $r[ $k ] ) ) ) {
			$same[] = trim( $r[ $k ] );
		}
	}
	if ( $same ) {
		$ld['sameAs'] = $same;
	}
	// priceRange: day-ticket prices only, so the lowest figure is the "Day ticket £x" in the page title.
	$pr = array();
	foreach ( array( 'day_per_angler', 'day_1rod', 'day_2rod', 'day_3rod' ) as $k ) {
		if ( is_numeric( $r[ $k ] ) && (float) $r[ $k ] > 0 && ukfd_is_day_ticket_field( $r, $k ) ) { // 1.5.68
			$pr[] = (float) $r[ $k ];
		}
	}
	if ( $pr ) {
		$lo = ukfd_gbp( min( $pr ) );
		$hi = ukfd_gbp( max( $pr ) );
		$ld['priceRange'] = $lo === $hi ? $lo : $lo . '–' . $hi;
	}
	$oh = ukfd_opening_hours_ld( $r['open_hours'] ?? '' );
	if ( $oh ) {
		$ld['openingHours'] = $oh;
	}
	// Full closures: closed all day from the notice date (schema.org specialOpeningHoursSpecification, opens = closes = 00:00).
	$ci = ukfd_closure_info( $r );
	if ( $ci && 'full' === $ci['scope'] && $ci['from'] ) {
		$ld['specialOpeningHoursSpecification'] = array( '@type' => 'OpeningHoursSpecification', 'opens' => '00:00', 'closes' => '00:00', 'validFrom' => $ci['from'] );
		unset( $ld['openingHours'] );
	}
	// 1.5.67 AI-SEARCH: ticket prices as offers, mirroring the visible price table (day, night and guest rows only;
	// none while fully closed, for clubs not taking members, or for DAERA permits, which DAERA sells, not the venue).
	if ( ! ( $ci && 'full' === $ci['scope'] ) && ! ukfd_membership_status( $r ) && ! ukfd_is_daera_pae( $r ) ) {
		$offers = array();
		foreach ( ukfd_venue_prices( $r ) as $row ) {
			if ( in_array( $row[2], array( 'Day', 'Night', 'Guest' ), true ) && isset( $r[ $row[3] ] ) && is_numeric( $r[ $row[3] ] ) && (float) $r[ $row[3] ] > 0 ) {
				$offers[] = array( '@type' => 'Offer', 'name' => $row[0], 'price' => number_format( (float) $r[ $row[3] ], 2, '.', '' ), 'priceCurrency' => 'GBP' );
			}
		}
		if ( $offers ) {
			$ld['makesOffer'] = $offers;
		}
	}
	$bc    = array();
	$i     = 1;
	foreach ( ukfd_venue_crumbs( $r ) as $c ) {
		$item = array( '@type' => 'ListItem', 'position' => $i++, 'name' => $c[0] );
		if ( $c[1] ) {
			$item['item'] = $c[1];
		}
		$bc[] = $item;
	}
	// 1.5.67 AI-SEARCH: one @graph block. The WebPage carries the official-source check date (never post_modified)
	// and points at the venue (mainEntity) and the breadcrumb trail.
	unset( $ld['@context'] );
	$page = array(
		'@type'      => 'WebPage',
		'@id'        => $url . '#webpage',
		'url'        => $url,
		'name'       => ukfd_venue_title_for( $r ),
		'inLanguage' => 'en-GB',
		'isPartOf'   => array( '@type' => 'WebSite', 'name' => ukfd_site_name(), 'url' => home_url( '/' ) ),
		'mainEntity' => array( '@id' => $url . '#venue' ),
		'breadcrumb' => array( '@id' => $url . '#breadcrumb' ),
	);
	$chk = function_exists( 'ukfd_checked_date' ) ? ukfd_checked_date( $r['post_id'] ) : '';
	if ( preg_match( '/^\d{4}-\d\d-\d\d$/', $chk ) ) {
		$page['dateModified'] = $chk;
	}
	$sum = function_exists( 'ukfd_venue_summary' ) ? ukfd_venue_summary( $r ) : '';
	if ( '' !== $sum ) {
		$page['description'] = $sum;
	}
	return array(
		array(
			'@context' => 'https://schema.org',
			'@graph'   => array( $page, $ld, array( '@type' => 'BreadcrumbList', '@id' => $url . '#breadcrumb', 'itemListElement' => $bc ) ),
		),
	);
}

add_action( 'wp', function () {
	if ( ! ukfd_is_venue() || ! ukfd_venue_row() ) {
		return;
	}
	remove_action( 'wp_head', 'blockstrap_default_meta_description' );
	remove_action( 'wp_head', array( 'GeoDir_SEO', 'output_description' ) );
	remove_action( 'wp_head', array( 'GeoDir_Post_Data', 'schema' ), 10 );
	// 1.6.15: a title / description typed in Yoast for this venue (by Dan) wins; ours is only the template default.
	$vid      = (int) get_queried_object_id();
	$own_t    = '' !== trim( (string) get_post_meta( $vid, '_yoast_wpseo_title', true ) );
	$own_d    = '' !== trim( (string) get_post_meta( $vid, '_yoast_wpseo_metadesc', true ) );
	if ( ! $own_t ) {
		add_filter( 'pre_get_document_title', 'ukfd_venue_title', 2000 );
		add_filter( 'wpseo_title', 'ukfd_venue_title', 20 );
	}
	// 1.6.23: social titles after seo-caps (99), which would copy the <title>.
	add_filter( 'wpseo_opengraph_title', function ( $t ) { return ukfd_venue_social_filter( $t, '_yoast_wpseo_opengraph-title' ); }, 120 );
	add_filter( 'wpseo_twitter_title', function ( $t ) { return ukfd_venue_social_filter( $t, '_yoast_wpseo_twitter-title' ); }, 120 );
	add_filter( 'body_class', function ( $cl ) { $cl[] = 'uf-venue-body'; return $cl; } );
	if ( ! $own_d ) {
		add_filter( 'wpseo_metadesc', '__return_false', 20 ); // avoid a second description tag from Yoast
	}
	add_action( 'wp_head', function () use ( $own_d ) {
		$r = ukfd_venue_row();
		if ( ! $own_d ) {
			printf( '<meta name="description" content="%s">' . "\n", esc_attr( ukfd_venue_meta_description() ) );
		}
		foreach ( ukfd_venue_jsonld( $r ) as $ld ) {
			echo '<script type="application/ld+json">' . wp_json_encode( $ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . "</script>\n";
		}
	}, 3 );
	add_action( 'wp_enqueue_scripts', function () {
		ukfd_enqueue_js( 'ukfd-venue', 'assets/js/venue.js', array( 'ukfd' ) ); // 1.5.53: deferred like the other theme scripts
	}, 20 );
}, 20 );

/* ---------- render ---------- */
function ukfd_fac_item( $icon, $cls, $label, $extra = '' ) {
	return '<li class="uf-f ' . $cls . '">' . ukfd_icon( $icon ) . '<span><b>' . esc_html( $label ) . '</b>' . ( '' !== $extra ? '<small>' . esc_html( $extra ) . '</small>' : '' ) . '</span></li>';
}

/**
 * 1.6.40 RIVERS: close-season notice on river venue pages (water_type river or venue type River) in England and Wales.
 * Not on canals (no statutory close season on most canals), not in Scotland / Northern Ireland (no statutory coarse
 * close season), and not where the venue's own close_season text says there is none (e.g. the Lee Navigation below
 * Aqueduct Lock, EA South East byelaws). Source: GOV.UK "Freshwater rod fishing rules".
 */
function ukfd_river_cs_box( $r, $running ) {
	$is_river = 'river' === ( $r['water_type'] ?? '' ) || 'river_stretch' === ( $r['venue_type'] ?? '' );
	if ( ! $running || ! $is_river || 'trout_fishery' === ( $r['venue_type'] ?? '' ) ) {
		return '';
	}
	if ( preg_match( '/\bcanal\b/i', (string) ( $r['river_name'] ?? '' ) . ' ' . (string) ( $r['post_title'] ?? '' ) ) ) {
		return '';
	}
	$country = (string) ( $r['country'] ?? '' );
	if ( ! in_array( $country, array( 'England', 'Wales' ), true ) ) { // 1.6.42 (REVIEW-1641 SHOULD-3): never Scotland / NI
		return '';
	}
	// 1.6.42 (REVIEW-1641 MUST-2): the coarse close season only matters where the venue lists coarse fish
	// (e.g. not River Derwent, Keswick: brown trout, sea trout and salmon only).
	if ( ! preg_match( '/\b(carp|bream|tench|roach|rudd|perch|pike|chub|barbel|dace|gudgeon|zander|eels?|ide|orfe|crucian|catfish|wels|grayling|bleak|ruffe|minnow|hybrids?|silver ?fish|coarse)\b/i', (string) ( $r['species'] ?? '' ) ) ) {
		return '';
	}
	if ( preg_match( '/\b(there is )?no (statutory )?close(d)? season\b(?! fishing)/i', (string) ( $r['close_season'] ?? '' ) ) ) {
		return '';
	}
	// 1.6.46 (REVIEW-1645 #3): Lee Navigation upstream of Aqueduct Lock is a canal with a byelaw close season (GOV.UK South
	// East byelaws). Ware AC / Hertford AC Towpath Fishery runs Hertford to Broxbourne (lowest section Carthagena Lock 7 to
	// Crown Meadow / Old Mill, Broxbourne), all above Aqueduct Lock 8 (Canal & River Trust lock numbering); the club says
	// "A close season has to be observed on this fishery." So the canal byelaw wording replaces the generic rivers box.
	if ( 'river-lee-navigation-towpath-fishery-ware-ac-hertford-ac' === get_post_field( 'post_name', (int) ( $r['post_id'] ?? 0 ) ) ) {
		return '<aside class="uf-box uf-csbox" role="note" aria-label="Close season"><p>' . ukfd_icon( 'river' ) . '<span><strong>Close season: 15 March to 15 June</strong> (official wording):</span></p><ul class="uf-csl">'
			. '<li><strong>Environment Agency South East byelaws (GOV.UK):</strong> the canals with a close season for coarse and eel fishing (15 March to 15 June) include &ldquo;the Lee Navigation, upstream of Aqueduct Lock&rdquo;. This stretch (Hertford to Broxbourne) is upstream of Aqueduct Lock. <a href="https://www.gov.uk/guidance/regional-rod-fishing-byelaws-south-east-region" rel="noopener">GOV.UK South East byelaws</a></li>'
			. '<li><strong>Ware Angling Club:</strong> &ldquo;A close season has to be observed on this fishery.&rdquo; <a href="https://www.ware-angling-club.com/club-venues/the-river-lee-navigation/" rel="noopener">Ware AC: River Lee Navigation</a></li>'
			. '</ul></aside>';
	}
	// 1.6.43 (REVIEW-1642 #3): official wording only. GOV.UK covers England and Wales; NRW gives the Welsh dates as an open season.
	$en = '<li><strong>England and Wales (GOV.UK):</strong> &ldquo;You cannot fish for coarse fish on any river in England and Wales from 15 March to 15 June.&rdquo; <a href="https://www.gov.uk/freshwater-rod-fishing-rules/when-and-where-you-can-fish" rel="noopener">GOV.UK close seasons</a></li>';
	$cy = '<li><strong>Wales (Natural Resources Wales):</strong> coarse fish open season on rivers (&ldquo;all other waters&rdquo;) is 16 June to 14 March following, dates inclusive. <a href="https://naturalresources.wales/guidance-and-advice/business-sectors/fisheries/angling-byelaws/when-what-and-where-you-can-fish/non-migratory-trout-arctic-charr-coarse-fish-and-eels-open-seasons/?lang=en" rel="noopener">NRW open seasons</a></li>';
	return '<aside class="uf-box uf-csbox" role="note" aria-label="River close season"><p>' . ukfd_icon( 'river' ) . '<span><strong>Close season on rivers</strong> (official wording):</span></p><ul class="uf-csl">' . ( 'Wales' === $country ? $cy . $en : $en . $cy ) . '</ul></aside>';
}
/**
 * 1.6.42 (REVIEW-1641 SHOULD-5): one access line as HTML. A what3words line reads as one sentence (no "what3words:"
 * label in front of "The car park is at ..."), and every ///word.word.word links to what3words (w3w.co).
 */
function ukfd_access_line_html( $label, $text ) {
	$text = (string) $text;
	if ( 'what3words' === $label ) {
		if ( false === stripos( $text, 'what3words' ) ) {
			$text = preg_replace( '#///#', 'what3words ///', $text, 1 );
		}
		$h = esc_html( 0 === stripos( $text, "what3words" ) ? $text : ukfd_ucfirst( $text ) );
	} else {
		$h = '<strong>' . esc_html( $label ) . ':</strong> ' . esc_html( $text );
	}
	return preg_replace_callback( '#///([a-z]+\.[a-z]+\.[a-z]+)#i', function ( $m ) {
		return '<a class="uf-w3w" href="https://w3w.co/' . esc_attr( strtolower( $m[1] ) ) . '" rel="noopener" target="_blank">///' . esc_html( $m[1] ) . '<span class="uf-sr"> (what3words map, opens in a new tab)</span></a>';
	}, $h );
}
/** Key facts item: icon inside the <dt> so the <dl> only holds div > dt + dd (valid structure). */
function ukfd_kl_item( $icon, $label, $dd_html ) {
	return '<div class="uf-it"><dt>' . ukfd_icon( $icon ) . esc_html( $label ) . '</dt><dd>' . $dd_html . '</dd></div>';
}
/**
 * 1.6.42 (REVIEW-1641 MUST-1): DAERA's fishery pages give the dates the water is OPEN ("Season Open 1st January,
 * Season Close 31st December"), which we stored in close_season as "1st January to 31st December (DAERA)". Shown as
 * a close season that read as closed all year. For DAERA waters show it as the open season instead:
 * array( label, text ) or null when the text is not in DAERA's form. Source: each water's daera-ni.gov.uk page.
 */
function ukfd_daera_season( $r ) {
	$t = trim( (string) ( $r['close_season'] ?? '' ) );
	if ( ! preg_match( '/^(\d{1,2})(?:st|nd|rd|th)? (\w+) to (\d{1,2})(?:st|nd|rd|th)? (\w+) \(DAERA\)\.?$/i', $t, $m ) ) {
		return null;
	}
	if ( '1' === $m[1] && 0 === stripos( $m[2], 'jan' ) && '31' === $m[3] && 0 === stripos( $m[4], 'dec' ) ) {
		return array( 'Fishing season', 'Open all year: no close season on this DAERA water (DAERA season 1 Jan to 31 Dec)' );
	}
	return array( 'Fishing season', sprintf( 'Open %s %s to %s %s (DAERA); closed the rest of the year', $m[1], ucfirst( substr( $m[2], 0, 3 ) ), $m[3], ucfirst( substr( $m[4], 0, 3 ) ) ) );
}
/**
 * 1.6.43 (REVIEW-1642 #1): a close season the water's owner sets on its own page (e.g. the National Trust at Hatfield
 * Forest) is shown as that owner's rule with a link to its page, not as a generic close season.
 */
function ukfd_owner_season( $r ) {
	$w = (string) ( $r['website'] ?? '' );
	$owners = array( 'nationaltrust.org.uk' => 'National Trust' );
	$host = strtolower( (string) wp_parse_url( $w, PHP_URL_HOST ) );
	foreach ( $owners as $d => $name ) {
		if ( '' !== $host && ( $host === $d || substr( $host, -strlen( '.' . $d ) ) === '.' . $d ) ) {
			return array( 'name' => $name, 'url' => $w );
		}
	}
	return null;
}
/** "15 March-15 June" / "15 Mar – 15 Jun" -> "15 Mar - 15 Jun"; other close-season text is left as stored. */
function ukfd_close_season( $t ) {
	$t  = trim( (string) $t );
	$mo = '(Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)[a-z]*\.?';
	return preg_replace_callback( '/\b(\d{1,2})(?:st|nd|rd|th)?\s+' . $mo . '\s*(?:[-–]|to|until)\s*(\d{1,2})(?:st|nd|rd|th)?\s+' . $mo . '/i', function ( $m ) {
		return $m[1] . ' ' . ucfirst( strtolower( $m[2] ) ) . ' - ' . $m[3] . ' ' . ucfirst( strtolower( $m[4] ) );
	}, $t );
}

function ukfd_bullets_html( $text ) {
	$b = ukfd_note_bullets( $text );
	return $b ? '<ul class="uf-bl">' . implode( '', array_map( function ( $x ) { return '<li>' . esc_html( $x ) . '</li>'; }, $b ) ) . '</ul>' : '';
}

/** Match fishing types stored in match_fishing ("yes" or a comma list) as readable text. */
function ukfd_match_types_text( $v ) {
	$v = strtolower( trim( (string) $v ) );
	if ( '' === $v || 'yes' === $v ) {
		return '';
	}
	$map = array( 'open' => 'open matches', 'club' => 'club matches', 'festival' => 'festivals', 'carp comps' => 'carp comps', 'match-only lake' => 'match-only lake' );
	$out = array();
	foreach ( array_map( 'trim', explode( ',', $v ) ) as $t ) {
		if ( isset( $map[ $t ] ) ) {
			$out[] = $map[ $t ];
		}
	}
	return $out ? ukfd_ucfirst( implode( ', ', $out ) ) : '';
}

/** accommodation_types (comma list) as display labels.
 * 1.6.17 (review S4): the same three group names as the search chips, each with the venue's own types in brackets,
 * e.g. "Camping & caravans (touring caravans, electric hook-ups)". "Glamping" only appears when the venue's own site
 * offers pods, shepherd's huts, yurts, bell tents or glamping (never added just because there is a campsite). */
function ukfd_stay_types( $v ) {
	$sub = array(
		'roof'  => array( 'lodges' => 'lodges & cabins', 'cottages' => 'cottages & holiday lets', 'rooms' => 'B&B rooms', 'holiday-park' => 'holiday park', 'statics' => 'static caravans to rent' ),
		'glamp' => array( 'pods' => 'pods', 'shepherds hut' => 'shepherd’s huts', 'yurts' => 'yurts', 'bell-tents' => 'bell tents', 'glamping' => 'glamping' ),
		'camp'  => array( 'camping' => 'camping', 'caravans' => 'touring caravans & motorhomes', 'hook-ups' => 'electric hook-ups' ),
	);
	$have = array_map( 'trim', explode( ',', strtolower( (string) $v ) ) );
	$out  = array();
	foreach ( $sub as $g => $m ) {
		$x = array();
		foreach ( $m as $w => $l ) {
			if ( in_array( $w, $have, true ) ) {
				$x[] = $l;
			}
		}
		if ( $x ) {
			$out[ $g ] = ukfd_stay_group_label( $g ) . ' (' . implode( ', ', $x ) . ')';
		}
	}
	return $out;
}

/** On site notes: remove invisible characters (zero-width spaces, BOM, soft hyphens) and non-breaking spaces. */
/** Who the On site facts came from, from the On site source domain and the venue's source type ("the club's website"). */
function ukfd_os_source_phrase( $r ) {
	$src = preg_split( '/[\s;,]+/', trim( (string) ( $r['onsite_sources'] ?? '' ) ) );
	$d   = $src && '' !== $src[0] ? ukfd_domain( $src[0] ) : '';
	$w   = ukfd_domain( (string) ( $r['website'] ?? '' ) );
	if ( '' === $d ) {
		$d = $w;
	}
	if ( 'canalrivertrust.org.uk' === $d ) {
		return 'the Canal & River Trust website';
	}
	$m    = array( 'official_fishery' => 'the venue’s website', 'official_club' => 'the club’s website', 'official_council' => 'the council’s website', 'official_crt' => 'the Canal & River Trust website' );
	$base = function ( $x ) { return preg_replace( '/\.(?:co\.uk|org\.uk|com|org|net|uk|co)$/', '', preg_replace( '/^www\./', '', strtolower( $x ) ) ); };
	if ( '' !== $d && '' !== $w && $base( $d ) === $base( $w ) && isset( $m[ $r['source_type'] ?? '' ] ) ) {
		return $m[ $r['source_type'] ]; // same site as the header's source (barfordlakes.com = barfordlakes.co.uk): the header's word
	}
	if ( preg_match( '/\.gov\.uk$|council/i', $d ) ) {
		return 'the council’s website'; // e.g. a club water whose facilities are listed on the council's page
	}
	return '' !== $d ? preg_replace( '/^www\./', '', $d ) : 'the venue’s website'; // another site: name it (never "the source")
}
function ukfd_os_clean( $s ) {
	$s = preg_replace( '/[\x{200B}-\x{200D}\x{2060}\x{FEFF}\x{00AD}]/u', '', (string) $s );
	return trim( preg_replace( '/[\s\x{00A0}]+/u', ' ', $s ) );
}
/** True when wording says the item is off site ("nearby", "within 500 yards", "close by", "5 minutes' drive"). */
function ukfd_os_is_nearby( $s ) {
	return (bool) preg_match( '/\bnear ?by\b|\bclose by\b|\bwithin \d[\d,.]*\s*(?:yards?|yds|miles?|metres|meters|m|km)\b|\b\d+\s*(?:minutes?|mins?)[\x{2019}\']?s?\s+(?:walk|drive)\b|\bmiles? away\b|\bhalf a mile\b|\b(?:\d[\d.]*|a|one|two|three) miles? (?:from|away)\b|\bdown the road\b/iu', (string) $s );
}
/** A stored note that stops mid-word (older imports were cut at 160 characters) is not shown. */
function ukfd_os_complete( $s ) {
	$s = rtrim( (string) $s );
	if ( mb_strlen( $s ) >= 160 && ! preg_match( '/[.!?)]$/u', $s ) ) {
		return false;
	}
	// Ends mid-sentence ("… dogs should be", "… kept on a", "… and"): not a full note, so the row shows its title only.
	return ! preg_match( '/\b(?:a|an|the|to|of|and|or|but|be|is|are|should|must|will|can|may|with|without|for|on|in|at|from|if|when|unless|than|that|which|their|your)$/iu', $s ) && ! preg_match( '/[,;:–-]$/u', $s );
}
/** Dogs note: only when it is about dogs, complete, and safe to show; otherwise the row shows its title only. */
function ukfd_os_dog_note( $raw ) {
	$n = ukfd_os_clean( $raw );
	if ( '' === $n || ! ukfd_os_complete( $n ) || ! preg_match( '/\b(?:dogs?|pets?|leads?|leash)\b/i', mb_substr( $n, 0, 60 ) ) ) {
		return '';
	}
	$t = ukfd_note_text( $n );
	if ( '' === $t || false !== stripos( $t, 'see venue website' ) || ! ukfd_os_complete( rtrim( $t, '.' ) ) ) {
		return '';
	}
	return $t;
}
/** Bivvies & BBQs wording as rows whose heading matches the note: one row for bivvies/tents, one for BBQs/fires. */
function ukfd_os_bivvy_rows( $x ) {
	$topics = array( 'bivvy' => array(), 'fire' => array() );
	foreach ( array_filter( array_map( 'trim', preg_split( '/;\s*/', ukfd_os_clean( $x ) ) ) ) as $c ) {
		$fire  = (bool) preg_match( '/\b(?:bbqs?|barbecues?|fires?|campfires?|fire pits?)\b/i', $c );
		$bivvy = (bool) preg_match( '/\b(?:bivv(?:y|ies)|tents?|brollies|umbrellas|shelters?|camping|overnight)\b/i', $c );
		$topics[ ( $fire && ! $bivvy ) ? 'fire' : ( $bivvy && ! $fire ? 'bivvy' : ( $fire ? 'fire' : 'bivvy' ) ) ][] = $c;
	}
	$rows = array();
	foreach ( $topics as $tp => $cl ) {
		foreach ( $cl as $c ) {
			$paren = '';
			if ( preg_match( '/^(.*?)\s*\(([^()]+)\)$/u', $c, $m ) ) {
				$c     = trim( $m[1] );
				$paren = ukfd_ucfirst( trim( $m[2] ) );
			}
			if ( preg_match( '/^no\b/i', $c ) && ! preg_match( '/\b(?:without|unless|except|disposable|unsupported|on the grass|permission|asking)\b/i', $c ) ) {
				$rows[] = array( 'fire' === $tp ? 'fire' : 'bed', 'no', ukfd_ucfirst( $c ), $paren );
				continue;
			}
			if ( preg_match( '/^(campfires|bbqs|fires|bivvies)\s+only\s+(?:in|on)\s+(.+)$/iu', $c, $m ) ) {
				$rows[] = array( 'fire' === $tp ? 'fire' : 'bed', 'cond', ukfd_ucfirst( $m[1] ) . ' (' . $m[2] . ' only)', $paren ); // "Campfires only in fire pits" -> "Campfires (fire pits only)"
				continue;
			}
			if ( 'fire' === $tp ) {
				$h = preg_match( '/campfire|fire pit/i', $c ) && ! preg_match( '/bbq|barbecue/i', $c ) ? 'Campfires' : ( preg_match( '/bbq|barbecue/i', $c ) ? 'BBQs' : 'Fires' );
			} else {
				$h = preg_match( '/bivv/i', $c ) ? 'Bivvies' : 'Overnight shelters';
			}
			$note = preg_replace( '/^(?:' . preg_quote( $h, '/' ) . '|bbqs?|barbecues?|bivvies|bivvy)\s+(?=allowed|permitted|only)/i', '', $c );
			$rows[] = array( 'fire' === $tp ? 'fire' : 'bed', 'cond', $h, ukfd_ucfirst( trim( $note . ( '' !== $paren ? ' (' . lcfirst( $paren ) . ')' : '' ) ) ) );
		}
	}
	return $rows;
}

/**
 * "On site" section. Lists only items the venue has confirmed (a stored yes, no or wording); anything blank is left out.
 * Row states: yes (plain), no (red tint), cond (amber tint + short condition inline, see ukfd_os_conditions), info (plain, no tick).
 * Wording that places an item off site ("within 500 yards", "nearby") goes to a "Nearby" line instead of a row.
 * Fish care is shown under Rules (not here); payment methods under Tickets.
 */
function ukfd_onsite_rows( $r ) {
	$v    = function ( $k ) use ( $r ) { return ukfd_os_clean( $r[ $k ] ?? '' ); };
	$yn   = function ( $k ) use ( $v ) { $x = strtolower( $v( $k ) ); return 'yes' === $x || 'no' === $x ? $x : ( '' === $x ? '' : 'text' ); };
	$rows = array();
	$near = array();
	$place = array( 'stay', 'cafe', 'tackle_shop', 'bait_on_site', 'tackle_hire', 'toilets', 'showers', 'parking' ); // off-site wording only moves places, never rules such as dogs ("on a lead or close by")
	$add  = function ( $icon, $state, $label, $extra = '', $link = '', $key = '' ) use ( &$rows, &$near, $place ) {
		if ( in_array( $key, $place, true ) && ukfd_os_is_nearby( $extra ) && 'no' !== $state ) {
			$near[] = $label . ( '' !== $extra ? ' – ' . rtrim( $extra, '. ' ) : '' );
			return;
		}
		$rows[] = array( 'icon' => $icon, 'state' => $state, 'label' => $label, 'note' => $extra, 'link' => $link, 'key' => $key );
	};
	// Matches & comps
	$m = strtolower( $v( 'match_fishing' ) );
	if ( '' !== $m ) {
		$link = '';
		if ( '' !== $v( 'match_calendar_url' ) && ukfd_url_ok( $v( 'match_calendar_url' ) ) ) {
			$link = '<a class="uf-oslink" href="' . esc_url( $v( 'match_calendar_url' ) ) . '" rel="noopener" target="_blank">Match dates<span class="uf-sr"> (venue website, opens in a new tab)</span></a>';
		}
		$add( 'trophy', 'yes', 'Matches & comps', ukfd_match_types_text( $m ), $link, 'match' );
	}
	$simple = array(
		'cafe'         => array( 'cafe', 'Café / food', 'No café' ),
		'tackle_shop'  => array( 'shop', 'Tackle shop', 'No tackle shop' ),
		'bait_on_site' => array( 'bait', 'Bait on site', 'No bait sold on site' ),
		'tackle_hire'  => array( 'rods', 'Tackle hire', 'No tackle hire' ),
		'toilets'      => array( 'wc', 'Toilets', 'No toilets' ),
		'showers'      => array( 'shower', 'Showers', 'No showers' ),
		'parking'      => array( 'parking', 'Parking', 'No parking' ),
	);
	$barrow = function () use ( $v, $add ) {
		$b = $v( 'barrow_walk' );
		if ( '' === $b ) {
			return;
		}
		if ( preg_match( '/^(park(?:ing)? (?:behind|next to|by) (?:the |your )?(?:pegs?|swims?)|drive to (?:your |the )?pegs?)\s*(.*)$/iu', $b, $mm ) ) {
			$note = trim( $mm[2], ' ()' );
			$add( 'parking', 'yes', ukfd_ucfirst( $mm[1] ), ukfd_ucfirst( $note ), '', 'barrow' ); // "Park behind peg (weather permitting)"
		} else {
			$add( 'walk', 'info', 'Barrow walk', ukfd_ucfirst( $b ), '', 'barrow' );
		}
	};
	foreach ( $simple as $k => $d ) {
		$s = $yn( $k );
		if ( '' !== $s ) {
			$extra = ( 'cafe' === $k && 'yes' === $s && '' !== $v( 'onsite_notes' ) ) ? $v( 'onsite_notes' ) : '';
			if ( 'text' === $s ) {
				$add( $d[0], 'cond', $d[1], ukfd_clean_research( $v( $k ) ), '', $k );
			} else {
				$add( $d[0], $s, 'yes' === $s ? $d[1] : $d[2], $extra, '', $k );
			}
		}
		if ( 'parking' === $k ) {
			$barrow();
		}
	}
	// Access: pegs and access wording merged into one row.
	$da   = $yn( 'disabled_access' );
	$pegs = $v( 'disabled_pegs' );
	$dtxt = 'text' === $da ? ukfd_clean_research( $v( 'disabled_access' ) ) : '';
	if ( '' !== $pegs || 'yes' === $da || '' !== $dtxt ) {
		$parts = array_values( array_filter( array( '' !== $pegs ? ukfd_ucfirst( $pegs ) : '', $dtxt ) ) );
		$note  = implode( '. ', array_map( function ( $p ) { return rtrim( $p, '.' ); }, $parts ) );
		$title = preg_match( '/wheelchair/i', $note ) ? 'Wheelchair access' : 'Disabled access';
		$cond  = (bool) preg_match( '/\b(?:ring|call|phone|book|reserv\w*|arrange\w*|by request|only|some|two|one)\b/i', $note );
		$add( 'access', $cond ? 'cond' : 'yes', $title, $note, '', 'access' );
	} elseif ( 'no' === $da ) {
		$add( 'access', 'no', 'No disabled access', '', '', 'access' );
	}
	// Dogs
	$dg = $yn( 'dogs' );
	if ( 'text' === $dg && 'conditional' === strtolower( $v( 'dogs' ) ) ) {
		$add( 'dog', 'cond', 'Dogs', ukfd_os_dog_note( $v( 'dogs_notes' ) ), '', 'dogs' ); // 1.6.63: dogs allowed only on conditions (e.g. cabin guests only): never a bare "No dogs"; the condition comes from dogs_notes
	} elseif ( 'text' === $dg ) {
		$add( 'dog', 'cond', 'Dogs', ukfd_os_dog_note( $v( 'dogs' ) ), '', 'dogs' );
	} elseif ( '' !== $dg ) {
		$dn = ukfd_os_dog_note( $v( 'dogs_notes' ) );
		$dc = 'yes' === $dg && preg_match( '/\bonly\b|prior permission|with permission|by arrangement|ask first/i', $dn ); // "allowed only with prior permission" -> With conditions
		$dt = 'yes' === $dg ? 'Dogs allowed' : 'No dogs';
		if ( 0 === strcasecmp( rtrim( trim( $dn ), '.! ' ), $dt ) || 0 === strcasecmp( rtrim( trim( $dn ), '.! ' ), 'Yes' === ucfirst( $dg ) ? 'Dogs welcome' : 'No dogs allowed' ) ) {
			$dn = ''; // a note that only repeats the heading ("No dogs") adds nothing
		}
		$add( 'dog', $dc ? 'cond' : $dg, $dt, $dn, '', 'dogs' );
	}
	// Stay, learn, watch
	if ( '' !== $v( 'accommodation' ) && ukfd_acc_none( $v( 'accommodation' ) ) ) {
		$at = rtrim( trim( $v( 'accommodation' ) ), '. ' );
		$add( 'bed', 'no', 'No accommodation on site', 0 === strcasecmp( $at, 'No accommodation on site' ) ? '' : ukfd_ucfirst( trim( $v( 'accommodation' ) ) ), '', 'stay' ); // 1.6.15: the venue says it has none (e.g. Bake Fishing Lakes)
	} elseif ( '' !== $v( 'accommodation' ) ) {
		$tags = '';
		if ( ! ukfd_os_is_nearby( $v( 'accommodation' ) ) && ( $st = ukfd_stay_types( $v( 'accommodation_types' ) ) ) ) {
			$tags = '<span class="uf-ostags">' . implode( '<span class="uf-sr">, </span>', array_map( function ( $t ) { return '<span>' . esc_html( $t ) . '</span>'; }, $st ) ) . '</span>';
		}
		$add( 'bed', 'yes', 'Places to stay', ukfd_ucfirst( $v( 'accommodation' ) ), $tags, 'stay' );
		if ( 'yes' === strtolower( $v( 'hot_tub' ) ) && ! ukfd_os_is_nearby( $v( 'accommodation' ) ) ) { // 1.5.77 HOT-TUB: confirmed by the venue's own website (hot_tub_source)
			$add( 'bed', 'yes', 'Hot tub', ukfd_ucfirst( $v( 'hot_tub_notes' ) ), '', 'hot_tub' );
		}
	}
	if ( '' !== $v( 'coaching' ) ) {
		$add( 'coach', 'yes', 'Coaching', ukfd_ucfirst( $v( 'coaching' ) ), '', 'coaching' );
	}
	if ( '' !== $v( 'spectators' ) ) {
		$x = $v( 'spectators' );
		if ( 0 === stripos( $x, 'not allowed' ) ) {
			$add( 'eye', 'no', 'No spectators', trim( preg_replace( '/^not allowed[;,.]?\s*/i', '', $x ) ), '', 'spectators' );
		} elseif ( preg_match( '/^(?:allowed|welcome)(?: free)?$/i', $x ) ) {
			$add( 'eye', 'yes', 'Spectators welcome', preg_match( '/free/i', $x ) ? 'Free' : '', '', 'spectators' );
		} else {
			$add( 'eye', 'cond', 'Spectators', ukfd_ucfirst( $x ), '', 'spectators' );
		}
	}
	if ( '' !== $v( 'bivvies_bbq' ) ) {
		foreach ( ukfd_os_bivvy_rows( $v( 'bivvies_bbq' ) ) as $b ) {
			$add( $b[0], $b[1], $b[2], $b[3], '', 'bivvies' );
		}
	}
	return array( $rows, $near );
}

/** Facilities summary clauses that are not already shown as On site rows (e.g. "Toilets; café & licensed bar" under Toilets and Café rows -> nothing). */
function ukfd_os_summary_left( $text, $rows ) {
	$keys = array_column( $rows, 'key' );
	$map  = array(
		'toilets'  => '/toilet|\bwc\b/i', 'cafe' => '/caf[eé]|refreshment|food|snack|\bbar\b|restaurant|tea|kiosk/i', 'stay' => '/caravan|camping|campsite|lodge|cabin|cottage|glamping|accommodation|holiday/i',
		'parking'  => '/parking|car park/i', 'showers' => '/shower/i', 'tackle_shop' => '/tackle shop|shop/i', 'bait_on_site' => '/\bbait\b/i', 'tackle_hire' => '/hire/i',
		'access'   => '/disabled|wheelchair|drive[- ]to|access/i', 'barrow' => '/drive[- ]to|park behind|barrow/i', 'match' => '/match/i', 'coaching' => '/coach|tuition|lesson/i', 'dogs' => '/\bdogs?\b/i',
	);
	$left = array();
	foreach ( array_filter( array_map( 'trim', preg_split( '/;\s*/', ukfd_os_clean( $text ) ) ) ) as $c ) {
		$covered = false;
		foreach ( $map as $k => $rx ) {
			if ( in_array( $k, $keys, true ) && preg_match( $rx, $c ) ) {
				$covered = true;
				break;
			}
		}
		if ( ! $covered ) {
			$left[] = $c;
		}
	}
	return $left;
}

/** Payment methods for the Tickets section; research counters such as "(+1)" are removed. */
function ukfd_payment_text( $r ) {
	$p = trim( preg_replace( '/\s*\(\+\d+\)/', '', ukfd_os_clean( $r['payment_methods'] ?? '' ) ) );
	return '' !== $p ? ukfd_ucfirst( $p ) : '';
}

/** Short inline conditions for amber On site rows, generated from each stored note (/workspace/launch/conditions/gen.py). */
function ukfd_os_conditions( $id ) {
	static $all = null;
	if ( null === $all ) {
		$f   = UKFD_DIR . '/inc/os-conditions.json';
		$all = is_readable( $f ) ? (array) json_decode( (string) file_get_contents( $f ), true ) : array();
	}
	return $all[ (string) $id ] ?? array();
}

function ukfd_onsite_html( $r ) {
	list( $rows, $near ) = ukfd_onsite_rows( $r );
	$meta = '';
	if ( ukfd_has( $r['facilities_notes'] ) ) {
		$left = ukfd_os_summary_left( $r['facilities_notes'], $rows );
		if ( $left ) {
			$meta .= '<p class="uf-meta uf-ossum">' . esc_html( ukfd_note_text( implode( '; ', $left ) ) ) . '</p>';
		}
	}
	if ( ! $rows && ! $near && '' === $meta ) {
		return ''; // nothing confirmed: no section at all
	}
	// Phones: more than 5 rows -> first 5 shown, the rest behind "More facilities (N)"; notes clamp to 2 lines until opened (venue.js; without JS everything shows).
	$fold_at = 5;
	$li      = '';
	$shorts = ukfd_os_conditions( (int) $r['post_id'] );
	foreach ( $rows as $i => $x ) {
		$cshort = '';
		if ( 'cond' === $x['state'] ) {
			// Short condition inline ("BBQs: raised off the ground"), from inc/os-conditions.json (step CONDITIONS-INLINE).
			// Used only while the stored note is the one it was taken from; otherwise a neutral fallback and the full note.
			$c = $shorts[ $x['key'] . '|' . $x['label'] . '|' . substr( sha1( $x['label'] . '|' . $x['note'] ), 0, 12 ) ] ?? null;
			if ( $c ) {
				$x['label'] = $c['label'];
				$cshort     = $c['short'];
				if ( empty( $c['keep_note'] ) ) {
					$x['note'] = '';
				}
			} else {
				$cshort = '' !== $x['note'] ? 'see note' : 'conditions apply';
			}
		}
		$sr  = array( 'yes' => 'Yes: ', 'no' => 'No: ', 'cond' => 'With conditions: ', 'info' => '' )[ $x['state'] ];
		$cls = 'uf-os-i ' . $x['state'] . ( count( $rows ) > $fold_at && $i >= $fold_at ? ' uf-os-x' : '' );
		$li .= '<li class="' . $cls . '">' . ukfd_icon( $x['icon'] ) . '<span class="uf-os-t">' . ( '' !== $sr ? '<span class="uf-sr">' . $sr . '</span>' : '' ) . '<b>' . esc_html( $x['label'] ) . '</b>' .
			( '' !== $cshort ? '<span class="uf-oscq">: ' . esc_html( $cshort ) . '</span>' : '' ) .
			( '' !== $x['note'] ? '<small>' . esc_html( $x['note'] ) . '</small>' : '' ) . $x['link'] . '</span></li>';
	}
	$fold = '';
	if ( count( $rows ) > $fold_at ) {
		$more = count( $rows ) - $fold_at;
		$fold = '<button type="button" class="uf-osfold" aria-expanded="true" aria-controls="uf-osl" data-more="' . esc_attr( 'More facilities (' . $more . ')' ) . '" hidden>Fewer facilities</button>';
	}
	$nearh = $near ? '<p class="uf-osnear"><b>Nearby (not on site):</b> ' . esc_html( rtrim( implode( '; ', $near ), '. ' ) ) . '. Check with the venue.</p>' : '';
	$rep  = '<a class="uf-rlink2" href="' . esc_url( ukfd_report_url( $r['post_id'] ) ) . '" rel="nofollow">Report a change</a>';
	$foot = '' !== trim( (string) ( $r['onsite_checked'] ?? '' ) )
		? 'Facilities checked ' . esc_html( ukfd_date( $r['onsite_checked'] ) ) . ' from ' . esc_html( ukfd_os_source_phrase( $r ) ) . '<span aria-hidden="true"> · </span> ' . $rep
		: $rep;
	return '<section class="uf-box uf-onsite" aria-labelledby="uf-os-h"><h2 id="uf-os-h">' . ukfd_icon( 'site' ) . ukfd_h( $r, 'onsite' ) . '</h2>' .
		( '' !== $li ? '<ul class="uf-osl" id="uf-osl">' . $li . '</ul>' . $fold : '' ) . $nearh . $meta .
		'<p class="uf-meta uf-oschk">' . $foot . '</p></section>';
}

/**
 * 1.6.18 SEO-H2: short venue name for section headings ("River Kennet (Reading & District AA)" -> "River Kennet",
 * "The Pluck Lake – South Wales Fishing Society" -> "The Pluck Lake"). Facts only: the name already on the page.
 */
function ukfd_heading_name( $r ) {
	$n = trim( html_entity_decode( (string) ( $r['title'] ?? '' ), ENT_QUOTES ) );
	$s = trim( preg_replace( '/\s*\([^()]*\)\s*$/u', '', $n ) );
	$s = trim( preg_replace( '/\s+[–—-]\s+.*$/u', '', $s ) );
	return mb_strlen( $s ) >= 4 ? $s : $n;
}
/** "carp" in a heading only when the venue's own species list names carp. */
function ukfd_heading_carp( $r ) {
	return false !== stripos( (string) ( $r['species'] ?? '' ) . ' ' . (string) ( $r['species_tags'] ?? '' ), 'carp' );
}
function ukfd_h( $r, $what ) {
	$n = esc_html( ukfd_heading_name( $r ) );
	$c = ukfd_heading_carp( $r );
	switch ( $what ) {
		case 'about':   return 'About ' . $n;
		case 'onsite':  return 'Facilities at ' . $n;
		case 'night':   return 'Night fishing at ' . $n;
		case 'rules':   return $n . ' rules';
		case 'tickets': return $n . ( $c ? ' carp fishing prices' : ' fishing prices' );
		case 'members': return $n . ' membership and tickets';
		case 'loc':     return 'How to find ' . $n;
	}
	return $n;
}

function ukfd_render_venue() {
	if ( ! ukfd_is_venue() ) {
		return is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ? '<p>Venue details appear here on each venue page.</p>' : '';
	}
	$r = ukfd_venue_row();
	if ( ! $r ) {
		return '';
	}
	$id      = (int) $r['post_id'];
	$name    = html_entity_decode( $r['title'], ENT_QUOTES );
	$running = ukfd_is_running_water( $r );
	$members = 'members_only' === $r['booking_type'];
	list( $ic, $icls ) = ukfd_type_icon( $r );

	/* crumbs */
	$cr = array();
	foreach ( ukfd_venue_crumbs( $r ) as $i => $c ) {
		$last = $i === count( ukfd_venue_crumbs( $r ) ) - 1;
		$cr[] = $last ? '<span aria-current="page">' . esc_html( $c[0] ) . '</span>' : ( $c[1] ? '<a href="' . esc_url( $c[1] ) . '">' . esc_html( $c[0] ) . '</a>' : esc_html( $c[0] ) );
	}

	/* trust line */
	$lc    = ukfd_checked_label( $r['post_id'] ); // 1.5.51: recorded official-source check only ("Sept 2026"), never post_modified
	$src   = ukfd_venue_source( $r );
	// feat/last-checked: "Details last checked: October 2026 against the venue's official website". Real recorded
	// check date only (ukfd_checked_date: GD last_checked field or the built official-source check file); none = no line.
	$lcd   = ukfd_checked_date( $r['post_id'] );
	$lcm   = preg_match( '/^(\d{4})-(\d\d)-\d\d$/', $lcd, $lm ) ? date( 'F', mktime( 12, 0, 0, (int) $lm[2], 1, 2000 ) ) . ' ' . $lm[1] : '';
	$lcw   = $lcm ? 'Details last checked: ' . $lcm . ( trim( (string) ( $r['website'] ?? '' ) ) ? " against the venue's official website" : '' ) : '';
	$trust = implode( ' · ', array_filter( array( $lcw, ( $src && ! ( $lcm && trim( (string) ( $r['website'] ?? '' ) ) && in_array( wp_strip_all_tags( $src ), array( 'official website', 'club website', 'council website' ), true ) ) ) ? 'Source: ' . $src : '' /* ideas-1101 S4 */ ) ) );

	/* summary strip */
	$mstat = ukfd_membership_status( $r ); // club not taking new members (closed / suspended / full)
	$strip = array();
	$md    = ukfd_min_day( $r );
	$np    = ukfd_night_price( $r );
	if ( null !== ukfd_daera_permit( $r ) ) {
		$strip[] = '3-day permit ' . ukfd_gbp( ukfd_daera_permit( $r ) ); // 1.5.55
	} elseif ( null !== ukfd_guest_fishing_min( $r ) ) {
		$strip[] = 'Guest fishing from ' . ukfd_gbp( ukfd_guest_fishing_min( $r ) );
	} elseif ( null !== $md ) {
		$strip[] = ( ukfd_rod_note( $r ) && is_numeric( $r['day_per_angler'] ?? '' ) && abs( (float) $r['day_per_angler'] - $md ) < 0.001 ) ? 'Day ' . ukfd_gbp( $md ) . ' (' . ukfd_rod_note( $r ) . ')' : 'Day from ' . ukfd_gbp( $md );
	} elseif ( $mstat ) {
		$strip[] = $mstat['label'];
	} elseif ( $members ) {
		$strip[] = 'Members only';
	}
	if ( $np ) {
		$strip[] = 'Night ' . $np[0] . ' (' . $np[1] . ')';
	}
	if ( ! $running && is_numeric( $r['lake_count'] ) && (int) $r['lake_count'] > 0 ) {
		$strip[] = (int) $r['lake_count'] . ( 1 === (int) $r['lake_count'] ? ' lake' : ' lakes' );
	}
	$ci0 = ukfd_closure_info( $r );
	if ( ukfd_has( $r['open_hours'] ) && ! ( $ci0 && 'full' === $ci0['scope'] ) ) { // 1.5.14: no opening hours in the header strip during a full closure
		$strip[] = trim( explode( ';', ukfd_clean_research( $r['open_hours'] ) )[0] );
	}
	// Booking method is shown as a chip below, so it is not repeated in the strip.

	/* chips (a full closure replaces the booking and night chips; a partial one is shown first) */
	$ci      = ukfd_closure_info( $r );
	$cfull   = $ci && 'full' === $ci['scope'];
	$dayt    = in_array( $r['booking_type'], array( 'walk_up', 'prebook' ), true );
	$chips   = ukfd_closure_chip( $r ) . ukfd_membership_chip( $r );
	// 1.5.99 ONE-STATUS: the status badge and the booking chip both came from booking_type, so walk-up venues showed a
	// green "Walk-up" badge AND an orange "Walk-up" chip (prebook: "Booking needed" + "Pre-book"). Rule: one status badge per
	// venue. The closure chip (more detail) replaces a closed/partial badge; the badge replaces the booking chip unless the
	// chip says something extra (DAERA permit / manual override with a different label).
	$sbadge  = function_exists( 'ukfd_status_badge' ) ? ukfd_status_badge( $r ) : null;
	if ( $sbadge && in_array( $sbadge['slug'], array( 'closed', 'partial' ), true ) && $ci ) {
		$sbadge = null;
	}
	$chips  .= $sbadge ? ukfd_status_badge_html( $r ) : ''; // 1.5.58 status badge
	if ( ukfd_vtype( $r ) ) {
		$vtl    = ( 'club_water' === $r['venue_type'] && $dayt ) ? 'Club water – day tickets for non-members' : ukfd_vtype( $r );
		$chips .= '<span class="uf-chip g">' . esc_html( $vtl ) . '</span>';
	}
	$bkdup = $sbadge && ( in_array( (string) $r['booking_type'], array( 'walk_up', 'prebook', 'members_only' ), true ) && null === ukfd_access_override( $r, 'chip' ) && ! ukfd_is_daera_pae( $r ) || 0 === strcasecmp( ukfd_book( $r ), $sbadge['label'] ) ); // 1.5.99
	if ( ukfd_book( $r ) && ! $bkdup && ! $cfull && ! $mstat && ! ( 'Members only' === ukfd_book( $r ) && in_array( 'Members only', $strip, true ) ) ) { // 1.5.41: strip already says Members only
		$chips .= '<span class="uf-chip y">' . esc_html( ukfd_book( $r ) ) . '</span>';
	}
	$nf = trim( (string) $r['night_fishing'] );
	if ( '' !== $nf && 'unclear' !== strtolower( $nf ) && ! $cfull && ! $mstat ) {
		if ( 'yes' === strtolower( $nf ) ) {
			$chips .= '<span class="uf-chip n">' . ukfd_icon( 'night' ) . 'Night fishing allowed</span>';
		} elseif ( 'no' === strtolower( $nf ) ) {
			$chips .= '<span class="uf-chip">No night fishing</span>';
		} else {
			$chips .= '<span class="uf-chip n">' . ukfd_icon( 'night' ) . 'Night fishing: ' . esc_html( $nf ) . '</span>';
		}
	}

	// 1.5.90 (REVIEW-1589 MUST-5): accommodation on site (accommodation_types from the venue's own source).
	$stayt = ( ! ukfd_os_is_nearby( (string) ( $r['accommodation'] ?? '' ) ) ) ? ukfd_stay_types( $r['accommodation_types'] ?? '' ) : array();
	$lodge = isset( $stayt['roof'] ); // 1.6.17: keyed by stay group
	if ( $stayt && ! $cfull ) {
		$chips .= '<span class="uf-chip s">' . ukfd_icon( 'bed' ) . esc_html( implode( ' · ', $stayt ) ) . '</span>';
	}

	/* contact / actions */
	$web   = ukfd_has( $r['website'] ) && ukfd_url_ok( trim( $r['website'] ) ) ? trim( $r['website'] ) : '';
	$tel   = ukfd_tel( $r['phone'] );
	$tel_public = $tel;
	// Signed-out: do not output a Call button for a UK mobile — the privacy mask would leave a bare "Contact the venue through its website" in the hero and mobile bar. The Contact phone row still carries the wording.
	if ( $tel && ! is_user_logged_in() && defined( 'UKFD_1633_MOB' ) && preg_match( '~' . UKFD_1633_MOB . '~', (string) $r['phone'] ) ) {
		$tel_public = '';
	}
	$dir   = ukfd_directions_url( $r );
	$acts  = '';
	if ( $web ) {
		$acts .= '<a class="uf-btn green" href="' . esc_url( $web ) . '" rel="noopener" target="_blank">' . ukfd_icon( 'globe' ) . 'Official website<span class="uf-sr"> (opens in a new tab)</span></a>';
	}
	if ( $tel_public ) {
		$acts .= '<a class="uf-btn' . ( $cfull ? ' off' : '' ) . '" href="' . esc_attr( $tel_public ) . '">' . ukfd_icon( 'phone' ) . 'Call ' . esc_html( ukfd_phone_display( $r['phone'] ) ) . '</a>';
	}
	if ( $dir ) {
		$acts .= '<a class="uf-btn" href="' . esc_url( $dir ) . '" rel="noopener" target="_blank">' . ukfd_icon( 'pin' ) . 'Directions<span class="uf-sr"> (Google Maps, opens in a new tab)</span></a>';
	}
	// "Book online": only checked links (inc/booking.php); shown first, as the main action.
	$cacts = $acts; // contact card keeps website / call / directions only
	$bookb = ukfd_booking_button( $r );
	$clubb = function_exists( 'ukfd_joinclub_button' ) ? ukfd_joinclub_button( $r ) : ''; // 1.5.8 "Join the club" (preview venues only)
	if ( $clubb ) {
		$acts = $clubb . $acts; // after Book online (below), before Official website
	} elseif ( ! $bookb && function_exists( 'ukfd_join_button' ) ) {
		$bookb = ukfd_join_button( $r ); // members-only: "Join the club online" (not a booking link)
	}
	if ( $bookb ) {
		$acts = $bookb . $acts; // Book online stays first: the main action
	}
	// 1.5.45 (REVIEW-1544 SHOULD-2): club day-ticket page on file → "Day tickets" first (never with Book online).
	$dayu = function_exists( 'ukfd_dayticket_url' ) ? ukfd_dayticket_url( $r ) : '';
	if ( $dayu ) {
		$acts = ukfd_dayticket_button( $r ) . $acts;
	}
	// 1.5.90 (REVIEW-1589 MUST-5): lodge venues get a lodge button. Official links only: the hand-checked booking link,
	// else the venue's own website. Never shown for a fully closed venue.
	$lodgeu = '';
	if ( $lodge && ! $cfull ) {
		$lodgeu = ukfd_booking_url( $r ) ?: $web;
		if ( $lodgeu ) {
			$lbl   = ukfd_booking_url( $r ) ? 'Book a lodge' : 'Check lodge availability';
			$acts .= '<a class="uf-btn uf-btn-lodge" href="' . esc_url( $lodgeu ) . '" rel="nofollow noopener" target="_blank">' . ukfd_icon( 'cabin' ) . $lbl . '<span class="uf-sr"> (venue’s own site, opens in a new tab)</span></a>';
		}
	}
	$bookm = $bookb . $clubb; // phones: header row is replaced by the bottom bar, so these show in the page

	/* closure notice */
	$notice = '';
	if ( $ci ) {
		$notice = '<section class="uf-notice" role="note" aria-labelledby="uf-closed-h"><h2 id="uf-closed-h">' . ( $cfull ? 'Closed' : 'Closure notice' ) . '</h2>' .
			implode( '', array_map( function ( $s ) { return '<p>' . esc_html( $s ) . '</p>'; }, $ci['sentences'] ) ) .
			'<p class="uf-meta">Check the venue’s website before you travel.</p></section>';
	}
	if ( $mstat && 'syndicate' === $mstat['kind'] ) {
		$own   = trim( (string) ( $r['club_or_owner'] ?? '' ) );
		$wl    = '';
		if ( ! empty( $mstat['wl']['open'] ) ) {
			$wl = '<p class="uf-wl"><b>This syndicate has a waiting list.</b>' . ( '' !== $mstat['wl']['how'] ? ' ' . esc_html( ukfd_note_text( $mstat['wl']['how'] ) ) : '' ) . '</p>';
		} elseif ( $mstat['wl'] ) {
			$wl = '<p>' . esc_html( ukfd_note_text( $mstat['wl']['how'] ) ) . '</p>';
		}
		$stxt  = ( '' !== $mstat['wording'] ? $mstat['wording'] : ( '' !== $own ? $own . ' runs this water as a syndicate' : 'This water is run as a syndicate' ) ) . ( '' !== $mstat['detail'] ? ' (' . $mstat['detail'] . ')' : '' ) . '.';
		$notice .= '<section class="uf-notice uf-snotice" role="note" aria-labelledby="uf-synd-h"><h2 id="uf-synd-h">Syndicate water</h2>' .
			'<p>' . esc_html( $stxt ) . '</p><p>There are no day tickets. Fishing here needs a place in the syndicate, and places are limited.</p>' . $wl .
			'<p class="uf-meta">' . ( ukfd_venue_prices( $r ) ? 'Prices below are the latest the syndicate listed. ' : '' ) . 'We recheck monthly.</p></section>';
	} elseif ( $mstat && 'residents' === $mstat['kind'] ) {
		$own   = trim( (string) ( $r['club_or_owner'] ?? '' ) );
		$rtxt  = '' !== $mstat['wording'] ? ( '' !== $own ? $own . ': “' . $mstat['wording'] . '”' : '“' . $mstat['wording'] . '”' ) : ( '' !== $own ? $own : 'The owner' ) . ' restricts fishing here to local residents.';
		$notice .= '<section class="uf-notice" role="note" aria-labelledby="uf-resi-h"><h2 id="uf-resi-h">Residents only</h2>' .
			'<p>' . esc_html( $rtxt ) . ( '' !== $mstat['detail'] ? ' <span class="uf-meta">(' . esc_html( $mstat['detail'] ) . ')</span>' : '' ) . '</p>' .
			'<p>There are no day tickets for visitors. Only anglers who meet the residence rule can get a permit or membership.</p>' .
			'<p class="uf-meta">We recheck monthly.</p></section>';
	} elseif ( $mstat ) {
		$club  = trim( (string) ( $r['club_or_owner'] ?? '' ) );
		$who   = '' !== $club ? $club : 'The club';
		$mtxt  = $who . ' says membership is ' . ( 'Membership' === substr( $mstat['label'], 0, 10 ) ? lcfirst( substr( $mstat['label'], 11 ) ) : $mstat['word'] ) . ( '' !== $mstat['detail'] ? ' (' . $mstat['detail'] . ')' : '' ) . '.';
		$mtxt2 = 'This water is for club members only and there are no day tickets, so new anglers can’t fish here until the club takes members again.';
		$wl    = '';
		if ( ! empty( $mstat['wl']['open'] ) ) {
			$wl = '<p class="uf-wl"><b>This club has a waiting list.</b>' . ( '' !== $mstat['wl']['how'] ? ' ' . esc_html( ukfd_note_text( $mstat['wl']['how'] ) ) : '' ) . '</p>';
		} elseif ( $mstat['wl'] ) {
			$wl = '<p>' . esc_html( ukfd_note_text( $mstat['wl']['how'] ) ) . '</p>';
		}
		$notice .= '<section class="uf-notice" role="note" aria-labelledby="uf-mclosed-h"><h2 id="uf-mclosed-h">' . esc_html( $mstat['label'] ) . '</h2>' .
			'<p>' . esc_html( $mtxt ) . '</p><p>' . esc_html( $mtxt2 ) . '</p>' . $wl .
			'<p class="uf-meta">' . ( ukfd_venue_prices( $r ) ? 'Prices below are the latest the club listed. ' : '' ) . 'We recheck monthly and remove this notice when membership reopens.</p></section>';
	}

	/* about */
	$about = trim( wp_strip_all_tags( (string) $r['post_content'] ) );
	$lakes = array_filter( array_map( 'trim', explode( ';', (string) $r['lake_names'] ) ) );
	$abouth = '';
	$vsum  = function_exists( 'ukfd_venue_summary_html' ) ? ukfd_venue_summary_html( $r ) : ''; // 1.5.67 AI-SEARCH: plain-sentence summary
	// 1.5.90 (REVIEW-1589 SHOULD-12): an older import wrote the same kind of one-line summary into the description
	// ("X is a fishery in …. Species include …. Details from the official source …"). With the generated summary shown,
	// that text only repeats it, so leave it out (83 venues locally, e.g. Straid Fishery). Real descriptions still show.
	if ( $vsum && $about && preg_match( '/\bis an? .{0,80}\bin .{0,120}\.\s*Species include\b/u', $about ) && preg_match( '/Details (from the official source|checked)/', $about ) && mb_strlen( $about ) < 400 ) {
		$about = '';
	}
	if ( $about || $lakes || $vsum ) {
		// Always show the summary and the first unique paragraph in full. Phones clamp only the rest
		// (further paragraphs, lakes, stretch details) behind "Read more", and only when the write-up
		// is about 80 words or more and there is something left to reveal. venue.js still hides the
		// button if the rest does not overflow. Full text stays in the HTML; desktop is unchanged.
		$lead = $vsum;
		$rest = '';
		if ( $about ) {
			$html = wpautop( esc_html( $about ) );
			if ( preg_match( '/^(\s*<p\b[^>]*>.*?<\/p>)\s*(.*)$/is', $html, $am ) ) {
				$lead .= $am[1];
				$rest .= $am[2];
			} else {
				$lead .= $html;
			}
		}
		if ( $lakes ) {
			$rest .= '<h3 class="uf-sub3">' . ( $running ? 'Stretches' : 'Lakes' ) . '</h3><ul class="uf-lakes">' . implode( '', array_map( function ( $l ) { return '<li>' . esc_html( $l ) . '</li>'; }, $lakes ) ) . '</ul>';
		}
		if ( $running && ( ukfd_has( $r['river_name'] ) || ukfd_has( $r['stretch_description'] ) ) ) {
			$rest .= '<dl class="uf-rules">' . ( ukfd_has( $r['river_name'] ) ? '<dt>River</dt><dd>' . esc_html( $r['river_name'] ) . '</dd>' : '' ) . ( ukfd_has( $r['stretch_description'] ) ? '<dt>Stretch details</dt><dd>' . esc_html( ukfd_note_text( $r['stretch_description'] ) ) . '</dd>' : '' ) . '</dl>';
		}
		$words = preg_match_all( '/[\p{L}\p{N}\']+/u', wp_strip_all_tags( $vsum . ' ' . $about ) );
		$short = $words < 80;
		$clamp = ( ! $short && '' !== trim( $rest ) );
		$abouth = '<section class="uf-box uf-about' . ( $short ? ' uf-about-short' : '' ) . '" aria-labelledby="uf-about-h"><h2 id="uf-about-h">' . ukfd_icon( $running ? 'river' : 'lake' ) . ukfd_h( $r, 'about' ) . '</h2><div class="uf-about-lead">' . $lead . '</div>';
		if ( '' !== trim( $rest ) ) {
			$abouth .= '<div class="uf-abody" id="uf-abody">' . $rest . '</div>';
		}
		if ( $clamp ) {
			$abouth .= '<button type="button" class="uf-amore" aria-expanded="false" aria-controls="uf-abody" hidden>Read more<span class="uf-sr"> about ' . esc_html( $name ) . '</span></button>';
		}
		$abouth .= '</section>';
	}

	$csbox = ukfd_river_cs_box( $r, $running ); // 1.6.44: also drops 'close season' from Not yet listed. Output as a grid sibling, above About.

	/* facilities */
	$gaps = array();
	if ( ukfd_species_not_listed( $r ) ) {
		$gaps[] = 'species';
	}
	/* On site: confirmed items only (yes / no exactly as the venue states). Blank fields are "not stated" and never shown. */
	$fach = ukfd_onsite_html( $r );
	// 1.6.12 WINTER: winter opening / closure from the official site, right after On site (Places to stay). Not when closed.
	$winh = ( function_exists( 'ukfd_winter_box_html' ) && empty( $cfull ) ) ? ukfd_winter_box_html( $r ) : '';

	/* night fishing */
	$nfh = '';
	if ( 'unclear' === strtolower( $nf ) ) {
		/* Official sources conflict: no Allowed row, just the visible note. */
		$nfh = ukfd_has( $r['night_fishing_notes'] ) ? '<section class="uf-box" aria-labelledby="uf-nf-h"><h2 id="uf-nf-h">' . ukfd_icon( 'night' ) . ukfd_h( $r, 'night' ) . '</h2><dl class="uf-rules"><dt>Notes</dt><dd>' . esc_html( ukfd_note_text( $r['night_fishing_notes'] ) ) . '</dd></dl></section>' : '';
	} elseif ( '' !== $nf ) {
		$rows = array( array( 'Allowed', 'yes' === strtolower( $nf ) ? 'Yes' : ( 'no' === strtolower( $nf ) ? 'No' : ucfirst( $nf ) ) ) );
		foreach ( ( ukfd_night_ok( $r ) ? array( 'night_session' => 'Night session', 'night_24h' => '24 hours', 'night_48h' => '48 hours' ) : array() ) as $k => $lab ) { // 1.5.98
			if ( ukfd_gbp( $r[ $k ] ) ) {
				$rows[] = array( $lab, ukfd_gbp( $r[ $k ] ) );
			}
		}
		if ( ukfd_has( $r['night_fishing_notes'] ) ) {
			$rows[] = array( 'Notes', ukfd_note_text( $r['night_fishing_notes'] ) );
		}
		if ( ukfd_has( $r['max_stay'] ) ) {
			$rows[] = array( 'Maximum stay', ukfd_clean_research( $r['max_stay'] ) );
		}
		$nfh = '<section class="uf-box" aria-labelledby="uf-nf-h"><h2 id="uf-nf-h">' . ukfd_icon( 'night' ) . ukfd_h( $r, 'night' ) . '</h2><dl class="uf-rules">' .
			implode( '', array_map( function ( $x ) { return '<dt>' . esc_html( $x[0] ) . '</dt><dd>' . esc_html( $x[1] ) . '</dd>'; }, $rows ) ) . '</dl></section>';
	} else {
		$gaps[] = 'night fishing policy';
	}

	/* rules (fish care lives here, not in On site; dog rules live in On site, not here; "no night fishing" lives in Night fishing) */
	$rules    = '';
	$dogs_os  = '' !== trim( (string) ( $r['dogs'] ?? '' ) );
	$night_no = 'no' === strtolower( $nf );
	$seen     = array();
	$rfilter  = function ( $items ) use ( $dogs_os, $night_no, &$seen ) {
		$out = array();
		foreach ( $items as $x ) {
			$k = strtolower( trim( preg_replace( '/[^a-z0-9 ]+/i', ' ', $x ) ) );
			if ( ( $dogs_os && preg_match( '/\b(?:dogs?|pets?)\b/i', $x ) ) || ( $night_no && preg_match( '/^(?:no night fishing|night fishing (?:is )?(?:not (?:allowed|permitted)|prohibited))\.?$/i', trim( $x ) ) ) || isset( $seen[ $k ] ) ) {
				continue;
			}
			$seen[ $k ] = true;
			$out[]      = $x;
		}
		return $out;
	};
	$bl = function ( $items ) { return $items ? '<ul class="uf-bl">' . implode( '', array_map( function ( $x ) { return '<li>' . esc_html( $x ) . '</li>'; }, $items ) ) . '</ul>' : ''; };
	foreach ( array( 'key_rules' => 'Key rules', 'bait_rules' => 'Bait', 'tackle_rules' => 'Tackle', 'close_season' => 'Close season', 'max_rods_notes' => 'Rods' ) as $k => $lab ) {
		if ( ukfd_has( $r[ $k ] ) ) {
			$ns = 'close_season' === $k ? ukfd_daera_season( $r ) : null; // 1.6.42 (REVIEW-1641 MUST-1)
			if ( null !== $ns ) {
				$lab = $ns[0];
				$items = array( $ns[1] );
			} else {
				$items = $rfilter( ukfd_note_bullets( 'close_season' === $k ? ukfd_close_season( $r[ $k ] ) : $r[ $k ] ) );
			}
			$own = ( 'close_season' === $k && null === $ns ) ? ukfd_owner_season( $r ) : null;
			if ( $items && $own ) { // 1.6.43 (REVIEW-1642 #1)
				$rules .= '<dt>' . esc_html( 'Close season (' . $own['name'] . ' rule)' ) . '</dt><dd>' . $bl( $items ) . '<p class="uf-src">Set by the ' . esc_html( $own['name'] ) . ' for this water. <a href="' . esc_url( $own['url'] ) . '" rel="noopener">Read the ' . esc_html( $own['name'] ) . ' page</a></p></dd>';
			} elseif ( $items ) {
				$rules .= '<dt>' . esc_html( $lab ) . '</dt><dd>' . $bl( $items ) . '</dd>';
			}
		} elseif ( in_array( $k, array( 'bait_rules', 'tackle_rules', 'close_season' ), true ) && ! ( 'close_season' === $k && '' !== $csbox ) ) { // 1.6.44 (REVIEW-1643): the statutory box already covers it
			$gap   = strtolower( 'Bait' === $lab ? 'bait rules' : ( 'Tackle' === $lab ? 'tackle rules' : $lab ) );
			$shown = (string) ( $r['key_rules'] ?? '' ) . ' ' . $rules . ' ' . (string) $csbox . ' ' . (string) ( $r['fish_care_rules'] ?? '' ) . ' ' . (string) ( $r['night_fishing_notes'] ?? '' );
			if ( ! ukfd_gap_already_shown( $gap, $shown ) ) { // 1.6.69.10: don't list a gap already shown in Rules
				$gaps[] = $gap;
			}
		}
	}
	if ( ukfd_has( $r['fish_care_rules'] ?? '' ) ) {
		$care = $rfilter( array_map( 'ukfd_ucfirst', array_filter( array_map( 'trim', explode( ';', ukfd_os_clean( $r['fish_care_rules'] ) ) ) ) ) );
		if ( $care ) {
			$rules .= '<dt>Fish care</dt><dd>' . $bl( $care ) . '</dd>';
		}
	}
	$rulesh = $rules ? '<section class="uf-box" aria-labelledby="uf-rules-h"><h2 id="uf-rules-h">' . ukfd_icon( 'rules' ) . ukfd_h( $r, 'rules' ) . '</h2><dl class="uf-rules">' . $rules . '</dl><p class="uf-meta">Check the rules with the venue before you fish.</p></section>' : '';

	/* tickets & membership notes */
	$tn = array();
	foreach ( array( 'concessions_notes' => 'Concessions', 'trout_ticket_notes' => 'Trout tickets', 'membership_notes' => 'Membership', 'waiting_list' => 'Waiting list', 'guest_notes' => 'Guests', 'special_offers' => 'Offers' ) as $k => $lab ) {
		if ( ukfd_has( $r[ $k ] ) && ! ( 'waiting_list' === $k && $mstat ) ) { // the membership notice already shows the waiting list
			$v = ukfd_note_text( ( 'membership_notes' === $k && $mstat ) ? $mstat['rest'] : $r[ $k ], true ); // price-type notes: any unexplained number is treated as unsafe
			if ( '' === trim( $v ) ) {
				continue;
			}
			if ( 'special_offers' === $k && ukfd_has( $r['offer_dates'] ) ) {
				$v .= ' (' . trim( $r['offer_dates'] ) . ')';
			}
			$tn[] = '<dt>' . esc_html( $lab ) . '</dt><dd>' . esc_html( $v ) . '</dd>';
		}
	}
	// 1.6.11 LAKE-EXCLUSIVE: whole-lake booking confirmed on the official site (first line of the Tickets box; not when closed).
	if ( function_exists( 'ukfd_lx_line_html' ) && empty( $cfull ) && '' !== ( $lxh = ukfd_lx_line_html( $r ) ) ) {
		array_unshift( $tn, '<dt>Lake exclusive</dt><dd class="uf-lx">' . $lxh . '</dd>' );
	}
	if ( '' !== ukfd_payment_text( $r ) ) {
		$tn[] = '<dt>Payment</dt><dd>' . esc_html( ukfd_payment_text( $r ) ) . '</dd>';
	}
	$links = '';
	$joinu = function_exists( 'ukfd_join_url' ) ? ukfd_join_url( $r ) : '';
	$hjoin = function_exists( 'ukfd_join_button' ) && '' !== ukfd_join_url( $r ) . ukfd_join_url( $r, 'permit_online_url' ) && ! ukfd_booking_url( $r ); // header already shows Join / permit online
	$hjoin = $hjoin || '' !== $clubb; // 1.5.9: header shows "Join the club", so no second join button in Tickets
	foreach ( array( 'membership_url' => 'Club membership page' ) as $k => $lab ) { // booking_url: see the checked "Book online" button in the header
		if ( ! $hjoin && ukfd_has( $r[ $k ] ) && ukfd_url_ok( trim( $r[ $k ] ) ) ) {
			// Same look as the header "Join the club online" button (item 11); a permits page is labelled as one.
			if ( ! $mstat && ! $joinu && preg_match( '/permit/i', (string) wp_parse_url( trim( $r[ $k ] ), PHP_URL_PATH ) ) ) {
				$lab = 'Club permits page';
			}
			if ( $dayu && trim( $r[ $k ] ) === $dayu ) {
				$lab = 'Day tickets and membership (club site)'; // 1.5.45 (REVIEW-1544 SHOULD-2)
			}
			$links .= '<a class="uf-btn uf-btn-join" href="' . esc_url( trim( $r[ $k ] ) ) . '" rel="noopener" target="_blank">' . ukfd_icon( 'user' ) . esc_html( $lab ) . '<span class="uf-sr"> (opens in a new tab)</span></a>';
		}
	}
	// 1.5.63: a booking/prices page on file that is not a vetted "Book online" link still gets a plain link here,
	// but only when it is on the venue's own official website host (third-party booking hosts stay allowlist-only).
	$bku = trim( (string) ( $r['booking_url'] ?? '' ) );
	if ( '' !== $bku && ! ukfd_booking_url( $r ) && ukfd_url_ok( $bku ) && $web && ! $cfull && $bku !== $dayu
		&& ukfd_domain( $bku ) === ukfd_domain( $web ) && untrailingslashit( $bku ) !== untrailingslashit( $web ) ) {
		$links .= '<a class="uf-btn" href="' . esc_url( $bku ) . '" rel="noopener" target="_blank">' . ukfd_icon( 'ticket' ) . 'Prices and booking<span class="uf-sr"> (venue website, opens in a new tab)</span></a>';
	}
	$alsoh = function_exists( 'ukfd_club_also_html' ) ? ukfd_club_also_html( $r ) : ''; // 1.5.28 (CLUB-ALSO): other waters on the same club membership
	// 1.5.30 (ROD-LICENCE-LINE), 1.5.46 (ROD-LICENCE-COUNTRY): one plain line under the Membership and tickets box,
	// worded for the venue's country by ukfd_rod_licence_line() (empty for Scotland).
	$licl  = ukfd_rod_licence_line( $r );
	$tickh = ( $tn || $links || $alsoh ) ? '<section class="uf-box" aria-labelledby="uf-tk-h"><h2 id="uf-tk-h">' . ukfd_icon( 'ticket' ) . ukfd_h( $r, ( $members || $alsoh ) ? 'members' : 'tickets' ) . '</h2>' . ( $tn ? '<dl class="uf-rules">' . implode( '', $tn ) . '</dl>' : '' ) . $alsoh . ( $links ? '<div class="uf-vacts2">' . $links . '</div>' : '' ) . '</section>' : '';
	$tickh .= $licl;

	if ( ! ukfd_has( $r['email'] ) ) {
		$gaps[] = 'email';
	}
	if ( ! ukfd_has( $r['phone'] ) ) {
		$gaps[] = 'phone';
	}
	// 1.5.13 (WAITLIST-LINE): an unknown waiting list is hidden, not listed as "waiting list (not stated by the club)".
	// 1.6.69 THIN-WORDING: long identical "Not yet listed" lists on thin venues look copy-pasted; keep the item list only when few gaps.
	if ( count( $gaps ) >= 4 ) {
		$gaph = '<p class="uf-gapline">Some details aren\'t listed yet. Know more? <a class="uf-rlink2" href="' . esc_url( ukfd_report_url( $r['post_id'] ) ) . '" rel="nofollow">Report a change</a></p>';
	} elseif ( $gaps ) {
		$gaph = '<p class="uf-gapline"><b>Not yet listed:</b> ' . esc_html( implode( ', ', $gaps ) ) . '. Know these? <a class="uf-rlink2" href="' . esc_url( ukfd_report_url( $r['post_id'] ) ) . '" rel="nofollow">Report a change</a></p>';
	} else {
		$gaph = '';
	}

	/* key facts: prices */
	$prices = ukfd_venue_prices( $r );
	$ph     = '';
	if ( $prices ) {
		$ph = '<table class="uf-pt"><caption class="uf-sr">Prices</caption><thead class="uf-pth"><tr><th scope="col">Ticket</th><th scope="col">Price</th></tr></thead><tbody>';
		$g  = '';
		foreach ( $prices as $p ) {
			if ( $p[2] !== $g ) {
				$gl = array( 'Day' => 'Day tickets', 'Guest' => 'Guest ticket (with a member)', 'GuestFishing' => 'Guest fishing', 'Night' => 'Night fishing', 'Season' => 'Season', 'Club' => $mstat ? ( 'syndicate' === $mstat['kind'] ? 'Syndicate (latest listed)' : 'Club membership (latest listed)' ) : 'Club membership', 'Permit' => 'DAERA permit', 'SeasonPermit' => 'DAERA season permit (all DAERA waters)', 'NILicence' => 'loughs' === ukfd_ni_licence_area( $r ) ? 'Rod licence: Loughs Agency area' : 'Northern Ireland rod licence (DAERA area)' ); // 1.5.55
				$ph .= '<tr class="uf-pg"><th colspan="2" scope="colgroup">' . esc_html( $gl[ $p[2] ] ) . '</th></tr>';
				$g   = $p[2];
			}
			// 1.5.4: under the "Guest ticket (with a member)" heading the row shows just the price; the label stays for screen readers.
			$ph .= 'Guest' === $p[2]
				? '<tr class="uf-ptg"><td colspan="2"><span class="uf-sr">' . esc_html( $p[0] ) . ': </span>' . esc_html( $p[1] ) . '</td></tr>'
				: '<tr><th scope="row">' . esc_html( $p[0] ) . '</th><td>' . esc_html( $p[1] ) . '</td></tr>';
		}
		$ph .= '</tbody></table>';
	} elseif ( ! $members ) {
		$ph = '<p class="uf-np">Prices: see venue website</p>';
	}
	// Access: "Members only" only when no day tickets are sold; club waters selling day tickets say so.
	$access = '';
	if ( $mstat && null === $md ) {
		$access = 'syndicate' === $mstat['kind'] ? 'Syndicate only – no day tickets' : ( 'residents' === $mstat['kind'] ? 'Residents only – no day tickets' : 'Members only – ' . lcfirst( $mstat['label'] ) );
	} elseif ( $members && null === $md ) {
		$access = 'Members only – see club for permits';
	} elseif ( $members ) {
		$access = 'Club membership – see club for permits';
	} elseif ( 'club_water' === $r['venue_type'] && $dayt ) {
		$access = 'Club water – day tickets for non-members';
	}
	if ( $access ) {
		$ph .= '<dl class="uf-acc"><dt>Access</dt><dd>' . esc_html( $access ) . '</dd></dl>';
	}
	if ( ukfd_has( $r['price_notes'] ) ) {
		list( $pn, $pdrop ) = ukfd_note_safe_parts( $r['price_notes'], (int) $r['post_id'] ); // 1.5.6: unsafe sentences are left out, the rest is shown
		if ( false !== strpos( $ph, '<table' ) ) { // ideas-1101 S5: official prices are held and shown above, so drop the "see venue website" stand-in
			$pn = trim( preg_replace( '/(?:^|[;.]\s*)prices: see venue website\.?/i', '', $pn ), " ;\t" );
			$pn = '' !== $pn && ! preg_match( '/[.!?]$/', $pn ) ? $pn . '.' : $pn;
		}
		$webl = $web ? '<a href="' . esc_url( $web ) . '" rel="noopener" target="_blank">see venue website<span class="uf-sr"> (opens in a new tab)</span></a>' : 'see venue website';
		if ( '' === $pn || preg_match( '/^Prices: see venue website\.?$/', $pn ) ) {
			$ph .= '<p class="uf-rawna">Full price details: ' . $webl . '</p>';
		} else {
			$ph .= '<details class="uf-raw"><summary>Full price details</summary><p>' . esc_html( $pn ) . '</p>' . ( $pdrop && false === stripos( $pn, 'see venue website' ) ? '<p class="uf-rawna">More price details: ' . $webl . '</p>' : '' ) . '</details>';
		}
	}

	$kl = '';
	$sp = ukfd_venue_species( $r );
	if ( $sp ) {
		$kl .= ukfd_kl_item( 'carp', 'Species', esc_html( $sp ) );
	} elseif ( ukfd_species_not_listed( $r ) ) {
		$kl .= ukfd_kl_item( 'carp', 'Species', 'Species not yet listed<br><a class="uf-rlink2" href="' . esc_url( ukfd_report_url( $r['post_id'] ) ) . '" rel="nofollow">Report a change</a>' );
	}
	if ( ukfd_has( $r['biggest_fish'] ?? '' ) ) { // top weights exactly as the venue states them (stored data only): first 3 on one line, the rest behind "more"
		$bf  = array_values( array_filter( array_map( 'trim', explode( ';', (string) $r['biggest_fish'] ) ) ) );
		$bfh = esc_html( implode( ' · ', array_slice( $bf, 0, 3 ) ) );
		if ( count( $bf ) > 3 ) {
			$bfh .= '<details class="uf-bfm"><summary>' . ( count( $bf ) - 3 ) . ' more</summary>' . esc_html( implode( ' · ', array_slice( $bf, 3 ) ) ) . '</details>';
		}
		$kl .= ukfd_kl_item( 'trophy', 'Biggest fish (venue says)', $bfh );
	}
	if ( $running ) {
		if ( ukfd_has( $r['river_name'] ) ) {
			$kl .= ukfd_kl_item( 'river', 'River', esc_html( $r['river_name'] ) );
		}
	} elseif ( is_numeric( $r['lake_count'] ) && (int) $r['lake_count'] > 0 ) {
		$kl .= ukfd_kl_item( 'lake', 'Lakes', (int) $r['lake_count'] );
	}
	if ( ukfd_has( $r['open_hours'] ) ) {
		// 1.5.14 (CLOSED-BANNER): during a full closure the hours must not read as if the fishery is open.
		$oh = ukfd_clean_research( $r['open_hours'] );
		if ( $ci && 'full' === $ci['scope'] && '' !== trim( $oh ) ) {
			$oh = 'Fishing closed at present (see the notice above). ' . ( preg_match( '/^(?:farm shop|shop|caf[eé]|tackle shop)\b/iu', $oh ) ? $oh : 'Usual hours: ' . $oh );
		}
		$kl .= ukfd_kl_item( 'clock', 'Open times', esc_html( $oh ) );
	}
	if ( ukfd_has( $r['max_rods'] ) ) {
		$kl .= ukfd_kl_item( 'rods', 'Maximum rods', esc_html( $r['max_rods'] ) );
	}
	if ( ukfd_has( $r['club_or_owner'] ) && html_entity_decode( $r['club_or_owner'] ) !== $name ) {
		$kl .= ukfd_kl_item( 'club', 'Club or owner', esc_html( $r['club_or_owner'] ) );
	}
	if ( $trust ) {
		$kl .= ukfd_kl_item( 'rules', $lcm ? 'Details last checked' : ( $lc ? 'Info last checked' : 'Source' ), esc_html( $trust ? preg_replace( array( '/^(?:Info|Details) last checked: /', "/ against the venue's official website/" ), array( '', " (venue's official website)" ), $trust ) : '' ) /* ideas-1101 S4 */ . '<br><a class="uf-rlink2" href="' . esc_url( ukfd_report_url( $r['post_id'] ) ) . '" rel="nofollow">Report a change</a>' );
	} else {
		$kl .= ukfd_kl_item( 'rules', 'Something out of date?', '<a class="uf-rlink2" href="' . esc_url( ukfd_report_url( $r['post_id'] ) ) . '" rel="nofollow">Report a change</a>' );
	}
	$kfh = '<section class="uf-box uf-kf" aria-labelledby="uf-kf-h"><h2 id="uf-kf-h">' . ukfd_icon( 'ticket' ) . 'Key facts</h2><div class="uf-kfin">' . $ph . '</div>' . ( $kl ? '<dl class="uf-kl">' . $kl . '</dl>' : '' ) . '</section>';

	/* contact */
	$addr = implode( ', ', array_filter( array_map( 'trim', array_map( 'strval', array( $r['street'] ?? '', $r['city'] ?? '', $r['zip'] ?? '' ) ) ) ) );
	$ct   = '';
	if ( ukfd_has( $r['phone'] ) ) {
		$ct .= '<dt>Phone</dt><dd>' . ( $tel ? '<a href="' . esc_attr( $tel ) . '">' . esc_html( ukfd_phone_display( $r['phone'] ) ) . '</a>' : esc_html( $r['phone'] ) ) . '</dd>';
	}
	if ( ukfd_has( $r['email'] ) && is_email( trim( $r['email'] ) ) ) {
		$ct .= '<dt>Email</dt><dd><a href="mailto:' . esc_attr( trim( $r['email'] ) ) . '">' . esc_html( trim( $r['email'] ) ) . '</a></dd>';
	}
	// 1.6.42 (REVIEW-1641 SHOULD-9): the address is shown once, under the map / in "Getting there" (with county and
	// postcode). Contact only keeps it when that block has nothing to show.
	$s42_find = array_filter( array_map( 'trim', array_map( 'strval', array( $r['street'] ?? '', $r['city'] ?? '', $r['county'] ?? '' ) ) ) ) || preg_match( '/^[A-Z]{1,2}\d[A-Z\d]?\s*\d[A-Z]{2}$/i', trim( (string) ( $r['zip'] ?? '' ) ) );
	if ( $addr && ! $s42_find ) {
		$ct .= '<dt>Address</dt><dd>' . esc_html( $addr ) . '</dd>';
	}
	$soc = array();
	foreach ( array( 'facebook' => 'Facebook', 'social_instagram' => 'Instagram' ) as $k => $lab ) {
		if ( ukfd_has( $r[ $k ] ) && ukfd_url_ok( trim( $r[ $k ] ) ) ) {
			$soc[] = '<a href="' . esc_url( trim( $r[ $k ] ) ) . '" rel="noopener" target="_blank">' . $lab . '<span class="uf-sr"> (opens in a new tab)</span></a>';
		}
	}
	if ( $soc ) {
		$ct .= '<dt>Social</dt><dd>' . implode( ' · ', $soc ) . '</dd>';
	}
	$cth = '<section class="uf-box uf-contact" aria-labelledby="uf-ct-h"><h2 id="uf-ct-h">' . ukfd_icon( 'phone' ) . 'Contact</h2>' . ( $ct ? '<dl class="uf-cdl">' . $ct . '</dl>' : '' ) .
		( $cacts ? '<div class="uf-cacts">' . $cacts . '</div>' : '' ) . ( $web ? '<p class="uf-url">' . esc_html( ukfd_domain( $web ) ) . '</p>' : '' ) . '</section>';

	/* nearby + map data */
	$cross_sea_dropped = false;
	$near  = ukfd_venue_nearby( $r, 6, $cross_sea_dropped );
	if ( function_exists( 'ukfd_il_drop_noindex' ) ) { // 1.6.69.5: no noindexed venues in Nearby (only pages that had one change)
		$near = ukfd_il_drop_noindex( $near, function () use ( $r, &$cross_sea_dropped ) {
			$more_drop = false;
			$more = ukfd_venue_nearby( $r, 12, $more_drop );
			$cross_sea_dropped = $cross_sea_dropped || $more_drop;
			return $more;
		}, 6 );
	}
	$nbh   = '';
	$mnear = array();
	foreach ( $near as $i => $n ) {
		$num = $i + 1;
		list( $nic, $ncls ) = ukfd_type_icon( $n );
		$nurl = get_permalink( $n['post_id'] );
		$nt   = html_entity_decode( $n['post_title'], ENT_QUOTES );
		$loc  = implode( ', ', array_filter( array( $n['city'], $n['county'] ) ) );
		$meta = array( number_format( (float) $n['mi'], 1 ) . ' miles' );
		$pr   = function_exists( 'ukfd_card_day_price' ) ? ukfd_card_day_price( $n ) : '';
		if ( '' !== $pr ) {
			$meta[] = $pr;
		}
		$nnf = strtolower( trim( (string) $n['night_fishing'] ) );
		$nci = ukfd_closure_info( $n );
		$ncf = $nci && 'full' === $nci['scope'];
		$clab = trim( wp_strip_all_tags( ukfd_closure_chip( $n ) ) );
		if ( $clab ) {
			$meta[] = $clab;
		}
		if ( ! $ncf ) {
			if ( 'yes' === $nnf ) {
				$meta[] = 'Night fishing allowed';
			} elseif ( 'no' === $nnf ) {
				$meta[] = 'No night fishing';
			}
		}
		if ( ukfd_vtype( $n ) ) {
			$meta[] = ukfd_vtype( $n );
		}
		// Members-only waters: meta ends "· Club water · Members only" (or the syndicate / residents label).
		if ( function_exists( 'ukfd_is_members_only' ) && ukfd_is_members_only( $n ) ) {
			$ms = function_exists( 'ukfd_membership_status' ) ? ukfd_membership_status( $n ) : null;
			$meta[] = $ms ? $ms['label'] : 'Members only';
		}
		$nbh .= '<li class="uf-nbc uf-nbc-slim"><span class="uf-nnum" aria-hidden="true">' . $num . '</span><div class="uf-rh"><span class="uf-ticon ' . $ncls . '" aria-hidden="true">' . ukfd_icon( $nic ) . '</span><div><h3><a class="uf-rlink" href="' . esc_url( $nurl ) . '"><span class="uf-sr">' . $num . '. </span>' . esc_html( $nt ) . '</a></h3><p class="uf-rloc">' . esc_html( $loc ) . '</p>' . ( $meta ? '<p class="uf-nbc-meta">' . esc_html( implode( ' · ', $meta ) ) . '</p>' : '' ) . '</div></div></li>';
		$mnear[] = array( (float) $n['latitude'], (float) $n['longitude'], $nt, $nurl, $num );
	}

	$has_geo = is_numeric( $r['latitude'] ) && is_numeric( $r['longitude'] );
	$pinnote = 'postcode' === ( $r['pin_source'] ?? '' ) ? 'Pin shows the postcode area, not the exact entrance.' : 'Pin position is approximate.';
	$pinlink = '';
	if ( ! ukfd_pin_confirmed( $r ) ) {
		// 1.5.52: approximate pin = no maps link at all. Point to the venue's own official website (the existing website field),
		// else the club's hub page on this site. Never a personal contact (social profiles, email, phone).
		$pinnote = 'Pin position is approximate, so we don’t give map directions.';
		$pweb    = $web && ! preg_match( '#^https?://([^/]+\.)?(facebook|fb|instagram|twitter|x|tiktok|wa|whatsapp|gmail|hotmail|outlook)\.(com|me)\b#i', $web ) ? $web : '';
		$pclub   = 'official_club' === ( $r['source_type'] ?? '' );
		if ( $pweb ) {
			$plab    = $pclub ? 'Check the club’s website for directions' : 'Check the venue’s website for directions';
			$pinlink = '<a class="uf-btn green uf-pinweb" href="' . esc_url( $pweb ) . '" rel="noopener" target="_blank">' . ukfd_icon( 'globe' ) . esc_html( $plab ) . '<span class="uf-sr"> (opens in a new tab)</span></a>';
		} elseif ( function_exists( 'ukfd_club_hub_index' ) && ukfd_has( $r['club_or_owner'] ?? '' ) && isset( ukfd_club_hub_index()[ ukfd_club_slug_from_name( $r['club_or_owner'] ) ] ) && ( $hub = ukfd_club_hub_url( $r['club_or_owner'] ) ) ) {
			$pinlink = '<a class="uf-btn green uf-pinweb" href="' . esc_url( $hub ) . '">' . ukfd_icon( 'globe' ) . 'Check the club page for directions</a>';
		}
	}
	$loch    = '';
	// 1.6.41 ACCESS: location_notes (long directions) is no longer printed. Show the exact address + postcode, and an
	// optional one-line access note in our own words (inc/access-lines.php) only where it matters.
	$fa_parts = array_filter( array_map( 'trim', array_map( 'strval', array( $r['street'] ?? '', $r['city'] ?? '', $r['county'] ?? '', ( 'England' !== ( $r['country'] ?? 'England' ) ) ? $r['country'] : '' ) ) ) );
	$fa_zip   = trim( (string) ( $r['zip'] ?? '' ) );
	$fa_zip   = preg_match( '/^[A-Z]{1,2}\d[A-Z\d]?\s*\d[A-Z]{2}$/i', $fa_zip ) ? strtoupper( $fa_zip ) : '';
	$fa_lab   = in_array( (int) $id, ukfd_satnav_postcode_ids(), true ) ? 'Nearest postcode (sat-nav)' : 'Postcode';
	$fa_acc   = ukfd_access_lines()[ (int) $id ] ?? '';
	$fa_acch  = '';
	if ( '' !== $fa_acc && preg_match( '/^(Access|Sat-nav|what3words|Parking):\s*(.+)$/', $fa_acc, $fam ) ) {
		$fa_acch = '<p class="uf-access">' . ukfd_access_line_html( $fam[1], $fam[2] ) . '</p>';
	}
	$findh = ( $fa_parts || $fa_zip ) ? '<h3 class="uf-sub3">Address</h3><p class="uf-find uf-addr2">' . esc_html( implode( ', ', $fa_parts ) ) . ( $fa_zip ? ( $fa_parts ? '<br>' : '' ) . '<strong>' . esc_html( $fa_lab ) . ': ' . esc_html( $fa_zip ) . '</strong>' : '' ) . '</p>' : '';
	$findh .= $fa_acch;
	if ( ! $has_geo && $findh ) {
		$loch = '<section class="uf-box" aria-labelledby="uf-loc-h"><h2 id="uf-loc-h">' . ukfd_icon( 'pin' ) . ukfd_h( $r, 'loc' ) . '</h2>' . $findh . '</section>';
	}
	if ( $has_geo ) {
		$loch = '<section class="uf-box" aria-labelledby="uf-loc-h"><h2 id="uf-loc-h">' . ukfd_icon( 'pin' ) . ukfd_h( $r, 'loc' ) . '</h2>' .
			'<div class="uf-vmap" data-uf-vmap role="region" aria-label="Map of ' . esc_attr( $name ) . ' and nearby venues"><p class="uf-map-ph">Map loads here.</p></div>' .
			'<div class="uf-mleg"><span><i class="m1"></i>' . esc_html( $name ) . '</span>' . ( $mnear ? '<span><i class="m2"></i>Nearby venues (numbered as below)</span>' : '' ) . '</div>' .
			'<p class="uf-meta">' . esc_html( $pinnote ) . '</p>' . $findh . $pinlink . ( $dir ? '<a class="uf-btn" href="' . esc_url( $dir ) . '" rel="noopener" target="_blank">' . ukfd_icon( 'pin' ) . 'Directions<span class="uf-sr"> (Google Maps, opens in a new tab)</span></a>' : '' ) .
			'<script type="application/json" id="uf-vmapdata">' . wp_json_encode( array( 'main' => array( (float) $r['latitude'], (float) $r['longitude'], $name ), 'near' => $mnear ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . '</script></section>';
	}

	/* reviews (GeoDirectory's own reviews + form, printed once) */
	/* 1.6.69 THIN-WORDING: hide the empty review form until a venue has at least one comment (comments_open alone always showed the form). */
	$rev = '';
	if ( (int) get_comments_number( $id ) > 0 ) {
		$rv = do_shortcode( '[gd_single_reviews]' );
		if ( trim( wp_strip_all_tags( $rv, true ) ) !== '' ) {
			$rev = '<section class="uf-box uf-reviews" aria-labelledby="uf-rev-h"><h2 id="uf-rev-h">' . ukfd_icon( 'rules' ) . 'Reviews</h2>' . $rv . '</section>';
		}
	}

	/* mobile bar */
	$mbar = '';
	if ( $tel_public || $dir || $web || $dayu || $lodgeu ) {
		// 1.5.45 (REVIEW-1544 SHOULD-2): "Day tickets" leads the bar (gold) when the club sells them through its ticket page.
		$dayb  = $dayu ? '<a class="' . ( $ci ? '' : 'g' ) . '" href="' . esc_url( $dayu ) . '" rel="nofollow noopener" target="_blank">' . ukfd_icon( 'ticket' ) . 'Day tickets<span class="uf-sr"> (club site, opens in a new tab)</span></a>' : '';
		$callb = $tel_public ? '<a class="' . ( $ci ? ( $cfull ? 'off' : '' ) : ( $dayu ? '' : 'g' ) ) . '" href="' . esc_attr( $tel_public ) . '">' . ukfd_icon( 'phone' ) . 'Call</a>' : '';
		$dirb  = $dir ? '<a href="' . esc_url( $dir ) . '" rel="noopener" target="_blank">' . ukfd_icon( 'pin' ) . 'Directions<span class="uf-sr"> (opens in a new tab)</span></a>' : '';
		$webb  = $web ? '<a' . ( $ci ? ' class="g"' : '' ) . ' href="' . esc_url( $web ) . '" rel="noopener" target="_blank">' . ukfd_icon( 'globe' ) . 'Website<span class="uf-sr"> (opens in a new tab)</span></a>' : '';
		// With a closure notice the website (where the notice is) is the main action.
		$lodb  = $lodgeu ? '<a href="' . esc_url( $lodgeu ) . '" rel="nofollow noopener" target="_blank">' . ukfd_icon( 'cabin' ) . 'Lodges<span class="uf-sr"> (venue’s own site, opens in a new tab)</span></a>' : ''; // 1.5.90
		if ( $lodb && $webb && $lodgeu === $web ) {
			$webb = ''; // same link twice: keep the lodge one
		}
		$nbb  = $near ? '<a href="#uf-nb-h">' . ukfd_icon( 'pin' ) . 'Nearby</a>' : ''; // 1.6.34 BOUNCE: in-page jump to Nearby venues
		$mbar = '<nav class="uf-mbar" aria-label="Quick actions">' . ( $ci ? $webb . $dayb . $dirb . $callb : $dayb . $callb . $lodb . $dirb . $webb ) . $nbb . '</nav>';
	}

	$addrline = trim( implode( ', ', array_filter( array_map( 'trim', array_map( 'strval', array( $r['street'] ?? '', $r['city'] ?? '', $r['county'] ?? '', ( 'England' !== ( $r['country'] ?? 'England' ) ) ? $r['country'] : '' ) ) ) ) ) . ' ' . trim( (string) ( $r['zip'] ?? '' ) ) ); // 1.5.55: nation outside England

	ob_start();
	?>
	<div class="uf uf-venue<?php echo $mbar ? ' has-mbar' : ''; ?>">
		<div class="uf-wrap">
			<nav class="uf-crumb" aria-label="Breadcrumb"><?php echo implode( ' <span aria-hidden="true">›</span> ', $cr ); // phpcs:ignore ?></nav>
			<div class="uf-vg">
				<header class="uf-vh">
					<div class="uf-ttl"><span class="uf-ticon <?php echo esc_attr( $icls ); ?>" aria-hidden="true"><?php echo ukfd_icon( $ic ); // phpcs:ignore ?></span><h1><?php echo esc_html( $name ); ?></h1></div>
					<?php echo $notice; // phpcs:ignore ?>
					<?php if ( '' !== $addrline ) : ?><p class="uf-addr"><?php echo ukfd_icon( 'pin' ); // phpcs:ignore ?><span><?php echo esc_html( $addrline ); ?></span></p><?php endif; ?>
					<?php echo function_exists( 'ukfd_nt_line' ) ? ukfd_nt_line( $r ) : ''; // phpcs:ignore -- 1.6.0 NEARBY-TOWNS ?>
					<?php echo function_exists( 'ukfd_verified_tick' ) ? ukfd_verified_tick( $r['post_id'] ) : ''; // phpcs:ignore -- ideas-1101, off by default ?>
					<?php if ( $trust ) : ?><p class="uf-trust"><?php echo esc_html( $trust ); ?></p><?php endif; // 1.5.51: "Report a change" is now a button in the row below ?>
					<?php if ( $strip ) : ?><p class="uf-strip"><?php echo implode( '', array_map( function ( $x ) { return '<span>' . esc_html( $x ) . '</span>'; }, $strip ) ); // phpcs:ignore ?></p><?php endif; ?>
					<?php if ( $chips ) : ?><div class="uf-tags uf-vchips"><?php echo $chips; // phpcs:ignore ?></div><?php endif; ?>
					<?php if ( $acts ) : ?><div class="uf-vacts"><?php echo $acts; // phpcs:ignore ?></div><?php endif; ?>
					<?php if ( $bookm ) : ?><div class="uf-vbookm"><?php echo str_replace( array( 'uf-joinn-', 'uf-clubn-' ), array( 'uf-joinm-', 'uf-clubm-' ), $bookm ); // second copy: its own helper-text id // phpcs:ignore -- phones: header buttons are replaced by the bottom bar, so the booking button shows here ?></div><?php endif; ?>
					<?php echo ukfd_venue_tools( $r ); // 1.5.51 Save / Compare / Share / Report a change // phpcs:ignore ?>
					<?php echo function_exists( 'ukfd_tips_jump' ) ? ukfd_tips_jump( $r ) : ''; // phpcs:ignore -- 1.6.69.4 tip jump near title ?>
				</header>
				<div class="uf-banner" role="img" aria-label="Illustration of a fishing lake"><span class="uf-illus">Illustration – no photos of this venue yet</span></div>
				<?php echo $csbox; // phpcs:ignore -- close-season notice, full width above About ?>
				<?php echo $abouth; // phpcs:ignore -- About sits in the DOM before Key facts and official sections ?>
				<aside class="uf-vside" aria-label="Key facts and contact"><?php echo $kfh . ( function_exists( 'ukfd_tips_teaser' ) ? ukfd_tips_teaser( $r ) : '' ) . $cth; // phpcs:ignore -- Key facts before official sections in the source; desktop grid stacks this beside About ?></aside>
				<div class="uf-vmain">
					<?php echo $fach . $winh . $nfh . $rulesh . $tickh . $gaph . $loch; // phpcs:ignore -- 1.6.69.7 unique official sections first; tips / nearby / weather sit below the grid ?>
				</div>
			</div>
			<?php echo function_exists( 'ukfd_weather_box' ) ? ukfd_weather_box( $r, true ) : ''; // phpcs:ignore -- 1.6.69.7 compact weather below unique facts ?>
			<?php echo function_exists( 'ukfd_tips_section' ) ? ukfd_tips_section( $r ) : ''; // phpcs:ignore ?>
			<?php
			$arl = ukfd_venue_area_links( $r );
			$nx  = function_exists( 'ukfd_b39_nextsteps' ) ? ukfd_b39_nextsteps( $r ) : ( function_exists( 'ukfd_b34_next' ) && ! function_exists( 'ukfd_b39_strip' ) ? ukfd_b34_next( $r, $near ) : '' );
			?>
			<?php if ( $nbh ) : ?>
			<section class="uf-sec uf-nearby" aria-labelledby="uf-nb-h"><h2 id="uf-nb-h">Nearby venues</h2><p class="uf-sub">Commercially-run waters first, then by distance.<?php if ( ! empty( $cross_sea_dropped ) ) { echo ' Waters across the Irish Sea are left out when there are at least three venues on the same side.'; } ?><?php if ( $alsoh ) { echo ' Other waters run by this club are listed under “' . ( ukfd_club_membership_confirmed( $r['club_or_owner'] ?? '' ) ? 'Also on this membership' : 'Also run by this club' ) . '”.'; } ?></p><ol class="uf-nbs uf-nbs-slim"><?php echo $nbh; // phpcs:ignore ?></ol><?php echo $nx; // phpcs:ignore ?><?php echo $arl; // phpcs:ignore ?></section>
			<?php elseif ( '' !== $arl || '' !== $nx ) : // 1.6.31 INDEX: town + county links on every venue page, also with no nearby list ?>
			<section class="uf-sec uf-nearby uf-arealinks-only" aria-label="More fishing in this area"><?php echo $nx . $arl; // phpcs:ignore ?></section>
			<?php endif; ?>
			<?php echo function_exists( 'ukfd_sv_nl_box' ) ? ukfd_sv_nl_box( 'venue' ) : ''; // phpcs:ignore -- 1.6.37 newsletter under Nearby ?>
			<?php if ( function_exists( 'ukfd_b34_similar' ) ) { echo ukfd_b34_similar( $r, $near ) . ( $rev ? '<div class="uf-b34rev">' . $rev . '</div>' : '' ); } elseif ( $rev ) { echo $rev; } // phpcs:ignore -- 1.6.34 BOUNCE ?>
		</div>
		<?php echo $mbar; // phpcs:ignore ?>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * 1.5.46 (ROD-LICENCE-COUNTRY, approved by Damon 6 Oct 2026): rod licence line for a venue page, keyed on the venue's country.
 * Wording checked on the official pages on 6 Oct 2026 (sources: /workspace/launch/rod-licence/sources/*-20261006.txt, gov-*.txt):
 *  - GOV.UK "When you need a licence": a rod fishing licence is needed in England (except the River Tweed) and Wales;
 *    children under 13 do not need one (junior 13–16). The licence is sold on GOV.UK / by the Environment Agency.
 *  - Natural Resources Wales: "We do not issue rod licences" – the same licence, bought on GOV.UK; needed at 13 or over.
 *  - GOV.UK "Fishing in Scotland and Northern Ireland": no licence anywhere in Scotland except the Border Esk region;
 *    Northern Ireland needs a rod licence and angling permit from a Northern Irish agency (DAERA or Loughs Agency; ages differ).
 * No prices are shown. Scotland returns '' (a Border Esk venue would need the England and Wales line by hand).
 * 1.5.55 (NATIONS, approved by Damon 7 Oct 2026): Scotland gets a positive line ("No rod licence is needed in Scotland, but you
 * must have the fishery's permit"); Northern Ireland names the licence area (DAERA or Loughs Agency, from key_rules) and the
 * price table lists the NI licence (ukfd_ni_licence_rows()).
 */
function ukfd_rod_licence_line( $r ) {
	$c   = strtolower( trim( (string) ( $r['country'] ?? '' ) ) );
	$ext = '<span class="uf-sr"> (opens in a new tab)</span>';
	$gov = 'https://www.gov.uk/fishing-licences/buy-a-fishing-licence';
	$txt = '';
	$url = '';
	$lnk = '';
	if ( in_array( $c, array( 'england', '' ), true ) ) {
		// River Tweed in England is outside the Environment Agency licence area (GOV.UK).
		if ( preg_match( '/\bTweed\b/i', (string) ( $r['river_name'] ?? '' ) . ' ' . (string) ( $r['post_title'] ?? '' ) ) ) {
			return '';
		}
		$txt = 'You also need an Environment Agency rod licence (age 13+).';
		$url = $gov;
		$lnk = 'Buy on GOV.UK';
	} elseif ( 'wales' === $c ) {
		$txt = 'You also need a rod licence (age 13+) – the England and Wales licence, sold on GOV.UK.';
		$url = $gov;
		$lnk = 'Buy on GOV.UK';
	} elseif ( 'northern ireland' === $c && 'loughs' === ukfd_ni_licence_area( $r ) ) {
		$txt = 'This water is in the Loughs Agency licence area: you need a Loughs Agency rod licence, or a DAERA full season game rod licence with a £1 Loughs Agency endorsement, at any age, as well as the permit.';
		$url = 'https://www.nidirect.gov.uk/articles/endorsements-fish-both-daera-and-loughs-agency';
		$lnk = 'Check on nidirect';
	} elseif ( 'northern ireland' === $c ) {
		$txt = 'This water is in the DAERA licence area: you also need a Northern Ireland rod licence (age 12+) as well as the permit or day ticket – England and Wales licences aren’t valid in NI.';
		$url = 'https://www.nidirect.gov.uk/articles/angling-rod-licences-explained';
		$lnk = 'Check on nidirect';
	} elseif ( 'scotland' === $c ) {
		$txt = 'No rod licence is needed in Scotland, but you must have the fishery’s permit.';
		$url = 'https://www.gov.uk/fishing-licences/fishing-in-scotland-and-northern-ireland';
		$lnk = 'Check on GOV.UK';
	}
	if ( '' === $txt ) {
		return ''; // anything unknown: no line
	}
	return '<p class="uf-licline">' . esc_html( $txt ) . ' <a href="' . esc_url( $url ) . '" rel="noopener" target="_blank">' . esc_html( $lnk ) . $ext . '</a></p>';
}
