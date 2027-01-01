/**
 * The search field of the Page Menu, the unread count on its bar, and typing in the drop-downs.
 */
const LIMIT = 12,
	pane = document.querySelector( '.crosswalk-pane-menu' ),
	input = pane.querySelector( '.crosswalk-find input' ),
	list = pane.querySelector( '#crosswalk-found' );

let chosen = 0;

/* ---------- The process that the reader comes from ---------- */

// Another wiki of the family sent the reader to the same page here. If this page has no process of its
// own, mostly because it does not exist, the way back to the process stays in the top bar.
const from = document.documentElement.dataset.crosswalkFrom,
	selection = document.querySelector( '.crosswalk-selection' ),
	origin = from && selection && !selection.querySelector( 'a' ) &&
		Array.from( document.querySelectorAll( '.crosswalk-topbar [data-process]' ) )
			.find( ( link ) => link.dataset.process === from );

if ( origin ) {
	const link = document.createElement( 'a' );
	link.href = origin.href;
	link.textContent = origin.textContent;
	selection.querySelector( 'span' ).replaceWith( link );
	document.querySelectorAll( '.crosswalk-topbar [data-landing="same"]:not( [aria-current] )' ).forEach( ( site ) => {
		site.hash = '#crosswalk-process=' + from;
	} );
}

/* ---------- What can be found: sites, processes, and every other link of the two menus ---------- */

const sites = Array.from( document.querySelectorAll( '.crosswalk-topbar [data-site]' ), ( link ) => ( {
		short: link.dataset.short,
		pattern: link.dataset.pattern,
		landing: link.dataset.landing ? link.href : '',
		isCurrent: link.hasAttribute( 'aria-current' ),
		words: ( link.textContent + ' ' + link.dataset.site ).toLowerCase().split( /[\s-]+/ )
			.concat( link.dataset.site.toLowerCase() )
	} ) ),
	processes = Array.from( document.querySelectorAll( '.crosswalk-topbar [data-process]' ), ( link ) => ( {
		label: link.textContent,
		page: link.dataset.process,
		url: link.href,
		text: ( link.textContent + ' ' + link.dataset.process.replace( /_/g, ' ' ) + ' ' +
			link.parentNode.getAttribute( 'aria-label' ) ).toLowerCase()
	} ) ),
	processUrls = new Set( processes.map( ( process ) => process.url ) ),
	links = Array.from( pane.querySelectorAll( 'details a' ), ( link ) => ( {
		label: link.firstChild.textContent,
		url: link.href,
		isExternal: link.target === '_blank',
		text: ( link.firstChild.textContent + ' ' +
			( link.closest( '[role="group"]' )?.getAttribute( 'aria-label' ) || '' ) + ' ' +
			link.closest( 'details' ).querySelector( 'summary' ).textContent ).toLowerCase()
	} ) ).filter( ( link, index, whole ) => !processUrls.has( link.url ) &&
		whole.findIndex( ( other ) => other.url === link.url && other.label === link.label ) === index );

/** @return {Object[]} The items that have all the words, best first */
function match( items, words ) {
	const rank = ( item ) => item.label.toLowerCase().startsWith( words[ 0 ] ) ? 0 : 1;
	return items.filter( ( item ) => words.every( ( word ) => item.text.includes( word ) ) )
		.sort( ( a, b ) => rank( a ) - rank( b ) );
}

function getProcessesAt( site, words ) {
	return match( processes, words ).map( ( process ) => ( {
		label: process.label,
		note: mw.msg( 'crosswalk-find-at', site.short ),
		url: site.isCurrent ? process.url : site.pattern.replace( '$1', () => process.page )
	} ) );
}

/** Some of the words may name a site, as in "abc schedule". */
function findAtSite( words ) {
	const named = sites.find( ( site ) => words.includes( site.short.toLowerCase() ) ),
		count = ( site ) => words.filter( ( word ) => site.words.includes( word ) ).length,
		site = named || sites.reduce( ( best, one ) => count( one ) > count( best ) ? one : best );

	if ( !count( site ) ) {
		return { isNamed: false, results: [] };
	}

	const rest = words.filter( ( word ) => !site.words.includes( word ) );
	return {
		isNamed: !!named,
		results: ( rest.length ? [] : [ {
			label: mw.msg( 'crosswalk-find-all', site.short ),
			note: '',
			url: site.landing || site.pattern.replace( '$1', '' )
		} ] ).concat( getProcessesAt( site, rest ) )
	};
}

function find( text ) {
	const words = text.toLowerCase().split( /\s+/ ).filter( Boolean );

	if ( !words.length ) {
		return [];
	}

	const here = getProcessesAt( sites.find( ( site ) => site.isCurrent ), words ),
		there = findAtSite( words ),
		topics = match( getTopics(), words ).map( ( topic ) => ( {
			label: topic.label,
			note: mw.msg( 'crosswalk-topics' ),
			url: topic.url,
			link: topic.link
		} ) ),
		others = topics.concat( match( links, words ).map( ( link ) => ( {
			label: link.label,
			note: link.isExternal ? '↗' : '',
			url: link.url,
			isExternal: link.isExternal
		} ) ) );

	// A site's short name is meant as the site. Other words more likely belong to a process or page.
	return ( there.isNamed ? there.results.concat( here, others ) : here.concat( others, there.results ) )
		.slice( 0, LIMIT );
}

