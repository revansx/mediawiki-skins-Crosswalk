<?php

namespace Skins\Crosswalk\Components;

use MediaWiki\Html\Html;

/**
 * Line icons, drawn in the color of the text beside them.
 *
 * @license GPL-3.0-or-later
 */
class Icon {

	/** Shown for a menu heading without an icon of its own */
	public const DEFAULT = 'bookmark';

	private const PATHS = [
		'menu' => 'M3 6h18M3 12h18M3 18h18',
		'comments' => 'M4 5h16v11H11l-5 4v-4H4z',
		// Two speech bubbles, unlike the single one of Page Comments
		'talk' => 'M3 4h12v8.5H8.5l-3 3v-3H3zM18 8.5h3V17h-2.5v3l-3-3H10v-1.5',
		// A speech bubble with a plus
		'new-topic' => 'M4 4.5h16v12H11l-5 4v-4H4zM12 7.5v6M9 10.5h6',
		'bullhorn' => 'M4 10v4h3.5l9.5 4.5v-13L7.5 10zM7.5 10v4M8 14.3l1.2 5.2h2.6l-1-3.9M20 10.2v3.6',
		'help' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM9.4 9.6a2.6 2.6 0 1 1 3.8 2.3c-.9.5-1.2 1-1.2 1.9M12 16.6v.3',
		'star' => 'M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1.1 5.9-5.3-2.9-5.3 2.9 1.1-5.9-4.3-4.1 5.9-.8z',
		// A clock with an arrow that goes back
		'history' => 'M4 12a8 8 0 1 0 2.6-5.9L4 8.5M4 4v4.5h4.5M12 8v4.5l3 1.8',
		// Two arrows, so that it does not look like the history
		'refresh' => 'M20 11a8 8 0 0 0-14.5-3.5L4 9.5M4 4.5v5h5M4 13a8 8 0 0 0 14.5 3.5l1.5-2M20 19.5v-5h-5',
		'info' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM12 11v5.5M12 7.4v.3',
		'sliders' => 'M4 7h9M17 7h3M4 17h3M11 17h9M15 5v4M9 15v4',
		'sun' => 'M12 16.5a4.5 4.5 0 1 0 0-9 4.5 4.5 0 0 0 0 9zM12 2v2.5M12 19.5V22M4.9 4.9l1.8 1.8' .
			'M17.3 17.3l1.8 1.8M2 12h2.5M19.5 12H22M4.9 19.1l1.8-1.8M17.3 6.7l1.8-1.8',
		'moon' => 'M20 14.5A8.5 8.5 0 0 1 9.5 4a8.5 8.5 0 1 0 10.5 10.5z',
		'contrast' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM12 3v18M12 7.5h7M12 12h9M12 16.5h7',
		'frame' => 'M4 5h16v14H4zM4 9.5h16M9 9.5V19',
		'pin' => 'M8 3.5h8M9.5 3.5v6.5L6 14.5h12L14.5 10V3.5M12 14.5V21',
		// The page moves away from a pane at the left. Mirrored for a pane at the right.
		'room' => 'M3.5 5h17v14h-17zM9 5v14M12 12h5.5M15 9.5l2.5 2.5-2.5 2.5',
		// Filled by the style sheet, and turned to point down when open
		'triangle' => 'M9 6l7 6-7 6z',
		'bookmark' => 'M7 4h10v16l-5-4-5 4z',
		'equipment' => 'M7 7h10v10H7zM10 3v4M14 3v4M10 17v4M14 17v4M3 10h4M3 14h4M17 10h4M17 14h4',
		'shield' => 'M12 3l8 3v6c0 4.5-3.3 7.7-8 9-4.7-1.3-8-4.5-8-9V6zM8.5 12l2.5 2.5 4.5-5',
		'calendar' => 'M4 5h16v15H4zM4 10h16M8 3v4M16 3v4',
		'document' => 'M6 3h8l5 5v13H6zM14 3v5h5M9 13h7M9 17h7',
		'people' => 'M9 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7zM2.5 20c0-3.5 3-6 6.5-6s6.5 2.5 6.5 6' .
			'M16 4.5a3.5 3.5 0 0 1 0 6M18 14.5c2.2.8 3.5 2.9 3.5 5.5',
		'map' => 'M12 21c4.5-4.5 7-8 7-11.5a7 7 0 0 0-14 0C5 13 7.5 16.5 12 21z' .
			'M12 12a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5z',
		'news' => 'M4 5h13v14H6a2 2 0 0 1-2-2zM17 9h3v8a2 2 0 0 1-2 2M7.5 9h6M7.5 13h6',
		'wrench' => 'M14.5 6.5a4 4 0 0 1 5-1l-2.5 2.5 1 2 2 0 1.5-1.5a4 4 0 0 1-5.5 4.5L8.5 20.5a2 2 0 0 1' .
			'-3-3L13 10a4 4 0 0 1 1.5-3.5z',
		'book' => 'M12 6c-2-1.5-5-2-9-2v14c4 0 7 .5 9 2 2-1.5 5-2 9-2V4c-4 0-7 .5-9 2zM12 6v14',
		'factory' => 'M4 20V9l5 3V9l5 3V4h5v16zM8 16h2M13 16h2',
		'briefcase' => 'M4 8h16v11H4zM9 8V5h6v3M4 13h16',
		'globe' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18',
		'link' => 'M10 14l4-4M8 11l-2.5 2.5a3.5 3.5 0 0 0 5 5L13 16M16 13l2.5-2.5a3.5 3.5 0 0 0-5-5L11 8'
	];

	public static function getHtml( string $name ): string {
		return Html::rawElement(
			'svg',
			[ 'class' => 'crosswalk-icon', 'viewBox' => '0 0 24 24', 'aria-hidden' => 'true' ],
			Html::rawElement( 'path', [ 'd' => self::PATHS[$name] ?? self::PATHS[self::DEFAULT] ] )
		);
	}
}
