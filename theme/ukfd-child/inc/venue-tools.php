<?php
/**
 * 1.5.51 (VENUE-FEATURES, approved by Damon 6 Oct 2026)
 * - "Info last checked: Sept 2026": newest of the GD last_checked field (1.5.95) and inc/data/last-checked.php, built by scripts/last-checked/build.py from the
 *   recorded official-source checks (prelaunch-changes.csv, pinned-venues-recheck.csv, research_notes). Never post_modified.
 * - Directions: only for a confirmed pin (pin_source not osm_approximate); Google Maps dir link with lat,lng, swapped to
 *   maps.apple.com on Apple devices by ukfd.js. No API key.
 * - Save (heart), Compare (up to 3) and Share buttons on venue pages and cards. Saved and compare lists live only in the
 *   visitor's browser (localStorage "ukfd-saved", "ukfd-compare"): no cookie, no account, nothing sent to the server.
 * - /saved/ lists saved venues from the cached search index (no extra request when the index is already cached).
 * - /compare/?v=1,2,3 shows a side-by-side table (the page reads the browser's compare list and adds ?v= itself).
 */
defined( 'ABSPATH' ) || exit;

/* ---------------- Last checked ---------------- */
function ukfd_checked_map() {
	static $m = null;
	if ( null === $m ) {
		$f = UKFD_DIR . '/inc/data/last-checked.php';
		$m = is_readable( $f ) ? (array) include $f : array();
		// 1.5.95: the GeoDirectory last_checked field (set in wp-admin) takes priority; the newest of the two dates wins,
		// so a fresh wp-admin check is never hidden by the older built file.
		global $wpdb;
		$t    = $wpdb->prefix . 'geodir_gd_place_detail';
		$rows = $wpdb->get_results( "SELECT post_id, last_checked FROM {$t} WHERE last_checked <> ''", ARRAY_A ); // phpcs:ignore
		foreach ( (array) $rows as $row ) {
			$d = substr( trim( (string) $row['last_checked'] ), 0, 10 );
			if ( preg_match( '/^\d{4}-\d\d-\d\d$/', $d ) && $d > (string) ( $m[ (int) $row['post_id'] ] ?? '' ) ) {
				$m[ (int) $row['post_id'] ] = $d;
			}
		}
	}
	return $m;
}
/** Recorded official-source check date (Y-m-d) for a venue, or ''. */
function ukfd_checked_date( $id ) {
	return (string) ( ukfd_checked_map()[ (int) $id ] ?? '' );
}
/** "Sept 2026" style month (UK short forms). */
function ukfd_month_label( $ymd ) {
	if ( ! preg_match( '/^(\d{4})-(\d\d)-\d\d$/', (string) $ymd, $m ) ) {
		return '';
	}
	$n = array( 1 => 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'June', 'July', 'Aug', 'Sept', 'Oct', 'Nov', 'Dec' );
	return ( $n[ (int) $m[2] ] ?? '' ) ? $n[ (int) $m[2] ] . ' ' . $m[1] : '';
}
/** 1.6.3 (REVIEW-162 N12): full date, "29 September 2026" (j F Y), like the facilities line; was the month only. */
function ukfd_checked_label( $id ) {
	$d = ukfd_checked_date( $id );
	if ( ! preg_match( '/^\d{4}-\d\d-\d\d$/', $d ) ) {
		return '';
	}
	$t = DateTime::createFromFormat( '!Y-m-d', $d, new DateTimeZone( 'Europe/London' ) );
	return $t ? wp_date( 'j F Y', $t->getTimestamp() + 43200, new DateTimeZone( 'Europe/London' ) ) : ukfd_month_label( $d );
}

/* ---------------- Directions ---------------- */
function ukfd_pin_confirmed( $r ) {
	return is_numeric( $r['latitude'] ?? '' ) && is_numeric( $r['longitude'] ?? '' ) && (float) $r['latitude'] && 'osm_approximate' !== (string) ( $r['pin_source'] ?? '' ) && '' !== trim( (string) ( $r['pin_source'] ?? '' ) );
}

