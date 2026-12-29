/**
 * Starts the parts of the page that need JavaScript. The scripts load after the page is drawn.
 */
const settings = require( './settings.js' ),
	root = document.documentElement,
	marking = document.querySelector( '.crosswalk-marking' ),
	// In the user menu, so only for people who are signed in
	modeButton = document.querySelector( '.crosswalk-mode' ),
	MODES = [ 'light', 'dark', 'mixed', 'auto' ],
	toggle = document.querySelectorAll( '.crosswalk-toggle a' );

/* A long marking wraps, more so on a small screen. Everything below it moves down to match. */
if ( marking ) {
	const editorOffset = mw.config.get( 'wgVisualEditorToolbarScrollOffset' ) -
			parseInt( root.style.getPropertyValue( '--crosswalk-marking-height' ), 10 );
	new ResizeObserver( () => {
		root.style.setProperty( '--crosswalk-marking-height', marking.offsetHeight + 'px' );
		mw.config.set( 'wgVisualEditorToolbarScrollOffset', editorOffset + marking.offsetHeight );
	} ).observe( marking );
}

function markChoice() {
	toggle.forEach( ( link ) => {
		if ( link.dataset.choice === root.dataset.crosswalkBy ) {
			link.setAttribute( 'aria-current', 'true' );
		} else {
			link.removeAttribute( 'aria-current' );
		}
	} );
}

if ( modeButton ) {
	modeButton.addEventListener( 'click', () => {
		const mode = MODES[ ( MODES.indexOf( root.dataset.crosswalkMode ) + 1 ) % MODES.length ];
		root.dataset.crosswalkMode = mode;
		settings.set( 'mode', mode );
	} );
}

toggle.forEach( ( link ) => link.addEventListener( 'click', ( event ) => {
	if ( event.ctrlKey || event.metaKey || event.shiftKey ) {
		return;
	}
	event.preventDefault();
	root.dataset.crosswalkBy = link.dataset.choice;
	settings.set( 'by', link.dataset.choice );
	markChoice();
} ) );

markChoice();
root.addEventListener( 'crosswalk-settings', markChoice );
settings.renew();
require( './panes.js' );
require( './menu.js' );
require( './comments.js' );
