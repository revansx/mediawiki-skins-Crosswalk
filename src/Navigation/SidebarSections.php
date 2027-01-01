<?php

namespace Skins\Crosswalk\Navigation;

use MediaWiki\Context\IContextSource;
use MediaWiki\Parser\Sanitizer;
use MediaWiki\Title\Title;
use MessageCache;

/**
 * Puts the links of a menu in MediaWiki:Sidebar in sections. MediaWiki itself has one level of links
 * and takes "***" for "**", so the levels are read from the page again.
 *
 * A section starts with a "**" line that has "***" lines below it, or with one that is the name of a
 * corporation, region or office, or in $wgCrosswalkExtraMenuSections, and has other "**" lines after it.
 *
 * @license GPL-3.0-or-later
 */
class SidebarSections {

	/** @var array<string,string[]>|null The lines of each menu */
	private ?array $lines = null;

	/**
	 * @param IContextSource $context
	 * @param MessageCache $messageCache
	 * @param string[] $headingNames
	 */
	public function __construct(
		private readonly IContextSource $context,
		private readonly MessageCache $messageCache,
		private readonly array $headingNames
	) {
	}

	/**
	 * @param string $menu Name of the menu, as on the page
	 * @param array[] $items Its links, from MediaWiki
	 * @return array[] Sections with 'name' (null for the links before any section), 'link' (an item,
	 *  or null if the name is only a word) and 'items'
	 */
	public function getSections( string $menu, array $items ): array {
		return self::split( $this->getEntries( $menu, $items ), $this->headingNames );
	}

	/**
	 * @param array[] $entries Level (2 or 3), text, and a link of any kind or null
	 * @param string[] $headingNames In lower case
	 * @return array[] As in getSections()
	 */
	public static function split( array $entries, array $headingNames ): array {
		$isHeadingName = static fn ( $text ) => in_array( mb_strtolower( trim( $text ) ), $headingNames, true );
		$top = [ 'name' => null, 'link' => null, 'items' => [] ];
		$sections = [];
		$current = null;

		foreach ( $entries as $i => [ $level, $text, $item ] ) {
			$next = $entries[$i + 1] ?? null;
			$isNamed = $level === 2 && $isHeadingName( $text );

			if ( $level === 2 && $next && ( $next[0] === 3 ||
				( $isNamed && $next[2] !== null && !$isHeadingName( $next[1] ) ) )
			) {
				$sections[] = [ 'name' => $text, 'link' => $item, 'items' => [], 'isNamed' => $isNamed ];
				$current = array_key_last( $sections );
			} elseif ( $item === null ) {
				// Only a word, with nothing below it. MediaWiki leaves it out too.
				continue;
			} elseif ( $current !== null && ( $level === 3 || $sections[$current]['isNamed'] ) ) {
				$sections[$current]['items'][] = $item;
			} else {
				$current = null;
				$top['items'][] = $item;
			}
		}

		return $top['items'] === [] ? $sections : [ $top, ...$sections ];
	}

	/**
	 * @return array[] Level (2 or 3), text, and the item or null
	 */
	private function getEntries( string $menu, array $items ): array {
		$items = array_values( $items );
		$entries = [];

		foreach ( $this->getLines( $menu ) as $line ) {
			$level = str_starts_with( $line, '***' ) ? 3 : 2;
			$line = trim( $this->messageCache->transform( trim( $line, '* ' ), false, null, Title::newMainPage() ) );
			$parts = array_map( 'trim', explode( '|', $line, 2 ) );

			if ( count( $parts ) === 1 ) {
				$entries[] = [ $level, $this->getText( $line ), null ];
				continue;
			}

			// The same ID as in Skin::addToSidebarPlain. MediaWiki leaves some lines out.
			$id = Sanitizer::escapeIdForAttribute( 'n-' . strtr( $parts[1], ' ', '-' ) );
			foreach ( $items as $key => $item ) {
				if ( ( $item['id'] ?? '' ) === $id ) {
					$entries[] = [ $level, (string)( $item['text'] ?? '' ), $item ];
					unset( $items[$key] );
					break;
				}
			}
		}

		// Links that are not from the page, or all of them if the page has nothing special
		foreach ( $items as $item ) {
			$entries[] = [ 2, (string)( $item['text'] ?? '' ), $item ];
		}

		return $entries;
	}

	/**
	 * @return string[] The lines below a menu, or none if MediaWiki's own list has everything that counts
	 */
	private function getLines( string $menu ): array {
		if ( $this->lines === null ) {
			$this->lines = [];
			$name = '';
			foreach ( explode( "\n", $this->context->msg( 'sidebar' )->inContentLanguage()->plain() ) as $line ) {
				$line = rtrim( $line );
				if ( str_starts_with( $line, '**' ) ) {
					$this->lines[$name][] = $line;
				} elseif ( str_starts_with( $line, '*' ) ) {
					$name = trim( $line, '* ' );
				}
			}
		}

		$lines = $this->lines[$menu] ?? [];
		foreach ( $lines as $line ) {
			if ( str_starts_with( $line, '***' ) || !str_contains( $line, '|' ) ) {
				return $lines;
			}
		}

		return [];
	}

	/**
	 * As in MediaWiki:Sidebar, a word can be the name of an interface message.
	 */
	private function getText( string $text ): string {
		$message = $this->context->msg( $text );

		return $text !== '' && $message->exists() ? $message->text() : $text;
	}
}
