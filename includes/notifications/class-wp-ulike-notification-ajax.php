<?php
/**
 * Member notifications: what the browser asks for after the page has loaded.
 *
 * Pages may come from a cache, so they never contain anything about a member.
 * A readable cookie says only that a member is signed in on this browser, which
 * keeps guests from making requests. Every answer is limited to the signed-in
 * member; no request can name someone else.
 *
 * @package WP_ULike
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_Ulike_Notification_Ajax' ) ) {

	final class WP_Ulike_Notification_Ajax {

		const COOKIE = 'wp_ulike_member';
		const NONCE  = 'wp_ulike_bell';

		/**
		 * @return void
		 */
		public static function init() {
			add_action( 'init', array( __CLASS__, 'sync_cookie' ), 20 );
			add_action( 'set_logged_in_cookie', array( __CLASS__, 'on_login' ), 10, 4 );
			add_action( 'clear_auth_cookie', array( __CLASS__, 'clear_cookie' ) );

			foreach ( array( 'count', 'list', 'read' ) as $action ) {
				add_action( 'wp_ajax_wp_ulike_bell_' . $action, array( __CLASS__, $action ) );
				add_action( 'wp_ajax_nopriv_wp_ulike_bell_' . $action, array( __CLASS__, 'signed_out' ) );
			}
		}

		/**
		 * One per site: the sites of a network share their cookies, but not their settings.
		 *
		 * @return string
		 */
		public static function cookie_name() {
			return self::COOKIE . ( is_multisite() ? '_' . get_current_blog_id() : '' );
		}

		/**
		 * Identifies the member's saved badge in the browser. Not a credential.
		 *
		 * @param int $user_id Member.
		 * @return string
		 */
		private static function key( $user_id ) {
			return substr( wp_hash( 'wp_ulike_bell|' . $user_id ), 0, 12 );
		}

		/**
		 * Members already signed in when the feature was switched on, and
		 * browsers whose session ended without a sign-out.
		 *
		 * @return void
		 */
		public static function sync_cookie() {
			if ( wp_doing_cron() || headers_sent() ) {
				return;
			}

			$has  = isset( $_COOKIE[ self::cookie_name() ] ) ? sanitize_key( wp_unslash( $_COOKIE[ self::cookie_name() ] ) ) : '';
			$want = WP_Ulike_Notifications::is_enabled() && is_user_logged_in() ? self::key( get_current_user_id() ) : '';

			if ( $has !== $want ) {
				self::set_cookie( $want );
			}
		}

		/**
		 * @param string $cookie     Cookie value.
		 * @param int    $expire     Grace period end.
		 * @param int    $expiration Session end.
		 * @param int    $user_id    Member.
		 * @return void
		 */
		public static function on_login( $cookie, $expire, $expiration, $user_id ) {
			if ( WP_Ulike_Notifications::is_enabled() ) {
				self::set_cookie( self::key( $user_id ) );
			}
		}

		/**
		 * @return void
		 */
		public static function clear_cookie() {
			if ( isset( $_COOKIE[ self::cookie_name() ] ) ) {
				self::set_cookie( '' );
			}
		}

		/**
		 * @param string $value Empty to remove it.
		 * @return void
		 */
		private static function set_cookie( $value ) {
			if ( headers_sent() ) {
				return;
			}

			setcookie(
				self::cookie_name(),
				$value,
				array(
					'expires'  => '' === $value ? time() - YEAR_IN_SECONDS : time() + 2 * WEEK_IN_SECONDS,
					'path'     => COOKIEPATH ? COOKIEPATH : '/',
					'domain'   => (string) COOKIE_DOMAIN,
					'secure'   => is_ssl(),
					// The bell's script reads it.
					'httponly' => false,
					'samesite' => 'Lax',
				)
			);

			if ( '' === $value ) {
				unset( $_COOKIE[ self::cookie_name() ] );
			} else {
				$_COOKIE[ self::cookie_name() ] = $value;
			}
		}

		/**
		 * The session ended while the page was open or cached.
		 *
		 * @return void
		 */
		public static function signed_out() {
			self::clear_cookie();
			wp_send_json_success( array( 'member' => false ) );
		}

		/**
		 * Unread notifications. Read-only, so it needs no nonce.
		 *
		 * @return void
		 */
		public static function count() {
			self::require_bell();
			wp_send_json_success( self::state() );
		}

		/**
		 * A page of notifications. Read-only, so it needs no nonce.
		 *
		 * @return void
		 */
		public static function list() {
			self::require_bell();
			self::use_page_locale();

			// phpcs:disable WordPress.Security.NonceVerification.Recommended
			$at     = isset( $_GET['at'] ) ? sanitize_text_field( wp_unslash( $_GET['at'] ) ) : '';
			$id     = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
			// phpcs:enable
			$before = $id && preg_match( '/^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$/', $at ) ? array(
				'updated_at' => $at,
				'id'         => $id,
			) : array();

			// Opening the list is the cheap moment to drop what is beyond the limit.
			if ( ! $before ) {
				WP_Ulike_Notification_Store::trim( get_current_user_id(), WP_Ulike_Notifications::limit() );
			}

			$page = WP_Ulike_Notification_Feed::page( get_current_user_id(), $before );

			wp_send_json_success( self::state() + $page + array( 'links' => self::links() ) );
		}

		/**
		 * Mark one notification, or all of them, as read.
		 *
		 * @return void
		 */
		public static function read() {
			self::require_bell();
			self::check_nonce();

			$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked above.
			WP_Ulike_Notification_Store::mark_read( get_current_user_id(), $id );

			wp_send_json_success( self::state() );
		}

		/**
		 * Stops when this site shows no bell, for pages left open or cached from before.
		 *
		 * @return void
		 */
		public static function require_bell() {
			if ( ! WP_Ulike_Notifications::is_enabled() ) {
				self::signed_out();
			}
		}

		/**
		 * Stops when the nonce has expired. The script then asks for a new one and tries once more.
		 *
		 * @return void
		 */
		public static function check_nonce() {
			if ( ! check_ajax_referer( self::NONCE, 'nonce', false ) ) {
				wp_send_json_error( array( 'nonce' => wp_create_nonce( self::NONCE ) ), 403 );
			}
		}

		/**
		 * What every answer carries: the badge, its wording for screen readers, and a fresh nonce.
		 *
		 * @return array{member:bool,count:int,badge:string,label:string,nonce:string}
		 */
		public static function state() {
			self::use_page_locale();
			nocache_headers();

			$count = WP_Ulike_Notification_Store::unread_count( get_current_user_id() );
			$many  = $count > 99;

			return array(
				'member' => true,
				'count'  => $count,
				'badge'  => $many ? number_format_i18n( 99 ) . '+' : number_format_i18n( $count ),
				'label'  => $many
					? __( 'more than 99 unread', 'wp-ulike' )
					/* translators: %s: number of unread notifications */
					: sprintf( _n( '%s unread', '%s unread', $count, 'wp-ulike' ), number_format_i18n( $count ) ),
				'nonce'  => wp_create_nonce( self::NONCE ),
			);
		}

		/**
		 * Links in the panel: "all" at the bottom, "settings" at the top.
		 *
		 * @return object label and url for each.
		 */
		private static function links() {
			return (object) apply_filters( 'wp_ulike_notification_links', array(), get_current_user_id() );
		}

		/**
		 * Answer in the language of the page, not of the member's admin screens.
		 *
		 * @return void
		 */
		public static function use_page_locale() {
			static $done = false;
			if ( $done ) {
				return;
			}
			$done = true;

			$locale = isset( $_REQUEST['locale'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['locale'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( '' !== $locale && $locale !== determine_locale() && in_array( $locale, array_merge( array( 'en_US' ), get_available_languages() ), true ) ) {
				switch_to_locale( $locale );
			}
		}
	}
}
