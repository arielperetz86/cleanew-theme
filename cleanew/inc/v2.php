<?php
/**
 * Redesign 2026 ("v2"): navy, mint and white, Heebo, RTL.
 *
 * Visitors keep seeing the current design. The new one is served only when:
 *  - the URL carries ?cnv2=<key> (secret preview key, option cn_v2_key), or
 *  - a logged-in admin adds ?cnpv=1.
 * Each page can then be switched on for everyone once Ariel approves it
 * (option cn_v2_live: list of page/post IDs, or 'all').
 *
 * Preview responses are never cached and are noindex. URLs, titles, meta,
 * schema and page content stay the same: the templates only wrap the
 * existing content and ACF fields in the new layout.
 */
defined( 'ABSPATH' ) || exit;

const CN_PHONE_TXT  = '053-3525-195';
const CN_PHONE_TEL  = '0533525195';
const CN_WA_URL     = 'https://wa.me/972506098880';
const CN_AREAS_PAGE = 23;

/** Secret preview key (created once, kept in the DB, never in git). */
function cn_v2_key() {
	$k = get_option( 'cn_v2_key' );
	if ( ! $k ) {
		$k = wp_generate_password( 16, false, false );
		update_option( 'cn_v2_key', $k, false );
	}
	return (string) $k;
}

/** The uPress test copy (never the live site). The new design shows there to everyone, so Ariel can open links without logging in. */
function cn_v2_staging() {
	return false !== strpos( (string) wp_parse_url( home_url(), PHP_URL_HOST ), '.upress.link' );
}
add_filter( 'wp_robots', function ( $r ) {
	return cn_v2_staging() ? array_merge( $r, array( 'noindex' => true, 'nofollow' => true ) ) : $r;
} );

