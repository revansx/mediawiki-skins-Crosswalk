<?php

namespace Skins\Crosswalk\Components;

use MediaWiki\Html\Html;
use MediaWiki\MediaWikiServices;
use Skins\Chameleon\Components\NavMenu;
use Skins\Crosswalk\Navigation\SidebarSections;

/**
 * The menus of MediaWiki:Sidebar. One with sections has them side by side, each below its heading.
 *
 * @license GPL-3.0-or-later
 */
class SidebarMenus extends NavMenu {

	private ?SidebarSections $sections = null;

	/** The menu that is being built, if it is a drop-down */
	private ?string $menu = null;

	/** @inheritDoc */
	protected function getDropdownForNavMenu( $menuName, $menuDescription, $flatten = false ) {
		$this->menu = $flatten ? null : (string)$menuName;

		return parent::getDropdownForNavMenu( $menuName, $menuDescription, $flatten );
	}

	/** @inheritDoc */
	protected function buildMenuItemsForDropdownMenu( $menuDescription, $indent = 0 ) {
		if ( $this->menu === null || !$this->hasSubmenuItems( $menuDescription ) ) {
			return parent::buildMenuItemsForDropdownMenu( $menuDescription, $indent );
		}

		$navigation = $this->getSkin()->getNavigation();
		$this->sections ??= new SidebarSections(
			$this->getSkin()->getContext(),
			MediaWikiServices::getInstance()->getMessageCache(),
			array_merge( $navigation->getPlaceNames(), $navigation->getExtraHeadings() )
		);
		$sections = $this->sections->getSections( $this->menu, $menuDescription['content'] );

		if ( count( $sections ) === 1 && $sections[0]['name'] === null ) {
			return parent::buildMenuItemsForDropdownMenu( $menuDescription, $indent );
		}

		$icons = (array)$this->getSkin()->getConfig()->get( 'CrosswalkMenuIcons' );
		$html = '';
		$columns = '';

		foreach ( $sections as $section ) {
			$name = $section['name'];
			$links = $section['items'] === [] ? '' :
				parent::buildMenuItemsForDropdownMenu( [ 'content' => $section['items'] ] + $menuDescription, $indent );

			if ( $name === null ) {
				$html = Html::rawElement( 'div', [ 'role' => 'group' ], $links );
				continue;
			}

			$label = ( isset( $icons[$name] ) ? Icon::getHtml( (string)$icons[$name] ) : '' ) .
				Html::element( 'span', [], $name );
			$columns .= Html::rawElement( 'div', [ 'role' => 'group', 'aria-label' => $name ],
				Html::rawElement(
					'div',
					[ 'class' => 'dropdown-header', 'aria-hidden' => $section['link'] ? null : 'true' ],
					$section['link'] ? Html::rawElement( 'a',
						array_intersect_key( $section['link'], [ 'href' => 1, 'rel' => 1, 'target' => 1 ] ), $label ) :
						$label
				) . $links
			);
		}

		return $html . Html::rawElement( 'div', [ 'class' => 'crosswalk-columns' ], $columns );
	}
}
