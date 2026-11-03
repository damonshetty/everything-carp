<?php
/**
 * 1.6.62 GUIDES (Marketing Research brief items 3 and 6, TEST COPY build 2 Nov 2026).
 * [ukfd_first_lake]        "First carp lake under £10": current, dated, official day-ticket prices above £0 and up to £10
 *                          (from ukfd_cheap_data(): trout-only and hidden river venues already removed), commercial fisheries
 *                          first, plus a first-session checklist and GOV.UK rod-licence links (no licence prices written here).
 * [ukfd_hot_tubs_lodges]   Venues whose own website confirms a hot tub (hot_tub = yes + hot_tub_source) or lodges
 *                          (accommodation_types has "lodge" + an onsite_sources URL), each with its checked date.
 * Rows without a checked date or an official source URL are never shown.
 */
defined( 'ABSPATH' ) || exit;

define( 'UKFD_FIRST_MAX', 10 );

function ukfd_first_rows() {
	$out = array();
	foreach ( ukfd_cheap_data() as $cty => $vs ) {
		foreach ( $vs as $v ) {
			if ( ! $v['old'] && ! $v['ended'] && $v['price'] > 0 && $v['price'] <= UKFD_FIRST_MAX ) {
				$out[] = $v + array( 'county' => $cty );
			}
		}
	}
	usort( $out, function ( $x, $y ) {
		return array( $x['com'], $x['price'], $x['name'] ) <=> array( $y['com'], $y['price'], $y['name'] );
	} );
	return $out;
}

function ukfd_g_src( $s ) {
	foreach ( preg_split( '/[\s;,|]+/', (string) $s ) as $u ) {
		$u = rtrim( trim( $u ), '.;,()' );
		if ( preg_match( '#^https?://#', $u ) && ukfd_url_ok( $u ) ) {
			return $u;
		}
	}
	return '';
}

function ukfd_hl_rows() {
	$c = get_transient( 'ukfd_hl_v1' );
	if ( is_array( $c ) ) {
		return $c;
	}
	global $wpdb;
	$skip = array_flip( array_merge( ukfd_trout_only_ids(), ( function_exists( 'ukfd_rivers_hidden_front' ) && ukfd_rivers_hidden_front() ) ? ukfd_river_ids() : array() ) );
	$rs   = $wpdb->get_results( 'SELECT d.post_id, d.region, d.country, d.hot_tub, d.hot_tub_source, d.accommodation_types, d.onsite_sources FROM ' . ukfd_table() . " d JOIN {$wpdb->posts} p ON p.ID = d.post_id WHERE p.post_type = 'gd_place' AND p.post_status = 'publish' AND ( LOWER(d.hot_tub) = 'yes' OR d.accommodation_types LIKE '%lodge%' )", ARRAY_A ); // phpcs:ignore
	$out  = array();
	foreach ( (array) $rs as $r ) {
		$id = (int) $r['post_id'];
		if ( isset( $skip[ $id ] ) ) { continue; }
		$chk = ukfd_checked_date( $id );
		if ( ! preg_match( '/^\d{4}-\d\d-\d\d$/', $chk ) || '' === trim( (string) $r['region'] ) ) { continue; }
		$ht = 'yes' === strtolower( (string) $r['hot_tub'] ) ? ukfd_g_src( $r['hot_tub_source'] ) : '';
		$lg = false !== stripos( (string) $r['accommodation_types'], 'lodge' ) ? ukfd_g_src( $r['onsite_sources'] ) : '';
		if ( '' === $ht && '' === $lg ) { continue; }
		$out[] = array(
			'id' => $id, 'name' => get_the_title( $id ), 'url' => get_permalink( $id ), 'county' => $r['region'], 'country' => $r['country'],
			'ht' => $ht, 'lg' => $lg, 'chk' => $chk, 'com' => ukfd_is_commercial_first( $id ) ? 0 : 1,
		);
	}
	usort( $out, function ( $x, $y ) {
		return array( $x['com'], '' === $x['ht'], $x['county'], $x['name'] ) <=> array( $y['com'], '' === $y['ht'], $y['county'], $y['name'] );
	} );
	set_transient( 'ukfd_hl_v1', $out, 6 * HOUR_IN_SECONDS );
	return $out;
}

function ukfd_g_src_link( $u ) {
	return '<a href="' . esc_url( $u ) . '" rel="nofollow noopener" target="_blank">Official source (' . esc_html( ukfd_domain( $u ) ) . ')</a>';
}

