<?php
/**
 * CITY-SEARCH (trial, approved by Damon 30 Oct 2026): a search that is just a UK city or big town ("Manchester",
 * "Brum", "Edinburough", "Stoke on Trent") is always a "near X" radius search: 20 miles (London 15), commercial
 * fisheries first, then nearest; widened 25/30/35 miles until 15+ venues, then 50 if still under 5 (and the page says so).
 * Exact names and aliases win over close spellings, and a close spelling that fits two cities (Derry / Derby) is not
 * guessed. Only a whole-query match counts, so "carp Manchester", "County Derry", postcodes, counties and towns
 * that are not on this list keep their old behaviour.
 */
defined( 'ABSPATH' ) || exit;

/** name => array( lat, lon, aliases ). Centres: city centre / town hall. */
function ukfd_city_list() {
	return array(
		'London'        => array( 51.5074, -0.1278, array( 'greater london', 'london city', 'central london', 'londen', 'lundon' ) ),
		'Birmingham'    => array( 52.4862, -1.8904, array( 'brum', 'birmingam', 'brimingham', 'birmigham' ) ),
		'Manchester'    => array( 53.4808, -2.2426, array( 'manchestor', 'manchster', 'manchesta' ) ),
		'Leeds'         => array( 53.8008, -1.5491, array( 'leeds city centre' ) ),
		'Liverpool'     => array( 53.4084, -2.9916, array( 'liverpol', 'liverpoool', 'liverpul' ) ),
		'Sheffield'     => array( 53.3811, -1.4701, array( 'sheffeild', 'shefield', 'sheffied' ) ),
		'Bristol'       => array( 51.4545, -2.5879, array( 'brisol', 'bristo' ) ),
		'Glasgow'       => array( 55.8642, -4.2518, array( 'glasow', 'glasgo', 'glascow' ) ),
		'Edinburgh'     => array( 55.9533, -3.1883, array( 'edinburough', 'edinbrugh', 'edinborough', 'edinburgh city', 'edinbugh', 'edinburg', 'embra' ) ),
		'Cardiff'       => array( 51.4816, -3.1791, array( 'cardif', 'caerdydd' ) ),
		'Belfast'       => array( 54.5973, -5.9301, array( 'belfst', 'belfest' ) ),
		'Newcastle upon Tyne' => array( 54.9783, -1.6178, array( 'newcastle', 'newcastle upon tyne', 'newcastle on tyne', 'toon' ) ),
		'Nottingham'    => array( 52.9548, -1.1581, array( 'notingham', 'nottingam', 'nottinham', 'notts city' ) ),
		'Leicester'     => array( 52.6369, -1.1398, array( 'leicestor', 'lester', 'leceister', 'leicster' ) ),
		'Coventry'      => array( 52.4068, -1.5197, array( 'coventy', 'coventery' ) ),
		'Bradford'      => array( 53.7960, -1.7594, array( 'bradfrod', 'bradfor' ) ),
		'Hull'          => array( 53.7676, -0.3274, array( 'kingston upon hull', 'kingston-upon-hull', 'hull city' ) ),
		'Stoke-on-Trent' => array( 53.0027, -2.1794, array( 'stoke', 'stoke on trent', 'stoke upon trent', 'the potteries' ) ),
		'Wolverhampton' => array( 52.5862, -2.1288, array( 'wolverhampon', 'wolves', 'wolverhamton' ) ),
		'Derby'         => array( 52.9225, -1.4746, array( 'darby' ) ),
		'Swansea'       => array( 51.6214, -3.9436, array( 'swansee', 'abertawe' ) ),
		'Southampton'   => array( 50.9097, -1.4044, array( 'southhampton', 'soton', 'southamton' ) ),
		'Portsmouth'    => array( 50.8198, -1.0880, array( 'portsmith', 'pompey', 'portsmoth' ) ),
		'Plymouth'      => array( 50.3755, -4.1427, array( 'plymoth', 'plymuth' ) ),
		'Norwich'       => array( 52.6309, 1.2974, array( 'norwhich', 'norwch' ) ),
		'Aberdeen'      => array( 57.1497, -2.0943, array( 'aberdeen city', 'abeerdeen', 'aberdean' ) ),
		'Dundee'        => array( 56.4620, -2.9707, array( 'dundea', 'dundie' ) ),
		'Derry'         => array( 54.9966, -7.3086, array( 'londonderry', 'derry city', 'derry londonderry', 'derry/londonderry', 'stroke city' ) ),
		'York'          => array( 53.9600, -1.0873, array( 'york city' ) ),
		'Oxford'        => array( 51.7520, -1.2577, array( 'oxfrod', 'oxfor' ) ),
		'Cambridge'     => array( 52.2053, 0.1218, array( 'cambrige', 'cambridg', 'cambirdge' ) ),
		'Brighton'      => array( 50.8225, -0.1372, array( 'brighton and hove', 'brighton & hove', 'brigton' ) ),
		'Reading'       => array( 51.4543, -0.9781, array() ),
		'Milton Keynes' => array( 52.0406, -0.7594, array( 'mk', 'milton keynse' ) ),
		'Northampton'   => array( 52.2405, -0.9027, array( 'northamton' ) ),
		'Luton'         => array( 51.8787, -0.4200, array() ),
		'Peterborough'  => array( 52.5695, -0.2405, array( 'peterbourgh', 'peterborogh' ) ),
		'Ipswich'       => array( 52.0567, 1.1482, array() ),
		'Exeter'        => array( 50.7184, -3.5339, array() ),
		'Gloucester'    => array( 51.8642, -2.2382, array( 'glouster', 'gloster' ) ),
		'Cheltenham'    => array( 51.8994, -2.0783, array() ),
		'Bath'          => array( 51.3811, -2.3590, array() ),
		'Worcester'     => array( 52.1936, -2.2216, array( 'worchester', 'worcestor' ) ),
		'Lincoln'       => array( 53.2307, -0.5406, array() ),
		'Doncaster'     => array( 53.5228, -1.1285, array( 'donny' ) ),
		'Wakefield'     => array( 53.6833, -1.4977, array() ),
		'Huddersfield'  => array( 53.6458, -1.7850, array( 'huddersfeild' ) ),
		'Preston'       => array( 53.7632, -2.7031, array() ),
		'Blackpool'     => array( 53.8175, -3.0357, array() ),
		'Bolton'        => array( 53.5769, -2.4282, array() ),
		'Stockport'     => array( 53.4106, -2.1575, array() ),
		'Warrington'    => array( 53.3900, -2.5970, array( 'warington' ) ),
		'Chester'       => array( 53.1934, -2.8931, array() ),
		'Middlesbrough' => array( 54.5742, -1.2350, array( 'middlesborough', 'boro' ) ),
		'Sunderland'    => array( 54.9069, -1.3838, array( 'sunderlan' ) ),
		'Carlisle'      => array( 54.8925, -2.9329, array() ),
		'Bournemouth'   => array( 50.7192, -1.8808, array( 'bournmouth' ) ),
		'Swindon'       => array( 51.5558, -1.7797, array() ),
		'Colchester'    => array( 51.8959, 0.8919, array() ),
		'Chelmsford'    => array( 51.7356, 0.4685, array() ),
		'Southend-on-Sea' => array( 51.5459, 0.7077, array( 'southend', 'southend on sea' ) ),
		'Telford'       => array( 52.6766, -2.4469, array() ),
		'Wrexham'       => array( 53.0430, -2.9925, array() ),
		'Inverness'     => array( 57.4778, -4.2247, array() ),
		'Stirling'      => array( 56.1165, -3.9369, array() ),
		'Perth'         => array( 56.3950, -3.4308, array() ),
		'Lisburn'       => array( 54.5162, -6.0580, array() ),
		'Newry'         => array( 54.1751, -6.3402, array() ),
		// CITY-LABELS v2: the rest of the GOV.UK official cities (list of 29 Aug 2022). Centres: cathedral / town hall.
		'Salford'       => array( 53.4875, -2.2901, array( 'salford city', 'salford quays' ) ),
		'Westminster'   => array( 51.4975, -0.1357, array( 'city of westminster' ) ),
		'St Albans'     => array( 51.7520, -0.3360, array( 'saint albans', 'st albans city', 'stalbans' ) ),
		'Winchester'    => array( 51.0632, -1.3080, array() ),
		'Canterbury'    => array( 51.2802, 1.0789, array() ),
		'Chichester'    => array( 50.8365, -0.7792, array() ),
		'Salisbury'     => array( 51.0688, -1.7945, array() ),
		'Lichfield'     => array( 52.6816, -1.8317, array() ),
		'Hereford'      => array( 52.0565, -2.7160, array() ),
		'Truro'         => array( 50.2632, -5.0510, array() ),
		'Ely'           => array( 52.3990, 0.2624, array() ),
		'Wells'         => array( 51.2094, -2.6450, array() ),
		'Durham'        => array( 54.7761, -1.5733, array( 'durham city' ) ),
		'Lancaster'     => array( 54.0466, -2.8007, array() ),
		'Ripon'         => array( 54.1381, -1.5240, array() ),
		'Dunfermline'   => array( 56.0719, -3.4393, array() ),
		'Newport (Wales)' => array( 51.5842, -2.9977, array( 'newport wales', 'newport gwent', 'newport south wales', 'casnewydd' ) ),
		'Bangor (Wales)'  => array( 53.2274, -4.1293, array( 'bangor gwynedd', 'bangor north wales' ) ),
		'St Asaph'      => array( 53.2575, -3.4420, array( 'saint asaph', 'llanelwy' ) ),
		'St Davids'     => array( 51.8812, -5.2660, array( 'st david s', 'saint davids', 'tyddewi' ) ),
		'Armagh'        => array( 54.3503, -6.6528, array() ),
		'Bangor (Northern Ireland)' => array( 54.6600, -5.6689, array( 'bangor ni', 'bangor northern ireland', 'bangor down' ) ),
	);
}

