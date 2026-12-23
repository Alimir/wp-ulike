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
				// Counting a few weeks of likes is not free on big sites: keep the result for half an hour, and only this page ever asks.
				$digest = get_transient( 'wp_ulike_overview_digest' );
				// A kept copy is dropped when Pro was switched on or off since, so its extras never linger or go missing.
				if ( ! is_array( $digest ) || ( ! empty( $digest['enriched'] ) ) !== (bool) has_filter( 'wp_ulike_weekly_summary_data' ) ) {
					$digest_started     = microtime( true );
					$digest             = WP_Ulike_Weekly_Summary::collect();
					$digest['enriched'] = (bool) has_filter( 'wp_ulike_weekly_summary_data' );
					// A slow database is asked less often: keep the result for hours instead of minutes.
					set_transient( 'wp_ulike_overview_digest', $digest, ( microtime( true ) - $digest_started ) > 2 ? 6 * HOUR_IN_SECONDS : 30 * MINUTE_IN_SECONDS );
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
						<span class="wp-ulike-ov__eyebrow"><?php esc_html_e( 'Last week', 'wp-ulike' ); ?><?php if ( ! empty( $digest['from'] ) && ! empty( $digest['to'] ) && $digest['from'] instanceof DateTimeInterface && $digest['to'] instanceof DateTimeInterface ) : ?> <span class="wp-ulike-ov__range"><?php echo esc_html( wp_date( 'M j', $digest['from']->getTimestamp() ) . ' – ' . wp_date( 'M j', $digest['to']->getTimestamp() ) ); ?></span><?php endif; ?></span>
						<?php
						$type_labels = array(
							'post'     => __( 'Posts', 'wp-ulike' ),
							'comment'  => __( 'Comments', 'wp-ulike' ),
							'activity' => __( 'Activities', 'wp-ulike' ),
							'topic'    => __( 'Topics', 'wp-ulike' ),
						);
						$by_type     = isset( $digest['by_type'] ) && is_array( $digest['by_type'] ) ? $digest['by_type'] : array();
						$daily       = isset( $digest['daily'] ) && is_array( $digest['daily'] ) ? $digest['daily'] : array();
						$day_max     = 0;
						foreach ( $daily as $day_row ) {
							$day_max = max( $day_max, (int) $day_row['likes'] );
						}
						$tiles       = isset( $digest['tiles'] ) && is_array( $digest['tiles'] ) ? $digest['tiles'] : array();
						?>
						<div class="wp-ulike-ov__hero">
							<div class="wp-ulike-ov__headline">
							<div class="wp-ulike-ov__figure">
								<span class="wp-ulike-ov__number"><?php echo esc_html( number_format_i18n( (int) $digest['likes'] ) ); ?></span>
								<span class="wp-ulike-ov__unit"><?php echo esc_html( _n( 'like', 'likes', (int) $digest['likes'], 'wp-ulike' ) ); ?></span>
								<?php if ( null !== $delta ) : ?>
									<span class="wp-ulike-ov__delta wp-ulike-ov__delta--<?php echo $delta >= 0 ? 'up' : 'down'; ?>"><?php echo esc_html( ( $delta >= 0 ? '+' : '' ) . number_format_i18n( $delta ) . '%' ); ?></span>
								<span class="wp-ulike-ov__vs"><?php esc_html_e( 'vs the week before', 'wp-ulike' ); ?></span>
								<?php endif; ?>
							</div>
								<?php if ( $by_type && ( count( $by_type ) > 1 || empty( $digest['top'] ) ) ) : ?>
									<ul class="wp-ulike-ov__types" aria-label="<?php esc_attr_e( 'Likes by kind of content', 'wp-ulike' ); ?>">
										<?php foreach ( $by_type as $type_key => $type_likes ) : ?>
											<li><?php echo esc_html( isset( $type_labels[ $type_key ] ) ? $type_labels[ $type_key ] : $type_key ); ?> <strong><?php echo esc_html( number_format_i18n( (int) $type_likes ) ); ?></strong></li>
										<?php endforeach; ?>
									</ul>
								<?php endif; ?>
							</div>
							<?php if ( $day_max > 0 ) : ?>
								<div class="wp-ulike-ov__weekbox">
									<span class="wp-ulike-ov__cap"><?php echo esc_html( ! empty( $digest['busiest'] ) ? sprintf( /* translators: %s: day name. */ __( 'Likes per day · busiest %s', 'wp-ulike' ), $digest['busiest']['label'] ) : __( 'Likes per day', 'wp-ulike' ) ); ?></span>
								<div class="wp-ulike-ov__week" role="img" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: busiest day name and its likes. */ __( 'Likes per day last week. Busiest: %s', 'wp-ulike' ), ! empty( $digest['busiest'] ) ? $digest['busiest']['label'] . ' ' . (int) $digest['busiest']['likes'] : '' ) ); ?>">
									<?php foreach ( $daily as $day_row ) : ?>
										<span class="wp-ulike-ov__day<?php echo (int) $day_row['likes'] === $day_max ? ' is-peak' : ''; ?>" style="--wpu-h: <?php echo esc_attr( max( 6, (int) round( ( (int) $day_row['likes'] / $day_max ) * 100 ) ) ); ?>" title="<?php echo esc_attr( $day_row['full'] . ': ' . number_format_i18n( (int) $day_row['likes'] ) ); ?>"><i></i><em><?php echo esc_html( $day_row['label'] ); ?></em></span>
									<?php endforeach; ?>
								</div>
								</div>
							<?php endif; ?>
						</div>
						<?php if ( ! empty( $digest['pace'] ) && is_array( $digest['pace'] ) && (int) $digest['pace']['days'] >= 2 ) : ?>
							<?php
							$pace      = $digest['pace'];
							$pace_diff = (int) $pace['likes'] - (int) $pace['base'];
							if ( (int) $pace['base'] > 0 && 0 !== $pace_diff ) {
								$pace_text = $pace_diff > 0
									/* translators: %s: number of likes. */
									? sprintf( _n( '%s like ahead of last week', '%s likes ahead of last week', $pace_diff, 'wp-ulike' ), number_format_i18n( $pace_diff ) )
									/* translators: %s: number of likes. */
									: sprintf( _n( '%s like behind last week', '%s likes behind last week', -$pace_diff, 'wp-ulike' ), number_format_i18n( -$pace_diff ) );
							} else {
								$pace_text = __( 'level with last week', 'wp-ulike' );
							}
							?>
							<p class="wp-ulike-ov__pace" title="<?php esc_attr_e( 'Compared with the same days of last week, because this week is not over yet.', 'wp-ulike' ); ?>">
								<strong><?php esc_html_e( 'This week so far', 'wp-ulike' ); ?></strong>
								<?php echo esc_html( sprintf( /* translators: 1: number of likes, 2: first day, 3: last day. */ _n( '%1$s like (%2$s – %3$s)', '%1$s likes (%2$s – %3$s)', (int) $pace['likes'], 'wp-ulike' ), number_format_i18n( (int) $pace['likes'] ), $pace['from'], $pace['to'] ) ); ?>
								<span class="<?php echo $pace_diff < 0 ? 'is-down' : ( $pace_diff > 0 ? 'is-up' : '' ); ?>">· <?php echo esc_html( $pace_text ); ?></span>
							</p>
						<?php endif; ?>
						<?php if ( $tiles ) : ?>
							<?php
							// As many equal columns as there are small tiles, so a missing metric never leaves an empty gap.
							$small_tiles = 0;
							foreach ( $tiles as $tile_row ) {
								if ( ! isset( $tile_row['pct'] ) ) {
									++$small_tiles;
								}
							}
							?>
							<div class="wp-ulike-ov__tiles" style="--wpu-cols: <?php echo (int) max( 1, min( 4, $small_tiles ) ); ?>">
								<?php foreach ( $tiles as $tile ) : ?>
									<div class="wp-ulike-ov__tile<?php echo isset( $tile['pct'] ) ? ' wp-ulike-ov__tile--ring' : ''; ?>"<?php echo ! empty( $tile['hint'] ) ? ' title="' . esc_attr( $tile['hint'] ) . '"' : ''; ?>>
										<?php if ( isset( $tile['pct'] ) ) : ?>
											<span class="wp-ulike-ov__ring" style="--wpu-pct: <?php echo esc_attr( (float) $tile['pct'] ); ?>"><b><?php echo esc_html( $tile['value'] ); ?></b></span>
										<?php endif; ?>
										<span class="wp-ulike-ov__tile-body">
											<span class="wp-ulike-ov__tile-label"><?php echo esc_html( $tile['label'] ); ?></span>
											<?php if ( ! isset( $tile['pct'] ) ) : ?>
												<strong class="wp-ulike-ov__tile-value"><?php echo esc_html( $tile['value'] ); ?></strong>
											<?php endif; ?>
											<?php if ( ! empty( $tile['note'] ) ) : ?>
												<small><?php echo esc_html( $tile['note'] ); ?></small>
											<?php endif; ?>
											<?php if ( ! empty( $tile['change'] ) ) : ?>
												<small class="<?php echo ! empty( $tile['trend'] ) ? 'is-' . esc_attr( $tile['trend'] ) : ''; ?>"><?php echo esc_html( $tile['change'] ); ?></small>
											<?php endif; ?>
										</span>
									</div>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
						<?php if ( ! empty( $digest['top'] ) ) : ?>
							<?php $top_max = max( 1, (int) $digest['top'][0]['likes'] ); ?>
							<ol class="wp-ulike-ov__top">
								<?php foreach ( array_slice( $digest['top'], 0, 3 ) as $top_item ) : ?>
									<li style="--wpu-share: <?php echo esc_attr( max( 4, (int) round( ( (int) $top_item['likes'] / $top_max ) * 100 ) ) ); ?>%">
										<span class="wp-ulike-ov__top-main">
											<a href="<?php echo esc_url( $top_item['url'] ); ?>"><?php echo esc_html( $top_item['title'] ); ?></a>
											<?php if ( ! empty( $top_item['detail'] ) ) : ?>
												<small><?php echo esc_html( $top_item['detail'] ); ?></small>
											<?php endif; ?>
										</span>
										<strong class="wp-ulike-ov__top-count"><?php echo esc_html( number_format_i18n( (int) $top_item['likes'] ) ); ?> <span><?php echo esc_html( _n( 'like', 'likes', (int) $top_item['likes'], 'wp-ulike' ) ); ?></span></strong>
									</li>
								<?php endforeach; ?>
							</ol>
						<?php else : ?>
							<p class="wp-ulike-ov__empty"><?php echo esc_html( WP_Ulike_Weekly_Summary::plain_sentence( $digest ) ); ?></p>
						<?php endif; ?>
						<?php if ( ! empty( $digest['tip'] ) ) : ?>
							<p class="wp-ulike-ov__tip"><strong><?php esc_html_e( 'Try this', 'wp-ulike' ); ?></strong> <?php echo esc_html( $digest['tip'] ); ?></p>
						<?php endif; ?>
					</div>
					<?php if ( ! $can_ask && current_user_can( 'manage_options' ) ) : ?>
						<div class="wp-ulike-ov__ask">
							<span class="wp-ulike-ov__label"><?php esc_html_e( 'Ask AI', 'wp-ulike' ); ?></span>
							<p class="wp-ulike-ov__hint"><?php esc_html_e( 'AI answers and the AI-written weekly email arrive with WordPress 7.0 and newer, using the provider you connect there.', 'wp-ulike' ); ?></p>
						</div>
					<?php endif; ?>
					<?php if ( $can_ask ) : ?>
						<?php if ( $assistant_ready ) : ?>
							<div class="wp-ulike-ov__ask">
								<span class="wp-ulike-ov__label"><svg class="wp-ulike-ov__spark" viewBox="0 0 24 24" width="14" height="14" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 1.5l2.4 7.1 7.1 2.4-7.1 2.4L12 20.5l-2.4-7.1-7.1-2.4 7.1-2.4z"/></svg><?php esc_html_e( 'Ask AI', 'wp-ulike' ); ?></span>
								<div class="wp-ulike-about-ask__thread" aria-live="polite" hidden></div>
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
								<p class="wp-ulike-ov__hint wp-ulike-about-ask__tools" hidden><?php esc_html_e( 'Saved in this browser', 'wp-ulike' ); ?> &middot; <button type="button" class="button-link" data-clear><?php esc_html_e( 'Clear conversation', 'wp-ulike' ); ?></button></p>
								<?php $saved_model = (string) wp_ulike_get_option( 'ai_model', '' ); ?>
								<form class="wp-ulike-about-ask__form wp-ulike-about-ask__model" hidden>
									<label for="wp-ulike-ask-model"><?php esc_html_e( 'AI model for answers, translations and the weekly email', 'wp-ulike' ); ?></label>
									<input type="text" id="wp-ulike-ask-model" role="combobox" aria-expanded="true" aria-autocomplete="list" aria-controls="wp-ulike-ask-models" maxlength="100" autocomplete="off" spellcheck="false" placeholder="<?php esc_attr_e( 'Search models…', 'wp-ulike' ); ?>" />
									<ul class="wp-ulike-about-ask__models" id="wp-ulike-ask-models" role="listbox" aria-label="<?php esc_attr_e( 'AI models', 'wp-ulike' ); ?>"></ul>
									<p class="wp-ulike-ov__hint" role="status" data-model-status></p>
								</form>
								<p class="wp-ulike-ov__hint"><?php esc_html_e( 'Powered by the AI provider you connected in WordPress. Only totals, public post titles and your setup choices are shared.', 'wp-ulike' ); ?></p>
								<p class="wp-ulike-ov__hint wp-ulike-about-ask__current">
									<?php
									/* translators: %s: AI model name. */
									echo wp_kses( sprintf( __( 'Model: %s', 'wp-ulike' ), '<strong class="wp-ulike-about-ask__current-name">' . esc_html( '' === $saved_model ? __( 'Automatic', 'wp-ulike' ) : $saved_model ) . '</strong>' ), array( 'strong' => array( 'class' => array() ) ) );
									?>
									<button type="button" class="button-link" data-model-edit><?php esc_html_e( 'Change', 'wp-ulike' ); ?></button>
								</p>
							</div>
						<?php else : ?>
							<div class="wp-ulike-ov__ask">
								<span class="wp-ulike-ov__label"><?php esc_html_e( 'Ask AI', 'wp-ulike' ); ?></span>
								<p class="wp-ulike-ov__hint"><?php esc_html_e( 'Get a quick, practical answer about your likes and setup, written by the AI provider you connect in WordPress. Only totals, public post titles and your setup choices are shared.', 'wp-ulike' ); ?></p>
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
					var thread = box.querySelector( '.wp-ulike-about-ask__thread' ),
						tools = box.querySelector( '.wp-ulike-about-ask__tools' ),
						input = box.querySelector( 'input[type="text"]' ),
						modelForm = box.querySelector( '.wp-ulike-about-ask__model' ),
						modelInput = modelForm.querySelector( 'input' ),
						modelList = modelForm.querySelector( 'ul' ),
						models = [],
						modelActive = null,
						modelSaving = false,
						failed = <?php echo WP_Ulike_Overview::js( __( 'Something went wrong. Please try again.', 'wp-ulike' ) ); ?>,
						modelStatus = modelForm.querySelector( '[data-model-status]' ),
						modelSaved = <?php echo WP_Ulike_Overview::js( $saved_model ); ?>,
						automatic = <?php echo WP_Ulike_Overview::js( __( 'Automatic', 'wp-ulike' ) ); ?>,
						retryLast = false,
						current = box.querySelector( '.wp-ulike-about-ask__current' ),
						out = null,
						last = [ '', '', '' ],
						busy = false,
						// The conversation stays in this browser only: nothing is stored on the site.
						storeKey = 'wpUlikeAsk' + <?php echo (int) get_current_user_id(); ?>,
						history = [];
					try {
						var saved = JSON.parse( window.localStorage.getItem( storeKey ) || 'null' );
						if ( saved && Array.isArray( saved.h ) && Date.now() - saved.t < 14 * 864e5 ) { history = saved.h.slice( -8 ); }
					} catch ( e ) { history = []; }
					function persist() {
						try { window.localStorage.setItem( storeKey, JSON.stringify( { t: Date.now(), h: history.slice( -8 ) } ) ); } catch ( e ) {}
					}
					function toBottom() { thread.scrollTop = thread.scrollHeight; }
					function addMessage( cls, text ) {
						var el = document.createElement( 'div' );
						el.className = cls;
						if ( text ) { el.textContent = text; }
						thread.hidden = false;
						tools.hidden = false;
						thread.appendChild( el );
						toBottom();
						return el;
					}
					function addUser( text ) { return addMessage( 'wp-ulike-about-ask__msg wp-ulike-about-ask__msg--user', text ); }
					function addBot( text ) { return addMessage( 'wp-ulike-about-ask__answer', text ); }

					// An agent at work: real stages, one after the other, then the answer written out word by word.
					var steps = <?php echo WP_Ulike_Overview::js( array( __( 'Reading your numbers…', 'wp-ulike' ), __( 'Asking your AI provider…', 'wp-ulike' ), __( 'Writing your answer…', 'wp-ulike' ) ) ); ?>,
						calm = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches,
						timers = [];
					function clearTimers() { timers.forEach( clearTimeout ); timers = []; }
					function startThinking() {
						clearTimers();
						out.classList.add( 'is-thinking' );
						out.textContent = '';
						var line = document.createElement( 'span' ), dots = document.createElement( 'span' ), i = 0;
						// Only the dots are shown; the stage is announced to screen readers.
						line.className = 'screen-reader-text';
						dots.className = 'wp-ulike-about-ask__dots';
						dots.setAttribute( 'aria-hidden', 'true' );
						dots.innerHTML = '<i></i><i></i><i></i>';
						out.appendChild( line );
						out.appendChild( dots );
						line.textContent = steps[0];
						( function next() {
							timers.push( setTimeout( function () {
								i = Math.min( i + 1, steps.length - 1 );
								line.textContent = steps[ i ];
								if ( i < steps.length - 1 ) { next(); }
							}, 1300 ) );
						} )();
					}
					function stopThinking() { clearTimers(); out.classList.remove( 'is-thinking' ); }
					function reveal( text ) {
						out.textContent = '';
						if ( calm ) { out.textContent = text; toBottom(); return; }
						var words = text.split( /(\s+)/ ), shown = document.createElement( 'span' ), plain = document.createElement( 'span' );
						plain.className = 'screen-reader-text';
						plain.textContent = text;
						shown.setAttribute( 'aria-hidden', 'true' );
						out.appendChild( plain );
						out.appendChild( shown );
						var step = Math.max( 12, Math.min( 30, 900 / Math.max( words.length, 1 ) ) );
						words.forEach( function ( w, n ) {
							var el = document.createElement( 'span' );
							el.className = 'wp-ulike-about-ask__w';
							el.style.animationDelay = ( n * step ) + 'ms';
							el.textContent = w;
							shown.appendChild( el );
						} );
						toBottom();
						timers.push( setTimeout( toBottom, words.length * step + 400 ) );
					}

					var modelsLoaded = false;
					// The list comes from the connected providers; asked once.
					function loadModels() {
						if ( modelsLoaded ) { return; }
						modelsLoaded = true;
						modelStatus.textContent = <?php echo WP_Ulike_Overview::js( __( 'Loading models…', 'wp-ulike' ) ); ?>;
						var q = new URLSearchParams( { action: <?php echo WP_Ulike_Overview::js( WP_Ulike_Assistant::ACTION . '_models' ); ?>, nonce: box.dataset.nonce } );
						fetch( ajaxurl, { method: 'POST', credentials: 'same-origin', body: q } )
							.then( function ( r ) { return r.json(); } )
							.then( function ( r ) {
								models = r && Array.isArray( r.data ) ? r.data : [];
								modelStatus.textContent = '';
								showModels();
							} )
							.catch( function () { modelsLoaded = false; modelStatus.textContent = failed; } );
					}
					function setActive( item, still ) {
						if ( modelActive ) { modelActive.classList.remove( 'is-active' ); }
						modelActive = item || null;
						if ( ! item ) { modelInput.removeAttribute( 'aria-activedescendant' ); return; }
						item.classList.add( 'is-active' );
						modelInput.setAttribute( 'aria-activedescendant', item.id );
						if ( still ) { return; }
						// Only the list scrolls, never the page.
						if ( item.offsetTop < modelList.scrollTop ) { modelList.scrollTop = item.offsetTop; }
						if ( item.offsetTop + item.offsetHeight > modelList.scrollTop + modelList.clientHeight ) { modelList.scrollTop = item.offsetTop + item.offsetHeight - modelList.clientHeight; }
					}
					// "Automatic" first, then every model that has all the typed words.
					function showModels() {
						var words = modelInput.value.toLowerCase().split( /\s+/ ).filter( Boolean ), selected = null;
						modelList.textContent = '';
						[ { id: '', provider: <?php echo WP_Ulike_Overview::js( __( 'Recommended', 'wp-ulike' ) ); ?> } ].concat( models ).forEach( function ( m, n ) {
							var name = m.id || automatic, text = ( name + ' ' + m.provider ).toLowerCase();
							if ( ! words.every( function ( w ) { return text.indexOf( w ) > -1; } ) ) { return; }
							var item = document.createElement( 'li' ), title = document.createElement( 'bdi' ), from = document.createElement( 'span' );
							item.id = 'wp-ulike-ask-model-' + n;
							item.setAttribute( 'role', 'option' );
							item.setAttribute( 'aria-selected', m.id === modelSaved ? 'true' : 'false' );
							item.dataset.model = m.id;
							title.textContent = name;
							from.textContent = m.provider;
							item.appendChild( title );
							item.appendChild( from );
							modelList.appendChild( item );
							if ( m.id === modelSaved ) { selected = item; }
						} );
						modelList.hidden = ! modelList.children.length;
						if ( models.length ) { modelStatus.textContent = modelList.hidden ? <?php echo WP_Ulike_Overview::js( __( 'No model found.', 'wp-ulike' ) ); ?> : ''; }
						setActive( selected || modelList.firstElementChild );
					}
					function openModels() {
						modelInput.value = '';
						modelStatus.textContent = '';
						modelForm.hidden = false;
						showModels();
						loadModels();
					}

					function ask( topic, question, label, retry ) {
						if ( busy ) { return; }
						busy = true;
						last = [ topic, question, label ];
						modelForm.hidden = true;
						retryLast = false;
						if ( retry && thread.children.length > 1 ) {
							thread.removeChild( thread.lastChild );
							thread.removeChild( thread.lastChild );
						}
						addUser( label );
						out = addBot();
						box.classList.add( 'is-busy' );
						startThinking();
						var body = new URLSearchParams( {
							action: <?php echo WP_Ulike_Overview::js( WP_Ulike_Assistant::ACTION ); ?>,
							nonce: box.dataset.nonce,
							topic: topic || '',
							question: question || '',
							history: JSON.stringify( history.slice( -4 ) )
						} );
						fetch( ajaxurl, { method: 'POST', credentials: 'same-origin', body: body } )
							.then( function ( r ) { return r.json(); } )
							.then( function ( r ) {
								stopThinking();
								if ( r && r.data && r.data.answer ) {
									reveal( r.data.answer );
									if ( ! modelSaved && r.data.model ) { current.querySelector( '.wp-ulike-about-ask__current-name' ).textContent = automatic + ' (' + r.data.model + ')'; }
									history.push( { q: label, a: r.data.answer } );
									persist();
								} else {
									out.textContent = r && r.data ? ( r.data.message || '' ) : '';
									toBottom();
								}
								if ( r && r.data && r.data.model_help ) {
									retryLast = true;
									openModels();
								}
							} )
							.catch( function () { stopThinking(); out.textContent = failed; } )
							.then( function () { busy = false; box.classList.remove( 'is-busy' ); } );
					}

					// Earlier conversation comes back as it was, without the show.
					history.forEach( function ( turn ) { addUser( turn.q ); addBot( turn.a ); } );

					box.addEventListener( 'click', function ( e ) {
						var b = e.target.closest( '[data-topic]' );
						if ( b ) { input.value = ''; ask( b.dataset.topic, '', b.textContent.trim() ); return; }
						if ( e.target.closest( '[data-clear]' ) ) {
							thread.textContent = '';
							thread.hidden = true;
							tools.hidden = true;
							history = [];
							persist();
						}
					} );
					function saveModel( model ) {
						var save = new URLSearchParams( { action: <?php echo WP_Ulike_Overview::js( WP_Ulike_Assistant::ACTION . '_model' ); ?>, nonce: box.dataset.nonce, model: model } );
						if ( modelSaving ) { return; }
						modelSaving = true;
						modelStatus.textContent = <?php echo WP_Ulike_Overview::js( __( 'Saving…', 'wp-ulike' ) ); ?>;
						fetch( ajaxurl, { method: 'POST', credentials: 'same-origin', body: save } )
							.then( function ( r ) { return r.json(); } )
							.then( function ( r ) {
								if ( ! r || ! r.success ) { modelStatus.textContent = r && r.data && r.data.message || failed; return; }
								modelSaved = model;
								current.querySelector( '.wp-ulike-about-ask__current-name' ).textContent = model || automatic;
								modelForm.hidden = true;
								current.querySelector( '[data-model-edit]' ).focus( { preventScroll: true } );
								// A question that failed because of the model is asked again.
								if ( retryLast ) { ask( last[0], last[1], last[2], true ); }
							} )
							.catch( function () { modelStatus.textContent = failed; } )
							.then( function () { modelSaving = false; } );
					}
					modelForm.addEventListener( 'submit', function ( e ) {
						e.preventDefault();
						// Providers that do not share a list: the typed name is used.
						if ( ! models.length && modelInput.value.trim() ) { saveModel( modelInput.value.trim() ); return; }
						if ( modelActive ) { saveModel( modelActive.dataset.model ); }
					} );
					modelInput.addEventListener( 'input', showModels );
					modelInput.addEventListener( 'keydown', function ( e ) {
						if ( 'Escape' === e.key ) {
							modelForm.hidden = true;
							current.querySelector( '[data-model-edit]' ).focus();
						}
						if ( 'ArrowDown' !== e.key && 'ArrowUp' !== e.key ) { return; }
						e.preventDefault();
						var to = modelActive && modelActive[ 'ArrowDown' === e.key ? 'nextElementSibling' : 'previousElementSibling' ];
						if ( to ) { setActive( to ); }
					} );
					// Mouse and keyboard share one highlight.
					modelList.addEventListener( 'mousemove', function ( e ) {
						var item = e.target.closest( 'li' );
						if ( item && item !== modelActive ) { setActive( item, true ); }
					} );
					modelList.addEventListener( 'click', function ( e ) {
						var item = e.target.closest( 'li' );
						if ( item ) { setActive( item ); saveModel( item.dataset.model ); }
					} );
					current.addEventListener( 'click', function ( e ) {
						if ( ! e.target.closest( '[data-model-edit]' ) ) { return; }
						if ( ! modelForm.hidden ) { modelForm.hidden = true; return; }
						openModels();
						modelInput.focus();
					} );
					box.querySelector( 'form:not(.wp-ulike-about-ask__model)' ).addEventListener( 'submit', function ( e ) {
						e.preventDefault();
						var q = input.value.trim();
						if ( q ) { input.value = ''; ask( '', q, q ); }
					} );
				} )();
				</script>
				<?php endif; ?>
			<?php endif; ?>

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
			$for_you       = class_exists( 'WP_Ulike_Overview' ) ? WP_Ulike_Overview::get_tips( 2 ) : array();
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
						<li class="wp-ulike-about-tasks__item">
							<span class="wp-ulike-about-tasks__body">
								<span class="wp-ulike-about-tasks__title">
									<?php esc_html_e( 'Translate texts', 'wp-ulike' ); ?>
									<?php if ( WP_Ulike_Texts_Transfer::is_suggested() ) : ?>
										<span class="wp-ulike-about-tasks__status wp-ulike-ov-quick__tag"><?php esc_html_e( 'Suggested', 'wp-ulike' ); ?></span>
									<?php endif; ?>
								</span>
								<span class="wp-ulike-about-tasks__desc"><?php esc_html_e( 'Everything visitors read, in your language or your own words.', 'wp-ulike' ); ?></span>
							</span>
							<button type="button" class="button button-secondary" data-open-dialog="wp-ulike-texts-dialog"><?php esc_html_e( 'Translate', 'wp-ulike' ); ?></button>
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
					<?php
					// Pro: nudge toward a Pro feature that is installed but switched off.
					$off_pro = null;
					if ( $is_pro ) {
						foreach ( (array) ( $data['features'] ?? array() ) as $feature_row ) {
							if ( ! empty( $feature_row['badge'] ) && empty( $feature_row['enabled'] ) ) {
								$off_pro = $feature_row;
								break;
							}
						}
					}
					?>
					<?php if ( $off_pro ) : ?>
						<li class="wp-ulike-about-tasks__item wp-ulike-about-tasks__item--tip">
							<span class="dashicons dashicons-lightbulb" aria-hidden="true"></span>
							<span class="wp-ulike-about-tasks__body">
								<span class="wp-ulike-about-tasks__desc"><?php echo esc_html( sprintf( /* translators: %s: feature name */ __( '%s is included in your license but switched off.', 'wp-ulike' ), $off_pro['label'] ) ); ?></span>
							</span>
							<button type="button" class="button button-secondary" data-toggle-feature="wp-ulike-feature-<?php echo esc_attr( sanitize_key( $off_pro['key'] ) ); ?>"><?php esc_html_e( 'Turn on', 'wp-ulike' ); ?></button>
						</li>
					<?php endif; ?>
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
					status.textContent = <?php echo WP_Ulike_Overview::js( __( 'Saving…', 'wp-ulike' ) ); ?>;
					fetch( ajaxurl, { method: 'POST', credentials: 'same-origin', body: new URLSearchParams( { action: <?php echo WP_Ulike_Overview::js( $quick_action ); ?>, nonce: box.dataset.nonce, key: input.dataset.key, on: input.checked ? '1' : '0' } ) } )
						.then( function ( r ) { return r.json(); } )
						.then( function ( r ) {
							if ( ! r.success ) { throw new Error(); }
							status.textContent = <?php echo WP_Ulike_Overview::js( __( 'Saved', 'wp-ulike' ) ); ?>;
							var tag = input.closest( 'li' ).querySelector( '.wp-ulike-ov-quick__tag' );
							if ( tag ) { tag.remove(); }
						} )
						.catch( function () {
							input.checked = ! input.checked;
							status.textContent = <?php echo WP_Ulike_Overview::js( __( 'Could not save. Please try again.', 'wp-ulike' ) ); ?>;
						} )
						.then( function () { input.disabled = false; setTimeout( function () { status.textContent = ''; }, 2500 ); } );
				} );
				document.addEventListener( 'click', function ( e ) {
					var tog = e.target.closest( '[data-toggle-feature]' );
					if ( tog ) {
						var sw = document.getElementById( tog.dataset.toggleFeature );
						if ( sw ) { sw.click(); }
						return;
					}
					var gone = e.target.closest( '[data-dismiss]' );
					if ( gone ) {
						fetch( ajaxurl, { method: 'POST', credentials: 'same-origin', body: new URLSearchParams( { action: <?php echo WP_Ulike_Overview::js( $quick_action ); ?>, nonce: box.dataset.nonce, key: 'dismiss', id: gone.dataset.dismiss } ) } );
						var card = gone.closest( '.wp-ulike-ov-news__item, .wp-ulike-ov-pro' );
						if ( card ) { card.remove(); }
						var news = document.querySelector( '.wp-ulike-ov-news' );
						if ( news && ! news.querySelector( '.wp-ulike-ov-news__item' ) ) { news.remove(); }
						return;
					}
					var btn = e.target.closest( '[data-open-dialog]' );
					var dlg = btn && document.getElementById( btn.dataset.openDialog );
					if ( dlg ) { if ( dlg.showModal ) { dlg.showModal(); } else { dlg.setAttribute( 'open', '' ); } }
					if ( e.target.matches( '[data-close-dialog]' ) ) { e.target.closest( 'dialog' ).close(); }
				} );
				// The answer picked in a dialog shows its own part and button.
				document.addEventListener( 'change', function ( e ) {
					var dlg = e.target.closest( 'dialog.wp-ulike-setup' );
					if ( ! dlg || 'radio' !== e.target.type ) { return; }
					dlg.querySelectorAll( '[data-dialog-panel]' ).forEach( function ( part ) { part.hidden = part.dataset.dialogPanel !== e.target.value; } );
				} );
			} )();
			</script>

			<?php WP_Ulike_Notification_Admin::render_card(); ?>

			<!-- Features -->
			<?php $features = isset( $data['features'] ) && is_array( $data['features'] ) ? $data['features'] : array(); ?>
			<?php if ( ! empty( $features ) ) : ?>
				<details class="wp-ulike-about-card wp-ulike-features wp-ulike-ov-fold" id="wp-ulike-features" open>
					<summary class="wp-ulike-ov-fold__summary">
						<span class="wp-ulike-about-card__title"><?php esc_html_e( 'Features', 'wp-ulike' ); ?></span>
						<?php if ( 'saved' === $features_flash ) : ?>
							<span class="wp-ulike-features__saved" role="status"><?php esc_html_e( 'Saved', 'wp-ulike' ); ?></span>
						<?php endif; ?>
						<span class="wp-ulike-ov-fold__state"><?php echo esc_html( number_format_i18n( count( array_filter( wp_list_pluck( $features, 'enabled' ) ) ) ) . ' / ' . number_format_i18n( count( $features ) ) ); ?></span>
					</summary>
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

		<aside class="wp-ulike-about__aside">

			<?php
			// Announcements first; below them the Pro pitch (free, only when there are none) or the license (Pro).
			$dismissed_cards = class_exists( 'WP_Ulike_Hub' ) ? get_user_option( WP_Ulike_Hub::HINTS_META_KEY ) : array();
			$dismissed_cards = is_array( $dismissed_cards ) ? $dismissed_cards : array();
			$announcements   = array();
			if ( class_exists( 'WP_Ulike_Hub_News' ) && class_exists( 'WP_Ulike_Hub_Insights' ) && WP_Ulike_Hub_News::is_enabled() ) {
				$announcements = WP_Ulike_Hub_News::pick_many( $dismissed_cards, WP_Ulike_Hub_Insights::live(), 3 );
			}
			// After the card is dismissed it rests for three days, then returns with a fresh pitch.
			$pro_resting = isset( $dismissed_cards['ov_pro_pitch'] ) && ( time() - (int) $dismissed_cards['ov_pro_pitch'] ) < 3 * DAY_IN_SECONDS;
			$upsell = ! $is_pro && ! $announcements && ! $pro_resting && ! empty( $data['show_pro_upsell'] ) && ! empty( $data['pro_upsell'] ) ? $data['pro_upsell'] : null;
			?>
			<?php if ( $announcements ) : ?>
				<div class="wp-ulike-ov-news" role="region" aria-label="<?php esc_attr_e( 'From the WP ULike team', 'wp-ulike' ); ?>">
					<span class="wp-ulike-ov-news__eyebrow"><span class="dashicons dashicons-megaphone" aria-hidden="true"></span><?php esc_html_e( 'From the WP ULike team', 'wp-ulike' ); ?></span>
					<?php foreach ( $announcements as $announcement ) : ?>
						<div class="wp-ulike-ov-news__item">
							<button type="button" class="wp-ulike-ov-news__close" data-dismiss="<?php echo esc_attr( $announcement['id'] ); ?>" aria-label="<?php esc_attr_e( 'Dismiss', 'wp-ulike' ); ?>">&times;</button>
							<strong class="wp-ulike-ov-news__title"><?php echo esc_html( $announcement['title'] ); ?></strong>
							<p class="wp-ulike-ov-news__text"><?php echo esc_html( $announcement['text'] ); ?></p>
							<?php if ( ! empty( $announcement['action']['url'] ) ) : ?>
								<a class="wp-ulike-ov-news__link" href="<?php echo esc_url( $announcement['action']['url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $announcement['action']['label'] ); ?> &rarr;</a>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<?php if ( $upsell ) : ?>
					<?php
					// Pitch what this site would miss most, with its own numbers. First match wins.
					$pitches = WP_Ulike_Overview::get_pro_pitches( $health, $digest );
					// A different angle each day, so the card keeps saying something new without a write per visit.
					$visits = (int) floor( time() / DAY_IN_SECONDS );
					// An add-on may filter every pitch away; the card then falls back to the plain intro.
					$pitch = $pitches ? $pitches[ $visits % count( $pitches ) ] : array();
					$pro_features = ! empty( $upsell['features'] ) && is_array( $upsell['features'] ) ? array_values( $upsell['features'] ) : array();
					$spotlight    = ! empty( $pitch['title'] ) ? array( 'icon' => $pitch['icon'] ?? 'star-filled', 'title' => $pitch['title'], 'description' => $pitch['text'] ?? '' ) : null;
					// The checklist skips the spotlighted benefit.
					$others = array();
					foreach ( $pro_features as $feature ) {
						if ( ! $spotlight || ( $feature['title'] ?? '' ) !== $spotlight['title'] ) {
							$others[] = $feature;
						}
					}
					$others      = array_slice( $others, 0, 3 );
					$compare_url = '';
					foreach ( (array) ( $data['help_links'] ?? array() ) as $help_link ) {
						if ( false !== stripos( (string) ( $help_link['title'] ?? '' ), 'pro' ) && ! empty( $help_link['url'] ) ) {
							$compare_url = $help_link['url'];
							break;
						}
					}
					$pitch_headline = $pitch['headline'] ?? ( $upsell['intro'] ?? '' );
					?>
				<div class="wp-ulike-about-card wp-ulike-ov-pro" role="region" aria-label="<?php esc_attr_e( 'WP ULike Pro', 'wp-ulike' ); ?>">
					<div class="wp-ulike-ov-pro__stage">
						<span class="wp-ulike-ov__eyebrow"><?php echo esc_html( $upsell['headline'] ?? 'WP ULike Pro' ); ?></span>
						<button type="button" class="wp-ulike-ov-pro__close" data-dismiss="ov_pro_pitch" title="<?php esc_attr_e( 'Hide for a few days', 'wp-ulike' ); ?>" aria-label="<?php esc_attr_e( 'Hide for a few days', 'wp-ulike' ); ?>">&times;</button>
						<p class="wp-ulike-ov-pro__intro"><?php echo esc_html( $pitch_headline ); ?></p>
					</div>
					<?php if ( $spotlight ) : ?>
						<div class="wp-ulike-ov-pro__spot">
							<span class="dashicons dashicons-<?php echo esc_attr( $spotlight['icon'] ?? 'star-filled' ); ?>" aria-hidden="true"></span>
							<span>
								<strong><?php echo esc_html( $spotlight['title'] ?? '' ); ?></strong>
								<?php if ( ! empty( $spotlight['description'] ) ) : ?>
									<span class="wp-ulike-ov-pro__spot-text"><?php echo esc_html( $spotlight['description'] ); ?></span>
								<?php endif; ?>
							</span>
						</div>
						<ul class="wp-ulike-ov-pro__list">
							<?php foreach ( $others as $feature ) : ?>
								<li><span class="dashicons dashicons-yes" aria-hidden="true"></span><?php echo esc_html( $feature['title'] ?? '' ); ?></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
					<div class="wp-ulike-ov-pro__cta">
						<a class="button button-primary" href="<?php echo esc_url( $data['upgrade_url'] ?? add_query_arg( array( 'utm_source' => 'about-page', 'utm_campaign' => 'gopro', 'utm_medium' => 'wp-dash' ), WP_ULIKE_PLUGIN_URI . 'upgrade/' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $upsell['cta_label'] ?? __( 'Get Pro', 'wp-ulike' ) ); ?></a>
											<?php if ( $compare_url ) : ?>
							<a class="wp-ulike-ov-pro__compare" href="<?php echo esc_url( $compare_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Compare free and Pro', 'wp-ulike' ); ?> &rarr;</a>
						<?php endif; ?>
					</div>
				</div>
			<?php endif; ?>
			<div class="wp-ulike-about-card wp-ulike-ov-status" role="region" aria-label="<?php esc_attr_e( 'Status', 'wp-ulike' ); ?>">
				<div class="wp-ulike-about-card__header">
					<h2 class="wp-ulike-about-card__title"><?php esc_html_e( 'Status', 'wp-ulike' ); ?></h2>
					<span class="wp-ulike-ov-fold__state wp-ulike-ov-fold__state--<?php echo $needs_attention ? 'warn' : 'ok'; ?>"><?php echo $needs_attention ? esc_html__( 'Needs attention', 'wp-ulike' ) : esc_html__( 'All good', 'wp-ulike' ); ?></span>
				</div>
				<?php
				// Problems first, then facts about this site and plan. Long lists fold behind "Show more".
				$status_items = array();
				foreach ( $health_rows as $row ) {
					$row['_problem'] = ! in_array( $row['state'] ?? 'neutral', array( 'good', 'neutral', 'enabled' ), true );
					$status_items[]  = $row;
				}
				usort(
					$status_items,
					static function ( $a, $b ) {
						return (int) $b['_problem'] - (int) $a['_problem'];
					}
				);
				if ( $is_pro && ! empty( $data['pro_version'] ) ) {
					$status_items[] = array(
						'label' => __( 'Pro version', 'wp-ulike' ),
						'value' => $data['pro_version'],
						'state' => 'neutral',
					);
				}
				foreach ( (array) ( $data['sidebar_meta'] ?? array() ) as $meta ) {
					$status_items[] = array(
						'label' => $meta['label'] ?? '',
						'value' => $meta['value'] ?? '',
						'url'   => $meta['url'] ?? '',
						'state' => 'plain',
					);
				}
				$status_visible = 6;
				$status_extra   = max( 0, count( $status_items ) - $status_visible );
				?>
				<ul class="wp-ulike-ov-health__rows" id="wp-ulike-status-rows">
					<?php foreach ( $status_items as $index => $row ) : ?>
						<?php $state = isset( $row['state'] ) ? $row['state'] : 'neutral'; ?>
						<li class="wp-ulike-ov-health__row wp-ulike-ov-health__row--<?php echo esc_attr( $state ); ?><?php echo $index >= $status_visible ? ' is-extra' : ''; ?>">
							<span class="wp-ulike-ov-health__label"><?php echo esc_html( $row['label'] ?? '' ); ?></span>
							<span class="wp-ulike-ov-health__value">
								<?php if ( ! empty( $row['url'] ) ) : ?>
									<a href="<?php echo esc_url( $row['url'] ); ?>"><?php echo esc_html( $row['value'] ?? '' ); ?></a>
								<?php else : ?>
									<?php echo esc_html( $row['value'] ?? '' ); ?>
								<?php endif; ?>
							</span>
							<?php if ( ! empty( $row['hint'] ) && ! empty( $row['_problem'] ) ) : ?>
								<span class="wp-ulike-ov-health__hint"><?php echo esc_html( $row['hint'] ); ?></span>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
				<?php if ( $status_extra > 0 ) : ?>
					<button type="button" class="button-link wp-ulike-ov-health__more" aria-controls="wp-ulike-status-rows" aria-expanded="false" data-more="<?php echo esc_attr( sprintf( /* translators: %s: number of hidden rows */ __( 'Show %s more', 'wp-ulike' ), number_format_i18n( $status_extra ) ) ); ?>" data-less="<?php esc_attr_e( 'Show less', 'wp-ulike' ); ?>"><?php echo esc_html( sprintf( /* translators: %s: number of hidden rows */ __( 'Show %s more', 'wp-ulike' ), number_format_i18n( $status_extra ) ) ); ?></button>
					<script>
					( function () {
						var btn = document.querySelector( '.wp-ulike-ov-health__more' ), list = document.getElementById( 'wp-ulike-status-rows' );
						if ( ! btn || ! list ) { return; }
						btn.addEventListener( 'click', function () {
							var open = list.classList.toggle( 'is-expanded' );
							btn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
							btn.textContent = open ? btn.dataset.less : btn.dataset.more;
						} );
					} )();
					</script>
				<?php endif; ?>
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

			<?php
			if ( current_user_can( 'manage_options' ) ) {
				include __DIR__ . '/backup-dialog.php';
				include __DIR__ . '/texts-dialog.php';
			}
			?>

	</div>
</div>
