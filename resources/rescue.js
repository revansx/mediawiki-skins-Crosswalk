/* In the page itself, so it works when the scripts do not arrive: asks again for scripts that got
   lost, which MediaWiki never does, and says so in Page Comments if they still do not come. */
function () {
	var TRIES = 4,
		PATIENCE = 20,
		SKIN = 'skins.crosswalk',
		COMMENTS = 'ext.CommentStreams',
		// What CommentStreams asks for only when it runs, see its CommentStreams.js
		PARTS = [ 'oojs-ui-core', 'oojs-ui-widgets', 'oojs-ui-windows', 'oojs-ui.styles.icons-alerts',
			'oojs-ui.styles.icons-content', 'oojs-ui.styles.icons-editing-core',
			'oojs-ui.styles.icons-interactions', 'oojs-ui.styles.icons-moderation', 'oojs-ui.styles.icons-movement' ],
		BASE = [ 'jquery', 'mediawiki.base' ],
		isStarting = false,
		tries = 0,
		seconds = 0,
		nextTry = 0,
		stuck = 0,
		hasRepeated = false,
		timer;

	/* The first script of all. A page is not complete before it has come or failed. */
	function start() {
		var old = document.querySelector( 'script[src*="modules=startup"]' ),
			script = document.createElement( 'script' );
		if ( old ) {
			isStarting = true;
			nextTry = seconds + 2 * ++tries;
			script.src = old.src;
			script.onload = script.onerror = function () {
				isStarting = false;
			};
			document.head.appendChild( script );
		}
	}

	function getState( name ) {
		return mw.loader.getState( name );
	}

	/* All modules that the given ones need, and themselves, each after those it needs */
	function collect( names, all ) {
		names.forEach( function ( name ) {
			var module = mw.loader.moduleRegistry[ name ];
			if ( module && all.indexOf( name ) < 0 ) {
				collect( module.dependencies || [], all );
				if ( all.indexOf( name ) < 0 ) {
					all.push( name );
				}
			}
		} );
		return all;
	}

	function isWaiting() {
		return Array.prototype.some.call( document.querySelectorAll( 'script[src*="load.php"]' ), function ( script ) {
			return !/[?&]modules=startup\b/.test( script.src );
		} );
	}

	function ask( names ) {
		names.forEach( function ( name ) {
			var states = {};
			// One that has arrived only waited for another.
			states[ name ] = mw.loader.moduleRegistry[ name ].script === undefined ? 'registered' : 'loaded';
			mw.loader.state( states );
		} );
		mw.loader.load( names );
	}

	function check() {
		var stream = document.querySelector( '#crosswalk-comments [data-id="skin-comments"]' ),
			isEmpty = stream && !stream.children.length,
			wanted, failed;

		seconds++;
		// A slow connection is no failure, for a while.
		if ( isEmpty && seconds >= ( isWaiting() ? 3 * PATIENCE : PATIENCE ) ) {
			tell( stream );
		}
		if ( !window.mw || !mw.loader || !mw.loader.moduleRegistry || !mw.loader.moduleRegistry[ SKIN ] ) {
			if ( !window.mw && document.readyState === 'complete' && !isStarting &&
				tries < TRIES && seconds >= nextTry
			) {
				start();
			}
			return;
		}

		wanted = collect( BASE.concat( SKIN, stream ? [ COMMENTS ].concat( PARTS ) : [] ), [] );
		failed = wanted.filter( function ( name ) {
			return getState( name ) === 'error';
		} );

		// An answer that was no script leaves its modules "loading" forever.
		stuck = !failed.length && !isWaiting() && wanted.some( function ( name ) {
			return getState( name ) === 'loading';
		} ) ? stuck + 1 : 0;
		if ( stuck > 4 ) {
			stuck = 0;
			failed = wanted.filter( function ( name ) {
				return getState( name ) === 'loading';
			} );
		}

		if ( failed.length ) {
			if ( tries < TRIES && seconds >= nextTry ) {
				nextTry = seconds + 2 * ++tries;
				ask( failed );
			} else if ( tries >= TRIES && seconds > nextTry + 2 ) {
				if ( isEmpty ) {
					tell( stream );
				}
				clearInterval( timer );
			}
		} else if ( document.readyState !== 'loading' && wanted.every( function ( name ) {
			return getState( name ) === 'ready';
		} ) ) {
			// CommentStreams gave up when one of its parts failed. Now that all are here, it can start.
			if ( isEmpty && tries && !hasRepeated ) {
				hasRepeated = true;
				ask( [ COMMENTS ] );
			} else if ( !isEmpty || seconds > PATIENCE + 10 ) {
				clearInterval( timer );
			}
		}
	}

	function tell( stream ) {
		var status = stream.parentNode.querySelector( '.crosswalk-status' ),
			missing = window.mw && mw.loader && mw.loader.moduleRegistry ?
				collect( [ SKIN, COMMENTS ].concat( PARTS ), [] ).filter( function ( name ) {
					return getState( name ) !== 'ready';
				} ) : [ 'startup' ];

		if ( status && !status.classList.contains( 'crosswalk-failed' ) ) {
			status.classList.add( 'crosswalk-failed' );
			status.querySelector( 'button' ).addEventListener( 'click', function () {
				location.reload();
			} );
			// For whoever has to find out why
			status.querySelector( 'small' ).textContent = missing.slice( 0, 3 ).map( function ( name ) {
				return name + ( window.mw && mw.loader && name !== 'startup' ? ': ' + getState( name ) : '' );
			} ).join( ', ' );
		}
	}

	timer = setInterval( check, 1000 );
}
