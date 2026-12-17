<?php
/**
 * v2 home. Every ACF field of the current home page is kept, in the new layout.
 */
defined( 'ABSPATH' ) || exit;
require CN_DIR . '/v2/header.php';
$cn_uri = get_template_directory_uri();
?>
<section class="hero hero--home">
	<div class="wrap hero__in">
		<div class="hero__txt">
			<span class="brand-tag"><?php echo cn_v2_svg( 'spark' ); // phpcs:ignore ?>נקי כמו חדש</span>
			<div class="hero__info"><?php echo cn_v2_hero_claim( get_field( 'top_info' ) ); // phpcs:ignore ?></div>
			<?php echo cn_v2_hero_acts(); // phpcs:ignore ?>
		</div>
		<?php
		// Ariel 16.12 23:19: an authentic picture instead of the stock photo: a real job, before and after.
		$cn_hba = cn_v2_before_after();
		$cn_hba = $cn_hba ? ( $cn_hba[4] ?? $cn_hba[0] ) : null;
		?>
		<?php if ( $cn_hba ) : ?><div class="hero__ba"><?php cn_v2_ba( $cn_hba, 'ba--home', preg_match( '~<h1[^>]*>(.*?)</h1>~su', (string) get_field( 'top_info' ), $cn_h1m ) ? trim( html_entity_decode( wp_strip_all_tags( $cn_h1m[1] ), ENT_QUOTES, 'UTF-8' ) ) : cn_v2_h1_alt() ); ?><span class="hero__ba-tag"><?php echo cn_v2_svg( 'spark' ); // phpcs:ignore ?>עבודה אמיתית שלנו</span></div><?php endif; ?>
	</div>
</section>
<div class="wrap trust-wrap"><?php cn_v2_trust_home(); ?></div>

<?php cn_v2_stats(); // Ariel 17.12 00:02: numbers above the services. ?>

<section class="sec" id="services">
	<div class="wrap">
		<div class="sec__head"><span class="eyebrow">השירותים שלנו</span><div class="sec__title sec__title--line"><?php echo get_field( 'service_heading' ); // phpcs:ignore ?></div></div>
		<div class="svc-grid svc-grid--all">
		<?php
		if ( have_rows( 'our_services' ) ) :
			while ( have_rows( 'our_services' ) ) :
				the_row();
				$cn_link  = get_sub_field( 'service_link' );
				$cn_title = get_sub_field( 'service_title' );
				$cn_icon  = get_sub_field( 'service_icon' );
				// Ariel 16.12 23:52: "אזורי שירות" is not a service card; it gets its own band below.
				if ( false !== mb_strpos( wp_strip_all_tags( (string) $cn_title ), 'אזורי' ) ) {
					continue;
				}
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
			<?php
			$cn_ph = cn_v2_photo( $cn_pid, $cn_used ?? array() );
			if ( ! $cn_ph && $cn_pid ) {
				$cn_ph = (int) get_post_thumbnail_id( $cn_pid );
				if ( ! $cn_ph && preg_match( '/wp-image-(\d+)/', (string) get_post_field( 'post_content', $cn_pid ), $cn_m ) ) {
					$cn_ph = (int) $cn_m[1];
				}
			}
			$cn_used[] = $cn_ph;
			$cn_seen[] = $cn_pid;
			?>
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
		// Ariel 17.12 00:02: add "ניקיון דירה אחרי שיפוץ" to the service grid (render only; ACF list untouched).
		$cn_xp = get_page_by_path( 'ניקיון-דירה-אחרי-שיפוץ' );
		if ( ! $cn_xp && function_exists( 'cn_custom_permalinks_map' ) ) {
			$cn_map = cn_custom_permalinks_map();
			$cn_xid = $cn_map['ניקיון-דירה-אחרי-שיפוץ/'] ?? ( $cn_map['ניקיון-דירה-אחרי-שיפוץ'] ?? 0 );
			$cn_xp  = $cn_xid ? get_post( $cn_xid ) : null;
		}
		if ( $cn_xp && ! in_array( $cn_xp->ID, $cn_seen ?? array(), true ) ) :
			$cn_ph = cn_v2_photo( $cn_xp->ID, $cn_used ?? array() );
			if ( ! $cn_ph ) {
				$cn_ph = (int) get_post_thumbnail_id( $cn_xp->ID );
			}
			if ( ! $cn_ph && preg_match( '/wp-image-(\d+)/', (string) $cn_xp->post_content, $cn_m ) ) {
				$cn_ph = (int) $cn_m[1];
			}
			$cn_desc = wp_trim_words( wp_strip_all_tags( cn_seo_vars( (string) get_post_meta( $cn_xp->ID, '_yoast_wpseo_metadesc', true ), $cn_xp ) ), 14, '…' );
			?>
			<a class="svc" href="<?php echo esc_url( get_permalink( $cn_xp ) ); ?>">
				<span class="svc__img"><?php echo $cn_ph ? wp_get_attachment_image( $cn_ph, 'medium_large', false, array( 'loading' => 'lazy', 'alt' => '' ) ) : ''; ?></span>
				<span class="svc__ic"><?php if ( ! empty( $cn_icon ) ) : ?><img src="<?php echo esc_url( $cn_icon ); ?>" alt="" loading="lazy" width="40" height="40"><?php endif; ?></span>
				<span class="svc__t">ניקיון דירה אחרי שיפוץ</span>
				<?php if ( $cn_desc ) : ?><span class="svc__d"><?php echo esc_html( $cn_desc ); ?></span><?php endif; ?>
				<span class="svc__more">לפרטים נוספים <?php echo cn_v2_svg( 'go' ); // phpcs:ignore ?></span>
			</a>
		<?php endif; ?>
		</div>
	</div>
