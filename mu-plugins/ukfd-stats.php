<?php
/**
 * Plugin Name: UKFD visitor stats (cookieless)
 * Description: Privacy-friendly page counter stored in this site's database. No cookies, no IP addresses, no user agents stored. Aggregated daily counts only: page views, entry visits (arrivals from outside the site), top venues, search terms. Skips logged-in users, bots, and browsers sending Do Not Track / Global Privacy Control.
 * Version: 1.2.0 (5 Oct 2026, STATS-SWITCH: the site's only visitor statistics again; full postcodes in search terms cut to the outward code)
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

function ukfd_stats_bump( $kind, $item = '' ) {
	global $wpdb;
	$wpdb->query( $wpdb->prepare( 'INSERT INTO ' . ukfd_stats_table() . ' (day,kind,item,hits) VALUES (%s,%s,%s,1) ON DUPLICATE KEY UPDATE hits = hits + 1', current_time( 'Y-m-d' ), $kind, mb_substr( (string) $item, 0, 191 ) ) );
}

/* Beacon on public pages (not for logged-in users, not in admin, not on feeds/REST). */
add_action( 'wp_footer', function () {
	if ( ! UKFD_STATS_COLLECT || is_user_logged_in() || is_admin() || is_feed() || is_preview() ) return;
	$d = array( 'u' => esc_url_raw( rest_url( 'ukfd/v1/hit' ) ) );
	if ( is_singular( 'gd_place' ) ) $d['v'] = get_queried_object_id();
	$s = trim( (string) ( $_GET['s'] ?? '' ) ); // phpcs:ignore
	$n = trim( (string) ( $_GET['snear'] ?? '' ) ); // phpcs:ignore
	if ( '' !== $s || '' !== $n ) $d['s'] = trim( $s . ( '' !== $n ? ' near ' . $n : '' ) );
	if ( is_singular( 'gd_place' ) ) $d['k'] = 'venue';
	elseif ( is_search() || is_post_type_archive( 'gd_place' ) || is_tax() ) $d['k'] = 'listing';
	elseif ( is_front_page() ) $d['k'] = 'home';
	else $d['k'] = 'other';
	echo '<script>(function(d){try{if(navigator.doNotTrack=="1"||navigator.globalPrivacyControl)return;try{if(localStorage.getItem("ukfd-stats-optout")==="1")return;}catch(e){}var r="";try{var h=new URL(document.referrer).host;if(h&&h!==location.host)r=h;}catch(e){}'
		. 'var b=JSON.stringify({k:d.k,v:d.v||0,s:d.s||"",e:(r||!document.referrer)?1:0,r:r});'
		. 'if(navigator.sendBeacon){navigator.sendBeacon(d.u,new Blob([b],{type:"text/plain"}));}else{fetch(d.u,{method:"POST",body:b,keepalive:true,credentials:"omit"});}}catch(e){}})('
		. wp_json_encode( $d, JSON_UNESCAPED_SLASHES ) . ');</script>' . "\n";
}, 99 );

add_action( 'rest_api_init', function () {
	register_rest_route( 'ukfd/v1', '/hit', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => function ( WP_REST_Request $req ) {
			if ( ! UKFD_STATS_COLLECT ) {
				return new WP_REST_Response( null, 204 ); // switched off: nothing recorded
			}
			$ua = (string) ( $_SERVER['HTTP_USER_AGENT'] ?? '' );
			if ( '' === $ua || preg_match( '/bot|crawl|spider|slurp|facebookexternalhit|preview|headlesschrome(?!.*ukfd-test)|lighthouse|curl|wget|python|monitor/i', $ua ) ) {
				return new WP_REST_Response( null, 204 );
			}
			$b = json_decode( $req->get_body(), true );
			if ( ! is_array( $b ) ) return new WP_REST_Response( null, 204 );
			$k = in_array( $b['k'] ?? '', array( 'home', 'venue', 'listing', 'other' ), true ) ? $b['k'] : 'other';
			ukfd_stats_bump( 'views' );
			ukfd_stats_bump( 'page', $k );
			if ( ! empty( $b['e'] ) ) ukfd_stats_bump( 'visits' );
			$v = (int) ( $b['v'] ?? 0 );
			if ( $v && 'gd_place' === get_post_type( $v ) && 'publish' === get_post_status( $v ) ) ukfd_stats_bump( 'venue', (string) $v );
			$s = strtolower( trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) ( $b['s'] ?? '' ) ) ) ) );
			// Data minimisation: a full UK postcode is cut to its outward code (e.g. "gl54 2bu" -> "gl54").
			$s = preg_replace( '/\b([a-z]{1,2}[0-9][a-z0-9]?)\s*[0-9][a-z]{2}\b/', '$1', $s );
			if ( '' !== $s ) ukfd_stats_bump( 'search', mb_substr( $s, 0, 80 ) );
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
	echo '<div class="wrap"><h1>Visitor stats (last ' . (int) $days . ' days)</h1><p>Cookieless counts stored in this site\'s database. "Visits" counts page views that arrived from outside the site (or with no referrer); without cookies repeat visitors cannot be told apart. Logged-in users, bots and Do Not Track / GPC browsers are not counted.</p>';
	echo '<h2>Daily</h2><table class="widefat striped" style="max-width:520px"><thead><tr><th>Day</th><th>Visits</th><th>Page views</th></tr></thead><tbody>';
	foreach ( $daily as $r ) echo '<tr><td>' . esc_html( $r->day ) . '</td><td>' . (int) $r->e . '</td><td>' . (int) $r->v . '</td></tr>';
	if ( ! $daily ) echo '<tr><td colspan="3">No data yet.</td></tr>';
	echo '</tbody></table>';
	$sec = array( 'venue' => 'Top venues', 'search' => 'Top search terms', 'page' => 'Page types', 'ref' => 'Referring sites' );
	foreach ( $sec as $k => $h ) {
		echo '<h2>' . esc_html( $h ) . '</h2><table class="widefat striped" style="max-width:720px"><tbody>';
		$rows = $top( $k );
		foreach ( $rows as $r ) {
			$label = 'venue' === $k ? '<a href="' . esc_url( get_permalink( (int) $r->item ) ) . '">' . esc_html( get_the_title( (int) $r->item ) ) . '</a>' : esc_html( $r->item );
			echo '<tr><td>' . $label . '</td><td style="width:90px">' . (int) $r->h . '</td></tr>'; // phpcs:ignore
		}
		if ( ! $rows ) echo '<tr><td>No data yet.</td></tr>';
		echo '</tbody></table>';
	}
	echo '</div>';
}
