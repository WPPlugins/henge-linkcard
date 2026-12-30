<?php
/**
 * Field schema: block types, design options, social networks.
 * The same schema drives the admin UI (rendered by JS), sanitising and defaults.
 */
defined( 'ABSPATH' ) || exit;

class LBBC_Schema {

	/** Turn assoc array into ordered [value,label] pairs (JSON safe ordering). */
	public static function opts( array $a ) {
		$o = array();
		foreach ( $a as $v => $l ) {
			$o[] = array( (string) $v, $l );
		}
		return $o;
	}

	public static function f( $key, $type, $label, $default = '', $extra = array() ) {
		return array_merge(
			array(
				'key'     => $key,
				'type'    => $type,
				'label'   => $label,
				'default' => $default,
			),
			$extra
		);
	}

	public static function layout_options() {
		return self::opts(
			array(
				'buttons' => __( 'Buttons', 'henge-linkcard' ),
				'list'    => __( 'List with thumbnails', 'henge-linkcard' ),
				'grid'    => __( 'Image grid', 'henge-linkcard' ),
			)
		);
	}

	protected static function display_fields( $layout = 'list' ) {
		$not_grid = array( 'show_if' => array( 'layout', array( 'list', 'buttons' ) ) );
		$grid     = array( 'show_if' => array( 'layout', array( 'grid' ) ) );
		return array(
			self::f( 'layout', 'select', __( 'Layout', 'henge-linkcard' ), $layout, array( 'options' => self::layout_options() ) ),
			self::f( 'count', 'number', __( 'How many items', 'henge-linkcard' ), 5, array( 'min' => 1, 'max' => 12 ) ),
			self::f( 'grid_cols', 'select', __( 'Grid columns', 'henge-linkcard' ), '3', array_merge( $grid, array( 'options' => self::opts( array( '2' => '2', '3' => '3', '4' => '4' ) ) ) ) ),
			self::f( 'grid_titles', 'checkbox', __( 'Show titles on the images', 'henge-linkcard' ), 0, $grid ),
			self::f( 'show_image', 'checkbox', __( 'Show images', 'henge-linkcard' ), 1, $not_grid ),
			self::f( 'show_date', 'checkbox', __( 'Show dates', 'henge-linkcard' ), 1, $not_grid ),
			self::f(
				'show_excerpt',
				'checkbox',
				__( 'Show short excerpt', 'henge-linkcard' ),
				0,
				array(
					'show_if' => array( 'layout', array( 'list', 'grid' ) ),
					'help'    => __( 'In the grid, the excerpt appears when someone hovers over an image (not on touch screens).', 'henge-linkcard' ),
				)
			),
		);
	}

