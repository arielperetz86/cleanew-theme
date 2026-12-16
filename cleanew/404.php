<?php get_header(); ?>
<section class="cumbtrail-area">
    <div class="top-spray-pic">
        <img src="<?php bloginfo('template_directory'); ?>/images/inner-page-spray-pic.png" alt="">
    </div>
    <div class="container">
        <div class="cumbtrail-info">
            <h1>404 Error !</h1>
            <?php
                if ( function_exists('yoast_breadcrumb') ) {
                    yoast_breadcrumb( '<p id="breadcrumbs">','</p>' );
                }
            ?>
        </div>
    </div>
</section>
<section class="main-content">
    <div class="container">
        <div class="content-left">
            <div class="content-box">
                <div class="page-content">
                    <h1>404 Error !</h1>
                    <h2>OOPS! Page Not Found!</h2>
                    <p>We can't seem to find what you're looking for...</p>
                    <p>It's possible that the page you requested has been removed or the path might have been modified. Feel free to browse our navigation menu, and if you still can't seem to find what you're looking for, please don't hesitate to get in touch with us.</p>
                </div>
            </div>
        </div>
        <div class="content-right">
            <?php get_sidebar(); ?>
        </div>
    </div>
</section>
<?php get_footer(); ?>





























