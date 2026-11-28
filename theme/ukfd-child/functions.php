<?php
/**
 * Everything Carp – BlockStrap child theme.
 *
 * - Site header (all pages) and homepage sections are server-rendered blocks (ukfd/*).
 * - Homepage data (counts, recent venues, county/town lists, map points) comes live from
 *   published gd_place posts; see inc/data.php for the definitions.
 * - Small listing filters (?species=carp, ?ticket=day, ?town=Name) so homepage links open
 *   real GeoDirectory result pages that match the counts.
 */
defined( 'ABSPATH' ) || exit;

define( 'UKFD_VER', '1.6.69.11' ); // 1.6.69.11: 301 /places/ area hubs to /location/ in one hop, night filters stay on /location/, empty town/county chains collapse; 1.6.69.10: county night-fishing filter, View all, hide covered Not yet listed; 1.6.69.9: mobile speed pass
define( 'UKFD_DIR', get_stylesheet_directory() );
define( 'UKFD_URI', get_stylesheet_directory_uri() );

require_once UKFD_DIR . '/inc/speed.php'; // 1.5.53 SPEED: .min assets, lean pages
require_once UKFD_DIR . '/inc/hide-aggregators.php'; // HIDE-AGGREGATORS trial: Swimbooker/GoCatch off, reversible
require_once UKFD_DIR . '/inc/data.php';
require_once UKFD_DIR . '/inc/render.php';
require_once UKFD_DIR . '/inc/filter-settings.php'; // 1.5.72 FILTER-SETTINGS (Settings > Filters)
require_once UKFD_DIR . '/inc/filters.php';
require_once UKFD_DIR . '/inc/home-settings.php'; // 1.5.91 HOME-EDITABLE (Settings > Homepage, SEO plugin wins)
require_once UKFD_DIR . '/inc/seo.php';
require_once UKFD_DIR . '/inc/sitemap.php';
require_once UKFD_DIR . '/inc/indexing.php';
require_once UKFD_DIR . '/inc/listings.php';
require_once UKFD_DIR . '/inc/location.php';
require_once UKFD_DIR . '/inc/hub-redirects-166911.php'; // 1.6.69.11: /places/ area 301s, /location/ filters, one-hop empty hubs
require_once UKFD_DIR . '/inc/notes.php';
require_once UKFD_DIR . '/inc/venue.php';
require_once UKFD_DIR . '/inc/clubs.php';
require_once UKFD_DIR . '/inc/booking.php';
require_once UKFD_DIR . '/inc/weather.php'; // 1.5.60 weather box + status badges
require_once UKFD_DIR . '/inc/account.php';
require_once UKFD_DIR . '/inc/reports.php';
require_once UKFD_DIR . '/inc/search.php';
require_once UKFD_DIR . '/inc/club-search.php';
require_once UKFD_DIR . '/inc/search-plus.php'; // 1.5.48 SEARCH-UPGRADE
require_once UKFD_DIR . '/inc/plain-search-1670.php'; // 1.6.70 PLAIN-SEARCH (price cap, chips, "Didn't understand")
require_once UKFD_DIR . '/inc/night-parity-1670.php'; // 1.6.70 NIGHT-PARITY (the night-fishing tag page uses the same rule as ?night=yes)
require_once UKFD_DIR . '/inc/nearby-towns.php'; // 1.6.0 NEARBY-TOWNS (nearby_towns field in search + venue page)
require_once UKFD_DIR . '/inc/near.php'; // 1.5.70 NEAR-NI (typed towns in the location box, all nations)
require_once UKFD_DIR . '/inc/site-search.php'; // 1.5.92 SITE-SEARCH (/?s= venues first, then pages and posts)
require_once UKFD_DIR . '/inc/venue-tools.php'; // 1.5.51 VENUE-FEATURES (last checked, save, compare, share, directions)
require_once UKFD_DIR . '/inc/privacy.php';
require_once UKFD_DIR . '/inc/favicon.php';
require_once UKFD_DIR . '/inc/ai-search.php'; // 1.5.67 AI-SEARCH (summary, location FAQ, Open Graph, /llms.txt)
require_once UKFD_DIR . '/inc/guides.php'; // 1.5.68 GUIDES (factual /guides/ lists)
require_once UKFD_DIR . '/inc/guide-filters.php'; // 1.6.1 GUIDE-FILTERS (filter panel + counted chips on the stay guides)
require_once UKFD_DIR . '/inc/venue-list.php'; // 1.5.81 [venue_list] shortcode
require_once UKFD_DIR . '/inc/venue-growth.php'; // feat/venue-growth-1102: badge generator, /for-venues/ + booking interest (DB only), report mail-off option, tick switch
require_once UKFD_DIR . '/inc/claims.php'; // 1.5.85 CLAIMS (manual approval; 1.5.84 'Edit your listing' rewrite removed)
require_once UKFD_DIR . '/inc/cheapest.php'; // ideas-1101 cheapest day tickets by county (test copy)
require_once UKFD_DIR . '/inc/newsletter.php'; // 1.5.81 NEWSLETTER (double opt-in, SMTP settings)
require_once UKFD_DIR . '/inc/patterns.php'; // 1.5.86 PAGE-SECTIONS (Everything Carp block patterns)
require_once UKFD_DIR . '/inc/redesign.php'; // 1.5.88 DAN-REDESIGN (new homepage, /venues/, main menu, contact form)
require_once UKFD_DIR . '/inc/specimen.php'; // 1.6.10 SPECIMEN-30 (homepage block + Specimen Lakes list)
require_once UKFD_DIR . '/inc/lake-exclusive.php'; // 1.6.11 LAKE-EXCLUSIVE (tag, ?lx=yes filter + chip, venue line, thin tag+location noindex)
require_once UKFD_DIR . '/inc/winter.php'; // 1.6.12 WINTER (Winter box on the venue page from winter_* fields)
require_once UKFD_DIR . '/inc/consent-mode.php'; // 1.6.69.2: Google Analytics loads without Accept, except an earlier Decline or Do Not Track / Global Privacy Control
require_once UKFD_DIR . '/inc/trout-1629.php'; // 1.6.29 TROUT-ONLY (Settings > Everything Carp: Hide trout-only fisheries, default on)
require_once UKFD_DIR . '/inc/river-toggle.php'; // 1.6.17 RIVER-TOGGLE (Settings > Everything Carp: Show river venues, default on)
require_once UKFD_DIR . '/inc/admin-fields.php'; // 1.5.94 ADMIN-FIELDS (price pattern slashes, street not required in wp-admin)
require_once UKFD_DIR . '/inc/legal-date.php'; // 1.5.96 LEGAL-DATE (automatic Last updated on legal pages)
require_once UKFD_DIR . '/inc/nearby-1625.php'; // 1.6.25 NEARBY ("Near {Town}" on town pages)
require_once UKFD_DIR . '/inc/index-1631.php'; // 1.6.31 INDEX (/location/ canonical + sitemaps, combo noindex, homepage counties, empty topic pages out of sitemap)
require_once UKFD_DIR . '/inc/seo-1632.php'; // 1.6.32 SEO (same-name town twins noindex, /venues/ venue-type links, thin category pages out of sitemap)
require_once UKFD_DIR . '/inc/seo-1642.php'; // 1.6.42 SEO (GSC audit: paging, town links, near-duplicate towns, sort canonicals, utility nofollow)
require_once UKFD_DIR . '/inc/seo-1643.php'; // 1.6.43 SEO: filtered /places/ URLs noindex,follow + clean canonical
require_once UKFD_DIR . '/inc/seo-1645.php'; // 1.6.45: river category noindex, canonical to the river guide
require_once UKFD_DIR . '/inc/thin-1618.php'; // 1.6.18 THIN-PAGES (town / town combo pages under 2 venues: noindex,follow + out of sitemaps)
require_once UKFD_DIR . '/inc/seo-1618.php'; // 1.6.18 SEO audit fixes (guides canonical, one description/robots/graph, og:image, short titles)
require_once UKFD_DIR . '/inc/seo-1621.php'; // 1.6.21 breadcrumbs (town level only when indexable, one BreadcrumbList) + automatic venue photo alt
require_once UKFD_DIR . '/inc/freshness.php'; // 1.6.22 FRESHNESS + INDEXNOW (lastmod only on real venue changes; IndexNow off by default)
require_once UKFD_DIR . '/inc/editor-title.php'; // 1.6.22 EDITOR-TITLE (venue editor shows the title the page really sends)
require_once UKFD_DIR . '/inc/seo-caps.php'; // 1.6.3 SEO-CAPS (title 60 / description 150 caps, missing self-canonicals)
require_once UKFD_DIR . '/inc/bounce-1634.php'; // 1.6.34 BOUNCE (next-step + similar venues, empty search state)
require_once UKFD_DIR . '/inc/save-1637.php'; // 1.6.37 SAVE (account saves in GeoDirectory favourites, sign-up prompt, newsletter boxes)
require_once UKFD_DIR . '/inc/quiz-1638.php'; // 1.6.38 QUIZ (quizzes hub + 3 free quizzes + members' bonus, tracking, Tools > Quiz stats)
require_once UKFD_DIR . '/inc/access-lines.php'; // 1.6.41 ACCESS: short access lines replace the long 'Finding the venue' directions
require_once UKFD_DIR . '/inc/bounce-1639.php'; // 1.6.39 BOUNCE mockup (venue Nearby strip + next steps, category quick picks, empty trout-only areas 301, outbound click counter off by default)
require_once UKFD_DIR . '/inc/games-1648.php'; // 1.6.48 GAMES (/games/ hub + Daily Weigh-In; device-only streaks, no data collection)
require_once UKFD_DIR . '/inc/learn-1650.php'; // 1.6.50 LEARN (/learn/ lessons; device progress, account sync for signed-in users)
require_once UKFD_DIR . '/inc/trip-planner.php'; // TRIAL trip planner (test copy only; Damon to review)
require_once UKFD_DIR . '/inc/sitemap-1653.php'; // 1.6.53 theme-built pages (Learn, Games) in a Yoast sitemap
require_once UKFD_DIR . '/inc/ia-vpages-1647.php'; // 1.6.47 IA: guides/quizzes/club pages tracked as their own pages, not as Blog
require_once UKFD_DIR . '/inc/privacy-1633.php'; // 1.6.33 PRIVACY (geodir/v2 + users REST locked for the public, no author enumeration, personal mobiles/emails replaced on public pages + REST)
require_once UKFD_DIR . '/inc/quick-wins.php'; // quick-wins: one title separator (|) site-wide
require_once UKFD_DIR . '/inc/forms-1657.php'; // 1.6.57 review moderation notice, styled password reset page, friendly names in emails, random usernames
require_once UKFD_DIR . '/inc/county-hubs-1102.php'; // 1.6.61 COUNTY-HUBS (test copy)
require_once UKFD_DIR . '/inc/fresh-report-1102.php'; // 1.6.61 FRESH-REPORT (report only)
require_once UKFD_DIR . '/inc/sitemap-check-1102.php'; // 1.6.61 SITEMAP-CHECK (report only)
require_once UKFD_DIR . '/inc/link-crawl-1102.php'; // 1.6.61 LINK-CRAWL (report only)
require_once UKFD_DIR . '/inc/guides-1102.php'; // 1.6.62 GUIDES
require_once UKFD_DIR . '/inc/prelive-check.php'; // release 1.6.62: wp ukfd prelive-check (TBC placeholders)
require_once UKFD_DIR . '/inc/ilinks-16695.php'; // 1.6.69.5 INTERNAL LINKS (county A-Z lists, page N of M, indexable counts, guide/county links, neighbours, towns, Venues crumb, popular block, sitemap lastmod)
require_once UKFD_DIR . '/inc/tips-16693.php'; // 1.6.69.3 TIPS FROM THE BANK (+ 1.6.69.4 prominence: jump link + teaser under Key facts)
require_once UKFD_DIR . '/inc/head-css-1665.php'; // 1.6.65 HEAD-CSS (inline head <style> runs -> cached hashed files)

