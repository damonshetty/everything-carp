<?php
/**
 * XML sitemap (WordPress core wp-sitemap.xml, trimmed):
 *  - venues (gd_place), place categories, key pages + the /places/ archive
 *  - county/town Location Manager URLs come from GeoDirectory Location Manager (option location_sitemaps_locations)
 *  - amenity place tags listed; county listing is via Location Manager /location/ URLs
 *  - no users, no blog posts, no GD template pages, no search/filter URLs; every entry has lastmod
 *  - robots.txt gets a Sitemap: line
 * Core only serves sitemaps when the site is public (Settings > Reading). Locally (home host
 * localhost / 127.0.0.1) we enable the sitemap without changing blog_public, so production still
 * follows the normal setting. Optional preview option: ukfd_sitemap_preview=1.
 */
defined( 'ABSPATH' ) || exit;

add_filter( 'wp_sitemaps_enabled', function ( $on ) {
	if ( $on || (bool) get_option( 'ukfd_sitemap_preview' ) ) {
		return true;
	}
	$host = wp_parse_url( home_url(), PHP_URL_HOST );
	return in_array( $host, array( 'localhost', '127.0.0.1' ), true );
} );

add_filter( 'wp_sitemaps_add_provider', function ( $provider, $name ) {
	return 'users' === $name ? false : $provider;
}, 10, 2 );

add_filter( 'wp_sitemaps_post_types', function ( $types ) {
	return array_intersect_key( $types, array_flip( array( 'gd_place', 'page' ) ) );
} );

/** Key pages only: the front page and real content pages (GD template pages, add-listing, search, location are excluded). */
function ukfd_sitemap_pages() {
	$ids = array_filter( array( (int) get_option( 'page_on_front' ) ) );
	foreach ( array( 'venues', 'terms-and-conditions', 'about', 'privacy-policy', 'contact', 'disclaimer' ) as $slug ) {
		$p = get_page_by_path( $slug );
		if ( $p && 'publish' === $p->post_status ) {
			$ids[] = (int) $p->ID;
		}
	}
	return $ids ? $ids : array( 0 );
}
add_filter( 'wp_sitemaps_posts_query_args', function ( $args, $post_type ) {
	if ( 'page' === $post_type ) {
		$args['post__in'] = ukfd_sitemap_pages();
	}
	return $args;
}, 10, 2 );

add_filter( 'wp_sitemaps_taxonomies', function ( $tax ) {
	// Categories + remaining place tags (amenity tags). County listing is via Location Manager URLs.
	return array_intersect_key( $tax, array_flip( array( 'gd_placecategory', 'gd_place_tags' ) ) );
} );

/* lastmod */
add_filter( 'wp_sitemaps_posts_entry', function ( $entry, $post ) {
	$entry['lastmod'] = get_post_modified_time( 'c', true, $post );
	return $entry;
}, 10, 2 );
function ukfd_term_lastmod( $term_id, $taxonomy ) {
	global $wpdb;
	$d = $wpdb->get_var( $wpdb->prepare(
		"SELECT MAX(p.post_modified_gmt) FROM {$wpdb->posts} p JOIN {$wpdb->term_relationships} tr ON tr.object_id = p.ID JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id WHERE tt.term_id = %d AND tt.taxonomy = %s AND p.post_status = 'publish' AND p.post_type = 'gd_place'",
		$term_id, $taxonomy
	) );
	return $d ? gmdate( 'c', strtotime( $d . ' UTC' ) ) : '';
}
add_filter( 'wp_sitemaps_taxonomies_entry', function ( $entry, $term_id, $taxonomy ) {
	$lm = ukfd_term_lastmod( $term_id, $taxonomy );
	if ( $lm ) {
		$entry['lastmod'] = $lm;
	}
	return $entry;
}, 10, 3 );

/* The /places/ archive as an extra URL in the pages sitemap. */
add_filter( 'wp_sitemaps_posts_pre_url_list', function ( $list, $post_type, $page ) {
	if ( 'page' !== $post_type || 1 !== (int) $page ) {
		return $list;
	}
	remove_all_filters( 'wp_sitemaps_posts_pre_url_list' );
	$provider = wp_sitemaps_get_server()->registry->get_provider( 'posts' );
	$list     = $provider->get_url_list( 1, 'page' );
	$arch     = get_post_type_archive_link( 'gd_place' );
	if ( $arch ) {
		global $wpdb;
		$lm     = $wpdb->get_var( "SELECT MAX(post_modified_gmt) FROM {$wpdb->posts} WHERE post_type = 'gd_place' AND post_status = 'publish'" );
		$list[] = array( 'loc' => $arch, 'lastmod' => gmdate( 'c', strtotime( $lm . ' UTC' ) ) );
	}
	// Club hubs (2+ waters on one membership).
	if ( function_exists( 'ukfd_club_hub_index' ) ) {
		foreach ( array_keys( ukfd_club_hub_index() ) as $slug ) {
			$list[] = array(
				'loc'     => home_url( user_trailingslashit( 'club/' . $slug ) ),
				'lastmod' => gmdate( 'c' ),
			);
		}
	}
	// 1.5.68 GUIDES: the index and every published guide (lastmod = most recent venue check in the guide).
	if ( function_exists( 'ukfd_guides' ) && ukfd_guides() ) {
		$list[] = array( 'loc' => ukfd_guides_url(), 'lastmod' => gmdate( 'c' ) );
		foreach ( ukfd_guides() as $slug => $g ) {
			$list[] = array( 'loc' => ukfd_guides_url( $slug ), 'lastmod' => $g['checked'] ? $g['checked'] : gmdate( 'c' ) );
		}
	}
	return $list;
}, 10, 3 );

