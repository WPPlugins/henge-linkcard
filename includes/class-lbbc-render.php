<?php
/**
 * HTML output for the link page.
 */
defined( 'ABSPATH' ) || exit;

class LBBC_Render {

	protected static $index = 0;

	/** Is a block inside its schedule window? */
	public static function is_live( array $b ) {
		if ( isset( $b['enabled'] ) && empty( $b['enabled'] ) ) {
			return false;
		}
		$now = time();
		try {
			if ( ! empty( $b['schedule_from'] ) ) {
				$from = new DateTimeImmutable( $b['schedule_from'], wp_timezone() );
				if ( $now < $from->getTimestamp() ) {
					return false;
				}
			}
			if ( ! empty( $b['schedule_to'] ) ) {
				$to = new DateTimeImmutable( $b['schedule_to'], wp_timezone() );
				if ( $now > $to->getTimestamp() ) {
					return false;
				}
			}
		} catch ( Exception $e ) {
			return true;
		}
		return true;
	}

	/** Does the page have any scheduled blocks? Used to avoid long page caching surprises. */
	public static function has_schedule( array $s ) {
		foreach ( $s['blocks'] as $b ) {
			if ( ! empty( $b['schedule_from'] ) || ! empty( $b['schedule_to'] ) ) {
				return true;
			}
		}
		return false;
	}

	protected static function img( $id, $size = 'medium_large', $attrs = array() ) {
		$id = absint( $id );
		if ( ! $id ) {
			return '';
		}
		$attrs = array_merge( array( 'loading' => 'lazy', 'decoding' => 'async' ), $attrs );
		return wp_get_attachment_image( $id, $size, false, $attrs );
	}

	protected static function remote_img( $url, $alt = '', $class = '' ) {
		if ( ! $url ) {
			return '';
		}
		return '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy" decoding="async" referrerpolicy="no-referrer"' . ( $class ? ' class="' . esc_attr( $class ) . '"' : '' ) . '>';
	}

	protected static function link_attrs( $url, $new_tab = false, $rel = '', $id = '' ) {
		$a = ' href="' . esc_url( $url ) . '"';
		$r = array();
		if ( $new_tab ) {
			$a  .= ' target="_blank"';
			$r[] = 'noopener';
		}
		if ( 'sponsored' === $rel ) {
			$r[] = 'sponsored';
			$r[] = 'nofollow';
		} elseif ( 'nofollow' === $rel ) {
			$r[] = 'nofollow';
		}
		if ( $r ) {
			$a .= ' rel="' . esc_attr( implode( ' ', array_unique( $r ) ) ) . '"';
		}
		if ( $id ) {
			$a .= ' data-hlb-id="' . esc_attr( $id ) . '"';
		}
		return $a;
	}

	protected static function date_label( $ts ) {
		return $ts ? esc_html( wp_date( get_option( 'date_format' ), $ts ) ) : '';
	}

	/* ------------------------------------------------------------------ Body */

