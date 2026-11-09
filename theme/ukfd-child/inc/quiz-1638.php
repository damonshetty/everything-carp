<?php
/**
 * 1.6.38 QUIZ (mockup for Damon, 25 Oct 2026; local only until he says yes).
 * - /quizzes/ hub + /quizzes/{easy,medium,hard}/: free, no login. /quizzes/bonus/: questions are only printed for
 *   signed-in visitors (server side); signed-out visitors get the free-account prompt instead (no questions in the HTML).
 * - Quiz script + styles load only on these pages. Options are shuffled in the browser, the answer is matched by text.
 * - Tracking: GA4 events through the existing consent-gated gtag queue (inc/consent-mode.php), plus anonymous totals
 *   (starts, completes, score sum, per-question asked / missed) in one option per quiz. No IP, user id or cookie is stored.
 * - Best score per quiz on the account (user meta ukfd_quiz_best) for signed-in visitors.
 */
defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/quiz-data.php';

function ukfd_quiz_url( $slug = '' ) { return home_url( '/quizzes/' . ( $slug ? $slug . '/' : '' ) ); }
function ukfd_quiz_cur() {
	$q = (string) get_query_var( 'ukfd_quiz' );
	return ( 'index' === $q || isset( ukfd_quizzes()[ $q ] ) ) ? $q : '';
}
function ukfd_quiz_ranks( $s, $n ) {
	$p = $n ? $s / $n : 0;
	if ( $p >= 1 ) { return 'Record breaker'; }
	if ( $p >= 0.8 ) { return 'Forty-pounder'; }
	if ( $p >= 0.6 ) { return 'Big double'; }
	if ( $p >= 0.4 ) { return 'Skimmer'; }
	return 'Tiddler';
}

/* ---------- Routing (same pattern as the guides) ---------- */
add_action( 'init', function () {
	add_rewrite_rule( '^quizzes/?$', 'index.php?ukfd_quiz=index', 'top' );
	add_rewrite_rule( '^quizzes/([a-z0-9-]+)/?$', 'index.php?ukfd_quiz=$matches[1]', 'top' );
}, 20 );
add_action( 'wp_loaded', function () {
	$r = get_option( 'rewrite_rules' );
	if ( is_array( $r ) && ! isset( $r['^quizzes/?$'] ) ) { flush_rewrite_rules( false ); }
} );
add_filter( 'query_vars', function ( $v ) { $v[] = 'ukfd_quiz'; return $v; } );
add_filter( 'ukfd_lean_js', function ( $l ) { return $l || '' !== (string) get_query_var( 'ukfd_quiz' ); } );

function ukfd_quiz_title( $cur ) {
	return ( 'index' === $cur ? 'Carp fishing quizzes' : ukfd_quizzes()[ $cur ]['title'] ) . ' | ' . ukfd_site_name();
}
function ukfd_quiz_desc( $cur ) {
	if ( 'index' === $cur ) { return 'Free carp fishing quizzes: easy, medium and hard. About ten questions each on licences, carp, rigs and fish care, every answer linked to its source.'; }
	$z = ukfd_quizzes()[ $cur ];
	return 'Ten-question ' . strtolower( $z['short'] ) . ' carp fishing quiz. ' . $z['blurb'] . ' Every answer links to an official source.';
}

