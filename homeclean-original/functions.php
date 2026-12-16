<?php
include(TEMPLATEPATH.'/BFI_Thumb.php');

function homeclean_setup_theme() {
    load_theme_textdomain( "hadbara" );
    add_theme_support( "post-thumbnails" );
    add_theme_support( 'title-tag' );
}
add_action( "after_setup_theme", "homeclean_setup_theme" );

function homeclean_assets() {
	wp_enqueue_style( "carousel", get_theme_file_uri( "/css/carousel.css" ) );
    wp_enqueue_style( "smartmenu", get_theme_file_uri( "/css/smartmenu.css" ) );
    wp_enqueue_style( "homeclean", get_stylesheet_uri(), null, "0.1" ); 
    wp_enqueue_style( "responsive", get_theme_file_uri( "responsive.css" ) );
	wp_enqueue_script( "jquery", get_theme_file_uri( "/js/jquery.min.js" ), array( "jquery" ), null, true );
	wp_enqueue_script( "smartmenus", get_theme_file_uri( "/js/jquery.smartmenus.js" ), array( "jquery" ), null, true );
    wp_enqueue_script( "carousel", get_theme_file_uri( "/js/owl.carousel.js" ), array( "jquery" ), null, true );
    wp_enqueue_script( "scripts", get_theme_file_uri( "/js/scripts.js" ), array( "jquery" ), null, true );
}
add_action( "wp_enqueue_scripts", "homeclean_assets" );

function homeclean_sidebars() {
	register_sidebar(
        array(
            'name'          => __( 'Footer Menu 1', 'homeclean' ),
            'id'            => 'footer-menu-1',
            'description'   => __( 'Footer Menu 1', 'homeclean' ),
            'before_widget' => '',
            'after_widget'  => '',
            'before_title'  => '<div id="footername">',
            'after_title'   => '</div>',
        )
    );
    register_sidebar(
        array(
            'name'          => __( 'Footer Menu 2', 'homeclean' ),
            'id'            => 'footer-menu-2',
            'description'   => __( 'Footer Menu 2', 'homeclean' ),
            'before_widget' => '',
            'after_widget'  => '',
            'before_title'  => '<div id="footername">',
            'after_title'   => '</div>',
        )
    );
    register_sidebar(
        array(
            'name'          => __( 'Footer Menu 3', 'homeclean' ),
            'id'            => 'footer-menu-3',
            'description'   => __( 'Footer Menu 3', 'homeclean' ),
            'before_widget' => '',
            'after_widget'  => '',
            'before_title'  => '<div id="footername">',
            'after_title'   => '</div>',
        )
    );
	    register_sidebar(
        array(
            'name'          => __( 'Footer Menu 4', 'homeclean' ),
            'id'            => 'footer-menu-4',
            'description'   => __( 'Footer Menu 4', 'homeclean' ),
            'before_widget' => '',
            'after_widget'  => '',
            'before_title'  => '<div id="footername">',
            'after_title'   => '</div>',
        )
    );
	    register_sidebar(
        array(
            'name'          => __( 'Footer Menu 5', 'homeclean' ),
            'id'            => 'footer-menu-5',
            'description'   => __( 'Footer Menu 5', 'homeclean' ),
            'before_widget' => '',
            'after_widget'  => '',
            'before_title'  => '<div id="footername">',
            'after_title'   => '</div>',
        )
    );
        
}
add_action( "widgets_init", "homeclean_sidebars" );

register_nav_menus( array(
	'primary' => __( 'Header Menu', 'homeclean' ),
) );

function excerpt($num)
{
	$limit = $num+1;
	$excerpt = explode(' ', get_the_excerpt(), $limit);
	array_pop($excerpt);
	$excerpt = implode(" ",$excerpt)."";
	echo $excerpt;
}

if( function_exists('acf_add_options_page') ) {
	acf_add_options_page(array(
		'page_title' 	=> 'Home Clean Theme Settings',
		'menu_title'	=> 'Home Clean Theme Settings',
		'menu_slug' 	=> 'theme-general-settings',
		'capability'	=> 'edit_posts',
		'redirect'		=> false
	));
}
/*for widget link*/
add_filter( 'widget_title', 'accept_html_widget_title' );

