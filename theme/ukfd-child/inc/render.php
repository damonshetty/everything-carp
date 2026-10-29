<?php
/** Server-side rendering for the ukfd/* blocks. Plain wording; every number comes from ukfd_home_data(). */
defined( 'ABSPATH' ) || exit;

function ukfd_img( $file ) {
	return esc_url( UKFD_URI . '/assets/img/' . $file );
}

/** Is this nav link the current page? (path + query compare) */
function ukfd_is_current( $url ) {
	$req = wp_parse_url( home_url( add_query_arg( array() ) ) );
	$u   = wp_parse_url( $url );
	$rp  = untrailingslashit( $req['path'] ?? '' );
	$up  = untrailingslashit( $u['path'] ?? '' );
	return $rp === $up && ( $req['query'] ?? '' ) === ( $u['query'] ?? '' );
}

/* ---------------- Header (every page) ---------------- */
function ukfd_render_header() {
	$L    = ukfd_links();
	$over = false; // 1.5.88: solid black bar on every page (the new homepage hero sits below it)
	// 1.5.88 DAN-REDESIGN: main menu = Appearance > Menus 'primary' location (coded default: 7 sections + Contact us).
	$nav   = ukfd_main_menu_items();
	// 1.5.95 (approved by Damon): 'Home' is always the first tab (desktop and phone), added in code so the saved menu is untouched;
	// skipped when the menu already links to the home page.
	$hu = untrailingslashit( home_url( '/' ) );
	$hh = false;
	foreach ( $nav as $n ) {
		$hh = $hh || untrailingslashit( (string) $n[1] ) === $hu || '/' === (string) $n[1];
	}
	if ( ! $hh ) {
		array_unshift( $nav, array( 'Home', home_url( '/' ), array() ) );
	}
	$items = '';
	$done  = false;
	// 1.5.90 (REVIEW-1589 NICE-17): Find A Venue is the active tab on /venues/, search/listing results and venue pages.
	$vurl   = ukfd_venues_url();
	$invenu = ukfd_is_venues_page() || ( function_exists( 'ukfd_is_venue' ) && ukfd_is_venue() ) || ( function_exists( 'geodir_is_page' ) && ( geodir_is_page( 'search' ) || geodir_is_page( 'archive' ) || geodir_is_page( 'post_type' ) ) );
	$iscur  = function ( $u ) use ( $vurl, $invenu ) {
		return ukfd_is_current( $u ) || ( $invenu && untrailingslashit( $u ) === untrailingslashit( $vurl ) );
	};
	foreach ( $nav as $n ) {
		$kids = $n[2] ?? array();
		$sub  = '';
		$kcur = false;
		foreach ( $kids as $k ) {
			$kc    = ! $done && $iscur( $k[1] );
			$kcur  = $kcur || $kc;
			$done  = $done || $kc;
			$sub  .= sprintf( '<li><a href="%s"%s>%s</a></li>', esc_url( $k[1] ), $kc ? ' aria-current="page" class="is-on"' : '', esc_html( $k[0] ) );
		}
		if ( $kids ) { // drop-down (one level): a button that opens the list, works without JS on hover/focus
			$items .= sprintf( '<li class="ec-dd"><button type="button" class="uf-pill ec-tab%s" aria-expanded="false" aria-haspopup="true">%s<span class="ec-car" aria-hidden="true">▾</span></button><ul class="ec-sub">%s</ul></li>', $kcur ? ' is-on' : '', esc_html( $n[0] ), $sub );
			continue;
		}
		$cur    = ! $done && $iscur( $n[1] );
		$done   = $done || $cur;
		$items .= sprintf( '<li><a class="uf-pill ec-tab%s" href="%s"%s>%s</a></li>', $cur ? ' is-on' : '', esc_url( $n[1] ), $cur ? ' aria-current="page"' : '', esc_html( $n[0] ) );
	}
	// Account links: signed out = Sign in + Register; signed in = Your account (+ Sign out in the mobile menu and on the account page).
	$here = home_url( add_query_arg( array() ) );
	if ( is_user_logged_in() ) {
		$aon   = function_exists( 'ukfd_is_acct_page' ) && ukfd_is_acct_page( 'account' );
		$acct  = sprintf( '<a class="uf-pill uf-me%s" href="%s"%s>%s<span>Your account</span></a>', $aon ? ' is-on' : '', esc_url( ukfd_acct_url( 'account' ) ), $aon ? ' aria-current="page"' : '', ukfd_icon( 'user' ) );
		$macct = '<li>' . $acct . '</li><li><a class="uf-pill" href="' . esc_url( wp_logout_url( ukfd_acct_url( 'signin', array( 'msg' => 'loggedout' ) ) ) ) . '">Sign out</a></li>';
	} else {
		$sin   = ukfd_is_acct_page( 'signin' );
		$reg   = ukfd_is_acct_page( 'register' );
		$si    = sprintf( '<a class="uf-pill%s" href="%s"%s>Sign in</a>', $sin ? ' is-on' : '', esc_url( ( $sin || $reg ) ? ukfd_acct_url( 'signin' ) : wp_login_url( $here ) ), $sin ? ' aria-current="page"' : '' );
		$rg    = sprintf( '<a class="uf-pill uf-reg%s" href="%s" rel="nofollow"%s>Register</a>', $reg ? ' is-on' : '', esc_url( ukfd_acct_url( 'register' ) ), $reg ? ' aria-current="page"' : '' );
		$acct  = '<span class="uf-accg">' . $si . $rg . '</span>';
		$macct = '<li>' . $si . '</li><li>' . $rg . '</li>';
	}
	$add = sprintf( '<a class="uf-btn-gold" href="%s" rel="nofollow">%sAdd a venue</a>', esc_url( $L['add'] ), ukfd_icon( 'plus' ) );
	ob_start();
	?>
<div class="uf-hdr <?php echo $over ? 'is-over' : 'is-bar'; ?>">
	<div class="uf-wrap uf-hdr-in">
		<a class="uf-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>"><img class="ec-logo" src="<?php echo ukfd_img( 'ec-logo-h94.webp' ); ?>" srcset="<?php echo ukfd_img( 'ec-logo-h47.webp' ); ?> 240w, <?php echo ukfd_img( 'ec-logo-h94.webp' ); ?> 481w" sizes="(max-width: 640px) 163px, 235px" width="240" height="47" alt="<?php echo esc_attr( ukfd_home_text( 'logo_alt' ) ); // 1.6.7 DAN-ALT ?>"></a>
		<a class="uf-svd<?php echo is_page( 'saved' ) ? ' is-on' : ''; ?>" href="<?php echo esc_url( home_url( '/saved/' ) ); ?>" rel="nofollow" data-uf-savedlink<?php echo is_page( 'saved' ) ? ' aria-current="page"' : ''; ?>><?php echo ukfd_tool_icon( 'heart' ); // phpcs:ignore ?><span class="uf-sr">My saved lakes</span><span class="uf-svdn" data-uf-savedn hidden></span></a>
		<div class="uf-acts"><?php echo $acct . $add; // phpcs:ignore ?></div>
		<button class="uf-burger" type="button" aria-expanded="false" aria-controls="uf-mnav" aria-label="Open menu"><span class="b"><?php echo ukfd_icon( 'burger' ); ?></span><span class="x"><?php echo ukfd_icon( 'close' ); ?></span></button>
	</div>
	<nav class="uf-nav ec-tabs" aria-label="Main"><div class="uf-wrap"><ul><?php echo $items; // phpcs:ignore ?></ul></div></nav>
	<nav id="uf-mnav" class="uf-mnav" aria-label="Main (mobile)" hidden>
		<ul><?php echo $items . $macct; // phpcs:ignore ?></ul>
		<?php echo $add; // phpcs:ignore ?>
	</nav>
</div>
	<?php
	return ob_get_clean();
}

