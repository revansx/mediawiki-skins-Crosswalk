/**
 * Initials beside each comment on a talk page of Extension:Flow, as in Page Comments.
 */
const getInitials = require( './initials.js' ),
	component = document.querySelector( '.flow-component' );

function addInitials( post ) {
	const name = post.querySelector( ':scope > .flow-author .mw-userlink' ) ||
			post.querySelector( ':scope > .flow-author' ),
		initials = document.createElement( 'span' );

	post.dataset.crosswalk = '1';
	if ( name ) {
		initials.className = 'crosswalk-initials';
		initials.setAttribute( 'aria-hidden', 'true' );
		initials.textContent = getInitials( name.textContent.trim() );
		post.prepend( initials );
	}
}

function tidy() {
	component.querySelectorAll( '.flow-post-main:not( [data-crosswalk] )' ).forEach( addInitials );
}

if ( component ) {
	new MutationObserver( tidy ).observe( component, { childList: true, subtree: true } );
	tidy();
}
