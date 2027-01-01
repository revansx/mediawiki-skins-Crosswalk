/**
 * Writing a long text loads no page. While someone is typing, this tells the wiki that the person is
 * there, so that neither the login nor the System Use Notification runs out.
 */
const INTERVAL = 5 * 60 * 1000;
let last = Date.now();

if ( mw.config.get( 'wgCrosswalkKeepActive' ) ) {
	document.addEventListener( 'keydown', () => {
		if ( Date.now() - last > INTERVAL ) {
			last = Date.now();
			fetch( mw.util.getUrl( 'Special:BlankPage', { 'crosswalk-active': 1 } ), { redirect: 'manual' } )
				.catch( () => {} );
		}
	}, { capture: true, passive: true } );
}
