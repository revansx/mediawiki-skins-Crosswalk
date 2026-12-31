<?php

namespace Skins\Crosswalk\Components;

use MediaWiki\Html\Html;
use MediaWiki\Title\Title;
use Skins\Chameleon\Components\Component;
use Skins\Crosswalk\TalkBoard;

/**
 * The switch between a page and its talk page: two links that look like one slider.
 *
 * @license GPL-3.0-or-later
 */
class PageTalk extends Component {

	/** @inheritDoc */
	public function getHtml(): string {
		$skin = $this->getSkin();
		$title = $skin->getTitle();

		if ( !$skin->getConfig()->get( 'CrosswalkPageTalk' ) || !$title || !$title->canHaveTalkPage() ) {
			return '';
		}

		// A topic of Extension:Flow on its own page is part of a talk page.
		$board = TalkBoard::getBoardOfTopic( $title );
		$title = $board && $board->isTalkPage() ? $board : $title;
		$page = $title->isTalkPage() ? $title->getSubjectPage() : $title;
		$talk = $title->isTalkPage() ? $title : $title->getTalkPageIfDefined();

		return $this->indent() . Html::rawElement(
			'div',
			[
				'class' => 'crosswalk-page-talk ' . $this->getClassString(),
				'role' => 'group',
				'aria-label' => $skin->msg( 'crosswalk-page-talk' )->text()
			],
			$this->makeLink( 'page', 'document', $page, $title ) . $this->makeLink( 'talk', 'talk', $talk, $title )
		);
	}

	/**
	 * A page that does not exist yet opens for writing, like any other link to one.
	 */
	private function makeLink( string $name, string $icon, Title $target, Title $current ): string {
		$isCurrent = $target->equals( $current );
		$isNew = !$isCurrent && !$target->isKnown();
		// Messages: crosswalk-side-page, crosswalk-side-page-new, crosswalk-side-talk, crosswalk-side-talk-new
		$label = $this->getSkin()->msg( "crosswalk-side-$name" . ( $isNew ? '-new' : '' ) )->text();

		return Html::rawElement(
			'a',
			[
				'href' => $isNew ?
					$target->getLocalURL( [ 'action' => 'edit', 'redlink' => 1 ] ) : $target->getLocalURL(),
				'class' => $isNew ? 'crosswalk-new' : null,
				'title' => $label,
				'aria-label' => $label,
				'aria-current' => $isCurrent ? 'page' : null,
				'data-side' => $name
			],
			Icon::getHtml( $icon )
		);
	}
}
