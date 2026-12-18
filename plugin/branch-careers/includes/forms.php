<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function bc_back( $url, $msg ) {
	wp_safe_redirect( add_query_arg( 'bc_msg', $msg, $url ) );
	exit;
}

function bc_post( $key, $type = 'text' ) {
	if ( ! isset( $_POST[ $key ] ) ) { // phpcs:ignore
		return '';
	}
	$v = wp_unslash( $_POST[ $key ] ); // phpcs:ignore
	switch ( $type ) {
		case 'email':
			return sanitize_email( $v );
		case 'url':
			return esc_url_raw( $v );
		case 'textarea':
			return sanitize_textarea_field( $v );
		case 'html':
			return wp_kses_post( $v );
		case 'int':
			return absint( $v );
		default:
			return sanitize_text_field( $v );
	}
}

/* ---------- Public: apply to a job / contact a branch ---------- */

add_action( 'admin_post_nopriv_bc_submit', 'bc_handle_submit' );
add_action( 'admin_post_bc_submit', 'bc_handle_submit' );

function bc_handle_submit() {
	$kind      = 'apply' === bc_post( 'kind' ) ? 'apply' : 'contact';
	$job_id    = bc_post( 'job_id', 'int' );
	$branch_id = bc_post( 'branch_id', 'int' );
	if ( 'apply' === $kind ) {
		if ( 'bc_job' !== get_post_type( $job_id ) || 'publish' !== get_post_status( $job_id ) ) {
			wp_die( 'This job is no longer available.', 404 );
		}
		$branch_id = bc_job_branch_id( $job_id );
		$back      = get_permalink( $job_id );
	} else {
		$job_id = 0;
		$back   = get_permalink( $branch_id );
	}
	if ( 'bc_branch' !== get_post_type( $branch_id ) ) {
		wp_die( 'Branch not found.', 404 );
	}
	if ( ! wp_verify_nonce( bc_post( '_bcnonce' ), 'bc_submit' ) ) {
		bc_back( $back, 'error' );
	}
	// Honeypot + minimum fill time to stop bots.
	if ( '' !== bc_post( 'website_url' ) || ( time() - (int) bc_post( 'ts', 'int' ) ) < 3 ) {
		bc_back( $back, 'contact' === $kind ? 'contacted' : 'applied' );
	}

	$name    = bc_post( 'name' );
	$email   = bc_post( 'email', 'email' );
	$phone   = bc_post( 'phone' );
	$message = bc_post( 'message', 'textarea' );
	$resume  = bc_store_resume( 'resume' );

	if ( is_wp_error( $resume ) ) {
		bc_back( $back . '#apply', 'file' );
	}
	if ( ! $name || ! is_email( $email ) || ( 'apply' === $kind && ! $resume ) || ( 'contact' === $kind && ! $message && ! $resume ) ) {
		bc_back( $back . '#apply', 'missing' );
	}

	$label = 'apply' === $kind ? get_the_title( $job_id ) : 'Message to ' . get_the_title( $branch_id );
	$app   = wp_insert_post(
		array(
			'post_type'   => 'bc_application',
			'post_status' => 'private',
			'post_title'  => $name . ' — ' . $label,
		)
	);
	if ( ! $app || is_wp_error( $app ) ) {
		bc_back( $back, 'error' );
	}
	$meta = array(
		'kind'      => $kind,
		'branch_id' => $branch_id,
		'job_id'    => $job_id,
		'name'      => $name,
		'email'     => $email,
		'phone'     => $phone,
		'message'   => $message,
		'status'    => 'new',
	);
	if ( $resume ) {
		$meta['resume_file'] = $resume['file'];
		$meta['resume_name'] = $resume['name'];
	}
	foreach ( $meta as $k => $v ) {
		update_post_meta( $app, '_bc_' . $k, $v );
	}

	bc_notify_branch( $app );
	bc_back( $back, 'apply' === $kind ? 'applied' : 'contacted' );
}

function bc_notify_branch( $app ) {
	$branch_id = (int) get_post_meta( $app, '_bc_branch_id', true );
	$to        = bc_meta( $branch_id, 'email' );
	if ( ! is_email( $to ) ) {
		$to = get_option( 'bc_fallback_email', get_option( 'admin_email' ) );
	}
	$job_id  = (int) get_post_meta( $app, '_bc_job_id', true );
	$subject = $job_id ? 'New applicant: ' . get_the_title( $job_id ) : 'New message for ' . get_the_title( $branch_id );
	$body    = sprintf(
		"%s\n\nName: %s\nEmail: %s\nPhone: %s\n\n%s\n\nView it and download the resume in the Branch Portal:\n%s\n",
		$subject,
		get_post_meta( $app, '_bc_name', true ),
		get_post_meta( $app, '_bc_email', true ),
		get_post_meta( $app, '_bc_phone', true ),
		get_post_meta( $app, '_bc_message', true ),
		bc_portal_url( array( 'tab' => 'applicants' ) )
	);
	// Resumes are not attached to email on purpose: they stay behind the Branch Portal login.
	wp_mail( $to, '[' . get_bloginfo( 'name' ) . '] ' . $subject, $body, array( 'Reply-To: ' . get_post_meta( $app, '_bc_email', true ) ) );
}

