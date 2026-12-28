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

	public const MODES = [ 'dark', 'light', 'auto' ];

	/** @var string[] */
	private array $values = [];

	public function __construct( private readonly Config $config, WebRequest $request ) {
		$cookie = $request->getCookie( self::COOKIE, '' );

		if ( is_string( $cookie ) ) {
			parse_str( $cookie, $values );
			$this->values = array_filter( $values, 'is_string' );
		}
	}

	/**
	 * @return string One of self::MODES
	 */
	public function getMode(): string {
		$chosen = $this->values['mode'] ?? '';

		return in_array( $chosen, self::MODES, true ) ? $chosen : $this->getDefaultMode();
	}

	public function getDefaultMode(): string {
		$default = $this->config->get( 'CrosswalkDefaultMode' );

		return in_array( $default, self::MODES, true ) ? $default : 'dark';
	}
}
