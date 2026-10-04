<?php
/**
 * Plugin Name: UKFD – Independent Analytics privacy guard
 * Description: Makes Independent Analytics (IAWP) honour Do Not Track and Global Privacy Control, and ignore headless/automated browsers. No IAWP plugin files are edited. Approved by Damon, 30 Sep 2026 (step FIX2-1/2).
 * Version: 1.0.1
 *
 * - Browser: the IAWP tracking script printed in wp_footer is wrapped in a guard, so it sends nothing when
 *   navigator.doNotTrack == "1", window.doNotTrack == "1", navigator.msDoNotTrack == "1" or navigator.globalPrivacyControl is set,
 *   or (1.0.1) the visitor has switched statistics off on the Privacy page (localStorage "ukfd-stats-optout" = "1").
 * - Server: POST /wp-json/iawp/search is answered here (nothing recorded) when the request carries DNT: 1 or Sec-GPC: 1,
 *   or its user agent is a headless/automation browser (HeadlessChrome, PhantomJS, Puppeteer, Playwright, Selenium, Lighthouse …)
 *   that IAWP's own bot list lets through.
 */
defined( 'ABSPATH' ) || exit;

function ukfd_iawp_blocked_ua( $ua ) {
	return (bool) preg_match( '/headless|phantomjs|puppeteer|playwright|selenium|webdriver|lighthouse|pagespeed|gtmetrix|pingdom|uptime|monitor|bot\b|crawl|spider|slurp|curl|wget|python|httpclient|okhttp|go-http|java\//i', (string) $ua );
}

/* Server side: drop the view before IAWP sees it. */
add_filter( 'rest_pre_dispatch', function ( $result, $server, $request ) {
	if ( null !== $result || '/iawp/search' !== $request->get_route() ) {
		return $result;
	}
	$dnt = '1' === (string) ( $_SERVER['HTTP_DNT'] ?? '' ) || '1' === (string) ( $_SERVER['HTTP_SEC_GPC'] ?? '' );
	if ( $dnt || '' === (string) ( $_SERVER['HTTP_USER_AGENT'] ?? '' ) || ukfd_iawp_blocked_ua( $_SERVER['HTTP_USER_AGENT'] ) ) {
		return new WP_REST_Response( null, 204 );
	}
	return $result;
}, 10, 3 );

/* Browser side: wrap IAWP's footer script in a DNT/GPC guard (IAWP prints it at wp_footer priority 10). */
add_action( 'wp_footer', function () {
	if ( class_exists( 'IAWP\\REST_API' ) ) {
		ob_start();
	}
}, 9 );
add_action( 'wp_footer', function () {
	if ( ! class_exists( 'IAWP\\REST_API' ) || ob_get_level() < 1 ) {
		return;
	}
	$html  = ob_get_clean();
	// 1.0.1 (5 Oct 2026, LEGAL-PAGES): also stays silent when the visitor switched statistics off with the Privacy page button
	// (localStorage "ukfd-stats-optout" = "1"), the PECR "simple means of objecting" for the statistical purposes exception.
	$guard = 'if(!(navigator.doNotTrack=="1"||window.doNotTrack=="1"||navigator.msDoNotTrack=="1"||navigator.globalPrivacyControl===true||(function(){try{return localStorage.getItem("ukfd-stats-optout")==="1"}catch(e){return false}})())){';
	$html  = preg_replace_callback( '#(<script id="independent-analytics-script"[^>]*>)(.*?)(</script>)#s', function ( $m ) use ( $guard ) {
		// keep IAWP's first comment line first (some optimisers look for it)
		$body = preg_replace( '#^(\s*//[^\n]*\n)?#', '$1' . $guard . "\n", $m[2], 1 );
		return $m[1] . $body . "\n}" . $m[3];
	}, $html );
	echo $html; // phpcs:ignore -- IAWP's own footer output, only wrapped
}, 11 );
