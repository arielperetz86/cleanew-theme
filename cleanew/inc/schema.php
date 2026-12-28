<?php
/**
 * One JSON-LD graph per page (replaces Yoast's graph, the reviews plugin's
 * LocalBusiness block, the FAQ microdata and the hand-written HowTo script).
 * Nodes link to each other by @id so search engines and AI tools read one
 * connected picture of the business. No review or rating markup on purpose:
 * Google ignores (and can penalise) a business marking up its own reviews.
 */
defined( 'ABSPATH' ) || exit;

if ( ! defined( 'CN_HOME_FROM_PRICE' ) ) {
	define( 'CN_HOME_FROM_PRICE', 450 );
}

const CN_PHONE = '+972-53-352-5195';
// דפנה 5, תל אביב (the business address), from the business's Google Maps listing.
const CN_GEO_LAT = 32.078548;
const CN_GEO_LNG = 34.7902065;

function cn_sid( $frag ) {
	return home_url( '/#' . $frag );
}

/** Rows of an ACF repeater, read straight from post meta. */
function cn_repeater_rows( $post_id, $name, $subs ) {
	$count = (int) get_post_meta( $post_id, $name, true );
	$rows  = array();
	for ( $i = 0; $i < $count; $i++ ) {
		$row = array();
		foreach ( $subs as $sub ) {
			$row[ $sub ] = get_post_meta( $post_id, $name . '_' . $i . '_' . $sub, true );
		}
		$rows[] = $row;
	}
	return $rows;
}

function cn_schema_text( $html ) {
	$t = html_entity_decode( wp_strip_all_tags( strip_shortcodes( (string) $html ) ), ENT_QUOTES, 'UTF-8' );
	return trim( preg_replace( '/\s+/u', ' ', $t ) );
}

function cn_schema_image( $id_or_url, $node_id ) {
	$url = is_numeric( $id_or_url ) ? wp_get_attachment_url( (int) $id_or_url ) : $id_or_url;
	if ( ! $url ) {
		return null;
	}
	$img = array( '@type' => 'ImageObject', '@id' => $node_id, 'url' => $url, 'contentUrl' => $url, 'inLanguage' => 'he-IL' );
	$aid = is_numeric( $id_or_url ) ? (int) $id_or_url : attachment_url_to_postid( $url );
	if ( $aid ) {
		$meta = wp_get_attachment_metadata( $aid );
		if ( ! empty( $meta['width'] ) ) {
			$img['width']  = (int) $meta['width'];
			$img['height'] = (int) $meta['height'];
		}
		$alt = get_post_meta( $aid, '_wp_attachment_image_alt', true );
		if ( $alt ) {
			$img['caption'] = $alt;
		}
	}
	return $img;
}

function cn_schema_social() {
	$out = array();
	foreach ( array( 'facebook_link', 'instagram_link', 'tiktok_link', 'youtube_link' ) as $k ) {
		$v = get_option( 'options_' . $k );
		if ( $v ) {
			$out[] = esc_url_raw( $v );
		}
	}
	return $out;
}

/** Service areas: the city pages that are children of the areas page, else the country. */
function cn_schema_areas() {
	$areas = get_transient( 'cn_schema_areas' );
	if ( false === $areas ) {
		$areas = array();
		$pages = get_posts( array( 'post_type' => 'page', 'posts_per_page' => -1, 'post_status' => 'publish', 'fields' => 'ids' ) );
		foreach ( $pages as $pid ) {
			$slug = urldecode( get_post_field( 'post_name', $pid ) );
			if ( preg_match( '/^חברת-ניקיון-ב(.+)$/u', $slug, $m ) ) {
				$areas[] = str_replace( '-', ' ', $m[1] );
			}
		}
		set_transient( 'cn_schema_areas', $areas, DAY_IN_SECONDS );
	}
	$out = array( array( '@type' => 'Country', 'name' => 'ישראל' ) );
	foreach ( $areas as $a ) {
		$out[] = array( '@type' => 'City', 'name' => $a );
	}
	return $out;
}
add_action( 'save_post_page', function () {
	delete_transient( 'cn_schema_areas' );
} );

