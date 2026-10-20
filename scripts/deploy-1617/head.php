<?php
/* Everything Carp: one-off update ukfd-child 1.6.16 -> 1.6.17, approved by Damon 21 Oct 2026:
   theme 1.6.17 (Glamping & pods chip ?glamp=yes, reviewer stay fixes, bivvy hint, phone chip row, matching counts, and
   Settings > Everything Carp "Show river venues" switch, default on) + stay data for 13 venues (types from each venue's
   own site) + 9 new carp river venues (River Fishing category, official club/fishery sources).
   Token-protected (404 without it). Never replaces the DB.
   Stay rows: on a gd_place whose ID AND name both match, only ADDS missing accommodation_types and only fills the
   accommodation text when it is EMPTY. Text saying "No ..." / "None" = CHECK, left alone.
   River venues: inserted only when no gd_place (any status but trash) has the same title or slug; otherwise SKIP.
   Matched by title, never by local ID. Each gets the River Fishing category (live term looked up by slug), its tags,
   the full GeoDirectory detail row (water_type river, carp species, prices from the official sites) and a
   geodir_post_locations town row when that town is missing.
   Upload next to this file (WordPress root): ukfd-child-1.6.17.zip (sha256 __SHA__).
   Steps (?t=TOKEN&step=...):
     check    dry run: theme version (must be 1.6.16), zip sha256, data checksums, what apply would do. Changes nothing.
     backup   full DB dump (gz) to ../ec-db-backups (outside the web root) + sha256.
     download downloads the latest backup.
     apply    dry run of the stay rows and river inserts. &apply=1 applies both (needs a backup < 2h old).
              Saves ../ec-db-backups/stay-before-<stamp>.json + stay-revert-<stamp>.sql and
              rivers-added-<stamp>.json (new live post IDs) + rivers-revert-<stamp>.sql (deletes exactly those IDs).
              Running it again shows DONE / SKIP rows.
     deploy   needs a backup < 2h old. Theme swap (old kept as themes/ukfd-child-bak-<stamp>). Zip deleted.
     verify   theme 1.6.17, ?glamp/?camp/?roof pages, each river page 200 with no GBP 0, searches Medway/Windsor.
     cleanup  deletes the zip and this runner (backups kept).
   Refuses to run 6 hours after upload. */
