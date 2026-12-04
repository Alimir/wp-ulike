<?php
/**
 * WordPress Abilities for WP ULike.
 *
 * Registers read-only abilities so AI assistants that WordPress can reach
 * (connectors, MCP, the Abilities REST routes) can answer questions such as
 * "what was liked most this month?". Nothing leaves the site from here: an
 * ability only returns data to an authenticated administrator who asked.
 *
 * @package WP_ULike
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_Ulike_Abilities' ) ) {

	class WP_Ulike_Abilities {

		const CATEGORY = 'wp-ulike';

		/**
		 * @return void
		 */
		public static function init() {
			add_action( 'wp_abilities_api_categories_init', array( __CLASS__, 'register_category' ) );
			add_action( 'wp_abilities_api_init', array( __CLASS__, 'register_abilities' ) );
		}

		/**
		 * @return void
		 */
		public static function register_category() {
			if ( ! function_exists( 'wp_register_ability_category' ) ) {
				return;
			}

			wp_register_ability_category(
				self::CATEGORY,
				array(
					'label'       => __( 'WP ULike', 'wp-ulike' ),
					'description' => __( 'Likes, reactions and engagement statistics.', 'wp-ulike' ),
				)
			);
		}

		/**
		 * Who may read engagement numbers: the people who can see Statistics.
		 *
		 * @return bool
		 */
		public static function can_read_stats() {
			$capability = (string) apply_filters( 'wp_ulike_abilities_capability', 'manage_options' );

			return current_user_can( $capability );
		}

		/**
		 * @return void
		 */
		public static function register_abilities() {
			if ( ! function_exists( 'wp_register_ability' ) ) {
				return;
			}

			$meta = array(
				'show_in_rest' => true,
				'annotations'  => array(
					'readonly'    => true,
					'destructive' => false,
					'idempotent'  => true,
				),
			);

			wp_register_ability(
				'wp-ulike/get-overview',
				array(
					'label'               => __( 'Get like totals', 'wp-ulike' ),
					'description'         => __( 'Returns how many likes the site has received: all time, today, yesterday and the current week so far. Read-only.', 'wp-ulike' ),
					'category'            => self::CATEGORY,
					'input_schema'        => array(
						'type'                 => 'object',
						'properties'           => new stdClass(),
						'additionalProperties' => false,
					),
					'output_schema'       => array(
						'type'       => 'object',
						'properties' => array(
							'all_time'  => array( 'type' => 'integer', 'description' => 'Votes since the plugin was installed.' ),
							'today'     => array( 'type' => array( 'integer', 'null' ), 'description' => 'Votes today, or null while the count is being refreshed.' ),
							'yesterday' => array( 'type' => array( 'integer', 'null' ) ),
							'last_week_same_days' => array( 'type' => array( 'integer', 'null' ), 'description' => 'Votes in the same days of last week, for comparison.' ),
							'this_week' => array( 'type' => array( 'integer', 'null' ), 'description' => 'Votes this week so far.' ),
						),
					),
					'execute_callback'    => array( __CLASS__, 'get_overview' ),
					'permission_callback' => array( __CLASS__, 'can_read_stats' ),
					'meta'                => $meta,
				)
			);

			wp_register_ability(
				'wp-ulike/get-top-content',
				array(
					'label'               => __( 'Get most liked content', 'wp-ulike' ),
					'description'         => __( 'Returns the most liked public posts for a period, with title, link and like count. Read-only.', 'wp-ulike' ),
					'category'            => self::CATEGORY,
					'input_schema'        => array(
						'type'                 => 'object',
						'properties'           => array(
							'period' => array(
								'type'        => 'string',
								'enum'        => array( 'all', 'today', 'yesterday', 'week', 'last_week', 'month', 'last_month', 'year' ),
								'default'     => 'week',
								'description' => 'Time window to rank within.',
							),
							'limit'  => array(
								'type'        => 'integer',
								'minimum'     => 1,
								'maximum'     => 20,
								'default'     => 5,
								'description' => 'How many items to return.',
							),
						),
						'additionalProperties' => false,
					),
					'output_schema'       => array(
						'type'  => 'array',
						'items' => array(
							'type'       => 'object',
							'properties' => array(
								'id'    => array( 'type' => 'integer' ),
								'title' => array( 'type' => 'string' ),
								'url'   => array( 'type' => 'string' ),
								'likes' => array( 'type' => 'integer' ),
							),
						),
					),
					'execute_callback'    => array( __CLASS__, 'get_top_content' ),
					'permission_callback' => array( __CLASS__, 'can_read_stats' ),
					'meta'                => $meta,
				)
			);
		}

		/**
		 * @return array
		 */
		public static function get_overview() {
			if ( class_exists( 'WP_Ulike_Hub_Insights' ) ) {
				$live = WP_Ulike_Hub_Insights::live();

				return array(
					'all_time'            => (int) $live['all_time'],
					'today'               => $live['today'],
					'yesterday'           => $live['yesterday'],
					'this_week'           => $live['week_done'],
					'last_week_same_days' => $live['last_week_same'],
				);
			}

			return array(
				'all_time'            => function_exists( 'wp_ulike_count_all_logs' ) ? (int) wp_ulike_count_all_logs() : 0,
				'today'               => null,
				'yesterday'           => null,
				'this_week'           => null,
				'last_week_same_days' => null,
			);
		}

		/**
		 * @param array|null $input Ability input.
		 * @return array
		 */
		public static function get_top_content( $input = null ) {
			$input  = is_array( $input ) ? $input : array();
			$period = isset( $input['period'] ) ? sanitize_key( $input['period'] ) : 'week';
			$limit  = isset( $input['limit'] ) ? max( 1, min( 20, (int) $input['limit'] ) ) : 5;

			$allowed = array( 'all', 'today', 'yesterday', 'week', 'last_week', 'month', 'last_month', 'year' );
			if ( ! in_array( $period, $allowed, true ) ) {
				$period = 'week';
			}

			if ( ! function_exists( 'wp_ulike_get_most_liked_posts' ) ) {
				return array();
			}

			$posts = wp_ulike_get_most_liked_posts( $limit, '', 'post', $period );
			if ( empty( $posts ) || ! is_array( $posts ) ) {
				return array();
			}

			$items = array();
			foreach ( $posts as $post ) {
				// Only what a visitor could already see on the site.
				if ( ! $post instanceof WP_Post || 'publish' !== $post->post_status || post_password_required( $post ) ) {
					continue;
				}

				$items[] = array(
					'id'    => (int) $post->ID,
					'title' => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
					'url'   => get_permalink( $post ),
					// Likes inside the asked period, so the number matches the ranking.
					'likes' => (int) wp_ulike_get_counter_value( $post->ID, 'post', 'like', wp_ulike_setting_repo::isDistinct( 'post' ), 'all' === $period ? null : $period ),
				);
			}

			return $items;
		}
	}
}
