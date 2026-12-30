<?php
/**
 * Design presets, theme matching and CSS custom property output.
 */
defined( 'ABSPATH' ) || exit;

class LBBC_Theme {

	/** Font stacks. 'theme' is resolved at runtime. */
	public static function fonts() {
		return array(
			'system'   => '-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Helvetica Neue",Arial,sans-serif',
			'humanist' => 'Seravek,"Gill Sans Nova",Ubuntu,Calibri,"DejaVu Sans","Source Sans Pro",sans-serif',
			'rounded'  => 'ui-rounded,"SF Pro Rounded","Hiragino Maru Gothic ProN",Quicksand,Nunito,"Segoe UI",system-ui,sans-serif',
			'serif'    => 'Georgia,"Iowan Old Style","Palatino Linotype",Palatino,"Times New Roman",serif',
		);
	}

	/**
	 * Preset definitions. Keys:
	 * bg: [mode, color, color2, angle], text, accent, on_accent, border, style, shape, shadow, avatar, font.
	 */
	public static function presets() {
		$p = array();

		$p['match'] = array(
			'label' => __( 'Match my theme', 'henge-linkcard' ),
			'note'  => __( 'Uses your active theme colours, fonts and button style', 'henge-linkcard' ),
		);

		$p['minimal'] = array(
			'label'     => __( 'Clean white', 'henge-linkcard' ),
			'bg'        => array( 'mode' => 'solid', 'color' => '#ffffff' ),
			'text'      => '#111111',
			'accent'    => '#111111',
			'on_accent' => '#ffffff',
			'border'    => '',
			'style'     => 'solid',
			'shape'     => 'rounded',
			'shadow'    => 'none',
			'avatar'    => 'circle',
			'font'      => 'system',
		);

		$p['midnight'] = array(
			'label'     => __( 'Midnight', 'henge-linkcard' ),
			'bg'        => array( 'mode' => 'solid', 'color' => '#251d4a' ),
			'text'      => '#ffffff',
			'accent'    => '#8b7cf6',
			'on_accent' => '#ffffff',
			'border'    => '',
			'style'     => 'soft',
			'shape'     => 'rounded',
			'shadow'    => 'none',
			'avatar'    => 'circle',
			'font'      => 'system',
		);

		$p['paper'] = array(
			'label'     => __( 'Soft paper', 'henge-linkcard' ),
			'bg'        => array( 'mode' => 'solid', 'color' => '#f7efe6' ),
			'text'      => '#3a2d22',
			'accent'    => '#b87a3d',
			'on_accent' => '#ffffff',
			'border'    => '',
			'style'     => 'outline',
			'shape'     => 'square',
			'shadow'    => 'none',
			'avatar'    => 'square',
			'font'      => 'humanist',
		);

		$p['sage'] = array(
			'label'     => __( 'Sage', 'henge-linkcard' ),
			'bg'        => array( 'mode' => 'solid', 'color' => '#c3d3bf' ),
			'text'      => '#1c261a',
			'accent'    => '#ffffff',
			'on_accent' => '#1c261a',
			'border'    => '',
			'style'     => 'solid',
			'shape'     => 'square',
			'shadow'    => 'soft',
			'avatar'    => 'circle',
			'font'      => 'humanist',
		);

		$p['aurora'] = array(
			'label'     => __( 'Pastel gradient', 'henge-linkcard' ),
			'bg'        => array( 'mode' => 'gradient', 'color' => '#e6f7da', 'color2' => '#a994dc', 'angle' => 155 ),
			'text'      => '#1f1b3a',
			'accent'    => '#ffffff',
			'on_accent' => '#2b2744',
			'border'    => '#d9d2e6',
			'style'     => 'solid',
			'shape'     => 'rounded',
			'shadow'    => 'soft',
			'avatar'    => 'circle',
			'font'      => 'system',
		);

		$p['terracotta'] = array(
			'label'     => __( 'Terracotta pills', 'henge-linkcard' ),
			'bg'        => array( 'mode' => 'solid', 'color' => '#e1ddd3' ),
			'text'      => '#3d2c25',
			'accent'    => '#d6826b',
			'on_accent' => '#ffffff',
			'border'    => '',
			'style'     => 'solid',
			'shape'     => 'pill',
			'shadow'    => 'none',
			'avatar'    => 'arch',
			'font'      => 'serif',
		);

		$p['boutique'] = array(
			'label'     => __( 'Cream boutique', 'henge-linkcard' ),
			'bg'        => array( 'mode' => 'solid', 'color' => '#f2eee3' ),
			'text'      => '#262626',
			'accent'    => '#262626',
			'on_accent' => '#f2eee3',
			'border'    => '',
			'style'     => 'outline',
			'shape'     => 'square',
			'shadow'    => 'none',
			'avatar'    => 'circle',
			'font'      => 'serif',
		);

		$p['burgundy'] = array(
			'label'     => __( 'Burgundy', 'henge-linkcard' ),
			'bg'        => array( 'mode' => 'gradient', 'color' => '#2a0a14', 'color2' => '#5c1a30', 'angle' => 165 ),
			'text'      => '#f6ece7',
			'accent'    => '#d4a95f',
			'on_accent' => '#2a0a14',
			'border'    => '',
			'style'     => 'outline',
			'shape'     => 'rounded',
			'shadow'    => 'none',
			'avatar'    => 'circle',
			'font'      => 'serif',
		);

		$p['noir'] = array(
			'label'     => __( 'Noir', 'henge-linkcard' ),
			'bg'        => array( 'mode' => 'solid', 'color' => '#0c0c0d' ),
			'text'      => '#f4f4f5',
			'accent'    => '#f4f4f5',
			'on_accent' => '#0c0c0d',
			'border'    => '',
			'style'     => 'solid',
			'shape'     => 'pill',
			'shadow'    => 'none',
			'avatar'    => 'circle',
			'font'      => 'system',
		);

		$p['pop'] = array(
			'label'     => __( 'Pop', 'henge-linkcard' ),
			'bg'        => array( 'mode' => 'solid', 'color' => '#ffd84d' ),
			'text'      => '#111111',
			'accent'    => '#ffffff',
			'on_accent' => '#111111',
			'border'    => '#111111',
			'style'     => 'solid',
			'shape'     => 'rounded',
			'shadow'    => 'hard',
			'avatar'    => 'rounded',
			'font'      => 'rounded',
		);

		return apply_filters( 'lbbc_presets', $p );
	}

