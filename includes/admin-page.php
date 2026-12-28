<?php
/**
 * The page of the plugin in the Settings menu.
 *
 * @package Deckflag
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shows the page.
 */
function deckflag_render_page() {
	$settings = deckflag_settings();
	?>
	<div class="wrap deckflag">
		<h1>
			<svg width="28" height="28" viewBox="0 0 48 48" aria-hidden="true"><path fill="#fff" d="M0 0h48v48H0z"/><path fill="#0B2F6B" d="M0 0h41L0 41z"/><path fill="#FFC61A" d="M48 7v41H7z"/></svg>
			Deckflag
		</h1>
		<hr class="wp-header-end">
		<?php
		if ( '' === $settings['key'] ) {
			deckflag_render_start();
		} else {
			if ( deckflag_is_copy() ) {
				deckflag_render_copy();
			} else {
				deckflag_render_state( $settings['on'] );
			}
			deckflag_render_except( $settings['except'] );
			deckflag_render_connection( $settings['key'] );
		}
		?>
		<p class="deckflag-legal">
			<a href="https://deckflag.com/docs/wordpress?ref=wordpress" target="_blank"><?php esc_html_e( 'Help', 'deckflag-live-chat' ); ?></a>
			<a href="https://deckflag.com/terms?ref=wordpress" target="_blank"><?php esc_html_e( 'Terms', 'deckflag-live-chat' ); ?></a>
			<a href="https://deckflag.com/privacy?ref=wordpress" target="_blank"><?php esc_html_e( 'Privacy', 'deckflag-live-chat' ); ?></a>
			<span><?php esc_html_e( 'Not affiliated with Telegram.', 'deckflag-live-chat' ); ?></span>
		</p>
	</div>
	<?php
}

/**
 * Tells what to expect on a developer's computer and on a site without a domain.
 *
 * @param bool $connected Whether the site has a key and the chat is turned on.
 */
function deckflag_render_local( $connected ) {
	$host = (string) wp_parse_url( get_option( 'home' ), PHP_URL_HOST );
	if ( deckflag_is_local() ) {
		if ( $connected ) {
			/* translators: %s: address of the site, "localhost" for example. */
			$text = __( 'The address of this site is %s. If it is a copy of your live site, what you write in the chat here comes to your team as a test, without a sound.', 'deckflag-live-chat' );
		} elseif ( ! deckflag_can_return() ) {
			/* translators: %s: address of the site, "localhost" for example. */
			$text = __( 'The address of this site is %s, and the setup needs the one your visitors open, with a domain, like example.com. To try the chat here, finish the setup, copy the line of code and paste it below.', 'deckflag-live-chat' );
		}
	} elseif ( ! strpos( $host, '.' ) || filter_var( $host, FILTER_VALIDATE_IP ) ) {
		/* translators: %s: address of the site without a domain, "intranet" for example. */
		$text = __( 'The address of this site is %s. The chat works only on sites with a domain, like example.com, so you will not see it here.', 'deckflag-live-chat' );
	}
	if ( isset( $text ) ) {
		printf( '<div class="notice notice-warning inline"><p>%s</p></div>', esc_html( sprintf( $text, $host ) ) );
	}
}

/**
 * Shows the way to connect a site.
 */
