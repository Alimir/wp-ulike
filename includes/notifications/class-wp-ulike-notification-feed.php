<?php
/**
 * Member notifications: turns stored notices into what the bell shows.
 *
 * @package WP_ULike
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_Ulike_Notification_Feed' ) ) {

	final class WP_Ulike_Notification_Feed {

		const PER_PAGE = 15;

		/**
		 * Pages read in one request when items on them can no longer be shown.
		 */
		const MAX_PAGES = 4;

		/**
		 * A page of a member's notifications.
		 *
		 * @param int                             $user_id Member.
		 * @param array{updated_at:string,id:int} $before  Last row already shown.
		 * @param int                             $limit   Page size.
		 * @return array{items:array<int,array<string,mixed>>,next:?array{at:string,id:int}}
		 */
		public static function page( $user_id, array $before = array(), $limit = self::PER_PAGE ) {
			$items = array();
			$next  = null;
			$gone  = array();

			for ( $i = 0; $i < self::MAX_PAGES; $i++ ) {
				// One extra row tells whether there is more.
				$notices = WP_Ulike_Notification_Store::get_page( $user_id, $limit + 1, $before );
				$more    = count( $notices ) > $limit;
				$notices = array_slice( $notices, 0, $limit );

				self::prime_caches( $notices );

				foreach ( $notices as $notice ) {
					$item = self::item( $notice );
					if ( $item ) {
						$items[] = $item;
					} elseif ( $notice->is_unread ) {
						$gone[] = (int) $notice->id;
					}
				}

				$last = end( $notices );
				$next = $more && $last ? array(
					'at' => $last->updated_at,
					'id' => (int) $last->id,
				) : null;

				if ( $items || ! $next ) {
					break;
				}

				$before = array(
					'updated_at' => $next['at'],
					'id'         => $next['id'],
				);
			}

			// Unpublished since: it is not listed, so the badge must not count it either.
			if ( $gone ) {
				WP_Ulike_Notification_Store::mark_read( $user_id, $gone );
			}

			return array(
				'items' => $items,
				'next'  => $next,
			);
		}

		/**
		 * What a member has not read yet, newest first. For summaries sent by an add-on.
		 *
		 * @param int $user_id Member.
		 * @param int $since   Unix time.
		 * @return array[]
		 */
		public static function unread_since( $user_id, $since ) {
			$notices = WP_Ulike_Notification_Store::unread_since( $user_id, $since );
			self::prime_caches( $notices );

			return array_values( array_filter( array_map( array( __CLASS__, 'item' ), $notices ) ) );
		}

		/**
		 * One notification, ready for the panel, or null when it may not be shown.
		 *
		 * @param object $notice Stored row.
		 * @return array<string,mixed>|null
		 */
		public static function item( $notice ) {
			if ( ! WP_Ulike_Notifications::is_listable( $notice->item_type, (int) $notice->item_id, (int) $notice->user_id ) ) {
				return null;
			}

			$item = self::describe( $notice->item_type, (int) $notice->item_id ) + self::people( $notice ) + array(
				'id'      => (int) $notice->id,
				'type'    => $notice->type,
				'unread'  => (bool) $notice->is_unread,
				'time'    => (int) strtotime( $notice->updated_at . ' UTC' ),
				'icon'    => 'heart',
				'badge'   => '',
				'text'    => '',
				'actions' => array(),
			);

			if ( 'like' === $notice->type ) {
				$item['text'] = self::like_sentence( $item['noun'], $item['count'], (bool) $item['name'], (bool) $item['name2'] );
			} elseif ( 'test' === $notice->type ) {
				$item['text']  = __( 'Your bell works! New likes on your posts and comments will show up here.', 'wp-ulike' );
				$item['icon']  = 'bell';
				$item['faces'] = array();
			}

			/**
			 * A notification before it reaches the bell. Add-ons fill in "text"
			 * for their own types; items without text are not shown.
			 *
			 * The text may use %1$s (person), %2$s (item title), %3$s (second
			 * person) and %4$s (number of people, already formatted).
			 *
			 * @param array<string,mixed> $item   Notification.
			 * @param object              $notice Stored row.
			 */
			$item = apply_filters( 'wp_ulike_notification_item', $item, $notice );

			return is_array( $item ) && ! empty( $item['text'] ) ? $item : null;
		}

		/**
		 * Who is behind a notice. Empty names when the site hides them.
		 *
		 * @param object $notice Stored row.
		 * @return array{name:string,name2:string,others:string,count:int,faces:string[]}
		 */
		public static function people( $notice ) {
			$count = (int) $notice->actors;
			$names = array( '', '' );
			$faces = array();

			if ( WP_Ulike_Notifications::shows_names() ) {
				foreach ( array( (int) $notice->actor_id, (int) $notice->actor2_id ) as $i => $user_id ) {
					$user = $user_id && $i < $count ? get_userdata( $user_id ) : false;
					if ( $user ) {
						$names[ $i ] = self::plain( $user->display_name );
						$faces[]     = (string) get_avatar_url( $user_id, array( 'size' => 88 ) );
					}
				}
			}

			// Two people are both named, unless one account is gone. Otherwise the first is named and the rest counted.
			$name2  = 2 === $count && $names[0] ? $names[1] : '';
			$others = $names[0] ? $count - ( $name2 ? 2 : 1 ) : $count;

			return array(
				'name'   => $names[0],
				'name2'  => $name2,
				'others' => number_format_i18n( max( 0, $others ) ),
				'count'  => $count,
				'faces'  => array_values( array_filter( $faces ) ),
			);
		}

		/**
		 * @param string $noun  post, comment or item.
		 * @param int    $count People.
		 * @param bool   $named Whether the first person is named.
		 * @param bool   $pair  Whether two people are named.
		 * @return string
		 */
		private static function like_sentence( $noun, $count, $named, $pair ) {
			$others = $count - 1;

			if ( 'comment' === $noun ) {
				if ( ! $named ) {
					/* translators: 2: comment excerpt, 4: number of people */
					return _n( '%4$s person liked your comment: %2$s', '%4$s people liked your comment: %2$s', $count, 'wp-ulike' );
				}
				if ( $pair ) {
					/* translators: 1: person, 2: comment excerpt, 3: second person */
					return __( '%1$s and %3$s liked your comment: %2$s', 'wp-ulike' );
				}
				if ( $others > 0 ) {
					/* translators: 1: person, 2: comment excerpt, 4: number of other people */
					return _n( '%1$s and %4$s other liked your comment: %2$s', '%1$s and %4$s others liked your comment: %2$s', $others, 'wp-ulike' );
				}
				/* translators: 1: person, 2: comment excerpt */
				return __( '%1$s liked your comment: %2$s', 'wp-ulike' );
			}

			if ( 'post' === $noun ) {
				if ( ! $named ) {
					/* translators: 2: post title, 4: number of people */
					return _n( '%4$s person liked your post %2$s', '%4$s people liked your post %2$s', $count, 'wp-ulike' );
				}
				if ( $pair ) {
					/* translators: 1: person, 2: post title, 3: second person */
					return __( '%1$s and %3$s liked your post %2$s', 'wp-ulike' );
				}
				if ( $others > 0 ) {
					/* translators: 1: person, 2: post title, 4: number of other people */
					return _n( '%1$s and %4$s other liked your post %2$s', '%1$s and %4$s others liked your post %2$s', $others, 'wp-ulike' );
				}
				/* translators: 1: person, 2: post title */
				return __( '%1$s liked your post %2$s', 'wp-ulike' );
			}

			// Products, topics and other types: the title alone reads naturally in every language.
			if ( ! $named ) {
				/* translators: 2: item title, 4: number of people */
				return _n( '%4$s person liked %2$s', '%4$s people liked %2$s', $count, 'wp-ulike' );
			}
			if ( $pair ) {
				/* translators: 1: person, 2: item title, 3: second person */
				return __( '%1$s and %3$s liked %2$s', 'wp-ulike' );
			}
			if ( $others > 0 ) {
				/* translators: 1: person, 2: item title, 4: number of other people */
				return _n( '%1$s and %4$s other liked %2$s', '%1$s and %4$s others liked %2$s', $others, 'wp-ulike' );
			}
			/* translators: 1: person, 2: item title */
			return __( '%1$s liked %2$s', 'wp-ulike' );
		}

		/**
		 * The sentence as plain text, for emails and exports.
		 *
		 * @param array<string,mixed> $item Notification.
		 * @return string
		 */
		public static function plain_sentence( array $item ) {
			return strtr(
				$item['text'],
				array(
					'%1$s' => $item['name'],
					'%2$s' => $item['title'],
					'%3$s' => $item['name2'],
					'%4$s' => $item['others'],
				)
			);
		}

		/**
		 * @param string $item_type post, comment, topic or site.
		 * @param int    $item_id   Item ID.
		 * @return array{noun:string,title:string,url:string,thumb:string}
		 */
		public static function describe( $item_type, $item_id ) {
			if ( 'site' === $item_type ) {
				return array(
					'noun'  => 'site',
					'title' => '',
					'url'   => '',
					'thumb' => '',
				);
			}

			if ( 'comment' === $item_type ) {
				$comment = get_comment( $item_id );

				return array(
					'noun'  => 'comment',
					'title' => self::excerpt( $comment->comment_content ),
					'url'   => (string) get_comment_link( $comment ),
					'thumb' => (string) get_the_post_thumbnail_url( (int) $comment->comment_post_ID, 'thumbnail' ),
				);
			}

			$title = self::plain( get_the_title( $item_id ) );
			$url   = (string) get_permalink( $item_id );
			$noun  = 'post' === get_post_type( $item_id ) ? 'post' : 'item';

			if ( function_exists( 'bbp_is_reply' ) && bbp_is_reply( $item_id ) ) {
				$title = self::excerpt( get_post_field( 'post_content', $item_id ) );
				$url   = (string) bbp_get_reply_url( $item_id );
			}

			return array(
				'noun'  => $noun,
				'title' => '' !== $title ? $title : __( '(no title)', 'wp-ulike' ),
				'url'   => $url,
				'thumb' => (string) get_the_post_thumbnail_url( $item_id, 'thumbnail' ),
			);
		}

		/**
		 * @param string $text Raw text.
		 * @return string
		 */
		private static function plain( $text ) {
			return trim( html_entity_decode( wp_strip_all_tags( (string) $text, true ), ENT_QUOTES, 'UTF-8' ) );
		}

		/**
		 * @param string $text Raw content.
		 * @return string
		 */
		private static function excerpt( $text ) {
			return self::plain( wp_html_excerpt( strip_shortcodes( (string) $text ), 80, '…' ) );
		}

		/**
		 * Load every post, comment, thumbnail and member on the page in a few queries.
		 *
		 * @param object[] $notices Rows.
		 * @return void
		 */
		private static function prime_caches( array $notices ) {
			$posts    = array();
			$comments = array();
			$users    = array();

			foreach ( $notices as $notice ) {
				if ( 'comment' === $notice->item_type ) {
					$comments[] = (int) $notice->item_id;
				} elseif ( 'site' !== $notice->item_type ) {
					$posts[] = (int) $notice->item_id;
				}
				$users[] = (int) $notice->actor_id;
				$users[] = (int) $notice->actor2_id;
			}

			if ( $comments ) {
				_prime_comment_caches( $comments, false );
				foreach ( $comments as $comment_id ) {
					$comment = get_comment( $comment_id );
					if ( $comment ) {
						$posts[] = (int) $comment->comment_post_ID;
					}
				}
			}

			$posts = array_unique( $posts );
			if ( $posts ) {
				_prime_post_caches( $posts );
				$thumbnails = array_filter( array_map( 'intval', array_map( 'get_post_thumbnail_id', $posts ) ) );
				if ( $thumbnails ) {
					_prime_post_caches( array_unique( $thumbnails ), false );
				}
			}

			$users = array_unique( array_filter( $users ) );
			if ( $users && WP_Ulike_Notifications::shows_names() ) {
				cache_users( $users );
			}
		}
	}
}
