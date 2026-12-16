<?php
/*
Template Name: Home Page
*/
?>
<?php get_header(); ?>
<section class="home-top-area">
    <div class="container">
        <div class="home-top-info">
            <?php $top_info_txt = get_field('top_info'); ?>
            <?php $top_form_title_txt = get_field('top_form_title'); ?>
            <?php $top_form_code_txt = get_field('top_form_code'); ?>
            <?php echo $top_info_txt; ?>
            <div class="home-top-form-area">
                <h4><?php echo $top_form_title_txt; ?></h4>
                <div class="home-top-form">
                    <?php echo $top_form_code_txt; ?>
                </div>
            </div>
        </div>
    </div>
</section>
<section class="services-area">
    <div class="container">
        <?php $service_heading_txt = get_field('service_heading'); ?>
        <div id="servico"><?php echo $service_heading_txt; ?></div>
        <div class="services-row">
            <?php if( have_rows('our_services') ): ?>
            <?php while ( have_rows('our_services') ) : the_row(); ?>
            <?php $service_icon_url = get_sub_field('service_icon'); ?>
            <?php $service_title_txt = get_sub_field('service_title'); ?>
            <?php $service_link_url = get_sub_field('service_link'); ?>
            <div class="service-item">
                <div class="service-icon">
                    <a href="<?php echo esc_url( $service_link_url ); ?>"><img src="<?php echo esc_url( $service_icon_url ); ?>" alt="<?php echo esc_attr( wp_strip_all_tags( $service_title_txt ) ); ?>"></a>
                </div>
                <div id="servicosmall"><a href="<?php echo $service_link_url; ?>"><?php echo $service_title_txt; ?></a></div>
            </div>
            <?php endwhile; ?>
            <?php endif; ?>
            <?php wp_reset_query(); ?>
        </div>
    </div>
</section>
<section class="why-us-area">
    <div class="container">
        <?php $why_us_title_txt = get_field('why_us_title'); ?>
        <?php $why_us_content_txt = get_field('why_us_content'); ?>
        <?php $why_us_picture_url = get_field('why_us_picture'); ?>
        <div class="why-us-info">
            <div class="why-us-right">
                <div class="why-us-content">
                    <h2><?php echo $why_us_title_txt; ?></h2>
                    <?php echo $why_us_content_txt; ?>
                </div>
            </div>
            <div class="why-us-left">
                <div class="why-us-pic">
                    <img src="<?php echo $why_us_picture_url; ?>" alt="">
                </div>
            </div>
        </div>
    </div>
</section>
<section class="featured-area">
    <div class="container">
        <div class="featured-row">
            <?php if( have_rows('featured_list') ): ?>
            <?php while ( have_rows('featured_list') ) : the_row(); ?>
            <?php $feature_icon_url = get_sub_field('feature_icon'); ?>
            <?php $feature_title_txt = get_sub_field('feature_title'); ?>
            <?php $feature_info_txt = get_sub_field('feature_info'); ?>
            <div class="featured-item">
                <div class="featured-item-inner">
                    <div class="featured-icon">
                        <img src="<?php echo $feature_icon_url; ?>" alt="">
                    </div>
                    <p><?php echo $feature_title_txt; ?></p>
                    <p><?php echo $feature_info_txt; ?></p>
                </div>
            </div>
            <?php endwhile; ?>
            <?php endif; ?>
            <?php wp_reset_query(); ?>
        </div>
    </div>
</section>
<?php if ( function_exists( 'cn_pv' ) && cn_pv() ) : ?>
<section class="cn-gr-area">
    <div class="container">
        <div class="cn-gr-area__title"><span><?php echo esc_html( wp_strip_all_tags( get_field( 'testimonial_sub_title' ) ) ); ?></span><strong><?php echo esc_html( wp_strip_all_tags( get_field( 'testimonial_title' ) ) ); ?></strong></div>
        <?php echo cn_reviews_roller(); // phpcs:ignore ?>
    </div>
