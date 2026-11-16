<?php
/**
 * 1.6.39 BOUNCE (MOCKUP on the local copy only, not live): Google visitors landing on one venue page leave after 1 view.
 * 1. Venue page: compact "Nearby carp lakes" strip straight after the Key facts / price box (4 closest from the same
 *    ukfd_venue_nearby() list: commercial first, trout-only hidden; day ticket only when > £0 via ukfd_min_day())
 *    + a next-step row: See all lakes near {town} | Night fishing lakes in {county} | Take the quiz.
 *    It replaces the 1.6.34 "More carp lakes near" box lower down (same venues, so no duplicate).
 * 2. Category pages (/places/category/{slug}/ page 1, no filters): county chips + 4 biggest day-ticket venues
 *    (commercial first, most lakes) straight under the intro, so real venues are above the fold.
 * 3. Empty areas: /places/ or /location/ {country}/{county}[/{town}] whose only venues are hidden trout-only waters
 *    (e.g. /places/scotland/west-lothian/linlithgow/?night=yes, a 404 on live) 301 to the nearest area that still
 *    has carp venues, on the same /places/ or /location/ base, query string kept.
 * 4. Outbound click counter (OFF by default; Settings > Everything Carp): anonymous daily totals of Directions / Call /
 *    Website / Book clicks on venue pages (no IP, cookie or user id), Tools > Venue clicks. IA counts those as bounces.
 * No new images; CSS ~1.5 KB inline; counter JS ~0.5 KB inline and only when switched on.
 */
defined( 'ABSPATH' ) || exit;

const UKFD_OC_OPTION = 'ukfd_outclicks_on';

/* ---------- 1. venue strip ---------- */
function ukfd_b39_county_night( $county ) {
	global $wpdb;
	return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . ukfd_join() . " WHERE (d.county = %s OR (d.county = '' AND d.region = %s)) AND d.night_fishing_filter = 'Yes' AND NOT " . ukfd_trout_only_sql( 'd' ), $county, $county ) );
}
function ukfd_b39_price( $n ) {
	if ( function_exists( 'ukfd_is_members_only' ) && ukfd_is_members_only( $n ) ) {
		return 'Members only';
	}
	if ( function_exists( 'ukfd_card_day_price' ) ) {
		return ukfd_card_day_price( $n );
	}
	$d = ukfd_min_day( $n ); // only prices > 0 (the £0 guard)
	$rn = ( function_exists( 'ukfd_rod_note' ) && ukfd_rod_note( $n ) && null !== $d && is_numeric( $n['day_per_angler'] ?? '' ) && abs( (float) $n['day_per_angler'] - $d ) < 0.001 ) ? ' (' . ukfd_rod_note( $n ) . ')' : ''; // 1.6.62
	return ( null !== $d && $d > 0 ) ? 'Day ticket £' . ( floor( $d ) == $d ? (int) $d : number_format( $d, 2 ) ) . $rn : '';
}
function ukfd_b39_strip( $r, $near ) {
	$h = '';
	if ( $near ) {
		$h .= '<section class="uf-box uf-b39" aria-labelledby="uf-b39-h"><h2 id="uf-b39-h">Nearby carp lakes</h2><ul class="uf-b39l">';
		foreach ( array_slice( $near, 0, 4 ) as $n ) {
			$p  = ukfd_b39_price( $n );
			$h .= '<li><a href="' . esc_url( get_permalink( $n['post_id'] ) ) . '"><b>' . esc_html( html_entity_decode( $n['post_title'], ENT_QUOTES ) ) . '</b><span>' . esc_html( number_format( (float) $n['mi'], 1 ) . ' mi' ) . ( '' !== $p ? ' · <em>' . esc_html( $p ) . '</em>' : '' ) . '</span></a></li>';
		}
		$h .= '</ul><a class="uf-b39more" href="#uf-nb-h">More nearby, with map ›</a></section>';
	}
	return $h . ukfd_b39_nextsteps( $r );
}

