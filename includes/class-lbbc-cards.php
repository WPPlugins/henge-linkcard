<?php
/**
 * Digital business cards: storage, sanitising, vCard, routing, rendering, stats, REST.
 */
defined( 'ABSPATH' ) || exit;

class LBBC_Cards {

	const OPT       = 'lbbc_cards';
	const STATS_OPT = 'lbbc_card_stats';
	const MAX       = 50;

	protected static $current = null;

	/* ------------------------------------------------------------- Bootstrap */

	public static function base() {
		return sanitize_title( apply_filters( 'lbbc_card_base', 'card' ) );
	}

	public static function init() {
		add_action( 'init', array( __CLASS__, 'add_rules' ) );
		add_action( 'init', array( __CLASS__, 'maybe_flush' ), 99 );
		add_filter( 'query_vars', array( __CLASS__, 'query_vars' ) );
		add_action( 'parse_request', array( __CLASS__, 'fallback_route' ), 1 );
		add_action( 'template_redirect', array( __CLASS__, 'dispatch' ), 1 );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_shortcode( 'lbbc_card', array( __CLASS__, 'shortcode' ) );
	}

	public static function add_rules() {
		$b = self::base();
		add_rewrite_rule( '^' . $b . '/([^/]+)/?$', 'index.php?lbbc_card=$matches[1]', 'top' );
		add_rewrite_rule( '^' . $b . '/([^/]+)/contact\.vcf/?$', 'index.php?lbbc_card=$matches[1]&lbbc_vcf=1', 'top' );
	}

	/**
	 * Belt and braces: if the card URL was not matched by a rewrite rule (rules
	 * not flushed yet, a caching layer, a host that serves stale rules), match
	 * the path ourselves so the card still loads.
	 */
	public static function fallback_route( $wp ) {
		if ( ! empty( $wp->query_vars['lbbc_card'] ) ) {
			return;
		}
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$path = rawurldecode( (string) wp_parse_url( $uri, PHP_URL_PATH ) );
		$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		if ( $home && 0 === strpos( $path, $home ) ) {
			$path = substr( $path, strlen( $home ) );
		}
		$path = trim( $path, '/' );
		if ( 0 === strpos( $path, 'index.php/' ) ) {
			$path = substr( $path, 10 );
		}
		if ( preg_match( '#^' . preg_quote( self::base(), '#' ) . '/([^/]+?)(/contact\.vcf)?$#', $path, $m ) ) {
			$wp->query_vars = array( 'lbbc_card' => sanitize_title( $m[1] ) );
			if ( ! empty( $m[2] ) ) {
				$wp->query_vars['lbbc_vcf'] = '1';
			}
			$wp->matched_rule = '';
		}
	}

	public static function maybe_flush() {
		if ( get_option( 'lbbc_rewrite_ver' ) !== LBBC_VERSION . '|' . self::base() ) {
			flush_rewrite_rules( false );
			update_option( 'lbbc_rewrite_ver', LBBC_VERSION . '|' . self::base(), false );
		}
	}

	public static function query_vars( $v ) {
		$v[] = 'lbbc_card';
		$v[] = 'lbbc_vcf';
		return $v;
	}

	/* --------------------------------------------------------------- Storage */

	public static function all() {
		$c = get_option( self::OPT, array() );
		return is_array( $c ) ? array_map( array( __CLASS__, 'with_defaults' ), $c ) : array();
	}

	public static function find( $slug ) {
		foreach ( self::all() as $c ) {
			if ( $c['slug'] === $slug ) {
				return $c;
			}
		}
		return null;
	}

	public static function url( $slug, $src = '' ) {
		$base = get_option( 'permalink_structure' )
			? home_url( '/' . self::base() . '/' . rawurlencode( $slug ) . '/' )
			: add_query_arg( 'lbbc_card', rawurlencode( $slug ), home_url( '/' ) );
		return $src ? add_query_arg( 's', $src, $base ) : $base;
	}

	public static function vcf_url( $slug ) {
		return add_query_arg( 'vcf', '1', self::url( $slug ) );
	}

	public static function defaults() {
		return array(
			'id'            => '',
			'enabled'       => 1,
			'slug'          => '',
			'first_name'    => '',
			'last_name'     => '',
			'job_title'     => '',
			'company'       => '',
			'tagline'       => '',
			'photo'         => 0,
			'logo'          => 0,
			'phones'        => array(),
			'emails'        => array(),
			'websites'      => array(),
			'street'        => '',
			'city'          => '',
			'region'        => '',
			'postcode'      => '',
			'country'       => '',
			'birthday'      => '',
			'note'          => '',
			'socials'       => array(),
			'buttons'       => array(),
			'design'        => LBBC_Settings::design_defaults(),
			'show_qr'       => 1,
			'show_share'    => 1,
			'show_details'  => 1,
			'vcard_socials' => 1,
			'noindex'       => 1,
			'save_label'    => '',
			'footer'        => '',
			'save_pos'      => 'bottom',
			'buttons_pos'   => 'bottom',
			'social_style'  => 'circle',
			'social_labels' => 0,
			'qr_style'      => 'rounded',
			'qr_color'      => 'auto',
			'qr_custom'     => '',
			'qr_logo'       => 'auto',
		);
	}

	public static function with_defaults( array $c ) {
		$d = self::defaults();
		$c = array_merge( $d, $c );
		$c['design'] = array_merge( $d['design'], (array) $c['design'] );
		return $c;
	}

	public static function phone_labels() {
		return array( 'mobile' => __( 'Mobile', 'henge-linkcard' ), 'work' => __( 'Work', 'henge-linkcard' ), 'home' => __( 'Home', 'henge-linkcard' ), 'other' => __( 'Other', 'henge-linkcard' ) );
	}

	public static function email_labels() {
		return array( 'work' => __( 'Work', 'henge-linkcard' ), 'home' => __( 'Home', 'henge-linkcard' ), 'other' => __( 'Other', 'henge-linkcard' ) );
	}

