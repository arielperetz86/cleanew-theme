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
$cn_desc = ( 'city' === $cn_kind ) ? cn_v2_city_intro( get_the_ID() ) : '';
if ( '' === $cn_desc ) {
	$cn_desc = wp_strip_all_tags( cn_seo_description() );
}
?>
<?php
$cn_pl = cn_v2_hero_of( get_the_ID() );
$cn_hp = (int) ( $cn_pl['photo'] ?? 0 );
if ( ! empty( $cn_pl['ba'] ) ) {
	$cn_ba = $cn_pl['ba'];
} elseif ( $cn_hp ) {
	$cn_ba = null; // Ariel 17.12 18:18: no repeated hero pictures (see cn_v2_hero_plan).
} elseif ( ! $cn_ba ) {
	// Ariel 16.12 23:12: the hero picture must belong to the page. Own photo, then featured image,
	// then any image in its content, then its parent's photo. A shared before/after only as a last resort.
	$cn_hp = cn_v2_photo( get_the_ID() );
	// The old picture (featured image or first content image) is kept only when it is a clean
	// photo; a text banner is replaced, and its alt text moves to the new picture.
	$cn_old = (int) get_post_thumbnail_id();
	if ( ! $cn_old && preg_match( '/wp-image-(\d+)/', (string) get_post_field( 'post_content', get_the_ID() ), $cn_m ) ) {
		$cn_old = (int) $cn_m[1];
	}
	$cn_alt = $cn_old ? (string) get_post_meta( $cn_old, '_wp_attachment_image_alt', true ) : '';
	if ( ! $cn_hp && wp_get_post_parent_id( get_the_ID() ) ) {
		$cn_hp = cn_v2_photo( wp_get_post_parent_id( get_the_ID() ) );
	}
	if ( ! $cn_hp ) {
		$cn_hp = cn_v2_photo_for( get_the_ID() );
	}
	if ( ! $cn_hp ) {
		$cn_all = cn_v2_before_after();
		$cn_ba  = $cn_all ? $cn_all[ get_the_ID() % count( $cn_all ) ] : null;
	}
}
if ( $cn_city ) {
	cn_v2_set_hero_src( '' );
} elseif ( $cn_ba ) {
	cn_v2_set_hero_src( $cn_ba['src'] );
} elseif ( ! empty( $cn_hp ) ) {
	cn_v2_set_hero_src( wp_get_attachment_url( $cn_hp ) );
}
?>
<section class="phero">
	<div class="phero__media<?php echo $cn_city ? ' phero__media--map' : ''; ?>">
		<?php if ( $cn_city ) : ?>
			<?php echo cn_v2_city_map( get_the_ID(), $cn_city['name'] ); // phpcs:ignore ?>
		<?php elseif ( $cn_ba ) : ?>
			<?php cn_v2_ba( $cn_ba, 'ba--hero', cn_v2_h1_alt() ); ?>
		<?php elseif ( ! empty( $cn_hp ) ) : ?>
			<?php echo wp_get_attachment_image( $cn_hp, 'medium_large', false, array( 'class' => 'phero__img', 'fetchpriority' => 'high', 'loading' => 'eager', 'alt' => cn_v2_h1_alt() ) ); // Ariel 17.12 14:54: hero picture alt = the H1. ?>
		<?php endif; ?>
	</div>
	<div class="phero__panel">
		<div class="phero__in">
			<?php cn_v2_breadcrumb(); ?>
			<?php if ( $cn_city ) : ?><span class="badge badge--live"><i></i>יש צוות פעיל ב<?php echo esc_html( $cn_city['name'] ); ?></span><?php endif; ?>
			<h1 class="hero__h1"><?php the_title(); ?></h1>
			<?php if ( cn_v2_tldr( get_the_ID() ) ) : ?><p class="hero__sub hero__tldr"><?php echo esc_html( cn_v2_tldr( get_the_ID() ) ); ?></p><?php elseif ( $cn_desc ) : ?><p class="hero__sub"><?php echo esc_html( $cn_desc ); ?></p><?php endif; ?>
			<ul class="phero__feats">
				<li><?php echo cn_v2_svg( 'spark' ); // phpcs:ignore ?>תוצאה<br>מושלמת</li>
				<li><?php echo cn_v2_svg( 'spray' ); // phpcs:ignore ?>ציוד וחומרים<br>מקצועיים</li>
				<li><?php echo cn_v2_svg( 'shield' ); // phpcs:ignore ?>20 שנות<br>ניסיון</li>
				<li><?php echo cn_v2_svg( 'calendar' ); // phpcs:ignore ?>תיאום מהיר<br>בכל הארץ</li>
			</ul>
		</div>
	</div>
</section>
<div class="tband"><div class="wrap"><?php cn_v2_trust(); ?></div></div>

