<?php
get_header();
$hiring  = bc_hiring_branch_ids( 12 );
$latest  = get_posts( bc_open_jobs_query_args( 0, 6 ) );
$stats   = bct_state_stats();
$total_b = array_sum( wp_list_pluck( $stats, 'n' ) );
$total_j = count( get_posts( array_merge( bc_open_jobs_query_args(), array( 'fields' => 'ids' ) ) ) );
$with_logo = get_posts( array( 'post_type' => 'bc_branch', 'posts_per_page' => 12, 'fields' => 'ids', 'orderby' => 'rand', 'meta_query' => array( array( 'key' => '_thumbnail_id', 'compare' => 'EXISTS' ) ) ) );
$wall    = array_slice( array_values( array_unique( array_merge( $hiring, $with_logo ) ) ), 0, 8 );
$title   = get_option( 'bc_hero_title' );
$roles   = array(
	'Financial advisor'  => 'advisor',
	'Associate advisor'  => 'associate',
	'Client service'     => 'client service',
	'Operations'         => 'operations',
	'Tax and planning'   => 'tax',
	'Internships'        => 'intern',
);
?>
<section class="bct-photohero" style="--photo:url('<?php echo esc_url( bct_photo( 'street', 2000 ) ); ?>')">
	<div class="bct-wrap bct-photohero-inner">
		<h1><?php echo esc_html( $title ? $title : sprintf( 'Careers at %d independent advisory offices.', $total_b ) ); ?></h1>
		<p class="bct-photohero-lede"><?php echo esc_html( bct_opt( 'bc_hero_text', 'Advisor, associate, client service and operations roles at branches across ' . count( $stats ) . ' states. See who is hiring, get to know each office, and apply to the branch directly.' ) ); ?></p>
		<form class="bct-search bct-search--hero" action="<?php echo esc_url( home_url( '/jobs/' ) ); ?>" method="get" role="search">
			<label class="screen-reader-text" for="q">Search roles</label>
			<input id="q" type="search" name="q" placeholder="Role or keyword">
			<?php bct_state_select( '', 'state', 'Any state' ); ?>
			<button class="bc-btn bc-btn--brass" type="submit">Search roles</button>
		</form>
		<p class="bct-photohero-note">
			<a href="<?php echo esc_url( home_url( '/jobs/' ) ); ?>"><?php echo esc_html( $total_j . ' open ' . ( 1 === $total_j ? 'role' : 'roles' ) ); ?></a> right now, or
			<a href="<?php echo esc_url( home_url( '/branches/' ) ); ?>">browse all <?php echo (int) $total_b; ?> branches</a>.
		</p>
	</div>
</section>

<section class="bct-wall">
	<div class="bct-wrap">
		<div class="bct-section-head">
			<h2><?php echo $hiring ? 'Branches hiring right now' : 'Meet the branches'; ?></h2>
			<a class="bct-more" href="<?php echo esc_url( home_url( '/branches/' ) ); ?>">See all <?php echo (int) $total_b; ?> branches</a>
		</div>
		<div class="bct-wall-grid">
			<?php foreach ( $wall as $bid ) { bct_logo_tile( $bid ); } ?>
		</div>
	</div>
</section>

<section class="bct-ownband">
	<div class="bct-wrap bct-ownband-inner">
		<div>
			<h2>Open your own branch at Arete</h2>
			<p>Run your practice under your own name, with the brokerage, advisory, insurance and tax mix you choose. <?php echo (int) $total_b; ?> offices already do.</p>
		</div>
		<a class="bc-btn bc-btn--brass bc-btn--lg" href="<?php echo esc_url( home_url( '/open-a-branch/' ) ); ?>">How opening a branch works</a>
	</div>
</section>

<section class="bct-section bct-section--fog">
	<div class="bct-wrap">
		<div class="bct-section-head">
			<h2>Latest openings</h2>
			<a class="bct-more" href="<?php echo esc_url( home_url( '/jobs/' ) ); ?>">All open roles</a>
		</div>
		<?php if ( $latest ) : ?>
			<div class="bct-job-list bct-job-list--cards">
				<?php foreach ( $latest as $j ) { bct_job_row( $j->ID ); } ?>
			</div>
		<?php else : ?>
			<div class="bc-empty"><h3>No roles posted yet</h3><p>Branches are setting up their profiles. Browse the directory and introduce yourself to an office near you.</p></div>
		<?php endif; ?>
	</div>
</section>

<section class="bct-mapband">
	<div class="bct-wrap bct-mapband-inner">
		<div class="bct-mapband-copy">
			<h2>Find an office near you</h2>
			<p>Branches in <?php echo (int) count( $stats ); ?> states, from storefront practices to multi-advisor firms. Pick a state to see its offices, their services and who is hiring.</p>
			<div class="bct-map-key">
				<span class="bct-key-item"><span class="bct-key-scale" aria-hidden="true"><i class="l1"></i><i class="l2"></i><i class="l3"></i><i class="l4"></i></span>More branches</span>
				<span class="bct-key-item"><span class="bct-key-hiring" aria-hidden="true"></span>Hiring now</span>
			</div>
		</div>
		<figure class="bct-map"><?php bct_state_map(); ?></figure>
	</div>
</section>

<section class="bct-split">
	<div class="bct-split-photo" style="--photo:url('<?php echo esc_url( bct_photo( 'desk', 1400 ) ); ?>')" role="img" aria-label="Colleagues working through notes at a wooden table"></div>
	<div class="bct-split-copy">
		<h2>Work where the client relationship lives</h2>
		<p>Branch offices are small teams. You work next to the advisors who run the practice, learn from every client meeting, and your work is seen. Many roles grow into advising.</p>
		<ul class="bct-roles">
			<?php foreach ( $roles as $label => $q ) : ?>
				<li><a href="<?php echo esc_url( add_query_arg( 'q', $q, home_url( '/jobs/' ) ) ); ?>"><?php echo esc_html( $label ); ?></a></li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>

<section class="bct-cta" style="--photo:url('<?php echo esc_url( bct_photo( 'office', 2000 ) ); ?>')">
	<div class="bct-wrap bct-cta-inner">
		<h2>Hiring at your branch?</h2>
		<p>Post a role, keep your profile and logo current, and read every application and resume in one place.</p>
		<a class="bc-btn bc-btn--brass bc-btn--lg" href="<?php echo esc_url( bc_portal_url() ); ?>">Open the Branch Portal</a>
	</div>
</section>
<?php
get_footer();
