<?php
/**
 * v2 service page: one template for every service page, city page and blog post.
 * The page content, FAQ, author box, related cubes and sidebar form are the same
 * fields as before, in the new layout.
 */
defined( 'ABSPATH' ) || exit;
require CN_DIR . '/v2/header.php';
the_post();
$cn_kind   = cn_v2_kind();
$cn_city   = null;
$cn_cities = cn_v2_cities();
if ( 'city' === $cn_kind && isset( $cn_cities[ get_the_ID() ] ) ) {
	$cn_city = $cn_cities[ get_the_ID() ];
}
$cn_raw  = (string) get_post_field( 'post_content', get_the_ID() );
$cn_ba   = cn_v2_page_before_after( $cn_raw );
$cn_desc = wp_strip_all_tags( cn_seo_description() );
?>
<section class="hero hero--page">
	<div class="wrap hero__in">
		<div class="hero__txt">
			<?php cn_v2_breadcrumb(); ?>
			<?php if ( $cn_city ) : ?><span class="badge badge--live"><i></i>יש צוות פעיל ב<?php echo esc_html( $cn_city['name'] ); ?></span><?php endif; ?>
			<h1 class="hero__h1"><?php the_title(); ?></h1>
			<?php if ( $cn_desc ) : ?><p class="hero__sub"><?php echo esc_html( $cn_desc ); ?></p><?php endif; ?>
			<?php cn_v2_ctas( 'ctas--hero' ); ?>
		</div>
		<div class="hero__media">
			<?php if ( $cn_ba ) : ?>
				<?php cn_v2_ba( $cn_ba ); ?>
			<?php elseif ( has_post_thumbnail() ) : ?>
				<figure class="hero__pic"><?php the_post_thumbnail( 'large', array( 'fetchpriority' => 'high', 'loading' => 'eager' ) ); ?></figure>
			<?php endif; ?>
		</div>
	</div>
</section>
<div class="wrap trust-wrap"><?php cn_v2_trust(); ?></div>

<div class="wrap layout">
	<article class="layout__main">
		<div class="prose entry">
			<?php the_content(); ?>
		</div>

		<?php if ( have_rows( 'faq' ) ) : ?>
		<section class="faq" aria-labelledby="faq-t">
			<h2 class="h2" id="faq-t">שאלות נפוצות</h2>
			<div id="faqs" class="accordion-content">
			<?php
			while ( have_rows( 'faq' ) ) :
				the_row();
				?>
				<div class="faq__i">
					<div class="faq-title"><?php echo get_sub_field( 'faq_question' ); // phpcs:ignore ?></div>
					<div class="accordionanswer"><div><?php echo get_sub_field( 'faq_answer' ); // phpcs:ignore ?></div></div>
				</div>
			<?php endwhile; ?>
			</div>
		</section>
		<?php endif; ?>

		<?php
		$cn_hide_author = get_field( 'show_author_info' );
		if ( 'post' !== get_post_type() && ! ( $cn_hide_author && in_array( 'yes', (array) $cn_hide_author, true ) ) ) :
			$cn_apic = get_field( 'author_picture', 'option' );
			?>
		<aside class="author">
			<?php if ( $cn_apic ) : ?><img src="<?php echo esc_url( bfi_thumb( $cn_apic, array( 'width' => 190, 'height' => 190 ) ) ); ?>" alt="<?php echo esc_attr( wp_strip_all_tags( get_field( 'author_name', 'option' ) ) ); ?>" width="120" height="120" loading="lazy"><?php endif; ?>
			<div>
				<span class="eyebrow"><?php echo wp_kses_post( get_field( 'author_sub_heading', 'option' ) ); ?></span>
				<h3><?php echo wp_kses_post( get_field( 'author_name', 'option' ) ); ?></h3>
				<?php echo get_field( 'author_description', 'option' ); // phpcs:ignore ?>
				<p class="author__job"><?php echo wp_kses_post( get_field( 'author_job_position', 'option' ) ); ?></p>
			</div>
		</aside>
		<?php endif; ?>

		<?php
		$cn_cubes = get_field( 'choose_cubes' );
		if ( ! $cn_cubes ) {
			$cn_chk = get_field( 'show_default_cubes' );
			if ( $cn_chk && in_array( 'yes', (array) $cn_chk, true ) ) {
				$cn_cubes = get_field( 'choose_cubes', 'option' );
			}
		}
		if ( $cn_cubes ) :
			?>
		<section class="related">
			<h2 class="h3">שירותים נוספים שכדאי להכיר</h2>
			<div class="related__grid">
			<?php foreach ( $cn_cubes as $cn_c ) : ?>
				<?php $cn_t = get_the_post_thumbnail_url( $cn_c, 'medium' ); ?>
				<a class="related__i" href="<?php echo esc_url( get_permalink( $cn_c ) ); ?>">
					<img src="<?php echo esc_url( $cn_t ? bfi_thumb( get_the_post_thumbnail_url( $cn_c, 'full' ), array( 'width' => 280, 'height' => 190 ) ) : get_template_directory_uri() . '/images/pest-thumb-05.png' ); ?>" alt="" width="280" height="190" loading="lazy">
					<span><?php echo esc_html( get_the_title( $cn_c ) ); ?></span>
				</a>
			<?php endforeach; ?>
			</div>
		</section>
		<?php endif; ?>
	</article>

	<aside class="layout__side">
		<?php cn_v2_calc( 'calc--side' ); ?>
		<?php $cn_sf = get_field( 'sidebar_contact_form', 'option' ); ?>
		<?php if ( $cn_sf ) : ?>
		<div class="card side-form">
			<h2 class="card__t"><?php echo wp_kses_post( get_field( 'sidebar_form_heading', 'option' ) ); ?></h2>
			<p class="card__s"><?php echo wp_kses_post( get_field( 'sidebar_form_number', 'option' ) ); ?></p>
			<?php echo $cn_sf; // phpcs:ignore ?>
		</div>
		<?php endif; ?>
		<div class="card side-rev"><h2 class="card__t">חוות דעת</h2><?php echo apply_shortcodes( '[google_reviews]' ); // phpcs:ignore ?></div>
		<?php
		$cn_new = get_posts( array( 'post_type' => 'page', 'posts_per_page' => 5, 'orderby' => 'modified', 'order' => 'DESC' ) );
		if ( $cn_new ) :
			?>
		<div class="card side-new">
			<h2 class="card__t">חדש באתר</h2>
			<ul>
			<?php foreach ( $cn_new as $cn_n ) : ?>
				<li><a href="<?php echo esc_url( get_permalink( $cn_n ) ); ?>"><?php echo esc_html( get_the_title( $cn_n ) ); ?></a><small>עודכן ב <?php echo esc_html( get_the_modified_date( 'd/m/y G:i', $cn_n ) ); ?></small></li>
			<?php endforeach; ?>
			</ul>
		</div>
		<?php endif; ?>
	</aside>
