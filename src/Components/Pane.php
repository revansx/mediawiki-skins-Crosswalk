<?php

namespace Skins\Crosswalk\Components;

use MediaWiki\Html\Html;
use Skins\Chameleon\Components\Component;
use Skins\Crosswalk\Settings;

/**
 * A pane at the side of the page: a thin bar that opens.
 *
 * @license GPL-3.0-or-later
 */
abstract class Pane extends Component {

	/**
	 * @param string $element Name of the HTML element
	 * @param string $name One of Settings::PANES, also the name of the icon
	 * @param string $countLabel What the number on the closed bar counts, for screen readers
	 * @param int $count
	 * @param string $content HTML
	 * @param string|null $title Instead of the pane's own name
	 * @param string|null $icon Instead of the pane's own icon
	 */
	protected function makePane(
		string $element, string $name, string $countLabel, int $count, string $content,
		?string $title = null, ?string $icon = null
	): string {
		$skin = $this->getSkin();
		// Messages: crosswalk-page-menu, crosswalk-page-comments
		$title ??= $skin->msg( "crosswalk-page-$name" )->text();

		$button = Html::rawElement(
			'button',
			[
				'type' => 'button',
				'class' => 'crosswalk-pane-bar',
				'aria-expanded' => 'false',
				'aria-controls' => "crosswalk-$name"
			],
			Icon::getHtml( $icon ?? $name ) .
			Html::rawElement( 'span', [ 'class' => 'crosswalk-count', 'hidden' => $count === 0 ],
				Html::element( 'b', [], (string)$count ) .
				Html::element( 'span', [ 'class' => 'crosswalk-hidden' ], $countLabel )
			) .
			Html::element( 'span', [ 'class' => 'crosswalk-pane-name' ], $title )
		);

		$head = Html::rawElement( 'div', [ 'class' => 'crosswalk-pane-head' ],
			Html::element( 'h2', [], $title ) .
			$this->makeSwitch( 'pin' ) .
			$this->makeSwitch( 'room' )
		);

		$grip = Html::element( 'div', [
			'class' => 'crosswalk-grip',
			'tabindex' => '0',
			'role' => 'separator',
			'aria-orientation' => 'vertical',
			'aria-label' => $skin->msg( 'crosswalk-width', $title )->text(),
			'aria-valuemin' => Settings::MIN_WIDTH,
			'aria-valuemax' => Settings::MAX_WIDTH,
			'aria-valuenow' => $skin->getSettings()->getPane( $name )['width'],
			'title' => $skin->msg( 'crosswalk-width-hint' )->text()
		] );

		return $this->indent() . Html::rawElement(
			$element,
			[
				'class' => "crosswalk-pane crosswalk-pane-$name",
				'data-pane' => $name,
				'aria-label' => $title
			],
			$button .
			Html::rawElement( 'div', [ 'class' => 'crosswalk-pane-inner', 'id' => "crosswalk-$name" ],
				$head . $content ) .
			$grip
		);
	}

	/**
	 * A note at the top of the pane, and the one line that takes its place when closed. The style
	 * sheet shows one of them.
	 *
	 * @param string $pane One of Settings::PANES
	 * @param string $html Empty for no note
	 */
	protected function makeNote( string $pane, string $html ): string {
		if ( $html === '' ) {
			return '';
		}

		$skin = $this->getSkin();
		// Messages: crosswalk-comments-note-closed, crosswalk-menu-note-closed
		$short = $skin->msg( "crosswalk-$pane-note-closed" )->text();

		return Html::rawElement( 'div', [ 'class' => 'crosswalk-note' ],
			Html::rawElement(
				'button',
				[
					'type' => 'button',
					'class' => 'crosswalk-note-toggle',
					'data-note' => Settings::NOTES[$pane],
					'aria-expanded' => $skin->getSettings()->getNoteState( $pane ) === 'open' ? 'true' : 'false',
					'aria-controls' => "crosswalk-$pane-note",
					'title' => $skin->msg( 'crosswalk-note-hint' )->text()
				],
				Icon::getHtml( 'triangle' ) .
				Html::element( 'span', [ 'class' => 'crosswalk-hidden' ], $short )
			) .
			Html::rawElement( 'div', [ 'class' => 'crosswalk-note-text', 'id' => "crosswalk-$pane-note" ], $html ) .
			// Screen readers have the button, which has the same words.
			Html::element( 'div', [ 'class' => 'crosswalk-note-short', 'aria-hidden' => 'true' ], $short )
		);
	}

	private function makeSwitch( string $name ): string {
		// Messages: crosswalk-pin, crosswalk-pin-hint, crosswalk-room, crosswalk-room-hint
		return Html::rawElement(
			'button',
			[
				'type' => 'button',
				'class' => "crosswalk-switch crosswalk-switch-$name",
				'data-switch' => $name,
				'aria-pressed' => 'false',
				'title' => $this->getSkin()->msg( "crosswalk-$name-hint" )->text()
			],
			Icon::getHtml( $name ) .
			Html::element( 'span', [ 'class' => 'crosswalk-hidden' ], $this->getSkin()->msg( "crosswalk-$name" )->text() )
		);
	}
}
