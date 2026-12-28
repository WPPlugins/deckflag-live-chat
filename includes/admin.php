<?php
/**
 * Connecting the site and changing the settings.
 *
 * @package Deckflag
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds the page of the plugin to the Settings menu.
 */
function deckflag_menu() {
	$page = add_options_page( 'Deckflag – Live Chat', 'Deckflag', 'manage_options', 'deckflag-live-chat', 'deckflag_render_page' );
	add_action( 'load-' . $page, 'deckflag_handle_return' );
	add_action( 'admin_print_styles-' . $page, 'deckflag_styles' );
}
add_action( 'admin_menu', 'deckflag_menu' );

/**
 * Adds styles to the page of the plugin.
 */
function deckflag_styles() {
	wp_enqueue_style( 'deckflag-admin', plugins_url( 'assets/admin.css', DECKFLAG_FILE ), array(), DECKFLAG_VERSION );
}

/**
 * Returns the address of the page of the plugin.
 *
 * @param array $arguments Query arguments to add.
 * @return string
 */
function deckflag_page_url( array $arguments = array() ) {
	return add_query_arg( array( 'page' => 'deckflag-live-chat' ) + $arguments, admin_url( 'options-general.php' ) );
}

/**
 * Adds a link to the settings to the list of plugins.
 *
 * @param array $links Links under the name of the plugin.
 * @return array
 */
function deckflag_action_links( $links ) {
	$link = sprintf( '<a href="%s">%s</a>', esc_url( deckflag_page_url() ), esc_html__( 'Settings', 'deckflag-live-chat' ) );
	return array_merge( array( 'settings' => $link ), $links );
}
add_filter( 'plugin_action_links_' . plugin_basename( DECKFLAG_FILE ), 'deckflag_action_links' );

/**
 * Signs the way back from the setup: on which site, for whom and until when it works.
 *
 * A nonce does not fit here: WordPress ties it to the current login, and the login may end before the setup does,
 * because a team is not always gathered in a day. The counter goes up every time a link is used, so the same link
 * does not work twice.
 *
 * @param int $expires When the link stops working.
 * @return string
 */
function deckflag_return_state( $expires ) {
	$terms = array( 'deckflag_return', get_current_blog_id(), get_current_user_id(), deckflag_settings()['returns'], $expires );
	return $expires . '-' . wp_hash( implode( '|', $terms ), 'nonce' );
}

/**
 * Tells whether the service can bring people back to this page after the setup.
 *
 * It returns them only to the site the chat is set up for. The admin area may live on another domain, and on
 * a developer's computer the setup is for the live site. Only a server of your own takes such an address.
 *
 * @return bool
 */
function deckflag_can_return() {
	if ( deckflag_is_local() && ! defined( 'DECKFLAG_SERVER' ) ) {
		return false;
	}
	$admin = wp_parse_url( admin_url() );
	$home  = wp_parse_url( get_option( 'home' ) );
	return array( $admin['host'], $admin['port'] ?? '' ) === array( $home['host'], $home['port'] ?? '' );
}

/**
 * Returns the address where the setup starts.
 *
 * @return string
 */
function deckflag_connect_url() {
	$arguments = array(
		'url' => rawurlencode( get_option( 'home' ) ),
		'ref' => 'wordpress',
	);
	if ( deckflag_can_return() ) {
		$back                = deckflag_page_url( array( 'state' => deckflag_return_state( time() + WEEK_IN_SECONDS ) ) );
		$arguments['return'] = rawurlencode( $back );
	}
	return add_query_arg( $arguments, deckflag_server() . '/start' );
}

/**
 * Returns the address of this site in the account of the service.
 *
 * @param string $page Page to open, "/settings" for example.
 * @return string
 */
function deckflag_account_url( $page = '' ) {
	return deckflag_server() . '/app/' . deckflag_settings()['key'] . $page;
}

/**
 * Saves the key and turns the chat on.
 *
 * @param string $key  Site key.
 * @param array  $more Other settings to save.
 */
function deckflag_connect( $key, array $more = array() ) {
	$connection = array(
		'key'     => $key,
		'on'      => true,
		'address' => deckflag_address(),
	);
	deckflag_update( $connection + $more );
}

/**
 * Opens the page of the plugin with a message.
 *
 * @param string $type    "success", "warning" or "error".
 * @param string $message Escaped message.
 */
function deckflag_finish( $type, $message ) {
	// The same way WordPress reports on its own settings pages.
	add_settings_error( 'deckflag', 'deckflag', $message, $type );
	set_transient( 'settings_errors', get_settings_errors(), 30 );
	wp_safe_redirect( deckflag_page_url( array( 'settings-updated' => 'true' ) ) );
	exit;
}

/**
 * Receives the key when a person comes back from the setup.
 */
