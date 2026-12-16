<?php defined( 'ABSPATH' ) || exit; ?>
</main>
<footer class="ft">
	<div class="wrap">
		<div class="ft__grid">
			<div class="ft__brand">
				<?php $cn_flogo = get_field( 'footer_logo', 'option' ); ?>
				<?php if ( $cn_flogo ) : ?><img src="<?php echo esc_url( $cn_flogo ); ?>" alt="נקי כמו חדש - חברת ניקיון"<?php echo cn_img_dims( $cn_flogo ); // phpcs:ignore ?> loading="lazy" decoding="async"><?php endif; ?>
				<div class="ft__small"><?php echo get_field( 'smalltext', 'option' ); // phpcs:ignore ?></div>
				<div class="ft__contact">
					<a href="tel:<?php echo esc_attr( CN_PHONE_TEL ); ?>"><?php echo cn_v2_svg( 'phone' ); // phpcs:ignore ?><?php echo esc_html( CN_PHONE_TXT ); ?></a>
					<a href="<?php echo esc_url( CN_WA_URL ); ?>" target="_blank" rel="noopener"><?php echo cn_v2_svg( 'wa' ); // phpcs:ignore ?>וואטסאפ</a>
				</div>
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
			<?php for ( $cn_i = 1; $cn_i <= 5; $cn_i++ ) : ?>
				<?php if ( is_active_sidebar( 'footer-menu-' . $cn_i ) ) : ?>
				<div class="ft__col"><?php dynamic_sidebar( 'footer-menu-' . $cn_i ); ?></div>
				<?php endif; ?>
			<?php endfor; ?>
		</div>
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
