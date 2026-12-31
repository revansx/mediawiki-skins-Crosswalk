<?php

namespace Skins\Crosswalk\Navigation;

use MediaWiki\Title\Title;

/**
 * A corporation, region or office: the levels above the sites.
 *
 * @license GPL-3.0-or-later
 */
class Place {

	/**
	 * @param string $short
	 * @param string $long
	 * @param string|null $url Where choosing it leads
	 * @param bool $isCurrent Whether this wiki is in it
	 */
	public function __construct(
		public readonly string $short,
		public readonly string $long,
		public readonly ?string $url,
		public readonly bool $isCurrent
	) {
	}

	public function getFullName(): string {
		return $this->long === '' || $this->long === $this->short ? $this->short : "{$this->short} - {$this->long}";
	}

	/**
	 * @param string $link A web address or a page, as in the settings
	 * @return string|null Null if it is neither
	 */
	public static function getAddress( string $link ): ?string {
		$link = trim( $link );

		return preg_match( '#^(https?:)?//#i', $link ) ? $link : Title::newFromText( $link )?->getLinkURL();
	}
}
