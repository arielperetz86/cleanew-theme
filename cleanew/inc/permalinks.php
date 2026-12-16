<?php
/**
 * Custom permalinks without a plugin.
 *
 * Pages that were given a custom address (meta "custom_permalink") keep
 * exactly the same address: links point to it and requests to it load
 * the right page.
 *
 * @package cleanew
 */

defined( 'ABSPATH' ) || exit;

/** Map of custom path (decoded, no leading slash) => post ID. Cached. */
function cn_custom_permalinks_map() {
	static $map = null;
	if ( null !== $map ) {
		return $map;
	}
	$map = get_transient( 'cn_custom_permalinks' );
	if ( false === $map ) {
		global $wpdb;
		$rows = $wpdb->get_results(
			"SELECT pm.post_id, pm.meta_value FROM {$wpdb->postmeta} pm
			 JOIN {$wpdb->posts} p ON p.ID = pm.post_id
			 WHERE pm.meta_key = 'custom_permalink' AND pm.meta_value <> ''
			 AND p.post_status = 'publish'"
		);
		$map = array();
		foreach ( (array) $rows as $r ) {
			$path         = ltrim( rawurldecode( $r->meta_value ), '/' );
			$map[ $path ] = (int) $r->post_id;
		}
		set_transient( 'cn_custom_permalinks', $map, DAY_IN_SECONDS );
	}
	return $map;
}

add_action(
	'save_post',
	function () {
		delete_transient( 'cn_custom_permalinks' );
	}
);

/** Links: use the custom address when there is one. */
function cn_custom_permalink_link( $link, $post ) {
	$id   = is_object( $post ) ? $post->ID : (int) $post;
	$path = get_post_meta( $id, 'custom_permalink', true );
	if ( $path ) {
		$parts = array_map( 'rawurlencode', explode( '/', ltrim( rawurldecode( $path ), '/' ) ) );
		return home_url( '/' . implode( '/', $parts ) );
	}
	return $link;
}
add_filter( 'page_link', 'cn_custom_permalink_link', 20, 2 );
add_filter( 'post_link', 'cn_custom_permalink_link', 20, 2 );

/** Requests: resolve a custom address to its post. */
add_filter(
	'request',
	function ( $vars ) {
		if ( is_admin() ) {
			return $vars;
		}
		$path = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		$path = rawurldecode( (string) wp_parse_url( $path, PHP_URL_PATH ) );
		$path = ltrim( $path, '/' );
		if ( '' === $path ) {
			return $vars;
		}
		$map = cn_custom_permalinks_map();
		$id  = 0;
		if ( isset( $map[ $path ] ) ) {
			$id = $map[ $path ];
		} elseif ( isset( $map[ rtrim( $path, '/' ) ] ) ) {
			$id = $map[ rtrim( $path, '/' ) ];
		} elseif ( isset( $map[ $path . '/' ] ) ) {
			$id = $map[ $path . '/' ];
		}
		if ( ! $id ) {
			return $vars;
		}
		$post = get_post( $id );
		if ( ! $post ) {
			return $vars;
		}
		if ( 'page' === $post->post_type ) {
			return array( 'page_id' => $id );
		}
		return array(
			'p'         => $id,
			'post_type' => $post->post_type,
		);
	},
	1
);

/** Do not let WordPress "correct" a custom address into another one. */
add_filter(
	'redirect_canonical',
	function ( $redirect, $requested ) {
		$path = rawurldecode( (string) wp_parse_url( $requested, PHP_URL_PATH ) );
		$map  = cn_custom_permalinks_map();
		$key  = ltrim( $path, '/' );
		if ( isset( $map[ $key ] ) || isset( $map[ rtrim( $key, '/' ) ] ) || isset( $map[ $key . '/' ] ) ) {
			return false;
		}
		return $redirect;
	},
	10,
	2
);
