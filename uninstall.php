<?php
/**
 * Removes the settings when the plugin is deleted. Projects are kept, because they are the site's content.
 *
 * @package EzzPropertyListings
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'ezzpl_currency' );
