<?php

namespace Skins\Crosswalk\Navigation;

/**
 * Splits the text of a menu page into groups of lines. The format is that of MediaWiki:Sidebar,
 * with an optional third part on each line: "page|label|category", and with "***" lines below a "**"
 * line, which is then their heading and can be only a word.
 *
 * @license GPL-3.0-or-later
 */
class MenuReader {

	/**
	 * A line that cannot be read is left out; the rest of the menu still works.
	 *
	 * @param string $text
	 * @return array[] Each with "name" and "lines"; each line with "level" (2 or 3), "target",
	 *  "label" and "category". The target of a word is empty.
	 */
	public static function read( string $text ): array {
		$groups = [];

		foreach ( preg_split( '/\r?\n/', $text ) as $line ) {
			if ( !preg_match( '/^(\*+)\s*(.*?)\s*$/', $line, $match ) || $match[2] === '' ) {
				continue;
			}

			if ( $match[1] === '*' ) {
				$groups[] = [ 'name' => $match[2], 'lines' => [] ];
				continue;
			}

			$parts = array_map( 'trim', explode( '|', $match[2], 3 ) );
			$level = $match[1] === '**' ? 2 : 3;

			if ( $groups !== [] && $level === 2 && count( $parts ) === 1 ) {
				$groups[ count( $groups ) - 1 ]['lines'][] =
					[ 'level' => $level, 'target' => '', 'label' => $parts[0], 'category' => '' ];
			} elseif ( $groups !== [] && ( $parts[1] ?? '' ) !== '' && $parts[0] !== '' ) {
				$groups[ count( $groups ) - 1 ]['lines'][] = [
					'level' => $level,
					'target' => $parts[0],
					'label' => $parts[1],
					'category' => $parts[2] ?? ''
				];
			}
		}

		return $groups;
	}
}
