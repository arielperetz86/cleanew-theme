<?php
defined( 'ABSPATH' ) || exit;
require CN_DIR . '/v2/header.php';
$cn_items = cn_breadcrumb_items();
?>
<section class="phero phero--slim">
	<div class="phero__media"><img class="phero__img" src="<?php echo esc_url( cn_v2_hero_photo( is_home() ? (int) get_option( 'page_for_posts' ) : 0 ) ); ?>" alt="<?php echo esc_attr( wp_strip_all_tags( end( $cn_items )[0] ) ); ?>" width="650" height="424" fetchpriority="high"></div>
	<div class="phero__panel"><div class="phero__in"><?php cn_v2_breadcrumb(); ?><h1 class="hero__h1"><?php echo esc_html( end( $cn_items )[0] ); ?></h1></div></div>
</section>
<section class="sec">
	<div class="wrap">
		<?php if ( is_home() ) : ?><div class="sec__head"><span class="eyebrow">הכתבות הכי טובות שלנו</span><h2 class="h2">ועכשיו גם אתם יכולים לקרוא</h2></div><?php endif; ?>
		<div class="posts">
		<?php
		while ( have_posts() ) :
			the_post();
			get_template_part( 'v2/card' );
		endwhile;
		?>
		</div>
		<div class="pager"><?php the_posts_pagination( array( 'mid_size' => 1, 'prev_text' => 'הקודם', 'next_text' => 'הבא' ) ); ?></div>
	</div>
</section>
<?php
cn_v2_cta_band();
require CN_DIR . '/v2/footer.php';