/* ---------- Branch Portal: jobs ---------- */

add_action( 'admin_post_bc_save_job', 'bc_handle_save_job' );

function bc_handle_save_job() {
	$branch_id = bc_post( 'branch', 'int' );
	$portal    = bc_portal_url( current_user_can( 'manage_options' ) ? array( 'branch' => $branch_id ) : array() );
	if ( ! wp_verify_nonce( bc_post( '_bcnonce' ), 'bc_save_job' ) || ! bc_can_manage_branch( $branch_id ) ) {
		bc_back( $portal, 'denied' );
	}
	$job_id = bc_post( 'job_id', 'int' );
	if ( $job_id && ( 'bc_job' !== get_post_type( $job_id ) || bc_job_branch_id( $job_id ) !== $branch_id ) ) {
		bc_back( $portal, 'denied' );
	}
	$title = bc_post( 'title' );
	if ( ! $title ) {
		bc_back( add_query_arg( 'tab', 'new', $portal ), 'error' );
	}
	$data = array(
		'post_type'    => 'bc_job',
		'post_status'  => 'publish',
		'post_title'   => $title,
		'post_content' => bc_post( 'description', 'html' ),
	);
	if ( $job_id ) {
		$data['ID'] = $job_id;
		$saved      = wp_update_post( $data, true );
	} else {
		$data['post_author'] = get_current_user_id();
		$saved               = wp_insert_post( $data, true );
	}
	if ( is_wp_error( $saved ) ) {
		bc_back( $portal, 'error' );
	}
	$type     = bc_post( 'job_type' );
	$category = bc_post( 'category' );
	$mode     = bc_post( 'work_mode' );
	$meta     = array(
		'branch_id' => $branch_id,
		'state'     => bc_meta( $branch_id, 'state' ),
		'city'      => bc_meta( $branch_id, 'city' ),
		'job_type'  => in_array( $type, bc_job_types(), true ) ? $type : 'Full-time',
		'category'  => in_array( $category, bc_job_categories(), true ) ? $category : 'Other',
		'work_mode' => in_array( $mode, bc_work_modes(), true ) ? $mode : 'On-site',
		'comp'      => bc_post( 'comp' ),
		'licenses'  => bc_post( 'licenses' ),
	);
	foreach ( $meta as $k => $v ) {
		update_post_meta( $saved, '_bc_' . $k, $v );
	}
	if ( ! $job_id ) {
		delete_post_meta( $saved, '_bc_closed' );
	}
	bc_refresh_open_jobs( $branch_id );
	bc_back( add_query_arg( 'tab', 'jobs', $portal ), 'job_saved' );
}

add_action( 'admin_post_bc_job_status', 'bc_handle_job_status' );

function bc_handle_job_status() {
	$job_id    = bc_post( 'job_id', 'int' );
	$branch_id = bc_job_branch_id( $job_id );
	$portal    = bc_portal_url( array_filter( array( 'tab' => 'jobs', 'branch' => current_user_can( 'manage_options' ) ? $branch_id : 0 ) ) );
	if ( 'bc_job' !== get_post_type( $job_id ) || ! wp_verify_nonce( bc_post( '_bcnonce' ), 'bc_job_status_' . $job_id ) || ! bc_can_manage_branch( $branch_id ) ) {
		bc_back( $portal, 'denied' );
	}
	$do = bc_post( 'do' );
	if ( 'close' === $do ) {
		update_post_meta( $job_id, '_bc_closed', '1' );
		$msg = 'closed';
	} elseif ( 'reopen' === $do ) {
		delete_post_meta( $job_id, '_bc_closed' );
		$msg = 'reopened';
	} elseif ( 'delete' === $do ) {
		wp_trash_post( $job_id );
		$msg = 'deleted';
	} else {
		bc_back( $portal, 'error' );
	}
	bc_refresh_open_jobs( $branch_id );
	bc_back( $portal, $msg );
}

/* ---------- Branch Portal: profile + logo ---------- */

add_action( 'admin_post_bc_save_profile', 'bc_handle_save_profile' );

