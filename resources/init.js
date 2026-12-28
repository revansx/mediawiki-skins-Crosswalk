/**
 * Starts the parts of the page that need JavaScript. The scripts load after the page is drawn.
 */
const settings = require( './settings.js' ),
	root = document.documentElement,
	marking = document.querySelector( '.crosswalk-marking' ),
	modeButton = document.querySelector( '.crosswalk-mode' ),
	matchButton = document.querySelector( '.crosswalk-match' ),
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

function markMatch() {
	matchButton.setAttribute( 'aria-pressed', root.dataset.crosswalkMode === 'auto' );
}

function setMode( mode ) {
	root.dataset.crosswalkMode = mode;
	settings.set( 'mode', mode );
	markMatch();
}

/* What is on the screen now, also when it follows the computer */
function getShownMode() {
	return getComputedStyle( root ).colorScheme;
}

modeButton.addEventListener( 'click', () => setMode( getShownMode() === 'dark' ? 'light' : 'dark' ) );
matchButton.addEventListener( 'click', () => {
	setMode( root.dataset.crosswalkMode === 'auto' ? getShownMode() : 'auto' );
} );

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
markMatch();
root.addEventListener( 'crosswalk-settings', () => {
	markChoice();
	markMatch();
} );
settings.renew();
require( './panes.js' );
require( './menu.js' );
require( './comments.js' );
