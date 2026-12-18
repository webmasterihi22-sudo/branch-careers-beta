<?php
get_header();
the_post();
$id     = get_the_ID();
$branch = bc_job_branch_id( $id );
$closed = '1' === bc_meta( $id, 'closed' );
$facts  = array_filter(
	array(
		'Location'   => bc_branch_location( $branch ),
		'Type'       => bc_meta( $id, 'job_type' ),
		'Setting'    => bc_meta( $id, 'work_mode' ),
		'Category'   => bc_meta( $id, 'category' ),
		'Pay'        => bc_meta( $id, 'comp' ),
		'Licenses'   => bc_meta( $id, 'licenses' ),
	)
);
?>
<section class="bct-page-head bct-page-head--job">
	<div class="bct-wrap">
		<a class="bct-job-branch" href="<?php echo esc_url( get_permalink( $branch ) ); ?>">
			<?php echo bc_branch_logo( $branch, 'md' ); // phpcs:ignore ?>
			<span><strong><?php echo esc_html( get_the_title( $branch ) ); ?></strong><br><span class="bct-muted"><?php echo esc_html( bc_branch_location( $branch ) ); ?></span></span>
		</a>
		<h1><?php the_title(); ?></h1>
		<p class="bct-muted">Posted <?php echo esc_html( get_the_date() ); ?></p>
		<?php if ( ! $closed ) : ?>
			<a class="bc-btn bc-btn--primary" href="#apply">Apply now</a>
		<?php endif; ?>
	</div>
</section>

<?php echo bc_flash(); // phpcs:ignore ?>

<section class="bct-section">
	<div class="bct-wrap bct-two-col">
		<div class="bct-col-main">
			<?php if ( $closed ) : ?>
				<div class="bc-flash bc-flash--err">This position is closed and no longer accepting applications.</div>
			<?php endif; ?>
			<div class="bct-prose"><?php the_content(); ?></div>
			<?php if ( ! $closed ) : ?>
				<h2 id="apply">Apply for this role</h2>
				<?php echo bc_application_form( array( 'kind' => 'apply', 'job_id' => $id ) ); // phpcs:ignore ?>
			<?php endif; ?>
		</div>
		<aside class="bct-col-side">
			<div class="bc-card bc-card--pad">
				<h3>Role details</h3>
				<dl class="bct-facts">
					<?php foreach ( $facts as $k => $v ) : ?>
						<div><dt><?php echo esc_html( $k ); ?></dt><dd><?php echo esc_html( $v ); ?></dd></div>
					<?php endforeach; ?>
				</dl>
			</div>
			<div class="bc-card bc-card--pad">
				<h3>About the branch</h3>
				<p><?php echo esc_html( wp_trim_words( wp_strip_all_tags( get_post_field( 'post_content', $branch ) ), 40 ) ? wp_trim_words( wp_strip_all_tags( get_post_field( 'post_content', $branch ) ), 40 ) : get_the_title( $branch ) . ' in ' . bc_branch_location( $branch ) . '.' ); ?></p>
				<?php if ( bc_meta( $branch, 'phone' ) ) : ?>
					<p><a href="<?php echo esc_attr( bc_tel( bc_meta( $branch, 'phone' ) ) ); ?>"><?php echo esc_html( bc_meta( $branch, 'phone' ) ); ?></a></p>
				<?php endif; ?>
				<a class="bct-more" href="<?php echo esc_url( get_permalink( $branch ) ); ?>">View branch profile</a>
			</div>
		</aside>
	</div>
</section>
<?php
get_footer();
