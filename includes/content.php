<?php
/**
 * Post type, taxonomies and project details.
 *
 * @package EzzPropertyListings
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'ezzpl_load_textdomain', 5 );
add_action( 'init', 'ezzpl_register_content' );

/** Loads the translations. */
function ezzpl_load_textdomain() {
	load_plugin_textdomain( 'ezz-property-listings', false, dirname( plugin_basename( EZZPL_FILE ) ) . '/languages' );
}

/** Registers the project post type and its two taxonomies. */
function ezzpl_register_content() {
	register_post_type(
		EZZPL_POST_TYPE,
		array(
			'labels'       => array(
				'name'          => __( 'Projects', 'ezz-property-listings' ),
				'singular_name' => __( 'Project', 'ezz-property-listings' ),
				'add_new'       => __( 'Add project', 'ezz-property-listings' ),
				'add_new_item'  => __( 'Add project', 'ezz-property-listings' ),
				'edit_item'     => __( 'Edit project', 'ezz-property-listings' ),
				'search_items'  => __( 'Search projects', 'ezz-property-listings' ),
				'not_found'     => __( 'No projects found.', 'ezz-property-listings' ),
			),
			'public'       => true,
			'has_archive'  => true,
			'show_in_rest' => true,
			'menu_icon'    => 'dashicons-building',
			'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes' ),
			'rewrite'      => array( 'slug' => 'property-projects' ),
		)
	);

	register_taxonomy(
		EZZPL_AREA,
		EZZPL_POST_TYPE,
		array(
			'labels'            => array(
				'name'          => __( 'Areas', 'ezz-property-listings' ),
				'singular_name' => __( 'Area', 'ezz-property-listings' ),
				'add_new_item'  => __( 'Add area', 'ezz-property-listings' ),
			),
			'hierarchical'      => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'rewrite'           => array( 'slug' => 'property-area' ),
		)
	);

	register_taxonomy(
		EZZPL_STATUS,
		EZZPL_POST_TYPE,
		array(
			'labels'            => array(
				'name'          => __( 'Statuses', 'ezz-property-listings' ),
				'singular_name' => __( 'Status', 'ezz-property-listings' ),
				'add_new_item'  => __( 'Add status', 'ezz-property-listings' ),
			),
			'hierarchical'      => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'rewrite'           => array( 'slug' => 'property-status' ),
		)
	);
}

/**
 * The extra fields of a project: meta key => label.
 *
 * @return array
 */
function ezzpl_fields() {
	return array(
		'_ezzpl_price'    => __( 'Starting price', 'ezz-property-listings' ),
		'_ezzpl_units'    => __( 'Unit types', 'ezz-property-listings' ),
		'_ezzpl_size'     => __( 'Unit sizes', 'ezz-property-listings' ),
		'_ezzpl_delivery' => __( 'Delivery', 'ezz-property-listings' ),
	);
}

/**
 * Returns the filled-in details of a project, ready to print: label => value.
 *
 * @param int $post_id Project ID.
 * @return array
 */
function ezzpl_details( $post_id ) {
	$details = array();
	foreach ( ezzpl_fields() as $key => $label ) {
		$value = (string) get_post_meta( $post_id, $key, true );
		if ( '' === $value ) {
			continue;
		}
		if ( '_ezzpl_price' === $key ) {
			/* translators: 1: price, 2: currency */
			$value = sprintf( _x( '%1$s %2$s', 'price and currency', 'ezz-property-listings' ), number_format_i18n( (float) $value ), ezzpl_currency() );
		}
		$details[ $label ] = $value;
	}
	return $details;
}

/**
 * The currency name shown beside prices.
 *
 * @return string
 */
function ezzpl_currency() {
	$currency = (string) get_option( 'ezzpl_currency', '' );
	return '' === $currency ? __( 'EGP', 'ezz-property-listings' ) : $currency;
}
