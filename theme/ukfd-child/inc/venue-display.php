<?php
/**
 * 1.6.70: public wording for venue facts.
 * Unknown fields stay hidden (no "Not yet listed" filler). A night=yes row keeps that yes,
 * but a published eligibility note is shown instead of a bare "Night fishing allowed".
 * These functions only read the text they are given. They do not invent prices, rules or a no.
 */
defined( 'ABSPATH' ) || exit;

/**
 * Clauses from night_fishing_notes that already say who may fish at night.
 * Returns that published wording, or '' when the notes do not restrict eligibility.
 *
 * @param string $notes Cleaned night_fishing_notes (research tails already removed).
 */
function ukfd_night_eligibility_text( $notes ) {
	$notes = trim( preg_replace( '/\s+/u', ' ', (string) $notes ) );
	if ( '' === $notes ) {
		return '';
	}
	$parts = preg_split( '/\s*(?:;|\.)\s*/u', $notes, -1, PREG_SPLIT_NO_EMPTY );
	$hit   = array();
	foreach ( $parts as $p ) {
		$p = trim( $p, " \t." );
		if ( ukfd_night_clause_is_eligibility( $p ) ) {
			$hit[] = $p;
		}
	}
	if ( ! $hit ) {
		return '';
	}
	$out = '';
	foreach ( $hit as $p ) {
		$next = '' === $out ? $p : $out . '; ' . $p;
		if ( strlen( $next ) > 220 ) {
			break;
		}
		$out = $next;
	}
	return '' !== $out ? $out : $hit[0];
}

/** True when this one clause is published eligibility, not a general night note. */
function ukfd_night_clause_is_eligibility( $c ) {
	$c = trim( (string) $c );
	if ( '' === $c ) {
		return false;
	}
	$who = array(
		'/\b(?:ticket|permit)\s+holders?\s+only\b/iu',
		'/\bonly\b[^.;]{0,40}\b(?:ticket|permit)\s+holders?\b/iu',
		'/\b(?:members?|lodge\s+guests?|cabin\s+guests?|syndicate\s+members?|residents?)\s+only\b/iu',
		'/\bfor\s+members\s+only\b/iu',
		'/\bday\s+tickets?\b[^.;]{0,80}\b(?:daylight\s+only|dawn(?:\s+to\s+|\s*[-–]\s*)dusk)\b/iu',
		'/\bdaylight\s+only\b/iu',
		'/\b(?:some|certain|selected|specimen)\s+lakes?\b[^.;]{0,40}\bonly\b/iu',
		'/\blakes?\s+[0-9A-Z&][^.;]{0,24}\bonly\b/iu',
	);
	foreach ( $who as $re ) {
		if ( preg_match( $re, $c ) ) {
			return true;
		}
	}
	if ( ! preg_match( '/\b(?:by\s+(?:prior\s+)?(?:arrangement|appointment|permit)|with\s+(?:prior\s+)?permission|prior\s+arrangement)\b/iu', $c ) ) {
		return false;
	}
	if ( preg_match( '/\b(?:night|fish|ticket|member|permit|angler)\b/iu', $c ) ) {
		return true;
	}
	// The clause is the restriction itself ("by permit"), not a sentence that merely contains those words.
	return (bool) preg_match( '/^(?:night\s+fishing\s+)?(?:by\s+(?:prior\s+)?(?:arrangement|appointment|permit)|with\s+(?:prior\s+)?permission|prior\s+arrangement)\b[. ]*$/iu', $c );
}

/**
 * Public label when night_fishing is an exact yes.
 * '' phrase → "Night fishing allowed". A note that already starts "Night fishing" is used as stored.
 */
function ukfd_night_yes_label( $phrase ) {
	$phrase = trim( (string) $phrase );
	if ( '' === $phrase ) {
		return 'Night fishing allowed';
	}
	if ( preg_match( '/^night fishing\b/iu', $phrase ) ) {
		return $phrase;
	}
	return 'Night fishing: ' . $phrase;
}

/**
 * Chip / compare-facing night label from the stored night_fishing value and cleaned notes.
 * '' when the field is blank or unclear (those stay hidden). Notes are used only for an exact yes.
 */
