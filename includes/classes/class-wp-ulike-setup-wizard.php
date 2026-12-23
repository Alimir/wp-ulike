<?php
/**
 * One-time setup wizard after a fresh install.
 *
 * @package WP_ULike
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_Ulike_Setup_Wizard' ) ) {

	class WP_Ulike_Setup_Wizard {

		const OPTION_KEY         = 'wp_ulike_setup_wizard';
		const USER_META_KEY      = 'wp_ulike_show_setup_wizard';
		const AJAX_SAVE          = 'wp_ulike_setup_wizard_save';
		const AJAX_DISMISS       = 'wp_ulike_setup_wizard_dismiss';
		const LAUNCH_ACTION      = 'wp_ulike_setup_wizard_launch';
		const RERUN_KEY          = 'wp_ulike_setup_wizard_rerun';
		const SCRIPT_HANDLE      = 'wp-ulike-setup-wizard';
		const STYLE_HANDLE       = 'wp-ulike-setup-wizard';

		/**
		 * @return void
		 */
		public static function init() {
			if ( ! is_admin() ) {
				return;
			}

			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
			add_action( 'admin_footer', array( __CLASS__, 'render_template' ) );
			add_action( 'wp_ajax_' . self::AJAX_SAVE, array( __CLASS__, 'ajax_save' ) );
			add_action( 'wp_ajax_' . self::AJAX_DISMISS, array( __CLASS__, 'ajax_dismiss' ) );
			add_action( 'admin_post_' . self::LAUNCH_ACTION, array( __CLASS__, 'handle_launch' ) );
		}

		/**
		 * Mark a true fresh install so the first admin who opens WP ULike sees setup.
		 * Safe for WP-CLI, AppSumo, hosts, and activates with no current user.
		 *
		 * @return void
		 */
		public static function mark_pending() {
			if ( 'done' === get_option( self::OPTION_KEY, '' ) ) {
				return;
			}

			update_option( self::OPTION_KEY, 'pending', false );
		}

		/**
		 * Link that opens the wizard again, for the Overview screen.
		 *
		 * @return string
		 */
		public static function launch_url() {
			return wp_nonce_url( admin_url( 'admin-post.php?action=' . self::LAUNCH_ACTION ), self::LAUNCH_ACTION );
		}

		/**
		 * Mark the wizard pending again and open it on the Overview.
		 *
		 * @return void
		 */
		public static function handle_launch() {
			if ( ! self::user_can_setup() ) {
				wp_die( esc_html__( 'Sorry, you are not allowed to do this.', 'wp-ulike' ), 403 );
			}

			check_admin_referer( self::LAUNCH_ACTION );

			update_option( self::OPTION_KEY, 'pending', false );
			// Running it again starts from what the site uses now, not from the first-run defaults.
			update_option( self::RERUN_KEY, '1', false );

			wp_safe_redirect( admin_url( 'admin.php?page=wp-ulike-about' ) );
			exit;
		}

		/**
		 * @param int $user_id Unused. Status is per-site so a second admin never sees it.
		 * @return bool
		 */
		public static function is_pending( $user_id = 0 ) {
			unset( $user_id );

			$status = get_option( self::OPTION_KEY, '' );

			if ( 'done' === $status ) {
				return false;
			}

			if ( 'pending' === $status ) {
				return true;
			}

			// First wizard build stored a user flag. Honor it once, then fold into the site option.
			$legacy_user = get_current_user_id();

			return $legacy_user && '1' === get_user_meta( $legacy_user, self::USER_META_KEY, true );
		}

		/**
		 * @param int $user_id User ID.
		 * @return bool
		 */
		protected static function user_can_setup( $user_id = 0 ) {
			if ( ! $user_id ) {
				$user_id = get_current_user_id();
			}

			return $user_id && user_can( $user_id, 'manage_options' );
		}

		/**
		 * @return bool
		 */
		protected static function should_show_on_screen() {
			if ( self::is_automated_context() || is_network_admin() ) {
				return false;
			}

			if ( ! self::is_pending() || ! self::user_can_setup() ) {
				return false;
			}

			$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

			$on_plugin_screen = ( 0 === strpos( $page, 'wp-ulike' ) );

			// License is the Pro-first next step. Do not cover the key form.
			if ( 'wp-ulike-pro-license' === $page ) {
				$on_plugin_screen = false;
			}

			return (bool) apply_filters( 'wp_ulike_setup_wizard_should_show', $on_plugin_screen );
		}

		/**
		 * Hosts, CLI, cron, imports, and REST must never paint admin UI.
		 *
		 * @return bool
		 */
		protected static function is_automated_context() {
			if ( defined( 'WP_CLI' ) && WP_CLI ) {
				return true;
			}

			if ( wp_doing_ajax() || wp_doing_cron() ) {
				return true;
			}

			if ( function_exists( 'wp_installing' ) && wp_installing() ) {
				return true;
			}

			if ( defined( 'WP_IMPORTING' ) && WP_IMPORTING ) {
				return true;
			}

			if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
				return true;
			}

			return false;
		}

		/**
		 * @param string $hook Admin hook suffix.
		 * @return void
		 */
		public static function enqueue_assets( $hook ) {
			if ( ! self::should_show_on_screen() ) {
				return;
			}

			$css_path = WP_ULIKE_ADMIN_DIR . '/assets/css/setup-wizard.css';
			$js_path  = WP_ULIKE_ADMIN_DIR . '/assets/js/setup-wizard.js';
			$css_ver  = file_exists( $css_path ) ? (string) filemtime( $css_path ) : WP_ULIKE_VERSION;
			$js_ver   = file_exists( $js_path ) ? (string) filemtime( $js_path ) : WP_ULIKE_VERSION;

			wp_enqueue_style(
				self::STYLE_HANDLE,
				WP_ULIKE_ADMIN_URL . '/assets/css/setup-wizard.css',
				array(),
				$css_ver
			);

			wp_enqueue_script(
				self::SCRIPT_HANDLE,
				WP_ULIKE_ADMIN_URL . '/assets/js/setup-wizard.js',
				array(),
				$js_ver,
				true
			);

			wp_localize_script(
				self::SCRIPT_HANDLE,
				'wpUlikeSetupWizard',
				array(
					'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
					'saveAction'  => self::AJAX_SAVE,
					'dismissAction' => self::AJAX_DISMISS,
					'nonce'       => wp_create_nonce( self::AJAX_SAVE ),
					'afterUrl'    => self::settings_url(),
					'previewUrl'  => self::preview_url(),
					'initial'     => self::initial_choices(),
					'i18n'        => array(
						'back'        => __( 'Back', 'wp-ulike' ),
						'continue'    => __( 'Continue', 'wp-ulike' ),
						'finish'      => __( 'Start using WP ULike', 'wp-ulike' ),
						'saving'      => __( 'Saving…', 'wp-ulike' ),
						'error'       => __( 'Could not save. Please try again.', 'wp-ulike' ),
						'needOne'     => __( 'Pick at least one place so people can find the button.', 'wp-ulike' ),
						'listJoin'    => __( ', ', 'wp-ulike' ),
						'listAnd'     => __( 'and', 'wp-ulike' ),
						'whoEveryone' => __( 'anyone can like', 'wp-ulike' ),
						'whoLoggedIn' => __( 'members only', 'wp-ulike' ),
						'likersOn'    => __( 'show who liked', 'wp-ulike' ),
						'likersOff'   => __( 'names stay hidden', 'wp-ulike' ),
						'placeBell'   => __( 'Place your bell', 'wp-ulike' ),
						'tryNext'     => __( 'Open a matching page and try a like.', 'wp-ulike' ),
						'styleLabel'  => __( '%s style', 'wp-ulike' ),
						'recap'       => /* translators: 1: places, 2: who can like, 3: likers visibility, 4: next step. */ __( 'Likes on %1$s. %2$s. %3$s. %4$s.', 'wp-ulike' ),
						'places'      => array(
							'post'       => __( 'posts', 'wp-ulike' ),
							'comment'    => __( 'comments', 'wp-ulike' ),
							'home'       => __( 'the homepage', 'wp-ulike' ),
							'archive'    => __( 'archives and categories', 'wp-ulike' ),
							'page'       => __( 'pages', 'wp-ulike' ),
							'product'    => __( 'products', 'wp-ulike' ),
							'buddypress' => __( 'activity', 'wp-ulike' ),
							'bbpress'    => __( 'forums', 'wp-ulike' ),
						),
						'after'       => array(
							'once'  => __( 'unlike once, then lock', 'wp-ulike' ),
							'allow' => __( 'unlike anytime', 'wp-ulike' ),
							'lock'  => __( 'first like stays', 'wp-ulike' ),
						),
					),
				)
			);
		}

		/**
		 * Starting answers by site type. They only pre-fill the steps (see
		 * initial_choices()); the person can change every one.
		 *
		 * Style ids that are not installed are dropped.
		 *
		 * @return array[]
		 */
		public static function presets() {
			$has_shop      = class_exists( 'WooCommerce' );
			$has_community = function_exists( 'is_buddypress' ) || function_exists( 'is_bbpress' );

			$community_surfaces = array( 'post', 'comment' );
			if ( function_exists( 'is_buddypress' ) ) {
				$community_surfaces[] = 'buddypress';
			}
			if ( function_exists( 'is_bbpress' ) ) {
				$community_surfaces[] = 'bbpress';
			}

			$presets = array(
				'blog'      => array(
					'surfaces'         => array( 'post', 'comment' ),
					'who_can_vote'     => 'everyone',
					'unlike_rule'      => 'allow',
					'show_likers'      => 'no',
					'template'         => 'wpulike-heart',
					'comment_template' => 'wpulike-default',
				),
				'magazine'  => array(
					'surfaces'         => array( 'post', 'home', 'archive' ),
					'who_can_vote'     => 'everyone',
					'unlike_rule'      => 'allow',
					'show_likers'      => 'no',
					'template'         => 'wpulike-default',
					'comment_template' => '',
				),
			);

			if ( $has_shop ) {
				$presets['shop'] = array(
					'surfaces'         => array( 'product' ),
					'who_can_vote'     => 'everyone',
					'unlike_rule'      => 'allow',
					'show_likers'      => 'no',
					'template'         => 'wpulike-robeen',
					'comment_template' => '',
				);
			}

			$presets['community'] = array(
				'surfaces'         => $community_surfaces,
				'who_can_vote'     => 'logged_in',
				'unlike_rule'      => 'allow',
				'show_likers'      => 'yes',
				'template'         => 'wpulike-animated-heart',
				'comment_template' => 'wpulike-default',
			);

			// Comments closed everywhere means a comments like would never show.
			if ( 'closed' === get_option( 'default_comment_status' ) ) {
				foreach ( $presets as $key => $preset ) {
					$presets[ $key ]['surfaces'] = array_values( array_diff( $preset['surfaces'], array( 'comment' ) ) );
				}
			}

			$allowed = self::selectable_templates();

			foreach ( $presets as $key => $preset ) {
				foreach ( array( 'template', 'comment_template' ) as $field ) {
					if ( '' !== $preset[ $field ] && ! in_array( $preset[ $field ], $allowed, true ) ) {
						$presets[ $key ][ $field ] = '';
					}
				}
			}

			return $presets;
		}

		/**
		 * Answers to pre-fill, from what the site already is. No UI: the person
		 * just sees sensible ticks and can change any of them.
		 *
		 * @return array
		 */
		public static function initial_choices() {
			$presets = self::presets();
			$key     = self::default_preset();
			$choices = isset( $presets[ $key ] ) ? $presets[ $key ] : array();

			// Never on unless someone asks for it.
			$choices['bell'] = wp_ulike_is_feature_enabled( WP_Ulike_Notifications::FEATURE ) ? 'yes' : 'no';

			if ( self::is_rerun() ) {
				$current = self::current_choices();
				if ( ! empty( $current['surfaces'] ) ) {
					$choices = array_merge( $choices, $current );
				}
			}

			return $choices;
		}

		/**
		 * Whether the wizard was opened again from Overview, on a site that already has settings.
		 *
		 * @return bool
		 */
		protected static function is_rerun() {
			return '1' === (string) get_option( self::RERUN_KEY, '' );
		}

		/**
		 * The answers that match the settings saved right now, so running the wizard again
		 * and finishing it changes nothing unless the person changes an answer.
		 *
		 * @return array
		 */
		protected static function current_choices() {
			$settings = get_option( 'wp_ulike_settings', array() );
			$posts    = self::group( is_array( $settings ) ? $settings : array(), 'posts_group' );
			$auto     = ! empty( $posts['enable_auto_display'] );
			$show_on  = class_exists( 'wp_ulike_setting_repo' ) ? wp_ulike_setting_repo::convertHideFiltersToShowOn( isset( $posts['auto_display_filter'] ) ? $posts['auto_display_filter'] : array() ) : array( 'single' );
			$types    = isset( $posts['auto_display_filter_post_types'] ) ? (array) $posts['auto_display_filter_post_types'] : array( 'post' );
			$single   = in_array( 'single', $show_on, true );

			$surfaces = array();
			if ( $auto && $single && in_array( 'post', $types, true ) ) {
				$surfaces[] = 'post';
			}
			if ( $auto && $single && in_array( 'page', $types, true ) ) {
				$surfaces[] = 'page';
			}
			if ( $auto && $single && in_array( 'product', $types, true ) ) {
				$surfaces[] = 'product';
			}
			if ( $auto && in_array( 'home', $show_on, true ) ) {
				$surfaces[] = 'home';
			}
			if ( $auto && in_array( 'archive', $show_on, true ) ) {
				$surfaces[] = 'archive';
			}
			foreach ( array( 'comment' => 'comments_group', 'buddypress' => 'buddypress_group', 'bbpress' => 'bbpress_group' ) as $surface => $group_key ) {
				$group = self::group( is_array( $settings ) ? $settings : array(), $group_key );
				if ( ! empty( $group['enable_auto_display'] ) ) {
					$surfaces[] = $surface;
				}
			}

			$who      = isset( $posts['enable_only_logged_in_users'] ) && 'logged_in' === $posts['enable_only_logged_in_users'] ? 'logged_in' : 'everyone';
			$unlike   = isset( $posts['unlike_rule'] ) && in_array( $posts['unlike_rule'], array( 'allow', 'once', 'lock' ), true ) ? $posts['unlike_rule'] : 'allow';
			$template = isset( $posts['template'] ) && in_array( $posts['template'], self::selectable_templates(), true ) ? $posts['template'] : '';

			return array(
				'surfaces'     => $surfaces,
				'who_can_vote' => $who,
				'unlike_rule'  => $unlike,
				'show_likers'  => ! empty( $posts['enable_likers_box'] ) ? 'yes' : 'no',
				'template'     => $template,
			);
		}

		/**
		 * One line saying why the answers are pre-filled, when the site is not a plain blog.
		 *
		 * @return string
		 */
		public static function detected_note() {
			$notes = array(
				'shop'      => __( 'We pre-selected options for your WooCommerce shop.', 'wp-ulike' ),
				'community' => __( 'We pre-selected options for your community site.', 'wp-ulike' ),
				'magazine'  => __( 'We pre-selected options for a news site.', 'wp-ulike' ),
			);
			$key   = self::default_preset();

			if ( self::is_rerun() ) {
				return '';
			}

			return isset( $notes[ $key ] ) ? $notes[ $key ] : '';
		}

		/**
		 * Preset to select first, based on what is installed.
		 *
		 * @return string
		 */
		public static function default_preset() {
			$presets = self::presets();

			if ( isset( $presets['shop'] ) ) {
				return 'shop';
			}

			$membership = array( 'MemberPress', 'PMPro_Membership_Level', 'UM', 'LearnDash_Settings_Section', 'BuddyBoss_Platform', 'PeepSo', 'RCP_Capabilities', 'WLM3_Plugin' );
			$has_member = false;
			foreach ( $membership as $class_name ) {
				if ( class_exists( $class_name, false ) ) {
					$has_member = true;
					break;
				}
			}

			if ( $has_member || function_exists( 'is_buddypress' ) || function_exists( 'is_bbpress' ) ) {
				return 'community';
			}

			// A large, categorised archive reads as a news site; the button then
			// belongs on lists too, not only on single posts.
			$counts     = wp_count_posts( 'post' );
			$published  = isset( $counts->publish ) ? (int) $counts->publish : 0;
			$categories = wp_count_terms( array( 'taxonomy' => 'category', 'hide_empty' => true ) );
			$categories = is_wp_error( $categories ) ? 0 : (int) $categories;

			if ( $published >= 30 && $categories >= 5 ) {
				return 'magazine';
			}

			return 'blog';
		}

		/**
		 * @return void
		 */
		public static function render_template() {
			if ( ! self::should_show_on_screen() ) {
				return;
			}

			$template = WP_ULIKE_ADMIN_DIR . '/includes/templates/setup-wizard-dialog.php';

			if ( is_readable( $template ) ) {
				include $template;
			}
		}

		/**
		 * @return void
		 */
		public static function ajax_save() {
			check_ajax_referer( self::AJAX_SAVE, 'nonce' );

			if ( ! self::user_can_setup() ) {
				wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
			}

			$surfaces = isset( $_POST['surfaces'] ) ? (array) wp_unslash( $_POST['surfaces'] ) : array();
			$surfaces = array_values( array_intersect( array_map( 'sanitize_key', $surfaces ), self::allowed_surfaces() ) );

			if ( empty( $surfaces ) ) {
				wp_send_json_error( array( 'message' => 'need_one' ), 400 );
			}

			$who_can_vote = isset( $_POST['who_can_vote'] ) ? sanitize_key( wp_unslash( $_POST['who_can_vote'] ) ) : 'everyone';
			if ( ! in_array( $who_can_vote, array( 'everyone', 'logged_in' ), true ) ) {
				$who_can_vote = 'everyone';
			}

			$unlike_rule = isset( $_POST['unlike_rule'] ) ? sanitize_key( wp_unslash( $_POST['unlike_rule'] ) ) : 'allow';
			if ( ! in_array( $unlike_rule, array( 'allow', 'once', 'lock' ), true ) ) {
				$unlike_rule = 'allow';
			}

			$show_likers = isset( $_POST['show_likers'] ) ? sanitize_key( wp_unslash( $_POST['show_likers'] ) ) : 'no';
			$show_likers = 'yes' === $show_likers;

			$template = isset( $_POST['template'] ) ? sanitize_text_field( wp_unslash( $_POST['template'] ) ) : '';
			if ( ! in_array( $template, self::selectable_templates(), true ) ) {
				$template = '';
			}

			$template_overrides = array();
			foreach ( array( 'comment' => 'comments_group', 'buddypress' => 'buddypress_group', 'bbpress' => 'bbpress_group' ) as $surface => $group_key ) {
				$field = 'template_' . $surface;
				$value = isset( $_POST[ $field ] ) ? sanitize_text_field( wp_unslash( $_POST[ $field ] ) ) : '';
				if ( '' !== $value && in_array( $value, self::selectable_templates(), true ) && in_array( $surface, $surfaces, true ) ) {
					$template_overrides[ $group_key ] = $value;
				}
			}

			self::persist_choices( $surfaces, $who_can_vote, $unlike_rule, $show_likers, $template, $template_overrides );
			$bell_url = self::save_bell_choice( isset( $_POST['bell'] ) ? sanitize_key( wp_unslash( $_POST['bell'] ) ) : '' );
			self::clear_pending();

			wp_send_json_success( $bell_url ? array( 'bellUrl' => $bell_url ) : null );
		}

		/**
		 * Follow the answer about the notification bell.
		 *
		 * @param string $choice yes or no; anything else changes nothing.
		 * @return string Where to place a bell that was just turned on, or an empty string.
		 */
		protected static function save_bell_choice( $choice ) {
			$enabled = wp_ulike_is_feature_enabled( WP_Ulike_Notifications::FEATURE );

			if ( 'yes' === $choice && ! $enabled ) {
				WP_Ulike_Notifications::switch_on();

				// The extra argument makes the browser load the Overview again when the wizard
				// is already on it. With only a new #hash it would stay on the old page.
				return add_query_arg( 'bell', 'on', WP_Ulike_Overview::get_about_url() ) . '#wp-ulike-bell-card';
			}

			if ( 'no' === $choice ) {
				// Asked and answered, so the admin screens do not suggest it again.
				WP_Ulike_Quick_Settings::dismiss( WP_Ulike_Notifications::HINT );

				if ( $enabled ) {
					WP_Ulike_Notifications::switch_off();
				}
			}

			return '';
		}

		/**
		 * Close the wizard without choosing anything.
		 *
		 * Deliberately writes no settings. A fresh install has already been
		 * seeded with working defaults, so "skip" means keep those -- not
		 * silently switch on whatever happened to be ticked. It must never
		 * require a surface selection either: the save path validates that
		 * because saving nothing would be meaningless, but refusing to *close*
		 * until something is ticked leaves an admin with no way out of a modal.
		 *
		 * @return void
		 */
		public static function ajax_dismiss() {
			check_ajax_referer( self::AJAX_SAVE, 'nonce' );

			if ( ! self::user_can_setup() ) {
				wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
			}

			self::clear_pending();

			wp_send_json_success();
		}

		protected static function persist_choices( $surfaces, $who_can_vote, $unlike_rule, $show_likers, $template = '', $template_overrides = array() ) {
			$settings = get_option( 'wp_ulike_settings', array() );

			if ( ! is_array( $settings ) ) {
				$settings = array();
			}

			// Running the wizard again must only change what the person changes: everything it
			// does not ask about, and every answer left as it was, keeps its saved value.
			$rerun   = self::is_rerun();
			$current = $rerun ? self::current_choices() : array();

			$wants_posts    = in_array( 'post', $surfaces, true );
			$wants_home     = in_array( 'home', $surfaces, true );
			$wants_pages    = in_array( 'page', $surfaces, true );
			$wants_product  = in_array( 'product', $surfaces, true ) && class_exists( 'WooCommerce' );
			$wants_comments = in_array( 'comment', $surfaces, true );
			$wants_bp       = in_array( 'buddypress', $surfaces, true ) && function_exists( 'is_buddypress' );
			$wants_bb       = in_array( 'bbpress', $surfaces, true ) && function_exists( 'is_bbpress' );
			$wants_archive  = in_array( 'archive', $surfaces, true );
			$wants_content  = $wants_posts || $wants_home || $wants_pages || $wants_product || $wants_archive;

			$show_on = array();
			if ( $wants_posts || $wants_pages || $wants_product ) {
				$show_on[] = 'single';
			}
			if ( $wants_home ) {
				$show_on[] = 'home';
			}
			if ( $wants_archive ) {
				$show_on = array_merge( $show_on, array( 'archive', 'category', 'tag', 'author' ) );
			}
			if ( $wants_product ) {
				$show_on[] = 'wc_grid';
			}

			$post_types = array();
			if ( $wants_posts || $wants_home || $wants_archive ) {
				$post_types[] = 'post';
			}
			if ( $wants_pages ) {
				$post_types[] = 'page';
			}
			if ( $wants_product ) {
				$post_types[] = 'product';
			}

			$posts = self::group( $settings, 'posts_group' );

			// Post types the wizard has no question for (custom ones) stay as they were.
			if ( $rerun && isset( $posts['auto_display_filter_post_types'] ) ) {
				$post_types = array_values( array_unique( array_merge( $post_types, array_diff( (array) $posts['auto_display_filter_post_types'], array( 'post', 'page', 'product' ) ) ) ) );
			}

			// Search results and shop grids are not asked about either: keep their saved state.
			if ( $rerun && isset( $posts['auto_display_filter'] ) && is_array( $posts['auto_display_filter'] ) && class_exists( 'wp_ulike_setting_repo' ) ) {
				$old_show = wp_ulike_setting_repo::convertHideFiltersToShowOn( $posts['auto_display_filter'] );
				$show_on  = array_merge( array_diff( $show_on, array( 'wc_grid' ) ), array_intersect( $old_show, array( 'search', 'wc_grid' ) ) );
			}

			$posts['enable_auto_display'] = $wants_content;

			if ( $wants_content ) {
				$posts['auto_display_filter']            = class_exists( 'wp_ulike_setting_repo' )
					? wp_ulike_setting_repo::convertShowOnToHideFilters( $show_on )
					: array();
				$posts['auto_display_filter_post_types'] = $post_types;

				// Lists are the top "it did not show up" complaint. Many themes
				// print excerpts there, which skip the_content, so a list choice
				// has to cover them too or the button silently never appears.
				if ( $wants_home || $wants_archive || ! $rerun ) {
					$posts['auto_display_on_excerpts'] = $wants_home || $wants_archive;
				}
			}

			$rules_changed = ! $rerun
				|| $who_can_vote !== $current['who_can_vote']
				|| $unlike_rule !== $current['unlike_rule']
				|| ( $show_likers ? 'yes' : 'no' ) !== $current['show_likers'];

			$settings['posts_group'] = $rules_changed ? self::apply_vote_rules( $posts, $who_can_vote, $unlike_rule, $show_likers && $wants_content ) : $posts;

			$comments = self::group( $settings, 'comments_group' );
			$comments['enable_auto_display'] = $wants_comments;
			$settings['comments_group']      = $rules_changed ? self::apply_vote_rules( $comments, $who_can_vote, $unlike_rule, $show_likers && $wants_comments ) : $comments;

			if ( function_exists( 'is_buddypress' ) ) {
				$buddypress = self::group( $settings, 'buddypress_group' );
				$buddypress['enable_auto_display'] = $wants_bp;
				// Activity checkbox is "stream and activity comments". The
				// Comments checkbox is WordPress post comments only.
				$buddypress['enable_comments']     = $wants_bp;
				if ( $wants_bp && empty( $buddypress['auto_display_position'] ) ) {
					$buddypress['auto_display_position'] = 'content';
				}
				$settings['buddypress_group']      = $rules_changed ? self::apply_vote_rules( $buddypress, $who_can_vote, $unlike_rule, $show_likers && $wants_bp ) : $buddypress;
			}

			if ( function_exists( 'is_bbpress' ) ) {
				$bbpress = self::group( $settings, 'bbpress_group' );
				$bbpress['enable_auto_display'] = $wants_bb;
				$settings['bbpress_group']      = $rules_changed ? self::apply_vote_rules( $bbpress, $who_can_vote, $unlike_rule, $show_likers && $wants_bb ) : $bbpress;
			}

			// A style is written only when it is a real change: a saved style the wizard does not
			// offer (a Pro style, a comment style) is never replaced by choosing nothing.
			$write_template = '' !== $template && ( ! $rerun || $template !== $current['template'] );

			if ( $write_template || ! empty( $template_overrides ) ) {
				foreach ( array( 'posts_group', 'comments_group', 'buddypress_group', 'bbpress_group' ) as $group_key ) {
					$group_template = isset( $template_overrides[ $group_key ] ) ? $template_overrides[ $group_key ] : ( $write_template ? $template : '' );
					if ( '' !== $group_template && isset( $settings[ $group_key ] ) ) {
						$settings[ $group_key ]['template'] = $group_template;
					}
				}
			}

			update_option( 'wp_ulike_settings', $settings, 'no' );
			do_action( 'wp_ulike_settings_saved', $settings );
		}

		protected static function allowed_surfaces() {
			$allowed = array( 'post', 'home', 'archive', 'page', 'comment' );

			if ( function_exists( 'is_buddypress' ) ) {
				$allowed[] = 'buddypress';
			}

			if ( function_exists( 'is_bbpress' ) ) {
				$allowed[] = 'bbpress';
			}

			if ( class_exists( 'WooCommerce' ) ) {
				$allowed[] = 'product';
			}

			return $allowed;
		}

		/**
		 * Template ids the wizard may apply: everything the picker shows unlocked.
		 *
		 * @return string[]
		 */
		public static function selectable_templates() {
			if ( ! function_exists( 'wp_ulike_generate_templates_list' ) ) {
				return array();
			}

			// Only the free styles. A fresh install should not meet a wall of
			// Pro previews, and Pro styles stay one click away in Settings.
			$free = (array) apply_filters(
				'wp_ulike_setup_wizard_templates',
				array( 'wpulike-default', 'wpulike-heart', 'wpulike-robeen', 'wpulike-animated-heart', 'wpulike-crown', 'wpulike-confetti' )
			);

			$list = (array) wp_ulike_generate_templates_list();
			$ids  = array();
			foreach ( $free as $id ) {
				if ( isset( $list[ $id ] ) && empty( $list[ $id ]['is_locked'] ) ) {
					$ids[] = (string) $id;
				}
			}

			return $ids;
		}

		protected static function group( $settings, $key ) {
			return isset( $settings[ $key ] ) && is_array( $settings[ $key ] ) ? $settings[ $key ] : array();
		}

		protected static function apply_vote_rules( $group, $who_can_vote, $unlike_rule, $show_likers ) {
			$group['enable_only_logged_in_users'] = $who_can_vote;
			$group['unlike_rule']                 = $unlike_rule;
			$group['enable_likers_box']           = (bool) $show_likers;

			return self::maybe_set_guest_display( $group, $who_can_vote );
		}

		/**
		 * A real page to try the button on: the newest public post, else the homepage.
		 *
		 * @return string
		 */
		protected static function preview_url() {
			$posts = get_posts(
				array(
					'numberposts'      => 1,
					'post_type'        => 'post',
					'post_status'      => 'publish',
					'has_password'     => false,
					'suppress_filters' => true,
					'fields'           => 'ids',
				)
			);

			return $posts ? (string) get_permalink( $posts[0] ) : home_url( '/' );
		}

		protected static function settings_url() {
			if ( defined( 'WP_ULIKE_PRO_VERSION' ) && ! get_option( 'wp_ulike_pro_license_key' ) ) {
				return admin_url( 'admin.php?page=wp-ulike-pro-license' );
			}

			if ( class_exists( 'WP_Ulike_Overview' ) ) {
				return WP_Ulike_Overview::get_settings_url( 'content-types' );
			}

			return admin_url( 'admin.php?page=wp-ulike-settings&settings-page=content-types' );
		}

		/**
		 * Set guest display only when unset. Never replace Pro “modal” or a saved value.
		 *
		 * @param array  $group        Content type group.
		 * @param string $who_can_vote everyone|logged_in.
		 * @return array
		 */
		protected static function maybe_set_guest_display( $group, $who_can_vote ) {
			if ( 'logged_in' !== $who_can_vote || array_key_exists( 'logged_out_display_type', $group ) ) {
				return $group;
			}

			$group['logged_out_display_type'] = defined( 'WP_ULIKE_PRO_VERSION' ) ? 'modal' : 'button';

			return $group;
		}

		/**
		 * @return void
		 */
		protected static function clear_pending() {
			update_option( self::OPTION_KEY, 'done', false );
			delete_option( self::RERUN_KEY );

			$user_id = get_current_user_id();

			if ( $user_id ) {
				delete_user_meta( $user_id, self::USER_META_KEY );

				if ( class_exists( 'WP_Ulike_Activation_Pointer' ) ) {
					delete_user_meta( $user_id, WP_Ulike_Activation_Pointer::USER_META_KEY );
				}
			}
		}
	}
}
