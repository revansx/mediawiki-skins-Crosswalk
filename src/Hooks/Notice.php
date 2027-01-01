<?php

namespace Skins\Crosswalk\Hooks;

use MediaWiki\Context\RequestContext;
use MediaWiki\Hook\BeforeInitializeHook;
use MediaWiki\Hook\UserLogoutCompleteHook;
use MediaWiki\MainConfigNames;
use MediaWiki\MediaWikiServices;
use MediaWiki\Output\OutputPage;
use MediaWiki\Request\WebRequest;
use MediaWiki\Title\Title;
use Skins\Crosswalk\SystemNotice\Answer;
use Skins\Crosswalk\SystemNotice\NoticePage;
use Skins\Crosswalk\SystemNotice\SystemNotice;

/**
 * Shows the System Use Notification in place of a page until the person acknowledges it, in every skin.
 *
 * It never stops anything that is being sent to the wiki, such as an edit, so nothing gets lost.
 *
 * @license GPL-3.0-or-later
 */
class Notice implements BeforeInitializeHook, UserLogoutCompleteHook {

	/** The form of the notice */
	private const FIELD = 'crosswalk-acknowledge';

	/** From active.js, while the person is typing */
	private const ACTIVE = 'crosswalk-active';

	/** Signing in and out */
	private const LOGIN_PAGES = [
		'Userlogin', 'Userlogout', 'CreateAccount', 'PluggableAuthLogin', 'PluggableAuthLogout'
	];

	/** Not for reading, but parts of other pages */
	private const PART_ACTIONS = [ 'raw', 'render', 'ajax' ];

	private ?SystemNotice $notice = null;

	/** @inheritDoc */
	public function onBeforeInitialize( $title, $unused, $output, $user, $request, $mediaWikiEntryPoint ) {
		$notice = $this->getNotice();

		if ( !$notice->isEnabled() ) {
			return;
		}

		if ( $request->getCheck( self::ACTIVE ) ) {
			if ( $user->isRegistered() ) {
				$notice->keepActive( $request, $user );
			}
			throw new Answer( static function () use ( $output, $request ) {
				$output->disable();
				$request->response()->statusHeader( 204 );
			} );
		}

		if ( !$user->isRegistered() || !$title || $this->isLoginPage( $title ) ) {
			return;
		}

		if ( $request->wasPosted() && $request->getCheck( self::FIELD ) ) {
			if ( $request->getSession()->getToken( self::FIELD )->match( $request->getRawVal( self::FIELD ) ) ) {
				$notice->acknowledge( $request, $user );
				throw new Answer( static function () use ( $output, $request ) {
					$output->redirect( $request->getFullRequestURL(), '303' );
				} );
			}
			// The session of the form has ended. Here is a new one.
			$this->show( $output, $request );
		}

		if ( $request->wasPosted() || $this->isPart( $request ) ) {
			return;
		}

		if ( $notice->isAcknowledged( $request, $user ) ) {
			$notice->keepActive( $request, $user );
		} elseif ( !$notice->isExempt( $title, $request ) ) {
			$this->show( $output, $request );
		}
	}

	/** @inheritDoc */
	public function onUserLogoutComplete( $user, &$inject_html, $oldName ) {
		if ( $this->getNotice()->isEnabled() ) {
			$this->getNotice()->end( RequestContext::getMain()->getRequest() );
		}
	}

	/**
	 * @return never
	 */
	private function show( OutputPage $output, WebRequest $request ): void {
		$notice = $this->getNotice();

		throw new Answer( static function () use ( $output, $request, $notice ) {
			$session = $request->getSession();
			$session->persist();
			$token = $session->getToken( self::FIELD )->toString();

			$output->disable();
			$response = $request->response();
			$response->header( 'Content-Type: text/html; charset=UTF-8' );
			$response->header( 'Cache-Control: private, no-store, max-age=0' );
			$response->header( 'X-Frame-Options: DENY' );
			echo ( new NoticePage( $output->getContext(), $notice ) )->getHtml( self::FIELD, $token );
		} );
	}

	private function isLoginPage( Title $title ): bool {
		foreach ( self::LOGIN_PAGES as $name ) {
			if ( $title->isSpecial( $name ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether a script or another page loads this, and not a person.
	 */
	private function isPart( WebRequest $request ): bool {
		$use = $request->getHeader( 'Sec-Fetch-Dest' );

		return ( $use !== false && $use !== 'document' ) ||
			$request->getHeader( 'X-Requested-With' ) === 'XMLHttpRequest' ||
			in_array( $request->getRawVal( 'action' ), self::PART_ACTIONS, true );
	}

	private function getNotice(): SystemNotice {
		if ( $this->notice === null ) {
			$services = MediaWikiServices::getInstance();
			$config = $services->getMainConfig();
			// Where MediaWiki keeps the logins
			$this->notice = new SystemNotice( $config, $services->getObjectCacheFactory()
				->getInstance( $config->get( MainConfigNames::SessionCacheType ) ) );
		}

		return $this->notice;
	}
}
