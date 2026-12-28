<?php

namespace Skins\Crosswalk\Components;

use MediaWiki\Html\Html;
use MediaWiki\MediaWikiServices;
use MediaWiki\SpecialPage\SpecialPage;
use MediaWiki\Title\Title;
use Skins\Crosswalk\Navigation\Navigation;
use Skins\Crosswalk\Person;
use Skins\Crosswalk\Settings;

/**
 * The left pane: a search field, the person's own menus, the menu of the site or the tool, the
 * mode button and the person's notifications.
 *
 * @license GPL-3.0-or-later
 */
class PageMenu extends Pane {
	use PersonalTools;

	/** @inheritDoc */
	public function getHtml(): string {
		$tools = $this->getSkinTemplate()->getPersonalTools();
		$unread = 0;
		foreach ( self::$notifications as $key ) {
			$unread += (int)( $tools[$key]['links'][0]['data']['counter-num'] ?? 0 );
		}

		$menus = '';
		foreach ( Settings::CHOICES as $mode ) {
			$menus .= Html::rawElement( 'div', [ 'class' => "crosswalk-for-$mode" ], $this->getMenu( $mode ) );
		}

		return $this->makePane(
			'nav', 'menu', $this->getSkin()->msg( 'crosswalk-unread' )->text(), $unread,
			Html::rawElement( 'div', [ 'class' => 'crosswalk-pane-scroll' ], $this->getFinder() . $menus ) .
			$this->getModeButton() .
			$this->getUserStrip( $tools )
		);
	}

	private function getFinder(): string {
		$skin = $this->getSkin();

		return Html::rawElement( 'div', [ 'class' => 'crosswalk-find' ],
			Html::element( 'input', [
				'type' => 'text',
				'role' => 'combobox',
				'autocomplete' => 'off',
				'aria-label' => $skin->msg( 'crosswalk-find' )->text(),
				'aria-expanded' => 'false',
				'aria-controls' => 'crosswalk-found',
				'placeholder' => $skin->msg( 'crosswalk-find-hint' )->text()
			] ) .
			Html::element( 'div', [
				'id' => 'crosswalk-found',
				'role' => 'listbox',
				'aria-label' => $skin->msg( 'crosswalk-find' )->text(),
				'hidden' => true
			] )
		);
	}

	private function getMenu( string $mode ): string {
		$navigation = $this->getSkin()->getNavigation();
		$own = '';
		$rest = '';

		foreach ( $navigation->getMenu( $mode ) as $group ) {
			if ( $group['own'] ) {
				$own .= $this->makeGroup( $group );
			} else {
				$rest .= $this->makeGroup( $group );
			}
		}

		if ( !$navigation->hasMenuPage( $mode ) ) {
			$page = Title::makeTitle( NS_MEDIAWIKI, Navigation::PAGES[$mode] );
			$rest = Html::rawElement( 'p', [ 'class' => 'crosswalk-hint' ],
				$this->getSkin()->msg( 'crosswalk-no-menu-page' )->rawParams(
					Html::element( 'a', [ 'href' => $page->getLocalURL() ], $page->getPrefixedText() )
				)->escaped()
			);
		}

		return $own . Html::element( 'h3', [ 'class' => 'crosswalk-menu-of' ], $this->getMenuName( $mode ) ) . $rest;
	}

	private function getMenuName( string $mode ): string {
		$navigation = $this->getSkin()->getNavigation();

		if ( $mode === 'site' ) {
			$site = $navigation->getCurrentSite();
			return $site->long ?: $site->short;
		}

		$tool = $navigation->getCurrentTool();
		return $tool
			? $this->getSkin()->msg( 'crosswalk-all-sites-tool' )->plaintextParams( $tool->label )->text()
			: $this->getSkin()->msg( 'crosswalk-all-sites' )->text();
	}

