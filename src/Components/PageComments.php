<?php

namespace Skins\Crosswalk\Components;

use MediaWiki\Html\Html;
use MediaWiki\Registration\ExtensionRegistry;
use MediaWiki\Title\Title;

/**
 * The right pane: a comment stream of Extension:CommentStreams that belongs to the skin.
 *
 * @license GPL-3.0-or-later
 */
class PageComments extends Pane {

	/** Comments are stored under this name, so it must never change. */
	private const STREAM = 'skin-comments';

	/** CommentStreams asks for these only when it runs. With the page's other scripts they come sooner. */
	private const MODULES = [
		'oojs-ui-core',
		'oojs-ui-widgets',
		'oojs-ui-windows',
		'oojs-ui.styles.icons-alerts',
		'oojs-ui.styles.icons-content',
		'oojs-ui.styles.icons-editing-core',
		'oojs-ui.styles.icons-interactions',
		'oojs-ui.styles.icons-moderation',
		'oojs-ui.styles.icons-movement'
	];

	/** @inheritDoc */
	public function getHtml(): string {
		$skin = $this->getSkin();

		if ( !$skin->getConfig()->get( 'CrosswalkPageComments' ) ||
			$skin->getBoardDescription() !== null ||
			!ExtensionRegistry::getInstance()->isLoaded( 'CommentStreams' )
		) {
			return '';
		}

		if ( $this->isUnreadable() ) {
			return $this->make( 0, Html::element( 'p', [ 'class' => 'crosswalk-note' ],
				$skin->msg( 'crosswalk-comments-unavailable' )->text() ) );
		}

		// CommentStreams has decided by now whether this page has comments. It leaves this out on
		// special pages, redirects, missing pages and pages with <no-comment-streams />.
		$data = $skin->getOutput()->getJsConfigVars()['CommentStreams'] ?? null;
		if ( $data === null ) {
			return $this->isNotCreatedYet() ? $this->makeFixedBar() : '';
		}

		$skin->getOutput()->addModules( self::MODULES );

		$count = 0;
		foreach ( $data['comments'] as $comment ) {
			if ( ( $comment['commentblockname'] ?? null ) === self::STREAM ) {
				$count += 1 + count( $comment['children'] ?? [] );
			}
		}

		return $this->make( $count,
			$this->makeNote( 'comments', $this->getNote() ) .
			Html::element( 'div', [ 'class' => 'cs-comments', 'data-id' => self::STREAM ] ) .
			$this->getStatus()
		) . $this->getNormalStream();
	}

	/**
	 * What the pane says while the comments are not there. See rescue.js.
	 */
	private function getStatus(): string {
		$skin = $this->getSkin();

		return Html::rawElement( 'div', [ 'class' => 'crosswalk-status', 'role' => 'status' ],
			Html::element( 'span', [ 'class' => 'crosswalk-status-loading' ],
				$skin->msg( 'crosswalk-comments-loading' )->text() ) .
			Html::rawElement( 'span', [ 'class' => 'crosswalk-status-failed' ],
				$skin->msg( 'crosswalk-comments-failed' )->escaped() . ' ' .
				Html::element( 'button', [ 'type' => 'button' ], $skin->msg( 'crosswalk-comments-retry' )->text() ) .
				Html::element( 'small' )
			)
		);
	}

	/**
	 * From the wiki's own message page, where it can have links, or else plain text from the
	 * setting, or else the text that comes with the skin. "-" is for no note.
	 *
	 * @return string HTML
	 */
	private function getNote(): string {
		$skin = $this->getSkin();
		$message = $skin->msg( 'crosswalk-comments-note' );
		$text = trim( $message->plain() );
		$standard = $skin->msg( 'crosswalk-comments-note' )->useDatabase( false );

		if ( $text === '-' ) {
			return '';
		}
		if ( $text !== '' && $text !== trim( $standard->plain() ) ) {
			return $message->parse();
		}

		$setting = trim( (string)$skin->getConfig()->get( 'CrosswalkCommentsNote' ) );

		return $setting !== '' ? htmlspecialchars( $setting ) : $standard->parse();
	}

	/**
	 * When someone asks for a page they may not read, MediaWiki gives the skin the title
	 * Special:Badtitle instead, so the request says which page was meant.
	 */
	private function isUnreadable(): bool {
		$title = $this->getSkin()->getTitle();
		if ( $title && $title->isSpecial( 'Badtitle' ) ) {
			$title = Title::newFromText( $this->getSkin()->getRequest()->getText( 'title' ) );
		}

		return $title && $title->canExist() && !$this->getSkin()->getAuthority()->definitelyCan( 'read', $title );
	}

	/**
	 * Whether this is the view of a missing page that would have comments if it existed.
	 */
	private function isNotCreatedYet(): bool {
		$skin = $this->getSkin();
		$title = $skin->getTitle();
		$namespaces = $skin->getConfig()->get( 'CommentStreamsAllowedNamespaces' ) ??
			$skin->getConfig()->get( 'ContentNamespaces' );

		return $title && $title->canExist() && !$title->exists() &&
			$skin->getActionName() === 'view' && $title->inNamespaces( (array)$namespaces );
	}

	/**
	 * The closed bar alone. There is nothing to open, so it is not a button.
	 */
	private function makeFixedBar(): string {
		$text = $this->getSkin()->msg( 'crosswalk-page-comments-missing' )->text();

		return $this->indent() . Html::rawElement(
			'aside',
			[ 'class' => 'crosswalk-pane-fixed noprint', 'aria-label' => $text ],
			Html::rawElement( 'div', [ 'class' => 'crosswalk-pane-bar' ],
				Icon::getHtml( 'comments' ) .
				Html::element( 'span', [ 'class' => 'crosswalk-pane-name' ], $text )
			)
		);
	}

	private function make( int $count, string $content ): string {
		return $this->makePane(
			'aside', 'comments', $this->getSkin()->msg( 'crosswalk-comment-count' )->text(), $count,
			Html::rawElement( 'div', [ 'class' => 'crosswalk-pane-scroll' ], $content )
		);
	}

	/**
	 * CommentStreams adds its normal stream only to pages without any other, so the skin's own
	 * stream would hide it. CommentStreams moves this one to the end of the page.
	 */
	private function getNormalStream(): string {
		$namespaces = (array)$this->getSkin()->getConfig()->get( 'CrosswalkDefaultStreamNamespaces' );

		return $this->getSkin()->getTitle()->inNamespaces( $namespaces ) &&
			!str_contains( $this->getSkin()->getOutput()->getHTML(), 'class="cs-comments"' )
				? Html::element( 'div', [ 'class' => 'cs-comments' ] ) : '';
	}
}
