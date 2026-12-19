<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function bc_portal_url( $args = array() ) {
	$id  = (int) get_option( 'bc_page_branch_portal' );
	$url = $id ? get_permalink( $id ) : home_url( '/branch-portal/' );
	return $args ? add_query_arg( $args, $url ) : $url;
}

function bc_is_branch_manager( $user = null ) {
	$user = $user ? $user : wp_get_current_user();
	return $user && $user->exists() && in_array( 'bc_branch_manager', (array) $user->roles, true );
}

/** The branch the current user manages. Admins may act on any branch passed as ?branch=. */
function bc_current_branch_id() {
	if ( ! is_user_logged_in() ) {
		return 0;
	}
	if ( current_user_can( 'manage_options' ) ) {
		$b = isset( $_REQUEST['branch'] ) ? absint( $_REQUEST['branch'] ) : 0;
		return ( $b && 'bc_branch' === get_post_type( $b ) ) ? $b : 0;
	}
	$b = (int) get_user_meta( get_current_user_id(), '_bc_branch_id', true );
	return ( $b && 'bc_branch' === get_post_type( $b ) ) ? $b : 0;
}

function bc_can_manage_branch( $branch_id ) {
	if ( ! $branch_id || ! is_user_logged_in() ) {
		return false;
	}
	if ( current_user_can( 'manage_options' ) ) {
		return true;
	}
	return (int) get_user_meta( get_current_user_id(), '_bc_branch_id', true ) === (int) $branch_id;
}

function bc_meta( $post_id, $key ) {
	return (string) get_post_meta( $post_id, '_bc_' . $key, true );
}

/** "Name" shown on cards: the DBA when there is one, else the city office. */
function bc_branch_name( $branch_id ) {
	return get_the_title( $branch_id );
}

function bc_branch_location( $branch_id ) {
	$city  = bc_meta( $branch_id, 'city' );
	$state = bc_meta( $branch_id, 'state' );
	return trim( $city . ( $state ? ', ' . $state : '' ), ', ' );
}

function bc_branch_address_lines( $branch_id ) {
	$street = bc_meta( $branch_id, 'street' );
	$line2  = trim( bc_branch_location( $branch_id ) . ' ' . bc_meta( $branch_id, 'zip' ) );
	return array_values( array_filter( array( $street, $line2 ) ) );
}

function bc_map_url( $branch_id ) {
	return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( implode( ', ', bc_branch_address_lines( $branch_id ) ) );
}

function bc_tel( $phone ) {
	return 'tel:' . preg_replace( '/[^0-9+]/', '', $phone );
}

function bc_initials( $name ) {
	$name  = preg_replace( '/\b(llc|inc|the|and|of|&)\b/i', '', $name );
	$words = preg_split( '/[\s\-–—,\/]+/', trim( $name ), -1, PREG_SPLIT_NO_EMPTY );
	$out   = '';
	foreach ( array_slice( $words, 0, 2 ) as $w ) {
		$out .= function_exists( 'mb_substr' ) ? mb_strtoupper( mb_substr( $w, 0, 1 ) ) : strtoupper( $w[0] );
	}
	return $out ? $out : '•';
}

/**
 * Logo for a branch: uploaded logo (featured image), else a monogram tile in a calm color drawn from the name.
 *
 * @param int    $branch_id Branch.
 * @param string $size      sm | md | lg.
 */
function bc_branch_logo( $branch_id, $size = 'md' ) {
	$name = get_the_title( $branch_id );
	if ( has_post_thumbnail( $branch_id ) ) {
		$dark = 'dark' === bc_meta( $branch_id, 'logo_bg' ) ? ' bc-logo--dark' : '';
		return '<span class="bc-logo bc-logo--' . esc_attr( $size ) . $dark . '">' . get_the_post_thumbnail( $branch_id, 'medium', array( 'alt' => esc_attr( $name . ' logo' ), 'loading' => 'lazy' ) ) . '</span>';
	}
	$palette = array( '#1f3a5f', '#2f5d50', '#5b3a6e', '#7a4b2a', '#2b4c7e', '#3d5a40', '#6b2d3c', '#35505f' );
	$base    = bc_meta( $branch_id, 'dba' ) ? bc_meta( $branch_id, 'dba' ) : $name;
	$color   = $palette[ abs( crc32( strtolower( $base ) ) ) % count( $palette ) ];
	return '<span class="bc-logo bc-logo--' . esc_attr( $size ) . ' bc-logo--mono" style="--mono:' . esc_attr( $color ) . '" aria-hidden="true">' . esc_html( bc_initials( $base ) ) . '</span>';
}

function bc_open_jobs_query_args( $branch_id = 0, $limit = -1 ) {
	$args = array(
		'post_type'      => 'bc_job',
		'post_status'    => 'publish',
		'posts_per_page' => $limit,
		'meta_query'     => array(
			array(
				'relation' => 'OR',
				array( 'key' => '_bc_closed', 'compare' => 'NOT EXISTS' ),
				array( 'key' => '_bc_closed', 'value' => '1', 'compare' => '!=' ),
			),
		),
	);
	if ( $branch_id ) {
		$args['meta_query'][] = array( 'key' => '_bc_branch_id', 'value' => (int) $branch_id );
	}
	return $args;
}

function bc_branch_open_jobs( $branch_id ) {
	return get_posts( bc_open_jobs_query_args( $branch_id ) );
}