/* 1.6.38 review: no Google Analytics / gtag / Site Kit tags on quiz pages (quizzes may be played by under-18s). Anonymous server-side totals only. */
add_action( 'wp', function () {
	if ( '' === ukfd_quiz_cur() ) { return; }
	add_filter( 'ukfd_gtag_consent_gate', '__return_false' ); // no consent-mode stub, no gtag queue
	add_filter( 'googlesitekit_analytics-4_tag_blocked', '__return_true' );
	add_filter( 'googlesitekit_analytics_tag_blocked', '__return_true' );
	add_filter( 'googlesitekit_tagmanager_tag_blocked', '__return_true' );
	add_filter( 'googlesitekit_adsense_tag_blocked', '__return_true' );
	add_filter( 'googlesitekit_ads_tag_blocked', '__return_true' );
	add_action( 'wp_enqueue_scripts', function () { wp_dequeue_script( 'google_gtagjs' ); wp_deregister_script( 'google_gtagjs' ); }, 9999 );
	add_action( 'wp_print_scripts', function () { wp_dequeue_script( 'google_gtagjs' ); }, 9999 );
	add_filter( 'script_loader_tag', function ( $tag, $h ) { return 'google_gtagjs' === $h ? '' : $tag; }, 9999, 2 );
	add_filter( 'wp_resource_hints', function ( $u ) { return array_values( array_filter( $u, function ( $x ) { return false === stripos( is_array( $x ) ? ( $x['href'] ?? '' ) : (string) $x, 'googletagmanager.com' ); } ) ); }, 9999 );
}, 1 );
add_action( 'wp', function () {
	$cur = ukfd_quiz_cur();
	if ( '' === $cur ) { return; }
	add_filter( 'pre_get_document_title', function () use ( $cur ) { return ukfd_quiz_title( $cur ); }, 2000 );
	add_filter( 'wpseo_title', function () use ( $cur ) { return ukfd_quiz_title( $cur ); }, 100 );
	add_filter( 'wpseo_canonical', '__return_false', 100 );
	add_filter( 'wpseo_metadesc', '__return_false', 100 );
	add_filter( 'wpseo_json_ld_output', '__return_false', 100 );
	remove_action( 'wp_head', 'blockstrap_default_meta_description' );
	$bonus = 'index' !== $cur && ! empty( ukfd_quizzes()[ $cur ]['bonus'] );
	if ( $bonus ) { add_filter( 'wpseo_robots', function () { return 'noindex, follow'; }, 100 ); }
	add_action( 'wp_head', function () use ( $cur, $bonus ) {
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( ukfd_quiz_desc( $cur ) ) );
		printf( '<link rel="canonical" href="%s">' . "\n", esc_url( ukfd_quiz_url( 'index' === $cur ? '' : $cur ) ) );
		if ( $bonus && ! defined( 'WPSEO_VERSION' ) ) { echo '<meta name="robots" content="noindex, follow">' . "\n"; }
	}, 3 );
	add_action( 'wp_enqueue_scripts', function () {
		list( $u, $v ) = ukfd_asset( 'assets/css/quiz.css' );
		wp_enqueue_style( 'ukfd-quiz', $u, array( 'ukfd' ), $v );
		ukfd_enqueue_js( 'ukfd-quiz', 'assets/js/quiz.js', array( 'ukfd' ) );
		wp_localize_script( 'ukfd-quiz', 'UKFDQZ', array( 'ajax' => admin_url( 'admin-ajax.php' ), 'venues' => ukfd_venues_url() ) );
	}, 30 );
} );

add_action( 'template_redirect', function () {
	if ( '' === (string) get_query_var( 'ukfd_quiz' ) ) { return; }
	$cur = ukfd_quiz_cur();
	if ( '' === $cur ) {
		global $wp_query; $wp_query->set_404(); status_header( 404 ); nocache_headers(); include get_query_template( '404' ); exit;
	}
	status_header( 200 );
	$html = 'index' === $cur ? ukfd_quiz_render_hub() : ukfd_quiz_render( $cur );
	$out  = do_blocks( '<!-- wp:template-part {"slug":"header","tagName":"header","className":"site-header uf-site-header"} /-->' );
	$out .= '<main class="wp-block-group uf-main" id="main">' . $html . '</main>';
	$out .= do_blocks( '<!-- wp:ukfd/site-footer /-->' );
	echo '<!DOCTYPE html><html ' . get_language_attributes() . '><head><meta charset="' . esc_attr( get_bloginfo( 'charset' ) ) . '">'; // phpcs:ignore
	echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
	echo '<title>' . esc_html( wp_get_document_title() ) . '</title>';
	wp_head();
	echo '</head><body class="' . esc_attr( implode( ' ', get_body_class( 'uf-listing-body uf-quiz-body' ) ) ) . '">';
	wp_body_open();
	echo $out; // phpcs:ignore
	wp_footer();
	echo '</body></html>';
	exit;
}, 5 );

