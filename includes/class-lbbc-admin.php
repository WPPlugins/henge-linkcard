<?php
/**
 * Admin screen: a single JS-driven builder with live preview.
 */
defined( 'ABSPATH' ) || exit;

class LBBC_Admin {

	const SLUG = 'henge-linkcard';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_lbbc_export', array( __CLASS__, 'export' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( LBBC_FILE ), array( __CLASS__, 'action_links' ) );
	}

	protected static function cap() {
		return apply_filters( 'lbbc_capability', 'manage_options' );
	}

	public static function menu() {
		add_menu_page( __( 'Linkcard', 'henge-linkcard' ), __( 'Linkcard', 'henge-linkcard' ), self::cap(), self::SLUG, array( __CLASS__, 'render' ), 'dashicons-admin-links', 58 );
		add_submenu_page( self::SLUG, __( 'Link page', 'henge-linkcard' ), __( 'Link page', 'henge-linkcard' ), self::cap(), self::SLUG, array( __CLASS__, 'render' ) );
		add_submenu_page( self::SLUG, __( 'Digital cards', 'henge-linkcard' ), __( 'Digital cards', 'henge-linkcard' ), self::cap(), self::SLUG . '-cards', array( __CLASS__, 'render_cards' ) );
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::SLUG ) ) . '">' . esc_html__( 'Edit link page', 'henge-linkcard' ) . '</a>' );
		return $links;
	}

	public static function render() {
		if ( ! current_user_can( self::cap() ) ) {
			return;
		}
		echo '<div class="wrap hlb-wrap"><h1 class="screen-reader-text">' . esc_html__( 'Linkcard', 'henge-linkcard' ) . '</h1><div id="hlb-app" class="hlb-admin"><p class="hlb-loading">' . esc_html__( 'Loading…', 'henge-linkcard' ) . '</p></div></div>';
	}

	public static function render_cards() {
		if ( ! current_user_can( self::cap() ) ) {
			return;
		}
		echo '<div class="wrap hlb-wrap"><h1 class="screen-reader-text">' . esc_html__( 'Digital cards', 'henge-linkcard' ) . '</h1><div id="hlb-app" data-mode="cards" class="hlb-admin"><p class="hlb-loading">' . esc_html__( 'Loading…', 'henge-linkcard' ) . '</p></div></div>';
	}

	public static function assets( $hook ) {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only reads which admin screen is open.
		if ( self::SLUG !== $page && self::SLUG . '-cards' !== $page ) {
			return;
		}
		$is_cards = ( self::SLUG . '-cards' === $page );
		wp_enqueue_media();
		wp_enqueue_style( 'hlb-admin', LBBC_URL . 'assets/css/admin.css', array(), LBBC_VERSION );
		wp_enqueue_script( 'hlb-admin', LBBC_URL . 'assets/js/admin.js', array( 'jquery', 'jquery-ui-sortable' ), LBBC_VERSION, true );

		$s     = LBBC_Settings::get();
		$cards = LBBC_Cards::all();
		$pages = array();
		foreach ( get_pages( array( 'number' => 300, 'sort_column' => 'post_title' ) ) as $p ) {
			$pages[] = array( 'id' => (int) $p->ID, 'title' => $p->post_title ? $p->post_title : '#' . $p->ID, 'url' => get_permalink( $p ) );
		}
		$subs = get_option( 'lbbc_subscribers', array() );
		$tt   = LBBC_Theme::theme_tokens();

		wp_add_inline_script(
			'hlb-admin',
			'window.LBBC_ADMIN = ' . wp_json_encode( array(
				'rest'     => esc_url_raw( rest_url( LBBC_REST::NS . '/' ) ),
				'nonce'    => wp_create_nonce( 'wp_rest' ),
				'settings' => $s,
				'media'    => (object) LBBC_Settings::media_map( $s ),
				'pageUrl'  => LBBC_Settings::page_url( $s ),
				'pages'    => $pages,
				'siteUrl'  => home_url( '/' ),
				'exportUrl' => wp_nonce_url( admin_url( 'admin-post.php?action=lbbc_export' ), 'lbbc_export' ),
				'subscribers' => is_array( $subs ) ? count( $subs ) : 0,
				'isBlockTheme' => (bool) $tt['block'],
				'cards'    => $cards,
				'cardMedia' => (object) LBBC_Cards::media_map( $cards ),
				'cardUrls' => (object) LBBC_Cards::urls_map( $cards ),
				'phoneLabels' => LBBC_Schema::opts( LBBC_Cards::phone_labels() ),
				'emailLabels' => LBBC_Schema::opts( LBBC_Cards::email_labels() ),
				'cardBase' => LBBC_Cards::base(),
				'prettyLinks' => (bool) get_option( 'permalink_structure' ),
				'themeName' => wp_get_theme()->get( 'Name' ),
				'schema'   => array(
					'blocks'   => LBBC_Schema::block_types(),
					'design'   => LBBC_Schema::design_fields(),
					'presets'  => LBBC_Theme::swatches(),
					'networks' => LBBC_Schema::opts( LBBC_Schema::networks() ),
					'icons'    => LBBC_Icons::for_admin(),
				),
			) ) . ';',
			'before'
		);
		if ( $is_cards ) {
			wp_enqueue_script( 'hlb-qr', LBBC_URL . 'assets/js/qr.js', array(), LBBC_VERSION, true );
			wp_enqueue_script( 'hlb-qr-style', LBBC_URL . 'assets/js/qr-style.js', array( 'hlb-qr' ), LBBC_VERSION, true );
			wp_enqueue_script( 'hlb-cards-admin', LBBC_URL . 'assets/js/cards-admin.js', array( 'hlb-admin', 'hlb-qr', 'hlb-qr-style' ), LBBC_VERSION, true );
		}
	}

	public static function export() {
		if ( ! current_user_can( self::cap() ) || ! check_admin_referer( 'lbbc_export' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'henge-linkcard' ) );
		}
		$list = get_option( 'lbbc_subscribers', array() );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="link-page-subscribers-' . gmdate( 'Y-m-d' ) . '.csv"' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- streams the CSV download to the browser; not a file on disk.
		fputcsv( $out, array( 'email', 'date_utc' ) );
		foreach ( (array) $list as $row ) {
			// Guard against spreadsheet formula injection.
			$e = isset( $row['e'] ) ? $row['e'] : '';
			if ( preg_match( '/^[=+\-@]/', $e ) ) {
				$e = "'" . $e;
			}
			fputcsv( $out, array( $e, isset( $row['t'] ) ? gmdate( 'Y-m-d H:i:s', (int) $row['t'] ) : '' ) );
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- closes the php://output stream.
		exit;
	}
}
