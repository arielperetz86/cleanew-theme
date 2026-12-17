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
	<div class="phero__media"><img class="phero__img" src="<?php echo esc_url( cn_v2_hero_photo( get_queried_object_id() ) ); ?>" alt="<?php echo esc_attr( cn_v2_h1_alt() ); ?>" width="650" height="424" fetchpriority="high"></div>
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
// Ariel 17.12: Google reviews roller in the middle of the page (not on the about page).
if ( 'אודות' !== rawurldecode( (string) get_post_field( 'post_name', get_the_ID() ) ) ) :
	?>
<section class="sec sec--tst">
	<div class="wrap">
		<div class="sec__head"><span class="eyebrow">לקוחות ממליצים</span><h2 class="h2 h2--line">מה הלקוחות שלנו אומרים?</h2></div>
		<?php echo cn_reviews_roller(); // phpcs:ignore ?>
	</div>
</section>
<?php endif; ?>
<?php endif; ?>
<?php
cn_v2_cta_band();
require CN_DIR . '/v2/footer.php';
