<?php
/**
 * Plugin Name: UKFD visitor stats (cookieless)
 * Description: Privacy-friendly page counter stored in this site's database. No cookies, no IP addresses, no user agents stored. Aggregated daily counts only: page views, entry visits (arrivals from outside the site), device type, top venues, counties and towns, filters used, search terms and which search box was used. Skips logged-in users, bots, and browsers sending Do Not Track / Global Privacy Control.
 * Version: 1.5.0 (4 Nov 2026, Damon: 30 Oct fake-visitor filter REMOVED - headless/automated-browser rule and per-IP cap gone; replaced by a narrow skip of requests carrying the X-UKFD-Check header or ukfd_check cookie (our check tools); optional IP list ukfd_stats_skip_ips left empty; self-declared bots still skipped; option ukfd_stats_notes records it). Was 1.4.1 (31 Oct 2026, throttle default 30 -> 100 hits / 10 min per IP; 1.4.0 30 Oct 2026, STATS-INFLATION: headless 'ukfd-test' browsers count only where UKFD_STATS_COUNT_TEST_UA is true (test copy); per-IP throttle on /hit, IP only ever hashed)
 */
defined( 'ABSPATH' ) || exit;

const UKFD_STATS_DB = '1';
/* 30 Sep 2026 (FIX2-2): switched off while Independent Analytics was tried.
   5 Oct 2026 (Damon's decision, STATS-SWITCH): back on as the site's only statistics; Independent Analytics deactivated.
   Stores daily totals only (one row per day + kind + item with a counter). No per-visit rows, no IP, no user agent, no cookies.
   The browser only READS localStorage "ukfd-stats-optout" (written only if the visitor presses the Privacy page button). */
const UKFD_STATS_COLLECT = true;
function ukfd_stats_table() { global $wpdb; return $wpdb->prefix . 'ukfd_stats'; }

add_action( 'init', function () {
	if ( get_option( 'ukfd_stats_db' ) === UKFD_STATS_DB ) return;
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( 'CREATE TABLE ' . ukfd_stats_table() . " (
		day date NOT NULL,
		kind varchar(12) NOT NULL,
		item varchar(191) NOT NULL DEFAULT '',
		hits int unsigned NOT NULL DEFAULT 0,
		PRIMARY KEY  (day,kind,item)
	) " . $wpdb->get_charset_collate() . ';' );
	update_option( 'ukfd_stats_db', UKFD_STATS_DB, false );
} );

/* 1.5.0 (4 Nov 2026, Damon, theme 1.6.66): the 30 Oct 2026 fake-visitor filter (1.4.0 / 1.4.1, theme 1.6.55-1.6.56) is REMOVED.
   Damon thought it might be dropping real visitors (Google referrals fell from 20-44 a day to 0-2 from 30 Oct).
   Removed: the broad "headless" / automated-browser rule (phantomjs, puppeteer, playwright, selenium, webdriver), the ukfd-test
   switch UKFD_STATS_COUNT_TEST_UA and the per-IP cap (UKFD_STATS_MAX_HITS, ukfd_hit_* transients).
   Why it was there: our own site checks (headless browsers run from our work box) were logged as visits. Narrow replacement:
   - requests with header "X-UKFD-Check: 1" or cookie "ukfd_check=1" (our check tools send the header by default) are skipped.
   - optional IP list (option ukfd_stats_skip_ips or UKFD_STATS_SKIP_IPS in wp-config.php, comma separated; REMOTE_ADDR and
     CF-Connecting-IP) is supported but deliberately LEFT EMPTY (4 Nov 2026): the box's IPs look like a shared Cloudflare range
     and its IPv6 changes, so an IP list could skip real visitors.
   Kept: the original (pre-1.4.0) skipping of browsers that say they are bots, exactly as it was before 30 Oct.
   READ FIGURES WITH THIS IN MIND: 30 Oct - 4 Nov 2026 were counted with the filter; from the 1.6.66 deploy without it.
   The date it went live is stored in option ukfd_stats_notes and shown on Dashboard > Visitor stats. */
