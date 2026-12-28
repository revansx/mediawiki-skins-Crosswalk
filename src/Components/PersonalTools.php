<?php

namespace Skins\Crosswalk\Components;

/**
 * For page parts that show items of the wiki's own user menu.
 *
 * @license GPL-3.0-or-later
 */
trait PersonalTools {

	/** @var string[] The notification icons of Extension:Echo, which are in the Page Menu */
	private static array $notifications = [ 'notifications-alert', 'notifications-notice' ];

	private function makeItem( string $key, array $item, array $options = [] ): string {
		$class = $item['links'][0]['class'] ?? null;
		if ( is_array( $class ) ) {
			$item['links'][0]['class'] = implode( ' ', $class );
		}

		return $this->getSkinTemplate()->makeListItem( $key, $item, $options );
	}
}