function cn_schema_business() {
	$logo = cn_schema_image( 399, cn_sid( '/schema/logo/image/' ) );
	$biz  = array(
		'@type'                     => array( 'LocalBusiness', 'ProfessionalService' ),
		'@id'                       => cn_sid( 'localbusiness' ),
		'name'                      => 'נקי כמו חדש - חברת ניקיון',
		'alternateName'             => 'נקי כמו חדש',
		'url'                       => home_url( '/' ),
		'telephone'                 => CN_PHONE,
		'logo'                      => array( '@id' => cn_sid( '/schema/logo/image/' ) ),
		'image'                     => array( '@id' => cn_sid( '/schema/logo/image/' ) ),
		'description'               => get_bloginfo( 'description' ),
		'priceRange'                => '₪₪',
		'currenciesAccepted'        => 'ILS',
		'address'                   => array(
			'@type'           => 'PostalAddress',
			'streetAddress'   => 'דפנה 5',
			'addressLocality' => 'תל אביב',
			'postalCode'      => '6492601',
			'addressCountry'  => 'IL',
		),
		// Same hours as the Google Business profile (checked 17.12.2026).
		'openingHoursSpecification' => array(
			array( '@type' => 'OpeningHoursSpecification', 'dayOfWeek' => array( 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday' ), 'opens' => '00:00', 'closes' => '23:59' ),
			array( '@type' => 'OpeningHoursSpecification', 'dayOfWeek' => 'Friday', 'opens' => '06:30', 'closes' => '16:00' ),
			array( '@type' => 'OpeningHoursSpecification', 'dayOfWeek' => 'Saturday', 'opens' => '18:00', 'closes' => '23:00' ),
		),
		'areaServed'                => cn_schema_areas(),
		'parentOrganization'        => array( '@id' => cn_sid( 'organization' ) ),
		'founder'                   => array( '@id' => cn_sid( 'author' ) ),
		'geo'                       => array( '@type' => 'GeoCoordinates', 'latitude' => CN_GEO_LAT, 'longitude' => CN_GEO_LNG ),
		'hasMap'                    => 'https://www.google.com/maps/place/?q=place_id:' . CN_REVIEWS_PLACE,
		'knowsAbout'                => cn_schema_knows(),
		'sameAs'                    => cn_schema_social(),
	);
	if ( is_front_page() && ( $cat = cn_schema_offer_catalog() ) ) {
		$biz['hasOfferCatalog'] = $cat;
	}
	$nodes = array(
		array(
			'@type'  => 'Organization',
			'@id'    => cn_sid( 'organization' ),
			'name'   => 'נקי כמו חדש - חברת ניקיון',
			'url'    => home_url( '/' ),
			'logo'   => $logo,
			'image'  => array( '@id' => cn_sid( '/schema/logo/image/' ) ),
			'telephone' => CN_PHONE,
			'address'   => $biz['address'],
			'sameAs' => cn_schema_social(),
			'contactPoint' => array(
				'@type'             => 'ContactPoint',
				'telephone'         => CN_PHONE,
				'contactType'       => 'customer service',
				'areaServed'        => 'IL',
				'availableLanguage' => array( 'Hebrew', 'Russian' ),
			),
		),
		$biz,
	);
	return $nodes;
}

function cn_schema_person() {
	$name = (string) get_option( 'options_author_name' );
	if ( '' === $name ) {
		return null;
	}
	$p = array(
		'@type'    => 'Person',
		'@id'      => cn_sid( 'author' ),
		'name'     => $name,
		'jobTitle' => cn_schema_text( get_option( 'options_author_job_position' ) ),
		'worksFor' => array( '@id' => cn_sid( 'organization' ) ),
		'knowsAbout' => cn_schema_knows(),
		'description' => mb_substr( cn_schema_text( get_option( 'options_author_description' ) ), 0, 300 ),
	);
	$pic = get_option( 'options_author_picture' );
	if ( $pic && ( $img = cn_schema_image( $pic, cn_sid( 'author-image' ) ) ) ) {
		$p['image'] = $img;
	}
	return array_filter( $p );
}

function cn_schema_breadcrumbs( $url ) {
	$list = array();
	foreach ( cn_breadcrumb_items() as $i => $it ) {
		$li = array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => cn_schema_text( $it[0] ) );
		if ( '' !== $it[1] ) {
			$li['item'] = $it[1];
		}
		$list[] = $li;
	}
	return array( '@type' => 'BreadcrumbList', '@id' => $url . '#breadcrumb', 'itemListElement' => $list );
}

/** The existing Service logic (was cleanew_service_schema in functions.php). */
/** True for a page that is a service we sell (the same test for the page's own Service node and the catalog). */
function cn_schema_is_service( $post ) {
	$post = get_post( $post );
	if ( ! $post || 'page' !== $post->post_type || (int) get_option( 'page_on_front' ) === $post->ID ) {
		return false;
	}
	$slug = urldecode( $post->post_name );
	if ( preg_match( '/(תודה|מדיניות|תנאי|נגישות|צור-קשר|אודות|בלוג|מאמרים|אזורים|מפת|המלצה|מחירון|privacy|thank|contact|about)/u', $slug ) || 2243 === $post->ID ) {
		return false;
	}
	$title     = cn_schema_text( get_the_title( $post ) );
	$seo_title = (string) get_post_meta( $post->ID, '_yoast_wpseo_title', true );
	return '' !== $title && false === strpos( $seo_title . $title, '?' );
}

/**
 * The service pages (not city pages, not how-to guides, not the Russian page), cached for a day.
 * Each row: id, name, url, top (true when it is not a sub page of another service).
 */
function cn_schema_services() {
	$rows = get_transient( 'cn_schema_services_v2' );
	if ( false !== $rows ) {
		return $rows;
	}
	$rows  = array();
	$pages = get_posts( array( 'post_type' => 'page', 'posts_per_page' => -1, 'post_status' => 'publish', 'orderby' => 'menu_order title', 'order' => 'ASC' ) );
	foreach ( $pages as $p ) {
		$slug = urldecode( $p->post_name );
		if ( ! cn_schema_is_service( $p ) || preg_match( '/^(חברת-ניקיון-ב|שירותים-נוספים$)/u', $slug ) || preg_match( '/\p{Cyrillic}/u', $slug ) || get_post_meta( $p->ID, 'schema_name', true ) ) {
			continue;
		}
		$rows[] = array(
			'id'   => $p->ID,
			'name' => cn_schema_text( get_the_title( $p ) ),
			'url'  => get_permalink( $p ),
			'top'  => ! $p->post_parent || ! cn_schema_is_service( $p->post_parent ),
		);
	}
	set_transient( 'cn_schema_services_v2', $rows, DAY_IN_SECONDS );
	return $rows;
}
add_action( 'save_post_page', function () {
	delete_transient( 'cn_schema_services_v2' );
} );

/** What the business and Asaf know: the names of the main services on the site. */
function cn_schema_knows() {
	$out = array();
	foreach ( cn_schema_services() as $r ) {
		if ( $r['top'] ) {
			$out[] = $r['name'];
		}
	}
	return array_values( array_unique( $out ) );
}

/** Home page: every service as an offer of the business (hasOfferCatalog). */
function cn_schema_offer_catalog() {
	$items = array();
	foreach ( cn_schema_services() as $r ) {
		$items[] = array(
			'@type'       => 'Offer',
			'itemOffered' => array( '@type' => 'Service', '@id' => $r['url'] . '#service', 'name' => $r['name'], 'url' => $r['url'] ),
		);
	}
	return $items ? array( '@type' => 'OfferCatalog', '@id' => cn_sid( 'services' ), 'name' => 'שירותי נקי כמו חדש', 'itemListElement' => $items ) : null;
}

function cn_schema_service( $post, $url, $title ) {
	if ( ! is_page() || is_front_page() || ! cn_schema_is_service( $post ) ) {
		return null;
	}
	$slug      = urldecode( $post->post_name );
	$seo_title = (string) get_post_meta( $post->ID, '_yoast_wpseo_title', true );
	$area = array( '@type' => 'Country', 'name' => 'ישראל' );
	if ( preg_match( '/^חברת-ניקיון-ב(.+)$/u', $slug, $m ) ) {
		$area = array(
			'@type'            => 'City',
			'name'             => str_replace( '-', ' ', $m[1] ),
			'containedInPlace' => array( '@type' => 'Country', 'name' => 'ישראל' ),
		);
	}
	$s = array(
		'@type'       => 'Service',
		'@id'         => $url . '#service',
		'name'        => $title,
		'serviceType' => $title,
		'url'         => $url,
		'provider'    => array( '@id' => cn_sid( 'localbusiness' ) ),
		'areaServed'  => $area,
		'mainEntityOfPage' => array( '@id' => $url ),
	);
	$desc = cn_seo_description();
	if ( $desc ) {
		$s['description'] = $desc;
	}
	$from = 0;
	if ( preg_match( '/(\d[\d,]*)\s*₪/u', $seo_title . ' ' . $title, $m ) ) {
		$from = (float) str_replace( ',', '', $m[1] );
	} elseif ( 'ניקיון-דירות-airbnb' === $slug ) {
		$from = 250.0; // turnover cleaning between guests (Ariel 28.12), below the site-wide "from" price.
	} elseif ( preg_match( '/^(חברת-ניקיון-ב|ניקיון-דיר|ניקיון-בתים|ניקיון-בית)/u', $slug ) ) {
		$from = (float) CN_HOME_FROM_PRICE; // the site-wide "from" price for home / apartment cleaning.
	}
	if ( $from > 0 ) {
		$s['offers'] = array(
			'@type'              => 'Offer',
			'url'                => $url,
			'price'              => $from,
			'priceCurrency'      => 'ILS',
			'description'        => 'החל מ-' . number_format_i18n( $from ) . ' ₪',
			'availability'       => 'https://schema.org/InStock',
			'areaServed'         => $area,
			'seller'             => array( '@id' => cn_sid( 'localbusiness' ) ),
			'priceSpecification' => array(
				'@type'         => 'PriceSpecification',
				'minPrice'      => $from,
				'price'         => $from,
				'priceCurrency' => 'ILS',
			),
		);
		if ( preg_match( '/(למ"ר|למ״ר|למטר|לרבוע)/u', $seo_title . ' ' . $title ) ) {
			$s['offers']['priceSpecification']['unitText'] = 'מ"ר';
			$s['offers']['description'] .= ' למ"ר';
		}
	}
	return $s;
}

function cn_schema_faq( $post_id, $url ) {
	$rows = cn_repeater_rows( $post_id, 'faq', array( 'faq_question', 'faq_answer' ) );
	$q    = array();
	foreach ( $rows as $r ) {
		$name = cn_schema_text( $r['faq_question'] );
		$ans  = trim( wp_kses( wpautop( (string) $r['faq_answer'] ), array( 'p' => array(), 'br' => array(), 'ul' => array(), 'ol' => array(), 'li' => array(), 'b' => array(), 'strong' => array(), 'a' => array( 'href' => array() ) ) ) );
		if ( '' !== $name && '' !== $ans ) {
			$q[] = array( '@type' => 'Question', 'name' => $name, 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $ans ) );
		}
	}
	return $q ? array( '@type' => 'FAQPage', '@id' => $url . '#faq', 'mainEntity' => $q, 'isPartOf' => array( '@id' => $url ) ) : null;
}

