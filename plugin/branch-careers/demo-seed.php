<?php
/**
 * LOCAL PREVIEW ONLY: sample jobs and one demo branch-manager login so the site can be clicked through.
 * Every sample is tagged _bc_demo = 1. Delete this file before going live.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function bc_demo_seed( $password ) {
	$find = function ( $title, $city ) {
		$ids = get_posts(
			array(
				'post_type'      => 'bc_branch',
				'title'          => $title,
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_query'     => array( array( 'key' => '_bc_city', 'value' => $city ) ),
			)
		);
		return $ids ? (int) $ids[0] : 0;
	};
	$jobs = array(
		array( 'Fincadia', 'Melville', 'Client Service Associate', 'Client Service Associate', 'Full-time', 'On-site', '$55,000–$65,000 + bonus', 'SIE preferred' ),
		array( 'Fincadia', 'Melville', 'Associate Financial Advisor', 'Associate Advisor', 'Full-time', 'Hybrid', '$70,000–$90,000 + production', 'Series 7, 66' ),
		array( 'Fincadia', 'New York', 'Operations Specialist', 'Operations', 'Full-time', 'On-site', '', 'Series 99 a plus' ),
		array( 'Crux Wealth Advisors', 'Long Beach', 'Financial Advisor', 'Financial Advisor', 'Full-time', 'Hybrid', 'Competitive payout', 'Series 7, 66' ),
		array( 'Insight Wealth Group', 'West Des Moines', 'Tax & Planning Associate', 'Associate Advisor', 'Full-time', 'On-site', '', 'CPA or EA a plus' ),
		array( 'HudsonPoint Capital', 'Jersey City', 'Summer Analyst Intern', 'Internship', 'Internship', 'On-site', '$25/hr', '' ),
		array( 'Anchored Wealth Advisors', 'Ponte Vedra Beach', 'Client Relationship Manager', 'Client Service Associate', 'Full-time', 'On-site', '', 'Series 7 preferred' ),
		array( 'PFS Wealth Management', 'Schaumburg', 'Marketing Coordinator', 'Marketing', 'Part-time', 'Hybrid', '', '' ),
	);
	$body = "<p>We're a growing independent branch looking for someone who cares about clients and details.</p>\n<h3>What you'll do</h3>\n<ul><li>Support advisors and clients day to day</li><li>Prepare meeting materials and paperwork</li><li>Keep client records accurate and current</li></ul>\n<h3>What we're looking for</h3>\n<ul><li>2+ years in financial services or a client-facing role</li><li>Clear writer and organized</li><li>Licensing as listed, or willingness to obtain</li></ul>";
	foreach ( $jobs as $i => $j ) {
		$b = $find( $j[0], $j[1] );
		if ( ! $b ) {
			continue;
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'bc_job',
				'post_status'  => 'publish',
				'post_title'   => $j[2],
				'post_content' => $body,
				'post_date'    => gmdate( 'Y-m-d H:i:s', time() - $i * 86400 * 2 ),
			)
		);
		foreach ( array( 'branch_id' => $b, 'state' => bc_meta( $b, 'state' ), 'city' => bc_meta( $b, 'city' ), 'category' => $j[3], 'job_type' => $j[4], 'work_mode' => $j[5], 'comp' => $j[6], 'licenses' => $j[7], 'demo' => '1' ) as $k => $v ) {
			update_post_meta( $id, '_bc_' . $k, $v );
		}
		bc_refresh_open_jobs( $b );
	}
	$melville = $find( 'Fincadia', 'Melville' );
	$uid      = wp_insert_user(
		array(
			'user_login'   => 'demo-branch@example.test',
			'user_email'   => 'demo-branch@example.test',
			'display_name' => 'Demo Branch Manager',
			'user_pass'    => $password,
			'role'         => 'bc_branch_manager',
		)
	);
	if ( ! is_wp_error( $uid ) ) {
		update_user_meta( $uid, '_bc_branch_id', $melville );
		update_user_meta( $uid, '_bc_demo', '1' );
	}
	update_post_meta( $melville, '_bc_tagline', 'Wealth management, tax and insurance under one roof' );
	wp_update_post(
		array(
			'ID'           => $melville,
			'post_content' => '<p>Our Melville office serves individuals, families and business owners across Long Island with investment management, tax planning and insurance. We work as one team, and we invest in training and licensing for everyone who joins us.</p>',
		)
	);
	flush_rewrite_rules();
}