/* ---------------- Footer ---------------- */
/**
 * 1.5.90 (REVIEW-1589 MUST-1/2): URL of a page only when visitors can open it (published, not placeholder text).
 * Editors also get the preview link of a draft, so drafts (Privacy, About) can be checked in place before publishing.
 */
function ukfd_page_url_if_live( $slug ) {
	$p = get_page_by_path( $slug );
	if ( ! $p ) {
		return '';
	}
	if ( 'publish' === $p->post_status && false === stripos( $p->post_content, 'ENTER YOUR SITE' ) ) {
		return get_permalink( $p );
	}
	if ( in_array( $p->post_status, array( 'draft', 'pending' ), true ) && current_user_can( 'edit_page', $p->ID ) ) {
		return get_preview_post_link( $p );
	}
	return '';
}
function ukfd_footer_link( $label, $slug ) {
	// Real link when the page is live; left out entirely (never a dead link) until it is published.
	$u = ukfd_page_url_if_live( $slug );
	return $u ? sprintf( '<a href="%s">%s</a>', esc_url( $u ), esc_html( $label ) ) : '';
}
/**
 * 1.5.97 (Damon 16 Oct 2026): grouped footer. Privacy and About are hooked but hidden until the partners'
 * names/address are confirmed: return true from the 'ukfd_footer_show_legal_extra' filter to show them
 * (they still only appear once the page is published, via ukfd_footer_link()).
 */
/**
 * 1.6.5: URL of a legal page only when it is published with no draft placeholder left; '' otherwise (never a dead link).
 */
function ukfd_legal_url_if_ready( $slug ) {
	$p = get_page_by_path( $slug );
	if ( ! $p || 'publish' !== $p->post_status || preg_match( '/\[(?:PARTNER NAMES|CONTACT EMAIL|POSTAL ADDRESS|ICO REG NO)[^\]]*\]/i', (string) $p->post_content ) ) {
		return '';
	}
	return ukfd_page_url_if_live( $slug );
}
function ukfd_footer_extra( $label, $slug ) {
	// 1.6.3: shown automatically once a published page with that slug exists and no draft placeholder ("[PARTNER NAMES]",
	// "[CONTACT EMAIL]" …) is left in it; the filter can still force it off (false) or on.
	$p    = get_page_by_path( $slug );
	$live = $p && 'publish' === $p->post_status && ! preg_match( '/\[(?:PARTNER NAMES|CONTACT EMAIL|POSTAL ADDRESS|ICO REG NO)[^\]]*\]/i', (string) $p->post_content );
	return apply_filters( 'ukfd_footer_show_legal_extra', $live, $slug ) ? ukfd_footer_link( $label, $slug ) : '';
}
/**
 * 1.6.5 (Damon 16 Oct 2026): visible site contact email. Every character of the address (and the mailto:) is
 * written as a numeric HTML entity, so it reads and clicks normally (no JS needed) but simple scrapers miss it.
 */
