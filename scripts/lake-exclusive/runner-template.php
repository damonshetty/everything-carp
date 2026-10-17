<?php
/* Everything Carp: one-off Lake exclusive data fill (1.6.11). Token-protected; 404 without token.
   Steps: check (= dry run: shows exactly what apply would change, changes nothing) | backup | download | apply | verify | cleanup.
   Touches ONLY: the 3 GD fields lake_exclusive / lake_exclusive_notes / lake_exclusive_source (created if missing),
   the GD tag "Lake exclusive" (created if missing) and, for the listed post IDs only, those 3 columns plus the tag
   (added to the venue's existing tags; no other tag, field or post is changed). Idempotent: a second apply changes nothing. */
$EC_TOKEN = '__TOKEN__';
if ( ! isset( $_GET['t'] ) || ! hash_equals( $EC_TOKEN, (string) $_GET['t'] ) ) { http_response_code( 404 ); exit; }
@set_time_limit( 600 ); @ini_set( 'memory_limit', '512M' );
define( 'EC_PAYLOAD', '__PAYLOAD__' );
define( 'EC_PAYLOAD_SHA', '__PAYLOAD_SHA__' );
require __DIR__ . '/wp-load.php';
header( 'Content-Type: text/plain; charset=utf-8' ); header( 'X-Robots-Tag: noindex' ); nocache_headers();
global $wpdb;
if ( ! hash_equals( EC_PAYLOAD_SHA, hash( 'sha256', EC_PAYLOAD ) ) ) { exit( "ERR payload checksum mismatch, nothing changed\n" ); }
$P      = json_decode( base64_decode( EC_PAYLOAD ), true );
$detail = $wpdb->prefix . 'geodir_gd_place_detail';
$cf     = $wpdb->prefix . 'geodir_custom_fields';
$bdir   = dirname( rtrim( ABSPATH, '/' ) ) . '/ec-db-backups';
$step   = isset( $_GET['step'] ) ? (string) $_GET['step'] : 'check';
$KEYS   = array( 'lake_exclusive', 'lake_exclusive_notes', 'lake_exclusive_source' );
function ec_cols() { global $wpdb, $detail; $o = array(); foreach ( $wpdb->get_col( "SHOW COLUMNS FROM {$detail}" ) as $c ) { $o[ $c ] = 1; } return $o; }
function ec_latest_backup( $bdir ) { $f = glob( $bdir . '/live-*.sql.gz' ); if ( ! $f ) return ''; sort( $f ); return end( $f ); }
function ec_tags_list( $s ) { return array_values( array_filter( array_map( 'trim', explode( ',', (string) $s ) ), 'strlen' ) ); }
function ec_has_tag_col( $s, $name ) { foreach ( ec_tags_list( $s ) as $x ) { if ( 0 === strcasecmp( $x, $name ) ) return true; } return false; }
function ec_row_ok( $r ) { $p = get_post( $r['id'] ); return $p && 'gd_place' === $p->post_type && $p->post_name === $r['slug']; }
/* What apply would do for one venue: array( field changes, tag column change, term relationship change ). */
function ec_plan( $r, $cols, $term ) {
	global $wpdb, $detail, $KEYS, $P;
	$cur = $wpdb->get_row( $wpdb->prepare( "SELECT post_tags" . ( isset( $cols['lake_exclusive'] ) ? ', ' . implode( ', ', $KEYS ) : '' ) . " FROM {$detail} WHERE post_id=%d", $r['id'] ), ARRAY_A );
	$want = array( 'lake_exclusive' => $r['lake_exclusive'], 'lake_exclusive_notes' => $r['notes'], 'lake_exclusive_source' => $r['source'] );
	$ch = array();
	foreach ( $want as $k => $v ) { if ( ! $cur || ! array_key_exists( $k, $cur ) || (string) $cur[ $k ] !== (string) $v ) { $ch[ $k ] = array( $cur[ $k ] ?? null, $v ); } }
	$tagcol = $cur && ! ec_has_tag_col( $cur['post_tags'], $P['tag']['name'] );
	$rel    = ! $term || ! has_term( (int) $term->term_id, 'gd_place_tags', $r['id'] );
	return array( $ch, $tagcol, $rel, $cur );
}
function ec_state( $label ) {
	global $wpdb, $P, $detail, $cf, $KEYS;
	$cols = ec_cols();
	echo "== {$label} ==\nblog_public=" . get_option( 'blog_public' ) . ' theme=' . wp_get_theme()->get( 'Name' ) . ' ' . wp_get_theme()->get( 'Version' ) . "\n";
	foreach ( $KEYS as $k ) {
		$id = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$cf} WHERE post_type='gd_place' AND htmlvar_name=%s", $k ) );
		echo "field {$k}: " . ( $id ? "registered id {$id}" : 'not registered (apply creates it)' ) . ', column ' . ( isset( $cols[ $k ] ) ? 'present' : 'missing' ) . "\n";
	}
	$term = get_term_by( 'slug', $P['tag']['slug'], 'gd_place_tags' );
	echo 'tag ' . $P['tag']['slug'] . ': ' . ( $term ? "exists term_id {$term->term_id} name '{$term->name}' count {$term->count}" : 'missing (apply creates it)' ) . "\n";
	$n = array( 'ok' => 0, 'bad' => 0, 'fields' => 0, 'tag' => 0, 'same' => 0 );
	foreach ( $P['rows'] as $r ) {
		$p = get_post( $r['id'] );
		if ( ! ec_row_ok( $r ) ) { $n['bad']++; echo "MISMATCH {$r['id']} {$r['slug']} (live: " . ( $p ? $p->post_type . '/' . $p->post_name . '/' . $p->post_status : 'none' ) . ")\n"; continue; }
		$n['ok']++;
		list( $ch, $tagcol, $rel ) = ec_plan( $r, $cols, $term );
		if ( ! $ch && ! $tagcol && ! $rel ) { $n['same']++; echo "SAME {$r['id']} {$r['slug']}\n"; continue; }
		if ( $ch ) { $n['fields']++; }
		if ( $tagcol || $rel ) { $n['tag']++; }
		echo "PLAN {$r['id']} {$r['slug']} [{$p->post_status}]" . ( $ch ? ' set ' . implode( ',', array_keys( $ch ) ) : '' ) . ( $tagcol ? ' +post_tags' : '' ) . ( $rel ? ' +term' : '' ) . "\n    notes: {$r['notes']}\n    source: {$r['source']}\n";
		foreach ( $ch as $k => $x ) { if ( null !== $x[0] && '' !== (string) $x[0] ) { echo "    NOTE {$k} currently " . json_encode( $x[0] ) . " (would be replaced)\n"; } }
	}
	echo "venues: " . count( $P['rows'] ) . " ok={$n['ok']} mismatch={$n['bad']} to_set_fields={$n['fields']} to_tag={$n['tag']} already_done={$n['same']}\n";
	if ( isset( $cols['lake_exclusive'] ) ) {
		echo 'published lake_exclusive=yes: ' . $wpdb->get_var( "SELECT COUNT(*) FROM {$detail} d JOIN {$wpdb->posts} p ON p.ID=d.post_id WHERE p.post_type='gd_place' AND p.post_status='publish' AND LOWER(d.lake_exclusive)='yes'" ) . "\n";
	}
	echo 'published with tag in post_tags: ' . $wpdb->get_var( "SELECT COUNT(*) FROM {$detail} d JOIN {$wpdb->posts} p ON p.ID=d.post_id WHERE p.post_type='gd_place' AND p.post_status='publish' AND FIND_IN_SET('lakeexclusive', REPLACE(LOWER(IFNULL(d.post_tags,'')),' ',''))" ) . "\n";
	return $n;
}
if ( in_array( $step, array( 'check', 'dryrun', 'verify' ), true ) ) { ec_state( 'verify' === $step ? 'VERIFY' : 'DRY RUN (nothing changed)' ); echo 'latest backup: ' . ec_latest_backup( $bdir ) . "\n"; exit; }
if ( 'backup' === $step ) {
	if ( ! is_dir( $bdir ) && ! wp_mkdir_p( $bdir ) ) { echo "ERR cannot create {$bdir}\n"; exit; }
	@file_put_contents( $bdir . '/.htaccess', "Require all denied\nDeny from all\n" );
	$file = $bdir . '/live-' . gmdate( 'Ymd-His' ) . '.sql.gz';
	$gz = gzopen( $file, 'wb6' ); $m = $wpdb->dbh;
	gzwrite( $gz, "-- everythingcarp.co.uk live DB " . gmdate( 'c' ) . " (UTC)\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n" );
	$tables = $wpdb->get_col( 'SHOW TABLES' ); $rows = 0;
	foreach ( $tables as $t ) {
		$c = $wpdb->get_row( "SHOW CREATE TABLE `{$t}`", ARRAY_N );
		gzwrite( $gz, "\nDROP TABLE IF EXISTS `{$t}`;\n" . $c[1] . ";\n" );
		$res = mysqli_query( $m, "SELECT * FROM `{$t}`", MYSQLI_USE_RESULT );
		while ( $row = mysqli_fetch_row( $res ) ) {
			$v = array(); foreach ( $row as $x ) { $v[] = null === $x ? 'NULL' : "'" . mysqli_real_escape_string( $m, $x ) . "'"; }
			gzwrite( $gz, "INSERT INTO `{$t}` VALUES (" . implode( ',', $v ) . ");\n" ); $rows++;
		}
		mysqli_free_result( $res );
	}
	gzwrite( $gz, "SET FOREIGN_KEY_CHECKS=1;\n-- end\n" ); gzclose( $gz );
	echo "OK backup " . basename( $file ) . ' tables=' . count( $tables ) . " rows={$rows} bytes=" . filesize( $file ) . ' sha256=' . hash_file( 'sha256', $file ) . "\n"; exit;
}
if ( 'download' === $step ) {
	$f = ec_latest_backup( $bdir ); if ( ! $f ) { echo "ERR no backup\n"; exit; }
	header( 'Content-Type: application/gzip' ); header( 'Content-Disposition: attachment; filename="' . basename( $f ) . '"' ); header( 'Content-Length: ' . filesize( $f ) );
	readfile( $f ); exit;
}
if ( 'apply' === $step ) {
	$f = ec_latest_backup( $bdir );
	if ( ! $f || time() - filemtime( $f ) > 7200 ) { echo "ERR no backup in the last 2 hours: run step=backup first. Nothing changed.\n"; exit; }
	$bad = 0; foreach ( $P['rows'] as $r ) { if ( ! ec_row_ok( $r ) ) { $bad++; echo "MISMATCH {$r['id']} {$r['slug']}\n"; } }
	if ( $bad ) { echo "ERR aborted, nothing changed\n"; exit; }
	foreach ( $P['fields'] as $d ) {
		if ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$cf} WHERE post_type='gd_place' AND htmlvar_name=%s", $d['htmlvar_name'] ) ) ) { echo "SKIP field exists {$d['htmlvar_name']}\n"; continue; }
		$fd = array_merge( array( 'post_type' => 'gd_place', 'is_active' => 1, 'is_required' => 0, 'for_admin_use' => 0, 'show_in' => '', 'data_type' => 'VARCHAR', 'field_type_key' => $d['field_type'], 'admin_title' => $d['frontend_title'] ), $d );
		if ( isset( $fd['option_values'] ) && is_array( $fd['option_values'] ) ) { $fd['option_values'] = implode( "\n", $fd['option_values'] ); }
		$res = geodir_custom_field_save( $fd );
		echo is_wp_error( $res ) ? "ERR field {$d['htmlvar_name']}: " . $res->get_error_message() . "\n" : "OK field {$d['htmlvar_name']} (id {$res})\n";
	}
	$cols = ec_cols(); foreach ( $KEYS as $k ) { if ( ! isset( $cols[ $k ] ) ) { echo "ERR column {$k} missing, venues not updated\n"; exit; } }
	$term = get_term_by( 'slug', $P['tag']['slug'], 'gd_place_tags' );
	if ( ! $term ) {
		$ins = wp_insert_term( $P['tag']['name'], 'gd_place_tags', array( 'slug' => $P['tag']['slug'], 'description' => $P['tag']['description'] ) );
		if ( is_wp_error( $ins ) ) { echo 'ERR tag: ' . $ins->get_error_message() . " (fields set up, venues not updated)\n"; exit; }
		$term = get_term( (int) $ins['term_id'], 'gd_place_tags' );
		echo "OK tag created term_id {$term->term_id}\n";
	} else { echo "SKIP tag exists term_id {$term->term_id}\n"; }
	foreach ( $P['rows'] as $r ) {
		list( $ch, $tagcol, $rel, $cur ) = ec_plan( $r, $cols, $term );
		if ( ! $ch && ! $tagcol && ! $rel ) { echo "SAME {$r['id']} {$r['slug']}\n"; continue; }
		$upd = array(); foreach ( $ch as $k => $x ) { $upd[ $k ] = $x[1]; }
		if ( $tagcol ) { $tl = ec_tags_list( $cur['post_tags'] ); $tl[] = $P['tag']['name']; $upd['post_tags'] = implode( ',', $tl ); }
		$n = $upd ? $wpdb->update( $detail, $upd, array( 'post_id' => $r['id'] ), array_fill( 0, count( $upd ), '%s' ), array( '%d' ) ) : 0;
		$tr = $rel ? wp_set_object_terms( $r['id'], array( (int) $term->term_id ), 'gd_place_tags', true ) : true;
		echo ( false === $n || is_wp_error( $tr ) ? 'ERR ' : 'SET ' ) . "{$r['id']} {$r['slug']} rows={$n}" . ( $ch ? ' fields=' . implode( ',', array_keys( $ch ) ) : '' ) . ( $tagcol ? ' +post_tags' : '' ) . ( $rel ? ' +term' : '' ) . ' old=' . json_encode( array_intersect_key( (array) $cur, array_flip( array_merge( $KEYS, array( 'post_tags' ) ) ) ) ) . "\n";
		clean_post_cache( $r['id'] ); wp_cache_delete( 'gd_post_' . $r['id'], 'gd_post' );
	}
	wp_update_term_count_now( array( (int) $term->term_taxonomy_id ), 'gd_place_tags' );
	delete_transient( 'ukfd_lx_n_v1' );
	if ( function_exists( 'ukfd_flush_cache' ) ) { ukfd_flush_cache(); }
	wp_cache_flush();
	ec_state( 'AFTER APPLY' ); exit;
}
if ( 'cleanup' === $step ) { echo @unlink( __FILE__ ) ? "OK runner deleted (backups kept in {$bdir})\n" : "ERR could not delete runner\n"; exit; }
echo "unknown step\n";
