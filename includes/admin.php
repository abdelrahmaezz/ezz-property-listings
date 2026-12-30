<?php
/**
 * Project details box and the settings page.
 *
 * @package EzzPropertyListings
 */

defined( 'ABSPATH' ) || exit;

add_action( 'add_meta_boxes_' . EZZPL_POST_TYPE, 'ezzpl_add_meta_box' );
add_action( 'save_post_' . EZZPL_POST_TYPE, 'ezzpl_save_meta' );
add_action( 'admin_menu', 'ezzpl_admin_menu' );
add_action( 'admin_init', 'ezzpl_register_settings' );

/** Adds the details box to the project editor. */
function ezzpl_add_meta_box() {
	add_meta_box( 'ezzpl-details', __( 'Project details', 'ezz-property-listings' ), 'ezzpl_meta_box', EZZPL_POST_TYPE, 'normal', 'high' );
}

/**
 * Prints the details box.
 *
 * @param WP_Post $post Current project.
 */
function ezzpl_meta_box( $post ) {
	wp_nonce_field( 'ezzpl_save_details', 'ezzpl_nonce' );
	$hints = array(
		'_ezzpl_price'    => __( 'Numbers only, for example 2500000.', 'ezz-property-listings' ),
		'_ezzpl_units'    => __( 'For example: apartments, duplexes.', 'ezz-property-listings' ),
		'_ezzpl_size'     => __( 'For example: 90 to 210 m².', 'ezz-property-listings' ),
		'_ezzpl_delivery' => __( 'For example: end of 2027.', 'ezz-property-listings' ),
	);
	foreach ( ezzpl_fields() as $key => $label ) {
		printf(
			'<p><label for="%1$s"><strong>%2$s</strong></label><br><input type="text" class="widefat" id="%1$s" name="%1$s" value="%3$s"><span class="description">%4$s</span></p>',
			esc_attr( $key ),
			esc_html( $label ),
			esc_attr( get_post_meta( $post->ID, $key, true ) ),
			esc_html( $hints[ $key ] )
		);
	}
}

/**
 * Saves the details box.
 *
 * @param int $post_id Project ID.
 */
function ezzpl_save_meta( $post_id ) {
	if ( ! isset( $_POST['ezzpl_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['ezzpl_nonce'] ), 'ezzpl_save_details' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	foreach ( array_keys( ezzpl_fields() ) as $key ) {
		$value = isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
		if ( '_ezzpl_price' === $key ) {
			$value = ezzpl_clean_price( $value );
		}
		if ( '' === $value ) {
			delete_post_meta( $post_id, $key );
		} else {
			update_post_meta( $post_id, $key, wp_slash( $value ) );
		}
	}
}

/**
 * Turns a typed price into plain digits. Accepts Arabic digits and thousands separators.
 *
 * @param string $price Raw price.
 * @return string
 */
function ezzpl_clean_price( $price ) {
	$price = str_replace( array( '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' ), range( 0, 9 ), $price );
	$price = preg_replace( '/\.\d*$/', '', trim( str_replace( array( ',', '٬', '،', ' ' ), '', $price ) ) );
	return ctype_digit( $price ) ? $price : '';
}

/** Adds the settings page under Projects. */
function ezzpl_admin_menu() {
	add_submenu_page(
		'edit.php?post_type=' . EZZPL_POST_TYPE,
		__( 'Listing settings', 'ezz-property-listings' ),
		__( 'Settings', 'ezz-property-listings' ),
		'manage_options',
		'ezzpl-settings',
		'ezzpl_settings_page'
	);
}

/** Registers the currency option. */
function ezzpl_register_settings() {
	register_setting(
		'ezzpl',
		'ezzpl_currency',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
}

/** Prints the settings page. */
function ezzpl_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	settings_errors();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Listing settings', 'ezz-property-listings' ); ?></h1>
		<p><?php esc_html_e( 'Put this shortcode in any page to show the projects with the filter:', 'ezz-property-listings' ); ?> <code dir="ltr">[ezz_projects]</code></p>
		<form method="post" action="options.php">
			<?php settings_fields( 'ezzpl' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="ezzpl-currency"><?php esc_html_e( 'Currency', 'ezz-property-listings' ); ?></label></th>
					<td>
						<input type="text" class="regular-text" id="ezzpl-currency" name="ezzpl_currency" value="<?php echo esc_attr( get_option( 'ezzpl_currency', '' ) ); ?>">
						<p class="description"><?php esc_html_e( 'Shown beside prices. Leave it empty to use Egyptian pounds.', 'ezz-property-listings' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
