<?php defined( 'ABSPATH' ) || exit; ?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#0f2742">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<a class="skip" href="#main">דילוג לתוכן</a>
<header class="hd">
	<div class="wrap hd__in">
		<a class="hd__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="נקי כמו חדש, לדף הבית">
			<?php $cn_logo = get_field( 'logo', 'option' ); ?>
			<img src="<?php echo esc_url( $cn_logo ? $cn_logo : get_template_directory_uri() . '/images/logo.png' ); ?>" alt="נקי כמו חדש - חברת ניקיון" width="600" height="151" fetchpriority="high">
		</a>
		<nav class="hd__nav" id="v2nav" aria-label="תפריט ראשי">
			<div class="hd__navtop"><b>תפריט</b><button class="hd__x" type="button" data-nav-close aria-label="סגירת התפריט"><?php echo cn_v2_svg( 'close' ); // phpcs:ignore ?></button></div>
			<?php wp_nav_menu( array( 'theme_location' => 'primary', 'container' => false, 'menu_class' => 'menu', 'fallback_cb' => false, 'depth' => 3 ) ); ?>
			<div class="hd__navcta"><?php cn_v2_ctas(); ?></div>
		</nav>
		<div class="hd__act">
			<a class="pill pill--wa" href="<?php echo esc_url( CN_WA_URL ); ?>" target="_blank" rel="noopener"><?php echo cn_v2_svg( 'wa' ); // phpcs:ignore ?><span>וואטסאפ מהיר</span></a>
			<a class="hd__tel" href="tel:<?php echo esc_attr( CN_PHONE_TEL ); ?>"><?php echo cn_v2_svg( 'phone' ); // phpcs:ignore ?><span><b><?php echo esc_html( CN_PHONE_TXT ); ?></b><small>ייעוץ והצעת מחיר</small></span></a>
			<button class="hd__burger" type="button" aria-controls="v2nav" aria-expanded="false" aria-label="פתיחת התפריט"><?php echo cn_v2_svg( 'menu' ); // phpcs:ignore ?></button>
		</div>
	</div>
</header>
<main id="main">