function ukfd_site_email() {
	return (string) apply_filters( 'ukfd_site_email', 'hello@everythingcarp.co.uk' );
}
function ukfd_email_entities( $s ) {
	$o = '';
	foreach ( str_split( (string) $s ) as $c ) {
		$o .= '&#' . ord( $c ) . ';';
	}
	return $o;
}
function ukfd_email_link( $class = 'uf-email' ) {
	$e = ukfd_site_email();
	if ( ! is_email( $e ) ) {
		return '';
	}
	return '<a class="' . esc_attr( $class ) . '" href="' . ukfd_email_entities( 'mailto:' . $e ) . '">' . ukfd_email_entities( $e ) . '</a>';
}
function ukfd_render_footer() {
	$L     = ukfd_links();
	$stay  = function_exists( 'ukfd_home_stay_links' ) ? ukfd_home_stay_links() : array();
	$lodge = ! empty( $stay['roof'][0] ) ? $stay['roof'][0] : home_url( '/guides/carp-fishing-lodges-cabins-cottages/' );
	$terms = ukfd_footer_extra( 'Terms', 'terms-and-conditions' ); // 1.6.5: hidden until a finished Terms page is published
	$nat   = array( 'england' => 'England', 'scotland' => 'Scotland', 'wales' => 'Wales', 'northern-ireland' => 'Northern Ireland' );
	ob_start();
	?>
<footer class="uf-foot">
	<div class="uf-wrap uf-fin">
		<a class="uf-brand uf-fb" href="<?php echo esc_url( home_url( '/' ) ); ?>"><img class="ec-logo" src="<?php echo ukfd_img( 'ec-logo-h94.webp' ); ?>" srcset="<?php echo ukfd_img( 'ec-logo-h47.webp' ); ?> 240w, <?php echo ukfd_img( 'ec-logo-h94.webp' ); ?> 481w" sizes="(max-width: 640px) 163px, 235px" width="240" height="47" alt="<?php echo esc_attr( ukfd_home_text( 'logo_alt' ) ); // 1.6.7 DAN-ALT ?>" loading="lazy"></a>
		<div class="uf-fcols">
			<nav class="uf-fcol" aria-labelledby="uf-fh1"><p class="uf-fh" id="uf-fh1">Find fishing</p><a href="<?php echo esc_url( ukfd_venues_url() ); ?>">Find a venue</a><a href="<?php echo esc_url( $lodge ); ?>">Lodges, cabins &amp; B&amp;B</a><a href="<?php echo esc_url( ukfd_home_stay_links()['camp'][0] ); // 1.6.35 LINKS: the camping guide, like the stay card ?>">Camping &amp; caravans</a><a href="<?php echo esc_url( home_url( '/guides/' ) ); ?>">Guides</a><?php if ( function_exists( 'ukfd_quiz_url' ) ) { echo '<a href="' . esc_url( ukfd_quiz_url() ) . '">Quizzes</a>'; } // 1.6.38 QUIZ ?><?php if ( function_exists( 'ukfd_learn_url' ) ) { echo '<a href="' . esc_url( ukfd_learn_url() ) . '">Learn carp fishing</a>'; } // 1.6.50 LEARN ?><?php echo ukfd_footer_link( 'Rod licence', 'rod-licence' ); ?></nav>
			<nav class="uf-fcol" aria-labelledby="uf-fh2"><p class="uf-fh" id="uf-fh2">Browse by nation</p><?php foreach ( $nat as $slug => $name ) { printf( '<a href="%s">%s</a>', esc_url( home_url( '/location/' . $slug . '/' ) ), esc_html( $name ) ); } ?></nav>
			<nav class="uf-fcol" aria-labelledby="uf-fh3"><p class="uf-fh" id="uf-fh3">Help &amp; info</p><?php echo ukfd_footer_extra( 'About', 'about' ); ?><a href="<?php echo esc_url( $L['add'] ); ?>" rel="nofollow">Add a venue</a><a href="<?php echo esc_url( home_url( '/report-a-change/' ) ); ?>" rel="nofollow">Report a change</a><?php echo ukfd_footer_link( 'Contact', 'contact' ); ?></nav>
			<nav class="uf-fcol" aria-labelledby="uf-fh4"><p class="uf-fh" id="uf-fh4">Legal</p><?php echo $terms . ukfd_footer_extra( 'Privacy', 'privacy-policy' ) . ukfd_footer_link( 'Disclaimer', 'disclaimer' ); ?><a href="<?php echo esc_url( ukfd_page_url_if_live( 'privacy-policy' ) ?: '#ukfd-cc' ); ?>" data-ukfd-cc-open aria-controls="ukfd-cc" hidden>Cookie settings</a></nav><?php /* 1.5.33: shown and wired by the consent banner (mu-plugins/ukfd-iawp-privacy.php); 1.6.13 CONSENT-V2: reopens the one banner (visitor stats + Google Analytics) to change or withdraw consent */ ?>
		</div>
	</div>
	<?php if ( ukfd_nl_public() ) : // 1.5.82: hidden until switched on and SMTP is set up ?><div class="uf-wrap uf-fnl"><p class="uf-fnl-h">Get the newsletter</p><?php echo ukfd_nl_form( 'footer' ); // phpcs:ignore -- 1.5.81 ?></div><?php endif; ?>
	<?php $em = ukfd_email_link(); if ( $em ) : ?><p class="uf-wrap uf-femail">Email us: <?php echo $em; // phpcs:ignore -- entity-encoded, built from is_email() address ?></p><?php endif; ?>
	<p class="uf-wrap uf-srcline">Venue details come from each venue's official website or club. Venue pages show the date the details were last checked against that source.</p>
	<div class="uf-wrap uf-fbot"><p class="uf-copy">&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> Everything Carp</p><p class="uf-osm">Map data &copy; <a href="https://www.openstreetmap.org/copyright" rel="noopener">OpenStreetMap contributors</a> &middot; Weather data by <a href="https://open-meteo.com/" rel="noopener">Open-Meteo.com</a> (<a href="https://creativecommons.org/licenses/by/4.0/" rel="noopener">CC BY 4.0</a>) &middot; Town names from <a href="https://www.geonames.org/" rel="noopener">GeoNames</a> (<a href="https://creativecommons.org/licenses/by/4.0/" rel="noopener">CC BY 4.0</a>)</p></div>
</footer>
	<?php
	return ob_get_clean();
}

