<?php

namespace Skins\Crosswalk\Components;

use MediaWiki\Html\Html;
use Skins\Chameleon\Components\Component;

/**
 * The information marking at the very top of the page.
 *
 * @license GPL-3.0-or-later
 */
class Marking extends Component {

	/** @inheritDoc */
	public function getHtml(): string {
		$marking = $this->getSkin()->getConfig()->get( 'CrosswalkMarking' );

		if ( !is_string( $marking ) || $marking === '' ) {
			return '';
		}

		return $this->indent() . Html::element(
			'div',
			[
				'class' => 'crosswalk-marking',
				'role' => 'note',
				'aria-label' => $this->getSkin()->msg( 'crosswalk-marking-label' )->text()
			],
			$marking
		);
	}
}
