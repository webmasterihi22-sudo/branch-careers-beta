<?php
/**
 * Plugin Name: Branch Careers
 * Description: Job board for branch offices. Branch profiles, branch-manager logins, job posting, applications with resume upload.
 * Version: 1.0.0
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BC_VERSION', '1.0.0' );
define( 'BC_DIR', plugin_dir_path( __FILE__ ) );
define( 'BC_URL', plugin_dir_url( __FILE__ ) );

require_once BC_DIR . 'includes/post-types.php';
require_once BC_DIR . 'includes/helpers.php';
require_once BC_DIR . 'includes/files.php';
require_once BC_DIR . 'includes/forms.php';
require_once BC_DIR . 'includes/dashboard.php';
require_once BC_DIR . 'includes/admin.php';
require_once BC_DIR . 'includes/importer.php';
require_once BC_DIR . 'includes/beta.php';
require_once BC_DIR . 'includes/open-branch.php';

register_activation_hook( __FILE__, 'bc_activate' );

function bc_activate() {
	bc_register_post_types();
	bc_add_roles();
	bc_protect_private_dir();
	bc_create_pages();
	if ( ! get_posts( array( 'post_type' => 'bc_branch', 'posts_per_page' => 1, 'post_status' => 'any', 'fields' => 'ids' ) ) ) {
		bc_import_branches( BC_DIR . 'data/branches.json' );
	}
	flush_rewrite_rules();
}

function bc_add_roles() {
	remove_role( 'bc_branch_manager' );
	add_role(
		'bc_branch_manager',
		'Branch Manager',
		array(
			'read'         => true,
			'upload_files' => true,
		)
	);
}

function bc_create_pages() {
	$pages = array(
		'branch-portal' => array( 'Branch Portal', '[bc_dashboard]' ),
	);
	foreach ( $pages as $slug => $p ) {
		if ( ! get_page_by_path( $slug ) ) {
			$id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_name'    => $slug,
					'post_title'   => $p[0],
					'post_content' => $p[1],
				)
			);
			update_option( 'bc_page_' . str_replace( '-', '_', $slug ), $id );
		}
	}
}

/* Branch managers never see wp-admin or the toolbar: everything happens in the Branch Portal. */
add_action(
	'admin_init',
	function () {
		if ( wp_doing_ajax() || ( defined( 'DOING_CRON' ) && DOING_CRON ) ) {
			return;
		}
		$script = isset( $_SERVER['SCRIPT_NAME'] ) ? basename( sanitize_text_field( wp_unslash( $_SERVER['SCRIPT_NAME'] ) ) ) : '';
		if ( 'admin-post.php' === $script ) {
			return;
		}
		if ( bc_is_branch_manager() && ! current_user_can( 'edit_posts' ) ) {
			wp_safe_redirect( bc_portal_url() );
			exit;
		}
	}
);
add_filter(
	'show_admin_bar',
	function ( $show ) {
		return bc_is_branch_manager() && ! current_user_can( 'edit_posts' ) ? false : $show;
	}
);
add_filter(
	'login_redirect',
	function ( $redirect, $requested, $user ) {
		if ( $user instanceof WP_User && in_array( 'bc_branch_manager', (array) $user->roles, true ) ) {
			return bc_portal_url();
		}
		return $redirect;
	},
	10,
	3
);
