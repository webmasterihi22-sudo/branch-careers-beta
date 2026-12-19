<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
		add_theme_support( 'custom-logo', array( 'height' => 80, 'width' => 280, 'flex-width' => true, 'flex-height' => true ) );
		register_nav_menus( array( 'primary' => 'Primary' ) );
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style( 'bct-fonts', 'https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600&family=Newsreader:opsz,wght@6..72,400;6..72,500&display=swap', array(), null );
		wp_enqueue_style( 'bct', get_stylesheet_uri(), array( 'bct-fonts' ), (string) filemtime( get_stylesheet_directory() . '/style.css' ) );
	}
);

function bct_nav() {
	$items = array(
		home_url( '/jobs/' )     => 'Open roles',
		home_url( '/branches/' ) => 'Branches',
		home_url( '/open-a-branch/' ) => 'Open a branch',
	);
	foreach ( $items as $url => $label ) {
		$active = ( 'Open roles' === $label && ( is_post_type_archive( 'bc_job' ) || is_singular( 'bc_job' ) ) ) || ( 'Branches' === $label && ( is_post_type_archive( 'bc_branch' ) || is_singular( 'bc_branch' ) ) ) || ( 'Open a branch' === $label && function_exists( 'bc_is_open_branch' ) && bc_is_open_branch() );
		echo '<a class="' . ( $active ? 'is-active' : '' ) . '" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
	}
	echo '<a class="bct-nav-cta" href="' . esc_url( function_exists( 'bc_portal_url' ) ? bc_portal_url() : home_url( '/branch-portal/' ) ) . '">' . ( is_user_logged_in() ? 'Branch Portal' : 'Branch sign in' ) . '</a>';
}

function bct_state_select( $selected = '', $name = 'state', $all = 'All states' ) {
	echo '<select name="' . esc_attr( $name ) . '" aria-label="State"><option value="">' . esc_html( $all ) . '</option>';
	$used = array_unique( array_filter( array_map( function ( $id ) { return get_post_meta( $id, '_bc_state', true ); }, get_posts( array( 'post_type' => 'bc_branch', 'posts_per_page' => -1, 'fields' => 'ids' ) ) ) ) );
	sort( $used );
	foreach ( $used as $st ) {
		echo '<option value="' . esc_attr( $st ) . '" ' . selected( $selected, $st, false ) . '>' . esc_html( bc_states()[ $st ] ?? $st ) . '</option>';
	}
	echo '</select>';
}

/** One job row (ledger style), used on the home page, job board and branch profiles. */
function bct_job_row( $job_id, $show_branch = true ) {
	$branch = bc_job_branch_id( $job_id );
	$type   = bc_meta( $job_id, 'job_type' );
	$mode   = bc_meta( $job_id, 'work_mode' );
	?>
	<a class="bct-job<?php echo $show_branch ? '' : ' bct-job--compact'; ?>" href="<?php echo esc_url( get_permalink( $job_id ) ); ?>">
		<?php if ( $show_branch ) : ?>
			<?php echo bc_branch_logo( $branch, 'sm' ); // phpcs:ignore ?>
		<?php endif; ?>
		<span class="bct-job-main">
			<span class="bct-job-title"><?php echo esc_html( get_the_title( $job_id ) ); ?></span>
			<?php if ( $show_branch ) : ?>
				<span class="bct-job-sub"><?php echo esc_html( get_the_title( $branch ) ); ?></span>
			<?php endif; ?>
		</span>
		<span class="bct-job-place" data-kind="<?php echo esc_attr( ( $type || $mode ) ? ', ' . trim( strtolower( $type . ( $mode ? ', ' . $mode : '' ) ), ', ' ) : '' ); ?>"><?php echo esc_html( bc_branch_location( $branch ) ); ?></span>
		<span class="bct-job-kind"><?php echo esc_html( trim( $type . ( $mode ? ', ' . strtolower( $mode ) : '' ), ', ' ) ); ?></span>
		<span class="bct-job-date"><?php echo esc_html( human_time_diff( get_post_time( 'U', true, $job_id ) ) . ' ago' ); ?></span>
	</a>
	<?php
}