	public static function preset_exists( $id ) {
		$p = self::presets();
		return isset( $p[ $id ] );
	}

	/** Compact swatch data for the admin preset picker. */
	public static function swatches() {
		$out = array();
		foreach ( self::presets() as $id => $p ) {
			$sw = array( 'id' => $id, 'label' => $p['label'], 'match' => 'match' === $id );
			if ( ! $sw['match'] ) {
				$sw += array(
					'bg'        => self::bg_css( $p['bg'] ),
					'text'      => $p['text'],
					'accent'    => $p['accent'],
					'on_accent' => $p['on_accent'],
					'border'    => $p['border'],
					'style'     => $p['style'],
					'shape'     => $p['shape'],
					'font'      => self::fonts()[ $p['font'] ],
				);
			}
			$out[] = $sw;
		}
		return $out;
	}

	/* ---------------------------------------------------------------------
	 * Theme detection
	 * ------------------------------------------------------------------ */

	/** Convert theme.json style values into usable CSS values. */
	protected static function css_value( $v ) {
		if ( ! is_string( $v ) || '' === $v ) {
			return '';
		}
		if ( 0 === strpos( $v, 'var:preset|' ) ) {
			$parts = explode( '|', substr( $v, 4 ) );
			$v     = 'var(--wp--' . implode( '--', array_map( 'sanitize_key', $parts ) ) . ')';
		}
		if ( preg_match( '/^(#[0-9a-f]{3,8}|(rgb|hsl)a?\([^;{}]+\)|var\(--[a-z0-9\-]+\)|[a-z]{3,20}|(linear|radial)-gradient\([^;{}]+\))$/i', $v ) ) {
			return $v;
		}
		return '';
	}