/*
 * robots.txt bot policy (1.5.66, approved by Damon 8 Oct 2026; REVIEW BEFORE LAUNCH, see launch-day-checklist.md).
 * Search engines and AI search tools that link back are explicitly allowed (admin area still excluded, because a
 * named group replaces the "User-agent: *" group for that bot). AI-training crawlers and SEO/data scrapers get
 * Disallow: /, one group per bot so simple parsers read it too. Core's "User-agent: *" group (wp-admin rules) is kept
 * as is and the Sitemap line is added by the filter below (priority 20), so it stays last.
 * This is separate from the pre-launch noindex (Settings > Reading / wp_robots meta), which is not touched here.
 * robots.txt is honour-only: real scrapers ignore it, so Cloudflare bot protection / IONOS rate limiting at launch.
 * User-agent tokens checked against the vendors' docs on 8 Oct 2026 (OpenAI, Anthropic, Perplexity, Google, Apple,
 * Meta, Semrush); recheck before launch.
 */
function ukfd_robots_allowed_bots() {
	return apply_filters( 'ukfd_robots_allowed_bots', array(
		'Googlebot', 'Bingbot', 'DuckDuckBot', 'Applebot', // search engines
		'OAI-SearchBot', 'ChatGPT-User', 'PerplexityBot', // AI search / answer tools that cite and link
	) );
}
function ukfd_robots_blocked_bots() {
	return apply_filters( 'ukfd_robots_blocked_bots', array(
		// AI model training / data collection
		'GPTBot', 'CCBot', 'ClaudeBot', 'anthropic-ai', 'Google-Extended', 'Applebot-Extended', 'Bytespider',
		'Amazonbot', 'meta-externalagent', 'FacebookBot', 'cohere-ai', 'Diffbot', 'omgili', 'ImagesiftBot',
		// SEO / backlink / data scrapers
		'AhrefsBot', 'SemrushBot', 'MJ12bot', 'DotBot', 'BLEXBot', 'DataForSeoBot', 'PetalBot',
	) );
}
add_filter( 'robots_txt', function ( $out, $public ) {
	if ( false !== strpos( $out, '# ukfd bot policy' ) ) {
		return $out;
	}
	$path = (string) wp_parse_url( site_url(), PHP_URL_PATH );
	$path = rtrim( $path, '/' );
	$txt  = "# ukfd bot policy: search engines and AI search allowed; AI training and SEO scrapers blocked.\n";
	$txt .= "# Google ranking only depends on Googlebot; Google-Extended is an AI-training control, not a search crawler.\n\n";
	// Blocked groups first: Google/Bing pick the most specific group whatever the order, but simple substring
	// parsers would otherwise read "Applebot-Extended" as "Applebot".
	$txt .= "# AI training crawlers and SEO/data scrapers: blocked\n";
	foreach ( ukfd_robots_blocked_bots() as $ua ) {
		$txt .= 'User-agent: ' . $ua . "\nDisallow: /\n\n";
	}
	$txt .= "# Search engines and AI search tools: allowed (admin excluded)\n";
	foreach ( ukfd_robots_allowed_bots() as $ua ) {
		$txt .= 'User-agent: ' . $ua . "\n";
	}
	// Specific rules first, then Allow: /, so first-match parsers agree with Google/Bing longest-match.
	$txt .= 'Allow: ' . $path . "/wp-admin/admin-ajax.php\n";
	$txt .= 'Disallow: ' . $path . "/wp-admin/\n";
	$txt .= "Allow: /\n\n";
	$txt .= "# Everyone else\n";
	return $txt . ltrim( $out );
}, 10, 2 );

/* robots.txt: reference the sitemap (core only adds it when the site is public). */
add_filter( 'robots_txt', function ( $out, $public ) {
	$line = 'Sitemap: ' . home_url( '/wp-sitemap.xml' );
	if ( false === strpos( $out, $line ) ) {
		$out = rtrim( $out ) . "\n\n" . $line . "\n";
	}
	return $out;
}, 20, 2 );
