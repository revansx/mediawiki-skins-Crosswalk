<?php

namespace Skins\Crosswalk\Components;

use MediaWiki\Html\Html;
use Skins\Chameleon\Components\Component;

/**
 * The information marking at the very top of the page, in the colors of the wiki's policy.
 *
 * @license GPL-3.0-or-later
 */
class Marking extends Component {

	/** @inheritDoc */
	public function getHtml(): string {
		$policy = $this->getSkin()->getPolicy();

		if ( $policy->text === '' ) {
			return '';
		}

		$url = $policy->getUrl();

		return $this->indent() . Html::rawElement(
			'div',
			[
				'class' => 'crosswalk-marking',
				'style' => $policy->getStyle() ?: null,
				'role' => 'note',
				'aria-label' => $this->getSkin()->msg( 'crosswalk-marking-label' )->text()
			],
			$url === null ? htmlspecialchars( $policy->text ) : Html::element( 'a', [
				'href' => $url,
				'title' => $this->getSkin()->msg( 'crosswalk-marking-link' )->text()
			], $policy->text )
		);
	}
}