	/** Relative brightness of a hex colour (public wrapper). */
	public static function lum( $hex ) {
		return self::luminance( $hex );
	}

	/**
	 * Turn a CSS colour into hex where possible, resolving WordPress preset
	 * variables from the theme palette. Returns $fallback when it cannot.
	 */
	public static function to_hex( $v, $fallback = '' ) {
		if ( ! is_string( $v ) || '' === $v ) {
			return $fallback;
		}
		$v = trim( $v );
		if ( preg_match( '/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $v ) ) {
			return 3 === strlen( $v ) - 1 ? '#' . $v[1] . $v[1] . $v[2] . $v[2] . $v[3] . $v[3] : strtolower( $v );
		}
		if ( preg_match( '/^rgba?\(\s*(\d{1,3})[\s,]+(\d{1,3})[\s,]+(\d{1,3})/i', $v, $m ) ) {
			return sprintf( '#%02x%02x%02x', min( 255, $m[1] ), min( 255, $m[2] ), min( 255, $m[3] ) );
		}
		if ( preg_match( '/^var\(--wp--preset--color--([a-z0-9\-]+)\)$/i', $v, $m ) && function_exists( 'wp_get_global_settings' ) ) {
			foreach ( array( 'custom', 'theme', 'default' ) as $origin ) {
				$pal = wp_get_global_settings( array( 'color', 'palette', $origin ) );
				if ( is_array( $pal ) ) {
					foreach ( $pal as $p ) {
						if ( isset( $p['slug'], $p['color'] ) && $p['slug'] === $m[1] && preg_match( '/^#[0-9a-f]{3,6}$/i', $p['color'] ) ) {
							return self::to_hex( $p['color'], $fallback );
						}
					}
				}
			}
		}
		return $fallback;
	}

	protected static function luminance( $hex ) {
		$hex = ltrim( $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( 6 !== strlen( $hex ) ) {
			return 1;
		}
		$r = hexdec( substr( $hex, 0, 2 ) ) / 255;
		$g = hexdec( substr( $hex, 2, 2 ) ) / 255;
		$b = hexdec( substr( $hex, 4, 2 ) ) / 255;
		return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
	}

	/** Read colours, font and button shape from the active theme. */
	public static function theme_tokens() {
		$t = array(
			'bg'        => '#ffffff',
			'gradient'  => '',
			'text'      => '#1e1e1e',
			'accent'    => '',
			'on_accent' => '',
			'radius'    => '10px',
			'font'      => 'inherit',
			'block'     => false,
		);

		if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() && function_exists( 'wp_get_global_styles' ) ) {
			$t['block'] = true;
			$g = function ( $path ) {
				$v = wp_get_global_styles( $path );
				return is_string( $v ) ? self::css_value( $v ) : '';
			};
			$bg = $g( array( 'color', 'background' ) );
			if ( $bg ) {
				$t['bg'] = $bg;
			}
			$grad = $g( array( 'color', 'gradient' ) );
			if ( $grad ) {
				$t['gradient'] = $grad;
			}
			$tx = $g( array( 'color', 'text' ) );
			if ( $tx ) {
				$t['text'] = $tx;
			}
			$ba = $g( array( 'elements', 'button', 'color', 'background' ) );
			$bt = $g( array( 'elements', 'button', 'color', 'text' ) );
			$lk = $g( array( 'elements', 'link', 'color', 'text' ) );
			$t['accent']    = $ba ? $ba : ( $lk ? $lk : '' );
			$t['on_accent'] = $bt ? $bt : '';
			$r = wp_get_global_styles( array( 'elements', 'button', 'border', 'radius' ) );
			if ( is_string( $r ) && preg_match( '/^[0-9.]+(px|rem|em|%)$/', $r ) ) {
				$t['radius'] = $r;
			}
			$ff = wp_get_global_styles( array( 'typography', 'fontFamily' ) );
			if ( is_string( $ff ) ) {
				$ff = self::css_value( $ff );
				if ( $ff ) {
					$t['font'] = $ff;
				}
			}
		} else {
			$bgc = function_exists( 'get_background_color' ) ? get_background_color() : '';
			if ( $bgc ) {
				$t['bg'] = '#' . ltrim( $bgc, '#' );
			}
			if ( preg_match( '/^#[0-9a-f]{3,6}$/i', $t['bg'] ) ) {
				$t['text'] = self::luminance( $t['bg'] ) < 0.45 ? '#f5f5f5' : '#1e1e1e';
			}
			$link = get_theme_mod( 'link_color', '' );
			if ( ! $link ) {
				$link = get_theme_mod( 'accent_color', '' );
			}
			if ( $link && sanitize_hex_color( $link ) ) {
				$t['accent'] = $link;
			}
		}
		if ( '' === $t['accent'] ) {
			$t['accent'] = $t['text'];
		}
		if ( '' === $t['on_accent'] ) {
			$t['on_accent'] = $t['bg'];
		}
		return $t;
	}

	public static function bg_css( array $bg ) {
		$mode = isset( $bg['mode'] ) ? $bg['mode'] : 'solid';
		$c1   = ! empty( $bg['color'] ) ? $bg['color'] : '#ffffff';
		if ( 'gradient' === $mode ) {
			$c2    = ! empty( $bg['color2'] ) ? $bg['color2'] : $c1;
			$angle = isset( $bg['angle'] ) ? (int) $bg['angle'] : 160;
			return 'linear-gradient(' . $angle . 'deg,' . $c1 . ',' . $c2 . ')';
		}
		return $c1;
	}

	/* ---------------------------------------------------------------------
	 * Resolve final tokens (preset + overrides)
	 * ------------------------------------------------------------------ */

	public static function resolve( array $design ) {
		$presets = self::presets();
		$id      = isset( $design['preset'] ) && isset( $presets[ $design['preset'] ] ) ? $design['preset'] : 'match';
		$is_match = ( 'match' === $id );

		if ( $is_match ) {
			$th   = self::theme_tokens();
			$base = array(
				'bg'        => array( 'mode' => 'solid', 'color' => $th['gradient'] ? $th['gradient'] : $th['bg'], 'raw' => true ),
				'text'      => $th['text'],
				'accent'    => $th['accent'],
				'on_accent' => $th['on_accent'],
				'border'    => '',
				'style'     => 'solid',
				'shape'     => 'custom',
				'radius'    => $th['radius'],
				'shadow'    => 'none',
				'avatar'    => 'circle',
				'font'      => 'theme',
				'theme_font' => $th['font'],
			);
		} else {
			$base               = $presets[ $id ];
			$base['theme_font'] = 'inherit';
		}

		$o = $design;
		// A custom button colour without a chosen text colour gets whichever of
		// black or white reads better on it.
		if ( ! empty( $o['accent'] ) && empty( $o['on_accent'] ) ) {
			$o['on_accent'] = self::contrast_on( $o['accent'] );
		}
		$t = array(
			'preset'    => $id,
			'is_match'  => $is_match,
			'text'      => ! empty( $o['text_color'] ) ? $o['text_color'] : $base['text'],
			'accent'    => ! empty( $o['accent'] ) ? $o['accent'] : $base['accent'],
			'on_accent' => ! empty( $o['on_accent'] ) ? $o['on_accent'] : $base['on_accent'],
			'border'    => ! empty( $o['border'] ) ? $o['border'] : $base['border'],
			'style'     => ! empty( $o['button_style'] ) ? $o['button_style'] : $base['style'],
			'shadow'    => ! empty( $o['button_shadow'] ) ? $o['button_shadow'] : $base['shadow'],
		);

		// Background.
		$mode = ! empty( $o['bg_mode'] ) ? $o['bg_mode'] : '';
		if ( 'image' === $mode && ! empty( $o['bg_image'] ) && wp_get_attachment_image_url( (int) $o['bg_image'], 'full' ) ) {
			$url     = wp_get_attachment_image_url( (int) $o['bg_image'], 'full' );
			$ov      = max( 0, min( 90, (int) $o['bg_overlay'] ) ) / 100;
			$t['bg'] = 'linear-gradient(rgba(0,0,0,' . $ov . '),rgba(0,0,0,' . $ov . ')),url("' . esc_url_raw( $url ) . '") center / cover no-repeat';
			$t['bg_fallback'] = '#222222';
			if ( empty( $o['text_color'] ) && $is_match ) {
				$t['text'] = '#ffffff';
			}
		} elseif ( 'solid' === $mode || 'gradient' === $mode ) {
			$bgp = array(
				'mode'   => $mode,
				'color'  => ! empty( $o['bg_color'] ) ? $o['bg_color'] : ( isset( $base['bg']['color'] ) && empty( $base['bg']['raw'] ) ? $base['bg']['color'] : '#ffffff' ),
				'color2' => ! empty( $o['bg_color2'] ) ? $o['bg_color2'] : ( isset( $base['bg']['color2'] ) ? $base['bg']['color2'] : '#dddddd' ),
				'angle'  => isset( $o['bg_angle'] ) ? $o['bg_angle'] : 160,
			);
			$t['bg'] = self::bg_css( $bgp );
		} else {
			$t['bg'] = ! empty( $base['bg']['raw'] ) ? $base['bg']['color'] : self::bg_css( $base['bg'] );
		}
		$t['bg_fallback'] = isset( $t['bg_fallback'] ) ? $t['bg_fallback'] : ( preg_match( '/^#[0-9a-f]{3,8}$/i', $t['bg'] ) ? $t['bg'] : ( ! empty( $base['bg']['color'] ) && preg_match( '/^#/', $base['bg']['color'] ) ? $base['bg']['color'] : 'transparent' ) );

		// Shape.
		$shape = ! empty( $o['button_shape'] ) ? $o['button_shape'] : $base['shape'];
		switch ( $shape ) {
			case 'square':
				$t['radius'] = '2px';
				break;
			case 'pill':
				$t['radius'] = '999px';
				break;
			case 'custom':
				$t['radius'] = $base['radius'];
				break;
			default:
				$t['radius'] = '12px';
		}

		// Avatar.
		$av = ! empty( $o['avatar_shape'] ) ? $o['avatar_shape'] : $base['avatar'];
		$avm = array(
			'circle'  => '50%',
			'rounded' => '26%',
			'square'  => '6px',
			'arch'    => '999px 999px 14px 14px',
		);
		$t['avatar_radius'] = isset( $avm[ $av ] ) ? $avm[ $av ] : '50%';

		// Font.
		$font = ! empty( $o['font'] ) ? $o['font'] : $base['font'];
		$fonts = self::fonts();
		if ( 'theme' === $font ) {
			$t['font'] = ! empty( $base['theme_font'] ) && 'inherit' !== $base['theme_font'] ? $base['theme_font'] : ( $is_match ? 'inherit' : 'inherit' );
			if ( ! $is_match ) {
				// Preset chosen but the user asked for theme font: use the real theme font.
				$th        = self::theme_tokens();
				$t['font'] = $th['font'];
			}
		} else {
			$t['font'] = isset( $fonts[ $font ] ) ? $fonts[ $font ] : $fonts['system'];
		}

		$widths      = array( 'narrow' => '460px', 'medium' => '620px', 'wide' => '860px' );
		$w           = isset( $o['width'] ) && isset( $widths[ $o['width'] ] ) ? $o['width'] : 'narrow';
		$t['width']  = $widths[ $w ];
		$t['width_key'] = $w;
		$t['grid_links'] = ( isset( $o['links_layout'] ) && 'grid' === $o['links_layout'] && 'narrow' !== $w );
		// Social icon colour ('' = automatic).
		$sc = isset( $o['social_color'] ) ? $o['social_color'] : '';
		$t['social'] = '';
		if ( 'accent' === $sc ) {
			$t['social'] = $t['accent'];
		} elseif ( 'text' === $sc ) {
			$t['social'] = $t['text'];
		} elseif ( 'custom' === $sc && ! empty( $o['social_custom'] ) ) {
			$t['social'] = $o['social_custom'];
		}
		$t['social_bg']    = ! empty( $o['social_circle'] ) ? $o['social_circle'] : '';
		$t['on_social_bg'] = self::contrast_on( $t['social_bg'] );
		$t['animate_in'] = ! isset( $o['animate_in'] ) || ! empty( $o['animate_in'] );
		$t['cover']      = ! empty( $o['header_image'] ) ? wp_get_attachment_image_url( (int) $o['header_image'], 'full' ) : '';
		return $t;
	}

	/**
	 * Registered styles and scripts as printed markup, for the self-contained
	 * preview documents shown in the admin iframe.
	 *
	 * @param string[] $styles  Style handles to print.
	 * @param string[] $scripts Script handles to print.
	 * @return array{0:string,1:string} Style markup and script markup.
	 */
	public static function print_handles( array $styles, array $scripts ) {
		ob_start();
		wp_print_styles( $styles );
		$css = (string) ob_get_clean();
		ob_start();
		wp_print_scripts( $scripts );
		$js = (string) ob_get_clean();
		return array( $css, $js );
	}

	/** Enqueue the shared front-end assets (used by pages and preview documents). */
	public static function register_base_assets() {
		wp_register_style( 'hlb-frontend', LBBC_URL . 'assets/css/frontend.css', array(), LBBC_VERSION );
		wp_register_style( 'hlb-card', LBBC_URL . 'assets/css/card.css', array( 'hlb-frontend' ), LBBC_VERSION );
		wp_register_style( 'hlb-theme-preview', get_stylesheet_uri(), array(), LBBC_VERSION );
		wp_register_script( 'hlb-qr', LBBC_URL . 'assets/js/qr.js', array(), LBBC_VERSION, false );
		wp_register_script( 'hlb-qr-style', LBBC_URL . 'assets/js/qr-style.js', array( 'hlb-qr' ), LBBC_VERSION, false );
		wp_register_script( 'hlb-card', LBBC_URL . 'assets/js/card.js', array( 'hlb-qr', 'hlb-qr-style' ), LBBC_VERSION, false );
		wp_register_script( 'hlb-preview', LBBC_URL . 'assets/js/preview.js', array(), LBBC_VERSION, false );
	}

	/**
	 * Builds the style and script tags for an admin preview document.
	 *
	 * Everything goes through the WordPress style and script queues: the design
	 * variables become inline styles on registered handles and the click blocker
	 * is a normal script file, so the preview never contains hand-written style
	 * or script tags.
	 *
	 * @param array    $t       Resolved design.
	 * @param string   $css     Design CSS generated by LBBC_Theme::css().
	 * @param string[] $styles  Base style handles to print.
	 * @param string[] $scripts Script handles to print before the click blocker.
	 * @return string[] Two strings: style tags and script tags.
	 */
	public static function preview_assets( array $t, $css, array $styles, array $scripts ) {
		self::register_base_assets();
		wp_deregister_style( 'hlb-preview-vars' );
		wp_deregister_style( 'hlb-preview-design' );
		$print = array();
		if ( 'match' === $t['preset'] ) {
			if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() && function_exists( 'wp_get_global_stylesheet' ) ) {
				wp_register_style( 'hlb-preview-vars', false, array(), LBBC_VERSION );
				wp_add_inline_style( 'hlb-preview-vars', wp_get_global_stylesheet( array( 'variables' ) ) );
				$print[] = 'hlb-preview-vars';
			} else {
				$styles[] = 'hlb-theme-preview';
			}
		}
		wp_register_style( 'hlb-preview-design', false, $styles, LBBC_VERSION );
		wp_add_inline_style( 'hlb-preview-design', $css );
		$print   = array_merge( $print, $styles, array( 'hlb-preview-design' ) );
		$scripts = array_merge( $scripts, array( 'hlb-preview' ) );
		return self::print_handles( $print, $scripts );
	}