/**
 * CITY-LABELS (mockup, 1 Nov 2026, test copy only): names on ukfd_city_list() that hold official UK city status, from
 * GOV.UK "List of cities" (published 29 Aug 2022, incl. the 2022 Platinum Jubilee awards):
 * https://www.gov.uk/government/publications/list-of-cities/list-of-cities-html
 * Only these get the "City" label; the rest of the list (Reading, Luton, Bolton ...) are big towns and say "Town".
 * Hull = Kingston-upon-Hull, Derry = Londonderry, Brighton = Brighton & Hove on the GOV.UK list.
 */
function ukfd_city_official() {
	return array( 'London', 'Birmingham', 'Manchester', 'Leeds', 'Liverpool', 'Sheffield', 'Bristol', 'Glasgow', 'Edinburgh', 'Cardiff', 'Belfast', 'Newcastle upon Tyne', 'Nottingham', 'Leicester', 'Coventry', 'Bradford', 'Hull', 'Stoke-on-Trent', 'Wolverhampton', 'Derby', 'Swansea', 'Southampton', 'Portsmouth', 'Plymouth', 'Norwich', 'Aberdeen', 'Dundee', 'Derry', 'York', 'Oxford', 'Cambridge', 'Brighton', 'Milton Keynes', 'Peterborough', 'Exeter', 'Gloucester', 'Bath', 'Worcester', 'Lincoln', 'Doncaster', 'Wakefield', 'Preston', 'Chester', 'Sunderland', 'Carlisle', 'Colchester', 'Chelmsford', 'Southend-on-Sea', 'Wrexham', 'Inverness', 'Stirling', 'Perth', 'Lisburn', 'Newry', 'Salford', 'Westminster', 'St Albans', 'Winchester', 'Canterbury', 'Chichester', 'Salisbury', 'Lichfield', 'Hereford', 'Truro', 'Ely', 'Wells', 'Durham', 'Lancaster', 'Ripon', 'Dunfermline', 'Newport (Wales)', 'Bangor (Wales)', 'St Asaph', 'St Davids', 'Armagh', 'Bangor (Northern Ireland)' );
}
function ukfd_city_is_official( $name ) {
	return in_array( $name, ukfd_city_official(), true );
}

