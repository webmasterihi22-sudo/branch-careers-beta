<?php
/**
 * One-time import of branch profiles from data/branches.json (built from FINRA BrokerCheck + phone research).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function bc_import_branches( $file ) {
	if ( ! is_readable( $file ) ) {
		return 0;
	}
	$rows = json_decode( file_get_contents( $file ), true ); // phpcs:ignore
	if ( ! is_array( $rows ) ) {
		return 0;
	}
	$n = 0;
	foreach ( $rows as $r ) {
		$id = wp_insert_post(
			array(
				'post_type'    => 'bc_branch',
				'post_status'  => 'publish',
				'post_title'   => sanitize_text_field( $r['name'] ),
				'post_name'    => sanitize_title( $r['name'] . ( stripos( $r['name'], $r['city'] ) === false ? ' ' . $r['city'] . ' ' . $r['state'] : ' ' . $r['state'] ) ),
				'post_content' => isset( $r['about'] ) ? wp_kses_post( $r['about'] ) : '',
			)
		);
		if ( ! $id || is_wp_error( $id ) ) {
			continue;
		}
		foreach ( array_keys( bc_branch_fields() ) as $k ) {
			if ( isset( $r[ $k ] ) && '' !== $r[ $k ] ) {
				update_post_meta( $id, '_bc_' . $k, sanitize_text_field( $r[ $k ] ) );
			}
		}
		update_post_meta( $id, '_bc_open_jobs', 0 );
		if ( ! empty( $r['services'] ) ) {
			bc_set_branch_services( $id, explode( ',', $r['services'] ) );
		}
		if ( ! empty( $r['logo'] ) ) {
			bc_attach_bundled_logo( $id, BC_DIR . 'data/logos/' . basename( $r['logo'] ) );
		}
		$n++;
	}
	return $n;
}

function bc_attach_bundled_logo( $branch_id, $path ) {
	if ( ! is_readable( $path ) ) {
		return;
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$tmp = wp_tempnam( basename( $path ) );
	copy( $path, $tmp );
	$att = media_handle_sideload( array( 'name' => basename( $path ), 'tmp_name' => $tmp ), $branch_id );
	if ( ! is_wp_error( $att ) ) {
		set_post_thumbnail( $branch_id, $att );
	}
}