</div>

<section class="sec sec--soft">
	<div class="wrap">
		<div class="sec__head"><span class="eyebrow">איך זה עובד</span><h2 class="h2">מהשיחה הראשונה ועד בית נקי</h2></div>
		<ol class="steps">
			<li><b>שיחה קצרה</b><p>מספרים לנו מה צריך לנקות, ומקבלים הצעת מחיר בלי התחייבות.</p></li>
			<li><b>תיאום מועד</b><p>קובעים יום ושעה שנוחים לכם, גם בהתראה קצרה.</p></li>
			<li><b>הצוות מגיע</b><p>צוות שלם עם כל הציוד והחומרים, ועובד עד הסוף.</p></li>
			<li><b>בדיקה ומסירה</b><p>עוברים יחד על הכול לפני שהצוות יוצא.</p></li>
		</ol>
	</div>
</section>

<?php if ( $cn_city ) : ?>
<section class="sec">
	<div class="wrap">
		<div class="sec__head"><span class="eyebrow"><?php echo esc_html( cn_v2_regions()[ $cn_city['region'] ] ); ?></span><h2 class="h2">ערים נוספות באזור</h2></div>
		<ul class="chips">
		<?php foreach ( $cn_cities as $cn_c ) : ?>
			<?php if ( $cn_c['region'] === $cn_city['region'] && $cn_c['id'] !== $cn_city['id'] ) : ?>
			<li><a href="<?php echo esc_url( $cn_c['url'] ); ?>"><?php echo cn_v2_svg( 'pin' ); // phpcs:ignore ?><?php echo esc_html( $cn_c['name'] ); ?></a></li>
			<?php endif; ?>
		<?php endforeach; ?>
			<li><a class="chips__all" href="<?php echo esc_url( get_permalink( CN_AREAS_PAGE ) ); ?>">לכל אזורי השירות</a></li>
		</ul>
	</div>
</section>
<?php endif; ?>

<section class="sec">
	<div class="wrap">
		<div class="sec__head"><span class="eyebrow">לקוחות ממליצים</span><h2 class="h2">מה אומרים עלינו בגוגל</h2></div>
		<?php echo cn_reviews_roller(); // phpcs:ignore ?>
	</div>
</section>
<?php
cn_v2_cta_band();
require CN_DIR . '/v2/footer.php';
