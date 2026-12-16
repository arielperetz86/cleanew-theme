<?php
/*
Template Name: Testimonial Page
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
        <?php $testimonial_heading_txt = get_field('testimonial_heading'); ?>
        <?php $testimonial_sub_heading_txt = get_field('testimonial_sub_heading'); ?>
        <div class="recommended-heading">
            <h3><?php echo $testimonial_sub_heading_txt; ?></h3>
            <h2><?php echo $testimonial_heading_txt; ?></h2>
        </div>
        <?php echo cn_reviews_roller(); // phpcs:ignore ?>
    </div>
</section>
<?php get_footer(); ?>
