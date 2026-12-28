/**
 * Small touches to the comments of Extension:CommentStreams that style sheets cannot do.
 */
const pane = document.querySelector( '.crosswalk-pane-comments' ),
	stream = pane && pane.querySelector( '.cs-comments' );

let fields = 0,
	hasShownTarget = false;

function getInitials( name ) {
	const words = name.split( /[\s_]+/ ).filter( Boolean );
	return ( ( words[ 0 ] || '' ).charAt( 0 ) +
		( words.length > 1 ? words[ words.length - 1 ].charAt( 0 ) : '' ) ).toUpperCase();
}

/** Initials for people without a photo, and "2 hours ago" instead of "| Posted: 2 hours ago" */
function tidyHeader( header ) {
	const picture = header.querySelector( '.cs-comment-header-left' ),
		details = header.querySelector( '.cs-comment-details' );

	header.dataset.crosswalk = '1';

	if ( !picture.children.length ) {
		const initials = document.createElement( 'span' );
		initials.className = 'crosswalk-initials';
		initials.setAttribute( 'aria-hidden', 'true' );
		initials.textContent = getInitials( header.querySelector( '.cs-comment-author' ).textContent.trim() );
		picture.append( initials );
	}

	const parts = details.textContent.split( '|' ).map( ( part ) => part.trim() ).filter( Boolean ),
		posted = [ 'commentstreams-datetext-postedon', 'commentstreams-datetext-posted' ]
			.map( ( key ) => mw.msg( key ) )
			.reduce( ( text, words ) => text.startsWith( words ) ? text.slice( words.length ).trim() : text, parts[ 0 ] || '' );
	details.title = parts.join( ' | ' );
	details.textContent = parts.length > 1 ? mw.msg( 'crosswalk-edited', posted ) : posted;
}

/** Puts the cursor in the comment text, also when VisualEditor takes a moment to appear. */
function startInText( title, standard ) {
	const form = title.parentNode;
	let tries = 0,
		hasMoved = false;

	form.addEventListener( 'pointerdown', ( event ) => {
		hasMoved = hasMoved || !event.target.closest( '.cs-body-edit-field' );
	} );
	form.addEventListener( 'keydown', ( event ) => {
		hasMoved = hasMoved || event.key === 'Tab';
	} );

	const timer = setInterval( () => {
		const active = document.activeElement;

		if ( hasMoved || !title.isConnected || ++tries > 100 || title.value !== standard ||
			( active !== title && active !== document.body && !form.contains( active ) )
		) {
			clearInterval( timer );
			return;
		}

		const editor = form.querySelector( '.ve-ce-documentNode[contenteditable="true"]' ),
			text = form.querySelector( '.cs-body-edit-field' );
		if ( editor ) {
			clearInterval( timer );
			editor.focus();
		} else if ( text && !text.disabled && active !== text ) {
			text.focus();
		}
	}, 100 );
}

function addLabel( field, before, text ) {
	const label = document.createElement( 'label' );
	field.id = field.id || 'crosswalk-field-' + ( ++fields );
	label.className = 'crosswalk-label';
	label.htmlFor = field.id;
	label.textContent = text;
	before.parentNode.insertBefore( label, before );
	return label;
}

/** Labels for a topic. Replies have no title field, so they are left alone. */
function tidyForm( title ) {
	const form = title.closest( '.cs-edit-box' ),
		text = form.querySelector( '.cs-body-edit-field' );

	title.dataset.crosswalk = '1';
	addLabel( title, title, mw.msg( 'crosswalk-thread-title' ) );
	if ( text ) {
		addLabel( text, text.closest( '.cs-edit-box > *' ), mw.msg( 'crosswalk-comment-text' ) )
			.addEventListener( 'click', ( event ) => {
				// VisualEditor hides the plain field that the label belongs to.
				const editor = form.querySelector( '.ve-ce-documentNode[contenteditable="true"]' );
				if ( editor ) {
					event.preventDefault();
					editor.focus();
				}
			} );
	}

	if ( !title.closest( '.cs-stream' ) ) {
		const standard = mw.msg( 'crosswalk-default-title' );
		title.value = title.value || standard;
		title.addEventListener( 'blur', () => {
			title.value = title.value.trim() ? title.value : standard;
		} );
		title.addEventListener( 'focus', () => {
			if ( title.value === standard ) {
				title.select();
			}
		} );
		startInText( title, standard );
	}
}

function tidy() {
	stream.querySelectorAll( '.cs-comment-header:not( [data-crosswalk] )' ).forEach( tidyHeader );
	stream.querySelectorAll( '.cs-title-edit-field:not( [data-crosswalk] )' ).forEach( tidyForm );

	stream.querySelectorAll( '.cs-vote-up-button a' ).forEach( ( button ) => {
		const like = mw.msg( 'crosswalk-like' );
		if ( button.title !== like ) {
			button.title = like;
			button.setAttribute( 'aria-label', like );
		}
	} );
	stream.querySelectorAll( '.cs-vote-up-count' ).forEach( ( number ) => {
		number.classList.toggle( 'crosswalk-zero', number.textContent.trim() === '0' );
	} );

	const count = pane.querySelector( '.crosswalk-count' ),
		comments = stream.querySelectorAll( '.cs-comment' ).length;
	count.hidden = comments === 0;
	count.firstChild.textContent = comments;

	// A link to one comment opens the pane if the comment is in it.
	const target = stream.querySelector( '.cs-target-comment' );
	if ( target && !hasShownTarget ) {
		hasShownTarget = true;
		pane.querySelector( '.crosswalk-pane-bar' ).click();
		target.scrollIntoView( { block: 'nearest' } );
	}
}

if ( stream ) {
	new MutationObserver( () => {
		// Until CommentStreams has drawn the comments, the count from the server stands.
		if ( stream.children.length ) {
			tidy();
		}
	} ).observe( stream, { childList: true, subtree: true } );
	if ( stream.children.length ) {
		tidy();
	}
}
