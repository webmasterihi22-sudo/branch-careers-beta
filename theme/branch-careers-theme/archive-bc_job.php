<?php
get_header();
$q     = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
$state = isset( $_GET['state'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_GET['state'] ) ) ) : '';
$cat   = isset( $_GET['category'] ) ? sanitize_text_field( wp_unslash( $_GET['category'] ) ) : '';
$type  = isset( $_GET['type'] ) ? sanitize_text_field( wp_unslash( $_GET['type'] ) ) : '';
global $wp_query;
?>
<section class="bct-page-head">
	<div class="bct-wrap">
		<h1>Open roles</h1>
		<p class="bct-lede">Every opening posted by a branch in the network. Apply here and your application goes straight to the branch.</p>
		<form class="bct-filters bct-filters--jobs" method="get">
			<input type="search" name="q" value="<?php echo esc_attr( $q ); ?>" placeholder="Title or keyword" aria-label="Keyword">
			<?php bct_state_select( $state, 'state', 'Any location' ); ?>
			<select name="category" aria-label="Category"><option value="">Any category</option><?php foreach ( bc_job_categories() as $o ) : ?><option <?php selected( $cat, $o ); ?>><?php echo esc_html( $o ); ?></option><?php endforeach; ?></select>
			<select name="type" aria-label="Employment type"><option value="">Any type</option><?php foreach ( bc_job_types() as $o ) : ?><option <?php selected( $type, $o ); ?>><?php echo esc_html( $o ); ?></option><?php endforeach; ?></select>
			<button class="bc-btn bc-btn--primary">Search roles</button>
		</form>
	</div>
</section>
<section class="bct-section bct-section--flush">
	<div class="bct-wrap">
		<p class="bct-count"><?php echo (int) $wp_query->found_posts; ?> <?php echo 1 === (int) $wp_query->found_posts ? 'role' : 'roles'; ?></p>
		<?php if ( have_posts() ) : ?>
			<div class="bct-job-list">
				<?php
				while ( have_posts() ) {
					the_post();
					bct_job_row( get_the_ID() );
				}
				?>
			</div>
			<div class="bct-pager"><?php the_posts_pagination(); ?></div>
		<?php else : ?>
			<div class="bc-empty"><h3>No roles match those filters</h3><p>Try a wider search, or <a href="<?php echo esc_url( home_url( '/branches/' ) ); ?>">browse branches</a> and send your resume directly.</p></div>
		<?php endif; ?>
	</div>
</section>
<?php
get_footer();
