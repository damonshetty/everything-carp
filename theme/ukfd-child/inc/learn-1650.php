<?php
/**
 * 1.6.50 LEARN (test copy only until Damon says yes).
 * /learn/ hub, /learn/{level}/, /learn/{level}/{lesson}/. All 19 lessons built (1.6.51); outline renderer kept for any future lesson without a body.
 * Logged out: progress in localStorage only. Signed in (18+ accounts): progress saved to user meta 'ukfd_learn'
 * via POST /wp-json/ukfd/v1/learn (cookie auth + wp_rest nonce, current user only, validated small data).
 * The certificate name is typed on the device and NEVER sent to or stored on the server (Damon's rule). Certificates are drawn on the device.
 */
defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/learn-data-1650.php';
require_once __DIR__ . '/learn-lessons-1651.php';
/* Angler tips hidden for 1.6.52 (as instructed 2026-10-30; the 3 tips approved 27 Oct are hidden too while the new lessons' tips await sign-off). */
defined( 'UKFD_LEARN_TIPS' ) || define( 'UKFD_LEARN_TIPS', false );
function ukfd_learn_built_count( $l ) { $n = 0; foreach ( $l['lessons'] as $s => $x ) { $n += empty( $x['built'] ) ? 0 : 1; } return $n; }

function ukfd_learn_url( $level = '', $lesson = '' ) { return home_url( '/learn/' . ( $level ? $level . '/' : '' ) . ( $lesson ? $lesson . '/' : '' ) ); }
function ukfd_learn_slugs() { $o = array(); foreach ( ukfd_learn_levels() as $lk => $l ) { foreach ( $l['lessons'] as $s => $x ) { $o[ $s ] = $lk; } } return $o; }
function ukfd_learn_cur() {
	$lv = (string) get_query_var( 'ukfd_learn' ); $ls = (string) get_query_var( 'ukfd_lesson' );
	if ( 'index' === $lv ) { return array( 'index', '' ); }
	$L = ukfd_learn_levels();
	if ( ! isset( $L[ $lv ] ) ) { return null; }
	if ( '' === $ls ) { return array( $lv, '' ); }
	return isset( $L[ $lv ]['lessons'][ $ls ] ) ? array( $lv, $ls ) : null;
}

add_action( 'init', function () {
	add_rewrite_rule( '^learn/?$', 'index.php?ukfd_learn=index', 'top' );
	add_rewrite_rule( '^learn/([a-z]+)/?$', 'index.php?ukfd_learn=$matches[1]', 'top' );
	add_rewrite_rule( '^learn/([a-z]+)/([a-z0-9-]+)/?$', 'index.php?ukfd_learn=$matches[1]&ukfd_lesson=$matches[2]', 'top' );
}, 20 );
add_action( 'wp_loaded', function () { $r = get_option( 'rewrite_rules' ); if ( is_array( $r ) && ! isset( $r['^learn/?$'] ) ) { flush_rewrite_rules( false ); } } );
add_filter( 'query_vars', function ( $v ) { $v[] = 'ukfd_learn'; $v[] = 'ukfd_lesson'; return $v; } );
add_filter( 'ukfd_lean_js', function ( $l ) { return $l || '' !== (string) get_query_var( 'ukfd_learn' ); } );

function ukfd_learn_title( $c ) {
	$L = ukfd_learn_levels();
	if ( 'index' === $c[0] ) { $t = 'Learn Carp Fishing: Free Lessons'; }
	elseif ( '' === $c[1] ) { $t = $L[ $c[0] ]['seo']; }
	else { $t = $L[ $c[0] ]['lessons'][ $c[1] ][0]; }
	$full = $t . ' | ' . ukfd_site_name();
	return mb_strlen( $full ) < 60 ? $full : $t;
}
function ukfd_learn_desc( $c ) {
	$L = ukfd_learn_levels();
	if ( 'index' === $c[0] ) { return 'Free interactive carp fishing lessons for beginner, moderate and advanced anglers. Short lessons, quick checks and badges. No sign-up.'; }
	if ( '' === $c[1] ) { return $L[ $c[0] ]['intro']; }
	$b = ukfd_learn_lesson_body( $c[1] );
	return ( $b && ! empty( $b['desc'] ) ) ? $b['desc'] : $L[ $c[0] ]['lessons'][ $c[1] ][1];
}

