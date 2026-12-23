/**
 * Fresh-install setup wizard (vanilla JS).
 */
( function () {
	'use strict';

	var cfg = window.wpUlikeSetupWizard;
	if ( ! cfg ) {
		return;
	}

	var dialog = null;
	var current = 1;
	var total = 4;
	var lastFocus = null;
	var saving = false;
	var saved = false;
	var template = null;

	function qs( selector, context ) {
		return ( context || document ).querySelector( selector );
	}

	function qsa( selector, context ) {
		return Array.prototype.slice.call( ( context || document ).querySelectorAll( selector ) );
	}

	function getSurfaces() {
		return qsa( 'input[name="surfaces[]"]:checked', dialog ).map( function ( input ) {
			return input.value;
		} );
	}

	function selectedValue( name ) {
		var input = qs( 'input[name="' + name + '"]:checked', dialog );
		return input ? input.value : '';
	}

	function showError( message ) {
		var error = qs( '[data-setup-error]', dialog );
		if ( ! error ) {
			return;
		}
		if ( ! message ) {
			error.hidden = true;
			error.textContent = '';
			return;
		}
		error.hidden = false;
		error.textContent = message;
	}

	function recapText() {
		var i18n = cfg.i18n;
		var places = getSurfaces().map( function ( key ) {
			return i18n.places[ key ] || key;
		} );
		if ( ! places.length ) {
			places = [ i18n.places.post ];
		}

		var text = i18n.recap
			.replace( '%1$s', places.length > 1 && i18n.listAnd ? places.slice( 0, -1 ).join( i18n.listJoin ) + ' ' + i18n.listAnd + ' ' + places[ places.length - 1 ] : places.join( i18n.listJoin ) )
			.replace( '%2$s', selectedValue( 'who_can_vote' ) === 'logged_in' ? i18n.whoLoggedIn : i18n.whoEveryone )
			.replace( '%3$s', i18n.after[ selectedValue( 'unlike_rule' ) ] || i18n.after.allow )
			.replace( '%4$s', selectedValue( 'show_likers' ) === 'yes' ? i18n.likersOn : i18n.likersOff );

		// Each clause after a full stop starts a sentence.
		return text.replace( /(\. )([a-z])/g, function ( m, dot, letter ) {
			return dot + letter.toUpperCase();
		} );
	}

	function updateRecap() {
		var recap = qs( '[data-setup-recap]', dialog );
		if ( recap ) {
			recap.textContent = recapText();
		}
	}

	// Pre-fill from what the site already is. No extra screen: the person just
	// sees sensible ticks and can change any of them.
	function applyInitial() {
		var initial = cfg.initial && cfg.initial.surfaces ? cfg.initial : null;
		if ( ! initial ) {
			return;
		}

		qsa( 'input[name="surfaces[]"]', dialog ).forEach( function ( input ) {
			input.checked = initial.surfaces.indexOf( input.value ) !== -1;
		} );

		[ [ 'who_can_vote', initial.who_can_vote ], [ 'unlike_rule', initial.unlike_rule ], [ 'show_likers', initial.show_likers ], [ 'template', initial.template ], [ 'bell', initial.bell ] ].forEach( function ( pair ) {
			var input = pair[ 1 ] ? qs( 'input[name="' + pair[ 0 ] + '"][value="' + pair[ 1 ] + '"]', dialog ) : null;
			if ( input ) {
				input.checked = true;
			}
		} );

		updateRecap();
	}

	var lastSurface = null;

	// One-line hint under each question: the answer in focus explains itself.
	function updateHints() {
		qsa( '[data-setup-hint]', dialog ).forEach( function ( el ) {
			var name = el.getAttribute( 'data-setup-hint' );
			var input;
			if ( name === 'surfaces[]' ) {
				input = lastSurface && lastSurface.checked ? lastSurface : qs( 'input[name="surfaces[]"]:checked', dialog );
			} else {
				input = qs( 'input[name="' + name + '"]:checked', dialog );
			}
			el.textContent = input ? input.getAttribute( 'data-hint' ) || '' : '';
		} );
	}

	// The stage shows the answers: a mini card per chosen place, and the
	// states of the button for who can like and what happens after.
	function updateStage() {
		dialog.setAttribute( 'data-who', selectedValue( 'who_can_vote' ) || 'everyone' );
		dialog.setAttribute( 'data-likers', selectedValue( 'show_likers' ) || 'no' );
		dialog.setAttribute( 'data-unlike', selectedValue( 'unlike_rule' ) || 'allow' );

		var stage = qs( '[data-setup-places]', dialog );
		if ( ! stage ) {
			return;
		}
		while ( stage.firstChild ) {
			stage.removeChild( stage.firstChild );
		}
		qsa( 'input[name="surfaces[]"]:checked', dialog ).forEach( function ( input ) {
			var card = document.createElement( 'span' );
			card.className = 'wp-ulike-setup__place';
			var line = document.createElement( 'i' );
			var line2 = document.createElement( 'i' );
			var label = document.createElement( 'b' );
			var dot = document.createElement( 'em' );
			dot.textContent = '\u2665';
			label.textContent = input.nextElementSibling ? input.nextElementSibling.textContent : input.value;
			card.appendChild( label );
			card.appendChild( line );
			card.appendChild( line2 );
			card.appendChild( dot );
			stage.appendChild( card );
		} );
	}

	function setStep( step ) {
		current = step;

		qsa( '[data-setup-panel]', dialog ).forEach( function ( panel ) {
			var active = String( panel.getAttribute( 'data-setup-panel' ) ) === String( step );
			panel.hidden = ! active;
			panel.classList.toggle( 'is-active', active );
		} );

		qsa( '[data-setup-step-label]', dialog ).forEach( function ( item ) {
			var index = parseInt( item.getAttribute( 'data-setup-step-label' ), 10 );
			item.classList.toggle( 'is-current', index === step );
			item.classList.toggle( 'is-done', index < step );
			item.setAttribute( 'aria-current', index === step ? 'step' : 'false' );
		} );

		var back = qs( '[data-setup-back]', dialog );
		var next = qs( '[data-setup-next]', dialog );
		if ( back ) {
			back.hidden = step === 1;
		}
		if ( next ) {
			next.textContent = step === total ? cfg.i18n.finish : cfg.i18n.continue;
			next.disabled = false;
		}

		showError( '' );
		updateRecap();
		updateHints();
		updateStage();
	}

	function focusFirst() {
		var panel = qs( '[data-setup-panel].is-active', dialog );
		var target = panel ? qs( 'input, button', panel ) : qs( '[data-setup-next]', dialog );
		if ( target ) {
			target.focus();
		}
	}

	function validateStep() {
		if ( current !== 1 ) {
			return true;
		}
		if ( getSurfaces().length ) {
			showError( '' );
			return true;
		}
		showError( cfg.i18n.needOne );
		return false;
	}

	function close() {
		if ( dialog ) {
			dialog.remove();
			dialog = null;
		}
		document.body.classList.remove( 'wp-ulike-setup-open' );
		document.removeEventListener( 'keydown', onKeydown );
		if ( lastFocus && typeof lastFocus.focus === 'function' ) {
			lastFocus.focus();
		}
	}

	function buildBody() {
		var body = new URLSearchParams();
		body.set( 'action', cfg.saveAction );
		body.set( 'nonce', cfg.nonce );
		body.set( 'who_can_vote', selectedValue( 'who_can_vote' ) || 'everyone' );
		body.set( 'unlike_rule', selectedValue( 'unlike_rule' ) || 'allow' );
		body.set( 'show_likers', selectedValue( 'show_likers' ) || 'no' );
		body.set( 'template', selectedValue( 'template' ) );
		body.set( 'bell', selectedValue( 'bell' ) || 'no' );
		getSurfaces().forEach( function ( value ) {
			body.append( 'surfaces[]', value );
		} );
		return body;
	}

	// The close control and Escape only close. Nothing is saved until the person
	// finishes the last step, so leaving never changes their settings. A fresh
	// install is already seeded with working defaults, and a re-run keeps what it has.
	function closeWizard() {
		// The answers are saved, but the page behind still shows the old ones, and saving
		// an old settings form would undo them.
		if ( saved ) {
			window.location.reload();
			return;
		}

		dismiss();
	}

	function dismiss() {
		if ( saving ) {
			return;
		}

		saving = true;

		var body = new URLSearchParams();
		body.set( 'action', cfg.dismissAction );
		body.set( 'nonce', cfg.nonce );

		var done = function () {
			saving = false;
			close();
		};

		fetch( cfg.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString(),
		} ).then( done ).catch( done );
	}

	function persist( thenReload ) {
		if ( saving ) {
			return;
		}

		if ( ! getSurfaces().length ) {
			showError( cfg.i18n.needOne );
			setStep( 1 );
			return;
		}

		saving = true;
		var next = qs( '[data-setup-next]', dialog );
		if ( next ) {
			next.disabled = true;
			next.textContent = cfg.i18n.saving;
		}

		fetch( cfg.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: buildBody().toString(),
		} )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( data ) {
				if ( ! data || ! data.success ) {
					throw new Error( 'save' );
				}

				if ( ! thenReload ) {
					close();
					return;
				}

				saved = true;
				saving = false;

				var success = qs( '[data-setup-success]', dialog );
				var successText = qs( '[data-setup-success-text]', dialog );
				var form = qs( '.wp-ulike-setup__form', dialog );
				var recap = qs( '[data-setup-recap]', dialog );
				var footer = qs( '.wp-ulike-setup__footer', dialog );
				var steps = qs( '.wp-ulike-setup__steps', dialog );

				if ( form ) {
					form.hidden = true;
				}
				if ( recap ) {
					recap.hidden = true;
				}
				if ( footer ) {
					footer.hidden = true;
				}
				if ( steps ) {
					steps.hidden = true;
				}
				if ( successText ) {
					successText.textContent = recapText() + ' ' + cfg.i18n.tryNext;
				}
				if ( success ) {
					success.hidden = false;
				}

				qsa( '.wp-ulike-setup__title, .wp-ulike-setup__lead, .wp-ulike-setup__detected, .wp-ulike-setup__kicker', dialog ).forEach( function ( el ) {
					el.hidden = true;
				} );

				var actions = qs( '[data-setup-success-actions]', dialog );
				var settingsLink = qs( '[data-setup-open-settings]', dialog );
				var viewLink = qs( '[data-setup-view-site]', dialog );
				if ( settingsLink && data.data && data.data.bellUrl ) {
					settingsLink.setAttribute( 'href', data.data.bellUrl );
					settingsLink.textContent = cfg.i18n.placeBell;
				} else if ( settingsLink ) {
					settingsLink.setAttribute( 'href', cfg.afterUrl );
				}
				if ( viewLink ) {
					if ( cfg.previewUrl ) {
						viewLink.setAttribute( 'href', cfg.previewUrl );
					} else {
						viewLink.hidden = true;
					}
				}
				if ( actions ) {
					actions.hidden = false;
				}
				if ( settingsLink ) {
					settingsLink.focus();
				}
			} )
			.catch( function () {
				saving = false;
				if ( next ) {
					next.disabled = false;
					next.textContent = current === total ? cfg.i18n.finish : cfg.i18n.continue;
				}
				showError( cfg.i18n.error );
			} );
	}

	function onKeydown( event ) {
		if ( event.key === 'Escape' ) {
			event.preventDefault();
			closeWizard();
			return;
		}

		if ( event.key !== 'Tab' || ! dialog ) {
			return;
		}

		var focusable = qsa( 'button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])', dialog ).filter( function ( el ) {
			return ! el.hidden && ! el.disabled && el.closest( '[hidden]' ) === null;
		} );

		if ( ! focusable.length ) {
			return;
		}

		var first = focusable[ 0 ];
		var last = focusable[ focusable.length - 1 ];

		if ( event.shiftKey && document.activeElement === first ) {
			event.preventDefault();
			last.focus();
		} else if ( ! event.shiftKey && document.activeElement === last ) {
			event.preventDefault();
			first.focus();
		}
	}

	function bind() {
		qsa( '[data-setup-dismiss]', dialog ).forEach( function ( button ) {
			button.addEventListener( 'click', function ( event ) {
				event.preventDefault();
				closeWizard();
			} );
		} );

		// "Use these choices" is an explicit save of the answers as they stand.
		qsa( '[data-setup-save]', dialog ).forEach( function ( button ) {
			button.addEventListener( 'click', function ( event ) {
				event.preventDefault();
				persist( true );
			} );
		} );

		qsa( '[data-setup-step-label]', dialog ).forEach( function ( item ) {
			item.setAttribute( 'role', 'button' );
			item.setAttribute( 'tabindex', '0' );
			item.addEventListener( 'click', function () {
				var index = parseInt( item.getAttribute( 'data-setup-step-label' ), 10 );
				if ( index < current || item.classList.contains( 'is-done' ) ) {
					setStep( index );
					focusFirst();
				}
			} );
			item.addEventListener( 'keydown', function ( event ) {
				if ( event.key === 'Enter' || event.key === ' ' ) {
					event.preventDefault();
					item.click();
				}
			} );
		} );

		var more = qs( '[data-setup-more-styles]', dialog );
		if ( more ) {
			more.addEventListener( 'click', function () {
				qsa( '[data-style-extra]', dialog ).forEach( function ( item ) {
					item.hidden = false;
				} );
				more.hidden = true;
			} );
		}

		var back = qs( '[data-setup-back]', dialog );
		var next = qs( '[data-setup-next]', dialog );

		if ( back ) {
			back.addEventListener( 'click', function () {
				if ( current > 1 ) {
					setStep( current - 1 );
					focusFirst();
				}
			} );
		}

		if ( next ) {
			next.addEventListener( 'click', function () {
				if ( ! validateStep() ) {
					return;
				}
				if ( current < total ) {
					setStep( current + 1 );
					focusFirst();
					return;
				}
				persist( true );
			} );
		}

		qsa( 'input', dialog ).forEach( function ( input ) {
			input.addEventListener( 'change', function () {
				if ( input.name === 'surfaces[]' ) {
					lastSurface = input;
				}
				updateHints();
				updateStage();
				if ( input.name === 'template' ) {
					qsa( '[data-setup-stage-img]', dialog ).forEach( function ( img ) {
						if ( input.getAttribute( 'data-symbol' ) ) {
							img.setAttribute( 'src', input.getAttribute( 'data-symbol' ) );
						}
					} );
				}
				if ( current === 1 ) {
					showError( getSurfaces().length ? '' : cfg.i18n.needOne );
				}
				updateRecap();
			} );
		} );
	}

	function open() {
		var source = template || qs( '#wp-ulike-setup-wizard-root .wp-ulike-setup' );
		if ( ! source ) {
			return;
		}

		lastFocus = document.activeElement;
		// Keep one pristine copy and take the original out of the page, so ids stay unique.
		if ( ! template ) {
			template = source.cloneNode( true );
			source.parentNode.removeChild( source );
		}
		dialog = template.cloneNode( true );
		document.body.appendChild( dialog );
		document.body.classList.add( 'wp-ulike-setup-open' );

		bind();
		applyInitial();
		var chosenStyle = qs( 'input[name="template"]:checked', dialog );
		if ( chosenStyle && chosenStyle.getAttribute( 'data-symbol' ) ) {
			qsa( '[data-setup-stage-img]', dialog ).forEach( function ( img ) {
				img.setAttribute( 'src', chosenStyle.getAttribute( 'data-symbol' ) );
			} );
		}
		setStep( 1 );
		document.addEventListener( 'keydown', onKeydown );
		focusFirst();
	}

	function init() {
		if ( ! qs( '#wp-ulike-setup-wizard-root' ) ) {
			return;
		}
		window.setTimeout( open, 80 );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
