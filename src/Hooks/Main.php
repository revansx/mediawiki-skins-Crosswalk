<?php

namespace Skins\Crosswalk\Hooks;

use MediaWiki\Hook\GetDoubleUnderscoreIDsHook;
use MediaWiki\Hook\SkinAddFooterLinksHook;
use MediaWiki\Html\Html;
use MediaWiki\Output\Hook\GetCacheVaryCookiesHook;
use MediaWiki\Output\Hook\OutputPageParserOutputHook;
use MediaWiki\Output\OutputPage;
use MediaWiki\Registration\ExtensionRegistry;
use Skin;
use Skins\Crosswalk\Settings;
use Skins\Crosswalk\SkinCrosswalk;

/**
 * @license GPL-3.0-or-later
 */
class Main implements
	SkinAddFooterLinksHook,
	GetCacheVaryCookiesHook,
	GetDoubleUnderscoreIDsHook,
	OutputPageParserOutputHook
{

	/** The word __WIDE__, see Crosswalk.magic.php. Also the name of the page property. */
	private const WIDE = 'crosswalk_wide';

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

	/** @inheritDoc */
	public function onGetDoubleUnderscoreIDs( &$doubleUnderscoreIDs ) {
		$doubleUnderscoreIDs[] = self::WIDE;
	}

	/** @inheritDoc */
	public function onOutputPageParserOutput( $outputPage, $parserOutput ): void {
		if ( !$outputPage->getSkin() instanceof SkinCrosswalk ) {
			return;
		}

		$this->allowComments( $outputPage );

		// The script variable is for init.js: VisualEditor saves without loading the page again.
		// Other texts on the page, such as notices, come here too and must not undo the page's own word.
		if ( $parserOutput->getPageProperty( self::WIDE ) !== null ) {
			$outputPage->addBodyClasses( 'crosswalk-wide' );
			$outputPage->addJsConfigVars( 'wgCrosswalkWide', true );
		} elseif ( !isset( $outputPage->getJsConfigVars()['wgCrosswalkWide'] ) ) {
			$outputPage->addJsConfigVars( 'wgCrosswalkWide', false );
		}
	}

	/**
	 * CommentStreams can be set to leave comments to pages that ask for them. Page Comments then
	 * would be missing on all others. CommentStreams has no other way to allow them than its
	 * setting, which it reads after this. The change lasts for this page view only, and other
	 * skins do not get a stream at the end of every page.
	 */
	private function allowComments( OutputPage $outputPage ): void {
		$config = $outputPage->getConfig();

		if ( $config->get( 'CrosswalkPageComments' ) &&
			ExtensionRegistry::getInstance()->isLoaded( 'CommentStreams' ) &&
			$config->get( 'CommentStreamsAllowedNamespaces' ) === -1
		) {
			$GLOBALS['wgCommentStreamsAllowedNamespaces'] = $config->get( 'CrosswalkCommentsNamespaces' ) ??
				$config->get( 'ContentNamespaces' );
		}
	}
}