/* ---------------- Homepage: hero + search ---------------- */
function ukfd_stats_html( $d ) {
	$L = ukfd_links();
	return sprintf( '<span><b>%s</b>venues listed</span><a href="%s"><b>%s</b>carp venues</a><span><b>%s</b>allow night fishing</span>', number_format_i18n( $d['total'] ), esc_url( $L['carp'] ), number_format_i18n( isset( $d['carp_venues'] ) ? $d['carp_venues'] : 0 ), number_format_i18n( $d['night'] ) );
}
function ukfd_render_home_hero() {
	$d  = ukfd_home_data();
	$L  = ukfd_links();
	$im = UKFD_URI . '/assets/img/';
	ob_start();
	?>
<section class="uf uf-hero" aria-labelledby="uf-h1">
	<picture>
		<source media="(max-width: 760px)" srcset="<?php echo esc_url( $im . 'hero-m-480.webp' ); ?> 480w, <?php echo esc_url( $im . 'hero-m-800.webp' ); ?> 800w" sizes="100vw" width="800" height="720">
		<img class="uf-hero-bg" src="<?php echo esc_url( $im . 'hero-day-1280.webp' ); ?>" srcset="<?php echo esc_url( $im . 'hero-day-960.webp' ); ?> 960w, <?php echo esc_url( $im . 'hero-day-1280.webp' ); ?> 1280w" sizes="max(108vw, 1382px)" width="1280" height="720" alt="" fetchpriority="high" decoding="async">
	</picture>
	<div class="uf-wrap uf-hc"><div class="uf-in">
		<h1 id="uf-h1">Find a place to fish</h1>
		<p class="uf-lead">Lakes, rivers and reservoirs across the UK</p>
		<form class="uf-search" role="search" action="<?php echo esc_url( ukfd_search_url() ); ?>" method="get" data-uf-search>
			<input type="hidden" name="geodir_search" value="1">
			<input type="hidden" name="stype" value="gd_place">
			<input type="hidden" name="snear" value="">
			<input type="hidden" name="sgeo_lat" value="">
			<input type="hidden" name="sgeo_lon" value="">
			<label class="uf-sr" for="uf-s">Search venues, towns or postcodes</label>
			<?php echo ukfd_icon( 'search' ); ?>
			<input id="uf-s" type="search" name="s" placeholder="Search venues, towns or postcodes" autocomplete="off"<?php echo ukfd_is_venues_page() ? ' data-uf-af' : ''; ?>>
			<button type="submit">Search</button>
		</form>
		<p class="uf-l35home uf-l35venues"><a class="uf-btn-gold" href="<?php echo esc_url( ukfd_places_url() ); ?>"><?php echo ukfd_icon( 'search' ); // phpcs:ignore ?>Search all venues with filters</a></p><?php // 1.6.40 (Damon): same button as the homepage, under the Find venues search box ?>
		<p class="uf-msg" role="status" aria-live="polite" hidden></p>
		<button type="button" class="uf-loc" data-uf-near><?php echo ukfd_icon( 'pin' ); ?>Use my location</button>
		<div class="uf-chips">
			<button type="button" class="uf-nm" data-uf-near><?php echo ukfd_icon( 'pin' ); ?>Near me</button>
			<?php $uf_stay = ukfd_home_stay_links(); // 1.5.78 (Damon 12 Oct 2026): lodges, cabins and accommodation up front ?>
			<a class="uf-chst" href="<?php echo esc_url( $uf_stay['roof'][0] ); ?>"><?php echo ukfd_icon( 'cabin' ); ?>Lodges, cabins &amp; B&amp;B</a>
			<a class="uf-chst" href="<?php echo esc_url( $uf_stay['camp'][0] ); ?>"><?php echo ukfd_icon( 'bed' ); ?>Camping &amp; caravans</a><?php // 1.6.16 STAY-SPLIT ?>
			<?php if ( (int) $uf_stay['glamp'][1] > 0 ) : // 1.6.17 GLAMP ?><a class="uf-chst" href="<?php echo esc_url( $uf_stay['glamp'][0] ); ?>"><?php echo ukfd_icon( 'pod' ); ?>Glamping &amp; pods</a><?php endif; ?>
			<a href="<?php echo esc_url( $L['nightf'] ); ?>"><?php echo ukfd_icon( 'night' ); ?>Night fishing</a>
			<a href="<?php echo esc_url( $L['day'] ); ?>"><?php echo ukfd_icon( 'ticket' ); ?>Day ticket</a>
			<?php if ( isset( ukfd_water_options()['river'] ) ) : // 1.6.40 RIVERS ?><a href="<?php echo esc_url( $uf_stay['river'][0] ?? ukfd_places_url( array( 'water' => 'river' ) ) ); // 1.6.44: river guide ?>"><?php echo ukfd_icon( 'river' ); ?>River</a><?php endif; ?>
			<?php // 1.5.73 (Damon 11 Oct 2026): Trout shortcut removed at launch (carp-led); add back here. ?>
		</div>
		<?php // 1.5.88 (Dan): Walk-up, £10 or less, Carp chips and the stats row ("870 carp venues") removed. ?>
	</div></div>
</section>
	<?php
	return ob_get_clean();
}

/* ---------------- Homepage stay links (1.5.78) ----------------
 * Lodges & cabins = /guides/carp-fishing-lodges-cabins-cottages/, Accommodation = /guides/carp-fishing-with-accommodation/.
 * Returns array( 'roof' => array( url, count ), 'stay' => array( url, count ) ). Falls back to the Places to stay
 * listing (lodges type filter / ?stay=yes) with the homepage count when a guide is not published.
 */
