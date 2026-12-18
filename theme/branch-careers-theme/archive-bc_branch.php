<?php
get_header();
$state  = isset( $_GET['state'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_GET['state'] ) ) ) : '';
$hiring = ! empty( $_GET['hiring'] );
$svc    = isset( $_GET['service'] ) ? sanitize_key( wp_unslash( $_GET['service'] ) ) : '';
global $wp_query;
$groups = array();
while ( have_posts() ) {
	the_post();
	$groups[ bc_meta( get_the_ID(), 'state' ) ][] = get_the_ID();
}
uksort( $groups, function ( $a, $b ) { return strcmp( bc_states()[ $a ] ?? $a, bc_states()[ $b ] ?? $b ); } );
$found = (int) $wp_query->found_posts;
?>
<section class="bct-page-head">
	<div class="bct-wrap">
		<h1>Branches</h1>
		<p class="bct-lede">Independent offices across the country. Open one to see who they are, where they are and what they're hiring for.</p>
		<form class="bct-filters" method="get">
			<?php bct_state_select( $state ); ?>
			<select name="service" aria-label="Service">
				<option value="">All services</option>
				<?php foreach ( bc_services() as $k => $label ) : ?>
					<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $svc, $k ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<label class="bct-toggle"><input type="checkbox" name="hiring" value="1" <?php checked( $hiring ); ?>> Hiring now</label>
			<button class="bc-btn bc-btn--primary">Show branches</button>
			<?php if ( $state || $hiring || $svc ) : ?>
				<a class="bct-clear" href="<?php echo esc_url( home_url( '/branches/' ) ); ?>">Clear filters</a>
			<?php endif; ?>
		</form>
	</div>
</section>
<section class="bct-section bct-section--flush">
	<div class="bct-wrap">
		<p class="bct-count"><?php echo esc_html( $found . ' ' . ( 1 === $found ? 'branch' : 'branches' ) . ( count( $groups ) > 1 ? ' in ' . count( $groups ) . ' states' : '' ) ); ?></p>
		<?php if ( $groups ) : ?>
			<?php foreach ( $groups as $st => $ids ) : ?>
				<section class="bct-state" id="state-<?php echo esc_attr( strtolower( $st ) ); ?>">
					<h2 class="bct-state-head"><?php echo esc_html( bc_states()[ $st ] ?? $st ); ?> <span><?php echo esc_html( count( $ids ) . ' ' . ( 1 === count( $ids ) ? 'branch' : 'branches' ) ); ?></span></h2>
					<div class="bct-branch-grid">
						<?php foreach ( $ids as $bid ) { bct_branch_card( $bid ); } ?>
					</div>
				</section>
			<?php endforeach; ?>
		<?php else : ?>
			<div class="bc-empty"><h3>No branches match these filters</h3><p><a href="<?php echo esc_url( home_url( '/branches/' ) ); ?>">Clear filters</a> to see every branch.</p></div>
		<?php endif; ?>
	</div>
</section>
<?php
get_footer();
