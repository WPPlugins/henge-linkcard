<?php
/**
 * Settings storage, defaults and sanitising.
 */
defined( 'ABSPATH' ) || exit;

class LBBC_Settings {

	const OPT = 'lbbc_settings';

	public static function design_defaults() {
		$d = array( 'preset' => 'match' );
		foreach ( LBBC_Schema::design_field_flat() as $k => $f ) {
			$d[ $k ] = $f['default'];
		}
		return $d;
	}

	public static function defaults() {
		return array(
			'page_id'     => 0,
			'layout'      => 'standalone',
			'profile'     => array(
				'avatar' => 0,
				'name'   => '',
				'handle' => '',
				'bio'    => '',
			),
			'socials_pos'   => 'top',
			'social_style'  => 'plain',
			'social_labels' => 0,
			'socials'       => array(),
			'blocks'        => array(),
			'design'        => self::design_defaults(),
			'seo'           => array(
				'title'       => '',
				'description' => '',
				'image'       => 0,
				'noindex'     => 0,
			),
			'advanced'      => array(
				'track'         => 1,
				'cache_minutes' => 60,
				'credit'        => 0,
				'footer_text'   => '',
			),
		);
	}

	public static function get() {
		$s = get_option( self::OPT, array() );
		return self::merge( is_array( $s ) ? $s : array() );
	}

	protected static function merge( array $s ) {
		$d = self::defaults();
		foreach ( $d as $k => $v ) {
			if ( ! isset( $s[ $k ] ) ) {
				$s[ $k ] = $v;
			} elseif ( is_array( $v ) && ! in_array( $k, array( 'socials', 'blocks' ), true ) ) {
				$s[ $k ] = array_merge( $v, (array) $s[ $k ] );
			}
		}
		// Custom CSS was removed in 1.5.0; ignore anything saved by older versions.
		unset( $s['advanced']['custom_css'] );
		return $s;
	}

	public static function save( array $input ) {
		$clean = self::sanitize( $input );
		update_option( self::OPT, $clean, false );
		return $clean;
	}

