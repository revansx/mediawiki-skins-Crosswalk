function ( defaultMode, isSignedIn, defaultHidden ) {
	var root = document.documentElement;

	function apply( isFirst ) {
		var cookie = document.cookie.match( /(?:^|; )crosswalk=([^;]*)/ ),
			values;

		try {
			values = new URLSearchParams( cookie ? decodeURIComponent( cookie[ 1 ] ) : '' );
		} catch ( error ) {
			values = new URLSearchParams();
		}

		function pick( name, allowed, standard ) {
			var value = values.get( name );
			return allowed.test( value ) ? value : standard;
		}

		// Where cookies are turned off, choices last until the page is left.
		if ( !cookie && !isFirst ) {
			return;
		}

		root.dataset.crosswalkMode = isSignedIn ? pick( 'mode', /^(dark|light|mixed|auto)$/, defaultMode ) : defaultMode;
		root.style.setProperty( '--crosswalk-menu-scale',
			1 + ( isSignedIn ? pick( 'boost', /^(-[1-5]?5|-[1-6]0|[1-9]?[05]|100)$/, 0 ) : 0 ) / 100 );
		if ( location.search.indexOf( 'crosswalk-by=' ) < 0 ) {
			root.dataset.crosswalkBy = pick( 'by', /^(site|process)$/, 'site' );
		}
		root.dataset.crosswalkHide = [ 'report', 'help', 'watch', 'history', 'purge' ].filter( function ( name ) {
			var standard = defaultHidden.indexOf( name ) < 0 ? 'show' : 'hide';
			return ( isSignedIn ? pick( name, /^(show|hide)$/, standard ) : standard ) === 'hide';
		} ).join( ' ' );
		[ 'note', 'menunote' ].forEach( function ( name ) {
			root.setAttribute( 'data-crosswalk-' + name, pick( name, /^(open|closed)$/, 'open' ) );
		} );
		[ 'menu', 'comments' ].forEach( function ( name ) {
			var parts = pick( name, /^[01],[01],([3-8]\d\d|2[89]\d|900)$/, '0,0,480' ).split( ',' );
			root.setAttribute( 'data-crosswalk-' + name,
				( ( parts[ 0 ] === '1' ? 'pin ' : '' ) + ( parts[ 1 ] === '1' ? 'room' : '' ) ).trim() );
			root.style.setProperty( '--crosswalk-' + name + '-width', parts[ 2 ] + 'px' );
		} );
		root.dispatchEvent( new Event( 'crosswalk-settings' ) );
	}

	// The process that the reader comes from, sent along by another wiki. menu.js shows it. The history
	// keeps it when the page is loaded again.
	( function () {
		var sent = location.hash.match( /^#crosswalk-process=(.+)/ ),
			from = sent ? sent[ 1 ] : ( history.state || {} ).crosswalkFrom;

		if ( sent ) {
			history.replaceState( { crosswalkFrom: from }, '', location.pathname + location.search );
		}
		if ( from ) {
			root.dataset.crosswalkFrom = from;
		}
	}() );

	// Extensions can replace it. See tabs.js.
	root.crosswalkPrint = window.print;

	apply( true );
	// A choice made on another page or wiki shows on return to this one, also with the Back button.
	document.addEventListener( 'visibilitychange', function () {
		if ( !document.hidden ) {
			apply();
		}
	} );
	window.addEventListener( 'pageshow', function ( event ) {
		if ( event.persisted ) {
			apply();
		}
	} );
}
