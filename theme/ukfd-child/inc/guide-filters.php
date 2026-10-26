<?php
/**
 * 1.6.1 GUIDE-FILTERS (Damon 16 Oct 2026: "Don't we also [need] the other search terms on lodges and cabins so the
 * user can filter"). The stay guides (Lodges & cabins, Accommodation) get the venue-list filter panel (same markup,
 * ukfd_select / ukfd_toggle and listings.js as inc/listings.php) and quick chips with counts. Filters only narrow the
 * guide's own list (same SQL as /places/, ukfd_filter_sql), so the guide rule (carp + lodges/cabins or stay on site)
 * always holds. The guide text, title, description, canonical (unfiltered URL) and ItemList JSON-LD stay the full guide;
 * a filtered URL is noindex,follow so it never competes with the guide. Prices still come through ukfd_result_card, so
 * the 1.5.98 £0 guards (ukfd_gbp / ukfd_night_ok) apply unchanged.
 */
defined( 'ABSPATH' ) || exit;

/** Guides that get the panel: stay / roof feature guides without a geo circle. */
function ukfd_gf_enabled( $g ) {
	return empty( $g['geo'] ) && ( isset( $g['f']['stay'] ) || 'roof' === ( $g['extra'] ?? '' ) );
}

/** Visitor filters for a guide: the /places/ filters minus the ones the guide itself fixes. */
function ukfd_gf_filters( $g ) {
	if ( ! ukfd_gf_enabled( $g ) || ! function_exists( 'ukfd_active_filters' ) ) {
		return array();
	}
	$f = ukfd_active_filters();
	unset( $f['species'], $f['type'], $f['town'] );
	if ( isset( $g['f']['stay'] ) ) {
		unset( $f['stay'] );
	}
	if ( 'roof' === ( $g['extra'] ?? '' ) ) {
		unset( $f['roof'] );
	}
	return $f;
}

/** The guide's ids narrowed by $f, keeping the guide order. */
function ukfd_gf_apply( $ids, $f ) {
	if ( ! $ids || ! $f ) {
		return $ids;
	}
	global $wpdb;
	$keep = array_flip( array_map( 'intval', (array) $wpdb->get_col( 'SELECT d.post_id FROM ' . ukfd_table() . ' d WHERE d.post_id IN (' . implode( ',', array_map( 'intval', $ids ) ) . ')' . ukfd_filter_sql( $f, 'd' ) ) ) ); // phpcs:ignore -- ints + prepared fragments
	return array_values( array_filter( $ids, function ( $id ) use ( $keep ) { return isset( $keep[ $id ] ); } ) );
}

/** Guide URL with $changes applied to the current visitor filters (null removes a key). */
function ukfd_gf_url( $slug, $f, $changes = array() ) {
	$a = $f;
	foreach ( $changes as $k => $v ) {
		if ( null === $v ) {
			unset( $a[ $k ] );
		} else {
			$a[ $k ] = $v;
		}
	}
	foreach ( array( 'acc', 'fac' ) as $k ) {
		if ( isset( $a[ $k ] ) && is_array( $a[ $k ] ) ) {
			if ( ! $a[ $k ] ) {
				unset( $a[ $k ] );
			} elseif ( 'acc' === $k ) {
				$a[ $k ] = implode( ',', $a[ $k ] );
			}
		}
	}
	return add_query_arg( $a, ukfd_guides_url( $slug ) );
}

/** Count of $ids matching one extra filter on top of $f. */
function ukfd_gf_count( $ids, $f, $extra ) {
	$x = $f;
	foreach ( $extra as $k => $v ) {
		$x[ $k ] = ( is_array( $v ) && isset( $x[ $k ] ) && is_array( $x[ $k ] ) ) ? array_values( array_unique( array_merge( $x[ $k ], $v ) ) ) : $v;
	}
	return count( ukfd_gf_apply( $ids, $x ) );
}

