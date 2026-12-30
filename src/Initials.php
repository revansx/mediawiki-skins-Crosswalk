<?php

namespace Skins\Crosswalk;

/**
 * A person's initials. resources/initials.js does the same in the browser.
 *
 * @license GPL-3.0-or-later
 */
class Initials {

	/** Words that belong to a name but are not the last name */
	private const SUFFIX = '/^(jr|sr|ii|iii|iv|ph\.?d|m\.?d|esq|p\.?e)\.?$/iu';

	/**
	 * First letters of the first and last names: "AL" for "Ada K. Lovelace", and also for
	 * "Lovelace, Ada K. (AB-12)" and "Ada Lovelace, PhD".
	 */
	public static function of( string $name ): string {
		// Organizations and notes in brackets are not part of the name.
		$plain = preg_replace( '/\([^)]*\)?|\[[^\]]*\]?/u', ' ', $name ) ?? $name;
		$parts = array_values( array_filter( array_map( [ self::class, 'getWords' ], explode( ',', $plain ) ) ) );
		// "Last, First"
		$words = isset( $parts[1] ) ? array_merge( $parts[1], $parts[0] ) : $parts[0] ?? [];

		$first = self::getLetter( $words[0] ?? $name );
		$last = count( $words ) > 1 ? self::getLetter( end( $words ) ) : '';

		return mb_strtoupper( $first . $last );
	}

	/**
	 * @return string[] Words with a letter or digit in them, without suffixes
	 */
	private static function getWords( string $text ): array {
		return array_values( array_filter(
			preg_split( '/[\s_]+/u', $text, -1, PREG_SPLIT_NO_EMPTY ) ?: [],
			static fn ( string $word ) => self::getLetter( $word ) !== '' && !preg_match( self::SUFFIX, $word )
		) );
	}

	private static function getLetter( string $word ): string {
		return preg_match( '/[\p{L}\p{N}]/u', $word, $match ) ? $match[0] : '';
	}
}
