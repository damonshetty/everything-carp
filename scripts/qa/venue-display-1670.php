<?php
/**
 * 1.6.70 venue display checks. No WordPress and no database.
 *   php scripts/qa/venue-display-1670.php
 * Exit 1 when any assertion fails.
 *
 * Covers: unknown-field filler is not rendered, a plain night=yes stays
 * "Night fishing allowed", and a published eligibility note (Langold wording)
 * is kept on the public label and in the meta sentence. £0 prices stay hidden.
 */
define( 'ABSPATH', __DIR__ );

$root = dirname( __DIR__, 2 );
require $root . '/theme/ukfd-child/inc/notes.php';
require $root . '/theme/ukfd-child/inc/venue-display.php';
require $root . '/theme/ukfd-child/inc/data.php';

$fail = 0;
$ok   = function ( $cond, $name ) use ( &$fail ) {
	if ( $cond ) {
		echo "PASS\t{$name}\n";
		return;
	}
	$fail++;
	echo "FAIL\t{$name}\n";
};

$langold = 'Night-season ticket holders only';
$price   = 'Coarse prices rise from 1 January 2027 (official website).';

$ok( 'Night fishing: ' . $langold === ukfd_night_chip_label( 'yes', $langold ), 'langold yes keeps ticket-holder eligibility' );
$ok( 'Night fishing allowed' === ukfd_night_chip_label( 'yes', '' ), 'plain yes stays Night fishing allowed' );
$ok( 'Night fishing allowed' === ukfd_night_chip_label( 'yes', $price ), 'price note is not treated as eligibility' );
$ok( 'Night fishing allowed' === ukfd_night_chip_label( 'yes', 'night price listed' ), 'import price flag is not eligibility' );
$ok( 'Night fishing allowed' === ukfd_night_chip_label( 'yes', 'Bivvies only. No fires.' ), 'gear-only note stays unconditional allowed' );
$ok( 'Night fishing allowed' === ukfd_night_chip_label( 'yes', 'Bailiffs visit by appointment.' ), 'unrelated appointment note is not eligibility' );
$ok( 'No night fishing' === ukfd_night_chip_label( 'no', $langold ), 'stored no is not rewritten from notes' );
$ok( '' === ukfd_night_chip_label( '', $langold ), 'blank night stays hidden' );
$ok( '' === ukfd_night_chip_label( 'unclear', $langold ), 'unclear night stays hidden' );
$ok( 'Night fishing: members only' === ukfd_night_chip_label( 'members only', $langold ), 'free-text night value is kept and notes are not mixed in' );
$ok( 'Night fishing: yes (some lakes)' === ukfd_night_chip_label( 'yes (some lakes)', '' ), 'yes-with-detail is not flattened to allowed' );
$ok( 'Night fishing: lodge guests only' === ukfd_night_chip_label( 'yes', 'lodge guests only' ), 'lodge guests only is shown' );
$ok( 'Night fishing: Specimen lakes 7 & 8 only' === ukfd_night_chip_label( 'yes', 'Specimen lakes 7 & 8 only' ), 'some-lakes wording is kept' );
$ok( 'Night fishing: by permit' === ukfd_night_chip_label( 'yes', 'by permit' ), 'short by-permit note is kept' );
$ok( 'Night fishing by prior arrangement with the club' === ukfd_night_chip_label( 'yes', 'Night fishing by prior arrangement with the club.' ), 'arrangement sentence is the label' );

$both = ukfd_night_chip_label( 'yes', 'Night fishing for members only (max stay 24 hours); day tickets dawn to dusk.' );
$ok( false !== strpos( $both, 'members only' ) && false !== strpos( $both, 'dawn to dusk' ), 'members-only and dawn-dusk clauses are both kept' );
$ok( 0 !== stripos( $both, 'Night fishing: Night fishing' ), 'label does not double the words Night fishing' );

$day = ukfd_night_eligibility_text( 'Members may night fish without a night permit; day tickets are daylight only.' );
$ok( 'day tickets are daylight only' === $day, 'daylight-only day tickets are the eligibility clause' );
$ok( false === stripos( $day, 'members only' ), 'members may is not rewritten as members only' );

