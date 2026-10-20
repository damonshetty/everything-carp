if ( 'backup' === $step ) {
	global $wpdb;
	if ( ! is_dir( $bdir ) && ! wp_mkdir_p( $bdir ) ) { echo "ERR cannot create {$bdir}\n"; exit; }
	@file_put_contents( $bdir . '/.htaccess', "Require all denied\nDeny from all\n" );
	$file = $bdir . '/live-' . gmdate( 'Ymd-His' ) . '.sql.gz';
	$gz = gzopen( $file, 'wb6' ); $m = $wpdb->dbh;
	gzwrite( $gz, '-- everythingcarp.co.uk live DB ' . gmdate( 'c' ) . " (UTC), before theme 1.6.17 / stay fixes + river venues\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n" );
	$tables = $wpdb->get_col( 'SHOW TABLES' ); $rows = 0;
	foreach ( $tables as $t ) {
		$c = $wpdb->get_row( "SHOW CREATE TABLE `{$t}`", ARRAY_N );
		gzwrite( $gz, "\nDROP TABLE IF EXISTS `{$t}`;\n" . $c[1] . ";\n" );
		$res = mysqli_query( $m, "SELECT * FROM `{$t}`", MYSQLI_USE_RESULT );
		while ( $row = mysqli_fetch_row( $res ) ) {
			$vals = array(); foreach ( $row as $x ) { $vals[] = null === $x ? 'NULL' : "'" . mysqli_real_escape_string( $m, $x ) . "'"; }
			gzwrite( $gz, "INSERT INTO `{$t}` VALUES (" . implode( ',', $vals ) . ");\n" ); $rows++;
		}
		mysqli_free_result( $res );
	}
	gzwrite( $gz, "SET FOREIGN_KEY_CHECKS=1;\n-- end\n" ); gzclose( $gz );
	echo 'OK backup ' . basename( $file ) . ' tables=' . count( $tables ) . " rows={$rows} bytes=" . filesize( $file ) . ' sha256=' . hash_file( 'sha256', $file ) . "\n"; exit;
}
if ( 'download' === $step ) {
	$f = ec_latest_backup(); if ( ! $f ) { header( 'Content-Type: text/plain; charset=utf-8' ); echo "ERR no backup\n"; exit; }
	header( 'Content-Type: application/gzip' ); header( 'Content-Disposition: attachment; filename="' . basename( $f ) . '"' ); header( 'Content-Length: ' . filesize( $f ) );
	readfile( $f ); exit;
}
if ( 'deploy' === $step ) {
	if ( ! ec_backup_fresh() ) { exit( "ERR no backup in the last 2 hours: run step=backup first. Nothing changed.\n" ); }
	if ( EC_FROM !== ec_ver( $cur ) ) { exit( 'ERROR: live theme is ' . ec_ver( $cur ) . ', expected ' . EC_FROM . ". Nothing changed.\n" ); }
	if ( ! is_file( $zip ) || ! hash_equals( EC_SHA, hash_file( 'sha256', $zip ) ) ) { exit( "ERROR: zip missing or sha256 mismatch. Nothing changed.\n" ); }
	if ( ! is_writable( $themes ) ) { exit( "ERROR: themes folder not writable. Nothing changed.\n" ); }
	$z = new ZipArchive(); if ( true !== $z->open( $zip ) ) { exit( "ERROR: cannot open zip. Nothing changed.\n" ); }
	for ( $i = 0; $i < $z->numFiles; $i++ ) { $n = $z->getNameIndex( $i ); if ( 0 !== strpos( $n, 'ukfd-child/' ) || false !== strpos( $n, '..' ) ) { exit( "ERROR: unexpected entry $n. Nothing changed.\n" ); } }
	$stamp = gmdate( 'Ymd-His' ); $tmp = $themes . '/ec-new-' . $stamp;
	if ( ! @mkdir( $tmp, 0755 ) || ! $z->extractTo( $tmp ) ) { exit( "ERROR: extract failed. Live theme unchanged.\n" ); }
	$z->close();
	if ( EC_VER !== ec_ver( $tmp . '/ukfd-child' ) ) { exit( 'ERROR: extracted version is not ' . EC_VER . ". Live theme unchanged.\n" ); }
	$bak = $themes . '/ukfd-child-bak-' . $stamp;
	if ( ! @rename( $cur, $bak ) ) { exit( "ERROR: could not move the old theme aside. Nothing changed.\n" ); }
	if ( ! @rename( $tmp . '/ukfd-child', $cur ) ) { @rename( $bak, $cur ); exit( "ERROR: swap failed; old theme restored. Nothing changed.\n" ); }
	@rmdir( $tmp );
	if ( function_exists( 'opcache_reset' ) ) { @opcache_reset(); }
	@unlink( $zip );
	echo 'OK live theme now ' . ec_ver( $cur ) . "\nold theme kept as wp-content/themes/" . basename( $bak ) . "\nzip deleted\nNEXT: step=verify\n"; exit;
}
