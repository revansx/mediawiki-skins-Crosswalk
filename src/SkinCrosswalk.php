<?php

namespace Skins\Crosswalk;

use MediaWiki\Html\Html;
use MediaWiki\MediaWikiServices;
use MediaWiki\Output\OutputPage;
use MediaWiki\Title\Title;
use Skins\Chameleon\Chameleon;
use Skins\Crosswalk\Navigation\MenuPages;
use Skins\Crosswalk\Navigation\Navigation;
use Skins\Crosswalk\Navigation\Place;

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

	private ?Policy $policy = null;

	/** @inheritDoc */
	public $stylename = 'Crosswalk';

	private ?Navigation $navigation = null;

	private ?Settings $settings = null;

	private ?string $boardDescription = null;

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

	public function getSettings(): Settings {
		return $this->settings ??= new Settings(
			$this->getConfig(), $this->getRequest(), $this->getUser()->isRegistered() );
	}

	/**
	 * The description of a talk page, which PageContent takes out of the page for the right pane.
	 *
	 * @return string|null HTML
	 */
	public function getBoardDescription(): ?string {
		return $this->boardDescription;
	}

	public function setBoardDescription( string $html ): void {
		$this->boardDescription = $html;
	}

	/**
	 * Where the logo and the name in the top bar lead.
	 */
	public function getHomeUrl(): string {
		$title = Title::newFromText( (string)$this->getConfig()->get( 'CrosswalkHomePage' ) );

		return ( $title ?? Title::newMainPage() )->getLinkURL();
	}

	/**
	 * Address in $wgCrosswalkSiteLogoLink, a web address or a page. Null if the logo links to the
	 * home page like the name.
	 */
	public function getLogoUrl(): ?string {
		return Place::getAddress( (string)$this->getConfig()->get( 'CrosswalkSiteLogoLink' ) );
	}

	public function getNavigation(): Navigation {
		$services = MediaWikiServices::getInstance();

		return $this->navigation ??= new Navigation(
			$this->getContext(),
			new MenuPages(
				$services->getWikiPageFactory(),
				$services->getMessageCache(),
				$services->getUserGroupManager(),
				$services->getHookContainer()
			),
			$services->getInterwikiLookup(),
			$services->getNamespaceInfo()
		);
	}

	/**
	 * The person's choices are on the html element from the start, so a page never flashes the
	 * wrong colors or jumps when a pane is pinned open.
	 *
	 * @inheritDoc
	 */
	public function getHtmlElementAttributes() {
		$settings = $this->getSettings();
		$style = "--crosswalk-marking-height:{$this->getMarkingHeight()}px";
		$attributes = [
			'data-crosswalk-mode' => $settings->getMode(),
			'data-crosswalk-by' => $settings->getChoice()
		];
		if ( $this->getConfig()->get( 'CrosswalkPrintAllTabs' ) ) {
			$attributes['data-crosswalk-print-tabs'] = 'all';
		}

		$style .= ';--crosswalk-menu-scale:' . ( 1 + $settings->getMenuBoost() / 100 );

		$menuWidth = (int)$this->getConfig()->get( 'CrosswalkMenuItemMaxWidth' );
		$style .= $menuWidth > 0 ?
			";--crosswalk-menu-item-width:{$menuWidth}px" :
			';--crosswalk-menu-item-width:none;--crosswalk-menu-item-wrap:nowrap';

		foreach ( Settings::PANES as $name ) {
			$pane = $settings->getPane( $name );
			$style .= ";--crosswalk-$name-width:{$pane['width']}px";
			$attributes["data-crosswalk-$name"] =
				trim( ( $pane['pin'] ? 'pin ' : '' ) . ( $pane['room'] ? 'room' : '' ) );
		}
		foreach ( Settings::NOTES as $pane => $note ) {
			$attributes["data-crosswalk-$note"] = $settings->getNoteState( $pane );
		}

		$attributes['data-crosswalk-hide'] = implode( ' ', $settings->getHiddenIcons() );

		return parent::getHtmlElementAttributes() + [ 'style' => $style ] + $attributes;
	}

	/** @inheritDoc */
	public function initPage( OutputPage $out ) {
		parent::initPage( $out );

		// A shared cache can hand out a page made for someone with other choices. This corrects it
		// before anything is drawn.
		$script = file_get_contents( dirname( __DIR__ ) . '/resources/start.js' );
		$out->addHeadItem( 'crosswalk-start', Html::inlineScript(
			'(' . rtrim( trim( $script ), ';' ) . ')(' . json_encode( $this->getSettings()->getDefaultMode() ) . ',' .
			json_encode( $this->getUser()->isRegistered() ) . ',' .
			json_encode( $this->getSettings()->getDefaultHiddenIcons() ) . ')'
		) );
		$out->addHeadItem( 'crosswalk-rescue', Html::inlineScript(
			'(' . trim( file_get_contents( dirname( __DIR__ ) . '/resources/rescue.js' ) ) . ')()'
		) );

		$nameStyle = $this->getNameStyle();
		if ( $nameStyle !== '' ) {
			$out->addHeadItem( 'crosswalk-name', Html::inlineStyle( $nameStyle ) );
		}

		if ( $this->getUser()->isRegistered() && $this->getConfig()->get( 'CrosswalkSunEnabled' ) ) {
			$out->addJsConfigVars( 'wgCrosswalkKeepActive', true );
		}

		$marking = $this->getPolicy()->text;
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

	/**
	 * The font of the name in the top bar, if the wiki sets one.
	 */
	private function getNameStyle(): string {
		$file = trim( (string)$this->getConfig()->get( 'CrosswalkNameFontFile' ) );
		$fonts = array_filter(
			array_map( 'trim', explode( ',', (string)$this->getConfig()->get( 'CrosswalkNameFont' ) ) ),
			static fn ( string $font ) => $font !== ''
		);
		$style = '';

		if ( $file !== '' ) {
			$style = '@font-face{font-family:"Crosswalk Name";font-display:swap;src:url("' .
				$this->escapeCssString( $file ) . '")}';
			array_unshift( $fonts, 'Crosswalk Name' );
		}

		if ( !$fonts ) {
			return '';
		}

		$list = implode( ',', array_map( fn ( string $font ) => '"' . $this->escapeCssString( $font ) . '"', $fonts ) );

		// Many display fonts have one weight only. A browser would smear it to make a bold one.
		return $style . ".crosswalk-topbar .crosswalk-name{font-family:$list,var(--crosswalk-font);font-synthesis:none}";
	}

	/** @inheritDoc */
	public function addSkinModulesToOutput() {
		parent::addSkinModulesToOutput();
		$this->getOutput()->addModules( 'skins.crosswalk' );
	}

	/**
	 * The name in the top bar: from MediaWiki:Crosswalk-name, or from the setting if there is no such
	 * page, or if it is empty or "-".
	 */
	public function getFamilyName(): string {
		$message = $this->msg( 'crosswalk-name' );

		return $message->isDisabled() ? (string)$this->getConfig()->get( 'CrosswalkName' ) : $message->text();
	}

	public function getPolicy(): Policy {
		return $this->policy ??= Policy::newFromConfig( $this->getConfig() );
	}

	private function getMarkingHeight(): int {
		return $this->getPolicy()->text === '' ? 0 : self::MARKING_HEIGHT;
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
