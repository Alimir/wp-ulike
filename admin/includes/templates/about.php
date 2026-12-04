<?php
/**
 * Overview — WordPress-native dashboard (free + Pro via filters).
 *
 * @package WP_ULike
 */

if ( ! defined( 'ABSPATH' ) ) {
	die();
}

$data = class_exists( 'WP_Ulike_Overview' ) ? WP_Ulike_Overview::get_about_view_data() : array();

$import_flash   = isset( $_GET['wp_ulike_import'] ) ? sanitize_key( wp_unslash( $_GET['wp_ulike_import'] ) ) : '';
$repair_flash   = isset( $_GET['wp_ulike_repair'] ) ? sanitize_key( wp_unslash( $_GET['wp_ulike_repair'] ) ) : '';
$stats_flash    = isset( $_GET['wp_ulike_stats_cache'] ) ? sanitize_key( wp_unslash( $_GET['wp_ulike_stats_cache'] ) ) : '';
$features_flash = isset( $_GET['wp_ulike_features'] ) ? sanitize_key( wp_unslash( $_GET['wp_ulike_features'] ) ) : '';
$cleanup_flash  = isset( $_GET['wp_ulike_cleanup'] ) ? sanitize_key( wp_unslash( $_GET['wp_ulike_cleanup'] ) ) : '';
$import_open = in_array( $import_flash, array( 'error_upload', 'error_json', 'error_payload', 'error' ), true );
$is_pro         = ! empty( $data['is_pro'] );
$health         = isset( $data['health'] ) ? $data['health'] : array();
$status_groups  = class_exists( 'WP_Ulike_Overview' ) ? WP_Ulike_Overview::group_status_rows( $data['status_rows'] ?? array() ) : array();
$group_labels   = $data['status_groups'] ?? array();
$group_order    = array( 'engagement', 'setup', 'pro' );
?>

