/**
 * Registration form: one dialog per block, filled in with the chosen session.
 *
 * @param {HTMLElement} block Session list.
 */
function setUpRegistration( block ) {
	const dialog = block.querySelector( '.session-form' );

	if ( ! dialog ) {
		return;
	}

	const form = dialog.querySelector( 'form' );
	const error = form.querySelector( '.session-form__error' );
	const submit = form.querySelector( '[type="submit"]' );
	const success = dialog.querySelector( '.session-form__success' );
	let openedBy = null;

	function open( button ) {
		openedBy = button;
		form.elements.session_id.value = button.dataset.sessionId;
		dialog.querySelector( '.session-form__title' ).textContent =
			button.dataset.sessionTitle;
		dialog.querySelector( '.session-form__dates' ).textContent =
			button.dataset.sessionDates;

		error.textContent = '';
		form.hidden = false;
		success.hidden = true;
		dialog.showModal();
	}

	function showSuccess( { message, seats } ) {
		form.reset();
		form.hidden = true;
		success.hidden = false;
		success.querySelector( 'p' ).textContent = message;
		success.focus();

		const item = openedBy.closest( '.session-list__item' );
		const label = item.querySelector( '.session-list__seats-label' );

		if ( label && seats ) {
			label.textContent = seats;
			item.querySelector( 'progress' ).value += 1;
		}
	}

	async function send( event ) {
		event.preventDefault();

		if ( submit.getAttribute( 'aria-disabled' ) === 'true' ) {
			return;
		}

		// The disabled attribute would make the button lose the focus.
		submit.setAttribute( 'aria-disabled', 'true' );
		error.textContent = '';

		try {
			const response = await fetch( form.action, {
				method: 'POST',
				body: new FormData( form ),
			} );
			const result = await response.json();

			if ( response.ok ) {
				showSuccess( result );
			} else {
				error.textContent = result.message || form.dataset.error;
			}
		} catch {
			error.textContent = form.dataset.error;
		}

		submit.removeAttribute( 'aria-disabled' );
	}

	block
		.querySelectorAll( 'button[data-session-id]' )
		.forEach( ( button ) =>
			button.addEventListener( 'click', () => open( button ) )
		);
	dialog
		.querySelector( '.session-form__close' )
		.addEventListener( 'click', () => dialog.close() );
	form.addEventListener( 'submit', send );
}

document
	.querySelectorAll( '.wp-block-amine-bk-session-list' )
	.forEach( setUpRegistration );
