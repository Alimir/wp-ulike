<?php
/**
 * Member notifications: tables and queries.
 *
 * Two tables. `ulike_notices` holds one row per recipient, item and type, so
 * the badge and the list are single index reads however many people liked.
 * `ulike_notice_actors` holds one row per person on a notice. It keeps the
 * count honest, makes "like, unlike, like" silent, and lets a member be
 * removed from every notice.
 *
 * @package WP_ULike
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_Ulike_Notification_Store' ) ) {

	// Table names come from $wpdb->prefix and fixed suffixes; every value is prepared.
	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
	final class WP_Ulike_Notification_Store {

		const DB_VERSION = '1';
		const DB_OPTION  = 'wp_ulike_notifications_db';

		/**
		 * Rows handled per batch when removing a member.
		 */
		const BATCH = 500;

		const CACHE_GROUP = 'wp_ulike_bell';

		/**
		 * @return string
		 */
		public static function notices_table() {
			global $wpdb;
			return $wpdb->prefix . 'ulike_notices';
		}

		/**
		 * @return string
		 */
		public static function actors_table() {
			global $wpdb;
			return $wpdb->prefix . 'ulike_notice_actors';
		}

		/**
		 * Whether the tables were created on this site.
		 *
		 * @return bool
		 */
		public static function installed() {
			return (bool) get_option( self::DB_OPTION );
		}

		/**
		 * Create the tables. Runs when the feature is switched on, never on a plain update.
		 *
		 * @return bool
		 */
		public static function install() {
			global $wpdb;

			if ( self::DB_VERSION === get_option( self::DB_OPTION ) ) {
				return true;
			}

			require_once ABSPATH . 'wp-admin/includes/upgrade.php';

			$collate = $wpdb->has_cap( 'collation' ) ? $wpdb->get_charset_collate() : '';
			$notices = self::notices_table();
			$actors  = self::actors_table();

			dbDelta(
				"CREATE TABLE {$notices} (
					id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
					user_id bigint(20) unsigned NOT NULL,
					item_type varchar(32) NOT NULL,
					item_id bigint(20) unsigned NOT NULL,
					type varchar(32) NOT NULL,
					detail varchar(32) NOT NULL DEFAULT '',
					actors int(10) unsigned NOT NULL DEFAULT 0,
					actor_id bigint(20) unsigned NOT NULL DEFAULT 0,
					actor2_id bigint(20) unsigned NOT NULL DEFAULT 0,
					is_unread tinyint(1) unsigned NOT NULL DEFAULT 0,
					created_at datetime NOT NULL,
					updated_at datetime NOT NULL,
					PRIMARY KEY  (id),
					UNIQUE KEY target (user_id,item_type,item_id,type),
					KEY inbox (user_id,updated_at),
					KEY unread (user_id,is_unread,type,actors),
					KEY item (item_type,item_id),
					KEY updated_at (updated_at)
				) {$collate};
				CREATE TABLE {$actors} (
					notice_id bigint(20) unsigned NOT NULL,
					actor_id bigint(20) unsigned NOT NULL,
					active tinyint(1) unsigned NOT NULL DEFAULT 1,
					detail varchar(32) NOT NULL DEFAULT '',
					created_at datetime NOT NULL,
					PRIMARY KEY  (notice_id,actor_id),
					KEY latest (notice_id,active,created_at),
					KEY actor_id (actor_id)
				) {$collate};"
			);

			foreach ( array( $notices, $actors ) as $table ) {
				if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) !== $table ) {
					return false;
				}
			}

			update_option( self::DB_OPTION, self::DB_VERSION, true );

			return true;
		}

		/**
		 * Add a person to a notice, creating the notice when needed.
		 *
		 * @param array{user_id:int,actor_id:int,item_type:string,item_id:int,type:string,detail?:string} $args
		 *        detail is what the person did, such as the reaction they picked.
		 *        actor_id 0 is a notice from the site itself; its detail is a number,
		 *        such as a milestone, and only a higher one is news.
		 * @return bool True when the recipient has something new to read.
		 */
		public static function add( array $args ) {
			global $wpdb;

			$notices = self::notices_table();
			$actors  = self::actors_table();
			$actor   = (int) $args['actor_id'];
			$detail  = isset( $args['detail'] ) ? (string) $args['detail'] : '';
			$now     = gmdate( 'Y-m-d H:i:s' );

			// One statement finds or creates the row, safe against two likes at once.
			$found = $wpdb->query(
				$wpdb->prepare(
					"INSERT INTO {$notices} (user_id, item_type, item_id, type, detail, created_at, updated_at)
					VALUES (%d, %s, %d, %s, %s, %s, %s)
					ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)",
					$args['user_id'],
					$args['item_type'],
					$args['item_id'],
					$args['type'],
					$detail,
					$now,
					$now
				)
			);
			$id = (int) $wpdb->insert_id;

			if ( false === $found || ! $id ) {
				return false;
			}

			if ( 0 === $actor ) {
				$news = $wpdb->query(
					$wpdb->prepare(
						"UPDATE {$notices} SET is_unread = 1, updated_at = %s, detail = %s, actors = 1 WHERE id = %d AND (actors = 0 OR CAST(detail AS UNSIGNED) < %d)",
						$now,
						$detail,
						$id,
						(int) $detail
					)
				);
				self::forget_count( $args['user_id'] );
				return 1 === (int) $news;
			}

			$new = $wpdb->query(
				$wpdb->prepare(
					"INSERT IGNORE INTO {$actors} (notice_id, actor_id, active, detail, created_at) VALUES (%d, %d, 1, %s, %s)",
					$id,
					$actor,
					$detail,
					$now
				)
			);

			if ( 1 === (int) $new ) {
				// MySQL assigns left to right: keep the old face before replacing it.
				$wpdb->query(
					$wpdb->prepare(
						"UPDATE {$notices} SET actors = actors + 1, actor2_id = actor_id, actor_id = %d, detail = %s, is_unread = 1, updated_at = %s WHERE id = %d",
						$actor,
						$detail,
						$now,
						$id
					)
				);
				self::forget_count( $args['user_id'] );
				return true;
			}

			// Back after an unlike: count them again, without a second alert.
			$back = $wpdb->query(
				$wpdb->prepare( "UPDATE {$actors} SET active = 1, detail = %s WHERE notice_id = %d AND actor_id = %d AND active = 0", $detail, $id, $actor )
			);

			if ( 1 === (int) $back ) {
				$wpdb->query( $wpdb->prepare( "UPDATE {$notices} SET actors = actors + 1 WHERE id = %d", $id ) );
				self::refresh_faces( $id );
				self::forget_count( $args['user_id'] );
			} elseif ( '' !== $detail ) {
				// Changed their mind, for example another reaction.
				$changed = $wpdb->query(
					$wpdb->prepare( "UPDATE {$actors} SET detail = %s WHERE notice_id = %d AND actor_id = %d AND detail <> %s", $detail, $id, $actor, $detail )
				);
				if ( $changed ) {
					self::refresh_faces( $id );
				}
			}

			return false;
		}

		/**
		 * Take a person off a notice. The row stays so a second like stays quiet.
		 *
		 * @param array{user_id:int,actor_id:int,item_type:string,item_id:int,type:string} $args
		 * @return void
		 */
		public static function remove( array $args ) {
			global $wpdb;

			$notices = self::notices_table();
			$actors  = self::actors_table();

			// By item, not by recipient: the author or the settings may have changed since.
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT n.id, n.user_id FROM {$notices} n INNER JOIN {$actors} a ON a.notice_id = n.id AND a.actor_id = %d AND a.active = 1 WHERE n.item_type = %s AND n.item_id = %d AND n.type = %s",
					$args['actor_id'],
					$args['item_type'],
					$args['item_id'],
					$args['type']
				)
			);

			foreach ( $rows as $row ) {
				$gone = $wpdb->query(
					$wpdb->prepare( "UPDATE {$actors} SET active = 0 WHERE notice_id = %d AND actor_id = %d AND active = 1", $row->id, $args['actor_id'] )
				);

				if ( 1 === (int) $gone ) {
					$wpdb->query( $wpdb->prepare( "UPDATE {$notices} SET actors = IF(actors > 0, actors - 1, 0) WHERE id = %d", $row->id ) );
					self::refresh_faces( $row->id );
					self::forget_count( $row->user_id );
				}
			}
		}

		/**
		 * The two newest people still on a notice, and what the newest one did.
		 *
		 * @param int $id Notice ID.
		 * @return void
		 */
		private static function refresh_faces( $id ) {
			global $wpdb;

			$actors = self::actors_table();
			$faces  = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT actor_id, detail FROM {$actors} WHERE notice_id = %d AND active = 1 ORDER BY created_at DESC, actor_id DESC LIMIT 2",
					$id
				)
			);

			$notices = self::notices_table();

			$wpdb->query(
				$wpdb->prepare(
					"UPDATE {$notices} SET actor_id = %d, actor2_id = %d, detail = %s WHERE id = %d",
					isset( $faces[0] ) ? $faces[0]->actor_id : 0,
					isset( $faces[1] ) ? $faces[1]->actor_id : 0,
					isset( $faces[0] ) ? $faces[0]->detail : '',
					$id
				)
			);
		}

		/**
		 * Unread notices, counted no further than needed for "99+".
		 *
		 * @param int $user_id Member.
		 * @param int $cap     Highest number to count to.
		 * @return int
		 */
		public static function unread_count( $user_id, $cap = 100 ) {
			global $wpdb;

			$count = wp_cache_get( $user_id, self::CACHE_GROUP );
			if ( false !== $count ) {
				return (int) $count;
			}

			$notices = self::notices_table();
			$types   = self::types_sql();
			$count   = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM (SELECT 1 FROM {$notices} WHERE user_id = %d AND is_unread = 1 AND type IN ({$types}) AND actors > 0 LIMIT %d) AS unread",
					$user_id,
					$cap
				)
			);

			wp_cache_set( $user_id, $count, self::CACHE_GROUP, 5 * MINUTE_IN_SECONDS );

			return $count;
		}

		/**
		 * @param int $user_id Member whose badge changed.
		 * @return void
		 */
		private static function forget_count( $user_id ) {
			wp_cache_delete( (int) $user_id, self::CACHE_GROUP );
		}

		/**
		 * Types this site can show. Rows left by an add-on that is now inactive stay hidden.
		 *
		 * @param string[] $without Types to leave out.
		 * @return string Quoted list for an IN() clause.
		 */
		private static function types_sql( array $without = array() ) {
			return "'" . implode( "','", array_map( 'esc_sql', array_diff( array_keys( WP_Ulike_Notifications::types() ), $without ) ) ) . "'";
		}

		/**
		 * A page of a member's notices, newest first.
		 *
		 * @param int                             $user_id Member.
		 * @param int                             $limit   Page size.
		 * @param array{updated_at:string,id:int} $before  Last row of the previous page.
		 * @return object[]
		 */
		public static function get_page( $user_id, $limit = 15, array $before = array() ) {
			global $wpdb;

			$notices = self::notices_table();
			$where   = $wpdb->prepare( 'user_id = %d AND actors > 0', $user_id ) . ' AND type IN (' . self::types_sql() . ')';

			if ( ! empty( $before['id'] ) && ! empty( $before['updated_at'] ) ) {
				$where .= $wpdb->prepare(
					' AND (updated_at < %s OR (updated_at = %s AND id < %d))',
					$before['updated_at'],
					$before['updated_at'],
					$before['id']
				);
			}

			return (array) $wpdb->get_results(
				$wpdb->prepare( "SELECT * FROM {$notices} WHERE {$where} ORDER BY updated_at DESC, id DESC LIMIT %d", $limit )
			);
		}

		/**
		 * Mark notices as read. Always limited to the owner.
		 *
		 * @param int       $user_id Member.
		 * @param int|int[] $ids     Notice IDs, 0 for all.
		 * @return int Rows changed.
		 */
		public static function mark_read( $user_id, $ids = 0 ) {
			global $wpdb;

			$notices = self::notices_table();
			$where   = $wpdb->prepare( 'user_id = %d AND is_unread = 1', $user_id );
			$ids     = array_filter( array_map( 'absint', (array) $ids ) );

			if ( $ids ) {
				$where .= ' AND id IN (' . implode( ',', $ids ) . ')';
			}

			$changed = (int) $wpdb->query( "UPDATE {$notices} SET is_unread = 0 WHERE {$where}" );
			self::forget_count( $user_id );

			return $changed;
		}

		/**
		 * One notice, when it belongs to the member.
		 *
		 * @param int $user_id Member.
		 * @param int $id      Notice ID.
		 * @return object|null
		 */
		public static function get( $user_id, $id ) {
			global $wpdb;

			$notices = self::notices_table();

			return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$notices} WHERE id = %d AND user_id = %d", $id, $user_id ) );
		}

		/**
		 * Delete notices nothing has happened on for a while, a batch at a time.
		 *
		 * @param int $days Days to keep.
		 * @return int Notices deleted; fewer than BATCH means nothing is left.
		 */
		public static function delete_older_than( $days ) {
			global $wpdb;

			$notices = self::notices_table();
			$ids     = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT id FROM {$notices} WHERE updated_at < %s ORDER BY updated_at LIMIT %d",
					gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ),
					self::BATCH
				)
			);

			if ( $ids ) {
				self::delete_ids( $ids );
			}

			return count( $ids );
		}

		/**
		 * Keep only a member's newest notices, a batch at a time.
		 *
		 * @param int $user_id Member.
		 * @param int $keep    Notices to keep.
		 * @return void
		 */
		public static function trim( $user_id, $keep ) {
			global $wpdb;

			$notices = self::notices_table();
			$ids     = $wpdb->get_col(
				$wpdb->prepare( "SELECT id FROM {$notices} WHERE user_id = %d ORDER BY updated_at DESC, id DESC LIMIT %d OFFSET %d", $user_id, self::BATCH, $keep )
			);

			if ( $ids ) {
				self::delete_ids( $ids );
				self::forget_count( $user_id );
			}
		}

		/**
		 * People first: if this stops half way, the notice is still found next time.
		 *
		 * @param int[] $ids Notice IDs.
		 * @return void
		 */
		private static function delete_ids( array $ids ) {
			global $wpdb;

			$notices = self::notices_table();
			$actors  = self::actors_table();
			$in      = implode( ',', array_map( 'intval', $ids ) );

			$wpdb->query( "DELETE FROM {$actors} WHERE notice_id IN ({$in})" );
			$wpdb->query( "DELETE FROM {$notices} WHERE id IN ({$in})" );
		}

		/**
		 * Remove everything about a deleted item.
		 *
		 * @param string $item_type Item type.
		 * @param int    $item_id   Item ID.
		 * @return void
		 */
		public static function delete_item( $item_type, $item_id ) {
			global $wpdb;

			$notices = self::notices_table();
			$actors  = self::actors_table();
			$owners  = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT user_id FROM {$notices} WHERE item_type = %s AND item_id = %d", $item_type, $item_id ) );

			if ( ! $owners ) {
				return;
			}

			$wpdb->query(
				$wpdb->prepare(
					"DELETE n, a FROM {$notices} n LEFT JOIN {$actors} a ON a.notice_id = n.id WHERE n.item_type = %s AND n.item_id = %d",
					$item_type,
					$item_id
				)
			);

			array_map( array( __CLASS__, 'forget_count' ), $owners );
		}

		/**
		 * Remove a member, a batch at a time: first their inbox, then their name
		 * from other people's notices.
		 *
		 * @param int $user_id Member.
		 * @return int Rows handled. 0 means nothing is left.
		 */
		public static function forget_user( $user_id ) {
			global $wpdb;

			$user_id = (int) $user_id;
			if ( $user_id <= 0 ) {
				return 0;
			}

			$notices = self::notices_table();
			$actors  = self::actors_table();
			$ids     = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$notices} WHERE user_id = %d LIMIT %d", $user_id, self::BATCH ) );

			if ( $ids ) {
				self::delete_ids( $ids );
				self::forget_count( $user_id );
				return count( $ids );
			}

			$ids = $wpdb->get_col( $wpdb->prepare( "SELECT notice_id FROM {$actors} WHERE actor_id = %d LIMIT %d", $user_id, self::BATCH ) );
			if ( ! $ids ) {
				return 0;
			}

			$in = implode( ',', array_map( 'intval', $ids ) );
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$actors} WHERE actor_id = %d AND notice_id IN ({$in})", $user_id ) );
			$wpdb->query( "UPDATE {$notices} n SET actors = (SELECT COUNT(*) FROM {$actors} a WHERE a.notice_id = n.id AND a.active = 1) WHERE n.id IN ({$in})" );

			// Only notices that show this member need new faces.
			$shown = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$notices} WHERE id IN ({$in}) AND (actor_id = %d OR actor2_id = %d)", $user_id, $user_id ) );
			array_map( array( __CLASS__, 'refresh_faces' ), $shown );

			return count( $ids );
		}

		/**
		 * Whether a member ever got a kind of notification that is still kept.
		 *
		 * @param int    $user_id Member.
		 * @param string $type    Notification type.
		 * @return bool
		 */
		public static function has_type( $user_id, $type ) {
			global $wpdb;

			$notices = self::notices_table();

			return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$notices} WHERE user_id = %d AND is_unread IN (0,1) AND type = %s LIMIT 1", $user_id, $type ) );
		}

		/**
		 * Members with something new and unread, for summaries sent by an add-on.
		 *
		 * @param int $since Unix time.
		 * @param int $after Last member handled; members come in order of ID.
		 * @param int $limit Members to return.
		 * @return int[]
		 */
		public static function recipients_since( $since, $after = 0, $limit = 100 ) {
			global $wpdb;

			$notices = self::notices_table();
			$types   = self::types_sql( array( 'test' ) );

			return array_map(
				'intval',
				$wpdb->get_col(
					$wpdb->prepare(
						"SELECT DISTINCT user_id FROM {$notices} WHERE user_id > %d AND is_unread = 1 AND type IN ({$types}) AND actors > 0 AND updated_at >= %s ORDER BY user_id LIMIT %d",
						$after,
						gmdate( 'Y-m-d H:i:s', $since ),
						$limit
					)
				)
			);
		}

		/**
		 * A member's newest unread notices, for summaries sent by an add-on.
		 *
		 * @param int $user_id Member.
		 * @param int $since   Unix time.
		 * @param int $limit   Notices to return.
		 * @return object[]
		 */
		public static function unread_since( $user_id, $since, $limit = 100 ) {
			global $wpdb;

			$notices = self::notices_table();
			$types   = self::types_sql( array( 'test' ) );

			return (array) $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$notices} WHERE user_id = %d AND is_unread = 1 AND type IN ({$types}) AND actors > 0 AND updated_at >= %s ORDER BY updated_at DESC, id DESC LIMIT %d",
					$user_id,
					gmdate( 'Y-m-d H:i:s', $since ),
					$limit
				)
			);
		}

		/**
		 * Everything in a member's inbox, for the personal data export.
		 *
		 * @param int $user_id Member.
		 * @param int $limit   Page size.
		 * @param int $offset  Rows to skip.
		 * @return object[]
		 */
		public static function export_rows( $user_id, $limit, $offset ) {
			global $wpdb;

			$notices = self::notices_table();

			return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$notices} WHERE user_id = %d ORDER BY id LIMIT %d OFFSET %d", $user_id, $limit, $offset ) );
		}
	}
	// phpcs:enable
}
