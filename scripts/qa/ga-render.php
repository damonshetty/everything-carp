<?php
namespace IAWP {
	class REST_API {}
}

namespace {
	ini_set( 'display_errors', 'stderr' );
	error_reporting( E_ALL );
	if ( 3 !== count( $argv ) ) {
		fwrite( STDERR, "usage: php ga-render.php consent-mode.php ukfd-iawp-privacy.php\n" );
		exit( 1 );
	}
	define( 'ABSPATH', __DIR__ );
	$ukfd_actions = array();
	$ukfd_filters = array();

	function add_action( $hook, $cb, $pri = 10, $n = 1 ) {
		global $ukfd_actions;
		$ukfd_actions[ $hook ][ (int) $pri ][] = $cb;
	}
	function add_filter( $hook, $cb, $pri = 10, $n = 1 ) {
		global $ukfd_filters;
		$ukfd_filters[ $hook ][ (int) $pri ][] = $cb;
	}
	function apply_filters( $hook, $value ) {
		global $ukfd_filters;
		$args = func_get_args();
		if ( empty( $ukfd_filters[ $hook ] ) ) {
			return $value;
		}
		ksort( $ukfd_filters[ $hook ] );
		foreach ( $ukfd_filters[ $hook ] as $cbs ) {
			foreach ( $cbs as $cb ) {
				$value   = call_user_func_array( $cb, array_slice( $args, 1 ) );
				$args[1] = $value;
			}
		}
		return $value;
	}
	function is_admin() { return false; }
	function wp_script_is( $handle, $list = '' ) { return 'google_gtagjs' === $handle; }
	function wp_print_inline_script_tag( $js, $args = array() ) {
		echo '<script id="' . htmlspecialchars( (string) ( $args['id'] ?? '' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) . '">' . $js . '</script>';
	}
	function esc_url( $url ) { return htmlspecialchars( (string) $url, ENT_QUOTES | ENT_HTML5, 'UTF-8' ); }
	function ukfd_page_url_if_live( $slug ) { return 'https://everythingcarp.co.uk/privacy-policy/'; }

	require $argv[1];
	require $argv[2];

	/* Priority 10 sits inside the mu-plugin's output buffer (priority 9) and before the wrap (priority 11). */
	add_action( 'wp_footer', function () {
		echo '<script id="independent-analytics-script">window.__iaRuns=1;</script>';
	}, 10 );

	ob_start();
	ksort( $ukfd_actions['wp_head'] );
	foreach ( $ukfd_actions['wp_head'] as $cbs ) {
		foreach ( $cbs as $cb ) {
			$cb();
		}
	}
	$head = ob_get_clean();

	$sitekit = '<script src=\'https://www.googletagmanager.com/gtag/js?id=GT-KVFT86D4&#038;cx=c\' id=\'google_gtagjs-js\' async data-wp-strategy="async"></script>';
	$other   = '<script src="https://example.com/a.js" id="other-js" async></script>';

	ob_start();
	ksort( $ukfd_actions['wp_footer'] );
	foreach ( $ukfd_actions['wp_footer'] as $cbs ) {
		foreach ( $cbs as $cb ) {
			$cb();
		}
	}
	$footer = ob_get_clean();

	echo json_encode( array(
		'head'      => $head,
		'footer'    => $footer,
		'tag'       => apply_filters( 'script_loader_tag', $sitekit, 'google_gtagjs' ),
		'other_tag' => apply_filters( 'script_loader_tag', $other, 'other' ),
		'sitekit'   => $sitekit,
	), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
}
