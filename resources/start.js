function ( defaultMode ) {
	var root = document.documentElement,
		cookie = document.cookie.match( /(?:^|; )crosswalk=([^;]*)/ ),
		values = new URLSearchParams( cookie ? decodeURIComponent( cookie[ 1 ] ) : '' ),
		pick = function ( name, allowed, standard ) {
			var value = values.get( name );
			return allowed.test( value ) ? value : standard;
		};
	root.dataset.crosswalkMode = pick( 'mode', /^(dark|light|auto)$/, defaultMode );
	if ( location.search.indexOf( 'crosswalk-by=' ) < 0 ) {
		root.dataset.crosswalkBy = pick( 'by', /^(site|tool)$/, 'site' );
	}
	[ 'menu', 'comments' ].forEach( function ( name ) {
		var parts = pick( name, /^[01],[01],([3-8]\d\d|2[89]\d|900)$/, '0,0,480' ).split( ',' );
		root.setAttribute( 'data-crosswalk-' + name,
			( parts[ 0 ] === '1' ? 'pin ' : '' ) + ( parts[ 1 ] === '1' ? 'room' : '' ) );
		root.style.setProperty( '--crosswalk-' + name + '-width', parts[ 2 ] + 'px' );
	} );
}
