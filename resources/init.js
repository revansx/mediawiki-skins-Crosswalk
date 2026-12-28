/**
 * Starts the parts of the page that need JavaScript. The scripts load after the page is drawn.
 */
const settings = require( './settings.js' ),
	root = document.documentElement,
	modeButton = document.querySelector( '.crosswalk-mode' ),
	toggle = document.querySelectorAll( '.crosswalk-toggle a' );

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
		const mode = getComputedStyle( root ).colorScheme === 'dark' ? 'light' : 'dark';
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
require( './panes.js' );
require( './menu.js' );
require( './comments.js' );