add_shortcode( 'ukfd_first_lake', function () {
	$rows = ukfd_first_rows();
	$cl   = array(
		'A rod licence for every angler who needs one (see GOV.UK above), on your phone or printed.',
		'Book or check the day ticket with the fishery, and read its rules before you go (hook sizes, barbless, nets, bait bans).',
		'Rod, reel and line to suit the venue, with spare hooks, leads and hooklinks.',
		'A landing net and an unhooking mat. Many fisheries insist on both for carp.',
		'Fish-care kit if the venue asks for it, such as antiseptic for mouth wounds.',
		'Disgorger or forceps, scissors or line cutter, and a bucket for bait.',
		'Bait the venue allows. Ask what is working when you arrive.',
		'Warm and waterproof clothes, a seat or chair, food, drink and a phone charger.',
		'Take all your litter and line home.',
	);
	$h  = '<div class="uf-first"><p class="uf-chintro">Carp fisheries where the adult day ticket on the venue&rsquo;s own website is £' . UKFD_FIRST_MAX . ' or less, with the date we checked it. ' . count( $rows ) . ' venues are listed, commercial fisheries first. Prices change, so confirm with the venue before you go.</p>';
	$h .= '<p class="uf-rodline"><b>Prices are for one rod unless stated.</b></p>';
	$h .= '<h2>Rod licence</h2><p>Rod licence rules, who needs one and current prices are on GOV.UK: <a href="https://www.gov.uk/fishing-licences">Fishing licences (GOV.UK)</a> and <a href="https://www.gov.uk/fishing-licences/buy-a-fishing-licence">Buy a rod fishing licence (GOV.UK)</a>.</p>';
	$h .= '<h2>First-session checklist</h2><ul class="uf-firstcl">' . implode( '', array_map( function ( $s ) { return '<li>' . esc_html( $s ) . '</li>'; }, $cl ) ) . '</ul>';
	$h .= '<p class="uf-chmore"><a href="' . esc_url( home_url( '/learn/beginner/your-first-carp-rig/' ) ) . '">Your first carp rig</a> (free lesson)</p>';
	$h .= '<h2>Carp lakes with a day ticket of £' . UKFD_FIRST_MAX . ' or less</h2>';
	if ( ! $rows ) {
		return $h . '<p>No venues have a checked price this low yet.</p></div>';
	}
	$cc = array_count_values( wp_list_pluck( $rows, 'county' ) );
	ksort( $cc );
	$op = '';
	foreach ( $cc as $c => $n ) {
		$op .= '<option value="' . esc_attr( sanitize_title( $c ) ) . '">' . esc_html( $c . ' (' . $n . ')' ) . '</option>';
	}
	$h .= '<form class="uf-chjump" onsubmit="return false"><label for="uf-fsel">Show one county</label> <select id="uf-fsel"><option value="">Every county</option>' . $op . '</select> <span id="uf-fn" aria-live="polite"></span></form>';
	$h .= '<script>document.getElementById("uf-fsel").addEventListener("change",function(){var v=this.value,n=0;document.querySelectorAll("#uf-fl>li").forEach(function(l){l.hidden=!!v&&l.dataset.c!==v;if(!l.hidden)n++;});document.getElementById("uf-fn").textContent=v?n+" shown":"";});</script>';
	$h .= '<ol class="uf-chl" id="uf-fl">';
	foreach ( $rows as $v ) {
		$h .= '<li data-c="' . esc_attr( sanitize_title( $v['county'] ) ) . '"><a href="' . esc_url( $v['url'] ) . '">' . esc_html( $v['name'] ) . '</a> <b>' . esc_html( ukfd_gbp( $v['price'] ) ) . '</b>'
			. ( $v['rod'] && '1 rod' !== $v['rod'] ? ' <span class="uf-chrod">(' . esc_html( $v['rod'] ) . ')</span>' : '' )
			. '<span class="uf-chmeta">Adult day ticket · ' . esc_html( $v['county'] ) . ' · Checked ' . esc_html( ukfd_date( $v['chk'] ) ) . '</span><span class="uf-chmeta">' . ukfd_g_src_link( $v['src'] ) . '</span></li>';
	}
	return $h . '</ol><p class="uf-chmore"><a href="' . esc_url( home_url( '/cheapest-carp-day-tickets/' ) ) . '">Cheapest day tickets in every county</a></p></div>';
} );