/* ---------- Rendering ---------- */
function ukfd_quiz_best( $uid ) { $b = get_user_meta( $uid, 'ukfd_quiz_best', true ); return is_array( $b ) ? $b : array(); }
function ukfd_quiz_crumbs( $last ) {
	$h = '<nav class="uf-crumb" aria-label="Breadcrumb"><a href="' . esc_url( home_url( '/' ) ) . '">Home</a> › ';
	$h .= $last ? '<a href="' . esc_url( ukfd_quiz_url() ) . '">Quizzes</a> › <span aria-current="page">' . esc_html( $last ) . '</span>' : '<span aria-current="page">Quizzes</span>';
	return $h . '</nav>';
}
// 1.6.38 CHILD SAFETY: no general law requires adult accompaniment; guidance from the Angling Trust (parents' guide) + fishery rules.
function ukfd_quiz_safe() {
	return '<p class="uf-qz-safe" role="note"><b>Under 18?</b> Always fish with a responsible adult you know, and check each venue’s own age rules before you go. <a href="https://anglingtrust.net/get-involved/staying-safe/" rel="noopener" target="_blank">Angling Trust: Staying Safe</a></p>';
}
function ukfd_quiz_join( $h, $p, $here ) {
	if ( ! function_exists( 'ukfd_acct_url' ) ) { return ''; }
	$b = rawurlencode( $here );
	return '<div class="uf-qz-join"><p class="uf-qz-joinh">' . esc_html( $h ) . '</p><p>' . esc_html( $p ) . '</p><p class="uf-qz-btns"><a class="uf-btn green" data-qz-signup href="' . esc_url( ukfd_acct_url( 'register', array( 'redirect_to' => $b ) ) ) . '">Create free account</a><a class="uf-btn" data-qz-signup href="' . esc_url( ukfd_acct_url( 'signin', array( 'redirect_to' => $b ) ) ) . '">Sign in</a></p><p class="uf-qz-age">Accounts are for adults (18+). The free quizzes need no account.</p></div>';
}
function ukfd_quiz_render_hub() {
	$in = is_user_logged_in(); $best = $in ? ukfd_quiz_best( get_current_user_id() ) : array();
	$h  = '<div class="uf uf-quiz"><div class="uf-wrap">' . ukfd_quiz_crumbs( '' ) . '<h1>Carp fishing quizzes</h1>';
	$h .= '<p class="uf-lead">How well do you know carp fishing? Three free quizzes of about ten questions each. Every answer shows a one-line explanation and links to the official source. No sign-up needed.</p><ul class="uf-qz-hub">';
	foreach ( ukfd_quizzes() as $slug => $z ) {
		$lock = ! empty( $z['bonus'] ) && ! $in;
		$bs   = isset( $best[ $slug ] ) ? '<span class="uf-qz-best">Your best: ' . (int) $best[ $slug ] . '/' . count( $z['qs'] ) . '</span>' : '';
		$h   .= '<li class="uf-qz-card is-' . esc_attr( $slug ) . ( $lock ? ' is-locked' : '' ) . '"><a href="' . esc_url( ukfd_quiz_url( $slug ) ) . '"><span class="uf-qz-lvl">' . esc_html( $z['short'] ) . ( ! empty( $z['bonus'] ) ? ( $lock ? ' · members' : ' · unlocked' ) : '' ) . '</span><span class="uf-qz-t">' . esc_html( $z['title'] ) . '</span><span class="uf-qz-b">' . esc_html( $z['blurb'] ) . '</span><span class="uf-qz-n">' . count( $z['qs'] ) . ' questions' . ( $lock ? ' · free account needed' : '' ) . '</span>' . $bs . '</a></li>';
	}
	$h .= '</ul>';
	if ( function_exists( 'ukfd_games_url' ) ) { $h .= '<p class="uf-qz-games"><a class="uf-btn" href="' . esc_url( ukfd_games_url() ) . '">🎣 Play our carp games: Daily Weigh-In</a></p>'; }
	$h .= ukfd_quiz_safe();
	if ( ! $in ) { $h .= ukfd_quiz_join( 'Adults (18+) can create a free account to unlock more quizzes and save best scores.', 'Members get the bonus quiz, and their best score on every quiz is kept on their account.', ukfd_quiz_url() ); }
	$h .= '<p class="uf-qz-note">Questions checked against GOV.UK, the Environment Agency, the Angling Trust and the Canal &amp; River Trust on 25 October 2026. Rules change: always check the current byelaws and the venue’s own rules.</p>';
	return $h . '</div></div>';
}
function ukfd_quiz_render( $slug ) {
	$z  = ukfd_quizzes()[ $slug ]; $in = is_user_logged_in();
	$h  = '<div class="uf uf-quiz"><div class="uf-wrap uf-qz-wrap">' . ukfd_quiz_crumbs( $z['short'] ) . '<h1>' . esc_html( $z['title'] ) . '</h1><p class="uf-lead">' . esc_html( $z['blurb'] ) . '</p>';
	if ( ! empty( $z['bonus'] ) && ! $in ) { // no questions in the page for signed-out visitors
		return $h . ukfd_quiz_join( 'Adults (18+) can create a free account to unlock more quizzes and save best scores.', 'The bonus quiz is for members. It’s free: create an account or sign in and you’ll come straight back here.', ukfd_quiz_url( $slug ) ) . ukfd_quiz_safe() . '<p><a href="' . esc_url( ukfd_quiz_url() ) . '">See the free quizzes</a></p></div></div>';
	}
	$data = array( 'id' => $slug, 'title' => $z['title'], 'in' => $in, 'best' => $in ? (int) ( ukfd_quiz_best( get_current_user_id() )[ $slug ] ?? -1 ) : -1, 'qs' => array() );
	foreach ( $z['qs'] as $x ) {
		$data['qs'][] = array( 'id' => $x['id'], 'q' => $x['q'], 'a' => $x['a'], 'w' => $x['w'], 'e' => $x['e'], 's' => $x['s'], 'sl' => $x['sl'] );
	}
	$join = $in ? '' : ukfd_quiz_join( 'Adults (18+) can create a free account to unlock more quizzes and save best scores.', 'Members get the bonus quiz and keep their best score on every quiz.', ukfd_quiz_url( $slug ) );
	$h .= '<div class="uf-qz" data-uf-quiz><noscript><p class="uf-note-box">The quiz needs JavaScript.</p></noscript></div>';
	$h .= '<template id="uf-qz-join">' . $join . '</template><template id="uf-qz-safe">' . ukfd_quiz_safe() . '</template>';
	$h .= '<script type="application/json" id="uf-qz-data">' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ) . '</script>';
	$h .= '<p class="uf-qz-note">Sources checked 25 October 2026. Rules change: always check the current byelaws and the venue’s own rules.</p>';
	return $h . '</div></div>';
}

