<?php
/**
 * Speed: strip what WordPress core adds by default and the theme never uses,
 * keep the editor classic (replaces Classic Editor / Classic Widgets),
 * serve WebP copies of images, and load YouTube only on click.
 */
defined( 'ABSPATH' ) || exit;

// Head clean-up.
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
remove_action( 'admin_print_styles', 'print_emoji_styles' );
remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
add_filter( 'emoji_svg_url', '__return_false' );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'wp_shortlink_wp_head' );
remove_action( 'wp_head', 'rest_output_link_wp_head' );
remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
remove_action( 'wp_head', 'feed_links_extra', 3 );
remove_action( 'template_redirect', 'rest_output_link_header', 11 );
remove_action( 'template_redirect', 'wp_shortlink_header', 11 );
add_filter( 'the_generator', '__return_empty_string' );

// No block styles on the front end (the site uses the classic editor).
add_action( 'wp_enqueue_scripts', function () {
	foreach ( array( 'wp-block-library', 'wp-block-library-theme', 'classic-theme-styles', 'global-styles', 'core-block-supports' ) as $h ) {
		wp_dequeue_style( $h );
		wp_deregister_style( $h );
	}
	wp_dequeue_script( 'wp-embed' );
}, 100 );
remove_action( 'wp_enqueue_scripts', 'wp_enqueue_global_styles' );
remove_action( 'wp_footer', 'wp_enqueue_global_styles', 1 );
remove_action( 'wp_body_open', 'wp_global_styles_render_svg_filters' );
add_filter( 'should_load_separate_core_block_assets', '__return_true' );
add_filter( 'wp_img_tag_add_auto_sizes', '__return_false' );

// Classic editor and classic widgets (replaces two plugins).
add_filter( 'use_block_editor_for_post', '__return_false', 100 );
add_filter( 'use_block_editor_for_post_type', '__return_false', 100 );
add_filter( 'use_widgets_block_editor', '__return_false' );
add_filter( 'gutenberg_use_widgets_block_editor', '__return_false' );

// Self-pingbacks off; XML-RPC off (nothing uses it).
add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter( 'pings_open', '__return_false', 20 );

// New uploads: WordPress makes WebP sub-sizes itself.
add_filter( 'image_editor_output_format', function ( $formats ) {
	$formats['image/jpeg'] = 'image/webp';
	$formats['image/png']  = 'image/webp';
	return $formats;
} );
add_filter( 'big_image_size_threshold', function () {
	return 1920;
} );
add_filter( 'jpeg_quality', function () {
	return 82;
} );

/**
 * Existing images: if a WebP copy sits next to the file (EWWW made them as
 * image.jpg.webp, or image.webp), point the page to it.
 */
function cn_webp_url( $url ) {
	static $cache = array();
	if ( isset( $cache[ $url ] ) ) {
		return $cache[ $url ];
	}
	$cache[ $url ] = $url;
	$up            = wp_get_upload_dir();
	$base          = $up['baseurl'];
	$clean         = strtok( $url, '?' );
	if ( ! preg_match( '/\.(jpe?g|png)$/i', $clean ) ) {
		return $url;
	}
	$rel = '';
	foreach ( array( $base, set_url_scheme( $base, 'http' ), wp_make_link_relative( $base ) ) as $b ) {
		if ( 0 === strpos( $clean, $b . '/' ) ) {
			$rel = substr( $clean, strlen( $b ) );
			break;
		}
	}
	if ( '' === $rel ) {
		return $url;
	}
	$file = $up['basedir'] . rawurldecode( $rel );
	if ( file_exists( $file . '.webp' ) ) {
		$cache[ $url ] = $clean . '.webp';
	} elseif ( file_exists( preg_replace( '/\.(jpe?g|png)$/i', '.webp', $file ) ) ) {
		$cache[ $url ] = preg_replace( '/\.(jpe?g|png)$/i', '.webp', $clean );
	}
	return $cache[ $url ];
}

function cn_webp_html( $html ) {
	if ( false === strpos( $html, '/uploads/' ) ) {
		return $html;
	}
	return preg_replace_callback(
		'/<img\b[^>]*>/i',
		function ( $m ) {
			return preg_replace_callback(
				'/\s(src|srcset)=("|\')([^"\']+)\2/i',
				function ( $a ) {
					if ( 'src' === strtolower( $a[1] ) ) {
						return ' ' . $a[1] . '=' . $a[2] . esc_url( cn_webp_url( $a[3] ) ) . $a[2];
					}
					$parts = array();
					foreach ( explode( ',', $a[3] ) as $c ) {
						$c       = trim( $c );
						$sp      = strpos( $c, ' ' );
						$u       = false === $sp ? $c : substr( $c, 0, $sp );
						$parts[] = esc_url( cn_webp_url( $u ) ) . ( false === $sp ? '' : substr( $c, $sp ) );
					}
					return ' ' . $a[1] . '=' . $a[2] . implode( ', ', $parts ) . $a[2];
				},
				$m[0]
			);
		},
		$html
	);
}
add_filter( 'the_content', 'cn_webp_html', 99 );
add_filter( 'wp_get_attachment_url', function ( $url ) {
	return is_admin() ? $url : cn_webp_url( $url );
} );

/** YouTube: show the thumbnail and load the player only after a click. */
function cn_youtube_facade( $html ) {
	return preg_replace_callback(
		'/<iframe\b[^>]*\ssrc=("|\')(?:https?:)?\/\/(?:www\.)?(?:youtube\.com|youtube-nocookie\.com)\/embed\/([A-Za-z0-9_-]{6,})([^"\']*)\1[^>]*><\/iframe>/i',
		function ( $m ) {
			$w   = preg_match( '/\swidth=("|\')(\d+)/', $m[0], $wm ) ? (int) $wm[2] : 560;
			$h   = preg_match( '/\sheight=("|\')(\d+)/', $m[0], $hm ) ? (int) $hm[2] : 315;
			$id  = esc_attr( $m[2] );
			$ttl = preg_match( '/\stitle=("|\')([^"\']*)/', $m[0], $tm ) ? $tm[2] : 'YouTube';
			return '<div class="cn-yt" data-id="' . $id . '" style="max-width:' . $w . 'px;aspect-ratio:' . $w . '/' . $h . '"><img src="https://i.ytimg.com/vi/' . $id . '/hqdefault.jpg" alt="' . esc_attr( $ttl ) . '" width="480" height="360" loading="lazy" decoding="async"><button type="button" class="cn-yt-play" aria-label="' . esc_attr( 'ניגון: ' . $ttl ) . '"></button></div>';
		},
		$html
	);
}
add_filter( 'the_content', 'cn_youtube_facade', 100 );

/** Lazy-load all content iframes that remain. */
add_filter( 'wp_lazy_loading_enabled', '__return_true' );
