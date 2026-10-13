<?php
/**
 * 1.5.86 PAGE-SECTIONS: ready-made "Everything Carp" block patterns Dan can insert into any page
 * (editor: + > Patterns > Everything Carp). Built from core blocks only, so they stay editable and
 * survive theme updates. Styling: assets/css/sections.css (front end + editor). Slider behaviour:
 * assets/js/sections.js (progressive enhancement of a core Gallery with class "ec-slider"; without JS
 * it is still a swipeable scroll-snap strip). FAQ: core Details blocks inside a group with class
 * "ec-faq"; FAQPage JSON-LD is built from the same visible text. How-to: docs/page-sections.md.
 */
defined( 'ABSPATH' ) || exit;

/** Does this post's content use one of our sections? */
function ukfd_sections_used( $post = null ) {
	$post = get_post( $post );
	return $post && false !== strpos( (string) $post->post_content, 'ec-' ) && preg_match( '/\bec-(slider|banner|vlsec|trip|faq|cta)\b/', $post->post_content );
}

add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_singular() || ! ukfd_sections_used() ) {
		return;
	}
	list( $u, $v ) = ukfd_asset( 'assets/css/sections.css' );
	wp_enqueue_style( 'ukfd-sections', $u, array( 'ukfd' ), $v );
	if ( false !== strpos( get_post()->post_content, 'ec-slider' ) ) {
		ukfd_enqueue_js( 'ukfd-sections', 'assets/js/sections.js' );
	}
}, 30 );

add_action( 'after_setup_theme', function () {
	add_theme_support( 'editor-styles' );
	add_editor_style( 'assets/css/sections.css' );
} );