/* ---------- Storage (signed-in users) ---------- */
function ukfd_learn_clean( $in ) {
	$out = array( 'v' => 1, 'l' => array() );
	$slugs = ukfd_learn_slugs();
	if ( is_array( $in['l'] ?? null ) ) {
		foreach ( $in['l'] as $s => $r ) {
			if ( ! isset( $slugs[ $s ] ) || ! is_array( $r ) || null === ukfd_learn_lesson_body( $s ) ) { continue; }
			$sc = max( 0, min( 3, (int) ( $r['s'] ?? 0 ) ) ); $t = max( 0, min( time() + 86400, (int) ( $r['t'] ?? 0 ) ) );
			$out['l'][ $s ] = array( 's' => $sc, 't' => $t );
		}
	}
	return $out;
}
function ukfd_learn_get( $uid ) { $d = get_user_meta( $uid, 'ukfd_learn', true ); return is_array( $d ) ? $d : array( 'v' => 1, 'l' => array() ); }
function ukfd_learn_merge( $a, $b ) {
	foreach ( $b['l'] as $s => $r ) {
		if ( ! isset( $a['l'][ $s ] ) || $r['s'] > $a['l'][ $s ]['s'] ) { $a['l'][ $s ] = $r; }
	}
	return $a;
}
add_action( 'rest_api_init', function () {
	register_rest_route( 'ukfd/v1', '/learn', array(
		array( 'methods' => 'GET', 'permission_callback' => 'is_user_logged_in', 'callback' => function () { return ukfd_learn_get( get_current_user_id() ); } ),
		array( 'methods' => 'POST', 'permission_callback' => 'is_user_logged_in', 'callback' => function ( WP_REST_Request $r ) {
			$raw = $r->get_body();
			if ( strlen( $raw ) > 4096 ) { return new WP_Error( 'too_big', 'Too much data', array( 'status' => 413 ) ); }
			$in  = json_decode( $raw, true );
			if ( ! is_array( $in ) ) { return new WP_Error( 'bad', 'Bad data', array( 'status' => 400 ) ); }
			$uid = get_current_user_id();
			$cur = ukfd_learn_clean( ukfd_learn_get( $uid ) );
			$new = ukfd_learn_clean( $in );
			$m   = ukfd_learn_merge( $cur, $new );
			update_user_meta( $uid, 'ukfd_learn', $m );
			return $m;
		} ),
	) );
} );
/* wp_rest nonce is checked by core cookie auth: without a valid X-WP-Nonce the request is treated as logged out → 401. */

function ukfd_learn_js_cfg() {
	$c = array( 'base' => ukfd_learn_url(), 'site' => ukfd_site_name(), 'levels' => array() );
	foreach ( ukfd_learn_levels() as $lk => $l ) {
		$ls = array(); foreach ( $l['lessons'] as $s => $x ) { $ls[ $s ] = array( 't' => $x[0], 'b' => ! empty( $x['built'] ) ); }
		$c['levels'][ $lk ] = array( 't' => $l['title'], 'badge' => $l['badge'], 'lessons' => $ls );
	}
	if ( is_user_logged_in() ) { $c['rest'] = esc_url_raw( rest_url( 'ukfd/v1/learn' ) ); $c['nonce'] = wp_create_nonce( 'wp_rest' ); }
	return $c;
}
function ukfd_learn_enqueue() {
	list( $u, $v ) = ukfd_asset( 'assets/css/learn.css' );
	wp_enqueue_style( 'ukfd-learn', $u, array( 'ukfd' ), $v );
	ukfd_enqueue_js( 'ukfd-learn', 'assets/js/learn.js', array() );
	wp_localize_script( 'ukfd-learn', 'UKFDLEARN', ukfd_learn_js_cfg() );
}

