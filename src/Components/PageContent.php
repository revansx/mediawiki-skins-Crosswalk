<?php

namespace Skins\Crosswalk\Components;

use MediaWiki\Html\Html;
use Skins\Chameleon\Components\MainContent;
use Skins\Crosswalk\Letterhead;
use Skins\Crosswalk\TalkBoard;

/**
 * The title and the text of the page. Where the page looks like a sheet of paper, the headers of
 * Extension:HeaderFooter are above the title, like the head of a letter.
 *
 * @license GPL-3.0-or-later
 */
class PageContent extends MainContent {

	/** @inheritDoc */
	public function getHtml() {
		$html = parent::getHtml();
		$skin = $this->getSkin();

		$parts = $skin->getActionName() === 'view' ? TalkBoard::split( $html ) : null;
		if ( $parts !== null ) {
			$skin->setBoardDescription( $parts[0] );
			return $parts[1];
		}

		// The same pages as in paper.less
		if ( !$skin->getTitle()?->inNamespace( NS_MAIN ) || $skin->getActionName() !== 'view' ||
			$skin->getRequest()->getCheck( 'diff' )
		) {
			return $html;
		}

		$parts = Letterhead::split( $html );
		if ( $parts === null ) {
			return $html;
		}

		[ $letterhead, $page ] = $parts;
		$box = Html::rawElement( 'div', [ 'class' => 'crosswalk-letterhead' ], $letterhead );
		$count = 0;
		$result = preg_replace_callback(
			'/<div\b[^>]*\bid="content"[^>]*>/',
			static fn ( array $match ) => $match[0] . $box,
			$page, 1, $count
		);

		return $count === 1 ? $result : $html;
	}
}
