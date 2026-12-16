<?php
/**
 * v2 service areas page: city search with availability, map, regions,
 * the existing city list (ACF area_list) and real job photos from city pages.
 */
defined( 'ABSPATH' ) || exit;
require CN_DIR . '/v2/header.php';
the_post();
$cn_cities  = cn_v2_cities();
$cn_regions = cn_v2_regions();
$cn_desc    = wp_strip_all_tags( cn_seo_description() );
// Map projection (rough, for a stylised map of Israel).
$cn_px = function ( $lng ) {
	return round( ( $lng - 34.2 ) * 190, 1 );
};
$cn_py = function ( $lat ) {
	return round( ( 33.4 - $lat ) * 225, 1 );
};
$cn_outline = array( array( 35.10, 33.09 ), array( 35.57, 33.28 ), array( 35.84, 33.30 ), array( 35.90, 32.90 ), array( 35.65, 32.68 ), array( 35.57, 32.40 ), array( 35.55, 31.80 ), array( 35.45, 31.40 ), array( 35.40, 31.10 ), array( 35.20, 30.60 ), array( 35.05, 29.95 ), array( 34.96, 29.55 ), array( 34.90, 29.49 ), array( 34.55, 30.40 ), array( 34.25, 31.30 ), array( 34.50, 31.60 ), array( 34.64, 31.80 ), array( 34.76, 32.07 ), array( 34.85, 32.33 ), array( 34.90, 32.55 ), array( 34.96, 32.83 ), array( 35.07, 32.92 ), array( 35.09, 33.00 ) );
$cn_pts     = implode( ' ', array_map( function ( $p ) use ( $cn_px, $cn_py ) {
	return $cn_px( $p[0] ) . ',' . $cn_py( $p[1] );
}, $cn_outline ) );
$cn_js = array_values( array_map( function ( $c ) use ( $cn_regions ) {
	return array( 'n' => $c['name'], 'u' => $c['url'], 'r' => $cn_regions[ $c['region'] ] );
}, $cn_cities ) );
?>
<section class="hero hero--page hero--areas">
	<div class="wrap hero__in">
		<div class="hero__txt">
			<?php cn_v2_breadcrumb(); ?>
			<h1 class="hero__h1"><?php the_title(); ?></h1>
			<?php if ( $cn_desc ) : ?><p class="hero__sub"><?php echo esc_html( $cn_desc ); ?></p><?php endif; ?>
			<form class="finder" role="search" onsubmit="return false" data-cities="<?php echo esc_attr( wp_json_encode( $cn_js ) ); ?>">
				<label class="sr" for="finder-q">באיזו עיר אתם?</label>
				<div class="finder__row">
					<?php echo cn_v2_svg( 'search' ); // phpcs:ignore ?>
					<input id="finder-q" type="search" list="finder-list" placeholder="הקלידו את שם העיר" autocomplete="off">
					<button class="btn btn--mint" type="submit">בדיקת זמינות</button>
				</div>
				<datalist id="finder-list"><?php foreach ( $cn_cities as $cn_c ) : ?><option value="<?php echo esc_attr( $cn_c['name'] ); ?>"></option><?php endforeach; ?></datalist>
				<p class="finder__out" aria-live="polite"></p>
			</form>
		</div>
		<div class="hero__media">
			<svg class="map" viewBox="-130 -10 480 640" role="img" aria-label="מפת אזורי השירות">
				<polygon class="map__land" points="<?php echo esc_attr( $cn_pts ); ?>"/>
				<?php foreach ( $cn_cities as $cn_c ) : ?>
				<a href="<?php echo esc_url( $cn_c['url'] ); ?>" class="map__pin" data-region="<?php echo esc_attr( $cn_c['region'] ); ?>">
					<title><?php echo esc_html( $cn_c['title'] ); ?></title>
					<circle cx="<?php echo esc_attr( $cn_px( $cn_c['lng'] ) ); ?>" cy="<?php echo esc_attr( $cn_py( $cn_c['lat'] ) ); ?>" r="7"/>
				</a>
				<?php endforeach; ?>
				<?php foreach ( $cn_cities as $cn_c ) : ?>
					<?php if ( in_array( $cn_c['name'], array( 'תל אביב', 'חיפה', 'ירושלים', 'באר שבע', 'נתניה', 'אשדוד', 'אילת', 'טבריה' ), true ) ) : ?>
					<text class="map__lbl" aria-hidden="true" x="<?php echo esc_attr( $cn_px( $cn_c['lng'] ) - 14 ); ?>" y="<?php echo esc_attr( $cn_py( $cn_c['lat'] ) + 7 ); ?>" text-anchor="start"><?php echo esc_html( $cn_c['name'] ); ?></text>
					<?php endif; ?>
				<?php endforeach; ?>
			</svg>
		</div>
	</div>
</section>
<div class="wrap trust-wrap"><?php cn_v2_trust(); ?></div>

