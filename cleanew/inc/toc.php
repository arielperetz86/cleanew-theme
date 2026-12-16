<?php
/**
 * Table of contents for page/post content.
 * Same markup, anchors and settings as the LuckyWP TOC block it replaces,
 * so existing #links keep working. Settings are read from the plugin's
 * saved options (they stay in the database), with sane defaults.
 */
defined( 'ABSPATH' ) || exit;

function cn_toc_translit( $text ) {
	static $map = null;
	if ( null === $map ) {
		$map = array(
			// Hebrew (alef and ayin are dropped).
			'א' => '', 'ב' => 'b', 'ג' => 'g', 'ד' => 'd', 'ה' => 'h', 'ו' => 'w', 'ז' => 'z', 'ח' => 'h',
			'ט' => 't', 'י' => 'y', 'כ' => 'k', 'ך' => 'k', 'ל' => 'l', 'מ' => 'm', 'ם' => 'm', 'נ' => 'n',
			'ן' => 'n', 'ס' => 's', 'ע' => '', 'פ' => 'p', 'ף' => 'p', 'צ' => 'z', 'ץ' => 'z', 'ק' => 'q',
			'ר' => 'r', 'ש' => 's', 'ת' => 't',
			// Russian.
			'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'е' => 'e', 'ё' => 'e', 'ж' => 'z',
			'з' => 'z', 'и' => 'i', 'й' => 'j', 'к' => 'k', 'л' => 'l', 'м' => 'm', 'н' => 'n', 'о' => 'o',
			'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't', 'у' => 'u', 'ф' => 'f', 'х' => 'h', 'ц' => 'c',
			'ч' => 'c', 'ш' => 's', 'щ' => 's', 'ъ' => '', 'ы' => 'y', 'ь' => '', 'э' => 'e', 'ю' => 'u', 'я' => 'a',
			'–' => '-', '—' => '-',
		);
		foreach ( $map as $k => $v ) {
			$up = mb_strtoupper( $k, 'UTF-8' );
			if ( $up !== $k ) {
				$map[ $up ] = ucfirst( $v );
			}
		}
	}
	$text = html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES, 'UTF-8' );
	$text = strtr( $text, $map );
	$text = preg_replace( '/\s+/u', '_', trim( $text ) );
	$text = preg_replace( '/[^A-Za-z0-9_\-]/', '', $text );
	$text = preg_replace( '/_+/', '_', $text );
	return trim( $text, '_' );
}

function cn_toc_settings() {
	$g = get_option( 'lwptoc_general' );
	$a = get_option( 'lwptoc_autoInsert' );
	$p = get_option( 'lwptoc_processingHeadings' );
	$g = is_array( $g ) ? $g : array();
	$a = is_array( $a ) ? $a : array();
	$p = is_array( $p ) ? $p : array();
	return array(
		'enabled'   => isset( $a['enable'] ) ? (bool) $a['enable'] : true,
		'position'  => isset( $a['position'] ) ? $a['position'] : 'beforefirstheading',
		'types'     => ! empty( $a['postTypes'] ) && is_array( $a['postTypes'] ) ? $a['postTypes'] : array( 'post', 'page' ),
		'min'       => isset( $g['min'] ) ? max( 1, (int) $g['min'] ) : 2,
		'depth'     => isset( $g['depth'] ) ? (int) $g['depth'] : 6,
		'hier'      => isset( $g['hierarchical'] ) ? (bool) $g['hierarchical'] : true,
		'title'     => ! empty( $g['title'] ) ? $g['title'] : 'תוכן עניינים',
		'show'      => ! empty( $g['labelShow'] ) ? $g['labelShow'] : 'פתח',
		'hide'      => ! empty( $g['labelHide'] ) ? $g['labelHide'] : 'סגור',
		'collapsed' => isset( $g['hideItems'] ) ? (bool) $g['hideItems'] : true,
		'skip'      => isset( $p['skipHeadingLevel'] ) && is_array( $p['skipHeadingLevel'] ) ? $p['skipHeadingLevel'] : array(),
	);
}

