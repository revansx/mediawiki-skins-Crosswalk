<?php

namespace Skins\Crosswalk\Components;

use MediaWiki\Html\Html;
use MediaWiki\MediaWikiServices;
use MediaWiki\SpecialPage\SpecialPage;
use MediaWiki\Title\Title;
use Skins\Crosswalk\Navigation\Navigation;
use Skins\Crosswalk\Person;
use Skins\Crosswalk\Settings;
use Skins\Crosswalk\TalkBoard;

/**
 * The left pane: a note about the menu, a search field, the topics of a talk page, the person's own menus, the menu of the site or
 * the process, and the person's notifications.
 *
 * @license GPL-3.0-or-later
 */
class PageMenu extends Pane {
	use PersonalTools;

	/** @inheritDoc */
	public function getHtml(): string {
		$tools = $this->getSkinTemplate()->getPersonalTools();
		$talk = $this->getTalkPage();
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
			Html::rawElement( 'div', [ 'class' => 'crosswalk-pane-scroll' ],
				( $talk ? $this->getTalkNote( $talk ) : $this->makeNote( 'menu', $this->getNote() ) ) .
				$this->getFinder() . $this->getTopics() . $menus ) .
			$this->getUserStrip( $tools ),
			$talk ? $this->getSkin()->msg( 'crosswalk-talk-page-menu' )->text() : null
		);
	}

	/**
	 * The talk page that the reader is on, also if only one topic of it is open. Null on other pages.
	 */
	private function getTalkPage(): ?Title {
		$title = $this->getSkin()->getTitle();
		$title = $title ? TalkBoard::getBoardOfTopic( $title ) ?? $title : null;

		return $title && $title->isTalkPage() ? $title : null;
	}

	/**
	 * In place of the note about the menu: which page this talk page is for, and the way to a new topic.
	 *
	 * @return string HTML
	 */
	private function getTalkNote( Title $talk ): string {
		$skin = $this->getSkin();
		$new = '';

		if ( $skin->getAuthority()->probablyCan( 'edit', $talk ) ) {
			// On the talk page itself topics.js scrolls up to the field for a new topic.
			$new = Html::element( 'a',
				[
					'class' => 'crosswalk-new-topic',
					'href' => $talk->getLocalURL( $talk->getContentModel() === 'flow-board' ?
						[] : [ 'action' => 'edit', 'section' => 'new' ] )
				],
				$skin->msg( 'crosswalk-new-topic' )->text()
			);
		}

		return Html::rawElement( 'div', [ 'class' => 'crosswalk-note crosswalk-talk-note' ],
			Html::element( 'div', [], $skin->msg( 'crosswalk-talk-page-for' )->text() ) .
			Html::rawElement( 'div', [ 'class' => 'crosswalk-talk-page' ],
				Icon::getHtml( 'document' ) . MediaWikiServices::getInstance()->getLinkRenderer()->makeLink( $talk->getSubjectPage() ) ) .
			( $new === '' ? '' : Html::rawElement( 'div', [], Icon::getHtml( 'new-topic' ) . $new ) )
		);
	}

	/**
	 * What the menu shows, and where to read more.
	 *
	 * @return string HTML
	 */
	private function getNote(): string {
		$skin = $this->getSkin();
		$note = $skin->msg( 'crosswalk-menu-note' );
		if ( $note->isDisabled() ) {
			return '';
		}

		$guide = $this->getLocalGuideUrl();
		$more = $guide === '' ?
			$skin->msg( 'crosswalk-menu-note-more' ) :
			$skin->msg( 'crosswalk-menu-note-more-local', $guide );

		return $note->parse() . ( $more->isDisabled() ? '' : ' ' . $more->parse() );
	}

	/**
	 * Address of the page in $wgCrosswalkMenuHelpPage: here, on another wiki, or anywhere.
	 */
	private function getLocalGuideUrl(): string {
		$page = trim( (string)$this->getSkin()->getConfig()->get( 'CrosswalkMenuHelpPage' ) );
		if ( preg_match( '#^(https?:)?//#i', $page ) ) {
			// These would end the address in a wikitext link.
			return strtr( $page, [ ' ' => '%20', '[' => '%5B', ']' => '%5D', '<' => '%3C', '>' => '%3E', '"' => '%22' ] );
		}

		return Title::newFromText( $page )?->getFullURL() ?? '';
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

	/**
	 * Room for the topics of a talk page with Extension:Flow, which topics.js fills.
	 */
	private function getTopics(): string {
		$skin = $this->getSkin();
		$title = $skin->getTitle();
		if ( !$title || $title->getContentModel() !== 'flow-board' ) {
			return '';
		}

		return Html::rawElement( 'details', [ 'class' => 'crosswalk-topics', 'open' => true, 'hidden' => true ],
			Html::rawElement( 'summary', [],
				Icon::getHtml( 'talk' ) . Html::element( 'span', [], $skin->msg( 'crosswalk-topics' )->text() )
			) .
			Html::element( 'ul' ) .
			Html::element( 'button', [ 'type' => 'button', 'hidden' => true ],
				$skin->msg( 'crosswalk-topics-more' )->text() )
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

		$process = $navigation->getCurrentProcess();
		return $process
			? $this->getSkin()->msg( 'crosswalk-all-sites-process' )->plaintextParams( $process->label )->text()
			: $this->getSkin()->msg( 'crosswalk-all-sites' )->text();
	}

	private function makeGroup( array $group ): string {
		$icons = (array)$this->getSkin()->getConfig()->get( 'CrosswalkMenuIcons' );
		$html = '';

		foreach ( $group['sections'] as $section ) {
			$name = $section['name'];
			$links = $section['items'] === [] ? '' : Html::rawElement( 'ul', [], implode( '', array_map(
				fn ( $link ) => Html::rawElement( 'li', [], $this->makeLink( $link ) ), $section['items'] ) ) );

			if ( $name === null ) {
				$html .= $links;
				continue;
			}

			$icon = isset( $icons[$name] ) ? Icon::getHtml( (string)$icons[$name] ) : '';
			$html .= Html::rawElement( 'div', [ 'role' => 'group', 'aria-label' => $name ],
				Html::rawElement(
					'div',
					[ 'class' => 'crosswalk-section', 'aria-hidden' => $section['link'] ? null : 'true' ],
					$section['link'] ? $this->makeLink( $section['link'], $icon ) :
						Html::rawElement( 'div', [], Html::rawElement( 'span', [], $icon . htmlspecialchars( $name ) ) )
				) . $links
			);
		}

		return Html::rawElement(
			'details',
			[ 'open' => $group['open'] ],
			Html::rawElement( 'summary', [],
				Icon::getHtml( (string)( $icons[$group['name']] ?? $icons[$group['key']] ?? Icon::DEFAULT ) ) .
				Html::element( 'span', [], $group['name'] )
			) . $html
		);
	}

	private function makeLink( array $link, string $icon = '' ): string {
		return Html::rawElement(
			'a',
			[ 'href' => $link['url'] ] +
			( $link['current'] ? [ 'aria-current' => 'true' ] : [] ) +
			( $link['external'] ? [ 'target' => '_blank', 'rel' => 'noopener' ] : [] ),
			Html::rawElement( 'span', [], $icon . htmlspecialchars( $link['label'] ) ) .
			( $link['external']
				? Html::element( 'span', [ 'aria-hidden' => 'true' ], '↗' ) .
					Html::element( 'span', [ 'class' => 'crosswalk-hidden' ],
						$this->getSkin()->msg( 'crosswalk-new-tab' )->text() )
				: '' )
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
