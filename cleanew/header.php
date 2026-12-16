<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="profile" href="http://gmpg.org/xfn/11">
	<link rel="pingback" href="<?php bloginfo( 'pingback_url' ); ?>">
    <link href="<?php bloginfo( 'template_directory' ); ?>/images/favicon.png" rel="shortcut icon" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Heebo:wght@100;300;400;500;600;700;800;900&display=swap" rel="stylesheet">
	<?php wp_head(); ?>
    <!-- HTML5 Shim and Respond.js IE8 support of HTML5 elements and media queries -->
    <!-- WARNING: Respond.js doesn't work if you view the page via file:// -->
    <!--[if lt IE 9]>
        <script src="https://oss.maxcdn.com/libs/html5shiv/3.7.0/html5shiv.js"></script>
        <script src="https://oss.maxcdn.com/libs/respond.js/1.4.2/respond.min.js"></script>
    <![endif]-->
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
                        <a href="tel:<?php echo $phone_number_txt; ?>"><?php echo $phone_number_txt; ?></a>
                    </div>
                </div>
            </div>
            <div class="header-right">
                <div class="logo">
                    <?php $logo_url = get_field('logo', 'option'); ?>
                    <?php if($logo_url != ''): ?>
                    <a href="<?php bloginfo('url'); ?>/"><img src="<?php echo $logo_url; ?>" alt=""></a>
                    <?php else: ?>
                    <a href="<?php bloginfo('url'); ?>/"><img src="<?php bloginfo('template_directory'); ?>/images/logo.png" alt=""></a>
                    <?php endif; ?>
                </div>
                <div class="menuicon">
                    <img src="<?php bloginfo('template_directory'); ?>/images/menu-icon.png" alt="">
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
            <img src="<?php bloginfo('template_directory'); ?>/images/logo-mobile.png" alt="">
        </div>
        <div class="closemenu">
            <img src="<?php bloginfo('template_directory'); ?>/images/menu-close-icon.png" alt="">
        </div>
    </div>
    <div class="menubox">
        <?php wp_nav_menu( array( 'menu_class' => 'sm sm-blue', 'menu_id' =>'main-menu' , 'theme_location'=> 'primary' ) ); ?>
    </div>
</section>