/** 1.6.16 STAY-SPLIT: published venues in a stay group (roof / camp), cached a day. */
function ukfd_stay_group_count( $g, $carp = false ) {
	$k = 'ukfd_sgc2_' . $g . ( $carp ? '_carp' : '' );
	$n = get_transient( $k );
	if ( false === $n ) {
		global $wpdb;
		$t = ukfd_table();
		if ( $carp ) { // 1.6.17: exactly the listing's own rule for ?<group>=yes&species=carp
			$n = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t} d JOIN {$wpdb->posts} p ON p.ID = d.post_id WHERE p.post_type = 'gd_place' AND p.post_status = 'publish'" . ukfd_filter_sql( array( 'species' => 'carp', $g => 'yes' ), 'd' ) ); // phpcs:ignore -- code-only SQL
		} else {
			$n = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t} JOIN {$wpdb->posts} p ON p.ID = {$t}.post_id WHERE p.post_type = 'gd_place' AND p.post_status = 'publish' AND " . ukfd_stay_group_sql( $t, $g ) ); // phpcs:ignore -- code-only SQL
		}
		set_transient( $k, $n, DAY_IN_SECONDS );
	}
	return (int) $n;
}
function ukfd_home_stay_links() {
	$d   = ukfd_home_data();
	$L   = ukfd_links();
	$G   = function_exists( 'ukfd_guides' ) ? ukfd_guides() : array();
	$out = array(
		'roof' => array( ukfd_places_url( array( 'acc' => 'lodges' ) ), null ),
		'stay' => array( $L['stay'], (int) $d['stay'] ),
		'camp' => array( ukfd_places_url( array( 'camp' => 'yes', 'species' => 'carp' ) ), ukfd_stay_group_count( 'camp', true ) ), // 1.6.16 STAY-SPLIT, 1.6.17 carp count
		'glamp' => array( ukfd_places_url( array( 'glamp' => 'yes', 'species' => 'carp' ) ), ukfd_stay_group_count( 'glamp', true ) ), // 1.6.17 GLAMP
	);
	// 1.6.17 (review S3): every stay tile counts CARP venues and says so ("75 carp venues"), the same number as the
	// guide it links and as the chip on that page (the guides are carp guides; /places/?roof=yes counts all species).
	foreach ( array( 'roof' => 'carp-fishing-lodges-cabins-cottages', 'stay' => 'carp-fishing-with-accommodation', 'camp' => 'carp-fishing-with-camping', 'glamp' => 'carp-fishing-glamping-pods', 'tub' => 'carp-fishing-hot-tubs', 'river' => 'river-carp-fishing' ) as $k => $slug ) {
		if ( isset( $G[ $slug ] ) ) {
			$out[ $k ] = array( ukfd_guides_url( $slug ), count( $G[ $slug ]['ids'] ) );
		}
	}
	return $out;
}

/* ---------------- Where to stay tiles (1.5.90, Damon 14 Oct 2026: "make stay options prominent") ----------------
 * Homepage (under the hero) and /venues/ (above Browse by type). Existing filters/guides and live counts only;
 * a tile with no venues is left out, Hot tub only from 10 confirmed venues.
 */
function ukfd_stay_tiles() {
	$d  = ukfd_home_data();
	$L  = ukfd_links();
	$st = ukfd_home_stay_links();
	$t  = array(
		array( 'roof', 'cabin', 'Lodges, cabins & B&B', 'Lodge, cabin, cottage, B&B or static to rent', $st['roof'][1], $st['roof'][0], 'carp venues' ), // 1.6.16 STAY-SPLIT
		array( 'camp', 'bed', 'Camping & caravans', 'Pitch a tent or bring a tourer', $st['camp'][1], $st['camp'][0], 'carp venues' ),
		array( 'glamp', 'pod', 'Glamping & pods', 'Pods, shepherd’s huts, yurts or bell tents', $st['glamp'][1], $st['glamp'][0], 'carp venues' ), // 1.6.17 GLAMP
		array( 'night', 'night', 'Night fishing / bivvy', 'Overnight fishing allowed', (int) $d['night'], $L['nightf'] ),
	);
	if ( function_exists( 'ukfd_hot_tub_count' ) && ukfd_hot_tub_count() >= 10 ) {
		$hp  = get_page_by_path( 'carp-venues-with-hot-tubs' );
		$t[] = isset( $st['tub'] ) ? array( 'tub', 'tub', 'Hot tub', 'Hot tub confirmed by the venue', $st['tub'][1], $st['tub'][0], 'carp venues' ) // 1.6.44: the hot tub guide
			: array( 'tub', 'tub', 'Hot tub', 'Hot tub confirmed by the venue', ukfd_hot_tub_count(), ( $hp && 'publish' === $hp->post_status ) ? get_permalink( $hp ) : ukfd_places_url( array( 'acc' => 'hottub' ) ) );
	}
	// 1.5.94 (Damon 15 Oct 2026: "Where to fish"): ticket type tiles, same rules as the existing venue filters
	// (?ticket=day = walk-up or pre-book, not residents-only or DAERA permits; ?ticket=members = members only),
	// carp venues only (?species=carp), so trout fisheries and non-carp waters are left out.
	$tk  = ukfd_ticket_tile_counts();
	$t[] = array( 'dayt', 'ticket', 'Commercial / Day-Ticket Waters', 'Day tickets sold to the public', $tk['day'], ukfd_places_url( array( 'ticket' => 'day', 'species' => 'carp' ) ) );
	$t[] = array( 'clubw', 'club', 'Club / Syndicate Waters', 'Members-only club and syndicate waters', $tk['members'], ukfd_places_url( array( 'ticket' => 'members', 'species' => 'carp' ) ) );
	// 1.6.35 GUIDES (Damon): night, day-ticket and club tiles open the new UK guides when published (count = the guide's list).
	$G35 = function_exists( 'ukfd_guides' ) ? ukfd_guides() : array();
	foreach ( $t as $i => $x ) {
		$gs = array( 'night' => 'carp-night-fishing', 'dayt' => 'day-ticket-carp-waters', 'clubw' => 'club-carp-waters' )[ $x[0] ] ?? '';
		if ( '' !== $gs && isset( $G35[ $gs ] ) ) {
			$t[ $i ][4] = count( $G35[ $gs ]['ids'] );
			$t[ $i ][5] = ukfd_guides_url( $gs );
		}
	}
	return array_values( array_filter( $t, function ( $x ) { return null === $x[4] || (int) $x[4] > 0; } ) );
}
/** Live counts for the ticket tiles: exactly the venue filter's SQL (ukfd_filter_sql), cached 12 hours. */
function ukfd_ticket_tile_counts() {
	$c = get_transient( 'ukfd_ticket_tiles_v1' );
	if ( is_array( $c ) ) {
		return $c;
	}
	global $wpdb;
	$J = ukfd_join();
	$c = array();
	foreach ( array( 'day', 'members' ) as $k ) {
		$c[ $k ] = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $J WHERE 1=1" . ukfd_filter_sql( array( 'ticket' => $k, 'species' => 'carp' ), 'd' ) ); // phpcs:ignore
	}
	set_transient( 'ukfd_ticket_tiles_v1', $c, 12 * HOUR_IN_SECONDS );
	return $c;
}
function ukfd_render_stay_tiles( $hid = 'ec-stay-h', $title = 'Where to fish' ) { // 1.5.94: was "Where to stay"
	$h = '';
	foreach ( ukfd_stay_tiles() as $x ) {
		$h .= sprintf( '<a class="ec-stay ec-stay-%1$s" href="%2$s"><span class="ec-si" aria-hidden="true">%3$s</span><span class="ec-st">%4$s</span><span class="ec-sd">%5$s</span>%6$s</a>',
			esc_attr( $x[0] ), esc_url( $x[5] ), ukfd_icon( $x[1] ), esc_html( $x[2] ), esc_html( $x[3] ), null === $x[4] ? '' : '<span class="ec-sn">' . esc_html( number_format_i18n( $x[4] ) . ' ' . ( $x[6] ?? 'venues' ) ) . '</span>' );
	}
	return '<section class="ec-stays" aria-labelledby="' . esc_attr( $hid ) . '"><div class="uf-wrap"><h2 id="' . esc_attr( $hid ) . '" class="ec-stays-h">' . esc_html( $title ) . '</h2><div class="ec-stay-row">' . $h . '</div></div></section>';
}