function bc_handle_save_profile() {
	$branch_id = bc_post( 'branch', 'int' );
	$portal    = bc_portal_url( array_filter( array( 'tab' => 'profile', 'branch' => current_user_can( 'manage_options' ) ? $branch_id : 0 ) ) );
	if ( ! wp_verify_nonce( bc_post( '_bcnonce' ), 'bc_save_profile' ) || ! bc_can_manage_branch( $branch_id ) ) {
		bc_back( $portal, 'denied' );
	}
	$title = bc_post( 'display_name' );
	wp_update_post(
		array(
			'ID'           => $branch_id,
			'post_title'   => $title ? $title : get_the_title( $branch_id ),
			'post_content' => bc_post( 'about', 'html' ),
		)
	);
	foreach ( array( 'phone' => 'text', 'email' => 'email', 'website' => 'url', 'tagline' => 'text', 'street' => 'text', 'zip' => 'text' ) as $k => $t ) {
		update_post_meta( $branch_id, '_bc_' . $k, bc_post( $k, $t ) );
	}
	update_post_meta( $branch_id, '_bc_logo_bg', bc_post( 'logo_dark' ) ? 'dark' : '' );
	bc_set_branch_services( $branch_id, bc_posted_services( 'services' ) );

	if ( ! empty( $_FILES['logo']['name'] ) ) { // phpcs:ignore
		$check = wp_check_filetype_and_ext(
			$_FILES['logo']['tmp_name'], // phpcs:ignore
			$_FILES['logo']['name'], // phpcs:ignore
			array(
				'jpg|jpeg' => 'image/jpeg',
				'png'      => 'image/png',
				'webp'     => 'image/webp',
				'svg'      => 'image/svg+xml',
			)
		);
		if ( empty( $check['type'] ) || 'image/svg+xml' === $check['type'] || $_FILES['logo']['size'] > 2097152 ) { // phpcs:ignore
			bc_back( $portal, 'error' );
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$att = media_handle_upload( 'logo', $branch_id );
		if ( is_wp_error( $att ) ) {
			bc_back( $portal, 'error' );
		}
		set_post_thumbnail( $branch_id, $att );
	} elseif ( bc_post( 'remove_logo' ) ) {
		delete_post_thumbnail( $branch_id );
	}
	bc_back( $portal, 'saved' );
}

/* ---------- Branch Portal: applicant status ---------- */

add_action( 'admin_post_bc_app_status', 'bc_handle_app_status' );

function bc_handle_app_status() {
	$app       = bc_post( 'app_id', 'int' );
	$branch_id = (int) get_post_meta( $app, '_bc_branch_id', true );
	$portal    = bc_portal_url( array_filter( array( 'tab' => 'applicants', 'branch' => current_user_can( 'manage_options' ) ? $branch_id : 0 ) ) );
	if ( 'bc_application' !== get_post_type( $app ) || ! wp_verify_nonce( bc_post( '_bcnonce' ), 'bc_app_' . $app ) || ! bc_can_manage_branch( $branch_id ) ) {
		bc_back( $portal, 'denied' );
	}
	$status = bc_post( 'status' );
	if ( in_array( $status, array( 'new', 'reviewing', 'contacted', 'archived' ), true ) ) {
		update_post_meta( $app, '_bc_status', $status );
	}
	bc_back( $portal, 'saved' );
}

/* ---------- Form markup used by the theme ---------- */

function bc_application_form( $args ) {
	$kind      = $args['kind'];
	$job_id    = isset( $args['job_id'] ) ? (int) $args['job_id'] : 0;
	$branch_id = isset( $args['branch_id'] ) ? (int) $args['branch_id'] : 0;
	ob_start();
	?>
	<form class="bc-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
		<input type="hidden" name="action" value="bc_submit">
		<input type="hidden" name="kind" value="<?php echo esc_attr( $kind ); ?>">
		<input type="hidden" name="job_id" value="<?php echo esc_attr( $job_id ); ?>">
		<input type="hidden" name="branch_id" value="<?php echo esc_attr( $branch_id ); ?>">
		<input type="hidden" name="ts" value="<?php echo esc_attr( time() ); ?>">
		<?php wp_nonce_field( 'bc_submit', '_bcnonce' ); ?>
		<div class="bc-hp" aria-hidden="true"><label>Website <input type="text" name="website_url" tabindex="-1" autocomplete="off"></label></div>
		<div class="bc-grid-2">
			<label>Full name <input type="text" name="name" required autocomplete="name"></label>
			<label>Email <input type="email" name="email" required autocomplete="email"></label>
		</div>
		<label>Phone <span class="bc-opt">optional</span> <input type="tel" name="phone" autocomplete="tel"></label>
		<label><?php echo 'apply' === $kind ? 'Cover note' : 'Message'; ?> <?php echo 'apply' === $kind ? '<span class="bc-opt">optional</span>' : ''; ?>
			<textarea name="message" rows="4"></textarea>
		</label>
		<label class="bc-file">
			<span>Resume <?php echo 'apply' === $kind ? '' : '<span class="bc-opt">optional</span>'; ?></span>
			<input type="file" name="resume" accept=".pdf,.doc,.docx" <?php echo 'apply' === $kind ? 'required' : ''; ?>>
			<small>PDF, DOC or DOCX, up to 5 MB.</small>
		</label>
		<button class="bc-btn bc-btn--primary" type="submit"><?php echo 'apply' === $kind ? 'Submit application' : 'Send to branch'; ?></button>
		<p class="bc-fine">Your details go only to this branch's hiring contact.</p>
	</form>
	<?php
	return ob_get_clean();
}
