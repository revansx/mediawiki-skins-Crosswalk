<?php

namespace Skins\Crosswalk;

use MediaWiki\Extension\BootstrapComponents\BootstrapComponentsService;

/**
 * @license GPL-3.0-or-later
 */
class BootstrapProvider extends BootstrapComponentsService {

	/** @inheritDoc */
	public function skinProvidesBootstrapStyles( string $skin ): bool {
		return strtolower( $skin ) === 'crosswalk' || parent::skinProvidesBootstrapStyles( $skin );
	}
}
