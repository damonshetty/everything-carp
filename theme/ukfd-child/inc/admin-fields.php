<?php
/**
 * 1.5.94 ADMIN-FIELDS: two GeoDirectory editor fixes, done in code so the database is not touched.
 *
 * 1) Price fields. Our field-setup script (scripts/wp-fields/make_fields.php) saved validation_pattern
 *    as \d+(\.\d{1,2})? with single backslashes. GeoDirectory stores patterns slashed (its own defaults
 *    use wp_slash()) and runs stripslashes_deep() before it prints the input, so ours came out as
 *    pattern="d+(.d{1,2})?" and the browser rejected every price, e.g. 25.00. We re-slash ONLY that exact
 *    single-slashed pattern, so the fix turns itself off if the rows are ever corrected in the DB.
 *
 * 2) Address. Most venues (743 of 1,290 on 15 Oct 2026) have no street, because we only use the lake's own
 *    postcode and pin and never a secretary's home address. GeoDirectory marks the street input as required,
 *    so wp-admin would not save them. In wp-admin only, the address field is no longer required. The
 *    public add-listing form and the stored data are unchanged.
 */
defined( 'ABSPATH' ) || exit;

const UKFD_PRICE_PATTERN = '\d+(\.\d{1,2})?';

add_filter( 'geodir_filter_geodir_post_custom_fields', 'ukfd_admin_fix_cf', 20, 4 );
function ukfd_admin_fix_cf( $fields, $package_id = '', $post_type = '', $loc = '' ) {
	if ( ! is_array( $fields ) ) {
		return $fields;
	}
	foreach ( $fields as $k => $f ) {
		if ( ! is_array( $f ) ) {
			continue;
		}
		if ( isset( $f['validation_pattern'] ) && UKFD_PRICE_PATTERN === $f['validation_pattern'] ) {
			$fields[ $k ]['validation_pattern'] = wp_slash( UKFD_PRICE_PATTERN ); // stripped back to \d by GD before output
		}
		if ( is_admin() && 'address' === ( $f['htmlvar_name'] ?? $f['name'] ?? '' ) ) {
			$fields[ $k ]['is_required'] = 0;
		}
	}
	return $fields;
}

/*
 * 1.5.98 PRICE-BLANK: GeoDirectory only turns an empty submitted number into NULL for DECIMAL/INT fields; our price
 * fields are FLOAT (text inputs), so an empty box was saved as 0.00 in the decimal column. Store NULL instead,
 * for FLOAT fields only, and only when the submitted value is empty. Other fields are untouched.
 */
add_filter( 'geodir_custom_field_value_text', function ( $v, $gd_post, $cf ) {
	if ( isset( $cf->data_type ) && 'FLOAT' === $cf->data_type && ( null === $v || '' === trim( (string) $v ) ) ) {
		return null;
	}
	return $v;
}, 10, 3 );
