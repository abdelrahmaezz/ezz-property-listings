<?php
/**
 * The [ezz_projects] shortcode and the details table on project pages.
 *
 * @package EzzPropertyListings
 */

defined( 'ABSPATH' ) || exit;

add_shortcode( 'ezz_projects', 'ezzpl_shortcode' );
add_filter( 'the_content', 'ezzpl_append_details' );
add_action( 'wp_enqueue_scripts', 'ezzpl_enqueue' );

/** Registers the stylesheet, and loads it early where it is known to be needed. */
function ezzpl_enqueue() {
	wp_register_style( 'ezz-property-listings', plugins_url( 'assets/style.css', EZZPL_FILE ), array(), EZZPL_VERSION );
	$post = get_post();
	if ( is_singular( EZZPL_POST_TYPE ) || ( is_singular() && $post && has_shortcode( $post->post_content, 'ezz_projects' ) ) ) {
		wp_enqueue_style( 'ezz-property-listings' );
	}
}

/**
 * Reads a positive whole number from the address bar.
 *
 * @param string $key Query argument.
 * @return int
 */
function ezzpl_query_int( $key ) {
	// Read-only filter, so there is no nonce to check.
	return isset( $_GET[ $key ] ) && is_scalar( $_GET[ $key ] ) ? absint( $_GET[ $key ] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
}

/**
 * Prints the project listing.
 *
 * Attributes: per_page, columns (1-4), area and status (slugs, comma separated), filter (yes or no).
 *
 * @param array|string $atts Shortcode attributes.
 * @return string
 */
function ezzpl_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'per_page' => 9,
			'columns'  => 3,
			'area'     => '',
			'status'   => '',
			'filter'   => 'yes',
		),
		$atts,
		'ezz_projects'
	);

	wp_enqueue_style( 'ezz-property-listings' );

	$has_filter = 'no' !== $atts['filter'];
	$area       = $has_filter ? ezzpl_query_int( 'pl_area' ) : 0;
	$status     = $has_filter ? ezzpl_query_int( 'pl_status' ) : 0;
	$page       = max( 1, ezzpl_query_int( 'pl_page' ) );
	$tax_query  = array( 'relation' => 'AND' );

	foreach ( array( EZZPL_AREA => $atts['area'], EZZPL_STATUS => $atts['status'] ) as $taxonomy => $slugs ) {
		if ( '' !== $slugs ) {
			$tax_query[] = array(
				'taxonomy' => $taxonomy,
				'field'    => 'slug',
				'terms'    => array_map( 'sanitize_title', explode( ',', $slugs ) ),
			);
		}
	}
	foreach ( array( EZZPL_AREA => $area, EZZPL_STATUS => $status ) as $taxonomy => $term_id ) {
		if ( $term_id ) {
			$tax_query[] = array(
				'taxonomy' => $taxonomy,
				'terms'    => $term_id,
			);
		}
	}

	$query = new WP_Query(
		array(
			'post_type'      => EZZPL_POST_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => min( 50, max( 1, (int) $atts['per_page'] ) ),
			'paged'          => $page,
			'orderby'        => array(
				'menu_order' => 'ASC',
				'date'       => 'DESC',
			),
			'tax_query'      => $tax_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		)
	);

	ob_start();
	echo '<div class="ezzpl">';

	if ( $has_filter ) {
		ezzpl_filter_form( $area, $status );
	}

	if ( $query->have_posts() ) {
		echo '<ul class="ezzpl__grid" style="--ezzpl-columns:' . (int) min( 4, max( 1, (int) $atts['columns'] ) ) . '">';
		foreach ( $query->posts as $project ) {
			ezzpl_card( $project );
		}
		echo '</ul>';

		$links = paginate_links(
			array(
				'base'     => add_query_arg( 'pl_page', '%#%', ezzpl_listing_url( $area, $status ) ),
				'format'   => '',
				'current'  => $page,
				'total'    => $query->max_num_pages,
				'add_args' => false,
			)
		);
		if ( $links ) {
			echo '<nav class="ezzpl__pages" aria-label="' . esc_attr__( 'Project pages', 'ezz-property-listings' ) . '">' . wp_kses_post( $links ) . '</nav>';
		}
	} else {
		echo '<p class="ezzpl__empty">' . esc_html__( 'No projects match this search.', 'ezz-property-listings' ) . '</p>';
	}

	echo '</div>';
	return ob_get_clean();
}

/**
 * The address of the current listing with the chosen filters.
 *
 * @param int $area   Area term ID.
 * @param int $status Status term ID.
 * @return string
 */
function ezzpl_listing_url( $area = 0, $status = 0 ) {
	$url = is_singular() ? get_permalink( get_queried_object_id() ) : home_url( '/' );
	return add_query_arg( array_filter( array( 'pl_area' => $area, 'pl_status' => $status ) ), $url );
}

