<?php
/**
 * "Open your own branch at Arete": the /open-a-branch/ page and its inquiry form.
 * Inquiries are stored privately (Branches > Branch inquiries) and emailed to the recruiting address.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'init',
	function () {
		register_post_type(
			'bc_inquiry',
			array(
				'labels'              => array(
					'name'          => 'Branch inquiries',
					'singular_name' => 'Branch inquiry',
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => 'edit.php?post_type=bc_branch',
				'supports'            => array( 'title' ),
				'capabilities'        => array( 'create_posts' => 'do_not_allow' ),
				'map_meta_cap'        => true,
			)
		);
		add_rewrite_rule( '^open-a-branch/?$', 'index.php?bc_open_branch=1', 'top' );
		if ( '2' !== get_option( 'bc_rewrite_ver' ) ) {
			flush_rewrite_rules( false );
			update_option( 'bc_rewrite_ver', '2' );
		}
	}
);

add_filter(
	'query_vars',
	function ( $v ) {
		$v[] = 'bc_open_branch';
		return $v;
	}
);

function bc_open_branch_url() {
	return home_url( '/open-a-branch/' );
}

function bc_is_open_branch() {
	return (bool) get_query_var( 'bc_open_branch' );
}

add_filter(
	'template_include',
	function ( $t ) {
		if ( ! bc_is_open_branch() ) {
			return $t;
		}
		$theme = locate_template( 'open-a-branch.php' );
		return $theme ? $theme : $t;
	}
);

/* A real 200 with a proper title instead of WordPress treating the route as the blog home. */
add_action(
	'wp',
	function () {
		if ( bc_is_open_branch() ) {
			global $wp_query;
			$wp_query->is_home = false;
			$wp_query->is_404  = false;
			status_header( 200 );
		}
	}
);
add_filter(
	'document_title_parts',
	function ( $p ) {
		if ( bc_is_open_branch() ) {
			$p['title'] = 'Open your own branch at Arete';
		}
		return $p;
	}
);

function bc_inquiry_licenses() {
	return array( 'Series 7', 'Series 63', 'Series 65', 'Series 66', 'Series 24', 'Life and health insurance', 'CPA or EA' );
}

function bc_inquiry_book_sizes() {
	return array( 'Under $25M', '$25M to $75M', '$75M to $150M', '$150M to $300M', 'Over $300M', 'Rather discuss on a call' );
}

/* ---------- Form handler ---------- */

add_action( 'admin_post_nopriv_bc_open_branch', 'bc_handle_open_branch' );
add_action( 'admin_post_bc_open_branch', 'bc_handle_open_branch' );

function bc_handle_open_branch() {
	$back = bc_open_branch_url();
	if ( ! wp_verify_nonce( bc_post( '_bcnonce' ), 'bc_open_branch' ) ) {
		bc_back( $back . '#talk', 'error' );
	}
	if ( '' !== bc_post( 'website_url' ) || ( time() - (int) bc_post( 'ts', 'int' ) ) < 3 ) {
		bc_back( $back . '#talk', 'inquired' );
	}
	$name  = bc_post( 'name' );
	$email = bc_post( 'email', 'email' );
	if ( ! $name || ! is_email( $email ) ) {
		bc_back( $back . '#talk', 'inq_missing' );
	}
	$licenses = isset( $_POST['licenses'] ) ? array_values( array_intersect( bc_inquiry_licenses(), array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['licenses'] ) ) ) ) : array(); // phpcs:ignore
	$book     = bc_post( 'book' );
	$book     = in_array( $book, bc_inquiry_book_sizes(), true ) ? $book : '';
	$meta     = array(
		'name'     => $name,
		'email'    => $email,
		'phone'    => bc_post( 'phone' ),
		'location' => bc_post( 'location' ),
		'firm'     => bc_post( 'firm' ),
		'licenses' => implode( ', ', $licenses ),
		'book'     => $book,
		'message'  => bc_post( 'message', 'textarea' ),
	);
	$id = wp_insert_post(
		array(
			'post_type'   => 'bc_inquiry',
			'post_status' => 'private',
			'post_title'  => $name . ( $meta['location'] ? ' — ' . $meta['location'] : '' ),
		)
	);
	if ( ! $id || is_wp_error( $id ) ) {
		bc_back( $back . '#talk', 'error' );
	}
	foreach ( $meta as $k => $v ) {
		update_post_meta( $id, '_bc_' . $k, $v );
	}

	$to = get_option( 'bc_recruiting_email' );
	if ( ! is_email( $to ) ) {
		$to = get_option( 'bc_fallback_email', get_option( 'admin_email' ) );
	}
	$lines = array();
	foreach ( array( 'Name' => 'name', 'Email' => 'email', 'Phone' => 'phone', 'Location' => 'location', 'Current firm' => 'firm', 'Licenses' => 'licenses', 'Book size' => 'book' ) as $label => $k ) {
		$lines[] = $label . ': ' . $meta[ $k ];
	}
	$body = "New inquiry about opening a branch\n\n" . implode( "\n", $lines ) . "\n\n" . $meta['message'] . "\n\nAll inquiries: " . admin_url( 'edit.php?post_type=bc_inquiry' ) . "\n";
	wp_mail( $to, '[' . get_bloginfo( 'name' ) . '] Branch inquiry: ' . $name, $body, array( 'Reply-To: ' . $email ) );

	bc_back( $back . '#talk', 'inquired' );
}

/* ---------- Admin view ---------- */

add_action(
	'add_meta_boxes_bc_inquiry',
	function () {
		add_meta_box(
			'bc_inquiry',
			'Inquiry',
			function ( $post ) {
				echo '<table class="form-table">';
				foreach ( array( 'Name' => 'name', 'Email' => 'email', 'Phone' => 'phone', 'Location' => 'location', 'Current firm' => 'firm', 'Licenses' => 'licenses', 'Book size' => 'book', 'Message' => 'message' ) as $label => $k ) {
					echo '<tr><th>' . esc_html( $label ) . '</th><td>' . nl2br( esc_html( (string) get_post_meta( $post->ID, '_bc_' . $k, true ) ) ) . '</td></tr>';
				}
				echo '</table>';
			},
			'bc_inquiry',
			'normal',
			'high'
		);
	}
);
