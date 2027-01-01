<?php

namespace Skins\Crosswalk\Components;

use MediaWiki\Html\Html;
use Skins\Chameleon\Components\NavbarHorizontal\PageTools as ChameleonPageTools;

/**
 * The menu of page tools, with icons for the watchlist, the history and a refresh before it. The icons are only
 * shortcuts: the menu always has every tool, whether they show or not. The style sheet hides them from
 * people who do not want them.
 *
 * @license GPL-3.0-or-later
 */
class PageTools extends ChameleonPageTools {

	/**
	 * Chameleon takes a tool out of the menu if its key is in this list. The keys here are not those
	 * of the tools, so that all of them stay.
	 *
	 * @inheritDoc
	 */
	protected function getActionButtonsHtml( $pageTools ) {
		$watch = $this->getActionDescriptor( $pageTools, 'watch' ) ??
			$this->getActionDescriptor( $pageTools, 'unwatch' );
		$history = $this->getActionDescriptor( $pageTools, 'history' );
		$purge = $this->getActionDescriptor( $pageTools, 'purge' );
		$buttons = [];

		if ( $watch ) {
			// MediaWiki's script finds the link by its class, and then keeps it the same as the one in
			// the menu. It needs the text in a span that comes last.
			$buttons['crosswalk-watch'] = $this->makeShortcut( 'star', $watch, 'crosswalk-watch mw-watchlink' );
		}
		if ( $history ) {
			$buttons['crosswalk-history'] = $this->makeShortcut( 'history', $history, 'crosswalk-history' );
		}
		// The tool is from Semantic MediaWiki, and so is the script that finds the link by its class
		// and refreshes the page without asking. Special pages have nothing to refresh.
		if ( $purge && $this->getSkin()->getTitle()?->canExist() ) {
			$buttons['crosswalk-purge'] = $this->makeShortcut( 'refresh', $purge, 'crosswalk-purge purge' );
		}

		return $buttons;
	}

	/**
	 * Without the access key, which the link in the menu has. Two links with the same key get only
	 * the focus, and the key no longer opens them.
	 */
	private function makeShortcut( string $icon, array $tool, string $class ): string {
		$text = (string)( $tool['text'] ?? '' );
		$isCurrent = in_array( 'selected', explode( ' ', (string)( $tool['class'] ?? '' ) ), true );

		return Html::rawElement(
			'a',
			[
				'class' => "crosswalk-shortcut $class",
				'href' => $tool['href'],
				'title' => $text,
				'data-mw' => 'interface',
				'aria-current' => $isCurrent ? 'page' : null
			],
			Icon::getHtml( $icon ) . Html::element( 'span', [ 'class' => 'crosswalk-hidden' ], $text )
		);
	}
}