/** Pattern category + patterns. */
add_action( 'init', function () {
	if ( ! function_exists( 'register_block_pattern' ) ) {
		return;
	}
	register_block_pattern_category( 'everything-carp', array( 'label' => 'Everything Carp', 'description' => 'Ready-made Everything Carp page sections.' ) );
	$img = UKFD_URI . '/assets/img/';
	$c   = array( 'everything-carp' );

	register_block_pattern( 'ukfd/ec-slider', array(
		'title'       => 'Image slider',
		'description' => 'Swipeable photo slider. Replace the photos and fill in each photo\'s Alternative text.',
		'categories'  => $c,
		'keywords'    => array( 'slider', 'carousel', 'gallery', 'photos' ),
		'content'     => '<!-- wp:gallery {"linkTo":"none","sizeSlug":"large","className":"ec-slider"} -->
<figure class="wp-block-gallery has-nested-images columns-default is-cropped ec-slider"><!-- wp:image {"sizeSlug":"large","linkDestination":"none"} -->
<figure class="wp-block-image size-large"><img src="' . esc_url( $img . 'hero-day-1280.webp' ) . '" alt="Carp angler\'s bivvy and rods beside a lake on a sunny morning"/><figcaption class="wp-element-caption">Early morning on the bank</figcaption></figure>
<!-- /wp:image -->

<!-- wp:image {"sizeSlug":"large","linkDestination":"none"} -->
<figure class="wp-block-image size-large"><img src="' . esc_url( $img . 'night-lake-1280.webp' ) . '" alt="A still lake at night with a bivvy lit up on the far bank"/><figcaption class="wp-element-caption">Night sessions</figcaption></figure>
<!-- /wp:image -->

<!-- wp:image {"sizeSlug":"large","linkDestination":"none"} -->
<figure class="wp-block-image size-large"><img src="' . esc_url( $img . 'venue-strip-1280.webp' ) . '" alt="Tree-lined fishing lake with wooden swims along the bank"/><figcaption class="wp-element-caption">Lodges and lakes across the UK</figcaption></figure>
<!-- /wp:image --></figure>
<!-- /wp:gallery -->',
	) );

	register_block_pattern( 'ukfd/ec-banner', array(
		'title'      => 'Intro banner',
		'categories' => $c,
		'keywords'   => array( 'hero', 'banner', 'intro', 'header' ),
		'content'    => '<!-- wp:group {"className":"ec-banner","layout":{"type":"constrained"}} -->
<div class="wp-block-group ec-banner"><!-- wp:paragraph {"className":"ec-kicker"} -->
<p class="ec-kicker">Carp fishing guide</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2,"className":"ec-banner-title"} -->
<h2 class="wp-block-heading ec-banner-title">Carp venues with hot tubs</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"ec-banner-text"} -->
<p class="ec-banner-text">Fish all day, then sink into a hot tub at your lodge. Every venue below is checked against the fishery\'s own website.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"className":"ec-btns"} -->
<div class="wp-block-buttons ec-btns"><!-- wp:button {"className":"ec-btn-gold"} -->
<div class="wp-block-button ec-btn-gold"><a class="wp-block-button__link wp-element-button" href="#venues">See the venues</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->',
	) );

	register_block_pattern( 'ukfd/ec-venue-list', array(
		'title'       => 'Venue list section',
		'description' => 'Heading, short intro and a live [venue_list]. Change the shortcode options to match the page.',
		'categories'  => $c,
		'keywords'    => array( 'venues', 'list', 'venue_list', 'fisheries' ),
		'content'     => '<!-- wp:group {"anchor":"venues","className":"ec-vlsec","layout":{"type":"default"}} -->
<div id="venues" class="wp-block-group ec-vlsec"><!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">Venues with hot tubs</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>This list updates itself as venues are added or checked.</p>
<!-- /wp:paragraph -->

<!-- wp:shortcode -->
[venue_list hot_tub="yes"]
<!-- /wp:shortcode --></div>
<!-- /wp:group -->',
	) );

	register_block_pattern( 'ukfd/ec-trip', array(
		'title'      => 'Plan your trip box',
		'categories' => $c,
		'keywords'   => array( 'plan', 'trip', 'checklist', 'tips' ),
		'content'    => '<!-- wp:group {"className":"ec-trip","layout":{"type":"default"}} -->
<div class="wp-block-group ec-trip"><!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">Plan your trip</h2>
<!-- /wp:heading -->

<!-- wp:list {"className":"ec-ticks"} -->
<ul class="wp-block-list ec-ticks"><!-- wp:list-item -->
<li><strong>Rod licence:</strong> anyone 13 or over in England and Wales needs one. <a href="/rod-licence/">How to get one</a></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><strong>Book early:</strong> lodges with hot tubs fill up fast in spring and autumn.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><strong>Check the rules:</strong> each fishery sets its own rules on rigs, bait and unhooking mats.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><strong>Weather:</strong> every venue page shows the local forecast.</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:group -->',
	) );

	register_block_pattern( 'ukfd/ec-faq', array(
		'title'       => 'FAQ',
		'description' => 'Questions that open and close. Add more by duplicating a question. Also tells Google these are FAQs.',
		'categories'  => $c,
		'keywords'    => array( 'faq', 'questions', 'answers' ),
		'content'     => '<!-- wp:group {"className":"ec-faq","layout":{"type":"default"}} -->
<div class="wp-block-group ec-faq"><!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">Frequently asked questions</h2>
<!-- /wp:heading -->

<!-- wp:details -->
<details class="wp-block-details"><summary>Do I need a rod licence?</summary><!-- wp:paragraph -->
<p>Yes. Anyone aged 13 or over fishing for freshwater fish in England and Wales needs a rod licence, as well as the fishery\'s own ticket.</p>
<!-- /wp:paragraph --></details>
<!-- /wp:details -->

<!-- wp:details -->
<details class="wp-block-details"><summary>Can I bring my dog?</summary><!-- wp:paragraph -->
<p>It depends on the venue. Check the fishery\'s own website or give them a call before you book.</p>
<!-- /wp:paragraph --></details>
<!-- /wp:details -->

<!-- wp:details -->
<details class="wp-block-details"><summary>How do you check the venue information?</summary><!-- wp:paragraph -->
<p>We take facts like hot tubs, lodges and ticket prices from each fishery\'s official website, and show when we last checked.</p>
<!-- /wp:paragraph --></details>
<!-- /wp:details --></div>
<!-- /wp:group -->',
	) );

	register_block_pattern( 'ukfd/ec-cta', array(
		'title'      => 'Call to action',
		'categories' => $c,
		'keywords'   => array( 'cta', 'button', 'call to action' ),
		'content'    => '<!-- wp:group {"className":"ec-cta","layout":{"type":"default"}} -->
<div class="wp-block-group ec-cta"><!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">Find carp fishing near you</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Search over 1,200 venues by distance, species, night fishing and lodges.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"className":"ec-btns"} -->
<div class="wp-block-buttons ec-btns"><!-- wp:button {"className":"ec-btn-gold"} -->
<div class="wp-block-button ec-btn-gold"><a class="wp-block-button__link wp-element-button" href="/places/">Search venues</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->',
	) );
} );

/** FAQPage JSON-LD from the visible ec-faq Details blocks (question = summary text, answer = the inner blocks). */
function ukfd_sections_faq_items( $blocks, &$out, $in = false ) {
	foreach ( $blocks as $b ) {
		$cls  = isset( $b['attrs']['className'] ) ? (string) $b['attrs']['className'] : '';
		$here = $in || preg_match( '/\bec-faq\b/', $cls );
		if ( $here && 'core/details' === $b['blockName'] ) {
			$q = '';
			if ( preg_match( '#<summary[^>]*>(.*?)</summary>#s', $b['innerHTML'], $m ) ) {
				$q = trim( wp_strip_all_tags( $m[1] ) );
			}
			$a = '';
			foreach ( $b['innerBlocks'] as $ib ) {
				$a .= ' ' . render_block( $ib );
			}
			$a = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $a ) ) );
			if ( '' !== $q && '' !== $a ) {
				$out[] = array( '@type' => 'Question', 'name' => $q, 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $a ) );
			}
			continue;
		}
		if ( ! empty( $b['innerBlocks'] ) ) {
			ukfd_sections_faq_items( $b['innerBlocks'], $out, $here );
		}
	}
}
add_action( 'wp_head', function () {
	if ( ! is_singular() || ! ukfd_sections_used() || false === strpos( get_post()->post_content, 'ec-faq' ) ) {
		return;
	}
	$items = array();
	ukfd_sections_faq_items( parse_blocks( get_post()->post_content ), $items );
	if ( ! $items ) {
		return;
	}
	echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_slice( $items, 0, 20 ) ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . "</script>\n";
}, 40 );
