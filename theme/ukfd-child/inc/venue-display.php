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
	return 'Night fishing: ' . $night;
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
