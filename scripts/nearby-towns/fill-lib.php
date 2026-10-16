<?php
/* 1.6.0 NEARBY-TOWNS fill (shared by scripts/nearby-towns/fill.php and the live runner's setup step).
   Creates the GeoDirectory field nearby_towns if it is missing, then writes nearby_towns ONLY where it is empty (NULL or
   blank), ONLY for the venue with the same slug AND post ID as the bundled JSON AND a map pin within 0.5 miles of the
   one the towns were worked out from. Nothing else in the row is written. $apply false = dry run (no writes at all). */
function ec_nt_fill( $json_file, $apply ) {
	global $wpdb;
	$out = array();
	$J = json_decode( (string) @file_get_contents( $json_file ), true );
	if ( ! $J || empty( $J['venues'] ) ) { return "ERROR: cannot read " . basename( $json_file ) . ". Nothing changed.\n"; }
	$T  = $wpdb->prefix . 'geodir_gd_place_detail';
	$CF = $wpdb->prefix . 'geodir_custom_fields';
	$has_col = (bool) $wpdb->get_var( "SHOW COLUMNS FROM $T LIKE 'nearby_towns'" );
	$has_cf  = (bool) $wpdb->get_var( "SELECT id FROM $CF WHERE post_type='gd_place' AND htmlvar_name='nearby_towns'" );
	$out[] = ( $apply ? 'APPLY' : 'DRY RUN (nothing written)' ) . ' | field row: ' . ( $has_cf ? 'exists' : 'missing' ) . ' | column: ' . ( $has_col ? 'exists' : 'missing' );
	if ( ! $has_cf ) {
		if ( $apply ) {
			if ( ! function_exists( 'geodir_custom_field_save' ) ) { return implode( "\n", $out ) . "\nERROR: GeoDirectory not loaded. Nothing changed.\n"; }
			$r = geodir_custom_field_save( array( 'post_type' => 'gd_place', 'is_active' => 1, 'is_required' => 0, 'for_admin_use' => 1, 'show_in' => '', 'data_type' => 'VARCHAR', 'field_type' => 'text', 'field_type_key' => 'text', 'htmlvar_name' => 'nearby_towns', 'admin_title' => 'Nearby towns', 'frontend_title' => 'Nearby towns', 'field_icon' => 'fas fa-map-signs', 'sort_order' => 219, 'frontend_desc' => "Towns anglers would say this venue is near, comma separated, nearest/best known first (e.g. Warrington, Lymm). Leave out the town already in the address. Searched by the site search and shown as 'Near:' under the address. Pre-filled from the map pin (GeoNames towns of 5,000+ people within 8 miles); correct it freely." ) );
			if ( is_wp_error( $r ) ) { return implode( "\n", $out ) . "\nERROR creating field: " . $r->get_error_message() . "\n"; }
			$has_col = (bool) $wpdb->get_var( "SHOW COLUMNS FROM $T LIKE 'nearby_towns'" );
			$out[] = 'created field nearby_towns (id ' . $r . '), column ' . ( $has_col ? 'added' : 'STILL MISSING' );
			if ( ! $has_col ) { return implode( "\n", $out ) . "\nERROR: no column. No venue written.\n"; }
		} else {
			$out[] = 'would create field nearby_towns (Text, admin-only, adds one empty VARCHAR column)';
		}
	}
	$rows = $wpdb->get_results( "SELECT p.ID, p.post_name, d.latitude, d.longitude" . ( $has_col ? ', d.nearby_towns' : ", NULL AS nearby_towns" ) . " FROM {$wpdb->posts} p JOIN $T d ON d.post_id = p.ID WHERE p.post_type = 'gd_place'", OBJECT_K );
	$by_slug = array();
	foreach ( $rows as $r ) { $by_slug[ $r->post_name ] = $r; }
	$n = array( 'write' => 0, 'kept' => 0, 'blank_in_json' => 0, 'not_found' => 0, 'id_differs' => 0, 'pin_moved' => 0, 'fail' => 0 );
	$sample = array(); $skips = array();
	foreach ( $J['venues'] as $slug => $v ) {
		$towns = trim( (string) $v['towns'] );
		if ( '' === $towns ) { ++$n['blank_in_json']; continue; }
		$r = $by_slug[ $slug ] ?? null;
		if ( ! $r ) { ++$n['not_found']; $skips[] = "not found: $slug"; continue; }
		if ( (int) $r->ID !== (int) $v['id'] ) { ++$n['id_differs']; $skips[] = "id differs: $slug (live {$r->ID}, json {$v['id']})"; continue; }
		$la = (float) $r->latitude; $lo = (float) $r->longitude;
		$dmi = 3958.8 * 2 * asin( sqrt( pow( sin( deg2rad( $la - $v['lat'] ) / 2 ), 2 ) + cos( deg2rad( $la ) ) * cos( deg2rad( $v['lat'] ) ) * pow( sin( deg2rad( $lo - $v['lon'] ) / 2 ), 2 ) ) );
		if ( ! $la || $dmi > 0.5 ) { ++$n['pin_moved']; $skips[] = "pin moved: $slug (" . round( $dmi, 2 ) . ' mi)'; continue; }
		if ( null !== $r->nearby_towns && '' !== trim( (string) $r->nearby_towns ) ) { ++$n['kept']; continue; }
		if ( $apply ) {
			$ok = $wpdb->query( $wpdb->prepare( "UPDATE $T SET nearby_towns = %s WHERE post_id = %d AND ( nearby_towns IS NULL OR nearby_towns = '' )", $towns, (int) $r->ID ) );
			if ( false === $ok ) { ++$n['fail']; continue; }
			clean_post_cache( (int) $r->ID );
		}
		++$n['write'];
		if ( count( $sample ) < 12 ) { $sample[] = "  $slug => $towns"; }
	}
	$out[] = ( $apply ? 'written' : 'would write' ) . ": {$n['write']} | already had a value (kept): {$n['kept']} | no town in range (left blank): {$n['blank_in_json']} | slug not found: {$n['not_found']} | id differs: {$n['id_differs']} | pin moved >0.5 mi: {$n['pin_moved']}" . ( $apply ? " | failed: {$n['fail']}" : '' );
	$out[] = 'sample:'; $out = array_merge( $out, $sample );
	if ( $skips ) { $out[] = 'skipped (first 40):'; $out = array_merge( $out, array_map( function ( $s ) { return '  ' . $s; }, array_slice( $skips, 0, 40 ) ) ); }
	$out[] = 'No other field, venue, page or option touched.';
	return implode( "\n", $out ) . "\n";
}
