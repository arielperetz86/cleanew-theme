<div class="sidebar-area">
    <div class="widget-box">
        <?php $sidebar_form_heading_txt = get_field('sidebar_form_heading', 'option'); ?>
        <?php $sidebar_form_number_txt = get_field('sidebar_form_number', 'option'); ?>
        <?php $sidebar_contact_form_txt = get_field('sidebar_contact_form', 'option'); ?>
        <div class="widget-title">
            <div id="formwidgettitle"><?php echo $sidebar_form_heading_txt; ?></div>
            <p><?php echo $sidebar_form_number_txt; ?></p>
        </div>
        <div class="widget-content">
            <?php echo $sidebar_contact_form_txt; ?>
        </div>
    </div>
    <?php if( have_rows('testimonial', 34) ): ?>
    <div class="widget-box">
        <div class="widget-title">
            <div id="widgettitle">לקוחות ממליצים</div>
        </div>
        <div class="widget-content">
            <div class="sidebar-testimonial-area">
                <div id="sidebar-owl-demo" class="owl-carousel">
                    <?php while ( have_rows('testimonial', 34) ) : the_row(); ?>
                    <?php $author_picture_url = get_sub_field('author_picture'); ?>
                    <?php $author_name_txt = get_sub_field('author_name'); ?>
                    <?php $author_feedback_txt = get_sub_field('author_feedback'); ?>
                    <?php 
                        $params = array('width' => 115, 'height' => 115);
                        $author_pic_url = bfi_thumb($author_picture_url, $params);
                    ?>
                    <div class="item">
                        <div class="sidebar-testimonial-item">
                            <div class="sidebar-testimonial-feedback">
                                <?php echo $author_feedback_txt; ?>
                            </div>
                            <div class="sidebar-author-pic">
                                <img src="<?php echo $author_pic_url; ?>" alt="">
                            </div>
                            <div id="slidotestname"><?php echo $author_name_txt; ?></div> 
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
	    <div class="widget-box">
        <div class="widget-title">
            <div id="widgettitle">חוות דעת</div>
        </div>
        <div class="widget-content">
            <div class="sidebar-testimonial-area">
              <?php echo apply_shortcodes( '[google_reviews]' ); ?>
            </div>
        </div>
    </div>
    <?php wp_reset_query(); ?>
    <?php query_posts(array( 'post_type' => 'page', 'showposts' => 5, 'orderby' => 'modified', 'order'  => 'DESC')); ?>
    <?php if (have_posts()) : ?>
    <div class="widget-box">
        <div class="widget-title">
            <div id="widgettitle">חדש באתר</div>
        </div>
        <div class="widget-content">
            <?php while (have_posts()) : the_post(); ?>
            <div class="latest-update-list">
                <div id="latestupdate"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></div>
                <p>עודכן ב <?php the_modified_date('d/m/y'); ?> <?php the_modified_date('g:i'); ?></p>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
    <?php endif; ?>
    <?php wp_reset_query(); ?>
</div>
