<?php
/*
Template Name: Blog Page
*/
?>
<?php get_header(); ?>
<section class="cumbtrail-area">
    <div class="top-spray-pic">
        <img src="<?php bloginfo('template_directory'); ?>/images/inner-page-spray-pic.png" alt="">
    </div>
    <div class="container">
        <div class="cumbtrail-info">
            <h1>בלוג</h1>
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
        <div class="blog-heading">
            <h3>הכתבות הכי טובות שלנו</h3>
            <h2>ועכשיו גם אתם יכולים לקרוא</h2>
        </div>
        <div class="blog-row">
            <?php if (have_posts()) : ?>
			<?php while (have_posts()) : the_post(); ?>
            <?php 
			$thumbnail = get_the_post_thumbnail_url(get_the_ID(),'full');
			$params = array('width' => 400, 'height' => 265);
			$thumb_pic_url = bfi_thumb($thumbnail, $params);
			?>
            <div class="blog-list">
                <div class="blog-item-box">
                    <div class="blog-thumbnail">
                        <?php if($thumbnail != ''): ?>
                        <a href="<?php the_permalink(); ?>"><img src="<?php echo $thumb_pic_url; ?>" alt="<?php the_title(); ?>" /></a>
                        <?php else: ?>
                        <a href="<?php the_permalink(); ?>"><img src="<?php bloginfo( 'template_directory' ); ?>/images/blog-thumb-01.jpg" alt="<?php the_title(); ?>" /></a>
                        <?php endif; ?>
                    </div>
                    <div class="blog-info">
                        <h4><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h4>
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