</section>
<?php else : ?>
<section class="home-testimonial-area">
    <div class="container">
        <div class="home-testimonial-box">
            <div class="testimonial-box-right">
                <?php $testimonial_title_txt = get_field('testimonial_title'); ?>
                <?php $testimonial_sub_title_txt = get_field('testimonial_sub_title'); ?>
                <div class="home-testimonial-title">
                    <div id="titloo"><?php echo $testimonial_sub_title_txt; ?></div>
                    <div id="titloobelow"><?php echo $testimonial_title_txt; ?></div>
                </div>
            </div>
            <div class="testimonial-box-left">
                <?php if( have_rows('testimonial', 34) ): ?>
                <div class="home-testimonial">
                    <div id="sidebar-owl-demo" class="owl-carousel">
                        <?php while ( have_rows('testimonial', 34) ) : the_row(); ?>
                        <?php $author_picture_url = get_sub_field('author_picture'); ?>
                        <?php $author_name_txt = get_sub_field('author_name'); ?>
                        <?php $author_feedback_txt = get_sub_field('author_feedback'); ?>
                        <?php 
                            $params = array('width' => 150, 'height' => 150);
                            $author_pic_url = bfi_thumb($author_picture_url, $params);
                        ?>
                        <div class="item">
                            <div class="testimonial-item">
                                <div class="testimonial-author-pic">
                                    <img src="<?php echo $author_pic_url; ?>" alt="">
                                </div>
                                <div class="testimonial-feedback">
                                    <?php echo $author_feedback_txt; ?>
                                </div>
                                <div id="titlooname"><?php echo $author_name_txt; ?></div> 
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                </div>
                <?php endif; ?>
                <?php wp_reset_query(); ?>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>
<section class="bottom-content-area">
    <div class="container">
        <?php if( have_rows('bottom_content_list') ): ?>
        <?php $i=0; ?>
        <?php while ( have_rows('bottom_content_list') ) : the_row(); ?>
        <?php $i++; ?>
        <?php $bottom_content_picture_url = get_sub_field('bottom_content_picture'); ?>
        <?php $bottom_content_info_txt = get_sub_field('bottom_content_info'); ?>
        <?php 
        if($i % 2 == 0) {
            $left = 'left';
            $right = 'right';
        }
        else{
            $left = '';
            $right = '';
        }
        ?>
        <div class="bottom-content-list">
            <div class="content-list-left <?php echo $right; ?>">
                <div class="content-pic">
                    <img src="<?php echo $bottom_content_picture_url; ?>" alt="">
                </div>
            </div>
            <div class="content-list-right <?php echo $left; ?>">
                <div class="bottom-content-info">
                    <?php echo $bottom_content_info_txt; ?>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
        <?php endif; ?>
        <?php wp_reset_query(); ?>
    </div>
</section>
<section class="blog-area">
    <div class="container">
        <?php $blog_heading_txt = get_field('blog_heading');?>
        <div id="blogo"><?php echo $blog_heading_txt; ?></div>
        <div class="blog-row">
            <?php query_posts('showposts=3&order=DESC'); ?>	
            <?php if (have_posts()) : ?>
			<?php while (have_posts()) : the_post(); ?>
            <?php 
			$thumbnail = get_the_post_thumbnail_url(get_the_ID(),'full');
			$params = array('width' => 400, 'height' => 265);
			$thumb_pic_url = bfi_thumb($thumbnail, $params);
			?>
            <div class="blog-item">
                <div class="blog-item-box">
                    <div class="blog-thumbnail">
                        <?php if($thumbnail != ''): ?>
                        <a href="<?php the_permalink(); ?>"><img src="<?php echo $thumb_pic_url; ?>" alt="<?php the_title(); ?>" /></a>
                        <?php else: ?>
                        <a href="<?php the_permalink(); ?>"><img src="<?php bloginfo( 'template_directory' ); ?>/images/blog-thumb-01.jpg" alt="<?php the_title(); ?>" /></a>
                        <?php endif; ?>
                    </div>
                    <div class="blog-info">
                        <div id="blogoname"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></div>
                        <p><?php excerpt('20'); ?></p>
                    </div>
                    <div class="read-more">
                        <a href="<?php the_permalink(); ?>">קרא עוד</a>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
			<?php else : ?>
            <?php endif; ?>
            <?php wp_reset_query(); ?>
        </div>
    </div>
</section>
<?php get_footer(); ?>
