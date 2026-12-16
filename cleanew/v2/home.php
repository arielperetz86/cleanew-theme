<?php
/**
 * v2 home. Every ACF field of the current home page is kept, in the new layout.
 */
defined( 'ABSPATH' ) || exit;
require CN_DIR . '/v2/header.php';
$cn_uri = get_template_directory_uri();
?>
<section class="hero hero--home">
	<img class="hero__photo" src="<?php echo esc_url( cn_v2_hero_photo() ); ?>" alt="" width="650" height="424" fetchpriority="high">
	<div class="wrap hero__in">
		<div class="hero__txt">
			<span class="eyebrow eyebrow--line">נקי כמו חדש</span>
			<div class="hero__info"><?php echo get_field( 'top_info' ); // phpcs:ignore ?></div>
			<?php cn_v2_ctas( 'ctas--hero', 'קבלו הצעת מחיר לניקיון' ); ?>
		</div>
	</div>
</section>
<div class="wrap trust-wrap"><?php cn_v2_trust(); ?></div>

<section class="sec" id="services">
	<div class="wrap">
		<div class="sec__head"><span class="eyebrow">השירותים שלנו</span><div class="sec__title sec__title--line"><?php echo get_field( 'service_heading' ); // phpcs:ignore ?></div></div>
		<div class="svc-grid">
		<?php
		if ( have_rows( 'our_services' ) ) :
			while ( have_rows( 'our_services' ) ) :
				the_row();
				$cn_link  = get_sub_field( 'service_link' );
				$cn_title = get_sub_field( 'service_title' );
				$cn_icon  = get_sub_field( 'service_icon' );
				$cn_pid   = $cn_link ? url_to_postid( $cn_link ) : 0;
				if ( ! $cn_pid && $cn_link ) {
					$cn_path = trim( rawurldecode( (string) wp_parse_url( $cn_link, PHP_URL_PATH ) ), '/' );
					$cn_map  = cn_custom_permalinks_map();
					$cn_pid  = $cn_map[ $cn_path . '/' ] ?? ( $cn_map[ $cn_path ] ?? 0 );
					if ( ! $cn_pid ) {
						$cn_pg  = get_page_by_path( $cn_path );
						$cn_pid = $cn_pg ? $cn_pg->ID : 0;
					}
				}
				$cn_desc  = $cn_pid ? wp_trim_words( wp_strip_all_tags( cn_seo_vars( (string) get_post_meta( $cn_pid, '_yoast_wpseo_metadesc', true ), get_post( $cn_pid ) ) ), 14, '…' ) : '';
				if ( ! $cn_desc && $cn_pid ) {
					$cn_desc = wp_trim_words( wp_strip_all_tags( strip_shortcodes( (string) get_post_field( 'post_content', $cn_pid ) ) ), 14, '…' );
				}
				?>
			<?php $cn_ph = cn_v2_photo( $cn_pid, $cn_used ?? array() ); $cn_used[] = $cn_ph; ?>
			<a class="svc" href="<?php echo esc_url( $cn_link ); ?>">
				<span class="svc__img"><?php echo $cn_ph ? wp_get_attachment_image( $cn_ph, 'medium_large', false, array( 'loading' => 'lazy', 'alt' => '' ) ) : ''; ?></span>
				<span class="svc__ic"><img src="<?php echo esc_url( $cn_icon ); ?>" alt="" loading="lazy" width="40" height="40"></span>
				<span class="svc__t"><?php echo wp_kses_post( $cn_title ); ?></span>
				<?php if ( $cn_desc ) : ?><span class="svc__d"><?php echo esc_html( $cn_desc ); ?></span><?php endif; ?>
				<span class="svc__more">לפרטים נוספים <?php echo cn_v2_svg( 'go' ); // phpcs:ignore ?></span>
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
			<p>תמונות אמיתיות מעבודות שלנו. גררו את הפס כדי לראות את ההבדל לפני הניקיון ואחריו.</p>
			<a class="btn btn--line" href="<?php echo esc_url( get_permalink( 34 ) ); ?>"><span>צפו בעוד עבודות שלנו</span><?php echo cn_v2_svg( 'go' ); // phpcs:ignore ?></a>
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
	<div class="wrap"><div class="calc-band">
		<div class="calc-band__txt">
			<span class="calc-band__k"><?php echo cn_v2_svg( 'calc' ); // phpcs:ignore ?>מחשבון מחיר חכם</span>
			<h2 class="h2">כמה עולה ניקיון?</h2>
			<p>קבלו הערכת מחיר מהירה לפי המחירון שלנו: בוחרים שירות וגודל ומקבלים טווח מחיר.</p>
		</div>
		<?php cn_v2_calc( 'calc--band' ); ?>
	</div></div>
</section>

<section class="sec">
	<div class="wrap">
		<div class="sec__head"><span class="eyebrow"><?php echo esc_html( wp_strip_all_tags( get_field( 'testimonial_sub_title' ) ) ); ?></span><h2 class="h2 h2--line"><?php echo esc_html( wp_strip_all_tags( get_field( 'testimonial_title' ) ) ); ?></h2></div>
		<?php echo cn_reviews_roller(); // phpcs:ignore ?>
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
<?php $cn_ft = get_field( 'top_form_code' ); ?>
<?php if ( $cn_ft ) : ?>
<section class="sec sec--soft" id="form">
	<div class="wrap lead">
		<div class="lead__txt"><span class="eyebrow">רוצים שנחזור אליכם?</span><h2 class="h2"><?php echo wp_kses_post( get_field( 'top_form_title' ) ); ?></h2><p>השאירו שם וטלפון, ואסף יחזור אליכם עם הצעת מחיר.</p></div>
		<div class="card lead__form"><?php echo $cn_ft; // phpcs:ignore ?></div>
	</div>
</section>
<?php endif; ?>
<?php
cn_v2_cta_band();
require CN_DIR . '/v2/footer.php';