add_action( 'wp', function () {
	if ( function_exists( 'ukfd_is_acct_page' ) && ukfd_is_acct_page( 'account' ) && is_user_logged_in() ) { add_action( 'wp_enqueue_scripts', 'ukfd_learn_enqueue', 30 ); }
	if ( '' === (string) get_query_var( 'ukfd_learn' ) ) { return; }
	$c = ukfd_learn_cur();
	if ( ! $c ) { return; }
	add_filter( 'ukfd_gtag_consent_gate', '__return_false' );
	foreach ( array( 'analytics-4', 'analytics', 'tagmanager', 'adsense', 'ads' ) as $m ) { add_filter( 'googlesitekit_' . $m . '_tag_blocked', '__return_true' ); }
	add_action( 'wp_enqueue_scripts', function () { wp_dequeue_script( 'google_gtagjs' ); wp_deregister_script( 'google_gtagjs' ); }, 9999 );
	add_filter( 'pre_get_document_title', function () use ( $c ) { return ukfd_learn_title( $c ); }, 2000 );
	add_filter( 'wpseo_title', function () use ( $c ) { return ukfd_learn_title( $c ); }, 100 );
	foreach ( array( 'wpseo_canonical', 'wpseo_metadesc', 'wpseo_json_ld_output' ) as $f ) { add_filter( $f, '__return_false', 100 ); }
	remove_action( 'wp_head', 'blockstrap_default_meta_description' );
	add_action( 'wp_head', function () use ( $c ) {
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( ukfd_learn_desc( $c ) ) );
		printf( '<link rel="canonical" href="%s">' . "\n", esc_url( 'index' === $c[0] ? ukfd_learn_url() : ukfd_learn_url( $c[0], $c[1] ) ) );
		echo '<script type="application/ld+json">' . wp_json_encode( ukfd_learn_schema( $c ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n"; // phpcs:ignore
	}, 3 );
	add_action( 'wp_enqueue_scripts', 'ukfd_learn_enqueue', 30 );
	if ( $c[1] && null === ukfd_learn_lesson_body( $c[1] ) ) { // outlines stay out of the index until written (reviewer SHOULD-6)
		add_filter( 'wp_robots', function () { return array( 'noindex' => true, 'follow' => true ); }, 9999 );
	}
} );

function ukfd_learn_schema( $c ) {
	$L = ukfd_learn_levels(); $org = array( '@type' => 'Organization', 'name' => ukfd_site_name(), 'sameAs' => home_url( '/' ) );
	$crumbs = array( array( 'Home', home_url( '/' ) ), array( 'Learn', ukfd_learn_url() ) );
	if ( 'index' !== $c[0] ) { $crumbs[] = array( $L[ $c[0] ]['title'], ukfd_learn_url( $c[0] ) ); }
	if ( $c[1] ) { $crumbs[] = array( $L[ $c[0] ]['lessons'][ $c[1] ][0], ukfd_learn_url( $c[0], $c[1] ) ); }
	$g = array( array( '@type' => 'BreadcrumbList', 'itemListElement' => array_map( function ( $x, $i ) { return array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => $x[0], 'item' => $x[1] ); }, $crumbs, array_keys( $crumbs ) ) ) );
	if ( 'index' === $c[0] ) {
		$items = array(); $i = 1;
		foreach ( $L as $lk => $l ) { $items[] = array( '@type' => 'ListItem', 'position' => $i++, 'url' => ukfd_learn_url( $lk ) ); }
		$g[] = array( '@type' => 'ItemList', 'itemListElement' => $items );
	} elseif ( '' === $c[1] ) {
		$l = $L[ $c[0] ];
		$g[] = array( '@type' => 'Course', 'name' => $l['seo'], 'description' => $l['intro'], 'provider' => $org, 'url' => ukfd_learn_url( $c[0] ), 'inLanguage' => 'en-GB', 'isAccessibleForFree' => true,
			'educationalLevel' => $l['title'], 'offers' => array( '@type' => 'Offer', 'category' => 'Free', 'price' => 0, 'priceCurrency' => 'GBP' ),
			'hasCourseInstance' => array( '@type' => 'CourseInstance', 'courseMode' => 'Online', 'courseWorkload' => 'PT' . ( 5 * count( $l['lessons'] ) ) . 'M' ),
			'syllabusSections' => array_values( array_map( function ( $x ) { return array( '@type' => 'Syllabus', 'name' => $x[0], 'description' => $x[1] ); }, $l['lessons'] ) ) );
	} else {
		$g[] = array( '@type' => 'LearningResource', 'name' => $L[ $c[0] ]['lessons'][ $c[1] ][0], 'description' => ukfd_learn_desc( $c ), 'learningResourceType' => 'Lesson', 'educationalLevel' => $L[ $c[0] ]['title'], 'isAccessibleForFree' => true, 'inLanguage' => 'en-GB', 'isPartOf' => array( '@type' => 'Course', 'name' => $L[ $c[0] ]['seo'], 'url' => ukfd_learn_url( $c[0] ) ), 'provider' => $org );
	}
	return array( '@context' => 'https://schema.org', '@graph' => $g );
}

add_action( 'template_redirect', function () {
	if ( '' === (string) get_query_var( 'ukfd_learn' ) ) { return; }
	$c = ukfd_learn_cur();
	if ( ! $c ) { global $wp_query; $wp_query->set_404(); status_header( 404 ); nocache_headers(); include get_query_template( '404' ); exit; }
	status_header( 200 );
	$html = 'index' === $c[0] ? ukfd_learn_render_hub() : ( '' === $c[1] ? ukfd_learn_render_level( $c[0] ) : ukfd_learn_render_lesson( $c[0], $c[1] ) );
	$out  = do_blocks( '<!-- wp:template-part {"slug":"header","tagName":"header","className":"site-header uf-site-header"} /-->' );
	$out .= '<main class="wp-block-group uf-main" id="main">' . $html . '</main>' . do_blocks( '<!-- wp:ukfd/site-footer /-->' );
	echo '<!DOCTYPE html><html ' . get_language_attributes() . '><head><meta charset="' . esc_attr( get_bloginfo( 'charset' ) ) . '"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . esc_html( wp_get_document_title() ) . '</title>'; // phpcs:ignore
	wp_head();
	echo '</head><body class="' . esc_attr( implode( ' ', get_body_class( 'uf-listing-body uf-learn-body' ) ) ) . '">';
	wp_body_open(); echo $out; wp_footer(); // phpcs:ignore
	echo '</body></html>'; exit;
}, 5 );

