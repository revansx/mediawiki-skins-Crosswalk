/**
 * A page can put something in the Page Menu: templates write <div id="CrosswalkInPageMenuContent">.
 * Once the page has loaded, it moves from the page to the top of the Page Menu, with its event handlers.
 */
const SELECTOR = '[id="CrosswalkInPageMenuContent"]',
	scroller = document.querySelector( '.crosswalk-pane-menu .crosswalk-pane-scroll' ),
	page = document.querySelector( '#content' ),
	// The class is for the styles of templates (Extension:TemplateStyles), which only count inside it.
	place = document.createElement( 'div' ),
	// Where each one was. If that is gone, so is the text that it came from.
	origins = new Map();

place.className = 'crosswalk-menu-content mw-parser-output';

/** If several templates have one, all of them move, in the order of the page. */
function move() {
	const found = Array.from( page.querySelectorAll( SELECTOR ) )
		// What is being edited stays where it is.
		.filter( ( element ) => !element.closest( '.ve-ce-surface' ) );

	found.forEach( ( element ) => {
		const origin = document.createComment( '' );
		// Templates can hide it, so that it does not show on the page first, or in other skins.
		element.style.setProperty( 'display', 'block', 'important' );
		element.style.setProperty( 'visibility', 'visible', 'important' );
		element.replaceWith( origin );
		origins.set( element, origin );
		place.append( element );
	} );
	if ( found.length ) {
		scroller.prepend( place );
		// Tables and charts that were hidden, or wider, measure themselves again.
		window.dispatchEvent( new Event( 'resize' ) );
	}
}

/** Saving with VisualEditor, and previews, put new text on the page without loading it again. */
function update() {
	Array.from( place.children ).forEach( ( element ) => {
		if ( !origins.get( element ).isConnected ) {
			element.remove();
		}
	} );
	if ( !place.children.length ) {
		place.remove();
	}
	move();
}

if ( scroller && page ) {
	const start = () => {
		update();
		mw.hook( 'wikipage.content' ).add( update );
	};

	if ( document.readyState === 'complete' ) {
		start();
	} else {
		window.addEventListener( 'load', start );
	}
}
