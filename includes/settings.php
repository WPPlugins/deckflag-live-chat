<?php
/**
 * What the plugin remembers. Everything lives in one option of the site.
 *
 * @package Deckflag
 */

defined( 'ABSPATH' ) || exit;

/**
 * Returns the settings of the current site.
 *
 * - key:     public key of the site in the service. Empty until the site is connected.
 * - on:      whether visitors should see the chat.
 * - address: address the key was connected at, see deckflag_address().
 * - except:  pages without the chat, see deckflag_split().
 * - returns: how many times people came back from the setup, see deckflag_return_state().
 * - quiet:   address where the notice about a copied site was hidden.
 *
 * @return array
 */
function deckflag_settings() {
	$defaults = array(
		'key'     => '',
		'on'      => false,
		'address' => array(),
		'except'  => array(),
		'returns' => 0,
		'quiet'   => array(),
	);
	$saved    = get_option( 'deckflag_settings' );
	return is_array( $saved ) ? array_merge( $defaults, $saved ) : $defaults;
}

/**
 * Saves a part of the settings.
 *
 * @param array $changes New values.
 */
function deckflag_update( array $changes ) {
	update_option( 'deckflag_settings', array_merge( deckflag_settings(), $changes ) );
}

/**
 * Returns the address of the service.
 *
 * Set DECKFLAG_SERVER in wp-config.php to test the plugin against another server.
 *
 * @return string Address without a slash at the end.
 */
function deckflag_server() {
	$server = defined( 'DECKFLAG_SERVER' ) ? DECKFLAG_SERVER : 'https://deckflag.com';
	return untrailingslashit( esc_url_raw( $server, array( 'http', 'https' ) ) );
}

/**
 * Finds the site key in a text: the key itself or the whole line of code from the service.
 *
 * @param string $text Text to look in.
 * @return string The key or an empty string.
 */
function deckflag_find_key( $text ) {
	return preg_match( '/\bst_[a-z0-9]{20,64}\b/', $text, $found ) ? $found[0] : '';
}

/**
 * Returns the address of this site in parts: "https://www.example.com/shop" is array( 'example', 'com/shop' ).
 *
 * The protocol and "www." may change without the site becoming another one, so they are left out.
 * The parts are stored separately on purpose. Tools that copy a site replace its address everywhere
 * in the database, and a whole address would be replaced too: the copy would pass for the original.
 *
 * @return string[]
 */
function deckflag_address() {
	$address = untrailingslashit( strtolower( get_option( 'home' ) ) );
	return explode( '.', preg_replace( '~^https?://(www\.)?~', '', $address ) );
}

/**
 * Splits an address inside the site into a path and query arguments.
 *
 * "/shop/Checkout/?step=2" on a site that lives in /shop is "/checkout" and array( 'step' => '2' ).
 *
 * @param string $address Address without a protocol and a host.
 * @return array Path without a slash at the end, then arguments.
 */
function deckflag_split( $address ) {
	list( $path, $query ) = explode( '?', $address . '?', 3 );

	$path = strtolower( rawurldecode( '/' . trim( $path, '/' ) ) );
	$home = strtolower( untrailingslashit( (string) wp_parse_url( get_option( 'home' ), PHP_URL_PATH ) ) );
	if ( '' !== $home && 0 === strpos( $path . '/', $home . '/' ) ) {
		$path = '/' . ltrim( substr( $path, strlen( $home ) ), '/' );
	}

	wp_parse_str( $query, $arguments );
	return array( $path, $arguments );
}