/* ---------- Tracking: anonymous totals + best score ---------- */
function ukfd_quiz_stats_get( $slug ) {
	$s = get_option( 'ukfd_quiz_stats_' . $slug, array() );
	return wp_parse_args( is_array( $s ) ? $s : array(), array( 'starts' => 0, 'completes' => 0, 'sum' => 0, 'q' => array() ) );
}
function ukfd_quiz_ajax() {
	$slug = sanitize_key( wp_unslash( $_POST['quiz'] ?? '' ) ); $ev = sanitize_key( wp_unslash( $_POST['ev'] ?? '' ) );
	$all  = ukfd_quizzes();
	if ( ! isset( $all[ $slug ] ) || ( ! empty( $all[ $slug ]['bonus'] ) && ! is_user_logged_in() ) ) { wp_send_json( array( 'ok' => 0 ), 400 ); }
	$n = count( $all[ $slug ]['qs'] ); $ids = wp_list_pluck( $all[ $slug ]['qs'], 'id' );
	$s = ukfd_quiz_stats_get( $slug ); $out = array( 'ok' => 1 );
	if ( 'start' === $ev ) { $s['starts']++; }
	elseif ( 'answer' === $ev ) {
		$qid = sanitize_key( wp_unslash( $_POST['q'] ?? '' ) );
		if ( ! in_array( $qid, $ids, true ) ) { wp_send_json( array( 'ok' => 0 ), 400 ); }
		$r = isset( $s['q'][ $qid ] ) ? $s['q'][ $qid ] : array( 0, 0 );
		$r[0]++; if ( empty( $_POST['ok'] ) ) { $r[1]++; } $s['q'][ $qid ] = $r;
	} elseif ( 'complete' === $ev ) {
		$sc = max( 0, min( $n, (int) ( $_POST['score'] ?? 0 ) ) ); $s['completes']++; $s['sum'] += $sc;
		if ( is_user_logged_in() ) {
			$b = ukfd_quiz_best( get_current_user_id() );
			if ( ! isset( $b[ $slug ] ) || $sc > (int) $b[ $slug ] ) { $b[ $slug ] = $sc; update_user_meta( get_current_user_id(), 'ukfd_quiz_best', $b ); $out['newbest'] = 1; }
			$out['best'] = (int) $b[ $slug ];
		}
	} else { wp_send_json( array( 'ok' => 0 ), 400 ); }
	update_option( 'ukfd_quiz_stats_' . $slug, $s, false );
	nocache_headers(); wp_send_json( $out );
}
add_action( 'wp_ajax_ukfd_quiz', 'ukfd_quiz_ajax' );
add_action( 'wp_ajax_nopriv_ukfd_quiz', 'ukfd_quiz_ajax' );

