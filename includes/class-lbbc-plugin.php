<?php
/**
 * Main plugin class: boot, activation and one-off migrations.
 *
 * @package Henge_Linkcard
 */

defined( 'ABSPATH' ) || exit;

class LBBC_Plugin {

	/** One-off message after the old copy was switched off. */
	public static function replaced_notice() {
		if ( ! get_option( 'lbbc_replaced_old_plugin' ) || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		delete_option( 'lbbc_replaced_old_plugin' );
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Henge Linkcard replaced "Link in Bio & Business Card", which has been switched off. All your settings, link page and cards are still here.', 'henge-linkcard' ) . '</p></div>';
	}

	public static function boot() {
		LBBC_REST::init();
		LBBC_Front::init();
		LBBC_Cards::init();
		if ( is_admin() ) {
			add_action( 'admin_notices', array( __CLASS__, 'replaced_notice' ) );
			LBBC_Admin::init();
		}
		add_action( 'lbbc_weekly', array( 'LBBC_Feeds', 'refresh_tokens' ) );
		if ( ! wp_next_scheduled( 'lbbc_weekly' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'weekly', 'lbbc_weekly' );
		}
	}

	/**
	 * Bring settings across from the pre-release version of this plugin, which
	 * stored them under an older option prefix. Runs once, only if nothing new exists.
	 */
	protected static function migrate_legacy() {
		$map = array(
			'hlb_settings'   => LBBC_Settings::OPT,
			'hlb_cards'      => LBBC_Cards::OPT,
			'hlb_card_stats' => LBBC_Cards::STATS_OPT,
			'hlb_stats'      => 'lbbc_stats',
			'hlb_subscribers' => 'lbbc_subscribers',
		);
		foreach ( $map as $old => $new ) {
			$val = get_option( $old, null );
			if ( null !== $val && null === get_option( $new, null ) ) {
				update_option( $new, $val, false );
			}
		}
		wp_clear_scheduled_hook( 'hlb_weekly' );
		$s = get_option( LBBC_Settings::OPT, null );
		if ( is_array( $s ) && ! empty( $s['page_id'] ) ) {
			$page = get_post( (int) $s['page_id'] );
			if ( $page && false !== strpos( $page->post_content, '[henge_link_bio]' ) ) {
				wp_update_post( array( 'ID' => $page->ID, 'post_content' => str_replace( '[henge_link_bio]', '[lbbc_links]', $page->post_content ) ) );
			}
		}
	}

	public static function activate() {
		self::migrate_legacy();
		$s = get_option( LBBC_Settings::OPT, null );
		if ( null === $s ) {
			$s                       = LBBC_Settings::defaults();
			$s['profile']['name']    = get_bloginfo( 'name' );
			$s['profile']['bio']     = get_bloginfo( 'description' );
			$s['profile']['avatar']  = (int) get_option( 'site_icon', 0 );
			$s['blocks']             = array(
				array_merge(
					LBBC_Schema::field_defaults( LBBC_Schema::block_types()['link']['fields'] ),
					array( 'id' => 'b_welcome01', 'type' => 'link', 'enabled' => 1, 'title' => __( 'Visit my website', 'henge-linkcard' ), 'url' => home_url( '/' ), 'icon' => 'globe' )
				),
				array_merge(
					LBBC_Schema::field_defaults( LBBC_Schema::block_types()['posts']['fields'] ),
					array( 'id' => 'b_welcome02', 'type' => 'posts', 'enabled' => 1 )
				),
			);
		}
		if ( empty( $s['page_id'] ) || ! get_post( $s['page_id'] ) ) {
			$existing = get_page_by_path( 'links' );
			if ( $existing && false !== strpos( (string) $existing->post_content, '[lbbc_links]' ) ) {
				$id = $existing->ID;
			} else {
				$id = wp_insert_post( array(
					'post_title'   => __( 'Links', 'henge-linkcard' ),
					'post_name'    => 'links',
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_content' => '[lbbc_links]',
				) );
			}
			$s['page_id'] = is_wp_error( $id ) ? 0 : (int) $id;
		}
		update_option( LBBC_Settings::OPT, $s, false );
		LBBC_Cards::add_rules();
		flush_rewrite_rules( false );
		update_option( 'lbbc_rewrite_ver', LBBC_VERSION . '|' . LBBC_Cards::base(), false );
		if ( ! wp_next_scheduled( 'lbbc_weekly' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'weekly', 'lbbc_weekly' );
		}
	}

	public static function deactivate() {
		wp_clear_scheduled_hook( 'lbbc_weekly' );
	}
}
