/**
 * The display choices a person makes, kept in one browser cookie.
 *
 * This file and src/Settings.php are the only places that know how they are stored.
 */
const COOKIE = 'crosswalk',
	SECONDS = 365 * 24 * 60 * 60;

function read() {
	const match = document.cookie.match( /(?:^|; )crosswalk=([^;]*)/ );
	try {
		return new URLSearchParams( match ? decodeURIComponent( match[ 1 ] ) : '' );
	} catch ( error ) {
		// Damaged, so the next choice replaces it
		return new URLSearchParams();
	}
}

function write( values ) {
	document.cookie = COOKIE + '=' + encodeURIComponent( values.toString() ) +
		'; path=/; max-age=' + SECONDS + '; samesite=lax' +
		( location.protocol === 'https:' ? '; secure' : '' );
}

module.exports = {
	/**
	 * @param {string} name
	 * @return {string|null}
	 */
	get: ( name ) => read().get( name ),

	/**
	 * @param {string} name
	 * @param {string} value
	 */
	set: ( name, value ) => {
		const values = read();
		values.set( name, value );
		write( values );
	},

	/** Starts the cookie's time again. Some browsers keep one written by a script for only a week. */
	renew: () => {
		const values = read();
		if ( values.toString() ) {
			write( values );
		}
	}
};