<section class="sec">
	<div class="wrap">
		<div class="sec__head"><span class="eyebrow">איפה אנחנו עובדים</span><h2 class="h2">אזורי השירות שלנו</h2></div>
		<div class="regions">
		<?php foreach ( $cn_regions as $cn_rk => $cn_rn ) : ?>
			<div class="region" data-region="<?php echo esc_attr( $cn_rk ); ?>">
				<h3><?php echo cn_v2_svg( 'pin' ); // phpcs:ignore ?><?php echo esc_html( $cn_rn ); ?></h3>
				<ul>
				<?php foreach ( $cn_cities as $cn_c ) : ?>
					<?php if ( $cn_c['region'] === $cn_rk ) : ?><li><a href="<?php echo esc_url( $cn_c['url'] ); ?>"><?php echo esc_html( $cn_c['name'] ); ?></a></li><?php endif; ?>
				<?php endforeach; ?>
				</ul>
			</div>
		<?php endforeach; ?>
		</div>
	</div>
</section>

<?php if ( trim( get_the_content() ) ) : ?>
<div class="wrap layout">
	<article class="layout__main"><div class="prose entry"><?php the_content(); ?></div></article>
	<?php cn_v2_sidebar( false ); ?>
</div>
<?php else : ?>
<div class="wrap side-grid"><?php cn_v2_sidebar( false ); ?></div>
<?php endif; ?>

<?php if ( have_rows( 'area_list' ) ) : ?>
<section class="sec sec--soft">
	<div class="wrap">
		<div class="sec__head"><h2 class="h2">חברת ניקיון בעיר שלכם</h2></div>
		<div class="cities">
		<?php
		while ( have_rows( 'area_list' ) ) :
			the_row();
			$cn_ap = get_sub_field( 'area_picture' );
			?>
			<a class="city" href="<?php echo esc_url( get_sub_field( 'area_link' ) ); ?>">
				<?php if ( $cn_ap ) : ?><img src="<?php echo esc_url( $cn_ap ); ?>" alt=""<?php echo cn_img_dims( $cn_ap ); // phpcs:ignore ?> loading="lazy" decoding="async"><?php endif; ?>
				<span><?php echo wp_kses_post( get_sub_field( 'area_name' ) ); ?></span>
			</a>
		<?php endwhile; ?>
		</div>
	</div>
</section>
<?php endif; ?>

<section class="sec">
	<div class="wrap van">
		<?php echo cn_v2_svg( 'van', 'van__ic' ); // phpcs:ignore ?>
		<div><h2 class="h3">לא מצאתם את היישוב שלכם?</h2><p>אנחנו מגיעים גם ליישובים שלא מופיעים ברשימה. שלחו הודעה ונבדוק זמינות.</p></div>
		<a class="btn btn--mint" href="<?php echo esc_url( CN_WA_URL ); ?>" target="_blank" rel="noopener"><?php echo cn_v2_svg( 'wa' ); // phpcs:ignore ?><span>בדיקה בוואטסאפ</span></a>
	</div>
</section>

<section class="sec sec--navy">
	<div class="wrap split">
		<div class="split__txt">
			<span class="eyebrow">זמינות צוות</span>
			<h2 class="h2">בדקו מתי צוות יכול להגיע</h2>
			<p>בוחרים עיר, שירות ותאריך, וההודעה נפתחת בוואטסאפ מוכנה לשליחה. נחזור אליכם עם שעה מדויקת.</p>
		</div>
		<form class="avail card" onsubmit="return false">
			<label>עיר<input name="city" list="finder-list" required placeholder="לדוגמה: חולון"></label>
			<label>שירות<select name="svc"><option>ניקיון דירה</option><option>ניקיון אחרי שיפוץ</option><option>ניקיון לפני כניסה לדירה</option><option>פוליש לרצפה</option><option>ניקיון משרדים</option><option>ניקוי חלונות</option><option>אחר</option></select></label>
			<label>תאריך מבוקש<input name="date" type="date"></label>
			<button class="btn btn--wa btn--block" type="submit"><?php echo cn_v2_svg( 'wa' ); // phpcs:ignore ?><span>בדיקת זמינות בוואטסאפ</span></button>
		</form>
	</div>
</section>

<?php
$cn_jobs = get_posts( array(
	'post_type'      => 'attachment',
	'post_mime_type' => 'image',
	'post_parent__in'=> array_keys( $cn_cities ),
	'posts_per_page' => 8,
	'orderby'        => 'date',
	'order'          => 'DESC',
) );
if ( $cn_jobs ) :
	?>
<section class="sec">
	<div class="wrap">
		<div class="sec__head"><span class="eyebrow">מהשטח</span><h2 class="h2">עבודות אחרונות בערים</h2></div>
		<div class="jobs">
		<?php foreach ( $cn_jobs as $cn_j ) : ?>
			<?php $cn_city = $cn_cities[ $cn_j->post_parent ]; ?>
			<a class="job" href="<?php echo esc_url( $cn_city['url'] ); ?>">
				<?php echo wp_get_attachment_image( $cn_j->ID, 'medium_large', false, array( 'loading' => 'lazy' ) ); ?>
				<span><?php echo cn_v2_svg( 'pin' ); // phpcs:ignore ?><?php echo esc_html( $cn_city['name'] ); ?></span>
			</a>
		<?php endforeach; ?>
		</div>
	</div>
</section>
<?php endif; ?>

<section class="sec sec--soft">
	<div class="wrap">
		<div class="sec__head"><span class="eyebrow">לקוחות ממליצים</span><h2 class="h2">מה אומרים עלינו בגוגל</h2></div>
		<?php echo cn_reviews_roller(); // phpcs:ignore ?>
	</div>
</section>
<?php
cn_v2_cta_band();
require CN_DIR . '/v2/footer.php';
