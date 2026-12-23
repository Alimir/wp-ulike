<?php
/**
 * Overview quick switches: the few settings people most often change, saved in place.
 *
 * Rows only appear when they make sense for this site (no WooCommerce row without
 * WooCommerce, no placement rows while Pro's Display Automation places buttons).
 * They write the same keys as the setup wizard and Settings, so the three never disagree.
 *
 * @package WP_ULike
 */

if ( ! defined( 'ABSPATH' ) ) {
	die();
}

if ( ! class_exists( 'WP_Ulike_Quick_Settings' ) ) {

	class WP_Ulike_Quick_Settings {

		const ACTION = 'wp_ulike_quick_setting';

		const SEEN_META_KEY = 'wp_ulike_seen_pointers';

		public static function init() {
			add_action( 'wp_ajax_' . self::ACTION, array( __CLASS__, 'handle' ) );
		}

		/**
		 * Switches worth showing: only settings that are in the state that causes the most
		 * "the button never shows up" reports. Everything else lives in Settings.
		 *
		 * Each: key, label, desc, on, hint (why it is suggested).
		 *
		 * @return array<int, array<string, mixed>>
		 */
		public static function rows() {
			if ( ! current_user_can( 'manage_options' ) || ! class_exists( 'wp_ulike_setting_repo' ) ) {
				return array();
			}

			$rows = array();

			// Pro places buttons through Display Automation, so these would only confuse.
			if ( ! defined( 'WP_ULIKE_PRO_VERSION' ) ) {
				if ( ! wp_ulike_setting_repo::isAutoDisplayOn( 'post' ) ) {
					$rows[] = array(
						'key'   => 'posts',
						'label' => __( 'Buttons on posts', 'wp-ulike' ),
						'desc'  => '',
						'on'    => false,
						'hint'  => __( 'Off: posts show no button unless you place one yourself.', 'wp-ulike' ),
					);
				} else {
					$show  = wp_ulike_setting_repo::convertHideFiltersToShowOn( wp_ulike_setting_repo::getPostAutoDisplayFilters() );
					$count = (int) ( wp_count_posts( 'post' )->publish ?? 0 );
					if ( $count >= 20 && ! ( in_array( 'home', $show, true ) && in_array( 'archive', $show, true ) ) ) {
						$rows[] = array(
							'key'   => 'lists',
							'label' => __( 'Buttons on home and archives', 'wp-ulike' ),
							'desc'  => '',
							'on'    => false,
							'hint'  => __( 'You publish a lot, and many visitors only browse lists.', 'wp-ulike' ),
						);
					}
				}
			}

			/**
			 * Suggested switches. Add-ons can add rows: key, label, desc, on, hint, and handle the
			 * change on `wp_ulike_quick_setting_{key}` (receives bool).
			 *
			 * @param array<int, array<string, mixed>> $rows Rows.
			 */
			return (array) apply_filters( 'wp_ulike_quick_settings', $rows );
		}

		/**
		 * Tips and announcements this user has answered, and when. The Hub keeps the same list.
		 *
		 * @return array<string,int>
		 */
		public static function dismissed() {
			$dismissed = get_user_option( WP_Ulike_Hub::HINTS_META_KEY );

			return is_array( $dismissed ) ? $dismissed : array();
		}

		/**
		 * Admin menu pointers this user has seen. Kept for all sites of a network, so
		 * the same one does not open again on the next site.
		 *
		 * @return array<string, int>
		 */
		public static function seen_pointers() {
			$seen = get_user_meta( get_current_user_id(), self::SEEN_META_KEY, true );

			return is_array( $seen ) ? $seen : array();
		}

		/**
		 * @param string $id Tip or announcement.
		 * @return void
		 */
		public static function dismiss( $id ) {
			if ( 0 === strpos( $id, 'pointer_' ) ) {
				$seen        = self::seen_pointers();
				$seen[ $id ] = time();
				update_user_meta( get_current_user_id(), self::SEEN_META_KEY, $seen );
				return;
			}

			$dismissed        = self::dismissed();
			$dismissed[ $id ] = time();
			if ( count( $dismissed ) > 50 ) {
				asort( $dismissed );
				$dismissed = array_slice( $dismissed, -50, null, true );
			}
			update_user_option( get_current_user_id(), WP_Ulike_Hub::HINTS_META_KEY, $dismissed );
		}

		public static function handle() {
			check_ajax_referer( self::ACTION, 'nonce' );

			if ( ! current_user_can( 'manage_options' ) ) {
				wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'wp-ulike' ) ), 403 );
			}

			$key = isset( $_POST['key'] ) ? sanitize_key( wp_unslash( $_POST['key'] ) ) : '';

			// Hide an announcement or the Pro card for this user. Shares the Hub's list, so a team
			// message dismissed here stays dismissed there too.
			if ( 'dismiss' === $key ) {
				$id = isset( $_POST['id'] ) ? sanitize_key( wp_unslash( $_POST['id'] ) ) : '';
				if ( ! preg_match( '/^(news_\d+|ov_pro_pitch|(pointer_)?feature_[a-z_]+)$/', $id ) || ! class_exists( 'WP_Ulike_Hub' ) ) {
					wp_send_json_error( array( 'message' => __( 'Unknown setting.', 'wp-ulike' ) ) );
				}
				self::dismiss( $id );
				wp_send_json_success();
			}

			$on  = isset( $_POST['on'] ) && in_array( sanitize_key( wp_unslash( $_POST['on'] ) ), array( '1', 'true', 'on' ), true );

			$settings = get_option( 'wp_ulike_settings', array() );
			$settings = is_array( $settings ) ? $settings : array();
			$posts    = isset( $settings['posts_group'] ) && is_array( $settings['posts_group'] ) ? $settings['posts_group'] : array();
			$handled  = true;

			$show_on = wp_ulike_setting_repo::convertHideFiltersToShowOn(
				isset( $posts['auto_display_filter'] ) ? $posts['auto_display_filter'] : wp_ulike_setting_repo::getAutoDisplayFilterDefault()
			);
			$toggle  = static function ( $show_on, $items, $on ) {
				return array_values( $on ? array_unique( array_merge( $show_on, $items ) ) : array_diff( $show_on, $items ) );
			};

			switch ( $key ) {
				case 'posts':
					$posts['enable_auto_display'] = $on;
					break;
				case 'lists':
					$show_on                           = $toggle( $show_on, array( 'home', 'archive', 'category', 'tag', 'author' ), $on );
					$posts['auto_display_filter']      = wp_ulike_setting_repo::convertShowOnToHideFilters( $show_on );
					// Many themes print excerpts on lists, which skip the_content.
					$posts['auto_display_on_excerpts'] = $on ? true : ( $posts['auto_display_on_excerpts'] ?? false );
					break;
				default:
					$handled = false;
			}

			if ( $handled ) {
				$settings['posts_group'] = $posts;
				update_option( 'wp_ulike_settings', $settings, 'no' );
				do_action( 'wp_ulike_settings_saved', $settings );
			} elseif ( has_action( 'wp_ulike_quick_setting_' . $key ) ) {
				do_action( 'wp_ulike_quick_setting_' . $key, $on );
			} else {
				wp_send_json_error( array( 'message' => __( 'Unknown setting.', 'wp-ulike' ) ) );
			}

			wp_send_json_success();
		}
	}
}
