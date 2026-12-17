<?php
/**
 * v2 plain pages: about, contact, recommendations, legal and system pages.
 */
defined( 'ABSPATH' ) || exit;
require CN_DIR . '/v2/header.php';
the_post();
$cn_kind = cn_v2_kind();
?>
<section class="phero phero--slim">
	<div class="phero__media"><img class="phero__img" src="<?php echo esc_url( cn_v2_hero_photo() ); ?>" alt="" width="650" height="424" fetchpriority="high"></div>
	<div class="phero__panel">
		<div class="phero__in">
			<?php cn_v2_breadcrumb(); ?>
			<h1 class="hero__h1"><?php the_title(); ?></h1>
		</div>
	</div>
</section>
<?php if ( 'contact' === $cn_kind ) : ?>
<div class="wrap contact">
	<div class="prose entry">
		<?php the_content(); ?>
		<?php cn_v2_ctas(); ?>
	</div>
	<div class="card"><?php echo get_field( 'contact_form_code' ); // phpcs:ignore ?></div>
</div>
<?php elseif ( 'reviews' === $cn_kind ) : ?>
<section class="sec">
	<div class="wrap">
		<div class="sec__head"><span class="eyebrow"><?php echo wp_kses_post( get_field( 'testimonial_sub_heading' ) ); ?></span><h2 class="h2"><?php echo wp_kses_post( get_field( 'testimonial_heading' ) ); ?></h2></div>
		<?php echo cn_reviews_roller(); // phpcs:ignore ?>
	</div>
</section>
<?php else : ?>
<div class="wrap layout">
	<article class="layout__main"><div class="prose entry"><?php cn_v2_content( false ); ?></div><?php cn_v2_author(); ?></article>
	<?php cn_v2_sidebar( false ); ?>
</div>
<?php
// Ariel 17.12: the about page has no testimonials / reviews block under the text.
if ( 'אודות' !== rawurldecode( (string) get_post_field( 'post_name', get_the_ID() ) ) ) {
	cn_v2_side_extra();
}
?>
<?php endif; ?>
<?php
cn_v2_cta_band();
require CN_DIR . '/v2/footer.php';