/* ---------- Rendering ---------- */
function ukfd_learn_crumbs( $c ) {
	$L = ukfd_learn_levels();
	$h = '<nav class="uf-crumb" aria-label="Breadcrumb"><a href="' . esc_url( home_url( '/' ) ) . '">Home</a> › ';
	if ( 'index' === $c[0] ) { return $h . '<span aria-current="page">Learn</span></nav>'; }
	$h .= '<a href="' . esc_url( ukfd_learn_url() ) . '">Learn</a> › ';
	if ( ! $c[1] ) { return $h . '<span aria-current="page">' . esc_html( $L[ $c[0] ]['title'] ) . '</span></nav>'; }
	return $h . '<a href="' . esc_url( ukfd_learn_url( $c[0] ) ) . '">' . esc_html( $L[ $c[0] ]['title'] ) . '</a> › <span aria-current="page">' . esc_html( $L[ $c[0] ]['lessons'][ $c[1] ][0] ) . '</span></nav>';
}
function ukfd_learn_lesson_list( $lk, $l ) {
	$h = '<ol class="uf-ln-list">';
	foreach ( $l['lessons'] as $s => $x ) {
		$h .= '<li data-ln="' . esc_attr( $s ) . '"><a href="' . esc_url( ukfd_learn_url( $lk, $s ) ) . '"><span class="uf-ln-tick" aria-hidden="true"></span><span class="uf-ln-name">' . esc_html( $x[0] ) . '</span>' . ( empty( $x['built'] ) ? '<span class="uf-ln-soon">Coming soon</span>' : '<span class="uf-ln-new">Interactive</span>' ) . '</a></li>';
	}
	return $h . '</ol>';
}
function ukfd_learn_render_hub() {
	$h  = '<div class="uf uf-learn"><div class="uf-wrap">' . ukfd_learn_crumbs( array( 'index', '' ) ) . '<h1>Learn carp fishing</h1>';
	$h .= '<p class="uf-lead">Short, free lessons with a quick check at the end. Pick any level, all three are open.</p>';
	$h .= '<p class="uf-ln-store" data-learn-store>Your progress is saved on this device. Adults (18+) can <a href="' . esc_url( function_exists( 'ukfd_acct_url' ) ? ukfd_acct_url( 'signin' ) : wp_login_url() ) . '">sign in</a> to keep it on an account.</p>';
	$h .= '<div class="uf-ln-levels">';
	foreach ( ukfd_learn_levels() as $lk => $l ) {
		$n = ukfd_learn_built_count( $l );
		$h .= '<section class="uf-ln-level" data-level="' . esc_attr( $lk ) . '" aria-labelledby="lv-' . esc_attr( $lk ) . '"><h2 id="lv-' . esc_attr( $lk ) . '"><span aria-hidden="true">' . $l['icon'] . '</span> <a href="' . esc_url( ukfd_learn_url( $lk ) ) . '">' . esc_html( $l['title'] ) . '</a></h2>';
		$h .= '<p class="uf-ln-badge">Badge: <b>' . esc_html( $l['badge'] ) . '</b> · <span data-count>0</span> of ' . $n . ' interactive ' . ( 1 === $n ? 'lesson' : 'lessons' ) . ' done</p><div class="uf-ln-bar" role="progressbar" aria-label="' . esc_attr( $l['title'] ) . ' progress" aria-valuemin="0" aria-valuemax="' . $n . '" aria-valuenow="0"><i></i></div>';
		$h .= '<p>' . esc_html( $l['intro'] ) . '</p>' . ukfd_learn_lesson_list( $lk, $l ) . '</section>';
	}
	$h .= '</div><div class="uf-ln-also"><h2>Read and play more</h2><p><a class="uf-gm-link" href="' . esc_url( home_url( '/carp-fishing-for-beginners/' ) ) . '">Carp Fishing For Beginners guide ›</a><br><a class="uf-gm-link" href="' . esc_url( home_url( '/rigs-methods/' ) ) . '">Rigs &amp; Methods ›</a><br><a class="uf-gm-link" href="' . esc_url( home_url( '/quizzes/' ) ) . '">Carp fishing quizzes ›</a><br><a class="uf-gm-link" href="' . esc_url( home_url( '/games/' ) ) . '">Carp games ›</a></p></div>';
	$h .= '<p class="uf-gm-note">Under 16? We recommend you go fishing with a responsible adult. Every fact in a lesson links to the official page it comes from.</p>';
	return $h . '</div></div>';
}
function ukfd_learn_render_level( $lk ) {
	$l = ukfd_learn_levels()[ $lk ]; $n = ukfd_learn_built_count( $l );
	$h  = '<div class="uf uf-learn"><div class="uf-wrap">' . ukfd_learn_crumbs( array( $lk, '' ) ) . '<h1><span aria-hidden="true">' . $l['icon'] . '</span> ' . esc_html( $l['seo'] ) . '</h1><p class="uf-lead">' . esc_html( $l['intro'] ) . '</p>';
	$h .= '<section class="uf-ln-level" data-level="' . esc_attr( $lk ) . '"><p class="uf-ln-badge">' . ( $n ? 'Finish the interactive lessons to earn the <b>' . esc_html( $l['badge'] ) . '</b> badge · <span data-count>0</span> of ' . $n . ' done' : 'The <b>' . esc_html( $l['badge'] ) . '</b> badge opens when the first interactive lesson is ready.' ) . '</p><div class="uf-ln-bar" role="progressbar" aria-label="Progress" aria-valuemin="0" aria-valuemax="' . $n . '" aria-valuenow="0"><i></i></div>';
	$h .= '<ol class="uf-ln-list is-full">';
	foreach ( $l['lessons'] as $s => $x ) {
		$h .= '<li data-ln="' . esc_attr( $s ) . '"><a href="' . esc_url( ukfd_learn_url( $lk, $s ) ) . '"><span class="uf-ln-tick" aria-hidden="true"></span><span class="uf-ln-name">' . esc_html( $x[0] ) . '<small>' . esc_html( $x[1] ) . '</small></span>' . ( empty( $x['built'] ) ? '<span class="uf-ln-soon">Coming soon</span>' : '<span class="uf-ln-new">Interactive</span>' ) . '</a></li>';
	}
	$h .= '</ol></section><p><a class="uf-gm-link" href="' . esc_url( ukfd_learn_url() ) . '">‹ All levels</a></p>';
	return $h . '</div></div>';
}
function ukfd_learn_src_html( $k ) {
	if ( 'own' === $k ) { return '<p class="uf-ln-src">Our advice, not a rule or law</p>'; }
	if ( '' === (string) $k ) { return ''; } /* plain technique wording, no legal or safety claim */
	$s = ukfd_learn_src()[ $k ];
	return '<p class="uf-ln-src">Source: <a href="' . esc_url( $s[1] ) . '" rel="noopener" target="_blank">' . esc_html( $s[0] ) . '</a> (checked ' . esc_html( $s[2] ) . ')</p>';
}
function ukfd_learn_tip( $t ) { return '<aside class="uf-ln-tip"><b>Angler tip</b><p>' . esc_html( $t ) . '</p></aside>'; }
function ukfd_learn_svg( $k ) {
	$fish = '<g class="uf-ln-fish"><ellipse cx="160" cy="70" rx="70" ry="18" fill="#c8932f" stroke="#3a2a12" stroke-width="3"/><path d="M228 70 262 52v36z" fill="#b07a2a" stroke="#3a2a12" stroke-width="3" stroke-linejoin="round"/><circle cx="108" cy="66" r="3.5" fill="#222"/></g>';
	$mat  = '<rect x="50" y="98" width="220" height="22" rx="10" fill="#2f7a4a"/><text x="160" y="114" text-anchor="middle" font-size="12" fill="#fff">wet unhooking mat</text>';
	$a = array(
		'kit'  => '<rect x="40" y="40" width="70" height="60" rx="8" fill="#e7e3d6" stroke="#3a2a12" stroke-width="3"/><text x="75" y="76" text-anchor="middle" font-size="12">forceps</text><rect x="125" y="40" width="70" height="60" rx="8" fill="#e7e3d6" stroke="#3a2a12" stroke-width="3"/><text x="160" y="76" text-anchor="middle" font-size="12">mat</text><rect x="210" y="40" width="70" height="60" rx="8" fill="#e7e3d6" stroke="#3a2a12" stroke-width="3"/><text x="245" y="76" text-anchor="middle" font-size="12">care kit</text>',
		'mat'  => $fish . $mat . '<text x="160" y="30" text-anchor="middle" font-size="12">wet hands · wet mat</text>',
		'low'  => $fish . $mat . '<path d="M160 22v24" stroke="#A84F12" stroke-width="3" marker-end="url(#ar)"/><text x="160" y="16" text-anchor="middle" font-size="12">keep it low</text>',
		'care' => $fish . $mat . '<circle cx="140" cy="64" r="6" fill="none" stroke="#1F66A3" stroke-width="3"/><text x="160" y="30" text-anchor="middle" font-size="12">check and treat before release</text>',
		'licence' => '<rect x="90" y="25" width="140" height="90" rx="10" fill="#fffaf0" stroke="#3a2a12" stroke-width="3"/><text x="160" y="55" text-anchor="middle" font-size="14" font-weight="700">ROD LICENCE</text><text x="160" y="80" text-anchor="middle" font-size="12">England &amp; Wales</text><text x="160" y="100" text-anchor="middle" font-size="12">aged 13+</text>',
		'junior'  => '<text x="80" y="60" text-anchor="middle" font-size="28">🧒</text><text x="80" y="100" text-anchor="middle" font-size="12">under 13: none</text><text x="240" y="60" text-anchor="middle" font-size="28">🎣</text><text x="240" y="100" text-anchor="middle" font-size="12">13–16: free junior</text>',
		'ticket'  => '<rect x="60" y="35" width="90" height="70" rx="8" fill="#fffaf0" stroke="#3a2a12" stroke-width="3"/><text x="105" y="75" text-anchor="middle" font-size="12">licence</text><text x="160" y="76" text-anchor="middle" font-size="24">+</text><rect x="170" y="35" width="90" height="70" rx="8" fill="#f2b632" stroke="#3a2a12" stroke-width="3"/><text x="215" y="75" text-anchor="middle" font-size="12">permission</text>',
		'calendar'=> '<rect x="40" y="30" width="240" height="80" rx="10" fill="#fff" stroke="#3a2a12" stroke-width="3"/><rect x="100" y="50" width="70" height="40" fill="#A84F12"/><text x="135" y="75" text-anchor="middle" font-size="11" fill="#fff">15 Mar–15 Jun</text><text x="225" y="75" text-anchor="middle" font-size="11">rivers closed</text>',
		'map'     => '<text x="100" y="75" text-anchor="middle" font-size="13">England &amp; Wales</text><text x="230" y="55" text-anchor="middle" font-size="13">Scotland</text><text x="230" y="95" text-anchor="middle" font-size="13">N. Ireland</text><path d="M160 70h20" stroke="#3a2a12" stroke-width="2"/><text x="160" y="125" text-anchor="middle" font-size="11">different rules</text>',
	);
	if ( ! isset( $a[ $k ] ) && false !== strpos( $k, '|' ) ) {
		list( $em, $lb ) = explode( '|', $k, 2 );
		$a[ $k ] = '<rect x="20" y="15" width="280" height="100" rx="14" fill="#fffaf0" stroke="#3a2a12" stroke-width="3"/><text x="160" y="62" text-anchor="middle" font-size="34">' . esc_html( $em ) . '</text><text x="160" y="98" text-anchor="middle" font-size="14" font-weight="700">' . esc_html( $lb ) . '</text>';
	}
	return '<svg class="uf-ln-svg" viewBox="0 0 320 130" role="img" aria-hidden="true"><defs><marker id="ar" viewBox="0 0 10 10" refX="5" refY="5" markerWidth="6" markerHeight="6" orient="auto"><path d="M0 0 10 5 0 10z" fill="#A84F12"/></marker></defs>' . ( $a[ $k ] ?? '' ) . '</svg>';
}
function ukfd_learn_render_lesson( $lk, $ls ) {
	$l = ukfd_learn_levels()[ $lk ]; $x = $l['lessons'][ $ls ]; $b = ukfd_learn_lesson_body( $ls );
	$keys = array_keys( $l['lessons'] ); $i = array_search( $ls, $keys, true ); $next = $keys[ $i + 1 ] ?? '';
	$h  = '<div class="uf uf-learn"><div class="uf-wrap">' . ukfd_learn_crumbs( array( $lk, $ls ) );
	$h .= '<p class="uf-ln-kick">' . esc_html( $l['title'] ) . ' · lesson ' . ( $i + 1 ) . ' of ' . count( $keys ) . '</p><h1>' . esc_html( $x[0] ) . '</h1><p class="uf-lead">' . esc_html( $x[1] ) . '</p>';
	if ( ! $b ) {
		$h .= '<div class="uf-ln-outline">';
		foreach ( $x[2] as $sec ) { $h .= '<h2>' . esc_html( $sec ) . '</h2><div class="uf-ln-ph" role="note">Coming soon</div>'; }
		$h .= '<h2>Quick check</h2><div class="uf-ln-ph" role="note">Coming soon</div></div>';
		$h .= '<p class="uf-gm-note">This lesson is coming soon. Every fact will link to its official source when it is written.</p>';
	} else {
		$n = count( $b['steps'] );
		$h .= '<div class="uf-ln-lesson" data-lesson="' . esc_attr( $ls ) . '" data-level="' . esc_attr( $lk ) . '"><div class="uf-ln-bar" role="progressbar" aria-label="Lesson progress" aria-valuemin="0" aria-valuemax="' . ( $n + 1 ) . '" aria-valuenow="1"><i style="width:' . round( 100 / ( $n + 1 ) ) . '%"></i></div>';
		foreach ( $b['steps'] as $si => $st ) {
			$h .= '<section class="uf-ln-step" data-step="' . $si . '" aria-labelledby="st' . $si . '"><p class="uf-ln-stepno">Step ' . ( $si + 1 ) . ' of ' . $n . '</p><h2 id="st' . $si . '" tabindex="-1">' . esc_html( $st['h'] ) . '</h2>' . ukfd_learn_svg( $st['svg'] ) . '<p>' . esc_html( $st['p'] ) . '</p>' . ( '' === (string) $st['src'] ? '<p class="uf-ln-src">How it works (our explanation)</p>' : ( 'own' === $st['src'] ? '<p class="uf-ln-src">Our advice, not a rule or law</p>' : ukfd_learn_src_html( $st['src'] ) ) );
			foreach ( $st['reveal'] as $ri => $r ) {
				$id = 'rv' . $si . '-' . $ri;
				$h .= '<div class="uf-ln-rev"><button type="button" class="uf-ln-revb" aria-expanded="false" aria-controls="' . $id . '">' . esc_html( $r[0] ) . '</button><div id="' . $id . '" class="uf-ln-reva" hidden><p>' . esc_html( $r[1] ) . '</p>' . ukfd_learn_src_html( $r[2] ) . '</div></div>';
			}
			if ( ! empty( $st['advice'] ) ) { $h .= '<p class="uf-ln-advice">' . esc_html( $st['advice'] ) . '</p>'; }
			if ( UKFD_LEARN_TIPS && $si === $n - 1 ) { foreach ( $b['tips'] as $t ) { $h .= ukfd_learn_tip( $t ); } }
			$h .= '</section>';
		}
		$h .= '<section class="uf-ln-step uf-ln-quiz" data-step="' . $n . '" aria-labelledby="stq"><h2 id="stq" tabindex="-1">Quick check: 3 questions</h2><p>Get 2 out of 3 to complete the lesson.</p>';
		foreach ( $b['quiz'] as $qi => $q ) {
			/* Fixed order per lesson: the right answer sits at a different position in each question (1st, 2nd, 3rd), so guessing one position never passes. */
			$opts = $q[1]; $right = $opts[ (int) $q[2] ]; unset( $opts[ (int) $q[2] ] ); $opts = array_values( $opts );
			$pos = ( $qi + abs( crc32( $ls ) ) ) % count( $q[1] ); array_splice( $opts, $pos, 0, array( $right ) );
			$h .= '<fieldset class="uf-ln-q" data-ans="' . $pos . '"><legend>' . ( $qi + 1 ) . '. ' . esc_html( $q[0] ) . '</legend>';
			foreach ( $opts as $oi => $o ) { $h .= '<button type="button" class="uf-ln-opt" data-o="' . $oi . '">' . esc_html( $o ) . '</button>'; }
			$h .= '<p class="uf-ln-fb" aria-live="polite"></p><div class="uf-ln-qsrc" hidden>' . ukfd_learn_src_html( $q[3] ) . '</div></fieldset>';
		}
		$h .= '<div class="uf-ln-result" aria-live="polite"></div></section>';
		$h .= '<div class="uf-ln-nav"><button type="button" class="uf-btn uf-ln-back">‹ Back</button><button type="button" class="uf-btn green uf-ln-next">Next ›</button></div>';
		$h .= '<noscript><p>Turn on JavaScript to do the quick check and save progress. All lesson text is above.</p></noscript></div>';
		if ( ! empty( $b['more'] ) ) { $h .= '<p class="uf-ln-more">Want more detail? <a href="' . esc_url( home_url( $b['more'][1] ) ) . '">' . esc_html( $b['more'][0] ) . ' ›</a></p>'; }
		if ( ! empty( $b['also'] ) ) { $h .= '<p class="uf-ln-more"><a href="' . esc_url( home_url( $b['also'][1] ) ) . '">' . esc_html( $b['also'][0] ) . ' ›</a></p>'; } // 1.6.62
		$h .= function_exists( 'ukfd_il_learn_html' ) ? ukfd_il_learn_html( $ls ) : ''; // 1.6.69.5: hand-picked onward link
	}
	$h .= '<p class="uf-ln-pn">' . ( $next ? '<a class="uf-gm-link" href="' . esc_url( ukfd_learn_url( $lk, $next ) ) . '">Next lesson: ' . esc_html( $l['lessons'][ $next ][0] ) . ' ›</a> · ' : '' ) . '<a class="uf-gm-link" href="' . esc_url( ukfd_learn_url( $lk ) ) . '">All ' . esc_html( strtolower( $l['title'] ) ) . ' lessons</a></p>';
	return $h . '</div></div>';
}

