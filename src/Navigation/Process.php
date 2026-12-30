<?php

namespace Skins\Crosswalk\Navigation;

use MediaWiki\Title\Title;

/**
 * One process: its start page, which every wiki has under the same name, and the category of its pages.
 *
 * @license GPL-3.0-or-later
 */
class Process {

	public function __construct(
		public readonly Title $page,
		public readonly string $label,
		public readonly string $category,
		public readonly string $group
	) {
	}
}
