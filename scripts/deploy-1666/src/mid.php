if ( 'backup' === $step ) {
	global $wpdb;
	if ( ! is_dir( $bdir ) && ! wp_mkdir_p( $bdir ) ) { echo "ERR cannot create {$bdir}\n"; exit; }
	@file_put_contents( $bdir . '/.htaccess', "Require all denied\nDeny from all\n" );
	$st = gmdate( 'Ymd-His' ); $file = $bdir . '/live-' . $st . '.sql.gz';
	$gz = gzopen( $file, 'wb6' ); $m = $wpdb->dbh;
	gzwrite( $gz, '-- everythingcarp.co.uk live DB ' . gmdate( 'c' ) . " (UTC), before theme 1.6.66\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n" );
	$tables = $wpdb->get_col( 'SHOW TABLES' ); $rows = 0;
	foreach ( $tables as $t ) {
		$c = $wpdb->get_row( "SHOW CREATE TABLE `{$t}`", ARRAY_N );
		gzwrite( $gz, "\nDROP TABLE IF EXISTS `{$t}`;\n" . $c[1] . ";\n" );
		$res = mysqli_query( $m, "SELECT * FROM `{$t}`", MYSQLI_USE_RESULT );
		while ( $row = mysqli_fetch_row( $res ) ) { $vals = array(); foreach ( $row as $x ) { $vals[] = null === $x ? 'NULL' : "'" . mysqli_real_escape_string( $m, $x ) . "'"; } gzwrite( $gz, "INSERT INTO `{$t}` VALUES (" . implode( ',', $vals ) . ");\n" ); $rows++; }
		mysqli_free_result( $res );
	}
	gzwrite( $gz, "SET FOREIGN_KEY_CHECKS=1;\n-- end\n" ); gzclose( $gz );
	echo 'OK backup ' . basename( $file ) . ' tables=' . count( $tables ) . " rows={$rows} bytes=" . filesize( $file ) . ' sha256=' . hash_file( 'sha256', $file ) . "\n"; exit;
}
if ( 'download' === $step ) {
	$f = ec_latest_backup(); if ( ! $f ) { header( 'Content-Type: text/plain; charset=utf-8' ); echo "ERR no backup\n"; exit; }
	header( 'Content-Type: application/gzip' ); header( 'Content-Disposition: attachment; filename="' . basename( $f ) . '"' ); header( 'Content-Length: ' . filesize( $f ) ); readfile( $f ); exit;
}
if ( 'deploy' === $step ) {
	if ( ! ec_backup_fresh() ) { exit( "ERR no backup in the last 2 hours: run step=backup first. Nothing changed.\n" ); }
	if ( EC_THEME !== ec_ver( $cur ) ) { exit( 'ERROR: live theme is ' . ec_ver( $cur ) . ', expected ' . EC_THEME . ". Nothing changed.\n" ); }
	if ( 'sha256 OK' !== ec_zipok( $tzip, EC_TSHA ) ) { exit( "ERROR: zip missing or sha256 mismatch. Nothing changed.\n" ); }
	$mo = ec_mush(); if ( EC_MUOLD !== $mo && EC_MUSHA !== $mo ) { exit( 'ERROR: live mu-plugins/ukfd-stats.php is not the expected version (' . ( $mo ? substr( $mo, 0, 12 ) : 'missing' ) . "). Nothing changed.\n" ); }
	if ( ! is_writable( dirname( $muf ) ) ) { exit( "ERROR: mu-plugins folder not writable. Nothing changed.\n" ); }
	if ( ! is_writable( $ec_themes ) ) { exit( "ERROR: themes folder not writable. Nothing changed.\n" ); }
	$z = new ZipArchive(); if ( true !== $z->open( $tzip ) ) { exit( "ERROR: cannot open zip. Nothing changed.\n" ); }
	for ( $i = 0; $i < $z->numFiles; $i++ ) { $n = $z->getNameIndex( $i ); if ( ( 0 !== strpos( $n, 'ukfd-child/' ) && 'mu-plugins/ukfd-stats.php' !== $n && 'mu-plugins/' !== $n ) || false !== strpos( $n, '..' ) ) { exit( "ERROR: unexpected entry $n. Nothing changed.\n" ); } }
	$stamp = gmdate( 'Ymd-His' ); $tmp = $ec_themes . '/ec-new-' . $stamp;
	if ( ! @mkdir( $tmp, 0755 ) || ! $z->extractTo( $tmp ) ) { exit( "ERROR: extract failed. Live theme unchanged.\n" ); }
	$z->close();
	if ( EC_MUSHA !== hash_file( 'sha256', $tmp . '/mu-plugins/ukfd-stats.php' ) ) { ec_rmtree( $tmp ); @rmdir( $tmp ); exit( "ERROR: mu-plugin in zip has the wrong sha256. Nothing changed.\n" ); }
	if ( EC_VER !== ec_ver( $tmp . '/ukfd-child' ) ) { ec_rmtree( $tmp ); @rmdir( $tmp ); exit( 'ERROR: extracted version is not ' . EC_VER . ". Live theme unchanged.\n" ); }
	$tt = time(); foreach ( array_merge( (array) glob( $tmp . '/ukfd-child/assets/css/*.min.css' ), (array) glob( $tmp . '/ukfd-child/assets/js/*.min.js' ) ) as $f ) { @touch( $f, $tt + 1 ); } @touch( $tmp . '/ukfd-child/assets/css/crit-text.css', $tt + 2 ); // .min files and the inlined CSS subset stay newer than their sources (extractTo sets the current time)
	ec_pagecache_flush(); // 1.6.47: page HTML before the swap (IA payload stripped)
	$bak = $ec_themes . '/ukfd-child-bak-' . $stamp;
	if ( ! @rename( $cur, $bak ) ) { exit( "ERROR: could not move the old theme aside. Nothing changed.\n" ); }
	if ( ! @rename( $tmp . '/ukfd-child', $cur ) ) { @rename( $bak, $cur ); exit( "ERROR: swap failed; old theme restored. Nothing changed.\n" ); }
	ec_state( 'theme_bak', basename( $bak ) ); $mub = $bdir . '/ukfd-stats.php.bak-' . $stamp; $mu = 'mu-plugin already the 1.5.0 version';
	if ( EC_MUSHA !== ec_mush() ) { if ( ! @copy( $muf, $mub ) || hash_file( 'sha256', $mub ) !== ec_mush() ) { @rename( $cur, $tmp . '/ukfd-child-new' ); @rename( $bak, $cur ); ec_state( 'theme_bak', '' ); exit( "ERROR: could not back up the mu-plugin; theme put back. Nothing changed.\n" ); }
		ec_state( 'mu_bak', $mub ); $mt = $muf . '.new-' . $stamp; if ( @copy( $tmp . '/mu-plugins/ukfd-stats.php', $mt ) && @rename( $mt, $muf ) && EC_MUSHA === ec_mush() ) { $mu = 'mu-plugin ukfd-stats.php (1.5.0) installed (old kept as ' . basename( $mub ) . ' in ec-db-backups)'; } else { @unlink( $mt ); $mu = 'mu-plugin install FAILED (old file still in place): run step=rollback'; } }
	ec_rmtree( $tmp ); @rmdir( $tmp );
	update_option( 'ukfd_stats_skip_ips', EC_SKIPIPS, false ); $mu .= ' | own-check IP skip list set (' . count( EC_SKIPIPS ) . ' addresses)';
	@unlink( $tzip ); $fl = ec_flush_all(); list( $c, $h ) = ec_get( '/' ); $hp = strpos( $h, '</head>' ); $hb = false === $hp ? -1 : $hp; echo '1.6.66 head check: homepage head ' . $hb . ' bytes, inline <style> blocks ' . preg_match_all( '#<style#', false === $hp ? '' : substr( $h, 0, $hp ) ) . ', ukfd-head links ' . substr_count( (string) $h, "id='ukfd-head-" ) . ' (expect head under 15000 and links 2-3; uploads/ukfd-head ' . ( is_dir( wp_upload_dir( null, false )['basedir'] . '/ukfd-head' ) ? 'exists' : 'MISSING - check uploads writable' ) . ")\n";
	echo 'OK live theme now ' . ec_ver( $cur ) . "\nold theme kept as wp-content/themes/" . basename( $bak ) . "\n{$mu}\nzip deleted | {$fl}\nhomepage HTTP {$c}, GBP 0: " . ec_gbp0( $h ) . ', PHP errors: ' . ec_phperr( $h ) . "\nNEXT: step=data (dry run), then step=data&apply=1\n"; exit;
}
if ( 'rollback' === $step ) {
	$bak = ec_state( 'theme_bak' );
	echo ( $apply ? "== ROLLBACK ==\n" : "== ROLLBACK DRY RUN (nothing changed) ==\n" ) . '  theme ' . ec_ver( $cur ) . ' | mu-plugin backup: ' . ( ec_state( 'mu_bak' ) ? basename( ec_state( 'mu_bak' ) ) : 'none' ) . ' | old theme folder: ' . ( $bak && is_dir( $ec_themes . '/' . $bak ) ? $bak . ' (v' . ec_ver( $ec_themes . '/' . $bak ) . ')' : 'none recorded' ) . "\n";
	if ( ! $apply ) { echo "To apply: &step=rollback&apply=1\n"; exit; }
	if ( $bak && is_dir( $ec_themes . '/' . $bak ) ) { $gone = $ec_themes . '/ukfd-child-1666-rolledback-' . gmdate( 'Ymd-His' );
		if ( @rename( $cur, $gone ) && @rename( $ec_themes . '/' . $bak, $cur ) ) { ec_state( 'theme_bak', '' ); echo '  theme: back to ' . ec_ver( $cur ) . ' (1.6.66 kept as ' . basename( $gone ) . ")\n"; } else { echo "  theme: swap FAILED, check wp-content/themes by hand\n"; }
	} else { echo "  no recorded bak folder: theme unchanged\n"; }
	$mub = ec_state( 'mu_bak' ); if ( $mub && is_file( $mub ) ) { $mt = $muf . '.rb-' . gmdate( 'His' ); if ( @copy( $mub, $mt ) && @rename( $mt, $muf ) ) { ec_state( 'mu_bak', '' ); echo '  mu-plugin: restored from ' . basename( $mub ) . ' (sha ' . substr( ec_mush(), 0, 12 ) . ")\n"; } else { echo "  mu-plugin: restore FAILED, copy {$mub} to wp-content/mu-plugins/ukfd-stats.php by hand\n"; } } else { echo "  mu-plugin: no backup recorded, unchanged\n"; }
	$fl = ec_flush_all(); list( $c, $h ) = ec_get( '/' ); echo "  {$fl} | homepage HTTP {$c} | GBP 0 " . ec_gbp0( $h ) . ' | PHP errors: ' . ec_phperr( $h ) . "\n"; exit;
}
