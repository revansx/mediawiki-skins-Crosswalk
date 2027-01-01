/**
 * Printing a page with the tabs of Extension:HeaderTabs. print.less shows all of them or only the
 * selected one, by $wgCrosswalkPrintAllTabs. On paper each has its name above it.
 */
const root = document.documentElement;

window.addEventListener( 'beforeprint', () => {
	document.querySelectorAll( '#headertabs .oo-ui-tabPanelLayout' ).forEach( ( panel ) => {
		const tab = document.getElementById( panel.getAttribute( 'aria-labelledby' ) );
		if ( tab ) {
			panel.dataset.crosswalkTab = tab.textContent.trim();
			panel.closest( '#headertabs' ).classList.add( 'crosswalk-tabs-named' );
		}
	} );
} );

// HeaderTabs has its own window.print(), for "Printable version". It rebuilds the page with every tab
// and loads it again afterwards. start.js has kept the browser's own.
if ( root.crosswalkPrint && document.getElementById( 'headertabs' ) ) {
	mw.loader.using( 'ext.headertabs' ).then( () => {
		window.print = root.crosswalkPrint;
	} );
}