	public static function body( array $s, array $opts = array() ) {
		$opts = array_merge( array( 'preview' => false, 'embedded' => false ), $opts );
		self::$index = 0;
		$t = LBBC_Theme::resolve( $s['design'] );

		$classes = array(
			'hlb',
			'hlb-btn-' . $t['style'],
			'hlb-w-' . $t['width_key'],
			'hlb-preset-' . $t['preset'],
		);
		if ( $t['cover'] ) {
			$classes[] = 'has-cover';
		}
		if ( $t['grid_links'] ) {
			$classes[] = 'hlb-links-grid';
		}
		if ( $t['animate_in'] ) {
			$classes[] = 'hlb-animate';
		}
		if ( 'hard' === $s['design']['button_shadow'] || ( empty( $s['design']['button_shadow'] ) && 'pop' === $t['preset'] ) ) {
			$classes[] = 'hlb-hard';
		}
		$classes[] = 'hlb-social-' . $s['social_style'];
		if ( $opts['embedded'] ) {
			$classes[] = 'hlb--embedded';
		}

		$p    = $s['profile'];
		$name = '' !== $p['name'] ? $p['name'] : get_bloginfo( 'name' );

		$h  = '<div class="' . esc_attr( implode( ' ', $classes ) ) . '" data-hlb>';
		if ( $t['cover'] ) {
			$h .= '<div class="hlb__cover" aria-hidden="true"></div>';
		}
		$h .= '<main class="hlb__inner" id="hlb-main">';

		// Profile.
		$h .= '<header class="hlb__profile">';
		if ( $p['avatar'] ) {
			$h .= '<div class="hlb__avatar">' . self::img( $p['avatar'], 'medium', array( 'loading' => 'eager', 'alt' => $name ) ) . '</div>';
		}
		$h .= '<h1 class="hlb__name">' . esc_html( $name ) . '</h1>';
		if ( '' !== $p['handle'] ) {
			$h .= '<p class="hlb__handle">' . esc_html( $p['handle'] ) . '</p>';
		}
		if ( '' !== $p['bio'] ) {
			$h .= '<p class="hlb__bio">' . nl2br( esc_html( $p['bio'] ) ) . '</p>';
		}
		if ( 'top' === $s['socials_pos'] ) {
			$h .= self::socials( $s );
		}
		$h .= '</header>';

		// Blocks.
		$h .= '<div class="hlb__blocks">';
		foreach ( $s['blocks'] as $b ) {
			if ( ! self::is_live( $b ) ) {
				continue;
			}
			$out = self::block( $b, $s, $opts );
			if ( '' === $out ) {
				continue;
			}
			self::$index++;
			$h .= '<div class="hlb-block hlb-block--' . esc_attr( $b['type'] ) . '" style="--i:' . (int) self::$index . '">' . $out . '</div>';
		}
		$h .= '</div>';

		if ( 'bottom' === $s['socials_pos'] ) {
			$h .= '<div class="hlb__socials-bottom">' . self::socials( $s ) . '</div>';
		}

		// Footer.
		$a = $s['advanced'];
		if ( '' !== $a['footer_text'] || $a['credit'] ) {
			$h .= '<footer class="hlb__footer">';
			if ( '' !== $a['footer_text'] ) {
				$h .= '<p>' . esc_html( $a['footer_text'] ) . '</p>';
			}
			if ( $a['credit'] ) {
				$h .= '<p>' . esc_html__( 'Made with Henge Linkcard', 'henge-linkcard' ) . '</p>';
			}
			$h .= '</footer>';
		}
		$h .= '</main>';

		if ( ! $opts['preview'] && current_user_can( 'manage_options' ) ) {
			$h .= '<a class="hlb-edit" href="' . esc_url( admin_url( 'admin.php?page=henge-linkcard' ) ) . '">' . esc_html__( 'Edit this page', 'henge-linkcard' ) . '</a>';
		}
		$h .= '</div>';
		return $h;
	}

	/** Preview/standalone document without wp_head (used by the admin live preview). */
	public static function document( array $s ) {
		$t = LBBC_Theme::resolve( $s['design'] );
		list( $style_tags, $script_tags ) = LBBC_Theme::preview_assets( $t, LBBC_Theme::css( $t ), array( 'hlb-frontend' ), array() );
		$html  = '<!doctype html><html lang="' . esc_attr( get_bloginfo( 'language' ) ) . '"><head><meta charset="utf-8">';
		$html .= '<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">';
		$html .= $style_tags;
		$html .= '</head><body class="hlb-body hlb-is-preview">';
		$html .= self::body( $s, array( 'preview' => true ) );
		$html .= $script_tags;
		$html .= '</body></html>';
		return $html;
	}

	/* -------------------------------------------------------------- Socials */

