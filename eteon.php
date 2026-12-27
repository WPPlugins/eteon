<?php
/**
 * Plugin Name:       Eteon: Free AI Chatbot for WooCommerce
 * Description:       Adds your Eteon sales assistant to every page of your store.
 * Version:           1.0.0
 * Requires at least: 5.7
 * Requires PHP:      7.4
 * Author:            Eteon
 * Author URI:        https://eteon.net
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       eteon
 */

// The WordPress and WooCommerce way in (founder, 2026-12-06: "One-click
// Connect"). Every owner-facing line here is founder-approved copy from that
// day; change the words only after he approves new ones in chat.
//
// What it does, and nothing more:
//   - Settings > Eteon: "Connect to Eteon" sends the admin to
//     eteon.net/connect/wordpress, which signs them in, lets them pick the
//     assistant built for this site, and sends them back here with its bot ID.
//     A one-time state, kept in a transient for 15 minutes, proves the return
//     belongs to a connect this admin started. Pasting the bot ID by hand is the
//     fallback.
//   - The same tag the dashboard gives everyone,
//     <script src="https://eteon.net/v1.js" data-bot-id="..." defer>, enqueued
//     in the footer of every public page. Not in wp-admin, not on WooCommerce's
//     checkout (the payment step); filter `eteon_show_widget` to change that.
//   - A copy built in Operator > Quick Setup > WordPress carries preset.php
//     with the site's bot ID and comes connected on activation.
//   - No store data leaves the site through this plugin: Eteon reads the store
//     the way any visitor does.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ETEON_PLUGIN_VERSION', '1.0.0' );
// A test site can point the plugin at another Eteon server from wp-config.php.
if ( ! defined( 'ETEON_ORIGIN' ) ) {
	define( 'ETEON_ORIGIN', 'https://eteon.net' );
}

const ETEON_OPTION       = 'eteon_bot_id';
const ETEON_PAGE         = 'eteon';
const ETEON_STATE_TTL    = 15 * MINUTE_IN_SECONDS;
const ETEON_ACTIVATED    = 'eteon_just_activated';

/** A bot ID as Eteon issues them: a UUID, or a legacy bot_xxx id. */
function eteon_valid_bot_id( $id ) {
	$id = is_string( $id ) ? trim( $id ) : '';
	return (bool) preg_match( '/^([0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}|bot_[a-z0-9]{1,32})$/i', $id );
}

function eteon_bot_id() {
	$id = get_option( ETEON_OPTION, '' );
	return eteon_valid_bot_id( $id ) ? trim( $id ) : '';
}

function eteon_settings_url( $msg = '' ) {
	$url = admin_url( 'options-general.php?page=' . ETEON_PAGE );
	return $msg ? add_query_arg( 'eteon_msg', $msg, $url ) : $url;
}

/** "example.com", for "live on example.com". */
function eteon_site_host() {
	$host = wp_parse_url( home_url(), PHP_URL_HOST );
	return $host ? preg_replace( '/^www\./i', '', $host ) : home_url();
}

function eteon_state_key() {
	return 'eteon_connect_' . get_current_user_id();
}

// ---------------------------------------------------------------------------
// The widget on the site
// ---------------------------------------------------------------------------

function eteon_enqueue_widget() {
	$bot_id = eteon_bot_id();
	if ( ! $bot_id || is_admin() || is_feed() || is_embed() ) {
		return;
	}
	$show = true;
	// WooCommerce's checkout is where the shopper pays; the thank-you page after
	// it is not, so the assistant stays there for "where is my order?".
	if ( function_exists( 'is_checkout' ) && is_checkout() ) {
		$received = function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-received' );
		$show     = $received;
	}
	if ( ! apply_filters( 'eteon_show_widget', $show ) ) {
		return;
	}
	// No version query: v1.js is Eteon's hosted loader and finds its server
	// from its own address. WordPress 6.3+ adds defer; older ones print it in
	// the footer without.
	wp_enqueue_script( 'eteon-widget', ETEON_ORIGIN . '/v1.js', array(), null, array( 'in_footer' => true, 'strategy' => 'defer' ) ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
}
add_action( 'wp_enqueue_scripts', 'eteon_enqueue_widget' );

/** The loader reads its bot from data-bot-id on its own tag. */
function eteon_widget_tag( $tag, $handle ) {
	if ( 'eteon-widget' !== $handle ) {
		return $tag;
	}
	return str_replace( ' src=', ' data-bot-id="' . esc_attr( eteon_bot_id() ) . '" src=', $tag );
}
add_filter( 'script_loader_tag', 'eteon_widget_tag', 10, 2 );

// ---------------------------------------------------------------------------
// Connect, return, manual ID, disconnect
// ---------------------------------------------------------------------------

/** "Connect to Eteon": a fresh state, then off to eteon.net. */
function eteon_connect_start() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( '', 403 );
	}
	check_admin_referer( 'eteon_connect' );
	$state = wp_generate_password( 32, false, false );
	set_transient( eteon_state_key(), $state, ETEON_STATE_TTL );
	$url = add_query_arg(
		array(
			'site'   => rawurlencode( home_url( '/' ) ),
			'return' => rawurlencode( admin_url( 'admin-post.php?action=eteon_connect_return' ) ),
			'state'  => rawurlencode( $state ),
			'v'      => rawurlencode( ETEON_PLUGIN_VERSION ),
		),
		ETEON_ORIGIN . '/connect/wordpress'
	);
	wp_safe_redirect( $url );
	exit;
}
add_action( 'admin_post_eteon_connect', 'eteon_connect_start' );

