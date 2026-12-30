/**
 * MediaWiki can run scripts while the page is still arriving, most of all when they are in the
 * browser's cache. Page Comments is near the end of the page, so everything waits for all of it.
 */
$( () => require( './init.js' ) );