function deckflag_render_start() {
	?>
	<div class="deckflag-panel">
		<h2><?php esc_html_e( 'Put a chat on this site', 'deckflag-live-chat' ); ?></h2>
		<?php deckflag_render_local( false ); ?>
		<p><?php esc_html_e( 'Visitors write to you right on the page. Your team answers in its own group in Telegram, and the visitor sees the answer on the site.', 'deckflag-live-chat' ); ?></p>
		<ol>
			<li><?php esc_html_e( 'Press Connect. Deckflag opens and takes you through the setup step by step.', 'deckflag-live-chat' ); ?></li>
			<?php if ( deckflag_can_return() ) : ?>
				<li><?php esc_html_e( 'On the last step, press the button that brings you back here.', 'deckflag-live-chat' ); ?></li>
				<li><?php esc_html_e( 'The chat turns on by itself.', 'deckflag-live-chat' ); ?></li>
			<?php else : ?>
				<li><?php esc_html_e( 'On the last step, copy the line of code, come back here and paste it below.', 'deckflag-live-chat' ); ?></li>
			<?php endif; ?>
		</ol>
		<p><a class="button button-primary button-hero" href="<?php echo esc_url( deckflag_connect_url() ); ?>"><?php esc_html_e( 'Connect', 'deckflag-live-chat' ); ?></a></p>
		<p class="description">
			<?php esc_html_e( 'The setup is on deckflag.com. This plugin sends nothing there until you press Connect. The service is paid: $12 a month, first month free. You add a card at the end of the setup.', 'deckflag-live-chat' ); ?>
			<a href="https://deckflag.com/pricing?ref=wordpress" target="_blank"><?php esc_html_e( 'See prices', 'deckflag-live-chat' ); ?></a>
		</p>
	</div>
	<div class="deckflag-panel">
		<h2><?php esc_html_e( 'Already set up?', 'deckflag-live-chat' ); ?></h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php deckflag_form_fields(); ?>
			<p><label for="deckflag-key"><?php esc_html_e( 'Paste the line of code or the site key from your Deckflag account.', 'deckflag-live-chat' ); ?></label></p>
			<p class="deckflag-row">
				<input type="text" class="regular-text code" id="deckflag-key" name="key" placeholder="st_" autocomplete="off" spellcheck="false" aria-describedby="deckflag-key-help" required>
				<button class="button" name="do" value="connect"><?php esc_html_e( 'Turn on the chat', 'deckflag-live-chat' ); ?></button>
			</p>
			<p class="description" id="deckflag-key-help"><?php esc_html_e( 'No key at hand? Press Connect and sign in: Deckflag recognizes the site and keeps the same chat.', 'deckflag-live-chat' ); ?></p>
		</form>
	</div>
	<?php
}

/**
 * Shows whether the chat code is on the pages, with a button to change that.
 *
 * @param bool $on Whether the chat is turned on.
 */
function deckflag_render_state( $on ) {
	?>
	<div class="deckflag-panel" data-state="<?php echo $on ? 'on' : 'off'; ?>">
		<h2><?php $on ? esc_html_e( 'The chat code is on your site', 'deckflag-live-chat' ) : esc_html_e( 'The chat is off', 'deckflag-live-chat' ); ?></h2>
		<?php if ( $on ) : ?>
			<?php deckflag_render_local( true ); ?>
			<p>
				<?php esc_html_e( 'Visitors see the chat while your free month or plan is active.', 'deckflag-live-chat' ); ?>
				<a href="<?php echo esc_url( deckflag_account_url( '/settings#plan' ) ); ?>" target="_blank"><?php esc_html_e( 'Check your plan', 'deckflag-live-chat' ); ?></a>
			</p>
			<p><?php esc_html_e( 'Conversations, working hours and the look of the chat are in your Deckflag account.', 'deckflag-live-chat' ); ?></p>
		<?php else : ?>
			<p><?php esc_html_e( 'Visitors do not see it. The connection and settings are kept.', 'deckflag-live-chat' ); ?></p>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="deckflag-row">
			<?php deckflag_form_fields(); ?>
			<?php if ( $on ) : ?>
				<a class="button button-primary" href="<?php echo esc_url( deckflag_account_url() ); ?>" target="_blank"><?php esc_html_e( 'Open Deckflag', 'deckflag-live-chat' ); ?></a>
				<a class="button" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank"><?php esc_html_e( 'Visit site', 'deckflag-live-chat' ); ?></a>
				<button class="button" name="do" value="off"><?php esc_html_e( 'Turn off', 'deckflag-live-chat' ); ?></button>
			<?php else : ?>
				<button class="button button-primary" name="do" value="on"><?php esc_html_e( 'Turn on', 'deckflag-live-chat' ); ?></button>
			<?php endif; ?>
		</form>
	</div>
	<?php
}

/**
 * Explains why the chat is not on a copy of the site.
 */