	public static function socials( array $s ) {
		if ( 'hidden' === $s['socials_pos'] || empty( $s['socials'] ) ) {
			return '';
		}
		$nets = LBBC_Schema::networks();
		$h    = '<ul class="hlb-socials' . ( ! empty( $s['social_labels'] ) ? ' hlb-socials--labels' : '' ) . '" aria-label="' . esc_attr__( 'Social links', 'henge-linkcard' ) . '">';
		foreach ( $s['socials'] as $so ) {
			$label = isset( $nets[ $so['network'] ] ) ? $nets[ $so['network'] ] : $so['network'];
			$new   = ! preg_match( '/^(mailto|tel|sms):/', $so['url'] );
			$h    .= '<li><a class="hlb-social" aria-label="' . esc_attr( $label ) . '"' . self::link_attrs( $so['url'], $new, '', 's:' . $so['network'] ) . '>' . LBBC_Icons::svg( $so['network'], 'hlb-icon' ) . ( ! empty( $s['social_labels'] ) ? '<span class="hlb-social__label">' . esc_html( $label ) . '</span>' : '' ) . '</a></li>';
		}
		return $h . '</ul>';
	}

	/* --------------------------------------------------------------- Blocks */

	protected static function block( array $b, array $s, array $opts ) {
		$fn = 'block_' . $b['type'];
		if ( ! method_exists( __CLASS__, $fn ) ) {
			return '';
		}
		return self::$fn( $b, $s, $opts );
	}

	protected static function heading_html( $text ) {
		return '' !== $text ? '<h2 class="hlb-heading">' . esc_html( $text ) . '</h2>' : '';
	}

	protected static function block_heading( $b ) {
		if ( '' === $b['text'] ) {
			return '';
		}
		$h = '<h2 class="hlb-heading hlb-heading--big">' . esc_html( $b['text'] ) . '</h2>';
		if ( '' !== $b['subtext'] ) {
			$h .= '<p class="hlb-subtext">' . esc_html( $b['subtext'] ) . '</p>';
		}
		return $h;
	}

	protected static function block_text( $b ) {
		if ( '' === trim( $b['content'] ) ) {
			return '';
		}
		return '<div class="hlb-text hlb-text--' . esc_attr( $b['align'] ) . '">' . wpautop( wp_kses_post( $b['content'] ) ) . '</div>';
	}

	protected static function block_divider( $b ) {
		return '<hr class="hlb-divider hlb-divider--' . esc_attr( $b['style'] ) . '" aria-hidden="true">';
	}

	protected static function block_shortcode( $b ) {
		if ( '' === trim( $b['content'] ) ) {
			return '';
		}
		return '<div class="hlb-custom">' . do_shortcode( wp_kses_post( $b['content'] ) ) . '</div>';
	}

	protected static function block_link( $b ) {
		if ( '' === $b['title'] || '' === $b['url'] ) {
			return '';
		}
		$cls = array( 'hlb-btn' );
		if ( 'none' !== $b['animate'] ) {
			$cls[] = 'hlb-anim-' . $b['animate'];
		}
		$featured = ( 'featured' === $b['style'] && $b['image'] );
		if ( $featured ) {
			$cls[] = 'hlb-btn--featured';
		}
		$h = '<a class="' . esc_attr( implode( ' ', $cls ) ) . '"' . self::link_attrs( $b['url'], $b['new_tab'], $b['rel'], $b['id'] ) . '>';
		if ( $featured ) {
			$h .= '<span class="hlb-btn__media">' . self::img( $b['image'], 'large' ) . '</span>';
		} elseif ( $b['image'] ) {
			$h .= '<span class="hlb-btn__thumb">' . self::img( $b['image'], 'thumbnail', array( 'alt' => '' ) ) . '</span>';
		} elseif ( $b['icon'] ) {
			$h .= '<span class="hlb-btn__icon">' . LBBC_Icons::svg( $b['icon'] ) . '</span>';
		}
		$h .= '<span class="hlb-btn__text"><span class="hlb-btn__title">' . esc_html( $b['title'] ) . '</span>';
		if ( '' !== $b['subtitle'] ) {
			$h .= '<span class="hlb-btn__sub">' . esc_html( $b['subtitle'] ) . '</span>';
		}
		$h .= '</span>';
		if ( '' !== $b['badge'] ) {
			$h .= '<span class="hlb-badge">' . esc_html( $b['badge'] ) . '</span>';
		}
		return $h . '</a>';
	}