/** Town / county / quiz next-step links (used under Nearby on venue pages from 1.6.69.7). */
function ukfd_b39_nextsteps( $r ) {
	$county = function_exists( 'ukfd_b34_county' ) ? ukfd_b34_county( $r ) : (string) ( $r['region'] ?? '' );
	$town   = function_exists( 'ukfd_b34_town' ) ? ukfd_b34_town( $r ) : '';
	$row    = array();
	$tu  = '' !== trim( (string) ( $r['city'] ?? '' ) ) ? ( function_exists( 'ukfd_s42_town_url' ) ? ukfd_s42_town_url( $r['country'] ?? '', $r['region'], $r['city'] ) : ukfd_town_url( $r['city'], $r['region'] ) ) : '';
	if ( $tu && false !== strpos( $tu, '/location/' ) && $town ) {
		$row[] = '<a href="' . esc_url( $tu ) . '">' . ukfd_icon( 'pin' ) . esc_html( 'See all lakes near ' . $town ) . '</a>';
	} elseif ( '' !== $county && ( $cu0 = ukfd_county_url( $county, $r['country'] ?? '' ) ) && false !== strpos( $cu0, '/location/' ) ) {
		$row[] = '<a href="' . esc_url( $cu0 ) . '">' . ukfd_icon( 'pin' ) . esc_html( 'See all lakes in ' . $county ) . '</a>'; // 1.6.42: thin / noindex town -> county
	}
	// 1.6.69.7 FSR: do not link "Night fishing lakes in {county}" with ?night=yes (thin / filtered URL). The plain county page is already linked above or under More fishing.
	if ( function_exists( 'ukfd_quiz_url' ) ) {
		$row[] = '<a href="' . esc_url( ukfd_quiz_url() ) . '">' . ukfd_icon( 'carp' ) . 'Take the carp quiz</a>';
	}
	return $row ? '<nav class="uf-b39next" aria-label="Next steps">' . implode( '', $row ) . '</nav>' : '';
}

