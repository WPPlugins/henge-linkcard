<?php
/**
 * Remove plugin data on uninstall. The Links page itself is left alone.
 */
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'lbbc_settings' );
delete_option( 'lbbc_stats' );
delete_option( 'lbbc_subscribers' );
delete_option( 'lbbc_cards' );
delete_option( 'lbbc_card_stats' );
delete_option( 'lbbc_rewrite_ver' );
global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-off cleanup of this plugin's own cache rows on uninstall.
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_lbbc\_%' OR option_name LIKE '\_transient\_timeout\_lbbc\_%' OR option_name LIKE 'lbbcs\_%'" );
wp_clear_scheduled_hook( 'lbbc_weekly' );