/** Eteon's own address is the one place the connect flow may leave the site for. */
function eteon_redirect_hosts( $hosts ) {
	$host = wp_parse_url( ETEON_ORIGIN, PHP_URL_HOST );
	if ( $host ) {
		$hosts[] = $host;
	}
	return $hosts;
}
add_filter( 'allowed_redirect_hosts', 'eteon_redirect_hosts' );

/** Back from eteon.net with the state we sent and the chosen bot ID. */
function eteon_connect_return() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( '', 403 );
	}
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- the one-time state is the check here.
	$state  = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : '';
	$bot_id = isset( $_GET['bot_id'] ) ? sanitize_text_field( wp_unslash( $_GET['bot_id'] ) ) : '';
	$cancel = isset( $_GET['cancelled'] );
	// phpcs:enable
	$saved = get_transient( eteon_state_key() );
	if ( ! $saved || ! $state || ! hash_equals( (string) $saved, $state ) ) {
		wp_safe_redirect( eteon_settings_url( 'expired' ) );
		exit;
	}
	delete_transient( eteon_state_key() );
	if ( $cancel ) {
		wp_safe_redirect( eteon_settings_url() );
		exit;
	}
	if ( ! eteon_valid_bot_id( $bot_id ) ) {
		wp_safe_redirect( eteon_settings_url( 'badid' ) );
		exit;
	}
	update_option( ETEON_OPTION, $bot_id );
	wp_safe_redirect( eteon_settings_url() );
	exit;
}
add_action( 'admin_post_eteon_connect_return', 'eteon_connect_return' );
// Signed out while away: log in, then land back on the same return.
add_action( 'admin_post_nopriv_eteon_connect_return', 'auth_redirect' );

function eteon_save_bot_id() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( '', 403 );
	}
	check_admin_referer( 'eteon_save_bot_id' );
	$bot_id = isset( $_POST['bot_id'] ) ? sanitize_text_field( wp_unslash( $_POST['bot_id'] ) ) : '';
	if ( ! eteon_valid_bot_id( $bot_id ) ) {
		wp_safe_redirect( eteon_settings_url( 'badid' ) );
		exit;
	}
	update_option( ETEON_OPTION, trim( $bot_id ) );
	wp_safe_redirect( eteon_settings_url() );
	exit;
}
add_action( 'admin_post_eteon_save_bot_id', 'eteon_save_bot_id' );

function eteon_disconnect() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( '', 403 );
	}
	check_admin_referer( 'eteon_disconnect' );
	delete_option( ETEON_OPTION );
	wp_safe_redirect( eteon_settings_url() );
	exit;
}
add_action( 'admin_post_eteon_disconnect', 'eteon_disconnect' );

// ---------------------------------------------------------------------------
// Settings > Eteon
// ---------------------------------------------------------------------------

function eteon_admin_menu() {
	add_options_page( 'Eteon', 'Eteon', 'manage_options', ETEON_PAGE, 'eteon_render_settings' );
}
add_action( 'admin_menu', 'eteon_admin_menu' );

