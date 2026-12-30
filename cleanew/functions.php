<?php
/**
 * Cleanew theme: the Homeclean look with no plugins.
 * Every feature lives in inc/; see README.md in the repository.
 */
defined( 'ABSPATH' ) || exit;

define( 'CN_VER', '1.0.0' );
define( 'CN_DIR', get_template_directory() );

require_once CN_DIR . '/BFI_Thumb.php';
foreach ( array( 'fields', 'permalinks', 'redirects', 'seo', 'toc', 'forms', 'reviews', 'widgets', 'schema', 'performance', 'images', 'admin', 'v2', 'ru' ) as $cn_mod ) {
	require_once CN_DIR . '/inc/' . $cn_mod . '.php';
}

add_action( 'after_setup_theme', function () {
	load_theme_textdomain( 'hadbara' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'html5', array( 'script', 'style', 'gallery', 'caption' ) );
	register_nav_menus( array( 'primary' => 'Header Menu' ) );
} );

add_action( 'widgets_init', function () {
	for ( $i = 1; $i <= 5; $i++ ) {
		register_sidebar( array(
			'name'          => 'Footer Menu ' . $i,
			'id'            => 'footer-menu-' . $i,
			'description'   => 'Footer Menu ' . $i,
			'before_widget' => '',
			'after_widget'  => '',
			'before_title'  => '<div id="footername">',
			'after_title'   => '</div>',
		) );
	}
} );

/**
 * Settings from the old theme carry over on activation:
 * menu locations and the Customizer "Additional CSS".
 */
add_action( 'after_switch_theme', function () {
	$old = get_option( 'theme_mods_homeclean' );
	if ( ! is_array( $old ) ) {
		return;
	}
	if ( ! empty( $old['nav_menu_locations'] ) && ! get_theme_mod( 'nav_menu_locations' ) ) {
		set_theme_mod( 'nav_menu_locations', $old['nav_menu_locations'] );
	}
	if ( ! wp_get_custom_css_post() ) {
		$css = wp_get_custom_css( 'homeclean' );
		if ( '' !== $css ) {
			wp_update_custom_css_post( $css );
		}
	}
} );

/** CSS inlined in <head>: one request less and no render blocking. */
function cn_inline_css() {
	$file = CN_DIR . '/assets/css/site.min.css';
	if ( ! is_readable( $file ) ) {
		return;
	}
	$css = str_replace( '%THEME%', get_template_directory_uri(), (string) file_get_contents( $file ) ); // phpcs:ignore
	echo '<style id="cn-css">' . $css . '</style>' . "\n"; // phpcs:ignore
}
add_action( 'wp_head', 'cn_inline_css', 8 );

/** Preload the hero background and the Hebrew font. */
add_action( 'wp_head', function () {
	$uri = get_template_directory_uri();
	echo '<link rel="preload" href="' . esc_url( $uri . '/assets/fonts/heebo-hebrew-wght-normal.woff2' ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
	if ( is_front_page() ) {
		echo '<link rel="preload" as="image" href="' . esc_url( $uri . '/images/home-top-area-bg.webp' ) . '" media="(min-width: 768px)" fetchpriority="high">' . "\n";
		echo '<link rel="preload" as="image" href="' . esc_url( $uri . '/images/mobile-image.webp' ) . '" media="(max-width: 767px)" fetchpriority="high">' . "\n";
	}
}, 3 );

/** One small deferred script, no jQuery. */
add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_script( 'cleanew', get_template_directory_uri() . '/assets/js/site.min.js', array(), CN_VER . '.' . filemtime( CN_DIR . '/assets/js/site.min.js' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_add_inline_script( 'cleanew', 'window.cnSite=' . wp_json_encode( array( 'ajax' => admin_url( 'admin-ajax.php' ), 'ty' => home_url( CN_FORM_TY ) ) ) . ';', 'before' );
	if ( ! is_admin() ) {
		wp_deregister_script( 'jquery' );
	}
} );
