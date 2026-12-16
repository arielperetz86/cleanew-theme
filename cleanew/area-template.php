<?php
/*
Template Name: Area Page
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
        <div class="content-left">
            <div class="area-content">
                <div class="area-row">
                    <?php if( have_rows('area_list') ): ?>
                    <?php while ( have_rows('area_list') ) : the_row(); ?>
                    <?php $area_picture_url = get_sub_field('area_picture'); ?>
                    <?php $area_name_txt = get_sub_field('area_name'); ?>
					 <?php $area_link_txt = get_sub_field('area_link'); ?>

                    <div class="area-item">
						<a href="<?php echo $area_link_txt; ?>">
                        <div class="area-icon-holder">
                            <img src="<?php echo $area_picture_url; ?>" alt="">
                        </div>
                        <h4><?php echo $area_name_txt; ?></h4>
						</a></div>
                    <?php endwhile; ?>
                    <?php endif; ?>
                    <?php wp_reset_query(); ?>
                </div>
            </div>
        </div>
        <div class="content-right">
            <?php get_sidebar(); ?>
        </div>
    </div>
</section>
<?php get_footer(); ?>