function cn_schema_howto( $post_id, $url ) {
	$name = (string) get_post_meta( $post_id, 'schema_name', true );
	$desc = (string) get_post_meta( $post_id, 'schema_description', true );
	$time = (string) get_post_meta( $post_id, 'schema_total_time', true );
	if ( '' === $name || '' === $desc || '' === $time ) {
		return null;
	}
	$h = array( '@type' => 'HowTo', '@id' => $url . '#howto', 'name' => cn_schema_text( $name ), 'description' => cn_schema_text( $desc ), 'totalTime' => $time );
	foreach ( cn_repeater_rows( $post_id, 'supply_list', array( 'supply_name' ) ) as $r ) {
		if ( '' !== $r['supply_name'] ) {
			$h['supply'][] = array( '@type' => 'HowToSupply', 'name' => cn_schema_text( $r['supply_name'] ) );
		}
	}
	foreach ( cn_repeater_rows( $post_id, 'tool_list', array( 'tool_name' ) ) as $r ) {
		if ( '' !== $r['tool_name'] ) {
			$h['tool'][] = array( '@type' => 'HowToTool', 'name' => cn_schema_text( $r['tool_name'] ) );
		}
	}
	foreach ( cn_repeater_rows( $post_id, 'step_list', array( 'step_name', 'step_text', 'step_image' ) ) as $i => $r ) {
		$step = array( '@type' => 'HowToStep', 'position' => $i + 1, 'name' => cn_schema_text( $r['step_name'] ), 'text' => cn_schema_text( $r['step_text'] ), 'url' => $url . '#step' . ( $i + 1 ) );
		if ( $r['step_image'] ) {
			$src = is_numeric( $r['step_image'] ) ? wp_get_attachment_url( (int) $r['step_image'] ) : $r['step_image'];
			if ( $src ) {
				$step['image'] = $src;
			}
		}
		$h['step'][] = array_filter( $step );
	}
	return $h;
}