/** True when the request asks for the preview with a valid key. */
function cn_v2_preview() {
	static $v = null;
	if ( null === $v ) {
		$q = isset( $_GET['cnv2'] ) ? sanitize_text_field( wp_unslash( $_GET['cnv2'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$v = ( '' !== $q && hash_equals( cn_v2_key(), $q ) ) || cn_pv() || cn_v2_staging();
	}
	return $v;
}

/** Pages approved for everyone. */
function cn_v2_is_live( $id = 0 ) {
	// Ariel 17.12 19:50: the whole new design is live. To go back, set option cn_v2_live to an array of page ids (or array()).
	$live = get_option( 'cn_v2_live', 'all' );
	if ( 'all' === $live ) {
		return true;
	}
	$id = $id ? (int) $id : (int) get_queried_object_id();
	if ( is_front_page() && ! $id ) {
		$id = (int) get_option( 'page_on_front' );
	}
	return $id && is_array( $live ) && in_array( $id, array_map( 'intval', $live ), true );
}

/** Should this request render the new design? */
function cn_v2() {
	static $v = null;
	if ( null !== $v ) {
		return $v;
	}
	if ( ! did_action( 'wp' ) ) {
		return cn_v2_preview();
	}
	$v = cn_v2_preview() || cn_v2_is_live();
	return $v;
}

/** What kind of page this is, for the template and the review list. */
function cn_v2_kind( $post = null ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return 'other';
	}
	if ( 'post' === $post->post_type ) {
		return 'post';
	}
	if ( (int) get_option( 'page_on_front' ) === $post->ID ) {
		return 'home';
	}
	if ( CN_AREAS_PAGE === $post->ID ) {
		return 'areas';
	}
	if ( CN_AREAS_PAGE === (int) $post->post_parent ) {
		return 'city';
	}
	$tpl = get_page_template_slug( $post );
	if ( 'contact-template.php' === $tpl ) {
		return 'contact';
	}
	if ( 'testimonial-template.php' === $tpl ) {
		return 'reviews';
	}
	// Legal, system and about pages keep a plain text layout.
	if ( in_array( $post->ID, array( 1953, 1542, 817, 2243, 30, 32 ), true ) ) {
		return 'text';
	}
	return 'service';
}

/* ---------- Routing ---------- */

add_action( 'template_redirect', function () {
	if ( ! cn_v2() ) {
		return;
	}
	if ( cn_v2_preview() ) {
		nocache_headers();
		header( 'Cache-Control: private, no-store, max-age=0' );
		header( 'X-Robots-Tag: noindex, nofollow', true );
	}
	// The old CSS is replaced by the new one.
	remove_action( 'wp_head', 'cn_inline_css', 8 );
	add_action( 'wp_head', 'cn_v2_inline_css', 8 );
}, 1 );

add_filter( 'template_include', function ( $template ) {
	if ( isset( $_GET['cnv2hub'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$k = sanitize_text_field( wp_unslash( $_GET['cnv2hub'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( hash_equals( cn_v2_key(), $k ) || current_user_can( 'manage_options' ) ) {
			nocache_headers();
			header( 'X-Robots-Tag: noindex, nofollow', true );
			return CN_DIR . '/v2/hub.php';
		}
	}
	if ( ! cn_v2() ) {
		return $template;
	}
	if ( is_404() ) {
		return CN_DIR . '/v2/404.php';
	}
	if ( is_singular() ) {
		$kind = cn_v2_kind();
		$map  = array(
			'home'    => 'home',
			'areas'   => 'areas',
			'city'    => 'service',
			'service' => 'service',
			'contact' => 'text',
			'reviews' => 'text',
			'text'    => 'text',
			'post'    => 'service',
			'other'   => 'text',
		);
		return CN_DIR . '/v2/' . $map[ $kind ] . '.php';
	}
	if ( is_home() || is_archive() || is_search() ) {
		return CN_DIR . '/v2/archive.php';
	}
	return $template;
}, 99 );

add_filter( 'wp_robots', function ( $robots ) {
	if ( cn_v2_preview() ) {
		$robots = array( 'noindex' => true, 'nofollow' => true );
	}
	return $robots;
}, 99 );

add_filter( 'body_class', function ( $c ) {
	if ( cn_v2() ) {
		$c[] = 'v2';
		$c[] = 'v2-' . ( is_singular() ? cn_v2_kind() : 'list' );
	}
	return $c;
} );

/** New CSS, inlined like the old one. */
function cn_v2_inline_css() {
	$file = CN_DIR . '/assets/css/v2.min.css';
	if ( ! is_readable( $file ) ) {
		return;
	}
	$css = str_replace( '%THEME%', get_template_directory_uri(), (string) file_get_contents( $file ) ); // phpcs:ignore
	echo '<style id="cn-v2-css">' . $css . '</style>' . "\n"; // phpcs:ignore
}

add_action( 'wp_enqueue_scripts', function () {
	if ( ! cn_v2() ) {
		return;
	}
	$f = CN_DIR . '/assets/js/v2.min.js';
	wp_enqueue_script( 'cleanew-v2', get_template_directory_uri() . '/assets/js/v2.min.js', array(), CN_VER . '.' . ( is_readable( $f ) ? filemtime( $f ) : 0 ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
	$data = array(
		'wa'  => CN_WA_URL,
		'tel' => CN_PHONE_TEL,
		'ajax' => admin_url( 'admin-ajax.php' ),
		'ty'  => defined( 'CN_FORM_TY' ) ? home_url( CN_FORM_TY ) : '',
	);
	if ( cn_v2_preview() && isset( $_GET['cnv2'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$data['pv'] = cn_v2_key(); // keeps the preview on while browsing
	} elseif ( cn_pv() || cn_v2_staging() ) {
		$data['pva'] = 1;
	}
	wp_add_inline_script( 'cleanew-v2', 'window.cnV2=' . wp_json_encode( $data ) . ';', 'before' );
}, 20 );

/* ---------- Shared data ---------- */

/** Real prices from the price list page (מחירון). Ranges in ₪. */
function cn_v2_prices() {
	return array(
		'reno'   => array(
			'label' => 'ניקיון אחרי שיפוץ',
			'by'    => 'rooms',
			'rows'  => array( 1 => array( 450, 600 ), 2 => array( 600, 1200 ), 3 => array( 800, 1600 ), 4 => array( 1200, 1900 ), 5 => array( 1600, 2200 ), 6 => array( 2000, 2700 ) ),
		),
		'polish' => array(
			'label' => 'ניקיון דירה כולל פוליש',
			'by'    => 'rooms',
			'rows'  => array( 1 => array( 500, 800 ), 2 => array( 800, 1400 ), 3 => array( 1400, 2100 ), 4 => array( 1700, 2500 ), 5 => array( 1800, 2700 ) ),
		),
		'floor'  => array(
			'label' => 'ליטוש רצפה (מחיר למ"ר)',
			'by'    => 'm2',
			'rows'  => array(
				'שיש'           => array( 60, 90 ),
				'טרצו'          => array( 70, 120 ),
				'גרניט פורצלן'  => array( 10, 15 ),
				'בטון'          => array( 50, 120 ),
				'פרקט ודק'      => array( 70, 85 ),
				'קרמיקה'        => array( 10, 15 ),
				'אבן טבעית'     => array( 60, 120 ),
			),
		),
		'biz'    => array(
			'label' => 'פוליש לעסקים',
			'by'    => 'size',
			'rows'  => array(
				'חנות קטנה (עד 15 מ"ר)'          => array( 180, 450 ),
				'חנות בינונית (20-30 מ"ר)'       => array( 300, 900 ),
				'חנות גדולה (40-50 מ"ר)'         => array( 600, 1500 ),
				'מסעדה קטנה (30-50 מ"ר)'         => array( 450, 1500 ),
				'מסעדה בינונית (50-100 מ"ר)'     => array( 750, 3000 ),
				'מסעדה גדולה (100-150 מ"ר)'      => array( 1500, 4500 ),
				'משרד קטן (50-70 מ"ר)'           => array( 750, 2100 ),
				'משרד בינוני (80-100 מ"ר)'       => array( 1200, 3000 ),
				'משרד גדול (120-150 מ"ר)'        => array( 1800, 4500 ),
				'משרד ענק (200-250 מ"ר)'         => array( 3000, 7500 ),
				'אולם אירועים קטן (200-300 מ"ר)'  => array( 3000, 9000 ),
				'אולם אירועים בינוני (400-700 מ"ר)' => array( 6000, 21000 ),
				'אולם אירועים גדול (800-1,000 מ"ר)' => array( 12000, 30000 ),
			),
		),
	);
}

/** Service area cities: page ID => region, map point (lat, lng). */
function cn_v2_cities() {
	$pts = array(
		251  => array( 'north', 32.79, 34.99 ), 2429 => array( 'north', 32.84, 35.08 ), 2523 => array( 'north', 33.01, 35.10 ),
		1653 => array( 'north', 32.46, 35.05 ), 1754 => array( 'north', 32.47, 34.97 ), 1887 => array( 'north', 32.51, 34.92 ),
		1339 => array( 'north', 32.44, 34.92 ),
		267  => array( 'center', 32.32, 34.86 ), 1717 => array( 'center', 32.32, 34.93 ), 1760 => array( 'center', 32.25, 34.92 ),
		269  => array( 'center', 32.18, 34.87 ), 260 => array( 'center', 32.18, 34.91 ), 2346 => array( 'center', 32.15, 34.89 ),
		287  => array( 'center', 32.16, 34.84 ), 810 => array( 'center', 32.08, 34.78 ), 543 => array( 'center', 32.07, 34.82 ),
		1353 => array( 'center', 32.07, 34.81 ), 1318 => array( 'center', 32.08, 34.83 ), 1207 => array( 'center', 32.09, 34.88 ),
		1359 => array( 'center', 32.10, 34.96 ), 1518 => array( 'center', 32.06, 34.86 ), 1744 => array( 'center', 32.03, 34.89 ),
		1144 => array( 'center', 32.01, 34.78 ), 1325 => array( 'center', 32.02, 34.75 ), 2337 => array( 'center', 32.10, 35.17 ),
		490  => array( 'shfela', 31.97, 34.80 ), 1217 => array( 'shfela', 31.89, 34.81 ), 1376 => array( 'shfela', 31.93, 34.87 ),
		1346 => array( 'shfela', 31.95, 34.89 ), 1307 => array( 'shfela', 31.90, 35.01 ),
		314  => array( 'jlm', 31.77, 35.21 ), 1367 => array( 'jlm', 31.75, 34.99 ),
		1067 => array( 'south', 31.80, 34.65 ), 1299 => array( 'south', 31.67, 34.57 ), 2511 => array( 'south', 31.73, 34.75 ),
		2494 => array( 'south', 31.61, 34.77 ), 278 => array( 'south', 31.25, 34.79 ),
	);
	$out = array();
	foreach ( $pts as $id => $p ) {
		$post = get_post( $id );
		if ( ! $post || 'publish' !== $post->post_status ) {
			continue;
		}
		$name = preg_replace( '/^חברת ניקיון ב/u', '', get_the_title( $id ) );
		$out[ $id ] = array(
			'id'     => $id,
			'name'   => $name,
			'title'  => get_the_title( $id ),
			'url'    => get_permalink( $id ),
			'region' => $p[0],
			'lat'    => $p[1],
			'lng'    => $p[2],
		);
	}
	return $out;
}

function cn_v2_regions() {
	return array(
		'north'  => 'חיפה והצפון',
		'center' => 'מרכז והשרון',
		'shfela' => 'השפלה',
		'jlm'    => 'ירושלים והסביבה',
		'south'  => 'אשדוד, אשקלון והדרום',
	);
}

/** Before/after photos already on the site (one image: before on the right, after on the left). */
function cn_v2_before_after() {
	$ids = array( 2660, 1670, 1990, 2008, 2704 );
	$out = array();
	foreach ( $ids as $id ) {
		$src = wp_get_attachment_url( $id );
		if ( ! $src ) {
			continue;
		}
		$alt   = get_post_meta( $id, '_wp_attachment_image_alt', true );
		$out[] = array(
			'src' => $src,
			'alt' => $alt ? $alt : get_the_title( $id ),
		);
	}
	return $out;
}

/** A before/after image used in this page's own content, if any. */
function cn_v2_page_before_after( $content ) {
	if ( preg_match( '/<img[^>]+src="([^"]*(?:%d7%9c%d7%a4%d7%a0%d7%99-%d7%95%d7%90%d7%97%d7%a8%d7%99|לפני-ואחרי|lifnei-aharei)[^"]*)"[^>]*>/iu', $content, $m ) ) {
		$alt = preg_match( '/alt="([^"]*)"/u', $m[0], $a ) ? $a[1] : '';
		return array( 'src' => $m[1], 'alt' => $alt );
	}
	return null;
}

/* ---------- Small view helpers ---------- */

function cn_v2_svg( $name, $cls = '' ) {
	$p = array(
		'phone' => '<path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.57a1 1 0 0 1-.25 1z"/>',
		'wa'    => '<path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 18.2a8.2 8.2 0 0 1-4.2-1.15l-.3-.18-3 .78.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2zm4.5-6.1c-.25-.12-1.46-.72-1.69-.8s-.39-.12-.55.12-.63.8-.78.96-.29.18-.53.06a6.7 6.7 0 0 1-3.32-2.9c-.25-.43.25-.4.72-1.33a.45.45 0 0 0-.02-.43c-.06-.12-.55-1.33-.76-1.82s-.4-.41-.55-.42h-.47a.9.9 0 0 0-.65.3 2.74 2.74 0 0 0-.85 2.03 4.76 4.76 0 0 0 1 2.53 10.9 10.9 0 0 0 4.17 3.68c1.55.67 2.16.73 2.93.61a2.5 2.5 0 0 0 1.64-1.16 2 2 0 0 0 .14-1.16c-.06-.1-.22-.16-.47-.28z"/>',
		'arrow' => '<path d="M14.7 6.3 9 12l5.7 5.7-1.4 1.4L6.2 12l7.1-7.1z"/>',
		'check' => '<path d="M9 16.2 4.8 12l-1.4 1.4L9 19 21 7l-1.4-1.4z"/>',
		'pin'   => '<path d="M12 2a7 7 0 0 0-7 7c0 5.25 7 13 7 13s7-7.75 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z"/>',
		'calc'  => '<path d="M7 2h10a2 2 0 0 1 2 2v16a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2zm0 2v4h10V4zm0 6v2h2v-2zm4 0v2h2v-2zm4 0v2h2v-2zm-8 4v2h2v-2zm4 0v2h2v-2zm4 0v6h2v-6zm-8 4v2h2v-2zm4 0v2h2v-2z"/>',
		'star'  => '<path d="m12 17.3 6.2 3.7-1.6-7 5.4-4.7-7.2-.6L12 2 9.2 8.7 2 9.3l5.4 4.7-1.6 7z"/>',
		'shield'=> '<path d="M12 2 4 5v6c0 5.5 3.4 10.3 8 11.6 4.6-1.3 8-6.1 8-11.6V5zm-1.2 14.2-3.5-3.5 1.4-1.4 2.1 2.1 4.9-4.9 1.4 1.4z"/>',
		'clock' => '<path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 10.4 3.5 2.1-.8 1.3L11 13V7h2z"/>',
		'team'  => '<path d="M16 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6zm-8 0a3 3 0 1 0 0-6 3 3 0 0 0 0 6zm0 2c-2.3 0-7 1.2-7 3.5V19h14v-2.5C15 14.2 10.3 13 8 13zm8 0c-.3 0-.6 0-1 .05 1.2.85 2 2 2 3.45V19h6v-2.5c0-2.3-4.7-3.5-7-3.5z"/>',
		'search'=> '<path d="M15.5 14h-.8l-.3-.3A6.5 6.5 0 1 0 14 15.5l.3.3v.8l5 5 1.5-1.5zm-6 0a4.5 4.5 0 1 1 0-9 4.5 4.5 0 0 1 0 9z"/>',
		'menu'  => '<path d="M3 6h18v2H3zm0 5h18v2H3zm0 5h18v2H3z"/>',
		'close' => '<path d="M19 6.4 17.6 5 12 10.6 6.4 5 5 6.4 10.6 12 5 17.6 6.4 19 12 13.4 17.6 19 19 17.6 13.4 12z"/>',
		'van'   => '<path d="M3 5h11v3h4l3 4v5h-2a3 3 0 0 1-6 0H9a3 3 0 0 1-6 0H1V7a2 2 0 0 1 2-2zm13 5v3h3.5L17.6 10zM6 16a1 1 0 1 0 0 2 1 1 0 0 0 0-2zm10 0a1 1 0 1 0 0 2 1 1 0 0 0 0-2z"/>',
		'go'    => '<path d="M20 11H7.8l5.6-5.6L12 4l-8 8 8 8 1.4-1.4L7.8 13H20z"/>',
		'calendar' => '<path d="M7 2h2v2h6V2h2v2h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2zm-2 8v10h14V10zm2 2h3v3H7z"/>',
		'quote' => '<path d="M10 7H6a3 3 0 0 0-3 3v4h4v4h1a4 4 0 0 0 4-4V7zm11 0h-4a3 3 0 0 0-3 3v4h4v4h1a4 4 0 0 0 4-4V7z"/>',
		'chev'  => '<path d="M7.4 8.6 12 13.2l4.6-4.6L18 10l-6 6-6-6z"/>',
		'award' => '<path d="M12 2a7 7 0 0 0-4 12.74V22l4-2 4 2v-7.26A7 7 0 0 0 12 2zm0 2a5 5 0 1 1 0 10 5 5 0 0 1 0-10z"/>',
		'spray' => '<path d="M9 2h5v3h-1v2h1a3 3 0 0 1 3 3v10a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2V10a3 3 0 0 1 3-3h1V5H8V3zm9 1h2v2h-2zm2 3h2v2h-2zm-2 3h2v2h-2z"/>',
		'spark' => '<path d="M12 2l1.9 5.6L19.5 9.5l-5.6 1.9L12 17l-1.9-5.6L4.5 9.5l5.6-1.9zM19 14l.9 2.6 2.6.9-2.6.9L19 21l-.9-2.6-2.6-.9 2.6-.9z"/>',
	);
	if ( ! isset( $p[ $name ] ) ) {
		return '';
	}
	return '<svg class="ic ' . esc_attr( $cls ) . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="currentColor">' . $p[ $name ] . '</svg>';
}

/** Breadcrumb in the new style (same items and schema as before). */
function cn_v2_breadcrumb() {
	$items = cn_breadcrumb_items();
	$last  = count( $items ) - 1;
	echo '<nav class="bc" aria-label="פירורי לחם"><ol>';
	foreach ( $items as $i => $it ) {
		if ( $i === $last ) {
			echo '<li aria-current="page">' . esc_html( $it[0] ) . '</li>';
		} else {
			echo '<li><a href="' . esc_url( $it[1] ) . '">' . esc_html( $it[0] ) . '</a></li>';
		}
	}
	echo '</ol></nav>';
}

/** Quote (WhatsApp) + call buttons, as in the sketches. */
function cn_v2_ctas( $variant = '', $label = 'קבלו הצעת מחיר' ) {
	echo '<div class="ctas ' . esc_attr( $variant ) . '">';
	echo '<a class="btn btn--mint" href="' . esc_url( CN_WA_URL ) . '" target="_blank" rel="noopener">' . cn_v2_svg( 'spark' ) . '<span>' . esc_html( $label ) . '</span>' . cn_v2_svg( 'go' ) . '</a>'; // phpcs:ignore
	echo '<a class="btn btn--line" href="tel:' . esc_attr( CN_PHONE_TEL ) . '">' . cn_v2_svg( 'phone' ) . '<span>' . esc_html( CN_PHONE_TXT ) . '</span></a>'; // phpcs:ignore
	echo '</div>';
}

/** Google rating, as text (for example 4.8). */
function cn_v2_rate() {
	$r = cn_reviews_data();
	return rtrim( rtrim( number_format( (float) $r['rating'], 1, '.', '' ), '0' ), '.' );
}

/** File names (no extension) of the 650px promo banners with the blue phone strip (scan 17.12). */
function cn_v2_banner_re() {
	return '(?:nikui-halonot-mirpeset|nikui-rova|nikaion-beit-shemesh|nikui-esodi-bait|nikui-obesh|nikui-kenion|nikaion-mirpeset|polish-siler|nikui-mifal|chevrat-nikion-ramle|nikui-lod|nikaion-kiryat-ono|nikaion-rosh-ha-ain|chevrat-nikaion-hadera|chevrat-nikaion-bat-yam|hevra-nikaion-bnei-brak|polish-keramika|nikui-givataim|hevra-nikion-rehovot|chevrat-nikaion-modiin|nikuy-halonot-gova|petah-tikva-nikayon|nikayon-holon|chevrat-nikaion-ashkelon|litush-somsom|kirzof-rizpa|litush-even-halila|litush-etz|nikyon-ashdod|nikayon-srifa|polish-shaish|litush-madregot|litush-even|polish-tzafha|polish-parket|polish-krystal|litush-beton|litush-terazo|nikui-misradim-rishon-letzion|litush-granit-porcelain|polish-madregot-etz|polishing-terazo|nikui-misradim-aharei-shiputz|polish-akrili|polish-granit-porcelain|polish-binyan-misradim|nikui-heder-madregot|nikui-misradim-ramat-gan|nikui-misradim-bnei-brak|nikui-misradim-haifa|nikui-misradim-holon|nikion-dira-reka|nikui-snapling|nikui-miklat|nikui-misradim-beer-sheva|nikui-misradim-jerusalem|nikui-misradim-hertzliya|nikui-batim|nikui-misradim-tel-aviv|nikui-misradim-kfar-saba|nikui-dira-aharei-shiputz|litush-shaish-hevron|polish-beton|polish-vaks|havraka-ritzpa|nikui-panelim|litush-shaish-keisar|nikui-dira-shura|nikui-dira-lifnei-knisa|nukui-dirot|nikui-misradim|nikui-mivnim|hatzaa-mehir-nikaion|hasara-avnit-keramika|haalamat-sritot|hasara-shtihim-mikir-lakir)';
}

/** Pictures made for one page only (page ID => attachment ID): its hero, and never offered to other pages. */
function cn_v2_hero_pins() {
	return array( 2874 => 2875 );
}

/**
 * Ariel 17.12 18:18: the hero pictures must not repeat. One plan for the whole site, made once
 * (cached, rebuilt when a post is saved): each clean photo is used by one page only. Order:
 * the page's own before/after, its own photo, its parent's photo, the best title match from the
 * site's clean photos, then the best match from the site's before/after job photos (shown in the
 * before/after slider). Only when all of those are taken does a photo repeat.
 */
function cn_v2_hero_plan() {
	static $plan = null;
	if ( null !== $plan ) {
		return $plan;
	}
	$plan = get_transient( 'cn_v2_hero_plan_6' );
	if ( is_array( $plan ) ) {
		return $plan;
	}
	$plan   = array();
	$used   = array();
	foreach ( cn_v2_hero_pins() as $pid => $aid ) {
		if ( 'publish' === get_post_status( $pid ) && wp_attachment_is_image( $aid ) ) {
			$plan[ $pid ] = array( 'photo' => $aid );
			$used[ $aid ] = 1;
		}
	}
	$cities = cn_v2_cities();
	$front  = (int) get_option( 'page_on_front' );
	$first  = array( 23, 30, 21, 34, 32, 817, 1542, 1953, 2243 ); // text pages: a plain photo only
	$todo   = $first;
	foreach ( get_posts( array( 'post_type' => array( 'page', 'post' ), 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'orderby' => 'menu_order ID', 'order' => 'ASC' ) ) as $pid ) {
		$pid = (int) $pid;
		if ( $pid !== $front && ! isset( $cities[ $pid ] ) && ! in_array( $pid, $todo, true ) ) {
			$todo[] = $pid;
		}
	}
	$words = function ( $t ) {
		return array_unique( array_filter( preg_split( '/[^\p{L}]+/u', (string) $t ), function ( $w ) {
			return mb_strlen( $w ) >= 3 && ! in_array( $w, array( 'חברת', 'ניקיון', 'מחיר', 'מחירון', 'שירותי', 'במחיר', 'לכל', 'jpg', 'webp' ), true );
		} ) );
	};
	// One key per picture file, whatever its URL form (http/https, encoded, size suffix, .webp).
	$bk   = function ( $src ) {
		$b = strtolower( rawurldecode( basename( (string) wp_parse_url( $src, PHP_URL_PATH ) ) ) );
		return 'ba:' . preg_replace( '/(?:-\d+x\d+)?(?:\.(?:jpe?g|png|webp))+$/', '', $b );
	};
	$open = function () use ( &$plan, $todo ) {
		return array_values( array_filter( $todo, function ( $pid ) use ( &$plan ) {
			return ! isset( $plan[ $pid ] );
		} ) );
	};
	// The home page hero (its own before/after) is not offered to any other page.
	$hb = cn_v2_before_after();
	if ( $hb ) {
		$used[ $bk( ( $hb[4] ?? $hb[0] )['src'] ) ] = 1; // same pick as v2/home.php
	}
	// 1. The page's own before/after picture.
	foreach ( $todo as $pid ) {
		if ( in_array( $pid, $first, true ) ) {
			continue;
		}
		$ba = cn_v2_page_before_after( (string) get_post_field( 'post_content', $pid ) );
		if ( $ba && empty( $used[ $bk( $ba['src'] ) ] ) ) {
			$plan[ $pid ]              = array( 'ba' => $ba );
			$used[ $bk( $ba['src'] ) ] = 1;
		}
	}
	// The text pages show a plain photo only, so they choose first from the site's clean photos.
	$pool = cn_v2_photo_pool();
	foreach ( $first as $pid ) {
		$mine = $words( get_the_title( $pid ) );
		$best = 0;
		$top  = -1;
		foreach ( $pool as $row ) {
			if ( empty( $used[ $row[0] ] ) ) {
				$sc = count( array_intersect( $mine, $words( $row[1] ) ) );
				if ( $sc > $top ) {
					$top  = $sc;
					$best = (int) $row[0];
				}
			}
		}
		if ( $best ) {
			$plan[ $pid ]  = array( 'photo' => $best );
			$used[ $best ] = 1;
		}
	}
	// 2. Own photo (pages with fewer photos choose first), then 3. the parent's photo.
	$own = array();
	foreach ( $open() as $pid ) {
		$own[ $pid ] = cn_v2_photos( $pid );
	}
	uasort( $own, function ( $a, $b ) {
		return count( $a ) - count( $b );
	} );
	foreach ( $own as $pid => $ids ) {
		foreach ( $ids as $id ) {
			if ( empty( $used[ $id ] ) ) {
				$plan[ $pid ] = array( 'photo' => $id );
				$used[ $id ]  = 1;
				break;
			}
		}
	}
	foreach ( $open() as $pid ) {
		$par = (int) wp_get_post_parent_id( $pid );
		foreach ( $par ? cn_v2_photos( $par ) : array() as $id ) {
			if ( empty( $used[ $id ] ) ) {
				$plan[ $pid ] = array( 'photo' => $id );
				$used[ $id ]  = 1;
				break;
			}
		}
	}
	// 4. Best title match among the clean photos nobody uses yet.
	foreach ( $open() as $pid ) {
		$mine = $words( get_the_title( $pid ) );
		$best = 0;
		$top  = -1;
		foreach ( $pool as $row ) {
			if ( ! empty( $used[ $row[0] ] ) ) {
				continue;
			}
			$sc = count( array_intersect( $mine, $words( $row[1] ) ) );
			if ( $sc > $top ) {
				$top  = $sc;
				$best = (int) $row[0];
			}
		}
		if ( $best && ( $top > 0 || in_array( $pid, $first, true ) ) ) {
			$plan[ $pid ] = array( 'photo' => $best );
			$used[ $best ] = 1;
		}
	}
	// 5. Best match among the site's before/after job photos (650px, not a promo banner).
	$bas = array();
	foreach ( get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'post_status' => 'inherit', 'numberposts' => -1, 'fields' => 'ids' ) ) as $id ) {
		$m = wp_get_attachment_metadata( $id );
		if ( empty( $m['file'] ) || 650 !== (int) ( $m['width'] ?? 0 ) || (int) ( $m['height'] ?? 0 ) < 410 || (int) $m['height'] > 425 ) {
			continue;
		}
		$base = preg_replace( '/\.(?:jpe?g|png)$/i', '', basename( $m['file'] ) );
		if ( preg_match( '#^' . cn_v2_banner_re() . '(?:-\d+)?$#i', $base ) ) {
			continue;
		}
		$src = wp_get_attachment_url( $id );
		if ( $src && empty( $used[ $bk( $src ) ] ) ) {
			$alt   = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
			$bas[] = array( $src, $alt ? $alt : get_the_title( $id ), $alt . ' ' . get_the_title( $id ) . ' ' . str_replace( '-', ' ', rawurldecode( $base ) ) );
		}
	}
	foreach ( $open() as $pid ) {
		$mine = $words( get_the_title( $pid ) );
		$bi   = -1;
		$top  = -1;
		foreach ( $bas as $k => $row ) {
			if ( ! empty( $used[ $bk( $row[0] ) ] ) ) {
				continue;
			}
			$sc = count( array_intersect( $mine, $words( $row[2] ) ) );
			if ( $sc > $top ) {
				$top = $sc;
				$bi  = $k;
			}
		}
		if ( $bi >= 0 ) {
			$plan[ $pid ]                  = array( 'ba' => array( 'src' => $bas[ $bi ][0], 'alt' => $bas[ $bi ][1] ) );
			$used[ $bk( $bas[ $bi ][0] ) ] = 1;
		}
	}
	set_transient( 'cn_v2_hero_plan_6', $plan, DAY_IN_SECONDS );
	return $plan;
}
add_action( 'save_post', function () {
	delete_transient( 'cn_v2_hero_plan_6' );
	delete_transient( 'cn_v2_photo_pool_4' );
} );

/** The planned hero of a page: array( 'photo' => id ) or array( 'ba' => array( src, alt ) ), or empty. */
function cn_v2_hero_of( $pid ) {
	$plan = cn_v2_hero_plan();
	return $plan[ (int) $pid ] ?? array();
}

/** Home and areas hero photo: a real photo already on the site. */
function cn_v2_hero_photo( $pid = 0 ) {
	$h = $pid ? cn_v2_hero_of( $pid ) : array();
	if ( ! empty( $h['photo'] ) && wp_get_attachment_image_url( $h['photo'], 'medium_large' ) ) {
		return wp_get_attachment_image_url( $h['photo'], 'medium_large' );
	}
	$u = wp_upload_dir();
	return $u['baseurl'] . '/2022/05/lifnei-knisa.jpg';
}

/**
 * A clean photo (no text on it) of a page: the site's own job/service photos are 600px wide
 * and landscape, the promo banners are 650/768px wide. Attached photos first, then the content.
 */
function cn_v2_photo( $pid, $skip = array() ) {
	foreach ( cn_v2_photos( $pid ) as $id ) {
		if ( ! in_array( $id, $skip, true ) ) {
			return $id;
		}
	}
	// None of its own: a photo from one of its sub pages.
	foreach ( get_children( array( 'post_parent' => (int) $pid, 'post_type' => 'page', 'post_status' => 'publish', 'fields' => 'ids', 'orderby' => 'menu_order', 'order' => 'ASC' ) ) as $kid ) {
		foreach ( cn_v2_photos( $kid ) as $id ) {
			if ( ! in_array( $id, $skip, true ) ) {
				return $id;
			}
		}
	}
	return 0;
}

/** All clean photos of a page (see cn_v2_photo). */
function cn_v2_photos( $pid ) {
	static $cache = array();
	$pid = (int) $pid;
	if ( ! $pid ) {
		return array();
	}
	if ( isset( $cache[ $pid ] ) ) {
		return $cache[ $pid ];
	}
	$ok  = function ( $id ) {
		$m = wp_get_attachment_metadata( $id );
		if ( ! empty( $m['file'] ) && preg_match( '/המלצ|ביקורת|review|screen|whatsapp|צילום|chevron|%d7%94%d7%9e%d7%9c%d7%a6|%d7%91%d7%99%d7%a7%d7%95%d7%a8%d7%aa/iu', rawurldecode( $m['file'] ) . ' ' . $m['file'] ) ) {
			return false;
		}
		if ( empty( $m['width'] ) || empty( $m['height'] ) || 600 !== (int) $m['width'] ) {
			return false;
		}
		$r = $m['height'] / $m['width'];
		return $r >= 0.55 && $r <= 0.8;
	};
	$ids = get_children( array( 'post_parent' => $pid, 'post_type' => 'attachment', 'post_mime_type' => 'image', 'fields' => 'ids', 'orderby' => 'menu_order ID', 'order' => 'ASC' ) );
	if ( preg_match_all( '/wp-image-(\d+)/', (string) get_post_field( 'post_content', $pid ), $m ) ) {
		$ids = array_merge( (array) $ids, array_map( 'intval', $m[1] ) );
	}
	$cache[ $pid ] = array();
	foreach ( array_unique( array_map( 'intval', (array) $ids ) ) as $id ) {
		if ( $ok( $id ) ) {
			$cache[ $pid ][] = $id;
		}
	}
	return $cache[ $pid ];
}

/**
 * Ariel 17.12: no text banners as the hero picture. A page with no clean photo of its own (and none
 * from its parent) gets the clean site photo whose page title shares the most words with its title.
 */
function cn_v2_photo_pool() {
	$pool = get_transient( 'cn_v2_photo_pool_4' );
	if ( is_array( $pool ) ) {
		return $pool;
	}
	$pool = array();
	foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids' ) ) as $pid ) {
		foreach ( array_diff( cn_v2_photos( $pid ), cn_v2_hero_pins() ) as $id ) {
			$pool[] = array( $id, get_the_title( $pid ) . ' ' . get_post_meta( $id, '_wp_attachment_image_alt', true ) );
		}
	}
	set_transient( 'cn_v2_photo_pool_4', $pool, 12 * HOUR_IN_SECONDS );
	return $pool;
}

function cn_v2_photo_for( $pid ) {
	$words = function ( $t ) {
		return array_unique( array_filter( preg_split( '/[^\p{L}]+/u', (string) $t ), function ( $w ) {
			return mb_strlen( $w ) >= 3 && ! in_array( $w, array( 'חברת', 'ניקיון', 'מחיר', 'מחירון', 'שירותי', 'במחיר', 'לכל' ), true );
		} ) );
	};
	$mine = $words( get_the_title( $pid ) );
	$best = 0;
	$top  = -1;
	foreach ( cn_v2_photo_pool() as $i => $row ) {
		$sc = count( array_intersect( $mine, $words( $row[1] ) ) );
		if ( $sc > $top || ( $sc === $top && ( ( $i + $pid ) % 7 ) === 0 ) ) {
			$top  = $sc;
			$best = (int) $row[0];
		}
	}
	return $best;
}

/**
 * Top menu in the sketch's shape: the same items and links, grouped under
 * "שירותי ניקיון" and "פוליש וליטוש" so the menu fits one row.
 */
function cn_v2_group_menu( $items, $args ) {
	$groups = array(
		-1001 => array( 'שירותי ניקיון', array( 'ניקיון דירות', 'ניקיון משרדים', 'מיוחדים' ) ),
		-1002 => array( 'פוליש וליטוש', array( 'פוליש לרצפה', 'סוגי פוליש', 'ליטוש מרצפות' ) ),
	);
	$order = array( 'דף ראשי', -1001, -1002, 'אזורי שירות', 'מחירון ניקיון', 'המלצות', 'אודות', 'בלוג', 'צור קשר' );
	$top   = array();
	foreach ( $items as $it ) {
		if ( empty( $it->menu_item_parent ) ) {
			$top[ trim( wp_strip_all_tags( $it->title ) ) ] = $it;
		}
	}
	$virt = array();
	foreach ( $groups as $vid => $g ) {
		$kids = array_values( array_filter( array_map( function ( $t ) use ( $top ) {
			return $top[ $t ] ?? null;
		}, $g[1] ) ) );
		if ( ! $kids ) {
			continue;
		}
		$v                   = clone $kids[0];
		$v->ID               = $vid;
		$v->db_id            = $vid;
		$v->menu_item_parent = 0;
		$v->object_id        = 0;
		$v->title            = $g[0];
		$v->classes          = array( 'menu-item', 'menu-item-has-children', 'menu-item-group' );
		$v->current          = false;
		foreach ( $kids as $k ) {
			$k->menu_item_parent = $vid;
			if ( array_intersect( (array) $k->classes, array( 'current-menu-item', 'current-menu-ancestor', 'current-menu-parent', 'current_page_item' ) ) ) {
				$v->classes[] = 'current-menu-ancestor';
			}
		}
		$virt[ $vid ] = $v;
	}
	if ( ! $virt ) {
		return $items;
	}
	// Rebuild: top items in the new order (any other top item at the end), each followed by its subtree.
	$by_parent = array();
	foreach ( $items as $it ) {
		$by_parent[ (int) $it->menu_item_parent ][] = $it;
	}
	foreach ( $virt as $vid => $v ) {
		$by_parent[ $vid ] = array_values( array_filter( $items, function ( $it ) use ( $vid ) {
			return (int) $it->menu_item_parent === $vid;
		} ) );
	}
	$tops = array();
	foreach ( $order as $o ) {
		if ( is_int( $o ) ) {
			if ( isset( $virt[ $o ] ) ) {
				$tops[] = $virt[ $o ];
			}
		} elseif ( isset( $top[ $o ] ) && 0 === (int) $top[ $o ]->menu_item_parent ) {
			$tops[] = $top[ $o ];
		}
	}
	foreach ( $top as $t ) {
		if ( 0 === (int) $t->menu_item_parent && ! in_array( $t, $tops, true ) ) {
			$tops[] = $t;
		}
	}
	$out  = array();
	$walk = function ( $list ) use ( &$walk, &$out, $by_parent ) {
		foreach ( $list as $it ) {
			$out[] = $it;
			if ( ! empty( $by_parent[ (int) $it->db_id ] ) ) {
				$walk( $by_parent[ (int) $it->db_id ] );
			}
		}
	};
	$walk( $tops );
	$i = 0;
	foreach ( $out as $it ) {
		$it->menu_order = ++$i;
	}
	return $out;
}

/**
 * Home numbers band (Ariel 16.12: "רכיב עם נתונים שאנשים אוהבים לשמוע").
 * Real numbers only: Google rating and review count from the cached Google data,
 * 20 years from the site's own text, cities = city pages with their own text.
 */
function cn_v2_stats() {
	$g = function_exists( 'cn_reviews_data' ) ? cn_reviews_data() : array();
	$r = isset( $g['rating'] ) && $g['rating'] ? (float) $g['rating'] : 0;
	$t = isset( $g['total'] ) ? (int) $g['total'] : 0;
	$items = array( array( '20', '+', 'שנות ניסיון', 'בניקיון בתים, משרדים ופוליש' ) );
	if ( $r ) {
		$items[] = array( number_format( $r, 1 ), '★', 'דירוג בגוגל', 'ממוצע הביקורות של לקוחות' );
	}
	if ( $t ) {
		$items[] = array( (string) $t, '+', 'ביקורות בגוגל', 'מלקוחות אמיתיים, אפשר לקרוא' );
	}
	$items[] = array( (string) cn_v2_city_intro( 'count' ), '+', 'ערים ויישובים', 'מחיפה ועד באר שבע' );
	$o = '<section class="sec stats" aria-label="נקי כמו חדש במספרים"><div class="wrap"><div class="stats__head"><h2 class="h2">נקי כמו חדש במספרים</h2></div><ul class="stats__list">';
	foreach ( $items as $it ) {
		$o .= '<li><b class="stats__n"><span data-count="' . esc_attr( $it[0] ) . '">' . esc_html( $it[0] ) . '</span><i>' . esc_html( $it[1] ) . '</i></b><span class="stats__t">' . esc_html( $it[2] ) . '</span><span class="stats__d">' . esc_html( $it[3] ) . '</span></li>';
	}
	$o .= '</ul><a class="stats__more" href="' . esc_url( home_url( '/review/' ) ) . '" rel="nofollow">לכל הביקורות בגוגל ' . cn_v2_svg( 'go' ) . '</a></div></section>';
	echo $o; // phpcs:ignore
}

/**
 * Home bottom text: each H2 section becomes its own card with a photo next to it
 * (Ariel 16.12: a text block must have a matching photo on its other side).
 * Photos are the site's own clean photos, picked by topic.
 */
function cn_v2_text_blocks( $rows ) {
	// Real job photos from the site (Ariel 16.12 23:11: "תמונות אמיתיות מהאתר").
	$pool = array( 2674, 2665, 2675, 2676, 2656, 2664, 2673 );
	$ba   = cn_v2_before_after();
	$out  = array();
	foreach ( $rows as $row ) {
		$parts = preg_split( '/(?=<h2[\s>])/i', (string) $row['html'] );
		$own   = $row['pic'];
		foreach ( $parts as $p ) {
			if ( '' === trim( wp_strip_all_tags( $p ) ) ) {
				continue;
			}
			$p = preg_replace( '#<p>(?:\s|&nbsp;|\xC2\xA0)*</p>#u', '', $p );
			$h = wp_strip_all_tags( preg_match( '#<h2[^>]*>(.*?)</h2>#is', $p, $m ) ? $m[1] : '' );
			if ( false !== mb_strpos( $h, 'איפה לחפש' ) ) {
				$out[] = array( $p, cn_v2_check(), 'rv' ); // Ariel 16.12: reviews already in the slider; interactive checklist here.
				continue;
			}
			if ( false !== mb_strpos( $h, 'מה עושה אותנו' ) && isset( $ba[1] ) ) {
				ob_start();
				cn_v2_ba( $ba[1] );
				$out[] = array( $p, ob_get_clean(), 'ba' );
				continue;
			}
			if ( $own ) {
				$img = '<img src="' . esc_url( $own ) . '" alt=""' . cn_img_dims( $own ) . ' loading="lazy" decoding="async">';
				$own = '';
			} else {
				$id  = array_shift( $pool );
				$alt = $id ? (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) : '';
				$img = $id ? wp_get_attachment_image( $id, 'full', false, array( 'loading' => 'lazy', 'decoding' => 'async', 'alt' => $alt ? $alt : get_the_title( $id ) ) ) : '';
			}
			$out[] = array( $p, $img, 'pic' );
		}
	}
	$i = 0;
	foreach ( $out as $b ) {
		$i++;
		echo '<div class="blk blk--' . esc_attr( $b[2] ) . ( 0 === $i % 2 ? ' blk--rev' : '' ) . '"><div class="blk__txt prose">' . $b[0] . '</div>'; // phpcs:ignore
		if ( $b[1] ) {
			echo '<div class="blk__pic">' . $b[1] . '</div>'; // phpcs:ignore
		}
		echo '</div>';
	}
}

/** Google reviews card next to the "where to find recommendations" text. Real cached Google data. */
function cn_v2_reviews_card() {
	$d    = cn_reviews_data();
	$list = array_values( array_filter( (array) $d['reviews'], function ( $r ) {
		return 5 === (int) $r['rating'] && mb_strlen( (string) $r['text'] ) > 40;
	} ) );
	$rate = rtrim( rtrim( number_format( (float) $d['rating'], 1, '.', '' ), '0' ), '.' );
	$star = str_repeat( '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2l3 6.6 7 .7-5.3 4.8 1.6 7L12 17.5 5.7 21l1.6-7L2 9.3l7-.7z"/></svg>', 5 );
	$o    = '<div class="rvc"><div class="rvc__top"><span class="rvc__g" aria-hidden="true">G</span><div><b class="rvc__rate">' . esc_html( $rate ) . '</b><span class="rvc__stars">' . $star . '</span><span class="rvc__total">לפי ' . (int) $d['total'] . ' ביקורות בגוגל</span></div></div><ul class="rvc__list">';
	foreach ( array_slice( $list, 0, 2 ) as $r ) {
		$o .= '<li><span class="rvc__stars rvc__stars--sm">' . $star . '</span><p>' . esc_html( wp_trim_words( (string) $r['text'], 26, '…' ) ) . '</p><b>' . esc_html( $r['name'] ) . '</b></li>';
	}
	return $o . '</ul><a class="btn btn--line rvc__btn" href="' . esc_url( home_url( '/review/' ) ) . '" target="_blank" rel="noopener"><span>לכל הביקורות בגוגל</span>' . cn_v2_svg( 'go' ) . '</a></div>';
}

/** Trust strip with real numbers only. */
/** Home trust card exactly as in the sketch: 4 line icons, title and line, dividers. */
function cn_v2_trust_home() {
	$o = '<svg class="ti" viewBox="0 0 48 48" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">';
	$i = array(
		'award' => $o . '<circle cx="24" cy="19" r="11"/><circle cx="24" cy="19" r="6.5"/><path d="M17 28l-4 13 6-2.5 3.5 5L26 31M31 28l4 13-6-2.5-3.5 5"/></svg>',
		'team'  => $o . '<circle cx="24" cy="15" r="5"/><circle cx="12" cy="19" r="4"/><circle cx="36" cy="19" r="4"/><path d="M15 38v-4a9 9 0 0 1 18 0v4zM5 36v-2a7 7 0 0 1 9-6.6M43 36v-2a7 7 0 0 0-9-6.6"/></svg>',
		'spray' => $o . '<path d="M19 6h9v6h-9zM21 12v5M28 8h6M31 4l3 2M31 12l3-2"/><path d="M17 17h13a3 3 0 0 1 3 3v21a3 3 0 0 1-3 3H17a3 3 0 0 1-3-3V20a3 3 0 0 1 3-3z"/><path d="M14 26h19"/></svg>',
		'cal'   => $o . '<rect x="7" y="10" width="34" height="31" rx="4"/><path d="M7 19h34M16 6v8M32 6v8M15 26h3M23 26h3M31 26h3M15 33h3M23 33h3"/></svg>',
	);
	$items = array(
		array( 'award', 'ניסיון של 20 שנה', 'אלפי לקוחות מרוצים' ),
		array( 'team', 'צוות מקצועי ומיומן', 'עם הכשרה ייעודית' ),
		array( 'spray', 'חומרי ניקוי איכותיים', 'ובטוחים לשימוש' ),
		array( 'cal', 'הגעה בזמן', 'בפריסה ארצית' ),
	);
	echo '<ul class="trust trust--sk">';
	foreach ( $items as $it ) {
		echo '<li>' . $i[ $it[0] ] . '<div><b>' . esc_html( $it[1] ) . '</b><span>' . esc_html( $it[2] ) . '</span></div></li>'; // phpcs:ignore
	}
	echo '</ul>';
}

function cn_v2_trust() {
	$r      = cn_reviews_data();
	$rate   = rtrim( rtrim( number_format( (float) $r['rating'], 1, '.', '' ), '0' ), '.' );
	$cities = count( cn_v2_cities() );
	?>
<ul class="trust">
	<li><?php echo cn_v2_svg( 'star' ); // phpcs:ignore ?><div><b><?php echo esc_html( $rate ); ?> בגוגל</b><span>לפי <?php echo (int) $r['total']; ?> ביקורות</span></div></li>
	<li><?php echo cn_v2_svg( 'shield' ); // phpcs:ignore ?><div><b>20 שנות ניסיון</b><span>אסף יחזקאל, בעלים ומנהל עבודה</span></div></li>
	<li><?php echo cn_v2_svg( 'pin' ); // phpcs:ignore ?><div><b>פריסה ארצית</b><span>צוותים ב-<?php echo (int) $cities; ?> ערים</span></div></li>
	<li><?php echo cn_v2_svg( 'team' ); // phpcs:ignore ?><div><b>צוות שלם עם ציוד</b><span>מגיעים עם כל הציוד והחומרים</span></div></li>
</ul>
	<?php
}

/** Before/after drag slider for one combined image (before = right half, after = left half). */
function cn_v2_ba( $img, $cls = '', $alt = '' ) {
	if ( ! $img ) {
		return;
	}
	$src = esc_url( $img['src'] );
	?>
<figure class="ba <?php echo esc_attr( $cls ); ?>" style="--ba-img:url('<?php echo $src; // phpcs:ignore ?>')">
	<div class="ba__stage">
		<?php if ( $alt ) : // Ariel 17.12: a real picture whose alt is the page H1, under the slider layers. ?><img class="ba__img" src="<?php echo $src; // phpcs:ignore ?>" alt="<?php echo esc_attr( $alt ); ?>" fetchpriority="high"><?php endif; ?>
		<div class="ba__side ba__side--after" role="img" aria-label="<?php echo esc_attr( 'אחרי: ' . $img['alt'] ); ?>"></div>
		<div class="ba__side ba__side--before" role="img" aria-label="<?php echo esc_attr( 'לפני: ' . $img['alt'] ); ?>"></div>
		<span class="ba__handle" aria-hidden="true"><?php echo cn_v2_svg( 'arrow' ) . cn_v2_svg( 'arrow', 'flip' ); // phpcs:ignore ?></span>
		<input class="ba__range" type="range" min="0" max="100" value="50" aria-label="הזיזו כדי להשוות לפני ואחרי">
	</div>
</figure>
	<?php
}

/**
 * Lead form behind the calculator: the sidebar form (CF7 id 97, same mail as before).
 * Returns the field names of its first three fields (name, phone, area) or null.
 */
function cn_v2_calc_form() {
	static $out = false;
	if ( false !== $out ) {
		return $out;
	}
	$out = null;
	if ( ! function_exists( 'cn_form_tags' ) || 'wpcf7_contact_form' !== get_post_type( 97 ) ) {
		return $out;
	}
	$names = array();
	foreach ( cn_form_tags( (string) get_post_meta( 97, '_form', true ) ) as $t ) {
		if ( 'submit' !== $t['type'] && '' !== $t['name'] ) {
			$names[] = $t['name'];
		}
	}
	if ( count( $names ) >= 3 ) {
		$out = array( 'id' => 97, 'name' => $names[0], 'tel' => $names[1], 'note' => $names[2] );
	}
	return $out;
}

/**
 * Price calculator, fed by the real price list. The price stays hidden until the visitor
 * leaves a name and phone (sent as a normal lead, same mail as the sidebar form).
 */
function cn_v2_calc( $variant = '' ) {
	$data = cn_v2_prices();
	$lf   = cn_v2_calc_form();
	$uid  = 'calc' . wp_rand( 100, 999999 );
	// Ariel 17.12: on polish / floor pages the calculator is a floor-polish calculator
	// (price per m2 by floor type first, then polish for businesses and apartment + polish).
	$cn_pol = false;
	$cn_lit = true;
	if ( is_page() && ! is_front_page() ) {
		foreach ( array_merge( array( get_the_ID() ), get_post_ancestors( get_the_ID() ) ) as $cn_a ) {
			if ( preg_match( '/פוליש|ליטוש|הברקת|רצפ/u', get_the_title( $cn_a ) ) ) {
				$cn_pol = true;
				break;
			}
		}
	}
	if ( $cn_pol ) {
		$data = array( 'floor' => $data['floor'], 'biz' => $data['biz'], 'polish' => $data['polish'] );
		// Ariel 28.12: polish pages show polish prices by type; pages about ליטוש keep the ליטוש price list.
		$cn_lit = false !== mb_strpos( get_the_title(), 'ליטוש' );
		if ( ! $cn_lit ) {
			$data['floor'] = array(
				'label' => 'פוליש לרצפה (מחיר למ"ר)',
				'by'    => 'm2',
				'rows'  => array( 'פוליש קריסטל' => array( 20, 30 ), 'פוליש ווקס' => array( 15, 20 ), 'פוליש אקרילי' => array( 10, 15 ) ),
			);
		}
	}
	$cn_ic = array( 'reno' => 'spray', 'polish' => 'spark', 'floor' => 'award', 'biz' => 'team' );
	$cn_sub = array( 'reno' => 'דירה או בית אחרי עבודות', 'polish' => 'ניקיון מלא + פוליש לרצפה', 'floor' => $cn_lit ? 'מחיר לפי מ"ר וסוג רצפה' : 'מחיר לפי מ"ר וסוג פוליש', 'biz' => 'חנות, משרד, מסעדה או אולם' );
	$cn_first = array_key_first( $data );
	?>
<form class="calc calc--pro <?php echo esc_attr( $variant ); ?>" data-prices="<?php echo esc_attr( wp_json_encode( $data ) ); ?>"<?php if ( $lf ) : ?> data-lead="<?php echo esc_attr( wp_json_encode( $lf ) ); ?>"<?php endif; ?> novalidate>
	<div class="calc__head"><?php echo cn_v2_svg( 'calc' ); // phpcs:ignore ?><div><b><?php echo $cn_pol ? 'כמה יעלה הפוליש?' : 'כמה זה יעלה?'; ?></b><small>3 צעדים קצרים, הערכה לפי המחירון שלנו</small></div></div>
	<ol class="calc__steps" aria-hidden="true"><li class="is-on"><i>1</i>השירות</li><li><i>2</i>הפרטים</li><li><i>3</i>המחיר</li></ol>
	<fieldset class="calc__step" data-step="1">
		<legend>מה צריך לעשות?</legend>
		<div class="calc__tiles">
		<?php foreach ( $data as $k => $sv ) : ?>
			<label class="calc__tile"><input type="radio" name="svc" value="<?php echo esc_attr( $k ); ?>"<?php checked( $k, $cn_first ); ?>><span><?php echo cn_v2_svg( $cn_ic[ $k ] ?? 'spark' ); // phpcs:ignore ?><b><?php echo esc_html( preg_replace( '/\s*\(.*\)$/u', '', $sv['label'] ) ); ?></b><small><?php echo esc_html( $cn_sub[ $k ] ?? '' ); ?></small></span></label>
		<?php endforeach; ?>
		</div>
	</fieldset>
	<fieldset class="calc__step" data-step="2" hidden>
		<legend>ספרו לנו קצת על העבודה</legend>
		<div class="calc__row calc__rooms"><span class="calc__lbl">כמה חדרים?</span><div class="calc__pills"><?php for ( $i = 1; $i <= 6; $i++ ) : ?><label><input type="radio" name="rooms" value="<?php echo (int) $i; ?>"<?php checked( 3, $i ); ?>><span><?php echo 6 === $i ? '6+' : (int) $i; ?></span></label><?php endfor; ?></div></div>
		<div class="calc__row calc__floor" hidden><span class="calc__lbl"><?php echo $cn_lit ? 'סוג הרצפה' : 'סוג הפוליש'; ?></span><div class="calc__pills calc__pills--wrap"><?php $cn_j = 0; foreach ( $data['floor']['rows'] as $k => $r ) : ?><label><input type="radio" name="floor" value="<?php echo esc_attr( $k ); ?>"<?php checked( 0, $cn_j++ ); ?>><span><?php echo esc_html( $k ); ?></span></label><?php endforeach; ?></div></div>
		<div class="calc__row calc__m2" hidden><span class="calc__lbl">שטח: <output>80</output> מ"ר</span><input name="m2" type="range" min="10" max="500" step="5" value="80" aria-label="שטח במ&quot;ר"></div>
		<label class="calc__row calc__biz" hidden><span class="calc__lbl">גודל העסק</span><select name="biz"><?php foreach ( $data['biz']['rows'] as $k => $r ) : ?><option><?php echo esc_html( $k ); ?></option><?php endforeach; ?></select></label>
		<div class="calc__row"><span class="calc__lbl">מה המצב היום?</span><div class="calc__pills"><label><input type="radio" name="cond" value="0"><span>שמור</span></label><label><input type="radio" name="cond" value="1" checked><span>רגיל</span></label><label><input type="radio" name="cond" value="2"><span>מוזנח / עבודה כבדה</span></label></div></div>
		<div class="calc__row"><span class="calc__lbl">תוספות <small>(נתמחר בשיחה)</small></span><div class="calc__checks"><?php foreach ( array( 'חלונות ותריסים', 'ארונות מבפנים', 'מרפסת', 'מקרר ותנור' ) as $cn_x ) : ?><label><input type="checkbox" name="extra" value="<?php echo esc_attr( $cn_x ); ?>"><span><?php echo esc_html( $cn_x ); ?></span></label><?php endforeach; ?></div></div>
		<div class="calc__row"><span class="calc__lbl">מתי?</span><div class="calc__pills"><?php foreach ( array( 'בהקדם', 'השבוע', 'גמיש' ) as $cn_i => $cn_w ) : ?><label><input type="radio" name="when" value="<?php echo esc_attr( $cn_w ); ?>"<?php checked( 2, $cn_i ); ?>><span><?php echo esc_html( $cn_w ); ?></span></label><?php endforeach; ?></div></div>
	</fieldset>
	<fieldset class="calc__step" data-step="3" hidden>
		<legend>לאן לשלוח את ההערכה?</legend>
		<ul class="calc__sum"></ul>
		<?php if ( $lf ) : ?>
		<div class="calc__grid">
			<label class="calc__name">שם מלא<input name="cname" type="text" autocomplete="name" required placeholder="השם שלכם"></label>
			<label class="calc__tel">טלפון<input name="ctel" type="tel" inputmode="tel" autocomplete="tel" required placeholder="050-0000000"></label>
		</div>
		<label class="calc__terms"><input type="checkbox" name="cterms" required> <span>אני מאשר/ת את <a href="<?php echo esc_url( home_url( '/' . rawurlencode( 'תנאי-שימוש' ) . '/' ) ); ?>" target="_blank">תנאי השימוש</a> ו<a href="<?php echo esc_url( home_url( '/' . rawurlencode( 'מדיניות-פרטיות' ) . '/' ) ); ?>" target="_blank">מדיניות הפרטיות</a></span></label>
		<?php endif; ?>
	</fieldset>
	<div class="calc__nav">
		<button class="btn btn--ghost calc__back" type="button" hidden><?php echo cn_v2_svg( 'arrow', 'flip' ); // phpcs:ignore ?><span>חזרה</span></button>
		<button class="btn btn--mint calc__next" type="button"><span>המשך</span><?php echo cn_v2_svg( 'go' ); // phpcs:ignore ?></button>
		<?php if ( $lf ) : ?><button class="btn btn--mint calc__go" type="submit" hidden><?php echo cn_v2_svg( 'calc' ); // phpcs:ignore ?><span>הציגו לי את המחיר</span></button><?php endif; ?>
	</div>
	<p class="calc__msg" role="status" aria-live="polite"></p>
	<div class="calc__out" aria-live="polite" hidden><span>הערכת מחיר</span><b class="calc__price">—</b><small class="calc__desc"></small><small>לפי המחירון באתר. המחיר הסופי נקבע אחרי שיחה קצרה.</small></div>
	<a class="btn btn--wa btn--block calc__wa" href="<?php echo esc_url( CN_WA_URL ); ?>" target="_blank" rel="noopener" hidden><?php echo cn_v2_svg( 'wa' ); // phpcs:ignore ?><span>לתיאום מהיר בוואטסאפ</span></a>
</form>
	<?php
}

/** Dark CTA band (sketch: navy band, real photo at the sides, title, two buttons). */
function cn_v2_cta_band( $title = 'מחפשים שירות ניקיון מקצועי, אמין וזמין?', $sub = 'צרו איתנו קשר עוד היום וקבלו הצעת מחיר משתלמת, ללא התחייבות.' ) {
	?>
<section class="band" style="--band-img:url('<?php echo esc_url( cn_v2_hero_photo() ); ?>')">
	<div class="wrap band__in">
		<h2 class="band__t"><?php echo esc_html( $title ); ?></h2>
		<p><?php echo esc_html( $sub ); ?></p>
		<?php cn_v2_ctas( 'ctas--band', 'קבלו הצעת מחיר עכשיו' ); ?>
	</div>
</section>
	<?php
}

/** Admin helper: the preview key, so the review link can be shared with Ariel. */
add_action( 'wp_ajax_cn_v2_key', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( '', 403 );
	}
	wp_send_json( array( 'key' => cn_v2_key() ) );
} );

/**
 * Sidebar of inner pages: calculator, form, the site's own testimonials (page 34),
 * Google reviews and "new on the site". Same blocks as the old sidebar.php, plus the calculator.
 */
function cn_v2_sidebar( $calc = true ) {
	// Ariel 16.12 23:13: the side holds the form only, sticky at the top on desktop; the calculator
	// sits in the content after the second paragraph, and on mobile the form moves to mid page.
	unset( $calc );
	// Ariel 19.12: one form per page, in the middle of the text (cn_v2_content puts it there on every
	// screen size), so the side column no longer holds a form.
	echo '<aside class="layout__side">';
	// "חדש באתר" (was in the old sidebar): the 5 most recently updated pages.
	$cn_new = get_posts( array( 'post_type' => 'page', 'numberposts' => 5, 'orderby' => 'modified', 'order' => 'DESC', 'post__not_in' => array( get_the_ID() ) ) );
	if ( $cn_new ) {
		echo '<div class="card news"><h2 class="news__t">' . cn_v2_svg( 'spark' ) . 'חדש באתר</h2><ul class="news__l">'; // phpcs:ignore
		foreach ( $cn_new as $cn_p ) {
			echo '<li><a href="' . esc_url( get_permalink( $cn_p ) ) . '">' . esc_html( get_the_title( $cn_p ) ) . '</a><time datetime="' . esc_attr( get_post_modified_time( 'c', false, $cn_p ) ) . '">עודכן ב-' . esc_html( get_post_modified_time( 'd/m/y', false, $cn_p ) ) . '</time></li>';
		}
		echo '</ul></div>';
	}
	echo '</aside>';
}

/**
 * Page content for the v2 templates: the old 768x392 promo banners become one banner in the new
 * design, centered promo lines become one card, the calculator goes after the second paragraph
 * and a slot in the middle receives the form on mobile.
 */
/** The page's one contact form (CF7 97 from the options), as the navy card. */
function cn_v2_side_form() {
	$cn_sf = get_field( 'sidebar_contact_form', 'option' );
	if ( ! $cn_sf ) {
		return '';
	}
	return '<div class="card side-form"><h2 class="card__t">' . wp_kses_post( get_field( 'sidebar_form_heading', 'option' ) ) . '</h2><p class="card__s">' . wp_kses_post( get_field( 'sidebar_form_number', 'option' ) ) . '</p>' . $cn_sf . '</div>';
}

/** One key per picture file, whatever its URL form (encoded, size suffix, .webp). */
function cn_v2_img_key( $src ) {
	$b = strtolower( rawurldecode( basename( (string) wp_parse_url( (string) $src, PHP_URL_PATH ) ) ) );
	return preg_replace( '/(?:-\d+x\d+)?(?:\.(?:jpe?g|png|webp))+$/', '', $b );
}

/** The hero shows this picture; cn_v2_content() then leaves it out of the text (Ariel 18.12). */
function cn_v2_set_hero_src( $src ) {
	$GLOBALS['cn_hero_key'] = $src ? cn_v2_img_key( $src ) : '';
}

function cn_v2_content( $calc = true ) {
	// Ariel 18.12: no Asaf box (cn-xp) at the top of the text, as removed from pages 17 and 497. Render only.
	$html = preg_replace( '#<div class="cn-xp">.*?<!--/cn-expert-->\s*#s', '', get_the_content() );
	// Ariel 19.12: "מספיק טופס אחד באמצע העמוד". The forms written inside the text are not shown;
	// the one form goes in the middle (slot below). Render only: the content in the DB is not touched.
	$html = apply_filters( 'the_content', preg_replace( '#\[contact-form(?:-7)?\b[^\]]*\]#i', '', $html ) );
	// Ariel 18.12: a picture shown in the page hero is not shown again inside the text.
	$cn_hk = (string) ( $GLOBALS['cn_hero_key'] ?? '' );
	if ( '' !== $cn_hk ) {
		$html = preg_replace_callback( '#(?:<a[^>]*>\s*)?<img[^>]*\bsrc="([^"]*)"[^>]*>(?:\s*</a>)?#i', function ( $m ) use ( $cn_hk ) {
			return cn_v2_img_key( html_entity_decode( $m[1] ) ) === $cn_hk ? '<!--cn-hero-->' : $m[0];
		}, $html );
		// A short centred title line right above that picture belongs to it and goes too.
		$html = preg_replace_callback( '#<p[^>]*text-align:\s*center[^>]*>((?:(?!</p>).){1,300})</p>\s*(?:<p[^>]*>\s*)?<!--cn-hero-->#isu', function ( $m ) {
			$t = trim( wp_strip_all_tags( $m[1] ) );
			return ( false === stripos( $m[1], '<a ' ) && '' !== $t && mb_strlen( $t ) <= 70 ) ? '<!--cn-hero-->' : $m[0];
		}, $html );
		$html = str_replace( '<!--cn-hero-->', '', $html );
	}
	// Ariel 17.12 00:13: a trailing FAQ heading at the end of the content belongs above the FAQ list,
	// after the sub-page links. Move it there (same heading text, so SEO is unchanged).
	$GLOBALS['cn_faq_h'] = '';
	if ( preg_match( '#<h2[^>]*>((?:(?!</h2>).)*שאלות(?:(?!</h2>).)*)</h2>\s*(?:<p>\s*(?:&nbsp;)?\s*</p>\s*)*$#su', $html, $cn_fm ) ) {
		$GLOBALS['cn_faq_h'] = wp_strip_all_tags( $cn_fm[1] );
		$html = substr( $html, 0, - strlen( $cn_fm[0] ) );
	}
	// Ariel 17.12 16:02: no banner of any kind inside the text. The old 768x392 banners and the 650px
	// promo banners (blue strip with the phone number; found by a scan of all pages, listed by file name).
	// Render only: the content in the DB is not touched. Infographics, before/after and reviews stay.
	$cn_bn = cn_v2_banner_re();
	$html  = preg_replace_callback( '#(?:<a[^>]*>\s*)?<img[^>]*>(?:\s*</a>)?#i', function ( $m ) use ( $cn_bn ) {
		if ( preg_match( '#\bwidth="768"[^>]*\bheight="392"#i', $m[0] ) ) {
			return '';
		}
		if ( preg_match( '#\bsrc="[^"]*/' . $cn_bn . '(?:-\d+)?(?:-\d+x\d+)?\.(?:jpe?g|png)(?:\.webp)?"#i', $m[0] ) ) {
			return '';
		}
		return $m[0];
	}, $html );
	// Empty spacer paragraphs (and the ones the removed banners leave) only make white gaps.
	$html = preg_replace( '~<p[^>]*>(?:\s|&nbsp;|&#160;|\x{a0}|<br\s*/?>)*</p>~iu', '', $html );
	// Centered "call us" lines (a label with חייגו / לטלפון and the phone number) become one call button row,
	// so they are not shown as feature tiles (Ariel 17.12).
	$cn_tel = '(?:0\d{1,2}-?\d{3,4}-?\d{3,4})';
	$html   = preg_replace_callback( '#<p[^>]*text-align:\s*center[^>]*>((?:(?!</p>).)*(?:חייג|לטלפון|התקשרו)(?:(?!</p>).)*)</p>\s*(?:<p[^>]*text-align:\s*center[^>]*>((?:(?!</p>).)*' . $cn_tel . '(?:(?!</p>).)*)</p>)?#isu', function ( $m ) use ( $cn_tel ) {
		$all = wp_strip_all_tags( $m[1] . ' ' . ( isset( $m[2] ) ? $m[2] : '' ) );
		if ( ! preg_match( '#' . $cn_tel . '#', $all, $num ) ) {
			return $m[0];
		}
		// Ariel 17.12 15:19: not needed inside the text (sticky call + WhatsApp buttons and the in-text form are there).
		return '';
	}, $html );
	$html = preg_replace_callback( '#(?:<p[^>]*text-align:\s*center[^>]*>(?:(?!</p>).)*</p>\s*){3,}#is', function ( $m ) {
		return '<div class="promo">' . $m[0] . '</div>';
	}, $html );
	// Top level paragraph ends only (not inside the promo card or tables).
	$parts = preg_split( '#(</p>)#i', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	$ends  = array();
	$depth = 0;
	$pos   = 0;
	foreach ( $parts as $k => $pc ) {
		if ( '</p>' === strtolower( $pc ) ) {
			if ( 0 === $depth ) {
				$ends[] = $k;
			}
			continue;
		}
		$depth += preg_match_all( '#<(div|table|ul|ol|blockquote)\b#i', $pc ) - preg_match_all( '#</(div|table|ul|ol|blockquote)>#i', $pc );
		$depth  = max( 0, $depth );
	}
	if ( $calc && count( $ends ) >= 2 ) {
		ob_start();
		echo '<div class="calc-inline">';
		cn_v2_calc( 'calc--side' );
		echo '</div>';
		$parts[ $ends[1] ] .= ob_get_clean();
	}
	// Long pages get the call to action band inside the text too (Ariel 16.12 23:20).
	if ( count( $ends ) >= 10 ) {
		ob_start();
		cn_v2_ctas( 'ctas--band', 'קבלו הצעת מחיר עכשיו' );
		$parts[ $ends[ (int) floor( count( $ends ) * 0.72 ) ] ] .= '<div class="band band--in" style="--band-img:url(\'' . esc_url( cn_v2_hero_photo() ) . '\')"><div class="band__in"><b class="band__t">מחפשים שירות ניקיון מקצועי, אמין וזמין?</b><p>צרו איתנו קשר עוד היום וקבלו הצעת מחיר משתלמת, ללא התחייבות.</p>' . ob_get_clean() . '</div></div>';
	}
	$cn_slot = '<div class="mform-slot">' . cn_v2_side_form() . '</div>';
	if ( count( $ends ) >= 4 ) {
		$mid = $ends[ (int) floor( count( $ends ) / 2 ) ];
		$parts[ $mid ] .= $cn_slot;
	} elseif ( $ends ) {
		$parts[ end( $ends ) ] .= $cn_slot;
	} else {
		$parts[] = $cn_slot;
	}
	echo implode( '', $parts ); // phpcs:ignore
}

/** Promo banner in the new design (replaces the old blue 768x392 image banners on v2 pages). */
function cn_v2_banner( $title ) {
	$title = trim( (string) $title ) ? trim( (string) $title ) : get_the_title();
	$ph    = cn_v2_photo( get_the_ID() );
	$o     = '<div class="pbn' . ( $ph ? '' : ' pbn--np' ) . '"><div class="pbn__in"><span class="pbn__brand">' . cn_v2_logo( true ) . '</span><b class="pbn__t">' . esc_html( $title ) . '</b><ul class="pbn__l"><li>צוות מקצועי עם 20 שנות ניסיון</li><li>ציוד וחומרי ניקוי מקצועיים ובטוחים</li><li>הצעת מחיר מהירה, בלי התחייבות</li></ul>';
	$o    .= '<div class="pbn__cta"><a class="btn btn--mint" href="' . esc_url( CN_WA_URL ) . '" target="_blank" rel="noopener"><span>הצעת מחיר בוואטסאפ</span>' . cn_v2_svg( 'go' ) . '</a><a class="btn btn--light" href="tel:' . esc_attr( CN_PHONE_TEL ) . '">' . cn_v2_svg( 'phone' ) . '<span>' . esc_html( CN_PHONE_TXT ) . '</span></a></div></div>';
	if ( $ph ) {
		$o .= '<div class="pbn__pic">' . wp_get_attachment_image( $ph, 'medium_large', false, array( 'loading' => 'lazy', 'alt' => '' ) ) . '</div>';
	}
	return $o . '</div>';
}

/** Sub pages of a category page as cards, right after its text (Ariel 16.12 23:17). */
function cn_v2_children( $pid ) {
	$kids = get_children( array( 'post_parent' => (int) $pid, 'post_type' => 'page', 'post_status' => 'publish', 'orderby' => 'menu_order title', 'order' => 'ASC' ) );
	if ( ! $kids ) {
		return array();
	}
	echo '<section class="kids"><h2 class="h2">' . esc_html( 'כל סוגי ' . preg_replace( '/^סוגי\s+/u', '', get_the_title( $pid ) ) ) . '</h2><div class="kids__grid">';
	$used = array();
	foreach ( $kids as $k ) {
		$ph     = cn_v2_photo( $k->ID, $used );
		if ( ! $ph ) {
			$ph = (int) get_post_thumbnail_id( $k->ID );
		}
		if ( ! $ph && preg_match( '/wp-image-(\d+)/', (string) $k->post_content, $km ) ) {
			$ph = (int) $km[1];
		}
		$used[] = $ph;
		$d      = wp_trim_words( wp_strip_all_tags( cn_seo_vars( (string) get_post_meta( $k->ID, '_yoast_wpseo_metadesc', true ), $k ) ), 18, '…' );
		if ( ! $d ) {
			$d = wp_trim_words( wp_strip_all_tags( strip_shortcodes( $k->post_content ) ), 18, '…' );
		}
		echo '<a class="kid" href="' . esc_url( get_permalink( $k ) ) . '"><span class="kid__img">' . ( $ph ? wp_get_attachment_image( $ph, 'medium_large', false, array( 'loading' => 'lazy', 'alt' => '' ) ) : '' ) . '</span><b class="kid__t">' . esc_html( get_the_title( $k ) ) . '</b>' . ( $d ? '<span class="kid__d">' . esc_html( $d ) . '</span>' : '' ) . '<span class="kid__more">לפרטים ' . cn_v2_svg( 'go' ) . '</span></a>'; // phpcs:ignore
	}
	echo '</div></section>';
	return wp_list_pluck( $kids, 'ID' );
}

/**
 * The other sidebar blocks (testimonials, Google reviews, "new on the site"), shown as a row
 * of cards under the page so the calculator and form can stay in view while scrolling.
 */
function cn_v2_side_extra( $form = false ) {
	if ( ! $form ) {
		return;
	}
	echo '<div class="wrap side-grid"><div class="layout__side">';
	if ( $form ) {
		$cn_sf = get_field( 'sidebar_contact_form', 'option' );
		if ( $cn_sf ) {
			echo '<div class="card side-form"><h2 class="card__t">' . wp_kses_post( get_field( 'sidebar_form_heading', 'option' ) ) . '</h2><p class="card__s">' . wp_kses_post( get_field( 'sidebar_form_number', 'option' ) ) . '</p>' . $cn_sf . '</div>'; // phpcs:ignore
		}
	}
	?>
		<?php // Ariel 17.12: testimonials + reviews cards removed everywhere; the Google reviews roller section replaces them. ?>
		<?php
		$cn_new = get_posts( array( 'post_type' => 'page', 'posts_per_page' => 5, 'orderby' => 'modified', 'order' => 'DESC' ) );
		// "חדש באתר" now sits in the side column under the form; show it here only where there is no side column.
		if ( $cn_new && $form ) :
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
	<?php
	echo '</div></div>';
}

/** Author box (Asaf), same fields and same hide switch as the old page.php / single.php. */
function cn_v2_author() {
	?>
		<?php
		$cn_hide_author = get_field( 'show_author_info' );
		if ( ! ( $cn_hide_author && in_array( 'yes', (array) $cn_hide_author, true ) ) ) :
			$cn_apic = get_field( 'author_picture', 'option' );
			?>
		<aside class="author author--v2" aria-label="על הכותב">
			<div class="author__side">
				<?php if ( $cn_apic ) : ?><span class="author__pic"><img src="<?php echo esc_url( bfi_thumb( $cn_apic, array( 'width' => 240, 'height' => 240 ) ) ); ?>" alt="<?php echo esc_attr( wp_strip_all_tags( get_field( 'author_name', 'option' ) ) ); ?>" width="120" height="120" loading="lazy"><i aria-hidden="true"><?php echo cn_v2_svg( 'check' ); // phpcs:ignore ?></i></span><?php endif; ?>
				<span class="author__eyebrow"><?php echo wp_kses_post( get_field( 'author_sub_heading', 'option' ) ); ?></span>
				<h3 class="author__name"><?php echo wp_kses_post( get_field( 'author_name', 'option' ) ); ?></h3>
				<p class="author__job"><?php echo wp_kses_post( get_field( 'author_job_position', 'option' ) ); ?></p>
				<ul class="author__facts"><li><b>20+</b>שנות ניסיון</li><li><b><?php echo esc_html( cn_v2_rate() ); ?>★</b>בגוגל</li></ul>
			</div>
			<div class="author__body">
				<span class="author__q" aria-hidden="true">&rdquo;</span>
				<div class="author__txt"><?php echo preg_replace( '#<p>(?:(?!</p>).)*זמין עבורכם במספר(?:(?!</p>).)*</p>#us', '', (string) get_field( 'author_description', 'option' ) ); // phpcs:ignore ?></div>
				<?php cn_v2_ctas( 'ctas--author', 'שאלה לאסף בוואטסאפ' ); ?>
			</div>
		</aside>
		<?php endif; ?>
	<?php
}

/** The site logo (sketch: house mark + name in Heebo). One logo for every page; $light for navy backgrounds. */
function cn_v2_logo( $light = false ) {
	$mark = '<svg class="lg__mark" viewBox="0 0 64 58" aria-hidden="true" fill="none" stroke-linecap="round" stroke-linejoin="round"><path d="M43 14V4h6v14z" fill="#3ccf91"/><path d="M5 27 32 5l27 22" stroke="currentColor" stroke-width="4.2"/><path d="M12 22v30M52 22v30H33" stroke="currentColor" stroke-width="4.2"/><path d="M2 52h22" stroke="currentColor" stroke-width="4.2"/><path d="M6 45h19" stroke="#3ccf91" stroke-width="3.4"/><path d="M33 26l1.7 5.3L40 33l-5.3 1.7L33 40l-1.7-5.3L26 33l5.3-1.7z" fill="#3ccf91"/><path d="M42 39l.9 2.6 2.6.9-2.6.9L42 46l-.9-2.6-2.6-.9 2.6-.9z" fill="#3ccf91"/></svg>';
	return '<a class="lg' . ( $light ? ' lg--light' : '' ) . '" href="' . esc_url( home_url( '/' ) ) . '" aria-label="נקי כמו חדש - חברת ניקיון, לדף הבית">' . $mark . '<span class="lg__txt"><b class="lg__name">נקי כמו חדש</b><span class="lg__sub">שירותי ניקיון מקצועיים</span></span></a>';
}

/**
 * Hero text of the city pages: each city gets its own line with its real neighborhoods
 * (Ariel 16.12: not the shared meta description). The meta description is unchanged.
 */
function cn_v2_city_intro( $id ) {
	$n = array(
		251  => array( 'מרכז הכרמל, אחוזה, רמת אלון, נווה שאנן, דניה, רמות רמז, בת גלים וקריית חיים', 'דירות בבניינים גבוהים עם נוף לים ובתים צמודי קרקע על הכרמל' ),
		2429 => array( 'קריית ביאליק, קריית מוצקין, קריית אתא, קריית ים וקריית חיים', 'דירות בשכונות החדשות וגם בבניינים הוותיקים' ),
		2523 => array( 'עין שרה, השכונות הוותיקות במרכז העיר והשכונות ליד הטיילת', 'דירות, בתים פרטיים ודירות נופש ליד הים' ),
		1653 => array( 'שכונות גבעת נוף, גבעת רעות, גבעת אלונים וגבעת אמיר', 'דירות חדשות מקבלן, בעיר שרובה נבנתה בשנים האחרונות' ),
		1754 => array( 'פרדס חנה, כרכור והשכונות החדשות', 'בתים פרטיים, וילות ודירות גן' ),
		1887 => array( 'השכונות הוותיקות של אור עקיבא והשכונות החדשות במערב העיר', 'דירות חדשות מקבלן ובתים ליד הים' ),
		1339 => array( 'בית אליעזר, גבעת אולגה, נווה חיים, נחליאל והשכונות החדשות במזרח העיר', 'דירות, בתים פרטיים ומשרדים' ),
		267  => array( 'עיר ימים, פולג, רמת פולג, אגמים, קריית השרון, נאות גנים ומרכז העיר', 'דירות במגדלים, דירות גן ובתים פרטיים' ),
		1717 => array( 'השכונות הוותיקות של כפר יונה ושכונות ההרחבה החדשות', 'דירות חדשות מקבלן ובתים פרטיים' ),
		1760 => array( 'תל מונד ושכונות ההרחבה החדשות', 'בתים פרטיים ודירות גן' ),
		269  => array( 'נווה זמר, לב הפארק ומרכז העיר', 'בתים פרטיים, קוטג\'ים ודירות במגדלים החדשים' ),
		260  => array( 'כפר סבא הירוקה, יוספטל ומרכז העיר', 'דירות, בתים פרטיים ומשרדים' ),
		2346 => array( 'גיל עמל, נווה נאמן, מגדיאל, הדר ונווה הדר', 'בתים פרטיים, וילות ודירות' ),
		287  => array( 'הרצליה פיתוח, נווה עמירים, הרצליה הצעירה, נוף ים, גליל ים ומרכז העיר', 'וילות, דירות יוקרה ומשרדים באזור התעשייה' ),
		810  => array( 'הצפון הישן והחדש, רמת אביב, פלורנטין, נווה צדק, יד אליהו, בבלי ויפו', 'דירות בבניינים ישנים, מגדלים ומשרדים' ),
		543  => array( 'מרום נווה, הבורסה, רמת חן, תל בנימין, נחלת גנים וקריית קריניצי', 'דירות במגדלים, משרדים באזור הבורסה ובתים' ),
		1353 => array( 'בורוכוב, שינקין, גבעת רמב"ם, ארלוזורוב, קריית יוסף והשכונה הצפונית', 'דירות בבניינים ותיקים וגם במגדלים החדשים' ),
		1318 => array( 'פרדס כץ, ויז\'ניץ, רמת אלחנן, קריית הרצוג ומרכז העיר', 'דירות למשפחות גדולות, חדרי מדרגות ובנייני משרדים' ),
		1207 => array( 'כפר גנים, אם המושבות, הדר גנים, קריית מטלון וקריית אריה', 'דירות, בתים ומשרדים באזורי התעסוקה' ),
		1359 => array( 'נווה אפק, פסגת אפק, גבעת טל ומצפה אפק', 'דירות חדשות מקבלן ובתים פרטיים' ),
		1518 => array( 'קריית אונו הוותיקה והשכונות החדשות', 'דירות ובתים פרטיים' ),
		1744 => array( 'יהוד, נווה מונוסון ושכונות ההרחבה', 'דירות, בתים פרטיים וקוטג\'ים' ),
		1144 => array( 'קריית שרת, נאות רחל, תל גיבורים, ג\'סי כהן, קריית בן גוריון ומרכז העיר', 'דירות, בתים ומשרדים באזור התעשייה' ),
		1325 => array( 'רמת יוסף, רמת הנשיא, הטיילת ובת ים הוותיקה', 'דירות עם נוף לים ובניינים ותיקים' ),
		2337 => array( 'השכונות הוותיקות והחדשות של העיר וסביב קמפוס האוניברסיטה', 'דירות, בתים פרטיים ודירות סטודנטים' ),
		490  => array( 'נחלת יהודה, נווה ים, רמת אליהו, נאות שקמה והמערב החדש', 'דירות, בתים פרטיים ומשרדים' ),
		1217 => array( 'רחובות ההולנדית, שעריים, קריית משה, אושיות ומרכז העיר', 'דירות, בתים ודירות חדשות מקבלן' ),
		1376 => array( 'נאות שמיר, ג\'ואריש, רמת דן ומרכז העיר', 'דירות ובתים פרטיים' ),
		1346 => array( 'גני יער, גני אביב, נווה נוף, רמת אשכול ומרכז העיר', 'דירות ובתים פרטיים' ),
		1307 => array( 'מודיעין, מכבים, רעות, הכרמים, משואות, מוריה ובוכמן', 'בתים פרטיים, קוטג\'ים ודירות' ),
		314  => array( 'רחביה, בית הכרם, ארמון הנציב, רמות, פסגת זאב, גילה, קטמון והמושבה הגרמנית', 'דירות בבנייני אבן, בתים פרטיים ומשרדים' ),
		1367 => array( 'רמת בית שמש, גבעת שרת, נופי השמש ובית שמש הוותיקה', 'דירות למשפחות גדולות ודירות חדשות מקבלן' ),
		1067 => array( 'רובע הסיטי, מרינה, רובע ז, רובע ט"ו, רובע ט"ז ורובע י"ז', 'דירות במגדלים חדשים, דירות גן ומשרדים' ),
		1299 => array( 'ברנע, אפרידר, גבעת ציון, שמשון, אגמים והשכונות החדשות', 'דירות, בתים פרטיים ודירות חדשות מקבלן' ),
		2511 => array( 'השכונות הוותיקות של קרית מלאכי ושכונות ההרחבה החדשות', 'דירות ובתים פרטיים' ),
		2494 => array( 'כרמי גת, השכונות הוותיקות ושכונות ההרחבה', 'דירות חדשות מקבלן ובתים' ),
		278  => array( 'רמות, נווה זאב, נחל עשן, נחל בקע ושכונה ד', 'דירות, בתים פרטיים וקוטג\'ים' ),
	);
	if ( 'count' === $id ) {
		return count( $n );
	}
	if ( is_string( $id ) && 0 === strpos( $id, 'hoods:' ) ) {
		$k = (int) substr( $id, 6 );
		// Ariel 17.12: at least 5 real neighbourhoods per city, shown as live text in the hero.
		// Ariel 17.12 15:11: only real, checked neighbourhood names (Wikipedia / Madlan / Ariel), no generic "old/new neighbourhoods".
		$hx = array(
			251  => 'מרכז הכרמל|אחוזה|נווה שאנן|דניה|בת גלים|קריית חיים',
			2429 => 'קריית ביאליק|קריית מוצקין|קריית אתא|קריית ים|קריית חיים|קריית שמואל',
			2523 => 'עין שרה|גבעת כצנלסון|גבעת טרומפלדור|נווה אלון|גבעת אוסישקין',
			1653 => 'שכונת הפרחים|המגף|אור המזרח',
			1754 => 'נווה פרדסים|מרכז כרכור|נווה אשר|יפה נוף|עומרים|נווה הדרים|נווה מרחב',
			1887 => 'אור ים|נווה אילן|שז"ר|היובל',
			1339 => 'בית אליעזר|גבעת אולגה|נווה חיים|נחליאל',
			267  => 'עיר ימים|פולג|רמת פולג|אגמים|קריית השרון|נאות גנים',
			1717 => 'שרונה|יפה נוף|נחלים|נוף הדר|גבעת האלונים|נווה ניצנים',
			1760 => 'וולפסון|שפרינצק|אלי כהן',
			269  => 'נווה זמר|לב הפארק|קריית שרת|רסקו',
			260  => 'כפר סבא הירוקה|יוספטל|הדרים|קפלן',
			2346 => 'גיל עמל|נווה נאמן|מגדיאל|הדר|נווה הדר|רמתיים',
			287  => 'הרצליה פיתוח|נווה אמירים|הרצליה הצעירה|נוף ים|גליל ים',
			810  => 'רמת אביב|פלורנטין|נווה צדק|יד אליהו|בבלי|יפו',
			543  => 'מרום נווה|הבורסה|רמת חן|תל בנימין|נחלת גנים|קריית קריניצי',
			1353 => 'בורוכוב|שינקין|גבעת רמב"ם|ארלוזורוב|קריית יוסף',
			1318 => 'פרדס כץ|ויז\'ניץ|רמת אלחנן|קריית הרצוג',
			1207 => 'כפר גנים|אם המושבות|הדר גנים|קריית מטלון|קריית אריה|עמישב|שעריה',
			1359 => 'נווה אפק|פסגות אפק|גבעת טל|מצפה אפק',
			1518 => 'קריית אונו הוותיקה|קיראון|גני אילן|פסגת אונו|שער הקריה|נאות אריאל שרון|רימון',
			1744 => 'נווה אפרים (מונוסון)|קריית סביונים|קריית ביאליסטוק|גדות|יהוד מזרח',
			1144 => 'קריית שרת|נאות רחל|תל גיבורים|ג\'סי כהן|אגרובנק|קריית עבודה',
			1325 => 'רמת יוסף|רמת הנשיא|קריית באבוב|עמידר|שיכון ותיקים',
			2337 => 'מוריה|אריאל דרום|נווה שאנן',
			490  => 'נחלת יהודה|נווה ים|רמת אליהו|נאות שקמה',
			1217 => 'רחובות ההולנדית|שעריים|קריית משה|אושיות|מרמורק',
			1376 => 'נאות שמיר|ג\'ואריש|רמת דן|עמישב|נווה דוד|נאות יצחק רבין|נאות בגין',
			1346 => 'גני יער|גני אביב|נווה נוף|רמת אשכול|שיכון חב"ד',
			1307 => 'מודיעין|מכבים|רעות|הכרמים|משואות|מוריה|בוכמן',
			314  => 'רחביה|בית הכרם|ארמון הנציב|רמות|פסגת זאב|גילה|קטמון|המושבה הגרמנית',
			1367 => 'רמת בית שמש|גבעת שרת|נופי השמש|בית שמש הוותיקה|רמת אברהם|קריית הרב ניסים',
			1067 => 'רובע הסיטי|מרינה|רובע ז|רובע ט"ו|רובע ט"ז',
			1299 => 'ברנע|אפרידר|גבעת ציון|שמשון|אגמים',
			2511 => 'כרמי הנדיב|גני שמואל|ויצמן|הרצל|הנרקיסים|נחלת הר חב"ד',
			2494 => 'כרמי גת|מגדים|פ"ז|החורש|הפרחים|הנביאים|שער הדרום',
			278  => 'רמות|נווה זאב|נחל עשן|נחל בקע|שכונה ד',
		);
		if ( isset( $hx[ $k ] ) ) {
			return explode( '|', $hx[ $k ] );
		}
		if ( ! isset( $n[ $k ] ) ) {
			return array();
		}
		$t = preg_replace( '/^שכונות\s+/u', '', $n[ $k ][0] );
		$parts = preg_split( '/,\s*|\s+ו(?=[^\s]+(?:\s[^\s]+){0,3}$)/u', $t );
		return array_values( array_filter( array_map( 'trim', $parts ) ) );
	}
	if ( ! isset( $n[ $id ] ) ) {
		return '';
	}
	$city = preg_replace( '/^חברת ניקיון ב/u', '', get_the_title( $id ) );
	// The hero text names the same checked neighbourhoods as the chips.
	$hl = array_slice( cn_v2_city_intro( 'hoods:' . $id ), 0, 5 );
	if ( $hl ) {
		$last        = array_pop( $hl );
		$n[ $id ][0] = $hl ? implode( ', ', $hl ) . ' ו' . $last : $last;
	}
	$v    = $id % 3;
	if ( 0 === $v ) {
		return 'צוות הניקיון שלנו מגיע לכל השכונות ב' . $city . ': ' . $n[ $id ][0] . '. מנקים ' . $n[ $id ][1] . ', לפני כניסה, אחרי שיפוץ ובניקיון קבוע.';
	}
	if ( 1 === $v ) {
		return 'ניקיון ב' . $city . ' עם צוות שמכיר את העיר: ' . $n[ $id ][0] . ' ועוד. ' . $n[ $id ][1] . ', עם ציוד וחומרים מקצועיים ופוליש לרצפה לפי הצורך.';
	}
	return 'מזמינים ניקיון ב' . $city . '? אנחנו עובדים ב' . $n[ $id ][0] . '. ' . $n[ $id ][1] . ' מקבלים ניקיון יסודי, מהרצפה ועד החלונות.';
}

/**
 * Phone viewer for the review (test copy only): every page in a phone-sized frame, with
 * next / previous and a page list. /?cnphone=1 (optionally &p=ID). Never on the live site.
 */
add_action( 'template_redirect', function () {
	if ( ! cn_v2_staging() || empty( $_GET['cnphone'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	$items = array( array( 0, 'דף הבית', home_url( '/' ) ) );
	$q     = get_posts( array( 'post_type' => array( 'page', 'post' ), 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'menu_order title', 'order' => 'ASC' ) );
	foreach ( $q as $p ) {
		if ( (int) get_option( 'page_on_front' ) === $p->ID ) {
			continue;
		}
		$items[] = array( $p->ID, get_the_title( $p ), get_permalink( $p ) );
	}
	$start = isset( $_GET['p'] ) ? absint( $_GET['p'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	nocache_headers();
	header( 'X-Robots-Tag: noindex, nofollow' );
	?><!DOCTYPE html><html lang="he" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>נקי כמו חדש - תצוגת נייד</title>
<style>body{margin:0;font:15px/1.5 Heebo,Arial,sans-serif;background:#e9eef3;color:#0f2742;display:flex;flex-direction:column;align-items:center;min-height:100vh}
.bar{position:sticky;top:0;width:100%;background:#0f2742;color:#fff;display:flex;gap:10px;align-items:center;justify-content:center;padding:10px;flex-wrap:wrap;box-sizing:border-box;z-index:2}
.bar select{max-width:420px;width:60vw;padding:8px;border-radius:10px;border:0;font:inherit}.bar button,.bar a{background:#6be3b0;color:#0f2742;border:0;border-radius:999px;padding:8px 16px;font:700 15px Heebo,Arial;cursor:pointer;text-decoration:none}
.bar span{opacity:.8}.phone{margin:18px 0 30px;width:390px;height:844px;border:12px solid #0f2742;border-radius:44px;overflow:hidden;background:#fff;box-shadow:0 20px 50px rgba(15,39,66,.25)}
.phone iframe{width:390px;height:100%;border:0;display:block}@media(max-width:440px){.phone{border:0;border-radius:0;width:100vw;height:calc(100vh - 110px);margin:0}.phone iframe{width:100%}}</style></head><body>
<div class="bar"><button type="button" id="pv">→ הקודם</button><select id="sel"><?php foreach ( $items as $i => $it ) : ?><option value="<?php echo esc_url( $it[2] ); ?>" data-id="<?php echo (int) $it[0]; ?>"<?php selected( $start, $it[0] ); ?>><?php echo esc_html( ( $i + 1 ) . '. ' . $it[1] ); ?></option><?php endforeach; ?></select><button type="button" id="nx">הבא ←</button><span id="ct"></span><a id="op" href="#" target="_blank" rel="noopener">פתיחה בלשונית</a></div>
<div class="phone"><iframe id="fr" title="תצוגת נייד"></iframe></div>
<script>(function(){var s=document.getElementById('sel'),f=document.getElementById('fr'),c=document.getElementById('ct'),o=document.getElementById('op');function go(){var u=s.value;f.src=u;o.href=u;c.textContent=(s.selectedIndex+1)+' / '+s.options.length;history.replaceState(null,'','?cnphone=1&p='+s.options[s.selectedIndex].getAttribute('data-id'));}s.onchange=go;document.getElementById('nx').onclick=function(){if(s.selectedIndex<s.options.length-1){s.selectedIndex++;go();}};document.getElementById('pv').onclick=function(){if(s.selectedIndex>0){s.selectedIndex--;go();}};go();})();</script>
</body></html>
	<?php
	exit;
}, 1 );

/**
 * Home features strip icon (Ariel 16.12: did not like the old image icons).
 * Picks a line icon by the feature title; the ACF image is no longer shown in v2.
 */
function cn_v2_feat_icon( $title ) {
	$t = wp_strip_all_tags( (string) $title );
	$map = array(
		'מחיר'  => '<path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z"/><circle cx="7.5" cy="7.5" r="1.5"/><path d="M10 15.5l5-5"/>',
		'ירוק'  => '<path d="M11 20A7 7 0 0 1 4 13c0-6 5-9 16-9 0 11-3 16-9 16z"/><path d="M4 21c3-6 7-9 11-11"/>',
		'פריסה' => '<path d="M12 21s-7-6.2-7-12a7 7 0 0 1 14 0c0 5.8-7 12-7 12z"/><circle cx="12" cy="9" r="2.5"/>',
		'מקצוע' => '<circle cx="12" cy="9" r="6"/><path d="M9 14.5 7.5 22 12 19.5 16.5 22 15 14.5"/><path d="m9.5 9 1.7 1.7L14.5 7.5"/>',
	);
	$p = '<path d="M12 3l2.6 5.6 6.1.7-4.5 4.2 1.2 6L12 16.6 6.6 19.5l1.2-6L3.3 9.3l6.1-.7z"/>';
	foreach ( $map as $k => $v ) {
		if ( false !== mb_strpos( $t, $k ) ) {
			$p = $v;
			break;
		}
	}
	return '<span class="feat__ico" aria-hidden="true"><svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . $p . '</svg></span>';
}

/**
 * Interactive "what's left to clean" checklist (Ariel 16.12: original cleaning
 * component that keeps people on the page). Pure facts about the service, no numbers invented.
 */
function cn_v2_check() {
	$rooms = array(
		'מטבח'      => array( 'ארונות מבפנים ומבחוץ', 'כיריים וקולט אדים', 'תנור ומיקרוגל', 'אריחים ורובה', 'כיור וברזים' ),
		'חדר רחצה'  => array( 'הסרת אבנית', 'מקלחון וזכוכיות', 'אסלה וכיור', 'רובה ואריחים', 'מראות וארון' ),
		'חלונות'    => array( 'זכוכיות משני הצדדים', 'מסילות', 'תריסים', 'אדני חלון', 'רשתות' ),
		'סלון וחדרים' => array( 'אבק מכל המשטחים', 'מפסקים ושקעים', 'דלתות ומשקופים', 'ארונות קיר', 'שטיפת רצפה' ),
	);
	$o = '<div class="chk" data-chk><div class="chk__top"><div class="chk__ring" style="--p:0"><b data-chk-n>0%</b><span>נקי</span></div><div><span class="chk__eyebrow">בדיקה של דקה</span><div class="chk__h">כמה הבית שלכם באמת נקי?</div><p class="chk__sub"><span class="chk__tap" aria-hidden="true">👆</span>לחצו על מה שכבר נקי אצלכם</p></div></div><div class="chk__tabs" role="tablist">';
	$i = 0;
	foreach ( $rooms as $r => $items ) {
		$o .= '<button type="button" role="tab" class="chk__tab' . ( 0 === $i ? ' is-on' : '' ) . '" data-chk-tab="' . $i . '">' . esc_html( $r ) . '<i data-chk-c="' . $i . '">0/' . count( $items ) . '</i></button>';
		$i++;
	}
	$o .= '</div>';
	$i = 0;
	foreach ( $rooms as $r => $items ) {
		$o .= '<ul class="chk__list" data-chk-list="' . $i . '"' . ( $i ? ' hidden' : '' ) . '>';
		foreach ( $items as $it ) {
			$o .= '<li><label><input type="checkbox"><span class="chk__box"></span>' . esc_html( $it ) . '</label></li>';
		}
		$o .= '</ul>';
		$i++;
	}
	$o .= '<div class="chk__foot"><p data-chk-msg>נשארו הרבה משימות. רוצים שנעשה את זה בשבילכם?</p>' . '';
	ob_start();
	cn_v2_ctas( 'ctas--chk', 'את השאר נעשה אנחנו' );
	$o .= ob_get_clean() . '</div></div>';
	return $o;
}

/**
 * Home hero claim (Ariel 16.12 23:46: replace "המובילה בישראל כבר 20 שנה" with a
 * stronger, prominent line). Render-level only; the ACF field is untouched. H1 kept.
 */
function cn_v2_hero_claim( $html ) {
	$g = function_exists( 'cn_reviews_data' ) ? cn_reviews_data() : array();
	$r = ! empty( $g['rating'] ) ? number_format( (float) $g['rating'], 1 ) : '';
	$facts = '<span>' . cn_v2_svg( 'check' ) . '20 שנות ניסיון</span>';
	if ( $r ) {
		$facts .= '<span><i class="hc-star">★</i>' . esc_html( $r ) . ' בגוגל</span>';
	}
	$facts .= '<span>' . cn_v2_svg( 'pin' ) . 'בכל הארץ</span>';
	$claim = '<p class="hero__claim"><b>ניקיון יסודי <em>שרואים</em> מהרגע הראשון</b></p><div class="hero__facts">' . $facts . '</div>';
	$out = preg_replace( '#<p[^>]*>.*?</p>#s', $claim, (string) $html, 1, $n );
	return $n ? $out : $out . $claim;
}

/** Home hero action buttons (Ariel 16.12: new WhatsApp + call design, no outline number button). */
function cn_v2_hero_acts() {
	return '<div class="hacts"><a class="hact hact--wa" href="' . esc_url( CN_WA_URL ) . '" target="_blank" rel="noopener"><span class="hact__ico">' . cn_v2_svg( 'wa' ) . '</span><span class="hact__t"><b>הצעת מחיר בוואטסאפ</b><small>תשובה מהירה, בלי התחייבות</small></span></a>'
		. '<a class="hact hact--tel" href="tel:' . esc_attr( CN_PHONE_TEL ) . '"><span class="hact__ico">' . cn_v2_svg( 'phone' ) . '</span><span class="hact__t"><b>חייגו עכשיו</b><small>' . esc_html( CN_PHONE_TXT ) . '</small></span></a></div>';
}

/**
 * City hero map (Ariel 16.12 23:50): a real map of the city instead of the shared banner,
 * with the neighbourhoods we serve as live text. The map iframe is injected after page load
 * (data-src) so it does not hurt speed; the text is in the HTML for Google.
 */
/** Ariel 17.12 14:54: every page has a picture whose alt is the page H1 (the title). */
function cn_v2_h1_alt() {
	return trim( html_entity_decode( wp_strip_all_tags( get_the_title() ), ENT_QUOTES, 'UTF-8' ) );
}

function cn_v2_city_map( $id, $name ) {
	$hoods = cn_v2_city_intro( 'hoods:' . $id );
	// Ariel 17.12: a picture of the city map (made from OpenStreetMap with our pin), no live map.
	$att = get_posts( array( 'post_type' => 'attachment', 'name' => 'cn-map-' . (int) $id, 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids' ) );
	$o   = '<div class="cmap cmap--img">';
	if ( $att ) {
		$o .= wp_get_attachment_image( $att[0], 'full', false, array( 'class' => 'cmap__img', 'fetchpriority' => 'high', 'loading' => 'eager', 'alt' => cn_v2_h1_alt() ) /* Ariel 17.12: alt = H1 */ );
	}
	$o .= '<div class="cmap__card"><b class="cmap__h">' . cn_v2_svg( 'pin' ) . 'מנקים בכל ' . esc_html( $name ) . '</b>';
	if ( $hoods ) {
		$o .= '<ul class="cmap__hoods">';
		// Ariel 17.12: a neighbourhood / town that has its own page on the site is a link to it.
		$cn_link = array();
		foreach ( cn_v2_cities() as $c ) {
			if ( (int) $c['id'] !== (int) $id ) {
				$cn_link[ $c['name'] ] = $c['url'];
			}
		}
		foreach ( $hoods as $h ) {
			$u = $cn_link[ $h ] ?? '';
			if ( ! $u && 2429 !== (int) $id && preg_match( '/^קרי(?:י)?ת (?:ביאליק|מוצקין|אתא|ים|חיים|שמואל)$/u', $h ) && isset( cn_v2_cities()[2429] ) ) {
				$u = cn_v2_cities()[2429]['url'];
			}
			$o .= $u ? '<li><a href="' . esc_url( $u ) . '">' . esc_html( $h ) . '</a></li>' : '<li>' . esc_html( $h ) . '</li>';
		}
		$o .= '</ul>';
	}
	$o .= '</div></div>';
	return $o;
}

/**
 * Home "service areas" band (Ariel 16.12 23:52: not as a service card; own place and form).
 * Regions as columns, each city a link to its page (real city pages only).
 */
function cn_v2_home_areas() {
	$cities = cn_v2_cities();
	if ( ! $cities ) {
		return '';
	}
	$by = array();
	foreach ( $cities as $c ) {
		$by[ $c['region'] ][] = $c;
	}
	$o = '<section class="sec areas-band" aria-label="אזורי שירות"><div class="wrap"><div class="areas-band__head"><div><h2 class="h2">מגיעים אליכם, מחיפה ועד באר שבע</h2><p>צוותים קבועים ב-' . count( $cities ) . ' ערים ויישובים. בחרו עיר כדי לראות את השכונות ואת העבודות שלנו בה.</p></div><a class="btn btn--light" href="' . esc_url( get_permalink( CN_AREAS_PAGE ) ) . '"><span>לכל אזורי השירות</span>' . cn_v2_svg( 'go' ) . '</a></div><div class="areas-band__cols">';
	foreach ( cn_v2_regions() as $k => $label ) {
		if ( empty( $by[ $k ] ) ) {
			continue;
		}
		$o .= '<div class="areas-band__col"><b>' . cn_v2_svg( 'pin' ) . esc_html( $label ) . '</b><ul>';
		foreach ( $by[ $k ] as $c ) {
			$o .= '<li><a href="' . esc_url( $c['url'] ) . '">' . esc_html( $c['name'] ) . '</a></li>';
		}
		$o .= '</ul></div>';
	}
	return $o . '</div></div></section>';
}

/**
 * Ariel 17.12 15:16 / 15:38: a short "בקצרה" line under the H1 instead of the meta description:
 * what is really done, the starting price and the neighbourhoods or area, 2-3 sentences. Facts from the page; render only, the page content and its
 * modified date are not touched.
 */
function cn_v2_tldr( $id ) {
	$id = (int) $id;
	$t  = array(
		17 => 'ניקיון דירה מלא מהרצפה עד התקרה: מטבח כולל מקרר ותנור, ארונות, אמבטיות, חלונות, רצפות ומרפסת. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		497 => 'ניקיון בית פרטי או וילה, כל החדרים מהרצפה עד התקרה, עם צוות שלם וכל הציוד. המחיר מתחיל ב-900 ₪. מגיעים לכל הארץ.',
		231 => 'מורידים את אבק השיפוץ ואת הלכלוך שהקבלן משאיר, כדי שתוכלו להיכנס לגור באותו יום. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		234 => 'מנקים את הדירה לפני שנכנסים: ארונות מבפנים, מטבח, חדרי רחצה, חלונות ורצפות. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		223 => 'ניקיון דירה חדשה מקבלן: אבק בנייה, שאריות דבק וצבע, חלונות, מסילות ורצפות. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		526 => 'ניקיון קומפלט לדירה ריקה, כשאין רהיטים ואפשר להגיע לכל פינה. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		289 => 'ניקיון דירה שכורה לפני כניסה או בעזיבה, כדי להחזיר אותה נקייה לבעל הבית. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		1532 => 'ניקיון יסודי לבית, מעבר לניקיון השבועי: כתמים, אבנית, שומנים ופינות שלא מגיעים אליהן. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		1853 => 'ניקיון יסודי לדירה ישנה, כולל כתמים קשים ולכלוך שהצטבר שנים. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		1862 => 'ניקיון דירה עם פרקט בחומרים ובכלים שלא פוגעים בעץ. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		1842 => 'ניקיון אחרי צביעה: כתמי צבע מהרצפה, מהחלונות ומהשקעים, ואבק שנשאר. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		1816 => 'ניקיון דירה אחרי הצפה: בוץ, לכלוך וריח שנשארים אחרי המים, בכל החדרים. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		2391 => 'ניקיון דירה מוזנחת: פינוי לכלוך, ניקוי עמוק של מטבח, שירותים ורצפות, והחזרת הדירה למצב ראוי למגורים. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		2371 => 'ניקיון דירות Airbnb בין אורח לאורח: מטבח, חדרי רחצה ורצפות, כדי לקבל ביקורות טובות. המחיר מתחיל ב-250 ₪. מגיעים לכל הארץ.',
		15 => 'ניקיון משרדים קבוע או חד פעמי, בשעות שלא מפריעות לעבודה. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		280 => 'ניקוי משרד אחרי שיפוץ: אבק, שאריות בנייה, כתמי צבע, חלונות ורצפות, כדי לחזור לעבוד מהר. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		19 => 'ניקיון מבנים חד פעמי או קבוע: לובי, חדרי מדרגות, מעליות ושטחים משותפים. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		255 => 'ניקיון מסעדות במטבח ובאולם, בלילה או בבוקר לפני הפתיחה. המחיר מתחיל ב-40 ₪ למ"ר. מגיעים לכל הארץ.',
		1505 => 'ניקיון קניונים ומרכזים מסחריים: רצפות, שירותים, חלונות ושטחים ציבוריים. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		719 => 'ניקיון חדרי מדרגות בבניינים: שטיפת מדרגות, מעקות, מעליות ולובי, בתדירות קבועה. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		927 => 'ניקיון אחרי בנייה: פינוי שאריות, אבק בנייה, צבע ודבק, חלונות ורצפות. המחיר מתחיל ב-800 ₪ לדירת 3 חדרים. מגיעים לכל הארץ.',
		1926 => 'ניקיון בתי ספר: כיתות, מסדרונות, שירותים וחלונות. המחיר מתחיל ב-40 ₪ לשעה. מגיעים לכל הארץ.',
		1827 => 'ניקיון בית כנסת: אולם התפילה, ספסלים, שירותים ורצפות. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		1556 => 'ניקוי מפעלים: שומנים, אבק תעשייתי ורצפות, בחומרים שמתאימים לכל משטח. המחיר מתחיל ב-2 ₪ למ"ר. מגיעים לכל הארץ.',
		510 => 'ניקוי מקלטים: פינוי, אבק, עובש, קירות ורצפות, כדי שהמקלט יהיה מוכן לשימוש. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		2078 => 'ניקוי חדרי שרתים מאבק ולכלוך, בכלים ובחומרים שמתאימים לציוד רגיש. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		1874 => 'ניקיון חד פעמי לדירה, משרד או עסק, יסודי יותר מהניקיון השבועי. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		1699 => 'ניקיון מהיום להיום: צוות מגיע באותו יום ומנקה את הבית או המשרד. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		1898 => 'ניקוי בקיטור לדירה: מטבח, חדרי רחצה, ריפודים ורצפות, בלי חומרים חריפים. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		1154 => 'ניקיון אחרי שריפה: פיח, עשן וריח חזק מהקירות, מהתקרה ומהרהיטים. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		1511 => 'ניקוי עובש מקירות ומתקרות בחומרים מקצועיים. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		2416 => 'מסירים עובש מקירות באמבטיה, במטבח ובמרתף בחומרים מקצועיים ומאושרים. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		2147 => 'מורידים ריח סיגריות מקירות, מריפודים, מווילונות ומשטיחים. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		2183 => 'ניקוי דק איפאה בלחץ מים גבוה, בלי לגרום נזק לעץ. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		2031 => 'ניקוי אמבטיה עמוק: אבנית, עובש ברובה, כתמים בקרמיקה וברזים. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		1736 => 'ניקוי קרמיקה במקלחת: אבנית, רובה שחורה וכתמי סבון, עד שהקרמיקה מבריקה. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		1637 => 'ניקוי רובה בין אריחים בקיר וברצפה, כולל רובה שהשחירה מעובש. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		1545 => 'ניקוי מרפסת: אבק, פיח, עלים, לשלשת יונים ועובש, כולל מעקות ורצפה. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		273 => 'ניקוי פאנלים בבית, כולל כתמי צבע ואבק אחרי שיפוץ. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		1182 => 'ניקוי חלונות בגובה לדירות ולמשרדים בקומות גבוהות, מבפנים ומבחוץ. המחיר מתחיל ב-2,500 ₪ ליום עבודה. מגיעים לכל הארץ.',
		501 => 'ניקוי חלונות וחזיתות בסנפלינג, עם צוות מוסמך לעבודה בגובה. המחיר מתחיל ב-2,500 ₪ ליום. מגיעים לכל הארץ.',
		1615 => 'ניקוי חלונות מרפסת מבפנים ומבחוץ, כולל מסילות ותריסים. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		1728 => 'ניקוי חלונות הזזה: זכוכיות, מסילות וגלגלות, כדי שהחלון ייפתח בקלות. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		1706 => 'ניקוי חלונות בבניינים ובמגדלים, גם בקומות הגבוהות. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		1780 => 'ניקוי חלונות למשרדים ולעסקים, חד פעמי או קבוע. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		1691 => 'ניקוי חלונות ראווה וחלונות למסעדות, מבפנים ומבחוץ. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		12 => 'פוליש מחזיר לרצפה ישנה את הברק בעזרת מכונת פוליש מקצועית. המחיר מתחיל ב-10 ₪ למ"ר. מגיעים לכל הארץ.',
		248 => 'יש 3 סוגי פוליש: קריסטל לשיש ולטרצו, ווקס שזול יותר אבל מחזיק פחות משנה, ואקרילי (סילר) שהוא שכבת איטום. מגיעים לכל הארץ.',
		1087 => 'פוליש קריסטל מחדיר את ההברקה לשכבה העליונה של הריצוף ומגן מפני שריטות. המחיר מתחיל ב-20 ₪ למ"ר. מגיעים לכל הארץ.',
		855 => 'פוליש אקרילי מורח שכבת הגנה מבריקה על הרצפה, כדי שלא תאגור לכלוך. המחיר מתחיל ב-10 ₪ למ"ר. מגיעים לכל הארץ.',
		382 => 'פוליש יהלום משחזר רצפה שנשחקה ומחזיר לה ברק מלא. המחיר מתחיל ב-18 ₪ למ"ר. מגיעים לכל הארץ.',
		1523 => 'פוליש סילר מורח חומר איטום על הרצפה, שמבריק אותה ומגן מכתמים ושריטות. מגיעים לכל הארץ.',
		296 => 'פוליש ווקס מורח שעווה שמבריקה את הרצפה ומגנה עליה מפני שריטות. המחיר מתחיל ב-15 ₪ למ"ר. מגיעים לכל הארץ.',
		302 => 'הברקת רצפה בקרצוף ובחומרים מסירי שומנים, שמחזירים לריצוף את הגוון המקורי. המחיר מתחיל ב-7 ₪ למ"ר. מגיעים לכל הארץ.',
		1130 => 'קרצוף רצפה במכונה שמוציאה את הלכלוך מהחריצים ומהרובה ומחזירה לרצפה ברק. המחיר מתחיל ב-7 ₪ למ"ר. מגיעים לכל הארץ.',
		2874 => 'מורידים מהרצפה את אבק הבנייה והרובה, ועושים פוליש רק אם הריצוף באמת צריך. המחיר מתחיל ב-10 ₪ למ"ר. מגיעים לכל הארץ.',
		283 => 'פוליש לבית: ניקוי עמוק של הרצפה והברקה, לפי סוג הריצוף. המחיר מתחיל ב-10 ₪ למ"ר. מגיעים לכל הארץ.',
		921 => 'פוליש לרצפות משרדים בכל גודל, בשעות שלא מפריעות לעבודה. המחיר מתחיל ב-10 ₪ למ"ר. מגיעים לכל הארץ.',
		871 => 'פוליש לבניין: לובי, חדרי מדרגות ומבואות, כולל ניקיון לפני הפוליש. המחיר מתחיל ב-10 ₪ למ"ר. מגיעים לכל הארץ.',
		849 => 'פוליש למדרגות אבן, שיש ועץ בחדרי מדרגות ובבתים. המחיר מתחיל ב-10 ₪ למ"ר. מגיעים לכל הארץ.',
		879 => 'פוליש לגרניט פורצלן בשיטה שבטוחה לאריחים, שמסירה סימנים ומבריקה. המחיר מתחיל ב-7 ₪ למ"ר. מגיעים לכל הארץ.',
		894 => 'פוליש לטרצו בווקס או בקריסטל, שמחזיר לרצפה את הברק. המחיר מתחיל ב-70 ₪ למ"ר. מגיעים לכל הארץ.',
		844 => 'פוליש לפרקט עץ ולמינציה, בחומרים שמתאימים לעץ. מגיעים לכל הארץ.',
		1075 => 'פוליש לרצפת שיש בתהליך שמתאים לאבן רכה, בלי לפגוע בה. מגיעים לכל הארץ.',
		975 => 'ניקוי ופוליש לרצפת צפחה בחומרים שמתאימים לאבן. המחיר מתחיל ב-5 ₪ למ"ר. מגיעים לכל הארץ.',
		1286 => 'פוליש לקרמיקה שהתיישנה או התלכלכה אחרי שיפוץ, עד שהיא מבריקה. המחיר מתחיל ב-5 ₪ למ"ר. מגיעים לכל הארץ.',
		379 => 'פוליש לבטון שמבריק את הרצפה בלי להפוך אותה לחלקלקה. המחיר מתחיל ב-7 ₪ למ"ר. מגיעים לכל הארץ.',
		2068 => 'פוליש לריצוף חוץ בחצר ובמרפסת, שמחזיר ברק לריצוף שהתיישן. מגיעים לכל הארץ.',
		240 => 'ליטוש מרצפות פנים וחוץ, ישנות או חדשות, שמסיר שריטות וכתמים. מגיעים לכל הארץ.',
		245 => 'ליטוש שיש מסיר שריטות וכתמים מרצפות, ממדרגות, ממשטחי מטבח ומחיפוי קיר. המחיר מתחיל ב-60 ₪ למ"ר. מגיעים לכל הארץ.',
		291 => 'ליטוש שיש חברון, אבן שסופגת כתמים ואפשר ללטש אותה פעם ב-5 שנים. המחיר מתחיל ב-60 ₪ למ"ר. מגיעים לכל הארץ.',
		293 => 'ליטוש שיש קיסר שמסיר שריטות וכתמים ומחזיר לאבן את הברק. המחיר מתחיל ב-60 ₪ למ"ר. מגיעים לכל הארץ.',
		965 => 'ליטוש אבן טבעית בשיטה שמתאימה לסוג האבן ולמצבה. המחיר מתחיל ב-60 ₪ למ"ר. מגיעים לכל הארץ.',
		957 => 'ליטוש בטון, חידוש והברקה של רצפות בטון. המחיר מתחיל ב-50 ₪ למ"ר. מגיעים לכל הארץ.',
		862 => 'ליטוש מרצפות טרצו וחידוש רצפה ישנה. המחיר מתחיל ב-70 ₪ למ"ר. מגיעים לכל הארץ.',
		888 => 'ליטוש גרניט פורצלן בשיטה שלא מזיקה לריצוף. המחיר מתחיל ב-10 ₪ למ"ר. מגיעים לכל הארץ.',
		1168 => 'ליטוש מרצפות סומסום, ריצוף עדין שסופג כתמים שלא יורדים בשטיפה. מגיעים לכל הארץ.',
		1096 => 'ליטוש ותחזוקה של רצפת עץ, כדי שתיראה כמו חדשה. מגיעים לכל הארץ.',
		1105 => 'ליטוש אבן חלילה בפנים ובחוץ, שמחזיר לאבן מראה אחיד ונקי. המחיר מתחיל ב-60 ₪ למ"ר. מגיעים לכל הארץ.',
		1005 => 'ליטוש מדרגות אבן, שיש ועץ, שמסיר שריטות וכתמים. המחיר מתחיל ב-70 ₪ למדרגה. מגיעים לכל הארץ.',
		27 => 'כל המחירים של שירותי הניקיון והפוליש לבתים, למשרדים ולעסקים, בטבלאות לפי סוג וגודל העבודה. ניקיון דירה מתחיל ב-450 ₪ ופוליש מתחיל ב-10 ₪ למ"ר. מגיעים לכל הארץ.',
		2385 => 'ניקיון יסודי ופוליש לרצפה עם שקיפות מלאה ומחיר ברור מראש. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		2333 => 'מסבירים איך מעלימים סימנים מגרניט פורצלן, ומבצעים פוליש שמסיר אותם. המחיר מתחיל ב-7 ₪ למ"ר. מגיעים לכל הארץ.',
		2169 => 'מסירים כתמי צבע מכל סוג רצפה בלי לפגוע בריצוף. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		2089 => 'מנקים חלודה מקרמיקה בחומרים בטוחים שלא שורטים את האריח. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		1912 => 'מסירים דבק מגע מהרצפה בחומרים ובכלים שלא פוגעים בריצוף. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		1057 => 'מנקים מסתור כביסה מצואת יונים ומחטאים אותו. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		984 => 'מסבירים מה משפיע על הצעת המחיר לניקיון בית או משרד. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		307 => 'מסירים שטיחים מקיר לקיר בלי להשאיר סימנים על הרצפה. המחיר מתחיל ב-100 ₪ למ"ר. מגיעים לכל הארץ.',
		298 => 'מסירים כתמי חומצה, אקונומיקה, חלודה, יין ושמן מהרצפה. המחיר מתחיל ב-10 ₪ למ"ר. מגיעים לכל הארץ.',
		387 => 'מסירים אבנית מקרמיקה בחמרים שמתאימים לאריח, עד שהיא מבריקה. המחיר מתחיל ב-450 ₪. מגיעים לכל הארץ.',
		310 => 'מסירים שריטות מגרניט פורצלן, שיש, קרמיקה וטרצו בליטוש. המחיר מתחיל ב-12 ₪ למ"ר. מגיעים לכל הארץ.',
	);
	if ( isset( $t[ $id ] ) ) {
		return $t[ $id ];
	}
	// Service pages for one city: what is done, the price and that city's checked neighbourhoods.
	$cs = array(
		2276 => array( 'פוליש קריסטל, סילר או ווקס לכל סוגי הרצפות בירושלים.', 'המחיר מתחיל ב-10 ₪ למ"ר.', 314 ),
		2226 => array( 'פוליש לרצפות בחיפה, לפי סוג הריצוף.', 'המחיר מתחיל ב-10 ₪ למ"ר.', 251 ),
		2205 => array( 'פוליש לרצפות בתים ומשרדים בתל אביב.', 'המחיר מתחיל ב-10 ₪ למ"ר.', 810 ),
		2250 => array( 'ניקוי חלונות בגובה לדירות במגדלים ברמת גן, מבפנים ומבחוץ.', 'המחיר מתחיל ב-450 ₪.', 543 ),
		1789 => array( 'ניקוי חלונות בתל אביב, מבפנים ומבחוץ, כולל מסילות.', 'המחיר מתחיל ב-450 ₪.', 810 ),
		914 => array( 'ניקיון משרדים בראשון לציון, קבוע או חד פעמי.', 'המחיר מתחיל ב-450 ₪.', 490 ),
		578 => array( 'ניקיון משרדים בבני ברק, בכל שעה ביממה.', 'המחיר מתחיל ב-450 ₪.', 1318 ),
		598 => array( 'ניקיון משרדים בחיפה, בתדירות ובשעה שמתאימות לכם.', 'המחיר מתחיל ב-450 ₪.', 251 ),
		609 => array( 'ניקיון משרדים ברמת גן, קבוע או חד פעמי.', 'המחיר מתחיל ב-450 ₪.', 543 ),
		592 => array( 'ניקיון משרדים בחולון, קבוע או חד פעמי.', 'המחיר מתחיל ב-450 ₪.', 1144 ),
		518 => array( 'ניקיון ותחזוקה קבועה של משרדים בירושלים.', 'המחיר מתחיל ב-450 ₪.', 314 ),
		548 => array( 'ניקיון משרדים בכפר סבא, קבוע או חד פעמי.', 'המחיר מתחיל ב-450 ₪.', 260 ),
		554 => array( 'ניקיון משרדים בבאר שבע, כולל תחזוקה שוטפת.', 'המחיר מתחיל ב-450 ₪.', 278 ),
		557 => array( 'ניקיון משרדים בהרצליה לפי לוח הזמנים שלכם.', 'המחיר מתחיל ב-450 ₪.', 287 ),
		236 => array( 'ניקיון משרדים בתל אביב, קבוע או חד פעמי.', 'המחיר מתחיל ב-450 ₪.', 810 ),
	);
	if ( isset( $cs[ $id ] ) ) {
		return $cs[ $id ][0] . ' ' . $cs[ $id ][1] . cn_v2_tldr_hoods( $cs[ $id ][2] );
	}
	// City pages.
	$cities = cn_v2_cities();
	if ( isset( $cities[ $id ] ) ) {
		return 'ניקיון דירות, בתים ומשרדים ב' . $cities[ $id ]['name'] . ', כולל ניקיון אחרי שיפוץ, לפני כניסה ופוליש לרצפה. המחיר מתחיל ב-450 ₪.' . cn_v2_tldr_hoods( $id );
	}
	return '';
}

/** " מגיעים לכל השכונות, כמו A, B וC." from the checked list of a city page. */
function cn_v2_tldr_hoods( $city ) {
	$h = array_slice( cn_v2_city_intro( 'hoods:' . (int) $city ), 0, 4 );
	if ( ! $h ) {
		return '';
	}
	$last = array_pop( $h );
	return ' מגיעים לכל השכונות, כמו ' . ( $h ? implode( ', ', $h ) . ' ו' : '' ) . $last . '.';
}

/**
 * Ariel 17.12 18:26: videos from his TikTok (@cleanew_israel) on the home page.
 * Click-to-load: only a cover picture (media slug cn-tt-<id>) and a play button load with the page;
 * the TikTok player is loaded only after a click (speed stays as is).
 * cn_v2_video_list(): the videos (id => title + cover picture), also read by the schema.
 */
function cn_v2_video_list() {
	$vids = array(
		'7598503430650531090' => 'ניקוי בית אחרי שריפה',
		'7587429627371605268' => 'ניקיון דירה בבאר שבע',
		'7587015283718491399' => 'ניקיון דירה לפני מעבר',
		'7586670498407714068' => 'ניקיון יחידת דיור: לפני ואחרי',
	);
	$out = array();
	foreach ( $vids as $id => $t ) {
		$att = get_posts( array( 'post_type' => 'attachment', 'name' => 'cn-tt-' . $id, 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids' ) );
		if ( $att ) {
			$out[ $id ] = array( 'title' => $t, 'cover' => (int) $att[0] );
		}
	}
	return $out;
}

function cn_v2_videos() {
	$o = '';
	foreach ( cn_v2_video_list() as $id => $v ) {
		$t   = $v['title'];
		$att = array( $v['cover'] );
		$o .= '<li class="vid"><button type="button" class="vid__btn" data-tt="' . esc_attr( $id ) . '" aria-label="' . esc_attr( 'הפעלת הסרטון: ' . $t ) . '">'
			. wp_get_attachment_image( $att[0], 'full', false, array( 'class' => 'vid__img', 'loading' => 'lazy', 'alt' => $t ) )
			. '<span class="vid__play" aria-hidden="true"><svg viewBox="0 0 24 24" width="26" height="26"><path d="M8 5v14l11-7z" fill="currentColor"/></svg></span></button>'
			. '<b class="vid__t">' . esc_html( $t ) . '</b></li>';
	}
	if ( ! $o ) {
		return;
	}
	echo '<section class="sec sec--vid"><div class="wrap"><div class="sec__head"><h2 class="h2 h2--line">סרטונים מהעבודה</h2><p>ככה זה נראה אצל הלקוחות שלנו, לפני ואחרי.</p></div><ul class="vids">' . $o . '</ul>' // phpcs:ignore
		. '<p class="vids__more"><a class="btn btn--line" href="https://www.tiktok.com/@cleanew_israel" target="_blank" rel="noopener"><span>לעוד סרטונים בטיקטוק</span>' . cn_v2_svg( 'go' ) . '</a></p></div></section>'; // phpcs:ignore
}

/**
 * Share picture (og:image / twitter:image) = the picture shown at the top of the page
 * (Ariel 17.12 20:34): city map, planned hero photo or before/after, home before/after.
 */
function cn_v2_og_image( $pid ) {
	$pid = (int) $pid;
	$id  = 0;
	$url = '';
	if ( (int) get_option( 'page_on_front' ) === $pid ) {
		$id = wp_get_attachment_url( 2704 ) ? 2704 : 0; // the home hero before/after.
	} else {
		$map = get_posts( array( 'post_type' => 'attachment', 'name' => 'cn-map-' . $pid, 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids' ) );
		if ( $map ) {
			$id = (int) $map[0];
		} else {
			$h = cn_v2_hero_of( $pid );
			if ( ! empty( $h['photo'] ) ) {
				$id = (int) $h['photo'];
			} elseif ( ! empty( $h['ba']['src'] ) ) {
				$url = $h['ba']['src'];
			}
		}
	}
	if ( ! $id && $url ) {
		$id = (int) attachment_url_to_postid( preg_replace( '/-\d+x\d+(?=\.\w+$)/', '', $url ) );
	}
	if ( $id && ( $src = wp_get_attachment_image_src( $id, 'full' ) ) ) {
		return array( 'id' => $id, 'url' => $src[0], 'w' => (int) $src[1], 'h' => (int) $src[2], 'mime' => get_post_mime_type( $id ), 'alt' => cn_v2_h1_alt() );
	}
	if ( ! $url ) {
		$url = cn_v2_hero_photo( $pid );
	}
	return $url ? array( 'id' => 0, 'url' => $url, 'w' => 0, 'h' => 0, 'mime' => '', 'alt' => cn_v2_h1_alt() ) : null;
}
