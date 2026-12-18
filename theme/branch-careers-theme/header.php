<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="screen-reader-text" href="#main">Skip to content</a>
<header class="bct-header">
	<div class="bct-wrap bct-header-inner">
		<a class="bct-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>, Arete Wealth">
			<img class="bct-brand-mark" src="<?php echo esc_url( get_theme_file_uri( 'assets/arete-wealth-logo.png' ) ); ?>" alt="Arete Wealth" width="600" height="260">
			<span class="bct-brand-text"><?php bloginfo( 'name' ); ?></span>
		</a>
		<nav class="bct-nav" aria-label="Main"><?php bct_nav(); ?></nav>
	</div>
</header>
<main id="main" class="bct-main">
