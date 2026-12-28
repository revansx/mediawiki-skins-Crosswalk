<?php

namespace Skins\Crosswalk;

use MediaWiki\Config\Config;
use MediaWiki\Registration\ExtensionRegistry;
use MediaWiki\User\User;
use SMW\DataItems\Blob;
use SMW\DataItems\Property;
use SMW\DataItems\WikiPage;
use SMW\StoreFactory;
use Wikimedia\ObjectCache\WANObjectCache;

/**
 * What the skin shows about the signed-in person.
 *
 * @license GPL-3.0-or-later
 */
class Person {

	private const CACHE_SECONDS = 300;

	public function __construct(
		private readonly User $user,
		private readonly Config $config,
		private readonly WANObjectCache $cache
	) {
	}

	/**
	 * The name in the chosen property, else the real name of the account, else the user name.
	 */
	public function getName(): string {
		return $this->getValues()['name'] ?: $this->user->getRealName() ?: $this->user->getName();
	}

	/**
	 * First letters of the first and last names, such as "AL" for "Ada K. Lovelace".
	 */
	public function getInitials(): string {
		$words = preg_split( '/[\s_]+/u', $this->getName(), -1, PREG_SPLIT_NO_EMPTY );
		$first = mb_substr( $words[0] ?? '', 0, 1 );
		$last = count( $words ) > 1 ? mb_substr( end( $words ), 0, 1 ) : '';

		return mb_strtoupper( $first . $last );
	}

	/**
	 * Organization code and employer, such as "(AB-12) Example Company". Empty if neither is known.
	 */
	public function getAffiliation(): string {
		[ 'org' => $org, 'employer' => $employer ] = $this->getValues();

		return trim( ( $org === '' ? '' : "($org) " ) . $employer );
	}

	/**
	 * @return string[] With "name", "org" and "employer", each empty if not known
	 */
	private function getValues(): array {
		$properties = [
			'name' => (string)$this->config->get( 'CrosswalkNameProperty' ),
			'org' => (string)$this->config->get( 'CrosswalkOrgProperty' ),
			'employer' => (string)$this->config->get( 'CrosswalkEmployerProperty' )
		];

		if ( implode( '', $properties ) === '' || !ExtensionRegistry::getInstance()->isLoaded( 'SemanticMediaWiki' ) ) {
			return array_fill_keys( array_keys( $properties ), '' );
		}

		return $this->cache->getWithSetCallback(
			$this->cache->makeKey( 'crosswalk-person', $this->user->getId(), md5( implode( '|', $properties ) ) ),
			self::CACHE_SECONDS,
			fn () => array_map( [ $this, 'readProperty' ], $properties ),
			[ 'pcTTL' => WANObjectCache::TTL_PROC_LONG ]
		);
	}

	private function readProperty( string $label ): string {
		if ( $label === '' ) {
			return '';
		}

		try {
			$values = StoreFactory::getStore()->getPropertyValues(
				WikiPage::newFromTitle( $this->user->getUserPage() ),
				Property::newFromUserLabel( $label )
			);
		} catch ( \SMW\Exception\DataItemException $e ) {
			// The setting does not name a usable property.
			return '';
		}

		$value = reset( $values );

		if ( $value instanceof Blob ) {
			return trim( $value->getString() );
		}

		// Until a property's type is declared, Semantic MediaWiki stores its values as page names.
		return $value instanceof WikiPage ? str_replace( '_', ' ', $value->getDBkey() ) : '';
	}
}