/* ---------------- Icons (same outline style as icons.php) ---------------- */
function ukfd_tool_icon( $k ) {
	$s = '<svg aria-hidden="true" focusable="false" class="fi" viewBox="0 0 48 48" fill="none" stroke="#3a2a12" stroke-width="2.6" stroke-linejoin="round" stroke-linecap="round">';
	$i = array(
		'heart'   => '<path class="hf" d="M24 41 C12 32 5 25 5 16.5 A9.5 9.5 0 0 1 24 12 A9.5 9.5 0 0 1 43 16.5 C43 25 36 32 24 41Z" fill="#fff"/><path d="M12 15 q2 -3 5 -3" stroke="#ffd0d8" stroke-width="2.4"/>',
		'compare' => '<rect class="cf" x="5" y="9" width="16" height="30" rx="4" fill="#fff"/><rect class="cf" x="27" y="9" width="16" height="30" rx="4" fill="#fff"/><path class="ck" d="M9 24 l4 4 l6 -8" stroke-width="3"/><path d="M31 18 H39 M31 24 H39 M31 30 H36"/>',
		'share'   => '<path d="M14 20 H10 V42 H38 V20 H34" fill="#bfe3f0"/><path d="M24 6 V30 M15 15 L24 6 L33 15" stroke-width="3"/>',
		'flag'    => '<path d="M12 44 V5" stroke-width="3.2"/><path d="M12 7 H38 L32 15 L38 23 H12 Z" fill="#ffb74a"/>',
		'copy'    => '<rect x="15" y="15" width="25" height="27" rx="4" fill="#fff"/><path d="M33 15 V8 A2 2 0 0 0 31 6 H10 A2 2 0 0 0 8 8 V33 A2 2 0 0 0 10 35 H15"/>',
		'mail'    => '<rect x="5" y="11" width="38" height="27" rx="4" fill="#fff4cc"/><path d="M6 13 L24 27 L42 13"/>',
		'chat'    => '<path d="M24 6 A18 18 0 0 0 8.5 33 L6 42 L15.5 39.5 A18 18 0 1 0 24 6Z" fill="#9be08f"/><path d="M17 17 c0 8 6 14 14 14 l2 -4 l-5 -2 l-2 2 c-3 -1 -5 -3 -6 -6 l2 -2 l-2 -5 Z" fill="#fff" stroke-width="2"/>',
	);
	return $s . ( $i[ $k ] ?? '' ) . '</svg>';
}