/* ---------- Tools > Quiz stats ---------- */
add_action( 'admin_menu', function () {
	add_management_page( 'Quiz stats', 'Quiz stats', 'manage_options', 'ukfd-quiz-stats', 'ukfd_quiz_admin' );
} );
function ukfd_quiz_admin() {
	echo '<div class="wrap"><h1>Quiz stats</h1><p>Anonymous totals since the quizzes went live (no names, emails, IP addresses or user IDs are stored). Visitors who play twice count twice.</p>';
	echo '<table class="widefat striped" style="max-width:760px"><thead><tr><th>Quiz</th><th>Starts</th><th>Completes</th><th>Finish rate</th><th>Average score</th></tr></thead><tbody>';
	$miss = array();
	foreach ( ukfd_quizzes() as $slug => $z ) {
		$s = ukfd_quiz_stats_get( $slug ); $n = count( $z['qs'] );
		printf( '<tr><td>%s</td><td>%d</td><td>%d</td><td>%s</td><td>%s</td></tr>', esc_html( $z['title'] ), (int) $s['starts'], (int) $s['completes'], $s['starts'] ? round( 100 * $s['completes'] / $s['starts'] ) . '%' : '–', $s['completes'] ? esc_html( number_format( $s['sum'] / $s['completes'], 1 ) . ' / ' . $n ) : '–' );
		foreach ( $z['qs'] as $x ) { if ( ! empty( $s['q'][ $x['id'] ][0] ) ) { $miss[] = array( $s['q'][ $x['id'] ][1] / $s['q'][ $x['id'] ][0], $s['q'][ $x['id'] ], $z['short'], $x['q'] ); } }
	}
	echo '</tbody></table><h2>Most-missed questions</h2>';
	usort( $miss, function ( $a, $b ) { return $b[0] <=> $a[0] ?: $b[1][0] <=> $a[1][0]; } );
	if ( ! $miss ) { echo '<p>No answers yet.</p>'; }
	else {
		echo '<table class="widefat striped" style="max-width:960px"><thead><tr><th>Quiz</th><th>Question</th><th>Answered</th><th>Wrong</th></tr></thead><tbody>';
		foreach ( array_slice( $miss, 0, 15 ) as $m ) { printf( '<tr><td>%s</td><td>%s</td><td>%d</td><td>%d%%</td></tr>', esc_html( $m[2] ), esc_html( $m[3] ), (int) $m[1][0], round( 100 * $m[0] ) ); }
		echo '</tbody></table>';
	}
	echo '<p style="margin-top:16px">Quiz pages do not load Google Analytics. On other pages Google Analytics counts page views without waiting for Accept, except where this browser already stored an earlier Decline or sends Do Not Track or Global Privacy Control. Independent Analytics still waits for Accept.</p></div>';
}

/* ---------- Sitemap + guides link ---------- */
add_filter( 'wpseo_sitemap_page_content', function ( $xml ) {
	foreach ( array( '', 'easy', 'medium', 'hard' ) as $s ) {
		$u = ukfd_quiz_url( $s );
		if ( false === strpos( $xml, '<loc>' . esc_url( $u ) . '</loc>' ) ) { $xml .= "\t<url>\n\t\t<loc>" . esc_url( $u ) . "</loc>\n\t</url>\n"; }
	}
	return $xml;
}, 20 );
