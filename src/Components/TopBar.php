<?php

namespace Skins\Crosswalk\Components;

use MediaWiki\Html\Html;
use MediaWiki\MediaWikiServices;
use Skins\Chameleon\Components\Component;
use Skins\Crosswalk\Navigation\Navigation;
use Skins\Crosswalk\Person;
use Skins\Crosswalk\Settings;

/**
 * The bar above the wiki header: logo, name, the choice of site and tool, and the signed-in person.
 *
 * @license GPL-3.0-or-later
 */
class TopBar extends Component {
	use PersonalTools;

	/** @inheritDoc */
	public function getHtml(): string {
		$logo = new HomeLogo( $this->getSkinTemplate(), null, $this->getIndent() + 1 );
		$tools = $this->getSkinTemplate()->getPersonalTools();
		$navigation = $this->getSkin()->getNavigation();

		return $this->indent() . Html::rawElement(
			'div',
			[ 'class' => 'crosswalk-topbar' ],
			$logo->getHtml() .
			Html::rawElement( 'a', [ 'class' => 'crosswalk-name', 'href' => $this->getSkin()->getHomeUrl() ],
				$this->getNameHtml() ) .
			$this->getToggle() .
			$this->getSites( $navigation ) .
			$this->getTools( $navigation ) .
			$this->getSelection( $navigation ) .
			Html::rawElement( 'div', [ 'class' => 'crosswalk-topbar-end' ], $this->getPerson( $tools ) )
		);
	}

	/**
	 * The name as text, or a picture of it if the wiki has one.
	 */
	private function getNameHtml(): string {
		$image = (string)$this->getSkin()->getConfig()->get( 'CrosswalkNameImage' );

		return $image === '' ?
			htmlspecialchars( $this->getName() ) :
			Html::element( 'img', [ 'src' => $image, 'alt' => $this->getName() ] );
	}

	private function getName(): string {
		$config = $this->getSkin()->getConfig();

		return (string)$config->get( 'CrosswalkName' ) ?: $config->get( 'Sitename' );
	}

	/**
	 * Links, so that the toggle works without JavaScript. With it, the page stays in place.
	 */
	private function getToggle(): string {
		$skin = $this->getSkin();
		$chosen = $skin->getSettings()->getChoice();
		$links = '';

		foreach ( Settings::CHOICES as $choice ) {
			$links .= Html::element(
				'a',
				[
					'href' => wfAppendQuery( $skin->getRequest()->getRequestURL(),
						[ Settings::CHOICE_PARAMETER => $choice ] ),
					'rel' => 'nofollow',
					'data-choice' => $choice,
					'aria-current' => $choice === $chosen ? 'true' : null
				],
				// Messages: crosswalk-by-site, crosswalk-by-tool
				$skin->msg( "crosswalk-by-$choice" )->text()
			);
		}

		return Html::rawElement(
			'div',
			[
				'class' => 'crosswalk-toggle',
				'role' => 'group',
				'aria-label' => $skin->msg( 'crosswalk-by-label' )->text()
			],
			$links
		);
	}

	private function getSites( Navigation $navigation ): string {
		$current = $navigation->getCurrentSite();
		$groups = [];

		foreach ( $navigation->getSites() as $site ) {
			$groups[$site->group][] = Html::element(
				'a',
				[
					'class' => 'dropdown-item',
					'href' => $navigation->getUrl( $site, $navigation->getCurrentTool() ),
					'aria-current' => $site === $current ? 'true' : null,
					'data-site' => $site->id,
					'data-short' => $site->short,
					'data-pattern' => $navigation->getUrlPattern( $site )
				],
				$site->getFullName()
			);
		}

		return $this->makeDropdown( 'site', $current->getFullName(), $groups );
	}

	private function getTools( Navigation $navigation ): string {
		$current = $navigation->getCurrentTool();
		$groups = [];

		foreach ( $navigation->getTools() as $tool ) {
			$groups[$tool->group][] = Html::element(
				'a',
				[
					'class' => 'dropdown-item',
					'href' => $tool->page->getLocalURL(),
					'aria-current' => $tool === $current ? 'true' : null,
					'data-tool' => $tool->page->getPrefixedURL()
				],
				$tool->label
			);
		}

		return $this->makeDropdown(
			'tool',
			$current->label ?? $this->getSkin()->msg( 'crosswalk-no-tool' )->text(),
			$groups
		);
	}

	/**
	 * @param string $choice One of Settings::CHOICES
	 * @param string $chosen
	 * @param string[][] $groups HTML of the links under each heading
	 */
	private function makeDropdown( string $choice, string $chosen, array $groups ): string {
		$items = '';
		foreach ( $groups as $name => $links ) {
			$items .= Html::rawElement( 'div', [ 'role' => 'group', 'aria-label' => $name ],
				( $name === '' ? '' : Html::element( 'div', [ 'class' => 'dropdown-header', 'aria-hidden' => 'true' ],
					(string)$name ) ) .
				implode( '', $links )
			);
		}

		return Html::rawElement( 'div', [ 'class' => "crosswalk-choose crosswalk-for-$choice dropdown" ],
			Html::rawElement(
				'button',
				[
					'type' => 'button',
					'data-bs-toggle' => 'dropdown',
					'aria-expanded' => 'false',
					// Messages: crosswalk-choose-site, crosswalk-choose-tool
					'aria-label' => $this->getSkin()->msg( "crosswalk-choose-$choice" )
						->plaintextParams( $chosen )->text()
				],
				Html::element( 'span', [], $chosen )
			) .
			Html::rawElement( 'div', [ 'class' => 'dropdown-menu' ], $items )
		);
	}

