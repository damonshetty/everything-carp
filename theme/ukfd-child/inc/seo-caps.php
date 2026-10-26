<?php
/**
 * 1.6.3 SEO-CAPS (REVIEW-162 S4–S6), theme level only; no page content or Yoast field is edited.
 * - Titles over 60 characters are shortened: ": N venues" is dropped, then the part after ":" / " – ", then a short
 *   name for known long titles, then a cut at a word. A title typed in Yoast for that page is left alone.
 * - Meta descriptions (theme- and Yoast-printed) are capped at 150 characters, cut at a word, unless typed in Yoast.
 * - Self-canonical on pages, the homepage, /venues/ and keyword search (s only) when nothing else printed one
 *   (Yoast prints no canonical while the site is noindex). Search pages also keep noindex,follow.
 */
defined( 'ABSPATH' ) || exit;

const UKFD_TITLE_MAX = 60;
const UKFD_DESC_MAX  = 150;

/** Yoast field typed for the current singular page / front page ('' when none). */
function ukfd_cap_yoast_field( $key ) {
	$pid = is_front_page() ? (int) get_option( 'page_on_front' ) : ( is_singular() ? get_queried_object_id() : 0 );
	return $pid ? trim( (string) get_post_meta( $pid, $key, true ) ) : '';
}

/** 1.6.36 (review-seo-1635): descriptions are cut at a sentence end if one is late enough, else at a word, with no "…". */
function ukfd_cap_desc( $s, $max = UKFD_DESC_MAX ) {
	$s = trim( preg_replace( '/\s+/u', ' ', (string) $s ) );
	if ( mb_strlen( $s ) <= $max ) {
		return $s;
	}
	$cut = mb_substr( $s, 0, $max );
	if ( preg_match( '/^(.*[.!?])\s/u', $cut . ' ', $m ) && mb_strlen( $m[1] ) >= $max * 0.55 ) {
		return $m[1];
	}
	$sp = mb_strrpos( $cut, ' ' );
	if ( false !== $sp && $sp > $max * 0.6 ) {
		$cut = mb_substr( $cut, 0, $sp );
	}
	$cut = rtrim( $cut, " ,;:–-—(&" );
	return preg_replace( '/\s+(?:and|or|the|a|an|of|in|to|for|with|on|at|from|by|our|your|all)$/iu', '', $cut );
}

function ukfd_cap_words( $s, $max ) {
	$s = trim( preg_replace( '/\s+/u', ' ', (string) $s ) );
	if ( mb_strlen( $s ) <= $max ) {
		return $s;
	}
	$cut = mb_substr( $s, 0, $max - 1 );
	$sp  = mb_strrpos( $cut, ' ' );
	if ( false !== $sp && $sp > $max * 0.6 ) {
		$cut = mb_substr( $cut, 0, $sp );
	}
	return rtrim( $cut, " ,;:–-—(" ) . '…';
}

function ukfd_cap_title( $t ) {
	$t = html_entity_decode( (string) $t, ENT_QUOTES, 'UTF-8' );
	if ( mb_strlen( $t ) <= UKFD_TITLE_MAX ) {
		return $t;
	}
	$suffix = '';
	if ( preg_match( '/^(.*?)(\s[|–-]\s[^|–-]+)$/u', $t, $m ) ) {
		$main   = $m[1];
		$suffix = $m[2];
	} else {
		$main = $t;
	}
	$room  = UKFD_TITLE_MAX - mb_strlen( $suffix );
	$short = apply_filters( 'ukfd_short_titles', array(
		'Carp fishing with lodges, cabins or cottages on site' => 'Carp lakes with lodges & cabins',
		'Carp fishing guides by county, city and feature'      => 'Carp fishing guides by county and city',
	) );
	$tries = array(
		$main,
		preg_replace( '/:\s*[\d,]+\s+(?:–\s*[\d,]+\s+)?(?:venues?|waters?)\b.*$/u', '', $main ),
	);
	$tries[] = $short[ $main ] ?? $main;
	$tries[] = preg_replace( '/\s*(?::|\s–\s).*$/u', '', $main );
	foreach ( $tries as $x ) {
		if ( '' !== trim( $x ) && mb_strlen( $x ) <= $room ) {
			return $x . $suffix;
		}
	}
	return ukfd_cap_words( end( $tries ), $room ) . $suffix;
}

add_filter( 'pre_get_document_title', function ( $t ) {
	if ( '' === (string) $t || '' !== ukfd_cap_yoast_field( '_yoast_wpseo_title' ) ) {
		return $t;
	}
	return ukfd_cap_title( $t );
}, PHP_INT_MAX - 1 );

/* Yoast-built titles (pages without a theme title). */
add_filter( 'wpseo_title', function ( $t ) {
	return '' !== ukfd_cap_yoast_field( '_yoast_wpseo_title' ) ? $t : ukfd_cap_title( $t );
}, 99 );

