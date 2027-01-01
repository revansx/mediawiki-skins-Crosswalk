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

	/** Percentages added to the size of the menu text in the wiki header: 40 to 200% of the usual size */
	public const MIN_MENU_BOOST = -60;
	public const MAX_MENU_BOOST = 100;
	public const MENU_BOOST_STEP = 5;

	/** What the toggle can be set to */
	public const CHOICES = [ 'site', 'process' ];

	/** The toggle is a link with this query parameter for people without JavaScript. */
	public const CHOICE_PARAMETER = 'crosswalk-by';

	/** The notes at the top of Page Comments and of the Page Menu, by the pane they are in */
	public const NOTES = [ 'comments' => 'note', 'menu' => 'menunote' ];

	/** A note shows whole or as one line */
	public const NOTE_STATES = [ 'open', 'closed' ];

	/** The icons beside the user menu and the page tools, each with the setting for its default */
	public const ICONS = [
		'report' => 'CrosswalkReportMenu',
		'help' => 'CrosswalkHelpMenu',
		'watch' => 'CrosswalkWatchButton',
		'history' => 'CrosswalkHistoryButton',
		'purge' => 'CrosswalkPurgeButton'
	];

	public const PANES = [ 'menu', 'comments' ];
	public const WIDTH = 480;
	public const MIN_WIDTH = 280;
	public const MAX_WIDTH = 900;

	/** @var string[] */
	private array $values = [];

	/**
	 * @param Config $config
	 * @param WebRequest $request
	 * @param bool $isSignedIn Signed-out readers cannot choose a mode, text size or icons and
	 *  always get the default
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

		return in_array( $default, self::MODES, true ) ? $default : 'mixed';
	}

	/**
	 * @return int From self::MIN_MENU_BOOST to self::MAX_MENU_BOOST, in steps of self::MENU_BOOST_STEP
	 */
	public function getMenuBoost(): int {
		$chosen = $this->isSignedIn ? $this->values['boost'] ?? '' : '';

		$isValid = $chosen === (string)(int)$chosen &&
			$chosen >= self::MIN_MENU_BOOST && $chosen <= self::MAX_MENU_BOOST &&
			$chosen % self::MENU_BOOST_STEP === 0;

		return $isValid ? (int)$chosen : 0;
	}

	/**
	 * @return string One of self::CHOICES
	 */
	public function getChoice(): string {
		$chosen = $this->values['by'] ?? '';

		return in_array( $chosen, self::CHOICES, true ) ? $chosen : 'site';
	}

	/**
	 * @param string $name One of the keys of self::ICONS
	 */
	public function isIconShown( string $name ): bool {
		$chosen = $this->isSignedIn ? $this->values[$name] ?? '' : '';

		return match ( $chosen ) {
			'show' => true,
			'hide' => false,
			default => (bool)$this->config->get( self::ICONS[$name] )
		};
	}

	/**
	 * @return string[]
	 */
	public function getHiddenIcons(): array {
		return array_values( array_filter( array_keys( self::ICONS ), fn ( $name ) => !$this->isIconShown( $name ) ) );
	}

	/**
	 * @return string[] For people who have not chosen
	 */
	public function getDefaultHiddenIcons(): array {
		return array_keys( array_filter( self::ICONS, fn ( $setting ) => !$this->config->get( $setting ) ) );
	}

	/**
	 * @param string $pane One of self::PANES
	 * @return string One of self::NOTE_STATES
	 */
	public function getNoteState( string $pane ): string {
		$chosen = $this->values[self::NOTES[$pane]] ?? '';

		return in_array( $chosen, self::NOTE_STATES, true ) ? $chosen : 'open';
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