/* ---------- Account: My learning ---------- */
function ukfd_learn_account_html( $uid ) {
	$d = ukfd_learn_get( $uid );
	$h = '<section class="uf-acard uf-ln-acct" id="uf-a-learn" aria-labelledby="uf-a-learn-h" data-learn-acct><h2 id="uf-a-learn-h">My learning</h2><p>Your lesson progress, badges and certificates, saved to your account so you can see them on any device.</p>';
	foreach ( ukfd_learn_levels() as $lk => $l ) {
		$n = ukfd_learn_built_count( $l ); $done = 0; $rows = '';
		foreach ( $l['lessons'] as $s => $x ) {
			$ok = isset( $d['l'][ $s ] ) && $d['l'][ $s ]['s'] >= 2; $done += $ok ? 1 : 0;
			$rows .= '<li><a href="' . esc_url( ukfd_learn_url( $lk, $s ) ) . '">' . esc_html( $x[0] ) . '</a> ' . ( $ok ? '<span class="uf-chip g">Done ' . (int) $d['l'][ $s ]['s'] . '/3</span> <button type="button" class="uf-btn uf-ln-cert" data-cert="' . esc_attr( $s ) . '">Certificate</button>' : ( empty( $x['built'] ) ? '<span class="uf-chip">Coming soon</span>' : '<span class="uf-chip y">Not done</span>' ) ) . '</li>';
		}
		$h .= '<h3>' . $l['icon'] . ' ' . esc_html( $l['title'] ) . ' <small>' . ( $n ? $done . ' of ' . $n . ' interactive' : 'coming soon' ) . '</small></h3><div class="uf-ln-bar" role="progressbar" aria-label="' . esc_attr( $l['title'] ) . ' progress" aria-valuemin="0" aria-valuemax="' . max( 1, $n ) . '" aria-valuenow="' . $done . '"><i style="width:' . ( $n ? round( 100 * $done / $n ) : 0 ) . '%"></i></div>';
		$h .= '<p class="uf-ln-badge">' . ( $n && $done === $n ? '🏅 <b>' . esc_html( $l['badge'] ) . '</b> badge earned' . ' <button type="button" class="uf-btn uf-ln-cert" data-cert="level:' . esc_attr( $lk ) . '">Certificate</button>' : 'Badge: ' . esc_html( $l['badge'] ) . ( $n ? ' (finish the interactive lessons)' : ' (coming soon)' ) ) . '</p><ul class="uf-asubs">' . $rows . '</ul>';
	}
	$h .= '<div class="uf-ln-name"><label for="ln-name">Name on certificates (optional)</label><input id="ln-name" type="text" maxlength="40" autocomplete="off"><p class="uf-note">Your name is only used to draw the certificate on this device. It is never sent to us or saved on your account.</p></div>';
	return $h . '<p><a class="uf-gm-link" href="' . esc_url( ukfd_learn_url() ) . '">Go to Learn ›</a></p></section>';
}

/* ---------- Links: homepage card + Beginners guide ---------- */
add_filter( 'the_content', function ( $c ) {
	if ( is_admin() || ! in_the_loop() || ! is_main_query() ) { return $c; }
	if ( is_page( 'rod-licence' ) ) {
		return $c . '<aside class="uf-ln-promo"><b>Learn the rules step by step.</b> Our free interactive lesson <a href="' . esc_url( ukfd_learn_url( 'beginner', 'rod-licences-and-rules' ) ) . '">Rod licences and rules</a> covers licences, permission and close seasons, with a quick check at the end.</aside>';
	}
	if ( ! is_page( 'carp-fishing-for-beginners' ) ) { return $c; }
	return '<aside class="uf-ln-promo"><b>New: learn step by step.</b> Try our free interactive <a href="' . esc_url( ukfd_learn_url( 'beginner' ) ) . '">beginner carp fishing lessons</a>, with quick checks and a badge. <a href="' . esc_url( ukfd_learn_url() ) . '">All levels ›</a></aside>' . $c;
}, 20 );
