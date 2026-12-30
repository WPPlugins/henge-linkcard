<?php
/**
 * REST API: admin save/preview/stats, public hit counter and newsletter signup.
 */
defined( 'ABSPATH' ) || exit;

class LBBC_REST {

	const NS = 'lbbc/v1';

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	public static function can_manage() {
		return current_user_can( apply_filters( 'lbbc_capability', 'manage_options' ) );
	}

	public static function routes() {
		register_rest_route( self::NS, '/settings', array(
			array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'save' ), 'permission_callback' => array( __CLASS__, 'can_manage' ) ),
		) );
		register_rest_route( self::NS, '/preview', array(
			array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'preview' ), 'permission_callback' => array( __CLASS__, 'can_manage' ) ),
		) );
		register_rest_route( self::NS, '/stats', array(
			array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'stats' ), 'permission_callback' => array( __CLASS__, 'can_manage' ) ),
		) );
		register_rest_route( self::NS, '/reset-stats', array(
			array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'reset_stats' ), 'permission_callback' => array( __CLASS__, 'can_manage' ) ),
		) );
		register_rest_route( self::NS, '/create-page', array(
			array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'create_page' ), 'permission_callback' => array( __CLASS__, 'can_manage' ) ),
		) );
		register_rest_route( self::NS, '/clear-cache', array(
			array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'clear_cache' ), 'permission_callback' => array( __CLASS__, 'can_manage' ) ),
		) );
		// Public by design: anonymous visitors record a click. Input is validated in the callback.
		register_rest_route( self::NS, '/hit', array(
			array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'hit' ), 'permission_callback' => '__return_true' ),
		) );
		// Public by design: visitors sign up. The callback checks the email, honours a honeypot and rate-limits by IP.
		register_rest_route( self::NS, '/subscribe', array(
			array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'subscribe' ), 'permission_callback' => '__return_true' ),
		) );
	}

	protected static function payload( $req ) {
		$p = $req->get_json_params();
		return is_array( $p ) ? $p : array();
	}

	protected static function bootstrap( array $s ) {
		return array(
			'settings' => $s,
			'media'    => (object) LBBC_Settings::media_map( $s ),
			'pageUrl'  => LBBC_Settings::page_url( $s ),
		);
	}

	public static function save( $req ) {
		$p = self::payload( $req );
		if ( empty( $p['settings'] ) || ! is_array( $p['settings'] ) ) {
			return new WP_Error( 'lbbc_bad', __( 'Nothing to save.', 'henge-linkcard' ), array( 'status' => 400 ) );
		}
		$saved = LBBC_Settings::save( $p['settings'] );
		return rest_ensure_response( self::bootstrap( $saved ) );
	}

	public static function preview( $req ) {
		$p = self::payload( $req );
		$s = LBBC_Settings::sanitize( isset( $p['settings'] ) && is_array( $p['settings'] ) ? $p['settings'] : array() );
		return rest_ensure_response( array( 'html' => LBBC_Render::document( $s ) ) );
	}

	public static function stats() {
		return rest_ensure_response( LBBC_Stats::summary( LBBC_Settings::get() ) );
	}

	public static function reset_stats() {
		delete_option( LBBC_Stats::OPT );
		return rest_ensure_response( LBBC_Stats::summary( LBBC_Settings::get() ) );
	}

	public static function clear_cache() {
		LBBC_Feeds::clear_cache();
		return rest_ensure_response( array( 'ok' => true ) );
	}

	public static function create_page( $req ) {
		$p     = self::payload( $req );
		$title = ! empty( $p['title'] ) ? sanitize_text_field( $p['title'] ) : __( 'Links', 'henge-linkcard' );
		$slug  = ! empty( $p['slug'] ) ? sanitize_title( $p['slug'] ) : 'links';
		$id    = wp_insert_post( array(
			'post_title'   => $title,
			'post_name'    => $slug,
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_content' => '[lbbc_links]',
		), true );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		$s            = LBBC_Settings::get();
		$s['page_id'] = (int) $id;
		update_option( LBBC_Settings::OPT, $s, false );
		return rest_ensure_response( array( 'page' => array( 'id' => (int) $id, 'title' => get_the_title( $id ) ), 'pageUrl' => get_permalink( $id ) ) );
	}

	/* -------------------------------------------------------------- Public */

	public static function hit( $req ) {
		$s = LBBC_Settings::get();
		if ( empty( $s['advanced']['track'] ) || LBBC_Stats::is_bot() ) {
			return rest_ensure_response( array( 'ok' => true ) );
		}
		$p  = self::payload( $req );
		$id = isset( $p['id'] ) ? sanitize_text_field( $p['id'] ) : '';
		if ( 'view' === $id ) {
			LBBC_Stats::record( 'view', 'view' );
			return rest_ensure_response( array( 'ok' => true ) );
		}
		$valid = false;
		if ( 0 === strpos( $id, 's:' ) ) {
			foreach ( $s['socials'] as $so ) {
				if ( 's:' . $so['network'] === $id ) {
					$valid = true;
				}
			}
		} else {
			foreach ( $s['blocks'] as $b ) {
				if ( $b['id'] === $id ) {
					$valid = true;
				}
			}
		}
		if ( $valid ) {
			LBBC_Stats::record( 'click', $id );
		}
		return rest_ensure_response( array( 'ok' => true ) );
	}

	protected static function rate_limited() {
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'x';
		$key = 'lbbc_rl_' . md5( $ip . wp_salt() );
		$n   = (int) get_transient( $key );
		if ( $n >= 6 ) {
			return true;
		}
		set_transient( $key, $n + 1, HOUR_IN_SECONDS );
		return false;
	}

	public static function subscribe( $req ) {
		$p = self::payload( $req );
		if ( ! empty( $p['lbbc_website'] ) ) { // Honeypot.
			return rest_ensure_response( array( 'ok' => true ) );
		}
		if ( self::rate_limited() ) {
			return new WP_Error( 'lbbc_rate', __( 'Too many attempts, please try again later.', 'henge-linkcard' ), array( 'status' => 429 ) );
		}
		$email = isset( $p['email'] ) ? sanitize_email( $p['email'] ) : '';
		if ( ! is_email( $email ) ) {
			return new WP_Error( 'lbbc_email', __( 'Please enter a valid email address.', 'henge-linkcard' ), array( 'status' => 400 ) );
		}
		$s     = LBBC_Settings::get();
		$block = null;
		foreach ( $s['blocks'] as $b ) {
			if ( 'newsletter' === $b['type'] && isset( $p['block'] ) && $b['id'] === $p['block'] ) {
				$block = $b;
			}
		}
		if ( ! $block ) {
			return new WP_Error( 'lbbc_block', __( 'Signup form not found.', 'henge-linkcard' ), array( 'status' => 404 ) );
		}

		$keep = ( 'list' === $block['mode'] ) || ! empty( $block['store_local'] );
		if ( 'email' === $block['mode'] ) {
			$to = is_email( $block['notify_email'] ) ? $block['notify_email'] : get_option( 'admin_email' );
			wp_mail( $to, sprintf( /* translators: %s site name */ __( '[%s] New link page signup', 'henge-linkcard' ), get_bloginfo( 'name' ) ), sprintf( /* translators: %s email */ __( 'New signup from your link page: %s', 'henge-linkcard' ), $email ) );
		} elseif ( 'webhook' === $block['mode'] && $block['webhook_url'] ) {
			$res = wp_safe_remote_post( $block['webhook_url'], array(
				'timeout' => 8,
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode( array(
					'email'  => $email,
					'source' => 'henge-linkcard',
					'block'  => $block['id'],
					'page'   => LBBC_Settings::page_url( $s ),
					'time'   => gmdate( 'c' ),
				) ),
			) );
			if ( is_wp_error( $res ) || (int) wp_remote_retrieve_response_code( $res ) >= 400 ) {
				if ( ! $keep ) {
					return new WP_Error( 'lbbc_hook', __( 'Sorry, we could not save that just now. Please try again.', 'henge-linkcard' ), array( 'status' => 502 ) );
				}
			}
		}
		if ( $keep ) {
			$list = get_option( 'lbbc_subscribers', array() );
			$list = is_array( $list ) ? $list : array();
			$have = wp_list_pluck( $list, 'e' );
			if ( ! in_array( $email, $have, true ) && count( $list ) < 10000 ) {
				$list[] = array( 'e' => $email, 't' => time(), 'b' => $block['id'] );
				update_option( 'lbbc_subscribers', $list, false );
			}
		}
		return rest_ensure_response( array( 'ok' => true ) );
	}
}
