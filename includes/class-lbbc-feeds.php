<?php
/**
 * Content sources: site posts, RSS/Atom (Substack, YouTube, Bluesky...), Instagram, Facebook.
 * Every remote source is cached and falls back to the last good copy if the remote fails.
 */
defined( 'ABSPATH' ) || exit;

class LBBC_Feeds {

	/** Run a loader through a fresh + stale cache. Returns array( items, error ). */
	protected static function cached( $key, $ttl, $loader ) {
		$k      = 'lbbc_' . md5( $key );
		$fresh  = get_transient( $k );
		if ( is_array( $fresh ) ) {
			return array( $fresh, '' );
		}
		$res = call_user_func( $loader );
		if ( is_wp_error( $res ) ) {
			$stale = get_option( 'lbbcs_' . md5( $key ) );
			return array( is_array( $stale ) ? $stale : array(), $res->get_error_message() );
		}
		set_transient( $k, $res, max( 60, (int) $ttl ) );
		update_option( 'lbbcs_' . md5( $key ), $res, false );
		return array( $res, '' );
	}

	protected static function ttl() {
		$s = LBBC_Settings::get();
		return (int) $s['advanced']['cache_minutes'] * MINUTE_IN_SECONDS;
	}

	public static function clear_cache() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- clears this plugin's own cached feed rows; the query has no user input.
		$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_hlb\_%' OR option_name LIKE '\_transient\_timeout\_hlb\_%' OR option_name LIKE 'hlbs\_%'" );
	}

	/* ---------------------------------------------------------------- Posts */

	public static function posts( array $b ) {
		$pt = isset( $b['post_type'] ) ? $b['post_type'] : 'post';
		if ( ! post_type_exists( $pt ) ) {
			return array( array(), '' );
		}
		$args = array(
			'post_type'           => $pt,
			'post_status'         => 'publish',
			'posts_per_page'      => max( 1, min( 12, (int) $b['count'] ) ),
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		);
		$s = LBBC_Settings::get();
		if ( $s['page_id'] ) {
			$args['post__not_in'] = array( (int) $s['page_id'] ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- one ID, hides the link page from its own list.
		}
		$cats = array_filter( array_map( 'sanitize_title', explode( ',', (string) $b['category'] ) ) );
		if ( $cats ) {
			if ( 'post' === $pt ) {
				$args['category_name'] = implode( ',', $cats );
			} elseif ( 'product' === $pt && taxonomy_exists( 'product_cat' ) ) {
				$args['tax_query'] = array( array( 'taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => $cats ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- optional category filter, result is cached, few posts.
			}
		}
		$q     = new WP_Query( $args );
		$items = array();
		foreach ( $q->posts as $p ) {
			$items[] = array(
				'title'   => get_the_title( $p ),
				'url'     => get_permalink( $p ),
				'image'   => (string) get_the_post_thumbnail_url( $p, 'medium_large' ),
				'date'    => (int) get_post_time( 'U', true, $p ),
				'excerpt' => wp_trim_words( wp_strip_all_tags( get_the_excerpt( $p ) ), 22 ),
			);
		}
		wp_reset_postdata();
		return array( $items, '' );
	}

	/* ------------------------------------------------------------------ RSS */

	public static function normalise_feed_url( $source, $raw ) {
		$raw = trim( (string) $raw );
		if ( '' === $raw ) {
			return '';
		}
		$with_scheme = function ( $u ) {
			return preg_match( '#^https?://#i', $u ) ? $u : 'https://' . ltrim( $u, '/' );
		};
		switch ( $source ) {
			case 'substack':
				if ( false === strpos( $raw, '.' ) ) {
					$raw = $raw . '.substack.com';
				}
				$u = $with_scheme( $raw );
				$parts = wp_parse_url( $u );
				if ( empty( $parts['host'] ) ) {
					return '';
				}
				if ( ! empty( $parts['path'] ) && false !== strpos( $parts['path'], '/feed' ) ) {
					return $u;
				}
				return $parts['scheme'] . '://' . $parts['host'] . '/feed';

			case 'youtube':
				if ( preg_match( '#feeds/videos\.xml#', $raw ) ) {
					$direct = $with_scheme( $raw );
					return self::is_youtube_url( $direct ) ? $direct : '';
				}
				if ( preg_match( '/^UC[\w-]{22}$/', $raw ) ) {
					return 'https://www.youtube.com/feeds/videos.xml?channel_id=' . $raw;
				}
				if ( preg_match( '/[?&]list=([\w-]+)/', $raw, $m ) ) {
					return 'https://www.youtube.com/feeds/videos.xml?playlist_id=' . $m[1];
				}
				if ( preg_match( '#/channel/(UC[\w-]{22})#', $raw, $m ) ) {
					return 'https://www.youtube.com/feeds/videos.xml?channel_id=' . $m[1];
				}
				if ( '@' === $raw[0] ) {
					$raw = 'youtube.com/' . $raw;
				}
				return self::resolve_youtube( $with_scheme( $raw ) );

			case 'bluesky':
				if ( preg_match( '#bsky\.app/profile/([^/?\s]+)#', $raw, $m ) ) {
					$h = $m[1];
				} else {
					$h = ltrim( $raw, '@' );
				}
				return 'https://bsky.app/profile/' . rawurlencode( $h ) . '/rss';

			case 'mastodon':
				if ( preg_match( '/^@?([\w.\-]+)@([\w.\-]+\.[a-z]{2,})$/i', $raw, $m ) ) {
					return 'https://' . $m[2] . '/@' . $m[1] . '.rss';
				}
				$u = $with_scheme( $raw );
				return ( '.rss' === substr( $u, -4 ) ) ? $u : rtrim( $u, '/' ) . '.rss';

			case 'medium':
				if ( '@' === $raw[0] || false === strpos( $raw, '.' ) ) {
					return 'https://medium.com/feed/' . ( '@' === $raw[0] ? $raw : '@' . $raw );
				}
				return $with_scheme( $raw );

			case 'wordpress': // phpcs:ignore WordPress.WP.CapitalPDangit.MisspelledInText -- internal source key, not displayed text.
				$u = rtrim( $with_scheme( $raw ), '/' );
				return preg_match( '#/feed/?$#', $u ) ? $u : $u . '/feed/';

			default:
				return $with_scheme( $raw );
		}
	}

	/**
	 * Hosts that a YouTube address may point at. Anything else is refused before a request is made.
	 *
	 * @return string[]
	 */
	protected static function youtube_hosts() {
		return array( 'youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be' );
	}

	/**
	 * True when the URL is plain http(s) on a YouTube host, with no credentials or custom port.
	 *
	 * @param string $url URL to test.
	 * @return bool
	 */
	protected static function is_youtube_url( $url ) {
		$parts = wp_parse_url( $url );
		if ( empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
			return false;
		}
		if ( ! in_array( strtolower( $parts['scheme'] ), array( 'http', 'https' ), true ) ) {
			return false;
		}
		if ( isset( $parts['user'] ) || isset( $parts['pass'] ) || ! empty( $parts['port'] ) ) {
			return false;
		}
		return in_array( strtolower( $parts['host'] ), self::youtube_hosts(), true );
	}

	protected static function resolve_youtube( $url ) {
		if ( ! self::is_youtube_url( $url ) ) {
			return '';
		}
		$key = 'lbbc_yt_' . md5( $url );
		$hit = get_transient( $key );
		if ( $hit ) {
			return $hit;
		}
		// The safe request function refuses private, loopback and reserved addresses, including after redirects.
		$res = wp_safe_remote_get(
			$url,
			array(
				'timeout'             => 8,
				'redirection'         => 3,
				'limit_response_size' => 1048576,
				'user-agent'          => 'Mozilla/5.0 (compatible; HengeLinkcard)',
			)
		);
		if ( is_wp_error( $res ) ) {
			return '';
		}
		$body = wp_remote_retrieve_body( $res );
		if ( preg_match( '#feeds/videos\.xml\?channel_id=(UC[\w-]{22})#', $body, $m ) || preg_match( '#"(?:externalId|channelId)":"(UC[\w-]{22})"#', $body, $m ) ) {
			$feed = 'https://www.youtube.com/feeds/videos.xml?channel_id=' . $m[1];
			set_transient( $key, $feed, 30 * DAY_IN_SECONDS );
			return $feed;
		}
		return '';
	}

	protected static function item_image( $item ) {
		$thumb = $item->get_thumbnail();
		if ( is_array( $thumb ) && ! empty( $thumb['url'] ) ) {
			return esc_url_raw( $thumb['url'] );
		}
		$enc = $item->get_enclosure();
		if ( $enc ) {
			$t = $enc->get_thumbnail();
			if ( $t ) {
				return esc_url_raw( $t );
			}
			$type = (string) $enc->get_type();
			$link = $enc->get_link();
			if ( $link && ( 0 === strpos( $type, 'image/' ) || preg_match( '/\.(jpe?g|png|webp|gif)(\?|$)/i', $link ) ) ) {
				return esc_url_raw( $link );
			}
		}
		$html = $item->get_content();
		if ( $html && preg_match( '/<img[^>]+src=["\']([^"\']+)["\']/i', $html, $m ) ) {
			return esc_url_raw( html_entity_decode( $m[1] ) );
		}
		return '';
	}

	public static function feed( array $b ) {
		$url = self::normalise_feed_url( $b['source'], $b['url'] );
		if ( '' === $url ) {
			return array( array(), __( 'Feed address is missing or could not be worked out.', 'henge-linkcard' ) );
		}
		$count = max( 1, min( 12, (int) $b['count'] ) );
		return self::cached(
			'feed|' . $url . '|' . $count,
			self::ttl(),
			function () use ( $url, $count ) {
				$lifetime = function () {
					return 300;
				};
				add_filter( 'wp_feed_cache_transient_lifetime', $lifetime );
				$feed = fetch_feed( $url );
				remove_filter( 'wp_feed_cache_transient_lifetime', $lifetime );
				if ( is_wp_error( $feed ) ) {
					return $feed;
				}
				$items = array();
				foreach ( $feed->get_items( 0, $count ) as $it ) {
					$title = wp_strip_all_tags( html_entity_decode( (string) $it->get_title(), ENT_QUOTES, 'UTF-8' ) );
					$items[] = array(
						'title'   => $title,
						'url'     => esc_url_raw( (string) $it->get_permalink() ),
						'image'   => self::item_image( $it ),
						'date'    => (int) $it->get_date( 'U' ),
						'excerpt' => wp_trim_words( wp_strip_all_tags( html_entity_decode( (string) $it->get_description(), ENT_QUOTES, 'UTF-8' ) ), 22 ),
					);
				}
				if ( ! $items ) {
					return new WP_Error( 'lbbc_empty', __( 'The feed loaded but contained no items.', 'henge-linkcard' ) );
				}
				return $items;
			}
		);
	}

	/* ------------------------------------------------------------ Instagram */

	public static function instagram( array $b ) {
		if ( empty( $b['token'] ) ) {
			return array( array(), __( 'Add an Instagram access token.', 'henge-linkcard' ) );
		}
		$count = max( 1, min( 12, (int) $b['count'] ) );
		$token = $b['token'];
		return self::cached(
			'ig|' . md5( $token ) . '|' . $count,
			min( self::ttl(), 3 * HOUR_IN_SECONDS ), // Media URLs expire, so keep this short.
			function () use ( $token, $count ) {
				$url = add_query_arg(
					array(
						'fields'       => 'id,caption,media_type,media_url,thumbnail_url,permalink,timestamp',
						'limit'        => $count,
						'access_token' => $token,
					),
					'https://graph.instagram.com/me/media'
				);
				$res = wp_safe_remote_get( $url, array( 'timeout' => 10 ) );
				if ( is_wp_error( $res ) ) {
					return $res;
				}
				$data = json_decode( wp_remote_retrieve_body( $res ), true );
				if ( ! empty( $data['error']['message'] ) ) {
					return new WP_Error( 'lbbc_ig', 'Instagram: ' . sanitize_text_field( $data['error']['message'] ) );
				}
				if ( empty( $data['data'] ) || ! is_array( $data['data'] ) ) {
					return new WP_Error( 'lbbc_ig', __( 'Instagram returned no posts.', 'henge-linkcard' ) );
				}
				$items = array();
				foreach ( $data['data'] as $m ) {
					$img = ( isset( $m['media_type'] ) && 'VIDEO' === $m['media_type'] && ! empty( $m['thumbnail_url'] ) ) ? $m['thumbnail_url'] : ( isset( $m['media_url'] ) ? $m['media_url'] : '' );
					$items[] = array(
						'title'   => isset( $m['caption'] ) ? wp_trim_words( sanitize_text_field( $m['caption'] ), 14 ) : __( 'Instagram post', 'henge-linkcard' ),
						'url'     => isset( $m['permalink'] ) ? esc_url_raw( $m['permalink'] ) : '',
						'image'   => esc_url_raw( $img ),
						'date'    => isset( $m['timestamp'] ) ? (int) strtotime( $m['timestamp'] ) : 0,
						'excerpt' => '',
					);
				}
				return $items;
			}
		);
	}

	/** Weekly cron: keep long-lived Instagram tokens alive (they last 60 days). */
	public static function refresh_tokens() {
		$s = LBBC_Settings::get();
		$changed = false;
		foreach ( $s['blocks'] as $i => $b ) {
			if ( 'instagram' !== $b['type'] || empty( $b['token'] ) ) {
				continue;
			}
			$res = wp_safe_remote_get(
				add_query_arg(
					array(
						'grant_type'   => 'ig_refresh_token',
						'access_token' => $b['token'],
					),
					'https://graph.instagram.com/refresh_access_token'
				),
				array( 'timeout' => 10 )
			);
			if ( is_wp_error( $res ) ) {
				continue;
			}
			$data = json_decode( wp_remote_retrieve_body( $res ), true );
			if ( ! empty( $data['access_token'] ) && $data['access_token'] !== $b['token'] ) {
				$s['blocks'][ $i ]['token'] = preg_replace( '/[^A-Za-z0-9_\-\.\|]/', '', $data['access_token'] );
				$changed = true;
			}
		}
		if ( $changed ) {
			update_option( LBBC_Settings::OPT, $s, false );
		}
	}

	/* ------------------------------------------------------------- Facebook */

	public static function facebook( array $b ) {
		if ( empty( $b['token'] ) || empty( $b['page_id'] ) ) {
			return array( array(), __( 'Add a Facebook Page ID and access token.', 'henge-linkcard' ) );
		}
		$count = max( 1, min( 12, (int) $b['count'] ) );
		$pid   = preg_replace( '/[^0-9A-Za-z.\-_]/', '', $b['page_id'] );
		$token = $b['token'];
		return self::cached(
			'fb|' . $pid . '|' . md5( $token ) . '|' . $count,
			min( self::ttl(), 3 * HOUR_IN_SECONDS ),
			function () use ( $pid, $token, $count ) {
				$url = add_query_arg(
					array(
						'fields'       => 'message,permalink_url,full_picture,created_time',
						'limit'        => $count,
						'access_token' => $token,
					),
					'https://graph.facebook.com/' . rawurlencode( $pid ) . '/posts'
				);
				$res = wp_safe_remote_get( $url, array( 'timeout' => 10 ) );
				if ( is_wp_error( $res ) ) {
					return $res;
				}
				$data = json_decode( wp_remote_retrieve_body( $res ), true );
				if ( ! empty( $data['error']['message'] ) ) {
					return new WP_Error( 'lbbc_fb', 'Facebook: ' . sanitize_text_field( $data['error']['message'] ) );
				}
				if ( empty( $data['data'] ) ) {
					return new WP_Error( 'lbbc_fb', __( 'Facebook returned no posts.', 'henge-linkcard' ) );
				}
				$items = array();
				foreach ( $data['data'] as $m ) {
					$items[] = array(
						'title'   => isset( $m['message'] ) ? wp_trim_words( sanitize_text_field( $m['message'] ), 16 ) : __( 'Facebook post', 'henge-linkcard' ),
						'url'     => isset( $m['permalink_url'] ) ? esc_url_raw( $m['permalink_url'] ) : '',
						'image'   => isset( $m['full_picture'] ) ? esc_url_raw( $m['full_picture'] ) : '',
						'date'    => isset( $m['created_time'] ) ? (int) strtotime( $m['created_time'] ) : 0,
						'excerpt' => '',
					);
				}
				return $items;
			}
		);
	}
}
