<?php
/**
 * Overview: suggest the notification bell, or help place and try it.
 *
 * @package WP_ULike
 * @var array<string,mixed> $card From WP_Ulike_Notification_Admin::render_card().
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$setup_form = static function ( $do, $label, $primary = false, $menu_id = 0 ) {
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="<?php echo esc_attr( WP_Ulike_Notification_Admin::SETUP_ACTION ); ?>" />
		<input type="hidden" name="do" value="<?php echo esc_attr( $do ); ?>" />
		<?php if ( $menu_id ) : ?>
			<input type="hidden" name="menu" value="<?php echo esc_attr( $menu_id ); ?>" />
		<?php endif; ?>
		<?php wp_nonce_field( WP_Ulike_Notification_Admin::SETUP_ACTION, '_wpnonce', false ); ?>
		<button type="submit" class="button <?php echo $primary ? 'button-primary' : 'button-secondary'; ?>"><?php echo esc_html( $label ); ?></button>
	</form>
	<?php
};
?>
<div class="wp-ulike-about-card wp-ulike-ov-bell" id="wp-ulike-bell-card" role="region" aria-labelledby="wp-ulike-bell-card-title">
<?php if ( ! $card['enabled'] ) : ?>

	<div class="wp-ulike-ov-bell__intro">
		<span class="wp-ulike-ov-bell__icon" aria-hidden="true"><?php echo WP_Ulike_Notification_Bell::icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></span>
		<div class="wp-ulike-ov-bell__body">
			<h2 class="wp-ulike-about-card__title" id="wp-ulike-bell-card-title">
				<?php esc_html_e( 'Notification Bell', 'wp-ulike' ); ?>
				<span class="wp-ulike-ov-bell__new"><?php esc_html_e( 'New', 'wp-ulike' ); ?></span>
			</h2>
			<p><?php esc_html_e( 'Members get a bell in your menu that shows who liked their posts and comments. A good reason to come back.', 'wp-ulike' ); ?></p>
		</div>
	</div>
	<div class="wp-ulike-ov-bell__actions">
		<?php $setup_form( 'on', __( 'Turn on', 'wp-ulike' ), true ); ?>
		<button type="button" class="button-link" data-bell-dismiss="<?php echo esc_attr( WP_Ulike_Notifications::HINT ); ?>"><?php esc_html_e( 'Not now', 'wp-ulike' ); ?></button>
	</div>

<?php elseif ( $card['buddypress'] ) : ?>

	<div class="wp-ulike-about-card__header">
		<h2 class="wp-ulike-about-card__title" id="wp-ulike-bell-card-title"><?php esc_html_e( 'Notification Bell', 'wp-ulike' ); ?></h2>
		<a href="<?php echo esc_url( $card['settings'] ); ?>"><?php esc_html_e( 'Settings', 'wp-ulike' ); ?></a>
	</div>
	<p class="wp-ulike-ov-bell__text"><?php esc_html_e( 'Likes show in the bell your community already has, so there is nothing to place. You can switch to the WP ULike bell in Settings.', 'wp-ulike' ); ?></p>

<?php else : ?>

	<div class="wp-ulike-about-card__header">
		<h2 class="wp-ulike-about-card__title" id="wp-ulike-bell-card-title"><?php esc_html_e( 'Notification Bell', 'wp-ulike' ); ?></h2>
		<a href="<?php echo esc_url( $card['settings'] ); ?>"><?php esc_html_e( 'Settings', 'wp-ulike' ); ?></a>
	</div>
	<ul class="wp-ulike-about-tasks">
		<?php if ( $card['can_header'] ) : ?>
			<li class="wp-ulike-about-tasks__item">
				<span class="wp-ulike-about-tasks__body">
					<span class="wp-ulike-about-tasks__title"><?php esc_html_e( 'Header', 'wp-ulike' ); ?></span>
					<span class="wp-ulike-about-tasks__desc"><?php $card['in_header'] ? esc_html_e( 'The bell sits next to your header navigation.', 'wp-ulike' ) : esc_html_e( 'Put the bell next to your header navigation.', 'wp-ulike' ); ?></span>
				</span>
				<?php
				if ( $card['in_header'] ) {
					$setup_form( 'header_off', __( 'Remove', 'wp-ulike' ) );
				} else {
					$setup_form( 'header_on', __( 'Add to header', 'wp-ulike' ), ! $card['seen'] );
				}
				?>
			</li>
		<?php endif; ?>

		<?php foreach ( $card['menus'] as $menu_id => $menu ) : ?>
			<li class="wp-ulike-about-tasks__item">
				<span class="wp-ulike-about-tasks__body">
					<?php /* translators: %s: menu name */ ?>
					<span class="wp-ulike-about-tasks__title"><?php echo esc_html( sprintf( __( 'Menu: %s', 'wp-ulike' ), $menu['name'] ) ); ?></span>
					<span class="wp-ulike-about-tasks__desc"><?php $menu['has'] ? esc_html_e( 'The bell is in this menu. Move it under Appearance > Menus.', 'wp-ulike' ) : esc_html_e( 'Add the bell as the last item.', 'wp-ulike' ); ?></span>
				</span>
				<?php
				if ( $menu['has'] ) {
					$setup_form( 'menu_off', __( 'Remove', 'wp-ulike' ), false, $menu_id );
				} else {
					$setup_form( 'menu_on', __( 'Add to menu', 'wp-ulike' ), ! $card['seen'], $menu_id );
				}
				?>
			</li>
		<?php endforeach; ?>

		<li class="wp-ulike-about-tasks__item">
			<span class="wp-ulike-about-tasks__body">
				<span class="wp-ulike-about-tasks__title"><?php esc_html_e( 'Anywhere else', 'wp-ulike' ); ?></span>
				<span class="wp-ulike-about-tasks__desc">
					<?php
					echo wp_kses(
						/* translators: %s: shortcode */
						sprintf( __( 'Add the Notification Bell block, or paste %s.', 'wp-ulike' ), '<code>[wp_ulike_bell]</code>' ),
						array( 'code' => array() )
					);
					?>
				</span>
			</span>
			<?php if ( $card['is_block'] ) : ?>
				<a class="button button-secondary" href="<?php echo esc_url( admin_url( 'site-editor.php' ) ); ?>"><?php esc_html_e( 'Open Site Editor', 'wp-ulike' ); ?></a>
			<?php endif; ?>
		</li>

		<li class="wp-ulike-about-tasks__item wp-ulike-ov-bell__try">
			<span class="wp-ulike-ov-bell__live"><?php echo WP_Ulike_Notification_Bell::render(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in render(). ?></span>
			<span class="wp-ulike-about-tasks__body">
				<span class="wp-ulike-about-tasks__title"><?php esc_html_e( 'Try it', 'wp-ulike' ); ?></span>
				<span class="wp-ulike-about-tasks__desc" data-bell-status aria-live="polite">
					<?php $card['seen'] ? esc_html_e( 'This is your own bell. It is also live on your site.', 'wp-ulike' ) : esc_html_e( 'This is your own bell. It is not on your site yet.', 'wp-ulike' ); ?>
				</span>
			</span>
			<button type="button" class="button button-secondary" data-bell-test><?php esc_html_e( 'Send a test', 'wp-ulike' ); ?></button>
		</li>
	</ul>

<?php endif; ?>
</div>
<script>
( function () {
	var card = document.getElementById( 'wp-ulike-bell-card' );
	var post = function ( data ) {
		return fetch( ajaxurl, { method: 'POST', credentials: 'same-origin', body: new URLSearchParams( data ) } ).then( function ( r ) { return r.json(); } );
	};
	card.addEventListener( 'click', function ( e ) {
		var test = e.target.closest( '[data-bell-test]' );
		var gone = e.target.closest( '[data-bell-dismiss]' );
		if ( gone ) {
			post( { action: <?php echo WP_Ulike_Overview::js( WP_Ulike_Quick_Settings::ACTION ); ?>, nonce: <?php echo WP_Ulike_Overview::js( wp_create_nonce( WP_Ulike_Quick_Settings::ACTION ) ); ?>, key: 'dismiss', id: gone.dataset.bellDismiss } );
			card.remove();
		}
		if ( ! test ) { return; }
		var status = card.querySelector( '[data-bell-status]' );
		test.disabled = true;
		post( { action: <?php echo WP_Ulike_Overview::js( WP_Ulike_Notification_Admin::TEST_ACTION ); ?>, nonce: <?php echo WP_Ulike_Overview::js( wp_create_nonce( WP_Ulike_Notification_Admin::TEST_ACTION ) ); ?> } )
			.then( function ( r ) {
				if ( ! r.success ) { throw new Error(); }
				document.dispatchEvent( new Event( 'wp-ulike-bell:refresh' ) );
				status.textContent = <?php echo WP_Ulike_Overview::js( __( 'Sent. Open the bell to read it.', 'wp-ulike' ) ); ?>;
			} )
			.catch( function () { status.textContent = <?php echo WP_Ulike_Overview::js( __( 'Could not send. Please try again.', 'wp-ulike' ) ); ?>; } )
			.then( function () { test.disabled = false; } );
	} );
} )();
</script>