	/**
	 * Registers a stylesheet handle whose rules travel inside the page itself.
	 *
	 * Speed and cache plugins often combine every stylesheet into one cached
	 * file and keep serving an old copy after an update, which silently drops
	 * new design rules. Inline rules cannot go stale that way. Return false
	 * from the `lbbc_inline_base_css` filter to load the files normally.
	 *
	 * @param string   $handle Style handle.
	 * @param string   $file   File name inside assets/css.
	 * @param string[] $deps   Style handle dependencies.
	 */
	public static function enqueue_base_css( $handle, $file, array $deps = array() ) {
		wp_deregister_style( $handle );
		if ( ! apply_filters( 'lbbc_inline_base_css', true ) ) {
			wp_enqueue_style( $handle, LBBC_URL . 'assets/css/' . $file, $deps, LBBC_VERSION );
			return;
		}
		$path = LBBC_DIR . 'assets/css/' . $file;
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local plugin file, not a remote request.
		$css = is_readable( $path ) ? file_get_contents( $path ) : '';
		$css = preg_replace( '~/\*.*?\*/~s', '', (string) $css );
		$css = preg_replace( '~\s*\n\s*~', ' ', (string) $css );
		wp_register_style( $handle, false, $deps, LBBC_VERSION );
		wp_enqueue_style( $handle );
		wp_add_inline_style( $handle, trim( (string) $css ) );
	}

