<?php
defined( 'ABSPATH' ) || exit;
require CN_DIR . '/v2/header.php';
?>
<section class="phero phero--slim">
	<div class="phero__media"><img class="phero__img" src="<?php echo esc_url( cn_v2_hero_photo() ); ?>" alt="<?php echo esc_attr( 'העמוד לא נמצא' ); ?>" width="650" height="424" fetchpriority="high"></div>
	<div class="phero__panel"><div class="phero__in"><?php cn_v2_breadcrumb(); ?><h1 class="hero__h1">העמוד לא נמצא</h1><p class="hero__sub">ייתכן שהכתובת השתנתה. אפשר לחזור לדף הבית או לדבר איתנו.</p><?php cn_v2_ctas( 'ctas--hero' ); ?></div></div>
</section>
<?php
require CN_DIR . '/v2/footer.php';
