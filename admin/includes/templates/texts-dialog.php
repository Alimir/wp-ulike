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
						/* translators: %s: language, such as German. */
						echo esc_html( sprintf( __( 'Everything still in English is translated to %s, the language of your site. Texts you changed yourself stay as they are. Only these texts are sent to your AI provider.', 'wp-ulike' ), WP_Ulike_Texts_Transfer::language() ) );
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

		<progress class="wp-ulike-setup__progress" max="1" value="0" aria-label="<?php esc_attr_e( 'Translation progress', 'wp-ulike' ); ?>" hidden></progress>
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
				<button type="button" class="button button-primary" data-close-dialog data-texts-finish hidden><?php esc_html_e( 'Done', 'wp-ulike' ); ?></button>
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
		bar = box.querySelector( 'progress' ),
		finish = box.querySelector( '[data-texts-finish]' ),
		changed = false,
		closed = false,
		words = <?php
		echo WP_Ulike_Overview::js( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Encoded for script.
			array(
				/* translators: 1: texts done, 2: all texts. */
				'busy'    => __( 'Translating… %1$s of %2$s. Keep this window open.', 'wp-ulike' ),
				'waiting' => __( 'The AI provider is busy. Trying again in a moment…', 'wp-ulike' ),
				/* translators: %s: number of texts. */
				'ready'   => __( 'All done. Translated: %s. Read them once under "Edit single texts", because AI can miss the right tone.', 'wp-ulike' ),
				/* translators: 1: texts done, 2: all texts. */
				'partly'  => __( 'Translated: %1$s of %2$s. Press "Translate now" to try the rest again, or write them yourself under "Edit single texts".', 'wp-ulike' ),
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
		box.querySelectorAll( '[data-texts], input[type="radio"]' ).forEach( function ( field ) { field.disabled = on; } );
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
				if ( ! answer || ! answer.success ) {
					var problem = new Error( answer && answer.data && answer.data.message || words.failed );
					problem.retry = !! ( answer && answer.data && answer.data.retry );
					throw problem;
				}
				return answer.data;
			}, function () {
				// The connection dropped or the server gave up on a slow answer.
				var problem = new Error( words.failed );
				problem.retry = true;
				throw problem;
			} );
	}
	function summary( done ) {
		if ( ! done.saved && ! done.skipped ) { return words.nothing; }
		return words.saved.replace( '%s', done.saved ) + ( done.skipped ? ' ' + words.skipped.replace( '%s', done.skipped ) : '' );
	}
	function run( work, button ) {
		lock( true );
		work.catch( function ( error ) { bar.hidden = true; say( error.message ); } ).then( function () {
			lock( false );
			// A disabled button loses the keyboard; give it back unless "Done" has it.
			if ( finish.hidden ) { button.focus(); }
		} );
	}

	function wait( seconds ) {
		return new Promise( function ( go ) { setTimeout( go, seconds * 1000 ); } );
	}
	function show( done, all ) {
		bar.hidden = false;
		bar.max = all;
		bar.value = done;
		say( words.busy.replace( '%1$s', done ).replace( '%2$s', all ) );
	}
	// Goes on until every text is translated. What a model leaves out is asked again in smaller
	// parts, and a busy provider gets a few more chances before the rest is left for later.
	function translate() {
		closed = false;
		// Moves without a number until the first count arrives.
		bar.removeAttribute( 'value' );
		bar.hidden = false;
		return ask( 'pending' ).then( function ( keys ) {
			var all = keys.length, size = <?php echo (int) WP_Ulike_Texts_Transfer::BATCH; ?>, saved = 0, fails = 0;

			function end( reason ) {
				var left = keys.length;
				bar.hidden = true;
				if ( ! all ) { say( words.nothing ); return; }
				if ( reason && left === all ) { say( reason ); return; }
				say( left ? words.partly.replace( '%1$s', all - left ).replace( '%2$s', all ) + ( reason ? ' ' + reason : '' ) : words.ready.replace( '%s', saved ) );
				if ( ! left ) {
					box.querySelector( '[data-texts="translate"]' ).hidden = true;
					finish.hidden = false;
					finish.focus();
				}
			}
			function next() {
				if ( closed || ! keys.length ) { end(); return; }
				show( all - keys.length, all );
				var part = keys.slice( 0, size );
				return ask( 'translate', { 'keys[]': part } ).then( function ( result ) {
					var left = part.filter( function ( key ) { return result.done.indexOf( key ) < 0; } );
					saved += result.saved;
					changed = changed || result.saved > 0;
					// The ones left out go to the back, so one difficult text never holds up the others.
					keys = keys.slice( part.length ).concat( left );
					fails = result.done.length ? 0 : fails + 1;
					if ( left.length ) { size = Math.max( 5, Math.ceil( size / 2 ) ); }
					return fails > 3 ? end() : next();
				}, function ( error ) {
					fails++;
					if ( ! error.retry || fails > 3 ) { end( error.message ); return; }
					size = Math.max( 5, Math.ceil( size / 2 ) );
					say( words.waiting );
					return wait( fails * 3 ).then( next );
				} );
			}
			return next();
		} );
	}

	box.addEventListener( 'click', function ( event ) {
		var task = event.target.dataset && event.target.dataset.texts;
		if ( 'translate' === task ) { run( translate(), event.target ); }
		if ( 'import' === task ) {
			if ( ! paste.value.trim() ) { say( words.empty ); return; }
			say( words.saving );
			run( ask( 'import', { texts: paste.value } ).then( function ( done ) { changed = changed || done.saved > 0; say( summary( done ) ); } ), event.target );
		}
	} );
	file.addEventListener( 'change', function () {
		if ( file.files[0] ) { file.files[0].text().then( function ( text ) { paste.value = text; } ); }
	} );
	box.addEventListener( 'change', function ( event ) {
		if ( 'radio' === event.target.type ) { say( '' ); finish.hidden = true; }
	} );
	// The page behind still shows the old state, such as the hint that texts are in English.
	box.addEventListener( 'close', function () {
		closed = true;
		if ( changed ) {
			window.history.replaceState( null, '', window.location.pathname + window.location.search );
			window.location.reload();
		}
	} );
	// The setup wizard comes first when both want to open.
	if ( '#wp-ulike-texts-dialog' === window.location.hash && ! document.getElementById( 'wp-ulike-setup-wizard-root' ) ) { box.showModal(); }
} )();
</script>
