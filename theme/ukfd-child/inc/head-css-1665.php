<?php
/**
 * 1.6.65 HEAD-CSS: the <head> carried ~35 KB of inline <style> blocks on every page (WordPress core block styles and
 * global styles, the BlockStrap parent, AyeCode UI and two theme blocks). Each run of back-to-back inline blocks is
 * written once to a content-hashed file in uploads/ukfd-head/ and linked in the same place, so the cascade order is
 * unchanged and browsers cache it. Left inline on purpose: ukfd-crit-text (text-page critical CSS, see speed.php),
 * the local @font-face block, blocks with a media attribute, and anything if the file can't be written.
 * Off switch: option ukfd_head_css_off = 1.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function ukfd_head_css_active() {
	return ! is_admin() && ! is_feed() && ! is_embed() && ! is_customize_preview() && ! wp_doing_ajax()
		&& ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) && ! get_option( 'ukfd_head_css_off' );
}

add_action( 'wp_head', function () {
	if ( ukfd_head_css_active() ) {
		$GLOBALS['ukfd_head_css_ob'] = ob_start();
	}
}, -100000 );

add_action( 'wp_head', function () {
	if ( empty( $GLOBALS['ukfd_head_css_ob'] ) ) {
		return;
	}
	$GLOBALS['ukfd_head_css_ob'] = false;
	$html = (string) ob_get_clean();
	echo ukfd_head_css_rewrite( $html ); // phpcs:ignore WordPress.Security.EscapeOutput
}, PHP_INT_MAX );

/** Movable = <style> or <style id="..."> with no other attributes, not the critical text-page block. */
function ukfd_head_css_rewrite( $html ) {
	$up = wp_upload_dir( null, false );
	if ( ! empty( $up['error'] ) ) {
		return $html;
	}
	$dir = trailingslashit( $up['basedir'] ) . 'ukfd-head';
	$url = trailingslashit( set_url_scheme( $up['baseurl'] ) ) . 'ukfd-head';
	$re  = '#(?:\s*<style(?: id=["\'](?!ukfd-crit-text)[A-Za-z0-9_-]+["\'])?>.*?</style>)+#s';
	$n   = 0;
	return (string) preg_replace_callback( $re, function ( $m ) use ( $dir, $url, &$n ) {
		preg_match_all( '#<style(?: id=["\']([A-Za-z0-9_-]+)["\'])?>(.*?)</style>#s', $m[0], $b, PREG_SET_ORDER );
		$css = '';
		foreach ( $b as $x ) {
			$c = preg_replace( '#\n?/\*\# sourceURL=[^*]*\*/#', '', $x[2] );
			$css .= '/* ' . ( '' !== $x[1] ? $x[1] : 'inline' ) . " */\n" . trim( $c ) . "\n";
		}
		if ( strlen( $css ) < 400 ) { // tiny: not worth a request
			return $m[0];
		}
		$name = 'h-' . substr( md5( $css ), 0, 12 ) . '.css';
		$file = $dir . '/' . $name;
		if ( ! is_file( $file ) ) {
			if ( ! wp_mkdir_p( $dir ) ) {
				return $m[0];
			}
			$tmp = $file . '.' . wp_generate_password( 6, false ) . '.tmp';
			if ( false === @file_put_contents( $tmp, $css ) || ! @rename( $tmp, $file ) ) {
				@unlink( $tmp );
				if ( ! is_file( $file ) ) {
					return $m[0];
				}
			}
		}
		$n++;
		return "\n<link rel='stylesheet' id='ukfd-head-" . $n . "-css' href='" . esc_url( $url . '/' . $name ) . "' media='all' />";
	}, $html );
}
