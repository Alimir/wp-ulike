<?php
/**
 * Privacy (personal data export / erase) for WP ULike log tables.
 *
 * @package WP_ULike
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Log tables that store a WordPress user id in the user_id column.
 *
 * @return array<string, string> table_suffix => human label
 */
function wp_ulike_privacy_log_tables() {
	$labels = array(
		'ulike'            => __( 'Posts', 'wp-ulike' ),
		'ulike_comments'   => __( 'Comments', 'wp-ulike' ),
		'ulike_activities' => __( 'Activities', 'wp-ulike' ),
		'ulike_forums'     => __( 'Topics', 'wp-ulike' ),
	);

	global $wpdb;
	$tables = array();

	foreach ( WP_Ulike_Pulse_Registry::legacy_sources() as $source ) {
		$suffix            = str_replace( $wpdb->prefix, '', $source['table'] );
		$tables[ $suffix ] = isset( $labels[ $suffix ] ) ? $labels[ $suffix ] : $suffix;
	}

	return $tables;
}

/**
 * @param string $email_address User email.
 * @param int    $page          Page number (1-based).
 * @return array{data: array<int, array>, done: bool}
 */
function wp_ulike_privacy_exporter( $email_address, $page = 1 ) {
	$email_address = trim( $email_address );
	$page          = max( 1, (int) $page );

	$user = get_user_by( 'email', $email_address );
	if ( ! $user instanceof WP_User ) {
		return array(
			'data' => array(),
			'done' => true,
		);
	}

	$uid    = (string) (int) $user->ID;
	$per_page = 100;
	$data     = array();
	$labels   = wp_ulike_privacy_log_tables();

	if ( wp_ulike_use_pulse_queries() ) {
		$rows = WP_Ulike_Pulse_Log_Bridge::get_privacy_rows( $uid, $page, $per_page );
	} else {
		global $wpdb;

		$offset       = ( $page - 1 ) * $per_page;
		$union_parts  = array();
		$prepare_args = array();

		foreach ( WP_Ulike_Pulse_Registry::legacy_sources() as $source ) {
			$suffix        = str_replace( $wpdb->prefix, '', $source['table'] );
			$table         = esc_sql( $source['table'] );
			$geo_cols      = WP_Ulike_Pulse_Log_Bridge::legacy_personal_columns_sql( $source['table'] );
			$union_parts[] = "(SELECT '{$suffix}' AS src, id, date_time, status, ip, {$geo_cols} FROM `{$table}` WHERE user_id = %s)";
			$prepare_args[] = $uid;
		}

		if ( empty( $union_parts ) ) {
			$rows = array();
		} else {
			$sql            = 'SELECT * FROM ( ' . implode( ' UNION ALL ', $union_parts ) . ' ) AS combined ORDER BY date_time DESC, src ASC, id DESC LIMIT %d OFFSET %d';
			$prepare_args[] = $per_page;
			$prepare_args[] = $offset;
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- table names from plugin registry.
			$rows = $wpdb->get_results( $wpdb->prepare( $sql, $prepare_args ), ARRAY_A );
		}
	}

	if ( ! empty( $rows ) ) {
		$anonymise_ip = wp_ulike_setting_repo::isAnonymiseIpOn();
		foreach ( $rows as $row ) {
			$src   = isset( $row['src'] ) ? $row['src'] : '';
			$label = isset( $labels[ $src ] ) ? $labels[ $src ] : __( 'Logs', 'wp-ulike' );
			$ip    = isset( $row['ip'] ) ? $row['ip'] : '';
			if ( $anonymise_ip && '' !== $ip ) {
				$ip = wp_privacy_anonymize_data( 'ip_address', $ip );
			}

			$pairs = array(
				__( 'Date', 'wp-ulike' )   => isset( $row['date_time'] ) ? $row['date_time'] : '',
				__( 'Status', 'wp-ulike' ) => isset( $row['status'] ) ? $row['status'] : '',
				__( 'IP', 'wp-ulike' )     => $ip,
			);

			foreach ( array(
				'fingerprint'  => __( 'Fingerprint', 'wp-ulike' ),
				'country_code' => __( 'Country', 'wp-ulike' ),
				'device'       => __( 'Device', 'wp-ulike' ),
				'os'           => __( 'OS', 'wp-ulike' ),
				'browser'      => __( 'Browser', 'wp-ulike' ),
			) as $key => $name ) {
				$value = isset( $row[ $key ] ) ? $row[ $key ] : '';
				if ( null !== $value && '' !== $value ) {
					$pairs[ $name ] = $value;
				}
			}

			$data[] = array(
				'group_id'    => 'wp-ulike',
				'group_label' => __( 'WP ULike', 'wp-ulike' ),
				'item_id'     => $src . '-' . (int) $row['id'],
				'data'        => array(
					array(
						'name'  => $label,
						'value' => implode( ', ', array_map(
							static function ( $k, $v ) {
								return $k . ': ' . $v;
							},
							array_keys( $pairs ),
							array_values( $pairs )
						) ),
					),
				),
			);
		}
	}

	$has_more = is_array( $rows ) && count( $rows ) === $per_page;

	return array(
		'data' => $data,
		'done' => ! $has_more,
	);
}

