<?php
/**
 * Plugin Name: UKFD – analytics consent banner (Independent Analytics + Google Analytics)
 * Description: Independent Analytics (IAWP) only runs after the visitor presses Accept on a small consent banner. Before that its tracking script is inert (type="text/plain"), and its /iawp/search endpoint records nothing without the consent cookie. Also honours Do Not Track / Global Privacy Control and ignores headless/automated browsers. No IAWP plugin files are edited.
 * Version: 2.1.0
 *
 * History: 1.0.x (30 Sep 2026, FIX2-1/2) DNT/GPC/headless guard. 2.0.0 (5 Oct 2026, Damon's decision, CONSENT-BANNER): consent gate + banner.
 * 2.1.0 (19 Oct 2026, Damon: ONE banner, one Accept for both, CONSENT-V2): the wording names both our visitor stats (Independent
 * Analytics) and Google Analytics (Site Kit; the theme's inc/consent-mode.php, 1.6.13+, keeps gtag.js inert until Accept). The banner is
 * also printed when only the Google tag is present (filter ukfd_cc_banner_needed, set by the theme). Decline after an earlier Accept
 * clears Google Analytics cookies (_ga, _ga_*, _gid, _gat*) and reloads so gtag.js is gone. Reopened banner says what is on now.
 *
 * Consent record: one cookie, "ukfd_consent" = "yes" or "no", path /, 6 months, SameSite=Lax (Secure on https). It is strictly
 * necessary (it only remembers the visitor's choice) and is the only thing the banner stores. It is read by the browser (to start
 * IAWP) and by the server (to accept IAWP's view request). "Cookie settings" links ([data-ukfd-cc-open]: footer, Privacy page) reopen the banner.
 * Daily-totals counter (ukfd-stats.php) is separate and needs no consent.
 */
defined( 'ABSPATH' ) || exit;

const UKFD_CC_COOKIE = 'ukfd_consent';

function ukfd_iawp_blocked_ua( $ua ) {
	return (bool) preg_match( '/headless|phantomjs|puppeteer|playwright|selenium|webdriver|lighthouse|pagespeed|gtmetrix|pingdom|uptime|monitor|bot\b|crawl|spider|slurp|curl|wget|python|httpclient|okhttp|go-http|java\//i', (string) $ua );
}
function ukfd_cc_consented() {
	return 'yes' === ( $_COOKIE[ UKFD_CC_COOKIE ] ?? '' );
}

/* Server side: IAWP's view endpoint records nothing without consent (and never for DNT/GPC or automated browsers). */
add_filter( 'rest_pre_dispatch', function ( $result, $server, $request ) {
	if ( null !== $result || '/iawp/search' !== $request->get_route() ) {
		return $result;
	}
	$dnt = '1' === (string) ( $_SERVER['HTTP_DNT'] ?? '' ) || '1' === (string) ( $_SERVER['HTTP_SEC_GPC'] ?? '' );
	if ( ! ukfd_cc_consented() || $dnt || '' === (string) ( $_SERVER['HTTP_USER_AGENT'] ?? '' ) || ukfd_iawp_blocked_ua( $_SERVER['HTTP_USER_AGENT'] ) ) {
		return new WP_REST_Response( null, 204 );
	}
	return $result;
}, 10, 3 );

/* Browser side: IAWP prints its script at wp_footer priority 10. Capture it, make it inert, add the banner after it. */
add_action( 'wp_footer', function () {
	if ( class_exists( 'IAWP\\REST_API' ) ) {
		ob_start();
	}
}, 9 );
add_action( 'wp_footer', function () {
	if ( ! class_exists( 'IAWP\\REST_API' ) || ob_get_level() < 1 ) {
		if ( apply_filters( 'ukfd_cc_banner_needed', false ) ) { // 2.1.0: Google tag without IAWP still gets the one banner
			ukfd_cc_banner();
		}
		return;
	}
	$html  = ob_get_clean();
	$found = false;
	$guard = 'if(!(navigator.doNotTrack=="1"||window.doNotTrack=="1"||navigator.msDoNotTrack=="1"||navigator.globalPrivacyControl===true)){';
	$html  = preg_replace_callback( '#<script id="independent-analytics-script"[^>]*>(.*?)</script>#s', function ( $m ) use ( $guard, &$found ) {
		$found = true;
		$body  = preg_replace( '#^(\s*//[^\n]*\n)?#', '$1' . $guard . "\n", $m[1], 1 );
		// type="text/plain": the browser does not run it. The banner script copies it into a real script only after Accept.
		return '<script type="text/plain" id="independent-analytics-script" data-ukfd-consent="analytics">' . $body . "\n}</script>";
	}, $html );
	echo $html; // phpcs:ignore -- IAWP's own footer output, made inert
	if ( $found || apply_filters( 'ukfd_cc_banner_needed', false ) ) {
		ukfd_cc_banner();
	}
}, 11 );

