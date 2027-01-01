( function () {
	var form = document.querySelector( 'form' ),
		button = form.querySelector( 'button' ),
		hint = document.getElementById( 'crosswalk-notice-scroll' ),
		text = document.querySelector( '.crosswalk-notice-text' ),
		read = false,
		KEY = 'crosswalkNotice';

	// The button works once the end of the text has been in view.
	function update() {
		if ( !text ) {
			// Only the heading
			return;
		}

		var rest = text.scrollHeight - text.clientHeight,
			scrolls = rest > 2 && getComputedStyle( text ).overflowY !== 'visible';

		read = read || scrolls && text.scrollTop >= rest - 2;
		button.disabled = scrolls && !read;
		if ( button.disabled ) {
			hint.hidden = false;
		}
		// It keeps its place, so that nothing moves when the button starts to work.
		hint.style.visibility = button.disabled ? '' : 'hidden';
	}

	if ( text ) {
		text.addEventListener( 'scroll', update );
	}
	window.addEventListener( 'resize', update );
	window.addEventListener( 'load', update );
	if ( document.fonts ) {
		document.fonts.ready.then( update );
	}
	update();

	// Links to a part of a page, and the process that the reader comes from, are after the # sign,
	// which browsers do not send.
	form.action += location.hash;

	// Other tabs that wait with the same notice go on too.
	form.addEventListener( 'submit', function () {
		try {
			localStorage.setItem( KEY, Date.now() );
		} catch ( error ) {
			// They keep waiting.
		}
	} );
	window.addEventListener( 'storage', function ( event ) {
		if ( event.key === KEY ) {
			setTimeout( function () {
				location.reload();
			}, 1500 );
		}
	} );
}() );