<div class="wrap wp-ulike-about wp-ulike-about--overview">

	<h1 class="wp-ulike-about__title">
		<?php esc_html_e( 'Overview', 'wp-ulike' ); ?>
		<?php if ( $is_pro && ! empty( $data['pro_version'] ) ) : ?>
			<span class="wp-ulike-about__badge wp-ulike-about__badge--pro"><?php echo esc_html( 'Pro ' . $data['pro_version'] ); ?></span>
		<?php else : ?>
			<span class="wp-ulike-about__badge"><?php echo esc_html( WP_ULIKE_VERSION ); ?></span>
		<?php endif; ?>
	</h1>

	<?php if ( 'success' === $import_flash ) : ?>
		<div class="notice wp-ulike-about-flash notice-success is-dismissible"><p><?php esc_html_e( 'Settings imported and saved successfully!', 'wp-ulike' ); ?></p></div>
	<?php elseif ( 'error_upload' === $import_flash ) : ?>
		<div class="notice wp-ulike-about-flash notice-error is-dismissible"><p><?php esc_html_e( 'No settings file was uploaded. Choose a JSON file and try again.', 'wp-ulike' ); ?></p></div>
	<?php elseif ( 'error_json' === $import_flash ) : ?>
		<div class="notice wp-ulike-about-flash notice-error is-dismissible"><p><?php esc_html_e( 'Invalid JSON format. Please check your JSON syntax.', 'wp-ulike' ); ?></p></div>
	<?php elseif ( 'error_payload' === $import_flash ) : ?>
		<div class="notice wp-ulike-about-flash notice-error is-dismissible"><p><?php esc_html_e( 'This file does not look like a WP ULike settings export. Use a file exported from Settings backup in the Overview sidebar.', 'wp-ulike' ); ?></p></div>
	<?php elseif ( 'error' === $import_flash ) : ?>
		<div class="notice wp-ulike-about-flash notice-error is-dismissible"><p><?php esc_html_e( 'Settings import failed. Please try again.', 'wp-ulike' ); ?></p></div>
	<?php endif; ?>

	<?php if ( 'success' === $repair_flash ) : ?>
		<div class="notice wp-ulike-about-flash notice-success is-dismissible"><p><?php esc_html_e( 'Database tables repaired successfully.', 'wp-ulike' ); ?></p></div>
	<?php elseif ( 'failed' === $repair_flash ) : ?>
		<div class="notice wp-ulike-about-flash notice-error is-dismissible"><p><?php esc_html_e( 'Some database tables could not be created. See the database status section below (or Tools → Site Health) for the MySQL error details.', 'wp-ulike' ); ?></p></div>
	<?php endif; ?>

	<?php if ( 'flushed' === $stats_flash ) : ?>
		<div class="notice wp-ulike-about-flash notice-success is-dismissible"><p><?php esc_html_e( 'Statistics cache refreshed. Totals and charts will rebuild on the next view.', 'wp-ulike' ); ?></p></div>
	<?php endif; ?>

	<?php if ( in_array( $cleanup_flash, array( 'cleaned', 'scheduled' ), true ) ) : ?>
		<?php $removed = (int) get_transient( 'wp_ulike_guest_cleanup_result' ); ?>
		<div class="notice wp-ulike-about-flash notice-success is-dismissible">
			<p>
				<?php
				echo esc_html(
					sprintf(
						/* translators: %s: number of rows removed */
						_n( 'Removed %s old guest lookup row. Votes and counts are untouched.', 'Removed %s old guest lookup rows. Votes and counts are untouched.', $removed, 'wp-ulike' ),
						number_format_i18n( $removed )
					)
				);
				?>
				<?php if ( 'scheduled' === $cleanup_flash ) : ?>
					<?php esc_html_e( 'WP ULike will keep trimming them once a day from now on.', 'wp-ulike' ); ?>
				<?php endif; ?>
			</p>
		</div>
	<?php elseif ( 'dismissed' === $cleanup_flash ) : ?>
		<div class="notice wp-ulike-about-flash notice-info is-dismissible"><p><?php esc_html_e( 'Left as it is. Nothing was removed and you will not be asked again.', 'wp-ulike' ); ?></p></div>
	<?php elseif ( 'stopped' === $cleanup_flash ) : ?>
		<div class="notice wp-ulike-about-flash notice-info is-dismissible"><p><?php esc_html_e( 'Daily cleanup is off. Nothing else changed.', 'wp-ulike' ); ?></p></div>
	<?php elseif ( 'resumed' === $cleanup_flash ) : ?>
		<div class="notice wp-ulike-about-flash notice-success is-dismissible"><p><?php esc_html_e( 'Daily cleanup is on again.', 'wp-ulike' ); ?></p></div>
	<?php endif; ?>

	<?php if ( isset( $_GET['wp_ulike_summary_saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only. ?>
		<div class="notice wp-ulike-about-flash notice-success is-dismissible"><p><?php esc_html_e( 'Weekly summary settings saved.', 'wp-ulike' ); ?></p></div>
	<?php endif; ?>

	<?php if ( 'saved' === $features_flash ) : ?>
		<div class="notice wp-ulike-about-flash notice-success is-dismissible"><p><?php esc_html_e( 'Features updated. Your settings were kept, so switching a feature back on restores it exactly as it was.', 'wp-ulike' ); ?></p></div>
	<?php endif; ?>

	<div class="wp-ulike-about__layout">

		<div class="wp-ulike-about__main">


			<?php
			$health_rows = array();
			foreach ( $status_groups as $group_key => $rows ) {
				// Votes live in the Last week card and on Statistics.
				if ( 'engagement' === $group_key ) {
					continue;
				}
				foreach ( $rows as $status_row ) {
					$health_rows[] = $status_row;
				}
			}
			$needs_attention = empty( $health['tables_ok'] );
			foreach ( $health_rows as $status_row ) {
				if ( ! in_array( $status_row['state'] ?? 'neutral', array( 'good', 'neutral', 'enabled' ), true ) ) {
					$needs_attention = true;
				}
			}
			?>
			<?php $troubleshooting = (array) ( $data['troubleshooting'] ?? array() ); ?>
			<?php if ( empty( $health['tables_ok'] ) ) : ?>
				<div class="wp-ulike-ov-alert" role="alert">
					<span class="dashicons dashicons-warning" aria-hidden="true"></span>
					<span class="wp-ulike-ov-alert__text">
						<strong><?php esc_html_e( 'Database tables need repair', 'wp-ulike' ); ?></strong>
						<?php if ( ! empty( $health['missing_tables'] ) ) : ?>
							<?php echo esc_html( sprintf( /* translators: %s: comma-separated table labels */ __( 'Missing tables: %s.', 'wp-ulike' ), implode( ', ', (array) $health['missing_tables'] ) ) ); ?>
						<?php else : ?>
							<?php esc_html_e( 'One or more WP ULike tables are missing.', 'wp-ulike' ); ?>
						<?php endif; ?>
					</span>
					<?php if ( ! empty( $data['repair_tables_url'] ) ) : ?>
						<a class="button button-primary" href="<?php echo esc_url( $data['repair_tables_url'] ); ?>"><?php esc_html_e( 'Repair database tables', 'wp-ulike' ); ?></a>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php
			// Hero: last week in one glance, then ask the AI. A digest, not a dashboard.
			$digest       = array();
			if ( class_exists( 'WP_Ulike_Weekly_Summary' ) ) {
				// Counting two weeks of likes is cheap but not free on big sites: keep it for a few minutes.
				$digest = get_transient( 'wp_ulike_overview_digest' );
				if ( ! is_array( $digest ) ) {
					$digest = WP_Ulike_Weekly_Summary::collect();
					set_transient( 'wp_ulike_overview_digest', $digest, 10 * MINUTE_IN_SECONDS );
				}
			}
			$can_ask      = class_exists( 'WP_Ulike_Assistant' ) && WP_Ulike_Assistant::available();
			$assistant_ready = $can_ask && WP_Ulike_Weekly_Summary::connector_ready();
			$delta        = null;
			if ( ! empty( $digest ) && (int) $digest['previous'] > 0 ) {
				$delta = (int) round( ( ( (int) $digest['likes'] - (int) $digest['previous'] ) / (int) $digest['previous'] ) * 100 );
			}
			?>
			<?php if ( ! empty( $digest ) ) : ?>
				<div class="wp-ulike-about-card wp-ulike-ov" id="wp-ulike-ask" role="region" aria-label="<?php esc_attr_e( 'Last week', 'wp-ulike' ); ?>" <?php echo $can_ask ? 'data-nonce="' . esc_attr( wp_create_nonce( WP_Ulike_Assistant::ACTION ) ) . '"' : ''; ?>>
					<div class="wp-ulike-ov__stage">
						<span class="wp-ulike-ov__eyebrow"><?php esc_html_e( 'Last week', 'wp-ulike' ); ?></span>
						<div class="wp-ulike-ov__figure">
							<span class="wp-ulike-ov__number"><?php echo esc_html( number_format_i18n( (int) $digest['likes'] ) ); ?></span>
							<span class="wp-ulike-ov__unit"><?php echo esc_html( _n( 'like', 'likes', (int) $digest['likes'], 'wp-ulike' ) ); ?></span>
							<?php if ( null !== $delta ) : ?>
								<span class="wp-ulike-ov__delta wp-ulike-ov__delta--<?php echo $delta >= 0 ? 'up' : 'down'; ?>"><?php echo esc_html( ( $delta >= 0 ? '+' : '' ) . number_format_i18n( $delta ) . '%' ); ?></span>
							<?php endif; ?>
						</div>
						<?php if ( ! empty( $digest['top'] ) ) : ?>
							<ol class="wp-ulike-ov__top">
								<?php foreach ( array_slice( $digest['top'], 0, 3 ) as $top_item ) : ?>
									<li><a href="<?php echo esc_url( $top_item['url'] ); ?>"><?php echo esc_html( $top_item['title'] ); ?></a> <span><?php echo esc_html( number_format_i18n( (int) $top_item['likes'] ) ); ?></span></li>
								<?php endforeach; ?>
							</ol>
						<?php else : ?>
							<p class="wp-ulike-ov__empty"><?php echo esc_html( WP_Ulike_Weekly_Summary::plain_sentence( $digest ) ); ?></p>
						<?php endif; ?>
					</div>
					<?php if ( $can_ask ) : ?>
						<?php if ( $assistant_ready ) : ?>
							<div class="wp-ulike-ov__ask">
								<span class="wp-ulike-ov__label"><?php esc_html_e( 'Ask AI', 'wp-ulike' ); ?></span>
								<div class="wp-ulike-ov__pills">
									<?php foreach ( WP_Ulike_Assistant::topics() as $topic_key => $topic ) : ?>
										<button type="button" class="wp-ulike-ov__pill" data-topic="<?php echo esc_attr( $topic_key ); ?>"><?php echo esc_html( $topic['label'] ); ?></button>
									<?php endforeach; ?>
								</div>
								<form class="wp-ulike-about-ask__form">
									<label class="screen-reader-text" for="wp-ulike-ask-q"><?php esc_html_e( 'Your question', 'wp-ulike' ); ?></label>
									<input type="text" id="wp-ulike-ask-q" maxlength="200" placeholder="<?php esc_attr_e( 'Or ask your own question…', 'wp-ulike' ); ?>" />
									<button type="submit" class="button button-primary"><?php esc_html_e( 'Ask', 'wp-ulike' ); ?></button>
								</form>
								<div class="wp-ulike-about-ask__answer" aria-live="polite" hidden></div>
								<p class="wp-ulike-ov__hint"><?php esc_html_e( 'Only totals, public post titles and your setup choices are shared with your AI provider.', 'wp-ulike' ); ?></p>
							</div>
						<?php else : ?>
							<div class="wp-ulike-ov__ask">
								<span class="wp-ulike-ov__label"><?php esc_html_e( 'Ask AI', 'wp-ulike' ); ?></span>
								<p class="wp-ulike-ov__hint"><?php esc_html_e( 'Get a quick, practical answer about your likes and setup. Only totals, public post titles and your setup choices are shared with the AI provider you connected in WordPress.', 'wp-ulike' ); ?></p>
								<a class="button button-secondary" href="<?php echo esc_url( WP_Ulike_Weekly_Summary::connectors_url() ); ?>"><?php esc_html_e( 'Connect an AI provider', 'wp-ulike' ); ?></a>
							</div>
						<?php endif; ?>
					<?php endif; ?>
				</div>
								<?php if ( $assistant_ready ) : ?>
				<script>
				( function () {
					var box = document.getElementById( 'wp-ulike-ask' );
					if ( ! box ) { return; }
					var out = box.querySelector( '.wp-ulike-about-ask__answer' ),
						input = box.querySelector( 'input[type="text"]' ),
						busy = false;
					function ask( topic, question ) {
						if ( busy ) { return; }
						busy = true;
						box.classList.add( 'is-busy' );
						out.hidden = false;
						out.textContent = <?php echo wp_json_encode( __( 'Thinking…', 'wp-ulike' ) ); ?>;
						var body = new URLSearchParams( { action: <?php echo wp_json_encode( WP_Ulike_Assistant::ACTION ); ?>, nonce: box.dataset.nonce, topic: topic || '', question: question || '' } );
						fetch( ajaxurl, { method: 'POST', credentials: 'same-origin', body: body } )
							.then( function ( r ) { return r.json(); } )
							.then( function ( r ) { out.textContent = r && r.data ? ( r.data.answer || r.data.message || '' ) : ''; } )
							.catch( function () { out.textContent = <?php echo wp_json_encode( __( 'Something went wrong. Please try again.', 'wp-ulike' ) ); ?>; } )
							.then( function () { busy = false; box.classList.remove( 'is-busy' ); } );
					}
					box.addEventListener( 'click', function ( e ) {
						var b = e.target.closest( '[data-topic]' );
						if ( b ) { input.value = ''; ask( b.dataset.topic, '' ); }
					} );
					box.querySelector( 'form' ).addEventListener( 'submit', function ( e ) {
						e.preventDefault();
						if ( input.value.trim() ) { ask( '', input.value.trim() ); }
					} );
				} )();
				</script>
				<?php endif; ?>
			<?php endif; ?>

			<?php
			// For you: the Hub's tips, so the page has something new to say on every visit.
			$for_you = array();
			if ( current_user_can( 'manage_options' ) && class_exists( 'WP_Ulike_Hub_Insights' ) ) {
				$seen = get_user_option( WP_Ulike_Hub::HINTS_META_KEY );
				$seen = is_array( $seen ) ? $seen : array();
				foreach ( (array) apply_filters( 'wp_ulike_hub_hints', WP_Ulike_Hub_Insights::hints() ) as $hint ) {
					if ( empty( $hint['id'] ) || empty( $hint['text'] ) || ! empty( $hint['promo'] ) || 'feature_weekly_summary' === $hint['id'] || isset( $seen[ sanitize_key( $hint['id'] ) ] ) ) {
						continue;
					}
					$for_you[] = $hint;
				}
				usort(
					$for_you,
					static function ( $a, $b ) {
						return ( $a['priority'] ?? 50 ) - ( $b['priority'] ?? 50 );
					}
				);
				$for_you = array_slice( $for_you, 0, 2 );
			}
			?>
			<?php $storage_upgrade = $data['storage_upgrade'] ?? null; ?>
			<?php if ( ! empty( $storage_upgrade ) ) : ?>
				<?php
				$task_modifier = 'cleanup' === ( $storage_upgrade['phase'] ?? '' )
					? ' wp-ulike-about-card--task-cleanup'
					: ' wp-ulike-about-card--task-optional';
				?>
				<div class="wp-ulike-about-card<?php echo esc_attr( $task_modifier ); ?>" role="region" aria-label="<?php echo esc_attr( $storage_upgrade['title'] ?? '' ); ?>">
					<div class="wp-ulike-about-task__header">
						<h2 class="wp-ulike-about-card__title"><?php echo esc_html( $storage_upgrade['title'] ?? '' ); ?></h2>
					</div>
					<?php if ( ! empty( $storage_upgrade['intro'] ) ) : ?>
						<p class="wp-ulike-about-task__intro"><?php echo esc_html( $storage_upgrade['intro'] ); ?></p>
					<?php endif; ?>
					<?php if ( ! empty( $storage_upgrade['reassurance'] ) && is_array( $storage_upgrade['reassurance'] ) ) : ?>
						<ul class="wp-ulike-about-task__reassurance">
							<?php foreach ( $storage_upgrade['reassurance'] as $point ) : ?>
								<li><?php echo esc_html( $point ); ?></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
					<div class="wp-ulike-about-status wp-ulike-about-task__status" role="list">
						<div class="wp-ulike-about-status__item wp-ulike-about-status__item--<?php echo esc_attr( $storage_upgrade['state'] ?? 'neutral' ); ?>" role="listitem">
							<span class="wp-ulike-about-status__label"><?php esc_html_e( 'Status', 'wp-ulike' ); ?></span>
							<span class="wp-ulike-about-status__value"><?php echo esc_html( $storage_upgrade['status'] ?? '' ); ?></span>
							<?php if ( ! empty( $storage_upgrade['progress'] ) ) : ?>
								<span class="wp-ulike-about-status__hint"><?php echo esc_html( $storage_upgrade['progress'] ); ?></span>
							<?php endif; ?>
						</div>
					</div>
					<p class="wp-ulike-about-task__actions">
						<a class="button button-primary" href="<?php echo esc_url( $storage_upgrade['url'] ?? '#' ); ?>">
							<?php echo esc_html( $storage_upgrade['cta_label'] ?? 'Get started' ); ?>
						</a>
					</p>
				</div>
			<?php endif; ?>

			<?php $cleanup = $data['guest_cleanup'] ?? null; ?>
			<?php if ( ! empty( $cleanup ) ) : ?>
				<div class="wp-ulike-about-card wp-ulike-about-card--task-cleanup" role="region" aria-label="<?php echo esc_attr( $cleanup['title'] ); ?>">
					<div class="wp-ulike-about-task__header">
						<h2 class="wp-ulike-about-card__title"><?php echo esc_html( $cleanup['title'] ); ?></h2>
					</div>
					<p class="wp-ulike-about-task__intro"><?php echo esc_html( $cleanup['intro'] ); ?></p>
					<form class="wp-ulike-about-task__actions" method="post" action="<?php echo esc_url( $cleanup['url'] ); ?>">
						<input type="hidden" name="action" value="wp_ulike_guest_cleanup" />
						<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( $cleanup['nonce'] ); ?>" />
						<?php if ( 'enabled' === ( $cleanup['state'] ?? '' ) ) : ?>
							<?php if ( ! empty( $cleanup['stop_label'] ) ) : ?>
								<button type="submit" name="mode" value="disable" class="button"><?php echo esc_html( $cleanup['stop_label'] ); ?></button>
							<?php endif; ?>
						<?php elseif ( 'disabled' === ( $cleanup['state'] ?? '' ) ) : ?>
							<button type="submit" name="mode" value="enable" class="button button-primary"><?php echo esc_html( $cleanup['start_label'] ); ?></button>
						<?php else : ?>
							<button type="submit" name="mode" value="auto" class="button button-primary"><?php echo esc_html( $cleanup['auto_label'] ); ?></button>
							<button type="submit" name="mode" value="once" class="button button-secondary"><?php echo esc_html( $cleanup['run_label'] ); ?></button>
							<button type="submit" name="mode" value="dismiss" class="button-link"><?php echo esc_html( $cleanup['dismiss_label'] ); ?></button>
						<?php endif; ?>
					</form>
				</div>
			<?php endif; ?>

			<!-- Quick actions: everything you might want to change, in one place -->
			<?php
			$quick_rows    = class_exists( 'WP_Ulike_Quick_Settings' ) ? WP_Ulike_Quick_Settings::rows() : array();
			$can_setup     = class_exists( 'WP_Ulike_Setup_Wizard' ) && current_user_can( 'manage_options' );
			$has_summary   = class_exists( 'WP_Ulike_Weekly_Summary' ) && current_user_can( 'manage_options' );
			$summary_on    = $has_summary && WP_Ulike_Weekly_Summary::is_enabled();
			$ai_in_core    = $has_summary && WP_Ulike_Weekly_Summary::ai_supported_by_core();
			$ai_connected  = $ai_in_core && WP_Ulike_Weekly_Summary::connector_ready();
			$ai_on         = $ai_in_core && WP_Ulike_Weekly_Summary::ai_requested();
			$for_you       = array();
			if ( current_user_can( 'manage_options' ) && class_exists( 'WP_Ulike_Hub_Insights' ) && class_exists( 'WP_Ulike_Hub' ) ) {
				$seen = get_user_option( WP_Ulike_Hub::HINTS_META_KEY );
				$seen = is_array( $seen ) ? $seen : array();
				foreach ( (array) apply_filters( 'wp_ulike_hub_hints', WP_Ulike_Hub_Insights::hints() ) as $hint ) {
					$hint_id = ! empty( $hint['id'] ) ? sanitize_key( $hint['id'] ) : '';
					if ( '' === $hint_id || empty( $hint['text'] ) || ! empty( $hint['promo'] ) || isset( $seen[ $hint_id ] ) ) {
						continue;
					}
					// Only what needs action: a button that would not show, or a license problem.
					// Milestones, trends and reviews stay in the Hub. The posts/lists tips are
					// the switches above, which fix the problem in place.
					if ( 0 !== strpos( $hint_id, 'license_' ) && 'setup_no_votes' !== $hint_id ) {
						continue;
					}
					$for_you[] = $hint;
				}
				usort(
					$for_you,
					static function ( $a, $b ) {
						return ( $a['priority'] ?? 50 ) - ( $b['priority'] ?? 50 );
					}
				);
				$for_you = array_slice( $for_you, 0, 2 );
			}
			$quick_action  = class_exists( 'WP_Ulike_Quick_Settings' ) ? WP_Ulike_Quick_Settings::ACTION : '';
			/**
			 * Extra Quick actions rows. Each: title, desc, label, url.
			 *
			 * @param array<int, array<string, string>> $extra_actions Rows.
			 */
			$extra_actions = (array) apply_filters( 'wp_ulike_overview_actions', array() );
			?>
			<div class="wp-ulike-about-card wp-ulike-ov-quick" id="wp-ulike-quick" role="region" aria-label="<?php esc_attr_e( 'Quick actions', 'wp-ulike' ); ?>" data-nonce="<?php echo esc_attr( $quick_action ? wp_create_nonce( $quick_action ) : '' ); ?>">
				<div class="wp-ulike-about-card__header">
					<h2 class="wp-ulike-about-card__title"><?php esc_html_e( 'Quick actions', 'wp-ulike' ); ?></h2>
					<span class="wp-ulike-ov-quick__status" aria-live="polite"></span>
				</div>
				<ul class="wp-ulike-about-tasks">
					<?php foreach ( $quick_rows as $quick ) : ?>
						<li class="wp-ulike-about-tasks__item">
							<span class="wp-ulike-about-tasks__body">
								<label class="wp-ulike-about-tasks__title" for="wp-ulike-quick-<?php echo esc_attr( $quick['key'] ); ?>">
									<?php echo esc_html( $quick['label'] ); ?>
									<?php if ( ! empty( $quick['hint'] ) ) : ?>
										<span class="wp-ulike-about-tasks__status wp-ulike-ov-quick__tag"><?php esc_html_e( 'Suggested', 'wp-ulike' ); ?></span>
									<?php endif; ?>
								</label>
								<span class="wp-ulike-about-tasks__desc"><?php echo esc_html( ! empty( $quick['hint'] ) ? $quick['hint'] : ( $quick['desc'] ?? '' ) ); ?></span>
							</span>
							<span class="wp-ulike-features__switch">
								<input type="checkbox" id="wp-ulike-quick-<?php echo esc_attr( $quick['key'] ); ?>" data-key="<?php echo esc_attr( $quick['key'] ); ?>" <?php checked( ! empty( $quick['on'] ) ); ?> />
								<span aria-hidden="true"></span>
							</span>
						</li>
					<?php endforeach; ?>
					<?php if ( $has_summary ) : ?>
						<li class="wp-ulike-about-tasks__item">
							<span class="wp-ulike-about-tasks__body">
								<label class="wp-ulike-about-tasks__title" for="wp-ulike-summary-on"><?php esc_html_e( 'Weekly Email Summary', 'wp-ulike' ); ?></label>
								<span class="wp-ulike-about-tasks__desc"><?php esc_html_e( 'One short email every Monday with last week\'s likes and your top posts.', 'wp-ulike' ); ?></span>
							</span>
							<form class="wp-ulike-about-tasks__form" id="wp-ulike-summary-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<input type="hidden" name="action" value="<?php echo esc_attr( WP_Ulike_Weekly_Summary::SAVE_ACTION ); ?>" />
								<?php wp_nonce_field( WP_Ulike_Weekly_Summary::SAVE_ACTION ); ?>
								<span class="wp-ulike-features__switch">
									<input type="checkbox" id="wp-ulike-summary-on" name="weekly_summary" value="1" <?php checked( $summary_on ); ?> />
									<span aria-hidden="true"></span>
								</span>
							</form>
						</li>
						<?php if ( $ai_in_core && $summary_on ) : ?>
							<li class="wp-ulike-about-tasks__item wp-ulike-about-tasks__item--sub">
								<span class="wp-ulike-about-tasks__body">
									<label class="wp-ulike-about-tasks__title" for="wp-ulike-summary-ai"><?php esc_html_e( 'Write it with AI', 'wp-ulike' ); ?></label>
									<span class="wp-ulike-about-tasks__desc">
										<?php if ( $ai_connected ) : ?>
											<?php esc_html_e( 'Your connected AI provider writes the opening line. Only totals and public titles are sent.', 'wp-ulike' ); ?>
										<?php else : ?>
											<a href="<?php echo esc_url( WP_Ulike_Weekly_Summary::connectors_url() ); ?>"><?php esc_html_e( 'Connect an AI provider', 'wp-ulike' ); ?></a>
										<?php endif; ?>
									</span>
								</span>
								<span class="wp-ulike-features__switch">
									<input type="checkbox" id="wp-ulike-summary-ai" name="weekly_summary_ai" value="1" form="wp-ulike-summary-form" <?php checked( $ai_on ); ?> />
									<span aria-hidden="true"></span>
								</span>
							</li>
						<?php endif; ?>
					<?php endif; ?>
					<?php if ( $can_setup ) : ?>
						<li class="wp-ulike-about-tasks__item">
							<span class="wp-ulike-about-tasks__body">
								<span class="wp-ulike-about-tasks__title"><?php esc_html_e( 'Setup wizard', 'wp-ulike' ); ?></span>
								<span class="wp-ulike-about-tasks__desc"><?php esc_html_e( 'Where buttons show, their style, and who can like.', 'wp-ulike' ); ?></span>
							</span>
							<a class="button button-secondary" href="<?php echo esc_url( WP_Ulike_Setup_Wizard::launch_url() ); ?>"><?php esc_html_e( 'Run again', 'wp-ulike' ); ?></a>
						</li>
					<?php endif; ?>
					<?php if ( current_user_can( 'manage_options' ) && function_exists( 'wp_ulike_is_feature_enabled' ) && wp_ulike_is_feature_enabled( 'customize' ) ) : ?>
						<li class="wp-ulike-about-tasks__item">
							<span class="wp-ulike-about-tasks__body">
								<span class="wp-ulike-about-tasks__title"><?php esc_html_e( 'Button style', 'wp-ulike' ); ?></span>
								<span class="wp-ulike-about-tasks__desc"><?php esc_html_e( 'Pick colors and a template, and see it live.', 'wp-ulike' ); ?></span>
							</span>
							<a class="button button-secondary" href="<?php echo esc_url( admin_url( 'admin.php?page=wp-ulike-customize' ) ); ?>"><?php esc_html_e( 'Customize', 'wp-ulike' ); ?></a>
						</li>
					<?php endif; ?>
					<?php if ( current_user_can( 'manage_options' ) ) : ?>
						<li class="wp-ulike-about-tasks__item">
							<span class="wp-ulike-about-tasks__body">
								<span class="wp-ulike-about-tasks__title"><?php esc_html_e( 'Settings backup', 'wp-ulike' ); ?></span>
								<span class="wp-ulike-about-tasks__desc"><?php esc_html_e( 'Export your settings, or restore them from a file.', 'wp-ulike' ); ?></span>
							</span>
							<button type="button" class="button button-secondary" data-open-dialog="wp-ulike-backup-dialog"><?php esc_html_e( 'Back up', 'wp-ulike' ); ?></button>
						</li>
					<?php endif; ?>
					<?php foreach ( $extra_actions as $action_row ) : ?>
						<?php if ( empty( $action_row['title'] ) || empty( $action_row['url'] ) ) : ?>
							<?php continue; ?>
						<?php endif; ?>
						<li class="wp-ulike-about-tasks__item">
							<span class="wp-ulike-about-tasks__body">
								<span class="wp-ulike-about-tasks__title"><?php echo esc_html( $action_row['title'] ); ?></span>
								<?php if ( ! empty( $action_row['desc'] ) ) : ?>
									<span class="wp-ulike-about-tasks__desc"><?php echo esc_html( $action_row['desc'] ); ?></span>
								<?php endif; ?>
							</span>
							<a class="button button-secondary" href="<?php echo esc_url( $action_row['url'] ); ?>"><?php echo esc_html( $action_row['label'] ?? __( 'Open', 'wp-ulike' ) ); ?></a>
						</li>
					<?php endforeach; ?>
					<?php foreach ( $for_you as $hint ) : ?>
						<li class="wp-ulike-about-tasks__item wp-ulike-about-tasks__item--tip">
							<span class="dashicons dashicons-lightbulb" aria-hidden="true"></span>
							<span class="wp-ulike-about-tasks__body">
								<span class="wp-ulike-about-tasks__desc"><?php echo esc_html( wp_strip_all_tags( $hint['text'] ) ); ?></span>
							</span>
							<?php if ( ! empty( $hint['action']['url'] ) && ! empty( $hint['action']['label'] ) ) : ?>
								<a class="button button-secondary" href="<?php echo esc_url( $hint['action']['url'] ); ?>"><?php echo esc_html( $hint['action']['label'] ); ?></a>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
			<script>
			( function () {
				var box = document.getElementById( 'wp-ulike-quick' );
				if ( ! box ) { return; }
				var status = box.querySelector( '.wp-ulike-ov-quick__status' );
				box.addEventListener( 'change', function ( e ) {
					var input = e.target, form = document.getElementById( 'wp-ulike-summary-form' );
					if ( input.name === 'weekly_summary' || input.name === 'weekly_summary_ai' ) {
						/* Switching the email off also clears the AI choice; the form posts normally. */
						var ai = document.getElementById( 'wp-ulike-summary-ai' );
						if ( ai && input.name === 'weekly_summary' && ! input.checked ) { ai.checked = false; }
						form.classList.add( 'is-saving' );
						form.submit();
						return;
					}
					if ( ! input.dataset.key ) { return; }
					input.disabled = true;
					status.textContent = <?php echo wp_json_encode( __( 'Saving…', 'wp-ulike' ) ); ?>;
					fetch( ajaxurl, { method: 'POST', credentials: 'same-origin', body: new URLSearchParams( { action: <?php echo wp_json_encode( $quick_action ); ?>, nonce: box.dataset.nonce, key: input.dataset.key, on: input.checked ? '1' : '0' } ) } )
						.then( function ( r ) { return r.json(); } )
						.then( function ( r ) {
							if ( ! r.success ) { throw new Error(); }
							status.textContent = <?php echo wp_json_encode( __( 'Saved', 'wp-ulike' ) ); ?>;
							var tag = input.closest( 'li' ).querySelector( '.wp-ulike-ov-quick__tag' );
							if ( tag ) { tag.remove(); }
						} )
						.catch( function () {
							input.checked = ! input.checked;
							status.textContent = <?php echo wp_json_encode( __( 'Could not save. Please try again.', 'wp-ulike' ) ); ?>;
						} )
						.then( function () { input.disabled = false; setTimeout( function () { status.textContent = ''; }, 2500 ); } );
				} );
				document.addEventListener( 'click', function ( e ) {
					var btn = e.target.closest( '[data-open-dialog]' );
					var dlg = btn && document.getElementById( btn.dataset.openDialog );
					if ( dlg ) { if ( dlg.showModal ) { dlg.showModal(); } else { dlg.setAttribute( 'open', '' ); } }
					if ( e.target.matches( '[data-close-dialog]' ) || e.target.classList.contains( 'wp-ulike-ov-dialog' ) ) { e.target.closest( 'dialog' ).close(); }
				} );
			} )();
			</script>

			<!-- Features -->
			<?php $features = isset( $data['features'] ) && is_array( $data['features'] ) ? $data['features'] : array(); ?>
			<?php if ( ! empty( $features ) ) : ?>
				<details class="wp-ulike-about-card wp-ulike-features wp-ulike-ov-fold" open>
					<summary class="wp-ulike-ov-fold__summary">
						<span class="wp-ulike-about-card__title"><?php esc_html_e( 'Features', 'wp-ulike' ); ?></span>
						<span class="wp-ulike-ov-fold__state"><?php echo esc_html( number_format_i18n( count( array_filter( wp_list_pluck( $features, 'enabled' ) ) ) ) . ' / ' . number_format_i18n( count( $features ) ) ); ?></span>
					</summary>
					<p class="wp-ulike-features__intro"><?php esc_html_e( 'Switch off what you do not use — its settings and menu items disappear from WP ULike. Nothing is deleted, so switching a feature back on restores it exactly as you had it.', 'wp-ulike' ); ?></p>
					<form id="wp-ulike-features-form" method="post" action="<?php echo esc_url( isset( $data['features_url'] ) ? $data['features_url'] : admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="wp_ulike_save_features" />
						<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( isset( $data['features_nonce'] ) ? $data['features_nonce'] : '' ); ?>" />
						<ul class="wp-ulike-features__grid">
							<?php foreach ( $features as $feature ) : ?>
								<?php $field_id = 'wp-ulike-feature-' . sanitize_key( $feature['key'] ); ?>
								<li class="wp-ulike-features__item<?php echo empty( $feature['enabled'] ) ? ' wp-ulike-features__item--off' : ''; ?>">
									<span class="dashicons dashicons-<?php echo esc_attr( $feature['icon'] ); ?>" aria-hidden="true"></span>
									<span class="wp-ulike-features__body">
										<label class="wp-ulike-features__label" for="<?php echo esc_attr( $field_id ); ?>">
											<?php echo esc_html( $feature['label'] ); ?>
											<?php if ( ! empty( $feature['badge'] ) ) : ?>
												<span class="wp-ulike-about__badge wp-ulike-about__badge--pro"><?php echo esc_html( $feature['badge'] ); ?></span>
											<?php endif; ?>
										</label>
										<?php if ( ! empty( $feature['description'] ) ) : ?>
											<span class="wp-ulike-features__desc"><?php echo esc_html( $feature['description'] ); ?></span>
										<?php endif; ?>
										<?php if ( ! empty( $feature['url'] ) ) : ?>
											<a class="wp-ulike-features__link" href="<?php echo esc_url( $feature['url'] ); ?>"><?php esc_html_e( 'Open', 'wp-ulike' ); ?></a>
										<?php endif; ?>
									</span>
									<span class="wp-ulike-features__switch">
										<input
											type="checkbox"
											id="<?php echo esc_attr( $field_id ); ?>"
											name="wp_ulike_features[]"
											value="<?php echo esc_attr( $feature['key'] ); ?>"
											<?php if ( ! empty( $feature['warning'] ) ) : ?>
												data-wp-ulike-feature-warning="<?php echo esc_attr( $feature['warning'] ); ?>"
											<?php endif; ?>
											<?php checked( ! empty( $feature['enabled'] ) ); ?>
										/>
										<span aria-hidden="true"></span>
									</span>
								</li>
							<?php endforeach; ?>
						</ul>
						<noscript>
							<p class="wp-ulike-features__actions">
								<button type="submit" class="button button-secondary"><?php esc_html_e( 'Save Features', 'wp-ulike' ); ?></button>
							</p>
						</noscript>
					</form>
				</details>
				<script>
				/* Switching a feature adds or removes admin menu items and settings
				   tabs, so the page has to reload for the change to be visible.
				   Submitting the whole form does that; the inputs stay enabled
				   because disabled ones are left out of the POST. */
				( function () {
					var form = document.getElementById( 'wp-ulike-features-form' );

					if ( ! form ) {
						return;
					}

					form.addEventListener( 'change', function ( event ) {
						if ( ! event.target.matches( 'input[name="wp_ulike_features[]"]' ) ) {
							return;
						}

						/* Some modules stop recording data or stop resolving URLs
						   while off. Those carry a warning: confirm before the
						   switch takes effect, and put the switch back if the
						   answer is no. Turning a module back ON never asks. */
						var warning = event.target.getAttribute( 'data-wp-ulike-feature-warning' );

						if ( ! event.target.checked && warning && ! window.confirm( warning ) ) {
							event.target.checked = true;
							return;
						}

						form.classList.add( 'is-saving' );
						form.submit();
					} );
				} )();
				</script>
			<?php endif; ?>


		</div>

		<aside class="wp-ulike-about__aside" aria-label="<?php esc_attr_e( 'Plan, status and help', 'wp-ulike' ); ?>">

			<?php
			// Plan: a team message, the Pro pitch (free) or the license (Pro). One of them, never a stack.
			$team_news = null;
			if ( class_exists( 'WP_Ulike_Hub_News' ) && class_exists( 'WP_Ulike_Hub_Insights' ) && WP_Ulike_Hub_News::is_enabled() ) {
				$team_news = WP_Ulike_Hub_News::pick( array(), WP_Ulike_Hub_Insights::live() );
			}
			$upsell = ! $is_pro && ! empty( $data['show_pro_upsell'] ) && ! empty( $data['pro_upsell'] ) ? $data['pro_upsell'] : null;
			?>
			<?php if ( $team_news ) : ?>
				<div class="wp-ulike-about-card wp-ulike-ov-news" role="region" aria-label="<?php esc_attr_e( 'From the WP ULike team', 'wp-ulike' ); ?>">
					<span class="wp-ulike-ov__eyebrow"><?php esc_html_e( 'From the WP ULike team', 'wp-ulike' ); ?></span>
					<strong class="wp-ulike-ov-news__title"><?php echo esc_html( $team_news['title'] ); ?></strong>
					<p class="wp-ulike-ov-news__text"><?php echo esc_html( $team_news['text'] ); ?></p>
					<?php if ( ! empty( $team_news['action']['url'] ) ) : ?>
						<a class="button button-secondary" href="<?php echo esc_url( $team_news['action']['url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $team_news['action']['label'] ); ?></a>
					<?php endif; ?>
				</div>
			<?php elseif ( $upsell ) : ?>
				<div class="wp-ulike-about-card wp-ulike-ov-pro" role="region" aria-label="<?php esc_attr_e( 'WP ULike Pro', 'wp-ulike' ); ?>">
					<div class="wp-ulike-ov-pro__stage">
						<span class="wp-ulike-ov__eyebrow"><?php echo esc_html( $upsell['headline'] ?? 'WP ULike Pro' ); ?></span>
						<?php if ( ! empty( $upsell['intro'] ) ) : ?>
							<p class="wp-ulike-ov-pro__intro"><?php echo esc_html( $upsell['intro'] ); ?></p>
						<?php endif; ?>
					</div>
					<?php if ( ! empty( $upsell['features'] ) && is_array( $upsell['features'] ) ) : ?>
						<ul class="wp-ulike-ov-pro__list">
							<?php foreach ( array_slice( $upsell['features'], 0, 3 ) as $feature ) : ?>
								<li><span class="dashicons dashicons-<?php echo esc_attr( $feature['icon'] ?? 'yes-alt' ); ?>" aria-hidden="true"></span><?php echo esc_html( $feature['title'] ?? '' ); ?></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
					<div class="wp-ulike-ov-pro__cta">
						<a class="button button-primary" href="<?php echo esc_url( $data['upgrade_url'] ?? add_query_arg( array( 'utm_source' => 'about-page', 'utm_campaign' => 'gopro', 'utm_medium' => 'wp-dash' ), WP_ULIKE_PLUGIN_URI . 'upgrade/' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $upsell['cta_label'] ?? __( 'Get Pro', 'wp-ulike' ) ); ?></a>
					</div>
				</div>
			<?php elseif ( $is_pro ) : ?>
				<div class="wp-ulike-about-card wp-ulike-ov-plan" role="region" aria-label="<?php esc_attr_e( 'Your plan', 'wp-ulike' ); ?>">
					<h2 class="wp-ulike-about-card__title"><?php echo esc_html( 'WP ULike Pro' ); ?></h2>
					<dl class="wp-ulike-ov-list">
						<?php if ( ! empty( $data['pro_version'] ) ) : ?>
							<div><dt><?php esc_html_e( 'Version', 'wp-ulike' ); ?></dt><dd><?php echo esc_html( $data['pro_version'] ); ?></dd></div>
						<?php endif; ?>
						<?php foreach ( (array) ( $data['sidebar_meta'] ?? array() ) as $meta ) : ?>
							<div>
								<dt><?php echo esc_html( $meta['label'] ?? '' ); ?></dt>
								<dd>
									<?php if ( ! empty( $meta['url'] ) ) : ?>
										<a href="<?php echo esc_url( $meta['url'] ); ?>"><?php echo esc_html( $meta['value'] ?? '' ); ?></a>
									<?php else : ?>
										<?php echo esc_html( $meta['value'] ?? '' ); ?>
									<?php endif; ?>
								</dd>
							</div>
						<?php endforeach; ?>
					</dl>
				</div>
			<?php endif; ?>

			<div class="wp-ulike-about-card wp-ulike-ov-status" role="region" aria-label="<?php esc_attr_e( 'Status', 'wp-ulike' ); ?>">
				<div class="wp-ulike-about-card__header">
					<h2 class="wp-ulike-about-card__title"><?php esc_html_e( 'Status', 'wp-ulike' ); ?></h2>
					<span class="wp-ulike-ov-fold__state wp-ulike-ov-fold__state--<?php echo $needs_attention ? 'warn' : 'ok'; ?>"><?php echo $needs_attention ? esc_html__( 'Needs attention', 'wp-ulike' ) : esc_html__( 'All good', 'wp-ulike' ); ?></span>
				</div>
				<ul class="wp-ulike-ov-health__rows">
					<?php foreach ( $health_rows as $row ) : ?>
						<?php $state = isset( $row['state'] ) ? $row['state'] : 'neutral'; ?>
						<li class="wp-ulike-ov-health__row wp-ulike-ov-health__row--<?php echo esc_attr( $state ); ?>">
							<span class="wp-ulike-ov-health__label"><?php echo esc_html( $row['label'] ?? '' ); ?></span>
							<span class="wp-ulike-ov-health__value"><?php echo esc_html( $row['value'] ?? '' ); ?></span>
							<?php if ( ! empty( $row['hint'] ) && ! in_array( $state, array( 'good', 'neutral', 'enabled' ), true ) ) : ?>
								<span class="wp-ulike-ov-health__hint"><?php echo esc_html( $row['hint'] ); ?></span>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
				<?php if ( ! empty( $troubleshooting ) ) : ?>
					<details class="wp-ulike-ov-tips">
					<summary><?php echo esc_html( sprintf( /* translators: %s: number of tips */ _n( 'Troubleshooting tip (%s)', 'Troubleshooting tips (%s)', count( $troubleshooting ), 'wp-ulike' ), number_format_i18n( count( $troubleshooting ) ) ) ); ?></summary>
						<div class="wp-ulike-ov-tips__list">
							<?php foreach ( $troubleshooting as $item ) : ?>
								<?php
								// "Question? Answer." reads best as a title and a body.
								$tip_text = trim( (string) ( $item['text'] ?? '' ) );
								$tip_head = $tip_text;
								$tip_body = '';
								if ( preg_match( '/^(.+?[?.])\s+(.+)$/su', $tip_text, $tip_match ) ) {
									$tip_head = rtrim( $tip_match[1], '.' );
									$tip_body = $tip_match[2];
								}
								?>
								<?php if ( '' === $tip_body && ( empty( $item['url'] ) || empty( $item['link'] ) ) ) : ?>
									<div class="wp-ulike-ov-tip wp-ulike-ov-tip--plain"><?php echo esc_html( $tip_head ); ?></div>
									<?php continue; ?>
								<?php endif; ?>
								<details class="wp-ulike-ov-tip">
									<summary><?php echo esc_html( $tip_head ); ?></summary>
									<div class="wp-ulike-ov-tip__body">
										<?php if ( '' !== $tip_body ) : ?>
											<p><?php echo esc_html( $tip_body ); ?></p>
										<?php endif; ?>
										<?php if ( ! empty( $item['url'] ) && ! empty( $item['link'] ) ) : ?>
											<a href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['link'] ); ?> &rarr;</a>
										<?php endif; ?>
									</div>
								</details>
							<?php endforeach; ?>
						</div>
					</details>
				<?php endif; ?>
				<p class="wp-ulike-ov-links">
					<?php if ( ! empty( $health['preview_url'] ) ) : ?>
						<a href="<?php echo esc_url( $health['preview_url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View on site', 'wp-ulike' ); ?></a>
					<?php endif; ?>
					<?php if ( class_exists( 'WP_Ulike_Health' ) ) : ?>
						<a href="<?php echo esc_url( WP_Ulike_Health::get_site_health_url() ); ?>"><?php echo esc_html( 'Site Health' ); ?></a>
					<?php endif; ?>
					<?php if ( ! empty( $data['flush_stats_cache_url'] ) ) : ?>
						<a href="<?php echo esc_url( $data['flush_stats_cache_url'] ); ?>"><?php esc_html_e( 'Refresh statistics cache', 'wp-ulike' ); ?></a>
					<?php endif; ?>
				</p>
			</div>

			<div class="wp-ulike-about-card wp-ulike-ov-help" role="region" aria-label="<?php esc_attr_e( 'Help & resources', 'wp-ulike' ); ?>">
				<h2 class="wp-ulike-about-card__title"><?php esc_html_e( 'Help & resources', 'wp-ulike' ); ?></h2>
				<ul class="wp-ulike-about-help">
					<?php foreach ( (array) ( $data['help_links'] ?? array() ) as $link ) : ?>
						<li>
							<a href="<?php echo esc_url( $link['url'] ?? '#' ); ?>" target="_blank" rel="noopener noreferrer">
								<span class="dashicons dashicons-<?php echo esc_attr( $link['icon'] ?? 'external' ); ?>" aria-hidden="true"></span>
								<span class="wp-ulike-about-help__text">
									<strong><?php echo esc_html( $link['title'] ?? '' ); ?></strong>
									<?php if ( ! empty( $link['desc'] ) ) : ?>
										<span><?php echo esc_html( $link['desc'] ); ?></span>
									<?php endif; ?>
								</span>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>

			<p class="wp-ulike-ov-meta">
				<?php echo esc_html( sprintf( 'WP ULike %s · WordPress %s · PHP %s', WP_ULIKE_VERSION, $data['wp_version'] ?? '', PHP_VERSION ) ); ?>
			</p>
		</aside>

			<dialog class="wp-ulike-ov-dialog" id="wp-ulike-backup-dialog"<?php echo $import_open ? ' data-open="1"' : ''; ?>>
				<div class="wp-ulike-ov-dialog__card" id="wp-ulike-settings-backup">
					<button type="button" class="wp-ulike-ov-dialog__close" data-close-dialog aria-label="<?php esc_attr_e( 'Close', 'wp-ulike' ); ?>">&times;</button>
					<h2 class="wp-ulike-about-card__title"><?php esc_html_e( 'Settings backup', 'wp-ulike' ); ?></h2>
				<div class="wp-ulike-about-backup__actions">
					<p class="wp-ulike-about-backup__intro"><?php echo esc_html( $data['backup_intro'] ?? '' ); ?></p>
					<a class="button button-secondary" href="<?php echo esc_url( $data['export_url'] ?? '#' ); ?>"><?php esc_html_e( 'Export', 'wp-ulike' ); ?></a>
					<details class="wp-ulike-about-backup__import"<?php echo $import_open ? ' open' : ''; ?>>
						<summary><?php esc_html_e( 'Import settings', 'wp-ulike' ); ?></summary>
						<form class="wp-ulike-about-backup__form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" onsubmit='return window.confirm(<?php echo wp_json_encode( $data['backup_import_confirm'] ?? __( 'Import will replace your current WP ULike settings and customizer values. Continue?', 'wp-ulike' ) ); ?>);'>
							<input type="hidden" name="action" value="wp_ulike_import_settings" />
							<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( $data['import_nonce'] ?? '' ); ?>" />
							<label class="wp-ulike-about-backup__label" for="wp-ulike-settings-file"><?php esc_html_e( 'JSON file', 'wp-ulike' ); ?></label>
							<input id="wp-ulike-settings-file" class="wp-ulike-about-backup__file" type="file" name="settings_file" accept="application/json,.json" required />
							<button type="submit" class="button button-secondary"><?php esc_html_e( 'Import settings', 'wp-ulike' ); ?></button>
						</form>
					</details>
				</div>
			
				</div>
			</dialog>
			<?php if ( $import_open ) : ?>
				<script>document.getElementById( 'wp-ulike-backup-dialog' ).showModal();</script>
			<?php endif; ?>

	</div>
</div>
