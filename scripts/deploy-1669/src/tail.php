const EC_FIRST = array( 'slug' => 'first-carp-lake-under-10', 'title' => 'First Carp Lake Under £10: Cheap Day Tickets for Beginners', 'content' => '<!-- wp:shortcode -->[ukfd_first_lake]<!-- /wp:shortcode -->' );
const EC_SM_PATHS = array( '/places/', '/places/category/group-booking/', '/places/category/council-water/', '/places/category/canal-river-trust/', '/places/category/club-water/', '/places/category/day-ticket-carp/', '/places/category/coarse-fishery/' ); // 7 noindex URLs (reviewer-verified trim, approved by Damon 3 Nov)
const EC_THIN_IDS = array( 1384, 1359, 1390, 1573, 986, 676, 1385, 1374, 1123, 1133, 1376, 1387, 1146, 755, 1338, 1346, 1347, 1348, 1349, 1380, 1358, 1361, 1364, 1132 ); // 24 venues with 0-1 of 11 facts; Damon 5 Nov hide from Google (still published)
const EC_ORCHID = array( 'slug' => 'orchid-lakes', 'id' => 49, 'field' => 'price_notes', 'old' => "Orchid Lake 40 per night; Old Nursery price stated as 'From TBC per day'", 'new' => 'Orchid Lake 40 per night; Old Nursery: price not published yet.' );
function ec_first_page() { $p = get_page_by_path( EC_FIRST['slug'], OBJECT, 'page' ); return $p ? $p : null; }
function ec_flags() { return 'ukfd_for_venues_live=' . var_export( get_option( 'ukfd_for_venues_live', 'unset' ), true ) . ' ukfd_claims_enabled=' . var_export( get_option( 'ukfd_claims_enabled', 'unset' ), true ) . ' ukfd_claim_tick_on=' . var_export( get_option( 'ukfd_claim_tick_on', 'unset' ), true ); }
function ec_flags_off() { foreach ( array( 'ukfd_for_venues_live', 'ukfd_claims_enabled', 'ukfd_claim_tick_on' ) as $o ) { $v = get_option( $o, false ); if ( $v && '0' !== (string) $v ) { return false; } } return true; }
function ec_sm_urls() { return array_map( function ( $p ) { return home_url( $p ); }, EC_SM_PATHS ); }
function ec_orchid_row() { global $wpdb; $pid = (int) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'gd_place' AND post_status = 'publish' AND post_name = %s", EC_ORCHID['slug'] ) ); return array( $pid, $pid ? (string) $wpdb->get_var( $wpdb->prepare( 'SELECT `' . EC_ORCHID['field'] . '` FROM ' . $wpdb->prefix . 'geodir_gd_place_detail WHERE post_id = %d', $pid ) ) : '' ); }
$EC_742 = json_decode( <<<'EC742JSON'
{"id": 742, "slug": "", "title": "Spring Heath Log Cabins & Fishery", "old": {"booking_type": "walk_up", "dogs": "no", "post_tags": "Walk-up", "price_notes": "Eccleston Pool: day ticket £10 (when day tickets are allowed), OAPs and under-16s £8, evening (5pm to dusk) £8, parent and child (two rods) £12; cabin residents free. Blurton Pool: day ticket £15 for up to two rods per adult (subject to availability); cabin residents £10; no under-16s.", "dogs_notes": "", "last_checked": "2026-09-30", "source_urls": "https://springheath.co.uk/eccleston-pool ; https://springheath.co.uk/blurton-pool ; https://springheath.co.uk/about-us/ ; https://springheath.co.uk/contact/"}, "new": {"booking_type": "prebook", "dogs": "conditional", "post_tags": "Pre-book", "price_notes": "Mainly a residential fishery for cabin and caravan guests. Day tickets by prior arrangement only, when the fishery is not busy; no walk-ups. Eccleston Pool: day ticket £10, OAPs and under-16s £8, evening (5pm to dusk) £8, parent and child (two rods) £12; cabin residents free. Blurton Pool: day ticket £15 for up to two rods per adult (subject to availability); cabin residents £10; no under-16s.", "dogs_notes": "Up to two dogs per cabin for cabin guests (small extra charge); no dogs for day ticket anglers.", "last_checked": "2026-11-04", "source_urls": "https://springheath.co.uk/eccleston-pool ; https://springheath.co.uk/blurton-pool ; https://springheath.co.uk/fishing-terms-conditions/ ; https://springheath.co.uk/dog-friendly/ ; https://springheath.co.uk/cabin-terms-conditions/ ; https://springheath.co.uk/about-us/ ; https://springheath.co.uk/contact/"}, "tag_old": "Walk-up", "tag_new": "Pre-book"}
EC742JSON
, true );

function ec_742_row() { global $wpdb, $EC_742; $pid = (int) $EC_742['id']; $ok = (int) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE ID = %d AND post_type = 'gd_place' AND post_status = 'publish' AND post_title = %s", $pid, $EC_742['title'] ) ); if ( ! $ok ) { return null; } $cols = '`' . implode( '`,`', array_keys( $EC_742['new'] ) ) . '`'; return (array) $wpdb->get_row( $wpdb->prepare( "SELECT {$cols} FROM {$wpdb->prefix}geodir_gd_place_detail WHERE post_id = %d", $pid ), ARRAY_A ); }
function ec_742_tags( $pid ) { $t = wp_get_object_terms( $pid, 'gd_place_tags', array( 'fields' => 'names' ) ); return is_wp_error( $t ) ? array( 'ERR' ) : array_values( (array) $t ); }
function ec_742_plan() { global $EC_742; $r = ec_742_row(); $pid = (int) $EC_742['id'];
	if ( null === $r || ! $r ) { return array( 'skip', "Spring Heath (#{$pid}): venue NOT FOUND (id/title mismatch), skipped", array() ); }
	$tags = ec_742_tags( $pid ); $lines = array(); $same_new = true; $same_old = true;
	foreach ( $EC_742['new'] as $k => $nv ) { $lv = (string) $r[ $k ]; if ( $lv !== (string) $nv ) { $same_new = false; } if ( $lv !== (string) $EC_742['old'][ $k ] ) { $same_old = false; $lines[] = "   {$k}: LIVE DIFFERS from 4 Nov before-state: '" . $lv . "'"; } else { $lines[] = "   {$k}: '" . $EC_742['old'][ $k ] . "' -> '" . $nv . "'"; } }
	$tags_old = array( $EC_742['tag_old'] ) === $tags; $tags_new = array( $EC_742['tag_new'] ) === $tags;
	$lines[] = '   tag gd_place_tags: [' . implode( ', ', $tags ) . '] -> [' . $EC_742['tag_new'] . ']' . ( $tags_old || $tags_new ? '' : ' (LIVE DIFFERS)' );
	if ( $same_new && $tags_new ) { return array( 'done', "Spring Heath (#{$pid}): already updated", array() ); }
	if ( ! $same_old || ! $tags_old ) { return array( 'skip', "Spring Heath (#{$pid}): live values changed since 4 Nov before-state - SKIPPED, nothing written (report):", $lines ); }
	if ( ! term_exists( $EC_742['tag_new'], 'gd_place_tags' ) ) { return array( 'skip', "Spring Heath (#{$pid}): tag '" . $EC_742['tag_new'] . "' missing on live - SKIPPED", $lines ); }
	return array( 'go', "Spring Heath (#{$pid}): would update 7 fields + tag (concessions NOT changed):", $lines );
}
function ec_thin_rows() {
	global $wpdb; $o = array();
	foreach ( EC_THIN_IDS as $id ) {
		$id = (int) $id;
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT ID, post_name, post_status, post_title FROM {$wpdb->posts} WHERE ID = %d AND post_type = 'gd_place'", $id ), ARRAY_A );
		if ( ! $row ) { $o[] = array( 'id' => $id, 'ok' => false, 'why' => 'missing' ); continue; }
		if ( 'publish' !== $row['post_status'] ) { $o[] = array( 'id' => $id, 'ok' => false, 'why' => 'status ' . $row['post_status'], 'slug' => $row['post_name'] ); continue; }
		$u = get_permalink( $id );
		$ni = (string) get_post_meta( $id, '_yoast_wpseo_meta-robots-noindex', true );
		$o[] = array( 'id' => $id, 'ok' => true, 'slug' => $row['post_name'], 'title' => $row['post_title'], 'url' => $u, 'noindex' => ( '1' === $ni ), 'rel' => wp_make_link_relative( $u ) );
	}
	return $o;
}
function ec_thin_plan() {
	$rows = ec_thin_rows(); $ok = 0; $done = 0; $bad = array();
	foreach ( $rows as $r ) {
		if ( empty( $r['ok'] ) ) { $bad[] = '#' . $r['id'] . ' ' . $r['why']; continue; }
		$ok++;
		if ( ! empty( $r['noindex'] ) ) { $done++; }
	}
	$saved = (array) get_option( 'ukfd_thin_noindex_ids', array() );
	$msg = "thin venues: {$ok}/" . count( EC_THIN_IDS ) . " published on live";
	if ( $bad ) { $msg .= '; SKIP ' . implode( ', ', $bad ); }
	if ( $ok && $done === $ok && ! array_diff( array_map( 'intval', EC_THIN_IDS ), array_map( 'intval', $saved ) ) ) {
		$msg .= '; already noindexed + ukfd_thin_noindex_ids saved';
	} else {
		$msg .= '; would Yoast-noindex + add live permalinks to ukfd_sm_exclude + save ukfd_thin_noindex_ids (venues stay published)';
	}
	return array( $msg, $rows );
}
function ec_data_plan() {
	$o = array(); $p = ec_first_page();
	$o['A'] = $p ? "page /" . EC_FIRST['slug'] . "/ exists (#{$p->ID}, {$p->post_status}): left as is" : 'page /' . EC_FIRST['slug'] . "/: would create (published, title '" . EC_FIRST['title'] . "', default template, shortcode only, no Yoast fields set)";
	$cur = array_map( 'untrailingslashit', (array) get_option( 'ukfd_sm_exclude', array() ) ); $want = array_map( 'untrailingslashit', ec_sm_urls() );
	$o['B'] = ! array_diff( $want, $cur ) ? 'sitemap trim: all 7 already in ukfd_sm_exclude (live home_url)' : 'sitemap trim: would add ' . count( array_diff( $want, $cur ) ) . ' of 7 live URLs to ukfd_sm_exclude (Damon 3 Nov / 5 Nov; host from home_url, not a local URL)';
	list( $pid, $v ) = ec_orchid_row();
	$o['C'] = ! $pid ? 'Orchid Lakes: venue NOT FOUND, skipped' : ( EC_ORCHID['new'] === $v ? "Orchid Lakes (#{$pid}): already fixed" : ( EC_ORCHID['old'] === $v ? "Orchid Lakes (#{$pid}): TBC note present, would set to '" . EC_ORCHID['new'] . "'" : ( preg_match( '/\bTBC\b/', $v ) ? "Orchid Lakes (#{$pid}): text differs from expected but has TBC - SKIPPED, fix by hand: " . $v : "Orchid Lakes (#{$pid}): no TBC, left as is" ) ) );
	list( , $m ) = ec_742_plan(); $o['E'] = $m;
	list( $fm ) = ec_thin_plan(); $o['F'] = $fm;
	return $o;
}
if ( 'check' === $step ) {
	echo "== CHECK (nothing changed) ==\n"; $tv = ec_ver( $cur );
	echo "1. THEME live {$tv} | expected " . EC_THEME . ': ' . ( EC_THEME === $tv ? 'OK' : 'NO' ) . ( EC_VER === $tv ? ' (already ' . EC_VER . ')' : '' ) . "\n   " . EC_TZIP . ': ' . ec_zipok( $tzip, EC_TSHA ) . ' | ZipArchive ' . ( class_exists( 'ZipArchive' ) ? 'yes' : 'NO' ) . ' | themes writable: ' . ( is_writable( $ec_themes ) ? 'yes' : 'NO' ) . ' | mu-plugin ' . ( EC_MUOLD === ec_mush() ? '1.5.0 unchanged (expected)' : ( EC_MUSHA === ec_mush() ? 'already new' : 'UNEXPECTED ' . substr( ec_mush(), 0, 12 ) ) ) . "\n";
	$b = ec_latest_backup(); echo '2. latest backup: ' . ( $b ? basename( $b ) . ' (' . round( ( time() - filemtime( $b ) ) / 60 ) . ' min old)' : 'none' ) . "\n";
	list( $c, $h ) = ec_get( '/' ); echo "3. HOMEPAGE HTTP {$c} | GBP 0 " . ec_gbp0( $h ) . ' | PHP errors ' . ec_phperr( $h ) . ' | stay counts: ' . ec_cstr( ec_home_counts( $h ) ) . "\n";
	echo '4. flags (must stay off): ' . ec_flags() . ( ec_flags_off() ? ' OK' : ' NOT OFF: stop and report' ) . "\n";
	$fv = get_page_by_path( 'for-venues', OBJECT, 'page' ); echo '5. /for-venues/ page on live: ' . ( $fv ? "#{$fv->ID} {$fv->post_status} (left as is)" : 'none' ) . "\n";
	echo "6. data (dry):\n   " . implode( "\n   ", ec_data_plan() ) . "\n";
	echo "\nOrder: backup -> download (clean .sql.gz, check sha256) -> deploy -> data (dry, then &apply=1) -> verify&part=1..4 -> cleanup (rollback if verify fails)\n"; exit;
}