/** One list (hot tubs or lodges) from ukfd_hl_rows(): $k = 'ht' or 'lg'. Only that kind's own official source is linked. */
function ukfd_hl_list_html( $k ) {
	$h = '';
	foreach ( ukfd_hl_rows() as $v ) {
		if ( '' === $v[ $k ] ) { continue; }
		$h .= '<li><a href="' . esc_url( $v['url'] ) . '">' . esc_html( $v['name'] ) . '</a>'
			. '<span class="uf-chmeta">' . esc_html( $v['county'] ) . ' · Checked ' . esc_html( ukfd_date( $v['chk'] ) ) . '</span><span class="uf-chmeta">' . ukfd_g_src_link( $v[ $k ] ) . '</span></li>';
	}
	return $h;
}
function ukfd_hl_count( $k ) {
	return count( array_filter( wp_list_pluck( ukfd_hl_rows(), $k ) ) );
}
function ukfd_hl_ids_ht() {
	return array_map( 'intval', wp_list_pluck( array_filter( ukfd_hl_rows(), function ( $v ) { return '' !== $v['ht']; } ), 'id' ) );
}
/* Under the guide list: hot-tub guide = sources for its (sourced) list + note of filter venues not confirmed; lodges guide = the 54 sourced lodges. */
add_action( 'ukfd_guide_after_list', function ( $slug, $g ) {
	if ( ! in_array( $slug, array( 'carp-fishing-hot-tubs', 'carp-fishing-lodges-cabins-cottages' ), true ) ) { return; }
	echo '<style>.uf-hl{margin-top:28px}.uf-hl li>a{color:#1d6b3a;font-weight:700;text-decoration:underline}.uf-hl .uf-chmeta a,.uf-hl .uf-chmore a,.uf-hl summary{color:#1d6b3a;font-weight:600;text-decoration:underline}.uf-hl summary{cursor:pointer;min-height:44px;display:flex;align-items:center}</style>';
	if ( 'carp-fishing-hot-tubs' === $slug ) {
		$in  = array_flip( ukfd_hl_ids_ht() );
		$old = ukfd_guide_run( array_diff_key( $g, array( 'ids_fn' => 1, 'limit' => 1 ) ) + array( 'sort' => 'az' ) );
		$nc  = array_values( array_filter( $old['ids'], function ( $id ) use ( $in ) { return ! isset( $in[ $id ] ); } ) );
		echo '<section class="uf-cheap uf-hl" id="hot-tub-confirmed"><details><summary>Where each hot tub is confirmed (venue websites and checked dates)</summary><ol class="uf-chl">' . ukfd_hl_list_html( 'ht' ) . '</ol></details>'; // phpcs:ignore
		if ( $nc ) {
			echo '<p class="uf-gnote"><b>Accommodation listed, hot tub not confirmed by the venue:</b> ' . implode( ', ', array_map( function ( $id ) { return '<a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( html_entity_decode( get_the_title( $id ), ENT_QUOTES ) ) . '</a>'; }, $nc ) ) . '. Our listing records a hot tub, but we have not found it on the venue&rsquo;s own website, so ask the venue.</p>';
		}
		echo '<p class="uf-chmore"><a href="' . esc_url( ukfd_guides_url( 'carp-fishing-lodges-cabins-cottages' ) . '#lodges-confirmed' ) . '">Carp lakes with lodges</a></p></section>';
		return;
	}
	echo '<section class="uf-cheap uf-hl" id="lodges-confirmed" aria-labelledby="uf-lgc-h"><h2 id="uf-lgc-h">Lodges confirmed on the venue&rsquo;s own website (' . (int) ukfd_hl_count( 'lg' ) . ')</h2>'
		. '<p class="uf-chintro">Each of these venues shows lodges to stay in on its own website, with the date we checked. Commercial fisheries first. Ask which lodges are open for your dates and whether fishing is included.</p>'
		. '<ol class="uf-chl">' . ukfd_hl_list_html( 'lg' ) . '</ol>' // phpcs:ignore
		. '<p class="uf-chmore"><a href="' . esc_url( ukfd_guides_url( 'carp-fishing-hot-tubs' ) ) . '">Carp fishing with hot tubs</a></p></section>';
}, 10, 2 );
add_shortcode( 'ukfd_lodges', function () {
	$n = ukfd_hl_count( 'lg' );
	return '<div class="uf-cheap uf-hl"><p class="uf-chintro">' . (int) $n . ' carp fisheries whose own website confirms lodges to stay in, with the date we checked. Commercial fisheries first. Ask the venue which lodges are open for your dates and whether fishing is included.</p>'
		. '<ol class="uf-chl">' . ukfd_hl_list_html( 'lg' ) . '</ol>'
		. '<p class="uf-chmore"><a href="' . esc_url( home_url( '/guides/carp-fishing-hot-tubs/#hot-tub-confirmed' ) ) . '">Carp fishing with hot tubs</a></p></div>';
} );
/* Old combined test page -> the hot tub guide (301, before WordPress's own old-slug redirect). */
add_action( 'template_redirect', function () {
	$p = trim( (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' ); // phpcs:ignore
	$to = array( 'carp-lakes-hot-tubs-lodges' => '/guides/carp-fishing-hot-tubs/', 'carp-lakes-with-lodges' => '/guides/carp-fishing-lodges-cabins-cottages/' );
	if ( isset( $to[ $p ] ) ) {
		wp_safe_redirect( home_url( $to[ $p ] ), 301 );
		exit;
	}
}, 0 );
/* /blog/ stays noindex and out of the sitemap until it has UKFD_BLOG_MIN published posts (pending Damon). */
if ( ! defined( 'UKFD_BLOG_MIN' ) ) { define( 'UKFD_BLOG_MIN', 3 ); }
function ukfd_is_blog_index() { // the real /blog/ page only (virtual routes such as /guides/ can also look like is_home())
	$pf = (int) get_option( 'page_for_posts' );
	return $pf && is_home() && ! is_front_page() && (int) get_queried_object_id() === $pf && ( ! function_exists( 'ukfd_guide_current' ) || ! ukfd_guide_current() );
}
function ukfd_blog_thin() {
	$c = wp_count_posts( 'post' );
	return (int) ( $c->publish ?? 0 ) < UKFD_BLOG_MIN;
}
add_filter( 'wp_robots', function ( $r ) {
	if ( ukfd_is_blog_index() && ukfd_blog_thin() ) {
		unset( $r['index'] );
		$r['noindex'] = true;
		$r['follow']  = true;
	}
	return $r;
}, 120 );
add_filter( 'wpseo_robots', function ( $s ) {
	return ( ukfd_is_blog_index() && ukfd_blog_thin() ) ? 'noindex, follow' : $s;
}, 120 );
add_filter( 'wpseo_sitemap_entry', function ( $url ) {
	$pf = (int) get_option( 'page_for_posts' );
	return ( is_array( $url ) && $pf && ukfd_blog_thin() && ! empty( $url['loc'] ) && untrailingslashit( $url['loc'] ) === untrailingslashit( get_permalink( $pf ) ) ) ? false : $url;
}, 999 );

add_filter( 'wpseo_metadesc', function ( $d ) {
	if ( '' !== trim( (string) $d ) ) { return $d; }
	if ( is_page( 'first-carp-lake-under-10' ) ) { return 'Carp lakes with a day ticket of £10 or less, from venues\' own websites with checked dates, plus a first-session checklist and rod licence links.'; }
	if ( is_page( 'for-venues' ) ) { return 'For fishery owners: how Everything Carp listings are checked against official sources and how to report a change to your venue.'; }
	if ( is_page( 'report-a-change' ) ) { return 'Tell us about a wrong price, rule or detail on an Everything Carp venue listing. We check every change against the venue\'s official source.'; }
	if ( ukfd_is_blog_index() ) { return 'Carp fishing news, venue updates and how-to articles from Everything Carp.'; }
	if ( is_page( 'for-venues' ) ) { return 'For fishery owners: how Everything Carp listings are checked against official sources and how to report a change to your venue.'; }
	if ( is_page( 'report-a-change' ) ) { return 'Tell us about a wrong price, rule or detail on an Everything Carp venue listing. We check every change against official sources.'; }
	if ( ukfd_is_blog_index() ) { return 'Carp fishing news, venue updates and how-to articles from Everything Carp.'; }
	if ( is_page( 'carp-lakes-with-lodges' ) ) { return 'UK carp fisheries whose own websites confirm lodges to stay in, with the date we checked each one.'; }
	return $d;
}, 20 );

/* r7 (REVIEW S7): /blog/ canonical. Yoast drops the canonical on noindex pages, so print one when none is printed. */
add_action( 'wp_head', function () {
	if ( ukfd_is_blog_index() ) {
		echo '<link rel="canonical" href="' . esc_url( get_permalink( (int) get_option( 'page_for_posts' ) ) ) . '" class="ukfd-canon">' . "\n";
	}
}, 2 );
add_filter( 'wpseo_canonical', function ( $c ) { return ukfd_is_blog_index() ? false : $c; }, 120 ); // ours only, never two

/* r7 (REVIEW S8): leave empty taxonomy sub-sitemaps out of the sitemap index (e.g. gd_placecategory once its noindex categories are trimmed). */
add_filter( 'wpseo_sitemap_index_links', function ( $links ) {
	if ( ! class_exists( 'WPSEO_Taxonomy_Sitemap_Provider' ) ) { return $links; }
	$p = new WPSEO_Taxonomy_Sitemap_Provider();
	return array_values( array_filter( (array) $links, function ( $l ) use ( $p ) {
		if ( ! preg_match( '#/([a-z0-9_]+)-sitemap(\d*)\.xml$#', (string) ( $l['loc'] ?? '' ), $m ) || ! taxonomy_exists( $m[1] ) ) { return true; }
		return (bool) $p->get_sitemap_links( $m[1], 1000, max( 1, (int) $m[2] ) );
	} ) );
} );