/*
 * 1.6.3b: social titles. On theme-rendered pages (guides, venue lists, nation/town pages, search, venues) Yoast's
 * og:title / twitter:title came from the underlying WP object ("Our Blog", "Places Archive", "You searched for …").
 * Use the page's own capped <title> instead, unless a title is typed in Yoast for that page. Yoast fields untouched.
 */
function ukfd_cap_social_title( $t ) {
	if ( is_admin() || is_front_page() || '' !== ukfd_cap_yoast_field( '_yoast_wpseo_title' ) ) {
		return $t;
	}
	$d = html_entity_decode( (string) wp_get_document_title(), ENT_QUOTES, 'UTF-8' );
	return '' !== trim( $d ) ? $d : $t;
}
add_filter( 'wpseo_opengraph_title', 'ukfd_cap_social_title', 99 );
add_filter( 'wpseo_twitter_title', 'ukfd_cap_social_title', 99 );

/* Head pass: cap descriptions, add a missing canonical. */
add_action( 'wp_head', function () {
	if ( ! is_admin() && ! is_feed() ) {
		ob_start();
		$GLOBALS['ukfd_cap_ob'] = true;
	}
}, -9999 );
add_action( 'wp_head', function () {
	if ( empty( $GLOBALS['ukfd_cap_ob'] ) ) {
		return;
	}
	$GLOBALS['ukfd_cap_ob'] = false;
	echo ukfd_cap_head( (string) ob_get_clean() ); // phpcs:ignore
}, PHP_INT_MAX );

function ukfd_cap_canonical_url() {
	if ( is_front_page() ) {
		return home_url( '/' );
	}
	if ( isset( $_GET['geodir_search'] ) || is_search() ) {
		$kw = trim( (string) get_search_query( false ) );
		return '' === $kw || ! empty( $_GET['sgeo_lat'] ) ? '' : add_query_arg( array( 'geodir_search' => '1', 'stype' => 'gd_place', 's' => rawurlencode( $kw ) ), ukfd_search_url() );
	}
	if ( function_exists( 'geodir_is_page' ) && geodir_is_page( 'add-listing' ) ) {
		return strtok( home_url( add_query_arg( array() ) ), '?' ); // 1.6.42: the form page itself, not /add-listing/ (which 302s here)
	}
	if ( is_page() || is_singular() ) {
		return (string) get_permalink( get_queried_object_id() );
	}
	return '';
}

function ukfd_cap_head( $h ) {
	if ( '' === ukfd_cap_yoast_field( '_yoast_wpseo_metadesc' ) ) {
		$h = preg_replace_callback( '/(<meta\s+(?:name="description"|property="og:description"|name="twitter:description")\s+content=")([^"]*)(")/i', function ( $m ) {
			$d = html_entity_decode( $m[2], ENT_QUOTES, 'UTF-8' );
			return mb_strlen( $d ) <= UKFD_DESC_MAX ? $m[0] : $m[1] . esc_attr( ukfd_cap_desc( $d ) ) . $m[3];
		}, $h );
	}
	// 1.6.36: pages with no description at all (rod licence) get a short factual one; a Yoast-typed one always wins.
	if ( ! preg_match( '/<meta\s+name=["\']description["\']/i', $h ) && is_page() ) {
		$fd = apply_filters( 'ukfd_page_fallback_desc', array(
			'rod-licence' => 'Which rod licence or permit you need to fish in England, Wales, Scotland and Northern Ireland, with prices and links to the official government pages.',
		) );
		$slug = (string) get_post_field( 'post_name', get_queried_object_id() );
		if ( isset( $fd[ $slug ] ) ) {
			$h .= sprintf( '<meta name="description" content="%s">' . "\n", esc_attr( $fd[ $slug ] ) );
		}
	}
	// 1.6.3b: one og:title / twitter:title only (inc/ai-search.php also printed an uncapped one after Yoast's).
	foreach ( array( 'property="og:title"', 'name="twitter:title"' ) as $k ) {
		$n = 0;
		$h = preg_replace_callback( '/<meta\s+' . preg_quote( $k, '/' ) . '\s+content="[^"]*"\s*\/?>\s*/i', function ( $m ) use ( &$n ) {
			return 0 === $n++ ? $m[0] : '';
		}, $h );
	}
	// 1.6.8: every search page (/?s= and /search/?s=) carries noindex,follow. Yoast prints it already; this only adds one
	// when nothing printed a robots meta (e.g. Yoast off), so there is never a second, conflicting tag.
	if ( is_search() && ! preg_match( '/<meta\s+name=["\']robots["\']/i', $h ) ) {
		$h .= '<meta name="robots" content="noindex, follow">' . "\n";
	}
	if ( false === stripos( $h, 'rel="canonical"' ) && false === stripos( $h, "rel='canonical'" ) && ! is_404() ) {
		$u = ukfd_cap_canonical_url();
		if ( '' !== $u ) {
			$h .= sprintf( '<link rel="canonical" href="%s">' . "\n", esc_url( $u ) );
		}
	}
	return $h;
}