	private function makeGroup( array $group ): string {
		$links = '';
		foreach ( $group['links'] as $link ) {
			$links .= Html::rawElement( 'li', [], Html::rawElement(
				'a',
				[ 'href' => $link['url'] ] +
				( $link['current'] ? [ 'aria-current' => 'true' ] : [] ) +
				( $link['external'] ? [ 'target' => '_blank', 'rel' => 'noopener' ] : [] ),
				Html::element( 'span', [], $link['label'] ) .
				( $link['external']
					? Html::element( 'span', [ 'aria-hidden' => 'true' ], '↗' ) .
						Html::element( 'span', [ 'class' => 'crosswalk-hidden' ],
							$this->getSkin()->msg( 'crosswalk-new-tab' )->text() )
					: '' )
			) );
		}

		$icons = (array)$this->getSkin()->getConfig()->get( 'CrosswalkMenuIcons' );

		return Html::rawElement(
			'details',
			[ 'open' => $group['open'] ],
			Html::rawElement( 'summary', [],
				Icon::getHtml( (string)( $icons[$group['name']] ?? Icon::DEFAULT ) ) .
				Html::element( 'span', [], $group['name'] )
			) .
			Html::rawElement( 'ul', [], $links )
		);
	}

	/**
	 * Both labels are sent; the style sheet shows the one that fits the current mode.
	 */
	private function getModeButton(): string {
		$label = fn ( string $mode, string $icon ) => Html::rawElement(
			'span',
			[ 'class' => "crosswalk-to-$mode" ],
			// Messages: crosswalk-mode-light, crosswalk-mode-dark
			Icon::getHtml( $icon ) . $this->getSkin()->msg( "crosswalk-mode-$mode" )->escaped()
		);

		return Html::rawElement( 'div', [ 'class' => 'crosswalk-mode-row' ],
			Html::rawElement( 'button', [ 'type' => 'button', 'class' => 'crosswalk-mode' ],
				$label( 'light', 'sun' ) . $label( 'dark', 'moon' ) ) .
			Html::element(
				'button',
				[
					'type' => 'button',
					'class' => 'crosswalk-match',
					'aria-pressed' => $this->getSkin()->getSettings()->getMode() === 'auto' ? 'true' : 'false',
					'title' => $this->getSkin()->msg( 'crosswalk-match-hint' )->text()
				],
				$this->getSkin()->msg( 'crosswalk-match' )->text()
			)
		);
	}

	private function getUserStrip( array $tools ): string {
		$skin = $this->getSkin();
		$user = $skin->getUser();

		if ( !$user->isNamed() ) {
			return '';
		}

		$person = new Person( $user, $skin->getConfig(), MediaWikiServices::getInstance()->getMainWANObjectCache() );
		$icons = '';
		foreach ( self::$notifications as $key ) {
			if ( isset( $tools[$key] ) ) {
				$icons .= $this->makeItem( $key, $tools[$key] );
			}
		}
		$preferences = $skin->msg( 'preferences' )->text();

		return Html::rawElement( 'div', [ 'class' => 'crosswalk-user' ],
			Html::rawElement( 'a', [ 'href' => $user->getUserPage()->getLinkURL() ],
				Html::element( 'span', [ 'class' => 'crosswalk-initials', 'aria-hidden' => 'true' ],
					$person->getInitials() ) .
				Html::rawElement( 'span', [ 'class' => 'crosswalk-person-text' ],
					Html::element( 'b', [], $person->getName() ) .
					Html::element( 'span', [], $skin->getConfig()->get( 'Sitename' ) ) )
			) .
			( $icons === '' ? '' : Html::rawElement( 'ul', [ 'class' => 'echo-icons' ], $icons ) ) .
			Html::rawElement(
				'a',
				[
					'class' => 'crosswalk-preferences',
					'href' => SpecialPage::getTitleFor( 'Preferences' )->getLocalURL(),
					'title' => $preferences,
					'aria-label' => $preferences
				],
				Icon::getHtml( 'sliders' )
			)
		);
	}
}