	/** Black or white, whichever reads best on a hex colour. */
	public static function contrast_on( $hex ) {
		if ( ! is_string( $hex ) || ! preg_match( '/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $hex ) ) {
			return '';
		}
		$h = substr( $hex, 1 );
		if ( 3 === strlen( $h ) ) {
			$h = $h[0] . $h[0] . $h[1] . $h[1] . $h[2] . $h[2];
		}
		$lum = ( 0.299 * hexdec( substr( $h, 0, 2 ) ) + 0.587 * hexdec( substr( $h, 2, 2 ) ) + 0.114 * hexdec( substr( $h, 4, 2 ) ) ) / 255;
		return $lum > 0.6 ? '#111111' : '#ffffff';
	}

	/** CSS custom properties for the root selectors. */
	public static function css( array $t, $extra = '' ) {
		$shadow = 'none';
		$hover  = 'none';
		if ( 'soft' === $t['shadow'] ) {
			$shadow = '0 6px 18px rgba(0,0,0,.14)';
			$hover  = '0 10px 24px rgba(0,0,0,.18)';
		} elseif ( 'hard' === $t['shadow'] ) {
			$shadow = '4px 4px 0 var(--hlb-text)';
			$hover  = '2px 2px 0 var(--hlb-text)';
		}
		$border_w = ( 'hard' === $t['shadow'] ) ? '2px' : '1.5px';
		$vars  = '--hlb-bg:' . $t['bg'] . ';';
		$vars .= '--hlb-bg-fallback:' . $t['bg_fallback'] . ';';
		$vars .= '--hlb-ring:' . ( preg_match( '/^#[0-9a-f]{3,8}$/i', $t['bg_fallback'] ) ? $t['bg_fallback'] : '#ffffff' ) . ';';
		$vars .= '--hlb-text:' . $t['text'] . ';';
		$vars .= '--hlb-accent:' . $t['accent'] . ';';
		$vars .= '--hlb-on-accent:' . $t['on_accent'] . ';';
		$vars .= '--hlb-border:' . ( $t['border'] ? $t['border'] : 'var(--hlb-accent)' ) . ';';
		$vars .= '--hlb-border-w:' . $border_w . ';';
		$vars .= '--hlb-radius:' . $t['radius'] . ';';
		$vars .= '--hlb-shadow:' . $shadow . ';--hlb-shadow-hover:' . $hover . ';';
		$vars .= '--hlb-font:' . $t['font'] . ';';
		$vars .= '--hlb-avatar-radius:' . $t['avatar_radius'] . ';';
		$vars .= '--hlb-width:' . $t['width'] . ';';
		if ( ! empty( $t['social'] ) ) {
			$vars .= '--hlb-social:' . $t['social'] . ';';
		}
		if ( ! empty( $t['social_bg'] ) ) {
			$vars .= '--hlb-social-bg:' . $t['social_bg'] . ';';
			if ( ! empty( $t['on_social_bg'] ) ) {
				$vars .= '--hlb-on-social-bg:' . $t['on_social_bg'] . ';';
			}
		}
		$css  = '.hlb,body.hlb-body{' . $vars . '}';
		if ( ! empty( $t['cover'] ) ) {
			$css .= '.hlb__cover{background-image:url("' . esc_url_raw( $t['cover'] ) . '")}';
		}
		// Social icon colour rules travel with the page, so a stale combined
		// stylesheet from an optimiser cannot hide them.
		$css .= '.hlb.hlb-social-plain .hlb-socials .hlb-social{color:var(--hlb-social,inherit)!important}'
			. '.hlb.hlb-social-circle .hlb-socials .hlb-social{background:var(--hlb-social-bg,var(--hlb-accent))!important;color:var(--hlb-social,var(--hlb-on-social-bg,var(--hlb-on-accent)))!important}'
			. '.hlb.hlb-social-outline .hlb-socials .hlb-social{border:1.5px solid var(--hlb-social-bg,currentColor)!important;color:var(--hlb-social,inherit)!important}'
			. '.hlb .hlb-socials .hlb-social svg{fill:currentColor}';
		// Image grid options (columns, titles, hover excerpt) also travel with the
		// page, for the same reason.
		$css .= '.hlb-grid.hlb-grid--2{grid-template-columns:repeat(2,1fr)}.hlb-grid.hlb-grid--4{grid-template-columns:repeat(4,1fr)}'
			. '.hlb-grid__item{position:relative;overflow:hidden}'
			. '.hlb-grid__cap{position:absolute;left:0;right:0;bottom:0;z-index:2;padding:18px 8px 7px;font-size:.72rem;line-height:1.25;color:#fff;text-align:center;background:linear-gradient(to top,rgba(0,0,0,.75),transparent);transition:opacity .2s ease}'
			. '.hlb-grid__over{position:absolute;inset:0;z-index:3;display:flex;flex-direction:column;justify-content:flex-end;gap:4px;padding:10px 9px;color:#fff;text-align:left;background:rgba(0,0,0,.72);opacity:0;transition:opacity .2s ease}'
			. '.hlb-grid__over-title{font-size:.8rem;font-weight:700;line-height:1.25}'
			. '.hlb-grid__over-text{display:-webkit-box;-webkit-line-clamp:4;-webkit-box-orient:vertical;overflow:hidden;font-size:.72rem;line-height:1.3;opacity:.9}'
			. '@media (hover:hover){.hlb-grid__item:hover .hlb-grid__over,.hlb-grid__item:focus-visible .hlb-grid__over{opacity:1}.hlb-grid__item:hover .hlb-grid__cap{opacity:0}}'
			. '@media (hover:none){.hlb-grid__over{display:none}}';
		// Card quick actions (call, text, WhatsApp, email, directions, website) and
		// detail icons follow the same icon and circle colours when set.
		if ( ! empty( $t['social'] ) ) {
			$css .= '.hlb .hlbc__action-ico,.hlb .hlbc__row-ico{color:var(--hlb-social)!important}';
		}
		if ( ! empty( $t['social_bg'] ) ) {
			$css .= '.hlb .hlbc__action-ico,.hlb .hlbc__row-ico{background:var(--hlb-social-bg)!important;border-color:var(--hlb-social-bg)!important}';
			if ( empty( $t['social'] ) && ! empty( $t['on_social_bg'] ) ) {
				$css .= '.hlb .hlbc__action-ico,.hlb .hlbc__row-ico{color:var(--hlb-on-social-bg)!important}';
			}
		}
		return $css . $extra;
	}
}
