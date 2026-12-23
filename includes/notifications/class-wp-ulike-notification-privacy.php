<?php
/**
 * Member notifications: WordPress personal data export and erase.
 *
 * @package WP_ULike
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_Ulike_Notification_Privacy' ) ) {

	final class WP_Ulike_Notification_Privacy {

		const PER_PAGE = 100;

		/**
		 * @return void
		 */
		public static function init() {
			add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'exporters' ) );
			add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'erasers' ) );
		}

		/**
		 * @param array $exporters Registered exporters.
		 * @return array
		 */
		public static function exporters( $exporters ) {
			if ( WP_Ulike_Notification_Store::installed() ) {
				$exporters['wp-ulike-notifications'] = array(
					'exporter_friendly_name' => __( 'WP ULike notifications', 'wp-ulike' ),
					'callback'               => array( __CLASS__, 'export' ),
				);
			}

			return $exporters;
		}

		/**
		 * @param array $erasers Registered erasers.
		 * @return array
		 */
		public static function erasers( $erasers ) {
			if ( WP_Ulike_Notification_Store::installed() ) {
				$erasers['wp-ulike-notifications'] = array(
					'eraser_friendly_name' => __( 'WP ULike notifications', 'wp-ulike' ),
					'callback'             => array( __CLASS__, 'erase' ),
				);
			}

			return $erasers;
		}

		/**
		 * What a member was told, without the names of the people involved: those are other people's data.
		 *
		 * @param string $email Email address.
		 * @param int    $page  Page, from 1.
		 * @return array{data:array,done:bool}
		 */
		public static function export( $email, $page = 1 ) {
			$user  = get_user_by( 'email', $email );
			$rows  = $user ? WP_Ulike_Notification_Store::export_rows( $user->ID, self::PER_PAGE, ( max( 1, (int) $page ) - 1 ) * self::PER_PAGE ) : array();
			$types = WP_Ulike_Notifications::types();
			$data  = array();

			foreach ( $rows as $row ) {
				$title = 'comment' === $row->item_type
					/* translators: %d: comment ID */
					? sprintf( __( 'Comment #%d', 'wp-ulike' ), $row->item_id )
					: ( 'site' === $row->item_type ? '' : get_the_title( (int) $row->item_id ) );

				$data[] = array(
					'group_id'    => 'wp-ulike-notifications',
					'group_label' => __( 'WP ULike notifications', 'wp-ulike' ),
					'item_id'     => 'wp-ulike-notification-' . $row->id,
					'data'        => array(
						array(
							'name'  => __( 'Type', 'wp-ulike' ),
							'value' => isset( $types[ $row->type ] ) ? $types[ $row->type ] : $row->type,
						),
						array(
							'name'  => __( 'About', 'wp-ulike' ),
							'value' => $title,
						),
						array(
							'name'  => __( 'People', 'wp-ulike' ),
							'value' => (int) $row->actors,
						),
						array(
							'name'  => __( 'Date', 'wp-ulike' ),
							'value' => $row->updated_at . ' UTC',
						),
					),
				);
			}

			return array(
				'data' => $data,
				'done' => count( $rows ) < self::PER_PAGE,
			);
		}

		/**
		 * @param string $email Email address.
		 * @return array{items_removed:bool,items_retained:bool,messages:string[],done:bool}
		 */
		public static function erase( $email ) {
			$user    = get_user_by( 'email', $email );
			$removed = $user ? WP_Ulike_Notification_Store::forget_user( $user->ID ) : 0;

			return array(
				'items_removed'  => (bool) $removed,
				'items_retained' => false,
				'messages'       => array(),
				'done'           => ! $removed,
			);
		}
	}
}
