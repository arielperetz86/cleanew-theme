<?php
/*
Template Name: Contact Page
*/
?>
<?php get_header(); ?>
<section class="cumbtrail-area">
    <div class="top-spray-pic">
        <img src="<?php bloginfo('template_directory'); ?>/images/inner-page-spray-pic.png" alt="">
    </div>
    <div class="container">
        <div class="cumbtrail-info">
            <h1><?php the_title(); ?></h1>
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
        <div class="contact-area">
            <div class="contact-right">
                <div class="contact-page-info">
                    <div class="contact-arrow"><img src="<?php bloginfo('template_directory'); ?>/images/contact-arrow.png" alt=""></div>
                    <?php if (have_posts()) : ?>
                    <?php while (have_posts()) : the_post(); ?>
                        <?php the_content(); ?>
                    <?php endwhile; ?>
                    <?php else : ?>	
                    <?php endif; ?>
                </div>
            </div>
            <div class="contact-left">
                <?php $contact_form_code_txt = get_field('contact_form_code'); ?>
                <div class="contact-form-area">
                    <?php echo $contact_form_code_txt; ?>
                </div>
            </div>
            
        </div>
    </div>
</section>
<?php get_footer(); ?>
