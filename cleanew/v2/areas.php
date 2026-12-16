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
<section class="phero phero--areas">
	<div class="phero__media"><img class="phero__img" src="<?php echo esc_url( cn_v2_hero_photo() ); ?>" alt="" width="650" height="424" fetchpriority="high"></div>
	<div class="phero__panel">
		<div class="phero__in">
			<?php cn_v2_breadcrumb(); ?>
			<h1 class="hero__h1"><?php the_title(); ?></h1>
			<?php if ( $cn_desc ) : ?><p class="hero__sub"><?php echo esc_html( $cn_desc ); ?></p><?php endif; ?>
			<ul class="phero__feats">
				<li><?php echo cn_v2_svg( 'pin' ); // phpcs:ignore ?>הגעה מהירה<br>לאזור שלכם</li>
				<li><?php echo cn_v2_svg( 'shield' ); // phpcs:ignore ?>צוותים מקומיים<br>ומנוסים</li>
				<li><?php echo cn_v2_svg( 'calendar' ); // phpcs:ignore ?>זמינות גבוהה<br>בכל הארץ</li>
			</ul>
		</div>
	</div>
</section>

<?php
// Region label positions: the middle of each region's cities.
$cn_rpos = array();
foreach ( $cn_cities as $cn_c ) {
	$cn_rpos[ $cn_c['region'] ][] = array( $cn_px( $cn_c['lng'] ), $cn_py( $cn_c['lat'] ) );
}
// Region card photo: one of the site's real before/after job photos (the "after" half).
$cn_rphoto = array();
$cn_bas    = cn_v2_before_after();
$cn_n      = 0;
foreach ( array_keys( $cn_regions ) as $cn_rk ) {
	$cn_rphoto[ $cn_rk ] = $cn_bas ? $cn_bas[ $cn_n++ % count( $cn_bas ) ] : null;
}
?>
<section class="sec sec--areas">
	<div class="wrap areas">
		<div class="areas__main">
			<form class="finder card" role="search" onsubmit="return false" data-cities="<?php echo esc_attr( wp_json_encode( $cn_js ) ); ?>">
				<h2 class="finder__t"><?php echo cn_v2_svg( 'pin' ); // phpcs:ignore ?>חפשו את אזור השירות שלכם</h2>
				<label class="sr" for="finder-q">באיזו עיר אתם?</label>
				<div class="finder__row">
					<?php echo cn_v2_svg( 'search' ); // phpcs:ignore ?>
					<input id="finder-q" type="search" list="finder-list" placeholder="הקלידו עיר, יישוב או אזור..." autocomplete="off">
					<button class="btn btn--mint" type="submit"><span>בדיקת זמינות</span><?php echo cn_v2_svg( 'go' ); // phpcs:ignore ?></button>
				</div>
				<datalist id="finder-list"><?php foreach ( $cn_cities as $cn_c ) : ?><option value="<?php echo esc_attr( $cn_c['name'] ); ?>"></option><?php endforeach; ?></datalist>
				<p class="finder__out" aria-live="polite"></p>
			</form>

			<h2 class="h2 areas__h">אזורי שירות עיקריים</h2>
			<p class="areas__sub">אנחנו מגיעים למגוון רחב של ערים ויישובים ברחבי הארץ.</p>
			<div class="regions">
			<?php foreach ( $cn_regions as $cn_rk => $cn_rn ) : ?>
				<?php
				$cn_names = array();
				foreach ( $cn_cities as $cn_c ) {
					if ( $cn_c['region'] === $cn_rk ) {
						$cn_names[] = $cn_c;
					}
				}
				if ( ! $cn_names ) {
					continue;
				}
				?>
				<div class="region" data-region="<?php echo esc_attr( $cn_rk ); ?>" id="region-<?php echo esc_attr( $cn_rk ); ?>">
					<span class="region__img"><?php if ( ! empty( $cn_rphoto[ $cn_rk ] ) ) : ?><img src="<?php echo esc_url( $cn_rphoto[ $cn_rk ]['src'] ); ?>" alt="" loading="lazy" decoding="async"><?php endif; ?></span>
					<h3><?php echo cn_v2_svg( 'pin' ); // phpcs:ignore ?>אזור <?php echo esc_html( $cn_rn ); ?></h3>
					<ul>
					<?php foreach ( $cn_names as $cn_c ) : ?>
						<li><a href="<?php echo esc_url( $cn_c['url'] ); ?>"><?php echo esc_html( $cn_c['name'] ); ?></a></li>
					<?php endforeach; ?>
					</ul>
				</div>
			<?php endforeach; ?>
			</div>

			<div class="van">
				<?php echo cn_v2_svg( 'van', 'van__ic' ); // phpcs:ignore ?>
				<div><h2 class="h3">לא מצאתם את היישוב שלכם?</h2><p>אנחנו מגיעים גם ליישובים שלא מופיעים ברשימה. צרו איתנו קשר לבדיקה מהירה.</p></div>
				<a class="btn btn--mint" href="<?php echo esc_url( CN_WA_URL ); ?>" target="_blank" rel="noopener"><?php echo cn_v2_svg( 'phone' ); // phpcs:ignore ?><span>בדיקת זמינות באזור שלי</span></a>
			</div>
		</div>

		<div class="areas__map">
			<svg class="map" viewBox="-60 -10 380 640" role="img" aria-label="מפת אזורי השירות">
				<polygon class="map__land" points="<?php echo esc_attr( $cn_pts ); ?>"/>
				<?php foreach ( $cn_cities as $cn_c ) : ?>
				<a href="<?php echo esc_url( $cn_c['url'] ); ?>" class="map__pin" data-region="<?php echo esc_attr( $cn_c['region'] ); ?>">
					<title><?php echo esc_html( $cn_c['title'] ); ?></title>
					<circle cx="<?php echo esc_attr( $cn_px( $cn_c['lng'] ) ); ?>" cy="<?php echo esc_attr( $cn_py( $cn_c['lat'] ) ); ?>" r="6"/>
				</a>
				<?php endforeach; ?>
				<?php
				$cn_short = array( 'north' => 'חיפה והצפון', 'center' => 'מרכז והשרון', 'shfela' => 'השפלה', 'jlm' => 'ירושלים', 'south' => 'דרום' );
				$cn_dx    = array( 'north' => -10, 'center' => -40, 'shfela' => -150, 'jlm' => 30, 'south' => -20 );
				foreach ( $cn_rpos as $cn_rk => $cn_ps ) :
					$cn_x = array_sum( array_column( $cn_ps, 0 ) ) / count( $cn_ps ) + $cn_dx[ $cn_rk ];
					$cn_y = array_sum( array_column( $cn_ps, 1 ) ) / count( $cn_ps );
					$cn_w = 16 + mb_strlen( $cn_short[ $cn_rk ] ) * 12;
					?>
				<a href="#region-<?php echo esc_attr( $cn_rk ); ?>" class="map__tag">
					<rect x="<?php echo esc_attr( round( $cn_x - $cn_w / 2 ) ); ?>" y="<?php echo esc_attr( round( $cn_y - 16 ) ); ?>" width="<?php echo (int) $cn_w; ?>" height="30" rx="7"/>
					<text x="<?php echo esc_attr( round( $cn_x ) ); ?>" y="<?php echo esc_attr( round( $cn_y + 5 ) ); ?>" text-anchor="middle"><?php echo esc_html( $cn_short[ $cn_rk ] ); ?></text>
				</a>
				<?php endforeach; ?>
			</svg>
		</div>
	</div>
