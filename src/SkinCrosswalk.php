<?php

namespace Skins\Crosswalk;

use MediaWiki\Html\Html;
use MediaWiki\Output\OutputPage;
use Skins\Chameleon\Chameleon;

/**
 * Chameleon with Crosswalk's own page layout and page parts.
 *
 * @license GPL-3.0-or-later
 */
class SkinCrosswalk extends Chameleon {

	/** Heights in pixels of the parts of the header, as the style sheets draw them */
	private const MARKING_HEIGHT = 18;
	private const BARS_HEIGHT = 120;

	/** @inheritDoc */
	public $skinname = 'crosswalk';

	/** @inheritDoc */
	public $stylename = 'Crosswalk';

	/**
	 * @param array $options Skin options from skin.json
	 */
	public function __construct( array $options ) {
		parent::__construct( $options + [ 'menus' => Chameleon::getSupportedMenus() ] );
	}

	/** @inheritDoc */
	protected function getLayoutFilePath() {
		return dirname( __DIR__ ) . '/layouts/crosswalk.xml';
	}

	/**
	 * Pages also carry the class "skin-chameleon", so styles that extensions and wikis
	 * wrote for Chameleon keep applying.
	 *
	 * @inheritDoc
	 */
	public function getPageClasses( $title ) {
		return parent::getPageClasses( $title ) . ' skin-chameleon';
	}

	/**
	 * The mode is on the html element from the start, so a page never flashes the wrong colors.
	 *
	 * @inheritDoc
	 */
	public function getHtmlElementAttributes() {
		$marking = $this->getMarkingHeight();

		return parent::getHtmlElementAttributes() + [
			'style' => "--crosswalk-marking-height:{$marking}px",
			'data-crosswalk-mode' => ( new Settings( $this->getConfig(), $this->getRequest() ) )->getMode()
		];
	}

	/** @inheritDoc */
	public function initPage( OutputPage $out ) {
		parent::initPage( $out );

		// A shared cache can hand out a page made for someone with another mode. This corrects it
		// before anything is drawn. See Settings and resources/settings.js for the cookie's format.
		$out->addHeadItem( 'crosswalk-mode', Html::inlineScript(
			'(function(m){if(m)document.documentElement.setAttribute("data-crosswalk-mode",m[1])})' .
			'(decodeURIComponent((document.cookie.match(/(?:^|; )' . Settings::COOKIE . '=([^;]*)/)||[])[1]||"")' .
			'.match(/(?:^|&)mode=(' . implode( '|', Settings::MODES ) . ')(?:&|$)/))'
		) );

		$marking = (string)$this->getConfig()->get( 'CrosswalkMarking' );
		if ( $marking !== '' ) {
			// In the top margin of every printed sheet after the first, which has the banner itself.
			$out->addHeadItem( 'crosswalk-print', Html::inlineStyle(
				'@page{margin:18mm 12mm 14mm;@top-center{content:"' . $this->escapeCssString( $marking ) .
				'";font:700 11pt sans-serif}}@page :first{@top-center{content:none}}',
				'print'
			) );
		}

		// VisualEditor's toolbar stops below the header, which stays in place while the page scrolls.
		$out->addJsConfigVars( 'wgVisualEditorToolbarScrollOffset', $this->getMarkingHeight() + self::BARS_HEIGHT );
	}

	/** @inheritDoc */
	public function addSkinModulesToOutput() {
		parent::addSkinModulesToOutput();
		$this->getOutput()->addModules( 'skins.crosswalk' );
	}

	private function getMarkingHeight(): int {
		return $this->getConfig()->get( 'CrosswalkMarking' ) === '' ? 0 : self::MARKING_HEIGHT;
	}

	/**
	 * Writes everything but letters, digits and spaces as a CSS escape.
	 */
	private function escapeCssString( string $text ): string {
		return preg_replace_callback(
			'/[^A-Za-z0-9 ]/u',
			static fn ( array $match ) => sprintf( '\\%06X', mb_ord( $match[0] ) ),
			$text
		) ?? '';
	}
}
