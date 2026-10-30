<?php
/**
 * HIDE-AGGREGATORS (trial, 28 Oct 2026): temporarily hide Swimbooker, GoCatch, DigiTickets, LiveIt and slfbooking.co.uk everywhere on the site.
 * Reversible: set UKFD_HIDE_AGGREGATORS to false (or define it false in wp-config.php) and everything shows again.
 * No data is changed; values are filtered at display time. Backup of every affected value + restore script:
 * /workspace/swim-gocatch-backup/
 * Where a venue's booking link was Swimbooker/GoCatch, the "Book online" button goes and the venue's own
 * official website (or phone) is the route instead; no dead buttons.
 */
defined( 'ABSPATH' ) || exit;

if ( ! defined( 'UKFD_HIDE_AGGREGATORS' ) ) {
	define( 'UKFD_HIDE_AGGREGATORS', true );
}

function ukfd_hide_agg() {
	return (bool) UKFD_HIDE_AGGREGATORS;
}

/** True for a hidden third-party booking URL (any subdomain): Swimbooker, GoCatch, DigiTickets, LiveIt, slfbooking.co.uk.
 * Kept on purpose (Damon, 30 Oct 2026): Clubmate, Fishing Passport, Canal & River Trust, DAERA. */
function ukfd_is_agg_url( $u ) {
	$h = strtolower( (string) wp_parse_url( trim( (string) $u ), PHP_URL_HOST ) );
	return (bool) preg_match( '/(^|\.)(swimbooker\.com|gocatch\.fish|digitickets\.co\.uk|liveit\.io|slfbooking\.co\.uk)$/', $h );
}

/** A URL with aggregator links blanked when the switch is on. */
function ukfd_agg_url( $u ) {
	return ( ukfd_hide_agg() && ukfd_is_agg_url( $u ) ) ? '' : $u;
}

/** Display text with Swimbooker / GoCatch mentions reworded to "online" when the switch is on. */
function ukfd_agg_text( $s ) {
	if ( ! ukfd_hide_agg() || ! is_string( $s ) || ! preg_match( '/swim\s?booker|go\s?catch|digitickets|liveit\.io|slfbooking/i', $s ) ) {
		return $s;
	}
	$n = '(?:swim\s?booker|go\s?catch)(?:\.fish|\.com)?(?:\s*\(Catch\))?';
	$s = preg_replace( '/<a\b[^>]*(?:swimbooker|gocatch|digitickets|liveit\.io|slfbooking)[^>]*>(.*?)<\/a>/is', '$1', $s );
	$s = preg_replace( '#\s*\(?https?://[^\s)]*(?:digitickets\.co\.uk|liveit\.io|slfbooking\.co\.uk)[^\s)]*\)?#i', '', $s );
	$s = preg_replace( '/\s*\([^()]*' . $n . '[^()]*\)/i', '', $s );                  // "(free Swimbooker membership needed)", "(gocatch.fish)"
	$s = preg_replace( '/\b' . $n . '\s+(booking\s+)?emails/i', 'booking emails', $s );    // "SwimBooker booking emails"
	$s = preg_replace( '/\b(?:free\s+)?' . $n . '\s+membership/i', 'free online membership', $s );
	$s = preg_replace( '/\b(?:via|through|on|using|with)\s+(?:the\s+)?' . $n . '(?:\s+(?:app|platform|website|site))?/i', 'online', $s );
	$s = preg_replace( '/\b' . $n . '\b/i', 'online booking', $s );
	$s = preg_replace( '/\bonline online\b/i', 'online', $s );
	$s = preg_replace( '/(booked|book|bookable|pre-booked|pre-book|reservation|bookings?)\s+online\s+online\b/i', '$1 online', $s );
	return preg_replace( '/  +/', ' ', $s );
}

/** Text fields shown on the site that may mention them. */
function ukfd_agg_row( $r ) {
	if ( ! ukfd_hide_agg() || ! is_array( $r ) ) {
		return $r;
	}
	foreach ( array( 'booking_url', 'join_online_url', 'permit_online_url', 'membership_url' ) as $k ) {
		if ( isset( $r[ $k ] ) ) {
			$r[ $k ] = ukfd_agg_url( $r[ $k ] );
		}
	}
	foreach ( array( 'post_content', 'price_notes', 'key_rules', 'night_fishing_notes', 'payment_methods', 'membership_notes', 'open_hours', 'bait_rules', 'tackle_rules', 'post_excerpt' ) as $k ) {
		if ( isset( $r[ $k ] ) ) {
			$r[ $k ] = ukfd_agg_text( $r[ $k ] );
		}
	}
	return $r;
}

add_filter( 'the_content', 'ukfd_agg_text', 20 );
add_filter( 'get_the_excerpt', 'ukfd_agg_text', 20 );
