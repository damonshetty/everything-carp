<?php
/**
 * 1.6.48 GAMES (phase 1, local only until Damon says yes).
 * - /games/ hub + /games/weigh-in/ (Daily Weigh-In). No login, no chat, no data collection:
 *   streaks and personal bests live in the visitor's own browser (localStorage) only. Nothing is sent to the server.
 * - Puzzle fish are fictional, drawn in code (no real anglers, venues or catch claims). Same fish for everyone each UK day.
 * - Game script + styles load only on these pages. No GA / gtag on game pages (may be played by under-18s).
 */
defined( 'ABSPATH' ) || exit;

function ukfd_games_url( $slug = '' ) { return home_url( '/games/' . ( $slug ? $slug . '/' : '' ) ); }
function ukfd_games_list() {
	return array(
		'weigh-in' => array( 'title' => 'Daily Weigh-In', 'blurb' => 'One carp a day. Four guesses to read the scales. Keep your streak going.', 'live' => true ),
		'guess-the-species' => array( 'title' => 'Guess the Species', 'blurb' => 'Spot the carp from its scales, fins and mouth. Eight varieties, every clue linked to its source.', 'live' => true ),
		'reel-it-in' => array( 'title' => 'Reel It In', 'blurb' => 'Hold to reel, ease off when the carp runs. Land three without snapping the line.', 'live' => false ),
		'surface-strike' => array( 'title' => 'Surface Strike', 'blurb' => 'Tap when the carp takes the bait. Golden carp score extra in 45 seconds.', 'live' => false ),
	);
}
function ukfd_games_cur() {
	$q = (string) get_query_var( 'ukfd_game' );
	return in_array( $q, array( 'index', 'weigh-in', 'guess-the-species' ), true ) ? $q : '';
}

add_action( 'init', function () {
	add_rewrite_rule( '^games/?$', 'index.php?ukfd_game=index', 'top' );
	add_rewrite_rule( '^games/([a-z0-9-]+)/?$', 'index.php?ukfd_game=$matches[1]', 'top' );
}, 20 );
add_action( 'wp_loaded', function () {
	$r = get_option( 'rewrite_rules' );
	if ( is_array( $r ) && ! isset( $r['^games/?$'] ) ) { flush_rewrite_rules( false ); }
} );
add_filter( 'query_vars', function ( $v ) { $v[] = 'ukfd_game'; return $v; } );
add_filter( 'ukfd_lean_js', function ( $l ) { return $l || '' !== (string) get_query_var( 'ukfd_game' ); } );

function ukfd_games_title( $cur ) {
	$t = array( 'index' => 'Free carp fishing games', 'weigh-in' => 'Daily Weigh-In: guess the carp', 'guess-the-species' => 'Guess the Species: carp ID game' );
	return $t[ $cur ] . ' | ' . ukfd_site_name();
}
function ukfd_games_desc( $cur ) {
	if ( 'index' === $cur ) { return 'Free carp fishing games for your phone: Daily Weigh-In, a new carp to weigh every day, and Guess the Species. No sign-up needed.'; }
	if ( 'guess-the-species' === $cur ) { return 'Can you tell a mirror from a leather, or a grass carp from a crucian? Free carp ID game, every clue linked to its source.'; }
	return 'Daily Weigh-In: a free carp puzzle. Guess the weight of today’s carp in four goes, keep your streak and share your score. New fish every day.';
}

add_action( 'wp', function () {
	$cur = ukfd_games_cur();
	if ( '' === $cur ) { return; }
	add_filter( 'ukfd_gtag_consent_gate', '__return_false' );
	foreach ( array( 'analytics-4', 'analytics', 'tagmanager', 'adsense', 'ads' ) as $m ) { add_filter( 'googlesitekit_' . $m . '_tag_blocked', '__return_true' ); }
	add_action( 'wp_enqueue_scripts', function () { wp_dequeue_script( 'google_gtagjs' ); wp_deregister_script( 'google_gtagjs' ); }, 9999 );
	add_filter( 'script_loader_tag', function ( $tag, $h ) { return 'google_gtagjs' === $h ? '' : $tag; }, 9999, 2 );
	add_filter( 'pre_get_document_title', function () use ( $cur ) { return ukfd_games_title( $cur ); }, 2000 );
	add_filter( 'wpseo_title', function () use ( $cur ) { return ukfd_games_title( $cur ); }, 100 );
	add_filter( 'wpseo_canonical', '__return_false', 100 );
	add_filter( 'wpseo_metadesc', '__return_false', 100 );
	add_filter( 'wpseo_json_ld_output', '__return_false', 100 );
	remove_action( 'wp_head', 'blockstrap_default_meta_description' );
	add_action( 'wp_head', function () use ( $cur ) {
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( ukfd_games_desc( $cur ) ) );
		printf( '<link rel="canonical" href="%s">' . "\n", esc_url( ukfd_games_url( 'index' === $cur ? '' : $cur ) ) );
	}, 3 );
	add_action( 'wp_enqueue_scripts', function () use ( $cur ) {
		list( $u, $v ) = ukfd_asset( 'assets/css/games.css' );
		wp_enqueue_style( 'ukfd-games', $u, array( 'ukfd' ), $v );
		if ( 'guess-the-species' === $cur ) { list( $gu, $gv ) = ukfd_asset( 'assets/css/gts.css' ); wp_enqueue_style( 'ukfd-gts', $gu, array( 'ukfd-games' ), $gv ); ukfd_enqueue_js( 'ukfd-gts', 'assets/js/gts.js', array() ); }
		if ( 'weigh-in' === $cur ) { ukfd_enqueue_js( 'ukfd-weighin', 'assets/js/weighin.js', array() ); wp_localize_script( 'ukfd-weighin', 'UKFDWI', array( 'img' => UKFD_URI . '/assets/img/' ) ); }
	}, 30 );
} );

