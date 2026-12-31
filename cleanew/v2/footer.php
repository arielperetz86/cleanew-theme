<?php defined( 'ABSPATH' ) || exit; ?>
</main>
<footer class="ft">
	<div class="wrap">
		<div class="ft__grid">
			<div class="ft__brand">
				<?php echo cn_v2_logo( true ); // phpcs:ignore ?>
			</div>
			<?php for ( $cn_i = 1; $cn_i <= 5; $cn_i++ ) : ?>
				<?php if ( is_active_sidebar( 'footer-menu-' . $cn_i ) ) : ?>
				<div class="ft__col"><?php dynamic_sidebar( 'footer-menu-' . $cn_i ); ?></div>
				<?php endif; ?>
			<?php endfor; ?>
		</div>
		<div class="ft__end"><?php // Ariel 17.12 20:32: contact + nationwide service at the end of the footer. ?>
				<div class="ft__small"><?php echo str_replace( 'שעות פעילות: 24/7', 'שעות פעילות: א\'-ה\' 24 שעות, ו\' 6:30-16:00, מוצ"ש 18:00-23:00', (string) get_field( 'smalltext', 'option' ) ); // phpcs:ignore -- Ariel 17.12: hours as on Google Maps (render only). ?></div>
				<div class="ft__contact">
					<a href="tel:<?php echo esc_attr( CN_PHONE_TEL ); ?>"><?php echo cn_v2_svg( 'phone' ); // phpcs:ignore ?><?php echo esc_html( CN_PHONE_TXT ); ?></a>
					<a href="<?php echo esc_url( CN_WA_URL ); ?>" target="_blank" rel="noopener"><?php echo cn_v2_svg( 'wa' ); // phpcs:ignore ?>וואטסאפ</a>
				</div>
				<?php $cn_rv = cn_reviews_data(); // Ariel 17.12 18:23: same details as the Google Business profile. ?>
				<address class="ft__info">
					<a href="<?php echo esc_url( get_permalink( CN_AREAS_PAGE ) ); ?>"><?php echo cn_v2_svg( 'van' ); // phpcs:ignore ?>שירות בפריסה ארצית</a>
					<a href="<?php echo esc_url( home_url( '/review/' ) ); ?>" target="_blank" rel="noopener"><?php echo cn_v2_svg( 'star' ); // phpcs:ignore ?>20 שנות ניסיון, דירוג <?php echo esc_html( cn_v2_rate() ); ?> בגוגל (<?php echo esc_html( (string) (int) $cn_rv['total'] ); ?> ביקורות)</a>
				</address>
				<div class="ft__social">
					<?php
					foreach ( array( 'youtube_link' => 'YouTube', 'facebook_link' => 'Facebook', 'instagram_link' => 'Instagram', 'tiktok_link' => 'TikTok' ) as $cn_f => $cn_n ) {
						$cn_u = get_field( $cn_f, 'option' );
						if ( $cn_u ) {
							echo '<a href="' . esc_url( $cn_u ) . '" target="_blank" rel="noopener">' . esc_html( $cn_n ) . '</a>';
						}
					}
					?>
				</div>
		</div>
		<?php if ( function_exists( 'cn_ru_button' ) ) { cn_ru_button(); } // Ariel 31.12: Russian button at the bottom of the footer. ?>
		<div class="ft__copy"><?php echo get_field( 'copyright_info', 'option' ); // phpcs:ignore ?></div>
	</div>
</footer>
<div class="dock" role="group" aria-label="יצירת קשר מהירה">
	<a class="dock__tel" href="tel:<?php echo esc_attr( CN_PHONE_TEL ); ?>"><?php echo cn_v2_svg( 'phone' ); // phpcs:ignore ?><span>חיוג</span></a>
	<a class="dock__wa" href="<?php echo esc_url( CN_WA_URL ); ?>" target="_blank" rel="noopener"><?php echo cn_v2_svg( 'wa' ); // phpcs:ignore ?><span>וואטסאפ</span></a>
</div>
<?php wp_footer(); ?>
</body>
</html>
