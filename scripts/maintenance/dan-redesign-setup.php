<?php
/**
 * 1.5.88 DAN-REDESIGN content setup (idempotent). Run once per site AFTER the 1.5.88 theme is in place:
 *   sudo -u www-data wp --path=/var/www/html eval-file scripts/maintenance/dan-redesign-setup.php
 * - /venues/ page = the old homepage blocks (venue finder); homepage = ukfd/home-landing.
 * - Post categories + section pages (Coming soon until posts exist), Contact page with form, Disclaimer page.
 * - "Main menu" in Appearance > Menus, assigned to the 'primary' location.
 * Never deletes anything. Existing pages are only updated when they still hold the content this script set (or are drafts).
 */
defined( 'ABSPATH' ) || exit;

function ecs_page( $slug, $title, $content, $status = 'publish', $force = false ) {
	$p = get_page_by_path( $slug, OBJECT, 'page' );
	if ( $p ) {
		if ( $force || 'publish' !== $p->post_status ) {
			wp_update_post( array( 'ID' => $p->ID, 'post_title' => $title, 'post_content' => $content, 'post_status' => $status ) );
			WP_CLI::log( "updated page /$slug/ ($p->ID)" );
		} else {
			WP_CLI::log( "kept page /$slug/ ($p->ID)" );
		}
		return (int) $p->ID;
	}
	$id = wp_insert_post( array( 'post_type' => 'page', 'post_name' => $slug, 'post_title' => $title, 'post_content' => $content, 'post_status' => $status ), true );
	WP_CLI::log( "created page /$slug/ ($id)" );
	return (int) $id;
}

// 1) Venues page = old homepage blocks (From the bank no longer injected; newsletter injected after Recent when switched on).
$old_home = "<!-- wp:ukfd/home-hero /-->\n\n<!-- wp:ukfd/home-types /-->\n\n<!-- wp:ukfd/home-map /-->\n\n<!-- wp:ukfd/home-night /-->\n\n<!-- wp:ukfd/home-recent /-->\n\n<!-- wp:ukfd/home-places /-->";
ecs_page( 'venues', 'Find a venue', $old_home );

// 2) Homepage content.
$front = (int) get_option( 'page_on_front' );
if ( $front ) {
	$c = get_post_field( 'post_content', $front );
	if ( false !== strpos( $c, 'wp:ukfd/home-hero' ) ) {
		update_post_meta( $front, '_ukfd_pre_188_content', $c ); // backup of the old homepage content
		wp_update_post( array( 'ID' => $front, 'post_content' => '<!-- wp:ukfd/home-landing /-->' ) );
		WP_CLI::log( "homepage ($front) -> ukfd/home-landing (old content saved in _ukfd_pre_188_content)" );
	}
}

// 3) Categories + section pages.
foreach ( ukfd_sections() as $k => $s ) {
	if ( ! $s[2] ) {
		continue;
	}
	if ( ! term_exists( $s[2], 'category' ) ) {
		wp_insert_term( $s[0], 'category', array( 'slug' => $s[2] ) );
		WP_CLI::log( "created category {$s[2]}" );
	}
	$body = "<!-- wp:paragraph -->\n<p>" . esc_html( $s[3] ) . "</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:shortcode -->\n[ec_section_posts category=\"{$s[2]}\"]\n<!-- /wp:shortcode -->";
	ecs_page( $s[1], $s[0], $body );
}

// 4) Contact page (draft until now) with the form.
$contact = <<<HTML
<!-- wp:paragraph -->
<p>Got a question, a story for the news pages or a catch report to share? Send us a message and we'll reply by email.</p>
<!-- /wp:paragraph -->

<!-- wp:shortcode -->
[ec_contact_form]
<!-- /wp:shortcode -->

<!-- wp:heading -->
<h2>Something wrong on a listing?</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>The quickest way is the "Report a change" link on the venue's page. We check every change against the venue's own website or club before we update the listing.</p>
<!-- /wp:paragraph -->
HTML;
ecs_page( 'contact', 'Contact us', $contact );

