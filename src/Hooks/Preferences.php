<?php

namespace Skins\Crosswalk\Hooks;

use MediaWiki\Context\RequestContext;
use MediaWiki\Html\Html;
use MediaWiki\Preferences\Hook\GetPreferencesHook;
use Skins\Crosswalk\Settings;
use Skins\Crosswalk\SkinCrosswalk;

/**
 * @license GPL-3.0-or-later
 */
class Preferences implements GetPreferencesHook {

	/**
	 * Checkboxes for the icons. They are not preferences of this wiki: like the other choices of the
	 * skin they are in a cookie for all wikis of the server, and icons.js stores them at once.
	 *
	 * @inheritDoc
	 */
	public function onGetPreferences( $user, &$preferences ) {
		$skin = RequestContext::getMain()->getSkin();
		if ( !$skin instanceof SkinCrosswalk ) {
			return;
		}

		$boxes = '';
		foreach ( Settings::ICONS as $name => $setting ) {
			$boxes .= Html::rawElement( 'label', [],
				Html::element( 'input', [
					'type' => 'checkbox',
					'data-crosswalk-icon' => $name,
					'checked' => $skin->getSettings()->isIconShown( $name ),
					// Until the script is there
					'disabled' => true
				] ) .
				// Messages: crosswalk-pref-report, crosswalk-pref-help, crosswalk-pref-watch,
				// crosswalk-pref-history, crosswalk-pref-purge
				Html::element( 'span', [], $skin->msg( "crosswalk-pref-$name" )->text() )
			);
		}

		$preferences['crosswalk-icons'] = [
			'type' => 'info',
			'raw' => true,
			'section' => 'rendering/crosswalk',
			'label-message' => 'crosswalk-pref-icons',
			'help-message' => 'crosswalk-pref-icons-help',
			'default' => Html::rawElement( 'div', [ 'class' => 'crosswalk-icon-choices' ], $boxes )
		];
	}
}