	protected static function block_image( $b ) {
		if ( ! $b['image'] ) {
			return '';
		}
		$img = self::img( $b['image'], 'large', array( 'alt' => $b['alt'] ) );
		if ( '' !== $b['url'] ) {
			$img = '<a class="hlb-imglink"' . self::link_attrs( $b['url'], $b['new_tab'], '', $b['id'] ) . '>' . $img . '</a>';
		}
		$h = '<figure class="hlb-figure">' . $img;
		if ( '' !== $b['caption'] ) {
			$h .= '<figcaption>' . esc_html( $b['caption'] ) . '</figcaption>';
		}
		return $h . '</figure>';
	}

	protected static function block_embed( $b ) {
		if ( '' === $b['url'] ) {
			return '';
		}
		$html = wp_oembed_get( $b['url'], array( 'width' => 560 ) );
		if ( ! $html ) {
			return current_user_can( 'manage_options' ) ? '<p class="hlb-notice">' . esc_html__( 'This URL could not be embedded.', 'henge-linkcard' ) . '</p>' : '';
		}
		$video = ( false !== stripos( $b['url'], 'youtu' ) || false !== stripos( $b['url'], 'vimeo' ) );
		return self::heading_html( $b['heading'] ) . '<div class="hlb-embed' . ( $video ? ' hlb-embed--video' : '' ) . '">' . wp_kses( $html, self::embed_allowed_html() ) . '</div>';
	}

	/**
	 * Tags and attributes an oEmbed response may contain.
	 *
	 * Video and audio providers return an iframe. Social post providers return a
	 * quote with links. Scripts are never allowed. Use the `lbbc_embed_allowed_html`
	 * filter to allow more.
	 *
	 * @return array
	 */
	public static function embed_allowed_html() {
		$global = array(
			'class'     => true,
			'id'        => true,
			'style'     => true,
			'title'     => true,
			'lang'      => true,
			'dir'       => true,
			'data-*'    => true,
			'aria-*'    => true,
		);
		$allowed = array(
			'iframe'     => array_merge( $global, array(
				'src'             => true,
				'width'           => true,
				'height'          => true,
				'frameborder'     => true,
				'allow'           => true,
				'allowfullscreen' => true,
				'loading'         => true,
				'scrolling'       => true,
				'referrerpolicy'  => true,
				'sandbox'         => true,
				'name'            => true,
			) ),
			'blockquote' => array_merge( $global, array( 'cite' => true ) ),
			'a'          => array_merge( $global, array( 'href' => true, 'target' => true, 'rel' => true ) ),
			'p'          => $global,
			'div'        => $global,
			'span'       => $global,
			'figure'     => $global,
			'figcaption' => $global,
			'img'        => array_merge( $global, array( 'src' => true, 'srcset' => true, 'sizes' => true, 'alt' => true, 'width' => true, 'height' => true, 'loading' => true ) ),
			'audio'      => array_merge( $global, array( 'src' => true, 'controls' => true, 'preload' => true ) ),
			'video'      => array_merge( $global, array( 'src' => true, 'controls' => true, 'preload' => true, 'poster' => true, 'width' => true, 'height' => true ) ),
			'source'     => array( 'src' => true, 'type' => true ),
			'em'         => array(),
			'strong'     => array(),
			'br'         => array(),
		);
		return apply_filters( 'lbbc_embed_allowed_html', $allowed );
	}

	/* Feed-like blocks ---------------------------------------------------- */

