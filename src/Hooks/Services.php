<?php

namespace Skins\Crosswalk\Hooks;

use MediaWiki\Extension\BootstrapComponents\BootstrapComponentsService;
use MediaWiki\MediaWikiServices;
use Skins\Crosswalk\BootstrapProvider;

/**
 * @license GPL-3.0-or-later
 */
class Services {

	/**
	 * Tells Extension:BootstrapComponents that this skin already puts the Bootstrap stylesheet on
	 * the page. Its own list of such skins is fixed, and without this readers download it twice.
	 */
	public static function onMediaWikiServices( MediaWikiServices $services ): void {
		if ( $services->hasService( 'BootstrapComponentsService' ) ) {
			$services->addServiceManipulator(
				'BootstrapComponentsService',
				static fn ( BootstrapComponentsService $service, MediaWikiServices $services ) =>
					new BootstrapProvider( $services->getMainConfig() )
			);
		}
	}
}
