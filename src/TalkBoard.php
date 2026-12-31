<?php

namespace Skins\Crosswalk;

use Flow\Container;
use MediaWiki\Registration\ExtensionRegistry;
use MediaWiki\Title\Title;

/**
 * The description of a talk page with Extension:Flow (StructuredDiscussions), as part of the HTML of
 * the page. The skin shows it in the right pane. Flow finds its parts by their class names wherever
 * they are, so they keep working there.
 *
 * @license GPL-3.0-or-later
 */
class TalkBoard {

	private const START = '/<div\b[^>]*\bclass="[^"]*\bflow-board-header(?:\s[^"]*)?"[^>]*>/';

	/**
	 * @param string $html The page
	 * @return string[]|null The description, and the page without it. Null if there is none.
	 */
	public static function split( string $html ): ?array {
		if ( !str_contains( $html, 'flow-board-header' ) ||
			!preg_match( self::START, $html, $match, PREG_OFFSET_CAPTURE )
		) {
			return null;
		}

		$start = $match[0][1];
		$depth = 0;

		preg_match_all( '#<(/?)div\b[^>]*>#', $html, $tags, PREG_SET_ORDER | PREG_OFFSET_CAPTURE, $start );
		foreach ( $tags as [ $tag, $slash ] ) {
			$depth += $slash[0] === '' ? 1 : -1;
			if ( $depth === 0 ) {
				$end = $tag[1] + strlen( $tag[0] );
				return [ substr( $html, $start, $end - $start ), substr( $html, 0, $start ) . substr( $html, $end ) ];
			}
		}

		return null;
	}

	/**
	 * The talk page that a single topic belongs to. Null if the page is not a topic.
	 */
	public static function getBoardOfTopic( Title $title ): ?Title {
		if ( !ExtensionRegistry::getInstance()->isLoaded( 'Flow' ) || !$title->inNamespace( NS_TOPIC ) ) {
			return null;
		}

		try {
			return Container::get( 'factory.loader.workflow' )
				->createWorkflowLoader( $title )->getWorkflow()->getOwnerTitle();
		} catch ( \Exception $e ) {
			// There is no such topic.
			return null;
		}
	}
}