function ukfd_night_chip_label( $night, $notes = '' ) {
	$night = trim( (string) $night );
	$low   = strtolower( $night );
	if ( '' === $low || 'unclear' === $low ) {
		return '';
	}
	if ( 'no' === $low ) {
		return 'No night fishing';
	}
	if ( 'yes' === $low ) {
		return ukfd_night_yes_label( ukfd_night_eligibility_text( $notes ) );
	}
	// "Allowed Members" is the stored members rule, not a new permission. Junior wording is added only from the notes.
	if ( preg_match( '/^(?:allowed\s+)?members?(?:\s+only)?$/iu', $night ) ) {
		$junior = ukfd_night_junior_clause( $notes );
		return 'Night fishing: members only' . ( '' !== $junior ? '; ' . $junior : '' );
	}
	return 'Night fishing: ' . $night;
}

/** A junior clause already written in the night notes, or ''. */
function ukfd_night_junior_clause( $notes ) {
	$parts = preg_split( '/\s*(?:;|\.)\s*/u', trim( (string) $notes ), -1, PREG_SPLIT_NO_EMPTY );
	foreach ( (array) $parts as $p ) {
		$p = trim( $p, " \t." );
		if ( '' !== $p && preg_match( '/\bjunior/iu', $p ) ) {
			return $p;
		}
	}
	return '';
}

/**
 * Sentence appended to the venue meta description. Exact yes/no only, matching the previous description.
 * A plain yes is " Night fishing allowed." so a night price can still replace that sentence.
 * A conditional yes keeps the published eligibility in the sentence.
 */
function ukfd_night_desc_sentence( $night, $notes = '' ) {
	$low = strtolower( trim( (string) $night ) );
	if ( 'yes' === $low ) {
		return ' ' . rtrim( ukfd_night_chip_label( 'yes', $notes ), '.' ) . '.';
	}
	if ( 'no' === $low ) {
		return ' No night fishing.';
	}
	return '';
}

/**
 * 1.6.71: "Details last checked" plus the rest of the sentence (": October 2026 …"), or null.
 * The date text is not rewritten.
 */
function ukfd_checked_link_parts( $sentence ) {
	if ( preg_match( '/^(Details last checked)(: .+)$/u', trim( (string) $sentence ), $m ) ) {
		return array( $m[1], $m[2] );
	}
	return null;
}

/** True when a price label states a day duration and does not state a season or membership. */
function ukfd_offer_label_is_day( $name ) {
	$l = strtolower( trim( (string) $name ) );
	if ( '' === $l || preg_match( '/\b(?:season|annual|membership|yearly)\b/u', $l ) ) {
		return false;
	}
	return (bool) preg_match( '/\b(?:half[-\s]?day|day)\b/u', $l );
}

/**
 * 1.6.71: public schema Offers. A price becomes an Offer only when its duration is in the field or the label.
 * Guest tickets are left out: member-accompanied eligibility is not modeled as a public offer.
 * A night price is left out when night is not an exact yes, or the notes already restrict who may fish.
 * Visible price rows are not changed here.
 *
 * @param array $r          Venue row (night_fishing, night_fishing_notes, numeric price fields).
 * @param array $price_rows Rows from ukfd_venue_prices(): name, price text, group, field.
 * @param string|null $night_notes Cleaned notes; null reads night_fishing_notes.
 */
function ukfd_venue_public_offers( $r, $price_rows, $night_notes = null ) {
	$notes = null === $night_notes ? (string) ( $r['night_fishing_notes'] ?? '' ) : (string) $night_notes;
	$yes   = 'yes' === strtolower( trim( (string) ( $r['night_fishing'] ?? '' ) ) );
	$elig  = ukfd_night_eligibility_text( $notes );
	$out   = array();
	foreach ( $price_rows as $row ) {
		$field = (string) ( $row[3] ?? '' );
		$group = (string) ( $row[2] ?? '' );
		$name  = (string) ( $row[0] ?? '' );
		if ( 'guest_ticket' === $field || 'Guest' === $group ) {
			continue;
		}
		if ( 'Night' === $group ) {
			if ( ! $yes || '' !== $elig ) {
				continue;
			}
		} elseif ( 'Day' === $group ) {
			if ( 'concession_price' === $field ) {
				if ( ! ukfd_offer_label_is_day( $name ) ) {
					continue;
				}
			} elseif ( ! preg_match( '/^(?:day_per_angler|day_1rod|day_2rod|day_3rod|half_day)$/', $field ) ) {
				continue;
			}
		} else {
			continue;
		}
		if ( ! isset( $r[ $field ] ) || ! is_numeric( $r[ $field ] ) || (float) $r[ $field ] <= 0 ) {
			continue;
		}
		$out[] = array(
			'@type'         => 'Offer',
			'name'          => $name,
			'price'         => number_format( (float) $r[ $field ], 2, '.', '' ),
			'priceCurrency' => 'GBP',
		);
	}
	return $out;
}

