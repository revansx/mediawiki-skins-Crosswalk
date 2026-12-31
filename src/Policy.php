<?php

namespace Skins\Crosswalk;

use MediaWiki\Config\Config;
use MediaWiki\WikiMap\WikiMap;
use Skins\Crosswalk\Navigation\Place;

/**
 * The content use policy of this wiki: the text and the colors of the stripe at the top,
 * and the page that explains it.
 *
 * @license GPL-3.0-or-later
 */
class Policy {

	/**
	 * @param string $text Empty shows no stripe
	 * @param string $color Of the text, as in CSS. Empty is the one in palette.less.
	 * @param string $background Likewise
	 * @param string $link Web address or page that explains the policy
	 */
	private function __construct(
		public readonly string $text,
		public readonly string $color = '',
		public readonly string $background = '',
		private readonly string $link = ''
	) {
	}

	/**
	 * The policy that this wiki's entry in the list of sites names. Without one, or if it is not
	 * known, the general marking shows, so that a mistake cannot remove a marking.
	 */
	public static function newFromConfig( Config $config ): self {
		$site = (array)$config->get( 'CrosswalkSites' );
		$site = $site[(string)$config->get( 'CrosswalkThisSite' ) ?: WikiMap::getCurrentWikiId()] ?? null;
		$id = is_array( $site ) ? (string)( array_values( $site )[4] ?? '' ) : '';
		$policy = ( (array)$config->get( 'CrosswalkPolicies' ) )[$id] ?? null;

		return $policy === null ?
			new self( trim( (string)$config->get( 'CrosswalkMarking' ) ) ) :
			new self( ...array_map(
				static fn ( $part ) => trim( (string)$part ),
				array_slice( array_pad( array_values( (array)$policy ), 1, '' ), 0, 4 )
			) );
	}

	public function getUrl(): ?string {
		return Place::getAddress( $this->link );
	}

	/**
	 * @return string For a style attribute
	 */
	public function getStyle(): string {
		return ( $this->color === '' ? '' : "color:{$this->color};" ) .
			( $this->background === '' ? '' : "background:{$this->background};" );
	}
}