function accept_html_widget_title( $mytitle ) { 

  // The sequence of String Replacement is important!!
  
	$mytitle = str_replace( '[link', '<a', $mytitle );
	$mytitle = str_replace( '[/link]', '</a>', $mytitle );
    $mytitle = str_replace( ']', '>', $mytitle );
	

	return $mytitle;
}
function dynamic_date_shortcode() {
	setlocale(LC_TIME, 'he_IL.utf8');
    $current_month = strftime('%B');
    $current_year = date_i18n('Y'); 
    $styled_text = '<span style="font-weight: bold; color: #0073aa; font-size: 18px; background-color: #f9f9f9; padding: 5px 10px; border-radius: 5px; text-align: center;border: 1px solid;line-height: 74px;">המחיר נבדק בחודש ' . $current_month . ' בשנת ' . $current_year . '</span>';

    return $styled_text;
}
add_shortcode('dynamic_date', 'dynamic_date_shortcode');
/**/
function custom_button_shortcode($atts, $content = null) {
    $default_text = 'אם תרצה לראות ביקורות והמלצות נוספות עלינו לחץ כאן';
    $button_text = $content ? $content : $default_text;

    $button_html = '
    <div class="button1">
        <a style="color: #000;" href="https://www.google.com/search?client=firefox-b-d&sca_esv=576fa12ddf34293e&sxsrf=ADLYWILI1P3lRbxSHnPqSmdLnv_aWLjaCQ:1737035838933&kgmid=/g/11y31lsh4p&q=%D7%A0%D7%A7%D7%99+%D7%9B%D7%9E%D7%95+%D7%97%D7%93%D7%A9+-+%D7%97%D7%91%D7%A8%D7%AA+%D7%A0%D7%99%D7%A7%D7%99%D7%95%D7%9F&shndl=30&shem=lcuac,uaasie&source=sh/x/loc/uni/m1/1&kgs=0a0e87cc2387ae4e#lrd=0x151d4bbc56f610d9:0xfdd7398ee6033ad,3,,,,">
            ' . esc_html($button_text) . '
        </a>
    </div>
    <style>
    @media(max-width:480px) {
        #wpcf7-f206-o1 {
            display: none;
        }
        .sidebarform {
            display: none;
        }
    }
    </style>';

    return $button_html;
}
add_shortcode('custom_button', 'custom_button_shortcode');
/**/
add_action( 'wp_footer', 'mycustom_wp_footer' );
  
function mycustom_wp_footer() {
?>
<script>
document.addEventListener( 'wpcf7mailsent', function( event ) {
    location = 'https://cleanew.co.il/ty/';
}, false );
</script>
<?php
}

// cleanew: Service structured data (schema.org) on service pages.
function cleanew_service_schema() {
	if ( ! is_page() || is_front_page() ) {
		return;
	}
	$post = get_queried_object();
	if ( ! ( $post instanceof WP_Post ) || 'publish' !== $post->post_status ) {
		return;
	}
	$slug = urldecode( $post->post_name );
	if ( preg_match( '/(תודה|מדיניות|תנאי|נגישות|צור-קשר|אודות|בלוג|מאמרים|אזורים|מפת|privacy|thank|contact|about)/u', $slug ) ) {
		return;
	}
	$seo_title = (string) get_post_meta( $post->ID, '_yoast_wpseo_title', true );
	$title     = trim( wp_strip_all_tags( get_the_title( $post ) ) );
	if ( '' === $title || false !== strpos( $seo_title . $title, '?' ) ) {
		return;
	}
	$url    = get_permalink( $post );
	$schema = array(
		'@context'    => 'https://schema.org',
		'@type'       => 'Service',
		'@id'         => $url . '#service',
		'name'        => $title,
		'serviceType' => $title,
		'url'         => $url,
		'provider'    => array(
			'@type'     => 'LocalBusiness',
			'@id'       => home_url( '/#localbusiness' ),
			'name'      => 'נקי כמו חדש - חברת ניקיון',
			'url'       => home_url( '/' ),
			'telephone' => '+972-53-352-5195',
		),
		'areaServed'  => array( '@type' => 'Country', 'name' => 'ישראל' ),
	);
	$desc = (string) get_post_meta( $post->ID, '_yoast_wpseo_metadesc', true );
	if ( '' !== $desc && false === strpos( $desc, '%%' ) ) {
		$schema['description'] = wp_strip_all_tags( $desc );
	}
	if ( preg_match( '/(\d[\d,]*)\s*₪/u', $seo_title . ' ' . $title, $m ) ) {
		$schema['offers'] = array(
			'@type'              => 'Offer',
			'url'                => $url,
			'priceCurrency'      => 'ILS',
			'priceSpecification' => array(
				'@type'         => 'PriceSpecification',
				'minPrice'      => (float) str_replace( ',', '', $m[1] ),
				'priceCurrency' => 'ILS',
			),
		);
		if ( preg_match( '/(למ"ר|למ״ר|למטר|לרבוע)/u', $seo_title . ' ' . $title ) ) {
			$schema['offers']['priceSpecification']['unitText'] = 'מ"ר';
		}
	}
	echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
}
add_action( 'wp_head', 'cleanew_service_schema', 30 );

