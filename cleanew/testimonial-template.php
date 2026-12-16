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
        <?php if ( function_exists( 'cn_pv' ) && cn_pv() ) { echo cn_reviews_roller(); } // phpcs:ignore ?>
        <div class="recommends-row">
            <?php if( have_rows('testimonial') ): ?>
            <?php while ( have_rows('testimonial') ) : the_row(); ?>
            <?php $author_picture_url = get_sub_field('author_picture'); ?>
            <?php $author_name_txt = get_sub_field('author_name'); ?>
            <?php $author_feedback_txt = get_sub_field('author_feedback'); ?>
            <?php 
                    $params = array('width' => 115, 'height' => 115);
                    $author_pic_url = bfi_thumb($author_picture_url, $params);
            ?>
            <div class="recommend-item">
                <div class="recommend-feedback">
                    <?php echo $author_feedback_txt; ?>
                </div>
                <div class="recommend-author">
                    <img src="<?php echo $author_pic_url; ?>" alt="">
                    <h4><?php echo $author_name_txt; ?></h4>
                </div>
            </div>
            <?php endwhile; ?>
            <?php endif; ?>
            <?php wp_reset_query(); ?>
        </div>
    </div>
</section>
<?php get_footer(); ?>
