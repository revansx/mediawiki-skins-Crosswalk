<?php

namespace Skins\Crosswalk\Components;

use MediaWiki\Html\Html;
use MediaWiki\Linker\Linker;
use Skins\Chameleon\Components\Logo;

/**
 * The wiki's logo, linked to the page in $wgCrosswalkHomePage.
 *
 * @license GPL-3.0-or-later
 */
class HomeLogo extends Logo {

	/** @inheritDoc */
	protected function getLinkedLogo( $logo ) {
		return Html::rawElement(
			'a',
			[ 'href' => $this->getSkin()->getHomeUrl() ] + Linker::tooltipAndAccesskeyAttribs( 'p-logo' ),
			$logo
		);
	}
}
