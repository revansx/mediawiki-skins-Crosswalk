/**
 * The two side panes: thin bars that open on hover, click, tap or keyboard.
 */
const settings = require( './settings.js' ),
	WIDTH = 480,
	MIN_WIDTH = 280,
	MAX_WIDTH = 900,
	OPEN_DELAY = 120,
	CLOSE_DELAY = 350,
	root = document.documentElement,
	narrow = window.matchMedia( '(max-width: 800px)' ),
	panes = {};

let lastMouse = '';

function isEditable( element ) {
	return !!element && ( element.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test( element.tagName ) );
}

function isVisible( selector ) {
	return Array.from( document.querySelectorAll( selector ) )
		.some( ( element ) => element.getClientRects().length > 0 );
}

class Pane {
	constructor( element ) {
		this.element = element;
		this.name = element.dataset.pane;
		this.bar = element.querySelector( '.crosswalk-pane-bar' );
		this.grip = element.querySelector( '.crosswalk-grip' );
		this.attribute = 'data-crosswalk-' + this.name;
		this.isOpen = false;
		this.isSizing = false;
		this.goal = null;
		this.timer = null;

		this.bar.addEventListener( 'click', () => {
			this.setOpen( true );
			element.querySelector( '.crosswalk-switch' ).focus();
		} );
		element.querySelectorAll( '.crosswalk-switch' ).forEach( ( button ) => {
			button.addEventListener( 'click', () => this.toggle( button.dataset.switch ) );
		} );
		element.addEventListener( 'focusout', ( event ) => {
			if ( event.relatedTarget && !element.contains( event.relatedTarget ) ) {
				this.want( false );
			}
		} );
		this.watchGrip();
		this.update();
	}

	has( name ) {
		return root.getAttribute( this.attribute ).split( ' ' ).includes( name );
	}

	getWidth() {
		return parseInt( root.style.getPropertyValue( '--crosswalk-' + this.name + '-width' ), 10 ) || WIDTH;
	}

	isPinned() {
		return this.has( 'pin' ) && !narrow.matches;
	}

	/** Never close while the reader is typing, resizing or using a menu that belongs to the pane. */
	isBusy() {
		const active = document.activeElement;

		if ( this.isSizing ) {
			return true;
		}
		if ( this.name === 'comments' ) {
			return ( isEditable( active ) && this.element.contains( active ) ) ||
				isVisible( 'body > .oo-ui-menuSelectWidget, body > .oo-ui-windowManager .oo-ui-window-active' );
		}
		return isVisible( 'body > .mw-echo-ui-overlay .oo-ui-popupWidget' ) ||
			( active.matches( '.crosswalk-find input' ) && active.value !== '' );
	}

	setOpen( isOpen ) {
		clearTimeout( this.timer );
		this.goal = isOpen;
		this.isOpen = isOpen;
		this.update();
	}

	/** Opens or closes after a moment, unless the mouse changes its mind. */
	want( isOpen ) {
		if ( this.goal === isOpen ) {
			return;
		}
		this.goal = isOpen;
		clearTimeout( this.timer );
		this.timer = setTimeout( () => {
			if ( !isOpen && this.isBusy() ) {
				this.goal = null;
			} else {
				this.isOpen = isOpen;
				this.update();
			}
		}, isOpen ? OPEN_DELAY : CLOSE_DELAY );
	}

	toggle( name ) {
		const values = [ 'pin', 'room' ].filter( ( value ) => this.has( value ) !== ( value === name ) );
		root.setAttribute( this.attribute, values.join( ' ' ) );
		// The mouse or the cursor is still in the pane, so it stays open when it is unpinned.
		this.setOpen( true );
		this.save();
	}

	setWidth( width ) {
		const fitting = Math.round( Math.max( MIN_WIDTH, Math.min( width, MAX_WIDTH ) ) );
		root.style.setProperty( '--crosswalk-' + this.name + '-width', fitting + 'px' );
		this.grip.setAttribute( 'aria-valuenow', fitting );
	}

	save() {
		settings.set( this.name, [ +this.has( 'pin' ), +this.has( 'room' ), this.getWidth() ].join( ',' ) );
	}

