<?php
/**
 * Overview: back up the settings or restore them from a file.
 * // @echo HEADER
 *
 * @var array $data        View data of the Overview.
 * @var bool  $import_open Whether a restore just failed, so the dialog opens again.
 */

// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$confirm = $data['backup_import_confirm'] ?? __( 'Import will replace your current WP ULike settings and customizer values. Continue?', 'wp-ulike' );
?>
<dialog class="wp-ulike-setup" id="wp-ulike-backup-dialog" aria-labelledby="wp-ulike-backup-title">
	<div class="wp-ulike-setup__backdrop" data-close-dialog></div>
	<div class="wp-ulike-setup__card" id="wp-ulike-settings-backup">
		<button type="button" class="wp-ulike-setup__close" data-close-dialog aria-label="<?php esc_attr_e( 'Close', 'wp-ulike' ); ?>">&times;</button>
		<p class="wp-ulike-setup__kicker"><?php esc_html_e( 'Settings backup', 'wp-ulike' ); ?></p>
		<h2 class="wp-ulike-setup__title" id="wp-ulike-backup-title"><?php esc_html_e( 'Keep your setup safe', 'wp-ulike' ); ?></h2>
		<p class="wp-ulike-setup__lead"><?php esc_html_e( 'Save a copy before big changes, or move your setup to another site.', 'wp-ulike' ); ?></p>

		<p class="wp-ulike-setup__block-title" id="wp-ulike-backup-what"><?php esc_html_e( 'What do you want to do?', 'wp-ulike' ); ?></p>
		<div class="wp-ulike-setup__pills" role="radiogroup" aria-labelledby="wp-ulike-backup-what">
			<label class="wp-ulike-setup__pill">
				<input type="radio" name="wp-ulike-backup-what" value="save" autocomplete="off"<?php checked( ! $import_open ); ?>>
				<span><?php esc_html_e( 'Back up', 'wp-ulike' ); ?></span>
			</label>
			<label class="wp-ulike-setup__pill">
				<input type="radio" name="wp-ulike-backup-what" value="restore" autocomplete="off"<?php checked( $import_open ); ?>>
				<span><?php esc_html_e( 'Restore', 'wp-ulike' ); ?></span>
			</label>
		</div>

		<div data-dialog-panel="save"<?php echo $import_open ? ' hidden' : ''; ?>>
			<p class="wp-ulike-setup__hint"><?php echo esc_html( $data['backup_intro'] ?? '' ); ?></p>
		</div>
		<form id="wp-ulike-backup-form" data-dialog-panel="restore"<?php echo $import_open ? '' : ' hidden'; ?> method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" onsubmit='return window.confirm(<?php echo WP_Ulike_Overview::js( $confirm ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Encoded for script. ?>);'>
			<input type="hidden" name="action" value="wp_ulike_import_settings" />
			<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( $data['import_nonce'] ?? '' ); ?>" />
			<p class="wp-ulike-setup__hint"><?php esc_html_e( 'Choose a file you saved here before. It replaces your current settings.', 'wp-ulike' ); ?></p>
			<p><input type="file" name="settings_file" accept="application/json,.json" aria-label="<?php esc_attr_e( 'Backup file', 'wp-ulike' ); ?>" required /></p>
		</form>

		<div class="wp-ulike-setup__footer">
			<button type="button" class="button-link wp-ulike-setup__skip" data-close-dialog><?php esc_html_e( 'Not now', 'wp-ulike' ); ?></button>
			<div class="wp-ulike-setup__nav">
				<a class="button button-primary" data-dialog-panel="save"<?php echo $import_open ? ' hidden' : ''; ?> href="<?php echo esc_url( $data['export_url'] ?? '#' ); ?>"><?php esc_html_e( 'Download backup', 'wp-ulike' ); ?></a>
				<button type="submit" form="wp-ulike-backup-form" class="button button-primary" data-dialog-panel="restore"<?php echo $import_open ? '' : ' hidden'; ?>><?php esc_html_e( 'Restore settings', 'wp-ulike' ); ?></button>
			</div>
		</div>
	</div>
</dialog>
<?php if ( $import_open ) : ?>
	<script>document.getElementById( 'wp-ulike-backup-dialog' ).showModal();</script>
<?php endif; ?>
