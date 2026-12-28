<?php
/**
 * Connects a WordPress site to the Deckflag chat.
 *
 * @package Deckflag
 *
 * @wordpress-plugin
 * Plugin Name:       Deckflag – Live Chat
 * Plugin URI:        https://deckflag.com/docs/wordpress
 * Description:       Live chat answered by people: visitors write on your website, your team replies from their phones.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Deckflag
 * Author URI:        https://deckflag.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       deckflag-live-chat
 */

defined( 'ABSPATH' ) || exit;

define( 'DECKFLAG_VERSION', '1.0.0' );
define( 'DECKFLAG_FILE', __FILE__ );

require_once __DIR__ . '/includes/settings.php';
require_once __DIR__ . '/includes/chat.php';
require_once __DIR__ . '/includes/caches.php';

if ( is_admin() ) {
	require_once __DIR__ . '/includes/admin.php';
	require_once __DIR__ . '/includes/admin-page.php';
}