/**
 * Prints the filter form. It is a plain GET form, so it works without JavaScript and results can be shared.
 *
 * @param int $area   Chosen area.
 * @param int $status Chosen status.
 */
function ezzpl_filter_form( $area, $status ) {
	$url = ezzpl_listing_url();
	echo '<form class="ezzpl__filter" method="get" action="' . esc_url( strtok( $url, '?' ) ) . '">';

	// A GET form drops the query string, so carry over arguments such as page_id or lang.
	wp_parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $args );
	foreach ( $args as $key => $value ) {
		if ( is_scalar( $value ) ) {
			echo '<input type="hidden" name="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '">';
		}
	}

	ezzpl_select( 'pl_area', EZZPL_AREA, __( 'Area', 'ezz-property-listings' ), __( 'All areas', 'ezz-property-listings' ), $area );
	ezzpl_select( 'pl_status', EZZPL_STATUS, __( 'Status', 'ezz-property-listings' ), __( 'All statuses', 'ezz-property-listings' ), $status );

	echo '<button type="submit">' . esc_html__( 'Search', 'ezz-property-listings' ) . '</button>';
	if ( $area || $status ) {
		echo '<a class="ezzpl__reset" href="' . esc_url( $url ) . '">' . esc_html__( 'Clear', 'ezz-property-listings' ) . '</a>';
	}
	echo '</form>';
}

/**
 * Prints one drop-down of the filter.
 *
 * @param string $name     Query argument.
 * @param string $taxonomy Taxonomy.
 * @param string $label    Field label.
 * @param string $all      Text of the "all" choice.
 * @param int    $selected Chosen term ID.
 */
function ezzpl_select( $name, $taxonomy, $label, $all, $selected ) {
	echo '<label class="ezzpl__field"><span>' . esc_html( $label ) . '</span>';
	wp_dropdown_categories(
		array(
			'taxonomy'          => $taxonomy,
			'name'              => $name,
			'id'                => wp_unique_id( $name . '-' ),
			'show_option_all'   => $all,
			'selected'          => $selected,
			'hierarchical'      => true,
			'orderby'           => 'name',
			'hide_empty'        => true,
			'hide_if_empty'     => false,
		)
	);
	echo '</label>';
}

/**
 * Prints one project card.
 *
 * @param WP_Post $project Project.
 */
function ezzpl_card( $project ) {
	$url      = get_permalink( $project );
	$areas    = get_the_terms( $project, EZZPL_AREA );
	$statuses = get_the_terms( $project, EZZPL_STATUS );

	echo '<li class="ezzpl__card">';
	if ( has_post_thumbnail( $project ) ) {
		// The title below links to the same page, so this link is hidden from assistive technology.
		echo '<a class="ezzpl__image" href="' . esc_url( $url ) . '" tabindex="-1" aria-hidden="true">' . get_the_post_thumbnail( $project, 'medium_large' ) . '</a>';
	}
	echo '<div class="ezzpl__body">';
	if ( is_array( $statuses ) ) {
		echo '<span class="ezzpl__status">' . esc_html( implode( ', ', wp_list_pluck( $statuses, 'name' ) ) ) . '</span>';
	}
	echo '<h3 class="ezzpl__title"><a href="' . esc_url( $url ) . '">' . esc_html( get_the_title( $project ) ) . '</a></h3>';
	if ( is_array( $areas ) ) {
		echo '<p class="ezzpl__area">' . esc_html( implode( ', ', wp_list_pluck( $areas, 'name' ) ) ) . '</p>';
	}
	ezzpl_details_list( $project->ID );
	echo '</div></li>';
}

/**
 * Prints the project details as a list.
 *
 * @param int $post_id Project ID.
 */
function ezzpl_details_list( $post_id ) {
	$details = ezzpl_details( $post_id );
	if ( ! $details ) {
		return;
	}
	echo '<dl class="ezzpl__details">';
	foreach ( $details as $label => $value ) {
		echo '<div><dt>' . esc_html( $label ) . '</dt><dd>' . esc_html( $value ) . '</dd></div>';
	}
	echo '</dl>';
}

/**
 * Adds the details to the end of a project's own page.
 *
 * @param string $content Post content.
 * @return string
 */
function ezzpl_append_details( $content ) {
	if ( ! is_singular( EZZPL_POST_TYPE ) || ! in_the_loop() || ! is_main_query() || get_the_ID() !== get_queried_object_id() || post_password_required() ) {
		return $content;
	}
	ob_start();
	echo '<div class="ezzpl ezzpl--single">';
	ezzpl_details_list( get_the_ID() );
	echo '</div>';
	return $content . ob_get_clean();
}
