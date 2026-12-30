<?php
/**
 * Privacy friendly counters: no cookies, no IPs, no personal data. Daily totals only.
 */
defined( 'ABSPATH' ) || exit;

class LBBC_Stats {

	const OPT  = 'lbbc_stats';
	const KEEP = 90; // days

	public static function get() {
		$s = get_option( self::OPT, array() );
		return wp_parse_args( is_array( $s ) ? $s : array(), array( 'v' => array(), 'vt' => 0, 'c' => array(), 'ct' => array() ) );
	}

	public static function is_bot() {
		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) ) : '';
		return ( '' === $ua || (bool) preg_match( '/bot|crawl|spider|preview|slurp|facebookexternalhit|headless|monitor/', $ua ) );
	}

	public static function record( $kind, $id ) {
		$s   = self::get();
		$day = wp_date( 'Y-m-d' );
		if ( 'view' === $kind ) {
			$s['v'][ $day ] = ( isset( $s['v'][ $day ] ) ? $s['v'][ $day ] : 0 ) + 1;
			$s['vt']++;
			$s['v'] = self::prune( $s['v'] );
		} else {
			if ( ! isset( $s['c'][ $id ] ) ) {
				$s['c'][ $id ] = array();
			}
			$s['c'][ $id ][ $day ] = ( isset( $s['c'][ $id ][ $day ] ) ? $s['c'][ $id ][ $day ] : 0 ) + 1;
			$s['c'][ $id ]         = self::prune( $s['c'][ $id ] );
			$s['ct'][ $id ]        = ( isset( $s['ct'][ $id ] ) ? $s['ct'][ $id ] : 0 ) + 1;
		}
		update_option( self::OPT, $s, false );
	}

	protected static function prune( array $days ) {
		if ( count( $days ) > self::KEEP + 5 ) {
			ksort( $days );
			$days = array_slice( $days, -self::KEEP, null, true );
		}
		return $days;
	}

	/** Shape the data for the admin chart. */
	public static function summary( array $settings ) {
		$s    = self::get();
		$days = array();
		for ( $i = 29; $i >= 0; $i-- ) {
			$d          = wp_date( 'Y-m-d', time() - $i * DAY_IN_SECONDS );
			$days[ $d ] = array( 'v' => isset( $s['v'][ $d ] ) ? (int) $s['v'][ $d ] : 0, 'c' => 0 );
		}
		$links = array();
		$nets  = LBBC_Schema::networks();
		$label = function ( $id ) use ( $settings, $nets ) {
			if ( 0 === strpos( $id, 's:' ) ) {
				$n = substr( $id, 2 );
				return array( isset( $nets[ $n ] ) ? $nets[ $n ] : $n, 'social' );
			}
			foreach ( $settings['blocks'] as $b ) {
				if ( $b['id'] === $id ) {
					$t = '';
					foreach ( array( 'title', 'heading', 'text', 'caption' ) as $k ) {
						if ( ! empty( $b[ $k ] ) ) {
							$t = $b[ $k ];
							break;
						}
					}
					return array( '' !== $t ? $t : $b['type'], $b['type'] );
				}
			}
			return array( $id, 'removed' );
		};
		$total30 = 0;
		foreach ( $s['c'] as $id => $perday ) {
			$n30 = 0;
			foreach ( $days as $d => $_ ) {
				if ( isset( $perday[ $d ] ) ) {
					$days[ $d ]['c'] += $perday[ $d ];
					$n30             += $perday[ $d ];
				}
			}
			list( $name, $type ) = $label( $id );
			$links[] = array( 'id' => $id, 'name' => $name, 'type' => $type, 'total' => isset( $s['ct'][ $id ] ) ? (int) $s['ct'][ $id ] : 0, 'last30' => $n30 );
			$total30 += $n30;
		}
		usort(
			$links,
			function ( $a, $b ) {
				return $b['last30'] <=> $a['last30'];
			}
		);
		$views30 = array_sum( wp_list_pluck( $days, 'v' ) );
		return array(
			'days'    => $days,
			'links'   => $links,
			'views30' => $views30,
			'clicks30' => $total30,
			'viewsAll' => (int) $s['vt'],
		);
	}
}
