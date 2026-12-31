<?php

namespace Skins\Crosswalk\Components;

use MediaWiki\Html\Html;
use Skins\Chameleon\Components\Structure;

/**
 * The wiki's own menus in one box, which takes the room between the switch and the page tools.
 *
 * @license GPL-3.0-or-later
 */
class WikiMenus extends Structure {

	/** @inheritDoc */
	public function getHtml(): string {
		$html = parent::getHtml();

		return trim( $html ) === '' ? '' :
			$this->indent() . Html::rawElement( 'div', [ 'class' => 'crosswalk-menus' ], $html . $this->indent() );
	}
}