$EC_TOKEN = '__TOKEN__';
const EC_ZIP = 'ukfd-child-1.6.17.zip';
const EC_SHA = '__SHA__';
const EC_VER = '1.6.17';
const EC_FROM = '1.6.16';
const EC_DATA_B64 = '__DATAB64__';
const EC_DATA_SHA = '__DATASHA__';
const EC_RIV_B64 = '__RIVB64__';
const EC_RIV_SHA = '__RIVSHA__';
const EC_TYPES = array( 'lodges', 'cottages', 'camping', 'caravans', 'hook-ups', 'statics', 'rooms', 'shepherds hut', 'pods', 'yurts', 'bell-tents' );
define( 'UKFD_RIVERS_NOFILTER', true ); // the runner must see every venue, whatever the "Show river venues" setting
if ( ! isset( $_GET['t'] ) || ! hash_equals( $EC_TOKEN, (string) $_GET['t'] ) ) { http_response_code( 404 ); exit; }
@set_time_limit( 600 ); @ini_set( 'memory_limit', '512M' );
$dir = __DIR__; $zip = $dir . '/' . EC_ZIP; $themes = $dir . '/wp-content/themes'; $cur = $themes . '/ukfd-child';
$bdir = dirname( $dir ) . '/ec-db-backups';
$step = isset( $_GET['step'] ) ? (string) $_GET['step'] : 'check';
if ( 'download' !== $step ) { header( 'Content-Type: text/plain; charset=utf-8' ); }
header( 'X-Robots-Tag: noindex, nofollow' ); header( 'Cache-Control: no-store' );
function ec_gone() { global $zip; echo basename( $zip ) . ': ' . ( is_file( $zip ) ? ( @unlink( $zip ) ? 'deleted' : 'delete FAILED' ) : 'already gone' ) . "\n"; echo ( @unlink( __FILE__ ) ? 'runner deleted' : 'runner delete FAILED (delete ' . basename( __FILE__ ) . ' by hand)' ) . "\n"; }
function ec_ver( $d ) { $s = @file_get_contents( $d . '/style.css' ); return $s && preg_match( '/^Version:\s*(\S+)/m', $s, $m ) ? $m[1] : '?'; }
function ec_latest_backup() { global $bdir; $f = glob( $bdir . '/live-*.sql.gz' ); if ( ! $f ) { return ''; } sort( $f ); return end( $f ); }
function ec_backup_fresh() { $f = ec_latest_backup(); return $f && ( time() - filemtime( $f ) ) <= 7200 ? $f : ''; }
function ec_data() { $j = base64_decode( EC_DATA_B64 ); if ( ! hash_equals( EC_DATA_SHA, hash( 'sha256', $j ) ) ) { return false; } return json_decode( $j, true ); }
function ec_norm( $s ) { return strtolower( trim( preg_replace( '/[\s\x{2013}\x{2014}-]+/u', ' ', html_entity_decode( (string) $s, ENT_QUOTES, 'UTF-8' ) ) ) ); }
function ec_empty( $v ) { return null === $v || '' === trim( (string) $v ); }
function ec_split( $v ) { $o = array(); foreach ( explode( ',', (string) $v ) as $x ) { $x = strtolower( trim( $x ) ); if ( '' !== $x ) { $o[] = $x; } } return $o; }
/* Plan per venue: PLAN (something to add), DONE (all types present and text not empty), CHECK (name differs, or text
   says there is no accommodation: not changed), MISSING (no gd_place with this ID), ERR (bad type in the list). */
function ec_plan() {
	global $wpdb;
	$L = ec_data(); if ( false === $L ) { return false; }
	$t = $wpdb->prefix . 'geodir_gd_place_detail'; $out = array();
	foreach ( $L as $x ) {
		$x += array( 'add' => array(), 'fill' => '', 'old_types' => '', 'old_text' => '', 'new_types' => '' );
		$bad = array_diff( $x['types'], EC_TYPES ); if ( $bad ) { $out[] = array( 'ERR', $x, null, 'type not allowed: ' . implode( ',', $bad ) ); continue; }
		$r = $wpdb->get_row( $wpdb->prepare( "SELECT d.post_id, d.accommodation_types AS ty, d.accommodation AS tx, p.post_title, p.post_status FROM {$t} d JOIN {$wpdb->posts} p ON p.ID = d.post_id WHERE p.post_type = 'gd_place' AND d.post_id = %d", $x['post_id'] ) );
		if ( ! $r ) { $out[] = array( 'MISSING', $x, null, 'no venue with this ID: not changed' ); continue; }
		$x['old_types'] = null === $r->ty ? '' : (string) $r->ty; $x['old_text'] = null === $r->tx ? '' : (string) $r->tx;
		if ( ec_norm( $r->post_title ) !== ec_norm( $x['title'] ) ) { $out[] = array( 'CHECK', $x, $r, 'name on live is "' . $r->post_title . '": not changed' ); continue; }
		if ( preg_match( '/^\s*(no\s|none\b)/i', $x['old_text'] ) ) { $out[] = array( 'CHECK', $x, $r, 'live text says no accommodation: not changed' ); continue; }
		$have = ec_split( $x['old_types'] );
		$x['add'] = array_values( array_diff( $x['types'], $have ) );
		$x['new_types'] = $x['add'] ? ( ec_empty( $x['old_types'] ) ? implode( ', ', $x['add'] ) : rtrim( trim( $x['old_types'] ), ',' ) . ', ' . implode( ', ', $x['add'] ) ) : $x['old_types'];
		$x['fill'] = ( ec_empty( $x['old_text'] ) && '' !== trim( $x['text'] ) ) ? $x['text'] : '';
		$out[] = array( ( $x['add'] || '' !== $x['fill'] ) ? 'PLAN' : 'DONE', $x, $r, '' );
	}
	return $out;
}
function ec_print_plan( $plan ) {
	$c = array();
	foreach ( $plan as $p ) {
		list( $st, $x, $r, $note ) = $p; $c[ $st ] = ( $c[ $st ] ?? 0 ) + 1;
		$id = $r ? $r->post_id . ( 'publish' !== $r->post_status ? '(' . $r->post_status . ')' : '' ) : '-';
		$d = 'PLAN' === $st ? ' | types "' . $x['old_types'] . '" + [' . implode( ', ', $x['add'] ) . ']' . ( '' !== $x['fill'] ? ' | text (empty) -> "' . $x['fill'] . '"' : '' ) : '';
		echo sprintf( "  %-8s %s | post %s%s%s\n", $st, $x['title'], $id, $d, $note ? ' | ' . $note : '' );
	}
	$s = array(); foreach ( $c as $k => $v ) { $s[] = "{$k}={$v}"; } echo '  totals: ' . implode( ' ', $s ) . ' (of ' . count( $plan ) . ")\n";
	return $c;
}
function ec_flush( $ids ) {
	foreach ( array_unique( $ids ) as $id ) { clean_post_cache( (int) $id ); wp_cache_delete( (int) $id, 'gd_post' ); }
	global $wpdb; $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_ukfd\_scc%' OR option_name LIKE '\_transient\_timeout\_ukfd\_scc%'" );
	if ( function_exists( 'ukfd_flush_cache' ) ) { ukfd_flush_cache(); }
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_ukfd\_%' OR option_name LIKE '\_transient\_timeout\_ukfd\_%'" );
}