$clean = ukfd_clean_research( $langold . ' (per club page)' );
$ok( false === stripos( $clean, 'per club' ), 'research tail is removed before the label' );
$ok( 'Night fishing: ' . $langold === ukfd_night_chip_label( 'yes', $clean ), 'cleaned Langold note still carries the eligibility' );
$ok( $langold === ukfd_clean_research( $langold ), 'plain Langold note is unchanged by the cleaner' );

$plain = ukfd_night_desc_sentence( 'yes', '' );
$cond  = ukfd_night_desc_sentence( 'yes', $langold );
$ok( ' Night fishing allowed.' === $plain, 'plain yes meta sentence is unchanged' );
$ok( ' No night fishing.' === ukfd_night_desc_sentence( 'no', $langold ), 'no meta sentence is unchanged' );
$ok( '' === ukfd_night_desc_sentence( 'members only', 'members only' ), 'free-text night is still omitted from the meta sentence' );
$ok( false !== strpos( $cond, $langold ) && ' Night fishing allowed.' !== $cond, 'conditional meta sentence keeps the published note' );

$with_price = 'Day tickets from £5, night £82 (night).' . $cond;
$ok( $with_price === str_replace( ' Night fishing allowed.', '', $with_price ), 'a night price does not strip the eligibility sentence' );
$plain_price = 'Day tickets from £5, night £30 (night).' . $plain;
$ok( 'Day tickets from £5, night £30 (night).' === str_replace( ' Night fishing allowed.', '', $plain_price ), 'a night price still strips the unconditional sentence' );

$ok( null === ukfd_gbp( 0 ) && null === ukfd_gbp( '0.00' ) && null === ukfd_gbp( -3 ) && '£5' === ukfd_gbp( 5 ), '£0 and negative prices stay hidden' );
$ok( ukfd_night_ok( array( 'night_fishing' => 'no' ) ) === false && ukfd_night_ok( array( 'night_fishing' => 'yes' ) ) === true, 'night prices stay off only when night is no' );
$where = ukfd_night_where( 'd' );
$ok( false !== strpos( $where, "night_fishing_filter = 'Yes'" ) && false !== strpos( $where, 'Membership closed' ), 'night filter SQL is unchanged' );

$venue = file_get_contents( $root . '/theme/ukfd-child/inc/venue.php' );
$disp  = file_get_contents( $root . '/theme/ukfd-child/inc/venue-display.php' );
$ok( false === strpos( $venue, 'uf-gapline' ), 'venue page no longer prints the gapline' );
$ok( false === strpos( $venue, "Some details aren't listed yet" ), 'short unknown filler is gone' );
$ok( false === strpos( $venue, '<b>Not yet listed:</b>' ), 'field-list unknown filler is gone' );
$ok( false === strpos( $venue, '$gaph' ) && false === strpos( $venue, '$gaps' ), 'gapline variables are gone' );
$ok( false !== strpos( $venue, 'ukfd_night_chip_html' ), 'venue chips use the shared night label' );
$ok( false !== strpos( $venue, "Yes – ' . \$nel" ), 'night box keeps Yes plus the published condition' );
$ok( false === strpos( $disp, 'Langold' ) && false === strpos( $disp, 'post_id' ), 'no venue is hardcoded' );

$style = file_get_contents( $root . '/theme/ukfd-child/style.css' );
$fn    = file_get_contents( $root . '/theme/ukfd-child/functions.php' );
$ok( false !== strpos( $style, 'Version: 1.6.76' ), 'style.css version is 1.6.76' );
$ok( false !== strpos( $fn, "define( 'UKFD_VER', '1.6.76' )" ), 'UKFD_VER is 1.6.76' );
$mincss = file_get_contents( $root . '/theme/ukfd-child/assets/css/ukfd.min.css' );
$ok( false !== strpos( $mincss, '.uf-pricedate{' ) && false !== strpos( $mincss, 'text-transform:none' ), 'minified CSS keeps the tariff sentence in its stored case' );

foreach ( array( 'render.php', 'listings.php' ) as $f ) {
	$src = file_get_contents( $root . '/theme/ukfd-child/inc/' . $f );
	$ok( false === strpos( $src, '>Night fishing allowed<' ) && false !== strpos( $src, 'ukfd_night_chip_html' ), $f . ' uses the shared night chip' );
}

echo $fail ? "FAILED {$fail}\n" : "ALL PASS\n";
exit( $fail ? 1 : 0 );
