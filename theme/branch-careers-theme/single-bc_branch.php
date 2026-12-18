<?php
get_header();
the_post();
$id      = get_the_ID();
$jobs    = bc_branch_open_jobs( $id );
$phone   = bc_meta( $id, 'phone' );
$site    = bc_meta( $id, 'website' );
$addr    = bc_branch_address_lines( $id );
$tagline = bc_meta( $id, 'tagline' );
?>
<section class="bct-profile-head">
	<div class="bct-wrap bct-profile-head-inner">
		<div class="bct-profile-logo"><?php echo bc_branch_logo( $id, 'xl' ); // phpcs:ignore ?></div>
		<div class="bct-profile-id">
			<p class="bct-crumb"><a href="<?php echo esc_url( home_url( '/branches/' ) ); ?>">Branches</a> / <a href="<?php echo esc_url( add_query_arg( 'state', bc_meta( $id, 'state' ), home_url( '/branches/' ) ) ); ?>"><?php echo esc_html( bc_states()[ bc_meta( $id, 'state' ) ] ?? bc_meta( $id, 'state' ) ); ?></a></p>
			<h1><?php the_title(); ?></h1>
			<p class="bct-lede"><?php echo esc_html( $tagline ? $tagline : bc_branch_location( $id ) ); ?></p>
			<?php echo bc_service_badges( $id ); // phpcs:ignore ?>
			<div class="bct-profile-actions">
				<?php if ( $jobs ) : ?>
					<a class="bc-btn bc-btn--primary" href="#roles"><?php echo esc_html( count( $jobs ) . ' open ' . ( 1 === count( $jobs ) ? 'role' : 'roles' ) ); ?></a>
				<?php endif; ?>
				<a class="bc-btn bc-btn--ghost" href="#contact">Contact this branch</a>
			</div>
		</div>
	</div>
</section>

<?php echo bc_flash(); // phpcs:ignore ?>

<section class="bct-section">
	<div class="bct-wrap bct-two-col">
		<div class="bct-col-main">
			<h2>About</h2>
			<div class="bct-prose">
				<?php
				if ( trim( get_the_content() ) ) {
					the_content();
				} else {
					echo '<p>' . esc_html( get_the_title() ) . ' is a branch office in ' . esc_html( bc_branch_location( $id ) ) . '. Reach out using the form on this page to learn about career opportunities.</p>';
				}
				?>
			</div>

			<h2 id="roles">Open roles</h2>
			<?php if ( $jobs ) : ?>
				<div class="bct-job-list">
					<?php foreach ( $jobs as $j ) { bct_job_row( $j->ID, false ); } ?>
				</div>
			<?php else : ?>
				<div class="bc-empty bc-empty--left"><h3>No openings posted right now</h3><p>You can still introduce yourself and send your resume. The branch keeps it on file.</p></div>
			<?php endif; ?>

			<h2 id="contact">Introduce yourself</h2>
			<p class="bct-muted">Send a note and your resume straight to <?php the_title(); ?>.</p>
			<?php echo bc_application_form( array( 'kind' => 'contact', 'branch_id' => $id ) ); // phpcs:ignore ?>
		</div>

		<aside class="bct-col-side">
			<div class="bc-card bc-card--pad bct-info">
				<h3>Visit or call</h3>
				<?php if ( $addr ) : ?>
					<div class="bct-info-row"><span class="bct-ico">Address</span><address><?php echo implode( '<br>', array_map( 'esc_html', $addr ) ); // phpcs:ignore ?><br><a href="<?php echo esc_url( bc_map_url( $id ) ); ?>" target="_blank" rel="noopener">Get directions</a></address></div>
				<?php endif; ?>
				<?php if ( $phone ) : ?>
					<div class="bct-info-row"><span class="bct-ico">Phone</span><a href="<?php echo esc_attr( bc_tel( $phone ) ); ?>"><?php echo esc_html( $phone ); ?></a></div>
				<?php endif; ?>
				<?php if ( $site ) : ?>
					<div class="bct-info-row"><span class="bct-ico">Website</span><a href="<?php echo esc_url( $site ); ?>" target="_blank" rel="noopener"><?php echo esc_html( preg_replace( '#^https?://(www\.)?#', '', untrailingslashit( $site ) ) ); ?></a></div>
				<?php endif; ?>
				<?php if ( bc_meta( $id, 'dba' ) && bc_meta( $id, 'dba' ) !== get_the_title() ) : ?>
					<div class="bct-info-row"><span class="bct-ico">Trades as</span><span><?php echo esc_html( bc_meta( $id, 'dba' ) ); ?></span></div>
				<?php endif; ?>
			</div>
			<?php if ( $addr ) : ?>
				<div class="bct-map">
					<iframe title="Map of <?php echo esc_attr( get_the_title() ); ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" src="<?php echo esc_url( 'https://www.google.com/maps?output=embed&q=' . rawurlencode( implode( ', ', $addr ) ) ); ?>"></iframe>
				</div>
			<?php endif; ?>
		</aside>
	</div>
</section>
<?php
get_footer();
