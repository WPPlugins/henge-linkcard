<?php
/**
 * Plugin Name:       Henge Linkcard
 * Description:       A fast, mobile-first link in bio page and digital business cards (QR code, NFC, add to contacts) for your own site. Themes that match your site, latest posts and feeds, email signup and privacy-friendly stats.
 * Version:           1.5.4
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Giles Shaxted
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       henge-linkcard
 */

defined( 'ABSPATH' ) || exit;

/*
 * This plugin replaces "Link in Bio & Business Card", the earlier name of the same plugin.
 * Both use the same internal names, so they cannot run together. Settings are shared and
 * safe: nothing is deleted when the old copy is switched off.
 */
$lbbc_old_plugin = 'link-in-bio-business-card/link-in-bio-business-card.php';

if ( defined( 'LBBC_VERSION' ) ) {
	// The old copy is already running (for example, activating this one from the Plugins screen).
	if ( ! function_exists( 'deactivate_plugins' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	deactivate_plugins( $lbbc_old_plugin, true );
	update_option( 'lbbc_replaced_old_plugin', 1, false );
	return;
}

if ( in_array( $lbbc_old_plugin, (array) get_option( 'active_plugins', array() ), true ) ) {
	// The old copy is switched on and will load after this file. Stay quiet until it is off.
	add_action(
		'admin_notices',
		function () {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'Henge Linkcard is waiting. Please deactivate "Link in Bio & Business Card" (its earlier name) on the Plugins screen. Your settings, link page and cards carry over.', 'henge-linkcard' ) . '</p></div>';
		}
	);
	return;
}

define( 'LBBC_VERSION', '1.5.4' );
define( 'LBBC_FILE', __FILE__ );
define( 'LBBC_DIR', plugin_dir_path( __FILE__ ) );
define( 'LBBC_URL', plugin_dir_url( __FILE__ ) );

foreach ( array( 'icons', 'schema', 'settings', 'theme', 'feeds', 'stats', 'render', 'rest', 'front', 'cards', 'admin', 'plugin' ) as $lbbc_part ) {
	require_once LBBC_DIR . 'includes/class-lbbc-' . $lbbc_part . '.php';
}

register_activation_hook( __FILE__, array( 'LBBC_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'LBBC_Plugin', 'deactivate' ) );
add_action( 'plugins_loaded', array( 'LBBC_Plugin', 'boot' ) );
