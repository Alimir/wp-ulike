<?php
/**
 * Overview: translate or reword the texts visitors read.
 * // @echo HEADER
 */

// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$needs_translation = WP_Ulike_Texts_Transfer::needs_translation();
$has_ai            = $needs_translation && WP_Ulike_Weekly_Summary::ai_supported_by_core();
$ai_ready          = $has_ai && WP_Ulike_Weekly_Summary::connector_ready();
?>
<dialog class="wp-ulike-setup" id="wp-ulike-texts-dialog" aria-labelledby="wp-ulike-texts-title" data-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( WP_Ulike_Texts_Transfer::ACTION ) ); ?>">
	<div class="wp-ulike-setup__backdrop" data-close-dialog></div>
	<div class="wp-ulike-setup__card">
		<button type="button" class="wp-ulike-setup__close" data-close-dialog aria-label="<?php esc_attr_e( 'Close', 'wp-ulike' ); ?>">&times;</button>
		<p class="wp-ulike-setup__kicker"><?php esc_html_e( 'Your language', 'wp-ulike' ); ?></p>
		<h2 class="wp-ulike-setup__title" id="wp-ulike-texts-title"><?php esc_html_e( 'Translate what visitors read', 'wp-ulike' ); ?></h2>
		<p class="wp-ulike-setup__lead"><?php esc_html_e( 'Button messages, notifications, lists and forms. All at once.', 'wp-ulike' ); ?></p>

		<?php if ( $has_ai ) : ?>
			<p class="wp-ulike-setup__block-title" id="wp-ulike-texts-how"><?php esc_html_e( 'How do you want to do it?', 'wp-ulike' ); ?></p>
			<div class="wp-ulike-setup__pills" role="radiogroup" aria-labelledby="wp-ulike-texts-how">
				<label class="wp-ulike-setup__pill">
					<input type="radio" name="wp-ulike-texts-how" value="ai" autocomplete="off" checked>
					<span><?php esc_html_e( 'With AI', 'wp-ulike' ); ?></span>
				</label>
				<label class="wp-ulike-setup__pill">
					<input type="radio" name="wp-ulike-texts-how" value="file" autocomplete="off">
					<span><?php esc_html_e( 'With a file', 'wp-ulike' ); ?></span>
				</label>
			</div>

			<div data-dialog-panel="ai">
				<p class="wp-ulike-setup__hint">
					<?php
					if ( $ai_ready ) {
						/* translators: %s: language code such as de_DE. */
						echo esc_html( sprintf( __( 'Everything still in English is translated to the language of your site (%s). Texts you changed yourself stay as they are. Only these texts are sent to your AI provider.', 'wp-ulike' ), get_locale() ) );
					} else {
						esc_html_e( 'Connect an AI provider in WordPress once, then come back and translate everything in one click.', 'wp-ulike' );
					}
					?>
				</p>
			</div>
		<?php endif; ?>

		<div data-dialog-panel="file"<?php echo $has_ai ? ' hidden' : ''; ?>>
			<p class="wp-ulike-setup__block-title"><?php esc_html_e( '1. Download the texts', 'wp-ulike' ); ?></p>
			<p class="wp-ulike-setup__panel-desc"><?php esc_html_e( 'Change them yourself, or give the file to a translator or an AI chat.', 'wp-ulike' ); ?></p>
			<a class="button button-secondary" href="<?php echo esc_url( WP_Ulike_Texts_Transfer::download_url() ); ?>"><?php esc_html_e( 'Download texts', 'wp-ulike' ); ?></a>
			<p class="wp-ulike-setup__block-title"><?php esc_html_e( '2. Bring them back', 'wp-ulike' ); ?></p>
			<p><input type="file" accept="application/json,.json,.txt" aria-label="<?php esc_attr_e( 'Choose the changed file', 'wp-ulike' ); ?>" /></p>
			<textarea class="widefat code" rows="4" dir="ltr" spellcheck="false" aria-label="<?php esc_attr_e( 'Or paste the answer here', 'wp-ulike' ); ?>" placeholder="<?php esc_attr_e( 'Or paste the answer here', 'wp-ulike' ); ?>"></textarea>
		</div>

		<p class="wp-ulike-setup__hint" role="status" data-texts-status></p>

		<div class="wp-ulike-setup__footer">
			<a class="wp-ulike-setup__skip" href="<?php echo esc_url( WP_Ulike_Overview::get_settings_url( 'strings' ) ); ?>"><?php esc_html_e( 'Edit single texts', 'wp-ulike' ); ?></a>
			<div class="wp-ulike-setup__nav">
				<?php if ( $ai_ready ) : ?>
					<button type="button" class="button button-primary" data-texts="translate" data-dialog-panel="ai"><?php esc_html_e( 'Translate now', 'wp-ulike' ); ?></button>
				<?php elseif ( $has_ai ) : ?>
					<a class="button button-primary" data-dialog-panel="ai" href="<?php echo esc_url( WP_Ulike_Weekly_Summary::connectors_url() ); ?>"><?php esc_html_e( 'Connect an AI provider', 'wp-ulike' ); ?></a>
				<?php endif; ?>
				<button type="button" class="button button-primary" data-texts="import" data-dialog-panel="file"<?php echo $has_ai ? ' hidden' : ''; ?>><?php esc_html_e( 'Import texts', 'wp-ulike' ); ?></button>
			</div>
		</div>
	</div>
