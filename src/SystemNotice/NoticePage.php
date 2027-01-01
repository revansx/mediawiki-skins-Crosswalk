<?php

namespace Skins\Crosswalk\SystemNotice;

use MediaWiki\Context\IContextSource;
use MediaWiki\Html\Html;
use MediaWiki\MainConfigNames;
use MediaWiki\ResourceLoader\SkinModule;
use Skins\Crosswalk\Settings;

/**
 * The System Use Notification as a page of its own. It has nothing of the page that it stands in for.
 *
 * @license GPL-3.0-or-later
 */
class NoticePage {

	public function __construct(
		private readonly IContextSource $context,
		private readonly SystemNotice $notice
	) {
	}

	/**
	 * @param string $field Name of the form field that says that the person agrees
	 * @param string $token
	 */
	public function getHtml( string $field, string $token ): string {
		$context = $this->context;
		$config = $context->getConfig();
		$language = $context->getLanguage();
		$heading = $this->notice->getHeading();
		$heading = $heading === '' ? $context->msg( 'crosswalk-notice-heading' )->text() : $heading;
		$name = (string)$config->get( 'CrosswalkName' );
		$name = $name === '' ? (string)$config->get( MainConfigNames::Sitename ) : $name;
		$logo = SkinModule::getAvailableLogos( $config, $language->getCode() )['1x'] ?? '';
		$styles = wfAppendQuery( wfScript( 'load' ), [
			'lang' => $language->getCode(),
			'modules' => 'skins.crosswalk.notice',
			'only' => 'styles',
			'skin' => 'crosswalk'
		] );
		$script = file_get_contents( dirname( __DIR__, 2 ) . '/resources/notice.js' );

		$head = Html::element( 'meta', [ 'charset' => 'UTF-8' ] ) .
			Html::element( 'meta', [ 'name' => 'viewport', 'content' => 'width=device-width, initial-scale=1' ] ) .
			Html::element( 'meta', [ 'name' => 'robots', 'content' => 'noindex' ] ) .
			Html::element( 'title', [], "$heading - $name" ) .
			Html::element( 'link', [ 'rel' => 'stylesheet', 'href' => $styles ] );

		$body = Html::rawElement( 'main', [ 'class' => 'crosswalk-notice', 'aria-labelledby' => 'crosswalk-notice' ],
			Html::rawElement( 'p', [ 'class' => 'crosswalk-notice-name' ],
				( $logo === '' ? '' : Html::element( 'img', [ 'src' => $logo, 'alt' => '' ] ) ) .
				Html::element( 'span', [], $name ) ) .
			Html::element( 'h1', [ 'id' => 'crosswalk-notice' ], $heading ) .
			( $this->notice->getText() === '' ? '' :
				Html::rawElement( 'div', [ 'class' => 'crosswalk-notice-text', 'tabindex' => '0' ], $this->getText() ) ) .
			Html::rawElement(
				'form',
				// Back to the page that the person wanted, on the same wiki
				[ 'method' => 'post', 'action' => $context->getRequest()->getFullRequestURL() ],
				Html::hidden( $field, $token ) .
				// For notice.js, if not all of the text is in view
				Html::element(
					'p',
					[ 'id' => 'crosswalk-notice-scroll', 'hidden' => true ],
					$context->msg( 'crosswalk-notice-scroll' )->text()
				) .
				Html::element( 'button', [ 'type' => 'submit' ], $context->msg( 'crosswalk-notice-acknowledge' )->text() )
			)
		);

		return "<!DOCTYPE html>\n" . Html::rawElement(
			'html',
			[
				'lang' => $language->getHtmlCode(),
				'dir' => $language->getDir(),
				'data-crosswalk-mode' => ( new Settings( $config, $context->getRequest(), true ) )->getMode()
			],
			Html::rawElement( 'head', [], $head ) .
			Html::rawElement( 'body', [ 'class' => 'crosswalk-notice-page' ], $body . Html::inlineScript( $script ) )
		);
	}

	/**
	 * Empty lines separate paragraphs. As in wikitext, lines that start with * or # are a list,
	 * and lines that start with a space are shown as they are.
	 */
	private function getText(): string {
		$html = '';

		foreach ( preg_split( '/\R\s*\R/', $this->notice->getText() ) as $block ) {
			$tag = '';
			$lines = [];
			foreach ( preg_split( '/\R/', $block ) as $line ) {
				$next = [ '*' => 'ul', '#' => 'ol', ' ' => 'pre', "\t" => 'pre' ][ $line[0] ?? '' ] ?? 'p';
				if ( $next !== $tag ) {
					$html .= $this->makeBlock( $tag, $lines );
					$tag = $next;
					$lines = [];
				}
				$lines[] = $line;
			}
			$html .= $this->makeBlock( $tag, $lines );
		}

		return $html;
	}

	/**
	 * @param string $tag
	 * @param string[] $lines
	 */
	private function makeBlock( string $tag, array $lines ): string {
		if ( $lines === [] ) {
			return '';
		}

		if ( $tag === 'p' ) {
			return Html::element( 'p', [], implode( ' ', array_map( 'trim', $lines ) ) );
		}

		if ( $tag === 'pre' ) {
			$indent = min( array_map( static fn ( $line ) => strspn( $line, " \t" ), $lines ) );
			$text = implode( "\n", array_map( static fn ( $line ) => rtrim( substr( $line, $indent ) ), $lines ) );
			// Screen readers would read a picture made of characters sign by sign.
			$picture = !preg_match( '/[\p{L}\p{N}]/u', $text );
			return Html::element( 'pre', $picture ? [ 'aria-hidden' => 'true' ] : [], $text );
		}

		return Html::rawElement( $tag, [], implode( '', array_map(
			static fn ( $line ) => Html::element( 'li', [], trim( $line, "*# \t" ) ),
			$lines
		) ) );
	}
}
