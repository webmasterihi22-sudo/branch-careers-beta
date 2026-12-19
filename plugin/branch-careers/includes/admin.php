<?php
/**
 * wp-admin side: branch details meta box, Branch Logins screen, settings.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function bc_branch_fields() {
	return array(
		'dba'         => 'DBA / business name',
		'tagline'     => 'Tagline',
		'street'      => 'Street address',
		'city'        => 'City',
		'state'       => 'State (2 letters)',
		'zip'         => 'ZIP',
		'phone'       => 'Phone',
		'email'       => 'Hiring contact email',
		'website'     => 'Website',
		'finra_id'    => 'FINRA branch ID',
		'office_type' => 'Office type',
		'logo_bg'     => 'Logo background ("dark" for white logos)',
	);
}

add_action(
	'add_meta_boxes',
	function () {
		add_meta_box( 'bc_branch_details', 'Branch details', 'bc_branch_meta_box', 'bc_branch', 'normal', 'high' );
		add_meta_box( 'bc_job_details', 'Job details', 'bc_job_meta_box', 'bc_job', 'side', 'high' );
		add_meta_box( 'bc_app_details', 'Application', 'bc_app_meta_box', 'bc_application', 'normal', 'high' );
	}
);

function bc_branch_meta_box( $post ) {
	wp_nonce_field( 'bc_branch_meta', '_bcmeta' );
	echo '<table class="form-table">';
	foreach ( bc_branch_fields() as $k => $label ) {
		echo '<tr><th><label for="bc_' . esc_attr( $k ) . '">' . esc_html( $label ) . '</label></th><td><input class="regular-text" id="bc_' . esc_attr( $k ) . '" name="bc[' . esc_attr( $k ) . ']" value="' . esc_attr( bc_meta( $post->ID, $k ) ) . '"></td></tr>';
	}
	echo '<tr><th>Services offered</th><td>' . bc_service_checkboxes( $post->ID, 'bc_services' ) . '</td></tr>'; // phpcs:ignore
	echo '</table><p class="description">Set the branch logo with the Featured image box. Give a manager a login under Branches → Branch Logins.</p>';
}

add_action(
	'save_post_bc_branch',
	function ( $post_id ) {
		if ( ! isset( $_POST['_bcmeta'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_bcmeta'] ) ), 'bc_branch_meta' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$in = isset( $_POST['bc'] ) ? (array) wp_unslash( $_POST['bc'] ) : array(); // phpcs:ignore
		foreach ( array_keys( bc_branch_fields() ) as $k ) {
			$v = isset( $in[ $k ] ) ? $in[ $k ] : '';
			$v = 'email' === $k ? sanitize_email( $v ) : ( 'website' === $k ? esc_url_raw( $v ) : sanitize_text_field( $v ) );
			if ( 'state' === $k ) {
				$v = strtoupper( substr( $v, 0, 2 ) );
			}
			update_post_meta( $post_id, '_bc_' . $k, $v );
		}
		bc_set_branch_services( $post_id, bc_posted_services( 'bc_services' ) );
	}
);

function bc_job_meta_box( $post ) {
	wp_nonce_field( 'bc_job_meta', '_bcjobmeta' );
	$branches = get_posts( array( 'post_type' => 'bc_branch', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
	$cur      = bc_job_branch_id( $post->ID );
	echo '<p><label>Branch<br><select name="bc_job_branch" style="width:100%">';
	foreach ( $branches as $b ) {
		echo '<option value="' . (int) $b->ID . '" ' . selected( $cur, $b->ID, false ) . '>' . esc_html( $b->post_title . ' — ' . bc_branch_location( $b->ID ) ) . '</option>';
	}
	echo '</select></label></p>';
	foreach ( array( 'job_type' => bc_job_types(), 'category' => bc_job_categories(), 'work_mode' => bc_work_modes() ) as $k => $opts ) {
		echo '<p><label>' . esc_html( ucwords( str_replace( '_', ' ', $k ) ) ) . '<br><select name="bc_job[' . esc_attr( $k ) . ']" style="width:100%">';
		foreach ( $opts as $o ) {
			echo '<option ' . selected( bc_meta( $post->ID, $k ), $o, false ) . '>' . esc_html( $o ) . '</option>';
		}
		echo '</select></label></p>';
	}
	foreach ( array( 'comp' => 'Compensation', 'licenses' => 'Licenses' ) as $k => $label ) {
		echo '<p><label>' . esc_html( $label ) . '<br><input style="width:100%" name="bc_job[' . esc_attr( $k ) . ']" value="' . esc_attr( bc_meta( $post->ID, $k ) ) . '"></label></p>';
	}
	echo '<p><label><input type="checkbox" name="bc_job[closed]" value="1" ' . checked( bc_meta( $post->ID, 'closed' ), '1', false ) . '> Closed (hidden from the site)</label></p>';
}

add_action(
	'save_post_bc_job',
	function ( $post_id ) {
		if ( ! isset( $_POST['_bcjobmeta'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_bcjobmeta'] ) ), 'bc_job_meta' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$old    = bc_job_branch_id( $post_id );
		$branch = isset( $_POST['bc_job_branch'] ) ? absint( $_POST['bc_job_branch'] ) : 0;
		update_post_meta( $post_id, '_bc_branch_id', $branch );
		update_post_meta( $post_id, '_bc_state', bc_meta( $branch, 'state' ) );
		update_post_meta( $post_id, '_bc_city', bc_meta( $branch, 'city' ) );
		$in = isset( $_POST['bc_job'] ) ? (array) wp_unslash( $_POST['bc_job'] ) : array(); // phpcs:ignore
		foreach ( array( 'job_type', 'category', 'work_mode', 'comp', 'licenses' ) as $k ) {
			update_post_meta( $post_id, '_bc_' . $k, sanitize_text_field( isset( $in[ $k ] ) ? $in[ $k ] : '' ) );
		}
		if ( ! empty( $in['closed'] ) ) {
			update_post_meta( $post_id, '_bc_closed', '1' );
		} else {
			delete_post_meta( $post_id, '_bc_closed' );
		}
		if ( $old && $old !== $branch ) {
			bc_refresh_open_jobs( $old );
		}
	},
	10
);

function bc_app_meta_box( $post ) {
	$m = function ( $k ) use ( $post ) {
		return (string) get_post_meta( $post->ID, '_bc_' . $k, true );
	};
	echo '<p><strong>Branch:</strong> ' . esc_html( get_the_title( (int) $m( 'branch_id' ) ) ) . '</p>';
	if ( $m( 'job_id' ) ) {
		echo '<p><strong>Job:</strong> ' . esc_html( get_the_title( (int) $m( 'job_id' ) ) ) . '</p>';
	}
	echo '<p><strong>Name:</strong> ' . esc_html( $m( 'name' ) ) . '<br><strong>Email:</strong> ' . esc_html( $m( 'email' ) ) . '<br><strong>Phone:</strong> ' . esc_html( $m( 'phone' ) ) . '</p>';
	echo '<p>' . nl2br( esc_html( $m( 'message' ) ) ) . '</p>';
	if ( $m( 'resume_file' ) ) {
		echo '<p><a class="button" href="' . esc_url( bc_resume_url( $post->ID ) ) . '">Download resume</a></p>';
	}
}

/* ---------- Branch Logins ---------- */

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'edit.php?post_type=bc_branch', 'Branch Logins', 'Branch Logins', 'manage_options', 'bc-logins', 'bc_logins_page' );
		add_submenu_page( 'edit.php?post_type=bc_branch', 'Job Board Settings', 'Settings', 'manage_options', 'bc-settings', 'bc_settings_page' );
	}
);