function deckflag_handle_return() {
	$key   = isset( $_GET['site_key'] ) ? sanitize_text_field( wp_unslash( $_GET['site_key'] ) ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nothing is saved until the signature below is checked.
	$state = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- This is the signature.
	if ( null === $key ) {
		return;
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to change the chat on this site.', 'deckflag-live-chat' ), 403 );
	}

	$expires = (int) $state;
	$valid   = $expires > time() && hash_equals( deckflag_return_state( $expires ), $state );
	// The way back only connects a site. It never replaces a key that is already there.
	if ( ! $valid || '' !== deckflag_settings()['key'] ) {
		deckflag_finish( 'error', esc_html__( 'This link has already been used or is out of date, so nothing was changed. If the chat is not on, copy the line of code from your Deckflag account and paste it below.', 'deckflag-live-chat' ) );
	}

	if ( '' === $key || deckflag_find_key( $key ) !== $key ) {
		deckflag_finish( 'error', esc_html__( 'Deckflag sent back something that is not a site key, so nothing was changed. Copy the line of code from your Deckflag account and paste it below.', 'deckflag-live-chat' ) );
	}

	deckflag_connect( $key, array( 'returns' => deckflag_settings()['returns'] + 1 ) );
	deckflag_finish( 'success', deckflag_on_message() );
}

/**
 * Returns the message about the chat being turned on.
 *
 * The plugin knows only that the code is on the pages. Whether visitors see the chat also depends on the plan.
 *
 * @return string Escaped message with a link.
 */
function deckflag_on_message() {
	return sprintf(
		'%s <a href="%s" target="_blank">%s</a>',
		esc_html__( 'The chat code is on your site.', 'deckflag-live-chat' ),
		esc_url( home_url( '/' ) ),
		esc_html__( 'Visit site', 'deckflag-live-chat' )
	);
}

/**
 * Handles the buttons on the page of the plugin.
 */
function deckflag_handle_form() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to change the chat on this site.', 'deckflag-live-chat' ), 403 );
	}
	check_admin_referer( 'deckflag' );

	$key    = deckflag_settings()['key'];
	$button = isset( $_POST['do'] ) ? sanitize_key( $_POST['do'] ) : '';
	if ( '' === $key && 'connect' !== $button ) {
		// The site has been disconnected in another tab, so this button makes no sense anymore.
		$button = '';
	}

	switch ( $button ) {
		case 'connect':
			// The whole line of code is welcome too: the key in its tag has to survive the cleaning.
			$text = isset( $_POST['key'] ) ? wp_kses( wp_unslash( $_POST['key'] ), array( 'script' => array( 'data-site' => true ) ) ) : '';
			$key  = deckflag_find_key( $text );
			if ( '' === $key ) {
				deckflag_finish( 'error', esc_html__( 'There is no site key in this text. A key starts with st_ and is a part of the line of code in your Deckflag account.', 'deckflag-live-chat' ) );
			}
			deckflag_connect( $key );
			deckflag_finish( 'success', deckflag_on_message() );
			break;

		case 'on':
			deckflag_update( array( 'on' => true ) );
			deckflag_finish( 'success', deckflag_on_message() );
			break;

		case 'off':
			deckflag_update( array( 'on' => false ) );
			deckflag_finish( 'success', esc_html__( 'The chat is off. If some page still shows it, clear the cache of your hosting or CDN.', 'deckflag-live-chat' ) );
			break;

		case 'here':
			deckflag_connect( $key );
			deckflag_finish( 'success', deckflag_on_message() );
			break;

		case 'except':
			$text    = isset( $_POST['except'] ) ? wp_strip_all_tags( wp_unslash( $_POST['except'] ) ) : '';
			$foreign = array();
			$except  = array();
			// Addresses copied from the browser are encoded. Decoding comes first: cleaning cuts the codes out.
			foreach ( array_filter( array_map( 'sanitize_text_field', explode( "\n", rawurldecode( $text ) ) ) ) as $line ) {
				$address = deckflag_read_address( $line );
				if ( '' === $address ) {
					$foreign[] = $line;
				} else {
					$except[] = $address;
				}
			}
			deckflag_update( array( 'except' => array_values( array_unique( $except ) ) ) );
			if ( $foreign ) {
				/* translators: %s: addresses separated by commas. */
				deckflag_finish( 'warning', esc_html( sprintf( __( 'Saved. These addresses are not on this site and were left out: %s', 'deckflag-live-chat' ), implode( ', ', $foreign ) ) ) );
			}
			deckflag_finish( 'success', esc_html__( 'Saved.', 'deckflag-live-chat' ) );
			break;

		case 'quiet':
			deckflag_update( array( 'quiet' => deckflag_address() ) );
			wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
			exit;

		case 'disconnect':
			deckflag_update(
				array(
					'key'     => '',
					'on'      => false,
					'address' => array(),
				)
			);
			/* translators: %s: site key. */
			$message = __( 'The site is disconnected and the chat is gone from its pages. To bring the chat back, paste its key below: %s', 'deckflag-live-chat' );
			deckflag_finish( 'success', sprintf( esc_html( $message ), '<code>' . esc_html( $key ) . '</code>' ) );
			break;
	}

	wp_safe_redirect( deckflag_page_url() );
	exit;
}
add_action( 'admin_post_deckflag', 'deckflag_handle_form' );

/**
 * Reads an address typed by a person: "https://example.com/Checkout/", "example.com/checkout" or "checkout".
 *
 * @param string $line Decoded address.
 * @return string Address inside the site or an empty string if it leads elsewhere.
 */