/** ItemList of posts/pages (blog, archives, parent pages, areas). Ariel 17.12: schema for all that can have it. */
function cn_schema_itemlist( $url, $posts, $name = '' ) {
	$items = array();
	$i     = 0;
	foreach ( $posts as $p ) {
		$p = get_post( $p );
		if ( ! $p || 'publish' !== $p->post_status ) {
			continue;
		}
		$items[] = array( '@type' => 'ListItem', 'position' => ++$i, 'url' => get_permalink( $p ), 'name' => cn_schema_text( get_the_title( $p ) ) );
	}
	if ( ! $items ) {
		return null;
	}
	$o = array( '@type' => 'ItemList', '@id' => $url . '#list', 'numberOfItems' => count( $items ), 'itemListElement' => $items );
	if ( $name ) {
		$o['name'] = $name;
	}
	return $o;
}

/** Price list from the real price table (same data as the calculator). */
function cn_schema_catalog( $url ) {
	if ( ! function_exists( 'cn_v2_prices' ) ) {
		return null;
	}
	$cats = array();
	foreach ( cn_v2_prices() as $k => $s ) {
		$offers = array();
		foreach ( $s['rows'] as $label => $r ) {
			$n = 'rooms' === $s['by'] ? ( 1 === (int) $label ? 'חדר אחד' : $label . ' חדרים' ) : $label;
			$offers[] = array(
				'@type'              => 'Offer',
				'name'               => $s['label'] . ' - ' . $n,
				'priceCurrency'      => 'ILS',
				'priceSpecification' => array(
					'@type'         => 'PriceSpecification',
					'minPrice'      => $r[0],
					'maxPrice'      => $r[1],
					'priceCurrency' => 'ILS',
					'unitText'      => 'm2' === $s['by'] ? 'למ"ר' : 'לעבודה',
				),
				'seller'             => array( '@id' => cn_sid( 'localbusiness' ) ),
			);
		}
		$cats[] = array( '@type' => 'OfferCatalog', 'name' => $s['label'], 'itemListElement' => $offers );
	}
	return array( '@type' => 'OfferCatalog', '@id' => $url . '#prices', 'name' => 'מחירון נקי כמו חדש', 'itemListElement' => $cats );
}

