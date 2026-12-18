<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'bc_register_post_types' );

function bc_register_post_types() {
	register_post_type(
		'bc_branch',
		array(
			'labels'        => array(
				'name'          => 'Branches',
				'singular_name' => 'Branch',
				'add_new_item'  => 'Add Branch',
				'edit_item'     => 'Edit Branch',
			),
			'public'        => true,
			'has_archive'   => 'branches',
			'rewrite'       => array( 'slug' => 'branch' ),
			'menu_icon'     => 'dashicons-building',
			'supports'      => array( 'title', 'editor', 'thumbnail' ),
			'show_in_rest'  => false,
		)
	);

	register_post_type(
		'bc_job',
		array(
			'labels'       => array(
				'name'          => 'Jobs',
				'singular_name' => 'Job',
				'add_new_item'  => 'Add Job',
				'edit_item'     => 'Edit Job',
			),
			'public'       => true,
			'has_archive'  => 'jobs',
			'rewrite'      => array( 'slug' => 'job' ),
			'menu_icon'    => 'dashicons-id',
			'supports'     => array( 'title', 'editor' ),
			'show_in_rest' => false,
		)
	);

	// Applications and contact messages: never public.
	register_post_type(
		'bc_application',
		array(
			'labels'              => array(
				'name'          => 'Applications',
				'singular_name' => 'Application',
			),
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => true,
			'show_in_menu'        => 'edit.php?post_type=bc_job',
			'supports'            => array( 'title' ),
			'capabilities'        => array( 'create_posts' => 'do_not_allow' ),
			'map_meta_cap'        => true,
		)
	);
}

function bc_job_types() {
	return array( 'Full-time', 'Part-time', 'Contract', 'Internship' );
}

function bc_job_categories() {
	return array(
		'Financial Advisor',
		'Associate Advisor',
		'Client Service Associate',
		'Operations',
		'Insurance / Annuities',
		'Compliance',
		'Marketing',
		'Administrative',
		'Internship',
		'Other',
	);
}

function bc_work_modes() {
	return array( 'On-site', 'Hybrid', 'Remote' );
}

function bc_states() {
	return array(
		'AL' => 'Alabama', 'AK' => 'Alaska', 'AZ' => 'Arizona', 'AR' => 'Arkansas', 'CA' => 'California', 'CO' => 'Colorado',
		'CT' => 'Connecticut', 'DE' => 'Delaware', 'DC' => 'District of Columbia', 'FL' => 'Florida', 'GA' => 'Georgia', 'HI' => 'Hawaii',
		'ID' => 'Idaho', 'IL' => 'Illinois', 'IN' => 'Indiana', 'IA' => 'Iowa', 'KS' => 'Kansas', 'KY' => 'Kentucky', 'LA' => 'Louisiana',
		'ME' => 'Maine', 'MD' => 'Maryland', 'MA' => 'Massachusetts', 'MI' => 'Michigan', 'MN' => 'Minnesota', 'MS' => 'Mississippi',
		'MO' => 'Missouri', 'MT' => 'Montana', 'NE' => 'Nebraska', 'NV' => 'Nevada', 'NH' => 'New Hampshire', 'NJ' => 'New Jersey',
		'NM' => 'New Mexico', 'NY' => 'New York', 'NC' => 'North Carolina', 'ND' => 'North Dakota', 'OH' => 'Ohio', 'OK' => 'Oklahoma',
		'OR' => 'Oregon', 'PA' => 'Pennsylvania', 'RI' => 'Rhode Island', 'SC' => 'South Carolina', 'SD' => 'South Dakota',
		'TN' => 'Tennessee', 'TX' => 'Texas', 'UT' => 'Utah', 'VT' => 'Vermont', 'VA' => 'Virginia', 'WA' => 'Washington',
		'WV' => 'West Virginia', 'WI' => 'Wisconsin', 'WY' => 'Wyoming',
	);
}

/* Branch archive: filter by state and "hiring only"; sort A–Z. Job archive: keyword/state/type filters. */
add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( is_admin() || ! $q->is_main_query() ) {
			return;
		}
		if ( $q->is_post_type_archive( 'bc_branch' ) ) {
			// Show the whole network on one page, grouped by state in the template.
			$q->set( 'posts_per_page', 200 );
			$q->set( 'meta_key', '_bc_state' );
			$q->set( 'orderby', array( 'meta_value' => 'ASC', 'title' => 'ASC' ) );
			$meta = array();
			$st   = isset( $_GET['state'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_GET['state'] ) ) ) : '';
			if ( $st && isset( bc_states()[ $st ] ) ) {
				$meta[] = array( 'key' => '_bc_state', 'value' => $st );
			}
			if ( ! empty( $_GET['hiring'] ) ) {
				$meta[] = array( 'key' => '_bc_open_jobs', 'value' => 0, 'compare' => '>', 'type' => 'NUMERIC' );
			}
			$svc = isset( $_GET['service'] ) ? sanitize_key( wp_unslash( $_GET['service'] ) ) : '';
			if ( $svc && isset( bc_services()[ $svc ] ) ) {
				$meta[] = array( 'key' => '_bc_services', 'value' => ',' . $svc . ',', 'compare' => 'LIKE' );
			}
			if ( $meta ) {
				$q->set( 'meta_query', $meta );
			}
		}
		if ( $q->is_post_type_archive( 'bc_job' ) ) {
			$q->set( 'posts_per_page', 30 );
			$meta = array(
				array(
					'relation' => 'OR',
					array( 'key' => '_bc_closed', 'compare' => 'NOT EXISTS' ),
					array( 'key' => '_bc_closed', 'value' => '1', 'compare' => '!=' ),
				),
			);
			$st = isset( $_GET['state'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_GET['state'] ) ) ) : '';
			if ( $st && isset( bc_states()[ $st ] ) ) {
				$meta[] = array( 'key' => '_bc_state', 'value' => $st );
			}
			$cat = isset( $_GET['category'] ) ? sanitize_text_field( wp_unslash( $_GET['category'] ) ) : '';
			if ( $cat && in_array( $cat, bc_job_categories(), true ) ) {
				$meta[] = array( 'key' => '_bc_category', 'value' => $cat );
			}
			$type = isset( $_GET['type'] ) ? sanitize_text_field( wp_unslash( $_GET['type'] ) ) : '';
			if ( $type && in_array( $type, bc_job_types(), true ) ) {
				$meta[] = array( 'key' => '_bc_job_type', 'value' => $type );
			}
			$q->set( 'meta_query', $meta );
			if ( ! empty( $_GET['q'] ) ) {
				$q->set( 's', sanitize_text_field( wp_unslash( $_GET['q'] ) ) );
			}
		}
	}
);
