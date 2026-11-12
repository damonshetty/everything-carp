<?php
/**
 * 1.6.69.2 (owner request 7 Nov 2026, review fix): Google Analytics page views are counted without waiting
 * for Accept, except where this browser already stored ukfd_consent=no (an earlier Decline of both tools) or sends
 * Do Not Track / Global Privacy Control. That stored "no" is not rewritten on load. Independent Analytics still waits
 * for Accept (mu-plugins/ukfd-iawp-privacy.php). A new Decline is stored as ukfd_consent=ia-off so it is not confused
 * with the earlier full refusal. This is a temporary measurement change, not a legal compliance sign-off.
 *
 * Two layers, both theme-side so Dan's Site Kit settings, connection and dashboard are untouched:
 *  1. Google Consent Mode v2 default, printed first in <head> (wp_head priority 0, before Site Kit's own snippets).
 *     analytics_storage is granted unless Do Not Track, Global Privacy Control, or ukfd_consent=no is set.
 *     The same four browser checks are used here, in the footer loader, in the banner, and around the Independent Analytics script.
 *     ad_storage, ad_user_data, ad_personalization, functionality_storage and personalization_storage stay denied.
 *     security_storage stays granted. ads_data_redaction stays on and url_passthrough stays off. No advertising features
 *     and no extra user id are added here.
 *  2. Site Kit's external gtag.js (script handle google_gtagjs) is still printed inert (type="text/plain", src kept in
 *     data-ukfd-src) so the cached HTML is the same for everyone. The footer then loads that script once, unless blocked
 *     as above. ukfd_consent=ia-off does not block it. ukfd_consent=yes does not load it a second time.
 *  Off switch: add_filter( 'ukfd_gtag_consent_gate', '__return_false' ). Quiz, learn and game pages use that switch and
 *  also remove the Google tag, so they still do not load Google Analytics.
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
		. '(function(){var b=navigator.doNotTrack=="1"||window.doNotTrack=="1"||navigator.msDoNotTrack=="1"||navigator.globalPrivacyControl===true||/(?:^|;\s*)ukfd_consent=no(?:;|$)/.test(document.cookie);'
		. 'gtag("consent","default",{analytics_storage:b?"denied":"granted",ad_storage:"denied",ad_user_data:"denied",ad_personalization:"denied",functionality_storage:"denied",personalization_storage:"denied",security_storage:"granted",wait_for_update:0});'
		. 'gtag("set","ads_data_redaction",true);gtag("set","url_passthrough",false);})();';
	wp_print_inline_script_tag( $js, array( 'id' => 'ukfd-consent-default' ) );
}, 0 );

/* 2. Site Kit's external gtag.js stays inert in the HTML. The footer loads it unless Do Not Track or Global Privacy Control is set. Inline gtag() calls still queue. */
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

/* Load gtag.js once unless Do Not Track, Global Privacy Control, or a stored ukfd_consent=no blocks it.
   ukfd_consent=ia-off is a new Decline of visitor statistics only, so it does not block Google Analytics. */
add_action( 'wp_footer', function () {
	if ( ! ukfd_gtag_gate_on() ) {
		return;
	}
	$js = '(function(){function blocked(){return navigator.doNotTrack=="1"||window.doNotTrack=="1"||navigator.msDoNotTrack=="1"||navigator.globalPrivacyControl===true||/(?:^|;\s*)ukfd_consent=no(?:;|$)/.test(document.cookie)}'
		. 'function load(){if(blocked())return;document.querySelectorAll("script[data-ukfd-consent=analytics][data-ukfd-src]").forEach(function(s){if(s.getAttribute("data-ran"))return;s.setAttribute("data-ran","1");var n=document.createElement("script");n.async=true;n.src=s.getAttribute("data-ukfd-src");if(s.id){n.id=s.id+"-live"}document.head.appendChild(n)})}'
		. 'load();})();';
	wp_print_inline_script_tag( $js, array( 'id' => 'ukfd-consent-gtag' ) );
}, 30 );


/**
 * 1.6.69.8: Site Kit registers gtag on template_redirect (priority 10). Virtual pages that
 * printed the document and exited at priority 5 never got the tag. Guides, club hubs and the
 * trip planner now render at priority 11, after that registration. Canonical redirects are
 * cancelled because these URLs have no post (the same reason they used to exit early).
 * Quiz, learn and game pages stay on priority 5 and keep ukfd_gtag_consent_gate off.
 */
function ukfd_virtual_page_gets_gtag() {
	return ( '' !== (string) get_query_var( 'ukfd_guide' ) )
		|| ( '' !== (string) get_query_var( 'ukfd_club' ) )
		|| ( '' !== (string) get_query_var( 'ukfd_trip' ) );
}
add_filter( 'redirect_canonical', function ( $url ) {
	return ukfd_virtual_page_gets_gtag() ? false : $url;
}, 0 );