	public static function post_type_options() {
		$o = array();
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $pt ) {
			if ( in_array( $pt->name, array( 'attachment' ), true ) ) {
				continue;
			}
			$o[ $pt->name ] = $pt->labels->name;
		}
		if ( ! $o ) {
			$o['post'] = __( 'Posts', 'henge-linkcard' );
		}
		return $o;
	}

	public static function common_fields() {
		return array(
			self::f( 'schedule_from', 'datetime', __( 'Show from', 'henge-linkcard' ), '', array( 'group' => 'schedule', 'help' => __( 'Optional. Uses your site timezone.', 'henge-linkcard' ) ) ),
			self::f( 'schedule_to', 'datetime', __( 'Hide after', 'henge-linkcard' ), '', array( 'group' => 'schedule' ) ),
		);
	}

	public static function block_types() {
		$types = array();

		$types['link'] = array(
			'label'  => __( 'Link', 'henge-linkcard' ),
			'icon'   => 'link',
			'desc'   => __( 'A button that goes anywhere', 'henge-linkcard' ),
			'fields' => array(
				self::f( 'title', 'text', __( 'Title', 'henge-linkcard' ), '', array( 'placeholder' => __( 'Shop the new vintages', 'henge-linkcard' ) ) ),
				self::f( 'url', 'url', __( 'URL', 'henge-linkcard' ), '', array( 'placeholder' => 'https://', 'help' => __( 'Also works with mailto:, tel: and sms: links.', 'henge-linkcard' ) ) ),
				self::f( 'subtitle', 'text', __( 'Small text under the title', 'henge-linkcard' ), '' ),
				self::f( 'icon', 'icon', __( 'Icon', 'henge-linkcard' ), '' ),
				self::f( 'image', 'image', __( 'Thumbnail / featured image', 'henge-linkcard' ), 0 ),
				self::f(
					'style',
					'select',
					__( 'Style', 'henge-linkcard' ),
					'default',
					array(
						'options' => self::opts(
							array(
								'default'  => __( 'Standard button', 'henge-linkcard' ),
								'featured' => __( 'Featured card (large image)', 'henge-linkcard' ),
							)
						),
					)
				),
				self::f( 'badge', 'text', __( 'Badge', 'henge-linkcard' ), '', array( 'placeholder' => __( 'New', 'henge-linkcard' ) ) ),
				self::f(
					'animate',
					'select',
					__( 'Attention animation', 'henge-linkcard' ),
					'none',
					array(
						'options' => self::opts(
							array(
								'none'   => __( 'None', 'henge-linkcard' ),
								'pulse'  => __( 'Pulse', 'henge-linkcard' ),
								'wiggle' => __( 'Wiggle', 'henge-linkcard' ),
								'shine'  => __( 'Shine', 'henge-linkcard' ),
							)
						),
					)
				),
				self::f( 'new_tab', 'checkbox', __( 'Open in a new tab', 'henge-linkcard' ), 0 ),
				self::f(
					'rel',
					'select',
					__( 'Link type (SEO)', 'henge-linkcard' ),
					'',
					array(
						'options' => self::opts(
							array(
								''          => __( 'Normal', 'henge-linkcard' ),
								'nofollow'  => __( 'nofollow', 'henge-linkcard' ),
								'sponsored' => __( 'Sponsored / affiliate', 'henge-linkcard' ),
							)
						),
					)
				),
			),
		);

		$types['heading'] = array(
			'label'  => __( 'Heading', 'henge-linkcard' ),
			'icon'   => 'sparkles',
			'desc'   => __( 'A title to split up your links', 'henge-linkcard' ),
			'fields' => array(
				self::f( 'text', 'text', __( 'Heading', 'henge-linkcard' ), '' ),
				self::f( 'subtext', 'text', __( 'Small text', 'henge-linkcard' ), '' ),
			),
		);

		$types['text'] = array(
			'label'  => __( 'Text', 'henge-linkcard' ),
			'icon'   => 'file-text',
			'desc'   => __( 'A short paragraph (basic HTML allowed)', 'henge-linkcard' ),
			'fields' => array(
				self::f( 'content', 'rich', __( 'Text', 'henge-linkcard' ), '' ),
				self::f( 'align', 'select', __( 'Alignment', 'henge-linkcard' ), 'center', array( 'options' => self::opts( array( 'center' => __( 'Centre', 'henge-linkcard' ), 'left' => __( 'Left', 'henge-linkcard' ) ) ) ) ),
			),
		);

		$types['posts'] = array(
			'label'  => __( 'Recent posts', 'henge-linkcard' ),
			'icon'   => 'newspaper',
			'desc'   => __( 'Latest posts from this site', 'henge-linkcard' ),
			'fields' => array_merge(
				array(
					self::f( 'heading', 'text', __( 'Heading', 'henge-linkcard' ), __( 'Latest from the blog', 'henge-linkcard' ) ),
					self::f( 'post_type', 'select', __( 'Content type', 'henge-linkcard' ), 'post', array( 'options' => self::opts( self::post_type_options() ) ) ),
					self::f( 'category', 'text', __( 'Category slug(s)', 'henge-linkcard' ), '', array( 'help' => __( 'Optional. Comma separated. For Posts, or WooCommerce product categories.', 'henge-linkcard' ) ) ),
				),
				self::display_fields( 'list' ),
				array(
					self::f( 'all_label', 'text', __( '"View all" button text', 'henge-linkcard' ), '' ),
					self::f( 'all_url', 'url', __( '"View all" URL', 'henge-linkcard' ), '' ),
				)
			),
		);

		$types['feed'] = array(
			'label'  => __( 'Latest from a feed', 'henge-linkcard' ),
			'icon'   => 'rss',
			'desc'   => __( 'Substack, YouTube, Bluesky, Mastodon, Medium, any RSS', 'henge-linkcard' ),
			'fields' => array_merge(
				array(
					self::f( 'heading', 'text', __( 'Heading', 'henge-linkcard' ), __( 'Latest updates', 'henge-linkcard' ) ),
					self::f(
						'source',
						'select',
						__( 'Source', 'henge-linkcard' ),
						'substack',
						array(
							'options' => self::opts(
								array(
									'substack'  => 'Substack',
									'youtube'   => 'YouTube',
									'bluesky'   => 'Bluesky',
									'mastodon'  => 'Mastodon',
									'medium'    => 'Medium',
									'wordpress' => __( 'Another WordPress site', 'henge-linkcard' ),
									'rss'       => __( 'Any RSS / Atom feed (podcasts, RSS bridges...)', 'henge-linkcard' ),
								)
							),
						)
					),
					self::f( 'url', 'text', __( 'Address', 'henge-linkcard' ), '', array( 'placeholder' => 'yourname.substack.com', 'help' => __( 'Substack: name or URL. YouTube: channel, @handle or playlist URL. Bluesky: handle. Mastodon: @user@server. Medium: @name. Otherwise the feed URL.', 'henge-linkcard' ) ) ),
				),
				self::display_fields( 'list' ),
				array(
					self::f( 'all_label', 'text', __( '"View all" button text', 'henge-linkcard' ), '' ),
					self::f( 'all_url', 'url', __( '"View all" URL', 'henge-linkcard' ), '' ),
				)
			),
		);

		$types['instagram'] = array(
			'label'  => __( 'Instagram feed', 'henge-linkcard' ),
			'icon'   => 'camera',
			'desc'   => __( 'Latest posts via the Instagram API token', 'henge-linkcard' ),
			'fields' => array(
				self::f( 'heading', 'text', __( 'Heading', 'henge-linkcard' ), __( 'On Instagram', 'henge-linkcard' ) ),
				self::f( 'token', 'password', __( 'Access token', 'henge-linkcard' ), '', array( 'help' => __( 'Instagram professional account (Business or Creator). Create a long-lived token in the Meta developer dashboard (Instagram API with Instagram Login). The plugin refreshes it weekly.', 'henge-linkcard' ) ) ),
				self::f( 'layout', 'select', __( 'Layout', 'henge-linkcard' ), 'grid', array( 'options' => self::layout_options() ) ),
				self::f( 'count', 'number', __( 'How many items', 'henge-linkcard' ), 6, array( 'min' => 1, 'max' => 12 ) ),
				self::f( 'follow_label', 'text', __( '"Follow" button text', 'henge-linkcard' ), '' ),
				self::f( 'follow_url', 'url', __( '"Follow" URL', 'henge-linkcard' ), '', array( 'placeholder' => 'https://instagram.com/yourname' ) ),
			),
		);

		$types['facebook'] = array(
			'label'  => __( 'Facebook page posts', 'henge-linkcard' ),
			'icon'   => 'message-circle',
			'desc'   => __( 'Latest posts from a Page you manage', 'henge-linkcard' ),
			'fields' => array(
				self::f( 'heading', 'text', __( 'Heading', 'henge-linkcard' ), __( 'On Facebook', 'henge-linkcard' ) ),
				self::f( 'page_id', 'text', __( 'Page ID', 'henge-linkcard' ), '' ),
				self::f( 'token', 'password', __( 'Page access token', 'henge-linkcard' ), '', array( 'help' => __( 'A long-lived Page access token from your Meta app. Facebook does not offer a public feed, so this needs a token. An RSS bridge URL in a "Latest from a feed" block is the alternative.', 'henge-linkcard' ) ) ),
				self::f( 'layout', 'select', __( 'Layout', 'henge-linkcard' ), 'list', array( 'options' => self::layout_options() ) ),
				self::f( 'count', 'number', __( 'How many items', 'henge-linkcard' ), 4, array( 'min' => 1, 'max' => 12 ) ),
				self::f( 'show_date', 'checkbox', __( 'Show dates', 'henge-linkcard' ), 1 ),
				self::f( 'follow_label', 'text', __( '"Follow" button text', 'henge-linkcard' ), '' ),
				self::f( 'follow_url', 'url', __( '"Follow" URL', 'henge-linkcard' ), '' ),
			),
		);

		$types['embed'] = array(
			'label'  => __( 'Video / music embed', 'henge-linkcard' ),
			'icon'   => 'video',
			'desc'   => __( 'YouTube, Vimeo, Spotify, SoundCloud and more', 'henge-linkcard' ),
			'fields' => array(
				self::f( 'heading', 'text', __( 'Heading', 'henge-linkcard' ), '' ),
				self::f( 'url', 'url', __( 'URL to embed', 'henge-linkcard' ), '', array( 'placeholder' => 'https://www.youtube.com/watch?v=...' ) ),
			),
		);

		$types['image'] = array(
			'label'  => __( 'Image', 'henge-linkcard' ),
			'icon'   => 'camera',
			'desc'   => __( 'A banner or photo, optionally clickable', 'henge-linkcard' ),
			'fields' => array(
				self::f( 'image', 'image', __( 'Image', 'henge-linkcard' ), 0 ),
				self::f( 'url', 'url', __( 'Link (optional)', 'henge-linkcard' ), '' ),
				self::f( 'alt', 'text', __( 'Alt text', 'henge-linkcard' ), '' ),
				self::f( 'caption', 'text', __( 'Caption', 'henge-linkcard' ), '' ),
				self::f( 'new_tab', 'checkbox', __( 'Open link in a new tab', 'henge-linkcard' ), 0 ),
			),
		);

		$types['newsletter'] = array(
			'label'  => __( 'Email signup', 'henge-linkcard' ),
			'icon'   => 'mail',
			'desc'   => __( 'Collect emails: webhook (n8n), email, list or external form', 'henge-linkcard' ),
			'fields' => array(
				self::f( 'heading', 'text', __( 'Heading', 'henge-linkcard' ), __( 'Newsletter', 'henge-linkcard' ) ),
				self::f( 'text', 'text', __( 'Short text', 'henge-linkcard' ), '' ),
				self::f( 'placeholder', 'text', __( 'Email placeholder', 'henge-linkcard' ), __( 'Email address', 'henge-linkcard' ) ),
				self::f( 'button', 'text', __( 'Button text', 'henge-linkcard' ), __( 'Subscribe', 'henge-linkcard' ) ),
				self::f( 'success', 'text', __( 'Thank you message', 'henge-linkcard' ), __( 'Thanks, you are on the list!', 'henge-linkcard' ) ),
				self::f(
					'mode',
					'select',
					__( 'Where do emails go?', 'henge-linkcard' ),
					'list',
					array(
						'options' => self::opts(
							array(
								'list'     => __( 'Save on this site (export as CSV)', 'henge-linkcard' ),
								'email'    => __( 'Email me each signup', 'henge-linkcard' ),
								'webhook'  => __( 'Send to a webhook (n8n, Zapier, Make...)', 'henge-linkcard' ),
								'external' => __( 'Post to an external form (Substack, Mailchimp, Keila...)', 'henge-linkcard' ),
							)
						),
					)
				),
				self::f( 'notify_email', 'text', __( 'Notification email', 'henge-linkcard' ), '', array( 'show_if' => array( 'mode', array( 'email' ) ), 'placeholder' => get_option( 'admin_email' ) ) ),
				self::f( 'webhook_url', 'url', __( 'Webhook URL', 'henge-linkcard' ), '', array( 'show_if' => array( 'mode', array( 'webhook' ) ), 'help' => __( 'Receives JSON: email, source, page, time.', 'henge-linkcard' ) ) ),
				self::f( 'external_action', 'url', __( 'Form action URL', 'henge-linkcard' ), '', array( 'show_if' => array( 'mode', array( 'external' ) ), 'help' => __( 'The form endpoint of your provider. Opens in a new tab.', 'henge-linkcard' ) ) ),
				self::f( 'external_field', 'text', __( 'Email field name', 'henge-linkcard' ), 'email', array( 'show_if' => array( 'mode', array( 'external' ) ), 'help' => __( 'Mailchimp uses EMAIL, Substack uses email.', 'henge-linkcard' ) ) ),
				self::f( 'store_local', 'checkbox', __( 'Also keep a copy on this site', 'henge-linkcard' ), 0, array( 'show_if' => array( 'mode', array( 'email', 'webhook' ) ) ) ),
			),
		);

		$types['shortcode'] = array(
			'label'  => __( 'Shortcode / custom HTML', 'henge-linkcard' ),
			'icon'   => 'sparkles',
			'desc'   => __( 'Drop in any shortcode, form or snippet', 'henge-linkcard' ),
			'fields' => array(
				self::f( 'content', 'rich', __( 'Shortcode or HTML', 'henge-linkcard' ), '', array( 'placeholder' => '[contact-form-7 id="123"]' ) ),
			),
		);

		$types['divider'] = array(
			'label'  => __( 'Divider / space', 'henge-linkcard' ),
			'icon'   => 'arrow-right',
			'desc'   => __( 'A line, dots or blank space', 'henge-linkcard' ),
			'fields' => array(
				self::f( 'style', 'select', __( 'Style', 'henge-linkcard' ), 'line', array( 'options' => self::opts( array( 'line' => __( 'Line', 'henge-linkcard' ), 'dots' => __( 'Dots', 'henge-linkcard' ), 'space' => __( 'Space', 'henge-linkcard' ) ) ) ) ),
			),
		);

		foreach ( $types as $k => $t ) {
			$types[ $k ]['fields'] = array_merge( $t['fields'], self::common_fields() );
		}
		return $types;
	}

	public static function design_fields() {
		$font_opts = self::opts(
			array(
				''         => __( 'Preset default', 'henge-linkcard' ),
				'theme'    => __( 'Same as my theme', 'henge-linkcard' ),
				'system'   => __( 'Clean sans (system)', 'henge-linkcard' ),
				'humanist' => __( 'Humanist sans', 'henge-linkcard' ),
				'rounded'  => __( 'Rounded', 'henge-linkcard' ),
				'serif'    => __( 'Classic serif', 'henge-linkcard' ),
			)
		);
		return array(
			array( 'group' => __( 'Header', 'henge-linkcard' ), 'fields' => array(
				self::f( 'header_image', 'image', __( 'Cover image', 'henge-linkcard' ), 0, array( 'help' => __( 'A banner across the top; the avatar overlaps it.', 'henge-linkcard' ) ) ),
				self::f( 'avatar_shape', 'select', __( 'Avatar shape', 'henge-linkcard' ), '', array( 'options' => self::opts( array( '' => __( 'Preset default', 'henge-linkcard' ), 'circle' => __( 'Circle', 'henge-linkcard' ), 'rounded' => __( 'Rounded square', 'henge-linkcard' ), 'square' => __( 'Square', 'henge-linkcard' ), 'arch' => __( 'Arch', 'henge-linkcard' ) ) ) ) ),
			) ),
			array( 'group' => __( 'Background', 'henge-linkcard' ), 'fields' => array(
				self::f( 'bg_mode', 'select', __( 'Background', 'henge-linkcard' ), '', array( 'options' => self::opts( array( '' => __( 'Preset default', 'henge-linkcard' ), 'solid' => __( 'Solid colour', 'henge-linkcard' ), 'gradient' => __( 'Gradient', 'henge-linkcard' ), 'image' => __( 'Image', 'henge-linkcard' ) ) ) ) ),
				self::f( 'bg_color', 'color', __( 'Colour', 'henge-linkcard' ), '', array( 'show_if' => array( 'bg_mode', array( 'solid', 'gradient' ) ) ) ),
				self::f( 'bg_color2', 'color', __( 'Second colour', 'henge-linkcard' ), '', array( 'show_if' => array( 'bg_mode', array( 'gradient' ) ) ) ),
				self::f( 'bg_angle', 'number', __( 'Gradient angle', 'henge-linkcard' ), 160, array( 'min' => 0, 'max' => 360, 'show_if' => array( 'bg_mode', array( 'gradient' ) ) ) ),
				self::f( 'bg_image', 'image', __( 'Background image', 'henge-linkcard' ), 0, array( 'show_if' => array( 'bg_mode', array( 'image' ) ), 'help' => __( 'Until you choose an image, the background stays as your theme or preset has it.', 'henge-linkcard' ) ) ),
				self::f( 'bg_overlay', 'number', __( 'Darken image (%)', 'henge-linkcard' ), 25, array( 'min' => 0, 'max' => 90, 'show_if' => array( 'bg_mode', array( 'image' ) ) ) ),
			) ),
			array( 'group' => __( 'Buttons', 'henge-linkcard' ), 'fields' => array(
				self::f( 'button_style', 'select', __( 'Button style', 'henge-linkcard' ), '', array( 'options' => self::opts( array( '' => __( 'Preset default', 'henge-linkcard' ), 'solid' => __( 'Solid', 'henge-linkcard' ), 'outline' => __( 'Outline', 'henge-linkcard' ), 'soft' => __( 'Soft tint', 'henge-linkcard' ) ) ) ) ),
				self::f( 'button_shape', 'select', __( 'Corners', 'henge-linkcard' ), '', array( 'options' => self::opts( array( '' => __( 'Preset default', 'henge-linkcard' ), 'square' => __( 'Square', 'henge-linkcard' ), 'rounded' => __( 'Rounded', 'henge-linkcard' ), 'pill' => __( 'Pill', 'henge-linkcard' ) ) ) ) ),
				self::f( 'button_shadow', 'select', __( 'Shadow', 'henge-linkcard' ), '', array( 'options' => self::opts( array( '' => __( 'Preset default', 'henge-linkcard' ), 'none' => __( 'None', 'henge-linkcard' ), 'soft' => __( 'Soft', 'henge-linkcard' ), 'hard' => __( 'Hard offset', 'henge-linkcard' ) ) ) ) ),
				self::f( 'accent', 'color', __( 'Button colour', 'henge-linkcard' ), '' ),
				self::f( 'on_accent', 'color', __( 'Text on solid buttons', 'henge-linkcard' ), '' ),
				self::f( 'border', 'color', __( 'Button border colour', 'henge-linkcard' ), '' ),
			) ),
			array( 'group' => __( 'Social icons', 'henge-linkcard' ), 'fields' => array(
				self::f( 'social_color', 'select', __( 'Icon colour', 'henge-linkcard' ), '', array( 'options' => self::opts( array( '' => __( 'Automatic', 'henge-linkcard' ), 'accent' => __( 'Same as buttons', 'henge-linkcard' ), 'text' => __( 'Same as text', 'henge-linkcard' ), 'custom' => __( 'Pick a colour', 'henge-linkcard' ) ) ), 'help' => __( 'The colour of the icon itself. On cards this also colours the call, text, WhatsApp, email and website buttons.', 'henge-linkcard' ) ) ),
				self::f( 'social_custom', 'color', __( 'Custom icon colour', 'henge-linkcard' ), '', array( 'show_if' => array( 'social_color', array( 'custom' ) ) ) ),
				self::f( 'social_circle', 'color', __( 'Circle or outline colour', 'henge-linkcard' ), '', array( 'help' => __( 'Optional. Optional. Leave empty to keep the default look. On cards this also colours the circles behind the call, text and email buttons.', 'henge-linkcard' ) ) ),
			) ),
			array( 'group' => __( 'Text and layout', 'henge-linkcard' ), 'fields' => array(
				self::f( 'text_color', 'color', __( 'Text colour', 'henge-linkcard' ), '' ),
				self::f( 'font', 'select', __( 'Font', 'henge-linkcard' ), '', array( 'options' => $font_opts ) ),
				self::f( 'width', 'select', __( 'Content width on desktop', 'henge-linkcard' ), 'narrow', array( 'options' => self::opts( array( 'narrow' => __( 'Narrow (phone-like)', 'henge-linkcard' ), 'medium' => __( 'Medium', 'henge-linkcard' ), 'wide' => __( 'Wide', 'henge-linkcard' ) ) ) ) ),
				self::f( 'links_layout', 'select', __( 'Links on desktop', 'henge-linkcard' ), 'list', array( 'options' => self::opts( array( 'list' => __( 'One column', 'henge-linkcard' ), 'grid' => __( 'Two columns (needs Medium or Wide)', 'henge-linkcard' ) ) ) ) ),
				self::f( 'animate_in', 'checkbox', __( 'Gentle fade-in on load', 'henge-linkcard' ), 1 ),
			) ),
		);
	}

	public static function design_field_flat() {
		$out = array();
		foreach ( self::design_fields() as $g ) {
			foreach ( $g['fields'] as $f ) {
				$out[ $f['key'] ] = $f;
			}
		}
		$out['preset'] = self::f( 'preset', 'text', 'Preset', 'match' );
		return $out;
	}

	/** Networks usable in the social icon row. */
	public static function networks() {
		$icons = LBBC_Icons::all();
		$list  = array();
		$first = array( 'instagram', 'facebook', 'x', 'tiktok', 'youtube', 'linkedin', 'whatsapp', 'substack', 'spotify', 'threads', 'bluesky', 'mastodon', 'pinterest', 'telegram', 'twitch', 'discord', 'github', 'patreon', 'kofi', 'buymeacoffee', 'applepodcasts', 'applemusic', 'soundcloud', 'bandcamp', 'vimeo', 'medium', 'snapchat', 'reddit', 'tumblr', 'behance', 'dribbble', 'flickr', 'goodreads', 'untappd', 'vivino', 'tripadvisor', 'etsy', 'shopify', 'amazon', 'ebay', 'paypal', 'googlemaps', 'yelp', 'airbnb', 'strava', 'calendly', 'signal', 'wordpress', 'rss' );
		foreach ( $first as $k ) {
			if ( isset( $icons['brand'][ $k ] ) ) {
				$list[ $k ] = $icons['brand'][ $k ]['l'];
			}
		}
		foreach ( array( 'mail' => __( 'Email', 'henge-linkcard' ), 'phone' => __( 'Phone', 'henge-linkcard' ), 'globe' => __( 'Website', 'henge-linkcard' ), 'map-pin' => __( 'Location', 'henge-linkcard' ), 'link' => __( 'Other link', 'henge-linkcard' ) ) as $k => $l ) {
			$list[ $k ] = $l;
		}
		return $list;
	}

	/** Defaults for a list of fields. */
	public static function field_defaults( array $fields ) {
		$d = array();
		foreach ( $fields as $f ) {
			$d[ $f['key'] ] = $f['default'];
		}
		return $d;
	}

	/** Sanitise a single value according to its field definition. */
	public static function sanitize_value( array $f, $v ) {
		switch ( $f['type'] ) {
			case 'checkbox':
				return empty( $v ) ? 0 : 1;
			case 'number':
				$min = isset( $f['min'] ) ? (int) $f['min'] : 0;
				$max = isset( $f['max'] ) ? (int) $f['max'] : 100000;
				if ( '' === $v || null === $v ) {
					return $f['default'];
				}
				return max( $min, min( $max, (int) $v ) );
			case 'select':
				$allowed = wp_list_pluck( $f['options'], 0 );
				$v       = is_scalar( $v ) ? (string) $v : '';
				return in_array( $v, $allowed, true ) ? $v : (string) $f['default'];
			case 'color':
				$c = sanitize_hex_color( is_scalar( $v ) ? $v : '' );
				return $c ? $c : '';
			case 'image':
				return absint( $v );
			case 'url':
				return self::clean_url( $v );
			case 'datetime':
				$v = is_scalar( $v ) ? (string) $v : '';
				return preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $v ) ? $v : '';
			case 'icon':
				$v = is_scalar( $v ) ? sanitize_key( $v ) : '';
				return ( '' === $v || LBBC_Icons::exists( $v ) ) ? $v : '';
			case 'rich':
				return wp_kses_post( is_scalar( $v ) ? (string) $v : '' );
			case 'password':
				return preg_replace( '/[^A-Za-z0-9_\-\.\|]/', '', is_scalar( $v ) ? (string) $v : '' );
			case 'text':
			default:
				return mb_substr( sanitize_text_field( is_scalar( $v ) ? (string) $v : '' ), 0, 400 );
		}
	}

	public static function clean_url( $v ) {
		$v = is_scalar( $v ) ? trim( (string) $v ) : '';
		if ( '' === $v ) {
			return '';
		}
		return esc_url_raw( $v, array( 'http', 'https', 'mailto', 'tel', 'sms', 'whatsapp' ) );
	}

	public static function sanitize_block( $raw ) {
		if ( ! is_array( $raw ) ) {
			return null;
		}
		$types = self::block_types();
		$type  = isset( $raw['type'] ) ? sanitize_key( $raw['type'] ) : '';
		if ( ! isset( $types[ $type ] ) ) {
			return null;
		}
		$id = isset( $raw['id'] ) ? preg_replace( '/[^a-z0-9_]/i', '', (string) $raw['id'] ) : '';
		if ( '' === $id ) {
			$id = 'b_' . wp_generate_password( 8, false, false );
		}
		$out = array(
			'id'      => $id,
			'type'    => $type,
			'enabled' => isset( $raw['enabled'] ) ? ( empty( $raw['enabled'] ) ? 0 : 1 ) : 1,
		);
		foreach ( $types[ $type ]['fields'] as $f ) {
			$out[ $f['key'] ] = self::sanitize_value( $f, isset( $raw[ $f['key'] ] ) ? $raw[ $f['key'] ] : $f['default'] );
		}
		return $out;
	}
}
