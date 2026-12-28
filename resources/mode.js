/**
 * The button that switches between dark and light.
 */
const settings = require( './settings.js' ),
	root = document.documentElement,
	button = document.querySelector( '.crosswalk-mode' );

if ( button ) {
	button.addEventListener( 'click', () => {
		const mode = getComputedStyle( root ).colorScheme === 'dark' ? 'light' : 'dark';
		root.dataset.crosswalkMode = mode;
		settings.set( 'mode', mode );
	} );
}