function cn_toc_filter( $content ) {
	if ( is_admin() || is_feed() || ! is_singular() || ! in_the_loop() || ! is_main_query() || is_front_page() ) {
		return $content;
	}
	$s = cn_toc_settings();
	if ( ! $s['enabled'] || ! in_array( get_post_type(), $s['types'], true ) ) {
		return $content;
	}
	$meta = get_post_meta( get_the_ID(), '_lwptoc_settings', true );
	if ( is_array( $meta ) && isset( $meta['enabled'] ) && ! $meta['enabled'] ) {
		return $content;
	}
	$max = max( 1, min( 6, $s['depth'] ) );
	if ( ! preg_match_all( '/<h([1-' . $max . '])(\s[^>]*)?>(.*?)<\/h\1>/is', $content, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
		return $content;
	}
	$items = array();
	$used  = array();
	$out   = '';
	$last  = 0;
	foreach ( $m as $h ) {
		$level = (int) $h[1][0];
		if ( in_array( 'h' . $level, $s['skip'], true ) ) {
			continue;
		}
		$inner = $h[3][0];
		$label = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $inner ), ENT_QUOTES, 'UTF-8' ) ) );
		if ( '' === $label ) {
			continue;
		}
		$id = '';
		if ( preg_match( '/\sid=("|\')([^"\']+)\1/', $h[2][0] . $inner, $idm ) ) {
			$id = $idm[2];
		} else {
			$base = cn_toc_translit( $label );
			$base = '' === $base ? 'section' : $base;
			$id   = $base;
			$n    = 2;
			while ( isset( $used[ $id ] ) ) {
				$id = $base . '_' . $n++;
			}
			$new  = '<h' . $level . $h[2][0] . '><span id="' . esc_attr( $id ) . '">' . $inner . '</span></h' . $level . '>';
			$out .= substr( $content, $last, $h[0][1] - $last ) . $new;
			$last = $h[0][1] + strlen( $h[0][0] );
		}
		$used[ $id ] = true;
		$items[]     = array( 'level' => $level, 'id' => $id, 'label' => $label, 'offset' => $h[0][1] );
	}
	$out .= substr( $content, $last );
	if ( count( $items ) < $s['min'] ) {
		return $content;
	}
	$toc = cn_toc_render( $items, $s );
	// An expert answer box at the top of the content stays above the TOC.
	$box_end = strpos( $out, '<!--/cn-expert-->' );
	if ( false !== $box_end ) {
		$box_end += strlen( '<!--/cn-expert-->' );
		return substr( $out, 0, $box_end ) . $toc . substr( $out, $box_end );
	}
	if ( 'top' === $s['position'] || 'beforefirstheading' !== $s['position'] ) {
		return $toc . $out;
	}
	$pos = preg_match( '/<h[1-6][\s>]/i', $out, $fm, PREG_OFFSET_CAPTURE ) ? $fm[0][1] : 0;
	return substr( $out, 0, $pos ) . $toc . substr( $out, $pos );
}
add_filter( 'the_content', 'cn_toc_filter', 12 ); // after wpautop, so the markup keeps no <br>

function cn_toc_render( $items, $s ) {
	$min = min( wp_list_pluck( $items, 'level' ) );
	// Build a tree (levels relative to the smallest heading).
	$root  = array( 'children' => array() );
	$stack = array( array( 'level' => $min - 1, 'node' => &$root ) );
	foreach ( $items as $it ) {
		$lvl = $s['hier'] ? $it['level'] : $min;
		while ( count( $stack ) > 1 && end( $stack )['level'] >= $lvl ) {
			array_pop( $stack );
		}
		$parent              = &$stack[ count( $stack ) - 1 ]['node'];
		$parent['children'][] = array( 'item' => $it, 'children' => array() );
		$idx                 = count( $parent['children'] ) - 1;
		$stack[]             = array( 'level' => $lvl, 'node' => &$parent['children'][ $idx ] );
		unset( $parent );
	}
	$html  = '<div class="lwptoc lwptoc-autoWidth lwptoc-baseItems lwptoc-light lwptoc-notInherit" data-smooth-scroll="1" data-smooth-scroll-offset="24"><div class="lwptoc_i">    <div class="lwptoc_header">' . "\n";
	$html .= '        <b class="lwptoc_title">' . esc_html( $s['title'] ) . '</b>                    <span class="lwptoc_toggle">' . "\n";
	$label = $s['collapsed'] ? $s['show'] : $s['hide'];
	$other = $s['collapsed'] ? $s['hide'] : $s['show'];
	$html .= '                <a href="#" class="lwptoc_toggle_label" data-label="' . esc_attr( $other ) . '">' . esc_html( $label ) . '</a>            </span>' . "\n" . '            </div>' . "\n";
	$html .= '<div class="lwptoc_items' . ( $s['collapsed'] ? '' : ' lwptoc_items-visible' ) . '"' . ( $s['collapsed'] ? ' style="display:none;"' : '' ) . '>' . "\n";
	$html .= cn_toc_render_level( $root['children'], '' );
	$html .= "</div>\n</div></div>";
	return $html;
}

function cn_toc_render_level( $nodes, $prefix ) {
	$html = '    <div class="lwptoc_itemWrap">';
	$i    = 0;
	foreach ( $nodes as $node ) {
		$num   = $prefix . ( ++$i );
		$html .= '<div class="lwptoc_item">    <a href="#' . esc_attr( $node['item']['id'] ) . '">' . "\n";
		$html .= '                    <span class="lwptoc_item_number">' . esc_html( $num ) . '</span>' . "\n";
		$html .= '                <span class="lwptoc_item_label">' . esc_html( $node['item']['label'] ) . '</span>' . "\n    </a>\n";
		if ( $node['children'] ) {
			$html .= cn_toc_render_level( $node['children'], $num . '.' );
		}
		$html .= '    </div>';
	}
	return $html . '</div>';
}