/* ---------- 2. category intro: county chips + top venues ---------- */
function ukfd_b39_cat_top( $c ) {
	if ( empty( $c['term'] ) || $c['loc'] || $c['search'] || $c['paged'] > 1 || $c['f'] || ! $c['ids'] ) {
		return '';
	}
	$path = trim( (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );
	if ( 3 !== count( explode( '/', $path ) ) ) {
		return ''; // bare /places/category/{slug}/ only (not category x location pages)
	}
	$key = 'ukfd_b39c_' . $c['term']->term_id . '_' . (int) get_option( 'ukfd_nb_gen', 0 );
	$out = get_transient( $key );
	if ( false === $out ) {
		global $wpdb;
		$skip = function_exists( 'ukfd_ix_trout_ids' ) ? array_flip( array_map( 'intval', ukfd_ix_trout_ids() ) ) : array();
		$ids  = array_values( array_filter( array_map( 'intval', $c['ids'] ), function ( $i ) use ( $skip ) { return ! isset( $skip[ $i ] ); } ) );
		$rows = $ids ? (array) $wpdb->get_results( 'SELECT d.*, p.post_title FROM ' . ukfd_join() . ' WHERE d.post_id IN (' . implode( ',', $ids ) . ')', ARRAY_A ) : array();
		$top  = array();
		$cty  = array();
		foreach ( $rows as $x ) {
			$k = trim( (string) ( '' !== trim( (string) $x['county'] ) ? $x['county'] : $x['region'] ) );
			if ( '' !== $k ) {
				$cty[ $k . '|' . $x['country'] ] = ( $cty[ $k . '|' . $x['country'] ] ?? 0 ) + 1;
			}
			$md = ukfd_min_day( $x );
			$ci = ukfd_closure_info( $x );
			if ( null === $md || $md <= 0 || ( $ci && 'full' === $ci['scope'] ) || ( function_exists( 'ukfd_membership_status' ) && ukfd_membership_status( $x ) ) ) {
				continue;
			}
			$top[] = array( 'id' => (int) $x['post_id'], 't' => html_entity_decode( $x['post_title'], ENT_QUOTES ), 'town' => trim( (string) $x['city'] ), 'p' => $md, 'l' => (int) $x['lake_count'], 'cf' => function_exists( 'ukfd_is_commercial_first' ) && ukfd_is_commercial_first( $x['post_id'] ) ? 0 : 1 );
		}
		usort( $top, function ( $a, $b ) { return array( $a['cf'], -$a['l'], $a['p'], $a['t'] ) <=> array( $b['cf'], -$b['l'], $b['p'], $b['t'] ); } );
		arsort( $cty );
		$out = array( 'top' => array_slice( $top, 0, 4 ), 'cty' => array_slice( $cty, 0, 8, true ) );
		set_transient( $key, $out, 12 * HOUR_IN_SECONDS );
	}
	$slug = $c['term']->slug;
	$ch   = '';
	foreach ( $out['cty'] as $kc => $n ) {
		list( $county, $country ) = explode( '|', $kc . '|' );
		global $wpdb;
		$rw = $wpdb->get_row( $wpdb->prepare( 'SELECT country_slug, region_slug FROM ' . $wpdb->prefix . 'geodir_post_locations WHERE region = %s AND country = %s LIMIT 1', $county, $country ) );
		if ( $rw && $rw->region_slug ) {
			$ch .= '<a class="uf-chip" href="' . esc_url( home_url( user_trailingslashit( 'places/category/' . $slug . '/' . $rw->country_slug . '/' . $rw->region_slug ) ) ) . '">' . esc_html( $county ) . ' <small>(' . (int) $n . ')</small></a>';
		}
	}
	$h = '<section class="uf-b39cat" aria-label="Quick picks">';
	if ( $ch ) {
		$h .= '<p class="uf-b39chips"><span>Pick a county:</span>' . $ch . '</p>';
	}
	if ( $out['top'] ) {
		$h .= '<h2 class="uf-b39ch">Biggest day-ticket ' . esc_html( strtolower( $c['term']->name ) ) . ' venues</h2><ul class="uf-b39l uf-b39cl">';
		foreach ( $out['top'] as $t ) {
			$h .= '<li><a href="' . esc_url( get_permalink( $t['id'] ) ) . '"><b>' . esc_html( $t['t'] ) . '</b><span>' . esc_html( $t['town'] ) . ( $t['l'] > 0 ? ' · ' . $t['l'] . ' ' . ( 1 === $t['l'] ? 'lake' : 'lakes' ) : '' ) . ' · <em>Day ticket £' . esc_html( floor( $t['p'] ) == $t['p'] ? (int) $t['p'] : number_format( $t['p'], 2 ) ) . '</em></span></a></li>';
		}
		$h .= '</ul>';
	}
	return $h . '</section>';
}

/* ---------- 3. empty areas (all venues hidden trout-only) ---------- */
function ukfd_b39_area_sets() {
	static $s = null;
	if ( null !== $s ) {
		return $s;
	}
	$k = 'ukfd_b39_areas_' . (int) get_option( 'ukfd_nb_gen', 0 );
	$s = get_transient( $k );
	if ( false !== $s ) {
		return $s;
	}
	global $wpdb;
	$s = array( 'vis' => array(), 'all' => array() );
	$tro = ukfd_trout_only_sql( 'd' );
	// the trout 'query' filters drop hidden rows from every SELECT, so take them off for this one read
	$had = array( 'ukfd_trout_query_filter' => has_filter( 'query', 'ukfd_trout_query_filter' ), 'ukfd_rivers_query_filter' => has_filter( 'query', 'ukfd_rivers_query_filter' ) );
	foreach ( $had as $f => $pr ) {
		if ( false !== $pr ) {
			remove_filter( 'query', $f, $pr );
		}
	}
	$all = (array) $wpdb->get_results( 'SELECT d.country, d.region, d.city, (' . $tro . ') AS tr FROM ' . ukfd_join(), ARRAY_A );
	foreach ( $had as $f => $pr ) {
		if ( false !== $pr ) {
			add_filter( 'query', $f, $pr );
		}
	}
	foreach ( $all as $x ) {
		$c = sanitize_title( $x['country'] );
		$r = sanitize_title( $x['region'] );
		$t = sanitize_title( $x['city'] );
		foreach ( array( 'all' ) + ( $x['tr'] ? array() : array( 1 => 'vis' ) ) as $b ) {
			$s[ $b ][ $c . '/' . $r ]             = 1;
			$s[ $b ][ $c . '/' . $r . '/' . $t ] = 1;
		}
	}
	set_transient( $k, $s, 12 * HOUR_IN_SECONDS );
	return $s;
}
add_action( 'template_redirect', function () {
	if ( is_admin() || ! function_exists( 'ukfd_trout_hidden_front' ) || ! ukfd_trout_hidden_front() ) {
		return;
	}
	$p = explode( '/', trim( (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' ) );
	$nations = array( 'england', 'scotland', 'wales', 'northern-ireland' );
	if ( count( $p ) < 3 || count( $p ) > 4 || ! in_array( $p[0], array( 'places', 'location' ), true ) || ! in_array( $p[1], $nations, true ) || 'page' === $p[2] || ( isset( $p[3] ) && 'page' === $p[3] ) ) {
		return;
	}
	$s   = ukfd_b39_area_sets();
	$reg = $p[1] . '/' . sanitize_title( $p[2] );
	$key = $reg . ( isset( $p[3] ) ? '/' . sanitize_title( $p[3] ) : '' );
	if ( isset( $s['vis'][ $key ] ) || ! isset( $s['all'][ $key ] ) ) {
		return; // has carp venues, or not one of ours (normal routing / 404)
	}
	// 1.6.69.11: one hop to the final /location/ parent (skip an empty county, never leave a /places/ twin).
	if ( function_exists( 'ukfd_hub_redirect_url' ) ) {
		$hub = ukfd_hub_redirect_url();
		if ( '' !== $hub ) {
			wp_safe_redirect( $hub, 301, 'UKFD' );
			exit;
		}
	}
	$to = isset( $s['vis'][ $reg ] ) ? $p[0] . '/' . $reg : $p[0] . '/' . $p[1];
	$qs = (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY );
	wp_safe_redirect( home_url( user_trailingslashit( $to ) ) . ( '' !== $qs ? '?' . $qs : '' ), 301, 'UKFD' );
	exit;
}, -1 );

/* ---------- 4. outbound click counter (off by default) ---------- */
function ukfd_oc_on() {
	return '1' === (string) get_option( UKFD_OC_OPTION, '0' );
}
add_action( 'admin_init', function () {
	register_setting( 'ukfd_settings', UKFD_OC_OPTION, array( 'type' => 'string', 'default' => '0', 'sanitize_callback' => function ( $v ) { return '1' === (string) $v ? '1' : '0'; } ) );
} );
add_action( 'ukfd_settings_rows', function () {
	echo '<tr><th scope="row">Venue click counter</th><td><input type="hidden" name="' . esc_attr( UKFD_OC_OPTION ) . '" value="0"><label><input type="checkbox" name="' . esc_attr( UKFD_OC_OPTION ) . '" value="1"' . checked( ukfd_oc_on(), true, false ) . '> Count Directions / Call / Website / Book clicks on venue pages</label><p class="description">Anonymous daily totals only (no IP address, cookie or user ID). See Tools &gt; Venue clicks. Clear the page cache after changing this.</p></td></tr>';
}, 20 );
function ukfd_oc_ajax() {
	$t  = sanitize_key( wp_unslash( $_POST['t'] ?? '' ) );
	$id = (int) ( $_POST['id'] ?? 0 );
	if ( ! ukfd_oc_on() || ! in_array( $t, array( 'dir', 'call', 'web', 'book', 'near' ), true ) || 'gd_place' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
		wp_send_json( array( 'ok' => 0 ), 400 );
	}
	$s = get_option( 'ukfd_outclicks', array() );
	$s = is_array( $s ) ? $s : array();
	$d = wp_date( 'Y-m-d' );
	$s['d'][ $d ][ $t ] = ( $s['d'][ $d ][ $t ] ?? 0 ) + 1;
	$s['v'][ $id ][ $t ] = ( $s['v'][ $id ][ $t ] ?? 0 ) + 1;
	$s['d'] = array_slice( $s['d'], -120, null, true ); // keep about 4 months of days
	update_option( 'ukfd_outclicks', $s, false );
	nocache_headers();
	wp_send_json( array( 'ok' => 1 ) );
}
add_action( 'wp_ajax_ukfd_oc', 'ukfd_oc_ajax' );
add_action( 'wp_ajax_nopriv_ukfd_oc', 'ukfd_oc_ajax' );
add_action( 'wp_footer', function () {
	if ( ! ukfd_oc_on() || ! function_exists( 'ukfd_is_venue' ) || ! ukfd_is_venue() ) {
		return;
	}
	$u = esc_url( admin_url( 'admin-ajax.php' ) );
	echo '<script>(function(){var id=' . (int) get_queried_object_id() . ';document.addEventListener("click",function(e){var a=e.target.closest&&e.target.closest(".uf-venue a[href]");if(!a)return;var h=a.getAttribute("href")||"",t="";if(/^tel:/.test(h))t="call";else if(/google\.[^/]+\/maps|maps\.google/.test(h))t="dir";else if(a.closest(".uf-b39,.uf-nearby,.uf-b34sim"))t="near";else if(/book|uf-join|uf-club/i.test(a.className+" "+a.textContent)&&a.host!==location.host)t="book";else if(a.host&&a.host!==location.host)t="web";if(!t)return;var f=new FormData();f.append("action","ukfd_oc");f.append("t",t);f.append("id",id);navigator.sendBeacon&&navigator.sendBeacon("' . $u . '",f)},true)})();</script>';
}, 50 );
add_action( 'admin_menu', function () {
	add_management_page( 'Venue clicks', 'Venue clicks', 'manage_options', 'ukfd-outclicks', function () {
		$s = get_option( 'ukfd_outclicks', array() );
		$L = array( 'dir' => 'Directions', 'call' => 'Call', 'web' => 'Website', 'book' => 'Book / join', 'near' => 'Nearby lake' );
		echo '<div class="wrap"><h1>Venue clicks</h1><p>Counter is <b>' . ( ukfd_oc_on() ? 'ON' : 'OFF' ) . '</b> (Settings &gt; Everything Carp). Anonymous totals: no names, IP addresses, cookies or user IDs. Independent Analytics counts these visits as bounces.</p><table class="widefat striped" style="max-width:760px"><thead><tr><th>Day</th>';
		foreach ( $L as $l ) { echo '<th>' . esc_html( $l ) . '</th>'; }
		echo '</tr></thead><tbody>';
		foreach ( array_reverse( (array) ( $s['d'] ?? array() ), true ) as $d => $x ) {
			echo '<tr><td>' . esc_html( $d ) . '</td>';
			foreach ( array_keys( $L ) as $k ) { echo '<td>' . (int) ( $x[ $k ] ?? 0 ) . '</td>'; }
			echo '</tr>';
		}
		echo '</tbody></table><h2>Top venues</h2><table class="widefat striped" style="max-width:760px"><thead><tr><th>Venue</th><th>Total</th></tr></thead><tbody>';
		$v = (array) ( $s['v'] ?? array() );
		uasort( $v, function ( $a, $b ) { return array_sum( $b ) <=> array_sum( $a ); } );
		foreach ( array_slice( $v, 0, 25, true ) as $id => $x ) { echo '<tr><td>' . esc_html( get_the_title( $id ) ) . '</td><td>' . (int) array_sum( $x ) . '</td></tr>'; }
		echo '</tbody></table></div>';
	} );
} );

add_action( 'wp_head', function () {
	?>
<style id="ukfd-b39">
.uf-b39{margin:14px 0;padding:14px 16px}.uf-b39 h2{font-size:1.1rem;margin:0 0 8px}
.uf-b39l{list-style:none;margin:0;padding:0;display:grid;gap:6px}
.uf-b39l a{display:flex;flex-direction:column;gap:1px;padding:8px 12px;border:2px solid var(--uf-line,#23361f);border-radius:12px;background:#fff;text-decoration:none;color:inherit}
.uf-b39l a:hover{background:#fff6dc}.uf-b39l b{font-size:.98rem;line-height:1.25}.uf-b39l span{font-size:.86rem;opacity:.85}.uf-b39l em{font-style:normal;font-weight:700;color:#1d5a30}
.uf-b39more{display:inline-block;margin:8px 0 0;font-weight:700;font-size:.92rem}
.uf-b39next{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 14px}
.uf-b39next a{display:inline-flex;align-items:center;gap:6px;padding:8px 12px;border:2px solid var(--uf-line,#23361f);border-radius:999px;background:#fff;font-weight:700;font-size:.9rem;text-decoration:none;color:inherit}
.uf-b39next svg{width:16px;height:16px}
.uf-b39cat{margin:18px 0 14px}.uf-b39chips{display:flex;flex-wrap:wrap;gap:6px;align-items:center;margin:0 0 22px}.uf-b39chips span{font-weight:700;margin-right:4px;white-space:nowrap}.uf-b39chips .uf-chip{text-decoration:none}
.uf-b39ch{font-size:1.05rem;margin:6px 0 8px}
section.uf-b39cat p.uf-b39chips{margin:0 0 22px}section.uf-b39cat h2.uf-b39ch{margin:0 0 10px}/* 1.6.40: more room between the county row and its heading (a generic p/h2 reset was winning) */
@media (min-width:700px){.uf-b39cl{grid-template-columns:repeat(4,1fr)}}
@media (max-width:699px){.uf-b39chips{flex-wrap:nowrap;overflow-x:auto;padding-bottom:4px}.uf-b39chips .uf-chip{white-space:nowrap}.uf-b39cl{grid-template-columns:1fr 1fr}}
</style>
	<?php
}, 31 );
