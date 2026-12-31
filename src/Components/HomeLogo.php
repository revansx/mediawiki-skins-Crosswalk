<?php

namespace Skins\Crosswalk\Components;

use MediaWiki\Html\Html;
use MediaWiki\Linker\Linker;
use Skins\Chameleon\Components\Logo;

/**
 * The wiki's logo, linked to $wgCrosswalkSiteLogoLink, or else to the page in $wgCrosswalkHomePage.
 *
 * @license GPL-3.0-or-later
 */
class HomeLogo extends Logo {

	/** @inheritDoc */
	protected function getLinkedLogo( $logo ) {
		$url = $this->getSkin()->getLogoUrl();

		// The usual tooltip says that the logo leads to the main page.
		return Html::rawElement(
			'a',
			$url === null ?
				[ 'href' => $this->getSkin()->getHomeUrl() ] + Linker::tooltipAndAccesskeyAttribs( 'p-logo' ) :
				[ 'href' => $url, 'title' => preg_replace( '#^(https?:)?//([^/?\#]*).*#i', '$2', $url ) ],
			$logo
		);
	}
}
