<?php
/**
 * Plugin Name:       Ezz Property Listings
 * Plugin URI:        https://github.com/abdelrahmaezz/ezz-property-listings
 * Description:       Real estate projects with a listing that visitors can filter by area and status.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Abdelrahman Ezz
 * Author URI:        https://abdelrahman-ezz.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ezz-property-listings
 * Domain Path:       /languages
 *
 * @package EzzPropertyListings
 */

defined( 'ABSPATH' ) || exit;

define( 'EZZPL_VERSION', '1.0.0' );
define( 'EZZPL_FILE', __FILE__ );
define( 'EZZPL_POST_TYPE', 'ezz_project' );
define( 'EZZPL_AREA', 'ezz_project_area' );
define( 'EZZPL_STATUS', 'ezz_project_status' );

require __DIR__ . '/includes/content.php';
require __DIR__ . '/includes/admin.php';
require __DIR__ . '/includes/frontend.php';

register_activation_hook( __FILE__, 'ezzpl_activate' );
register_deactivation_hook( __FILE__, 'ezzpl_deactivate' );

/** Registers the content types, adds the starting statuses and refreshes the permalinks. */
function ezzpl_activate() {
	ezzpl_load_textdomain();
	ezzpl_register_content();

	$existing = get_terms(
		array(
			'taxonomy'   => EZZPL_STATUS,
			'hide_empty' => false,
			'fields'     => 'ids',
		)
	);
	if ( array() === $existing ) {
		wp_insert_term( __( 'Coming soon', 'ezz-property-listings' ), EZZPL_STATUS, array( 'slug' => 'coming-soon' ) );
		wp_insert_term( __( 'Under construction', 'ezz-property-listings' ), EZZPL_STATUS, array( 'slug' => 'under-construction' ) );
		wp_insert_term( __( 'Ready to move', 'ezz-property-listings' ), EZZPL_STATUS, array( 'slug' => 'ready-to-move' ) );
	}

	flush_rewrite_rules();
}

/** Removes the plugin's permalinks. */
function ezzpl_deactivate() {
	unregister_post_type( EZZPL_POST_TYPE );
	flush_rewrite_rules();
}
