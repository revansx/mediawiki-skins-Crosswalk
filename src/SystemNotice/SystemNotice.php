<?php

namespace Skins\Crosswalk\SystemNotice;

use MediaWiki\Config\Config;
use MediaWiki\Logger\LoggerFactory;
use MediaWiki\Request\WebRequest;
use MediaWiki\Title\Title;
use MediaWiki\User\UserIdentity;
use MWCryptRand;
use Wikimedia\ObjectCache\BagOStuff;
use Wikimedia\Timestamp\ConvertibleTimestamp;

/**
 * Who has acknowledged the System Use Notification. One record serves all wikis that have the same web
 * address and the same session store: its random ID is in a cookie, everything else is on the server.
 *
 * It ends when the person signs out, closes the browser, loads no page for some hours, signs in
 * through the single sign-on again, or when someone else signs in or the text changes.
 *
 * @license GPL-3.0-or-later
 */
class SystemNotice {

	/** Without the wiki's own prefix, as all wikis read it */
	private const COOKIE = 'crosswalkNotice';

	/** Where Extension:OpenIDConnect keeps what the single sign-on said about the login */
	private const LOGIN_KEY = 'OpenIDConnectIdTokenPayload';

	/** Seconds that activity may be out of date, so that not every page view writes to the store */
	private const PRECISION = 60;

	/** How many logins one record remembers */
	private const MAX_LOGINS = 50;

	private ?string $text = null;

	public function __construct(
		private readonly Config $config,
		private readonly BagOStuff $store
	) {
	}

	public function isEnabled(): bool {
		return (bool)$this->config->get( 'CrosswalkSunEnabled' );
	}

	/**
	 * @return string Empty if there is only the heading
	 */
	public function getText(): string {
		if ( $this->text === null ) {
			$text = rtrim( $this->readFile() );
			$text = $text === '' ? rtrim( (string)$this->config->get( 'CrosswalkSystemNotice' ) ) : $text;
			// Spaces at the start of the first line say that it is shown as it is.
			$this->text = preg_replace( '/^(\s*\R)+/', '', str_replace( "\r\n", "\n", $text ) );
		}

		return $this->text;
	}

	private function readFile(): string {
		$file = (string)$this->config->get( 'CrosswalkSystemNoticeFile' );
		if ( $file === '' ) {
			return '';
		}

		$text = is_file( $file ) && is_readable( $file ) ? file_get_contents( $file ) : false;
		if ( $text === false ) {
			LoggerFactory::getInstance( 'Crosswalk' )->warning( 'Cannot read $wgCrosswalkSystemNoticeFile: {file}',
				[ 'file' => $file ] );
			return '';
		}

		// From editors on Windows
		$text = preg_replace( '/^\xEF\xBB\xBF/', '', $text );
		return mb_check_encoding( $text, 'UTF-8' ) ? $text : mb_convert_encoding( $text, 'UTF-8', 'Windows-1252' );
	}

	public function getHeading(): string {
		return trim( (string)$this->config->get( 'CrosswalkSystemNoticeHeading' ) );
	}

	/**
	 * Whether a page can be read without the notice. Only as it is now, not its history or other uses.
	 */
	public function isExempt( Title $title, WebRequest $request ): bool {
		foreach ( [ 'oldid', 'diff', 'curid' ] as $parameter ) {
			if ( $request->getCheck( $parameter ) ) {
				return false;
			}
		}

		if ( $request->getRawVal( 'action', 'view' ) !== 'view' ) {
			return false;
		}

		foreach ( (array)$this->config->get( 'CrosswalkSystemNoticeExemptPages' ) as $name ) {
			if ( Title::newFromText( (string)$name )?->equals( $title ) ) {
				return true;
			}
		}

		return false;
	}

	public function isAcknowledged( WebRequest $request, UserIdentity $user ): bool {
		$record = $this->getRecord( $request, $user );
		$login = $this->getLogin( $request );

		return $record !== null && ( $login === null || in_array( $login, $record['logins'], true ) );
	}