/** Icon helper: inline SVG from inc/icons.php */
function ukfd_icon( $name ) {
	static $icons = null;
	if ( null === $icons ) {
		$icons = include UKFD_DIR . '/inc/icons.php';
	}
	return isset( $icons[ $name ] ) ? $icons[ $name ] : '';
}

/** Styles and scripts */
add_action( 'wp_enqueue_scripts', function () {
	list( $cu, $cv ) = ukfd_asset( 'assets/css/ukfd.css' );
	wp_enqueue_style( 'ukfd', $cu, array(), $cv );
	ukfd_enqueue_js( 'ukfd', 'assets/js/ukfd.js' );
	wp_localize_script( 'ukfd', 'UKFD', array(
		'searchUrl' => ukfd_search_url(),
		'pointsUrl' => rest_url( 'ukfd/v1/points' ),
		'countUrl'  => rest_url( 'ukfd/v1/count' ),
		'vendor'    => UKFD_URI . '/assets/vendor/',
		'ver'       => UKFD_VER,
		'saved'     => home_url( '/saved/' ),   // 1.5.51
		'compare'   => home_url( '/compare/' ), // 1.5.51
	) );
}, 20 );

/** Preload the two fonts and, on the homepage, the hero image */
add_action( 'wp_head', function () {
	// listings.js (deferred) hides the no-JS "Apply" button; flag JS before first paint so the filter pills don't shift (CLS).
	// 1.5.51: on every page, so the Save / Compare buttons (JavaScript only) show without a jump.
	echo "<script>document.documentElement.classList.add('uf-js')</script>\n";
	// 1.5.53: tried preloading only Nunito, but Baloo 2 (every page's H1) then swapped in late and moved the layout
	// (Lighthouse CLS 0.05 on venue pages). Both files are small Latin subsets (38 KB + 16 KB), so both stay preloaded.
	foreach ( array( 'nunito-400-900.woff2', 'baloo2-800.woff2' ) as $f ) {
		printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( UKFD_URI . '/assets/fonts/' . $f ) );
	}
	$u = UKFD_URI . '/assets/img/';
	if ( is_front_page() ) { // 1.5.88: new photo hero
		printf( '<link rel="preload" as="image" media="(max-width: 760px)" imagesrcset="%1$shome-hero-m-480.webp?v=%2$s 480w, %1$shome-hero-m-800.webp?v=%2$s 800w" imagesizes="100vw" fetchpriority="high">' . "\n", esc_url( $u ), esc_attr( rawurlencode( UKFD_VER ) ) ); // 1.6.20: ?v= so caches pick up a new photo at once
		printf( '<link rel="preload" as="image" media="(min-width: 761px)" imagesrcset="%1$shome-hero-960.webp?v=%2$s 960w, %1$shome-hero-1280.webp?v=%2$s 1280w, %1$shome-hero-1920.webp?v=%2$s 1920w" imagesizes="100vw" fetchpriority="high">' . "\n", esc_url( $u ), esc_attr( rawurlencode( UKFD_VER ) ) );
	} elseif ( ukfd_is_venues_page() ) { // the old homepage hero, now on /venues/
		printf( '<link rel="preload" as="image" media="(max-width: 760px)" imagesrcset="%1$shero-m-480.webp 480w, %1$shero-m-800.webp 800w" imagesizes="100vw" fetchpriority="high">' . "\n", esc_url( $u ) );
		printf( '<link rel="preload" as="image" media="(min-width: 761px)" imagesrcset="%1$shero-day-960.webp 960w, %1$shero-day-1280.webp 1280w" imagesizes="max(108vw, 1382px)" fetchpriority="high">' . "\n", esc_url( $u ) );
	}
}, 2 );

