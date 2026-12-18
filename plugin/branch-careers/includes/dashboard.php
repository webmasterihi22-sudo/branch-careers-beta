<?php
/**
 * [bc_dashboard] — the Branch Portal: login, post/edit jobs, edit branch profile & logo, view applicants.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_shortcode( 'bc_dashboard', 'bc_render_dashboard' );

function bc_render_dashboard() {
	ob_start();
	echo bc_flash(); // phpcs:ignore

	if ( ! is_user_logged_in() ) {
		?>
		<div class="bc-portal-login">
			<div class="bc-portal-aside">
				<h2>Branch Portal</h2>
				<p>Post openings, keep your branch profile and logo current, and review every applicant in one place.</p>
				<h3>Need a login for your branch?</h3>
				<p>Every branch already has a profile here. Ask the site administrator to connect your email to your branch and you'll get a link to set your password.</p>
			</div>
			<div class="bc-portal-form">
				<h2>Sign in</h2>
				<?php
				wp_login_form(
					array(
						'redirect'       => bc_portal_url(),
						'label_username' => 'Email or username',
						'remember'       => true,
					)
				);
				?>
				<p class="bc-fine"><a href="<?php echo esc_url( wp_lostpassword_url( bc_portal_url() ) ); ?>">Forgot your password?</a></p>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	$branch_id = bc_current_branch_id();

	if ( ! $branch_id && current_user_can( 'manage_options' ) ) {
		bc_admin_branch_picker();
		return ob_get_clean();
	}
	if ( ! $branch_id ) {
		echo '<div class="bc-card bc-card--pad"><h2>Your login is not linked to a branch yet</h2><p>Ask the site administrator to connect your account to your branch.</p></div>';
		return ob_get_clean();
	}

	$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'jobs';
	$base = current_user_can( 'manage_options' ) ? array( 'branch' => $branch_id ) : array();
	$tabs = array(
		'jobs'       => 'Job postings',
		'new'        => 'Post a job',
		'applicants' => 'Applicants',
		'profile'    => 'Branch profile',
	);
	$new_count = count(
		get_posts(
			array(
				'post_type'      => 'bc_application',
				'post_status'    => 'private',
				'fields'         => 'ids',
				'posts_per_page' => -1,
				'meta_query'     => array(
					array( 'key' => '_bc_branch_id', 'value' => $branch_id ),
					array( 'key' => '_bc_status', 'value' => 'new' ),
				),
			)
		)
	);
	?>
	<div class="bc-portal">
		<aside class="bc-portal-side">
			<div class="bc-portal-id">
				<?php echo bc_branch_logo( $branch_id, 'md' ); // phpcs:ignore ?>
				<h1><?php echo esc_html( get_the_title( $branch_id ) ); ?></h1>
				<p><?php echo esc_html( bc_branch_location( $branch_id ) ); ?></p>
			</div>
			<nav class="bc-tabs" aria-label="Branch Portal">
				<?php foreach ( $tabs as $k => $label ) : ?>
					<a class="<?php echo ( $tab === $k || ( 'edit' === $tab && 'jobs' === $k ) ) ? 'is-active' : ''; ?>" href="<?php echo esc_url( bc_portal_url( array_merge( $base, array( 'tab' => $k ) ) ) ); ?>"<?php echo $tab === $k ? ' aria-current="page"' : ''; ?>>
						<?php echo esc_html( $label ); ?>
						<?php if ( 'applicants' === $k && $new_count ) : ?>
							<span class="bc-badge" aria-label="<?php echo (int) $new_count; ?> new"><?php echo (int) $new_count; ?></span>
						<?php endif; ?>
					</a>
				<?php endforeach; ?>
			</nav>
			<div class="bc-portal-user">
				<a href="<?php echo esc_url( get_permalink( $branch_id ) ); ?>">View public profile</a>
				<?php if ( current_user_can( 'manage_options' ) ) : ?>
					<a href="<?php echo esc_url( bc_portal_url() ); ?>">Switch branch</a>
				<?php endif; ?>
				<a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>">Sign out</a>
			</div>
		</aside>
		<section class="bc-portal-body">
			<?php
			switch ( $tab ) {
				case 'new':
					bc_dash_job_form( $branch_id, 0 );
					break;
				case 'edit':
					$job = isset( $_GET['job'] ) ? absint( $_GET['job'] ) : 0;
					if ( $job && bc_job_branch_id( $job ) === $branch_id ) {
						bc_dash_job_form( $branch_id, $job );
					}
					break;
				case 'applicants':
					bc_dash_applicants( $branch_id );
					break;
				case 'profile':
					bc_dash_profile( $branch_id );
					break;
				default:
					bc_dash_jobs( $branch_id, $base );
			}
			?>
		</section>
	</div>
	<?php
	return ob_get_clean();
}

function bc_admin_branch_picker() {
	$branches = get_posts( array( 'post_type' => 'bc_branch', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
	?>
	<div class="bc-card bc-card--pad">
		<h2>Choose a branch to manage</h2>
		<p class="bc-muted">You're signed in as an administrator, so you can act for any branch. To give a branch manager their own login, use <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=bc_branch&page=bc-logins' ) ); ?>">Branches, then Branch Logins</a>.</p>
		<form method="get" class="bc-inline">
			<select name="branch">
				<?php foreach ( $branches as $b ) : ?>
					<option value="<?php echo (int) $b->ID; ?>"><?php echo esc_html( $b->post_title . ' — ' . bc_branch_location( $b->ID ) ); ?></option>
				<?php endforeach; ?>
			</select>
			<button class="bc-btn bc-btn--primary">Open portal</button>
		</form>
	</div>
	<?php
}

function bc_dash_jobs( $branch_id, $base ) {
	$jobs = get_posts(
		array(
			'post_type'      => 'bc_job',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'meta_query'     => array( array( 'key' => '_bc_branch_id', 'value' => $branch_id ) ),
		)
	);
	if ( ! $jobs ) {
		echo '<div class="bc-empty"><h3>No job postings yet</h3><p>Post your first opening and it will appear on your branch profile and the job board right away.</p><a class="bc-btn bc-btn--primary" href="' . esc_url( bc_portal_url( array_merge( $base, array( 'tab' => 'new' ) ) ) ) . '">Post a job</a></div>';
		return;
	}
	echo '<div class="bc-table-wrap"><table class="bc-table"><thead><tr><th>Position</th><th>Type</th><th>Applicants</th><th>Status</th><th></th></tr></thead><tbody>';
	foreach ( $jobs as $j ) {
		$closed = '1' === get_post_meta( $j->ID, '_bc_closed', true );
		$apps   = count(
			get_posts(
				array(
					'post_type'      => 'bc_application',
					'post_status'    => 'private',
					'fields'         => 'ids',
					'posts_per_page' => -1,
					'meta_query'     => array( array( 'key' => '_bc_job_id', 'value' => $j->ID ) ),
				)
			)
		);
		echo '<tr><td><a href="' . esc_url( get_permalink( $j ) ) . '"><strong>' . esc_html( $j->post_title ) . '</strong></a><div class="bc-muted">Posted ' . esc_html( get_the_date( 'M j, Y', $j ) ) . '</div></td>';
		echo '<td>' . esc_html( bc_meta( $j->ID, 'job_type' ) ) . '</td>';
		echo '<td>' . (int) $apps . '</td>';
		echo '<td><span class="bc-pill ' . ( $closed ? 'bc-pill--muted' : 'bc-pill--ok' ) . '">' . ( $closed ? 'Closed' : 'Open' ) . '</span></td><td class="bc-actions">';
		echo '<a href="' . esc_url( bc_portal_url( array_merge( $base, array( 'tab' => 'edit', 'job' => $j->ID ) ) ) ) . '">Edit</a>';
		foreach ( $closed ? array( 'reopen' => 'Reopen', 'delete' => 'Delete' ) : array( 'close' => 'Close' ) as $do => $label ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"' . ( 'delete' === $do ? ' onsubmit="return confirm(\'Delete this job posting?\')"' : '' ) . '>';
			echo '<input type="hidden" name="action" value="bc_job_status"><input type="hidden" name="job_id" value="' . (int) $j->ID . '"><input type="hidden" name="do" value="' . esc_attr( $do ) . '">';
			wp_nonce_field( 'bc_job_status_' . $j->ID, '_bcnonce' );
			echo '<button class="bc-link">' . esc_html( $label ) . '</button></form>';
		}
		echo '</td></tr>';
	}
	echo '</tbody></table></div>';
}

function bc_dash_job_form( $branch_id, $job_id ) {
	$v = function ( $k ) use ( $job_id ) {
		return $job_id ? bc_meta( $job_id, $k ) : '';
	};
	$job = $job_id ? get_post( $job_id ) : null;
	?>
	<form class="bc-form bc-form--wide" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="bc_save_job">
		<input type="hidden" name="branch" value="<?php echo (int) $branch_id; ?>">
		<input type="hidden" name="job_id" value="<?php echo (int) $job_id; ?>">
		<?php wp_nonce_field( 'bc_save_job', '_bcnonce' ); ?>
		<h2><?php echo $job_id ? 'Edit job' : 'Post a job'; ?></h2>
		<label>Job title <input type="text" name="title" required maxlength="120" placeholder="e.g. Client Service Associate" value="<?php echo esc_attr( $job ? $job->post_title : '' ); ?>"></label>
		<div class="bc-grid-3">
			<label>Category
				<select name="category"><?php foreach ( bc_job_categories() as $o ) : ?><option <?php selected( $v( 'category' ), $o ); ?>><?php echo esc_html( $o ); ?></option><?php endforeach; ?></select>
			</label>
			<label>Employment type
				<select name="job_type"><?php foreach ( bc_job_types() as $o ) : ?><option <?php selected( $v( 'job_type' ), $o ); ?>><?php echo esc_html( $o ); ?></option><?php endforeach; ?></select>
			</label>
			<label>Work setting
				<select name="work_mode"><?php foreach ( bc_work_modes() as $o ) : ?><option <?php selected( $v( 'work_mode' ), $o ); ?>><?php echo esc_html( $o ); ?></option><?php endforeach; ?></select>
			</label>
		</div>
		<div class="bc-grid-2">
			<label>Compensation <span class="bc-opt">optional</span><input type="text" name="comp" placeholder="e.g. $55,000–$65,000 + bonus" value="<?php echo esc_attr( $v( 'comp' ) ); ?>"></label>
			<label>Licenses <span class="bc-opt">optional</span><input type="text" name="licenses" placeholder="e.g. SIE, Series 7, 66" value="<?php echo esc_attr( $v( 'licenses' ) ); ?>"></label>
		</div>
		<label>Description
			<textarea name="description" rows="12" placeholder="About the role, responsibilities, qualifications, how you work with clients…"><?php echo esc_textarea( $job ? $job->post_content : '' ); ?></textarea>
		</label>
		<p class="bc-fine">The job is published under <?php echo esc_html( get_the_title( $branch_id ) ); ?> in <?php echo esc_html( bc_branch_location( $branch_id ) ); ?>. Follow your firm's compliance review process for recruiting ads before posting.</p>
		<button class="bc-btn bc-btn--primary"><?php echo $job_id ? 'Save changes' : 'Publish job'; ?></button>
	</form>
	<?php
}

function bc_dash_applicants( $branch_id ) {
	$apps = get_posts(
		array(
			'post_type'      => 'bc_application',
			'post_status'    => 'private',
			'posts_per_page' => 200,
			'meta_query'     => array( array( 'key' => '_bc_branch_id', 'value' => $branch_id ) ),
		)
	);
	if ( ! $apps ) {
		echo '<div class="bc-empty"><h3>No applicants yet</h3><p>Applications and messages sent from your profile and job pages will show up here, and you\'ll get an email for each one.</p></div>';
		return;
	}
	$statuses = array( 'new' => 'New', 'reviewing' => 'Reviewing', 'contacted' => 'Contacted', 'archived' => 'Archived' );
	echo '<div class="bc-apps">';
	foreach ( $apps as $a ) {
		$m      = function ( $k ) use ( $a ) {
			return (string) get_post_meta( $a->ID, '_bc_' . $k, true );
		};
		$job_id = (int) $m( 'job_id' );
		?>
		<article class="bc-app bc-card">
			<div class="bc-app-main">
				<h3><?php echo esc_html( $m( 'name' ) ); ?> <span class="bc-pill bc-pill--<?php echo esc_attr( $m( 'status' ) ); ?>"><?php echo esc_html( $statuses[ $m( 'status' ) ] ?? 'New' ); ?></span></h3>
				<p class="bc-muted"><?php echo $job_id ? 'Applied for <strong>' . esc_html( get_the_title( $job_id ) ) . '</strong>' : 'General inquiry'; ?><br><?php echo esc_html( get_the_date( 'M j, Y g:i a', $a ) ); ?></p>
				<p><a href="mailto:<?php echo esc_attr( $m( 'email' ) ); ?>"><?php echo esc_html( $m( 'email' ) ); ?></a><?php echo $m( 'phone' ) ? '<br><a href="' . esc_attr( bc_tel( $m( 'phone' ) ) ) . '">' . esc_html( $m( 'phone' ) ) . '</a>' : ''; ?></p>
				<?php if ( $m( 'message' ) ) : ?>
					<blockquote><?php echo nl2br( esc_html( $m( 'message' ) ) ); ?></blockquote>
				<?php endif; ?>
			</div>
			<div class="bc-app-side">
				<?php if ( $m( 'resume_file' ) ) : ?>
					<a class="bc-btn bc-btn--ghost" href="<?php echo esc_url( bc_resume_url( $a->ID ) ); ?>">Download resume</a>
				<?php endif; ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="bc-inline">
					<input type="hidden" name="action" value="bc_app_status">
					<input type="hidden" name="app_id" value="<?php echo (int) $a->ID; ?>">
					<?php wp_nonce_field( 'bc_app_' . $a->ID, '_bcnonce' ); ?>
					<select name="status" onchange="this.form.submit()" aria-label="Applicant status">
						<?php foreach ( $statuses as $k => $label ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $m( 'status' ), $k ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</form>
			</div>
		</article>
		<?php
	}
	echo '</div>';
}

function bc_dash_profile( $branch_id ) {
	$b = get_post( $branch_id );
	?>
	<form class="bc-form bc-form--wide" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="bc_save_profile">
		<input type="hidden" name="branch" value="<?php echo (int) $branch_id; ?>">
		<?php wp_nonce_field( 'bc_save_profile', '_bcnonce' ); ?>
		<h2>Branch profile</h2>
		<div class="bc-logo-edit">
			<?php echo bc_branch_logo( $branch_id, 'lg' ); // phpcs:ignore ?>
			<div>
				<label>Logo <input type="file" name="logo" accept=".png,.jpg,.jpeg,.webp"></label>
				<small>PNG with a transparent background works best. Up to 2 MB.</small>
				<label class="bc-check"><input type="checkbox" name="logo_dark" value="1" <?php checked( bc_meta( $branch_id, 'logo_bg' ), 'dark' ); ?>> My logo is white or light, so show it on a dark tile</label>
				<?php if ( has_post_thumbnail( $branch_id ) ) : ?>
					<label class="bc-check"><input type="checkbox" name="remove_logo" value="1"> Remove current logo</label>
				<?php endif; ?>
			</div>
		</div>
		<div class="bc-grid-2">
			<label>Branch name shown on the site <input type="text" name="display_name" value="<?php echo esc_attr( $b->post_title ); ?>"></label>
			<label>Tagline <span class="bc-opt">optional</span><input type="text" name="tagline" maxlength="120" placeholder="e.g. Independent wealth management since 1998" value="<?php echo esc_attr( bc_meta( $branch_id, 'tagline' ) ); ?>"></label>
		</div>
		<div class="bc-grid-3">
			<label>Phone <input type="tel" name="phone" value="<?php echo esc_attr( bc_meta( $branch_id, 'phone' ) ); ?>"></label>
			<label>Hiring contact email <input type="email" name="email" placeholder="Where applications are sent" value="<?php echo esc_attr( bc_meta( $branch_id, 'email' ) ); ?>"></label>
			<label>Website <input type="url" name="website" placeholder="https://" value="<?php echo esc_attr( bc_meta( $branch_id, 'website' ) ); ?>"></label>
		</div>
		<div class="bc-grid-2">
			<label>Street address <input type="text" name="street" value="<?php echo esc_attr( bc_meta( $branch_id, 'street' ) ); ?>"></label>
			<label>ZIP <input type="text" name="zip" value="<?php echo esc_attr( bc_meta( $branch_id, 'zip' ) ); ?>"></label>
		</div>
		<fieldset class="bc-fieldset">
			<legend>Services offered <span class="bc-opt">shown as badges on your profile</span></legend>
			<?php echo bc_service_checkboxes( $branch_id ); // phpcs:ignore ?>
		</fieldset>
		<label>About the branch
			<textarea name="about" rows="8" placeholder="Who you are, who you serve, what it's like to work here…"><?php echo esc_textarea( $b->post_content ); ?></textarea>
		</label>
		<button class="bc-btn bc-btn--primary">Save profile</button>
	</form>
	<?php
}
