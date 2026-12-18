<?php
get_header();
$hiring   = bc_hiring_branch_ids( 12 );
$latest   = get_posts( bc_open_jobs_query_args( 0, 8 ) );
$stats    = bct_state_stats();
$total_b  = array_sum( wp_list_pluck( $stats, 'n' ) );
$total_j  = count( get_posts( array_merge( bc_open_jobs_query_args(), array( 'fields' => 'ids' ) ) ) );
$wall     = $hiring ? $hiring : get_posts( array( 'post_type' => 'bc_branch', 'posts_per_page' => 12, 'fields' => 'ids', 'orderby' => 'rand' ) );
$title    = get_option( 'bc_hero_title' );
?>
<section class="bct-hero">
	<div class="bct-wrap bct-hero-inner">
		<div class="bct-hero-copy">
			<h1><?php echo esc_html( $title ? $title : sprintf( 'Careers at %d independent advisory offices.', $total_b ) ); ?></h1>
			<p class="bct-lede"><?php echo esc_html( bct_opt( 'bc_hero_text', 'Advisor, associate, client service and operations roles at branches across ' . count( $stats ) . ' states. See who is hiring, get to know each office, and apply to the branch directly.' ) ); ?></p>
			<form class="bct-search" action="<?php echo esc_url( home_url( '/jobs/' ) ); ?>" method="get" role="search">
				<label class="screen-reader-text" for="q">Search roles</label>
				<input id="q" type="search" name="q" placeholder="Role or keyword">
				<?php bct_state_select( '', 'state', 'Any state' ); ?>
				<button class="bc-btn bc-btn--primary" type="submit">Search roles</button>
			</form>
			<p class="bct-hero-note">
				<a href="<?php echo esc_url( home_url( '/jobs/' ) ); ?>"><?php echo esc_html( $total_j . ' open ' . ( 1 === $total_j ? 'role' : 'roles' ) ); ?></a>
				right now, or <a href="<?php echo esc_url( home_url( '/branches/' ) ); ?>">browse all <?php echo (int) $total_b; ?> branches</a>.
			</p>
		</div>
		<figure class="bct-map">
			<?php bct_state_map(); ?>
			<figcaption class="bct-map-key">
				<span class="bct-key-item"><span class="bct-key-scale" aria-hidden="true"><i class="l1"></i><i class="l2"></i><i class="l3"></i><i class="l4"></i></span>More branches</span>
				<span class="bct-key-item"><span class="bct-key-hiring" aria-hidden="true"></span>Hiring now</span>
				<span class="bct-key-item bct-key-hint">Pick a state to see its offices</span>
			</figcaption>
		</figure>
	</div>
</section>

<section class="bct-section">
	<div class="bct-wrap">
		<div class="bct-section-head">
			<h2>Latest openings</h2>
			<a class="bct-more" href="<?php echo esc_url( home_url( '/jobs/' ) ); ?>">All open roles</a>
		</div>
		<?php if ( $latest ) : ?>
			<div class="bct-job-list">
				<?php foreach ( $latest as $j ) { bct_job_row( $j->ID ); } ?>
			</div>
		<?php else : ?>
			<div class="bc-empty"><h3>No roles posted yet</h3><p>Branches are setting up their profiles. Browse the directory and introduce yourself to an office near you.</p></div>
		<?php endif; ?>
	</div>
</section>

<section class="bct-section bct-section--fog">
	<div class="bct-wrap">
		<div class="bct-section-head">
			<h2><?php echo $hiring ? 'Branches hiring now' : 'Meet the branches'; ?></h2>
			<a class="bct-more" href="<?php echo esc_url( home_url( '/branches/' . ( $hiring ? '?hiring=1' : '' ) ) ); ?>"><?php echo $hiring ? 'All hiring branches' : 'Full directory'; ?></a>
		</div>
		<div class="bct-branch-grid">
			<?php foreach ( $wall as $bid ) { bct_branch_card( $bid ); } ?>
		</div>
	</div>
</section>

<section class="bct-band">
	<div class="bct-wrap bct-band-inner">
		<div>
			<h2>Hiring at your branch?</h2>
			<p>Post a role, keep your profile and logo current, and read every application and resume in one place.</p>
		</div>
		<a class="bc-btn bc-btn--light bc-btn--lg" href="<?php echo esc_url( bc_portal_url() ); ?>">Open the Branch Portal</a>
	</div>
</section>
<?php
get_footer();
