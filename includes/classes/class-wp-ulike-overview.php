<?php
/**
 * Overview screen data, health checks, and settings import/export.
 *
 * @package WP_ULike
 * @since   5.0.5
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_Ulike_Overview' ) ) {

	/**
	 * Overview page and related admin helpers.
	 */
	class WP_Ulike_Overview {

		const STORAGE_CACHE_KEY = 'wp_ulike_table_disk_usage';

		/**
		 * About admin screen URL.
		 *
		 * @return string
		 */
		public static function get_about_url() {
			return admin_url( 'admin.php?page=wp-ulike-about' );
		}

		/**
		 * Statistics screen URL, or empty when the page is hidden from the menu.
		 *
		 * Callers treat an empty string as "do not link to Statistics".
		 *
		 * @return string
		 */
		public static function get_statistics_url() {
			if ( function_exists( 'wp_ulike_is_feature_enabled' ) && ! wp_ulike_is_feature_enabled( 'statistics' ) ) {
				return '';
			}

			return admin_url( 'admin.php?page=wp-ulike-statistics' );
		}

		/**
		 * Drop the cached health report (URLs depend on menu visibility settings).
		 *
		 * @return void
		 */
		public static function flush_health_cache() {
			delete_transient( self::get_health_report_cache_key() );
			delete_transient( self::STORAGE_CACHE_KEY );
		}

		/**
		 * Settings screen URL with Optiwich tab slug.
		 *
		 * @param string $tab     Section id (e.g. general, content-types).
		 * @param string $section Optional nested section id (e.g. posts_group).
		 * @return string
		 */
		public static function get_settings_url( $tab = 'general', $section = '' ) {
			$query = array(
				'page'          => 'wp-ulike-settings',
				'settings-page' => sanitize_key( $tab ),
			);

			if ( ! empty( $section ) ) {
				$query['settings-section'] = sanitize_key( $section );
			}

			return admin_url( 'admin.php?' . http_build_query( $query, '', '&' ) );
		}

		/**
		 * Value-based Pro upsell copy for Overview (free only).
		 *
		 * @param array $health Health report.
		 * @return array
		 */
		public static function get_pro_upsell_content( $health ) {
			$today_votes = (int) ( $health['today_votes'] ?? 0 );
			$log_count   = (int) ( $health['log_count'] ?? 0 );

			if ( $today_votes > 0 ) {
				$intro = sprintf(
					/* translators: %s: votes logged today */
					esc_html__( '%s votes today — unlock who liked each post, audience maps, and star ratings in search with Pro.', 'wp-ulike' ),
					number_format_i18n( $today_votes )
				);
			} elseif ( $log_count > 0 ) {
				$intro = sprintf(
					/* translators: %s: total stored votes */
					esc_html__( '%s votes stored so far. Upgrade to Pro for deeper reports, Display Automation, and SEO markup.', 'wp-ulike' ),
					number_format_i18n( $log_count )
				);
			} else {
				$intro = esc_html__( 'Need more than basic likes? Pro adds voter names, geography, placement presets, and schema stars in search.', 'wp-ulike' );
			}

			$content = array(
				'headline'  => esc_html__( 'WP ULike Pro', 'wp-ulike' ),
				'intro'     => $intro,
				'footnote'  => esc_html__( 'One license unlocks deeper analytics, automation, and SEO tools across your site.', 'wp-ulike' ),
				'cta_label' => esc_html__( 'Get Pro', 'wp-ulike' ),
				'features'  => array(
					array(
						'icon'        => 'chart-area',
						'title'       => esc_html__( 'Deeper statistics', 'wp-ulike' ),
						'description' => esc_html__( 'See who liked each post, top countries, engagement rates, store reports, and CSV export.', 'wp-ulike' ),
						'highlight'   => true,
					),
					array(
						'icon'        => 'layout',
						'title'       => esc_html__( 'Display Automation', 'wp-ulike' ),
						'description' => esc_html__( 'Quick Start presets and per-rule placement for posts, products, and custom hooks.', 'wp-ulike' ),
					),
					array(
						'icon'        => 'star-filled',
						'title'       => esc_html__( 'Schema star ratings', 'wp-ulike' ),
						'description' => esc_html__( 'Turn vote counts into star ratings in Google with Schema.org and FAQ markup.', 'wp-ulike' ),
						'highlight'   => true,
					),
				),
			);

			return apply_filters( 'wp_ulike_about_pro_upsell', $content, $health );
		}

		/**
		 * Pro pitches for this site, best fit first. Only real numbers of this site are used.
		 *
		 * Each: headline, icon (dashicon), title, text. Add-ons can add or reorder them.
		 *
		 * @param array<string, mixed> $health Health report.
		 * @param array<string, mixed> $digest Last week digest (likes, previous, top).
		 * @return array<int, array<string, string>>
		 */
		public static function get_pro_pitches( $health, $digest ) {
			$total_likes = (int) ( $health['log_count'] ?? 0 );
			$post_count  = (int) ( wp_count_posts( 'post' )->publish ?? 0 );
			$community   = function_exists( 'is_buddypress' ) || function_exists( 'is_bbpress' ) || class_exists( 'UM' ) || class_exists( 'MemberPress' );
			$pitches = array();
			$digest_top = ! empty( $digest['top'][0] ) ? $digest['top'][0] : null;
			if ( $digest_top && (int) $digest_top['likes'] > 0 ) {
				// A locked detail about their own best post: real numbers, hidden specifics.
				$top_title = wp_html_excerpt( (string) $digest_top['title'], 48, '…' );
				$pitches[] = array(
					/* translators: 1: post title, 2: number of likes. */
					'headline' => sprintf( _n( '"%1$s" got %2$s like last week. Who liked it?', '"%1$s" got %2$s likes last week. Who liked it?', (int) $digest_top['likes'], 'wp-ulike' ), $top_title, number_format_i18n( (int) $digest_top['likes'] ) ),
					'icon'     => 'visibility',
					'title'    => __( 'Deeper statistics', 'wp-ulike' ),
					'text'     => __( 'See who liked each post and from which countries, with engagement rates and CSV export.', 'wp-ulike' ),
				);
			}
			if ( class_exists( 'WooCommerce' ) ) {
				$pitches[] = array(
					'headline' => __( 'Show likes on every product, automatically', 'wp-ulike' ),
					'icon'     => 'cart',
					'title'    => __( 'Display Automation', 'wp-ulike' ),
					'text'     => __( 'Place the button on products, shop pages and any theme hook with ready-made presets. No code, no shortcodes.', 'wp-ulike' ),
				);
			}
			if ( $community ) {
				$pitches[] = array(
					'headline' => __( 'Give your members a profile full of what they love', 'wp-ulike' ),
					'icon'     => 'admin-users',
					'title'    => __( 'User Profiles', 'wp-ulike' ),
					'text'     => __( 'Public profile pages with each member\'s likes, plus login, signup and social sign-in.', 'wp-ulike' ),
				);
			}
			if ( $total_likes >= 50 ) {
				$pitches[] = array(
					/* translators: %s: number of likes. */
					'headline' => sprintf( __( 'You have %s likes. See who is behind them.', 'wp-ulike' ), number_format_i18n( $total_likes ) ),
					'icon'     => 'chart-area',
					'title'    => __( 'Deeper statistics', 'wp-ulike' ),
					'text'     => __( 'Who liked each post, top countries and engagement rates, plus CSV export.', 'wp-ulike' ),
				);
			}
			if ( $post_count >= 30 ) {
				$pitches[] = array(
					'headline' => __( 'Turn your likes into stars in Google', 'wp-ulike' ),
					'icon'     => 'star-filled',
					'title'    => __( 'Schema star ratings', 'wp-ulike' ),
					'text'     => __( 'Rating stars in search results make your posts stand out and earn more clicks.', 'wp-ulike' ),
				);
			}
			$pitches[] = array(
				'headline' => __( 'Put the like button exactly where it works', 'wp-ulike' ),
				'icon'     => 'layout',
				'title'    => __( 'Display Automation', 'wp-ulike' ),
				'text'     => __( 'Start from a preset, then place buttons on posts, pages and custom spots with simple rules.', 'wp-ulike' ),
			);

			/**
			 * The Overview Pro pitches: each headline, icon (dashicon), title, text.
			 *
			 * @param array<int, array<string, string>> $pitches Pitches.
			 * @param array<string, mixed>              $health  Health report.
			 */
			return array_values( (array) apply_filters( 'wp_ulike_overview_pro_pitches', $pitches, $health ) );
		}

		/**
		 * Tips worth showing on Overview: only what needs action, from the Hub's own tips.
		 *
		 * A button that would not show, or a license problem. Milestones, trends and reviews
		 * stay in the Hub. Placement tips are the quick switches, which fix it in place.
		 *
		 * @param int $limit Most tips to return.
		 * @return array<int, array<string, mixed>>
		 */
		public static function get_tips( $limit = 2 ) {
			if ( ! current_user_can( 'manage_options' ) || ! class_exists( 'WP_Ulike_Hub_Insights' ) || ! class_exists( 'WP_Ulike_Hub' ) ) {
				return array();
			}

			$seen = get_user_option( WP_Ulike_Hub::HINTS_META_KEY );
			$seen = is_array( $seen ) ? $seen : array();
			$tips = array();

			foreach ( (array) apply_filters( 'wp_ulike_hub_hints', WP_Ulike_Hub_Insights::hints() ) as $hint ) {
				$id = ! empty( $hint['id'] ) ? sanitize_key( $hint['id'] ) : '';
				if ( '' === $id || empty( $hint['text'] ) || ! empty( $hint['promo'] ) || isset( $seen[ $id ] ) ) {
					continue;
				}
				if ( 0 !== strpos( $id, 'license_' ) && 'setup_no_votes' !== $id ) {
					continue;
				}
				$tips[] = $hint;
			}

			usort(
				$tips,
				static function ( $a, $b ) {
					return ( $a['priority'] ?? 50 ) - ( $b['priority'] ?? 50 );
				}
			);

			return array_slice( $tips, 0, max( 1, (int) $limit ) );
		}

		/**
		 * JSON for an inline script. Tags and ampersands are escaped, so no text can close the script early.
		 *
		 * @param mixed $value Value.
		 * @return string
		 */
		public static function js( $value ) {
			return (string) wp_json_encode( $value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
		}

		/**
		 * View-model for the About admin template (free + Pro via filters).
		 *
		 * @return array
		 */
		public static function get_about_view_data() {
			$health     = self::get_health_report();
			$health     = self::apply_live_tables_health( $health );
			$is_pro     = defined( 'WP_ULIKE_PRO_VERSION' );
			$pro_label  = $is_pro && defined( 'WP_ULIKE_PRO_VERSION' ) ? WP_ULIKE_PRO_VERSION : '';

			$status_rows = array(
				array(
					'group'  => 'engagement',
					'label'  => esc_html__( 'Votes today', 'wp-ulike' ),
					'value'  => number_format_i18n( (int) ( $health['today_votes'] ?? 0 ) ),
					'state'  => ( (int) ( $health['today_votes'] ?? 0 ) ) > 0 ? 'good' : 'neutral',
				),
				array(
					'group'  => 'engagement',
					'label'  => esc_html__( 'New since last visit', 'wp-ulike' ),
					'value'  => number_format_i18n( (int) ( $health['new_votes'] ?? 0 ) ),
					'state'  => ( (int) ( $health['new_votes'] ?? 0 ) ) > 0 ? 'good' : 'neutral',
				),
				array(
					'group'  => 'engagement',
					'label'  => esc_html__( 'Total votes', 'wp-ulike' ),
					'value'  => number_format_i18n( (int) ( $health['log_count'] ?? 0 ) ),
					'state'  => ( (int) ( $health['log_count'] ?? 0 ) ) > 0 ? 'good' : 'neutral',
					'hint'   => esc_html__( 'Snapshot only—open Statistics for charts.', 'wp-ulike' ),
				),
				array(
					'group'  => 'setup',
					'label'  => esc_html__( 'Database', 'wp-ulike' ),
					'value'  => ! empty( $health['tables_ok'] ) ? esc_html__( 'Ready', 'wp-ulike' ) : esc_html__( 'Needs attention', 'wp-ulike' ),
					'state'  => ! empty( $health['tables_ok'] ) ? 'good' : 'bad',
					'hint'   => ! empty( $health['missing_tables'] )
						? sprintf(
							/* translators: %s: comma-separated table labels */
							esc_html__( 'Missing: %s', 'wp-ulike' ),
							esc_html( implode( ', ', (array) $health['missing_tables'] ) )
						)
						: '',
				),
			);

			$status_rows = array_merge( $status_rows, self::get_content_type_rows( $health ) );

			// Storage last in the setup group: it is the figure people come looking
			// for once a site is large, and noise on one that is not.
			$storage_bytes = (int) ( $health['storage_bytes'] ?? 0 );

			if ( $storage_bytes > 0 ) {
				$status_rows[] = array(
					'group' => 'setup',
					'label' => esc_html__( 'Storage used', 'wp-ulike' ),
					'value' => size_format( $storage_bytes, $storage_bytes >= GB_IN_BYTES ? 1 : 0 ),
					'state' => 'neutral',
					'hint'  => sprintf(
						/* translators: %s: total number of stored votes */
						esc_html__( 'Across %s stored votes, including indexes.', 'wp-ulike' ),
						number_format_i18n( (int) ( $health['log_count'] ?? 0 ) )
					),
				);
			}

			// Minimal Site Health signal (replaces the old Overview Health card).
			if ( class_exists( 'WP_Ulike_Health' ) ) {
				$glance = WP_Ulike_Health::get_overview_glance_status();
				if ( ! empty( $glance ) ) {
					$status_rows[] = array(
						'group'  => 'setup',
						'label'  => esc_html__( 'Status', 'wp-ulike' ),
						'value'  => $glance['value'],
						'state'  => $glance['state'],
						'hint'   => $glance['hint'],
					);
				}
			}

			if ( ! empty( $health['cache_enabled'] ) ) {
				$status_rows[] = array(
					'group'  => 'setup',
					'label'  => esc_html__( 'Caching', 'wp-ulike' ),
					'value'  => esc_html__( 'Compatibility mode on', 'wp-ulike' ),
					'state'  => 'good',
				);
			}

			if ( class_exists( 'WP_Ulike_Pulse_Admin' ) ) {
				$storage_upgrade = WP_Ulike_Pulse_Admin::get_help_card_data();
				if ( ! empty( $storage_upgrade ) && 'migrate' === ( $storage_upgrade['phase'] ?? '' ) ) {
					$status_rows[] = array(
						'group'  => 'setup',
						'label'  => esc_html__( 'Like storage', 'wp-ulike' ),
						'value'  => $storage_upgrade['status'] ?? '',
						'state'  => $storage_upgrade['state'] ?? 'neutral',
						'hint'   => $storage_upgrade['progress'] ?? '',
					);
				}
			} else {
				$storage_upgrade = null;
			}

			$status_rows = apply_filters( 'wp_ulike_about_status_rows', $status_rows, $health );

			// Supplementary setup hint last (free installs with no votes yet).
			if ( empty( $health['is_pro'] ) && (int) ( $health['log_count'] ?? 0 ) === 0 ) {
				$status_rows[] = array(
					'group'  => 'setup',
					'label'  => esc_html__( 'Quick check', 'wp-ulike' ),
					'value'  => esc_html__( 'Test on a single post, not the homepage', 'wp-ulike' ),
					'state'  => 'neutral',
					'hint'   => ! empty( $health['post_template_name'] )
						? sprintf(
							/* translators: 1: template name, 2: button position */
							esc_html__( 'Template: %1$s · Position: %2$s', 'wp-ulike' ),
							$health['post_template_name'],
							$health['post_button_position'] ?? ''
						)
						: '',
				);
			}

			$help_links = array(
				array(
					'title' => esc_html__( 'Documentation', 'wp-ulike' ),
					'desc'  => esc_html__( 'Setup, shortcodes, and developer hooks.', 'wp-ulike' ),
					'url'   => 'https://docs.wpulike.com/?utm_source=about-page&utm_medium=wp-dash',
					'icon'  => 'book',
				),
				array(
					'title' => esc_html__( 'Free vs Pro breakdown', 'wp-ulike' ),
					'desc'  => esc_html__( 'Compare free and Pro features before you upgrade.', 'wp-ulike' ),
					'url'   => add_query_arg(
						array(
							'utm_source'   => 'about-page',
							'utm_campaign' => 'free-vs-pro',
							'utm_medium'   => 'wp-dash',
						),
						WP_ULIKE_PLUGIN_URI . 'upgrade/'
					),
					'icon'  => 'star-filled',
				),
				array(
					'title' => esc_html__( 'Support', 'wp-ulike' ),
					'desc'  => esc_html__( 'Get help from the WP ULike team.', 'wp-ulike' ),
					'url'   => add_query_arg(
						array(
							'utm_source'   => 'about-page',
							'utm_campaign' => 'help-link',
							'utm_medium'   => 'wp-dash',
						),
						WP_ULIKE_PLUGIN_URI . 'support/'
					),
					'icon'  => 'sos',
				),
				array(
					'title' => esc_html__( 'Leave a review', 'wp-ulike' ),
					'desc'  => esc_html__( 'Share feedback on WordPress.org.', 'wp-ulike' ),
					'url'   => 'https://wordpress.org/support/plugin/wp-ulike/reviews/#new-post',
					'icon'  => 'star-filled',
				),
			);

			$help_links = apply_filters( 'wp_ulike_about_help_links', $help_links );

			$upsell = ! $is_pro ? self::get_pro_upsell_content( $health ) : array();

			$summary = apply_filters( 'wp_ulike_about_summary', self::get_overview_summary( $health ), $health );

			if ( ! isset( $storage_upgrade ) ) {
				$storage_upgrade = class_exists( 'WP_Ulike_Pulse_Admin' ) ? WP_Ulike_Pulse_Admin::get_help_card_data() : null;
			}

			return array(
				'health'                 => $health,
				'is_pro'                 => $is_pro,
				'pro_version'            => $pro_label,
				'summary'                => $summary,
				'status_groups'          => self::get_status_group_labels(),
				'guest_cleanup'          => self::get_guest_cleanup_data(),
				'features'               => self::get_features_view_data(),
				'features_url'           => admin_url( 'admin-post.php' ),
				'features_nonce'         => wp_create_nonce( 'wp_ulike_save_features' ),
				'status_rows'            => $status_rows,
				'storage_upgrade'        => $storage_upgrade,
				'help_links'             => $help_links,
				'troubleshooting'        => self::get_troubleshooting_tips( $health ),
				'sidebar_meta'           => apply_filters( 'wp_ulike_about_sidebar_meta', self::get_default_sidebar_meta( $health ), $health ),
				'wp_version'             => get_bloginfo( 'version' ),
				'import_nonce'           => wp_create_nonce( 'wp_ulike_import_settings' ),
				'export_url'             => wp_nonce_url( admin_url( 'admin-ajax.php?action=wp_ulike_export_settings' ), 'wp_ulike_export_settings' ),
				'show_pro_upsell'        => apply_filters( 'wp_ulike_about_show_pro_upsell', ! $is_pro ),
				'pro_upsell'             => $upsell,
				'upgrade_url'            => add_query_arg(
					array(
						'utm_source'   => 'overview',
						'utm_campaign' => 'gopro',
						'utm_medium'   => 'wp-dash',
					),
					WP_ULIKE_PLUGIN_URI . 'upgrade/'
				),
				'repair_tables_url'      => wp_nonce_url(
					admin_url( 'admin-post.php?action=wp_ulike_repair_tables' ),
					'wp_ulike_repair_tables'
				),
				'flush_stats_cache_url'  => wp_nonce_url(
					admin_url( 'admin-post.php?action=wp_ulike_flush_stats_cache' ),
					'wp_ulike_flush_stats_cache'
				),
				'backup_intro'           => apply_filters(
					'wp_ulike_backup_intro',
					__( 'Download your settings and customizer values as JSON.', 'wp-ulike' )
				),
				'backup_import_confirm'  => apply_filters(
					'wp_ulike_backup_import_confirm',
					__( 'Import will replace your current WP ULike settings and customizer values. Continue?', 'wp-ulike' )
				),
			);
		}

		/**
		 * Short troubleshooting tips for the Overview advanced panel.
		 *
		 * @param array $health Health report.
		 * @return array<int, array<string, mixed>>
		 */
		public static function get_troubleshooting_tips( $health ) {
			$content_types_url = self::get_settings_url( 'content-types' );
			$general_url       = self::get_settings_url( 'general' );

			$tips = array(
				array(
					'text' => esc_html__( 'No votes yet? Open a published post (not the homepage) and click the like button once to confirm everything works.', 'wp-ulike' ),
					'url'  => ! empty( $health['preview_url'] ) ? $health['preview_url'] : '',
					'link' => esc_html__( 'View sample post', 'wp-ulike' ),
				),
				array(
					'text' => esc_html__( 'Likes usually show on single posts, not on the homepage or archives. Test on a post or change display in Settings.', 'wp-ulike' ),
					'url'  => $content_types_url,
					'link' => esc_html__( 'Content Types', 'wp-ulike' ),
				),
				array(
					'text' => sprintf(
						/* translators: %s: Automatic Display setting label */
						esc_html__( 'No button on the page? Add [wp_ulike] or the ULike block, or enable “%s” under Settings → Posts.', 'wp-ulike' ),
						esc_html__( 'Automatic Display', 'wp-ulike' )
					),
					'url'  => $content_types_url,
					'link' => esc_html__( 'Content Types', 'wp-ulike' ),
				),
				array(
					'text' => sprintf(
						/* translators: %s: Site Uses Caching setting label */
						esc_html__( 'Stale vote counts with a cache plugin? Enable “%s” in Settings → General, then purge cache.', 'wp-ulike' ),
						esc_html__( 'Site Uses Caching', 'wp-ulike' )
					),
					'url'  => $general_url,
					'link' => esc_html__( 'General', 'wp-ulike' ),
				),
				array(
					'text' => sprintf(
						/* translators: %s: Hide Plugin Admin Notices setting label */
						esc_html__( 'Too many admin notices? Turn on “%s” in Settings → General.', 'wp-ulike' ),
						esc_html__( 'Hide Plugin Admin Notices', 'wp-ulike' )
					),
					'url'  => $general_url,
					'link' => esc_html__( 'General', 'wp-ulike' ),
				),
			);

			if ( empty( $health['tables_ok'] ) ) {
				$tips[] = array(
					'text' => esc_html__( 'Database tables may be incomplete. Use “Repair database tables” on Overview, or deactivate and reactivate WP ULike once.', 'wp-ulike' ),
					'url'  => self::get_about_url(),
					'link' => esc_html__( 'Open Overview', 'wp-ulike' ),
				);
			}

			return apply_filters( 'wp_ulike_overview_troubleshooting_tips', $tips, $health );
		}

		/**
		 * Bootstrap hooks.
		 *
		 * @return void
		 */
		public static function init() {
			if ( ! is_admin() ) {
				return;
			}

			add_action( 'wp_ajax_wp_ulike_export_settings', array( __CLASS__, 'handle_export_settings' ) );
			add_action( 'admin_post_wp_ulike_import_settings', array( __CLASS__, 'handle_import_settings' ) );
			add_action( 'admin_post_wp_ulike_repair_tables', array( __CLASS__, 'handle_repair_tables' ) );
			add_action( 'admin_post_wp_ulike_save_features', array( __CLASS__, 'handle_save_features' ) );
			add_action( 'admin_post_wp_ulike_guest_cleanup', array( __CLASS__, 'handle_guest_cleanup' ) );
		}

		/**
		 * Disk and row metadata for every WP ULike table.
		 *
		 * Reads information_schema only — never the tables themselves — so the
		 * cost is the same on an empty site as on one with millions of votes.
		 * `DATABASE()` is avoided on purpose: binding the schema name lets MySQL
		 * use the information_schema primary key instead of scanning every table
		 * on a busy shared or multisite database.
		 *
		 * Cached for half a day. Storage for a dashboard figure does not need
		 * to move with every vote, and the health report is flushed more often
		 * than that (feature saves, cache refresh) so this cache is what keeps
		 * those clicks from repeating the lookup.
		 *
		 * @param bool $force Ignore the cache.
		 * @return array{bytes:int,rows:array<string,int>,meta_rows:int}
		 */
		public static function get_table_disk_usage( $force = false ) {
			static $memo = null;

			if ( ! $force && is_array( $memo ) ) {
				return $memo;
			}

			if ( ! $force ) {
				$cached = get_transient( self::STORAGE_CACHE_KEY );

				if ( is_array( $cached ) && isset( $cached['bytes'] ) ) {
					$memo = $cached;

					return $memo;
				}
			}

			$empty = array(
				'bytes'     => 0,
				'rows'      => array(),
				'meta_rows' => 0,
			);

			$tables = self::storage_table_names();

			if ( empty( $tables ) ) {
				$memo = $empty;

				return $memo;
			}

			$usage = self::query_table_disk_usage( $tables );

			if ( empty( $usage['bytes'] ) && empty( $usage['rows'] ) ) {
				$usage = self::query_table_status_fallback( $tables );
			}

			set_transient( self::STORAGE_CACHE_KEY, $usage, 12 * HOUR_IN_SECONDS );
			$memo = $usage;

			return $memo;
		}

		/**
		 * Disk footprint of every WP ULike table, in bytes.
		 *
		 * Returns 0 when table metadata is unreadable; callers treat 0 as
		 * "don't show a size" rather than "empty".
		 *
		 * @return int
		 */
		public static function get_storage_bytes() {
			$usage = self::get_table_disk_usage();

			return (int) ( $usage['bytes'] ?? 0 );
		}

		/**
		 * @return string[]
		 */
		private static function storage_table_names() {
			$tables = array();

			if ( class_exists( 'WP_Ulike_Pulse_Schema' ) ) {
				$tables[] = WP_Ulike_Pulse_Schema::table();
			}

			if ( class_exists( 'WP_Ulike_Meta_Schema' ) ) {
				$tables[] = WP_Ulike_Meta_Schema::table();
			}

			if ( class_exists( 'WP_Ulike_Pulse_Registry' ) ) {
				foreach ( WP_Ulike_Pulse_Registry::legacy_sources() as $source ) {
					if ( ! empty( $source['table'] ) ) {
						$tables[] = $source['table'];
					}
				}
			}

			return array_values( array_unique( array_filter( $tables ) ) );
		}

		/**
		 * @param string[] $tables Table names.
		 * @return array{bytes:int,rows:array<string,int>,meta_rows:int}
		 */
		private static function query_table_disk_usage( $tables ) {
			global $wpdb;

			$placeholders = implode( ', ', array_fill( 0, count( $tables ), '%s' ) );
			$schema       = (string) $wpdb->dbname;

			// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT TABLE_NAME, DATA_LENGTH, INDEX_LENGTH, TABLE_ROWS
					 FROM information_schema.TABLES
					 WHERE TABLE_SCHEMA = %s
					   AND TABLE_NAME IN ( {$placeholders} )",
					array_merge( array( $schema ), $tables )
				)
			);
			// phpcs:enable WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

			return self::summarize_table_usage( $tables, is_array( $rows ) ? $rows : array() );
		}

		/**
		 * Hosts that hide information_schema still answer SHOW TABLE STATUS.
		 *
		 * @param string[] $tables Table names.
		 * @return array{bytes:int,rows:array<string,int>,meta_rows:int}
		 */
		private static function query_table_status_fallback( $tables ) {
			global $wpdb;

			$status_rows = array();

			foreach ( $tables as $table ) {
				// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$row = $wpdb->get_row( $wpdb->prepare( 'SHOW TABLE STATUS LIKE %s', $wpdb->esc_like( $table ) ) );
				// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

				if ( ! $row ) {
					continue;
				}

				$status_rows[] = (object) array(
					'TABLE_NAME'   => $table,
					'DATA_LENGTH'  => $row->Data_length ?? 0,
					'INDEX_LENGTH' => $row->Index_length ?? 0,
					'TABLE_ROWS'   => $row->Rows ?? 0,
				);
			}

			return self::summarize_table_usage( $tables, $status_rows );
		}

		/**
		 * @param string[] $tables Known table names.
		 * @param object[] $rows   Metadata rows.
		 * @return array{bytes:int,rows:array<string,int>,meta_rows:int}
		 */
		private static function summarize_table_usage( $tables, $rows ) {
			$bytes     = 0;
			$row_map   = array();
			$meta_name = class_exists( 'WP_Ulike_Meta_Schema' ) ? WP_Ulike_Meta_Schema::table() : '';

			foreach ( $rows as $row ) {
				$name = isset( $row->TABLE_NAME ) ? (string) $row->TABLE_NAME : '';

				if ( '' === $name || ! in_array( $name, $tables, true ) ) {
					continue;
				}

				$bytes            += (int) $row->DATA_LENGTH + (int) $row->INDEX_LENGTH;
				$row_map[ $name ]  = (int) $row->TABLE_ROWS;
			}

			return array(
				'bytes'     => $bytes,
				'rows'      => $row_map,
				'meta_rows' => ( '' !== $meta_name && isset( $row_map[ $meta_name ] ) ) ? $row_map[ $meta_name ] : 0,
			);
		}

		/**
		 * Auto-display rows for every content type this site can actually use.
		 *
		 * Activities and Topics only appear when BuddyPress or bbPress is present:
		 * a row reading "Off" for something the site cannot do reads as a fault.
		 *
		 * @param array $health Health report.
		 * @return array<int,array<string,mixed>>
		 */
		private static function get_content_type_rows( $health ) {
			$types = array(
				array(
					'label'     => esc_html__( 'Posts', 'wp-ulike' ),
					'on'        => ! empty( $health['auto_display'] ),
					'off_label' => esc_html__( 'Off / manual', 'wp-ulike' ),
					'available' => true,
				),
				array(
					'label'     => esc_html__( 'Comments', 'wp-ulike' ),
					'on'        => ! empty( $health['comments_auto_display'] ),
					'off_label' => esc_html__( 'Off', 'wp-ulike' ),
					'available' => true,
				),
				array(
					'label'     => esc_html__( 'Activities', 'wp-ulike' ),
					// Same detection the Content Types screen uses to decide
					// whether to offer these settings at all.
					'available' => function_exists( 'is_buddypress' ),
					'type'      => 'activity',
					'off_label' => esc_html__( 'Off', 'wp-ulike' ),
				),
				array(
					'label'     => esc_html__( 'Topics', 'wp-ulike' ),
					'available' => function_exists( 'is_bbpress' ),
					'type'      => 'topic',
					'off_label' => esc_html__( 'Off', 'wp-ulike' ),
				),
			);

			$rows = array();

			foreach ( $types as $type ) {
				if ( empty( $type['available'] ) ) {
					continue;
				}

				// Resolved only for types the site actually has: asking the repo
				// about an unregistered type answers from a null settings key.
				$on = isset( $type['on'] )
					? $type['on']
					: (bool) wp_ulike_setting_repo::isAutoDisplayOn( $type['type'] );

				$rows[] = array(
					'group' => 'setup',
					'label' => $type['label'],
					'value' => $on ? esc_html__( 'Auto-display on', 'wp-ulike' ) : $type['off_label'],
					'state' => $on ? 'good' : 'neutral',
				);
			}

			return $rows;
		}

		/**
		 * The guest cache cleanup offer, or null when there is nothing to offer.
		 *
		 * Deliberately absent on the vast majority of sites: it appears only once
		 * a site has accumulated enough dormant guest rows for the cleanup to be
		 * worth a moment of anyone's attention.
		 *
		 * @return array<string,mixed>|null
		 */
		public static function get_guest_cleanup_data() {
			if ( ! class_exists( 'WP_Ulike_Guest_Cache_Purge' ) ) {
				return null;
			}

			$base = array(
				'url'   => admin_url( 'admin-post.php' ),
				'nonce' => wp_create_nonce( 'wp_ulike_guest_cleanup' ),
			);

			if ( WP_Ulike_Guest_Cache_Purge::is_enabled() ) {
				return array_merge(
					$base,
					array(
						'state'      => 'enabled',
						'title'      => esc_html__( 'Daily guest cleanup is on', 'wp-ulike' ),
						'intro'      => esc_html__( 'Unused guest lookup rows are cleared once a day. Votes and totals stay as they are.', 'wp-ulike' ),
						'stop_label' => WP_Ulike_Guest_Cache_Purge::is_forced_on()
							? ''
							: esc_html__( 'Stop daily cleanup', 'wp-ulike' ),
					)
				);
			}

			// Turned off by hand: keep the way back visible, but only while there
			// is still something to reclaim. Once the table is tidy this card has
			// nothing to offer and a permanent "it is off" panel is just noise.
			if (
				WP_Ulike_Guest_Cache_Purge::preference_stored()
				&& WP_Ulike_Guest_Cache_Purge::can_run()
				&& WP_Ulike_Guest_Cache_Purge::estimate() >= WP_Ulike_Guest_Cache_Purge::SUGGEST_THRESHOLD
			) {
				return array_merge(
					$base,
					array(
						'state'       => 'disabled',
						'title'       => esc_html__( 'Daily guest cleanup is off', 'wp-ulike' ),
						'intro'       => esc_html__( 'Unused guest lookup rows stay until you turn this on again. Votes and totals stay as they are.', 'wp-ulike' ),
						'start_label' => esc_html__( 'Turn daily cleanup on', 'wp-ulike' ),
					)
				);
			}

			if ( ! WP_Ulike_Guest_Cache_Purge::should_suggest() ) {
				return null;
			}

			$rows = WP_Ulike_Guest_Cache_Purge::estimate();
			$days = WP_Ulike_Guest_Cache_Purge::days();

			// InnoDB's TABLE_ROWS is approximate; past this ceiling quote
			// "more than" rather than a multi-million guess as an exact count.
			$amount = WP_Ulike_Guest_Cache_Purge::estimate_is_capped()
				? sprintf(
					/* translators: %s: row count the estimate stopped at */
					esc_html__( 'more than %s', 'wp-ulike' ),
					number_format_i18n( WP_Ulike_Guest_Cache_Purge::ESTIMATE_CAP )
				)
				: number_format_i18n( $rows );

			return array_merge(
				$base,
				array(
					'state'         => 'offer',
					'rows'          => $rows,
					'title'         => esc_html__( 'Reclaim space from old guest records', 'wp-ulike' ),
					'intro'         => sprintf(
						/* translators: 1: row count, 2: number of days */
						esc_html__( 'The likes lookup table has grown to about %1$s rows. Guest records unused for %2$s days can be removed. Votes, counts, and reports stay as they are.', 'wp-ulike' ),
						$amount,
						number_format_i18n( $days )
					),
					'run_label'     => esc_html__( 'Clean up now', 'wp-ulike' ),
					'auto_label'    => esc_html__( 'Clean up now and keep it tidy daily', 'wp-ulike' ),
					'dismiss_label' => esc_html__( 'No thanks, keep everything', 'wp-ulike' ),
				)
			);
		}

		/**
		 * Run, schedule, or decline the guest cache cleanup.
		 *
		 * @return void
		 */
		public static function handle_guest_cleanup() {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'Permission denied.', 'wp-ulike' ) );
			}

			check_admin_referer( 'wp_ulike_guest_cleanup' );

			// Dismissing is always allowed; anything that deletes is not. Read mode
			// can change between the card being drawn and this request arriving, and
			// outside pulse read mode "last activity" is unreliable enough that the
			// pass would clear rows for guests who are still active.
			if ( ! class_exists( 'WP_Ulike_Guest_Cache_Purge' ) ) {
				wp_safe_redirect( self::get_about_url() );
				exit;
			}

			$mode   = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : '';
			$result = 'none';

			if ( 'dismiss' === $mode ) {
				WP_Ulike_Guest_Cache_Purge::dismiss();
				$result = 'dismissed';
			} elseif ( 'disable' === $mode ) {
				WP_Ulike_Guest_Cache_Purge::set_enabled( false );
				$result = 'stopped';
			} elseif ( 'enable' === $mode && WP_Ulike_Guest_Cache_Purge::can_run() ) {
				WP_Ulike_Guest_Cache_Purge::set_enabled( true );
				$result = 'resumed';
			} elseif ( in_array( $mode, array( 'once', 'auto' ), true ) && WP_Ulike_Guest_Cache_Purge::can_run() ) {
				if ( 'auto' === $mode ) {
					WP_Ulike_Guest_Cache_Purge::set_enabled( true );
				}

				// One bounded pass now so the effect is immediate and visible.
				// Anything left over is picked up by the next run, or by pressing
				// the button again on a site that only wanted the one-off.
				$pass = WP_Ulike_Guest_Cache_Purge::run(
					array(
						'dry_run'     => false,
						'max_batches' => WP_Ulike_Guest_Cache_Purge::CRON_BATCHES,
					)
				);

				WP_Ulike_Guest_Cache_Purge::flush_estimate();

				$result = 'auto' === $mode ? 'scheduled' : 'cleaned';

				set_transient(
					'wp_ulike_guest_cleanup_result',
					(int) ( $pass['deleted'] ?? 0 ),
					MINUTE_IN_SECONDS * 5
				);
			}

			self::flush_health_cache();

			wp_safe_redirect( add_query_arg( 'wp_ulike_cleanup', $result, self::get_about_url() ) );
			exit;
		}

		/**
		 * AJAX: download settings JSON.
		 *
		 * @return void
		 */
		public static function handle_export_settings() {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'Permission denied.', 'wp-ulike' ) );
			}

			check_admin_referer( 'wp_ulike_export_settings' );

			$filename = 'wp-ulike-settings-' . gmdate( 'Y-m-d' ) . '.json';

			header( 'Content-Type: application/json; charset=utf-8' );
			header( 'Content-Disposition: attachment; filename="' . $filename . '"' );

			echo self::export_settings_json(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON export
			exit;
		}

		/**
		 * Import settings from uploaded JSON.
		 *
		 * @return void
		 */
		public static function handle_import_settings() {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'Permission denied.', 'wp-ulike' ) );
			}

			check_admin_referer( 'wp_ulike_import_settings' );

			$redirect = admin_url( 'admin.php?page=wp-ulike-about' );

			if (
				empty( $_FILES['settings_file']['tmp_name'] )
				|| ! is_uploaded_file( $_FILES['settings_file']['tmp_name'] )
				|| ( isset( $_FILES['settings_file']['error'] ) && UPLOAD_ERR_OK !== (int) $_FILES['settings_file']['error'] )
			) {
				wp_safe_redirect( add_query_arg( 'wp_ulike_import', 'error_upload', $redirect ) );
				exit;
			}

			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- user upload.
			$raw     = file_get_contents( $_FILES['settings_file']['tmp_name'] );
			$payload = json_decode( $raw, true );

			if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $payload ) ) {
				wp_safe_redirect( add_query_arg( 'wp_ulike_import', 'error_json', $redirect ) );
				exit;
			}

			$result = self::import_settings( $payload );

			wp_safe_redirect(
				add_query_arg(
					'wp_ulike_import',
					is_wp_error( $result ) ? 'error_payload' : 'success',
					$redirect
				)
			);
			exit;
		}

		/**
		 * Repair missing database tables from Help.
		 *
		 * @return void
		 */
		public static function handle_repair_tables() {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'Permission denied.', 'wp-ulike' ) );
			}

			check_admin_referer( 'wp_ulike_repair_tables' );

			$report = self::repair_database_tables();
			$status = ! empty( $report['tables_ok'] ) ? 'success' : 'failed';

			wp_safe_redirect(
				add_query_arg(
					'wp_ulike_repair',
					$status,
					self::get_about_url()
				)
			);
			exit;
		}

		/**
		 * Switchable features, decorated for the Overview card.
		 *
		 * @return array<int,array<string,mixed>>
		 */
		public static function get_features_view_data() {
			if ( ! function_exists( 'wp_ulike_get_features' ) ) {
				return array();
			}

			$features = array();

			foreach ( wp_ulike_get_features() as $key => $feature ) {
				$enabled = wp_ulike_is_feature_enabled( $key );

				$features[] = array(
					'key'         => $key,
					'label'       => isset( $feature['label'] ) ? $feature['label'] : $key,
					'description' => isset( $feature['description'] ) ? $feature['description'] : '',
					'icon'        => isset( $feature['icon'] ) ? $feature['icon'] : 'admin-generic',
					'badge'       => isset( $feature['badge'] ) ? $feature['badge'] : '',
					'enabled'     => $enabled,
					// Only meaningful while the switch is on — it guards the
					// off transition, and there is nothing to warn about when
					// the module is already off.
					'warning'     => $enabled && ! empty( $feature['warning'] ) ? $feature['warning'] : '',
					// A link to somewhere that no longer exists is worse than none.
					'url'         => $enabled && ! empty( $feature['url'] ) ? $feature['url'] : '',
				);
			}

			return $features;
		}

		/**
		 * Save the feature switches from Overview.
		 *
		 * @return void
		 */
		public static function handle_save_features() {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'Permission denied.', 'wp-ulike' ) );
			}

			check_admin_referer( 'wp_ulike_save_features' );

			$submitted = isset( $_POST['wp_ulike_features'] ) && is_array( $_POST['wp_ulike_features'] )
				? array_map( 'sanitize_key', wp_unslash( $_POST['wp_ulike_features'] ) )
				: array();

			wp_ulike_save_feature_states( $submitted );
			self::flush_health_cache();

			wp_safe_redirect(
				add_query_arg(
					'wp_ulike_features',
					'saved',
					self::get_about_url()
				)
			);
			exit;
		}

		/**
		 * Clear versioned statistics caches from Help.
		 *
		 * @return void
		 */
		public static function handle_flush_stats_cache() {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'Permission denied.', 'wp-ulike' ) );
			}

			check_admin_referer( 'wp_ulike_flush_stats_cache' );

			WP_Ulike_Query_Cache::flush_stats();
			delete_transient( self::get_health_report_cache_key() );

			wp_safe_redirect(
				add_query_arg(
					'wp_ulike_stats_cache',
					'flushed',
					self::get_about_url()
				)
			);
			exit;
		}

		/**
		 * Create any missing WP ULike database tables.
		 *
		 * @return array{tables_ok: bool, missing_tables: string[]}
		 */
		public static function repair_database_tables() {
			wp_ulike_activator::get_instance()->install_tables();

			// Repair should leave the numbers people actually look at correct,
			// not just the table structure. Cached like/dislike totals can fall
			// out of step with the ledger (restored backup, rows deleted straight
			// from the database, an interrupted migration) and nothing else puts
			// them back. Bounded so a large site cannot stall this request --
			// `wp ulike pulse recount --yes` finishes a big catch-up.
			if ( class_exists( 'WP_Ulike_Pulse_Counter_Repair' ) && WP_Ulike_Pulse_Counter_Repair::can_run() ) {
				WP_Ulike_Pulse_Counter_Repair::run(
					array(
						'dry_run'     => false,
						'max_batches' => 10,
					)
				);
			}

			delete_transient( self::get_health_report_cache_key() );

			return self::get_tables_health();
		}

		/**
		 * Required database tables (health, repair, Site Health).
		 *
		 * @return array<string, string> Label => full table name.
		 */
		public static function get_required_tables() {
			if ( wp_ulike_use_pulse_queries() ) {
				return WP_Ulike_Pulse_Log_Bridge::get_storage_tables();
			}

			return WP_Ulike_Pulse_Registry::legacy_health_tables();
		}

		/**
		 * Check whether a table exists.
		 *
		 * @param string $table_name Full table name.
		 * @return bool
		 */
		public static function table_exists( $table_name ) {
			global $wpdb;

			$result = $wpdb->get_var(
				$wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table_name ) )
			);

			return $result === $table_name;
		}

		/**
		 * Plain-language Overview summary (may contain safe HTML links).
		 *
		 * @param array $health Health report.
		 * @return string
		 */
		public static function get_overview_summary( $health ) {
			$today     = (int) ( $health['today_votes'] ?? 0 );
			$new       = (int) ( $health['new_votes'] ?? 0 );
			$total     = (int) ( $health['log_count'] ?? 0 );
			$stats_url = esc_url( $health['statistics_url'] ?? self::get_statistics_url() );

			if ( $new > 0 && $stats_url ) {
				return wp_kses_post(
					sprintf(
						/* translators: 1: vote count, 2: statistics admin URL */
						__( 'You have <strong>%1$s</strong> new votes since your last visit to Statistics. <a href="%2$s">Open Statistics</a> for charts and filters.', 'wp-ulike' ),
						number_format_i18n( $new ),
						$stats_url
					)
				);
			}

			if ( $today > 0 && $stats_url ) {
				return wp_kses_post(
					sprintf(
						/* translators: 1: votes today, 2: statistics admin URL */
						__( '<strong>%1$s</strong> votes today on your site. Numbers below are a quick snapshot—<a href="%2$s">Statistics</a> has the full breakdown.', 'wp-ulike' ),
						number_format_i18n( $today ),
						$stats_url
					)
				);
			}

			if ( ! empty( $health['auto_display'] ) && $total > 0 ) {
				return sprintf(
					/* translators: %s: total vote count */
					esc_html__( 'Buttons are active on posts and you have %s total votes stored. Use Statistics when you need date ranges and detailed reports.', 'wp-ulike' ),
					number_format_i18n( $total )
				);
			}

			if ( empty( $health['auto_display'] ) ) {
				return esc_html__( 'Like buttons are not on posts automatically yet. Turn on auto-display in Settings, or add the ULike block / shortcode where you want votes.', 'wp-ulike' );
			}

			if ( (int) ( $health['log_count'] ?? 0 ) === 0 ) {
				$preview          = ! empty( $health['preview_url'] ) ? $health['preview_url'] : '';
				$content_types_url = esc_url( self::get_settings_url( 'content-types' ) );

				if ( $preview ) {
					return wp_kses_post(
						sprintf(
							/* translators: 1: sample post URL, 2: Content Types settings URL */
							__( 'No votes recorded yet. Test the button on a <a href="%1$s" target="_blank" rel="noopener noreferrer">single post</a> (not the homepage). Adjust display under <a href="%2$s">Settings → Content Types → Posts</a>.', 'wp-ulike' ),
							esc_url( $preview ),
							$content_types_url
						)
					);
				}

				return wp_kses_post(
					sprintf(
						/* translators: %s: Content Types settings URL */
						__( 'No votes recorded yet. Buttons show on single posts by default, not on the homepage. Check display under <a href="%s">Settings → Content Types → Posts</a>.', 'wp-ulike' ),
						$content_types_url
					)
				);
			}

			return esc_html__( 'Your setup looks ready. Configure buttons below or open Statistics when you start receiving votes.', 'wp-ulike' );
		}

		/**
		 * Status row group labels for the Overview grid.
		 *
		 * @return array<string, string>
		 */
		public static function get_status_group_labels() {
			return apply_filters(
				'wp_ulike_about_status_group_labels',
				array(
					'engagement' => esc_html__( 'Engagement snapshot', 'wp-ulike' ),
					'setup'      => esc_html__( 'Site setup', 'wp-ulike' ),
					'pro'        => esc_html__( 'WP ULike Pro', 'wp-ulike' ),
				)
			);
		}

		/**
		 * Plugins / features detected on this site (for sidebar).
		 *
		 * @return array<int, string>
		 */
		public static function get_detected_integrations() {
			$active = array(
				esc_html__( 'Posts', 'wp-ulike' ),
				esc_html__( 'Comments', 'wp-ulike' ),
			);

			if ( class_exists( 'WooCommerce' ) ) {
				$active[] = 'WooCommerce';
			}
			if ( function_exists( 'buddypress' ) ) {
				$active[] = 'BuddyPress';
			}
			if ( function_exists( 'is_bbpress' ) ) {
				$active[] = 'bbPress';
			}
			if ( class_exists( 'Easy_Digital_Downloads' ) ) {
				$active[] = 'EDD';
			}

			return apply_filters( 'wp_ulike_about_detected_integrations', $active );
		}

		/**
		 * Default sidebar meta rows (before Pro filter).
		 *
		 * @param array $health Health report.
		 * @return array<int, array<string, string>>
		 */
		public static function get_default_sidebar_meta( $health ) {
			$meta = array();

			if ( ! empty( $health['cache_enabled'] ) ) {
				$meta[] = array(
					'label' => esc_html__( 'Caching helper', 'wp-ulike' ),
					'value' => esc_html__( 'On (Settings → General)', 'wp-ulike' ),
					'url'   => self::get_settings_url( 'general' ),
				);
			}

			$meta[] = array(
				'label' => esc_html__( 'Documentation', 'wp-ulike' ),
				'value' => esc_html__( 'Setup & hooks', 'wp-ulike' ),
				'url'   => 'https://docs.wpulike.com/?utm_source=overview-sidebar&utm_medium=wp-dash',
			);

			return $meta;
		}

		/**
		 * Group status rows for template rendering.
		 *
		 * @param array $rows Status rows.
		 * @return array<string, array<int, array>>
		 */
		public static function group_status_rows( $rows ) {
			$grouped = array();

			foreach ( (array) $rows as $row ) {
				$key = isset( $row['group'] ) ? $row['group'] : 'setup';
				if ( ! isset( $grouped[ $key ] ) ) {
					$grouped[ $key ] = array();
				}
				$grouped[ $key ][] = $row;
			}

			return $grouped;
		}

		/**
		 * Label for posts logging method.
		 *
		 * @param string $method Raw method key.
		 * @return string
		 */
		public static function format_logging_method_label( $method ) {
			return wp_ulike_get_logging_method_label( $method );
		}

		/**
		 * Human-readable post button placement summary for Help.
		 *
		 * @return string
		 */
		public static function get_post_display_summary() {
			if ( ! wp_ulike_setting_repo::isAutoDisplayOn( 'post' ) ) {
				return esc_html__( 'Manual (shortcode or block)', 'wp-ulike' );
			}

			$parts   = array( esc_html__( 'Auto on posts', 'wp-ulike' ) );
			$hidden  = wp_ulike_setting_repo::getPostAutoDisplayFilters();
			$hide_map = array(
				'home'     => esc_html__( 'homepage hidden', 'wp-ulike' ),
				'single'   => esc_html__( 'singular views filtered', 'wp-ulike' ),
				'archive'  => esc_html__( 'archives hidden', 'wp-ulike' ),
				'category' => esc_html__( 'categories hidden', 'wp-ulike' ),
				'search'   => esc_html__( 'search hidden', 'wp-ulike' ),
				'tag'      => esc_html__( 'tags hidden', 'wp-ulike' ),
				'author'   => esc_html__( 'author pages hidden', 'wp-ulike' ),
			);

			foreach ( (array) $hidden as $key ) {
				if ( isset( $hide_map[ $key ] ) ) {
					$parts[] = $hide_map[ $key ];
				}
			}

			$post_types = wp_ulike_setting_repo::getPostTypesFilterList();
			if ( ! empty( $post_types ) && is_array( $post_types ) ) {
				$parts[] = sprintf(
					/* translators: %s: comma-separated post type slugs */
					esc_html__( 'exceptions: %s', 'wp-ulike' ),
					implode( ', ', array_map( 'sanitize_key', $post_types ) )
				);
			}

			return implode( ' · ', $parts );
		}

		/**
		 * Label for posts auto-display position setting.
		 *
		 * @return string
		 */
		public static function get_post_button_position_label() {
			return wp_ulike_get_post_auto_display_position_label(
				wp_ulike_get_option( 'posts_group|auto_display_position', 'bottom' )
			);
		}

		/**
		 * Active post template display name.
		 *
		 * @return string
		 */
		public static function get_post_template_label() {
			$key       = wp_ulike_get_option( 'posts_group|template', 'wpulike-default' );
			$templates = function_exists( 'wp_ulike_generate_templates_list' ) ? wp_ulike_generate_templates_list() : array();

			if ( isset( $templates[ $key ]['name'] ) ) {
				return $templates[ $key ]['name'];
			}

			return $key;
		}

		/**
		 * Merge a live table check into a health report (Help / Site Health must not use stale cache).
		 *
		 * @param array $health Health report.
		 * @return array
		 */
		public static function apply_live_tables_health( $health ) {
			$tables_health = self::get_tables_health();

			$health['tables_ok']      = $tables_health['tables_ok'];
			$health['missing_tables'] = $tables_health['missing_tables'];

			return $health;
		}

		/**
		 * Transient key for cached Help page health report.
		 *
		 * @return string
		 */
	private static function get_health_report_cache_key() {
		// Version the key with the pulse cache version so any vote/engagement
		// bump (WP_Ulike_Query_Cache::bump) invalidates the health report
		// immediately instead of waiting up to 5 minutes.
		$version = class_exists( 'WP_Ulike_Query_Cache' ) ? WP_Ulike_Query_Cache::version() : 1;
		return 'wp_ulike_health_report_v1_' . $version;
	}

		/**
		 * Lightweight database table check (Site Health and similar).
		 *
		 * @return array{tables_ok: bool, missing_tables: string[]}
		 */
		public static function get_tables_health() {
			$tables_ok = true;
			$missing   = array();

			foreach ( self::get_required_tables() as $label => $table_name ) {
				if ( ! self::table_exists( $table_name ) ) {
					$tables_ok = false;
					$missing[] = $label;
				}
			}

			return array(
				'tables_ok'      => $tables_ok,
				'missing_tables' => $missing,
			);
		}

		/**
		 * Run health diagnostics for the About page Quick Start section.
		 *
		 * @param bool $force_refresh Bypass cached report.
		 * @return array
		 */
		public static function get_health_report( $force_refresh = false ) {
			if ( ! $force_refresh ) {
				$cached = get_transient( self::get_health_report_cache_key() );
				if ( is_array( $cached ) ) {
					// Keep CREATE errors fresh — they change on activate/repair.
					$cached['install_errors'] = class_exists( 'wp_ulike_activator' )
						? wp_ulike_activator::get_install_errors()
						: array();
					return $cached;
				}
			}

			$tables_health = self::get_tables_health();

			$auto_display = wp_ulike_setting_repo::isAutoDisplayOn( 'post' );
			$sample_post  = get_posts(
				array(
					'post_type'      => 'post',
					'post_status'    => 'publish',
					'posts_per_page' => 1,
					'orderby'        => 'date',
					'order'          => 'DESC',
					'no_found_rows'  => true,
				)
			);
			$preview_url  = ! empty( $sample_post[0] ) ? get_permalink( $sample_post[0]->ID ) : '';

			$new_votes = 0;
			if ( function_exists( 'wp_ulike_get_number_of_new_likes' ) ) {
				$new_votes = (int) wp_ulike_get_number_of_new_likes();
			}

			$cache_enabled = false;
			if ( function_exists( 'wp_ulike_get_option' ) ) {
				$cache_enabled = wp_ulike_is_true( wp_ulike_get_option( 'cache_exist', false ) );
			}

			$theme = wp_get_theme();

			$report = array(
				'tables_ok'              => $tables_health['tables_ok'],
				'missing_tables'         => $tables_health['missing_tables'],
				'install_errors'         => class_exists( 'wp_ulike_activator' )
					? wp_ulike_activator::get_install_errors()
					: array(),
				'is_pro'                 => defined( 'WP_ULIKE_PRO_VERSION' ),
				'auto_display'           => $auto_display,
				'comments_auto_display'  => wp_ulike_setting_repo::isAutoDisplayOn( 'comment' ),
				'storage_bytes'          => self::get_storage_bytes(),
				'preview_url'            => $preview_url,
				'plugin_version'         => WP_ULIKE_VERSION,
				'db_version'             => get_option( 'wp_ulike_dbVersion', WP_ULIKE_DB_VERSION ),
				'log_count'              => wp_ulike_count_all_logs(),
				'today_votes'            => wp_ulike_count_all_logs( 'today' ),
				'new_votes'              => $new_votes,
				'cache_enabled'          => $cache_enabled,
				'statistics_url'         => self::get_statistics_url(),
				'post_display_summary'   => self::get_post_display_summary(),
				'post_template_name'     => self::get_post_template_label(),
				'post_button_position'   => self::get_post_button_position_label(),
				'logging_method'         => wp_ulike_setting_repo::getMethod( 'post' ),
				'toast_notices'          => wp_ulike_is_true( wp_ulike_get_option( 'enable_toast_notice', true ) ),
				'active_theme'           => $theme->get( 'Name' ),
				'content_types_settings_url' => self::get_settings_url( 'content-types' ),
				'general_settings_url'       => self::get_settings_url( 'general' ),
			);

			set_transient( self::get_health_report_cache_key(), $report, 5 * MINUTE_IN_SECONDS );

			return $report;
		}

		/**
		 * Export plugin settings as JSON (settings API option blob).
		 *
		 * @return string
		 */
		public static function export_settings_json() {
			if ( class_exists( 'wp_ulike_developer_options' ) ) {
				wp_ulike_developer_options::migrate();
			}

			$settings  = get_option( 'wp_ulike_settings', array() );
			$customize = get_option( 'wp_ulike_customize', array() );

			if ( class_exists( 'wp_ulike_settings_api' ) ) {
				$settings_api = new wp_ulike_settings_api();
				$settings     = $settings_api->get_settings();
			}

			if ( class_exists( 'wp_ulike_customizer_api' ) ) {
				$customizer_api = new wp_ulike_customizer_api();
				$customize      = $customizer_api->get_values();
			}

			if ( ! is_array( $settings ) ) {
				$settings = array();
			}

			if ( ! is_array( $customize ) ) {
				$customize = array();
			}

			$developer = array();

			if ( class_exists( 'wp_ulike_developer_options' ) ) {
				wp_ulike_developer_options::extract( $settings );
				wp_ulike_developer_options::extract( $customize );
				$developer = wp_ulike_developer_options::form_values();
			}

			$data = array(
				'version'   => WP_ULIKE_VERSION,
				'exported'  => gmdate( 'c' ),
				'settings'  => $settings,
				'customize' => $customize,
				'developer' => $developer,
			);

			/**
			 * Extend the Help backup export payload.
			 *
			 * @param array $data Export payload (settings, customize, optional extensions).
			 */
			$data = apply_filters( 'wp_ulike_backup_export_payload', $data );

			return wp_json_encode( $data, JSON_PRETTY_PRINT );
		}

		/**
		 * Import settings from decoded JSON array.
		 *
		 * @param array $payload Import payload.
		 * @return true|WP_Error
		 */
		public static function import_settings( $payload ) {
			if ( ! array_key_exists( 'settings', $payload ) || ! is_array( $payload['settings'] ) ) {
				return new WP_Error( 'invalid_payload', __( 'Invalid settings file. Expected a JSON export from Help → Settings backup.', 'wp-ulike' ) );
			}

			$settings  = $payload['settings'];
			$developer = array();

			if ( class_exists( 'wp_ulike_developer_options' ) ) {
				$from_settings = wp_ulike_developer_options::extract( $settings );

				if ( isset( $payload['developer'] ) && is_array( $payload['developer'] ) ) {
					$developer = $payload['developer'];
				} else {
					$developer = is_array( $from_settings ) ? $from_settings : array();
				}
			}

			if ( class_exists( 'wp_ulike_settings_api' ) ) {
				$settings_api = new wp_ulike_settings_api();
				$settings     = $settings_api->sanitize_import_values( $settings );
			}

			// 'no' everywhere, like the settings save. Importing must not be the
			// one path that leaves this option autoloaded on an otherwise
			// identical site.
			update_option( 'wp_ulike_settings', $settings, 'no' );

			if ( ! empty( $payload['customize'] ) && is_array( $payload['customize'] ) ) {
				$customize = $payload['customize'];

				if ( class_exists( 'wp_ulike_developer_options' ) && ! isset( $payload['developer'] ) ) {
					$from_customize = wp_ulike_developer_options::extract( $customize );
					if ( is_array( $from_customize ) ) {
						$developer = array_merge( $from_customize, $developer );
					}
				}

				if ( class_exists( 'wp_ulike_customizer_api' ) ) {
					$customizer_api = new wp_ulike_customizer_api();
					$customize      = $customizer_api->sanitize_import_values( $customize );
				}

				update_option( 'wp_ulike_customize', $customize );
			}

			if ( class_exists( 'wp_ulike_developer_options' ) ) {
				wp_ulike_developer_options::replace( $developer );
			}

			/**
			 * Import extension data bundled with the backup payload.
			 *
			 * @param true|WP_Error $result  Import result. Return WP_Error to abort.
			 * @param array         $payload Full decoded import payload.
			 */
			$extension_result = apply_filters( 'wp_ulike_backup_import_extensions', true, $payload );

			if ( is_wp_error( $extension_result ) ) {
				return $extension_result;
			}

			delete_transient( self::get_health_report_cache_key() );

			/**
			 * Fires after a successful Help backup import.
			 *
			 * @param array $payload Full decoded import payload.
			 */
			do_action( 'wp_ulike_backup_imported', $payload );

			return true;
		}
	}
}
