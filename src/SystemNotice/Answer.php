<?php

namespace Skins\Crosswalk\SystemNotice;

use Closure;
use ErrorPageError;

/**
 * Ends a request before MediaWiki does anything for the page, and answers it in its own way. MediaWiki
 * has the same for people who must sign in first.
 *
 * @license GPL-3.0-or-later
 */
class Answer extends ErrorPageError {

	/**
	 * @param Closure $answer
	 */
	public function __construct( private readonly Closure $answer ) {
		parent::__construct( 'crosswalk-notice-heading', 'crosswalk-notice-heading' );
	}

	/** @inheritDoc */
	public function report( $action = self::SEND_OUTPUT ) {
		( $this->answer )();
	}
}
