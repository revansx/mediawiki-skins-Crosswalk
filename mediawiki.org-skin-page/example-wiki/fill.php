<?php
// Fills an empty test wiki with the pages, comments and topics behind the screenshots. Everything is made up.
// Run in the folder of MediaWiki: php maintenance/run.php /path/to/fill.php
// It needs the users Sam Rivera, Priya Nair, Jonas Weber and Mia Chen.
use MediaWiki\Api\ApiMain;
use MediaWiki\Context\DerivativeContext;
use MediaWiki\Context\RequestContext;
use MediaWiki\MediaWikiServices;
use MediaWiki\Request\FauxRequest;
use MediaWiki\Session\SessionManager;
use MediaWiki\Title\Title;

require_once getenv( 'MW_INSTALL_PATH' ) ? getenv( 'MW_INSTALL_PATH' ) . '/maintenance/Maintenance.php' : 'maintenance/Maintenance.php';

class FillExampleWiki extends Maintenance {
	private const SAM = 'Sam Rivera';
	private const PRIYA = 'Priya Nair';
	private const JONAS = 'Jonas Weber';
	private const MIA = 'Mia Chen';

	/** @var \MediaWiki\Session\Session|null */
	private $session;

	public function execute() {
		if ( Title::newFromText( 'Static Fire Test 7' )->exists() ) {
			$this->fatalError( 'The pages are already there. Nothing done.' );
		}

		// Links to the other sites
		$db = $this->getDB( DB_PRIMARY );
		foreach ( array_keys( $GLOBALS['wgCrosswalkSites'] ) as $site ) {
			$db->newInsertQueryBuilder()->insertInto( 'interwiki' )->ignore()->row( [
				'iw_prefix' => $site, 'iw_url' => "https://na.acme.example/$site/\$1",
				'iw_api' => '', 'iw_wikiid' => '', 'iw_local' => 0, 'iw_trans' => 0
			] )->caller( __METHOD__ )->execute();
		}

		foreach ( [
			'MediaWiki:Sidebar' => 'MediaWiki_Sidebar',
			'MediaWiki:Sidebar-site-options' => 'MediaWiki_Sidebar-site-options',
			'MediaWiki:Sidebar-process-options' => 'MediaWiki_Sidebar-process-options',
			'MediaWiki:Sidebar/Group:sysop' => 'MediaWiki_Sidebar_Group_sysop',
			'MediaWiki:Sidebar/Category:Test report' => 'MediaWiki_Sidebar_Category_Test_report',
			'User:Sam Rivera/Sidebar' => 'User_Sam_Rivera_Sidebar',
			'Static Fire Test 7' => 'Static_Fire_Test_7'
		] as $page => $file ) {
			$this->edit( $page, file_get_contents( __DIR__ . "/$file.wikitext" ) );
		}

		foreach ( [
			'Main Page' => 'Welcome to this wiki of the Acme Corporation.',
			'Projects' => 'The projects of this team, with their goals and dates.',
			'Schedules' => 'Who does what, and when.',
			'Meetings' => 'Agendas and notes.',
			'Procedures' => 'How we do things, step by step.',
			'Test Reports' => 'What we tested, and what came out.',
			'Safety' => 'Notices and rules that keep everyone in one piece.',
			'Contacts' => 'Who to ask.',
			'Training' => 'Courses, and who needs them.',
			'Help:Contents' => 'How to use this wiki.',
			'Category:Test report' => 'The test reports of this wiki.'
		] as $page => $text ) {
			$this->edit( $page, $text );
		}

		$id = Title::newFromText( 'Static Fire Test 7' )->getArticleID( IDBAccessObject::READ_LATEST );
		$bolts = $this->comment( self::JONAS, $id, 'Loose bolts', 'Were the two loose bolts next to each other?' );
		$this->answer( self::PRIYA, $bolts, 'Yes, both on the left side. I marked them in the photo.' );
		$this->answer( self::SAM, $bolts, 'Then let us check the left side of the stand too.' );
		$video = $this->comment( self::MIA, $id, 'Video', 'Is there a video of the start?' );
		$this->answer( self::PRIYA, $video, 'It is uploading now. Come back after lunch.' );

		$talk = 'Talk:Static Fire Test 7';
		$this->flow( self::SAM, $talk, 'edit-header', [ 'ehprev_revision' => '', 'ehformat' => 'wikitext', 'ehcontent' =>
			"This board is for longer discussions about '''test 7'''. For a quick question, use Page Comments on the page itself." ] );
		$fuel = $this->topic( self::JONAS, $talk, 'Move the fuel valve?', 'The valve is hard to reach when the motor is on the stand. Could it move to the other side?' );
		$this->reply( self::MIA, $fuel, null, 'It could. The line gets 40 cm longer, which costs us a little pressure.' );
		$next = $this->topic( self::PRIYA, $talk, 'What do we change for test 8?',
			"I see two ways to go on:\n\n{| class=\"wikitable\"\n! Plan !! Burn time !! Ready\n|-\n| A || 90 seconds || November\n|-\n| B || 120 seconds || January\n|}\nWhich one do you prefer?" );
		$first = $this->reply( self::JONAS, $next, null, 'Plan A. The nozzle has to prove itself for 90 seconds first.' );
		$second = $this->reply( self::SAM, $next, $first, 'Agreed. Do we have enough fuel for it?' );
		$this->reply( self::JONAS, $next, $second, 'Enough for two tests.' );
		$this->reply( self::MIA, $next, null, "Plan A works for the test stand too:\n\n# New bolts are here on Monday\n# The stand is free from the 9th" );
		$this->output( "Done\n" );
	}