/**
 * Suggestion rows for the Find a venue box (search index key "cy"): [ name, [normalised name + aliases], venues, miles,
 * 1 = official city / 0 = big town ]. The count is the real total the /?s=<name> page shows (same radius, widening,
 * trout rule), from ukfd_ws_venues().
 */
function ukfd_city_sugg_rows() {
	if ( ! function_exists( 'ukfd_ws_venues' ) ) {
		return array();
	}
	$o  = array();
	$cr = $_GET['cr'] ?? null; // phpcs:ignore WordPress.Security.NonceVerification -- the default radius, never a visitor's ?cr=
	unset( $_GET['cr'] );
	foreach ( ukfd_city_list() as $name => $c ) {
		$v = ukfd_ws_venues( $name . ' ', 400 ); // trailing space: its own memo key, so the page's own search is not cut
		// review-1658 SHOULD 3: [5] = ids of the venues the city page lists (within its radius), so the dropdown can put
		// those above far-off venues that only share the name ("Leeds & Liverpool Canal" in Merseyside).
		if ( empty( $v['city'] ) ) {
			continue;
		}
		$o[] = array( $name, array_values( array_unique( array_merge( array( ukfd_city_norm( $name ) ), array_map( 'ukfd_city_norm', $c[2] ) ) ) ), (int) $v['total'], (int) $v['city']['dist'], ukfd_city_is_official( $name ) ? 1 : 0, array_values( array_map( 'intval', (array) ( $v['ids'] ?? array() ) ) ) );
	}
	if ( null !== $cr ) {
		$_GET['cr'] = $cr;
	}
	return $o;
}