/** Job photos: the before/after pictures in the page (and the home gallery), our own work. */
function cn_schema_job_photos( $post, $skip_url ) {
	$known = array( 2660, 1670, 1990, 2008, 2704, 1390, 2683, 2636, 2741, 2677, 2825, 2826, 2827, 2828, 2829, 2830, 2831, 2832, 2833, 2834, 2835 );
	$ids   = array();
	if ( preg_match_all( '/<img[^>]+>/i', (string) $post->post_content, $m ) ) {
		foreach ( $m[0] as $tag ) {
			if ( ! preg_match( '/wp-image-(\d+)/', $tag, $im ) ) {
				continue;
			}
			$id  = (int) $im[1];
			$hay = urldecode( $tag ) . ' ' . get_post_meta( $id, '_wp_attachment_image_alt', true );
			if ( in_array( $id, $known, true ) || preg_match( '/(לפני|אחרי|lifnei|before-after)/u', $hay ) ) {
				$ids[] = $id;
			}
		}
	}
	if ( is_front_page() && function_exists( 'cn_v2_before_after' ) ) {
		$ids = array_merge( $ids, array( 2660, 1670, 1990, 2008, 2704 ) );
	}
	$out = array();
	foreach ( array_slice( array_unique( $ids ), 0, 15 ) as $id ) {
		$img = cn_schema_image( $id, home_url( '/#photo-' . $id ) );
		if ( ! $img || $img['url'] === $skip_url ) {
			continue;
		}
		$img['creator']         = array( '@id' => cn_sid( 'organization' ) );
		$img['copyrightHolder'] = array( '@id' => cn_sid( 'organization' ) );
		$img['creditText']      = 'נקי כמו חדש';
		// Real terms: the copyright section of the terms page (no use without written permission), permission via the contact page.
		$img['copyrightNotice']    = '© נקי כמו חדש. כל הזכויות שמורות.';
		$img['license']            = home_url( '/תנאי-שימוש/#zkwywt_ywzrym_wqnyyn_rwhny' );
		$img['acquireLicensePage'] = home_url( '/צור-קשר/' );
		$out[] = $img;
	}
	return $out;
}