function deckflag_read_address( $line ) {
	$host = strtolower( (string) wp_parse_url( get_option( 'home' ), PHP_URL_HOST ) );
	$same = '~^(https?:)?(//)?(www\.)?' . preg_quote( preg_replace( '~^www\.~', '', $host ), '~' ) . '(:\d+)?(?=[/?#]|$)~i';
	$line = preg_replace( $same, '', $line, 1, $found );
	if ( ! $found && preg_match( '~^(https?:)?//~i', $line ) ) {
		return '';
	}

	list( $path, $arguments ) = deckflag_split( explode( '#', $line, 2 )[0] );
	if ( '/' !== $path && '*' !== substr( $path, -1 ) ) {
		$path = user_trailingslashit( $path );
	}
	// Without pretty addresses every page is "/" and differs only in arguments.
	return $arguments && ! get_option( 'permalink_structure' ) ? $path . '?' . build_query( $arguments ) : $path;
}

/**
 * Shows a notice where people would look for the reason: the chat is not on yet, or this is a copy of the site.
 */
function deckflag_notices() {
	$screen = get_current_screen();
	if ( ! $screen || ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$settings = deckflag_settings();
	if ( '' === $settings['key'] ) {
		// WordPress adds "activate" right after a plugin was turned on.
		if ( 'plugins' === $screen->id && isset( $_GET['activate'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nothing is changed, only a hint is shown.
			printf(
				'<div class="notice notice-info is-dismissible"><p>%s <a href="%s">%s</a></p></div>',
				esc_html__( 'Deckflag is installed. One step is left: connect the site, and the chat will appear on it.', 'deckflag-live-chat' ),
				esc_url( deckflag_page_url() ),
				esc_html__( 'Connect', 'deckflag-live-chat' )
			);
		}
		return;
	}

	if ( in_array( $screen->id, array( 'dashboard', 'plugins' ), true ) && $settings['on'] && deckflag_is_copy() && deckflag_address() !== $settings['quiet'] ) {
		?>
		<div class="notice notice-warning">
			<p>
				<strong><?php esc_html_e( 'The Deckflag chat is hidden at this address.', 'deckflag-live-chat' ); ?></strong>
				<?php echo esc_html( deckflag_copy_reason() ); ?>
			</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<p>
					<?php deckflag_form_fields(); ?>
					<a class="button" href="<?php echo esc_url( deckflag_page_url() ); ?>"><?php esc_html_e( 'What to do', 'deckflag-live-chat' ); ?></a>
					<button class="button-link" name="do" value="quiet"><?php esc_html_e( 'Do not remind me', 'deckflag-live-chat' ); ?></button>
				</p>
			</form>
		</div>
		<?php
	}
}
add_action( 'admin_notices', 'deckflag_notices' );

/**
 * Explains why the chat is not on a copy of the site.
 *
 * @return string
 */
function deckflag_copy_reason() {
	return sprintf(
		/* translators: 1: address of the original site, 2: address of this site. */
		__( 'It was connected on %1$s, and this site is %2$s. This looks like a test copy, so visitors do not see the chat here. The original site is not affected.', 'deckflag-live-chat' ),
		implode( '.', deckflag_settings()['address'] ),
		implode( '.', deckflag_address() )
	);
}

/**
 * Offers a text for the privacy policy of the site.
 */
function deckflag_privacy_text() {
	$text = array(
		__( 'We use the Deckflag chat to talk to visitors of this site. The chat is loaded from deckflag.com, so this service receives your IP address, the type and the languages of your browser and the address of this site.', 'deckflag-live-chat' ),
		__( 'When you open the chat, the service gives your browser a random identifier and counts how many times you have been in the chat. When you write to us, it receives and stores your messages and files, the title and the address of the page you write from, the website you came from, the type of your device, and the name, contact and rating you choose to leave.', 'deckflag-live-chat' ),
		__( 'Our team reads and answers messages in a private group in Telegram, so they pass through Telegram as well.', 'deckflag-live-chat' ),
		__( 'The chat does not use cookies and stores nothing in your browser until you open it. Then, to keep the conversation between pages, it stores a small record there: a random identifier, when you last opened the chat, the last reply you have read, the number of unread ones, until when to look for a late reply, whether you turned the sound off, whether you were asked for your name or chose to wait for the answer in the chat, and a copy of the settings of the chat. If you do not open the chat for six months, it deletes the record the next time you visit the site. The website you came from, whether the chat is open and messages you have not sent yet stay there only until you close the tab. A file you have not sent waits there for up to a day.', 'deckflag-live-chat' ),
		sprintf(
			/* translators: %s: address of the privacy policy. */
			__( 'Privacy policy of the service: %s', 'deckflag-live-chat' ),
			'<a href="https://deckflag.com/privacy">https://deckflag.com/privacy</a>'
		),
	);
	wp_add_privacy_policy_content( 'Deckflag – Live Chat', wp_kses_post( '<p>' . implode( '</p><p>', $text ) . '</p>' ) );
}
add_action( 'admin_init', 'deckflag_privacy_text' );
