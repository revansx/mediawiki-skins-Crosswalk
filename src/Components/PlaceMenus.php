<?php

namespace Skins\Crosswalk\Components;

use MediaWiki\Html\Html;
use Skins\Chameleon\Components\Component;
use Skins\Crosswalk\Navigation\Navigation;
use Skins\Crosswalk\Navigation\Place;

/**
 * Corporation, region and office, each in a drop-down, in one box at the start of the wiki header.
 * A level that the wiki does not set has none.
 *
 * @license GPL-3.0-or-later
 */
class PlaceMenus extends Component {

	/** @inheritDoc */
	public function getHtml(): string {
		$html = '';
		foreach ( array_keys( Navigation::LEVELS ) as $level ) {
			$places = $this->getSkin()->getNavigation()->getPlaces( $level );
			if ( $places !== [] ) {
				// Each is part of the one before it.
				$html .= $html === '' ? '' :
					Html::element( 'span', [ 'class' => 'crosswalk-part-of', 'aria-hidden' => 'true' ], '\\' );
				$html .= $this->makeMenu( $level, $places );
			}
		}

		return $html === '' ? '' : $this->indent() .
			Html::rawElement( 'div', [ 'class' => 'crosswalk-places' ], $html );
	}

	/**
	 * @param string $level
	 * @param Place[] $places
	 */
	private function makeMenu( string $level, array $places ): string {
		$skin = $this->getSkin();
		// Messages: crosswalk-corporation, crosswalk-region, crosswalk-office
		$name = $skin->msg( "crosswalk-$level" )->text();
		$current = null;
		$items = '';

		foreach ( $places as $place ) {
			$current = $place->isCurrent ? $place : $current;
			$items .= $this->makeItem( $place );
		}

		$text = $current ? $current->short : $name;
		$title = $current ?
			$name . $skin->msg( 'colon-separator' )->text() . $current->getFullName() : $name;

		// There is nothing to choose from.
		if ( $current && count( $places ) === 1 ) {
			return Html::rawElement( 'div', [ 'class' => "nav-item crosswalk-place crosswalk-place-$level" ],
				Html::element( $current->url === null ? 'span' : 'a',
					[ 'class' => 'nav-link', 'href' => $current->url, 'title' => $title, 'aria-label' => $title ],
					$text )
			);
		}

		return Html::rawElement(
			'div',
			[ 'class' => "nav-item dropdown crosswalk-place crosswalk-place-$level" ],
			Html::element( 'a', [
				'href' => '#',
				'role' => 'button',
				'class' => 'nav-link dropdown-toggle',
				'data-bs-toggle' => 'dropdown',
				'data-bs-boundary' => 'viewport',
				// Just below the box, not the button in it
				'data-bs-offset' => '0,6',
				'aria-expanded' => 'false',
				'title' => $title,
				'aria-label' => $title
			], $text ) .
			Html::rawElement( 'div', [ 'class' => 'dropdown-menu' ], $items )
		);
	}

	private function makeItem( Place $place ): string {
		$label = Html::element( 'b', [], $place->short );
		if ( $place->getFullName() !== $place->short ) {
			$label .= Html::element( 'span', [ 'class' => 'visually-hidden' ], ' - ' ) .
				Html::element( 'span', [], $place->long );
		}

		return Html::rawElement(
			$place->url === null ? 'span' : 'a',
			[
				'class' => 'dropdown-item',
				'href' => $place->url,
				'aria-current' => $place->isCurrent ? 'true' : null
			],
			$label
		);
	}
}