function ukfd_stats_ua_ok( $ua ) {
	$ua = (string) $ua;
	return ! ( '' === $ua || preg_match( '/bot|crawl|spider|slurp|facebookexternalhit|preview|headlesschrome(?!.*ukfd-test)|lighthouse|curl|wget|python|monitor/i', $ua ) );
}
/** False for our own site checks: our box's IPs, or the X-UKFD-Check header / ukfd_check cookie. Never stores anything. */
function ukfd_stats_own_check() {
	if ( '1' === (string) ( $_SERVER['HTTP_X_UKFD_CHECK'] ?? '' ) || '1' === (string) ( $_COOKIE['ukfd_check'] ?? '' ) ) return true;
	$list = (array) get_option( 'ukfd_stats_skip_ips', array() );
	if ( defined( 'UKFD_STATS_SKIP_IPS' ) ) $list = array_merge( $list, explode( ',', (string) UKFD_STATS_SKIP_IPS ) );
	$list = array_filter( array_map( function ( $x ) { return strtolower( trim( (string) $x ) ); }, $list ) );
	if ( ! $list ) return false;
	foreach ( array( 'REMOTE_ADDR', 'HTTP_CF_CONNECTING_IP' ) as $h ) {
		$ip = strtolower( trim( (string) ( $_SERVER[ $h ] ?? '' ) ) );
		if ( '' !== $ip && in_array( $ip, $list, true ) ) return true;
	}
	return false;
}
function ukfd_stats_throttle_ok() { return ! ukfd_stats_own_check(); } // 1.5.0 (4 Nov 2026): per-IP cap removed; now only skips our own checks

