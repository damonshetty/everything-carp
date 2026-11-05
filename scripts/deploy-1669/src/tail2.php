if ( 'data' === $step ) {
	echo $apply ? "== DATA APPLY ==\n" : "== DATA DRY RUN (nothing changed; add &apply=1) ==\n";
	if ( $apply && EC_VER !== ec_ver( $cur ) ) { exit( 'ERROR: theme is ' . ec_ver( $cur ) . ', run step=deploy first (the page needs the 1.6.69 theme). Nothing changed.' . "\n" ); }
	if ( $apply && ! ec_backup_fresh() ) { exit( "ERROR: no backup in the last 2 hours. Nothing changed.\n" ); }
	$plan = ec_data_plan();
	// A. first carp lake page (never overwritten if it exists)
	$p = ec_first_page();
	if ( $p || ! $apply ) { echo 'A. ' . $plan['A'] . "\n"; }
	else {
		$au = get_users( array( 'role' => 'administrator', 'number' => 1, 'orderby' => 'ID', 'order' => 'ASC', 'fields' => 'ID' ) );
		$pid = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => EC_FIRST['title'], 'post_name' => EC_FIRST['slug'], 'post_content' => EC_FIRST['content'], 'post_author' => $au ? (int) $au[0] : 1, 'comment_status' => 'closed', 'ping_status' => 'closed' ), true );
		if ( is_wp_error( $pid ) ) { exit( 'A. page create FAILED: ' . $pid->get_error_message() . "\n" ); }
		$np = get_post( $pid ); echo "A. page CREATED #{$pid} slug '{$np->post_name}'" . ( EC_FIRST['slug'] !== $np->post_name ? ' (SLUG DIFFERS: stop and report)' : '' ) . "\n";
	}
	// B. sitemap trim: 7 hub/category URLs (Damon 3 Nov / 5 Nov). Always store live home_url(), never a local test URL.
	$cur_ex = (array) get_option( 'ukfd_sm_exclude', array() ); $add = array(); $rep = array();
	foreach ( ec_sm_urls() as $u ) {
		$rel = wp_make_link_relative( $u );
		list( $c, $h ) = ec_get( $rel ); $rb = ec_robots( $h );
		if ( in_array( untrailingslashit( $u ), array_map( 'untrailingslashit', $cur_ex ), true ) ) { $rep[] = "{$rel} already excluded (HTTP {$c} robots '{$rb}')"; continue; }
		$add[] = $u; $rep[] = "{$rel} HTTP {$c} robots '{$rb}' -> " . ( $apply ? 'excluded' : 'would exclude' );
	}
	if ( $apply && $add ) { update_option( 'ukfd_sm_exclude', array_values( array_unique( array_merge( $cur_ex, $add ) ) ), false ); }
	echo "B. sitemap trim (option ukfd_sm_exclude; live home_url; undo: remove those 7 URLs from the option):\n   " . implode( "\n   ", $rep ) . "\n";
	// C. Orchid Lakes TBC note (only when live still holds the exact 2 Nov text)
	list( $opid, $ov ) = ec_orchid_row();
	if ( $apply && $opid && EC_ORCHID['old'] === $ov ) {
		global $wpdb; $ok = false !== $wpdb->update( $wpdb->prefix . 'geodir_gd_place_detail', array( EC_ORCHID['field'] => EC_ORCHID['new'] ), array( 'post_id' => $opid ) );
		clean_post_cache( $opid ); wp_cache_delete( 'gd_post_' . $opid, 'gd_post' );
		echo "C. Orchid Lakes (#{$opid}) price_notes: " . ( $ok ? 'UPDATED' : 'update FAILED' ) . "\n";
	} else { echo 'C. ' . $plan['C'] . "\n"; }
	// E. Spring Heath #742 (Damon approved 4 Nov; only when live still equals the 4 Nov before-state)
	list( $e, $em, $el ) = ec_742_plan();
	if ( $apply && 'go' === $e ) {
		global $wpdb; $pid = (int) $EC_742['id'];
		$ok = false !== $wpdb->update( $wpdb->prefix . 'geodir_gd_place_detail', $EC_742['new'], array( 'post_id' => $pid ) );
		$tg = $ok ? wp_set_object_terms( $pid, array( $EC_742['tag_new'] ), 'gd_place_tags', false ) : null;
		clean_post_cache( $pid ); wp_cache_delete( 'gd_post_' . $pid, 'gd_post' );
		echo "E. Spring Heath (#{$pid}) fields: " . ( $ok ? 'UPDATED' : 'update FAILED' ) . ' | tag: ' . ( $ok ? ( is_wp_error( $tg ) ? 'FAILED ' . $tg->get_error_message() : 'set to ' . $EC_742['tag_new'] ) : 'not changed' ) . "\n" . implode( "\n", $el ) . "\n";
	} else { echo 'E. ' . $em . ( $el ? "\n" . implode( "\n", $el ) : '' ) . "\n"; }
	// F. thin venues (0-1 facts): Yoast noindex + live permalinks in ukfd_sm_exclude + ukfd_thin_noindex_ids. Never delete/unpublish.
	list( $fm, $frows ) = ec_thin_plan();
	$f_add = array(); $f_ids = array(); $f_rep = array(); $f_skip = array();
	foreach ( $frows as $r ) {
		if ( empty( $r['ok'] ) ) { $f_skip[] = '#' . $r['id'] . ' ' . $r['why']; continue; }
		$f_ids[] = (int) $r['id'];
		$already = ! empty( $r['noindex'] );
		if ( $apply ) {
			update_post_meta( (int) $r['id'], '_yoast_wpseo_meta-robots-noindex', '1' );
			$f_add[] = $r['url'];
			$f_rep[] = $r['rel'] . ( $already ? ' already noindex, ensured' : ' noindex set' );
		} else {
			$f_rep[] = $r['rel'] . ( $already ? ' already noindex' : ' would noindex' ) . ' + exclude ' . $r['url'];
		}
	}
	if ( $apply ) {
		$cur_ex = (array) get_option( 'ukfd_sm_exclude', array() );
		if ( $f_add ) { update_option( 'ukfd_sm_exclude', array_values( array_unique( array_merge( $cur_ex, $f_add ) ) ), false ); }
		$prev = array_map( 'intval', (array) get_option( 'ukfd_thin_noindex_ids', array() ) );
		update_option( 'ukfd_thin_noindex_ids', array_values( array_unique( array_merge( $prev, $f_ids ) ) ), false );
		echo 'F. thin venues APPLY: ' . count( $f_ids ) . ' noindexed (published kept); exclude now ' . count( (array) get_option( 'ukfd_sm_exclude', array() ) ) . '; ukfd_thin_noindex_ids saved' . ( $f_skip ? '; skipped ' . implode( ', ', $f_skip ) : '' ) . "\n   " . implode( "\n   ", array_slice( $f_rep, 0, 8 ) ) . ( count( $f_rep ) > 8 ? "\n   ... +" . ( count( $f_rep ) - 8 ) . ' more' : '' ) . "\n";
	} else {
		echo 'F. ' . $fm . ( $f_skip ? '; skipped ' . implode( ', ', $f_skip ) : '' ) . "\n   " . implode( "\n   ", array_slice( $f_rep, 0, 5 ) ) . ( count( $f_rep ) > 5 ? "\n   ... +" . ( count( $f_rep ) - 5 ) . ' more' : '' ) . "\n";
	}
	if ( $apply ) { echo 'D. ' . ec_flush_all() . "\n"; list( $c, $h ) = ec_get( '/' . EC_FIRST['slug'] . '/' ); echo "   /" . EC_FIRST['slug'] . "/ HTTP {$c} | GBP 0 " . ec_gbp0( $h ) . ' | PHP errors ' . ec_phperr( $h ) . "\n"; }
	else { echo "D. would clear ukfd transients + cache files, Yoast sitemap cache, WP Super Cache\n"; }
	echo 'flags (not touched): ' . ec_flags() . "\n";
	echo $apply ? "NEXT: step=verify&part=1\n" : "NEXT: step=data&apply=1 (after deploy)\n"; exit;
}
if ( 'verify' === $step ) {
	$ok = array(); $no = array();
	$t = function ( $cond, $label ) use ( &$ok, &$no ) { if ( $cond ) { $ok[] = $label; } else { $no[] = $label; } };
	echo '== VERIFY part ' . ( $part ? $part : 'ALL' ) . " ==\ntheme " . ec_ver( $cur ) . ' | mu-plugin ' . ( EC_MUSHA === ec_mush() ? 'new' : 'NOT new' ) . "\n";
	if ( ec_part( 1 ) ) { // pages and wording
		$t( EC_VER === ec_ver( $cur ), 'theme is ' . EC_VER );
		list( $c, $h ) = ec_get( '/' ); $t( 200 === $c && ec_clean( $h ), "home HTTP {$c} clean" ); $t( ec_home_counts( $h ) == EC_NEW, 'home stay counts ' . ec_cstr( ec_home_counts( $h ) ) );
		list( $c, $h ) = ec_get( '/' . EC_FIRST['slug'] . '/' ); $t( 200 === $c && ec_clean( $h ) && false === strpos( $h, '[ukfd_first_lake]' ) && false === strpos( ec_robots( $h ), 'noindex' ), "/first-carp-lake-under-10/ HTTP {$c}, shortcode rendered, indexable" );
		list( $c, $h ) = ec_get( '/guides/carp-fishing-lodges-cabins-cottages/' ); $d = ec_desc( $h );
		$t( 200 === $c && ec_clean( $h ) && (bool) preg_match( '/^\d+ UK carp venues with somewhere to stay on site: \d+ with lodges or cabins, \d+ with cottages \(\d+ also have lodges\), \d+ with pods or statics only\.$/', $d ), "lodges guide meta: {$d}" );
		$t( (bool) preg_match( '#<meta property="og:description" content="' . preg_quote( esc_attr( $d ), '#' ) . '"#', $h ), 'lodges guide og:description matches meta' );
		$cu = ec_vurl( 'chiddingstone-castle-lake' ); list( $c, $h ) = $cu ? ec_get( $cu ) : array( 0, '' ); $tx = ec_txt( $h );
		$t( 200 === $c && ec_clean( $h ) && false !== strpos( $tx, '£10 (up to 2 rods)' ) && false !== strpos( $tx, 'Day ticket (up to 2 rods)' ), "Chiddingstone venue page HTTP {$c}: £10 (up to 2 rods)" );
		list( $c, $h ) = ec_get( '/location/england/kent/' ); $tx = preg_replace( '/\s+/', ' ', ec_txt( $h ) );
		$t( 200 === $c && ec_clean( $h ) && false !== strpos( $tx, 'Chiddingstone Castle Lake £10 (up to 2 rods)' ) && (bool) preg_match( '/Shorne[^£]{0,60}£6 \(1 rod\)/u', $tx ), "Kent hub HTTP {$c}: Chiddingstone (up to 2 rods), Shorne (1 rod)" );
		list( $c, $h ) = ec_get( '/cheapest-carp-day-tickets/' ); $t( 200 === $c && ec_clean( $h ) && false !== strpos( preg_replace( '/\s+/', ' ', ec_txt( $h ) ), 'Chiddingstone Castle Lake £10 (up to 2 rods)' ), "cheapest page HTTP {$c}: Chiddingstone (up to 2 rods)" );
		$sh = get_permalink( (int) $EC_742['id'] ); list( $c, $h ) = $sh ? ec_get( wp_make_link_relative( $sh ) ) : array( 0, '' ); $t( 200 === $c && ec_clean( $h ) && false !== stripos( ec_txt( $h ), 'no walk-ups' ) && false !== stripos( ec_txt( $h ), 'up to two dogs' ) && false !== stripos( ec_txt( $h ), 'cabin guests only (up to 2, small charge)' ), "Spring Heath #742 HTTP {$c}, no walk-ups + conditional dogs chip shown" ); $t( preg_match( '/Father and son \(under 16\)\s*£15/u', ec_txt( $h ) ) && false === stripos( ec_txt( $h ), 'Concession ticket' ), 'Spring Heath #742 price row: Father and son (under 16) £15, no Concession ticket' );
		$ou = ec_vurl( EC_ORCHID['slug'] ); list( $c, $h ) = $ou ? ec_get( $ou ) : array( 0, '' ); $t( 200 === $c && ec_clean( $h ) && ! preg_match( '/\bTBC\b/', ec_txt( $h ) ), "Orchid Lakes HTTP {$c}, no TBC" );
		list( $c, $h ) = ec_get( '/report-a-change/?venue=' . EC_ORCHID['id'] ); $t( 200 === $c && ec_clean( $h ) && false !== strpos( ec_txt( $h ), '18 or over. See our privacy notice' ), "report form HTTP {$c}: 18+ line" );
		list( $c, $h ) = ec_get( '/privacy-policy/' ); $t( 200 === $c && ! preg_match( '/\bTBC\b/', ec_txt( $h ) ), "privacy HTTP {$c}, no TBC" );
	}
	if ( ec_part( 2 ) ) { // hidden features + sitemap + thin
		$t( ec_flags_off(), 'flags off: ' . ec_flags() );
		foreach ( array( '/for-venues/', '/for-venues/badge/' ) as $p ) { list( $c, $h, $err, $loc ) = ec_get( $p ); $t( 404 === $c && ! $loc, "{$p} HTTP {$c} loc '" . $loc . "' (want 404, no redirect)" ); }
		$vu = ec_vurl( 'chiddingstone-castle-lake' ); list( $c, $h ) = $vu ? ec_get( $vu ) : array( 0, '' ); $t( false === strpos( $h, 'for-venues' ) && false === stripos( $h, 'uf-claim' ), 'venue page: no for-venues link, no claim box' );
		$bw = ec_vurl( 'badgers-wood' ); list( $c, $h ) = $bw ? ec_get( $bw ) : array( 0, '' ); $t( 200 === $c && ec_clean( $h ), "Badgers Wood still HTTP {$c} (badge must not hijack it)" );
		$ann = get_permalink( 1384 ); list( $c, $h ) = $ann ? ec_get( wp_make_link_relative( $ann ) ) : array( 0, '' ); $t( 200 === $c && false !== stripos( ec_robots( $h ), 'noindex' ), 'thin sample Annbank #1384 HTTP ' . $c . ' robots ' . ec_robots( $h ) );
		$t( 200 === $c && false !== strpos( $h, 'uf-gapline' ) && false !== strpos( ec_txt( $h ), "Some details aren't listed yet" ) && false === strpos( $h, 'id="commentform"' ), 'Annbank: short gapline shown, no empty review form (1.6.69)' );
		$ok2 = ec_vurl( 'oak-spring-lake' ); list( $c2, $h2 ) = $ok2 ? ec_get( $ok2 ) : array( 0, '' ); $t( 200 === $c2 && ec_clean( $h2 ) && false === strpos( $h2, 'id="commentform"' ), "Oak Spring Lake HTTP {$c2}, no empty review form" );
		$thin_saved = array_map( 'intval', (array) get_option( 'ukfd_thin_noindex_ids', array() ) ); $t( ! array_diff( array_map( 'intval', EC_THIN_IDS ), $thin_saved ), 'ukfd_thin_noindex_ids has all 24 ids' );
		list( $c, $h ) = ec_get( '/sitemap_index.xml', false ); preg_match_all( '#<loc>([^<]+)</loc>#', $h, $m ); $all = array(); $want = array_map( 'untrailingslashit', ec_sm_urls() );
		foreach ( $m[1] as $sm ) { list( $sc, $sb ) = ec_get( wp_make_link_relative( html_entity_decode( $sm ) ), false ); preg_match_all( '#<url>\s*<loc>([^<]+)</loc>#', $sb, $mm ); foreach ( $mm[1] as $u ) { $all[] = untrailingslashit( html_entity_decode( $u ) ); } }
		$left = array_intersect( $want, $all ); list( $fc ) = array( in_array( untrailingslashit( home_url( '/' . EC_FIRST['slug'] . '/' ) ), $all, true ) );
		$t( 200 === $c && count( $m[1] ) > 0 && ! $left, 'sitemap: ' . count( $m[1] ) . ' sitemaps, ' . count( $all ) . ' URLs, trimmed URLs still listed: ' . count( $left ) );
		$t( $fc, 'sitemap lists /first-carp-lake-under-10/' );
		$thin_u = $ann ? untrailingslashit( $ann ) : ''; $t( $thin_u && ! in_array( $thin_u, $all, true ), 'sitemap omits thin Annbank #1384' );
	}
	if ( ec_part( 3 ) ) { // prelive-check, database + templates + code (same checks as wp ukfd prelive-check)
		if ( ! function_exists( 'ukfd_prelive_scan' ) ) { $t( false, 'ukfd_prelive_scan() missing' ); }
		else { list( $f, $w ) = ukfd_prelive_scan( false ); foreach ( $w as $x ) { echo '   off, not shown: ' . implode( '  ', $x ) . "\n"; } foreach ( $f as $x ) { echo '   FAIL ' . implode( '  ', $x ) . "\n"; } $t( ! $f, 'prelive-check (db, venue data, templates, code): ' . count( $f ) . ' TBC shown, ' . count( $w ) . ' in features that are off' ); }
	}
	if ( ec_part( 4 ) ) { // prelive-check, rendered pages
		if ( ! function_exists( 'ukfd_prelive_scan' ) ) { $t( false, 'ukfd_prelive_scan() missing' ); }
		else { list( $f, $w, $n ) = ukfd_prelive_scan( true ); foreach ( $f as $x ) { echo '   FAIL ' . implode( '  ', $x ) . "\n"; } $t( ! $f && $n > 0, "prelive-check full (incl. {$n} rendered pages and guides): " . count( $f ) . ' TBC shown' ); }
	}
	foreach ( $ok as $x ) { echo "OK  {$x}\n"; } foreach ( $no as $x ) { echo "NO  {$x}\n"; }
	echo ( ! $no ? 'ALL OK (part ' . ( $part ? $part : 'ALL' ) . ")\n" : "SOME CHECKS FAILED: stop and report (rollback: step=rollback dry run, then rollback&apply=1)\n" ) . ( $part && $part < 4 ? 'NEXT: step=verify&part=' . ( $part + 1 ) : 'NEXT: step=cleanup' ) . "\n"; exit;
}
if ( 'cleanup' === $step ) { ec_gone(); echo "backups kept in {$bdir}\n"; exit; }
echo "unknown step\n";
