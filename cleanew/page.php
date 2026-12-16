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
                    <div class="accordion-container" itemscope itemtype="https://schema.org/FAQPage">
                        <div id="faqs" class="accordion-content">
                            <?php while( have_rows('faq') ): the_row();
                            $faq_question_txt = get_sub_field('faq_question');
                            $faq_answer_txt = get_sub_field('faq_answer');
                            ?>
                            <div itemscope itemprop="mainEntity" itemtype="https://schema.org/Question">
                                <div class="faq-title" itemprop="name"><?php echo $faq_question_txt;?></div>
                                <div class="accordionanswer" itemscope itemprop="acceptedAnswer" itemtype="https://schema.org/Answer">
                                    <div itemprop="text"><?php echo $faq_answer_txt;?></div>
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
                                <a href="<?php the_permalink(); ?>"><img src="<?php echo $service_pic_url; ?>" alt=""></a>
                                <?php else: ?>
                                <a href="<?php the_permalink(); ?>"><img src="<?php bloginfo('template_directory'); ?>/images/pest-thumb-05.png" alt=""></a>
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
                                <a href="<?php the_permalink(); ?>"><img src="<?php echo $service_pic_url; ?>" alt=""></a>
                                <?php else: ?>
                                <a href="<?php the_permalink(); ?>"><img src="<?php bloginfo('template_directory'); ?>/images/pest-thumb-05.png" alt=""></a>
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
<?php $schema_name_txt = get_field('schema_name'); ?>
<?php $schema_description_txt = get_field('schema_description'); ?>
<?php $schema_total_time_txt = get_field('schema_total_time'); ?>
<?php if(($schema_name_txt != '') && ($schema_description_txt != '') && ($schema_total_time_txt != '')) : ?>
<script type="application/ld+json">
{
  "@context": "https://schema.org/", 
  "@type": "HowTo", 
  <?php if($schema_name_txt != ''): ?>
  "name": "<?php echo $schema_name_txt; ?>",
  <?php endif; ?>
  <?php if($schema_description_txt != ''): ?>
  "description": "<?php echo $schema_description_txt; ?>",
  <?php endif; ?>
  <?php if($schema_total_time_txt != ''): ?>
  "totalTime": "<?php echo $schema_total_time_txt; ?>",
  <?php endif; ?>
  <?php $count_supply_list = count(get_field('supply_list')); ?>
  <?php if( have_rows('supply_list') ): ?>
  <?php $i=0; ?>
  "supply": [
  <?php while( have_rows('supply_list') ): the_row(); ?>
  <?php 
  $i++;
  $supply_name_txt = get_sub_field('supply_name');
  ?>
  {
    "@type": "HowToSupply",
    "name": "<?php echo $supply_name_txt; ?>"
  }<?php if(($i > 0) && ($i < $count_supply_list)): ?>,<?php else: ?><?php endif; ?>
  <?php endwhile; ?>
  ],
  <?php endif; ?>
  <?php wp_reset_query(); ?>
  <?php $count_tool_list = count(get_field('tool_list')); ?>
  <?php if( have_rows('tool_list') ): ?>
  <?php $j=0; ?>
  "tool": [
  <?php while( have_rows('tool_list') ): the_row(); ?>
  <?php 
  $j++;
  $tool_name_txt = get_sub_field('tool_name');
  ?>
  {
    "@type": "HowToTool",
    "name": "<?php echo $tool_name_txt; ?>"
  }<?php if(($j > 0) && ($j < $count_tool_list)): ?>,<?php else: ?><?php endif; ?>
  <?php endwhile; ?>
  ],
  <?php endif; ?>
  <?php wp_reset_query(); ?>
  <?php $count_step_list = count(get_field('step_list')); ?>
  <?php if( have_rows('step_list') ): ?>
  <?php $m=0; ?>
  "step": [
  <?php while( have_rows('step_list') ): the_row(); ?>
  <?php 
  $m++;
  $step_text_txt = get_sub_field('step_text');
  $step_image_url = get_sub_field('step_image');
  $step_name_txt = get_sub_field('step_name');
  ?>
  {
    "@type": "HowToStep",
    "text": "<?php echo $step_text_txt; ?>",
    "image": "<?php echo $step_image_url; ?>",
    "name": "<?php echo $step_name_txt; ?>"
  }<?php if(($m > 0) && ($m < $count_step_list)): ?>,<?php else: ?><?php endif; ?>
  <?php endwhile; ?>
  ]
  <?php endif; ?>
  <?php wp_reset_query(); ?>    
}
</script>
<?php endif; ?>


<?php get_footer(); ?>