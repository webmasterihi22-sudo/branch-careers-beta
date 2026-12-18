<?php
/**
 * Resumes live outside the media library in uploads/bc-private, blocked from direct access,
 * and are only served through an authenticated handler to the branch that received them.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const BC_MAX_RESUME_BYTES = 5242880; // 5 MB.

function bc_private_dir() {
	$up = wp_upload_dir( null, false );
	return trailingslashit( $up['basedir'] ) . 'bc-private';
}

function bc_protect_private_dir() {
	$dir = bc_private_dir();
	wp_mkdir_p( $dir );
	if ( ! file_exists( $dir . '/.htaccess' ) ) {
		file_put_contents( $dir . '/.htaccess', "Require all denied\nDeny from all\n" ); // phpcs:ignore
	}
	if ( ! file_exists( $dir . '/index.php' ) ) {
		file_put_contents( $dir . '/index.php', "<?php // Silence.\n" ); // phpcs:ignore
	}
	if ( ! file_exists( $dir . '/web.config' ) ) {
		file_put_contents( $dir . '/web.config', '<?xml version="1.0"?><configuration><system.webServer><authorization><deny users="*" /></authorization></system.webServer></configuration>' ); // phpcs:ignore
	}
}

/**
 * Validate and store an uploaded resume.
 *
 * @return array{file:string,name:string}|WP_Error|null  null when no file was sent.
 */
function bc_store_resume( $field ) {
	if ( empty( $_FILES[ $field ] ) || empty( $_FILES[ $field ]['name'] ) ) { // phpcs:ignore
		return null;
	}
	$f = $_FILES[ $field ]; // phpcs:ignore
	if ( ! empty( $f['error'] ) || ! is_uploaded_file( $f['tmp_name'] ) ) {
		return new WP_Error( 'file' );
	}
	if ( $f['size'] > BC_MAX_RESUME_BYTES ) {
		return new WP_Error( 'file' );
	}
	$allowed = array(
		'pdf'  => 'application/pdf',
		'doc'  => 'application/msword',
		'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
	);
	$check = wp_check_filetype_and_ext( $f['tmp_name'], $f['name'], $allowed );
	if ( empty( $check['ext'] ) || ! isset( $allowed[ $check['ext'] ] ) ) {
		return new WP_Error( 'file' );
	}
	bc_protect_private_dir();
	$stored = wp_generate_password( 24, false ) . '.' . $check['ext'];
	if ( ! move_uploaded_file( $f['tmp_name'], bc_private_dir() . '/' . $stored ) ) {
		return new WP_Error( 'file' );
	}
	return array(
		'file' => $stored,
		'name' => sanitize_file_name( $f['name'] ),
	);
}

function bc_resume_url( $application_id ) {
	return wp_nonce_url( admin_url( 'admin-post.php?action=bc_resume&id=' . (int) $application_id ), 'bc_resume_' . (int) $application_id );
}

add_action( 'admin_post_bc_resume', 'bc_serve_resume' );

function bc_serve_resume() {
	$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
	if ( ! $id || ! wp_verify_nonce( isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '', 'bc_resume_' . $id ) ) {
		wp_die( 'Link expired.', 403 );
	}
	if ( 'bc_application' !== get_post_type( $id ) || ! bc_can_manage_branch( (int) get_post_meta( $id, '_bc_branch_id', true ) ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	$file = basename( (string) get_post_meta( $id, '_bc_resume_file', true ) );
	$path = bc_private_dir() . '/' . $file;
	if ( ! $file || ! is_readable( $path ) ) {
		wp_die( 'File not found.', 404 );
	}
	$name = (string) get_post_meta( $id, '_bc_resume_name', true );
	$type = wp_check_filetype( $path );
	nocache_headers();
	header( 'Content-Type: ' . ( $type['type'] ? $type['type'] : 'application/octet-stream' ) );
	header( 'Content-Disposition: attachment; filename="' . str_replace( '"', '', $name ? $name : $file ) . '"' );
	header( 'Content-Length: ' . filesize( $path ) );
	header( 'X-Content-Type-Options: nosniff' );
	readfile( $path ); // phpcs:ignore
	exit;
}

/* Remove the stored file when an application is deleted. */
add_action(
	'before_delete_post',
	function ( $post_id ) {
		if ( 'bc_application' === get_post_type( $post_id ) ) {
			$file = basename( (string) get_post_meta( $post_id, '_bc_resume_file', true ) );
			if ( $file && file_exists( bc_private_dir() . '/' . $file ) ) {
				wp_delete_file( bc_private_dir() . '/' . $file );
			}
		}
	}
);