function eteon_render_settings() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$bot_id = eteon_bot_id();
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
	$msg = isset( $_GET['eteon_msg'] ) ? sanitize_key( wp_unslash( $_GET['eteon_msg'] ) ) : '';
	?>
	<div class="wrap">
		<h1>Eteon</h1>
		<?php if ( 'expired' === $msg ) : ?>
			<div class="notice notice-error"><p><?php esc_html_e( 'That connection expired. Press Connect to Eteon again.', 'eteon' ); ?></p></div>
		<?php elseif ( 'badid' === $msg ) : ?>
			<div class="notice notice-error"><p><?php esc_html_e( "That bot ID doesn't look right. Copy it again from your Eteon dashboard.", 'eteon' ); ?></p></div>
		<?php endif; ?>

		<?php if ( $bot_id ) : ?>
			<p style="font-size:15px">
				<?php
				printf(
					/* translators: %s: the site's address, e.g. example.com */
					esc_html__( 'Connected. Your assistant is live on %s.', 'eteon' ),
					'<strong>' . esc_html( eteon_site_host() ) . '</strong>'
				);
				?>
			</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;gap:8px;align-items:center">
				<a class="button button-primary" href="<?php echo esc_url( ETEON_ORIGIN . '/dashboard' ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open dashboard', 'eteon' ); ?></a>
				<input type="hidden" name="action" value="eteon_disconnect" />
				<?php wp_nonce_field( 'eteon_disconnect' ); ?>
				<button type="submit" class="button"><?php esc_html_e( 'Disconnect', 'eteon' ); ?></button>
			</form>
		<?php else : ?>
			<p style="font-size:15px"><?php esc_html_e( 'Connect your store to put your sales assistant on every page.', 'eteon' ); ?></p>
			<p>
				<a class="button button-primary button-hero" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=eteon_connect' ), 'eteon_connect' ) ); ?>"><?php esc_html_e( 'Connect to Eteon', 'eteon' ); ?></a>
			</p>
			<details style="margin-top:16px"<?php echo 'badid' === $msg ? ' open' : ''; ?>>
				<summary style="cursor:pointer;color:#2271b1"><?php esc_html_e( 'Have a bot ID? Enter it instead.', 'eteon' ); ?></summary>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="eteon_save_bot_id" />
					<?php wp_nonce_field( 'eteon_save_bot_id' ); ?>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="eteon-bot-id"><?php esc_html_e( 'Bot ID', 'eteon' ); ?></label></th>
							<td>
								<input name="bot_id" id="eteon-bot-id" type="text" class="regular-text code" autocomplete="off" spellcheck="false" />
								<p class="description"><?php esc_html_e( 'Find it in your Eteon dashboard, in your install snippet.', 'eteon' ); ?></p>
							</td>
						</tr>
					</table>
					<?php submit_button(); ?>
				</form>
			</details>
		<?php endif; ?>
	</div>
	<?php
}

/** "Settings" beside Deactivate on the Plugins screen. */
function eteon_action_links( $links ) {
	array_unshift( $links, '<a href="' . esc_url( eteon_settings_url() ) . '">' . esc_html__( 'Settings', 'eteon' ) . '</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'eteon_action_links' );

/** Until it is connected, a reminder on the WordPress dashboard and the Plugins screen only. */
function eteon_admin_notice() {
	if ( eteon_bot_id() || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'plugins' ), true ) ) {
		return;
	}
	printf(
		'<div class="notice notice-info"><p>%s <a href="%s">%s</a></p></div>',
		esc_html__( 'Eteon is installed but not connected yet.', 'eteon' ),
		esc_url( eteon_settings_url() ),
		esc_html__( 'Connect it', 'eteon' )
	);
}
add_action( 'admin_notices', 'eteon_admin_notice' );

// A copy Eteon set up for one site (Operator > Quick Setup > WordPress) carries
// preset.php, which returns that site's bot ID: the plugin connects itself on
// activation, and once more if the copy is uploaded again over an older one.
// Each preset is used once, so Disconnect stays disconnected.
function eteon_apply_preset() {
	$file = __DIR__ . '/preset.php';
	if ( eteon_bot_id() || ! is_readable( $file ) ) {
		return;
	}
	$id = include $file;
	if ( ! eteon_valid_bot_id( $id ) || get_option( 'eteon_preset_applied' ) === $id ) {
		return;
	}
	update_option( ETEON_OPTION, trim( $id ) );
	update_option( 'eteon_preset_applied', trim( $id ), false );
}
add_action( 'admin_init', 'eteon_apply_preset', 5 );

// Straight to Settings > Eteon after a single activation, so "Activate, then
// Connect to Eteon" is two clicks on the same path, and a preset copy shows
// "Connected" at once.
register_activation_hook(
	__FILE__,
	function () {
		eteon_apply_preset();
		set_transient( ETEON_ACTIVATED, 1, 60 );
	}
);

function eteon_after_activation() {
	// A background admin-ajax call (heartbeat, WooCommerce) also runs
	// admin_init: it must not use up the one-time redirect.
	if ( wp_doing_ajax() || wp_doing_cron() || ! get_transient( ETEON_ACTIVATED ) ) {
		return;
	}
	delete_transient( ETEON_ACTIVATED );
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- bulk activation check only.
	if ( is_network_admin() || isset( $_GET['activate-multi'] ) ) {
		return;
	}
	wp_safe_redirect( eteon_settings_url() );
	exit;
}
add_action( 'admin_init', 'eteon_after_activation' );