/* ---------------- Browse by type ---------------- */
function ukfd_render_home_types() {
	$d     = ukfd_home_data();
	$L     = ukfd_links();
	// 1.5.78 (Damon 12 Oct 2026: "we need lodges, cabins, accommodation on the home page"; lodges/cabins earn the
	// money): Lodges & cabins and Accommodation sit straight after Carp and link the two carp stay guides. Counts are
	// the guides' own venue counts; if a guide is not published (under UKFD_GUIDE_MIN) the tile falls back to the
	// Places to stay listing (?stay=yes) so it never links a missing page.
	$stay   = ukfd_home_stay_links();
	// 1.5.88 (Dan's brief): Carp, Match fishing, Lodges & cabins (folded into accommodation) and Canals removed; this order.
	$types = array(
		array( 't1', 'lake', 'Commercial / day ticket waters', 'Commercial fisheries', $d['commercial'], ukfd_places_url( array( 'type' => 'commercial' ) ) ),
		array( 't6', 'club', 'Club & syndicate waters', 'Run by angling clubs', $d['club'], $L['club'] ),
		// 1.5.90: Lodges & cabins and Any accommodation moved to the Where to stay row above (same labels and counts everywhere).
		array( 't3', 'night', 'Night fishing', 'Overnight allowed', $d['night'], $L['nightf'] ),
		array( 't2', 'ticket', 'Day tickets', 'Walk-up or pre-book', $d['day'], $L['day'] ),
	);
	// Pet friendly: only venues whose official info says dogs are allowed (dogs = yes). Hidden below UKFD_PETS_MIN.
	if ( $d['dogs'] >= UKFD_PETS_MIN ) {
		$types[] = array( 't9', 'dog', 'Pet friendly', 'Dogs allowed (venue says so)', $d['dogs'], ukfd_places_url( array( 'fac[]' => 'dogs' ) ) );
	}
	$h = '';
	foreach ( $types as $t ) {
		$n  = null === $t[4] ? 'See venues' : ukfd_venues( $t[4] ); // 1.6.30 singular // null = fallback link without a count
		$h .= sprintf( '<a class="uf-type %s" href="%s">%s<span class="nm">%s</span><small>%s</small><b class="n">%s</b></a>', $t[0], esc_url( $t[5] ), ukfd_icon( $t[1] ), esc_html( $t[2] ), esc_html( $t[3] ), esc_html( $n ) );
	}
	return ukfd_render_stay_tiles( 'uf-stay-h' ) . '<section class="uf uf-wrap uf-sec"><h2>Browse by type</h2><p class="uf-sub">Venue counts from our listings</p><div class="uf-types">' . $h . '</div></section>';
}

/* ---------------- From the bank: Catch reports + Tips & tricks (1.5.76) ----------------
 * Damon 11 Oct 2026: "Catch reports need to be prominent on the homepage" + "tips and tricks also".
 * Reviews / star ratings are still UNDECIDED, so catch reports are trip notes, never scores.
 * No angler posts exist yet, so this is an honest "coming soon" panel: it says what each will cover (field
 * labels only) and never shows a catch weight, tip or venue claim that nobody sent us.
 * Shown under Browse by type via the render_block filter in functions.php (no homepage content change needed),
 * or wherever the ukfd/home-bank block is placed in the page.
 */
