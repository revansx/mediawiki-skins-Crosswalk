/**
 * Starts the parts of the page that need JavaScript. The scripts load after the page is drawn.
 */
const settings = require( './settings.js' ),
	root = document.documentElement,
	header = document.querySelector( '.crosswalk-header' ),
	marking = document.querySelector( '.crosswalk-marking' ),
	// In the user menu, so only for people who are signed in
	modeButton = document.querySelector( '.crosswalk-mode' ),
	boostField = document.querySelector( '.crosswalk-menu-boost' ),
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

// VisualEditor shows the saved page without loading it again. __WIDE__ may have come or gone.
mw.hook( 'postEdit' ).add( () => {
	document.body.classList.toggle( 'crosswalk-wide', mw.config.get( 'wgCrosswalkWide' ) === true );
} );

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
	// The same limits as in src/Settings.php and start.js
	const MIN = 40,
		MAX = 200,
		STEP = 5,
		smaller = boostField.querySelector( '.crosswalk-menu-boost-smaller' ),
		reset = boostField.querySelector( '.crosswalk-menu-boost-reset' ),
		larger = boostField.querySelector( '.crosswalk-menu-boost-larger' ),
		getPercent = () => Math.round( root.style.getPropertyValue( '--crosswalk-menu-scale' ) * 100 ),
		showPercent = () => {
			const percent = getPercent();
			reset.textContent = mw.msg( 'crosswalk-menu-boost-percent', mw.language.convertNumber( percent ) );
			// Not "disabled", which would take the keyboard focus away at the last step.
			smaller.setAttribute( 'aria-disabled', percent <= MIN );
			larger.setAttribute( 'aria-disabled', percent >= MAX );
		},
		setPercent = ( wanted ) => {
			const percent = Math.min( MAX, Math.max( MIN, wanted ) );
			root.style.setProperty( '--crosswalk-menu-scale', percent / 100 );
			settings.set( 'boost', percent - 100 );
			showPercent();
			boostField.querySelector( '[role=status]' ).textContent = reset.textContent;
		},
		makeSmaller = () => setPercent( getPercent() - STEP ),
		makeLarger = () => setPercent( getPercent() + STEP ),
		makeUsual = () => setPercent( 100 ),
		keys = { '-': makeSmaller, '+': makeLarger, '=': makeLarger, 0: makeUsual };

	smaller.addEventListener( 'click', makeSmaller );
	larger.addEventListener( 'click', makeLarger );
	reset.addEventListener( 'click', makeUsual );
	// The keys of a browser's zoom, without Ctrl, while the user menu is open
	document.addEventListener( 'keydown', ( event ) => {
		if (
			Object.prototype.hasOwnProperty.call( keys, event.key ) &&
			!event.ctrlKey && !event.metaKey && !event.altKey &&
			boostField.closest( '.dropdown-menu' ).classList.contains( 'show' ) &&
			!event.target.closest( 'input, textarea, select, [contenteditable]' )
		) {
			event.preventDefault();
			keys[ event.key ]();
		}
	} );
	root.addEventListener( 'crosswalk-settings', showPercent );
	showPercent();
}

/* The notes at the top of the panes, each with a triangle that opens and closes it */
document.querySelectorAll( '.crosswalk-note-toggle' ).forEach( ( button ) => {
	const name = button.dataset.note,
		attribute = 'data-crosswalk-' + name,
		isOpen = () => root.getAttribute( attribute ) === 'open',
		showNote = () => button.setAttribute( 'aria-expanded', isOpen() ),
		toggleNote = () => {
			const state = isOpen() ? 'closed' : 'open';
			root.setAttribute( attribute, state );
			settings.set( name, state );
			showNote();
		};

	button.addEventListener( 'click', toggleNote );
	button.parentNode.querySelector( '.crosswalk-note-short' ).addEventListener( 'click', toggleNote );
	root.addEventListener( 'crosswalk-settings', showNote );
	showNote();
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
root.addEventListener( 'crosswalk-settings', markChoice );
settings.renew();
require( './panes.js' );
require( './menu.js' );
require( './comments.js' );
