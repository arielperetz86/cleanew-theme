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
<div class="ub">
	<div class="wrap ub__in">
		<ul class="ub__facts">
			<li><?php echo cn_v2_svg( 'pin' ); // phpcs:ignore ?>שירות בכל הארץ</li>
			<li><?php echo cn_v2_svg( 'team' ); // phpcs:ignore ?>צוות מקצועי ומנוסה</li>
			<li><?php echo cn_v2_svg( 'star' ); // phpcs:ignore ?><?php echo esc_html( cn_v2_rate() ); ?> בגוגל</li>
		</ul>
		<div class="ub__act">
			<a class="ub__wa" href="<?php echo esc_url( CN_WA_URL ); ?>" target="_blank" rel="noopener"><?php echo cn_v2_svg( 'wa' ); // phpcs:ignore ?><span>ייעוץ והצעת מחיר בוואטסאפ</span></a>
			<a class="ub__tel" href="tel:<?php echo esc_attr( CN_PHONE_TEL ); ?>"><?php echo cn_v2_svg( 'phone' ); // phpcs:ignore ?><b><?php echo esc_html( CN_PHONE_TXT ); ?></b></a>
			<a class="ub__order" href="<?php echo esc_url( get_permalink( 21 ) ); ?>"><?php echo cn_v2_svg( 'calendar' ); // phpcs:ignore ?>הזמנת ניקיון</a>
		</div>
	</div>
</div>
<header class="hd">
	<div class="wrap hd__in">
		<a class="hd__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="נקי כמו חדש, לדף הבית">
			<img src="<?php echo esc_url( get_template_directory_uri() . '/images/logo-mobile.webp' ); ?>" alt="נקי כמו חדש - חברת ניקיון" width="547" height="151" fetchpriority="high">
		</a>
		<nav class="hd__nav" id="v2nav" aria-label="תפריט ראשי">
			<div class="hd__navtop"><b>תפריט</b><button class="hd__x" type="button" data-nav-close aria-label="סגירת התפריט"><?php echo cn_v2_svg( 'close' ); // phpcs:ignore ?></button></div>
			<?php add_filter( 'wp_nav_menu_objects', 'cn_v2_group_menu', 10, 2 ); ?>
			<?php wp_nav_menu( array( 'theme_location' => 'primary', 'container' => false, 'menu_class' => 'menu', 'fallback_cb' => false, 'depth' => 4 ) ); ?>
			<?php remove_filter( 'wp_nav_menu_objects', 'cn_v2_group_menu', 10 ); ?>
			<div class="hd__navcta"><?php cn_v2_ctas(); ?></div>
		</nav>
		<div class="hd__act">
			<a class="btn btn--mint hd__quote" href="<?php echo esc_url( CN_WA_URL ); ?>" target="_blank" rel="noopener"><span>קבלו הצעת מחיר</span><?php echo cn_v2_svg( 'arrow' ); // phpcs:ignore ?></a>
			<a class="hd__tel" href="tel:<?php echo esc_attr( CN_PHONE_TEL ); ?>" aria-label="חיוג <?php echo esc_attr( CN_PHONE_TXT ); ?>"><?php echo cn_v2_svg( 'phone' ); // phpcs:ignore ?></a>
			<button class="hd__burger" type="button" aria-controls="v2nav" aria-expanded="false" aria-label="פתיחת התפריט"><?php echo cn_v2_svg( 'menu' ); // phpcs:ignore ?></button>
		</div>
	</div>
</header>
<main id="main">
