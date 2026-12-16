<?php
/**
 * Image alt text for the logo and testimonial / author photos, which the
 * templates print with an empty alt. Runs on the final HTML.
 */
defined( 'ABSPATH' ) || exit;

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

/** width/height attributes for an uploaded image URL (stops layout shift). */
function cn_img_dims( $url ) {
	if ( ! $url ) {
		return '';
	}
	$id = attachment_url_to_postid( preg_replace( '/\.webp$/', '', (string) $url ) );
	if ( ! $id ) {
		$id = attachment_url_to_postid( (string) $url );
	}
	$meta = $id ? wp_get_attachment_metadata( $id ) : null;
	if ( empty( $meta['width'] ) ) {
		return '';
	}
	return ' width="' . (int) $meta['width'] . '" height="' . (int) $meta['height'] . '"';
}
