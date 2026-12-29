<?php

namespace Skins\Crosswalk;

use MediaWiki\Config\Config;
use MediaWiki\Request\WebRequest;

/**
 * The display choices a person makes, kept in one browser cookie.
 *
 * This class and resources/settings.js are the only places that know how they are stored.
 *
 * @license GPL-3.0-or-later
 */
class Settings {

	public const COOKIE = 'crosswalk';

	public const MODES = [ 'dark', 'light', 'mixed', 'auto' ];

	/** Percentages added to the size of the menu text in the wiki header */
	public const MENU_BOOSTS = [ 0, 10, 20, 30, 40, 50 ];

	/** What the toggle can be set to */
	public const CHOICES = [ 'site', 'tool' ];

	/** The toggle is a link with this query parameter for people without JavaScript. */
	public const CHOICE_PARAMETER = 'crosswalk-by';

	public const PANES = [ 'menu', 'comments' ];
	public const WIDTH = 480;
	public const MIN_WIDTH = 280;
	public const MAX_WIDTH = 900;

	/** @var string[] */
	private array $values = [];

	/**
	 * @param Config $config
	 * @param WebRequest $request
	 * @param bool $isSignedIn Signed-out readers cannot choose a mode or text size and always get the default
	 */
	public function __construct(
		private readonly Config $config,
		WebRequest $request,
		private readonly bool $isSignedIn
	) {
		$cookie = $request->getCookie( self::COOKIE, '' );

		if ( is_string( $cookie ) ) {
			parse_str( $cookie, $values );
			$this->values = array_filter( $values, 'is_string' );
		}

		$choice = $request->getRawVal( self::CHOICE_PARAMETER );
		if ( $choice !== null ) {
			$this->values['by'] = $choice;
		}
	}

	/**
	 * @return string One of self::MODES
	 */
	public function getMode(): string {
		$chosen = $this->isSignedIn ? $this->values['mode'] ?? '' : '';

		return in_array( $chosen, self::MODES, true ) ? $chosen : $this->getDefaultMode();
	}

	public function getDefaultMode(): string {
		$default = $this->config->get( 'CrosswalkDefaultMode' );

		return in_array( $default, self::MODES, true ) ? $default : 'dark';
	}

	/**
	 * @return int One of self::MENU_BOOSTS
	 */
	public function getMenuBoost(): int {
		$chosen = $this->isSignedIn ? $this->values['boost'] ?? '' : '';

		return in_array( $chosen, array_map( 'strval', self::MENU_BOOSTS ), true ) ? (int)$chosen : 0;
	}

	/**
	 * @return string One of self::CHOICES
	 */
	public function getChoice(): string {
		$chosen = $this->values['by'] ?? '';

		return in_array( $chosen, self::CHOICES, true ) ? $chosen : 'site';
	}

	/**
	 * Stored as "pin,room,width", such as "1,0,480".
	 *
	 * @param string $name One of self::PANES
	 * @return array With "pin", "room" and "width"
	 */
	public function getPane( string $name ): array {
		$isValid = preg_match( '/^([01]),([01]),(\d{3})$/D', $this->values[$name] ?? '', $match ) &&
			$match[3] >= self::MIN_WIDTH && $match[3] <= self::MAX_WIDTH;

		return [
			'pin' => $isValid && $match[1] === '1',
			'room' => $isValid && $match[2] === '1',
			'width' => $isValid ? (int)$match[3] : self::WIDTH
		];
	}
}
