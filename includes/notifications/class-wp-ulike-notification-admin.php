<?php
/**
 * Member notifications: settings tab, setup card on Overview, and the item in Appearance > Menus.
 *
 * @package WP_ULike
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_Ulike_Notification_Admin' ) ) {

	final class WP_Ulike_Notification_Admin {

		const SETUP_ACTION = 'wp_ulike_bell_setup';
		const TEST_ACTION  = 'wp_ulike_bell_test';

		/**
		 * @return void
		 */
		public static function init() {
			add_action( 'admin_post_' . self::SETUP_ACTION, array( __CLASS__, 'handle_setup' ) );
			add_action( 'wp_ajax_' . self::TEST_ACTION, array( __CLASS__, 'handle_test' ) );
			add_action( 'admin_head-nav-menus.php', array( __CLASS__, 'add_menu_box' ) );
		}

		/* Settings -------------------------------------------------------- */

		/**
		 * The Notification Bell tab.
		 *
		 * @return array<string,mixed>|null
		 */
		public static function settings_section() {
			if ( ! wp_ulike_is_feature_enabled( WP_Ulike_Notifications::FEATURE ) ) {
				return null;
			}

			$fields = array(
				array(
					'id'      => 'notification_show_names',
					'type'    => 'switcher',
					'title'   => esc_html__( 'Show Who Liked', 'wp-ulike' ),
					'desc'    => esc_html__( 'Names and photos of the people who liked. Turn off to show only how many people did.', 'wp-ulike' ),
					'default' => true,
				),
				array(
					'id'       => 'notification_exclude_types',
					'type'     => 'select',
					'title'    => esc_html__( 'Do Not Notify About', 'wp-ulike' ),
					'desc'     => esc_html__( 'Authors hear about likes on everything they publish, except the types you pick here.', 'wp-ulike' ),
					'chosen'   => true,
					'multiple' => true,
					'options'  => self::type_options(),
				),
				array(
					'id'      => 'notification_theme',
					'type'    => 'button_set',
					'title'   => esc_html__( 'Panel Colors', 'wp-ulike' ),
					'desc'    => esc_html__( 'Automatic follows the background of your theme.', 'wp-ulike' ),
					'options' => array(
						'auto'  => esc_html__( 'Automatic', 'wp-ulike' ),
						'light' => esc_html__( 'Light', 'wp-ulike' ),
						'dark'  => esc_html__( 'Dark', 'wp-ulike' ),
					),
					'default' => 'auto',
				),
				array(
					'id'      => 'notification_retention',
					'type'    => 'spinner',
					'title'   => esc_html__( 'Keep Notifications For', 'wp-ulike' ),
					'desc'    => esc_html(
						sprintf(
							/* translators: %s: number of notifications, for example 500 */
							__( 'Older ones are deleted once a day, and each member keeps the newest %s at most. Likes and statistics are not affected.', 'wp-ulike' ),
							number_format_i18n( WP_Ulike_Notifications::limit() )
						)
					),
					'min'     => 7,
					'max'     => 730,
					'step'    => 1,
					'unit'    => esc_html__( 'days', 'wp-ulike' ),
					'default' => 90,
				),
			);

			if ( WP_Ulike_Notifications::has_buddypress() ) {
				array_unshift(
					$fields,
					array(
						'id'      => 'notification_channel',
						'type'    => 'button_set',
						'title'   => esc_html__( 'Send Likes To', 'wp-ulike' ),
						'desc'    => esc_html__( 'Members get each like in one place only. Your community theme already shows the BuddyPress or BuddyBoss bell. The WP ULike bell groups likes and has more options, but you place it yourself.', 'wp-ulike' ),
						'options' => array(
							'buddypress' => esc_html__( 'Community bell', 'wp-ulike' ),
							'ulike'      => esc_html__( 'WP ULike bell', 'wp-ulike' ),
						),
						'default' => 'buddypress',
					)
				);
			}

			return array(
				'id'     => 'notification-bell',
				'parent' => 'configuration',
				'title'  => esc_html__( 'Notification Bell', 'wp-ulike' ),
				'icon'   => 'bell',
				'fields' => array_values( (array) apply_filters( 'wp_ulike_panel_notifications', $fields ) ),
			);
		}

		/**
		 * @return array<string,string>
		 */
		private static function type_options() {
			$options = array();

			foreach ( WP_Ulike_Notifications::available_types() as $type ) {
				$object           = get_post_type_object( $type );
				$options[ $type ] = $object ? $object->labels->name : __( 'Comments', 'wp-ulike' );
			}

			return $options;
		}

		/* Overview -------------------------------------------------------- */

		/**
		 * The card on Overview: a suggestion while the feature is off, setup while it is on.
		 *
		 * @return void
		 */
		public static function render_card() {
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}

			$enabled   = wp_ulike_is_feature_enabled( WP_Ulike_Notifications::FEATURE );
			$dismissed = WP_Ulike_Quick_Settings::dismissed();

			if ( ! $enabled && ( ! WP_Ulike_Notifications::is_suggested() || isset( $dismissed[ WP_Ulike_Notifications::HINT ] ) ) ) {
				return;
			}

			$card = array(
				'enabled'    => $enabled,
				'buddypress' => WP_Ulike_Notifications::uses_buddypress(),
				'seen'       => get_option( WP_Ulike_Notification_Bell::SEEN_OPTION ) || get_option( WP_Ulike_Notification_Bell::HEADER_OPTION ),
				'in_header'  => (bool) get_option( WP_Ulike_Notification_Bell::HEADER_OPTION ),
				'can_header' => wp_is_block_theme() && function_exists( 'get_hooked_blocks' ),
				'is_block'   => wp_is_block_theme(),
				'menus'      => $enabled ? self::menus() : array(),
				'settings'   => admin_url( 'admin.php?page=wp-ulike-settings&settings-page=notification-bell' ),
			);

			include WP_ULIKE_ADMIN_DIR . '/includes/templates/notification-bell-card.php';
		}

		/**
		 * Menus the theme shows, and whether each has a bell.
		 *
		 * @return array<int,array{name:string,has:bool}>
		 */
		private static function menus() {
			$menus = array();

			foreach ( array_unique( array_filter( array_intersect_key( get_nav_menu_locations(), get_registered_nav_menus() ) ) ) as $menu_id ) {
				$menu = wp_get_nav_menu_object( $menu_id );
				if ( $menu ) {
					$menus[ (int) $menu->term_id ] = array(
						'name' => $menu->name,
						'has'  => (bool) self::bell_items( $menu->term_id ),
					);
				}
			}

			return $menus;
		}

		/**
		 * @param int $menu_id Menu.
		 * @return int[] Menu items that are a bell.
		 */
		private static function bell_items( $menu_id ) {
			$items = wp_get_nav_menu_items( $menu_id, array( 'post_status' => 'any' ) );

			return wp_list_pluck( wp_list_filter( $items ? $items : array(), array( 'url' => WP_Ulike_Notification_Bell::MENU_URL ) ), 'ID' );
		}

		/**
		 * Buttons on the card.
		 *
		 * @return void
		 */
		public static function handle_setup() {
			check_admin_referer( self::SETUP_ACTION );

			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'Permission denied.', 'wp-ulike' ) );
			}

			$do      = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
			$menu_id = isset( $_POST['menu'] ) ? absint( $_POST['menu'] ) : 0;

			switch ( $do ) {
				case 'on':
					WP_Ulike_Notifications::switch_on();
					break;

				case 'header_on':
					update_option( WP_Ulike_Notification_Bell::HEADER_OPTION, 1, true );
					break;

				case 'header_off':
					delete_option( WP_Ulike_Notification_Bell::HEADER_OPTION );
					delete_option( WP_Ulike_Notification_Bell::SEEN_OPTION );
					break;

				case 'menu_on':
					if ( current_user_can( 'edit_theme_options' ) && is_nav_menu( $menu_id ) && ! self::bell_items( $menu_id ) ) {
						wp_update_nav_menu_item(
							$menu_id,
							0,
							array(
								'menu-item-type'   => 'custom',
								'menu-item-title'  => __( 'Notifications', 'wp-ulike' ),
								'menu-item-url'    => WP_Ulike_Notification_Bell::MENU_URL,
								'menu-item-status' => 'publish',
							)
						);
					}
					break;

				case 'menu_off':
					if ( current_user_can( 'edit_theme_options' ) && is_nav_menu( $menu_id ) ) {
						foreach ( self::bell_items( $menu_id ) as $item_id ) {
							wp_delete_post( $item_id, true );
						}
						delete_option( WP_Ulike_Notification_Bell::SEEN_OPTION );
					}
					break;
			}

			wp_safe_redirect( WP_Ulike_Overview::get_about_url() . '#wp-ulike-bell-card' );
			exit;
		}

		/**
		 * Put one notification in the administrator's own bell.
		 *
		 * @return void
		 */
		public static function handle_test() {
			check_ajax_referer( self::TEST_ACTION, 'nonce' );

			if ( ! current_user_can( 'manage_options' ) || ! WP_Ulike_Notifications::is_enabled() ) {
				wp_send_json_error( null, 403 );
			}

			$user_id = get_current_user_id();
			// A second test should ring again, so start afresh.
			WP_Ulike_Notification_Store::delete_item( 'site', $user_id );
			WP_Ulike_Notification_Store::add(
				array(
					'user_id'   => $user_id,
					'actor_id'  => 0,
					'item_type' => 'site',
					'item_id'   => $user_id,
					'type'      => 'test',
				)
			);

			wp_send_json_success();
		}

		/* Appearance > Menus ---------------------------------------------- */

		/**
		 * @return void
		 */
		public static function add_menu_box() {
			if ( WP_Ulike_Notifications::is_enabled() ) {
				add_meta_box( 'wp-ulike-bell-menu', __( 'WP ULike', 'wp-ulike' ), array( __CLASS__, 'render_menu_box' ), 'nav-menus', 'side', 'low' );
			}
		}

		/**
		 * @return void
		 */
		public static function render_menu_box() {
			?>
			<div id="wp-ulike-bell-items" class="posttypediv">
				<div class="tabs-panel tabs-panel-active">
					<ul class="categorychecklist form-no-clear">
						<li>
							<label class="menu-item-title">
								<input type="checkbox" class="menu-item-checkbox" name="menu-item[-1][menu-item-object-id]" value="-1" checked />
								<?php esc_html_e( 'Notification Bell', 'wp-ulike' ); ?>
							</label>
							<input type="hidden" class="menu-item-type" name="menu-item[-1][menu-item-type]" value="custom" />
							<input type="hidden" class="menu-item-title" name="menu-item[-1][menu-item-title]" value="<?php esc_attr_e( 'Notifications', 'wp-ulike' ); ?>" />
							<input type="hidden" class="menu-item-url" name="menu-item[-1][menu-item-url]" value="<?php echo esc_attr( WP_Ulike_Notification_Bell::MENU_URL ); ?>" />
						</li>
					</ul>
				</div>
				<p class="description"><?php esc_html_e( 'Only logged-in members see it. Add the CSS class show-label to print the name next to the icon.', 'wp-ulike' ); ?></p>
				<p class="button-controls wp-clearfix">
					<span class="add-to-menu">
						<input type="submit" class="button submit-add-to-menu right" value="<?php esc_attr_e( 'Add to Menu', 'wp-ulike' ); ?>" name="add-wp-ulike-bell-menu-item" id="submit-wp-ulike-bell-items" />
						<span class="spinner"></span>
					</span>
				</p>
			</div>
			<?php
		}
	}
}
