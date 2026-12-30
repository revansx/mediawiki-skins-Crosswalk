<?php

namespace Skins\Crosswalk;

/**
 * Finds the headers that Extension:HeaderFooter puts at the start of a page's text, below the
 * title, so that they can go above it like the head of a letter.
 *
 * @license GPL-3.0-or-later
 */
class Letterhead {

	/** A comment, a script or style with its content, or a tag. A tag can have ">" in an attribute. */
	private const TOKEN = '#<!--.*?-->|<(script|style)\b.*?</\1\s*>|<(/?)([a-z][a-z0-9:-]*)(?:[^>"\']|"[^"]*"|\'[^\']*\')*>#is';

	/** The box of the page's text, and right after its start the first header */
	private const START = '#(<div\b[^>]*\bclass="[^"]*\bmw-parser-output\b[^"]*"[^>]*>)\s*(?=<div class=([\'"])hf-(?:ns)?header\2)#i';

	/**
	 * @param string $html A page with its title and text
	 * @return array{string,string}|null The headers in a box like that of the text, and the page
	 *  without them. Null if there are none, or if the HTML is not as expected.
	 */
	public static function split( string $html ): ?array {
		if ( !preg_match( self::START, $html, $match, PREG_OFFSET_CAPTURE ) ) {
			return null;
		}

		$start = $end = $match[0][1] + strlen( $match[0][0] );
		while ( preg_match( '#\G\s*<div class=([\'"])hf-(?:ns)?header\1#i', $html, $next, 0, $end ) ) {
			$after = self::findEnd( $html, $end );
			if ( $after === null ) {
				return null;
			}
			$end = $after;
		}

		return [
			$match[1][0] . substr( $html, $start, $end - $start ) . '</div>',
			substr( $html, 0, $start ) . substr( $html, $end )
		];
	}

	/**
	 * @return int|null The position after the end of the first "div" from the offset on
	 */
	private static function findEnd( string $html, int $offset ): ?int {
		$depth = 0;
		while ( preg_match( self::TOKEN, $html, $match, PREG_OFFSET_CAPTURE, $offset ) ) {
			$offset = $match[0][1] + strlen( $match[0][0] );
			if ( strtolower( $match[3][0] ?? '' ) !== 'div' ) {
				continue;
			}
			$depth += $match[2][0] === '/' ? -1 : 1;
			if ( $depth === 0 ) {
				return $offset;
			}
		}

		return null;
	}
}