// cleanew: alt text for the logo and for author / testimonial photos (theme prints them with an empty alt).
function cleanew_alt_clean( $text ) {
	$text = html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' );
	$text = trim( preg_replace( '/\s+/u', ' ', $text ) );
	return mb_substr( $text, 0, 100, 'UTF-8' );
}
function cleanew_fill_img_alts( $html ) {
	if ( ! is_string( $html ) || false === stripos( $html, '<img' ) ) {
		return $html;
	}
	$result = preg_replace_callback(
		'/<img\b[^>]*>/i',
		function ( $m ) use ( $html ) {
			$tag = $m[0][0];
			$pos = $m[0][1];
			if ( preg_match( '/\salt\s*=\s*("|\')\s*[^"\'\s][^"\']*\1/i', $tag ) ) {
				return $tag;
			}
			$src = '';
			if ( preg_match( '/\s(?:data-lazy-src|src)\s*=\s*("|\')(.*?)\1/i', $tag, $s ) ) {
				$src = $s[2];
			}
			$file   = strtolower( basename( (string) wp_parse_url( $src, PHP_URL_PATH ) ) );
			$start  = max( 0, $pos - 300 );
			$before = mb_strcut( $html, $start, $pos - $start, 'UTF-8' );
			$alt    = '';
			if ( false !== strpos( $file, 'logo' ) ) {
				$alt = 'נקי כמו חדש - חברת ניקיון';
			} elseif ( preg_match( '/class="[^"]*(?:author-pic|testimonial-author)[^"]*"[^<]*$/', $before ) ) {
				$after = mb_strcut( $html, $pos + strlen( $tag ), 2500, 'UTF-8' );
				if ( preg_match( '/id="(?:slidotestname|titlooname)"[^>]*>([^<]+)</u', $after, $n ) || preg_match( '/<h3[^>]*>([^<]+)<\/h3>/u', $after, $n ) ) {
					$alt = cleanew_alt_clean( $n[1] );
				}
			}
			if ( '' === $alt ) {
				return $tag;
			}
			$tag = preg_replace( '/\salt\s*=\s*("|\')[^"\']*\1/i', '', $tag );
			return preg_replace( '/^<img\b/i', '<img alt="' . esc_attr( $alt ) . '"', $tag );
		},
		$html,
		-1,
		$count,
		PREG_OFFSET_CAPTURE
	);
	return is_string( $result ) ? $result : $html;
}
add_action(
	'template_redirect',
	function () {
		if ( is_admin() || is_feed() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}
		ob_start( 'cleanew_fill_img_alts' );
	},
	1
);

/* === cleanew SEO: index cleanup (Claude, 2026-12-16) ===
 * Thank-you page (ID 2243) out of the index; author and category archives 301 to real pages. */
function cleanew_is_noindex_page() {
	return is_page( 2243 );
}
add_filter( 'wp_robots', function ( $robots ) {
	if ( cleanew_is_noindex_page() ) {
		unset( $robots['index'] );
		$robots['noindex'] = true;
		$robots['follow']  = true;
	}
	return $robots;
}, 99 );
add_filter( 'wpseo_robots', function ( $robots ) {
	return cleanew_is_noindex_page() ? 'noindex, follow' : $robots;
}, 99 );
add_filter( 'wpseo_robots_array', function ( $robots ) {
	if ( cleanew_is_noindex_page() ) {
		$robots['index'] = 'noindex';
	}
	return $robots;
}, 99 );
add_action( 'template_redirect', function () {
	if ( is_author() ) {
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
	if ( is_category() ) {
		$blog = (int) get_option( 'page_for_posts' );
		wp_safe_redirect( $blog ? get_permalink( $blog ) : home_url( '/' ), 301 );
		exit;
	}
}, 1 );
add_filter( 'wpseo_exclude_from_sitemap_by_post_ids', function ( $ids ) {
	$ids[] = 2243;
	return $ids;
} );
add_filter( 'wpseo_sitemap_exclude_author', function () {
	return array();
} );
add_filter( 'wpseo_sitemap_exclude_taxonomy', function ( $exclude, $taxonomy ) {
	return 'category' === $taxonomy ? true : $exclude;
}, 10, 2 );

