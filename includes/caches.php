<?php
/**
 * Getting along with cache and optimization plugins.
 *
 * They do two things that matter here. They delay, minify or merge scripts, after which the chat
 * no longer knows which site it is on. And they keep ready pages, with or without the chat, so
 * the pages have to be made anew when the chat is turned on or off.
 *
 * @package Deckflag
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds the address of the chat script to a list of scripts to leave alone.
 *
 * @param array $addresses Parts of script addresses.
 * @return array
 */
function deckflag_keep_address( $addresses ) {
	$addresses   = (array) $addresses;
	$addresses[] = preg_replace( '~^https?://~', '', deckflag_server() ) . '/embed.js';
	return $addresses;
}
// WP Rocket: https://wp-rocket.me/docs/delay-javascript-execution/ and the filters in its source code.
add_filter( 'rocket_delay_js_exclusions', 'deckflag_keep_address' );
add_filter( 'rocket_exclude_defer_js', 'deckflag_keep_address' );
add_filter( 'rocket_minify_excluded_external_js', 'deckflag_keep_address' );
// LiteSpeed Cache: https://docs.litespeedtech.com/lscache/lscwp/api/ .
add_filter( 'litespeed_optimize_js_excludes', 'deckflag_keep_address' );
add_filter( 'litespeed_optm_js_defer_exc', 'deckflag_keep_address' );
add_filter( 'litespeed_optm_gm_js_exc', 'deckflag_keep_address' );
// Speed Optimizer by SiteGround: https://www.siteground.com/tutorials/wordpress/speed-optimizer/custom-filters/ .
add_filter( 'sgo_javascript_combine_excluded_external_paths', 'deckflag_keep_address' );

/**
 * Adds the name of the chat script to a list of scripts to leave alone.
 *
 * @param array $handles Names the scripts were enqueued with.
 * @return array
 */
function deckflag_keep_handle( $handles ) {
	$handles   = (array) $handles;
	$handles[] = 'deckflag-live-chat';
	return $handles;
}
// Speed Optimizer by SiteGround, the same page.
add_filter( 'sgo_js_minify_exclude', 'deckflag_keep_handle' );
add_filter( 'sgo_javascript_combine_exclude', 'deckflag_keep_handle' );
add_filter( 'sgo_js_async_exclude', 'deckflag_keep_handle' );

/**
 * Autoptimize: leaves the chat script where it is.
 *
 * @param string|array $exclude List separated by commas, or an array with scripts as keys.
 * @return string|array
 */
function deckflag_keep_in_autoptimize( $exclude ) {
	$address = deckflag_keep_address( array() )[0];
	if ( is_array( $exclude ) ) {
		$exclude[ $address ] = '';
		return $exclude;
	}
	return $exclude . ', ' . $address;
}
add_filter( 'autoptimize_filter_js_exclude', 'deckflag_keep_in_autoptimize' );

/**
 * W3 Total Cache: keeps the chat script out of merged files.
 *
 * @param bool   $minify Whether W3 Total Cache is going to merge the script.
 * @param string $tag    Script tag.
 * @return bool
 */
function deckflag_keep_in_w3tc( $minify, $tag ) {
	return $minify && false === strpos( $tag, deckflag_keep_address( array() )[0] );
}
add_filter( 'w3tc_minify_js_do_tag_minification', 'deckflag_keep_in_w3tc', 10, 2 );

/**
 * Clears the page caches of the current site.
 *
 * Autoptimize is not here: it keeps no pages, and it clears its own files after the plugins below.
 */
function deckflag_clear_caches() {
	if ( function_exists( 'rocket_clean_domain' ) ) {
		rocket_clean_domain();
	}
	if ( function_exists( 'w3tc_flush_all' ) ) {
		w3tc_flush_all();
	}
	if ( function_exists( 'wp_cache_clear_cache' ) ) {
		wp_cache_clear_cache( is_multisite() ? get_current_blog_id() : 0 );
	}
	if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
		sg_cachepress_purge_cache( home_url( '/' ) );
	}
	do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- An action of LiteSpeed Cache, documented at the address above.
}
add_action( 'add_option_deckflag_settings', 'deckflag_clear_caches', 10, 0 );
add_action( 'update_option_deckflag_settings', 'deckflag_clear_caches', 10, 0 );

/**
 * Clears the page caches where the chat was connected: the plugin has just been turned on or off.
 */
function deckflag_clear_caches_after_switch() {
	if ( '' !== deckflag_settings()['key'] ) {
		deckflag_clear_caches();
	}
}

/**
 * The same for all sites of a network.
 */
function deckflag_clear_network_caches() {
	$sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $sites as $site ) {
		switch_to_blog( $site );
		deckflag_clear_caches_after_switch();
		restore_current_blog();
	}
	if ( function_exists( 'rocket_clean_cache_dir' ) ) {
		rocket_clean_cache_dir(); // WP Rocket clears a single site only once per request.
	}
}

/**
 * Waits until WordPress writes down that the plugin is on or off, then clears the caches.
 *
 * Doing it earlier would let a visitor in between bring the old page back into the cache.
 *
 * @param bool $network Whether the plugin is switched for the whole network.
 */
function deckflag_on_switch( $network ) {
	if ( $network ) {
		add_action( 'update_site_option_active_sitewide_plugins', 'deckflag_clear_network_caches', 10, 0 );
	} else {
		add_action( 'update_option_active_plugins', 'deckflag_clear_caches_after_switch', 10, 0 );
	}
}
register_activation_hook( DECKFLAG_FILE, 'deckflag_on_switch' );
register_deactivation_hook( DECKFLAG_FILE, 'deckflag_on_switch' );