/** A dogs note that limits how dogs may be on site (lead, owner, control, permission). */
function ukfd_dog_note_is_condition( $note ) {
	return (bool) preg_match( '/\b(?:only|lead|leash|control|owner|permission|arrangement|ask first)\b/iu', (string) $note );
}

/**
 * Parking "no" wording from facilities notes. A bare no stays ''.
 * A stored qualification ("no on site parking") is returned unchanged in case, not rewritten into a new claim.
 */
function ukfd_parking_no_wording( $facilities_notes ) {
	$parts = preg_split( '/\s*;\s*/u', trim( (string) $facilities_notes ) );
	foreach ( (array) $parts as $c ) {
		$c = trim( $c );
		if ( '' === $c || ! preg_match( '/\b(?:parking|car parks?)\b/iu', $c ) ) {
			continue;
		}
		if ( preg_match( '/\b(?:on[-\s]?site|off[-\s]?site|street|nearby|limited|permit|only)\b/iu', $c ) ) {
			return $c;
		}
	}
	return '';
}

/**
 * Sentences that already state a tariff year and a day-only / day-and-night split.
 * Returned whole. Amounts are not read out or rewritten.
 */
function ukfd_price_scope_line( $text ) {
	$year = array();
	$dur  = array();
	foreach ( preg_split( '/(?<=[.!?])\s+|\s*;\s*/u', trim( (string) $text ) ) as $s ) {
		$s = trim( $s );
		if ( '' === $s ) {
			continue;
		}
		$has_year = (bool) preg_match( '/\b(?:19|20)\d{2}\b/u', $s );
		$has_dur  = (bool) preg_match( '/day\s*\+\s*night|day and night|day[-\s]?only/iu', $s );
		if ( $has_dur ) {
			$dur[] = $s;
		} elseif ( $has_year && preg_match( '/tariff|price|season/iu', $s ) ) {
			$year[] = $s;
		}
	}
	if ( ! $dur ) {
		return '';
	}
	return implode( ' ', array_merge( $year, $dur ) );
}

/** True when the URL itself is a permit page (path or query). Not a membership page. */
function ukfd_url_is_permit( $url ) {
	return (bool) preg_match( '/permit/i', (string) $url );
}

/** Header action for a join/membership URL. A permit URL is not "Join the club". */
function ukfd_join_action_label( $url ) {
	return ukfd_url_is_permit( $url ) ? 'Get a permit' : 'Join the club';
}

/** Tickets-box label for membership_url. */
function ukfd_membership_page_label( $url ) {
	return ukfd_url_is_permit( $url ) ? 'Permits page' : 'Club membership page';
}

/**
 * 1.6.71: a whole-venue sentence already shown in the description, e.g. "Fishing is suspended."
 * Only a sentence that starts that way. Night-only or one-lake wording is not treated as a closure.
 * Returns the sentence unchanged, or ''.
 */
function ukfd_explicit_fishing_suspension( $text ) {
	foreach ( preg_split( '/(?<=[.!])\s+/u', trim( (string) $text ) ) as $s ) {
		$s = trim( $s );
		if ( '' === $s || ! preg_match( '/^(?:all\s+|the\s+)?fishing(?:\s+(?:is|has been))?\s+suspended\b/iu', $s ) ) {
			continue;
		}
		return preg_match( '/[.!?]$/u', $s ) ? $s : $s . '.';
	}
	return '';
}
