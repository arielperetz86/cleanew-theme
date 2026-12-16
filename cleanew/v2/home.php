<?php
/**
 * v2 home. Every ACF field of the current home page is kept, in the new layout.
 */
defined( 'ABSPATH' ) || exit;
require CN_DIR . '/v2/header.php';
$cn_uri = get_template_directory_uri();
?>
<section class="hero hero--home">
	<picture class="hero__bg">
		<source media="(max-width:767px)" srcset="<?php echo esc_url( $cn_uri . '/images/mobile-image.webp' ); ?>">
		<img src="<?php echo esc_url( $cn_uri . '/images/home-top-area-bg.webp' ); ?>" alt="" width="1920" height="900" fetchpriority="high">
	</picture>
	<div class="wrap hero__in">
		<div class="hero__txt">
			<span class="eyebrow">נקי כמו חדש</span>
			<div class="hero__info"><?php echo get_field( 'top_info' ); // phpcs:ignore ?></div>
			<?php cn_v2_ctas( 'ctas--hero' ); ?>
		</div>
		<?php $cn_ft = get_field( 'top_form_code' ); ?>
		<?php if ( $cn_ft ) : ?>
		<div class="card hero__form">
			<h2 class="card__t"><?php echo wp_kses_post( get_field( 'top_form_title' ) ); ?></h2>
			<?php echo $cn_ft; // phpcs:ignore ?>
		</div>
		<?php endif; ?>
	</div>
</section>
<div class="wrap trust-wrap"><?php cn_v2_trust(); ?></div>

<section class="sec" id="services">
	<div class="wrap">
		<div class="sec__head"><span class="eyebrow">השירותים שלנו</span><div class="sec__title"><?php echo get_field( 'service_heading' ); // phpcs:ignore ?></div></div>
		<div class="svc-grid">
		<?php
		if ( have_rows( 'our_services' ) ) :
			while ( have_rows( 'our_services' ) ) :
				the_row();
				$cn_link  = get_sub_field( 'service_link' );
				$cn_title = get_sub_field( 'service_title' );
				$cn_icon  = get_sub_field( 'service_icon' );
				$cn_pid   = $cn_link ? url_to_postid( $cn_link ) : 0;
				$cn_img   = $cn_pid ? get_the_post_thumbnail_url( $cn_pid, 'medium_large' ) : '';
				if ( ! $cn_img && $cn_pid ) {
					$cn_att = get_children( array( 'post_parent' => $cn_pid, 'post_type' => 'attachment', 'post_mime_type' => 'image', 'numberposts' => 1, 'orderby' => 'menu_order ID', 'order' => 'ASC', 'fields' => 'ids' ) );
					$cn_img = $cn_att ? wp_get_attachment_image_url( (int) reset( $cn_att ), 'medium_large' ) : '';
				}
				$cn_desc  = $cn_pid ? wp_trim_words( wp_strip_all_tags( cn_seo_vars( (string) get_post_meta( $cn_pid, '_yoast_wpseo_metadesc', true ), get_post( $cn_pid ) ) ), 14, '…' ) : '';
				?>
			<a class="svc<?php echo $cn_img ? '' : ' svc--noimg'; ?>" href="<?php echo esc_url( $cn_link ); ?>">
				<?php if ( $cn_img ) : ?><span class="svc__img"><img src="<?php echo esc_url( $cn_img ); ?>" alt="" loading="lazy" decoding="async" width="400" height="260"></span><?php endif; ?>
				<span class="svc__ic"><img src="<?php echo esc_url( $cn_icon ); ?>" alt="" loading="lazy" width="40" height="40"></span>
				<span class="svc__t"><?php echo wp_kses_post( $cn_title ); ?></span>
				<?php if ( $cn_desc ) : ?><span class="svc__d"><?php echo esc_html( $cn_desc ); ?></span><?php endif; ?>
				<span class="svc__more">לפרטים נוספים <?php echo cn_v2_svg( 'arrow' ); // phpcs:ignore ?></span>
			</a>
				<?php
			endwhile;
		endif;
		?>
		</div>
	</div>
</section>

