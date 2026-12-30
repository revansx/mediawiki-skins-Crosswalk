<?php

namespace Skins\Crosswalk\Hooks;

use MediaWiki\Hook\SkinAddFooterLinksHook;
use MediaWiki\Html\Html;
use MediaWiki\Output\Hook\GetCacheVaryCookiesHook;
use Skin;
use Skins\Crosswalk\Settings;
use Skins\Crosswalk\SkinCrosswalk;

/**
 * @license GPL-3.0-or-later
 */
class Main implements SkinAddFooterLinksHook, GetCacheVaryCookiesHook {

	/** @inheritDoc */
	public function onSkinAddFooterLinks( Skin $skin, string $key, array &$footerItems ) {
		if ( $key !== 'places' || !$skin instanceof SkinCrosswalk ) {
			return;
		}

		$number = 0;
		foreach ( (array)$skin->getConfig()->get( 'CrosswalkFooterLinks' ) as $label => $url ) {
			if ( is_string( $url ) && preg_match( '#^(https?://|mailto:|/(?!/))#i', $url ) ) {
				// As in MediaWiki:Sidebar, a label can be the name of an interface message.
				$message = preg_match( '/^[a-z][\w-]*$/', (string)$label ) ? $skin->msg( $label ) : null;
				$footerItems['crosswalk-' . ++$number] = Html::element( 'a', [ 'href' => $url ],
					$message?->exists() ? $message->text() : (string)$label );
			}
		}
	}

	/** @inheritDoc */
	public function onGetCacheVaryCookies( $out, &$cookies ) {
		$cookies[] = Settings::COOKIE;
	}
}