/** VideoObject for each TikTok video on the home page. The upload time is in the TikTok id (its top 32 bits). */
function cn_schema_videos() {
	if ( ! function_exists( 'cn_v2_video_list' ) ) {
		return array();
	}
	$out = array();
	foreach ( cn_v2_video_list() as $id => $v ) {
		$thumb = wp_get_attachment_url( $v['cover'] );
		$secs  = intdiv( (int) $id, 4294967296 );
		if ( ! $thumb || $secs < 1400000000 ) {
			continue;
		}
		$out[] = array(
			'@type'        => 'VideoObject',
			'@id'          => cn_sid( 'video-' . $id ),
			'name'         => $v['title'],
			'description'  => $v['title'] . ' - סרטון מהעבודה של נקי כמו חדש',
			'thumbnailUrl' => $thumb,
			'uploadDate'   => gmdate( 'c', $secs ),
			'embedUrl'     => 'https://www.tiktok.com/embed/v2/' . $id,
			'url'          => 'https://www.tiktok.com/@cleanew_israel/video/' . $id,
			'inLanguage'   => 'he-IL',
			'author'       => array( '@id' => cn_sid( 'organization' ) ),
			'publisher'    => array( '@id' => cn_sid( 'organization' ) ),
		);
	}
	return $out;
}

