<?php
/**
 * SEO head output, breadcrumbs, XML sitemaps and robots.txt.
 * Replaces Yoast SEO. Reads the titles and descriptions that were saved
 * in Yoast's fields, so nothing has to be re-entered.
 *
 * @package cleanew
 */

defined( 'ABSPATH' ) || exit;

const CN_SEP = '-';

/** Pages that must stay out of the index (thank-you page). */
function cn_noindex_ids() {
	return array( 2243 );
}

/** Replace Yoast %%variables%% in a stored title or description. */
function cn_seo_vars( $text, $post = null ) {
	if ( false === strpos( (string) $text, '%%' ) ) {
		return $text;
	}
	$paged = max( (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
	$map   = array(
		'%%sitename%%' => get_bloginfo( 'name' ),
		'%%sitedesc%%' => get_bloginfo( 'description' ),
		'%%sep%%'      => CN_SEP,
		'%%page%%'     => $paged > 1 ? sprintf( 'עמוד %d', $paged ) : '',
		'%%title%%'    => $post ? get_the_title( $post ) : '',
		'%%excerpt%%'  => $post ? wp_strip_all_tags( get_the_excerpt( $post ) ) : '',
		'%%currentyear%%' => wp_date( 'Y' ),
		'%%currentmonth%%' => wp_date( 'F' ),
		'%%term_title%%' => is_tax() || is_category() || is_tag() ? single_term_title( '', false ) : '',
		'%%searchphrase%%' => get_search_query(),
	);
	$text = strtr( $text, $map );
	$text = preg_replace( '/%%[a-z_]+%%/i', '', $text );
	return trim( preg_replace( '/\s+/u', ' ', $text ) );
}

/** The post the current request is about, or null. */
function cn_seo_post() {
	if ( is_singular() ) {
		return get_queried_object();
	}
	if ( is_home() && get_option( 'page_for_posts' ) ) {
		return get_post( (int) get_option( 'page_for_posts' ) );
	}
	return null;
}

function cn_seo_title() {
	$post = cn_seo_post();
	if ( $post ) {
		$custom = get_post_meta( $post->ID, '_yoast_wpseo_title', true );
		$tpl    = $custom ? $custom : '%%title%% %%page%% %%sep%% %%sitename%%';
		return cn_seo_vars( $tpl, $post );
	}
	if ( is_404() ) {
		return cn_seo_vars( 'Page not found %%sep%% %%sitename%%' );
	}
	if ( is_search() ) {
		return cn_seo_vars( 'חיפוש עבור %%searchphrase%% %%page%% %%sep%% %%sitename%%' );
	}
	return cn_seo_vars( '%%sitename%% %%page%% %%sep%% %%sitedesc%%' );
}

function cn_seo_description() {
	$post = cn_seo_post();
	if ( ! $post ) {
		return '';
	}
	return cn_seo_vars( (string) get_post_meta( $post->ID, '_yoast_wpseo_metadesc', true ), $post );
}

remove_action( 'wp_head', 'rel_canonical' );

/** Upper-case percent-encoding, the form Yoast printed and Google has indexed. */
function cn_seo_upper_encoding( $url ) {
	return preg_replace_callback( '/%[0-9a-f]{2}/i', function ( $m ) {
		return strtoupper( $m[0] );
	}, $url );
}

function cn_seo_canonical() {
	return cn_seo_upper_encoding( cn_seo_canonical_raw() );
}

function cn_seo_canonical_raw() {
	$post = cn_seo_post();
	if ( $post ) {
		$custom = get_post_meta( $post->ID, '_yoast_wpseo_canonical', true );
		if ( $custom ) {
			return $custom;
		}
		$url   = get_permalink( $post );
		$paged = (int) get_query_var( 'paged' );
		if ( $paged > 1 ) {
			$url = trailingslashit( $url ) . 'page/' . $paged . '/';
		}
		return $url;
	}
	if ( is_front_page() ) {
		return home_url( '/' );
	}
	return '';
}

function cn_seo_is_noindex() {
	if ( is_search() || is_404() ) {
		return true;
	}
	$post = cn_seo_post();
	if ( $post ) {
		if ( in_array( (int) $post->ID, cn_noindex_ids(), true ) ) {
			return true;
		}
		return '1' === (string) get_post_meta( $post->ID, '_yoast_wpseo_meta-robots-noindex', true );
	}
	return false;
}

/** Featured or social image of a post: array( url, w, h, mime ) or null. */
function cn_seo_image( $post ) {
	if ( ! $post ) {
		return null;
	}
	if ( function_exists( 'cn_v2' ) && cn_v2() && function_exists( 'cn_v2_og_image' ) && ( 'page' === $post->post_type || ! has_post_thumbnail( $post ) ) ) {
		$v2 = cn_v2_og_image( $post->ID ); // v2: the picture shown at the top of the page.
		if ( $v2 ) {
			return $v2;
		}
	}
	$id = (int) get_post_meta( $post->ID, '_yoast_wpseo_opengraph-image-id', true );
	if ( ! $id ) {
		$id = (int) get_post_thumbnail_id( $post );
	}
	if ( ! $id ) {
		return null;
	}
	$src = wp_get_attachment_image_src( $id, 'full' );
	if ( ! $src ) {
		return null;
	}
	return array(
		'id'   => $id,
		'url'  => $src[0],
		'w'    => (int) $src[1],
		'h'    => (int) $src[2],
		'mime' => get_post_mime_type( $id ),
		'alt'  => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
	);
}

// Our own <title>.
add_filter( 'pre_get_document_title', 'cn_seo_title', 99 );

// Robots meta through core (one tag only).
add_filter(
	'wp_robots',
	function ( $robots ) {
		if ( ! get_option( 'blog_public' ) ) {
			return array( 'noindex' => true, 'nofollow' => true );
		}
		if ( cn_seo_is_noindex() ) {
			return array(
				'noindex' => true,
				'follow'  => true,
			);
		}
		return array(
			'index'             => true,
			'follow'            => true,
			'max-image-preview' => 'large',
			'max-snippet'       => '-1',
			'max-video-preview' => '-1',
		);
	},
	99
);

add_action(
	'wp_head',
	function () {
		$post  = cn_seo_post();
		$title = cn_seo_title();
		$desc  = cn_seo_description();
		$canon = cn_seo_canonical();
		$out   = array();

		if ( $desc ) {
			$out[] = '<meta name="description" content="' . esc_attr( $desc ) . '">';
		}
		if ( $canon && ! cn_seo_is_noindex() ) {
			$out[] = '<link rel="canonical" href="' . esc_url( $canon ) . '">';
		}

		$og_title = $post ? (string) get_post_meta( $post->ID, '_yoast_wpseo_opengraph-title', true ) : '';
		$og_desc  = $post ? (string) get_post_meta( $post->ID, '_yoast_wpseo_opengraph-description', true ) : '';
		$og_title = $og_title ? cn_seo_vars( $og_title, $post ) : $title;
		$og_desc  = $og_desc ? cn_seo_vars( $og_desc, $post ) : $desc;
		$is_front = is_front_page();

		$out[] = '<meta property="og:locale" content="he_IL">';
		$out[] = '<meta property="og:type" content="' . ( $is_front || ! $post ? 'website' : 'article' ) . '">';
		$out[] = '<meta property="og:title" content="' . esc_attr( $og_title ) . '">';
		if ( $og_desc ) {
			$out[] = '<meta property="og:description" content="' . esc_attr( $og_desc ) . '">';
		}
		if ( $canon ) {
			$out[] = '<meta property="og:url" content="' . esc_url( $canon ) . '">';
		}
		$out[] = '<meta property="og:site_name" content="' . esc_attr( get_bloginfo( 'name' ) ) . '">';
		if ( $post ) {
			$fb = get_option( 'options_facebook_link' );
			if ( $fb ) {
				$out[] = '<meta property="article:publisher" content="' . esc_url( $fb ) . '">';
			}
			if ( 'post' === $post->post_type ) {
				$out[] = '<meta property="article:published_time" content="' . esc_attr( get_post_time( 'c', true, $post ) ) . '">';
			}
			$out[] = '<meta property="article:modified_time" content="' . esc_attr( get_post_modified_time( 'c', true, $post ) ) . '">';
			$img = cn_seo_image( $post );
			if ( $img ) {
				$out[] = '<meta property="og:image" content="' . esc_url( $img['url'] ) . '">';
				if ( $img['w'] ) {
					$out[] = '<meta property="og:image:width" content="' . (int) $img['w'] . '">';
					$out[] = '<meta property="og:image:height" content="' . (int) $img['h'] . '">';
				}
				if ( $img['mime'] ) {
					$out[] = '<meta property="og:image:type" content="' . esc_attr( $img['mime'] ) . '">';
				}
				if ( ! empty( $img['alt'] ) ) {
					$out[] = '<meta property="og:image:alt" content="' . esc_attr( $img['alt'] ) . '">';
				}
				$out[] = '<meta name="twitter:image" content="' . esc_url( $img['url'] ) . '">';
			}
		}
		$out[] = '<meta name="twitter:card" content="summary_large_image">';

		echo "\n" . implode( "\n", $out ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	},
	1
);

/**
 * Breadcrumb items for the current page: array of array( name, url ).
 * The last item has no URL.
 */
function cn_breadcrumb_items() {
	$items = array( array( 'דף הבית', home_url( '/' ) ) );
	if ( is_front_page() ) {
		return $items;
	}
	if ( is_singular( 'post' ) ) {
		$blog = (int) get_option( 'page_for_posts' );
		if ( $blog ) {
			$items[] = array( get_the_title( $blog ), get_permalink( $blog ) );
		}
		$items[] = array( get_the_title(), '' );
	} elseif ( is_page() ) {
		$post = get_queried_object();
		foreach ( array_reverse( get_post_ancestors( $post ) ) as $anc ) {
			$items[] = array( get_the_title( $anc ), get_permalink( $anc ) );
		}
		$items[] = array( get_the_title( $post ), '' );
	} elseif ( is_home() ) {
		$blog    = (int) get_option( 'page_for_posts' );
		$items[] = array( $blog ? get_the_title( $blog ) : 'בלוג', '' );
	} elseif ( is_search() ) {
		$items[] = array( 'חיפשת ' . get_search_query(), '' );
	} elseif ( is_404() ) {
		$items[] = array( 'שגיאה 404: הדף לא נמצא', '' );
	} elseif ( is_archive() ) {
		$items[] = array( 'ארכיון עבור ' . wp_strip_all_tags( get_the_archive_title() ), '' );
	}
	return $items;
}

if ( ! function_exists( 'yoast_breadcrumb' ) ) {
	/** Same markup Yoast printed, so the CSS keeps working. */
	function yoast_breadcrumb( $before = '', $after = '', $display = true ) {
		$items = cn_breadcrumb_items();
		$parts = array();
		$last  = count( $items ) - 1;
		foreach ( $items as $i => $it ) {
			if ( $i === $last ) {
				$parts[] = '<span class="breadcrumb_last" aria-current="page">' . esc_html( $it[0] ) . '</span>';
			} else {
				$parts[] = '<span><a href="' . esc_url( $it[1] ) . '">' . esc_html( $it[0] ) . '</a></span>';
			}
		}
		$html = $before . '<span>' . implode( ' » ', $parts ) . '</span>' . $after;
		if ( $display ) {
			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		return $html;
	}
}

/* ---------- XML sitemaps (same addresses Yoast used) ---------- */

add_filter( 'wp_sitemaps_enabled', '__return_false' );

function cn_sitemap_posts( $type ) {
	$q = new WP_Query(
		array(
			'post_type'      => $type,
			'post_status'    => 'publish',
			'posts_per_page' => 1000,
			'orderby'        => 'modified',
			'order'          => 'DESC',
			'no_found_rows'  => true,
			'post__not_in'   => cn_noindex_ids(),
			'meta_query'     => array(
				'relation' => 'OR',
				array(
					'key'     => '_yoast_wpseo_meta-robots-noindex',
					'compare' => 'NOT EXISTS',
				),
				array(
					'key'     => '_yoast_wpseo_meta-robots-noindex',
					'value'   => '1',
					'compare' => '!=',
				),
			),
		)
	);
	return $q->posts;
}

function cn_sitemap_send( $xml ) {
	status_header( 200 );
	header( 'Content-Type: application/xml; charset=UTF-8' );
	header( 'X-Robots-Tag: noindex, follow' );
	echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . $xml; // phpcs:ignore WordPress.Security.EscapeOutput
	exit;
}

add_action(
	'parse_request',
	function () {
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		$path = (string) wp_parse_url( $uri, PHP_URL_PATH );

		if ( '/sitemap_index.xml' === $path || '/sitemap.xml' === $path ) {
			$xml = '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
			foreach ( array( 'post', 'page' ) as $type ) {
				$posts = cn_sitemap_posts( $type );
				if ( ! $posts ) {
					continue;
				}
				$xml .= "\t<sitemap>\n\t\t<loc>" . esc_url( home_url( '/' . $type . '-sitemap.xml' ) ) . "</loc>\n";
				$xml .= "\t\t<lastmod>" . esc_html( get_post_modified_time( 'c', true, $posts[0] ) ) . "</lastmod>\n\t</sitemap>\n";
			}
			cn_sitemap_send( $xml . '</sitemapindex>' );
		}

		if ( preg_match( '#^/(post|page)-sitemap\.xml$#', $path, $m ) ) {
			$xml = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
			if ( 'page' === $m[1] ) {
				$xml .= "\t<url>\n\t\t<loc>" . esc_url( home_url( '/' ) ) . "</loc>\n\t</url>\n";
			}
			$front = (int) get_option( 'page_on_front' );
			foreach ( cn_sitemap_posts( $m[1] ) as $p ) {
				if ( $p->ID === $front ) {
					continue;
				}
				$xml .= "\t<url>\n\t\t<loc>" . esc_url( cn_seo_upper_encoding( get_permalink( $p ) ) ) . "</loc>\n";
				$xml .= "\t\t<lastmod>" . esc_html( get_post_modified_time( 'c', true, $p ) ) . "</lastmod>\n";
				$img = cn_seo_image( $p );
				if ( $img ) {
					$xml .= "\t\t<image:image>\n\t\t\t<image:loc>" . esc_url( $img['url'] ) . "</image:loc>\n\t\t</image:image>\n";
				}
				$xml .= "\t</url>\n";
			}
			cn_sitemap_send( $xml . '</urlset>' );
		}
	},
	0
);

/* ---------- robots.txt ---------- */

add_filter(
	'robots_txt',
	function () {
		return "User-agent: *\nDisallow:\n\nSitemap: " . home_url( '/sitemap_index.xml' ) . "\n";
	},
	99
);

/* ---------- Search Console verification (value kept in Yoast's saved settings) ---------- */

add_action( 'wp_head', function () {
	$o = get_option( 'wpseo' );
	if ( is_array( $o ) && ! empty( $o['googleverify'] ) ) {
		echo '<meta name="google-site-verification" content="' . esc_attr( $o['googleverify'] ) . '" />' . "\n";
	}
	if ( is_array( $o ) && ! empty( $o['msverify'] ) ) {
		echo '<meta name="msvalidate.01" content="' . esc_attr( $o['msverify'] ) . '" />' . "\n";
	}
}, 2 );

/* ---------- /llms.txt for AI search (served only if no physical file exists) ---------- */

add_action( 'parse_request', function () {
	$path = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ), '/' );
	if ( 'llms.txt' !== $path ) {
		return;
	}
	$out  = '# ' . get_bloginfo( 'name' ) . "\n\n> " . get_bloginfo( 'description' ) . "\n\n";
	$out .= "נקי כמו חדש היא חברת ניקיון ופוליש הפועלת בכל הארץ, 24/7. טלפון: 053-3525-195.\n\n";
	$noindex = cn_noindex_ids();
	$sections = array( 'עמודים' => 'page', 'מאמרים' => 'post' );
	foreach ( $sections as $title => $type ) {
		$out  .= '## ' . $title . "\n";
		$posts = get_posts( array( 'post_type' => $type, 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'menu_order title', 'order' => 'ASC' ) );
		foreach ( $posts as $p ) {
			if ( in_array( (int) $p->ID, $noindex, true ) || '1' === (string) get_post_meta( $p->ID, '_yoast_wpseo_meta-robots-noindex', true ) ) {
				continue;
			}
			$desc = cn_seo_vars( (string) get_post_meta( $p->ID, '_yoast_wpseo_metadesc', true ), $p );
			$out .= '- [' . wp_strip_all_tags( get_the_title( $p ) ) . '](' . get_permalink( $p ) . ')' . ( $desc ? ': ' . $desc : '' ) . "\n";
		}
		$out .= "\n";
	}
	status_header( 200 );
	header( 'Content-Type: text/plain; charset=utf-8' );
	header( 'X-Robots-Tag: noindex' );
	echo $out; // phpcs:ignore
	exit;
}, 1 );