	protected static function render_items( array $items, array $b, $block_id ) {
		$layout = isset( $b['layout'] ) ? $b['layout'] : 'list';
		$img    = ! isset( $b['show_image'] ) || ! empty( $b['show_image'] );
		$date   = ! isset( $b['show_date'] ) || ! empty( $b['show_date'] );
		$exc    = ! empty( $b['show_excerpt'] );
		$h      = '';

		if ( 'grid' === $layout ) {
			$cols = isset( $b['grid_cols'] ) ? max( 2, min( 4, (int) $b['grid_cols'] ) ) : 3;
			$caps = ! empty( $b['grid_titles'] );
			$h   .= '<div class="hlb-grid hlb-grid--' . $cols . ( $caps ? ' hlb-grid--caps' : '' ) . '">';
			foreach ( $items as $it ) {
				if ( empty( $it['url'] ) ) {
					continue;
				}
				$h .= '<a class="hlb-grid__item"' . self::link_attrs( $it['url'], true, '', $block_id ) . ' aria-label="' . esc_attr( $it['title'] ) . '">';
				$h .= $it['image'] ? self::remote_img( $it['image'], $it['title'] ) : '<span class="hlb-grid__text">' . esc_html( wp_trim_words( $it['title'], 12 ) ) . '</span>';
				if ( $caps && $it['image'] ) {
					$h .= '<span class="hlb-grid__cap">' . esc_html( wp_trim_words( $it['title'], 10 ) ) . '</span>';
				}
				if ( $exc && $it['image'] && ! empty( $it['excerpt'] ) ) {
					$h .= '<span class="hlb-grid__over"><span class="hlb-grid__over-title">' . esc_html( wp_trim_words( $it['title'], 10 ) ) . '</span><span class="hlb-grid__over-text">' . esc_html( wp_trim_words( $it['excerpt'], 20 ) ) . '</span></span>';
				}
				$h .= '</a>';
			}
			return $h . '</div>';
		}

		if ( 'buttons' === $layout ) {
			foreach ( $items as $it ) {
				if ( empty( $it['url'] ) ) {
					continue;
				}
				$h .= '<a class="hlb-btn hlb-btn--feed"' . self::link_attrs( $it['url'], false, '', $block_id ) . '>';
				if ( $img && $it['image'] ) {
					$h .= '<span class="hlb-btn__thumb">' . self::remote_img( $it['image'], '' ) . '</span>';
				}
				$h .= '<span class="hlb-btn__text"><span class="hlb-btn__title">' . esc_html( $it['title'] ) . '</span>';
				if ( $date && $it['date'] ) {
					$h .= '<span class="hlb-btn__sub">' . self::date_label( $it['date'] ) . '</span>';
				}
				$h .= '</span></a>';
			}
			return $h;
		}

		$h .= '<ul class="hlb-list">';
		foreach ( $items as $it ) {
			if ( empty( $it['url'] ) ) {
				continue;
			}
			$h .= '<li><a class="hlb-item"' . self::link_attrs( $it['url'], false, '', $block_id ) . '>';
			if ( $img && $it['image'] ) {
				$h .= '<span class="hlb-item__img">' . self::remote_img( $it['image'], '' ) . '</span>';
			}
			$h .= '<span class="hlb-item__body"><span class="hlb-item__title">' . esc_html( $it['title'] ) . '</span>';
			if ( $date && $it['date'] ) {
				$h .= '<span class="hlb-item__meta">' . self::date_label( $it['date'] ) . '</span>';
			}
			if ( $exc && ! empty( $it['excerpt'] ) ) {
				$h .= '<span class="hlb-item__excerpt">' . esc_html( $it['excerpt'] ) . '</span>';
			}
			$h .= '</span></a></li>';
		}
		return $h . '</ul>';
	}