<div class="wrap layout">
	<article class="layout__main">
		<div class="prose entry">
			<?php cn_v2_content(); ?>
		</div>
		<?php $cn_kids = cn_v2_children( get_the_ID() ); ?>

		<?php if ( have_rows( 'faq' ) ) : ?>
		<section class="faq" aria-labelledby="faq-t">
			<div class="faq__head"><span class="faq__ic" aria-hidden="true">?</span><h2 class="h2" id="faq-t"><?php echo esc_html( ! empty( $GLOBALS['cn_faq_h'] ) ? $GLOBALS['cn_faq_h'] : 'שאלות נפוצות' ); ?></h2></div>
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

		<?php cn_v2_author(); ?>

		<?php
		$cn_cubes = get_field( 'choose_cubes' );
		if ( ! $cn_cubes ) {
			$cn_chk = get_field( 'show_default_cubes' );
			if ( $cn_chk && in_array( 'yes', (array) $cn_chk, true ) ) {
				$cn_cubes = get_field( 'choose_cubes', 'option' );
			}
		}
		if ( $cn_cubes && $cn_kids ) {
			$cn_cubes = array_values( array_filter( (array) $cn_cubes, function ( $c ) use ( $cn_kids ) {
				return ! in_array( (int) ( is_object( $c ) ? $c->ID : $c ), array_map( 'intval', $cn_kids ), true );
			} ) );
		}
		if ( $cn_cubes ) :
			?>
		<section class="related">
			<h2 class="h3">שירותים נוספים שכדאי להכיר</h2>
			<div class="related__grid">
			<?php foreach ( $cn_cubes as $cn_c ) : ?>
				<?php
				// Ariel 17.12: never the old pest-control placeholder (a beetle). A clean photo of that page,
				// then its featured image, then the best title match from the site's own cleaning photos.
				$cn_rh = cn_v2_hero_of( is_object( $cn_c ) ? $cn_c->ID : (int) $cn_c );
				$cn_rp = (int) ( $cn_rh['photo'] ?? 0 ); // same picture as that page's hero
				if ( ! $cn_rp && empty( $cn_rh['ba'] ) ) {
					$cn_rp = cn_v2_photo( is_object( $cn_c ) ? $cn_c->ID : (int) $cn_c );
				}
				if ( ! $cn_rp && empty( $cn_rh['ba'] ) ) {
					$cn_rp = (int) get_post_thumbnail_id( $cn_c );
				}
				if ( ! $cn_rp ) {
					$cn_rp = cn_v2_photo_for( is_object( $cn_c ) ? $cn_c->ID : (int) $cn_c );
				}
				?>
				<a class="related__i" href="<?php echo esc_url( get_permalink( $cn_c ) ); ?>">
					<?php if ( $cn_rp ) : ?>
						<?php echo wp_get_attachment_image( $cn_rp, 'medium_large', false, array( 'loading' => 'lazy', 'alt' => '' ) ); ?>
					<?php elseif ( ! empty( $cn_rh['ba'] ) ) : ?>
						<img src="<?php echo esc_url( $cn_rh['ba']['src'] ); ?>" alt="" width="280" height="190" loading="lazy">
					<?php else : ?>
						<img src="<?php echo esc_url( cn_v2_hero_photo() ); ?>" alt="" width="280" height="190" loading="lazy">
					<?php endif; ?>
					<span><?php echo esc_html( get_the_title( $cn_c ) ); ?></span>
				</a>
			<?php endforeach; ?>
			</div>
		</section>
		<?php endif; ?>
	</article>

	<?php cn_v2_sidebar(); ?>
</div>
<?php cn_v2_side_extra(); ?>

<section class="sec sec--steps">
	<div class="wrap">
		<div class="sec__head sec__head--start"><h2 class="h2 h2--spark"><?php echo cn_v2_svg( 'spark' ); // phpcs:ignore ?>כך מתבצע התהליך</h2><p>תהליך עבודה מסודר ומקצועי, משלב ההזמנה ועד הבית הנקי.</p></div>
		<ol class="steps">
			<li><?php echo cn_v2_svg( 'calendar' ); // phpcs:ignore ?><b>שיחה קצרה</b><p>מספרים לנו מה צריך לנקות, ומקבלים הצעת מחיר בלי התחייבות.</p></li>
			<li><?php echo cn_v2_svg( 'clock' ); // phpcs:ignore ?><b>תיאום מועד</b><p>קובעים יום ושעה שנוחים לכם, גם בהתראה קצרה.</p></li>
			<li><?php echo cn_v2_svg( 'van' ); // phpcs:ignore ?><b>הצוות מגיע</b><p>צוות שלם עם כל הציוד והחומרים, ועובד עד הסוף.</p></li>
			<li><?php echo cn_v2_svg( 'shield' ); // phpcs:ignore ?><b>בדיקה ומסירה</b><p>עוברים יחד על הכול לפני שהצוות יוצא.</p></li>
		</ol>
	</div>
</section>

<?php if ( $cn_city ) : ?>
<section class="sec">
	<div class="wrap">
		<div class="sec__head"><h2 class="h2">ערים נוספות באזור</h2></div>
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
		<div class="sec__head"><h2 class="h2 h2--line">מה הלקוחות שלנו אומרים?</h2></div>
		<?php echo cn_reviews_roller(); // phpcs:ignore ?>
	</div>
</section>
<?php
if ( is_page() ) {
	cn_v2_cta_band( 'צריכים ' . wp_strip_all_tags( get_the_title() ) . '? אנחנו כאן בשבילכם', 'שירות מקצועי, תוצאה מבריקה ותיאום מהיר בכל הארץ.' );
} else {
	cn_v2_cta_band();
}
require CN_DIR . '/v2/footer.php';