	private function edit( string $page, string $text ): void {
		$this->api( self::SAM, [ 'action' => 'edit', 'title' => $page, 'text' => $text, 'summary' => 'Example' ] );
	}

	private function comment( string $user, int $page, string $title, string $text ): string {
		$result = $this->api( $user, [ 'action' => 'cspostcomment', 'associatedid' => $page, 'commenttitle' => $title,
			'commentblockname' => 'skin-comments', 'wikitext' => $text ] );
		sleep( 1 );
		return (string)$result['cspostcomment'];
	}

	private function answer( string $user, string $comment, string $text ): void {
		$this->api( $user, [ 'action' => 'cspostreply', 'parentid' => $comment, 'wikitext' => $text ] );
		sleep( 1 );
	}

	private function topic( string $user, string $page, string $title, string $text ): string {
		$result = $this->flow( $user, $page, 'new-topic', [ 'nttopic' => $title, 'ntformat' => 'wikitext', 'ntcontent' => $text ] );
		sleep( 1 );
		return 'Topic:' . $result['flow']['new-topic']['committed']['topiclist']['topic-id'];
	}

	private function reply( string $user, string $topic, ?string $to, string $text ): string {
		$result = $this->flow( $user, $topic, 'reply', [ 'repreplyTo' => $to ?? strtolower( substr( $topic, 6 ) ),
			'repformat' => 'wikitext', 'repcontent' => $text ] );
		sleep( 1 );
		return $result['flow']['reply']['committed']['topic']['post-id'];
	}

	private function flow( string $user, string $page, string $what, array $more ): array {
		return $this->api( $user, [ 'action' => 'flow', 'submodule' => $what, 'page' => $page ] + $more );
	}

	private function api( string $name, array $params ): array {
		$this->session ??= SessionManager::singleton()->getEmptySession();
		$user = MediaWikiServices::getInstance()->getUserFactory()->newFromName( $name );
		$context = new DerivativeContext( RequestContext::getMain() );
		$request = new FauxRequest( $params + [ 'format' => 'json' ], true, $this->session );
		$context->setRequest( $request );
		$context->setUser( $user );
		RequestContext::getMain()->setUser( $user );
		$request->setVal( 'token', $this->session->getToken()->toString() );
		$api = new ApiMain( $context, true );
		$api->execute();
		$this->output( $params['action'] . ' ' . ( $params['title'] ?? $params['page'] ?? '' ) . "\n" );

		return $api->getResult()->getResultData( null, [ 'Strip' => 'all' ] );
	}
}

$maintClass = FillExampleWiki::class;
require_once RUN_MAINTENANCE_IF_MAIN;
