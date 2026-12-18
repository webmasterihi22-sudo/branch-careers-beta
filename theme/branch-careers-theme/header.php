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
		<a class="bct-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
			<?php if ( has_custom_logo() ) : ?>
				<?php echo wp_get_attachment_image( get_theme_mod( 'custom_logo' ), 'medium', false, array( 'class' => 'bct-brand-img' ) ); ?>
			<?php else : ?>
				<span class="bct-brand-text"><?php bloginfo( 'name' ); ?></span>
			<?php endif; ?>
		</a>
		<nav class="bct-nav" aria-label="Main"><?php bct_nav(); ?></nav>
	</div>
</header>
<main id="main" class="bct-main">