<?php $cn_ba = cn_v2_before_after(); ?>
<?php if ( $cn_ba ) : ?>
<section class="sec sec--mint">
	<div class="wrap split">
		<div class="split__txt">
			<span class="eyebrow">התוצאות מדברות</span>
			<h2 class="h2">לפני ואחרי: ההבדל ניכר</h2>
			<p>תמונות אמיתיות מעבודות שלנו. גררו את הפס כדי לראות את הרצפה לפני הניקיון ואחריו.</p>
			<div class="ba-thumbs" role="tablist" aria-label="בחירת עבודה">
				<?php foreach ( $cn_ba as $cn_i => $cn_b ) : ?>
				<button type="button" role="tab" aria-selected="<?php echo 0 === $cn_i ? 'true' : 'false'; ?>" data-ba-src="<?php echo esc_url( $cn_b['src'] ); ?>" data-ba-alt="<?php echo esc_attr( $cn_b['alt'] ); ?>" style="background-image:url('<?php echo esc_url( $cn_b['src'] ); ?>')"><span class="sr"><?php echo esc_html( $cn_b['alt'] ); ?></span></button>
				<?php endforeach; ?>
			</div>
		</div>
		<?php cn_v2_ba( $cn_ba[0], 'ba--switch' ); ?>
	</div>
</section>
<?php endif; ?>

<section class="sec sec--calc">
	<div class="wrap calc-band">
		<div class="calc-band__txt">
			<h2 class="h2">כמה עולה ניקיון?</h2>
			<p>הערכת מחיר מהירה לפי המחירון שלנו: בוחרים שירות וגודל ומקבלים טווח מחיר.</p>
		</div>
		<?php cn_v2_calc( 'calc--band' ); ?>
	</div>
</section>

<section class="sec">
	<div class="wrap split split--why">
		<div class="split__txt prose">
			<h2 class="h2"><?php echo wp_kses_post( get_field( 'why_us_title' ) ); ?></h2>
			<?php echo get_field( 'why_us_content' ); // phpcs:ignore ?>
		</div>
		<?php $cn_wp = get_field( 'why_us_picture' ); ?>
		<?php if ( $cn_wp ) : ?><div class="split__pic"><img src="<?php echo esc_url( $cn_wp ); ?>" alt=""<?php echo cn_img_dims( $cn_wp ); // phpcs:ignore ?> loading="lazy" decoding="async"></div><?php endif; ?>
	</div>
</section>

<?php if ( have_rows( 'featured_list' ) ) : ?>
<section class="sec sec--soft">
	<div class="wrap">
		<ul class="feat">
		<?php
		while ( have_rows( 'featured_list' ) ) :
			the_row();
			?>
			<li><img src="<?php echo esc_url( get_sub_field( 'feature_icon' ) ); ?>" alt="" loading="lazy" width="56" height="56"><b><?php echo wp_kses_post( get_sub_field( 'feature_title' ) ); ?></b><p><?php echo wp_kses_post( get_sub_field( 'feature_info' ) ); ?></p></li>
		<?php endwhile; ?>
		</ul>
	</div>
</section>
<?php endif; ?>

<section class="sec">
	<div class="wrap">
		<div class="sec__head"><span class="eyebrow"><?php echo esc_html( wp_strip_all_tags( get_field( 'testimonial_sub_title' ) ) ); ?></span><h2 class="h2"><?php echo esc_html( wp_strip_all_tags( get_field( 'testimonial_title' ) ) ); ?></h2></div>
		<?php echo cn_reviews_roller(); // phpcs:ignore ?>
	</div>
</section>

<?php if ( have_rows( 'bottom_content_list' ) ) : ?>
<section class="sec sec--soft">
	<div class="wrap">
	<?php
	$cn_i = 0;
	while ( have_rows( 'bottom_content_list' ) ) :
		the_row();
		$cn_i++;
		$cn_p = get_sub_field( 'bottom_content_picture' );
		?>
		<div class="split split--alt<?php echo 0 === $cn_i % 2 ? ' split--rev' : ''; ?>">
			<div class="split__txt prose"><?php echo get_sub_field( 'bottom_content_info' ); // phpcs:ignore ?></div>
			<?php if ( $cn_p ) : ?><div class="split__pic"><img src="<?php echo esc_url( $cn_p ); ?>" alt=""<?php echo cn_img_dims( $cn_p ); // phpcs:ignore ?> loading="lazy" decoding="async"></div><?php endif; ?>
		</div>
	<?php endwhile; ?>
	</div>
</section>
<?php endif; ?>

<section class="sec">
	<div class="wrap">
		<div class="sec__head"><div class="sec__title"><?php echo get_field( 'blog_heading' ); // phpcs:ignore ?></div></div>
		<div class="posts">
		<?php
		$cn_q = new WP_Query( array( 'posts_per_page' => 3, 'ignore_sticky_posts' => true ) );
		while ( $cn_q->have_posts() ) :
			$cn_q->the_post();
			get_template_part( 'v2/card' );
		endwhile;
		wp_reset_postdata();
		?>
		</div>
	</div>
</section>
<?php
cn_v2_cta_band( 'מחפשים חברת ניקיון אמינה וזמינה?' );
require CN_DIR . '/v2/footer.php';
