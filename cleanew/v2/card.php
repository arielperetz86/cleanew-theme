<?php defined( 'ABSPATH' ) || exit; ?>
<article class="post-card">
	<a class="post-card__img" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
		<?php if ( has_post_thumbnail() ) : ?>
			<?php the_post_thumbnail( 'medium_large', array( 'loading' => 'lazy', 'alt' => '' ) ); ?>
		<?php else : ?>
			<img src="<?php echo esc_url( get_template_directory_uri() . '/images/blog-thumb-01.jpg' ); ?>" alt="" loading="lazy" width="400" height="265">
		<?php endif; ?>
	</a>
	<div class="post-card__b">
		<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
		<p><?php echo esc_html( wp_trim_words( get_the_excerpt(), 20, '…' ) ); ?></p>
		<a class="more" href="<?php the_permalink(); ?>">קראו עוד <?php echo cn_v2_svg( 'arrow' ); // phpcs:ignore ?></a>
	</div>
</article>