/** The banner: tiny inline CSS + JS, no third-party service. Hidden until the script decides it is needed. */
function ukfd_cc_banner() {
	$privacy = function_exists( 'ukfd_page_url_if_live' ) ? ukfd_page_url_if_live( 'privacy-policy' ) : ''; // 1.5.90: no link until the page is published
	?>
<style id="ukfd-cc-css">.ukfd-cc{position:fixed;z-index:950;left:16px;bottom:16px;max-width:520px;box-sizing:border-box;background:#fff;color:#23301f;border:3px solid #3a2a12;border-radius:16px;box-shadow:0 4px 0 #3a2a12,0 10px 28px rgba(0,0,0,.18);padding:14px 16px;font:400 15px/1.45 "Nunito",Arial,sans-serif}.ukfd-cc[hidden]{display:none}.ukfd-cc p{margin:0 0 10px}.ukfd-cc p.ukfd-cc-st{font-size:13px;margin:-4px 0 10px;color:#4a5a44}.ukfd-cc a{color:#1f5130;font-weight:700}.ukfd-cc-b{display:flex;gap:10px;flex-wrap:wrap}.ukfd-cc-b button{flex:1 1 0;min-width:120px;min-height:44px;padding:10px 16px;border:3px solid #3a2a12;border-radius:999px;background:#fff;color:#23301f;font:800 15px/1 "Nunito",Arial,sans-serif;cursor:pointer}.ukfd-cc-b button:hover{background:#f3efe4}.ukfd-cc-b button:focus-visible{outline:3px solid #1b66c9;outline-offset:2px}.ukfd-cc-on body{padding-bottom:calc(var(--ukfd-cc-h,0px) + 24px)}@media (max-width:640px){.ukfd-cc{left:0;right:0;bottom:0;max-width:none;border-width:3px 0 0;border-radius:0;box-shadow:0 -6px 18px rgba(0,0,0,.18);padding:8px 10px calc(8px + env(safe-area-inset-bottom));font-size:13px;line-height:1.35;display:flex;align-items:center;gap:8px}.ukfd-cc p{margin:0;flex:1 1 auto}.ukfd-cc p.ukfd-cc-st{display:none}.ukfd-cc-b{flex:0 0 auto;gap:6px;flex-wrap:nowrap}.ukfd-cc-b button{min-width:0;flex:0 0 auto;min-height:40px;padding:8px 12px;font-size:14px;border-width:2px}.ukfd-cc .ukfd-cc-long{display:none}.ukfd-cc.ukfd-cc-re{flex-wrap:wrap}.ukfd-cc.ukfd-cc-re p.ukfd-cc-st:not([hidden]){display:block;flex:1 0 100%;order:-1;margin:0;font-size:12px}.ukfd-cc-on .uf-maptog{bottom:calc(var(--ukfd-cc-h,0px) + 24px)}.ukfd-cc-on .uf-mbar{bottom:calc(var(--ukfd-cc-h,0px) + 16px)}}</style>
<div id="ukfd-cc" class="ukfd-cc" role="region" aria-label="Cookie settings" hidden>
	<p>Can we count your visit? Accept turns on our visitor stats and Google Analytics.<span class="ukfd-cc-long"> They record which pages you view so we can improve the site. Decline keeps both off.</span> No adverts, and we never sell your data.<?php if ( $privacy ) : ?> <a href="<?php echo esc_url( $privacy ); ?>#analytics">Privacy</a><?php endif; ?></p>
	<p class="ukfd-cc-st" hidden></p>
	<div class="ukfd-cc-b"><button type="button" data-ukfd-cc="yes">Accept</button><button type="button" data-ukfd-cc="no">Decline</button></div>
</div>
<script id="ukfd-cc-js">(function(){var b=document.getElementById("ukfd-cc"),h=document.documentElement;if(!b)return;var st=b.querySelector(".ukfd-cc-st");
function get(){var m=document.cookie.match(/(?:^|;\s*)ukfd_consent=(yes|no)/);return m?m[1]:""}
function set(v){document.cookie="ukfd_consent="+v+";path=/;max-age=15552000;SameSite=Lax"+(location.protocol==="https:"?";Secure":"")}
function clr(){var d=location.hostname.split("."),ds=[""];for(var i=0;i<d.length-1;i++)ds.push(";domain=."+d.slice(i).join("."));document.cookie.split(";").forEach(function(c){var n=c.split("=")[0].trim();if(/^(_ga|_ga_.+|_gid|_gat.*)$/.test(n))ds.forEach(function(x){document.cookie=n+"=;path=/;max-age=0"+x})})}
function run(){var s=document.getElementById("independent-analytics-script");if(!s||s.getAttribute("data-ran"))return;s.setAttribute("data-ran","1");var n=document.createElement("script");n.textContent=s.textContent;document.body.appendChild(n);document.dispatchEvent(new Event("iawpSearch"))}
function show(on){b.hidden=!on;h.classList.toggle("ukfd-cc-on",on);if(on){h.style.setProperty("--ukfd-cc-h",b.offsetHeight+"px")}}
b.addEventListener("click",function(e){var t=e.target.closest("[data-ukfd-cc]");if(!t)return;var v=t.getAttribute("data-ukfd-cc"),was=get();set(v);b.classList.remove("ukfd-cc-re");show(false);if(v==="yes")run();else{clr();if(was==="yes")setTimeout(function(){location.reload()},50)}});
document.querySelectorAll("[data-ukfd-cc-show]").forEach(function(x){x.hidden=false});document.querySelectorAll("[data-ukfd-cc-open]").forEach(function(l){l.hidden=false;l.addEventListener("click",function(e){e.preventDefault();var v=get();st.hidden=!v;st.textContent=v==="yes"?"Visitor stats and Google Analytics are on. Press Decline to turn both off.":(v==="no"?"Visitor stats and Google Analytics are off. Press Accept to turn both on.":"");b.classList.add("ukfd-cc-re");show(true);b.querySelector("button").focus()})});
var v=get();if(v==="yes")run();else if(!v&&!(navigator.globalPrivacyControl===true||navigator.doNotTrack=="1"))show(true);
window.addEventListener("resize",function(){if(!b.hidden)h.style.setProperty("--ukfd-cc-h",b.offsetHeight+"px")})})();</script>
	<?php
}