function ukfd_render_home_bank() {
	// Band button: Contact once that page is published, otherwise the free account sign-up (already live: saved venues).
	$contact = get_page_by_path( 'contact' );
	$reg     = get_page_by_path( 'register' );
	$cta     = '';
	$bt      = '<b>Fished one of our venues?</b> Sharing opens soon.';
	if ( $contact && 'publish' === $contact->post_status ) {
		$bt .= ' Send us your catch report or best tip in the meantime.';
		$cta = sprintf( '<a class="uf-btn green" href="%s">%sGet in touch</a>', esc_url( get_permalink( $contact ) ), ukfd_icon( 'plus' ) );
	} elseif ( $reg && 'publish' === $reg->post_status && ! is_user_logged_in() ) {
		$bt .= ' A free account already lets you save venues.';
		$cta = sprintf( '<a class="uf-btn green" href="%s">%sCreate a free account</a>', esc_url( get_permalink( $reg ) ), ukfd_icon( 'user' ) );
	}
	$panels = array(
		array(
			'cls'   => 'cr',
			'icon'  => 'carp',
			'title' => 'Catch reports',
			'lead'  => 'Trip notes from a session: the venue, the swim and what worked on the day. No star ratings, just what happened on the bank.',
			'cover' => array( array( 'pin', 'Venue and swim' ), array( 'bait', 'Bait and rig' ), array( 'river', 'Weather and conditions' ), array( 'clock', 'What you would do next time' ) ),
			'link'  => array( ukfd_places_url( array( 'species' => 'carp' ) ), 'Find a carp venue' ),
		),
		array(
			'cls'   => 'tt',
			'icon'  => 'rods',
			'title' => 'Tips & tricks',
			'lead'  => 'Practical know-how from anglers: rigs, baiting and watercraft, plus how to get the most from a first visit or a day ticket.',
			'cover' => array( array( 'rods', 'Rigs and end tackle' ), array( 'bait', 'Baiting up' ), array( 'eye', 'Watercraft and spotting fish' ), array( 'ticket', 'Day-ticket and first-visit tips' ) ),
			'link'  => array( home_url( '/guides/' ), 'Read our venue guides' ),
		),
	);
	$h = '';
	foreach ( $panels as $p ) {
		$li = '';
		foreach ( $p['cover'] as $c ) {
			$li .= '<li>' . ukfd_icon( $c[0] ) . '<span>' . esc_html( $c[1] ) . '</span><i aria-hidden="true"></i></li>';
		}
		$h .= sprintf(
			'<article class="uf-bank %1$s"><div class="uf-bh"><span class="uf-bi" aria-hidden="true">%2$s</span><div><h3>%3$s</h3><span class="uf-soonb">Coming soon</span></div></div><p class="uf-bl">%4$s</p><p class="uf-bc">What each one will cover</p><ul class="uf-bf">%5$s</ul><p class="uf-be">Nothing posted yet. The first ones will appear here.</p><a class="uf-blink" href="%6$s">%7$s ›</a></article>',
			esc_attr( $p['cls'] ), ukfd_icon( $p['icon'] ), esc_html( $p['title'] ), esc_html( $p['lead'] ), $li, esc_url( $p['link'][0] ), esc_html( $p['link'][1] )
		);
	}
	$band = '<div class="uf-bband"><p>' . $bt . '</p>' . $cta . '</div>';
	return '<section class="uf uf-wrap uf-sec uf-banks" aria-labelledby="uf-bank-h"><h2 id="uf-bank-h">From the bank</h2><p class="uf-sub">Catch reports and tips &amp; tricks from anglers. Coming soon.</p><div class="uf-bgrid">' . $h . '</div>' . $band . '</section>';
}

/* ---------------- Venues on the map (Leaflet + markercluster, loaded when scrolled near) ---------------- */
function ukfd_render_home_map() {
	$d   = ukfd_home_data();
	$L   = ukfd_links();
	$top = '';
	foreach ( array_slice( $d['counties'], 0, 4 ) as $c ) {
		$top .= sprintf( '<a href="%s"><span>%s<small>venues</small></span><b>%d</b></a>', esc_url( ukfd_county_url( $c['name'] ) ), esc_html( $c['name'] ), (int) $c['n'] );
	}
	ob_start();
	?>
<section class="uf uf-wrap uf-sec" id="map"><div class="uf-mapstrip">
	<div>
		<h2><?php echo ukfd_icon( 'map' ); ?>Venues on the map</h2>
		<p class="uf-t">Every venue with a location is on the map. Zoom in to see individual waters, then select a pin to open the venue.</p>
		<div class="uf-topc"><?php echo $top; // phpcs:ignore ?></div>
		<div class="uf-mrow"><a class="uf-btn green" href="<?php echo esc_url( $L['places'] ); ?>"><?php echo ukfd_icon( 'pin' ); ?>See all venues</a>
			<div class="uf-legend" aria-hidden="true"><span><i style="background:#f2b632"></i>under 40</span><span><i style="background:#ff9a6b"></i>40–99</span><span><i style="background:#ff6b4a"></i>100+</span></div></div>
	</div>
	<div class="uf-map" data-uf-map role="region" aria-label="Map of <?php echo (int) $d['total']; ?> venues">
		<p class="uf-map-ph">Map loads here. <a href="<?php echo esc_url( $L['places'] ); ?>">See all venues as a list</a>.</p>
	</div>
</div></section>
	<?php
	return ob_get_clean();
}