	/**
	 * Both choices, such as "ABC Schedules".
	 */
	private function getSelection( Navigation $navigation ): string {
		$tool = $navigation->getCurrentTool();

		return Html::rawElement( 'span', [ 'class' => 'crosswalk-selection' ],
			htmlspecialchars( $navigation->getCurrentSite()->short ) .
			( $tool ? ' ' . Html::element( 'a', [ 'href' => $tool->page->getLocalURL() ], $tool->label ) : '' )
		);
	}

	private function getPerson( array $tools ): string {
		$user = $this->getSkin()->getUser();

		if ( !$user->isRegistered() ) {
			$items = '';
			foreach ( [ 'login', 'login-private' ] as $key ) {
				if ( isset( $tools[$key] ) ) {
					$items .= $this->makeItem( $key, $tools[$key], [ 'tag' => 'span', 'link-class' => 'crosswalk-login' ] );
				}
			}
			return $items;
		}

		$person = new Person(
			$user,
			$this->getSkin()->getConfig(),
			MediaWikiServices::getInstance()->getMainWANObjectCache()
		);
		$affiliation = $person->getAffiliation();

		$items = '';
		$display = $this->getMenuBoostField() . $this->getModeButton();
		foreach ( $tools as $key => $item ) {
			if ( $key === 'logout' ) {
				$items .= $display;
				$display = '';
			}
			if ( !in_array( $key, self::$notifications, true ) ) {
				$items .= $this->makeItem( $key, $item,
					[ 'tag' => 'div', 'link-class' => trim( 'dropdown-item ' . ( $item['id'] ?? '' ) ) ] );
			}
		}

		$button = Html::rawElement(
			'button',
			[
				'type' => 'button',
				'class' => 'crosswalk-person-button',
				'data-bs-toggle' => 'dropdown',
				// Stays open while the reader goes through the modes.
				'data-bs-auto-close' => 'outside',
				'aria-expanded' => 'false',
				'aria-label' => $this->getSkin()->msg( 'crosswalk-person-label' )
					->plaintextParams( trim( $person->getName() . ' ' . $affiliation ) )->text()
			],
			Html::element( 'span', [ 'class' => 'crosswalk-initials', 'aria-hidden' => 'true' ],
				$person->getInitials() ) .
			Html::rawElement( 'span', [ 'class' => 'crosswalk-person-text' ],
				Html::element( 'b', [], $person->getName() ) .
				( $affiliation === '' ? '' : Html::element( 'span', [], $affiliation ) )
			)
		);

		return Html::rawElement( 'div', [ 'class' => 'crosswalk-person dropdown' ],
			$button .
			Html::rawElement( 'div', [ 'class' => 'dropdown-menu dropdown-menu-end p-personal-tools' ],
				// Some ways of signing in leave out "Log out".
				$items . $display )
		);
	}

	/**
	 * The size of the menu text in the wiki header.
	 */
	private function getMenuBoostField(): string {
		$skin = $this->getSkin();
		$chosen = $skin->getSettings()->getMenuBoost();
		$options = '';

		foreach ( Settings::MENU_BOOSTS as $boost ) {
			$options .= Html::element(
				'option',
				[ 'value' => $boost, 'selected' => $boost === $chosen ],
				$boost === 0 ?
					$skin->msg( 'crosswalk-menu-boost-none' )->text() :
					$skin->msg( 'crosswalk-menu-boost-percent' )->numParams( $boost )->text()
			);
		}

		return Html::rawElement( 'label', [ 'class' => 'crosswalk-menu-boost' ],
			Html::element( 'span', [], $skin->msg( 'crosswalk-menu-boost' )->text() ) .
			// Firefox would otherwise restore an older choice when the page is reloaded.
			Html::rawElement( 'select', [ 'autocomplete' => 'off' ], $options )
		);
	}

	/**
	 * Every label is sent; the style sheet shows the one of the current mode.
	 */
	private function getModeButton(): string {
		$labels = '';
		foreach ( [ 'light' => 'sun', 'dark' => 'moon', 'mixed' => 'frame', 'auto' => 'contrast' ] as $mode => $icon ) {
			$labels .= Html::rawElement(
				'span',
				[ 'class' => "crosswalk-mode-$mode" ],
				// Messages: crosswalk-mode-light, crosswalk-mode-dark, crosswalk-mode-mixed,
				// crosswalk-mode-auto
				Icon::getHtml( $icon ) . $this->getSkin()->msg( "crosswalk-mode-$mode" )->escaped()
			);
		}

		return Html::rawElement( 'button', [ 'type' => 'button', 'class' => 'dropdown-item crosswalk-mode' ], $labels );
	}
}