add_action( 'template_redirect', function () {
	if ( '' === (string) get_query_var( 'ukfd_game' ) ) { return; }
	$cur = ukfd_games_cur();
	if ( '' === $cur ) {
		global $wp_query; $wp_query->set_404(); status_header( 404 ); nocache_headers(); include get_query_template( '404' ); exit;
	}
	status_header( 200 );
	$html = 'index' === $cur ? ukfd_games_render_hub() : ( 'guess-the-species' === $cur ? ukfd_games_render_gts() : ukfd_games_render_weighin() );
	$out  = do_blocks( '<!-- wp:template-part {"slug":"header","tagName":"header","className":"site-header uf-site-header"} /-->' );
	$out .= '<main class="wp-block-group uf-main" id="main">' . $html . '</main>';
	$out .= do_blocks( '<!-- wp:ukfd/site-footer /-->' );
	echo '<!DOCTYPE html><html ' . get_language_attributes() . '><head><meta charset="' . esc_attr( get_bloginfo( 'charset' ) ) . '">'; // phpcs:ignore
	echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
	echo '<title>' . esc_html( wp_get_document_title() ) . '</title>';
	wp_head();
	echo '</head><body class="' . esc_attr( implode( ' ', get_body_class( 'uf-listing-body uf-games-body' ) ) ) . '">';
	wp_body_open();
	echo $out; // phpcs:ignore
	wp_footer();
	echo '</body></html>';
	exit;
}, 5 );

