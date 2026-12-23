<?php
/**
 * Member notifications: the bell itself.
 *
 * Menu item, block, shortcode and widget all print the same small shell. It is
 * identical for every visitor and stays hidden until the script finds that a
 * member is signed in, so it is safe in a cached page.
 *
 * @package WP_ULike
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_Ulike_Notification_Bell' ) ) {

	final class WP_Ulike_Notification_Bell {

		const BLOCK  = 'wp-ulike/bell';
		const HANDLE = 'wp-ulike-bell';

		/**
		 * Link that marks a menu item as the bell.
		 */
		const MENU_URL = '#wp-ulike-notifications';

		/**
		 * Set once a bell has appeared on the site, for the setup card.
		 */
		const SEEN_OPTION = 'wp_ulike_bell_seen';

		/**
		 * Whether block themes get the bell next to the header navigation by themselves.
		 */
		const HEADER_OPTION = 'wp_ulike_bell_in_header';

		/**
		 * @return void
		 */
		public static function init() {
			add_shortcode( 'wp_ulike_bell', array( __CLASS__, 'shortcode' ) );

			add_filter( 'wp_nav_menu_objects', array( __CLASS__, 'menu_items' ), 20 );
			add_filter( 'walker_nav_menu_start_el', array( __CLASS__, 'menu_item' ), 20, 2 );
			add_filter( 'customize_nav_menu_available_item_types', array( __CLASS__, 'customizer_type' ) );
			add_filter( 'customize_nav_menu_available_items', array( __CLASS__, 'customizer_items' ), 10, 4 );

			add_filter( 'register_block_type_args', array( __CLASS__, 'navigation_args' ), 10, 2 );
			add_filter( 'block_core_navigation_listable_blocks', array( __CLASS__, 'navigation_listable' ) );
			add_filter( 'render_block_core/navigation', array( __CLASS__, 'navigation_toggle' ), 10, 2 );
			add_filter( 'hooked_block_types', array( __CLASS__, 'header_block' ), 10, 4 );
		}

		/**
		 * Markup of a bell.
		 *
		 * @param array{label?:string,show_label?:bool,class?:string,attributes?:string} $args
		 *        label is what the button is called; show_label also prints it next to the icon.
		 *        attributes is an escaped attribute string from get_block_wrapper_attributes().
		 * @return string Empty while the feature is off.
		 */
		public static function render( array $args = array() ) {
			if ( ! WP_Ulike_Notifications::is_enabled() ) {
				return '';
			}

			$args = (array) apply_filters(
				'wp_ulike_bell_args',
				array_merge(
					array(
						'label'      => '',
						'show_label' => false,
						'class'      => '',
						'attributes' => '',
					),
					$args
				)
			);

			$label      = '' !== trim( (string) $args['label'] ) ? wp_strip_all_tags( $args['label'] ) : __( 'Notifications', 'wp-ulike' );
			$attributes = $args['attributes'];
			if ( '' === $attributes ) {
				$classes    = array_filter( array_map( 'sanitize_html_class', preg_split( '/\s+/', 'wp-ulike-bell ' . $args['class'] ) ) );
				$attributes = 'class="' . esc_attr( implode( ' ', $classes ) ) . '"';
			}

			$html = '<span ' . $attributes . ' data-wp-ulike-bell>'
				. '<button type="button" class="wp-ulike-bell__button" aria-haspopup="dialog" aria-expanded="false" aria-label="' . esc_attr( $label ) . '">'
				. '<span class="wp-ulike-bell__icon" aria-hidden="true">'
				. apply_filters( 'wp_ulike_bell_icon', self::icon() )
				. '<span class="wp-ulike-bell__badge" hidden></span></span>'
				. ( $args['show_label'] ? '<span class="wp-ulike-bell__label" aria-hidden="true">' . esc_html( $label ) . '</span>' : '' )
				. '</button></span>';

			return self::assets() . $html;
		}

		/**
		 * @return string
		 */
		public static function icon() {
			return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M6 9a6 6 0 0 1 12 0c0 6 2.5 7.5 2.5 7.5h-17S6 15 6 9"/><path d="M10 20a2.2 2.2 0 0 0 4 0"/></svg>';
		}

		/**
		 * Everything a bell needs, only on pages that have one. The button's few
		 * rules go inline so it never appears unstyled; the panel's stylesheet
		 * is loaded by the script when a member first reaches for the bell.
		 *
		 * @return string Inline markup for the first bell, empty for the others.
		 */
		private static function assets() {
			static $done = false;
			if ( $done ) {
				return '';
			}
			$done = true;

			self::enqueue_script();

			if ( ! is_admin() && ! is_preview() && ! is_customize_preview() && ! get_option( self::SEEN_OPTION ) ) {
				update_option( self::SEEN_OPTION, time(), true );
			}

			// Shows the bell before first paint when a member is signed in, so the header does not jump.
			$script = sprintf(
				'/(^|; )%s=\w/.test(document.cookie)&&document.documentElement.classList.add("wp-ulike-has-member")',
				WP_Ulike_Notification_Ajax::cookie_name()
			);

			return '<style id="wp-ulike-bell-css">' . self::button_css() . '</style>'
				. trim( wp_get_inline_script_tag( $script ) );
		}

		/**
		 * @return string
		 */
		public static function button_css() {
			$file = WP_ULIKE_DIR . 'assets/css/bell-button.min.css';

			return is_readable( $file ) ? trim( (string) file_get_contents( $file ) ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file.
		}

		/**
		 * @return void
		 */
		public static function enqueue_script() {
			// A menu, a block and a page can each ask for it. The settings are printed once.
			if ( wp_script_is( self::HANDLE, 'enqueued' ) ) {
				return;
			}

			$suffix = '.min';
			// @if DEV
			$suffix = '';
			// @endif

			wp_ulike_enqueue_script_with_defer( self::HANDLE, WP_ULIKE_ASSETS_URL . '/js/bell' . $suffix . '.js', array(), WP_ULIKE_VERSION );
			wp_ulike_add_inline_script_data( self::HANDLE, 'wpUlikeBell', self::config( $suffix ) );
		}

		/**
		 * Settings for the script. The same for every visitor.
		 *
		 * @param string $suffix Asset suffix.
		 * @return array<string,mixed>
		 */
		private static function config( $suffix ) {
			return (array) apply_filters(
				'wp_ulike_bell_config',
				array(
					'ajaxUrl' => admin_url( 'admin-ajax.php', 'relative' ),
					'css'     => WP_ULIKE_ASSETS_URL . '/css/bell' . $suffix . '.css?ver=' . WP_ULIKE_VERSION,
					'cookie'  => WP_Ulike_Notification_Ajax::cookie_name(),
					'site'    => get_current_blog_id(),
					'locale'  => determine_locale(),
					'theme'   => sanitize_key( wp_ulike_get_option( 'notification_theme', 'auto' ) ),
					// Seconds a badge is reused before asking the server again.
					'refresh' => max( 15, (int) apply_filters( 'wp_ulike_bell_refresh', MINUTE_IN_SECONDS ) ),
					'menuUrl' => self::MENU_URL,
					'i18n'    => array(
						'title'     => __( 'Notifications', 'wp-ulike' ),
						'new'       => __( 'New', 'wp-ulike' ),
						'today'     => __( 'Today', 'wp-ulike' ),
						'week'      => __( 'This week', 'wp-ulike' ),
						'earlier'   => __( 'Earlier', 'wp-ulike' ),
						'justNow'   => __( 'Just now', 'wp-ulike' ),
						'readAll'   => __( 'Mark all as read', 'wp-ulike' ),
						'read'      => __( 'Mark as read', 'wp-ulike' ),
						'unread'    => __( 'Unread', 'wp-ulike' ),
						'more'      => __( 'More options', 'wp-ulike' ),
						'close'     => __( 'Close', 'wp-ulike' ),
						'loading'   => __( 'Loading…', 'wp-ulike' ),
						'emptyHead' => __( 'No notifications yet', 'wp-ulike' ),
						'empty'     => __( 'Likes on your posts and comments will show up here.', 'wp-ulike' ),
						'end'       => __( 'You are all caught up', 'wp-ulike' ),
						'error'     => __( 'Notifications could not be loaded.', 'wp-ulike' ),
						'failed'    => __( 'That could not be saved. Please try again.', 'wp-ulike' ),
						'older'     => __( 'Show older', 'wp-ulike' ),
						'retry'     => __( 'Try again', 'wp-ulike' ),
						'signedOut' => __( 'Log in again to see your notifications.', 'wp-ulike' ),
					),
				)
			);
		}

		/* Shortcode ------------------------------------------------------- */

		/**
		 * [wp_ulike_bell label="Notifications" show_label="yes" class=""]
		 *
		 * @param array|string $atts Attributes.
		 * @return string
		 */
		public static function shortcode( $atts ) {
			$atts = shortcode_atts(
				array(
					'label'      => '',
					'show_label' => 'no',
					'class'      => '',
				),
				$atts,
				'wp_ulike_bell'
			);

			$atts['show_label'] = wp_ulike_is_true( $atts['show_label'] );

			return self::render( $atts );
		}

		/* Classic menus --------------------------------------------------- */

		/**
		 * @param object $item Menu item.
		 * @return bool
		 */
		private static function is_bell( $item ) {
			return isset( $item->url ) && self::MENU_URL === substr( (string) $item->url, -strlen( self::MENU_URL ) );
		}

		/**
		 * Drop the item while the feature is off, and tag it while it is on.
		 *
		 * @param object[] $items Menu items.
		 * @return object[]
		 */
		public static function menu_items( $items ) {
			$enabled = null;

			foreach ( (array) $items as $key => $item ) {
				if ( ! self::is_bell( $item ) ) {
					continue;
				}
				if ( null === $enabled ) {
					$enabled = WP_Ulike_Notifications::is_enabled();
				}
				if ( ! $enabled ) {
					unset( $items[ $key ] );
					continue;
				}
				// A theme with its own menu code may still print a plain link. The script turns it
				// into the bell, and the styles hide it from guests.
				self::enqueue_script();
				if ( ! has_action( 'wp_footer', array( __CLASS__, 'print_assets' ) ) ) {
					add_action( 'wp_footer', array( __CLASS__, 'print_assets' ), 1 );
				}
				$item->classes = array_merge(
					array_diff( (array) $item->classes, array( 'current-menu-item', 'current_page_item' ) ),
					array( 'wp-ulike-bell-item' )
				);
			}

			return $items;
		}

		/**
		 * @return void
		 */
		public static function print_assets() {
			echo self::assets(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The plugin's own styles and script.
		}

		/**
		 * @param string $html Link markup.
		 * @param object $item Menu item.
		 * @return string
		 */
		public static function menu_item( $html, $item ) {
			if ( ! self::is_bell( $item ) ) {
				return $html;
			}

			return self::render(
				array(
					'label'      => $item->title,
					'show_label' => in_array( 'show-label', (array) $item->classes, true ),
				)
			);
		}

		/**
		 * @param array $types Item types in the Customizer menu editor.
		 * @return array
		 */
		public static function customizer_type( $types ) {
			if ( WP_Ulike_Notifications::is_enabled() ) {
				$types[] = array(
					'title'      => __( 'WP ULike', 'wp-ulike' ),
					'type_label' => __( 'WP ULike', 'wp-ulike' ),
					'type'       => 'wp_ulike_nav',
					'object'     => 'wp_ulike_bell',
				);
			}

			return $types;
		}

		/**
		 * @param array  $items  Items.
		 * @param string $type   Requested type.
		 * @param string $object Requested object.
		 * @param int    $page   Page, from 0.
		 * @return array
		 */
		public static function customizer_items( $items, $type, $object, $page ) {
			if ( 'wp_ulike_bell' === $object && 0 === (int) $page ) {
				$items[] = array(
					'id'         => 'wp-ulike-bell',
					'title'      => __( 'Notifications', 'wp-ulike' ),
					'type_label' => __( 'Notification Bell', 'wp-ulike' ),
					'type'       => 'custom',
					'url'        => self::MENU_URL,
				);
			}

			return $items;
		}

		/* Block themes ---------------------------------------------------- */

		/**
		 * The Navigation block remembers whether to end with a bell.
		 *
		 * @param array  $args Block type arguments.
		 * @param string $name Block name.
		 * @return array
		 */
		public static function navigation_args( $args, $name ) {
			if ( 'core/navigation' === $name && isset( $args['attributes'] ) && is_array( $args['attributes'] ) ) {
				$args['attributes']['wpUlikeBell'] = array(
					'type'    => 'boolean',
					'default' => false,
				);
			}

			return $args;
		}

		/**
		 * @param string[] $blocks Blocks wrapped in a list item inside Navigation.
		 * @return string[]
		 */
		public static function navigation_listable( $blocks ) {
			$blocks[] = self::BLOCK;

			return $blocks;
		}

		/**
		 * Append the bell as the last item of a Navigation block that asks for it.
		 *
		 * @param string $html  Navigation markup.
		 * @param array  $block Parsed block.
		 * @return string
		 */
		public static function navigation_toggle( $html, $block ) {
			if ( empty( $block['attrs']['wpUlikeBell'] ) ) {
				return $html;
			}

			$bell = self::render();
			// Every Navigation layout prints its outermost list last.
			$end = strrpos( $html, '</ul>' );

			if ( '' === $bell || false === $end ) {
				return $html;
			}

			return substr( $html, 0, $end ) . '<li class="wp-block-navigation-item wp-ulike-bell-item">' . $bell . '</li>' . substr( $html, $end );
		}

		/**
		 * Put the bell after the header's navigation, when chosen in the setup card (WordPress 6.4+).
		 *
		 * @param string[] $hooked   Blocks to insert.
		 * @param string   $position Position next to the anchor.
		 * @param string   $anchor   Anchor block.
		 * @param mixed    $context  Template, template part or pattern.
		 * @return string[]
		 */
		public static function header_block( $hooked, $position, $anchor, $context ) {
			if ( 'after' === $position && 'core/navigation' === $anchor && self::is_header( $context ) && get_option( self::HEADER_OPTION ) ) {
				$hooked[] = self::BLOCK;
			}

			return $hooked;
		}

		/**
		 * Themes keep their header in a template part, or in a pattern the part points to.
		 *
		 * @param mixed $context Template, template part or pattern.
		 * @return bool
		 */
		private static function is_header( $context ) {
			if ( $context instanceof WP_Block_Template ) {
				return 'header' === $context->area;
			}

			return is_array( $context ) && ! empty( $context['blockTypes'] ) && in_array( 'core/template-part/header', (array) $context['blockTypes'], true );
		}
	}
}
