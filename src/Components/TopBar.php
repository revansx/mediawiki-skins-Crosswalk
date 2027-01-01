<?php

namespace Skins\Crosswalk\Components;

use MediaWiki\Html\Html;
use MediaWiki\Linker\Linker;
use MediaWiki\MediaWikiServices;
use MediaWiki\Title\Title;
use Skins\Chameleon\Components\Component;
use Skins\Crosswalk\Navigation\Navigation;
use Skins\Crosswalk\Navigation\Site;
use Skins\Crosswalk\Person;
use Skins\Crosswalk\Settings;

/**
 * The bar above the wiki header: logo, name, the choice of site and process, and the signed-in person.
 *
 * @license GPL-3.0-or-later
 */
class TopBar extends Component {

	use PersonalTools;

	/** Stands for the text of a link until it is made */
	private const LABEL = 'crosswalk-label';

	/** @inheritDoc */
	public function getHtml(): string {
		$logo = new HomeLogo( $this->getSkinTemplate(), null, $this->getIndent() + 1 );
		$tools = $this->getSkinTemplate()->getPersonalTools();
		$navigation = $this->getSkin()->getNavigation();

		return $this->indent() . Html::rawElement(
			'div',
			[ 'class' => 'crosswalk-topbar' ],
			$logo->getHtml() .
			$this->getNameLink() .
			$this->getToggle() .
			$this->getSites( $navigation ) .
			$this->getProcesses( $navigation ) .
			$this->getSelection( $navigation ) .
			Html::rawElement( 'div', [ 'class' => 'crosswalk-topbar-end' ],
				$this->getExtraMenu( $navigation, 'report', 'bullhorn', 'crosswalk-sidebar-reporting' ) .
				$this->getExtraMenu( $navigation, 'help', 'help', 'crosswalk-sidebar-help' ) .
				$this->getPerson( $tools )
			)
		);
	}

	/**
	 * If the logo leads elsewhere, its usual tooltip, about the main page, is on the name.
	 */
	private function getNameLink(): string {
		return Html::rawElement(
			'a',
			[ 'class' => 'crosswalk-name', 'href' => $this->getSkin()->getHomeUrl() ] +
				( $this->getSkin()->getLogoUrl() === null ? [] : Linker::tooltipAndAccesskeyAttribs( 'p-logo' ) ),
			$this->getNameHtml()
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
		return $this->getSkin()->getFamilyName() ?: $this->getSkin()->getConfig()->get( 'Sitename' );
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
				// Messages: crosswalk-by-site, crosswalk-by-process
				$skin->msg( "crosswalk-by-$choice" )->text()
			);
		}

