<?php
/**
 * Open your own branch at Arete (served at /open-a-branch/ by the plugin).
 */
get_header();
$stats    = bct_state_stats();
$total_b  = array_sum( wp_list_pluck( $stats, 'n' ) );
$all_ids  = get_posts( array( 'post_type' => 'bc_branch', 'posts_per_page' => -1, 'fields' => 'ids' ) );
$svc      = array_fill_keys( array_keys( bc_services() ), 0 );
foreach ( $all_ids as $bid ) {
	foreach ( bc_branch_services( $bid ) as $k ) {
		$svc[ $k ]++;
	}
}
$wall = array();
foreach ( get_posts( array( 'post_type' => 'bc_branch', 'posts_per_page' => -1, 'fields' => 'ids', 'orderby' => 'rand', 'meta_query' => array( array( 'key' => '_thumbnail_id', 'compare' => 'EXISTS' ) ) ) ) as $bid ) {
	$wall[ strtolower( get_the_title( $bid ) ) ] = $wall[ strtolower( get_the_title( $bid ) ) ] ?? $bid; // one tile per branch name
}
$wall = array_values( $wall );
$svc_line = array();
foreach ( bc_services() as $k => $label ) {
	if ( $svc[ $k ] ) {
		$svc_line[] = strtolower( $label ) . ' (' . $svc[ $k ] . ')';
	}
}
$steps = array(
	array( 'A first conversation', 'Tell us about your practice, your clients and what you want your own office to look like. It is confidential and there is no obligation.' ),
	array( 'Review your registrations and book', 'We go through your licenses, your current affiliation and the mix of brokerage, advisory, insurance and tax business you run.' ),
	array( 'Plan the move', 'Agree the timing, your office name and logo, and the steps for transitioning registrations and client accounts.' ),
	array( 'Open under your name', 'Your branch goes live with its own profile here, and you can post roles and start hiring from day one.' ),
);
?>
<section class="bct-page-head bct-page-head--open" style="--photo:url('<?php echo esc_url( bct_photo( 'office', 2000 ) ); ?>')">
	<div class="bct-wrap">
		<h1>Open your own branch at Arete</h1>
		<p class="bct-lede">Run your practice under your own name, with the business mix you choose, as part of a network of <?php echo (int) $total_b; ?> independent offices in <?php echo count( $stats ); ?> states.</p>
		<div class="bct-open-actions">
			<a class="bc-btn bc-btn--brass bc-btn--lg" href="#talk">Start a confidential conversation</a>
			<a class="bct-open-link" href="<?php echo esc_url( home_url( '/branches/' ) ); ?>">See the branches already open</a>
		</div>
	</div>
</section>

<section class="bct-section">
	<div class="bct-wrap bct-open-intro">
		<div class="bct-open-points">
			<h2>Your office, your name</h2>
			<dl>
				<div>
					<dt>Your own brand</dt>
					<dd>Many branches in the network operate under their own DBA name and logo. Clients see your firm; Arete stands behind it.</dd>
				</div>
				<div>
					<dt>The business mix you run</dt>
					<dd>Offer brokerage, advisory, insurance and tax in whatever combination fits your clients. Across the network today: <?php echo esc_html( implode( ', ', $svc_line ) ); ?> offices.</dd>
				</div>
				<div>
					<dt>Hiring built in</dt>
					<dd>Every branch gets a profile on this site and a Branch Portal login to post roles and read applications and resumes.</dd>
				</div>
			</dl>
		</div>
		<?php if ( $wall ) : ?>
			<div class="bct-open-wall">
				<div class="bct-wall-grid bct-wall-grid--2">
					<?php foreach ( array_slice( $wall, 0, 4 ) as $bid ) { bct_logo_tile( $bid ); } ?>
				</div>
				<p class="bct-open-caption">A few of the <?php echo (int) $total_b; ?> branches running under their own name.</p>
			</div>
		<?php endif; ?>
	</div>
</section>

<section class="bct-open-steps">
	<div class="bct-wrap">
		<h2>How opening a branch works</h2>
		<ol>
			<?php foreach ( $steps as $s ) : ?>
				<li><h3><?php echo esc_html( $s[0] ); ?></h3><p><?php echo esc_html( $s[1] ); ?></p></li>
			<?php endforeach; ?>
		</ol>
	</div>
</section>

<section class="bct-section bct-section--fog" id="talk">
	<div class="bct-wrap bct-two-col bct-open-talk">
		<div>
			<?php echo bc_flash(); // phpcs:ignore ?>
			<h2>Talk to Arete</h2>
			<p>Leave your details and someone from Arete will contact you directly. Your inquiry goes only to Arete and is not shared with any branch.</p>
			<p class="bct-muted">Only your name and email are required. Tell us as much or as little as you like about your practice.</p>
		</div>
		<form class="bc-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="bc_open_branch">
			<input type="hidden" name="ts" value="<?php echo esc_attr( time() ); ?>">
			<?php wp_nonce_field( 'bc_open_branch', '_bcnonce' ); ?>
			<div class="bc-hp" aria-hidden="true"><label>Website <input type="text" name="website_url" tabindex="-1" autocomplete="off"></label></div>
			<div class="bc-grid-2">
				<label>Full name <input type="text" name="name" required autocomplete="name"></label>
				<label>Email <input type="email" name="email" required autocomplete="email"></label>
			</div>
			<div class="bc-grid-2">
				<label>Phone <span class="bc-opt">optional</span> <input type="tel" name="phone" autocomplete="tel"></label>
				<label>City and state <span class="bc-opt">optional</span> <input type="text" name="location" autocomplete="address-level2"></label>
			</div>
			<div class="bc-grid-2">
				<label>Current firm <span class="bc-opt">optional</span> <input type="text" name="firm" autocomplete="organization"></label>
				<label>Book size <span class="bc-opt">optional</span>
					<select name="book"><option value="">Choose one</option><?php foreach ( bc_inquiry_book_sizes() as $o ) : ?><option><?php echo esc_html( $o ); ?></option><?php endforeach; ?></select>
				</label>
			</div>
			<fieldset class="bct-open-lic">
				<legend>Licenses and credentials <span class="bc-opt">optional</span></legend>
				<?php foreach ( bc_inquiry_licenses() as $l ) : ?>
					<label class="bc-check bc-check--inline"><input type="checkbox" name="licenses[]" value="<?php echo esc_attr( $l ); ?>"> <?php echo esc_html( $l ); ?></label>
				<?php endforeach; ?>
			</fieldset>
			<label>About your practice <span class="bc-opt">optional</span>
				<textarea name="message" rows="4"></textarea>
			</label>
			<button class="bc-btn bc-btn--primary" type="submit">Send my inquiry</button>
			<p class="bc-fine">Confidential. Goes only to Arete.</p>
		</form>
	</div>
</section>
<?php
get_footer();