/* ---------------- Buttons ---------------- */
/** Save + Compare toggles for a card (the card itself is one big link; these sit above it). */
function ukfd_card_tools( $id, $name ) {
	$id = (int) $id;
	$n  = esc_attr( html_entity_decode( $name, ENT_QUOTES ) );
	return '<span class="uf-ctools">'
		. '<button type="button" class="uf-tbtn uf-save" data-uf-save="' . $id . '" data-name="' . $n . '" aria-pressed="false">' . ukfd_tool_icon( 'heart' ) . '<span class="uf-tl">Save</span><span class="uf-sr"> ' . $n . '</span></button>'
		. '<button type="button" class="uf-tbtn uf-cmp" data-uf-cmp="' . $id . '" data-name="' . $n . '" aria-pressed="false">' . ukfd_tool_icon( 'compare' ) . '<span class="uf-tl">Compare</span><span class="uf-sr"> ' . $n . '</span></button>'
		. '</span>';
}
/** Share links that work without JavaScript (WhatsApp, email, copy). 1.6.2: plus a hidden "Share…" button (Web Share API) that ukfd.js reveals only where navigator.share exists. */
function ukfd_share_box( $url, $title, $idp ) {
	$t = html_entity_decode( $title, ENT_QUOTES );
	return '<details class="uf-share" data-uf-share data-url="' . esc_attr( $url ) . '" data-title="' . esc_attr( $t ) . '">'
		. '<summary class="uf-tbtn">' . ukfd_tool_icon( 'share' ) . '<span class="uf-tl">Share</span></summary>'
		. '<div class="uf-sharepop" id="' . esc_attr( $idp ) . '"><p class="uf-sharet">Share this venue</p><ul>'
		. '<li class="uf-native" hidden><button type="button" data-uf-native>' . ukfd_tool_icon( 'share' ) . 'Share…<span class="uf-sr"> using your phone\'s apps</span></button></li>'
		. '<li><a href="' . esc_url( 'https://wa.me/?text=' . rawurlencode( $t . ' ' . $url ) ) . '" rel="noopener nofollow" target="_blank">' . ukfd_tool_icon( 'chat' ) . 'WhatsApp<span class="uf-sr"> (opens in a new tab)</span></a></li>'
		. '<li><a href="' . esc_attr( 'mailto:?subject=' . rawurlencode( $t ) . '&body=' . rawurlencode( $t . "\n" . $url ) ) . '">' . ukfd_tool_icon( 'mail' ) . 'Email</a></li>'
		. '<li><button type="button" data-uf-copy="' . esc_attr( $url ) . '">' . ukfd_tool_icon( 'copy' ) . 'Copy link</button></li>'
		. '</ul><p class="uf-sharemsg" role="status"></p></div></details>';
}
/** Venue page row: Save · Compare · Share · Report a change. */
function ukfd_venue_tools( $r ) {
	$id   = (int) $r['post_id'];
	$name = html_entity_decode( $r['title'] ?? $r['post_title'] ?? '', ENT_QUOTES );
	$n    = esc_attr( $name );
	return '<div class="uf-vtools">'
		. '<button type="button" class="uf-tbtn uf-save" data-uf-save="' . $id . '" data-name="' . $n . '" aria-pressed="false">' . ukfd_tool_icon( 'heart' ) . '<span class="uf-tl">Save</span></button>'
		. '<button type="button" class="uf-tbtn uf-cmp" data-uf-cmp="' . $id . '" data-name="' . $n . '" aria-pressed="false">' . ukfd_tool_icon( 'compare' ) . '<span class="uf-tl">Compare</span></button>'
		. ukfd_share_box( get_permalink( $id ), $name, 'uf-sharepop-' . $id )
		. '<a class="uf-tbtn uf-rep" href="' . esc_url( ukfd_report_url( $id ) ) . '" rel="nofollow">' . ukfd_tool_icon( 'flag' ) . '<span class="uf-tl">Report a change</span></a>'
		. '</div>';
}

/* ---------------- Pages: /saved/ and /compare/ ---------------- */
function ukfd_is_tool_page() {
	return is_page( array( 'saved', 'compare' ) );
}
add_action( 'init', function () {
	register_block_type( 'ukfd/saved', array( 'render_callback' => 'ukfd_render_saved', 'supports' => array( 'html' => false ) ) );
	register_block_type( 'ukfd/compare', array( 'render_callback' => 'ukfd_render_compare', 'supports' => array( 'html' => false ) ) );
} );
add_filter( 'wp_robots', function ( $r ) {
	if ( ukfd_is_tool_page() ) {
		$r['noindex'] = true;
		$r['follow']  = true;
	}
	return $r;
} );
add_filter( 'body_class', function ( $cl ) {
	if ( ukfd_is_tool_page() ) {
		$cl[] = 'uf-tool-body';
	}
	return $cl;
} );

function ukfd_render_saved() {
	// 1.6.37 SAVE: signed in = kept on the account (GeoDirectory favourites); signed out = this device, with a free-account prompt (/saved/ is never cached)
	if ( is_user_logged_in() ) {
		$h = '<p class="uf-lead">Lakes you save with the heart button. They are kept on your account, so you see them on any phone or computer you sign in on.</p>';
	} else {
		$h = '<p class="uf-lead">Lakes you save with the heart button. Without an account they are kept only in this browser on this device.</p>';
		if ( function_exists( 'ukfd_acct_url' ) ) {
			$back = rawurlencode( home_url( '/saved/' ) );
			$h   .= '<div class="uf-svcta"><p><b>Create a free account to save lakes</b> and see them on your phone and computer.</p><p class="uf-abtns"><a class="uf-btn green" href="' . esc_url( ukfd_acct_url( 'register', array( 'redirect_to' => $back ) ) ) . '">Create free account</a><a class="uf-btn" href="' . esc_url( ukfd_acct_url( 'signin', array( 'redirect_to' => $back ) ) ) . '">Sign in</a></p><p class="uf-svpop-age">Accounts are for adults (18+).</p></div>';
		}
	}
	$h .= '<div class="uf-saved" data-uf-saved><p class="uf-savedmsg" role="status">Loading your saved lakes…</p><ul class="uf-savedl"></ul></div>';
	$h .= '<noscript><p class="uf-note-box">Saved lakes need JavaScript, because the list is kept in your browser.</p></noscript>';
	$h .= '<p class="uf-aalt"><a href="' . esc_url( ukfd_places_url() ) . '">Find venues</a></p>';
	return ukfd_tool_shell( 'My saved lakes', $h, 'heart', 'is-saved' );
}
function ukfd_tool_shell( $title, $inner, $icon, $cls ) {
	return '<div class="uf uf-tool ' . esc_attr( $cls ) . '"><div class="uf-wrap"><div class="uf-ttl"><span class="uf-ttl-ic" aria-hidden="true">' . ukfd_tool_icon( $icon ) . '</span><h1>' . esc_html( $title ) . '</h1></div>' . $inner . '</div></div>';
}