function bc_logins_page() {
	$branches = get_posts( array( 'post_type' => 'bc_branch', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
	$managers = get_users( array( 'role' => 'bc_branch_manager' ) );
	?>
	<div class="wrap">
		<h1>Branch Logins</h1>
		<?php echo bc_flash(); // phpcs:ignore ?>
		<p>Create a login for a branch manager. They get an email with a link to set their password, then sign in at <a href="<?php echo esc_url( bc_portal_url() ); ?>"><?php echo esc_html( bc_portal_url() ); ?></a> to post jobs and see applicants for their branch only.</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="bc_make_login">
			<?php wp_nonce_field( 'bc_make_login', '_bcnonce' ); ?>
			<table class="form-table">
				<tr><th>Branch</th><td><select name="branch" required>
					<?php foreach ( $branches as $b ) : ?>
						<option value="<?php echo (int) $b->ID; ?>"><?php echo esc_html( $b->post_title . ' — ' . bc_branch_location( $b->ID ) ); ?></option>
					<?php endforeach; ?>
				</select></td></tr>
				<tr><th>Manager name</th><td><input class="regular-text" name="display_name" required></td></tr>
				<tr><th>Email</th><td><input class="regular-text" type="email" name="email" required></td></tr>
				<tr><th></th><td><label><input type="checkbox" name="hiring_contact" value="1" checked> Also make this the branch's hiring contact email (where applications are sent)</label></td></tr>
			</table>
			<?php submit_button( 'Create login and send invite' ); ?>
		</form>
		<h2>Existing branch logins</h2>
		<table class="widefat striped"><thead><tr><th>Name</th><th>Email</th><th>Branch</th></tr></thead><tbody>
		<?php foreach ( $managers as $u ) : ?>
			<?php $bid = (int) get_user_meta( $u->ID, '_bc_branch_id', true ); ?>
			<tr><td><a href="<?php echo esc_url( get_edit_user_link( $u->ID ) ); ?>"><?php echo esc_html( $u->display_name ); ?></a></td><td><?php echo esc_html( $u->user_email ); ?></td><td><?php echo esc_html( $bid ? get_the_title( $bid ) . ' — ' . bc_branch_location( $bid ) : '—' ); ?></td></tr>
		<?php endforeach; ?>
		<?php if ( ! $managers ) : ?>
			<tr><td colspan="3">No branch logins yet.</td></tr>
		<?php endif; ?>
		</tbody></table>
	</div>
	<?php
}

add_action(
	'admin_post_bc_make_login',
	function () {
		$back = admin_url( 'edit.php?post_type=bc_branch&page=bc-logins' );
		if ( ! current_user_can( 'manage_options' ) || ! wp_verify_nonce( bc_post( '_bcnonce' ), 'bc_make_login' ) ) {
			bc_back( $back, 'denied' );
		}
		$branch = bc_post( 'branch', 'int' );
		$email  = bc_post( 'email', 'email' );
		$name   = bc_post( 'display_name' );
		if ( 'bc_branch' !== get_post_type( $branch ) || ! is_email( $email ) ) {
			bc_back( $back, 'error' );
		}
		$user_id = email_exists( $email );
		if ( ! $user_id ) {
			$user_id = wp_insert_user(
				array(
					'user_login'   => $email,
					'user_email'   => $email,
					'display_name' => $name,
					'first_name'   => $name,
					'user_pass'    => wp_generate_password( 32, true, true ),
					'role'         => 'bc_branch_manager',
				)
			);
			if ( is_wp_error( $user_id ) ) {
				bc_back( $back, 'error' );
			}
			wp_new_user_notification( $user_id, null, 'user' );
		} elseif ( user_can( $user_id, 'manage_options' ) ) {
			bc_back( $back, 'error' ); // Never downgrade or re-role an admin.
		} else {
			( new WP_User( $user_id ) )->set_role( 'bc_branch_manager' );
		}
		update_user_meta( $user_id, '_bc_branch_id', $branch );
		if ( bc_post( 'hiring_contact' ) ) {
			update_post_meta( $branch, '_bc_email', $email );
		}
		bc_back( $back, 'user_made' );
	}
);

/* Show / change a manager's branch on their user profile. */
function bc_user_branch_field( $user ) {
	if ( ! current_user_can( 'manage_options' ) || ! bc_is_branch_manager( $user ) ) {
		return;
	}
	$cur      = (int) get_user_meta( $user->ID, '_bc_branch_id', true );
	$branches = get_posts( array( 'post_type' => 'bc_branch', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
	echo '<h2>Branch</h2><table class="form-table"><tr><th>Manages branch</th><td><select name="bc_branch_id"><option value="0">— none —</option>';
	foreach ( $branches as $b ) {
		echo '<option value="' . (int) $b->ID . '" ' . selected( $cur, $b->ID, false ) . '>' . esc_html( $b->post_title . ' — ' . bc_branch_location( $b->ID ) ) . '</option>';
	}
	echo '</select></td></tr></table>';
}
add_action( 'edit_user_profile', 'bc_user_branch_field' );
add_action(
	'edit_user_profile_update',
	function ( $user_id ) {
		if ( current_user_can( 'manage_options' ) && isset( $_POST['bc_branch_id'] ) ) { // phpcs:ignore -- core verifies the profile nonce.
			update_user_meta( $user_id, '_bc_branch_id', absint( $_POST['bc_branch_id'] ) ); // phpcs:ignore
		}
	}
);

/* ---------- Settings ---------- */

function bc_settings_page() {
	if ( isset( $_POST['_bcset'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_bcset'] ) ), 'bc_settings' ) && current_user_can( 'manage_options' ) ) {
		update_option( 'blogname', bc_post( 'site_name' ) );
		update_option( 'blogdescription', bc_post( 'tagline' ) );
		update_option( 'bc_network_name', bc_post( 'network_name' ) );
		update_option( 'bc_fallback_email', bc_post( 'fallback_email', 'email' ) );
		update_option( 'bc_recruiting_email', bc_post( 'recruiting_email', 'email' ) );
		update_option( 'bc_hero_title', bc_post( 'hero_title' ) );
		update_option( 'bc_hero_text', bc_post( 'hero_text', 'textarea' ) );
		update_option( 'bc_disclosure', bc_post( 'disclosure', 'textarea' ) );
		update_option( 'bc_beta_password', bc_post( 'beta_password' ) );
		update_option( 'bc_beta_banner', bc_post( 'beta_banner' ) );
		echo '<div class="notice notice-success"><p>Saved.</p></div>';
	}
	$f = array(
		'site_name'      => array( 'Site name', get_option( 'blogname' ), 'text' ),
		'tagline'        => array( 'Tagline', get_option( 'blogdescription' ), 'text' ),
		'network_name'   => array( 'Network name (used in copy, e.g. "the Arete Wealth branch network")', get_option( 'bc_network_name', 'our branch network' ), 'text' ),
		'hero_title'     => array( 'Home page headline', get_option( 'bc_hero_title' ), 'text' ),
		'hero_text'      => array( 'Home page intro', get_option( 'bc_hero_text' ), 'textarea' ),
		'fallback_email' => array( 'Send applications here when a branch has no hiring email', get_option( 'bc_fallback_email', get_option( 'admin_email' ) ), 'email' ),
		'recruiting_email' => array( 'Send "Open a branch" inquiries here', get_option( 'bc_recruiting_email', get_option( 'bc_fallback_email', get_option( 'admin_email' ) ) ), 'email' ),
		'disclosure'     => array( 'Footer disclosure text', get_option( 'bc_disclosure' ), 'textarea' ),
		'beta_password'  => array( 'Beta password (visitors must enter it; also hides the site from search engines). Clear it to go live.', get_option( 'bc_beta_password' ), 'text' ),
		'beta_banner'    => array( 'Beta banner text', get_option( 'bc_beta_banner', 'Beta preview. Job listings are samples for review, not real openings.' ), 'text' ),
	);
	echo '<div class="wrap"><h1>Job Board Settings</h1><form method="post">';
	wp_nonce_field( 'bc_settings', '_bcset' );
	echo '<table class="form-table">';
	foreach ( $f as $k => $d ) {
		echo '<tr><th><label for="' . esc_attr( $k ) . '">' . esc_html( $d[0] ) . '</label></th><td>';
		if ( 'textarea' === $d[2] ) {
			echo '<textarea class="large-text" rows="3" id="' . esc_attr( $k ) . '" name="' . esc_attr( $k ) . '">' . esc_textarea( $d[1] ) . '</textarea>';
		} else {
			echo '<input class="regular-text" type="' . esc_attr( $d[2] ) . '" id="' . esc_attr( $k ) . '" name="' . esc_attr( $k ) . '" value="' . esc_attr( $d[1] ) . '">';
		}
		echo '</td></tr>';
	}
	echo '</table>';
	submit_button();
	echo '</form></div>';
}

/* Branch list columns. */
add_filter(
	'manage_bc_branch_posts_columns',
	function ( $c ) {
		return array_merge( array_slice( $c, 0, 2 ), array( 'bc_loc' => 'Location', 'bc_phone' => 'Phone', 'bc_jobs' => 'Open jobs' ), array_slice( $c, 2 ) );
	}
);
add_action(
	'manage_bc_branch_posts_custom_column',
	function ( $col, $id ) {
		if ( 'bc_loc' === $col ) {
			echo esc_html( implode( ', ', bc_branch_address_lines( $id ) ) );
		} elseif ( 'bc_phone' === $col ) {
			echo esc_html( bc_meta( $id, 'phone' ) );
		} elseif ( 'bc_jobs' === $col ) {
			echo (int) bc_meta( $id, 'open_jobs' );
		}
	},
	10,
	2
);
