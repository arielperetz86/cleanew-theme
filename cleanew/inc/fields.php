<?php
/**
 * Field reader: reads the custom fields that were created with ACF,
 * straight from the database, so the site works with ACF switched off.
 *
 * The function names match the ACF API the templates already use
 * (get_field, have_rows, the_row, get_sub_field). They are defined only
 * when ACF is not active, so nothing clashes while ACF is still on.
 *
 * @package cleanew
 */

defined( 'ABSPATH' ) || exit;

/**
 * How each field is formatted on output. Anything not listed is plain text.
 */
function cn_field_type( $name ) {
	static $types = array(
		// Images (return format: URL).
		'logo'                   => 'image',
		'footer_logo'            => 'image',
		'author_picture'         => 'image',
		'area_picture'           => 'image',
		'service_icon'           => 'image',
		'why_us_picture'         => 'image',
		'feature_icon'           => 'image',
		'bottom_content_picture' => 'image',
		'step_image'             => 'image',
		// Rich text.
		'faq_answer'             => 'wysiwyg',
		'contact_form_code'      => 'wysiwyg',
		'top_info'               => 'wysiwyg',
		'top_form_code'          => 'wysiwyg',
		'why_us_content'         => 'wysiwyg',
		'bottom_content_info'    => 'wysiwyg',
		'author_feedback'        => 'wysiwyg',
		'sidebar_contact_form'   => 'wysiwyg',
		'smalltext'              => 'wysiwyg',
		'author_description'     => 'wysiwyg',
		// Relations and choices.
		'choose_cubes'           => 'post_object',
		'show_default_cubes'     => 'checkbox',
		'show_author_info'       => 'checkbox',
		// Repeaters.
		'faq'                    => 'repeater',
		'area_list'              => 'repeater',
		'our_services'           => 'repeater',
		'featured_list'          => 'repeater',
		'testimonial'            => 'repeater',
		'bottom_content_list'    => 'repeater',
		'supply_list'            => 'repeater',
		'tool_list'              => 'repeater',
		'step_list'              => 'repeater',
	);
	return isset( $types[ $name ] ) ? $types[ $name ] : 'text';
}

/**
 * Raw stored value. $where is a post ID or 'option'.
 */
function cn_field_raw( $key, $where ) {
	if ( 'option' === $where || 'options' === $where ) {
		return get_option( 'options_' . $key, null );
	}
	return get_post_meta( (int) $where, $key, true );
}

/** Resolve the post ID the way ACF does. */
function cn_field_where( $post_id ) {
	if ( 'option' === $post_id || 'options' === $post_id ) {
		return 'option';
	}
	if ( $post_id instanceof WP_Post ) {
		return $post_id->ID;
	}
	if ( $post_id ) {
		return (int) $post_id;
	}
	$id = get_the_ID();
	if ( ! $id ) {
		$id = get_queried_object_id();
	}
	return (int) $id;
}

/** Same text filters ACF applies to a WYSIWYG field. */
function cn_rich_text( $value ) {
	if ( '' === (string) $value ) {
		return '';
	}
	$value = wptexturize( $value );
	$value = convert_smilies( $value );
	$value = convert_chars( $value );
	$value = wpautop( $value );
	$value = shortcode_unautop( $value );
	return do_shortcode( $value );
}

/** Format a raw value by field type. */
function cn_field_format( $name, $raw, $where, $prefix = '' ) {
	switch ( cn_field_type( $name ) ) {
		case 'image':
			if ( is_numeric( $raw ) && (int) $raw > 0 ) {
				$url = wp_get_attachment_url( (int) $raw );
				return $url ? $url : '';
			}
			return is_string( $raw ) ? $raw : '';
		case 'wysiwyg':
			return cn_rich_text( (string) $raw );
		case 'post_object':
			$ids = maybe_unserialize( $raw );
			if ( empty( $ids ) ) {
				return false;
			}
			$posts = array();
			foreach ( (array) $ids as $id ) {
				$p = get_post( (int) $id );
				if ( $p && 'publish' === $p->post_status ) {
					$posts[] = $p;
				}
			}
			return $posts ? $posts : false;
		case 'checkbox':
			$v = maybe_unserialize( $raw );
			if ( '' === $v || null === $v || false === $v ) {
				return false;
			}
			return (array) $v;
		case 'repeater':
			$count = (int) $raw;
			$rows  = array();
			for ( $i = 0; $i < $count; $i++ ) {
				$rows[] = $i;
			}
			return $rows ? $rows : false;
		default:
			return ( null === $raw ) ? '' : $raw;
	}
}

if ( ! function_exists( 'get_field' ) ) {

	$GLOBALS['cn_rows'] = array();

	function get_field( $name, $post_id = false ) {
		$where = cn_field_where( $post_id );
		return cn_field_format( $name, cn_field_raw( $name, $where ), $where );
	}

	function the_field( $name, $post_id = false ) {
		$v = get_field( $name, $post_id );
		echo is_array( $v ) ? '' : $v; // phpcs:ignore WordPress.Security.EscapeOutput
	}

	function have_rows( $name, $post_id = false ) {
		$where = cn_field_where( $post_id );
		$key   = $name . '|' . $where;
		$stack = &$GLOBALS['cn_rows'];
		$top   = end( $stack );

		if ( $top && $top['key'] === $key ) {
			if ( $top['i'] + 1 < $top['count'] ) {
				return true;
			}
			array_pop( $stack );
			return false;
		}
		$count = (int) cn_field_raw( $name, $where );
		if ( $count < 1 ) {
			return false;
		}
		$stack[] = array(
			'key'   => $key,
			'name'  => $name,
			'where' => $where,
			'count' => $count,
			'i'     => -1,
		);
		return true;
	}

	function the_row() {
		$stack = &$GLOBALS['cn_rows'];
		if ( ! $stack ) {
			return false;
		}
		$last                    = count( $stack ) - 1;
		$stack[ $last ]['i']    += 1;
		return true;
	}

	function get_sub_field( $sub ) {
		$top = end( $GLOBALS['cn_rows'] );
		if ( ! $top ) {
			return '';
		}
		$key = $top['name'] . '_' . $top['i'] . '_' . $sub;
		return cn_field_format( $sub, cn_field_raw( $key, $top['where'] ), $top['where'] );
	}

	function the_sub_field( $sub ) {
		echo get_sub_field( $sub ); // phpcs:ignore WordPress.Security.EscapeOutput
	}

	function get_row_index() {
		$top = end( $GLOBALS['cn_rows'] );
		return $top ? $top['i'] + 1 : 0;
	}
}