	/** Sanitise a full settings payload. Never trusts input. */
	public static function sanitize( array $in ) {
		$out = self::defaults();
		$cur = self::get();

		// Page.
		$page_id = isset( $in['page_id'] ) ? absint( $in['page_id'] ) : $cur['page_id'];
		if ( $page_id && 'page' !== get_post_type( $page_id ) ) {
			$page_id = 0;
		}
		$out['page_id'] = $page_id;
		$out['layout']  = ( isset( $in['layout'] ) && 'theme' === $in['layout'] ) ? 'theme' : 'standalone';

		// Profile.
		$p = isset( $in['profile'] ) && is_array( $in['profile'] ) ? $in['profile'] : array();
		$out['profile'] = array(
			'avatar' => isset( $p['avatar'] ) ? absint( $p['avatar'] ) : 0,
			'name'   => isset( $p['name'] ) ? mb_substr( sanitize_text_field( $p['name'] ), 0, 120 ) : '',
			'handle' => isset( $p['handle'] ) ? mb_substr( sanitize_text_field( $p['handle'] ), 0, 80 ) : '',
			'bio'    => isset( $p['bio'] ) ? mb_substr( sanitize_textarea_field( $p['bio'] ), 0, 600 ) : '',
		);

		// Socials.
		$out['socials_pos']  = ( isset( $in['socials_pos'] ) && in_array( $in['socials_pos'], array( 'top', 'bottom', 'hidden' ), true ) ) ? $in['socials_pos'] : 'top';
		$out['social_style'] = ( isset( $in['social_style'] ) && in_array( $in['social_style'], array( 'plain', 'circle', 'outline' ), true ) ) ? $in['social_style'] : 'plain';
		$out['social_labels'] = ( ! empty( $in['social_labels'] ) && '0' !== (string) $in['social_labels'] ) ? 1 : 0;
		$nets = LBBC_Schema::networks();
		$out['socials'] = array();
		if ( isset( $in['socials'] ) && is_array( $in['socials'] ) ) {
			foreach ( array_slice( $in['socials'], 0, 30 ) as $s ) {
				if ( ! is_array( $s ) ) {
					continue;
				}
				$net = isset( $s['network'] ) ? sanitize_key( $s['network'] ) : '';
				$url = isset( $s['url'] ) ? LBBC_Schema::clean_url( $s['url'] ) : '';
				// Bare emails and numbers are friendlier to type.
				if ( '' === $url && isset( $s['url'] ) && is_scalar( $s['url'] ) ) {
					$raw = trim( (string) $s['url'] );
					if ( 'mail' === $net && is_email( $raw ) ) {
						$url = 'mailto:' . $raw;
					} elseif ( 'phone' === $net && preg_match( '/^[0-9 +()\-]{6,}$/', $raw ) ) {
						$url = 'tel:' . preg_replace( '/[^0-9+]/', '', $raw );
					}
				}
				if ( isset( $nets[ $net ] ) && '' !== $url ) {
					$out['socials'][] = array( 'network' => $net, 'url' => $url );
				}
			}
		}

		// Blocks.
		$out['blocks'] = array();
		if ( isset( $in['blocks'] ) && is_array( $in['blocks'] ) ) {
			$seen = array();
			foreach ( array_slice( $in['blocks'], 0, 120 ) as $raw ) {
				$b = LBBC_Schema::sanitize_block( $raw );
				if ( ! $b ) {
					continue;
				}
				// Keep any stored token that the (masked) UI sends back empty.
				if ( isset( $seen[ $b['id'] ] ) ) {
					$b['id'] = 'b_' . wp_generate_password( 8, false, false );
				}
				$seen[ $b['id'] ] = true;
				$out['blocks'][]  = $b;
			}
		}

		// Design.
		$out['design'] = self::sanitize_design( isset( $in['design'] ) && is_array( $in['design'] ) ? $in['design'] : array() );

		// SEO.
		$s = isset( $in['seo'] ) && is_array( $in['seo'] ) ? $in['seo'] : array();
		$out['seo'] = array(
			'title'       => isset( $s['title'] ) ? mb_substr( sanitize_text_field( $s['title'] ), 0, 120 ) : '',
			'description' => isset( $s['description'] ) ? mb_substr( sanitize_text_field( $s['description'] ), 0, 300 ) : '',
			'image'       => isset( $s['image'] ) ? absint( $s['image'] ) : 0,
			'noindex'     => empty( $s['noindex'] ) ? 0 : 1,
		);

		// Advanced.
		$a = isset( $in['advanced'] ) && is_array( $in['advanced'] ) ? $in['advanced'] : array();
		$out['advanced'] = array(
			'track'         => empty( $a['track'] ) ? 0 : 1,
			'cache_minutes' => isset( $a['cache_minutes'] ) ? max( 5, min( 1440, (int) $a['cache_minutes'] ) ) : 60,
			'credit'        => empty( $a['credit'] ) ? 0 : 1,
			'footer_text'   => isset( $a['footer_text'] ) ? mb_substr( sanitize_text_field( $a['footer_text'] ), 0, 200 ) : '',
		);

		return $out;
	}

	public static function sanitize_design( array $d ) {
		$design = self::design_defaults();
		foreach ( LBBC_Schema::design_field_flat() as $k => $f ) {
			if ( 'preset' === $k ) {
				continue;
			}
			$design[ $k ] = LBBC_Schema::sanitize_value( $f, isset( $d[ $k ] ) ? $d[ $k ] : $f['default'] );
		}
		$preset           = isset( $d['preset'] ) ? sanitize_key( $d['preset'] ) : 'match';
		$design['preset'] = LBBC_Theme::preset_exists( $preset ) ? $preset : 'match';
		return $design;
	}

	/** Collect every attachment id used, for the admin media map. */
	public static function media_map( array $s ) {
		$ids = array( $s['profile']['avatar'], $s['seo']['image'], $s['design']['header_image'], $s['design']['bg_image'] );
		$img_keys = array();
		foreach ( LBBC_Schema::block_types() as $t ) {
			foreach ( $t['fields'] as $f ) {
				if ( 'image' === $f['type'] ) {
					$img_keys[ $f['key'] ] = true;
				}
			}
		}
		foreach ( $s['blocks'] as $b ) {
			foreach ( $img_keys as $k => $_ ) {
				if ( ! empty( $b[ $k ] ) ) {
					$ids[] = $b[ $k ];
				}
			}
		}
		$map = array();
		foreach ( array_unique( array_filter( array_map( 'absint', $ids ) ) ) as $id ) {
			$u = wp_get_attachment_image_url( $id, 'medium' );
			if ( $u ) {
				$map[ $id ] = $u;
			}
		}
		return $map;
	}

	public static function page_url( array $s ) {
		return $s['page_id'] ? get_permalink( $s['page_id'] ) : '';
	}
}