/** Quick chips with counts (within the current filtered list); a 0 chip is hidden unless it is on. */
function ukfd_gf_chips( $slug, $g, $all, $f ) {
	$cur = ukfd_gf_apply( $all, $f );
	$acc = $f['acc'] ?? array();
	$tub = in_array( 'hottub', $acc, true );
	$it  = array(
		array( 'night', 'Night fishing', isset( $f['night'] ), array( 'night' => 'yes' ), array( 'night' => isset( $f['night'] ) ? null : 'yes' ) ),
		array( 'ticket', 'Day ticket', 'day' === ( $f['ticket'] ?? '' ), array( 'ticket' => 'day' ), array( 'ticket' => 'day' === ( $f['ticket'] ?? '' ) ? null : 'day' ) ),
		array( 'card', '£10 or less day ticket', isset( $f['le10'] ), array( 'le10' => 'yes' ), array( 'le10' => isset( $f['le10'] ) ? null : 'yes' ) ),
		array( 'tub', ukfd_acc_map()['hottub'][0] ?? 'Hot tub', $tub, array( 'acc' => array( 'hottub' ) ), array( 'acc' => $tub ? array_values( array_diff( $acc, array( 'hottub' ) ) ) : array_merge( $acc, array( 'hottub' ) ) ) ),
	);
	if ( isset( ukfd_water_options()['river'] ) && ! isset( $g['f']['water'] ) ) { // 1.6.40 RIVERS (hidden at 0 below)
		$rvon = 'river' === ( $f['water'] ?? '' );
		$it[] = array( 'river', 'River', $rvon, array( 'water' => 'river' ), array( 'water' => $rvon ? null : 'river' ) );
	}
	if ( isset( $g['f']['stay'] ) ) { // Accommodation guide: Lodges & cabins as a chip too
		$it[] = array( 'cabin', ukfd_stay_group_label( 'roof' ), isset( $f['roof'] ), array( 'roof' => 'yes' ), array( 'roof' => isset( $f['roof'] ) ? null : 'yes' ) );
		$it[] = array( 'bed', ukfd_stay_group_label( 'camp' ), isset( $f['camp'] ), array( 'camp' => 'yes' ), array( 'camp' => isset( $f['camp'] ) ? null : 'yes' ) ); // 1.6.16
		$it[] = array( 'pod', ukfd_stay_group_label( 'glamp' ), isset( $f['glamp'] ), array( 'glamp' => 'yes' ), array( 'glamp' => isset( $f['glamp'] ) ? null : 'yes' ) ); // 1.6.17
	}
	$h = '';
	foreach ( $it as $x ) {
		$n = $x[2] ? count( $cur ) : ukfd_gf_count( $cur, $f, $x[3] );
		if ( ! $x[2] && 0 === $n ) {
			continue;
		}
		$h .= '<a class="uf-qchip' . ( $x[2] ? ' on' : '' ) . '" href="' . esc_url( ukfd_gf_url( $slug, $f, $x[4] ) ) . '" rel="nofollow"' . ( $x[2] ? ' aria-current="true"' : '' ) . '>' . ukfd_icon( $x[0] ) . '<span>' . esc_html( $x[1] . ' (' . number_format_i18n( $n ) . ')' ) . '</span>' . ( $x[2] ? '<span class="uf-sr"> (on, select to turn off)</span><span class="x" aria-hidden="true">✓</span>' : '' ) . '</a>';
	}
	// 1.6.3 (REVIEW-162 N13): explain why this guide's Hot tub count can be lower than the site-wide figure.
	$note = '';
	if ( ! $f && function_exists( 'ukfd_hot_tub_count' ) ) {
		$here = ukfd_gf_count( $cur, $f, array( 'acc' => array( 'hottub' ) ) );
		$site = ukfd_hot_tub_count();
		if ( $here > 0 && $site > $here ) {
			$d    = $site - $here;
			$note = '<p class="uf-gnote">Hot tub (' . number_format_i18n( $here ) . ') counts the venues in this guide. We list ' . number_format_i18n( $site ) . ' venues with a hot tub in all; ' . ( 1 === $d ? 'the other one offers' : 'the other ' . number_format_i18n( $d ) . ' offer' ) . ' a different kind of stay, so ' . ( 1 === $d ? 'it is' : 'they are' ) . ' not in this guide.</p>';
		}
	}
	return '' !== $h ? '<nav class="uf-qchips" aria-label="Quick filters">' . $h . '</nav>' . $note : '';
}