function ukfd_city_norm( $s ) {
	$s = strtolower( remove_accents( html_entity_decode( (string) $s ) ) );
	$s = preg_replace( '/[^a-z0-9&\/]+/', ' ', $s );
	return trim( preg_replace( '/\s+/', ' ', $s ) );
}

/**
 * The city for a whole query, or null: array( name, lat, lon, fix ) where fix is true when the words were a close
 * spelling (so the page says "Showing results for …"). Aliases (Brum, Londonderry) are treated as names, no fix line.
 */
function ukfd_city_match( $q ) {
	static $memo = array();
	$n = ukfd_city_norm( $q );
	if ( isset( $memo[ $n ] ) ) {
		return $memo[ $n ];
	}
	if ( '' === $n || preg_match( '/\b(county|co|shire)\b/', $n ) ) {
		return $memo[ $n ] = null; // "County Derry", "Co Londonderry": the county rule stays
	}
	$exact = array();
	$all   = array();
	foreach ( ukfd_city_list() as $name => $c ) {
		$keys = array_merge( array( ukfd_city_norm( $name ) ), array_map( 'ukfd_city_norm', $c[2] ) );
		foreach ( $keys as $k ) {
			$all[ $k ] = $name;
		}
	}
	if ( isset( $all[ $n ] ) ) {
		$name = $all[ $n ];
		$c    = ukfd_city_list()[ $name ];
		$typo = $n !== ukfd_city_norm( $name ) && ! in_array( $n, array( 'brum', 'londonderry', 'stoke', 'newcastle', 'hull city', 'kingston upon hull', 'stoke on trent', 'greater london', 'soton', 'pompey', 'wolves', 'toon', 'donny', 'boro', 'mk', 'southend', 'southend on sea', 'derry londonderry', 'derry city', 'aberdeen city', 'york city', 'leeds city centre', 'edinburgh city', 'london city', 'central london', 'caerdydd', 'abertawe', 'casnewydd', 'embra', 'the potteries', 'stoke upon trent', 'newcastle upon tyne', 'newcastle on tyne', 'brighton and hove', 'brighton & hove', 'stroke city', 'notts city', 'derry/londonderry' ), true );
		return $memo[ $n ] = array( $name, $c[0], $c[1], $typo );
	}
	// Close spellings: only for words that are not a town we already know, one letter off (two for long names),
	// and only when exactly one city fits ("Dery" could be Derry or Derby: no guess).
	$len = strlen( $n );
	if ( $len < 5 || preg_match( '/\d/', $n ) ) {
		return $memo[ $n ] = null;
	}
	global $wpdb;
	if ( (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . ukfd_table() . ' WHERE LOWER(city) = %s', $n ) ) ) {
		return $memo[ $n ] = null;
	}
	$max  = $len >= 8 ? 2 : 1;
	$hits = array();
	foreach ( $all as $k => $name ) {
		if ( abs( strlen( $k ) - $len ) <= $max && levenshtein( $n, $k ) <= $max ) {
			$hits[ $name ] = true;
		}
	}
	if ( 1 !== count( $hits ) ) {
		return $memo[ $n ] = null;
	}
	$name = key( $hits );
	$c    = ukfd_city_list()[ $name ];
	return $memo[ $n ] = array( $name, $c[0], $c[1], true );
}

