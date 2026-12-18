<?php
get_header();
?>
<?php $bct_portal = is_singular() && has_shortcode( (string) get_post_field( 'post_content', get_queried_object_id() ), 'bc_dashboard' ); ?>
<section class="bct-section<?php echo $bct_portal ? ' bct-section--portal' : ''; ?>">
	<div class="bct-wrap<?php echo $bct_portal ? '' : ' bct-narrow'; ?>">
		<?php if ( have_posts() ) : ?>
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<article <?php post_class(); ?>>
					<?php if ( ! has_shortcode( get_the_content(), 'bc_dashboard' ) ) : ?>
						<h1><?php the_title(); ?></h1>
					<?php endif; ?>
					<div class="bct-prose"><?php the_content(); ?></div>
				</article>
			<?php endwhile; ?>
		<?php else : ?>
			<h1>Not found</h1>
			<p>That page doesn't exist. <a href="<?php echo esc_url( home_url( '/' ) ); ?>">Go home</a>.</p>
		<?php endif; ?>
	</div>
</section>
<?php
get_footer();