/** Branch tile for the directory and home page. */
function bct_branch_card( $branch_id ) {
	$open = (int) get_post_meta( $branch_id, '_bc_open_jobs', true );
	$svc  = array_map( function ( $k ) { return bc_services()[ $k ]; }, bc_branch_services( $branch_id ) );
	?>
	<a class="bct-branch<?php echo $open ? ' is-hiring' : ''; ?><?php echo 'dark' === bc_meta( $branch_id, 'logo_bg' ) ? ' is-dark-logo' : ''; ?>" href="<?php echo esc_url( get_permalink( $branch_id ) ); ?>">
		<span class="bct-branch-logo"><?php echo bc_branch_logo( $branch_id, 'lg' ); // phpcs:ignore ?></span>
		<span class="bct-branch-name"><?php echo esc_html( get_the_title( $branch_id ) ); ?></span>
		<span class="bct-branch-loc"><?php echo esc_html( bc_branch_location( $branch_id ) ); ?></span>
		<?php if ( $svc ) : ?>
			<span class="bct-branch-svc"><?php echo esc_html( implode( ', ', $svc ) ); ?></span>
		<?php endif; ?>
		<?php if ( $open ) : ?>
			<span class="bct-hiring"><?php echo esc_html( $open . ' open ' . ( 1 === $open ? 'role' : 'roles' ) ); ?></span>
		<?php endif; ?>
	</a>
	<?php
}

/** Branch count and hiring flag per state, for the tile map. */
function bct_state_stats() {
	$out = array();
	foreach ( get_posts( array( 'post_type' => 'bc_branch', 'posts_per_page' => -1, 'fields' => 'ids' ) ) as $id ) {
		$st = get_post_meta( $id, '_bc_state', true );
		if ( ! $st ) {
			continue;
		}
		$out[ $st ] = $out[ $st ] ?? array( 'n' => 0, 'hiring' => 0 );
		$out[ $st ]['n']++;
		if ( (int) get_post_meta( $id, '_bc_open_jobs', true ) > 0 ) {
			$out[ $st ]['hiring']++;
		}
	}
	return $out;
}

