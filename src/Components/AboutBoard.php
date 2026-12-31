<?php

namespace Skins\Crosswalk\Components;

use MediaWiki\Html\Html;

/**
 * The right pane of a talk page: "About this board" of Extension:Flow. Talk pages have no Page
 * Comments, so it has the same place, width and buttons.
 *
 * @license GPL-3.0-or-later
 */
class AboutBoard extends Pane {

	/** @inheritDoc */
	public function getHtml(): string {
		$description = $this->getSkin()->getBoardDescription();

		return $description === null ? '' : $this->makePane(
			'aside', 'comments', '', 0,
			Html::rawElement( 'div', [ 'class' => 'crosswalk-pane-scroll crosswalk-about-board' ], $description ),
			$this->getSkin()->msg( 'crosswalk-about-board' )->text(), 'info'
		);
	}
}
