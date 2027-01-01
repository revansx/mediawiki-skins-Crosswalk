/**
 * The checkboxes in Special:Preferences for the icons of the skin. A choice counts at once, without
 * "Save", and on every wiki of the server.
 */
const settings = require( './settings.js' ),
	root = document.documentElement,
	boxes = document.querySelectorAll( '.crosswalk-icon-choices input' ),
	getHidden = () => ( root.dataset.crosswalkHide || '' ).split( ' ' ).filter( Boolean ),
	show = () => boxes.forEach( ( box ) => {
		box.checked = !getHidden().includes( box.dataset.crosswalkIcon );
	} );

if ( boxes.length ) {
	boxes.forEach( ( box ) => {
		const name = box.dataset.crosswalkIcon;
		box.disabled = false;
		box.addEventListener( 'change', () => {
			const others = getHidden().filter( ( hidden ) => hidden !== name );
			root.dataset.crosswalkHide = ( box.checked ? others : [ ...others, name ] ).join( ' ' );
			settings.set( name, box.checked ? 'show' : 'hide' );
		} );
	} );
	root.addEventListener( 'crosswalk-settings', show );
	show();
}