/** United States as a tile grid: one square per state, roughly in place. Links to the directory filtered by state. */
function bct_state_map() {
	$grid  = array(
		'AK' => array( 0, 0 ), 'ME' => array( 10, 0 ),
		'VT' => array( 9, 1 ), 'NH' => array( 10, 1 ),
		'WA' => array( 0, 2 ), 'ID' => array( 1, 2 ), 'MT' => array( 2, 2 ), 'ND' => array( 3, 2 ), 'MN' => array( 4, 2 ), 'IL' => array( 5, 2 ), 'WI' => array( 6, 2 ), 'MI' => array( 7, 2 ), 'NY' => array( 8, 2 ), 'RI' => array( 9, 2 ), 'MA' => array( 10, 2 ),
		'OR' => array( 0, 3 ), 'NV' => array( 1, 3 ), 'WY' => array( 2, 3 ), 'SD' => array( 3, 3 ), 'IA' => array( 4, 3 ), 'IN' => array( 5, 3 ), 'OH' => array( 6, 3 ), 'PA' => array( 7, 3 ), 'NJ' => array( 8, 3 ), 'CT' => array( 9, 3 ),
		'CA' => array( 0, 4 ), 'UT' => array( 1, 4 ), 'CO' => array( 2, 4 ), 'NE' => array( 3, 4 ), 'MO' => array( 4, 4 ), 'KY' => array( 5, 4 ), 'WV' => array( 6, 4 ), 'VA' => array( 7, 4 ), 'MD' => array( 8, 4 ), 'DE' => array( 9, 4 ),
		'AZ' => array( 1, 5 ), 'NM' => array( 2, 5 ), 'KS' => array( 3, 5 ), 'AR' => array( 4, 5 ), 'TN' => array( 5, 5 ), 'NC' => array( 6, 5 ), 'SC' => array( 7, 5 ), 'DC' => array( 8, 5 ),
		'OK' => array( 3, 6 ), 'LA' => array( 4, 6 ), 'MS' => array( 5, 6 ), 'AL' => array( 6, 6 ), 'GA' => array( 7, 6 ),
		'HI' => array( 0, 7 ), 'TX' => array( 3, 7 ), 'FL' => array( 8, 7 ),
	);
	$stats = bct_state_stats();
	echo '<div class="bct-map-grid" role="list" aria-label="Branches by state">';
	foreach ( $grid as $st => $pos ) {
		$n      = $stats[ $st ]['n'] ?? 0;
		$hiring = $stats[ $st ]['hiring'] ?? 0;
		$level  = $n >= 7 ? 4 : ( $n >= 4 ? 3 : ( $n >= 2 ? 2 : ( $n ? 1 : 0 ) ) );
		$style  = sprintf( 'grid-column:%d;grid-row:%d;--i:%d', $pos[0] + 1, $pos[1] + 1, $pos[0] );
		$name   = bc_states()[ $st ] ?? $st;
		if ( $n ) {
			$label = $name . ': ' . $n . ' ' . ( 1 === $n ? 'branch' : 'branches' ) . ( $hiring ? ', hiring now' : '' );
			printf( '<a role="listitem" class="bct-tile l%d%s" style="%s" href="%s" aria-label="%s" title="%s">%s</a>', (int) $level, $hiring ? ' is-hiring' : '', esc_attr( $style ), esc_url( add_query_arg( 'state', $st, home_url( '/branches/' ) ) ), esc_attr( $label ), esc_attr( $label ), esc_html( $st ) );
		} else {
			printf( '<span role="listitem" class="bct-tile l0" style="%s" aria-label="%s">%s</span>', esc_attr( $style ), esc_attr( $name . ': no branches' ), esc_html( $st ) );
		}
	}
	echo '</div>';
}

/* Keep the hero copy editable from Branches → Settings, with sensible defaults. */
function bct_opt( $key, $default ) {
	$v = get_option( $key );
	return $v ? $v : $default;
}

/** Stock photography (Unsplash, free license), served from Unsplash's image CDN at the width asked for. */
function bct_photo( $key, $w = 1600 ) {
	$ids = array(
		'street' => 'photo-1761839259488-2bdeeae794f5', // small-town main street at dusk
		'desk'   => 'photo-1517048676732-d65bc937f952', // meeting at a wooden table
		'office' => 'photo-1704655295066-681e61ecca6b', // wood-panelled private office
		'shops'  => 'photo-1696699651613-b81a429a0fec', // storefront offices on a town street
	);
	return 'https://images.unsplash.com/' . $ids[ $key ] . '?auto=format&fit=crop&q=70&w=' . (int) $w;
}

/** Big logo tile for the home page logo wall. */
function bct_logo_tile( $branch_id ) {
	$open = (int) get_post_meta( $branch_id, '_bc_open_jobs', true );
	$dark = 'dark' === bc_meta( $branch_id, 'logo_bg' );
	?>
	<a class="bct-wall-tile<?php echo $dark ? ' is-dark' : ''; ?>" href="<?php echo esc_url( get_permalink( $branch_id ) ); ?>">
		<span class="bct-wall-logo"><?php echo bc_branch_logo( $branch_id, 'xl' ); // phpcs:ignore ?></span>
		<span class="bct-wall-meta">
			<span class="bct-wall-name"><?php echo esc_html( get_the_title( $branch_id ) ); ?></span>
			<span class="bct-wall-loc"><?php echo esc_html( bc_branch_location( $branch_id ) ); ?></span>
		</span>
		<?php if ( $open ) : ?>
			<span class="bct-hiring"><?php echo esc_html( $open . ' open ' . ( 1 === $open ? 'role' : 'roles' ) ); ?></span>
		<?php endif; ?>
	</a>
	<?php
}
