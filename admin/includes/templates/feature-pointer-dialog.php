<?php
/**
 * Pointer that suggests one feature. Uses the look and script of the activation pointer.
 *
 * @var array $feature id, title, text, action, fields.
 *
 * @package WP_ULike
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div id="wp-ulike-activation-pointer-template" hidden>
	<div class="wp-ulike-activation-pointer__panel">
		<p class="wp-ulike-activation-pointer__kicker"><?php esc_html_e( 'WP ULike', 'wp-ulike' ); ?></p>
		<h3 class="wp-ulike-activation-pointer__title"><?php echo esc_html( $feature['title'] ); ?></h3>
		<p class="wp-ulike-activation-pointer__lead"><?php echo esc_html( $feature['text'] ); ?></p>
		<form class="wp-ulike-activation-pointer__actions" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="<?php echo esc_attr( $feature['action'] ); ?>">
			<?php wp_nonce_field( $feature['action'], '_wpnonce', false ); ?>
			<?php foreach ( $feature['fields'] as $name => $value ) : ?>
			<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>">
			<?php endforeach; ?>
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Turn on', 'wp-ulike' ); ?></button>
			<button type="button" class="wp-ulike-activation-pointer__dismiss"><?php esc_html_e( 'Not now', 'wp-ulike' ); ?></button>
		</form>
	</div>
</div>
