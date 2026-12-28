<?php

namespace Skins\Crosswalk\Components;

use MediaWiki\Html\Html;
use MediaWiki\MediaWikiServices;
use Skins\Chameleon\Components\Component;
use Skins\Chameleon\Components\Logo;
use Skins\Crosswalk\Person;

/**
 * The bar above the wiki header: logo, name, mode button and the signed-in person.
 *
 * @license GPL-3.0-or-later
 */
class TopBar extends Component {

	private const NOTIFICATIONS = [ 'notifications-alert', 'notifications-notice' ];

	/** @inheritDoc */
	public function getHtml(): string {
		$logo = new Logo( $this->getSkinTemplate(), null, $this->getIndent() + 1 );
		$tools = $this->getSkinTemplate()->getPersonalTools();

		return $this->indent() . Html::rawElement(
			'div',
			[ 'class' => 'crosswalk-topbar' ],
			$logo->getHtml() .
			Html::element( 'span', [ 'class' => 'crosswalk-name' ], $this->getName() ) .
			Html::rawElement( 'div', [ 'class' => 'crosswalk-topbar-end' ],
				$this->getModeButton() .
				$this->getNotifications( $tools ) .
				$this->getPerson( $tools )
			)
		);
	}

	private function getName(): string {
		$config = $this->getSkin()->getConfig();

		return (string)$config->get( 'CrosswalkName' ) ?: $config->get( 'Sitename' );
	}

	/**
	 * Both labels are sent; the style sheet shows the one that fits the current mode.
	 */
	private function getModeButton(): string {
		$label = fn ( string $mode ) => Html::rawElement(
			'span',
			[ 'class' => "crosswalk-to-$mode" ],
			Html::element( 'span', [ 'class' => 'crosswalk-icon', 'aria-hidden' => 'true' ] ) .
			// Messages: crosswalk-mode-light, crosswalk-mode-dark
			Html::element( 'span', [ 'class' => 'crosswalk-mode-text' ],
				$this->getSkin()->msg( "crosswalk-mode-$mode" )->text() )
		);

		return Html::rawElement(
			'button',
			[ 'type' => 'button', 'class' => 'crosswalk-mode' ],
			$label( 'light' ) . $label( 'dark' )
		);
	}

	private function getNotifications( array $tools ): string {
		$items = '';
		foreach ( self::NOTIFICATIONS as $key ) {
			if ( isset( $tools[$key] ) ) {
				$items .= $this->makeItem( $key, $tools[$key], [] );
			}
		}

		return $items === '' ? '' : Html::rawElement( 'ul', [ 'class' => 'echo-icons' ], $items );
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
		foreach ( $tools as $key => $item ) {
			if ( !in_array( $key, self::NOTIFICATIONS, true ) ) {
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
			Html::rawElement( 'div', [ 'class' => 'dropdown-menu dropdown-menu-end p-personal-tools' ], $items )
		);
	}

	private function makeItem( string $key, array $item, array $options ): string {
		$class = $item['links'][0]['class'] ?? null;
		if ( is_array( $class ) ) {
			$item['links'][0]['class'] = implode( ' ', $class );
		}

		return $this->getSkinTemplate()->makeListItem( $key, $item, $options );
	}
}
