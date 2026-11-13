<?php
/**
 * 1.6.69.9 LOC-SAFE test. Test copy only: wp eval-file tools/test-location-prune.php <scratch_db>
 * Points $wpdb at a scratch copy of a live backup (e.g. the 13 Nov 12:14 export) and checks that towns
 * 3472, 3517, 3518 and 3519 are never prune candidates while their venues are published, that automatic calls never
 * delete, and that an explicit run deletes at most one town. Never run against the live database.
 */
if ( ! defined( 'WP_CLI' ) ) { exit( 1 ); }
$db = $args[0] ?? '';
if ( '' === $db || DB_NAME === $db ) { WP_CLI::error( 'Pass a scratch database name (not the site DB).' ); }
global $wpdb;
$real = $wpdb;
$wpdb = new wpdb( DB_USER, DB_PASSWORD, $db, DB_HOST );
$wpdb->set_prefix( 'wp_' );
$fail = 0;
$ok   = function ( $c, $m ) use ( &$fail ) { WP_CLI::log( ( $c ? 'PASS ' : 'FAIL ' ) . $m ); if ( ! $c ) { $fail++; } };
$four = array( 3472, 3517, 3518, 3519 );
$ids  = function () { return array_map( function ( $l ) { return (int) $l->location_id; }, ukfd_location_prune_candidates() ); };
$wpdb->query( 'START TRANSACTION' );
$n0 = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM wp_geodir_post_locations' );
$ok( 4 === (int) $wpdb->get_var( 'SELECT COUNT(*) FROM wp_geodir_post_locations WHERE location_id IN (3472,3517,3518,3519)' ), 'the four towns are present' );
$ok( ! array_intersect( $four, $ids() ), 'none of the four are candidates while venues 1232/1333/1353/1359/1370 are published' );
$ok( 0 === ukfd_prune_empty_locations(), 'automatic call deletes nothing' );
$ok( $n0 === (int) $wpdb->get_var( 'SELECT COUNT(*) FROM wp_geodir_post_locations' ), 'row count unchanged after automatic call' );
// Name variants still protect a town: venue city in different case / spacing.
$wpdb->query( "UPDATE wp_geodir_gd_place_detail SET city = ' merthyr  TYDFIL ' WHERE post_id = 1232" );
$ok( ! in_array( 3517, $ids(), true ), 'case/space variant of the city name still protects 3517' );
// Slug reference: city spelled differently but same slug base (newport-2 -> newport).
$wpdb->query( "UPDATE wp_geodir_gd_place_detail SET city = 'Newport.' WHERE post_id = 1353" );
$ok( ! in_array( 3519, $ids(), true ), 'slug reference (newport-2 vs venue city Newport.) still protects 3519' );
// Unpublish both Denbigh venues: 3472 becomes a candidate, automatic call still deletes nothing, explicit run deletes max 1.
$wpdb->query( "UPDATE wp_posts SET post_status = 'draft' WHERE ID IN (1359, 1370)" );
$ok( in_array( 3472, $ids(), true ), '3472 is a candidate once its venues are unpublished' );
$ok( 0 === ukfd_prune_empty_locations(), 'automatic call still deletes nothing' );
$before = count( $ids() );
$del    = ukfd_prune_empty_locations( true );
$ok( $del <= 1 && $before - count( $ids() ) === $del, 'explicit run deletes at most one (' . $del . ' of ' . $before . ' candidates)' );
$wpdb->query( 'ROLLBACK' );
$ok( $n0 === (int) $wpdb->get_var( 'SELECT COUNT(*) FROM wp_geodir_post_locations' ), 'scratch DB rolled back' );
$wpdb = $real;
$fail ? WP_CLI::error( $fail . ' failed' ) : WP_CLI::success( 'all passed' );
