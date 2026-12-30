<?php
/**
 * Inline SVG icons: brand marks (Simple Icons, CC0) and UI icons (Lucide, ISC).
 */
defined( 'ABSPATH' ) || exit;

class LBBC_Icons {

	protected static $data = null;

	public static function all() {
		if ( null === self::$data ) {
			self::$data = include LBBC_DIR . 'includes/icons-data.php';
		}
		return self::$data;
	}

	public static function exists( $key ) {
		$a = self::all();
		return isset( $a['brand'][ $key ] ) || isset( $a['ui'][ $key ] );
	}

	/** Return an inline SVG string (decorative, aria-hidden). */
	public static function svg( $key, $class = 'hlb-icon' ) {
		$a = self::all();
		if ( isset( $a['brand'][ $key ] ) ) {
			return '<svg class="' . esc_attr( $class ) . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="currentColor"><path d="' . esc_attr( $a['brand'][ $key ]['p'] ) . '"/></svg>';
		}
		if ( isset( $a['ui'][ $key ] ) ) {
			// Markup comes from the bundled data file, not user input.
			return '<svg class="' . esc_attr( $class ) . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $a['ui'][ $key ]['s'] . '</svg>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		return '';
	}

	/** Icon list for the admin picker. */
	public static function for_admin() {
		$a   = self::all();
		$out = array( 'brand' => array(), 'ui' => array() );
		foreach ( $a['brand'] as $k => $v ) {
			$out['brand'][ $k ] = array( 'l' => $v['l'], 'p' => $v['p'] );
		}
		foreach ( $a['ui'] as $k => $v ) {
			$out['ui'][ $k ] = array( 'l' => $v['l'], 's' => $v['s'] );
		}
		return $out;
	}
}
