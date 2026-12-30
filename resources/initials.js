/**
 * A person's initials. src/Initials.php does the same on the server and explains the rules.
 */
const SUFFIX = /^(jr|sr|ii|iii|iv|ph\.?d|m\.?d|esq|p\.?e)\.?$/iu;

function getLetter( word ) {
	const match = word.match( /[\p{L}\p{N}]/u );
	return match ? match[ 0 ] : '';
}

function getWords( text ) {
	return text.split( /[\s_]+/ ).filter( ( word ) => getLetter( word ) && !SUFFIX.test( word ) );
}

/**
 * @param {string} name
 * @return {string}
 */
module.exports = function ( name ) {
	const parts = name.replace( /\([^)]*\)?|\[[^\]]*\]?/g, ' ' ).split( ',' ).map( getWords )
			.filter( ( words ) => words.length ),
		// "Last, First"
		words = parts.length > 1 ? parts[ 1 ].concat( parts[ 0 ] ) : parts[ 0 ] || [];

	return ( getLetter( words[ 0 ] || name ) +
		( words.length > 1 ? getLetter( words[ words.length - 1 ] ) : '' ) ).toUpperCase();
};