/* Note stored with the counter's data so later figures can be read with the change in mind (written once). */
add_action( 'init', function () {
	$n = get_option( 'ukfd_stats_notes' );
	$n = is_array( $n ) ? $n : array();
	if ( isset( $n['filter_removed'] ) ) return;
	$n['filter_removed'] = array( 'date' => current_time( 'Y-m-d H:i' ), 'text' => '30 Oct 2026 fake-visitor filter (headless/automated browsers + per-connection cap) removed 4 Nov 2026 (theme 1.6.66, ukfd-stats 1.5.0). Replaced by a narrow skip of our own site checks only (X-UKFD-Check header or ukfd_check cookie; no IP-based skip). Self-declared bots still skipped. Figures from 30 Oct to this date were counted with the old filter on.' );
	update_option( 'ukfd_stats_notes', $n, false );
	global $wpdb;
	foreach ( (array) $wpdb->get_col( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_ukfd\\_hit\\_%'" ) as $o ) delete_transient( substr( $o, 11 ) );
}, 20 );

function ukfd_stats_bump( $kind, $item = '' ) {
	global $wpdb;
	$wpdb->query( $wpdb->prepare( 'INSERT INTO ' . ukfd_stats_table() . ' (day,kind,item,hits) VALUES (%s,%s,%s,1) ON DUPLICATE KEY UPDATE hits = hits + 1', current_time( 'Y-m-d' ), $kind, mb_substr( (string) $item, 0, 191 ) ) );
}

/* 1.3.0 (5 Oct 2026, approved by Damon, STATS-EXTEND): device type, county/town, filter use and search entry points.
   Same rules: daily totals only, nothing per visit, no IP / user agent stored, no cookies, nothing written to browser storage. */
const UKFD_STATS_FEATURE_TAGS = array( 'group-booking', 'members-only', 'membership-closed', 'night-fishing', 'pre-book', 'residents-only', 'syndicate', 'walk-up' );

/** Filters/buttons in use on a listing page, by name (validated again in /hit against ukfd_stats_filter_ok()). */
function ukfd_stats_page_filters() {
	$f = array();
	if ( function_exists( 'ukfd_active_filters' ) ) {
		foreach ( ukfd_active_filters() as $k => $v ) {
			if ( in_array( $k, array( 'night', 'match', 'stay' ), true ) ) $f[] = $k;
			elseif ( in_array( $k, array( 'species', 'ticket', 'water' ), true ) ) $f[] = $k . ':' . $v;
			elseif ( in_array( $k, array( 'fac', 'type' ), true ) ) foreach ( (array) $v as $x ) $f[] = $k . ':' . $x;
		}
	}
	$sort = sanitize_key( $_GET['sort_by'] ?? '' ); // phpcs:ignore -- only an explicit choice counts, not the automatic default
	if ( '' !== $sort ) $f[] = 'sort:' . $sort;
	$located = ! empty( $_GET['sgeo_lat'] ) && ! empty( $_GET['sgeo_lon'] ); // phpcs:ignore
	if ( $located && '' === trim( (string) ( $_GET['snear'] ?? '' ) ) ) $f[] = 'near-me'; // phpcs:ignore
	if ( $located && ! empty( $_GET['dist'] ) && 25 !== (int) $_GET['dist'] ) $f[] = 'radius:' . (int) $_GET['dist']; // phpcs:ignore
	if ( is_tax( 'gd_place_tags' ) && in_array( get_queried_object()->slug, UKFD_STATS_FEATURE_TAGS, true ) ) $f[] = 'tag:' . get_queried_object()->slug;
	if ( is_tax( 'gd_placecategory' ) ) $f[] = 'cat:' . get_queried_object()->slug;
	return array_values( array_unique( $f ) );
}
function ukfd_stats_filter_ok( $n ) {
	static $ok = null;
	if ( null === $ok ) {
		$ok = array( 'night' => 1, 'match' => 1, 'stay' => 1, 'near-me' => 1 );
		$sets = array( 'species' => 'ukfd_species_options', 'ticket' => 'ukfd_ticket_options', 'water' => 'ukfd_water_options', 'fac' => 'ukfd_fac_options', 'type' => 'ukfd_type_map' );
		foreach ( $sets as $k => $fn ) if ( function_exists( $fn ) ) foreach ( array_keys( $fn() ) as $x ) $ok[ $k . ':' . $x ] = 1;
		foreach ( array( 'az', 'post_modified_desc', 'distance_asc', 'search_best', 'price_asc' ) as $x ) $ok[ 'sort:' . $x ] = 1;
		foreach ( UKFD_STATS_FEATURE_TAGS as $x ) $ok[ 'tag:' . $x ] = 1;
		$cats = get_terms( array( 'taxonomy' => 'gd_placecategory', 'hide_empty' => false, 'fields' => 'slugs' ) );
		if ( is_array( $cats ) ) foreach ( $cats as $x ) $ok[ 'cat:' . $x ] = 1;
	}
	if ( preg_match( '/^radius:(\d{1,3})$/', $n, $m ) ) return (int) $m[1] >= 1 && (int) $m[1] <= 200;
	return isset( $ok[ $n ] );
}
/** County or town page: county tag pages, ?county= / ?town= listings, and (later) Location Manager town pages. */
function ukfd_stats_page_area() {
	if ( is_tax( 'gd_place_tags' ) && ! in_array( get_queried_object()->slug, UKFD_STATS_FEATURE_TAGS, true ) ) return array( 't' => 'county', 'n' => get_queried_object()->name );
	$f = function_exists( 'ukfd_active_filters' ) ? ukfd_active_filters() : array();
	if ( ! empty( $f['town'] ) ) return array( 't' => 'town', 'n' => $f['town'] );
	if ( ! empty( $f['county'] ) ) return array( 't' => 'county', 'n' => $f['county'] );
	if ( function_exists( 'geodir_is_page' ) && geodir_is_page( 'location' ) && '' !== (string) get_query_var( 'gd_city' ) ) return array( 't' => 'town', 'n' => 'lm:' . sanitize_title( get_query_var( 'gd_city' ) ) );
	return null;
}

/* Beacon on public pages (not for logged-in users, not in admin, not on feeds/REST). One beacon per page. */
add_action( 'wp_footer', function () {
	if ( ! UKFD_STATS_COLLECT || is_user_logged_in() || is_admin() || is_feed() || is_preview() ) return;
	$d = array( 'u' => esc_url_raw( rest_url( 'ukfd/v1/hit' ) ) );
	if ( is_singular( 'gd_place' ) ) $d['v'] = get_queried_object_id();
	$first = max( 1, (int) get_query_var( 'paged' ) ) === 1; // later result pages don't count the same search/filters again
	$s = trim( (string) ( $_GET['s'] ?? '' ) ); // phpcs:ignore
	$n = trim( (string) ( $_GET['snear'] ?? '' ) ); // phpcs:ignore
	if ( '' === $n && ! empty( $GLOBALS['ukfd_geo_fail'] ) ) $n = (string) $GLOBALS['ukfd_geo_fail']; // place not found: still a search
	if ( $first && ( '' !== $s || '' !== $n ) ) $d['s'] = trim( $s . ( '' !== $n ? ' near ' . $n : '' ) );
	if ( is_singular( 'gd_place' ) ) $d['k'] = 'venue';
	elseif ( is_search() || is_post_type_archive( 'gd_place' ) || is_tax() ) $d['k'] = 'listing';
	elseif ( is_front_page() ) $d['k'] = 'home';
	else $d['k'] = 'other';
	if ( 'listing' === $d['k'] && $first ) {
		$f = ukfd_stats_page_filters();
		if ( $f ) $d['f'] = $f;
		$a = ukfd_stats_page_area();
		if ( $a ) $d['a'] = $a;
	}
	/* Browser side: device type is worked out here from the screen size and only the category is sent.
	   A venue picked from the as-you-type suggestions arrives with #uf-q=<typed words> (added by search.js): read, then removed
	   from the address bar straight away. The previous page's path is only sent for searches, to see which search box was used. */
	echo '<script>(function(d){try{var q="",m=/^#uf-q=([^&]*)/.exec(location.hash||window.UKFDQ||"");if(m){try{q=decodeURIComponent(m[1]).slice(0,80);}catch(e){}try{history.replaceState(null,"",location.pathname+location.search);}catch(e){}}'
		. 'if(navigator.doNotTrack=="1"||navigator.globalPrivacyControl)return;try{if(localStorage.getItem("ukfd-stats-optout")==="1")return;}catch(e){}var r="",p="";try{var u=new URL(document.referrer);if(u.host&&u.host!==location.host)r=u.host;else if(u.host&&(d.s||q))p=(u.pathname+u.search).slice(0,200);}catch(e){}'
		. 'var w=Math.min(screen.width||0,screen.height||0),c=window.matchMedia&&matchMedia("(pointer:coarse)").matches,v=w&&w<600?"phone":(c&&w<1100?"tablet":"desktop");'
		. 'var b=JSON.stringify({k:d.k,v:d.v||0,s:d.s||"",e:(r||!document.referrer)?1:0,r:r,d:v,f:d.f||[],a:d.a||null,q:q,p:p});'
		. 'if(navigator.sendBeacon){navigator.sendBeacon(d.u,new Blob([b],{type:"text/plain"}));}else{fetch(d.u,{method:"POST",body:b,keepalive:true,credentials:"omit"});}}catch(e){}})('
		. wp_json_encode( $d, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) . ');</script>' . "\n"; // 1.5.70: HEX_TAG so typed "</script>" cannot end this block (reflected XSS)
	/* feat/venue-growth-1102: venue contact clicks (phone / email / website / booking). Counts only the venue ID + link type. */
	if ( is_singular( 'gd_place' ) ) {
		echo '<script>(function(u,v){if(navigator.doNotTrack=="1"||navigator.globalPrivacyControl)return;try{if(localStorage.getItem("ukfd-stats-optout")==="1")return;}catch(e){}document.addEventListener("click",function(ev){var a=ev.target.closest&&ev.target.closest("a[href]");if(!a)return;var h=a.getAttribute("href")||"",t="";if(/^tel:/i.test(h))t="phone";else if(/^mailto:/i.test(h))t="email";else if(/^https?:/i.test(h)&&a.host!==location.host)t=/book|ticket|reserv/i.test(h+" "+a.textContent)?"booking":"website";if(!t)return;var b=JSON.stringify({v:v,t:t});try{navigator.sendBeacon?navigator.sendBeacon(u,new Blob([b],{type:"text/plain"})):fetch(u,{method:"POST",body:b,keepalive:true,credentials:"omit"});}catch(e){}},true);})('
			. wp_json_encode( esc_url_raw( rest_url( 'ukfd/v1/vclick' ) ), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . ',' . (int) get_queried_object_id() . ');</script>' . "\n";
	}
}, 99 );

add_action( 'rest_api_init', function () {
	register_rest_route( 'ukfd/v1', '/vclick', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => function ( WP_REST_Request $req ) {
			if ( ! UKFD_STATS_COLLECT || ! ukfd_stats_ua_ok( (string) ( $_SERVER['HTTP_USER_AGENT'] ?? '' ) ) || ! ukfd_stats_throttle_ok() ) return new WP_REST_Response( null, 204 );
			$b = json_decode( $req->get_body(), true );
			$v = (int) ( $b['v'] ?? 0 );
			$t = in_array( $b['t'] ?? '', array( 'phone', 'email', 'website', 'booking' ), true ) ? $b['t'] : '';
			if ( $t && $v && 'gd_place' === get_post_type( $v ) && 'publish' === get_post_status( $v ) ) ukfd_stats_bump( 'vclick', $v . '|' . $t );
			return new WP_REST_Response( null, 204 );
		},
	) );
} );

/** Which search box a search came from, from the previous page's path on this site (the path itself is not stored). */
function ukfd_stats_search_source( $p, $picked ) {
	if ( $picked ) return 'suggestion';
	if ( '' === $p ) return 'direct';
	$home = wp_parse_url( home_url( '/' ), PHP_URL_PATH ) ?: '/';
	$path = (string) wp_parse_url( $p, PHP_URL_PATH );
	if ( false !== strpos( $p, 'night-fishing' ) || false !== strpos( $p, 'night=yes' ) ) return 'night';
	if ( $path === $home ) return 'home';
	if ( preg_match( '#^' . preg_quote( $home, '#' ) . '(search|places)(/(category|tags)/[^/]+)?/?$#', $path ) ) return 'listings';
	if ( preg_match( '#^' . preg_quote( $home, '#' ) . 'places/[^/]+/?$#', $path ) ) return 'venue';
	return 'other';
}
function ukfd_stats_clean_term( $s ) {
	$s = strtolower( trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $s ) ) ) );
	// Data minimisation: a full UK postcode is cut to its outward code (e.g. "gl54 2bu" -> "gl54").
	return mb_substr( preg_replace( '/\b([a-z]{1,2}[0-9][a-z0-9]?)\s*[0-9][a-z]{2}\b/', '$1', $s ), 0, 80 );
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'ukfd/v1', '/hit', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => function ( WP_REST_Request $req ) {
			if ( ! UKFD_STATS_COLLECT ) {
				return new WP_REST_Response( null, 204 ); // switched off: nothing recorded
			}
			$ua = (string) ( $_SERVER['HTTP_USER_AGENT'] ?? '' ); // checked here, never stored
			if ( ! ukfd_stats_ua_ok( $ua ) || ! ukfd_stats_throttle_ok() ) {
				return new WP_REST_Response( null, 204 ); // self-declared bots and our own site checks: silently ignored
			}
			$b = json_decode( $req->get_body(), true );
			if ( ! is_array( $b ) ) return new WP_REST_Response( null, 204 );
			global $wpdb;
			$k = in_array( $b['k'] ?? '', array( 'home', 'venue', 'listing', 'other' ), true ) ? $b['k'] : 'other';
			$entry = ! empty( $b['e'] );
			ukfd_stats_bump( 'views' );
			ukfd_stats_bump( 'page', $k );
			if ( $entry ) ukfd_stats_bump( 'visits' );
			$dev = in_array( $b['d'] ?? '', array( 'phone', 'tablet', 'desktop' ), true ) ? $b['d'] : '';
			if ( '' !== $dev ) {
				ukfd_stats_bump( 'device', $dev );
				if ( $entry ) ukfd_stats_bump( 'devvisit', $dev );
			}
			$v = (int) ( $b['v'] ?? 0 );
			if ( $v && 'gd_place' === get_post_type( $v ) && 'publish' === get_post_status( $v ) ) {
				ukfd_stats_bump( 'venue', (string) $v );
				$loc = $wpdb->get_row( $wpdb->prepare( "SELECT city, county FROM {$wpdb->prefix}geodir_gd_place_detail WHERE post_id = %d", $v ) );
				if ( $loc && '' !== (string) $loc->county ) ukfd_stats_bump( 'county', $loc->county );
				if ( $loc && '' !== (string) $loc->city ) ukfd_stats_bump( 'town', $loc->city );
			}
			if ( 'listing' === $k ) {
				foreach ( array_slice( (array) ( $b['f'] ?? array() ), 0, 20 ) as $fn ) {
					$fn = is_string( $fn ) ? $fn : '';
					if ( '' !== $fn && ukfd_stats_filter_ok( $fn ) ) ukfd_stats_bump( 'filter', $fn );
				}
				$a = is_array( $b['a'] ?? null ) ? $b['a'] : null;
				if ( $a && is_string( $a['n'] ?? null ) ) {
					$an = mb_substr( sanitize_text_field( $a['n'] ), 0, 100 );
					if ( 'county' === ( $a['t'] ?? '' ) && ( get_term_by( 'name', $an, 'gd_place_tags' ) || $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$wpdb->prefix}geodir_gd_place_detail WHERE county = %s LIMIT 1", $an ) ) ) ) {
						ukfd_stats_bump( 'countypg', $an );
					} elseif ( 'town' === ( $a['t'] ?? '' ) && ( preg_match( '/^lm:[a-z0-9-]{1,60}$/', $an ) || $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$wpdb->prefix}geodir_gd_place_detail WHERE city = %s LIMIT 1", $an ) ) ) ) {
						ukfd_stats_bump( 'townpg', $an );
					}
				}
			}
			$picked = 'venue' === $k && '' !== trim( (string) ( $b['q'] ?? '' ) );
			$s = ukfd_stats_clean_term( $picked ? $b['q'] : ( $b['s'] ?? '' ) );
			if ( '' !== $s ) {
				ukfd_stats_bump( 'search', $s );
				ukfd_stats_bump( 'searchsrc', ukfd_stats_search_source( is_string( $b['p'] ?? null ) ? $b['p'] : '', $picked ) );
				if ( $picked ) ukfd_stats_bump( 'sugg' );
			}
			$r = strtolower( preg_replace( '/[^a-z0-9.\-]/i', '', (string) ( $b['r'] ?? '' ) ) );
			if ( '' !== $r ) ukfd_stats_bump( 'ref', mb_substr( $r, 0, 100 ) );
			return new WP_REST_Response( null, 204 );
		},
	) );
} );

