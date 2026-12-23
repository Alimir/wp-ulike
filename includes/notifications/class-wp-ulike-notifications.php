<?php
/**
 * Member notifications: who gets told about what.
 *
 * @package WP_ULike
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-wp-ulike-notification-store.php';
require_once __DIR__ . '/class-wp-ulike-notification-feed.php';
require_once __DIR__ . '/class-wp-ulike-notification-ajax.php';
require_once __DIR__ . '/class-wp-ulike-notification-bell.php';
require_once __DIR__ . '/class-wp-ulike-notification-privacy.php';
require_once __DIR__ . '/class-wp-ulike-notification-admin.php';

if ( ! class_exists( 'WP_Ulike_Notifications' ) ) {

	final class WP_Ulike_Notifications {

		const FEATURE = 'notifications';

		const CLEANUP_HOOK = 'wp_ulike_notifications_cleanup';

		/**
		 * Finish removing a member who has more than fits in one request.
		 */
		const FORGET_HOOK = 'wp_ulike_notifications_forget';

		/**
		 * The same on every site of a network, which they may have used without joining.
		 */
		const NETWORK_FORGET_HOOK = 'wp_ulike_notifications_forget_network';

		/**
		 * The suggestion to turn it on, dismissed per person like the Hub's tips.
		 */
		const HINT = 'feature_notifications';

		/**
		 * @return void
		 */
		public static function init() {
			add_action( 'wp_ulike_features_saved', array( __CLASS__, 'on_features_saved' ) );
			add_action( 'admin_init', array( __CLASS__, 'maybe_install' ) );

			// These fire only when a vote row was written. wp_ulike_after_process
			// also fires for refused votes, so it is used for removals alone.
			add_action( 'wp_ulike_data_inserted', array( __CLASS__, 'on_vote' ) );
			add_action( 'wp_ulike_data_updated', array( __CLASS__, 'on_vote' ) );
			add_action( 'wp_ulike_after_process', array( __CLASS__, 'on_vote_removed' ), 10, 6 );

			// Cleanup runs even while the feature is off, so nothing stale comes back.
			add_action( 'wp_ulike_log_deleted', array( __CLASS__, 'on_log_deleted' ), 10, 4 );
			add_action( 'deleted_post', array( __CLASS__, 'on_deleted_post' ) );
			add_action( 'deleted_comment', array( __CLASS__, 'on_deleted_comment' ) );
			add_action( 'deleted_user', array( __CLASS__, 'on_deleted_user' ) );
			add_action( 'remove_user_from_blog', array( __CLASS__, 'on_removed_from_blog' ), 10, 2 );
			add_action( 'wpmu_delete_user', array( __CLASS__, 'on_network_delete_user' ) );
			add_action( self::CLEANUP_HOOK, array( __CLASS__, 'cleanup' ) );
			add_action( self::FORGET_HOOK, array( __CLASS__, 'on_deleted_user' ) );
			add_action( self::NETWORK_FORGET_HOOK, array( __CLASS__, 'forget_on_network' ), 10, 2 );

			WP_Ulike_Notification_Ajax::init();
			WP_Ulike_Notification_Bell::init();
			WP_Ulike_Notification_Privacy::init();

			if ( is_admin() ) {
				WP_Ulike_Notification_Admin::init();
			}
		}

		/**
		 * Whether this site shows its members the WP ULike bell.
		 *
		 * @return bool
		 */
		public static function is_enabled() {
			return wp_ulike_is_feature_enabled( self::FEATURE )
				&& WP_Ulike_Notification_Store::installed()
				&& ! self::uses_buddypress();
		}

		/**
		 * Whether members sign in here often enough for a bell to make sense.
		 * Only decides who sees the suggestion; the switch is always in Features.
		 *
		 * @return bool
		 */
		public static function is_suggested() {
			return ! wp_ulike_is_feature_enabled( self::FEATURE )
				&& ( get_option( 'users_can_register' ) || function_exists( 'bp_is_active' ) || class_exists( 'bbPress' ) || is_multi_author() );
		}

		/**
		 * Same as the switch under Overview > Features.
		 *
		 * @return void
		 */
		public static function switch_on() {
			wp_ulike_save_feature_states( array_merge( self::other_features(), array( self::FEATURE ) ) );
		}

		/**
		 * @return void
		 */
		public static function switch_off() {
			wp_ulike_save_feature_states( self::other_features() );
		}

		/**
		 * @return string[] The other features that are on now.
		 */
		private static function other_features() {
			return array_diff( array_filter( array_keys( wp_ulike_get_features() ), 'wp_ulike_is_feature_enabled' ), array( self::FEATURE ) );
		}

		/**
		 * Whether BuddyPress or BuddyBoss can show notifications here.
		 *
		 * @return bool
		 */
		public static function has_buddypress() {
			return function_exists( 'bp_is_active' ) && bp_is_active( 'notifications' );
		}

		/**
		 * Likes go to the BuddyPress bell, which such sites already have in
		 * their header, unless the administrator picked this one.
		 *
		 * @return bool
		 */
		public static function uses_buddypress() {
			return wp_ulike_is_feature_enabled( self::FEATURE )
				&& self::has_buddypress()
				&& 'ulike' !== wp_ulike_get_option( 'notification_channel', 'buddypress' );
		}

		/**
		 * Whether notifications say who liked, or only how many people.
		 *
		 * @return bool
		 */
		public static function shows_names() {
			return (bool) apply_filters( 'wp_ulike_notification_show_names', wp_ulike_is_true( wp_ulike_get_option( 'notification_show_names', true ) ) );
		}

		/**
		 * Kinds of notification this site can show, with a label for each.
		 *
		 * @return array<string,string>
		 */
		public static function types() {
			return (array) apply_filters(
				'wp_ulike_notification_types',
				array(
					'like' => __( 'Likes', 'wp-ulike' ),
					'test' => __( 'Test notification', 'wp-ulike' ),
				)
			);
		}

		/**
		 * Days a notification is kept after the last thing that happened on it.
		 *
		 * @return int
		 */
		public static function retention() {
			$days = (int) wp_ulike_get_option( 'notification_retention', 90 );

			return max( 1, (int) apply_filters( 'wp_ulike_notification_retention', $days > 0 ? $days : 90 ) );
		}

		/**
		 * Notifications kept for each member, newest first.
		 *
		 * @return int
		 */
		public static function limit() {
			return max( 50, (int) apply_filters( 'wp_ulike_notification_limit', 500 ) );
		}

		/**
		 * Daily cleanup in small batches. A large backlog continues a minute later.
		 *
		 * @return void
		 */
		public static function cleanup() {
			if ( ! WP_Ulike_Notification_Store::installed() ) {
				return;
			}

			$until = time() + 15;
			$days  = self::retention();

			do {
				$deleted = WP_Ulike_Notification_Store::delete_older_than( $days );
			} while ( WP_Ulike_Notification_Store::BATCH === $deleted && time() < $until );

			if ( WP_Ulike_Notification_Store::BATCH === $deleted ) {
				wp_schedule_single_event( time() + MINUTE_IN_SECONDS, self::CLEANUP_HOOK );
			}
		}

		/**
		 * @param array $changed Feature keys whose state changed.
		 * @return void
		 */
		public static function on_features_saved( $changed ) {
			if ( in_array( self::FEATURE, (array) $changed, true ) ) {
				self::maybe_install();
			}
		}

		/**
		 * Tables and cleanup follow the switch. Runs in the admin too, for sites
		 * where the switch was turned on by code, and for later schemas.
		 *
		 * @return void
		 */
		public static function maybe_install() {
			$scheduled = wp_next_scheduled( self::CLEANUP_HOOK );

			if ( wp_ulike_is_feature_enabled( self::FEATURE ) ) {
				WP_Ulike_Notification_Store::install();
				if ( ! $scheduled ) {
					wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CLEANUP_HOOK );
				}
			} elseif ( $scheduled && ! WP_Ulike_Notification_Store::installed() ) {
				wp_clear_scheduled_hook( self::CLEANUP_HOOK );
			}
		}

		/**
		 * Content types that can notify their authors: post type names, plus "comment".
		 *
		 * @return string[]
		 */
		public static function available_types() {
			$types   = array_values( array_diff( get_post_types( array( 'public' => true ) ), array( 'attachment' ) ) );
			$types[] = 'comment';

			// bbPress replies are not listed as public but are written by members.
			if ( function_exists( 'bbp_get_reply_post_type' ) ) {
				$types[] = bbp_get_reply_post_type();
			}

			return array_values( array_unique( $types ) );
		}

		/**
		 * Content types that do notify. The setting lists exceptions, so a type
		 * added later works without another visit to Settings.
		 *
		 * @return string[]
		 */
		public static function content_types() {
			$types = array_diff( self::available_types(), (array) wp_ulike_get_option( 'notification_exclude_types', array() ) );

			return array_values( (array) apply_filters( 'wp_ulike_notification_content_types', $types ) );
		}

		/**
		 * Whether an item may be mentioned to its author. Drafts, private,
		 * password protected and missing content never are.
		 *
		 * @param string $item_type post, comment or topic.
		 * @param int    $item_id   Item ID.
		 * @param int    $user_id   Who would be told.
		 * @return bool
		 */
		public static function is_listable( $item_type, $item_id, $user_id = 0 ) {
			if ( 'site' === $item_type ) {
				$listable = true;
			} elseif ( 'comment' === $item_type ) {
				$comment  = get_comment( $item_id );
				$listable = $comment
					&& '1' === (string) $comment->comment_approved
					&& self::is_listable( 'post', (int) $comment->comment_post_ID, $user_id );
			} elseif ( 'post' === $item_type || 'topic' === $item_type ) {
				$post     = get_post( $item_id );
				$listable = $post
					&& post_type_exists( $post->post_type )
					&& '' === $post->post_password
					&& is_post_status_viewable( get_post_status( $post ) );

				if ( $listable && 'topic' === $item_type && function_exists( 'bbp_user_can_view_forum' ) ) {
					$forum_id = function_exists( 'bbp_is_reply' ) && bbp_is_reply( $post->ID )
						? bbp_get_reply_forum_id( $post->ID )
						: bbp_get_topic_forum_id( $post->ID );
					$listable = empty( $forum_id ) || bbp_user_can_view_forum(
						array(
							'user_id'  => $user_id,
							'forum_id' => $forum_id,
						)
					);
				}
			} else {
				$listable = false;
			}

			return (bool) apply_filters( 'wp_ulike_notification_is_listable', $listable, $item_type, $item_id, $user_id );
		}

		/**
		 * The member who wrote an item, when that item notifies.
		 *
		 * @param string $item_type post, comment or topic.
		 * @param int    $item_id   Item ID.
		 * @return int User ID, 0 for nobody.
		 */
		public static function recipient( $item_type, $item_id ) {
			$author = 0;
			$types  = self::content_types();

			if ( 'comment' === $item_type ) {
				$comment = get_comment( $item_id );
				if ( $comment && in_array( 'comment', $types, true ) && in_array( $comment->comment_type, array( '', 'comment', 'review' ), true ) ) {
					$author = (int) $comment->user_id;
				}
			} elseif ( 'post' === $item_type || 'topic' === $item_type ) {
				$post = get_post( $item_id );
				if ( $post && in_array( $post->post_type, $types, true ) ) {
					$author = (int) $post->post_author;
				}
			}

			return (int) apply_filters( 'wp_ulike_notification_recipient', $author, $item_type, $item_id );
		}

		/**
		 * Tell someone about something. Add-ons use this for their own types.
		 *
		 * @param array{user_id:int,actor_id:int,item_type:string,item_id:int,type:string,detail?:string} $args
		 * @return bool True when the recipient has something new to read.
		 */
		public static function notify( array $args ) {
			$args = apply_filters( 'wp_ulike_notification_args', $args );

			if ( ! self::is_enabled() || ! is_array( $args ) || empty( $args['user_id'] ) || empty( $args['item_id'] )
				|| empty( $args['item_type'] ) || empty( $args['type'] ) || ! isset( $args['actor_id'] ) ) {
				return false;
			}

			// Never about yourself, and only to and from accounts that exist.
			if ( (int) $args['user_id'] === (int) $args['actor_id'] || ! get_userdata( $args['user_id'] ) ) {
				return false;
			}

			if ( ! self::is_listable( $args['item_type'], $args['item_id'], $args['user_id'] ) ) {
				return false;
			}

			$added = WP_Ulike_Notification_Store::add( $args );

			if ( $added ) {
				do_action( 'wp_ulike_notification_added', $args );
			}

			return $added;
		}

		/**
		 * Take one person off a notification. Works whatever the settings are now,
		 * so nothing withdrawn is left behind.
		 *
		 * @param array{actor_id:int,item_type:string,item_id:int,type:string} $args
		 * @return void
		 */
		public static function unnotify( array $args ) {
			if ( WP_Ulike_Notification_Store::installed() ) {
				WP_Ulike_Notification_Store::remove( $args );
			}
		}

		/**
		 * A like or unlike was saved.
		 *
		 * @param array $vote Row written: item_id, type, user_id, status.
		 * @return void
		 */
		public static function on_vote( $vote ) {
			if ( ! is_array( $vote ) || empty( $vote['item_id'] ) || empty( $vote['type'] ) ) {
				return;
			}

			$args = self::like_args( $vote['item_id'], $vote['type'], isset( $vote['user_id'] ) ? $vote['user_id'] : 0 );
			if ( ! $args ) {
				return;
			}

			if ( ! isset( $vote['status'] ) || 'like' !== $vote['status'] ) {
				self::unnotify( $args );
			} elseif ( self::is_enabled() ) {
				self::notify( $args + array( 'user_id' => self::recipient( $args['item_type'], $args['item_id'] ) ) );
			}
		}

		/**
		 * A vote deleted outright (REST API) reaches this hook with no status.
		 *
		 * @param int    $item_id Item ID.
		 * @param string $key     Vote key.
		 * @param mixed  $user_id Voter.
		 * @param string $status  Empty after a deletion.
		 * @param int    $has_log Whether the voter had voted before.
		 * @param string $slug    Item type.
		 * @return void
		 */
		public static function on_vote_removed( $item_id, $key, $user_id, $status, $has_log = 0, $slug = '' ) {
			$args = empty( $status ) ? self::like_args( $item_id, $slug, $user_id ) : null;
			if ( $args ) {
				self::unnotify( $args );
			}
		}

		/**
		 * @param int    $item_id Item ID.
		 * @param string $type    Item type.
		 * @param mixed  $user_id Voter.
		 * @return array|null Null for guests.
		 */
		private static function like_args( $item_id, $type, $user_id ) {
			// Guests carry a number derived from their IP, so ask WordPress who this is.
			$actor = get_current_user_id();
			if ( ! $actor || (int) $user_id !== $actor ) {
				return null;
			}

			return array(
				'actor_id'  => $actor,
				'item_type' => WP_Ulike_Pulse_Registry::normalize_item_type( $type ),
				'item_id'   => absint( $item_id ),
				'type'      => 'like',
			);
		}

		/**
		 * An administrator removed a vote from the logs.
		 *
		 * @param int    $item_id   Item ID.
		 * @param string $item_type Item type.
		 * @param int    $user_id   Voter.
		 * @param string $kind      vote, or an add-on's kind.
		 * @return void
		 */
		public static function on_log_deleted( $item_id, $item_type, $user_id, $kind = 'vote' ) {
			if ( 'vote' === $kind ) {
				self::unnotify(
					array(
						'actor_id'  => (int) $user_id,
						'item_type' => $item_type,
						'item_id'   => (int) $item_id,
						'type'      => 'like',
					)
				);
			}
		}

		/**
		 * @param int $post_id Post ID.
		 * @return void
		 */
		public static function on_deleted_post( $post_id ) {
			if ( WP_Ulike_Notification_Store::installed() ) {
				WP_Ulike_Notification_Store::delete_item( 'post', $post_id );
				WP_Ulike_Notification_Store::delete_item( 'topic', $post_id );
			}
		}

		/**
		 * @param int $comment_id Comment ID.
		 * @return void
		 */
		public static function on_deleted_comment( $comment_id ) {
			if ( WP_Ulike_Notification_Store::installed() ) {
				WP_Ulike_Notification_Store::delete_item( 'comment', $comment_id );
			}
		}

		/**
		 * A few seconds now, and the rest in the background.
		 *
		 * @param int $user_id User ID.
		 * @return void
		 */
		public static function on_deleted_user( $user_id ) {
			if ( ! WP_Ulike_Notification_Store::installed() ) {
				return;
			}

			$until = time() + 5;
			do {
				$left = WP_Ulike_Notification_Store::forget_user( $user_id );
			} while ( $left && time() < $until );

			if ( $left ) {
				wp_schedule_single_event( time() + MINUTE_IN_SECONDS, self::FORGET_HOOK, array( (int) $user_id ) );
			}
		}

		/**
		 * @param int $user_id User ID.
		 * @param int $blog_id Site the member leaves.
		 * @return void
		 */
		public static function on_removed_from_blog( $user_id, $blog_id = 0 ) {
			if ( ! $blog_id || ! is_multisite() ) {
				self::on_deleted_user( $user_id );
				return;
			}

			switch_to_blog( $blog_id );
			self::on_deleted_user( $user_id );
			restore_current_blog();
		}

		/**
		 * @param int $user_id User ID.
		 * @return void
		 */
		public static function on_network_delete_user( $user_id ) {
			wp_schedule_single_event( time(), self::NETWORK_FORGET_HOOK, array( (int) $user_id, 0 ) );
		}

		/**
		 * @param int $user_id User ID.
		 * @param int $offset  Sites already visited.
		 * @return void
		 */
		public static function forget_on_network( $user_id, $offset = 0 ) {
			$sites = get_sites(
				array(
					'fields'  => 'ids',
					'number'  => 100,
					'offset'  => $offset,
					'orderby' => 'id',
				)
			);

			foreach ( $sites as $site_id ) {
				self::on_removed_from_blog( $user_id, $site_id );
			}

			if ( 100 === count( $sites ) ) {
				wp_schedule_single_event( time() + MINUTE_IN_SECONDS, self::NETWORK_FORGET_HOOK, array( (int) $user_id, $offset + 100 ) );
			}
		}
	}
}