// 5) Disclaimer (Dan's text; YouTube / automated summary sections left out, contact details pending).
$disc = <<<HTML
<!-- wp:heading -->
<h2>General disclaimer</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>The information on everythingcarp.co.uk is provided for general informational purposes only. While we strive to keep the information accurate and up-to-date, we make no representations or warranties of any kind, express or implied, about the completeness, accuracy, reliability, suitability, or availability of the website or the information contained on the website.</p>
<!-- /wp:paragraph -->
<!-- wp:heading -->
<h2>Fishing venue information</h2>
<!-- /wp:heading -->
<!-- wp:heading {"level":3} -->
<h3>Always contact venues directly</h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>Before visiting any fishing venue:</p>
<!-- /wp:paragraph -->
<!-- wp:list -->
<ul><li>Contact the venue directly to confirm current prices and availability</li><li>Check opening times, booking requirements, and any restrictions</li><li>Verify facilities, amenities, and current fishing conditions</li><li>Confirm any specific rules or regulations</li></ul>
<!-- /wp:list -->
<!-- wp:heading {"level":3} -->
<h3>Fishing conditions</h3>
<!-- /wp:heading -->
<!-- wp:list -->
<ul><li>Fish stocks, sizes, and species may vary from information provided</li><li>Weather and seasonal conditions affect fishing success</li><li>Past performance or reviews do not guarantee future results</li><li>Fishing success depends on many factors beyond venue quality</li></ul>
<!-- /wp:list -->
<!-- wp:heading -->
<h2>Safety and legal compliance</h2>
<!-- /wp:heading -->
<!-- wp:heading {"level":3} -->
<h3>Fishing safety</h3>
<!-- /wp:heading -->
<!-- wp:list -->
<ul><li>Always prioritise safety when fishing</li><li>Be aware of water conditions and weather</li><li>Use appropriate safety equipment</li><li>Fish with others when possible, especially in remote locations</li></ul>
<!-- /wp:list -->
<!-- wp:heading {"level":3} -->
<h3>Legal compliance</h3>
<!-- /wp:heading -->
<!-- wp:list -->
<ul><li>Users must comply with all applicable fishing laws and regulations</li><li>Obtain necessary licences and permits</li><li>Respect private property and access rights</li><li>Follow Environment Agency guidelines and local bylaws</li></ul>
<!-- /wp:list -->
<!-- wp:heading -->
<h2>Contact information</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>For questions about this disclaimer or to report inaccuracies:</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p><mark class="uf-ph">[Contact details to be added once the business/legal details are decided]</mark></p>
<!-- /wp:paragraph -->
HTML;
ecs_page( 'disclaimer', 'Disclaimer', $disc );

// 6) Main menu (Appearance > Menus), assigned to 'primary'. Built only if the location is empty.
$locs = get_nav_menu_locations();
if ( empty( $locs['primary'] ) ) {
	$m = wp_get_nav_menu_object( 'Main menu' );
	$mid = $m ? $m->term_id : wp_create_nav_menu( 'Main menu' );
	if ( ! $m ) {
		$items = array();
		foreach ( ukfd_sections() as $k => $s ) {
			$items[] = array( $s[0], $s[1] );
		}
		$items[] = array( 'Contact us', 'contact' );
		foreach ( $items as $i => $it ) {
			$p = get_page_by_path( $it[1] );
			wp_update_nav_menu_item( $mid, 0, array(
				'menu-item-title'     => $it[0],
				'menu-item-object'    => 'page',
				'menu-item-object-id' => $p->ID,
				'menu-item-type'      => 'post_type',
				'menu-item-status'    => 'publish',
				'menu-item-position'  => $i + 1,
			) );
		}
	}
	$locs['primary'] = $mid;
	set_theme_mod( 'nav_menu_locations', $locs );
	WP_CLI::log( "menu 'Main menu' ($mid) -> primary" );
}
ukfd_flush_cache();
flush_rewrite_rules( false );
WP_CLI::success( 'Dan redesign content in place.' );