/* ---------------- Night fishing banner ---------------- */
function ukfd_render_home_night() {
	$d  = ukfd_home_data();
	$L  = ukfd_links();
	$im = UKFD_URI . '/assets/img/';
	ob_start();
	?>
<section class="uf uf-night" aria-labelledby="uf-night-h">
	<img class="uf-night-bg" src="<?php echo esc_url( $im . 'night-lake-1280.webp' ); ?>" srcset="<?php echo esc_url( $im . 'night-lake-640.webp' ); ?> 640w, <?php echo esc_url( $im . 'night-lake-1280.webp' ); ?> 1280w" sizes="100vw" width="1280" height="720" alt="" loading="lazy" decoding="async">
	<div class="uf-wrap"><div class="uf-inner">
		<h2 id="uf-night-h">Night fishing venues</h2>
		<p>Venues that allow overnight sessions</p>
		<p class="uf-cnt"><?php echo number_format_i18n( $d['night'] ); ?> venues in our listings</p>
		<a class="uf-btn-gold" href="<?php echo esc_url( $L['nightf'] ); ?>"><?php echo ukfd_icon( 'night' ); ?>Show night fishing venues</a>
	</div></div>
</section>
	<?php
	return ob_get_clean();
}

/* ---------------- Recently checked ---------------- */
function ukfd_card( $r ) {
	$r = ukfd_agg_row( $r ); // HIDE-AGGREGATORS
	list( $ic, $cls ) = ukfd_type_icon( $r );
	$rows             = ukfd_price_rows( $r );
	$kv               = '';
	foreach ( $rows as $row ) {
		$kv .= '<dt>' . esc_html( $row[0] ) . '</dt><dd>' . wp_kses( $row[1], array( 'small' => array() ) ) . '</dd>';
	}
	if ( trim( (string) $r['species'] ) !== '' ) {
		$kv .= '<dt>Species</dt><dd>' . esc_html( ukfd_species_list( $r['species'] ) ) . '</dd>';
	}
	$ci    = isset( $r['post_content'] ) ? ukfd_closure_info( $r ) : null;
	$cfull = $ci && 'full' === $ci['scope'];
	$chips = $ci ? ukfd_closure_chip( $r ) : '';
	if ( ukfd_vtype( $r ) ) {
		$chips .= '<span class="uf-chip g">' . esc_html( ukfd_vtype( $r ) ) . '</span>';
	}
	if ( ukfd_book( $r ) && ! $cfull ) {
		$chips .= '<span class="uf-chip y">' . esc_html( ukfd_book( $r ) ) . '</span>';
	}
	$nf = $cfull ? '' : trim( (string) $r['night_fishing'] );
	if ( '' !== $nf && 'unclear' !== strtolower( $nf ) ) {
		if ( 'yes' === strtolower( $nf ) ) {
			$chips .= '<span class="uf-chip n">' . ukfd_icon( 'night' ) . 'Night fishing allowed</span>';
		} elseif ( 'no' === strtolower( $nf ) ) {
			$chips .= '<span class="uf-chip">No night fishing</span>';
		} else {
			$chips .= '<span class="uf-chip n">' . ukfd_icon( 'night' ) . 'Night fishing: ' . esc_html( $nf ) . '</span>';
		}
	}
	$place = ukfd_place_line( $r );
	// 1.5.52: the recorded "info last checked" month, never post_modified; no date at all when none is recorded.
	$cd  = function_exists( 'ukfd_checked_date' ) ? ukfd_checked_date( (int) $r['ID'] ) : '';
	$chk = $cd ? '<span class="uf-upd">Checked <time datetime="' . esc_attr( substr( $cd, 0, 7 ) ) . '">' . esc_html( ukfd_month_label( $cd ) ) . '</time></span>' : '<span></span>';
	return sprintf(
		'<a class="uf-card" href="%s"><div class="uf-uh"><span class="uf-ticon %s" aria-hidden="true">%s</span><div><h3>%s</h3><p>%s</p></div></div><div class="uf-tags">%s</div><dl class="uf-kv">%s</dl><div class="uf-cf">%s<span class="uf-vlink">View venue ›</span></div></a>',
		esc_url( get_permalink( $r['ID'] ) ), $cls, ukfd_icon( $ic ), esc_html( html_entity_decode( $r['post_title'], ENT_QUOTES ) ), esc_html( $place ), $chips, $kv,
		$chk
	);
}
function ukfd_render_home_recent() {
	$d = ukfd_home_data();
	$h = '';
	foreach ( $d['recent'] as $r ) {
		$h .= ukfd_card( $r );
	}
	return '<section class="uf uf-wrap uf-sec"><h2>Recently checked</h2><p class="uf-sub">Venues whose details we most recently checked against their official website or club</p><div class="uf-cards">' . $h . '</div></section>';
}

/* ---------------- Counties and towns ---------------- */
function ukfd_render_home_places() {
	$d  = ukfd_home_data();
	$cl = '';
	foreach ( $d['counties'] as $c ) {
		$cl .= sprintf( '<li><a href="%s">%s</a> <span>%d</span></li>', esc_url( ukfd_county_url( $c['name'] ) ), esc_html( $c['name'] ), (int) $c['n'] );
	}
	$tl = '';
	foreach ( $d['towns'] as $t ) {
		$tl .= sprintf( '<li><a href="%s">%s</a>, %s <span>%d</span></li>', esc_url( ukfd_town_url( $t['name'], $t['county'] ) ), esc_html( $t['name'] ), esc_html( $t['county'] ), (int) $t['n'] );
	}
	// 1.5.55 NATIONS: the four nations first (each links to its country page).
	$nat = function_exists( 'ukfd_country_switcher' ) ? ukfd_country_switcher( '', 'Browse by country' ) : '';
	return '<section class="uf uf-wrap uf-sec"><h2>Venues by country, county and town</h2>' . $nat . '<div class="uf-places"><div><h3>Top counties</h3><ul>' . $cl . '</ul></div><div><h3>Top towns</h3><ul>' . $tl . '</ul></div></div></section>';
}