	update() {
		const isOpen = this.isOpen || this.isPinned();
		this.element.classList.toggle( 'crosswalk-open', isOpen );
		// The page only moves over for a pane that is open.
		root.classList.toggle( 'crosswalk-' + this.name + '-open', isOpen );
		this.bar.setAttribute( 'aria-expanded', isOpen );
		this.element.querySelectorAll( '.crosswalk-switch' ).forEach( ( button ) => {
			button.setAttribute( 'aria-pressed', this.has( button.dataset.switch ) );
		} );
		this.grip.setAttribute( 'aria-valuenow', this.getWidth() );
	}

	watchGrip() {
		const grip = this.grip,
			isLeft = this.name === 'menu',
			stop = () => {
				if ( this.isSizing ) {
					this.isSizing = false;
					root.classList.remove( 'crosswalk-sizing' );
					this.save();
				}
			};

		grip.addEventListener( 'pointerdown', ( event ) => {
			this.isSizing = true;
			root.classList.add( 'crosswalk-sizing' );
			grip.setPointerCapture( event.pointerId );
			event.preventDefault();
			grip.focus();
		} );
		grip.addEventListener( 'pointermove', ( event ) => {
			if ( this.isSizing ) {
				this.setWidth( isLeft ? event.clientX : root.clientWidth - event.clientX );
			}
		} );
		grip.addEventListener( 'pointerup', stop );
		grip.addEventListener( 'pointercancel', stop );
		grip.addEventListener( 'dblclick', () => {
			this.setWidth( WIDTH );
			this.save();
		} );
		grip.addEventListener( 'keydown', ( event ) => {
			if ( event.key === 'ArrowLeft' || event.key === 'ArrowRight' ) {
				event.preventDefault();
				this.setWidth( this.getWidth() + ( ( event.key === 'ArrowRight' ) === isLeft ? 20 : -20 ) );
				this.save();
			}
		} );
	}
}

document.querySelectorAll( '.crosswalk-pane' ).forEach( ( element ) => {
	panes[ element.dataset.pane ] = new Pane( element );
} );

const all = Object.values( panes );

// Browsers also report movement when the page shifts under a mouse that is at rest.
document.addEventListener( 'pointermove', ( event ) => {
	const mouse = event.screenX + ',' + event.screenY;
	if ( event.pointerType === 'touch' || mouse === lastMouse ) {
		return;
	}
	lastMouse = mouse;
	all.forEach( ( pane ) => pane.want( pane.element.contains( event.target ) ) );
} );

document.addEventListener( 'pointerdown', ( event ) => {
	if ( event.pointerType === 'touch' ) {
		all.forEach( ( pane ) => {
			if ( pane.isOpen && !pane.element.contains( event.target ) && !pane.isBusy() ) {
				pane.setOpen( false );
			}
		} );
	}
} );

document.addEventListener( 'keydown', ( event ) => {
	if ( event.key === '/' && panes.menu && !event.ctrlKey && !event.metaKey && !event.altKey &&
		!isEditable( document.activeElement )
	) {
		event.preventDefault();
		panes.menu.setOpen( true );
		panes.menu.element.querySelector( '.crosswalk-find input' ).focus();
	} else if ( event.key === 'Escape' && !event.defaultPrevented ) {
		all.filter( ( pane ) => pane.isOpen && !pane.isBusy() ).forEach( ( pane ) => {
			const hadFocus = pane.element.contains( document.activeElement );
			pane.setOpen( false );
			if ( hadFocus && !pane.isPinned() ) {
				pane.bar.focus();
			}
		} );
	}
} );

/* The panes start where the wiki header ends: on small screens that changes with scrolling. */
const header = document.querySelector( '#mw-navigation' );

function place() {
	root.style.setProperty( '--crosswalk-panes-top',
		Math.max( 0, header.getBoundingClientRect().bottom ) + 'px' );
}

if ( header ) {
	new ResizeObserver( place ).observe( header );
	window.addEventListener( 'scroll', place, { passive: true } );
	window.addEventListener( 'resize', place );
	place();
}
const updateAll = () => all.forEach( ( pane ) => pane.update() );
narrow.addEventListener( 'change', updateAll );
root.addEventListener( 'crosswalk-settings', updateAll );
