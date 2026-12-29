/**
 * Starts the parts of the page that need JavaScript. The scripts load after the page is drawn.
 */
const settings = require( './settings.js' ),
	root = document.documentElement,
	header = document.querySelector( '.crosswalk-header' ),
	marking = document.querySelector( '.crosswalk-marking' ),
	// In the user menu, so only for people who are signed in
	modeButton = document.querySelector( '.crosswalk-mode' ),
	boostField = document.querySelector( '.crosswalk-menu-boost select' ),
	MODES = [ 'light', 'dark', 'mixed', 'auto' ],
	toggle = document.querySelectorAll( '.crosswalk-toggle a' );

/* A long marking wraps, more so on a small screen, and so do long menu names in the wiki header.
   Everything below moves down to match. */
if ( header ) {
	const unfolded = window.matchMedia( '(min-width: 1105px)' ),
		usualBars = mw.config.get( 'wgVisualEditorToolbarScrollOffset' ) -
			parseInt( root.style.getPropertyValue( '--crosswalk-marking-height' ), 10 ),
		observer = new ResizeObserver( () => {
			const markingHeight = marking ? marking.offsetHeight : 0;
			let bars = usualBars;
			if ( marking ) {
				root.style.setProperty( '--crosswalk-marking-height', markingHeight + 'px' );
			}
			// The folded menu lies over the page when open, so its height does not count.
			if ( unfolded.matches ) {
				bars = header.offsetHeight - markingHeight;
				root.style.setProperty( '--crosswalk-bars-height', bars + 'px' );
			} else {
				root.style.removeProperty( '--crosswalk-bars-height' );
			}
			mw.config.set( 'wgVisualEditorToolbarScrollOffset', bars + markingHeight );
		} );
	observer.observe( header );
	if ( marking ) {
		observer.observe( marking );
	}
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

if ( boostField ) {
	const showBoost = () => {
		boostField.value = Math.round(
			( root.style.getPropertyValue( '--crosswalk-menu-scale' ) - 1 ) * 100 );
	};
	boostField.addEventListener( 'change', () => {
		root.style.setProperty( '--crosswalk-menu-scale', 1 + boostField.value / 100 );
		settings.set( 'boost', boostField.value );
	} );
	// Bootstrap uses the arrow keys to go through the items of an open menu. Here they belong to
	// the field.
	window.addEventListener( 'keydown', ( event ) => {
		if ( event.target === boostField && /^Arrow/.test( event.key ) ) {
			event.stopPropagation();
		}
	}, true );
	root.addEventListener( 'crosswalk-settings', showBoost );
	showBoost();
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