/** Server-rendered blocks (header, footer, homepage sections) */
add_action( 'init', function () {
	$blocks = array(
		'site-header' => 'ukfd_render_header',
		'site-footer' => 'ukfd_render_footer',
		'home-hero'   => 'ukfd_render_home_hero',
		'home-types'  => 'ukfd_render_home_types',
		'home-bank'   => 'ukfd_render_home_bank', // 1.5.76 Catch reports + Tips & tricks
		'home-map'    => 'ukfd_render_home_map',
		'home-night'  => 'ukfd_render_home_night',
		'home-recent' => 'ukfd_render_home_recent',
		'home-places' => 'ukfd_render_home_places',
		'listings'    => 'ukfd_render_listings',
		'location'    => 'ukfd_render_location',
		'venue'       => 'ukfd_render_venue',
	);
	foreach ( $blocks as $name => $cb ) {
		register_block_type( 'ukfd/' . $name, array(
			'render_callback' => function () use ( $cb ) { return call_user_func( $cb ); },
			'supports'        => array( 'html' => false ),
		) );
	}
} );

/* 1.5.88 (Dan): the From the bank section is no longer added under Browse by type (catch reports and tips are now their own pages in the main menu). ukfd_render_home_bank() stays for anyone who places the block. */

/** Editor: show the server-rendered output instead of "unsupported block" */
add_action( 'enqueue_block_editor_assets', function () {
	wp_enqueue_script( 'ukfd-editor', UKFD_URI . '/assets/js/editor.js', array( 'wp-blocks', 'wp-element', 'wp-server-side-render' ), UKFD_VER, true );
} );

