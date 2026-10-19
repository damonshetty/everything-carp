<?php
/**
 * 1.6.13 CONSENT-GTAG + CONSENT-V2 (draft, Damon 19 Oct 2026; one banner, one Accept for both): Google tag (Site Kit by Google, GT-KVFT86D4) waits for the analytics
 * banner's Accept, the same banner that gates Independent Analytics (mu-plugins/ukfd-iawp-privacy.php, cookie ukfd_consent).
 *
 * Two layers, both theme-side so Dan's Site Kit settings, connection and dashboard are untouched:
 *  1. Google Consent Mode v2 default, printed first in <head> (wp_head priority 0, before Site Kit's own snippets):
 *     analytics_storage, ad_storage, ad_user_data, ad_personalization, functionality_storage, personalization_storage
 *     = denied (security_storage granted: strictly necessary), wait_for_update 500. A visitor who already accepted
 *     (cookie ukfd_consent=yes) gets analytics_storage granted straight away. Ads stay denied always: the banner only asks
 *     about analytics ("No adverts").
 *  2. "Basic" consent mode: Site Kit's external gtag.js (script handle google_gtagjs) is printed inert
 *     (type="text/plain", src kept in data-ukfd-src), so nothing is requested from Google before Accept. Site Kit's inline
 *     gtag() calls still run but only queue into window.dataLayer. On Accept (or on load with ukfd_consent=yes) the
 *     theme sends gtag('consent','update',{analytics_storage:'granted'}) and then loads gtag.js, which replays the queue
 *     (default → update → config), so the first page view is counted with consent. Decline / no choice / DNT / GPC: gtag.js
 *     never loads.
 *  The page HTML is the same for everyone (cookie read in the browser), so it is safe behind a page cache.
 *  Site Kit's own dns-prefetch for googletagmanager.com is dropped too (no Google contact of any kind before Accept).
 *  Off switch: add_filter( 'ukfd_gtag_consent_gate', '__return_false' ).
 */
defined( 'ABSPATH' ) || exit;

function ukfd_gtag_gate_on() {
	return ! is_admin() && (bool) apply_filters( 'ukfd_gtag_consent_gate', true );
}

/* 1. Consent Mode v2 defaults, before any Google tag code. */
add_action( 'wp_head', function () {
	if ( ! ukfd_gtag_gate_on() ) {
		return;
	}
	$js = 'window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}'
		. '(function(){var y=/(?:^|;\s*)ukfd_consent=yes(?:;|$)/.test(document.cookie);'
		. 'gtag("consent","default",{analytics_storage:y?"granted":"denied",ad_storage:"denied",ad_user_data:"denied",ad_personalization:"denied",functionality_storage:"denied",personalization_storage:"denied",security_storage:"granted",wait_for_update:500});'
		. 'gtag("set","ads_data_redaction",true);gtag("set","url_passthrough",false);})();';
	wp_print_inline_script_tag( $js, array( 'id' => 'ukfd-consent-default' ) );
}, 0 );

/* 2. Site Kit's gtag.js inert until consent (only the external <script src>, not its inline gtag() calls). */
add_filter( 'script_loader_tag', function ( $tag, $handle ) {
	if ( 'google_gtagjs' !== $handle || ! ukfd_gtag_gate_on() ) {
		return $tag;
	}
	return preg_replace_callback(
		'#<script\b([^>]*?)\ssrc=(["\'])([^"\']+)\2([^>]*)>#i',
		function ( $m ) {
			$attrs = preg_replace( '#\s(?:type|async|defer)(?:=(["\'])[^"\']*\1)?#i', '', $m[1] . $m[4] );
			return '<script type="text/plain" data-ukfd-consent="analytics" data-ukfd-src="' . esc_url( html_entity_decode( $m[3] ) ) . '"' . $attrs . '>';
		},
		$tag,
		1
	);
}, 99, 2 );

add_filter( 'wp_resource_hints', function ( $urls, $type ) {
	if ( 'dns-prefetch' !== $type || ! ukfd_gtag_gate_on() ) {
		return $urls;
	}
	return array_values( array_filter( $urls, function ( $u ) {
		$h = is_array( $u ) ? ( $u['href'] ?? '' ) : (string) $u;
		return false === stripos( $h, 'googletagmanager.com' );
	} ) );
}, 99, 2 );

/* 1.6.13 CONSENT-V2: the ONE banner (mu-plugins/ukfd-iawp-privacy.php 2.1.0+) is also printed when only the Google tag is on
   the page (e.g. Independent Analytics switched off), so Accept / Decline and the footer "Cookie settings" link always work. */
add_filter( 'ukfd_cc_banner_needed', function ( $need ) {
	return $need || ( ukfd_gtag_gate_on() && ( wp_script_is( 'google_gtagjs', 'done' ) || wp_script_is( 'google_gtagjs', 'enqueued' ) ) );
} );

/* Accept / Decline wiring: listens to the existing banner buttons ([data-ukfd-cc]); the banner wording names Google Analytics from mu-plugin 2.1.0 (CONSENT-V2). */
add_action( 'wp_footer', function () {
	if ( ! ukfd_gtag_gate_on() ) {
		return;
	}
	$js = '(function(){function yes(){return /(?:^|;\s*)ukfd_consent=yes(?:;|$)/.test(document.cookie)}'
		. 'function gt(){window.dataLayer=window.dataLayer||[];window.dataLayer.push(arguments)}'
		. 'function load(){document.querySelectorAll("script[data-ukfd-consent=analytics][data-ukfd-src]").forEach(function(s){if(s.getAttribute("data-ran"))return;s.setAttribute("data-ran","1");var n=document.createElement("script");n.async=true;n.src=s.getAttribute("data-ukfd-src");if(s.id){n.id=s.id+"-live"}document.head.appendChild(n)})}'
		. 'function grant(){gt("consent","update",{analytics_storage:"granted"});load()}'
		. 'if(yes()){grant()}'
		. 'document.addEventListener("click",function(e){var t=e.target&&e.target.closest&&e.target.closest("[data-ukfd-cc]");if(!t)return;'
		. 'setTimeout(function(){if(yes()){grant()}else{gt("consent","update",{analytics_storage:"denied"})}},0)});})();';
	wp_print_inline_script_tag( $js, array( 'id' => 'ukfd-consent-gtag' ) );
}, 30 );