function ukfd_games_crumbs( $last ) {
	$h = '<nav class="uf-crumb" aria-label="Breadcrumb"><a href="' . esc_url( home_url( '/' ) ) . '">Home</a> › ';
	$h .= $last ? '<a href="' . esc_url( ukfd_games_url() ) . '">Games</a> › <span aria-current="page">' . esc_html( $last ) . '</span>' : '<span aria-current="page">Games</span>';
	return $h . '</nav>';
}
function ukfd_games_icon( $slug ) {
	$c = array( 'weigh-in' => '#c8932f', 'reel-it-in' => '#8a6a2a', 'surface-strike' => '#e0a92a' );
	return '<svg class="uf-gm-ico" viewBox="0 0 120 60" width="120" height="60" aria-hidden="true"><ellipse cx="60" cy="30" rx="38" ry="15" fill="' . esc_attr( $c[ $slug ] ?? '#b07a2a' ) . '" stroke="#3a2a12" stroke-width="3"/><path d="M24 30 6 14v32z" fill="' . esc_attr( $c[ $slug ] ?? '#b07a2a' ) . '" stroke="#3a2a12" stroke-width="3" stroke-linejoin="round"/><circle cx="84" cy="26" r="4" fill="#fff"/><circle cx="85" cy="26" r="2" fill="#222"/><path d="M50 22a8 8 0 0 1 0 16M62 22a8 8 0 0 1 0 16" stroke="rgba(58,42,18,.35)" stroke-width="2" fill="none"/></svg>';
}
function ukfd_games_mascot( $which, $w = 96, $cls = 'uf-gm-masc' ) {
	$h = array( 'net' => 135, 'map' => 148 );
	$b = UKFD_URI . '/assets/img/mascot-games-' . $which;
	return '<img class="' . esc_attr( $cls ) . '" src="' . esc_url( $b . '.webp' ) . '" srcset="' . esc_url( $b . '-2x.webp' ) . ' 2x" width="' . (int) $w . '" height="' . (int) round( $h[ $which ] * $w / 120 ) . '" alt="" loading="lazy" decoding="async">';
}
function ukfd_games_render_hub() {
	$h  = '<div class="uf uf-games"><div class="uf-wrap">' . ukfd_games_crumbs( '' ) . '<h1>Carp fishing games</h1>';
	$h .= '<p class="uf-lead">Quick, free games for carp anglers. Play on your phone, no sign-up needed.</p>';
	$h .= '<div class="uf-gm-intro"><p>Everything Carp games are short puzzles and challenges you can play in a spare minute, on the bank or at home. Each game is free and works in your phone’s web browser. There’s nothing to download.</p><p>Start with <b>Daily Weigh-In</b>. Every day there’s a new carp in the weigh sling, and everyone gets the same fish. Read the length and type, then try to guess its weight in four goes. Keep a daily streak going and share your result with friends without giving away the answer.</p><p>Then try <b>Guess the Species</b>: work out which of eight carp varieties is drawn, using clues from the Canal &amp; River Trust and other named sources.</p><p>There are no accounts, chat or adverts. Your streaks and best scores stay on your own device.</p></div>';
	$games = ukfd_games_list();
	$live = array( 'weigh-in' => array( 'net', 'New carp every day' ), 'guess-the-species' => array( 'map', 'Carp ID · 8 varieties' ) );
	foreach ( $live as $slug => $m ) {
		$g = $games[ $slug ];
		$h .= '<a class="uf-gm-live" href="' . esc_url( ukfd_games_url( $slug ) ) . '">' . ukfd_games_mascot( $m[0], 96 ) . '<span class="uf-gm-txt"><span class="uf-gm-tag is-live">' . esc_html( $m[1] ) . '</span><span class="uf-gm-t">' . esc_html( $g['title'] ) . '</span><span class="uf-gm-b">' . esc_html( $g['blurb'] ) . '</span><span class="uf-gm-play">Play now ›</span></span></a>';
	}
	$h .= '<h2 class="uf-gm-h2">Coming next</h2><ul class="uf-gm-soon">';
	foreach ( $games as $slug => $x ) {
		if ( $x['live'] ) { continue; }
		$h .= '<li>' . ukfd_games_icon( $slug ) . '<span><b>' . esc_html( $x['title'] ) . '</b> ' . esc_html( $x['blurb'] ) . '</span></li>';
	}
	$h .= '</ul><p class="uf-gm-more"><a class="uf-gm-link" href="' . esc_url( home_url( '/quizzes/' ) ) . '">Prefer questions? Try our carp fishing quizzes ›</a></p>';
	$h .= '<p class="uf-gm-note">The fish in our games are made-up, drawn carp. They aren’t real catches, anglers or venues.</p>';
	return $h . '</div></div>';
}
function ukfd_games_render_weighin() {
	$h  = '<div class="uf uf-games"><div class="uf-wrap">' . ukfd_games_crumbs( 'Daily Weigh-In' );
	$h .= '<div class="uf-wi-head"><h1>Daily Weigh-In <small id="wi-no"></small></h1><div class="uf-wi-tools"><button type="button" class="uf-wi-ib" id="wi-snd" aria-pressed="false" aria-label="Sound off">🔇</button><button type="button" class="uf-wi-ib" id="wi-st" aria-label="Your stats">📊</button><button type="button" class="uf-wi-ib" id="wi-help" aria-label="How to play">?</button></div></div>';
	$h .= '<p class="uf-wi-sub">One carp a day. Four guesses. How heavy is it?</p>';
	$h .= '<div class="uf-wi-stage"><canvas id="wi-c" width="390" height="260" aria-label="Today’s carp in a weigh sling under the scales" role="img"></canvas></div>';
	$h .= '<div class="uf-wi-clues"><div><b id="wi-len">–</b>length</div><div><b id="wi-type">–</b>type</div><div><b id="wi-name">–</b>name</div></div>';
	$h .= '<div class="uf-wi-ctl" id="wi-ctl"><div class="uf-wi-row"><button type="button" class="uf-wi-ib" id="wi-m" aria-label="Lighter by 4 ounces">−</button><input type="range" id="wi-r" min="4" max="50" step="0.25" value="20" aria-label="Your weight guess in pounds"><button type="button" class="uf-wi-ib" id="wi-p" aria-label="Heavier by 4 ounces">+</button></div>';
	$h .= '<div class="uf-wi-row uf-wi-sp"><output class="uf-wi-val" id="wi-v" for="wi-r">20 lb 0 oz</output><button type="button" class="uf-btn-gold uf-wi-go" id="wi-go">Weigh it!</button></div><p class="uf-wi-left" id="wi-left">4 of 4 guesses left</p></div>';
	$h .= '<ol class="uf-wi-gs" id="wi-gs" aria-live="polite"></ol><div class="uf-wi-done" id="wi-done" hidden></div>';
	$h .= '<noscript><p>Daily Weigh-In needs JavaScript turned on.</p></noscript>';
	$h .= '<p class="uf-gm-note">Today’s carp is a made-up, drawn fish, not a real catch. Your streak is saved on this device only.</p><p><a class="uf-gm-link" href="' . esc_url( ukfd_games_url() ) . '">More games ›</a></p>';
	// dialogs
	$h .= '<dialog class="uf-wi-dlg" id="wi-how" aria-labelledby="wi-how-h"><div class="uf-wi-howtop">' . ukfd_games_mascot( 'map', 72, 'uf-wi-hmasc' ) . '<h2 id="wi-how-h">How to play</h2></div><ol><li>Every day there’s a new carp in the weigh sling. Everyone gets the same fish.</li><li>Slide to pick a weight, then press <b>Weigh it!</b></li><li>You have <b>4 guesses</b>. Each one turns a colour:</li></ol><ul class="uf-wi-gs uf-wi-ex" aria-label="Example guesses"><li class="hi">30 lb 0 oz ⬇ lighter</li><li class="lo">15 lb 0 oz ⬆ heavier</li><li class="near">21 lb 0 oz ⬆ heavier ★ close</li><li class="ok">23 lb 8 oz ✓ spot on</li></ul><p class="uf-wi-key"><b>Orange</b>: too heavy, go lighter. <b>Blue</b>: too light, go heavier. <b>Yellow ★</b>: close, within 3 lb. <b>Green</b>: within 1 lb, you win!</p><p>Win to keep your daily streak going.</p><p>Tip: the length and type are clues. A long, deep mirror is heavier than a slim common of the same length.</p><button type="button" class="uf-btn-gold" data-close>Let’s weigh!</button></dialog>';
	$h .= '<dialog class="uf-wi-dlg" id="wi-stats" aria-labelledby="wi-stats-h"><h2 id="wi-stats-h">Your stats</h2><div id="wi-stbody"></div><button type="button" class="uf-btn-gold" data-close>Close</button></dialog>';
	return $h . '</div></div>';
}