	public function acknowledge( WebRequest $request, UserIdentity $user ): void {
		// Another wiki can still be in an earlier login. Forgetting that one would ask there again,
		// then here again, and so on.
		$logins = $this->getRecord( $request, $user )['logins'] ?? [];
		$login = $this->getLogin( $request );
		if ( $login !== null ) {
			$logins = array_slice( array_unique( [ ...$logins, $login ] ), -self::MAX_LOGINS );
		}

		$this->forget( $request );
		$id = MWCryptRand::generateHex( 32 );
		$this->save( $id, [
			'user' => $user->getName(),
			'text' => $this->getTextVersion(),
			'logins' => array_values( $logins ),
			'active' => ConvertibleTimestamp::time()
		] );
		$this->setCookie( $request, $id, null );
	}

	/**
	 * Starts the time without activity again. Does not bring back a record that has ended.
	 */
	public function keepActive( WebRequest $request, UserIdentity $user ): void {
		$record = $this->getRecord( $request, $user );

		if ( $record !== null && ConvertibleTimestamp::time() - $record['active'] >= self::PRECISION ) {
			$this->save( $this->getId( $request ), [ 'active' => ConvertibleTimestamp::time() ] + $record );
		}
	}

	public function end( WebRequest $request ): void {
		if ( $this->getId( $request ) !== '' ) {
			$this->forget( $request );
			$this->setCookie( $request, '', ConvertibleTimestamp::time() - 86400 );
		}
	}

	private function forget( WebRequest $request ): void {
		$id = $this->getId( $request );
		if ( $id !== '' ) {
			$this->store->delete( $this->makeKey( $id ) );
		}
	}

	private function getRecord( WebRequest $request, UserIdentity $user ): ?array {
		$id = $this->getId( $request );
		$record = $id === '' ? null : $this->store->get( $this->makeKey( $id ) );

		$isValid = is_array( $record ) &&
			$record['user'] === $user->getName() &&
			$record['text'] === $this->getTextVersion() &&
			ConvertibleTimestamp::time() - $record['active'] < $this->getLimit();

		return $isValid ? $record : null;
	}

	private function save( string $id, array $record ): void {
		$this->store->set( $this->makeKey( $id ), $record, $this->getLimit() );
	}

	private function makeKey( string $id ): string {
		return $this->store->makeGlobalKey( 'crosswalk-system-notice', hash( 'sha256', $id ) );
	}

	private function getId( WebRequest $request ): string {
		$id = $request->getCookie( self::COOKIE, '' );

		return is_string( $id ) && preg_match( '/^[0-9a-f]{32}$/D', $id ) ? $id : '';
	}

	private function setCookie( WebRequest $request, string $value, ?int $expiry ): void {
		// Null is until the browser closes.
		$request->response()->setCookie( self::COOKIE, $value, $expiry, [
			'prefix' => '',
			'path' => '/',
			'httpOnly' => true,
			'secure' => $request->getProtocol() === 'https',
			'sameSite' => 'Lax'
		] );
	}

	/**
	 * @return int Seconds without activity after which the notice shows again
	 */
	private function getLimit(): int {
		return max( self::PRECISION, (int)( 3600 * (float)$this->config->get( 'CrosswalkSystemNoticeHours' ) ) );
	}

	private function getTextVersion(): string {
		return hash( 'sha256', $this->getHeading() . "\n" . $this->getText() );
	}

	/**
	 * The login at the single sign-on, which is the same on all wikis that it signed the person in to.
	 * Null if this wiki has none, or if the single sign-on does not say.
	 */
	private function getLogin( WebRequest $request ): ?string {
		$payload = (array)$request->getSession()->getSecret( self::LOGIN_KEY, [] );

		foreach ( explode( ',', (string)$this->config->get( 'CrosswalkSystemNoticeLoginClaims' ) ) as $claim ) {
			$claim = trim( $claim );
			$value = $payload[$claim] ?? null;
			if ( is_scalar( $value ) && (string)$value !== '' ) {
				return hash( 'sha256', "$claim=$value" );
			}
		}

		return null;
	}
}
