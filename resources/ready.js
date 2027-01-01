/**
 * MediaWiki can run scripts while the page is still arriving, most of all when they are in the
 * browser's cache. Page Comments is near the end of the page, so everything waits for all of it.
 *
 * An error in one part must not stop the others. The panes come first, they matter most.
 */
$( () => [
	() => require( './panes.js' ),
	() => require( './comments.js' ),
	() => require( './talk.js' ),
	() => require( './init.js' ),
	() => require( './menu.js' ),
	() => require( './menucontent.js' ),
	() => require( './topics.js' ),
	() => require( './tabs.js' ),
	() => require( './active.js' ),
	() => require( './icons.js' )
].forEach( ( start ) => {
	try {
		start();
	} catch ( error ) {
		// Shows in the browser's console like any other error
		setTimeout( () => {
			throw error;
		} );
	}
} ) );
