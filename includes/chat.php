<?php
/**
 * The chat on the pages of the site.
 *
 * @package Deckflag
 */

defined( 'ABSPATH' ) || exit;

/**
 * Tells whether the address of this site opens only on the computer or in the network of a developer.
 *
 * The service has the same list. It shows the chat there with the key of the live site, and what is written in it
 * comes to the team as a test.
 *
 * @return bool
 */
function deckflag_is_local() {
	$host = (string) wp_parse_url( get_option( 'home' ), PHP_URL_HOST );
	return 1 === preg_match( '~^(localhost|127\.0\.0\.1|\[::1\]|10(\.\d+){3}|172\.(1[6-9]|2\d|3[01])(\.\d+){2}|192\.168(\.\d+){2})$|\.(localhost|test|local|ddev\.site|lndo\.site)$~Di', $host );
}

/**
 * Tells whether this site is a copy that must stay without the chat: it was connected at another address.
 *
 * Test copies share the database with the original, so they get its key as well, but their visitors must
 * not reach the team. The service itself stops only copies on other domains: it allows any subdomain,
 * and test copies often live on one. A copy on a developer's computer has no visitors, so the chat works there.
 *
 * @return bool
 */
function deckflag_is_copy() {
	$settings = deckflag_settings();
	return '' !== $settings['key'] && deckflag_address() !== $settings['address'] && ! deckflag_is_local();
}

/**
 * Tells whether the owner turned the chat off on the requested page.
 *
 * @param string $request Requested address: path and query.
 * @return bool
 */
function deckflag_is_excluded( $request ) {
	list( $path, $arguments ) = deckflag_split( $request );

	foreach ( deckflag_settings()['except'] as $address ) {
		list( $except_path, $except_arguments ) = deckflag_split( $address );

		if ( '/' === $except_path && ! $except_arguments ) {
			// Search results and pages of a site without pretty addresses are under "/" as well.
			if ( '/' === $path && is_front_page() ) {
				return true;
			}
			continue;
		}

		// A star at the end covers the page itself and everything below it.
		$pattern = str_replace( '\*', '.*', preg_replace( '~/\\\\\*$~', '(/.*)?', preg_quote( $except_path, '~' ) ) );
		if ( ! preg_match( '~^' . $pattern . '$~D', $path ) ) {
			continue;
		}

		foreach ( $except_arguments as $name => $value ) {
			if ( ! isset( $arguments[ $name ] ) || $arguments[ $name ] !== $value ) {
				continue 2;
			}
		}
		return true;
	}
	return false;
}

/**
 * Adds the chat to the page.
 */
function deckflag_enqueue() {
	$settings = deckflag_settings();
	if ( '' === $settings['key'] || ! $settings['on'] || deckflag_is_copy() ) {
		return;
	}

	$request = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
	if ( deckflag_is_excluded( $request ) ) {
		return;
	}

	wp_enqueue_script(
		'deckflag-live-chat',
		deckflag_server() . '/embed.js',
		array(),
		null, // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- The service updates this file itself and sets how long browsers keep it.
		array(
			'strategy'  => 'async',
			'in_footer' => true,
		)
	);
}
add_action( 'wp_enqueue_scripts', 'deckflag_enqueue' );

/**
 * Tells the chat which site it is on.
 *
 * @param array $attributes Attributes of a script tag.
 * @return array
 */
function deckflag_script_attributes( $attributes ) {
	if ( ! isset( $attributes['id'] ) || 'deckflag-live-chat-js' !== $attributes['id'] ) {
		return $attributes;
	}
	return array_merge(
		array(
			// Cloudflare Rocket Loader leaves the script alone, but only if this comes before "src".
			'data-cfasync' => 'false',
			'data-site'    => deckflag_settings()['key'],
		),
		$attributes
	);
}
add_filter( 'wp_script_attributes', 'deckflag_script_attributes' );