/** REST: all venue map points (cached) */
add_action( 'rest_api_init', function () {
	register_rest_route( 'ukfd/v1', '/points', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function ( $req ) {
			// Same filters as the listing pages (?species, ticket, night, fac[], type, town, county), plus term, lat/lon/dist.
			$r = new WP_REST_Response( ukfd_map_points_filtered( $req ) );
			$r->header( 'Cache-Control', 'public, max-age=3600' );
			return $r;
		},
	) );
	register_rest_route( 'ukfd/v1', '/count', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function ( $req ) {
			$r = new WP_REST_Response( array( 'n' => ukfd_filtered_count( $req ) ) );
			$r->header( 'Cache-Control', 'public, max-age=600' );
			return $r;
		},
	) );
} );

/** Clear cached homepage data when a venue changes */
foreach ( array( 'save_post_gd_place', 'deleted_post', 'trashed_post', 'untrashed_post' ) as $hook ) {
	add_action( $hook, 'ukfd_flush_cache' );
}

/** Hide the empty "Uncategorized" venue category on the front end */
add_filter( 'get_terms_args', function ( $args, $taxonomies ) {
	static $busy = false;
	if ( $busy || is_admin() || ! in_array( 'gd_placecategory', (array) $taxonomies, true ) ) {
		return $args;
	}
	$busy = true; // get_term_by() runs get_terms() again; avoid recursion
	$u    = get_term_by( 'slug', 'uncategorized', 'gd_placecategory' );
	$busy = false;
	if ( $u && empty( $args['include'] ) ) {
		$ex              = $args['exclude'] ?? array();
		$ex              = is_array( $ex ) ? $ex : wp_parse_id_list( $ex );
		$args['exclude'] = array_merge( $ex, array( (int) $u->term_id ) );
	}
	return $args;
}, 10, 2 );

