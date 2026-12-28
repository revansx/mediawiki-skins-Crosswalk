<?php

namespace Skins\Crosswalk;

use Skins\Chameleon\Chameleon;

/**
 * Chameleon with Crosswalk's own page layout and page parts.
 *
 * @license GPL-3.0-or-later
 */
class SkinCrosswalk extends Chameleon {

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
}