function cn_schema_graph() {
	if ( is_404() || is_search() ) {
		return array();
	}
	$graph   = array();
	$site    = array(
		'@type'           => 'WebSite',
		'@id'             => cn_sid( 'website' ),
		'url'             => home_url( '/' ),
		'name'            => get_bloginfo( 'name' ),
		'alternateName'   => 'נקי כמו חדש - חברת ניקיון',
		'description'     => get_bloginfo( 'description' ),
		'publisher'       => array( '@id' => cn_sid( 'organization' ) ),
		'inLanguage'      => 'he-IL',
		'potentialAction' => array(
			array(
				'@type'       => 'SearchAction',
				'target'      => array( '@type' => 'EntryPoint', 'urlTemplate' => home_url( '/?s={search_term_string}' ) ),
				'query-input' => 'required name=search_term_string',
			),
		),
	);
	$graph[] = $site;
	foreach ( cn_schema_business() as $n ) {
		$graph[] = $n;
	}
	$person = cn_schema_person();
	if ( $person ) {
		$graph[] = $person;
	}

	$url = cn_seo_canonical();
	if ( '' === $url ) {
		$url = home_url( add_query_arg( array() ) );
	}
	$name = cn_seo_title();
	$page = array(
		'@type'      => 'WebPage',
		'@id'        => $url,
		'url'        => $url,
		'name'       => $name,
		'isPartOf'   => array( '@id' => cn_sid( 'website' ) ),
		'inLanguage' => 'he-IL',
		'breadcrumb' => array( '@id' => $url . '#breadcrumb' ),
	);
	$desc = cn_seo_description();
	if ( $desc ) {
		$page['description'] = $desc;
	}

	if ( is_singular() ) {
		$post  = get_queried_object();
		$title = cn_schema_text( get_the_title( $post ) );
		$slug  = urldecode( $post->post_name );
		$page['datePublished'] = get_post_time( 'c', true, $post );
		$page['dateModified']  = get_post_modified_time( 'c', true, $post );
		if ( is_front_page() ) {
			$page['about'] = array( '@id' => cn_sid( 'localbusiness' ) );
		} elseif ( preg_match( '/צור-קשר/u', $slug ) ) {
			$page['@type'] = 'ContactPage';
		} elseif ( preg_match( '/אודות/u', $slug ) ) {
			$page['@type'] = 'AboutPage';
			$page['about'] = array( '@id' => cn_sid( 'localbusiness' ) );
		} elseif ( preg_match( '/^(אזורים|בלוג|שירותים-נוספים)$/u', $slug ) ) {
			$page['@type'] = 'CollectionPage';
		}
		$img = get_post_thumbnail_id( $post );
		if ( ! $img && preg_match( '/<img[^>]+(?:data-lazy-src|src)="([^"]+\/uploads\/[^"]+)"/', $post->post_content, $im ) ) {
			$img = $im[1];
		}
		if ( ! $img && function_exists( 'cn_v2' ) && cn_v2() && function_exists( 'cn_v2_hero_photo' ) ) {
			$img = cn_v2_hero_photo( $post->ID ); // v2: the hero picture shown on the page (alt = H1).
		}
		if ( $img && ( $io = cn_schema_image( $img, $url . '#primaryimage' ) ) ) {
			$graph[]                     = $io;
			$page['primaryImageOfPage'] = array( '@id' => $url . '#primaryimage' );
			$page['image']              = array( '@id' => $url . '#primaryimage' );
		}
		// The Russian page is in Russian.
		if ( preg_match( '/\p{Cyrillic}/u', $slug ) ) {
			$page['inLanguage'] = 'ru';
		}
		// Our own before/after job photos on this page, as pictures of the business.
		$photos = cn_schema_job_photos( $post, isset( $io['url'] ) ? $io['url'] : '' );
		if ( $photos ) {
			$page['image'] = isset( $page['image'] ) ? array( $page['image'] ) : array();
			foreach ( $photos as $ph ) {
				$graph[]         = $ph;
				$page['image'][] = array( '@id' => $ph['@id'] );
			}
		}
		// Home page: the TikTok videos from the work.
		if ( is_front_page() ) {
			foreach ( cn_schema_videos() as $v ) {
				$graph[]         = $v;
				$page['video'][] = array( '@id' => $v['@id'] );
			}
		}
		$check = get_post_meta( $post->ID, 'show_author_info', true );
		$check = maybe_unserialize( $check );
		$hide  = is_array( $check ) && in_array( 'yes', $check, true );
		if ( $person && ! $hide && ! is_front_page() ) {
			$page['author']   = array( '@id' => cn_sid( 'author' ) );
			$page['reviewedBy'] = array( '@id' => cn_sid( 'author' ) );
		}
		if ( is_singular( 'post' ) ) {
			$art = array(
				'@type'            => 'BlogPosting',
				'@id'              => $url . '#article',
				'headline'         => mb_substr( $title, 0, 110 ),
				'isPartOf'         => array( '@id' => $url ),
				'mainEntityOfPage' => array( '@id' => $url ),
				'datePublished'    => $page['datePublished'],
				'dateModified'     => $page['dateModified'],
				'author'           => $person ? array( '@id' => cn_sid( 'author' ) ) : array( '@id' => cn_sid( 'organization' ) ),
				'publisher'        => array( '@id' => cn_sid( 'organization' ) ),
				'inLanguage'       => 'he-IL',
				'wordCount'        => count( preg_split( '/\s+/u', cn_schema_text( $post->post_content ) ) ),
			);
			if ( isset( $page['image'] ) ) {
				$art['image'] = $page['image'];
			}
			if ( $desc ) {
				$art['description'] = $desc;
			}
			$cats = get_the_category( $post->ID );
			if ( $cats ) {
				$art['articleSection'] = wp_list_pluck( $cats, 'name' );
			}
			$tags = get_the_tags( $post->ID );
			if ( $tags ) {
				$art['keywords'] = implode( ', ', wp_list_pluck( $tags, 'name' ) );
			}
			$art['about']     = array( '@id' => cn_sid( 'localbusiness' ) );
			$art['speakable'] = array( '@type' => 'SpeakableSpecification', 'cssSelector' => array( 'h1', '.entry > p:first-of-type' ) );
			$page['@type']    = 'WebPage';
			$page['mainEntity'] = array( '@id' => $url . '#article' );
			$graph[] = $art;
		}
		$service = cn_schema_service( $post, $url, $title );
		if ( $service ) {
			$graph[]       = $service;
			if ( empty( $page['mainEntity'] ) ) { $page['mainEntity'] = array( '@id' => $url . '#service' ); }
		}
		$faq = cn_schema_faq( $post->ID, $url );
		if ( $faq ) {
			$graph[] = $faq;
			$page['hasPart'][] = array( '@id' => $url . '#faq' );
		}
		$howto = cn_schema_howto( $post->ID, $url );
		if ( $howto ) {
			$graph[] = $howto;
			$page['hasPart'][] = array( '@id' => $url . '#howto' );
		}
		// Lists: the blog page, the areas page and every parent page with sub pages.
		$kids = array();
		if ( (int) get_option( 'page_for_posts' ) === $post->ID || preg_match( '/^(בלוג|מאמרים)$/u', $slug ) ) {
			$kids = get_posts( array( 'post_type' => 'post', 'numberposts' => 50, 'fields' => 'ids' ) );
		} elseif ( 'page' === $post->post_type && ! is_front_page() ) {
			$kids = get_children( array( 'post_parent' => $post->ID, 'post_type' => 'page', 'post_status' => 'publish', 'fields' => 'ids', 'orderby' => 'menu_order', 'order' => 'ASC' ) );
			if ( ! $kids && 'אזורים' === $slug && function_exists( 'cn_v2_cities' ) ) {
				$kids = array_keys( (array) cn_v2_cities() );
			}
		}
		$list = $kids ? cn_schema_itemlist( $url, $kids, $title ) : null;
		if ( $list ) {
			$graph[]           = $list;
			$page['hasPart'][] = array( '@id' => $url . '#list' );
			if ( 'WebPage' === $page['@type'] ) {
				$page['@type'] = array( 'WebPage', 'CollectionPage' );
			}
		}
		// Price list page: the real prices as an offer catalog.
		if ( preg_match( '/מחירון/u', $slug ) && ( $cat = cn_schema_catalog( $url ) ) ) {
			$graph[]            = $cat;
			$page['mainEntity'] = array( '@id' => $url . '#prices' );
		}
		// City pages: the city and its neighbourhoods we serve.
		if ( function_exists( 'cn_v2_city_intro' ) ) {
			$hoods = cn_v2_city_intro( 'hoods:' . $post->ID );
			if ( $hoods ) {
				$city = array(
					'@type'         => 'City',
					'@id'           => $url . '#city',
					'name'          => preg_replace( '/^חברת ניקיון ב/u', '', $title ),
					'containedInPlace' => array( '@type' => 'Country', 'name' => 'ישראל' ),
					'containsPlace' => array_map( function ( $h ) {
						return array( '@type' => 'Place', 'name' => $h );
					}, $hoods ),
				);
				$graph[]                 = $city;
				$page['contentLocation'] = array( '@id' => $url . '#city' );
				$page['spatialCoverage'] = array( '@id' => $url . '#city' );
			}
		}
		$page['potentialAction'] = array( array( '@type' => 'ReadAction', 'target' => array( $url ) ) );
	} elseif ( is_home() || is_archive() ) {
		$page['@type'] = 'CollectionPage';
		global $wp_query;
		$list = cn_schema_itemlist( $url, wp_list_pluck( (array) $wp_query->posts, 'ID' ), $name );
		if ( $list ) {
			$graph[]         = $list;
			$page['hasPart'] = array( array( '@id' => $url . '#list' ) );
		}
	}
	$graph[] = $page;
	$graph[] = cn_schema_breadcrumbs( $url );
	return array_values( array_filter( $graph ) );
}

add_action( 'wp_head', function () {
	$graph = cn_schema_graph();
	if ( ! $graph ) {
		return;
	}
	echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
}, 20 );
