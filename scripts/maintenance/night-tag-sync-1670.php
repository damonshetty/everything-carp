<?php
/**
 * NIGHT-PARITY data helper (1.6.70). OPTIONAL. The theme fix (inc/night-parity-1670.php) already makes the night-fishing tag page
 * show the same venues as ?night=yes, so nothing here has to run for the site to be right. This re-syncs the GeoDirectory
 * "Night fishing" TAG with the field night_fishing_filter, so tag chips on cards and tag counts agree too.
 *
 *   DRY RUN (default, read-only):  wp eval-file night-tag-sync-1670.php
 *   APPLY (never run without Damon's own OK and a fresh verified backup):
 *       wp eval-file night-tag-sync-1670.php apply backup=/path/to/backup.sql.gz sha=<sha256 of that file>
 *
 * Rules: published gd_place venues only; add the tag where the field is Yes; remove it where the field is not Yes. Protected IDs
 * (742, 342, 1360, 1375, 1395, 1721, 591) and 798 are never touched. Direct SQL only (term_relationships, term_taxonomy.count and the
 * detail table's post_tags text); no native GeoDirectory save, so no Yoast or GD hooks fire. The apply run refuses unless the
 * backup file exists, is under 2 hours old and matches the sha, takes a lock and writes a JSON journal under wp-content/uploads/ukfd-private-journal/
 * (not web-served by the .htaccess deny it writes).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit( "Run with wp eval-file\n" );
}
global $wpdb;
$args  = $args ?? array(); // wp eval-file passes extra words as $args
$apply = in_array( 'apply', $args, true );
$kv    = array();
foreach ( $args as $a ) {
	if ( false !== strpos( $a, '=' ) ) {
		list( $k, $v ) = explode( '=', $a, 2 );
		$kv[ $k ]      = $v;
	}
}
$protected = array( 742, 342, 1360, 1375, 1395, 1721, 591, 798 );
$t         = $wpdb->prefix . 'geodir_gd_place_detail';
$tt        = (int) $wpdb->get_var( "SELECT tt.term_taxonomy_id FROM {$wpdb->term_taxonomy} tt JOIN {$wpdb->terms} t ON t.term_id = tt.term_id WHERE tt.taxonomy = 'gd_place_tags' AND t.slug = 'night-fishing'" );
if ( ! $tt ) {
	exit( "Tag night-fishing not found.\n" );
}
$rows = $wpdb->get_results(
	"SELECT d.post_id, d.post_title, d.country, d.night_fishing_filter nf, d.post_tags,
	        (SELECT COUNT(*) FROM {$wpdb->term_relationships} r WHERE r.object_id = d.post_id AND r.term_taxonomy_id = {$tt}) rel
	 FROM {$t} d JOIN {$wpdb->posts} p ON p.ID = d.post_id WHERE p.post_type = 'gd_place' AND p.post_status = 'publish'",
	ARRAY_A
);
$add = array();
$rem = array();
foreach ( $rows as $r ) {
	$id     = (int) $r['post_id'];
	$has    = (int) $r['rel'] > 0;
	$in_col = in_array( 'Night fishing', array_map( 'trim', explode( ',', (string) $r['post_tags'] ) ), true );
	$yes    = 'Yes' === $r['nf'];
	if ( in_array( $id, $protected, true ) ) {
		continue;
	}
	if ( $yes && ( ! $has || ! $in_col ) ) {
		$add[] = $r;
	} elseif ( ! $yes && ( $has || $in_col ) ) {
		$rem[] = $r;
	}
}
$by = function ( $list ) {
	$o = array();
	foreach ( $list as $r ) {
		$o[ $r['country'] ] = ( $o[ $r['country'] ] ?? 0 ) + 1;
	}
	return json_encode( $o );
};
printf( "Tag term_taxonomy_id %d. To ADD the tag: %d venues %s. To REMOVE the tag: %d venues %s.\n", $tt, count( $add ), $by( $add ), count( $rem ), $by( $rem ) );
foreach ( array( 'ADD' => $add, 'REMOVE' => $rem ) as $lab => $list ) {
	foreach ( $list as $r ) {
		printf( "%s\t%d\t%s\t%s\tfield=%s\n", $lab, $r['post_id'], $r['country'], $r['post_title'], $r['nf'] );
	}
}
if ( ! $apply ) {
	exit( "Dry run only. Nothing changed.\n" );
}
// ---- apply gates ----
$bf = $kv['backup'] ?? '';
if ( '' === $bf || ! is_file( $bf ) || ( time() - filemtime( $bf ) ) > 7200 || ( $kv['sha'] ?? '' ) !== hash_file( 'sha256', $bf ) ) {
	exit( "REFUSED: backup= must be an existing file under 2 hours old and sha= must be its SHA-256.\n" );
}
if ( get_transient( 'ukfd_night_tag_sync_lock' ) ) {
	exit( "REFUSED: another run holds the lock.\n" );
}
set_transient( 'ukfd_night_tag_sync_lock', 1, 600 );
$journal = array( 'at' => gmdate( 'c' ), 'backup' => basename( $bf ), 'sha' => $kv['sha'], 'add' => wp_list_pluck( $add, 'post_id' ), 'remove' => wp_list_pluck( $rem, 'post_id' ), 'before' => array() );
$wpdb->query( 'START TRANSACTION' );
foreach ( $add as $r ) {
	$id                         = (int) $r['post_id'];
	$journal['before'][ $id ] = $r['post_tags'];
	$wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->term_relationships} (object_id, term_taxonomy_id, term_order) VALUES (%d, %d, 0)", $id, $tt ) );
	$tags = array_values( array_filter( array_map( 'trim', explode( ',', (string) $r['post_tags'] ) ) ) );
	if ( ! in_array( 'Night fishing', $tags, true ) ) {
		$tags[] = 'Night fishing';
		$wpdb->update( $t, array( 'post_tags' => implode( ',', $tags ) ), array( 'post_id' => $id ) );
	}
}
foreach ( $rem as $r ) {
	$id                         = (int) $r['post_id'];
	$journal['before'][ $id ] = $r['post_tags'];
	$wpdb->delete( $wpdb->term_relationships, array( 'object_id' => $id, 'term_taxonomy_id' => $tt ) );
	$tags = array_values( array_diff( array_map( 'trim', explode( ',', (string) $r['post_tags'] ) ), array( 'Night fishing', '' ) ) );
	$wpdb->update( $t, array( 'post_tags' => implode( ',', $tags ) ), array( 'post_id' => $id ) );
}
$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->term_taxonomy} SET count = (SELECT COUNT(*) FROM {$wpdb->term_relationships} WHERE term_taxonomy_id = %d) WHERE term_taxonomy_id = %d", $tt, $tt ) );
$wpdb->query( 'COMMIT' );
// typed verify
$left = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t} d JOIN {$wpdb->posts} p ON p.ID = d.post_id WHERE p.post_status = 'publish' AND d.post_id NOT IN (" . implode( ',', $protected ) . ") AND ( (d.night_fishing_filter = 'Yes') <> EXISTS (SELECT 1 FROM {$wpdb->term_relationships} r WHERE r.object_id = d.post_id AND r.term_taxonomy_id = {$tt}) )" );
$dir  = WP_CONTENT_DIR . '/uploads/ukfd-private-journal';
wp_mkdir_p( $dir );
file_put_contents( $dir . '/.htaccess', "Require all denied\n" );
file_put_contents( $dir . '/night-tag-sync-' . gmdate( 'Ymd-His' ) . '.json', wp_json_encode( $journal ) );
delete_transient( 'ukfd_night_tag_sync_lock' );
wp_cache_flush();
printf( "APPLIED. Mismatches left (should be 0): %d\n", $left );
exit( $left ? 1 : 0 );