</section>

<section class="sec sec--jobs">
	<div class="wrap areas areas--jobs">
		<div class="areas__main">
			<h2 class="h2">עבודות אחרונות באזורי השירות שלנו</h2>
			<p class="areas__sub">הצצה לעבודות ניקיון שביצענו לאחרונה, תמונות אמיתיות מהשטח.</p>
			<div class="jobs" tabindex="0" aria-label="עבודות אחרונות, גללו לצדדים">
			<?php foreach ( cn_v2_before_after() as $cn_b ) : ?>
				<figure class="job"><img src="<?php echo esc_url( $cn_b['src'] ); ?>" alt="<?php echo esc_attr( $cn_b['alt'] ); ?>" loading="lazy" decoding="async"><figcaption><?php echo esc_html( $cn_b['alt'] ); ?></figcaption></figure>
			<?php endforeach; ?>
			</div>
		</div>
		<form class="avail card" onsubmit="return false">
			<h2 class="avail__t"><?php echo cn_v2_svg( 'calendar' ); // phpcs:ignore ?>בדקו זמינות באזורכם</h2>
			<label>בחרו עיר / יישוב *<input name="city" list="finder-list" required placeholder="לדוגמה: חולון"></label>
			<label>בחרו שירות *<select name="svc"><option>ניקיון דירה</option><option>ניקיון אחרי שיפוץ</option><option>ניקיון לפני כניסה לדירה</option><option>פוליש לרצפה</option><option>ניקיון משרדים</option><option>ניקוי חלונות</option><option>אחר</option></select></label>
			<label>תאריך רצוי<input name="date" type="date"></label>
			<button class="btn btn--mint btn--block" type="submit"><span>בדיקת זמינות עכשיו</span><?php echo cn_v2_svg( 'go' ); // phpcs:ignore ?></button>
			<ul class="avail__ok"><li><?php echo cn_v2_svg( 'check' ); // phpcs:ignore ?>מענה מהיר בוואטסאפ</li><li><?php echo cn_v2_svg( 'check' ); // phpcs:ignore ?>ללא התחייבות</li><li><?php echo cn_v2_svg( 'check' ); // phpcs:ignore ?>הצעת מחיר מותאמת לאזורכם</li></ul>
		</form>
	</div>
</section>

<?php if ( trim( get_the_content() ) ) : ?>
<div class="wrap layout">
	<article class="layout__main"><div class="prose entry"><?php cn_v2_content( false ); ?></div></article>
	<?php cn_v2_sidebar( false ); ?>
</div>
<?php cn_v2_side_extra(); ?>
<?php else : ?>
<?php cn_v2_side_extra( true ); ?>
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

<section class="sec sec--soft">
	<div class="wrap">
		<div class="sec__head"><span class="eyebrow">לקוחות ממליצים</span><h2 class="h2 h2--line">מה אומרים עלינו באזור שלכם?</h2></div>
		<?php echo cn_reviews_roller(); // phpcs:ignore ?>
	</div>
</section>
<?php
cn_v2_cta_band( 'מזמינים ניקיון באזור שלכם?', 'זמינות מהירה, תוצאות ברמה גבוהה ושירות אמין ומקצועי.' );
require CN_DIR . '/v2/footer.php';