		return Html::rawElement( 'div', [ 'class' => 'crosswalk-browse' ],
			Html::element( 'span', [ 'id' => 'crosswalk-by-label' ], $skin->msg( 'crosswalk-by-label' )->text() ) .
			Html::rawElement( 'div',
				[ 'class' => 'crosswalk-toggle', 'role' => 'group', 'aria-labelledby' => 'crosswalk-by-label' ],
				$links
			)
		);
	}

	private function getSites( Navigation $navigation ): string {
		$current = $navigation->getCurrentSite();
		$groups = [];

		foreach ( $navigation->getSites() as $site ) {
			$groups[$site->group][] = Html::rawElement(
				'a',
				[
					'class' => 'dropdown-item',
					'href' => $navigation->getLandingUrl( $site ),
					'aria-current' => $site === $current ? 'true' : null,
					'data-site' => $site->id,
					'data-short' => $site->short,
					'data-pattern' => $navigation->getUrlPattern( $site ),
					// Which page choosing it opens: a certain one, or the one the reader is on
					'data-landing' => $site->landing === null ? null : ( $site->landing === '' ? 'same' : 'page' )
				],
				$this->getSiteLabel( $site )
			);
		}

		return $this->makeDropdown( 'site', $current->getFullName(), $groups );
	}

	/**
	 * The short and the long name as two columns. The text stays the full name for screen readers,
	 * for typing in the drop-down and for the search field of the Page Menu.
	 */
	private function getSiteLabel( Site $site ): string {
		$full = $site->getFullName();
		if ( $full === $site->short ) {
			return htmlspecialchars( $full );
		}

		return Html::element( 'b', [], $site->short ) .
			Html::element( 'span', [ 'class' => 'visually-hidden' ], ' - ' ) .
			Html::element( 'span', [], $site->long );
	}

	private function getProcesses( Navigation $navigation ): string {
		$current = $navigation->getCurrentProcess();
		$groups = [];

		foreach ( $navigation->getProcesses() as $process ) {
			$groups[$process->group][] = Html::element(
				'a',
				[
					'class' => 'dropdown-item',
					'href' => $process->page->getLocalURL(),
					'aria-current' => $process === $current ? 'true' : null,
					'data-process' => $process->page->getPrefixedURL()
				],
				$process->label
			);
		}

		return $this->makeDropdown(
			'process',
			$current->label ?? $this->getSkin()->msg( 'crosswalk-no-process' )->text(),
			$groups
		);
	}

	/**
	 * @param string $choice One of Settings::CHOICES
	 * @param string $chosen
	 * @param string[][] $groups HTML of the links under each heading
	 */
	private function makeDropdown( string $choice, string $chosen, array $groups ): string {
		$icons = (array)$this->getSkin()->getConfig()->get( 'CrosswalkMenuIcons' );
		$items = '';
		$columns = '';
		foreach ( $groups as $name => $links ) {
			$name = (string)$name;
			if ( $name === '' ) {
				$items .= Html::rawElement( 'div', [ 'role' => 'group' ], implode( '', $links ) );
				continue;
			}
			// The same icon as the heading has in the Page Menu
			$columns .= Html::rawElement( 'div', [ 'role' => 'group', 'aria-label' => $name ],
				Html::rawElement( 'div', [ 'class' => 'dropdown-header', 'aria-hidden' => 'true' ],
					Icon::getHtml( (string)( $icons[$name] ?? Icon::DEFAULT ) ) . htmlspecialchars( $name ) ) .
				implode( '', $links )
			);
		}
		if ( $columns !== '' ) {
			$items .= Html::rawElement( 'div', [ 'class' => 'crosswalk-columns' ], $columns );
		}

		// Messages: crosswalk-choose-site, crosswalk-choose-process
		$label = $this->getSkin()->msg( "crosswalk-choose-$choice" )->plaintextParams( $chosen )->text();

		return Html::rawElement( 'div', [ 'class' => "crosswalk-choose crosswalk-for-$choice dropdown" ],
			Html::rawElement(
				'button',
				[
					'type' => 'button',
					'data-bs-toggle' => 'dropdown',
					// Bootstrap's own distance to the button, and some room at the edge of the screen
					'data-bs-popper-config' => '{"modifiers":[' .
						'{"name":"offset","options":{"offset":[0,2]}},' .
						'{"name":"preventOverflow","options":{"padding":8}}]}',
					'aria-expanded' => 'false',
					'aria-label' => $label,
					'title' => $label
				],
				Html::element( 'span', [], $chosen )
			) .
			Html::rawElement( 'div', [ 'class' => 'dropdown-menu' ], $items )
		);
	}

	/**
	 * The site and the process of the page, such as "ABC : Schedules". Both are always there.
	 */
	private function getSelection( Navigation $navigation ): string {
		$process = $navigation->getCurrentProcess();

		return Html::rawElement( 'span', [ 'class' => 'crosswalk-selection' ],
			htmlspecialchars( $navigation->getCurrentSite()->short ) . ' : ' .
			( $process ?
				Html::element( 'a', [ 'href' => $process->page->getLocalURL() ], $process->label ) :
				Html::element( 'span', [], $this->getSkin()->msg( 'crosswalk-no-process-focus' )->text() ) )
		);
	}

	/**
	 * An icon with a menu that a page in the MediaWiki namespace defines. Without links there is none.
	 * The style sheet hides it from people who do not want it.
	 *
	 * @param Navigation $navigation
	 * @param string $name One of the keys of Settings::ICONS
	 * @param string $icon
	 * @param string $page
	 */
	private function getExtraMenu( Navigation $navigation, string $name, string $icon, string $page ): string {
		$groups = $navigation->getExtraMenu( $page );
		if ( $groups === [] ) {
			return '';
		}

		$icons = (array)$this->getSkin()->getConfig()->get( 'CrosswalkMenuIcons' );
		$items = '';
		foreach ( $groups as $group ) {
			$links = '';
			foreach ( $group['sections'] as $section ) {
				if ( $section['name'] !== null ) {
					$links .= $section['link'] ? $this->makeMenuLink( $section['link'] ) :
						Html::element( 'div', [ 'class' => 'dropdown-item-text' ], $section['name'] );
				}
				$sectionLinks = implode( '', array_map( [ $this, 'makeMenuLink' ], $section['items'] ) );
				$links .= $section['name'] === null ? $sectionLinks : Html::rawElement( 'div',
					[ 'class' => 'crosswalk-below', 'role' => 'group', 'aria-label' => $section['name'] ], $sectionLinks );
			}

			$groupIcon = $icons[$group['name']] ?? $icons[$group['key']] ?? null;
			$items .= Html::rawElement( 'div', [ 'role' => 'group', 'aria-label' => $group['name'] ],
				Html::rawElement( 'div', [ 'class' => 'dropdown-header', 'aria-hidden' => 'true' ],
					( $groupIcon === null ? '' : Icon::getHtml( (string)$groupIcon ) ) .
					htmlspecialchars( $group['name'] ) ) .
				$links
			);
		}

		// Messages: crosswalk-report-menu, crosswalk-help-menu
		$label = $this->getSkin()->msg( "crosswalk-$name-menu" )->text();

		return Html::rawElement( 'div', [ 'class' => "crosswalk-extra crosswalk-$name-menu dropdown" ],
			Html::rawElement(
				'button',
				[
					'type' => 'button',
					'data-bs-toggle' => 'dropdown',
					'aria-expanded' => 'false',
					'aria-label' => $label,
					'title' => $label
				],
				Icon::getHtml( $icon )
			) .
			Html::rawElement( 'div', [ 'class' => 'dropdown-menu dropdown-menu-end' ], $items )
		);
	}

	private function makeMenuLink( array $link ): string {
		return Html::rawElement(
			'a',
			[ 'class' => 'dropdown-item', 'href' => $link['url'] ] +
				( $link['external'] ? [ 'target' => '_blank', 'rel' => 'noopener' ] : [] ),
			htmlspecialchars( $link['label'] ) . ( $link['external'] ?
				Html::element( 'span', [ 'aria-hidden' => 'true' ], " \u{2197}" ) .
				Html::element( 'span', [ 'class' => 'crosswalk-hidden' ],
					' ' . $this->getSkin()->msg( 'crosswalk-new-tab' )->text() ) : '' )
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
				$this->getAffiliationLinks( $person ) . $items . $display )
		);
	}

	/**
	 * The person's employer and organization, at the top of the user menu. Each has a page here: "NAME"
	 * for the employer and its subpage "NAME/CODE" for the organization.
	 */
	private function getAffiliationLinks( Person $person ): string {
		$employer = $person->getEmployer();
		$org = $person->getOrg();

		$items = $this->makeAffiliationLink( 'briefcase', $employer, $employer ) .
			$this->makeAffiliationLink( 'people', $org, $employer === '' ? '' : "$employer/$org" );

		return $items === '' ? '' : Html::rawElement( 'div', [ 'class' => 'crosswalk-affiliation' ], $items );
	}

	private function makeAffiliationLink( string $icon, string $text, string $page ): string {
		if ( $text === '' ) {
			return '';
		}

		$title = Title::makeTitleSafe( NS_MAIN, $page );
		$label = Icon::getHtml( $icon ) . Html::element( 'span', [], $text );

		if ( !$title ) {
			return Html::rawElement( 'div', [ 'class' => 'dropdown-item-text' ], $label );
		}

		// Extension:DisplayTitle changes a text that is the name of the page, also to the name of the
		// page that it redirects to. The menu always shows the person's own values, so the text comes
		// after the extensions have had their turn.
		$link = MediaWikiServices::getInstance()->getLinkRenderer()
			->makeLink( $title, self::LABEL, [ 'class' => 'dropdown-item' ] );

		return str_replace( '>' . self::LABEL . '<', ">$label<", $link );
	}

	/**
	 * The size of the menu text in the wiki header, set like a browser's zoom.
	 */
	private function getMenuBoostField(): string {
		$skin = $this->getSkin();
		$percent = 100 + $skin->getSettings()->getMenuBoost();
		$label = $skin->msg( 'crosswalk-menu-boost' )->text();
		$buttons = '';

		foreach ( [
			'smaller' => "\u{2212}",
			'reset' => $skin->msg( 'crosswalk-menu-boost-percent' )->numParams( $percent )->text(),
			'larger' => '+'
		] as $name => $text ) {
			// Messages: crosswalk-menu-boost-smaller, crosswalk-menu-boost-reset,
			// crosswalk-menu-boost-larger
			$hint = $skin->msg( "crosswalk-menu-boost-$name" )->text();
			$buttons .= Html::element(
				'button',
				[
					'type' => 'button',
					'class' => "crosswalk-menu-boost-$name",
					'title' => $hint,
					// The percentage is read out as it is.
					'aria-label' => $name === 'reset' ? null : $hint
				],
				$text
			);
		}

		return Html::rawElement( 'div',
			[ 'class' => 'crosswalk-menu-boost', 'role' => 'group', 'aria-label' => $label ],
			Html::element( 'span', [ 'aria-hidden' => 'true' ], $label ) .
			Html::rawElement( 'span', [ 'class' => 'crosswalk-stepper' ], $buttons ) .
			Html::element( 'span', [ 'class' => 'visually-hidden', 'role' => 'status' ] )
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