/** The topics of a talk page come and go, so topics.js has them in the menu. */
function getTopics() {
	return Array.from( pane.querySelectorAll( '.crosswalk-topics li a' ), ( link ) => ( {
		label: link.firstChild.textContent,
		url: link.href,
		text: link.firstChild.textContent.toLowerCase(),
		link
	} ) );
}

function choose( index ) {
	const options = list.querySelectorAll( 'a' );
	chosen = Math.max( 0, Math.min( index, options.length - 1 ) );
	options.forEach( ( option, number ) => option.setAttribute( 'aria-selected', number === chosen ) );
	if ( options[ chosen ] ) {
		input.setAttribute( 'aria-activedescendant', options[ chosen ].id );
		options[ chosen ].scrollIntoView( { block: 'nearest' } );
	} else {
		input.removeAttribute( 'aria-activedescendant' );
	}
}

function show() {
	const results = find( input.value ),
		isSearching = input.value.trim() !== '';

	list.replaceChildren( ...results.map( ( result, index ) => {
		const link = document.createElement( 'a' ),
			label = document.createElement( 'span' ),
			note = document.createElement( 'span' );
		link.id = 'crosswalk-found-' + index;
		link.href = result.url;
		link.tabIndex = -1;
		link.setAttribute( 'role', 'option' );
		if ( result.isExternal ) {
			link.target = '_blank';
			link.rel = 'noopener';
		}
		if ( result.link ) {
			link.addEventListener( 'click', ( event ) => {
				if ( !event.ctrlKey && !event.metaKey && !event.shiftKey ) {
					event.preventDefault();
					input.value = '';
					show();
					result.link.click();
				}
			} );
		}
		label.textContent = result.label;
		note.textContent = result.note;
		link.append( label, note );
		return link;
	} ) );

	if ( isSearching && !results.length ) {
		list.textContent = mw.msg( 'crosswalk-find-none' );
	}
	list.hidden = !isSearching;
	input.setAttribute( 'aria-expanded', isSearching );
	choose( 0 );
}

input.addEventListener( 'input', show );
input.addEventListener( 'keydown', ( event ) => {
	const option = list.querySelectorAll( 'a' )[ chosen ];

	if ( event.key === 'ArrowDown' || event.key === 'ArrowUp' ) {
		event.preventDefault();
		choose( chosen + ( event.key === 'ArrowDown' ? 1 : -1 ) );
	} else if ( event.key === 'Enter' && option ) {
		event.preventDefault();
		option.click();
	} else if ( event.key === 'Escape' && input.value !== '' ) {
		// The first Escape clears the search, the next one closes the pane.
		event.preventDefault();
		input.value = '';
		show();
	}
} );

/* ---------- Unread notifications, kept current by Extension:Echo ---------- */

const icons = pane.querySelector( '.echo-icons' ),
	count = pane.querySelector( '.crosswalk-count' );

function countUnread() {
	const unread = Array.from(
		icons.querySelectorAll( '.mw-echo-notifications-badge:not( .mw-echo-notifications-badge-all-read )' )
	).reduce( ( sum, badge ) => sum + ( Number( badge.dataset.counterNum ) || 0 ), 0 );
	count.hidden = unread === 0;
	count.firstChild.textContent = unread;
}

if ( icons ) {
	new MutationObserver( countUnread ).observe( icons, {
		childList: true, subtree: true, attributes: true, attributeFilter: [ 'data-counter-num', 'class' ]
	} );
	countUnread();
}

/* ---------- Drop-downs: show the current choice, and jump to a name by typing it ---------- */

document.querySelectorAll( '.crosswalk-choose' ).forEach( ( dropdown ) => {
	const items = Array.from( dropdown.querySelectorAll( '.dropdown-item' ) );
	let typed = '',
		timer = null;

	dropdown.addEventListener( 'shown.bs.dropdown', () => {
		const current = dropdown.querySelector( '[aria-current]' );
		if ( current ) {
			current.scrollIntoView( { block: 'nearest' } );
		}
	} );
	dropdown.addEventListener( 'keydown', ( event ) => {
		if ( event.key.length !== 1 || event.ctrlKey || event.metaKey || event.altKey ||
			!dropdown.querySelector( '.dropdown-menu.show' ) || ( event.key === ' ' && typed === '' )
		) {
			return;
		}
		event.preventDefault();
		event.stopPropagation();
		clearTimeout( timer );
		timer = setTimeout( () => {
			typed = '';
		}, 800 );
		typed += event.key.toLowerCase();
		const match = items.find( ( item ) => item.textContent.toLowerCase().startsWith( typed ) );
		if ( match ) {
			match.focus();
		}
	} );
} );
