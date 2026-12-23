<?php
/**
 * Wp ULike Admin Scripts Class.
 * // @echo HEADER
*/

// no direct access allowed
if ( ! defined('ABSPATH') ) {
    die();
}

if ( ! class_exists( 'wp_ulike_admin_assets' ) ) {
	/**
	 *  Class to load and print the admin panel scripts
	 */
	class wp_ulike_admin_assets {

		private $hook;

	  	/**
	   	 * __construct
	   	 */
	  	function __construct() {
			// general assets
        	add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	  	}

		public function enqueue( $hook ){
			$this->hook = $hook;
			// general assets
			$this->load_styles();
			$this->load_notices_script();
			$this->load_statistics_app();
			$this->load_optiwich_app();
		}

		/**
		 * Admin notice interactions (dismiss / CTA).
		 *
		 * @return void
		 */
		public function load_notices_script() {
			wp_enqueue_script(
				'wp-ulike-admin-notices',
				WP_ULIKE_ADMIN_URL . '/assets/js/notices.js',
				array(),
				WP_ULIKE_VERSION,
				true
			);
		}


		/**
		 * Styles for admin
		 *
		 * @return void
		 */
		public function load_styles() {
			// Enqueue admin styles
			wp_enqueue_style(
				'wp-ulike-admin',
				WP_ULIKE_ADMIN_URL . '/assets/css/admin.css',
				array(),
				WP_ULIKE_VERSION
			);

			// Scripts is only can be load on ulike pages.
			if ( strpos( $this->hook, WP_ULIKE_SLUG ) === false ) {
				return;
			}

			// Enqueue third-party styles
			wp_enqueue_style(
				'wp-ulike-admin-plugins',
				WP_ULIKE_ADMIN_URL . '/assets/css/plugins.css',
				array(),
				WP_ULIKE_VERSION
			);

			// The Translate texts dialog on Overview shares the look of the setup wizard.
			if ( strpos( $this->hook, 'wp-ulike-about' ) !== false ) {
				wp_enqueue_style(
					WP_Ulike_Setup_Wizard::STYLE_HANDLE,
					WP_ULIKE_ADMIN_URL . '/assets/css/setup-wizard.css',
					array(),
					WP_ULIKE_VERSION
				);
			}
		}


		function load_statistics_app(){
			if (
				defined( 'WP_ULIKE_PRO_DOMAIN' )
				|| strpos( $this->hook, WP_ULIKE_SLUG ) === false
				|| strpos( $this->hook, 'statistics' ) === false
			) {
				return;
			}

			wp_dequeue_script( 'svg-painter' );

		wp_enqueue_style(
			'wp_ulike_admin_react',
			WP_ULIKE_ADMIN_URL . '/includes/statistics/stats.css',
			array(),
			WP_ULIKE_VERSION
		);

		wp_enqueue_script(
			'wp_ulike_admin_react',
			WP_ULIKE_ADMIN_URL . '/includes/statistics/stats.js',
			array(),
			WP_ULIKE_VERSION,
			true
		);

			wp_ulike_add_inline_script_data(
					'wp_ulike_admin_react',
					'StatsAppConfig',
					array(
						'nonce'     => wp_create_nonce( WP_ULIKE_SLUG ),
						'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
						'logo'      => WP_ULIKE_ASSETS_URL . '/img/icon.svg',
						'title'     => __( 'Metrics Dashboard', 'wp-ulike' ),
						'buildType' => 'free',
						'loaderSvg' => $this->get_loader_svg(),
					'userPrefs' => class_exists( 'WP_Ulike_Stats_User_Prefs' )
						? WP_Ulike_Stats_User_Prefs::get_app_config()
						: array(),
					'migrationNotice' => $this->get_migration_notice_config(),
				)
			);

			if ( class_exists( 'WP_Ulike_Stats_User_Prefs' ) ) {
				WP_Ulike_Stats_User_Prefs::enqueue_theme_boot_script( 'wp_ulike_admin_react' );
			}
	}

	/**
	 * Build the in-app migration nudge config, or null when not applicable.
	 *
	 * Statistics are correct in every storage mode (legacy/dual/pulse) because
	 * vote reads route through the mode-aware Pulse_Query. This is a soft
	 * performance/cleanup nudge shown inside the React app.
	 *
	 * English-only (same policy as the storage upgrade page / Overview help card).
	 *
	 * @return array<string,mixed>|null
	 */
	private function get_migration_notice_config() {
		$url = class_exists( 'WP_Ulike_Pulse_Admin' )
			? WP_Ulike_Pulse_Admin::get_page_url()
			: admin_url( 'admin.php?page=wp-ulike-pulse' );

		// After full Pulse cutover, nudge cleanup when legacy tables remain.
		if (
			class_exists( 'WP_Ulike_Pulse_Config' )
			&& WP_Ulike_Pulse_Config::MODE_PULSE === WP_Ulike_Pulse_Config::mode()
			&& class_exists( 'WP_Ulike_Pulse_Legacy_Cleanup' )
			&& WP_Ulike_Pulse_Legacy_Cleanup::legacy_tables_exist()
			&& ! WP_Ulike_Pulse_Config::is_admin_dismissed()
		) {
			return array(
				'id'       => 'free_pulse_cleanup',
				'title'    => 'Free up disk space',
				'message'  => 'Like records already use the faster storage. Remove the old log tables when you are ready to reclaim disk space.',
				'ctaLabel' => 'Review cleanup',
				'ctaUrl'   => esc_url( $url ),
			);
		}

		$pending = ( function_exists( 'wp_ulike_pulse_reads_legacy_votes' ) && wp_ulike_pulse_reads_legacy_votes() )
			|| ( function_exists( 'wp_ulike_pulse_needs_migration' ) && wp_ulike_pulse_needs_migration() );

		if ( ! $pending ) {
			return null;
		}

		return array(
			'id'       => 'free_pulse_migration',
			'title'    => 'Faster statistics with Pulse storage',
			'message'  => 'Your statistics are already complete — WP ULike reads both legacy and Pulse data automatically. Migrating fully to Pulse storage makes charts faster and lets you clean up the old tables.',
			'ctaLabel' => 'Upgrade like storage',
			'ctaUrl'   => esc_url( $url ),
		);
	}

		/**
		 * Load Optiwich settings app
		 *
		 * @return void
		 */
		function load_optiwich_app(){
			// only load on settings menu page or customizer
			if ( strpos( $this->hook, WP_ULIKE_SLUG ) !== false && preg_match("/(settings|customize)/i", $this->hook )  ) {
				// Enqueue WordPress media library (required for upload fields)
				wp_enqueue_media();

				// Enqueue Optiwich CSS
				wp_enqueue_style(
					'wp-ulike-optiwich',
					WP_ULIKE_ADMIN_URL . '/includes/optiwich/style.css',
					array(),
					WP_ULIKE_VERSION
				);

				$optiwich_deps = array();

				// WordPress CodeMirror. Optiwich turns it on for CSS, JavaScript, and PHP fields.
				if ( preg_match( '/customize/i', $this->hook ) && function_exists( 'wp_enqueue_code_editor' ) ) {
					if ( false !== wp_enqueue_code_editor( array( 'type' => 'text/css' ) ) ) {
						$optiwich_deps[] = 'code-editor';
					}
				}

				// Enqueue Optiwich JS
				wp_enqueue_script(
					'wp-ulike-optiwich',
					WP_ULIKE_ADMIN_URL . '/includes/optiwich/optiwich.umd.js',
					$optiwich_deps,
					WP_ULIKE_VERSION,
					true
				);

				// Get translations from settings API
				$translations = array();
				if ( class_exists( 'wp_ulike_settings_api' ) ) {
					$settings_api = new wp_ulike_settings_api();
					$translations = $settings_api->get_translations();
				}

				// Pass the app config to the frontend
				wp_ulike_add_inline_script_data(
					'wp-ulike-optiwich',
					'OptiwichConfig',
					array(
						'nonce'     => wp_create_nonce( WP_ULIKE_SLUG ),
						'title'     => WP_ULIKE_NAME,
						'logo'      => WP_ULIKE_ASSETS_URL . '/img/logo.svg',
						'slug'      => WP_ULIKE_SLUG,
						'loaderSvg' => $this->get_loader_svg(),
						'actions' => array(
							'schema'            => 'wp_ulike_schema_api',
							'settings'          => 'wp_ulike_settings_api',
							'save'              => 'wp_ulike_save_settings_api',
							'customizerSchema'  => 'wp_ulike_customizer_schema_api',
							'customizerValues'  => 'wp_ulike_customizer_values_api',
							'customizerSave'    => 'wp_ulike_save_customizer_api',
							'customizerPreview' => 'wp_ulike_customizer_preview_api',
						),
						'translations' => $translations,
					)
				);
			}
		}

		/**
		 * WP ULike logo SVG loader.
		 *
		 * @return string
		 */
		private function get_loader_svg() {
			return '<svg width="386" height="204" viewBox="0 0 386 204" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M368.646 20.3446C345.509 -2.76261 308.086 -2.76261 285.149 20.3446L261.609 43.8543L282.735 64.9524L305.671 41.8451C311.104 36.4198 318.347 33.2045 325.993 32.8027C334.242 32.6018 342.289 35.817 347.923 41.8451C358.989 53.6998 358.587 71.985 346.917 83.2376L331.827 98.3075C324.785 105.34 313.518 105.34 306.476 98.3075C292.794 84.644 228.008 19.9428 228.008 19.9428C216.943 8.89117 202.054 2.66214 186.159 2.66214C170.465 2.66214 155.577 8.89117 144.31 19.9428C139.682 24.5645 135.658 29.9898 132.842 36.0179L131.634 38.6299L155.979 62.9432L157.589 55.5087C161.009 39.6345 176.501 29.588 192.396 33.0036C198.03 34.2091 203.06 36.8216 207.084 40.8399L297.623 131.261L256.177 172.654L195.414 112.172C194.207 110.967 189.177 105.742 163.021 79.4196L100.851 17.3309C77.713 -5.77696 40.2899 -5.77696 17.3535 17.3309C-5.78451 40.4381 -5.78451 77.8122 17.3535 100.719L110.106 193.35C115.136 198.374 121.977 201.187 129.019 201.187C136.262 201.187 142.901 198.374 148.133 193.35L186.763 154.771L165.637 133.673L129.22 170.041L38.6804 79.6205C27.4131 67.9667 27.8155 49.4806 39.4852 38.228C50.7524 27.3773 68.6593 27.3773 79.926 38.228L141.292 99.5131C142.298 100.719 143.505 102.126 144.712 103.331L237.264 195.761C242.294 200.986 249.135 204 256.579 204C256.78 204 256.981 204 256.981 204C264.224 204 270.864 201.187 276.095 196.164L368.646 103.733C391.785 80.8266 391.785 43.2515 368.646 20.3446Z" fill="#ee5e60"/></svg>';
		}

	}

}