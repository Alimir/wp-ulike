<?php
/**
 * One-time suggestion for sites that already use WP ULike.
 *
 * New features stay off after an update, so this is how an administrator hears
 * about one: on the Dashboard or Plugins screen, one at a time, only when it
 * suits the site, and never again once it was shown.
 *
 * @package WP_ULike
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_Ulike_Feature_Pointer' ) ) {

	class WP_Ulike_Feature_Pointer {

		/**
		 * Quiet time after the welcome or any suggestion, before the next feature is suggested.
		 */
		const PAUSE = 2 * WEEK_IN_SECONDS;

		/**
		 * Likes a site has before a weekly email is worth reading.
		 */
		const SUMMARY_LIKES = 10;

		/**
		 * @return void
		 */
		public static function init() {
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		}

		/**
		 * @param string $hook Admin screen.
		 * @return void
		 */
		public static function enqueue( $hook ) {
			if ( ! in_array( $hook, array( 'index.php', 'plugins.php' ), true ) ) {
				return;
			}

			$feature = self::current();
			if ( ! $feature ) {
				return;
			}

			WP_Ulike_Activation_Pointer::enqueue(
				array(
					'action' => WP_Ulike_Quick_Settings::ACTION,
					'nonce'  => wp_create_nonce( WP_Ulike_Quick_Settings::ACTION ),
					'seen'   => array(
						'key' => 'dismiss',
						'id'  => 'pointer_' . $feature['id'],
					),
					'answer' => array(
						'key' => 'dismiss',
						'id'  => $feature['id'],
					),
					'polite' => true,
				)
			);

			add_action(
				'admin_footer',
				static function () use ( $feature ) {
					include WP_ULIKE_ADMIN_DIR . '/includes/templates/feature-pointer-dialog.php';
				}
			);
		}

		/**
		 * @return array<string,mixed>|null
		 */
		private static function current() {
			if (
				! current_user_can( 'manage_options' )
				|| wp_ulike_is_true( wp_ulike_get_option( 'disable_admin_notice', false ) )
				|| WP_Ulike_Setup_Wizard::is_pending()
				|| WP_Ulike_Activation_Pointer::is_pending()
			) {
				return null;
			}

			// Answers are shared with the Hub's tips and Overview. Having seen a pointer only stops the pointer.
			$answers = WP_Ulike_Quick_Settings::dismissed() + WP_Ulike_Quick_Settings::seen_pointers();
			foreach ( $answers as $id => $time ) {
				if ( preg_match( '/^(feature|pointer)_/', (string) $id ) && (int) $time > time() - self::PAUSE ) {
					return null;
				}
			}

			foreach ( self::features() as $feature ) {
				if ( ! isset( $answers[ $feature['id'] ] ) && ! isset( $answers[ 'pointer_' . $feature['id'] ] ) && call_user_func( $feature['suits'] ) ) {
					return $feature;
				}
			}

			return null;
		}

		/**
		 * Most useful first. "action" is the admin-post action that turns it on, "fields" what it expects.
		 *
		 * @return array<int,array<string,mixed>>
		 */
		private static function features() {
			$features = array(
				array(
					'id'     => WP_Ulike_Notifications::HINT,
					'suits'  => array( 'WP_Ulike_Notifications', 'is_suggested' ),
					'title'  => __( 'Give your members a notification bell', 'wp-ulike' ),
					'text'   => __( 'They see who liked their posts and comments, and have a reason to come back.', 'wp-ulike' ),
					'action' => WP_Ulike_Notification_Admin::SETUP_ACTION,
					'fields' => array( 'do' => 'on' ),
				),
				array(
					'id'     => 'feature_weekly_summary',
					'suits'  => array( __CLASS__, 'suits_summary' ),
					'title'  => __( 'Get your likes by email every Monday', 'wp-ulike' ),
					'text'   => __( 'One short email with your likes and most liked posts of the week.', 'wp-ulike' ),
					'action' => WP_Ulike_Weekly_Summary::SAVE_ACTION,
					'fields' => array( 'weekly_summary' => '1' ),
				),
			);

			/**
			 * Features suggested to administrators once. Return an empty array for none.
			 *
			 * @param array<int,array<string,mixed>> $features id (starting with "feature_"), suits, title, text, action, fields.
			 */
			return (array) apply_filters( 'wp_ulike_feature_pointers', $features );
		}

		/**
		 * @return bool
		 */
		public static function suits_summary() {
			return ! WP_Ulike_Weekly_Summary::is_enabled() && wp_ulike_count_all_logs() >= self::SUMMARY_LIKES;
		}
	}
}
