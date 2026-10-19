<?php
/**
 * 1.6.12 WINTER (Damon, 19 Oct 2026; approved for live on its own): winter opening for venues with places to stay.
 * Fact check: /workspace/winter-lodges/ (summary.md, confirmed.csv). Official sites only; read 19 Oct 2026.
 * Only venues where the official quote covers the accommodation, the whole site or the touring/camping site get a line.
 * Rows where only the FISHING is open all year are never shown here (that says nothing about the lodges).
 *
 * Data (written by the one-off data runner, venue data only, same pattern as hot_tub / lake_exclusive):
 *   winter_open    'yes' (open in winter) | 'closed' (closed for part of the winter) | blank. Blank is never labelled.
 *   winter_notes   short visible facts from the official site, e.g. "Short breaks, weekly holidays and 5-month leases
 *                  November to March; closed 23-28 December".
 *   winter_source  official URL + " (read YYYY-MM-DD)" (admin field).
 *   winter_until   YYYY-MM-DD (admin field). After this date the line is hidden automatically, so last winter's dates
 *                  never show as current. Closures: the reopening date. Open-in-winter rows: end of this winter.
 * Venue page: a small "Winter" box right after On site (where Places to stay and Hot tub are), e.g.
 *   Open in winter  Short breaks ... (official site, checked 19 Oct 2026)
 *   Winter closure  Site closed 13 November 2026 to 1 March 2027 (official site, checked 19 Oct 2026)
 * Not shown on venues marked permanently closed. No filter or chip yet (see report: possible ?win=yes later).
 */
defined( 'ABSPATH' ) || exit;

/** 'yes' | 'closed' | '' (blank, unknown, or past winter_until). */
function ukfd_winter_state( $r ) {
	$s = strtolower( trim( (string) ( $r['winter_open'] ?? '' ) ) );
	if ( ! in_array( $s, array( 'yes', 'closed' ), true ) ) {
		return '';
	}
	$u = trim( (string) ( $r['winter_until'] ?? '' ) );
	if ( preg_match( '/^20\d\d-\d\d-\d\d$/', $u ) && current_time( 'Y-m-d' ) > $u ) {
		return ''; // out of date: hide rather than show last winter's facts
	}
	return $s;
}

/** array( official URL, 'j M Y' date read ) from winter_source. */
function ukfd_winter_source( $r ) {
	$s = (string) ( $r['winter_source'] ?? '' );
	$u = '';
	$d = '';
	if ( preg_match( '#https?://[^\s()]+#', $s, $m ) ) {
		$u = rtrim( $m[0], '.,;' );
	}
	if ( preg_match( '/\b(20\d\d-\d\d-\d\d)\b/', $s, $m ) && ( $ts = strtotime( $m[1] . ' 12:00:00' ) ) ) {
		$d = date_i18n( 'j M Y', $ts );
	}
	return array( $u, $d );
}

/** The Winter box (escaped HTML) or ''. */
function ukfd_winter_box_html( $r ) {
	$st = ukfd_winter_state( $r );
	if ( '' === $st ) {
		return '';
	}
	$txt = trim( wp_strip_all_tags( (string) ( $r['winter_notes'] ?? '' ) ) );
	if ( '' === $txt ) {
		$txt = 'yes' === $st ? 'Open in winter' : 'Closed for part of the winter';
	}
	$txt = function_exists( 'ukfd_ucfirst' ) ? ukfd_ucfirst( $txt ) : ucfirst( $txt );
	list( $u, $d ) = ukfd_winter_source( $r );
	$src = ( $u && ( ! function_exists( 'ukfd_url_ok' ) || ukfd_url_ok( $u ) ) )
		? '<a href="' . esc_url( $u ) . '" rel="noopener nofollow" target="_blank">official site<span class="uf-sr"> (opens in a new tab)</span></a>'
		: 'official site';
	$lab = 'yes' === $st ? 'Open in winter' : 'Winter closure';
	$cls = 'yes' === $st ? 'uf-win-open' : 'uf-win-closed';
	return '<section class="uf-box uf-win" aria-labelledby="uf-win-h"><h2 id="uf-win-h">' . ( function_exists( 'ukfd_icon' ) ? ukfd_icon( 'snow' ) : '' ) . 'Winter</h2>'
		. '<dl class="uf-rules"><dt><span class="uf-win-badge ' . $cls . '">' . esc_html( $lab ) . '</span></dt><dd>' . esc_html( $txt )
		. ' <span class="uf-lx-src">(' . $src . ( $d ? ', checked ' . esc_html( $d ) : '' ) . ')</span></dd></dl>'
		. '<p class="uf-meta">Dates can change. Check with the venue before you book.</p></section>';
}