/** Cache the open-job count on the branch so the directory can filter/sort by "hiring". */
function bc_refresh_open_jobs( $branch_id ) {
	if ( ! $branch_id ) {
		return;
	}
	$ids = get_posts( array_merge( bc_open_jobs_query_args( $branch_id ), array( 'fields' => 'ids' ) ) );
	update_post_meta( $branch_id, '_bc_open_jobs', count( $ids ) );
}

add_action(
	'save_post_bc_job',
	function ( $post_id ) {
		bc_refresh_open_jobs( (int) get_post_meta( $post_id, '_bc_branch_id', true ) );
	},
	20
);
add_action(
	'before_delete_post',
	function ( $post_id ) {
		if ( 'bc_job' === get_post_type( $post_id ) ) {
			$b = (int) get_post_meta( $post_id, '_bc_branch_id', true );
			add_action(
				'deleted_post',
				function () use ( $b ) {
					bc_refresh_open_jobs( $b );
				}
			);
		}
	}
);

function bc_hiring_branch_ids( $limit = 12 ) {
	return get_posts(
		array(
			'post_type'      => 'bc_branch',
			'posts_per_page' => $limit,
			'fields'         => 'ids',
			'meta_key'       => '_bc_open_jobs',
			'orderby'        => 'meta_value_num',
			'order'          => 'DESC',
			'meta_query'     => array( array( 'key' => '_bc_open_jobs', 'value' => 0, 'compare' => '>', 'type' => 'NUMERIC' ) ),
		)
	);
}

function bc_job_branch_id( $job_id ) {
	return (int) get_post_meta( $job_id, '_bc_branch_id', true );
}

function bc_flash() {
	if ( empty( $_GET['bc_msg'] ) ) {
		return '';
	}
	$msgs = array(
		'applied'   => array( 'ok', 'Application sent. It went straight to the branch.' ),
		'contacted' => array( 'ok', 'Message sent. It went straight to the branch.' ),
		'inquired'  => array( 'ok', 'Thanks. Your inquiry went to Arete and someone will contact you directly. It is not shared with any branch.' ),
		'inq_missing' => array( 'err', 'Please add your name and a valid email.' ),
		'saved'     => array( 'ok', 'Saved.' ),
		'job_saved' => array( 'ok', 'Job saved.' ),
		'closed'    => array( 'ok', 'Job closed. It no longer shows on the site.' ),
		'reopened'  => array( 'ok', 'Job reopened.' ),
		'deleted'   => array( 'ok', 'Job deleted.' ),
		'user_made' => array( 'ok', 'Branch login created and the set-password email was sent.' ),
		'error'     => array( 'err', 'Something went wrong. Please check the form and try again.' ),
		'file'      => array( 'err', 'Resume must be a PDF, DOC or DOCX under 5 MB.' ),
		'missing'   => array( 'err', 'Please fill in your name, a valid email and attach your resume.' ),
		'denied'    => array( 'err', 'You do not have access to that.' ),
	);
	$k = sanitize_key( wp_unslash( $_GET['bc_msg'] ) );
	if ( ! isset( $msgs[ $k ] ) ) {
		return '';
	}
	return '<div class="bc-flash bc-flash--' . esc_attr( $msgs[ $k ][0] ) . '" role="status">' . esc_html( $msgs[ $k ][1] ) . '</div>';
}

/* ---- Product mix (services a branch offers) ---- */
function bc_services() {
	return array(
		'brokerage' => 'Brokerage',
		'advisory'  => 'Advisory',
		'insurance' => 'Insurance',
		'tax'       => 'Tax',
	);
}

/** Saved as ",brokerage,advisory," so the directory can filter with a LIKE match. */
function bc_set_branch_services( $branch_id, $list ) {
	$keep = array_values( array_intersect( array_keys( bc_services() ), (array) $list ) );
	update_post_meta( $branch_id, '_bc_services', $keep ? ',' . implode( ',', $keep ) . ',' : '' );
}

function bc_branch_services( $branch_id ) {
	$raw = (string) get_post_meta( $branch_id, '_bc_services', true );
	return array_values( array_intersect( array_keys( bc_services() ), array_filter( explode( ',', $raw ) ) ) );
}

function bc_service_badges( $branch_id ) {
	$s = bc_branch_services( $branch_id );
	if ( ! $s ) {
		return '';
	}
	$out = '<ul class="bc-services" aria-label="Services offered">';
	foreach ( $s as $k ) {
		$out .= '<li class="bc-svc bc-svc--' . esc_attr( $k ) . '">' . esc_html( bc_services()[ $k ] ) . '</li>';
	}
	return $out . '</ul>';
}

function bc_service_checkboxes( $branch_id, $name = 'services' ) {
	$cur = bc_branch_services( $branch_id );
	$out = '';
	foreach ( bc_services() as $k => $label ) {
		$out .= '<label class="bc-check bc-check--inline"><input type="checkbox" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( $k ) . '" ' . checked( in_array( $k, $cur, true ), true, false ) . '> ' . esc_html( $label ) . '</label> ';
	}
	return $out;
}

function bc_posted_services( $name = 'services' ) {
	// phpcs:ignore WordPress.Security.NonceVerification -- callers verify their own nonce first.
	return isset( $_POST[ $name ] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST[ $name ] ) ) : array();
}
