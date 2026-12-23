<?php
/**
 * Texts a site can reword in Settings > Translations > Strings.
 * // @echo HEADER
 */

// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_Ulike_Texts' ) ) {

	/**
	 * Only reworded texts are saved. They replace the translation when it is
	 * read, so every other text keeps following the language of the site.
	 */
	final class WP_Ulike_Texts {

		/**
		 * Saved keys start with this.
		 */
		const PREFIX = 'text_';

		/**
		 * A value in a text: %s, %d, %1$s. %% is a plain percent sign.
		 */
		const SLOT = '(?:%%|%(?:(\d+)\$)?[sd])';

		/**
		 * Keys of the sentences of the bell.
		 */
		const SENTENCE = '/_(post|comment|item)_(one|two|many|person|people|star|total)$/';

		/**
		 * Reworded texts by domain and original, or null when not read yet.
		 *
		 * @var array|null
		 */
		private static $map = null;

		/**
		 * True while the original wording is needed.
		 *
		 * @var bool
		 */
		private static $paused = false;

		/**
		 * @return void
		 */
		public static function init() {
			foreach ( array( 'wp-ulike', 'wp-ulike-pro' ) as $domain ) {
				add_filter( 'gettext_' . $domain, array( __CLASS__, 'replace' ), 10, 3 );
				add_filter( 'ngettext_' . $domain, array( __CLASS__, 'replace_plural' ), 10, 5 );
			}

			// Another language can have its own wording (WPML, Polylang).
			foreach ( array( 'change_locale', 'wpml_language_has_switched', 'switch_blog', 'add_option_wp_ulike_settings', 'update_option_wp_ulike_settings' ) as $hook ) {
				add_action( $hook, array( __CLASS__, 'forget' ) );
			}

			add_filter( 'wp_ulike_panel_translations', array( __CLASS__, 'add_fields' ), 50 );
			add_filter( 'wp_ulike_optiwich_save_values', array( __CLASS__, 'drop_unchanged' ), 50 );
		}

		/**
		 * Texts by group. Each text is its original wording, or for a text with
		 * a number: singular, plural and the form it replaces (1, 2, or 0 for both).
		 *
		 * Words listed in "direct" have other uses on the site, so only get() reads them.
		 *
		 * @return array<string,array{title:string,domain:string,texts:array,direct?:string[]}>
		 */
		public static function groups() {
			$groups = array();

			if ( wp_ulike_is_feature_enabled( 'notifications' ) ) {
				$groups['bell']       = array(
					'title'  => __( 'Notification Bell', 'wp-ulike' ),
					'domain' => 'wp-ulike',
					'texts'  => array(
						'bell_title'       => 'Notifications',
						'bell_new'         => 'New',
						'bell_earlier'     => 'Earlier',
						'bell_just_now'    => 'Just now',
						'bell_read_all'    => 'Mark all as read',
						'bell_read'        => 'Mark as read',
						'bell_unread'      => 'Unread',
						'bell_more'        => 'More options',
						'bell_close'       => 'Close',
						'bell_loading'     => 'Loading…',
						'bell_empty_title' => 'No notifications yet',
						'bell_empty'       => 'Likes on your posts and comments will show up here.',
						'bell_end'         => 'You are all caught up',
						'bell_error'       => 'Notifications could not be loaded.',
						'bell_failed'      => 'That could not be saved. Please try again.',
						'bell_older'       => 'Show older',
						'bell_retry'       => 'Try again',
						'bell_signed_out'  => 'Log in again to see your notifications.',
						'bell_no_title'    => '(no title)',
						'bell_likes'       => 'Likes',
					),
				);
				$groups['bell_likes'] = array(
					'title'  => __( 'Notification Bell: Likes', 'wp-ulike' ),
					'domain' => 'wp-ulike',
					'texts'  => array(
						'bell_like_post_one'       => '%1$s liked your post %2$s',
						'bell_like_post_two'       => '%1$s and %3$s liked your post %2$s',
						'bell_like_post_many'      => array( '%1$s and %4$s other liked your post %2$s', '%1$s and %4$s others liked your post %2$s', 2 ),
						'bell_like_post_person'    => array( '%4$s person liked your post %2$s', '%4$s people liked your post %2$s', 1 ),
						'bell_like_post_people'    => array( '%4$s person liked your post %2$s', '%4$s people liked your post %2$s', 2 ),
						'bell_like_comment_one'    => '%1$s liked your comment: %2$s',
						'bell_like_comment_two'    => '%1$s and %3$s liked your comment: %2$s',
						'bell_like_comment_many'   => array( '%1$s and %4$s other liked your comment: %2$s', '%1$s and %4$s others liked your comment: %2$s', 2 ),
						'bell_like_comment_person' => array( '%4$s person liked your comment: %2$s', '%4$s people liked your comment: %2$s', 1 ),
						'bell_like_comment_people' => array( '%4$s person liked your comment: %2$s', '%4$s people liked your comment: %2$s', 2 ),
						'bell_like_item_one'       => '%1$s liked %2$s',
						'bell_like_item_two'       => '%1$s and %3$s liked %2$s',
						'bell_like_item_many'      => array( '%1$s and %4$s other liked %2$s', '%1$s and %4$s others liked %2$s', 2 ),
						'bell_like_item_person'    => array( '%4$s person liked %2$s', '%4$s people liked %2$s', 1 ),
						'bell_like_item_people'    => array( '%4$s person liked %2$s', '%4$s people liked %2$s', 2 ),
					),
				);
			}

			$groups['lists'] = array(
				'title'  => __( 'Lists and Dates', 'wp-ulike' ),
				'domain' => 'wp-ulike',
				'direct' => array( 'list_like', 'list_dislike' ),
				'texts'  => array(
					'list_top'            => 'Top',
					'list_posts'          => 'Posts',
					'list_comments'       => 'Comments',
					'list_users'          => 'User(s)',
					'list_activities'     => 'Activities',
					'list_topics'         => 'Topics',
					'list_replies'        => 'Replies',
					'list_like'           => 'Like',
					'list_dislike'        => 'Dislike',
					'list_on'             => 'on',
					'list_today'          => 'Today',
					'list_week'           => 'This week',
					'list_all_time'       => 'All time',
					'list_year'           => 'This year',
					'list_last_year'      => 'Last year',
					'list_month'          => 'This month',
					'list_last_month'     => 'Last month',
					'list_last_week'      => 'Last week',
					'list_yesterday'      => 'Yesterday',
					'list_before'         => 'Day before yesterday',
					'list_last_days'      => 'Last {{count}} days',
					'list_unit_hour'      => 'hour',
					'list_unit_day'       => 'day',
					'list_unit_week'      => 'week',
					'list_unit_month'     => 'month',
				),
			);

			return apply_filters( 'wp_ulike_editable_texts', $groups );
		}

		/**
		 * The site's wording for a word listed in "direct".
		 *
		 * @param string $key     Key without the prefix.
		 * @param string $default Translated word.
		 * @return string
		 */
		public static function get( $key, $default ) {
			$text = wp_ulike_get_option( self::PREFIX . $key );

			return is_string( $text ) && '' !== trim( $text ) ? $text : $default;
		}

		/**
		 * Fill a text somebody typed. PHP stops with an error on a stray % or an
		 * extra placeholder, so the original is used for a text it cannot fill.
		 *
		 * @param string $text     Typed text.
		 * @param string $original Original text.
		 * @param mixed  ...$args  Values.
		 * @return string
		 */
		public static function fill( $text, $original, ...$args ) {
			$safe = self::safe( (string) $text, $original );

			return vsprintf( '' !== $safe ? $safe : $original, $args );
		}

		/**
		 * @param string $translation Translated text.
		 * @param string $text        Original text.
		 * @param string $domain      Text domain.
		 * @return string
		 */
		public static function replace( $translation, $text, $domain ) {
			$map = self::map();

			if ( isset( $map[ $domain ][ $text ]['text'] ) ) {
				return $map[ $domain ][ $text ]['text'];
			}

			// WP ULike Pro repeats some of the words of this plugin.
			return isset( $map['wp-ulike'][ $text ]['text'] ) ? $map['wp-ulike'][ $text ]['text'] : $translation;
		}

		/**
		 * @param string $translation Translated text.
		 * @param string $single      Original singular.
		 * @param string $plural      Original plural.
		 * @param int    $number      Number.
		 * @param string $domain      Text domain.
		 * @return string
		 */
		public static function replace_plural( $translation, $single, $plural, $number, $domain ) {
			$map  = self::map();
			$form = 1 === (int) $number ? 1 : 2;

			if ( isset( $map[ $domain ][ $single ][ $form ] ) ) {
				return $map[ $domain ][ $single ][ $form ];
			}

			return isset( $map[ $domain ][ $single ][0] ) ? $map[ $domain ][ $single ][0] : $translation;
		}

		/**
		 * @return void
		 */
		public static function forget() {
			self::$map = null;
		}

		/**
		 * @return array
		 */
		private static function map() {
			// Languages and plugins are ready on init.
			if ( self::$paused || ! did_action( 'init' ) || self::is_dashboard() ) {
				return array();
			}

			if ( null === self::$map ) {
				self::$map = array();
				$saved     = array();
				foreach ( (array) get_option( 'wp_ulike_settings', array() ) as $key => $value ) {
					if ( 0 === strpos( (string) $key, self::PREFIX ) && is_string( $value ) && '' !== trim( $value ) ) {
						$saved[ $key ] = $value;
					}
				}

				if ( $saved ) {
					self::$paused = true;
					foreach ( self::groups() as $group ) {
						foreach ( $group['texts'] as $key => $text ) {
							if ( ! isset( $saved[ self::PREFIX . $key ] ) || ( isset( $group['direct'] ) && in_array( $key, $group['direct'], true ) ) ) {
								continue;
							}
							$custom = self::safe( $saved[ self::PREFIX . $key ], is_array( $text ) ? $text[1] : $text, self::is_sentence( $key ) );
							if ( '' !== $custom ) {
								self::$map[ $group['domain'] ][ is_array( $text ) ? $text[0] : $text ][ is_array( $text ) ? $text[2] : 'text' ] = $custom;
							}
						}
					}
					self::$paused = false;
				}
			}

			return self::$map;
		}

		/**
		 * The dashboard keeps its own wording, also in what its pages load later
		 * (wp_ulike_*_api). The Customizer preview shows what visitors read.
		 * Emailed links open admin-post.php.
		 *
		 * @return bool
		 */
		private static function is_dashboard() {
			if ( wp_doing_ajax() ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks the wording.
				$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';
				return 'wp_ulike_customizer_preview_api' !== $action && 1 === preg_match( '/^wp_ulike_\w+_api$|^wp_ulike_localization$/', $action );
			}

			return is_admin() && ( ! isset( $GLOBALS['pagenow'] ) || 'admin-post.php' !== $GLOBALS['pagenow'] );
		}

		/**
		 * A typed text the plugin can fill in without an error.
		 *
		 * @param string $text     Typed text.
		 * @param string $original Original text.
		 * @param bool   $keep     Whether a lone % stays single, for texts filled in by the bell.
		 * @return string Empty when it asks for a value the original does not have.
		 */
		private static function safe( $text, $original, $keep = false ) {
			$slots = self::slots( $original );

			if ( array_diff( self::slots( $text ), $slots ) ) {
				return '';
			}

			// Without values the text is printed as it is.
			return $slots && ! $keep ? preg_replace( '/' . self::SLOT . '(*SKIP)(*FAIL)|%/', '%%', $text ) : $text;
		}

		/**
		 * @param string $text Text.
		 * @return int[] Numbers of the values it uses.
		 */
		private static function slots( $text ) {
			$slots = array();
			$next  = 0;

			preg_match_all( '/' . self::SLOT . '/', $text, $found, PREG_SET_ORDER );
			foreach ( $found as $one ) {
				if ( '%%' !== $one[0] ) {
					$slots[] = isset( $one[1] ) ? (int) $one[1] : ++$next;
				}
			}

			return $slots;
		}

		/**
		 * @param string $key Key.
		 * @return bool Whether this is a sentence of the bell about one or more people.
		 */
		private static function is_sentence( $key ) {
			return (bool) preg_match( self::SENTENCE, $key );
		}

		/**
		 * The text in the language of the site, before any rewording.
		 *
		 * @param string|array $text   One text from groups().
		 * @param string       $domain Text domain.
		 * @return string
		 */
		private static function original( $text, $domain ) {
			self::$paused = true;
			// phpcs:disable WordPress.WP.I18n -- Texts from groups(), written out where they are used.
			$value = is_array( $text ) ? _n( $text[0], $text[1], $text[2], $domain ) : __( $text, $domain );
			// phpcs:enable
			self::$paused = false;

			return $value;
		}

		/**
		 * @param array $fields Fields of the Strings page.
		 * @return array
		 */
		public static function add_fields( $fields ) {
			array_unshift(
				$fields,
				array(
					'id'      => 'texts_transfer_note',
					'type'    => 'submessage',
					'style'   => 'info',
					'content' => sprintf(
						'%s <a href="%s"><strong>%s</strong></a>',
						esc_html__( 'Another language? Translate all texts at once, with AI or a file.', 'wp-ulike' ),
						esc_url( admin_url( 'admin.php?page=wp-ulike-about#wp-ulike-texts-dialog' ) ),
						esc_html__( 'Translate texts', 'wp-ulike' )
					),
				)
			);

			foreach ( self::groups() as $id => $group ) {
				$fields[] = array(
					'id'      => 'heading_texts_' . $id,
					'type'    => 'heading',
					'content' => esc_html( $group['title'] ),
				);

				foreach ( $group['texts'] as $key => $text ) {
					$original = self::original( $text, $group['domain'] );
					$fields[] = array(
						'id'      => self::PREFIX . $key,
						'type'    => 'text',
						'default' => $original,
						'title'   => esc_html( self::title( $key, $original ) ),
						'desc'    => esc_html( self::hint( $key, $original ) ),
					);
				}
			}

			return $fields;
		}

		/**
		 * Sentences are named by when they are shown, other texts by themselves.
		 *
		 * @param string $key      Key.
		 * @param string $original Original text.
		 * @return string
		 */
		private static function title( $key, $original ) {
			if ( ! preg_match( self::SENTENCE, $key, $m ) ) {
				return wp_html_excerpt( $original, 60, '…' );
			}

			$about = array(
				'post'    => __( 'Post', 'wp-ulike' ),
				'comment' => __( 'Comment', 'wp-ulike' ),
				'item'    => __( 'Other content', 'wp-ulike' ),
			);
			$who   = array(
				'one'    => __( 'one person', 'wp-ulike' ),
				'two'    => __( 'two people', 'wp-ulike' ),
				'many'   => __( 'three or more people', 'wp-ulike' ),
				'person' => __( 'one person, names hidden', 'wp-ulike' ),
				'people' => __( 'several people, names hidden', 'wp-ulike' ),
				'star'   => __( 'one star', 'wp-ulike' ),
				'total'  => __( 'milestone', 'wp-ulike' ),
			);

			return $about[ $m[1] ] . ': ' . $who[ $m[2] ];
		}

		/**
		 * @param string $key      Key.
		 * @param string $original Original text.
		 * @return string What the placeholders in it stand for.
		 */
		private static function hint( $key, $original ) {
			$meanings = array(
				'%1$s' => __( 'the person', 'wp-ulike' ),
				'%2$s' => __( 'the title', 'wp-ulike' ),
				'%3$s' => __( 'the second person', 'wp-ulike' ),
				'%4$s' => __( 'the number of people', 'wp-ulike' ),
				'%5$s' => __( 'the number', 'wp-ulike' ),
			);
			$used     = array();

			if ( self::is_sentence( $key ) ) {
				foreach ( $meanings as $placeholder => $meaning ) {
					if ( false !== strpos( $original, $placeholder ) ) {
						$used[] = $placeholder . ' = ' . $meaning;
					}
				}
			} elseif ( preg_match_all( '/%(?:\d+\$)?[sd]|\{\{?\w+\}?\}/', $original, $found ) ) {
				/* translators: %s: codes such as %1$s that the site fills in. */
				return sprintf( __( 'Keep %s: it is filled in for you.', 'wp-ulike' ), implode( ', ', $found[0] ) );
			}

			return implode( ', ', $used );
		}

		/**
		 * Save only what was reworded: a saved English default would stop translations.
		 *
		 * @param array $values Settings.
		 * @return array
		 */
		public static function drop_unchanged( $values ) {
			if ( ! is_array( $values ) ) {
				return $values;
			}

			foreach ( self::groups() as $group ) {
				foreach ( $group['texts'] as $key => $text ) {
					$key   = self::PREFIX . $key;
					$value = isset( $values[ $key ] ) && is_string( $values[ $key ] ) ? self::plain( $values[ $key ] ) : '';
					if ( '' === $value || self::plain( self::original( $text, $group['domain'] ) ) === $value ) {
						unset( $values[ $key ] );
					}
				}
			}

			return $values;
		}

		/**
		 * The settings page shows &hellip; as the character itself.
		 *
		 * @param string $text Text.
		 * @return string
		 */
		private static function plain( $text ) {
			return trim( html_entity_decode( $text, ENT_QUOTES, 'UTF-8' ) );
		}
	}
}