/** Chosen radius from ?cr= (10/20/30/50), else null. */
function ukfd_city_radius_req() {
	$r = isset( $_GET['cr'] ) ? (int) $_GET['cr'] : 0; // phpcs:ignore WordPress.Security.NonceVerification
	return in_array( $r, array( 10, 20, 30, 50 ), true ) ? $r : null;
}

/** The City header on /?s=: label, count, radius buttons, widen note, spelling line, town page + named-venue strip. */
function ukfd_city_block( $v ) {
	$c   = $v['city'];
	$n   = (int) $v['total'];
	$h   = '<style>.uf-city{margin:12px 0 4px}.uf-city-lab{display:inline-block;background:#1f3d2b;color:#fff;border-radius:99px;padding:2px 10px;font-size:.8rem;font-weight:700;margin-right:6px;vertical-align:middle}.uf-city-h{font-size:1.1rem;margin:6px 0}.uf-city-r{display:flex;flex-wrap:wrap;gap:6px;margin:8px 0}.uf-city-r a{border:2px solid currentColor;border-radius:99px;padding:3px 12px;text-decoration:none;font-weight:600}.uf-city-r a[aria-current]{background:#f2c14e;color:#2a2010}.uf-city-note,.uf-city-fix{margin:6px 0}.uf-city-strip{background:#fff6dc;border-radius:12px;padding:8px 12px;margin:8px 0;color:#2a2010}</style>';
	$h  .= '<div class="uf-city">';
	if ( $c['typo'] ) {
		$h .= '<p class="uf-city-fix">Showing results for <b>' . esc_html( $c['name'] ) . '</b> (you searched “' . esc_html( $c['q'] ) . '”).</p>';
	}
	$h .= '<p class="uf-city-h"><span class="uf-city-lab">' . ( ukfd_city_is_official( $c['name'] ) ? 'City' : 'Town' ) . '</span><b>Fishing near ' . esc_html( $c['name'] ) . ': ' . esc_html( ukfd_venues( $n ) ) . ' within ' . (int) $c['dist'] . ' miles</b>' . ( $n ? ', commercial fisheries first, then nearest' : '' ) . '</p>';
	if ( $c['widened'] ) {
		$h .= '<p class="uf-city-note">Few venues within ' . (int) $c['widened'] . ' miles of ' . esc_html( $c['name'] ) . ', so we widened the search to ' . (int) $c['dist'] . ' miles.' . ( $n ? '' : ' Still nothing that close: try the map or a nearby town.' ) . '</p>';
	}
	$h .= '<nav class="uf-city-r" aria-label="Distance from ' . esc_attr( $c['name'] ) . '">';
	foreach ( array( 10, 20, 30, 50 ) as $r ) {
		$h .= '<a href="' . esc_url( add_query_arg( array( 's' => $c['q'], 'cr' => $r ), home_url( '/' ) ) ) . '"' . ( $r === (int) $c['dist'] ? ' aria-current="true"' : '' ) . '>' . $r . ' miles</a>';
	}
	$h .= '</nav>';
	$bits = array();
	if ( $c['town'] ) {
		$bits[] = '<a href="' . esc_url( $c['town'] ) . '">' . esc_html( $c['name'] ) . ' area page</a>';
	}
	if ( $c['named'] ) {
		$l = array();
		foreach ( $c['named'] as $id ) {
			$l[] = '<a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( html_entity_decode( get_the_title( $id ) ) ) . '</a>';
		}
		$bits[] = 'Venues with “' . esc_html( $c['name'] ) . '” in the name: ' . implode( ', ', $l );
	}
	if ( $bits ) {
		$h .= '<p class="uf-city-strip">' . implode( ' · ', $bits ) . '</p>';
	}
	return $h . '</div>';
}
