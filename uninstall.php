<?php
/**
 * Removes everything the plugin has saved, on every site of a network.
 *
 * @package Deckflag
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( is_multisite() ) {
	$deckflag_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $deckflag_sites as $deckflag_site ) {
		delete_blog_option( $deckflag_site, 'deckflag_settings' );
	}
} else {
	delete_option( 'deckflag_settings' );
}
