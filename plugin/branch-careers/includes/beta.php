<?php
/**
 * Beta mode: a site-wide password for visitors, a "sample listings" banner, and no search indexing.
 * Turned on by setting a beta password under Branches > Settings. Clear the password to go live.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function bc_beta_on() {
	return '' !== (string) get_option( 'bc_beta_password', '' );
}

function bc_beta_token() {
	return hash_hmac( 'sha256', (string) get_option( 'bc_beta_password', '' ), wp_salt( 'auth' ) );
}

/* Keep the beta out of search engines. */
add_filter( 'pre_option_blog_public', function ( $v ) { return bc_beta_on() ? '0' : $v; } );
add_filter(
	'wp_robots',
	function ( $robots ) {
		if ( bc_beta_on() ) {
			$robots['noindex']  = true;
			$robots['nofollow'] = true;
		}
		return $robots;
	}
);

/* Password gate for everyone, signed in or not: WordPress Playground signs every visitor in as an admin, so login can't be the test. */
add_action(
	'template_redirect',
	function () {
		if ( ! bc_beta_on() ) {
			return;
		}
		$cookie = isset( $_COOKIE['bc_beta'] ) ? sanitize_text_field( wp_unslash( $_COOKIE['bc_beta'] ) ) : '';
		if ( $cookie && hash_equals( bc_beta_token(), $cookie ) ) {
			return;
		}
		$error = false;
		if ( isset( $_POST['bc_beta_pw'] ) ) {
			$ok_nonce = isset( $_POST['_bcbeta'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_bcbeta'] ) ), 'bc_beta' );
			$pw       = (string) wp_unslash( $_POST['bc_beta_pw'] ); // phpcs:ignore -- compared, never stored or echoed
			if ( $ok_nonce && hash_equals( (string) get_option( 'bc_beta_password' ), $pw ) ) {
				setcookie( 'bc_beta', bc_beta_token(), array( 'expires' => time() + 30 * DAY_IN_SECONDS, 'path' => COOKIEPATH ? COOKIEPATH : '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) );
				wp_safe_redirect( remove_query_arg( 'bc_beta' ) );
				exit;
			}
			$error = true;
		}
		status_header( 401 );
		nocache_headers();
		bc_beta_gate_page( $error );
		exit;
	},
	0
);

function bc_beta_gate_page( $error ) {
	$name = get_bloginfo( 'name' );
	?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?php echo esc_html( $name ); ?> beta</title>
<style>
	body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #123b34; font: 16px/1.6 system-ui, -apple-system, "Segoe UI", sans-serif; color: #18211f; }
	main { width: min(420px, 100% - 2rem); background: #fff; border-radius: 6px; padding: 2.25rem; }
	h1 { font: 400 1.9rem/1.15 Georgia, serif; margin: 0 0 .4rem; color: #123b34; }
	p { margin: 0 0 1.4rem; color: #56635f; }
	label { display: block; font-weight: 500; font-size: .93rem; }
	input { display: block; width: 100%; box-sizing: border-box; margin-top: .4rem; font: inherit; padding: .75rem .85rem; border: 1px solid #d6deda; border-radius: 4px; }
	input:focus-visible { outline: 2px solid #a97c2f; border-color: #123b34; }
	button { margin-top: 1rem; width: 100%; font: 600 .95rem/1 inherit; padding: .95rem; background: #123b34; color: #fff; border: 0; border-radius: 4px; cursor: pointer; }
	button:hover { background: #0c2925; }
	.err { color: #a3261b; background: #fbecea; padding: .6rem .8rem; border-radius: 4px; margin-bottom: 1rem; }
	.signin { margin: 1.25rem 0 0; font-size: .88rem; }
	a { color: #123b34; }
</style>
</head>
<body>
<main>
	<h1><?php echo esc_html( $name ); ?></h1>
	<p>This beta is private. Enter the beta password to continue.</p>
	<?php if ( $error ) : ?><div class="err" role="alert">That password didn't match. Check it and try again.</div><?php endif; ?>
	<form method="post">
		<?php wp_nonce_field( 'bc_beta', '_bcbeta' ); ?>
		<label>Beta password <input type="password" name="bc_beta_pw" autocomplete="current-password" required autofocus></label>
		<button type="submit">Enter the beta</button>
	</form>
	<p class="signin">Have a branch login? <a href="<?php echo esc_url( wp_login_url( function_exists( 'bc_portal_url' ) ? bc_portal_url() : home_url( '/' ) ) ); ?>">Sign in</a>.</p>
</main>
</body>
</html>
	<?php
}

/* A thin banner so nobody mistakes sample listings for real openings. */
add_action(
	'wp_body_open',
	function () {
		if ( ! bc_beta_on() ) {
			return;
		}
		$text = get_option( 'bc_beta_banner', 'Beta preview. Job listings are samples for review, not real openings.' );
		echo '<div class="bc-beta-bar" role="note">' . esc_html( $text ) . '</div>';
	},
	1
);
add_action(
	'wp_head',
	function () {
		if ( bc_beta_on() ) {
			echo '<style>.bc-beta-bar{background:#a97c2f;color:#fff;text-align:center;font:500 .85rem/1.4 system-ui,sans-serif;padding:.45rem 1rem}</style>';
		}
	}
);

/* Keep the beta front end clean; wp-admin stays reachable at /wp-admin. */
add_filter( 'show_admin_bar', function ( $show ) { return bc_beta_on() ? false : $show; } );