/**
 * Front-end trimming (review fixes, v1.4.0):
 * - Font Awesome CDN stylesheet is not loaded on the front end; the few GeoDirectory icons it drew
 *   (review stars, clock, spinner, ellipsis, info) are inline-SVG CSS masks in ukfd.css (self-hosted subset).
 * - WordPress emoji script/styles removed (the site uses no emoji images).
 * - jquery-migrate dropped on the front end (GeoDirectory and Bootstrap scripts run without it; checked in headless Chrome).
 */
add_action( 'wp_enqueue_scripts', function () {
	wp_dequeue_style( 'font-awesome' );
	wp_deregister_style( 'font-awesome' );
}, 9999 );
add_action( 'wp_print_styles', function () {
	if ( ! is_admin() ) {
		wp_dequeue_style( 'font-awesome' );
	}
}, 9999 );
add_filter( 'wp_resource_hints', function ( $urls, $type ) {
	if ( 'dns-prefetch' === $type && ! is_admin() ) {
		$urls = array_values( array_filter( $urls, function ( $u ) { return false === strpos( is_array( $u ) ? ( $u['href'] ?? '' ) : $u, 'fontawesome' ); } ) );
	}
	return $urls;
}, 10, 2 );
add_action( 'init', function () {
	/* Drop unused discovery / feed / shortlink tags (REST API stays enabled). */
	remove_action( 'wp_head', 'feed_links', 2 );
	remove_action( 'wp_head', 'feed_links_extra', 3 );
	remove_action( 'wp_head', 'rsd_link' );
	remove_action( 'wp_head', 'wlwmanifest_link' );
	remove_action( 'wp_head', 'wp_shortlink_wp_head' );
	remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
	remove_action( 'wp_head', 'rest_output_link_wp_head' );
	remove_action( 'template_redirect', 'rest_output_link_header', 11 );
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
	remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
	remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
	add_filter( 'emoji_svg_url', '__return_false' );
} );
add_action( 'wp_default_scripts', function ( $scripts ) {
	if ( ! is_admin() && isset( $scripts->registered['jquery'] ) ) {
		$scripts->registered['jquery']->deps = array_diff( $scripts->registered['jquery']->deps, array( 'jquery-migrate' ) );
	}
} );

/* 1.6.18 SEO: the review form title is not a section heading ("Leave a review Cancel reply" was an h3). */
add_filter( 'comment_form_defaults', function ( $d ) {
	$d['title_reply_before'] = '<p id="reply-title" class="comment-reply-title h5">';
	$d['title_reply_after']  = '</p>';
	return $d;
}, 99 );

/** Sentence case for GeoDirectory's review headings/buttons (plugin strings, changed on output only). */
add_filter( 'gettext', function ( $t, $text, $domain ) {
	if ( is_admin() || 'geodirectory' !== $domain ) {
		return $t;
	}
	$map = array( 'Leave a Review.' => 'Leave a review', 'Leave a Reply' => 'Leave a reply', 'Post Review' => 'Post review', 'Leave a Review' => 'Leave a review' );
	return $map[ $text ] ?? $t;
}, 10, 3 );
