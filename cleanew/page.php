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
            <div class="content-box">
                <div class="page-content">
                    <?php if (have_posts()) : ?>
                    <?php while (have_posts()) : the_post(); ?>
                        <?php the_content(); ?>
                    <?php endwhile; ?>
                    <?php else : ?>	
                    <?php endif; ?>
                </div>
                <?php if( have_rows('faq') ): ?>
                <div class="faqarea">
                    <div class="accordion-container">
                        <div id="faqs" class="accordion-content">
                            <?php while( have_rows('faq') ): the_row();
                            $faq_question_txt = get_sub_field('faq_question');
                            $faq_answer_txt = get_sub_field('faq_answer');
                            ?>
                            <div>
                                <div class="faq-title"><?php echo $faq_question_txt;?></div>
                                <div class="accordionanswer">
                                    <div><?php echo $faq_answer_txt;?></div>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                <?php wp_reset_query(); ?>
                
                <?php
                $check_author = get_field('show_author_info'); 
                if ($check_author && in_array('yes', $check_author)) : 
                ?>
                <?php else: ?>
                <?php 
                $author_picture_url = get_field('author_picture', 'option'); 
                $params = array('width' => 190, 'height' => 190);
                $author_pic_path = bfi_thumb($author_picture_url, $params);
                ?>
                <?php $author_sub_heading_txt = get_field('author_sub_heading', 'option'); ?>
                <?php $author_name_txt = get_field('author_name', 'option'); ?>
                <?php $author_description_txt = get_field('author_description', 'option'); ?>
                <?php $author_job_position_txt = get_field('author_job_position', 'option'); ?>
                <div class="author-area">
                    <div class="author-right">
                        <div class="author-pic-holder">
                            <img src="<?php echo $author_pic_path; ?>" alt="">
                        </div>
                    </div>
                    <div class="author-left">
                        <div class="author-content">
                            <div class="author-title-box">
                                <span><?php echo $author_sub_heading_txt; ?></span>
                                <h3><?php echo $author_name_txt; ?></h3>
                            </div>
                            <?php echo $author_description_txt; ?>
                            <h4><?php echo $author_job_position_txt; ?></h4>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php $choose_cubes_objects = get_field('choose_cubes'); ?>
                <?php if($choose_cubes_objects):?>
                <div class="cube-row">
                    <?php foreach( $choose_cubes_objects as $post):?>
                    <?php setup_postdata($post); ?>
                    <?php
                    $thumbnail = get_the_post_thumbnail_url(get_the_ID(),'full');
                    echo $thumb_url;
                    $params = array('width' => 280, 'height' => 190);
                    $service_pic_url = bfi_thumb($thumbnail, $params);
                    ?>
                    <div class="cube-item">
                        <div class="cube-item-inner">
                            <div class="cube-thumb">
                                <?php if($thumbnail != ''): ?>
                                <a href="<?php the_permalink(); ?>"><img src="<?php echo $service_pic_url; ?>" alt="<?php the_title_attribute(); ?>"></a>
                                <?php else: ?>
                                <a href="<?php the_permalink(); ?>"><img src="<?php bloginfo('template_directory'); ?>/images/pest-thumb-05.png" alt="<?php the_title_attribute(); ?>"></a>
                                <?php endif; ?>
                            </div>
                            <h4><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h4>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <?php
				$check = get_field('show_default_cubes'); 
				if ($check && in_array('yes', $check)) : 
				?>
                <?php $choose_cubes_objects = get_field('choose_cubes', 'option'); ?>
                <?php if($choose_cubes_objects):?>
                <div class="cube-row">
                <?php foreach( $choose_cubes_objects as $post):?>
                    <?php setup_postdata($post); ?>
                    <?php
                    $thumbnail = get_the_post_thumbnail_url(get_the_ID(),'full');
                    echo $thumb_url;
                    $params = array('width' => 280, 'height' => 190);
                    $service_pic_url = bfi_thumb($thumbnail, $params);
                    ?>
                    <div class="cube-item">
                        <div class="cube-item-inner">
                            <div class="cube-thumb">
                                <?php if($thumbnail != ''): ?>
                                <a href="<?php the_permalink(); ?>"><img src="<?php echo $service_pic_url; ?>" alt="<?php the_title_attribute(); ?>"></a>
                                <?php else: ?>
                                <a href="<?php the_permalink(); ?>"><img src="<?php bloginfo('template_directory'); ?>/images/pest-thumb-05.png" alt="<?php the_title_attribute(); ?>"></a>
                                <?php endif; ?>
                            </div>
                            <h4><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h4>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                <?php endif; ?>
                <?php endif; ?>
                <?php wp_reset_postdata();?>
            </div>
        </div>
        <div class="content-right">
            <?php get_sidebar(); ?>
        </div>
    </div>
</section>
<?php get_footer(); ?>