/**
 * Take a member out of the saved likers lists, and delete their saved vote states.
 *
 * @param int $user_id User ID.
 * @return void
 */
function wp_ulike_privacy_forget_liker( $user_id ) {
	global $wpdb;

	$meta_table = esc_sql( $wpdb->prefix . 'ulike_meta' );
	$items      = array();

	if ( WP_Ulike_Pulse_Schema::table_exists() ) {
		$table = esc_sql( WP_Ulike_Pulse_Schema::table() );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT DISTINCT item_type, item_id FROM `{$table}` WHERE user_id = %s", (string) $user_id ) ) as $row ) {
			$items[ $row->item_type ][] = (int) $row->item_id;
		}
	}

	foreach ( WP_Ulike_Pulse_Registry::legacy_sources() as $source ) {
		if ( ! WP_Ulike_Pulse_Registry::table_exists( $source['table'] ) ) {
			continue;
		}
		$table  = esc_sql( $source['table'] );
		$column = esc_sql( $source['column'] );
		$type   = $source['item_type'];
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$ids            = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT `{$column}` FROM `{$table}` WHERE user_id = %s", (string) $user_id ) ) );
		$items[ $type ] = array_merge( isset( $items[ $type ] ) ? $items[ $type ] : array(), $ids );
	}

	foreach ( $items as $type => $ids ) {
		foreach ( array_chunk( array_unique( $ids ), 500 ) as $chunk ) {
			$in = implode( ',', $chunk );
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- Integers.
			$lists = $wpdb->get_results( $wpdb->prepare( "SELECT item_id, meta_value FROM `{$meta_table}` WHERE meta_group = %s AND meta_key = 'likers_list' AND item_id IN ({$in})", $type ) );
			foreach ( (array) $lists as $list ) {
				$likers = maybe_unserialize( $list->meta_value );
				$likers = is_array( $likers ) ? $likers : explode( ',', (string) $likers );
				$kept   = array_values( array_diff( $likers, array( $user_id ) ) );
				if ( count( $kept ) === count( $likers ) ) {
					continue;
				}
				if ( $kept ) {
					wp_ulike_update_meta_data( (int) $list->item_id, $type, 'likers_list', $kept );
				} else {
					wp_ulike_delete_meta_data( $type, (int) $list->item_id, 'likers_list' );
				}
			}
		}
	}

	$wpdb->delete( $wpdb->prefix . 'ulike_meta', array( 'meta_group' => 'user', 'item_id' => $user_id ), array( '%s', '%d' ) );
	wp_cache_delete( $user_id, 'wp_ulike_user_meta' );
}

/**
 * @param string $email_address User email.
 * @param int    $page          Page (unused; single pass).
 * @return array{items_removed: bool, items_retained: bool, messages: string[], done: bool}
 */
function wp_ulike_privacy_eraser( $email_address, $page = 1 ) {
	$email_address = trim( $email_address );
	$user          = get_user_by( 'email', $email_address );

	if ( ! $user instanceof WP_User ) {
		return array(
			'items_removed'  => false,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);
	}

	$uid    = (string) (int) $user->ID;
	$total  = 0;

	// While the votes still say which items they liked.
	wp_ulike_privacy_forget_liker( (int) $user->ID );

	if ( wp_ulike_use_pulse_queries() ) {
		$total = WP_Ulike_Pulse_Log_Bridge::erase_user_logs( $uid );
	} else {
		global $wpdb;

		foreach ( array_keys( wp_ulike_privacy_log_tables() ) as $suffix ) {
			$table = $wpdb->prefix . $suffix;
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name from fixed list.
			$result = $wpdb->query( $wpdb->prepare( "DELETE FROM `{$table}` WHERE user_id = %s", $uid ) );
			if ( false !== $result ) {
				$total += (int) $result;
			}
		}
	}

	WP_Ulike_Query_Cache::bump();

	$messages = array();
	if ( $total > 0 ) {
		$messages[] = sprintf(
			/* translators: %d: number of rows removed */
			__( 'Removed %d WP ULike log row(s) for this user.', 'wp-ulike' ),
			$total
		);
	}

	return array(
		'items_removed'  => $total > 0,
		'items_retained' => false,
		'messages'       => $messages,
		'done'           => true,
	);
}

/**
 * @param array<string, array> $exporters Registered exporters.
 * @return array<string, array>
 */
function wp_ulike_privacy_register_exporters( $exporters ) {
	$exporters['wp-ulike'] = array(
		'exporter_friendly_name' => __( 'WP ULike', 'wp-ulike' ),
		'callback'               => 'wp_ulike_privacy_exporter',
	);
	return $exporters;
}

/**
 * @param array<string, array> $erasers Registered erasers.
 * @return array<string, array>
 */
function wp_ulike_privacy_register_erasers( $erasers ) {
	$erasers['wp-ulike'] = array(
		'eraser_friendly_name' => __( 'WP ULike vote logs', 'wp-ulike' ),
		'callback'             => 'wp_ulike_privacy_eraser',
	);
	return $erasers;
}

add_filter( 'wp_privacy_personal_data_exporters', 'wp_ulike_privacy_register_exporters' );
add_filter( 'wp_privacy_personal_data_erasers', 'wp_ulike_privacy_register_erasers' );