	protected static function feed_wrap( $b, $items, $error, $extra_button = '' ) {
		$notice = '';
		if ( $error && current_user_can( 'manage_options' ) ) {
			$notice = '<p class="hlb-notice">' . esc_html( $error ) . '</p>';
		}
		if ( ! $items ) {
			return $notice ? self::heading_html( $b['heading'] ) . $notice : '';
		}
		return self::heading_html( $b['heading'] ) . $notice . self::render_items( $items, $b, $b['id'] ) . $extra_button;
	}

	protected static function more_button( $label, $url, $id ) {
		if ( '' === $label || '' === $url ) {
			return '';
		}
		return '<a class="hlb-btn hlb-btn--more"' . self::link_attrs( $url, false, '', $id ) . '><span class="hlb-btn__text"><span class="hlb-btn__title">' . esc_html( $label ) . '</span></span></a>';
	}

	protected static function block_posts( $b ) {
		list( $items, $err ) = LBBC_Feeds::posts( $b );
		return self::feed_wrap( $b, $items, $err, self::more_button( $b['all_label'], $b['all_url'], $b['id'] ) );
	}

	protected static function block_feed( $b ) {
		list( $items, $err ) = LBBC_Feeds::feed( $b );
		return self::feed_wrap( $b, $items, $err, self::more_button( $b['all_label'], $b['all_url'], $b['id'] ) );
	}

	protected static function block_instagram( $b ) {
		list( $items, $err ) = LBBC_Feeds::instagram( $b );
		$b['show_date'] = 0;
		return self::feed_wrap( $b, $items, $err, self::more_button( $b['follow_label'], $b['follow_url'], $b['id'] ) );
	}

	protected static function block_facebook( $b ) {
		list( $items, $err ) = LBBC_Feeds::facebook( $b );
		return self::feed_wrap( $b, $items, $err, self::more_button( $b['follow_label'], $b['follow_url'], $b['id'] ) );
	}

	/* Newsletter ---------------------------------------------------------- */

	protected static function block_newsletter( $b ) {
		$ext = ( 'external' === $b['mode'] && '' !== $b['external_action'] );
		$h   = '<section class="hlb-card hlb-news">';
		$h  .= '' !== $b['heading'] ? '<h2 class="hlb-heading">' . esc_html( $b['heading'] ) . '</h2>' : '';
		$h  .= '' !== $b['text'] ? '<p class="hlb-news__text">' . esc_html( $b['text'] ) . '</p>' : '';
		$field = $ext && '' !== $b['external_field'] ? preg_replace( '/[^A-Za-z0-9_\[\]\-]/', '', $b['external_field'] ) : 'email';
		if ( $ext ) {
			$h .= '<form class="hlb-form" method="post" action="' . esc_url( $b['external_action'] ) . '" target="_blank" rel="noopener">';
		} else {
			$h .= '<form class="hlb-form" data-hlb-news data-block="' . esc_attr( $b['id'] ) . '" method="post" action="#">';
		}
		$h .= '<label class="screen-reader-text hlb-sr" for="hlb-e-' . esc_attr( $b['id'] ) . '">' . esc_html( $b['placeholder'] ) . '</label>';
		$h .= '<input class="hlb-input" id="hlb-e-' . esc_attr( $b['id'] ) . '" type="email" name="' . esc_attr( $field ) . '" placeholder="' . esc_attr( $b['placeholder'] ) . '" required autocomplete="email" inputmode="email">';
		if ( ! $ext ) {
			$h .= '<input class="hlb-hp" type="text" name="lbbc_website" tabindex="-1" autocomplete="off" aria-hidden="true">';
		}
		$h .= '<button class="hlb-btn hlb-btn--submit" type="submit"><span class="hlb-btn__text"><span class="hlb-btn__title">' . esc_html( $b['button'] ) . '</span></span></button>';
		$h .= '<p class="hlb-form__msg" role="status" aria-live="polite" data-ok="' . esc_attr( $b['success'] ) . '"></p>';
		$h .= '</form></section>';
		return $h;
	}
}
