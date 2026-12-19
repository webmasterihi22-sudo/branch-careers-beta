</main>
<footer class="bct-footer">
	<div class="bct-wrap bct-footer-inner">
		<div>
			<p class="bct-footer-brand"><?php bloginfo( 'name' ); ?></p>
			<p class="bct-muted"><?php bloginfo( 'description' ); ?></p>
		</div>
		<nav class="bct-footer-nav" aria-label="Footer">
			<a href="<?php echo esc_url( home_url( '/jobs/' ) ); ?>">Open roles</a>
			<a href="<?php echo esc_url( home_url( '/branches/' ) ); ?>">Branches</a>
			<a href="<?php echo esc_url( home_url( '/open-a-branch/' ) ); ?>">Open a branch</a>
			<a href="<?php echo esc_url( bc_portal_url() ); ?>">For branches</a>
		</nav>
	</div>
	<?php $disc = get_option( 'bc_disclosure' ); ?>
	<?php if ( $disc ) : ?>
		<div class="bct-wrap bct-disclosure"><?php echo wp_kses_post( wpautop( $disc ) ); ?></div>
	<?php endif; ?>
	<div class="bct-wrap bct-copy">© <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?></div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