</section>

<?php echo cn_v2_home_areas(); // phpcs:ignore ?>

<?php $cn_ba = cn_v2_before_after(); ?>
<?php if ( $cn_ba ) : ?>
<section class="sec sec--mint">
	<div class="wrap split">
		<div class="split__txt">
			<span class="eyebrow">התוצאות מדברות</span>
			<h2 class="h2">לפני ואחרי: ההבדל ניכר</h2>
			<p>תמונות אמיתיות מעבודות שלנו. גררו את הפס כדי לראות את ההבדל לפני הניקיון ואחריו.</p>
			<a class="btn btn--line" href="<?php echo esc_url( get_permalink( 34 ) ); ?>"><span>צפו בעוד עבודות שלנו</span><?php echo cn_v2_svg( 'go' ); // phpcs:ignore ?></a>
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

<section class="sec sec--tst">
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
<section class="sec stats stats--feat">
	<div class="wrap">
		<ul class="feat">
		<?php
		while ( have_rows( 'featured_list' ) ) :
			the_row();
			?>
			<li><?php echo cn_v2_feat_icon( get_sub_field( 'feature_title' ) ); // phpcs:ignore ?><b><?php echo wp_kses_post( get_sub_field( 'feature_title' ) ); ?></b><p><?php echo wp_kses_post( get_sub_field( 'feature_info' ) ); ?></p></li>
		<?php endwhile; ?>
		</ul>
	</div>
</section>
<?php endif; ?>


<?php if ( have_rows( 'bottom_content_list' ) ) : ?>
<section class="sec sec--soft sec--blk">
	<div class="wrap">
	<?php
	$cn_blk = array();
	while ( have_rows( 'bottom_content_list' ) ) :
		the_row();
		$cn_p = get_sub_field( 'bottom_content_picture' );
		// Ariel 16.12: the 'פוליש למשרדים' promo banner is not shown on the home page.
		if ( $cn_p && false !== strpos( rawurldecode( (string) $cn_p ), 'פוליש-למשרדים' ) ) {
			$cn_p = '';
		}
		$cn_blk[] = array( 'html' => get_sub_field( 'bottom_content_info' ), 'pic' => $cn_p );
	endwhile;
	cn_v2_text_blocks( $cn_blk ); // Not $cn_rows: that name is the fields stack global.
	?>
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
<section class="sec sec--lead" id="form">
	<div class="wrap lead">
		<div class="lead__txt"><span class="eyebrow">רוצים שנחזור אליכם?</span><h2 class="h2"><?php echo wp_kses_post( get_field( 'top_form_title' ) ); ?></h2><p>השאירו שם וטלפון, ואסף יחזור אליכם עם הצעת מחיר.</p></div>
		<div class="card lead__form"><?php echo $cn_ft; // phpcs:ignore ?></div>
	</div>
</section>
<?php endif; ?>
<?php
cn_v2_cta_band();
require CN_DIR . '/v2/footer.php';