function ec_rdata() { $j = base64_decode( EC_RIV_B64 ); if ( ! hash_equals( EC_RIV_SHA, hash( 'sha256', $j ) ) ) { return false; } return json_decode( $j, true ); }
/* River plan: PLAN (insert), SKIP (a gd_place with this title or slug already exists: not touched), ERR. */
function ec_rplan() {
	global $wpdb;
	$L = ec_rdata(); if ( false === $L ) { return false; }
	$out = array();
	foreach ( $L as $x ) {
		$p = $x['post']; $ids = array();
		foreach ( (array) $x['cats'] as $slug ) { $t = get_term_by( 'slug', $slug, 'gd_placecategory' ); if ( ! $t ) { $ids = false; break; } $ids[] = (int) $t->term_id; }
		if ( false === $ids || ! $ids ) { $out[] = array( 'ERR', $x, 0, 'category missing on live: ' . implode( ',', (array) $x['cats'] ) ); continue; }
		$ex = $wpdb->get_row( $wpdb->prepare( "SELECT ID, post_title, post_name, post_status FROM {$wpdb->posts} WHERE post_type = 'gd_place' AND post_status <> 'trash' AND ( post_title = %s OR post_title = %s OR post_name = %s OR post_name LIKE %s ) ORDER BY ID LIMIT 1", $p['post_title'], esc_html( $p['post_title'] ), $p['post_name'], $wpdb->esc_like( $p['post_name'] ) . '-_' ) );
		if ( ! $ex ) {
			$byn = $wpdb->get_row( $wpdb->prepare( "SELECT d.post_id AS ID, d.post_title FROM {$wpdb->prefix}geodir_gd_place_detail d WHERE d.venue_id = %s OR d._search_title = %s LIMIT 1", (string) ( $x['detail']['venue_id'] ?? '' ), (string) ( $x['detail']['_search_title'] ?? '' ) ) );
			if ( $byn ) { $ex = $byn; }
		}
		if ( $ex ) { $out[] = array( 'SKIP', $x, (int) $ex->ID, 'already on live as post ' . $ex->ID . ' "' . $ex->post_title . '": not touched' ); continue; }
		$x['cat_ids'] = $ids; $out[] = array( 'PLAN', $x, 0, '' );
	}
	return $out;
}
function ec_print_rplan( $plan ) {
	$c = array();
	foreach ( $plan as $p ) { $c[ $p[0] ] = ( $c[ $p[0] ] ?? 0 ) + 1; echo sprintf( "  %-6s %s (/%s/)%s\n", $p[0], $p[1]['post']['post_title'], $p[1]['post']['post_name'], $p[3] ? ' | ' . $p[3] : ' | ' . $p[1]['detail']['city'] . ', ' . $p[1]['detail']['region'] ); }
	$s = array(); foreach ( $c as $k => $v ) { $s[] = "{$k}={$v}"; } echo '  totals: ' . implode( ' ', $s ) . ' (of ' . count( $plan ) . ")\n";
	return $c;
}
function ec_get( $path ) {
	$r = wp_remote_get( add_query_arg( 'ecv', time(), home_url( $path ) ), array( 'timeout' => 30, 'sslverify' => false, 'redirection' => 0, 'headers' => array( 'User-Agent' => 'Mozilla/5.0 (EC verify)' ) ) );
	return is_wp_error( $r ) ? array( 0, '', $r->get_error_message() ) : array( (int) wp_remote_retrieve_response_code( $r ), (string) wp_remote_retrieve_body( $r ), '' );
}
function ec_gbp0( $h ) { return preg_match( '#£0(?:\.00)?(?![\d.])#u', $h ) ? 'FOUND' : 'none'; }
function ec_phperr( $h ) { return preg_match( '#<b>(Fatal error|Warning|Parse error)</b>#', $h ) ? 'FOUND' : 'none'; }