/** Ids from ?v=1,2,3 (published venues only, max 3, order kept). */
function ukfd_compare_ids() {
	$raw = isset( $_GET['v'] ) ? (string) wp_unslash( $_GET['v'] ) : '';
	$ids = array();
	foreach ( preg_split( '/[^0-9]+/', $raw ) as $x ) {
		$x = (int) $x;
		if ( $x && ! in_array( $x, $ids, true ) && 'gd_place' === get_post_type( $x ) && 'publish' === get_post_status( $x ) ) {
			$ids[] = $x;
		}
		if ( count( $ids ) >= 3 ) {
			break;
		}
	}
	return $ids;
}
/** Short, consistent venue label for the phone compare view: "Sankey Brook (Newton-le-Willows AA)" -> "Sankey Brook". */
function ukfd_short_venue( $name ) {
	$s = trim( preg_replace( '/\s*\([^)]*\)\s*$/u', '', (string) $name ) );
	$s = '' !== $s ? $s : (string) $name;
	if ( mb_strlen( $s ) > 22 ) {
		$cut = mb_substr( $s, 0, 21 );
		$sp  = mb_strrpos( $cut, ' ' );
		$s   = rtrim( ( $sp > 8 ? mb_substr( $cut, 0, $sp ) : $cut ), ' ,:;&–-' ) . '…';
	}
	return $s;
}
function ukfd_yn_cell( $v ) {
	$v = strtolower( trim( (string) $v ) );
	return 'yes' === $v ? 'Yes' : ( 'no' === $v ? 'No' : '' );
}
function ukfd_render_compare() {
	$ids = ukfd_compare_ids();
	$nl  = '<span class="uf-nl">Not listed</span>';
	if ( ! $ids ) {
		$h = '<p class="uf-lead">Tick <b>Compare</b> on up to 3 venues, then come back here to see them side by side.</p>'
			. '<div data-uf-compare-empty><p class="uf-note-box" role="status">No venues to compare yet.</p></div>'
			. '<p class="uf-aalt"><a class="uf-btn green" href="' . esc_url( ukfd_places_url() ) . '">Find venues</a></p>';
		return ukfd_tool_shell( 'Compare venues', $h, 'compare', 'is-compare' );
	}
	$from = null;
	if ( isset( $_GET['from'] ) && preg_match( '/^(-?\d{1,2}\.\d{1,4}),(-?\d{1,3}\.\d{1,4})$/', (string) wp_unslash( $_GET['from'] ), $m ) ) {
		$from = array( (float) $m[1], (float) $m[2] );
	}
	$rows = array(
		'day'     => 'Day ticket',
		'night$'  => 'Night ticket',
		'nf'      => 'Night fishing',
		'book'    => 'Booking',
		'species' => 'Species',
		'lakes'   => 'Lakes',
		'toilets' => 'Toilets',
		'cafe'    => 'Café',
		'shop'    => 'Tackle shop',
		'camp'    => 'Camping',
		'lic'     => 'Rod licence',
	);
	if ( $from ) {
		$rows = array( 'dist' => 'Distance' ) + $rows;
	}
	$rows['chk'] = 'Info last checked';
	$cols = array();
	foreach ( $ids as $id ) {
		$r = ukfd_venue_row( $id );
		if ( ! $r ) {
			continue;
		}
		$c   = array();
		$pr  = ukfd_price_rows( $r );
		$day = '';
		$ngt = '';
		foreach ( $pr as $p ) {
			if ( 'Day ticket' === $p[0] || 'Access' === $p[0] ) {
				$day = wp_kses( $p[1], array( 'small' => array() ) );
			} elseif ( 'Night ticket' === $p[0] ) {
				$ngt = wp_kses( $p[1], array( 'small' => array() ) );
			}
		}
		$ci     = ukfd_closure_info( $r );
		$cfull  = $ci && 'full' === $ci['scope'];
		$c['day']    = $day;
		$c['night$'] = $ngt;
		$nf          = strtolower( trim( (string) $r['night_fishing'] ) );
		$nlab        = function_exists( 'ukfd_night_chip_label' ) ? ukfd_night_chip_label( $r['night_fishing'] ?? '', function_exists( 'ukfd_night_public_notes' ) ? ukfd_night_public_notes( $r ) : '' ) : ''; // 1.6.71
		$nel         = ( 'yes' === $nf && function_exists( 'ukfd_night_eligibility_text' ) ) ? ukfd_night_eligibility_text( function_exists( 'ukfd_night_public_notes' ) ? ukfd_night_public_notes( $r ) : '' ) : '';
		if ( $cfull ) {
			$c['nf'] = 'Closed at present';
		} elseif ( 'no' === $nf ) {
			$c['nf'] = 'Not allowed';
		} elseif ( 'yes' === $nf && '' === $nel ) {
			$c['nf'] = 'Allowed';
		} elseif ( '' !== $nlab ) {
			$c['nf'] = esc_html( preg_replace( '/^Night fishing:\s*/i', '', $nlab ) );
		} else {
			$c['nf'] = '';
		}
		$c['book']   = esc_html( ukfd_book( $r ) );
		$c['species'] = esc_html( ukfd_venue_species( $r ) );
		if ( ukfd_is_running_water( $r ) ) {
			$c['lakes'] = 'River or canal stretch';
		} else {
			$c['lakes'] = is_numeric( $r['lake_count'] ) && (int) $r['lake_count'] > 0 ? (string) (int) $r['lake_count'] : '';
		}
		$c['toilets'] = ukfd_yn_cell( $r['toilets'] );
		$c['cafe']    = ukfd_yn_cell( $r['cafe'] );
		$c['shop']    = ukfd_yn_cell( $r['tackle_shop'] );
		$c['camp']    = false !== stripos( (string) $r['accommodation_types'], 'camping' ) ? 'Yes' : '';
		$c['lic']     = function_exists( 'ukfd_rod_licence_line' ) ? trim( wp_strip_all_tags( preg_replace( '/<a .*$/s', '', ukfd_rod_licence_line( $r ) ) ) ) : '';
		$c['lic']     = esc_html( $c['lic'] );
		if ( $from ) {
			$c['dist'] = is_numeric( $r['latitude'] ) ? esc_html( ukfd_miles_away( ukfd_haversine( $from[0], $from[1], (float) $r['latitude'], (float) $r['longitude'] ) ) ) : '';
		}
		$c['chk'] = esc_html( ukfd_checked_label( $id ) );
		$cols[]   = array( 'r' => $r, 'c' => $c, 'id' => $id );
	}
	$n    = count( $cols );
	$head = '<tr><th scope="col" class="uf-ctl"><span class="uf-sr">Detail</span></th>';
	foreach ( $cols as $x ) {
		$r     = $x['r'];
		$name  = html_entity_decode( $r['title'], ENT_QUOTES );
		$place = implode( ', ', array_filter( array( $r['city'], $r['county'] ) ) );
		$head .= '<th scope="col"><a class="uf-cvn" href="' . esc_url( get_permalink( $x['id'] ) ) . '">' . esc_html( $name ) . '</a>' . ( $place ? '<span class="uf-cvl">' . esc_html( $place ) . '</span>' : '' )
			. '<button type="button" class="uf-cvx" data-uf-cmp-rm="' . (int) $x['id'] . '">Remove<span class="uf-sr"> ' . esc_html( $name ) . ' from the comparison</span></button></th>';
	}
	$head .= '</tr>';
	$body = '';
	foreach ( $rows as $k => $lab ) {
		$body .= '<tr><th scope="row">' . esc_html( $lab ) . '</th>';
		foreach ( $cols as $x ) {
			$v     = (string) ( $x['c'][ $k ] ?? '' );
			$body .= '<td>' . ( '' !== trim( wp_strip_all_tags( $v ) ) ? $v : $nl ) . '</td>';
		}
		$body .= '</tr>';
	}
	// 1.5.52: phones (under 600px) get the same facts stacked by fact, one line per venue, numbered 1-3 to match the venue list
	// and the sticky key, so nothing is cut off and no sideways swipe is needed. The table stays for wider screens.
	$vl  = '';
	$key = '';
	foreach ( $cols as $i => $x ) {
		$r     = $x['r'];
		$num   = $i + 1;
		$name  = html_entity_decode( $r['title'], ENT_QUOTES );
		$place = implode( ', ', array_filter( array( $r['city'], $r['county'] ) ) );
		$vl   .= '<li class="uf-cmv"><span class="uf-cmb b' . $num . '" aria-hidden="true">' . $num . '</span><div class="uf-cmvt"><a class="uf-cvn" href="' . esc_url( get_permalink( $x['id'] ) ) . '"><span class="uf-sr">Venue ' . $num . ': </span>' . esc_html( $name ) . '</a>' . ( $place ? '<span class="uf-cvl">' . esc_html( $place ) . '</span>' : '' ) . '</div>'
			. '<button type="button" class="uf-cvx" data-uf-cmp-rm="' . (int) $x['id'] . '">Remove<span class="uf-sr"> ' . esc_html( $name ) . '</span></button></li>';
		$key  .= '<li><span class="uf-cmb b' . $num . '">' . $num . '</span>' . esc_html( ukfd_short_venue( $name ) ) . '</li>';
	}
	$facts = '';
	foreach ( $rows as $k => $lab ) {
		$facts .= '<section class="uf-cmf"><h2>' . esc_html( $lab ) . '</h2><ul>';
		foreach ( $cols as $i => $x ) {
			$v      = (string) ( $x['c'][ $k ] ?? '' );
			$facts .= '<li><span class="uf-cmb b' . ( $i + 1 ) . '" aria-hidden="true">' . ( $i + 1 ) . '</span><span class="uf-cmt"><span class="uf-cmn">' . esc_html( ukfd_short_venue( html_entity_decode( $x['r']['title'], ENT_QUOTES ) ) ) . '</span><span class="uf-cmval">' . ( '' !== trim( wp_strip_all_tags( $v ) ) ? $v : $nl ) . '</span></span></li>';
		}
		$facts .= '</ul></section>';
	}
	$h  = '<p class="uf-lead">From each venue\'s official website or club, as listed on our venue pages. “Not listed” means we don\'t have it yet, so check with the venue.</p>';
	$h .= $n > 1 ? '' : '<p class="uf-note-box">Add one or two more venues to compare them side by side.</p>';
	$h .= '<div class="uf-cmstack"><ol class="uf-cmvl" aria-label="Venues being compared">' . $vl . '</ol>'
		. ( $n > 1 ? '<div class="uf-cmkey" aria-hidden="true"><ul>' . $key . '</ul></div>' : '' ) . $facts . '</div>';
	$h .= '<div class="uf-ctwrap" role="region" aria-label="Venue comparison table" tabindex="0"><table class="uf-ctbl n' . $n . '"><caption class="uf-sr">Comparing ' . $n . ' venue' . ( 1 === $n ? '' : 's' ) . '</caption><thead>' . $head . '</thead><tbody>' . $body . '</tbody></table></div>';
	$h .= '<p class="uf-abtns"><a class="uf-btn" href="' . esc_url( ukfd_places_url() ) . '">Add another venue</a><button type="button" class="uf-btn" data-uf-cmp-clear>Clear comparison</button></p>';
	return ukfd_tool_shell( 'Compare venues', $h, 'compare', 'is-compare' );
}