/* Admin page: Dashboard > Visitor stats */
add_action( 'admin_menu', function () {
	add_dashboard_page( 'Visitor stats', 'Visitor stats', 'manage_options', 'ukfd-stats', 'ukfd_stats_page' );
} );
function ukfd_stats_page() {
	global $wpdb;
	$t    = ukfd_stats_table();
	$days = 30;
	$from = gmdate( 'Y-m-d', strtotime( current_time( 'Y-m-d' ) . " -{$days} days" ) );
	$daily = $wpdb->get_results( $wpdb->prepare( "SELECT day, SUM(CASE WHEN kind='views' THEN hits ELSE 0 END) v, SUM(CASE WHEN kind='visits' THEN hits ELSE 0 END) e FROM $t WHERE day >= %s AND kind IN ('views','visits') GROUP BY day ORDER BY day DESC", $from ) );
	$top   = function ( $kind, $n = 20 ) use ( $wpdb, $t, $from ) {
		return $wpdb->get_results( $wpdb->prepare( "SELECT item, SUM(hits) h FROM $t WHERE kind=%s AND day >= %s GROUP BY item ORDER BY h DESC LIMIT %d", $kind, $from, $n ) );
	};
	echo '<div class="wrap"><h1>Visitor stats (last ' . (int) $days . ' days)</h1><p>Cookieless counts stored in this site\'s database. "Visits" counts page views that arrived from outside the site (or with no referrer); without cookies repeat visitors cannot be told apart. Logged-in users, bots, Do Not Track / GPC browsers and visitors who switched statistics off on the Privacy page are not counted. Everything here is a daily total: no visit-by-visit records, IP addresses or browser details are kept.</p>';
	$notes = get_option( 'ukfd_stats_notes' ); // 1.5.0: counting-rule changes, so figures either side can be read correctly
	if ( is_array( $notes ) ) foreach ( $notes as $nt ) if ( is_array( $nt ) ) echo '<div class="notice notice-info inline"><p><strong>Counting change (' . esc_html( $nt['date'] ?? '' ) . '):</strong> ' . esc_html( $nt['text'] ?? '' ) . '</p></div>';
	echo '<h2>Daily</h2><table class="widefat striped" style="max-width:520px"><thead><tr><th>Day</th><th>Visits</th><th>Page views</th></tr></thead><tbody>';
	foreach ( $daily as $r ) echo '<tr><td>' . esc_html( $r->day ) . '</td><td>' . (int) $r->e . '</td><td>' . (int) $r->v . '</td></tr>';
	if ( ! $daily ) echo '<tr><td colspan="3">No data yet.</td></tr>';
	echo '</tbody></table>';
	// 1.3.0: device type (page views and visits)
	$dev = $wpdb->get_results( $wpdb->prepare( "SELECT item, SUM(CASE WHEN kind='device' THEN hits ELSE 0 END) v, SUM(CASE WHEN kind='devvisit' THEN hits ELSE 0 END) e FROM $t WHERE day >= %s AND kind IN ('device','devvisit') GROUP BY item ORDER BY v DESC", $from ) );
	echo '<h2>Device type</h2><p>Worked out in the visitor\'s browser from the screen size; only phone / tablet / desktop is counted.</p><table class="widefat striped" style="max-width:520px"><thead><tr><th>Device</th><th>Visits</th><th>Page views</th></tr></thead><tbody>';
	foreach ( $dev as $r ) echo '<tr><td>' . esc_html( ucfirst( $r->item ) ) . '</td><td>' . (int) $r->e . '</td><td>' . (int) $r->v . '</td></tr>';
	if ( ! $dev ) echo '<tr><td colspan="3">No data yet.</td></tr>';
	echo '</tbody></table>';
	$sugg = (int) $wpdb->get_var( $wpdb->prepare( "SELECT SUM(hits) FROM $t WHERE kind='sugg' AND day >= %s", $from ) );
	$src  = array( 'home' => 'Homepage search box', 'listings' => 'Find a venue / listings search box', 'night' => 'Night-fishing page search box', 'suggestion' => 'Venue picked from the suggestions (typed words counted)', 'venue' => 'From a venue page', 'direct' => 'Search link opened directly', 'other' => 'Other page (e.g. page not found)' );
	$flab = function ( $n ) {
		$sets = array( 'species' => 'ukfd_species_options', 'ticket' => 'ukfd_ticket_options', 'water' => 'ukfd_water_options', 'fac' => 'ukfd_fac_options' );
		$fixed = array( 'night' => 'Night fishing', 'match' => 'Match fishing', 'stay' => 'Stay on site', 'near-me' => 'Near me used', 'sort:price_asc' => 'Sort: cheapest day ticket', 'sort:az' => 'Sort: name A–Z', 'sort:post_modified_desc' => 'Sort: recently updated', 'sort:distance_asc' => 'Sort: nearest', 'sort:search_best' => 'Sort: best match' );
		if ( isset( $fixed[ $n ] ) ) return $fixed[ $n ];
		list( $k, $v ) = array_pad( explode( ':', $n, 2 ), 2, '' );
		if ( isset( $sets[ $k ] ) && function_exists( $sets[ $k ] ) ) { $o = $sets[ $k ](); if ( isset( $o[ $v ] ) ) return ( 'fac' === $k ? 'Facility' : ucfirst( $k ) ) . ': ' . ( is_string( $o[ $v ] ) ? $o[ $v ] : $v ); }
		if ( 'type' === $k ) return 'Venue type: ' . $v;
		if ( 'tag' === $k || 'cat' === $k ) { $tm = get_term_by( 'slug', $v, 'tag' === $k ? 'gd_place_tags' : 'gd_placecategory' ); return ( 'tag' === $k ? 'Tag page: ' : 'Category page: ' ) . ( $tm ? $tm->name : $v ); }
		if ( 'radius' === $k ) return 'Distance: ' . (int) $v . ' miles';
		return $n;
	};
	$sec = array(
		'venue'     => array( 'Top venues', null ),
		'vclick'    => array( 'Venue contact clicks (venue | phone, email, website or booking link)', null ),
		'county'    => array( 'Venue page views by county', null ),
		'town'      => array( 'Venue page views by town', null ),
		'countypg'  => array( 'County pages viewed', null ),
		'townpg'    => array( 'Town pages viewed', null ),
		'filter'    => array( 'Filters and buttons used on listings (first results page only)', $flab ),
		'searchsrc' => array( 'Where searches were made (suggestions picked: ' . $sugg . ')', function ( $n ) use ( $src ) { return $src[ $n ] ?? $n; } ),
		'search'    => array( 'Top search terms', null ),
		'page'      => array( 'Page types', null ),
		'ref'       => array( 'Referring sites', null ),
	);
	foreach ( $sec as $k => $h ) {
		echo '<h2>' . esc_html( $h[0] ) . '</h2><table class="widefat striped" style="max-width:720px"><tbody>';
		$rows = $top( $k );
		foreach ( $rows as $r ) {
			if ( 'vclick' === $k ) { $pp = explode( '|', $r->item ); $label = '<a href="' . esc_url( get_permalink( (int) $pp[0] ) ) . '">' . esc_html( get_the_title( (int) $pp[0] ) ) . '</a> | ' . esc_html( $pp[1] ?? '' ); }
			elseif ( 'venue' === $k ) $label = '<a href="' . esc_url( get_permalink( (int) $r->item ) ) . '">' . esc_html( get_the_title( (int) $r->item ) ) . '</a>';
			else $label = esc_html( $h[1] ? $h[1]( $r->item ) : ( 0 === strpos( $r->item, 'lm:' ) ? substr( $r->item, 3 ) : $r->item ) );
			echo '<tr><td>' . $label . '</td><td style="width:90px">' . (int) $r->h . '</td></tr>'; // phpcs:ignore
		}
		if ( ! $rows ) echo '<tr><td>No data yet.</td></tr>';
		echo '</tbody></table>';
	}
	echo '</div>';
}