if ( time() - filemtime( __FILE__ ) > 6 * 3600 ) { echo "Expired (over 6 hours old).\n"; ec_gone(); exit; }
if ( in_array( $step, array( 'check', 'verify', 'backup', 'apply' ), true ) ) { require $dir . '/wp-load.php'; }

if ( 'check' === $step || 'verify' === $step ) {
	$v = 'verify' === $step;
	echo ( $v ? "== VERIFY ==\n" : "== CHECK (dry run, nothing changed) ==\n" );
	echo 'PHP ' . PHP_VERSION . ' | ZipArchive ' . ( class_exists( 'ZipArchive' ) ? 'yes' : 'NO' ) . "\n";
	$tv = ec_ver( $cur );
	echo "1. THEME: live ukfd-child version {$tv}" . ( $v ? ' | expected ' . EC_VER . ': ' . ( EC_VER === $tv ? 'OK' : 'NO' ) : ' | expected ' . EC_FROM . ': ' . ( EC_FROM === $tv ? 'OK' : ( EC_VER === $tv ? 'already ' . EC_VER : 'NO' ) ) ) . "\n";
	if ( ! $v ) {
		echo '   zip ' . EC_ZIP . ': ' . ( is_file( $zip ) ? ( hash_equals( EC_SHA, hash_file( 'sha256', $zip ) ) ? 'sha256 OK' : 'sha256 MISMATCH' ) : 'missing' ) . ' | themes folder writable: ' . ( is_writable( $themes ) ? 'yes' : 'NO' ) . "\n";
		$b = ec_latest_backup(); echo '   latest backup: ' . ( $b ? basename( $b ) . ( ec_backup_fresh() ? ' (under 2h old)' : ' (OLDER than 2h)' ) : 'none' ) . "\n";
	} else {
		echo '   theme active: ' . wp_get_theme()->get( 'Name' ) . ' ' . wp_get_theme()->get( 'Version' ) . ' | river switch fn: ' . ( function_exists( 'ukfd_rivers_on' ) ? 'yes, Show river venues = ' . ( ukfd_rivers_on() ? 'ON' : 'OFF' ) : 'NO' ) . "\n";
		foreach ( array( '/places/?glamp=yes' => 'Glamping &amp; pods', '/places/?camp=yes' => 'Camping &amp; caravans', '/places/?roof=yes' => 'Lodges, cabins' ) as $path => $needle ) {
			list( $code, $h, $err ) = ec_get( $path );
			if ( $err ) { echo "   {$path}: fetch failed ({$err}): check by hand in a browser\n"; continue; }
			echo "   {$path}: HTTP {$code} | \"" . html_entity_decode( $needle ) . '": ' . ( false !== strpos( $h, $needle ) || false !== strpos( $h, html_entity_decode( $needle ) ) ? 'OK' : 'NOT FOUND' ) . ' | count: ' . ( preg_match( '/([\d,]+) venues/', $h, $m ) ? $m[1] : '?' ) . ' | GBP 0 prices: ' . ec_gbp0( $h ) . ' | PHP errors: ' . ec_phperr( $h ) . "\n";
		}
	}
	$plan = ec_plan();
	if ( false === $plan ) { echo "2. STAY DATA: ERR embedded list checksum mismatch\n"; }
	else {
		echo '2. STAY DATA (' . count( $plan ) . ' approved venues)' . ( $v ? ': expect DONE, or the same CHECK / MISSING rows as at apply' : ': what step=apply&apply=1 would do' ) . "\n";
		$c = ec_print_plan( $plan );
		if ( $v ) { echo ( empty( $c['PLAN'] ) ? '   OK no stay rows left to apply' : '   NOTE ' . $c['PLAN'] . ' rows still to apply' ) . "\n"; }
	}
	$rp = ec_rplan();
	if ( false === $rp ) { echo "3. RIVER VENUES: ERR embedded list checksum mismatch\n"; }
	else {
		echo '3. RIVER VENUES (' . count( $rp ) . ' approved)' . ( $v ? ': expect SKIP = already on live (inserted)' : ': what step=apply&apply=1 would do' ) . "\n";
		$c = ec_print_rplan( $rp );
		if ( $v ) {
			echo ( empty( $c['PLAN'] ) ? '   OK no river venues left to insert' : '   NOTE ' . $c['PLAN'] . ' still to insert' ) . "\n";
			foreach ( $rp as $p ) {
				if ( 'SKIP' !== $p[0] ) { continue; }
				$id = $p[2]; $url = get_permalink( $id ); list( $code, $h, $err ) = ec_get( wp_make_link_relative( $url ) );
				$cat = has_term( 'river-fishing', 'gd_placecategory', $id ) ? 'River Fishing' : 'NO CATEGORY';
				$d = $GLOBALS['wpdb']->get_row( $GLOBALS['wpdb']->prepare( "SELECT water_type, species_tags, city FROM {$GLOBALS['wpdb']->prefix}geodir_gd_place_detail WHERE post_id = %d", $id ) );
				echo "   post {$id} " . wp_make_link_relative( $url ) . ": HTTP " . ( $err ? 'fetch failed' : $code ) . ' | ' . $cat . ' | water ' . ( $d ? $d->water_type : 'NO DETAIL ROW' ) . ' | carp ' . ( $d && false !== stripos( (string) $d->species_tags, 'carp' ) ? 'yes' : 'NO' ) . ' | GBP 0: ' . ec_gbp0( $h ) . ' | PHP errors: ' . ec_phperr( $h ) . "\n";
			}
			foreach ( array( 'Medway' => array( 'river-medway-barming-maidstone-victory-as', 'river-medway-the-sportsground-tonbridge-tonbridge-dafps' ), 'Windsor' => array( 'river-thames-home-park-potts-field-windsor-old-windsor-ac' ) ) as $q => $slugs ) {
				list( $code, $h, $err ) = ec_get( '/?s=' . rawurlencode( $q ) );
				$found = array(); foreach ( $slugs as $s ) { $found[] = $s . ': ' . ( false !== strpos( $h, '/' . $s . '/' ) ? 'FOUND' : 'not found' ); }
				echo "   search \"{$q}\": HTTP " . ( $err ? 'fetch failed' : $code ) . ' | ' . implode( ' | ', $found ) . ( ukfd_rivers_on() ? '' : ' (rivers switched OFF, so not found is expected)' ) . "\n";
			}
		}
	}
	if ( ! $v ) { echo "\nOrder: backup -> download -> apply (dry run) -> apply&apply=1 -> deploy -> verify -> cleanup\n"; }
	exit;
}
if ( 'apply' === $step ) {
	global $wpdb;
	$apply = isset( $_GET['apply'] ) && '1' === (string) $_GET['apply'];
	$plan = ec_plan(); $rp = ec_rplan(); if ( false === $plan || false === $rp ) { exit( "ERR embedded list checksum mismatch. Nothing changed.\n" ); }
	if ( ! $apply ) { echo "== DRY RUN (nothing changed) ==\nSTAY DATA:\n"; ec_print_plan( $plan ); echo "RIVER VENUES:\n"; ec_print_rplan( $rp ); echo "To apply: &step=apply&apply=1 (needs a backup under 2 hours old)\n"; exit; }
	if ( ! ec_backup_fresh() ) { exit( "ERR no backup in the last 2 hours: run step=backup first. Nothing changed.\n" ); }
	$stamp = gmdate( 'Ymd-His' ); $t = $wpdb->prefix . 'geodir_gd_place_detail';
	if ( ! is_dir( $bdir ) ) { wp_mkdir_p( $bdir ); }
	@file_put_contents( $bdir . '/.htaccess', "Require all denied\nDeny from all\n" );
	// --- stay rows ---
	$before = array(); $revert = '';
	foreach ( $plan as $p ) { if ( 'PLAN' !== $p[0] ) { continue; } $x = $p[1]; $r = $p[2];
		$before[] = array( 'post_id' => (int) $r->post_id, 'title' => $r->post_title, 'types_before' => $r->ty, 'types_after' => $x['new_types'], 'text_before' => $r->tx, 'text_after' => '' !== $x['fill'] ? $x['fill'] : $r->tx, 'add' => $x['add'], 'fill' => $x['fill'] );
		if ( $x['add'] ) { $revert .= "UPDATE `{$t}` SET `accommodation_types` = " . ( null === $r->ty ? 'NULL' : $wpdb->prepare( '%s', $r->ty ) ) . $wpdb->prepare( ' WHERE post_id = %d AND `accommodation_types` = %s;', $r->post_id, $x['new_types'] ) . "\n"; }
		if ( '' !== $x['fill'] ) { $revert .= "UPDATE `{$t}` SET `accommodation` = " . ( null === $r->tx ? 'NULL' : $wpdb->prepare( '%s', $r->tx ) ) . $wpdb->prepare( ' WHERE post_id = %d AND `accommodation` = %s;', $r->post_id, $x['fill'] ) . "\n"; }
	}
	echo "== APPLY ==\nSTAY DATA:\n";
	if ( ! $before ) { echo "  nothing to change (every row DONE, CHECK or MISSING)\n"; }
	else {
		if ( false === @file_put_contents( $bdir . "/stay-before-{$stamp}.json", wp_json_encode( $before, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) )
			|| false === @file_put_contents( $bdir . "/stay-revert-{$stamp}.sql", "-- revert stay data {$stamp} UTC (only rows still holding the applied value)\n" . $revert ) ) {
			exit( "ERR could not save the before-values. Nothing changed.\n" );
		}
		echo '  before-values saved: ' . basename( $bdir ) . "/stay-before-{$stamp}.json (+ stay-revert-{$stamp}.sql)\n";
		$n = 0; $ids = array();
		foreach ( $before as $b ) {
			$ok = true; $id = $b['post_id'];
			if ( $b['add'] ) {
				$res = null === $b['types_before']
					? $wpdb->query( $wpdb->prepare( "UPDATE `{$t}` SET accommodation_types = %s WHERE post_id = %d AND accommodation_types IS NULL", $b['types_after'], $id ) )
					: $wpdb->query( $wpdb->prepare( "UPDATE `{$t}` SET accommodation_types = %s WHERE post_id = %d AND accommodation_types = %s", $b['types_after'], $id, $b['types_before'] ) );
				$ok = $ok && 1 === (int) $res && (string) $wpdb->get_var( $wpdb->prepare( "SELECT accommodation_types FROM `{$t}` WHERE post_id = %d", $id ) ) === $b['types_after'];
			}
			if ( '' !== $b['fill'] ) {
				$res = $wpdb->query( $wpdb->prepare( "UPDATE `{$t}` SET accommodation = %s WHERE post_id = %d AND ( accommodation IS NULL OR TRIM( accommodation ) = '' )", $b['fill'], $id ) );
				$ok = $ok && 1 === (int) $res && (string) $wpdb->get_var( $wpdb->prepare( "SELECT accommodation FROM `{$t}` WHERE post_id = %d", $id ) ) === $b['fill'];
			}
			$n += $ok ? 1 : 0; $ids[] = $id;
			echo ( $ok ? '  OK      ' : '  FAILED  ' ) . "post {$id} {$b['title']} | types \"" . (string) $b['types_before'] . "\" -> \"{$b['types_after']}\"" . ( '' !== $b['fill'] ? " | text (empty) -> \"{$b['fill']}\"" : '' ) . "\n";
		}
		ec_flush( $ids );
		echo "  updated {$n} of " . count( $before ) . " venues\n";
	}
	foreach ( $plan as $p ) { if ( 'PLAN' !== $p[0] ) { echo '  ' . str_pad( $p[0], 8 ) . " {$p[1]['title']} | not changed" . ( $p[3] ? ' | ' . $p[3] : '' ) . "\n"; } }
	// --- river venues ---
	echo "RIVER VENUES:\n";
	$todo = array_values( array_filter( $rp, function ( $p ) { return 'PLAN' === $p[0]; } ) );
	foreach ( $rp as $p ) { if ( 'PLAN' !== $p[0] ) { echo '  ' . str_pad( $p[0], 6 ) . " {$p[1]['post']['post_title']} | {$p[3]}\n"; } }
	if ( ! $todo ) { echo "  nothing to insert\nNEXT: step=deploy\n"; exit; }
	$added = array(); $rf = $bdir . "/rivers-added-{$stamp}.json"; $rs = $bdir . "/rivers-revert-{$stamp}.sql";
	$save = function () use ( &$added, $rf, $rs, $stamp, $wpdb, $t ) {
		$ids = array_map( function ( $a ) { return (int) $a['post_id']; }, $added ); $locs = array_values( array_filter( array_map( function ( $a ) { return (int) $a['location_id_created']; }, $added ) ) );
		$in = $ids ? implode( ',', $ids ) : '0';
		$sql = "-- revert river venues {$stamp} UTC: deletes exactly the venues this runner inserted (post IDs {$in})\n"
			. "DELETE FROM `{$wpdb->term_relationships}` WHERE object_id IN ({$in});\nDELETE FROM `{$wpdb->postmeta}` WHERE post_id IN ({$in});\nDELETE FROM `{$t}` WHERE post_id IN ({$in});\nDELETE FROM `{$wpdb->posts}` WHERE ID IN ({$in}) AND post_type = 'gd_place';\n"
			. ( $locs ? "DELETE FROM `{$wpdb->prefix}geodir_post_locations` WHERE location_id IN (" . implode( ',', $locs ) . ");\n" : '' )
			. "-- then: Posts > Places category/tag counts refresh on the next save, or run wp term recount gd_placecategory gd_place_tags\n";
		return false !== @file_put_contents( $rf, wp_json_encode( $added, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ) && false !== @file_put_contents( $rs, $sql );
	};
	if ( ! $save() ) { exit( "ERR could not save the river revert files. Nothing inserted.\n" ); }
	echo '  revert files: ' . basename( $bdir ) . "/rivers-added-{$stamp}.json + rivers-revert-{$stamp}.sql\n";
	$cols = $wpdb->get_col( "SHOW COLUMNS FROM `{$t}`" ); $ok_n = 0;
	if ( function_exists( 'kses_remove_filters' ) ) { kses_remove_filters(); } // titles keep a plain '&' like the existing venues (no '&amp;')
	foreach ( $todo as $p ) {
		$x = $p[1]; $po = $x['post'];
		$id = wp_insert_post( array( 'post_type' => 'gd_place', 'post_status' => 'publish', 'post_author' => 1, 'post_title' => $po['post_title'], 'post_name' => $po['post_name'], 'post_content' => $po['post_content'], 'comment_status' => $po['comment_status'], 'ping_status' => $po['ping_status'] ), true );
		if ( is_wp_error( $id ) || ! $id ) { echo '  FAILED insert ' . $po['post_title'] . ': ' . ( is_wp_error( $id ) ? $id->get_error_message() : '0' ) . "\n"; continue; }
		$added[] = array( 'post_id' => (int) $id, 'title' => $po['post_title'], 'local_id' => (int) $x['local_id'], 'location_id_created' => 0 ); $save();
		wp_set_object_terms( $id, $x['cat_ids'], 'gd_placecategory' );
		wp_set_object_terms( $id, (array) $x['tags'], 'gd_place_tags' );
		$row = array();
		foreach ( $x['detail'] as $k => $val ) { if ( in_array( $k, $cols, true ) ) { $row[ $k ] = $val; } }
		$row['post_id'] = (int) $id; $row['post_status'] = 'publish'; $row['post_title'] = $po['post_title'];
		$row['post_category'] = ',' . implode( ',', $x['cat_ids'] ) . ','; $row['default_category'] = (int) $x['cat_ids'][0];
		$wpdb->delete( $t, array( 'post_id' => (int) $id ) );
		$ins = $wpdb->insert( $t, $row );
		$lc = '';
		$L = $x['location'];
		if ( $L && ! $wpdb->get_var( $wpdb->prepare( "SELECT location_id FROM {$wpdb->prefix}geodir_post_locations WHERE country = %s AND region = %s AND city = %s", $L['country'], $L['region'], $L['city'] ) ) ) {
			$L['is_default'] = 0;
			if ( $wpdb->insert( $wpdb->prefix . 'geodir_post_locations', $L ) ) { $added[ count( $added ) - 1 ]['location_id_created'] = (int) $wpdb->insert_id; $save(); $lc = ' | + town row ' . $L['city']; }
		}
		$chk = $wpdb->get_row( $wpdb->prepare( "SELECT water_type, species_tags FROM `{$t}` WHERE post_id = %d", $id ) );
		$good = $ins && $chk && 'river' === $chk->water_type && has_term( (int) $x['cat_ids'][0], 'gd_placecategory', $id );
		$ok_n += $good ? 1 : 0;
		clean_post_cache( (int) $id );
		echo ( $good ? '  OK      ' : '  FAILED  ' ) . "post {$id} {$po['post_title']} | " . wp_make_link_relative( get_permalink( $id ) ) . ( $good ? '' : ' | ' . $wpdb->last_error ) . $lc . "\n";
	}
	ec_flush( array_map( function ( $a ) { return $a['post_id']; }, $added ) );
	echo "  inserted {$ok_n} of " . count( $todo ) . " river venues (new live post IDs in rivers-added-{$stamp}.json)\nNEXT: step=deploy\n"; exit;
}