	protected static function t( $v, $max = 200 ) {
		return mb_substr( sanitize_text_field( is_scalar( $v ) ? (string) $v : '' ), 0, $max );
	}

	/** Accept "example.com" as well as full URLs. */
	protected static function web( $v ) {
		$v = is_scalar( $v ) ? trim( (string) $v ) : '';
		if ( '' === $v ) {
			return '';
		}
		if ( ! preg_match( '#^[a-z][a-z0-9+.\-]*:#i', $v ) && false !== strpos( $v, '.' ) && false === strpos( $v, ' ' ) ) {
			$v = 'https://' . $v;
		}
		return LBBC_Schema::clean_url( $v );
	}

	public static function sanitize_card( $raw, array $taken ) {
		if ( ! is_array( $raw ) ) {
			return null;
		}
		$c = self::defaults();
		$c['id']      = ! empty( $raw['id'] ) ? preg_replace( '/[^a-z0-9_]/i', '', (string) $raw['id'] ) : '';
		$c['id']      = $c['id'] ? $c['id'] : 'c_' . wp_generate_password( 8, false, false );
		$c['enabled'] = ( array_key_exists( 'enabled', $raw ) && empty( $raw['enabled'] ) ) ? 0 : 1;
		foreach ( array( 'first_name', 'last_name', 'job_title', 'company', 'street', 'city', 'region', 'postcode', 'country', 'save_label', 'footer' ) as $k ) {
			$c[ $k ] = self::t( isset( $raw[ $k ] ) ? $raw[ $k ] : '', 160 );
		}
		$c['tagline'] = mb_substr( sanitize_textarea_field( isset( $raw['tagline'] ) ? (string) $raw['tagline'] : '' ), 0, 400 );
		$c['note']    = mb_substr( sanitize_textarea_field( isset( $raw['note'] ) ? (string) $raw['note'] : '' ), 0, 600 );
		$c['photo']   = isset( $raw['photo'] ) ? absint( $raw['photo'] ) : 0;
		$c['logo']    = isset( $raw['logo'] ) ? absint( $raw['logo'] ) : 0;
		$bd           = isset( $raw['birthday'] ) ? (string) $raw['birthday'] : '';
		$c['birthday'] = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $bd ) ? $bd : '';

		$pl = self::phone_labels();
		foreach ( array_slice( (array) ( isset( $raw['phones'] ) ? $raw['phones'] : array() ), 0, 8 ) as $p ) {
			$num = isset( $p['number'] ) ? preg_replace( '/[^0-9+()\-. #*]/', '', (string) $p['number'] ) : '';
			$num = trim( $num );
			if ( strlen( preg_replace( '/\D/', '', $num ) ) >= 5 ) {
				$lab = isset( $p['label'] ) && isset( $pl[ $p['label'] ] ) ? $p['label'] : 'mobile';
				$c['phones'][] = array( 'label' => $lab, 'number' => $num );
			}
		}
		$el = self::email_labels();
		foreach ( array_slice( (array) ( isset( $raw['emails'] ) ? $raw['emails'] : array() ), 0, 6 ) as $e ) {
			$addr = isset( $e['address'] ) ? sanitize_email( (string) $e['address'] ) : '';
			if ( is_email( $addr ) ) {
				$lab = isset( $e['label'] ) && isset( $el[ $e['label'] ] ) ? $e['label'] : 'work';
				$c['emails'][] = array( 'label' => $lab, 'address' => $addr );
			}
		}
		foreach ( array_slice( (array) ( isset( $raw['websites'] ) ? $raw['websites'] : array() ), 0, 6 ) as $w ) {
			$u = self::web( isset( $w['url'] ) ? $w['url'] : '' );
			if ( $u ) {
				$c['websites'][] = array( 'label' => self::t( isset( $w['label'] ) ? $w['label'] : '', 60 ), 'url' => $u );
			}
		}
		$nets = LBBC_Schema::networks();
		foreach ( array_slice( (array) ( isset( $raw['socials'] ) ? $raw['socials'] : array() ), 0, 20 ) as $s ) {
			$n = isset( $s['network'] ) ? sanitize_key( $s['network'] ) : '';
			$u = self::web( isset( $s['url'] ) ? $s['url'] : '' );
			if ( isset( $nets[ $n ] ) && $u ) {
				$c['socials'][] = array( 'network' => $n, 'url' => $u );
			}
		}
		$has_cta = false;
		foreach ( array_slice( (array) ( isset( $raw['buttons'] ) ? $raw['buttons'] : array() ), 0, 12 ) as $b ) {
			$u = self::web( isset( $b['url'] ) ? $b['url'] : '' );
			$t = self::t( isset( $b['title'] ) ? $b['title'] : '', 120 );
			if ( $u && '' !== $t ) {
				$ic = isset( $b['icon'] ) ? sanitize_key( $b['icon'] ) : '';
				$is_cta = ! empty( $b['cta'] ) && '0' !== (string) $b['cta'];
				if ( $is_cta && $has_cta ) {
					$is_cta = false;
				}
				$has_cta        = $has_cta || $is_cta;
				$c['buttons'][] = array( 'title' => $t, 'url' => $u, 'icon' => LBBC_Icons::exists( $ic ) ? $ic : '', 'cta' => $is_cta ? 1 : 0 );
			}
		}
		$c['social_labels'] = ( ! empty( $raw['social_labels'] ) && '0' !== (string) $raw['social_labels'] ) ? 1 : 0;
		foreach ( array( 'show_qr', 'show_share', 'show_details', 'vcard_socials', 'noindex' ) as $k ) {
			$c[ $k ] = ( array_key_exists( $k, $raw ) && empty( $raw[ $k ] ) ) ? 0 : 1;
		}
		$enum = array(
			'save_pos'     => array( 'top', 'bottom' ),
			'buttons_pos'  => array( 'top', 'bottom' ),
			'social_style' => array( 'plain', 'circle', 'outline' ),
			'qr_style'     => array( 'square', 'rounded', 'dots' ),
			'qr_color'     => array( 'auto', 'text', 'dark', 'custom' ),
			'qr_logo'      => array( 'auto', 'logo', 'photo', 'none' ),
		);
		$def = self::defaults();
		foreach ( $enum as $k => $allowed ) {
			$v         = isset( $raw[ $k ] ) ? (string) $raw[ $k ] : $def[ $k ];
			$c[ $k ] = in_array( $v, $allowed, true ) ? $v : $def[ $k ];
		}
		$qc            = isset( $raw['qr_custom'] ) ? sanitize_hex_color( (string) $raw['qr_custom'] ) : '';
		$c['qr_custom'] = $qc ? $qc : '';
		$c['design'] = LBBC_Settings::sanitize_design( isset( $raw['design'] ) && is_array( $raw['design'] ) ? $raw['design'] : array() );