function ukfd_games_render_gts() {
	$h  = '<div class="uf uf-games"><div class="uf-gts" id="gts">' . ukfd_games_crumbs( 'Guess the Species' );
	$h .= '<div class="gts-head"><h1>Guess the Species</h1><button type="button" class="gts-ib" id="gts-how" aria-label="How to play">?</button><button type="button" class="gts-ib" id="gts-snd" aria-pressed="false" aria-label="Sound off">🔇</button></div>';
	$h .= '<section id="gts-intro" class="gts-card"><div class="uf-wi-howtop">' . ukfd_games_mascot( 'map', 72, 'uf-wi-hmasc' ) . '<h2>How to play</h2></div><ol><li>We draw a carp. Study its scales, fins and mouth.</li><li>Read the clue, then pick one of four varieties.</li><li>Stuck? Tap <b>Show another clue</b>, but a correct answer is then worth 1 point instead of 2.</li><li>Eight fish per game: mirror, common, linear, leather, ghost, koi, grass and crucian.</li></ol><p class="gts-muted">Every clue comes from a named source, linked after you answer. Drawings are illustrations, not exact portraits. Nothing is sent anywhere. Only your best score and best streak are saved on this device.</p><p class="gts-muted" id="gts-ibest"></p><button type="button" class="gts-btn" id="gts-go">Start</button></section>';
	$h .= '<section id="gts-play" hidden><div class="gts-bar"><span id="gts-n"></span><span id="gts-sc" aria-live="polite"></span></div><div class="gts-stage"><canvas id="gts-cv" role="img" width="600" height="400"></canvas></div><ul class="gts-clues" id="gts-cl" aria-live="polite"></ul><button type="button" class="gts-btn alt" id="gts-hint">Show another clue (−1 point)</button><div class="gts-opts" id="gts-opts" role="group" aria-label="Which carp is it?"></div><p class="gts-fb" id="gts-fb" aria-live="assertive"></p><p class="gts-srcs" id="gts-srcs" hidden></p><button type="button" class="gts-btn" id="gts-next" hidden>Next fish ›</button></section>';
	$h .= '<section id="gts-end" class="gts-card" hidden><h2 tabindex="-1">Your result</h2><p class="gts-big" id="gts-final"></p><p style="text-align:center;font-weight:800" id="gts-rank"></p><p class="gts-grid" id="gts-grid" aria-hidden="true"></p><p class="gts-muted" id="gts-stats"></p><div class="gts-row"><button type="button" class="gts-btn" id="gts-share">Copy my result</button><button type="button" class="gts-btn alt" id="gts-again">Play again</button></div></section>';
	$h .= '<p class="uf-gm-note">Fish are drawn illustrations. Clues are paraphrased from the Canal &amp; River Trust, NIEA, Fisheries and Oceans Canada and Farnham Angling Society.</p><p><a class="uf-gm-link" href="' . esc_url( ukfd_games_url() ) . '">More games ›</a></p>';
	return $h . '</div></div>';
}