/** Filter panel (same markup and JS hooks as the venue lists). */
function ukfd_gf_form( $slug, $g, $all, $f ) {
	global $wpdb;
	$cur = ukfd_gf_apply( $all, $f );
	// Nation and county options from the guide's own venues (other filters applied), with counts.
	$fx = $f;
	unset( $fx['nation'], $fx['county'] );
	$base = ukfd_gf_apply( $all, $fx );
	$nat  = array();
	$cty  = array();
	if ( $base ) {
		$nf = $f;
		unset( $nf['county'] );
		$inn = isset( $f['nation'] ) ? ukfd_gf_apply( $all, $nf ) : $base; // counties: within the chosen nation
		foreach ( $wpdb->get_results( 'SELECT post_id, country, county FROM ' . ukfd_table() . ' WHERE post_id IN (' . implode( ',', array_map( 'intval', $base ) ) . ')', ARRAY_A ) as $r ) {
			$ns = array_search( $r['country'], ukfd_countries(), true );
			if ( false !== $ns ) {
				$nat[ $ns ] = ( $nat[ $ns ] ?? 0 ) + 1;
			}
			if ( '' !== (string) $r['county'] && in_array( (int) $r['post_id'], $inn, true ) ) {
				$cty[ $r['county'] ] = ( $cty[ $r['county'] ] ?? 0 ) + 1;
			}
		}
	}
	$no = array();
	foreach ( ukfd_countries() as $k => $name ) {
		if ( ! empty( $nat[ $k ] ) || ( $f['nation'] ?? '' ) === $k ) {
			$no[ $k ] = $name . ' (' . number_format_i18n( $nat[ $k ] ?? 0 ) . ')';
		}
	}
	ksort( $cty, SORT_NATURAL | SORT_FLAG_CASE );
	$co = array();
	foreach ( $cty as $k => $n ) {
		$co[ $k ] = $k . ' (' . number_format_i18n( $n ) . ')';
	}
	if ( isset( $f['county'] ) && ! isset( $co[ $f['county'] ] ) ) {
		$co[ $f['county'] ] = $f['county'] . ' (0)';
	}
	$facs = '';
	foreach ( ukfd_fs_visible( 'fac', ukfd_fac_options(), $f['fac'] ?? array() ) as $k => $t ) {
		$on = in_array( $k, $f['fac'] ?? array(), true );
		$n  = $on ? count( $cur ) : ukfd_gf_count( $cur, $f, array( 'fac' => array( $k ) ) );
		if ( ! $on && 0 === $n ) {
			continue;
		}
		$facs .= sprintf( '<label class="uf-cb"><input type="checkbox" name="fac[]" value="%s"%s> %s (%s)</label>', esc_attr( $k ), checked( $on, true, false ), esc_html( $t ), esc_html( number_format_i18n( $n ) ) );
	}
	$accs = '';
	foreach ( ukfd_fs_visible( 'acc', ukfd_acc_map(), $f['acc'] ?? array() ) as $k => $x ) {
		$on = in_array( $k, $f['acc'] ?? array(), true );
		$n  = $on ? count( $cur ) : ukfd_gf_count( $cur, $f, array( 'acc' => array( $k ) ) );
		if ( ! $on && 0 === $n ) {
			continue;
		}
		$accs .= sprintf( '<label class="uf-cb"><input type="checkbox" name="acc[]" value="%s"%s> %s (%s)</label>', esc_attr( $k ), checked( $on, true, false ), esc_html( $x[0] ), esc_html( number_format_i18n( $n ) ) );
	}
	$nfac = count( $f['fac'] ?? array() );
	$nacc = count( $f['acc'] ?? array() );
	$nf   = count( array_intersect( array_keys( $f ), array( 'nation', 'county', 'ticket', 'water', 'night', 'match', 'stay', 'roof', 'camp', 'glamp', 'le10', 'spec', 'book' ) ) ) + $nfac + $nacc;
	$tog  = function ( $k, $label ) use ( $f, $cur ) {
		$on = isset( $f[ $k ] );
		$n  = $on ? count( $cur ) : ukfd_gf_count( $cur, $f, array( $k => 'yes' ) );
		return ( $on || $n > 0 ) ? ukfd_toggle( $k, $label . ' (' . number_format_i18n( $n ) . ')', $on ) : '';
	};
	$clear = $nf ? '<a class="uf-clear" href="' . esc_url( ukfd_guides_url( $slug ) ) . '">Clear filters</a>' : '';
	return '<form class="uf-filters uf-gfilters" method="get" action="' . esc_url( ukfd_guides_url( $slug ) ) . '" data-uf-filters>'
		. '<button type="button" class="uf-fbtn" aria-expanded="false" aria-controls="uf-fpanel">' . ukfd_icon( 'filter' ) . 'Filters' . ( $nf ? ' <b>' . $nf . '</b>' : '' ) . '</button>'
		. '<div class="uf-fpanel" id="uf-fpanel" role="group" aria-labelledby="uf-fhead"><div class="uf-fhead"><p id="uf-fhead">Filters</p><button type="button" class="uf-fclose">Close<span class="uf-sr"> filters</span></button></div>'
		. ( count( $no ) > 1 || isset( $f['nation'] ) ? ukfd_select( 'nation', 'Nation', $no, $f['nation'] ?? '', 'Any nation' ) : '' )
		. ( $co ? ukfd_select( 'county', 'County or area', $co, $f['county'] ?? '', 'Any county' ) : '' )
		. ukfd_fs_select( 'ticket', $f['ticket'] ?? '' )
		. '<div class="uf-togs">'
		. $tog( 'night', ukfd_fs_toggle_label( 'night' ) )
		. $tog( 'le10', ukfd_fs_toggle_label( 'le10' ) )
		. $tog( 'book', ukfd_fs_toggle_label( 'book' ) )
		. $tog( 'spec', ukfd_fs_toggle_label( 'spec' ) )
		. $tog( 'match', ukfd_fs_toggle_label( 'match' ) )
		. ( isset( $g['f']['stay'] ) ? $tog( 'roof', ukfd_stay_group_label( 'roof' ) ) . $tog( 'camp', ukfd_stay_group_label( 'camp' ) ) . $tog( 'glamp', ukfd_stay_group_label( 'glamp' ) ) : '' )
		. '</div>'
		. ( '' !== $accs ? '<details class="uf-dd uf-facd' . ( $nacc ? ' on' : '' ) . '"><summary>' . esc_html( ukfd_fs_heading( 'acc' ) ) . ( $nacc ? ' (' . $nacc . ')' : '' ) . '</summary><div class="uf-facl"><p class="uf-note">Only venues where the venue says so. Hot tub: at least one unit, so check when you book.</p>' . $accs . '<button type="submit" class="uf-apply-s">Apply</button></div></details>' : '' )
		. ( '' !== $facs ? '<details class="uf-dd uf-facd' . ( $nfac ? ' on' : '' ) . '"><summary>' . esc_html( ukfd_fs_heading( 'fac' ) ) . ( $nfac ? ' (' . $nfac . ')' : '' ) . '</summary><div class="uf-facl"><p class="uf-note">Only venues where the facility is recorded.</p>' . $facs . '<button type="submit" class="uf-apply-s">Apply</button></div></details>' : '' )
		. '<div class="uf-factions"><button type="submit" class="uf-apply" data-kw="1">Show venues</button>' . $clear . '</div></div>'
		. '</form>';
}

/** Filtered guide URLs: noindex,follow (canonical already points at the plain guide). */
add_filter( 'wp_robots', function ( $r ) {
	$cur = function_exists( 'ukfd_guide_current' ) ? ukfd_guide_current() : '';
	if ( '' !== $cur && 'index' !== $cur && ukfd_gf_filters( ukfd_guides()[ $cur ] ) ) {
		$r['noindex'] = true;
		$r['follow']  = true;
		unset( $r['index'] );
	}
	return $r;
}, 30 );