</dialog>
<script>
( function () {
	var box = document.getElementById( 'wp-ulike-texts-dialog' ),
		status = box.querySelector( '[data-texts-status]' ),
		paste = box.querySelector( 'textarea' ),
		file = box.querySelector( 'input[type="file"]' ),
		words = <?php
		echo WP_Ulike_Overview::js( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Encoded for script.
			array(
				/* translators: 1: texts done, 2: all texts. */
				'busy'    => __( 'Translating… %1$s of %2$s', 'wp-ulike' ),
				'saving'  => __( 'Saving…', 'wp-ulike' ),
				/* translators: %s: number of texts. */
				'saved'   => __( 'Texts updated: %s.', 'wp-ulike' ),
				/* translators: %s: number of texts. */
				'skipped' => __( 'Left as they were: %s.', 'wp-ulike' ),
				'nothing' => __( 'Nothing to change: every text is up to date.', 'wp-ulike' ),
				'empty'   => __( 'Choose a file or paste the texts first.', 'wp-ulike' ),
				'failed'  => __( 'That did not work. Please try again.', 'wp-ulike' ),
			)
		);
		?>;

	function say( text ) { status.textContent = text; }
	function lock( on ) {
		box.querySelectorAll( '[data-texts]' ).forEach( function ( button ) { button.disabled = on; } );
	}
	function ask( task, data ) {
		var body = new FormData();
		body.append( 'action', 'wp_ulike_texts' );
		body.append( 'nonce', box.dataset.nonce );
		body.append( 'task', task );
		Object.keys( data || {} ).forEach( function ( name ) {
			[].concat( data[ name ] ).forEach( function ( value ) { body.append( name, value ); } );
		} );
		return fetch( box.dataset.url, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( response ) { return response.json(); } )
			.then( function ( answer ) {
				if ( ! answer || ! answer.success ) { throw new Error( answer && answer.data && answer.data.message || words.failed ); }
				return answer.data;
			}, function () { throw new Error( words.failed ); } );
	}
	function summary( done ) {
		if ( ! done.saved && ! done.skipped ) { return words.nothing; }
		return words.saved.replace( '%s', done.saved ) + ( done.skipped ? ' ' + words.skipped.replace( '%s', done.skipped ) : '' );
	}
	function run( work ) {
		lock( true );
		work.catch( function ( error ) { say( error.message ); } ).then( function () { lock( false ); } );
	}

	function translate() {
		var done = { saved: 0, skipped: 0 };
		return ask( 'pending' ).then( function ( keys ) {
			var all = keys.length;
			function next() {
				if ( ! keys.length ) { say( summary( done ) ); return; }
				say( words.busy.replace( '%1$s', all - keys.length ).replace( '%2$s', all ) );
				return ask( 'translate', { 'keys[]': keys.splice( 0, <?php echo (int) WP_Ulike_Texts_Transfer::BATCH; ?> ) } ).then( function ( part ) {
					done.saved += part.saved;
					done.skipped += part.skipped;
					return next();
				} );
			}
			return next();
		} );
	}

	box.addEventListener( 'click', function ( event ) {
		var task = event.target.dataset && event.target.dataset.texts;
		if ( 'translate' === task ) { run( translate() ); }
		if ( 'import' === task ) {
			if ( ! paste.value.trim() ) { say( words.empty ); return; }
			say( words.saving );
			run( ask( 'import', { texts: paste.value } ).then( function ( done ) { say( summary( done ) ); } ) );
		}
	} );
	file.addEventListener( 'change', function () {
		if ( file.files[0] ) { file.files[0].text().then( function ( text ) { paste.value = text; } ); }
	} );
	box.addEventListener( 'change', function ( event ) {
		if ( 'radio' === event.target.type ) { say( '' ); }
	} );
	// The setup wizard comes first when both want to open.
	if ( '#wp-ulike-texts-dialog' === window.location.hash && ! document.getElementById( 'wp-ulike-setup-wizard-root' ) ) { box.showModal(); }
} )();
</script>
