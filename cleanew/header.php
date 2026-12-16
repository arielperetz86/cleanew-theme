<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body>
<section class="header-area <?php if(is_front_page()): ?>home-headre-area<?php endif; ?>">
    <div class="container">
        <div class="header">
            <div class="header-left">
                <?php $phone_text_txt = get_field('phone_text', 'option'); ?>
                <?php $phone_number_txt = get_field('phone_number', 'option'); ?>
                <p class="phonetxt"><?php echo $phone_text_txt; ?></p>
                <div class="contactno-area">
                  
                    <div id="myPhone" class="contactno">
                        <a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', (string) $phone_number_txt ) ); ?>"><?php echo $phone_number_txt; ?></a>
                    </div>
                </div>
            </div>
            <div class="header-right">
                <div class="logo">
                    <?php $logo_url = get_field('logo', 'option'); ?>
                    <?php if($logo_url != ''): ?>
                    <a href="<?php bloginfo('url'); ?>/"><img src="<?php echo esc_url( $logo_url ); ?>" alt="נקי כמו חדש - חברת ניקיון"<?php echo cn_img_dims( $logo_url ); ?> fetchpriority="high"></a>
                    <?php else: ?>
                    <a href="<?php bloginfo('url'); ?>/"><img src="<?php bloginfo('template_directory'); ?>/images/logo.png" alt="נקי כמו חדש - חברת ניקיון" width="600" height="151"></a>
                    <?php endif; ?>
                </div>
                <div class="menuicon">
                    <img src="<?php bloginfo('template_directory'); ?>/images/menu-icon.webp" alt="תפריט" width="40" height="34" role="button" tabindex="0">
                </div>
            </div>
        </div>
        <div class="navigation">
            <?php wp_nav_menu( array( 'theme_location'=> 'primary' ) ); ?>
        </div>
    </div>
</section>
<section class="floatingnav">
    <div class="mobilemenuheader">
        <div class="mobilelogo">
            <img src="<?php bloginfo('template_directory'); ?>/images/logo-mobile.webp" alt="נקי כמו חדש" width="547" height="151" loading="lazy" decoding="async">
        </div>
        <div class="closemenu">
            <img src="<?php bloginfo('template_directory'); ?>/images/menu-close-icon.webp" alt="סגירת התפריט" width="19" height="25" role="button" tabindex="0" loading="lazy">
        </div>
    </div>
    <div class="menubox">
        <?php wp_nav_menu( array( 'menu_class' => 'sm sm-blue', 'menu_id' =>'main-menu' , 'theme_location'=> 'primary' ) ); ?>
    </div>
</section>