function deckflag_render_copy() {
	$original = explode( '/', implode( '.', deckflag_settings()['address'] ) )[0];
	$current  = explode( '/', implode( '.', deckflag_address() ) )[0];
	// The service shows the chat on the address it knows and on its subdomains.
	$known = 0 === substr_compare( '.' . $current, '.' . $original, -strlen( $original ) - 1 );
	?>
	<div class="deckflag-panel" data-state="copy">
		<h2><?php esc_html_e( 'The chat is hidden at this address', 'deckflag-live-chat' ); ?></h2>
		<p><?php echo esc_html( deckflag_copy_reason() ); ?></p>
		<p><strong><?php esc_html_e( 'If this is a test copy, there is nothing to do.', 'deckflag-live-chat' ); ?></strong></p>
		<p>
			<?php
			if ( $known ) {
				esc_html_e( 'If the site has moved here for good, turn the chat on.', 'deckflag-live-chat' );
			} else {
				/* translators: %s: address of the original site. */
				$text = __( 'Change the address in your Deckflag account only if the site has moved here for good: the chat then leaves %s. After that, turn the chat on here. The conversations and the settings stay.', 'deckflag-live-chat' );
				echo esc_html( sprintf( $text, $original ) );
			}
			?>
		</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="deckflag-row">
			<?php deckflag_form_fields(); ?>
			<?php if ( ! $known ) : ?>
				<a class="button" href="<?php echo esc_url( deckflag_account_url( '/settings' ) ); ?>" target="_blank"><?php esc_html_e( 'Change the address', 'deckflag-live-chat' ); ?></a>
			<?php endif; ?>
			<button class="button" name="do" value="here"><?php esc_html_e( 'Turn on here', 'deckflag-live-chat' ); ?></button>
		</form>
	</div>
	<?php
}

/**
 * Shows the list of pages without the chat.
 *
 * @param string[] $except Addresses of the pages.
 */
function deckflag_render_except( array $except ) {
	?>
	<div class="deckflag-panel">
		<h2><label for="deckflag-except"><?php esc_html_e( 'Show the chat on all pages except', 'deckflag-live-chat' ); ?></label></h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php deckflag_form_fields(); ?>
			<p><textarea class="large-text code" id="deckflag-except" name="except" rows="4" spellcheck="false" aria-describedby="deckflag-except-help"><?php echo esc_textarea( implode( "\n", $except ) ); ?></textarea></p>
			<p class="description" id="deckflag-except-help">
				<?php
				printf(
					/* translators: 1: address of a page, 2: address with a star at the end. */
					esc_html__( 'One address per line. You can copy it from the browser: %1$s. A star covers a page and everything below it: %2$s. Leave the field empty to show the chat everywhere.', 'deckflag-live-chat' ),
					'<code>' . esc_html( home_url( '/checkout/' ) ) . '</code>',
					'<code>/docs/*</code>'
				);
				?>
			</p>
			<p><button class="button" name="do" value="except"><?php esc_html_e( 'Save', 'deckflag-live-chat' ); ?></button></p>
		</form>
	</div>
	<?php
}

/**
 * Shows the site key and the way to forget it.
 *
 * @param string $key Site key.
 */
function deckflag_render_connection( $key ) {
	?>
	<div class="deckflag-panel">
		<h2><?php esc_html_e( 'Connection', 'deckflag-live-chat' ); ?></h2>
		<p>
			<?php esc_html_e( 'Site key:', 'deckflag-live-chat' ); ?>
			<code><?php echo esc_html( $key ); ?></code>
		</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php deckflag_form_fields(); ?>
			<p><button class="button" name="do" value="disconnect"><?php esc_html_e( 'Disconnect', 'deckflag-live-chat' ); ?></button></p>
			<p class="description"><?php esc_html_e( 'This site forgets the key and the chat disappears from its pages. Conversations stay in your Deckflag account, and so does the subscription.', 'deckflag-live-chat' ); ?></p>
		</form>
	</div>
	<?php
}

/**
 * Adds hidden fields that every form of the plugin needs.
 */
function deckflag_form_fields() {
	?>
	<input type="hidden" name="action" value="deckflag">
	<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( wp_create_nonce( 'deckflag' ) ); ?>">
	<?php
	wp_referer_field();
}
