<?php
/**
 * Front end: page takeover (standalone or inside the theme), shortcode, assets, SEO tags.
 */
defined( 'ABSPATH' ) || exit;

class LBBC_Front {

	protected static $settings = null;

	public static function init() {
		add_filter( 'template_include', array( __CLASS__, 'template' ), 99 );
		add_shortcode( 'lbbc_links', array( __CLASS__, 'shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'strip_theme_assets' ), 9999 );
		add_filter( 'the_content', array( __CLASS__, 'content' ), 12 );
		add_filter( 'pre_get_document_title', array( __CLASS__, 'title' ) );
		add_filter( 'wp_robots', array( __CLASS__, 'robots' ) );
		add_action( 'wp_head', array( __CLASS__, 'meta' ), 5 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
	}

	protected static function s() {
		if ( null === self::$settings ) {
			self::$settings = LBBC_Settings::get();
		}
		return self::$settings;
	}

	public static function is_link_page() {
		$s = self::s();
		return $s['page_id'] && is_singular( 'page' ) && (int) get_queried_object_id() === (int) $s['page_id'];
	}

	protected static function is_standalone() {
		$s = self::s();
		return self::is_link_page() && 'standalone' === $s['layout'];
	}

	public static function template( $tpl ) {
		if ( self::is_standalone() ) {
			// Standalone pages should not carry theme footer extras.
			remove_action( 'wp_footer', 'the_block_template_skip_link' );
			return LBBC_DIR . 'templates/standalone.php';
		}
		return $tpl;
	}

	public static function body_class( $c ) {
		if ( self::is_link_page() ) {
			$c[] = 'hlb-body';
		}
		return $c;
	}

	protected static function has_shortcode_here() {
		$post = get_post();
		return $post && has_shortcode( $post->post_content, 'lbbc_links' );
	}

	public static function enqueue() {
		if ( ! self::is_link_page() && ! self::has_shortcode_here() ) {
			return;
		}
		self::enqueue_assets();
	}

	protected static function enqueue_assets() {
		$s = self::s();
		LBBC_Theme::enqueue_base_css( 'hlb-frontend', 'frontend.css' );
		$t   = LBBC_Theme::resolve( $s['design'] );
		$css = LBBC_Theme::css( $t );
		wp_add_inline_style( 'hlb-frontend', $css );
		wp_enqueue_script( 'hlb-frontend', LBBC_URL . 'assets/js/frontend.js', array(), LBBC_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
		wp_localize_script( 'hlb-frontend', 'LBBC_FRONT', array(
			'rest'  => esc_url_raw( rest_url( LBBC_REST::NS . '/' ) ),
			'track' => ! empty( $s['advanced']['track'] ) && ! current_user_can( 'manage_options' ),
		) );
	}

	/** In standalone mode with a preset (not "match my theme"), keep theme CSS out of the way. */
	public static function strip_theme_assets() {
		if ( ! self::is_standalone() ) {
			return;
		}
		$s = self::s();
		if ( 'match' === $s['design']['preset'] ) {
			return;
		}
		$keep = array( 'hlb-frontend', 'admin-bar', 'dashicons' );
		$wp_styles = wp_styles();
		foreach ( (array) $wp_styles->queue as $handle ) {
			if ( ! in_array( $handle, $keep, true ) ) {
				wp_dequeue_style( $handle );
			}
		}
	}

	public static function shortcode() {
		if ( is_admin() ) {
			return '';
		}
		self::enqueue_assets();
		return LBBC_Render::body( self::s(), array( 'embedded' => true ) );
	}

	public static function content( $content ) {
		$s = self::s();
		if ( 'theme' === $s['layout'] && self::is_link_page() && in_the_loop() && is_main_query() ) {
			self::enqueue_assets();
			return LBBC_Render::body( $s, array( 'embedded' => true ) );
		}
		return $content;
	}

	/* ------------------------------------------------------------------ SEO */

	public static function title( $title ) {
		$s = self::s();
		if ( self::is_link_page() && '' !== $s['seo']['title'] ) {
			return $s['seo']['title'];
		}
		return $title;
	}

	public static function robots( $r ) {
		$s = self::s();
		if ( self::is_link_page() && ! empty( $s['seo']['noindex'] ) ) {
			$r['noindex']  = true;
			$r['nofollow'] = true;
			unset( $r['max-image-preview'] );
		}
		return $r;
	}

	public static function meta() {
		if ( ! self::is_link_page() ) {
			return;
		}
		$s     = self::s();
		$title = '' !== $s['seo']['title'] ? $s['seo']['title'] : wp_get_document_title();
		$desc  = '' !== $s['seo']['description'] ? $s['seo']['description'] : $s['profile']['bio'];
		$img   = $s['seo']['image'] ? wp_get_attachment_image_url( $s['seo']['image'], 'large' ) : ( $s['profile']['avatar'] ? wp_get_attachment_image_url( $s['profile']['avatar'], 'large' ) : '' );
		$url   = get_permalink( $s['page_id'] );
		$seo_plugin = defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' );
		if ( $seo_plugin ) {
			return; // Let the SEO plugin own the tags.
		}
		if ( $desc ) {
			echo '<meta name="description" content="' . esc_attr( wp_strip_all_tags( $desc ) ) . "\">\n";
		}
		echo '<meta property="og:type" content="profile">' . "\n";
		echo '<meta property="og:title" content="' . esc_attr( $title ) . "\">\n";
		if ( $desc ) {
			echo '<meta property="og:description" content="' . esc_attr( wp_strip_all_tags( $desc ) ) . "\">\n";
		}
		echo '<meta property="og:url" content="' . esc_url( $url ) . "\">\n";
		if ( $img ) {
			echo '<meta property="og:image" content="' . esc_url( $img ) . "\">\n";
			echo '<meta name="twitter:card" content="summary">' . "\n";
		}
		echo '<meta name="theme-color" content="' . esc_attr( preg_match( '/^#[0-9a-f]{3,8}$/i', LBBC_Theme::resolve( $s['design'] )['bg_fallback'] ) ? LBBC_Theme::resolve( $s['design'] )['bg_fallback'] : '#ffffff' ) . "\">\n";
	}
}