		// Unique slug.
		$slug = isset( $raw['slug'] ) ? sanitize_title( (string) $raw['slug'] ) : '';
		if ( '' === $slug ) {
			$slug = sanitize_title( trim( $c['first_name'] . ' ' . $c['last_name'] ) );
		}
		if ( '' === $slug ) {
			$slug = 'card';
		}
		$base = $slug;
		$i    = 2;
		while ( in_array( $slug, $taken, true ) ) {
			$slug = $base . '-' . $i++;
		}
		$c['slug'] = $slug;
		return $c;
	}

	public static function save_all( $list ) {
		$out   = array();
		$taken = array();
		foreach ( array_slice( is_array( $list ) ? $list : array(), 0, self::MAX ) as $raw ) {
			$c = self::sanitize_card( $raw, $taken );
			if ( $c ) {
				$out[]   = $c;
				$taken[] = $c['slug'];
			}
		}
		update_option( self::OPT, $out, false );
		return $out;
	}

	public static function full_name( array $c ) {
		return trim( $c['first_name'] . ' ' . $c['last_name'] );
	}

	public static function media_map( array $cards ) {
		$ids = array();
		foreach ( $cards as $c ) {
			$ids[] = $c['photo'];
			$ids[] = $c['logo'];
			$ids[] = $c['design']['header_image'];
			$ids[] = $c['design']['bg_image'];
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

	public static function urls_map( array $cards ) {
		$m = array();
		foreach ( $cards as $c ) {
			$m[ $c['slug'] ] = array(
				'page' => self::url( $c['slug'] ),
				'qr'   => self::url( $c['slug'], 'qr' ),
				'nfc'  => self::url( $c['slug'], 'nfc' ),
				'vcf'  => self::vcf_url( $c['slug'] ),
				'show' => add_query_arg( 'show', 'qr', self::url( $c['slug'] ) ),
				'qrcfg' => self::qr_config( $c ),
			);
		}
		return $m;
	}

	/* ----------------------------------------------------------------- vCard */

	protected static function esc( $s ) {
		return str_replace( array( '\\', ';', ',', "\r\n", "\n", "\r" ), array( '\\\\', '\;', '\,', '\n', '\n', '\n' ), (string) $s );
	}

	protected static function fold( $line ) {
		if ( strlen( $line ) <= 75 ) {
			return $line;
		}
		$out   = array();
		$first = true;
		while ( '' !== $line ) {
			$len   = $first ? 75 : 74;
			$chunk = mb_strcut( $line, 0, $len, 'UTF-8' );
			if ( '' === $chunk ) {
				break;
			}
			$out[] = ( $first ? '' : ' ' ) . $chunk;
			$line  = substr( $line, strlen( $chunk ) );
			$first = false;
		}
		return implode( "\r\n", $out );
	}

	protected static function photo_b64( $id ) {
		$id = absint( $id );
		if ( ! $id ) {
			return '';
		}
		$k   = 'lbbc_ph_' . $id . '_' . (int) get_post_modified_time( 'U', true, $id );
		$hit = get_transient( $k );
		if ( is_string( $hit ) ) {
			return $hit;
		}
		$file = get_attached_file( $id );
		$b64  = '';
		if ( $file && file_exists( $file ) ) {
			$ed = wp_get_image_editor( $file );
			if ( ! is_wp_error( $ed ) ) {
				$ed->resize( 320, 320, true );
				$ed->set_quality( 80 );
				if ( ! function_exists( 'wp_tempnam' ) ) {
					require_once ABSPATH . 'wp-admin/includes/file.php';
				}
				$tmp = wp_tempnam( 'lbbcph' ) . '.jpg';
				$res = $ed->save( $tmp, 'image/jpeg' );
				if ( ! is_wp_error( $res ) && ! empty( $res['path'] ) && file_exists( $res['path'] ) ) {
					// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- vCard PHOTO needs base64 of a local temp image the editor just wrote, not remote data or code.
					$b64 = base64_encode( (string) file_get_contents( $res['path'] ) );
					wp_delete_file( $res['path'] );
				}
				wp_delete_file( $tmp );
				wp_delete_file( substr( $tmp, 0, -4 ) );
			}
		}
		set_transient( $k, $b64, DAY_IN_SECONDS );
		return $b64;
	}

	public static function vcard( array $c ) {
		$name = self::full_name( $c );
		$L    = array( 'BEGIN:VCARD', 'VERSION:3.0' );
		$L[]  = 'N:' . self::esc( $c['last_name'] ) . ';' . self::esc( $c['first_name'] ) . ';;;';
		$L[]  = 'FN:' . self::esc( '' !== $name ? $name : $c['company'] );
		if ( '' !== $c['company'] ) {
			$L[] = 'ORG:' . self::esc( $c['company'] );
		}
		if ( '' !== $c['job_title'] ) {
			$L[] = 'TITLE:' . self::esc( $c['job_title'] );
		}
		$photo = self::photo_b64( $c['photo'] );
		if ( $photo ) {
			$L[] = 'PHOTO;ENCODING=b;TYPE=JPEG:' . $photo;
		}
		$types = array( 'mobile' => 'CELL', 'work' => 'WORK,VOICE', 'home' => 'HOME,VOICE', 'other' => 'VOICE' );
		foreach ( $c['phones'] as $p ) {
			$L[] = 'TEL;TYPE=' . $types[ $p['label'] ] . ':' . preg_replace( '/[\r\n]+/', ' ', $p['number'] );
		}
		foreach ( $c['emails'] as $e ) {
			$L[] = 'EMAIL;TYPE=INTERNET,' . strtoupper( $e['label'] ) . ':' . preg_replace( '/[\r\n]+/', '', $e['address'] );
		}
		$n = 0;
		foreach ( $c['websites'] as $w ) {
			if ( '' !== $w['label'] ) {
				$n++;
				$L[] = 'item' . $n . '.URL:' . str_replace( array( "\r", "\n" ), '', $w['url'] );
				$L[] = 'item' . $n . '.X-ABLabel:' . self::esc( $w['label'] );
			} else {
				$L[] = 'URL:' . str_replace( array( "\r", "\n" ), '', $w['url'] );
			}
		}
		if ( ! empty( $c['vcard_socials'] ) ) {
			$nets = LBBC_Schema::networks();
			foreach ( $c['socials'] as $s ) {
				if ( preg_match( '#^(mailto|tel|sms):#', $s['url'] ) ) {
					continue;
				}
				$n++;
				$L[] = 'item' . $n . '.URL:' . str_replace( array( "\r", "\n" ), '', $s['url'] );
				$L[] = 'item' . $n . '.X-ABLabel:' . self::esc( isset( $nets[ $s['network'] ] ) ? $nets[ $s['network'] ] : $s['network'] );
			}
		}
		if ( $c['street'] . $c['city'] . $c['postcode'] . $c['country'] . $c['region'] !== '' ) {
			$L[] = 'ADR;TYPE=WORK:;;' . self::esc( $c['street'] ) . ';' . self::esc( $c['city'] ) . ';' . self::esc( $c['region'] ) . ';' . self::esc( $c['postcode'] ) . ';' . self::esc( $c['country'] );
		}
		if ( '' !== $c['birthday'] ) {
			$L[] = 'BDAY:' . $c['birthday'];
		}
		$note = trim( $c['note'] );
		if ( '' !== $note ) {
			$L[] = 'NOTE:' . self::esc( $note );
		}
		$h   = md5( $c['id'] . wp_salt() );
		$L[] = 'UID:urn:uuid:' . substr( $h, 0, 8 ) . '-' . substr( $h, 8, 4 ) . '-' . substr( $h, 12, 4 ) . '-' . substr( $h, 16, 4 ) . '-' . substr( $h, 20, 12 );
		$L[] = 'REV:' . gmdate( 'Ymd\THis\Z' );
		$L[] = 'END:VCARD';
		return implode( "\r\n", array_map( array( __CLASS__, 'fold' ), $L ) ) . "\r\n";
	}

	/* --------------------------------------------------------------- Routing */

	protected static function is_apple() {
		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		return (bool) preg_match( '/iPhone|iPad|iPod|Macintosh/i', $ua );
	}

	public static function dispatch() {
		$slug = get_query_var( 'lbbc_card' );
		if ( ! $slug ) {
			return;
		}
		$c = self::find( sanitize_title( $slug ) );
		global $wp_query;
		if ( ! $c || empty( $c['enabled'] ) ) {
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
			return;
		}
		$wp_query->is_404 = false;
		status_header( 200 );

		if ( get_query_var( 'lbbc_vcf' ) || isset( $_GET['vcf'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public, read-only download; nothing is changed.
			if ( ! LBBC_Stats::is_bot() ) {
				self::record( $c['slug'], 'save', '' );
			}
			$file = sanitize_file_name( self::full_name( $c ) ? self::full_name( $c ) : $c['slug'] ) . '.vcf';
			nocache_headers();
			header( 'Content-Type: text/vcard; charset=utf-8' );
			// Apple devices show the "Add Contact" sheet for inline vCards; others download the file.
			header( 'Content-Disposition: ' . ( self::is_apple() ? 'inline' : 'attachment' ) . '; filename="' . $file . '"' );
			echo self::vcard( $c ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- text/vcard download, not HTML; every value is escaped for vCard inside vcard().
			exit;
		}

		self::$current = $c;
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'strip' ), 9999 );
		add_filter( 'pre_get_document_title', array( __CLASS__, 'title' ) );
		add_filter( 'body_class', function ( $cl ) {
			$cl[] = 'hlb-body';
			return $cl;
		} );
		add_filter( 'wp_robots', function ( $r ) {
			if ( ! empty( self::$current['noindex'] ) ) {
				$r['noindex']  = true;
				$r['nofollow'] = true;
			}
			return $r;
		} );
		add_action( 'wp_head', array( __CLASS__, 'meta' ), 5 );
		include LBBC_DIR . 'templates/card.php';
		exit;
	}

	public static function current() {
		return self::$current;
	}

	public static function title() {
		$c = self::$current;
		$n = self::full_name( $c );
		return trim( $n . ( $c['company'] ? ' · ' . $c['company'] : '' ) );
	}

	public static function meta() {
		$c = self::$current;
		$d = $c['tagline'] ? $c['tagline'] : trim( $c['job_title'] . ' ' . $c['company'] );
		if ( $d ) {
			echo '<meta name="description" content="' . esc_attr( wp_strip_all_tags( $d ) ) . "\">\n";
			echo '<meta property="og:description" content="' . esc_attr( wp_strip_all_tags( $d ) ) . "\">\n";
		}
		echo '<meta property="og:type" content="profile">' . "\n";
		echo '<meta property="og:title" content="' . esc_attr( self::title() ) . "\">\n";
		echo '<meta property="og:url" content="' . esc_url( self::url( $c['slug'] ) ) . "\">\n";
		if ( $c['photo'] ) {
			echo '<meta property="og:image" content="' . esc_url( (string) wp_get_attachment_image_url( $c['photo'], 'large' ) ) . "\">\n";
		}
		$bg = LBBC_Theme::resolve( $c['design'] )['bg_fallback'];
		echo '<meta name="theme-color" content="' . esc_attr( preg_match( '/^#[0-9a-f]{3,8}$/i', $bg ) ? $bg : '#ffffff' ) . "\">\n";
	}

	public static function enqueue() {
		$c = self::$current;
		if ( ! $c ) {
			return;
		}
		self::enqueue_assets( $c );
	}

	protected static function enqueue_assets( array $c ) {
		LBBC_Theme::enqueue_base_css( 'hlb-frontend', 'frontend.css' );
		LBBC_Theme::enqueue_base_css( 'hlb-card', 'card.css', array( 'hlb-frontend' ) );
		wp_add_inline_style( 'hlb-card', LBBC_Theme::css( LBBC_Theme::resolve( $c['design'] ) ) );
		wp_enqueue_script( 'hlb-qr', LBBC_URL . 'assets/js/qr.js', array(), LBBC_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
		wp_enqueue_script( 'hlb-qr-style', LBBC_URL . 'assets/js/qr-style.js', array( 'hlb-qr' ), LBBC_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
		wp_enqueue_script( 'hlb-card', LBBC_URL . 'assets/js/card.js', array( 'hlb-qr', 'hlb-qr-style' ), LBBC_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}

	public static function strip() {
		$c = self::$current;
		if ( ! $c || 'match' === $c['design']['preset'] ) {
			return;
		}
		$keep = array( 'hlb-frontend', 'hlb-card', 'admin-bar', 'dashicons' );
		foreach ( (array) wp_styles()->queue as $h ) {
			if ( ! in_array( $h, $keep, true ) ) {
				wp_dequeue_style( $h );
			}
		}
	}

	public static function shortcode( $atts ) {
		$a = shortcode_atts( array( 'slug' => '' ), $atts );
		$c = self::find( sanitize_title( $a['slug'] ) );
		if ( ! $c || empty( $c['enabled'] ) ) {
			return '';
		}
		self::enqueue_assets( $c );
		return self::body( $c, array( 'embedded' => true ) );
	}

	/* ------------------------------------------------------------- Rendering */

	protected static function ic( $k ) {
		return LBBC_Icons::svg( $k, 'hlb-icon' );
	}

	protected static function map_url( array $c ) {
		$q = trim( implode( ', ', array_filter( array( $c['company'], $c['street'], $c['city'], $c['postcode'], $c['country'] ) ) ) );
		return $q ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $q ) : '';
	}

	public static function body( array $c, array $opts = array() ) {
		$opts = array_merge( array( 'preview' => false, 'embedded' => false ), $opts );
		$t    = LBBC_Theme::resolve( $c['design'] );
		$name = self::full_name( $c );
		$cls  = array( 'hlb', 'hlbc', 'hlb-btn-' . $t['style'], 'hlb-w-narrow', 'hlb-preset-' . $t['preset'], 'hlb-social-' . $c['social_style'] );
		if ( $t['cover'] ) {
			$cls[] = 'has-cover';
		}
		if ( $t['animate_in'] ) {
			$cls[] = 'hlb-animate';
		}
		if ( 'hard' === $c['design']['button_shadow'] || ( empty( $c['design']['button_shadow'] ) && 'pop' === $t['preset'] ) ) {
			$cls[] = 'hlb-hard';
		}
		if ( $opts['embedded'] ) {
			$cls[] = 'hlb--embedded';
		}
		$vcf = self::vcf_url( $c['slug'] );
		$h   = '<div class="' . esc_attr( implode( ' ', $cls ) ) . '" data-hlb data-hlbc data-slug="' . esc_attr( $c['slug'] ) . '" data-url="' . esc_url( self::url( $c['slug'] ) ) . '" data-name="' . esc_attr( $name ) . '" data-rest="' . esc_url( rest_url( LBBC_REST::NS . '/' ) ) . '" data-track="' . ( ( $opts['preview'] || current_user_can( 'manage_options' ) ) ? '0' : '1' ) . '" data-preview="' . ( $opts['preview'] ? '1' : '0' ) . '" data-qr="' . esc_attr( wp_json_encode( self::qr_config( $c ) ) ) . '">';
		if ( $t['cover'] ) {
			$h .= '<div class="hlb__cover" aria-hidden="true"></div>';
		}
		$h .= '<main class="hlb__inner" id="hlb-main">';

		// Identity.
		$h .= '<header class="hlb__profile">';
		if ( $c['photo'] ) {
			$h .= '<div class="hlb__avatar">' . wp_get_attachment_image( $c['photo'], 'medium', false, array( 'alt' => $name, 'loading' => 'eager' ) ) . '</div>';
		}
		$h .= '<h1 class="hlb__name">' . esc_html( $name ) . '</h1>';
		$role = trim( $c['job_title'] . ( $c['job_title'] && $c['company'] ? ' · ' : '' ) . $c['company'] );
		if ( '' !== $role ) {
			$h .= '<p class="hlbc__role">' . esc_html( $role ) . '</p>';
		}
		if ( $c['logo'] ) {
			$h .= '<div class="hlbc__logo">' . wp_get_attachment_image( $c['logo'], 'medium', false, array( 'alt' => $c['company'] ) ) . '</div>';
		}
		if ( '' !== $c['tagline'] ) {
			$h .= '<p class="hlb__bio">' . nl2br( esc_html( $c['tagline'] ) ) . '</p>';
		}
		$h .= '</header>';

		$h .= '<div class="hlb__blocks hlbc__blocks">';

		// Save contact (placed top or bottom below).
		$label = '' !== $c['save_label'] ? $c['save_label'] : __( 'Save contact', 'henge-linkcard' );
		$save  = '<div class="hlb-block hlbc__save-wrap" style="--i:1"><a class="hlb-btn hlbc-save" href="' . esc_url( $vcf ) . '" data-hlbc-save' . ( '' !== $c['save_label'] ? ' data-custom="1"' : '' ) . '>' . LBBC_Icons::svg( 'user-plus', 'hlb-icon hlbc-save__ico' ) . '<span class="hlb-btn__text"><span class="hlb-btn__title" data-hlbc-label>' . esc_html( $label ) . '</span></span></a><p class="hlbc__hint" data-hlbc-hint hidden></p></div>';

		// Buttons.
		$btns = '';
		$cta  = '';
		foreach ( $c['buttons'] as $b ) {
			$is_cta = ! empty( $b['cta'] ) && '' === $cta;
			$one    = '<a class="hlb-btn' . ( $is_cta ? ' hlbc-cta' : '' ) . '" href="' . esc_url( $b['url'], array( 'http', 'https', 'tel', 'sms', 'mailto' ) ) . '"' . ( preg_match( '/^https?:/', $b['url'] ) ? ' target="_blank" rel="noopener"' : '' ) . '>' . ( $b['icon'] ? '<span class="hlb-btn__icon">' . LBBC_Icons::svg( $b['icon'] ) . '</span>' : '' ) . '<span class="hlb-btn__text"><span class="hlb-btn__title">' . esc_html( $b['title'] ) . '</span></span></a>';
			if ( $is_cta ) {
				$cta = '<div class="hlb-block hlbc__cta-wrap" style="--i:2">' . $one . '</div>';
			} else {
				$btns .= $one;
			}
		}
		if ( 'top' === $c['save_pos'] ) {
			$h .= $save;
		}
		if ( 'top' === $c['buttons_pos'] ) {
			$h .= $btns;
		}

		// Quick actions.
		$act = array();
		if ( ! empty( $c['phones'][0] ) ) {
			$act[] = array( 'phone', __( 'Call', 'henge-linkcard' ), 'tel:' . preg_replace( '/[^0-9+]/', '', $c['phones'][0]['number'] ) );
		}
		$mob = null;
		foreach ( $c['phones'] as $p ) {
			if ( 'mobile' === $p['label'] ) {
				$mob = $p;
				break;
			}
		}
		if ( $mob ) {
			$digits = preg_replace( '/[^0-9+]/', '', $mob['number'] );
			$act[]  = array( 'message-square', __( 'Text', 'henge-linkcard' ), 'sms:' . $digits );
			if ( 0 === strpos( $digits, '+' ) ) {
				$act[] = array( 'whatsapp', 'WhatsApp', 'https://wa.me/' . ltrim( $digits, '+' ), true );
			}
		}
		if ( ! empty( $c['emails'][0] ) ) {
			$act[] = array( 'mail', __( 'Email', 'henge-linkcard' ), 'mailto:' . $c['emails'][0]['address'] );
		}
		$map = self::map_url( $c );
		if ( $map && $c['street'] . $c['city'] . $c['postcode'] !== '' ) {
			$act[] = array( 'navigation', __( 'Directions', 'henge-linkcard' ), $map, true );
		}
		if ( ! empty( $c['websites'][0] ) && count( $act ) < 6 ) {
			$act[] = array( 'globe', __( 'Website', 'henge-linkcard' ), $c['websites'][0]['url'], true );
		}
		if ( $act ) {
			$h .= '<ul class="hlbc__actions" style="--i:2">';
			foreach ( array_slice( $act, 0, 6 ) as $a ) {
				$h .= '<li><a class="hlbc__action" href="' . esc_url( $a[2], array( 'http', 'https', 'tel', 'sms', 'mailto' ) ) . '"' . ( ! empty( $a[3] ) ? ' target="_blank" rel="noopener"' : '' ) . '><span class="hlbc__action-ico">' . self::ic( $a[0] ) . '</span><span>' . esc_html( $a[1] ) . '</span></a></li>';
			}
			$h .= '</ul>';
		}

		// Featured button (CTA): under the icons, above the contact info.
		$h .= $cta;

		// Detail rows.
		if ( ! empty( $c['show_details'] ) ) {
			$rows = '';
			$pl   = self::phone_labels();
			foreach ( $c['phones'] as $p ) {
				$rows .= self::row( 'phone', $pl[ $p['label'] ], $p['number'], 'tel:' . preg_replace( '/[^0-9+]/', '', $p['number'] ) );
			}
			$el = self::email_labels();
			foreach ( $c['emails'] as $e ) {
				$rows .= self::row( 'mail', $el[ $e['label'] ], $e['address'], 'mailto:' . $e['address'] );
			}
			foreach ( $c['websites'] as $w ) {
				$disp  = preg_replace( '#^https?://(www\.)?#', '', rtrim( $w['url'], '/' ) );
				$rows .= self::row( 'globe', '' !== $w['label'] ? $w['label'] : __( 'Website', 'henge-linkcard' ), $disp, $w['url'], true );
			}
			$addr = implode( "\n", array_filter( array( $c['street'], trim( $c['city'] . ' ' . $c['postcode'] ), implode( ', ', array_filter( array( $c['region'], $c['country'] ) ) ) ) ) );
			if ( '' !== trim( $addr ) ) {
				$rows .= self::row( 'map-pin', __( 'Address', 'henge-linkcard' ), $addr, $map, true );
			}
			if ( $rows ) {
				$h .= '<ul class="hlb-card hlbc__details" style="--i:3">' . $rows . '</ul>';
			}
		}

		// Socials.
		if ( $c['socials'] ) {
			$nets = LBBC_Schema::networks();
			$h   .= '<ul class="hlb-socials hlbc__socials' . ( ! empty( $c['social_labels'] ) ? ' hlb-socials--labels' : '' ) . '" aria-label="' . esc_attr__( 'Social links', 'henge-linkcard' ) . '">';
			foreach ( $c['socials'] as $s ) {
				$new = ! preg_match( '/^(mailto|tel|sms):/', $s['url'] );
				$h  .= '<li><a class="hlb-social" aria-label="' . esc_attr( isset( $nets[ $s['network'] ] ) ? $nets[ $s['network'] ] : $s['network'] ) . '" href="' . esc_url( $s['url'], array( 'http', 'https', 'mailto', 'tel', 'sms' ) ) . '"' . ( $new ? ' target="_blank" rel="noopener"' : '' ) . '>' . LBBC_Icons::svg( $s['network'], 'hlb-icon' ) . ( ! empty( $c['social_labels'] ) ? '<span class="hlb-social__label">' . esc_html( isset( $nets[ $s['network'] ] ) ? $nets[ $s['network'] ] : $s['network'] ) . '</span>' : '' ) . '</a></li>';
			}
			$h .= '</ul>';
		}

		if ( 'bottom' === $c['buttons_pos'] ) {
			$h .= $btns;
		}
		if ( 'bottom' === $c['save_pos'] ) {
			$h .= $save;
		}

		// Tools.
		$tools = '';
		if ( ! empty( $c['show_share'] ) ) {
			$tools .= '<button type="button" class="hlbc__tool" data-hlbc-share>' . self::ic( 'share-2' ) . '<span>' . esc_html__( 'Share', 'henge-linkcard' ) . '</span></button>';
		}
		if ( ! empty( $c['show_qr'] ) ) {
			$tools .= '<button type="button" class="hlbc__tool" data-hlbc-qr>' . self::ic( 'qr-code' ) . '<span>' . esc_html__( 'QR code', 'henge-linkcard' ) . '</span></button>';
		}
		if ( $tools ) {
			$h .= '<div class="hlbc__tools">' . $tools . '</div>';
		}
		$h .= '</div>';

		if ( '' !== $c['footer'] ) {
			$h .= '<footer class="hlb__footer"><p>' . esc_html( $c['footer'] ) . '</p></footer>';
		}
		$h .= '</main>';

		if ( ! empty( $c['show_qr'] ) ) {
			$h .= '<dialog class="hlbc-dialog" data-hlbc-dialog aria-label="' . esc_attr__( 'QR code', 'henge-linkcard' ) . '"><div class="hlbc-dialog__in"><div class="hlbc-dialog__qr" data-hlbc-qrbox></div><p class="hlbc-dialog__name">' . esc_html( $name ) . '</p><p class="hlbc-dialog__hint">' . esc_html__( 'Scan with a phone camera to open this card.', 'henge-linkcard' ) . '</p><button type="button" class="hlbc__tool hlbc-dialog__close" data-hlbc-close>' . esc_html__( 'Close', 'henge-linkcard' ) . '</button></div></dialog>';
		}
		$h .= '<div class="hlbc-toast" data-hlbc-toast role="status" aria-live="polite"></div>';
		if ( ! $opts['preview'] && current_user_can( 'manage_options' ) ) {
			$h .= '<a class="hlb-edit" href="' . esc_url( admin_url( 'admin.php?page=henge-linkcard-cards' ) ) . '">' . esc_html__( 'Edit this card', 'henge-linkcard' ) . '</a>';
		}
		return $h . '</div>';
	}

	protected static function row( $icon, $label, $value, $href, $new = false ) {
		$inner = '<span class="hlbc__row-ico">' . self::ic( $icon ) . '</span><span class="hlbc__row-text"><small>' . esc_html( $label ) . '</small><span>' . nl2br( esc_html( $value ) ) . '</span></span>';
		if ( $href ) {
			return '<li><a class="hlbc__row" href="' . esc_url( $href, array( 'http', 'https', 'tel', 'sms', 'mailto' ) ) . '"' . ( $new ? ' target="_blank" rel="noopener"' : '' ) . '>' . $inner . '</a></li>';
		}
		return '<li><div class="hlbc__row">' . $inner . '</div></li>';
	}

	/** Palette and logo for the branded QR code. Always returns hex colours. */
	public static function qr_config( array $c ) {
		$t   = LBBC_Theme::resolve( $c['design'] );
		$fg  = '#111111';
		$pick = $c['qr_color'];
		if ( 'custom' === $pick && $c['qr_custom'] ) {
			$fg = $c['qr_custom'];
		} elseif ( 'text' === $pick ) {
			$fg = LBBC_Theme::to_hex( $t['text'], '#111111' );
		} elseif ( 'auto' === $pick ) {
			$fg = LBBC_Theme::to_hex( $t['accent'], '' );
			if ( '' === $fg ) {
				$fg = LBBC_Theme::to_hex( $t['text'], '#111111' );
			}
		}
		// A code needs to be clearly darker than its white backing.
		if ( LBBC_Theme::lum( $fg ) > 0.42 ) {
			$alt = LBBC_Theme::to_hex( $t['text'], '#111111' );
			$fg  = LBBC_Theme::lum( $alt ) <= 0.42 ? $alt : '#111111';
		}
		$logo  = '';
		$shape = 'square';
		$mode  = $c['qr_logo'];
		if ( 'logo' === $mode || 'auto' === $mode ) {
			if ( $c['logo'] ) {
				$logo = wp_get_attachment_image_url( (int) $c['logo'], 'medium' );
			}
		}
		if ( ! $logo && ( 'photo' === $mode || 'auto' === $mode ) && $c['photo'] ) {
			$logo  = wp_get_attachment_image_url( (int) $c['photo'], 'medium' );
			$shape = 'circle';
		}
		return array(
			'fg'        => $fg,
			'bg'        => '#ffffff',
			'dots'      => $c['qr_style'],
			'logo'      => $logo ? $logo : '',
			'logoShape' => $shape,
		);
	}

	/** Full document for the admin live preview. */
	public static function document( array $c ) {
		$t = LBBC_Theme::resolve( $c['design'] );
		list( $style_tags, $script_tags ) = LBBC_Theme::preview_assets( $t, LBBC_Theme::css( $t ), array( 'hlb-frontend', 'hlb-card' ), array( 'hlb-card' ) );
		$h  = '<!doctype html><html lang="' . esc_attr( get_bloginfo( 'language' ) ) . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">' . $style_tags;
		$h .= '</head><body class="hlb-body hlb-is-preview">';
		$h .= self::body( $c, array( 'preview' => true ) );
		$h .= $script_tags;
		$h .= '</body></html>';
		return $h;
	}

	/* ----------------------------------------------------------------- Stats */

	public static function stats_all() {
		$s = get_option( self::STATS_OPT, array() );
		return is_array( $s ) ? $s : array();
	}

	public static function record( $slug, $kind, $src ) {
		$all = self::stats_all();
		if ( ! isset( $all[ $slug ] ) ) {
			$all[ $slug ] = array( 'v' => 0, 's' => 0, 'src' => array(), 'd' => array() );
		}
		$day = wp_date( 'Y-m-d' );
		if ( ! isset( $all[ $slug ]['d'][ $day ] ) ) {
			$all[ $slug ]['d'][ $day ] = array( 'v' => 0, 's' => 0 );
		}
		if ( 'view' === $kind ) {
			$src = in_array( $src, array( 'qr', 'nfc' ), true ) ? $src : 'link';
			$all[ $slug ]['v']++;
			$all[ $slug ]['d'][ $day ]['v']++;
			$all[ $slug ]['src'][ $src ] = ( isset( $all[ $slug ]['src'][ $src ] ) ? $all[ $slug ]['src'][ $src ] : 0 ) + 1;
		} else {
			$all[ $slug ]['s']++;
			$all[ $slug ]['d'][ $day ]['s']++;
		}
		if ( count( $all[ $slug ]['d'] ) > 95 ) {
			ksort( $all[ $slug ]['d'] );
			$all[ $slug ]['d'] = array_slice( $all[ $slug ]['d'], -90, null, true );
		}
		update_option( self::STATS_OPT, $all, false );
	}

	public static function stats_for( $slug ) {
		$all  = self::stats_all();
		$s    = isset( $all[ $slug ] ) ? $all[ $slug ] : array( 'v' => 0, 's' => 0, 'src' => array(), 'd' => array() );
		$days = array();
		for ( $i = 29; $i >= 0; $i-- ) {
			$d          = wp_date( 'Y-m-d', time() - $i * DAY_IN_SECONDS );
			$days[ $d ] = isset( $s['d'][ $d ] ) ? $s['d'][ $d ] : array( 'v' => 0, 's' => 0 );
		}
		return array(
			'views'  => (int) $s['v'],
			'saves'  => (int) $s['s'],
			'src'    => array( 'qr' => (int) ( isset( $s['src']['qr'] ) ? $s['src']['qr'] : 0 ), 'nfc' => (int) ( isset( $s['src']['nfc'] ) ? $s['src']['nfc'] : 0 ), 'link' => (int) ( isset( $s['src']['link'] ) ? $s['src']['link'] : 0 ) ),
			'days'   => $days,
			'views30' => array_sum( wp_list_pluck( $days, 'v' ) ),
			'saves30' => array_sum( wp_list_pluck( $days, 's' ) ),
		);
	}

	/* ------------------------------------------------------------------ REST */

	public static function routes() {
		register_rest_route( LBBC_REST::NS, '/cards', array( array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'rest_save' ), 'permission_callback' => array( 'LBBC_REST', 'can_manage' ) ) ) );
		register_rest_route( LBBC_REST::NS, '/card-preview', array( array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'rest_preview' ), 'permission_callback' => array( 'LBBC_REST', 'can_manage' ) ) ) );
		register_rest_route( LBBC_REST::NS, '/card-stats', array( array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'rest_stats' ), 'permission_callback' => array( 'LBBC_REST', 'can_manage' ) ) ) );
		// Public by design: anonymous visitors record a card view or tap.
		register_rest_route( LBBC_REST::NS, '/card-hit', array( array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'rest_hit' ), 'permission_callback' => '__return_true' ) ) );
	}

	protected static function bootstrap( array $cards ) {
		return array(
			'cards' => $cards,
			'media' => (object) self::media_map( $cards ),
			'urls'  => (object) self::urls_map( $cards ),
		);
	}

	public static function rest_save( $req ) {
		$p = $req->get_json_params();
		return rest_ensure_response( self::bootstrap( self::save_all( isset( $p['cards'] ) ? $p['cards'] : array() ) ) );
	}

	public static function rest_preview( $req ) {
		$p = $req->get_json_params();
		$c = self::sanitize_card( isset( $p['card'] ) ? $p['card'] : array(), array() );
		if ( ! $c ) {
			return new WP_Error( 'lbbc_bad', 'Bad card', array( 'status' => 400 ) );
		}
		return rest_ensure_response( array( 'html' => self::document( $c ) ) );
	}

	public static function rest_stats( $req ) {
		return rest_ensure_response( self::stats_for( sanitize_title( (string) $req->get_param( 'slug' ) ) ) );
	}

	public static function rest_hit( $req ) {
		$p    = $req->get_json_params();
		$slug = isset( $p['slug'] ) ? sanitize_title( $p['slug'] ) : '';
		if ( $slug && ! LBBC_Stats::is_bot() && self::find( $slug ) && isset( $p['kind'] ) && 'view' === $p['kind'] ) {
			self::record( $slug, 'view', isset( $p['src'] ) ? sanitize_key( $p['src'] ) : '' );
		}
		return rest_ensure_response( array( 'ok' => true ) );
	}
}
