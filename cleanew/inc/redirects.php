<?php
/**
 * Redirects (replaces the Redirection plugin) and archive clean-up.
 *
 * @package cleanew
 */

defined( 'ABSPATH' ) || exit;

/** Old path (decoded) => new path. 301. */
function cn_redirect_list() {
	return array(
		'/פוליש-לרצפת-גרניט-פורצלן/' => '/פוליש-לגרניט-פורצלן/',
		'/מחירון/'                   => '/מחירון-ניקיון/',
		'/wp-sitemap.xml'            => '/sitemap_index.xml',
	);
}

add_action(
	'template_redirect',
	function () {
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		$path = rawurldecode( (string) wp_parse_url( $uri, PHP_URL_PATH ) );
		// Short link for customers: a Google search for the brand name.
		if ( in_array( rtrim( $path, '/' ), array( '/review', '/ביקורת' ), true ) ) {
			nocache_headers();
			wp_redirect( 'https://www.google.com/search?q=' . rawurlencode( 'נקי כמו חדש' ), 302, 'cleanew' ); // phpcs:ignore WordPress.Security.SafeRedirect
			exit;
		}
		// This page's real address has no trailing slash. Exact match only, so the real address never redirects to itself.
		if ( '/ניקיון-אחרי-בניה/' === $path ) {
			$query = (string) wp_parse_url( $uri, PHP_URL_QUERY );
			wp_safe_redirect( home_url( rtrim( $path, '/' ) ) . ( '' !== $query ? '?' . $query : '' ), 301, 'cleanew' );
			exit;
		}
		foreach ( cn_redirect_list() as $from => $to ) {
			if ( $path === $from || rtrim( $path, '/' ) === rtrim( $from, '/' ) ) {
				wp_safe_redirect( home_url( $to ), 301, 'cleanew' );
				exit;
			}
		}
		// One-author business site: author and category archives go to real pages.
		if ( is_author() ) {
			wp_safe_redirect( home_url( '/' ), 301, 'cleanew' );
			exit;
		}
		if ( is_category() || is_tag() || is_date() || is_attachment() ) {
			if ( is_attachment() ) {
				$parent = wp_get_post_parent_id( get_queried_object_id() );
				$target = $parent ? get_permalink( $parent ) : home_url( '/' );
			} else {
				$blog   = (int) get_option( 'page_for_posts' );
				$target = $blog ? get_permalink( $blog ) : home_url( '/' );
			}
			wp_safe_redirect( $target, 301, 'cleanew' );
			exit;
		}
	},
	1
);
