<?php

namespace Skins\Crosswalk\Navigation;

use MediaWiki\Context\IContextSource;
use MediaWiki\Interwiki\InterwikiLookup;
use MediaWiki\Title\NamespaceInfo;
use MediaWiki\Title\Title;
use MediaWiki\WikiMap\WikiMap;

/**
 * The sites and processes, which of them the reader is on, and the two menus.
 *
 * Two pages supply everything. The menu for a chosen site lists processes, and the menu for a chosen
 * process lists sites, so each page also fills the drop-down of the other mode.
 *
 * @license GPL-3.0-or-later
 */
class Navigation {

	/** Menu page for each mode */
	public const PAGES = [
		'site' => 'Sidebar-site-options',
		'process' => 'Sidebar-process-options'
	];

	/** Names from before version 0.3.0. They still work. */
	private const OLD_PAGES = [ 'process' => 'Sidebar-tool-options' ];
	private const OLD_RELATED = 'RELATED-TOOLS';

	/** The levels above the sites, each with its setting */
	public const LEVELS = [
		'corporation' => 'CrosswalkCorporations',
		'region' => 'CrosswalkRegions',
		'office' => 'CrosswalkOffices'
	];

	/** What this wiki belongs to. Its office is part of its entry in the list of sites. */
	private const THIS = [ 'corporation' => 'CrosswalkThisCorporation', 'region' => 'CrosswalkThisRegion' ];

	private const OWN = [ 'GROUP-SIDEBAR', 'USER-SIDEBAR', 'CATEGORY-SIDEBAR' ];
	private const RELATED = 'RELATED-PROCESSES';
	private const IGNORED = [ 'SEARCH', 'TOOLBOX', 'LANGUAGES' ];

	private const WEB_ADDRESS = '#^((https?:)?//|mailto:)#i';

	/** What follows a site's prefix on a line that stands for the site itself */
	private const SITE_PAGE = 'wikiPageName';

	/** Carries the current process to another wiki, at the end of an address */
	public const PROCESS_FRAGMENT = '#crosswalk-process=';

	/** @var array<string,array[]|null> Groups of each menu page, null if the page does not exist */
	private array $pages = [];

	/** @var Site[] */
	private array $sites = [];

	/** @var Process[] */
	private array $processes = [];

	/** @var string[] Categories of the page, empty if the reader may not read it */
	private array $categories = [];

	/** The first office of this wiki that is in the settings */
	private ?string $currentOffice = null;

	private Site $currentSite;
	private ?Process $currentProcess;

	public function __construct(
		private readonly IContextSource $context,
		private readonly MenuPages $menuPages,
		private readonly InterwikiLookup $interwikiLookup,
		private readonly NamespaceInfo $namespaceInfo
	) {
		// A talk page belongs to the process of its page.
		$title = $context->getTitle();
		$titles = $title && $title->isTalkPage() ? [ $title->getSubjectPage(), $title ] : [ $title ];

		// The class of a page must not be shown to someone who cannot read the page.
		foreach ( $titles as $one ) {
			if ( $one && $one->canExist() && $context->getAuthority()->definitelyCan( 'read', $one ) ) {
				$this->categories = array_merge( $this->categories, MenuPages::getCategories( $one ) );
			}
		}

		foreach ( self::PAGES as $mode => $name ) {
			$text = $menuPages->getMenu( $name, $context );
			if ( $text === null && isset( self::OLD_PAGES[$mode] ) ) {
				$text = $menuPages->getMenu( self::OLD_PAGES[$mode], $context );
			}
			$this->pages[$mode] = $text === null ? null : MenuReader::read( $text );
		}

		$this->findSites();
		$this->findProcesses();
		$this->currentProcess = $this->findCurrentProcess();
	}

	/** @return Site[] */
	public function getSites(): array {
		return $this->sites;
	}

	/** @return Process[] */
	public function getProcesses(): array {
		return $this->processes;
	}

	/**
	 * What the settings list for a level.
	 *
	 * @param string $level One of the keys of self::LEVELS
	 * @return Place[]
	 */
	public function getPlaces( string $level ): array {
		$config = $this->context->getConfig();
		$currentId = isset( self::THIS[$level] ) ?
			(string)$config->get( self::THIS[$level] ) : (string)$this->currentOffice;
		$places = [];

		foreach ( (array)$config->get( self::LEVELS[$level] ) as $id => $entry ) {
			[ $short, $long, $link ] = is_array( $entry ) ?
				array_pad( array_map( 'strval', array_values( $entry ) ), 3, '' ) : [ '', (string)$entry, '' ];
			$place = new Place( $short ?: (string)$id, $long, Place::getAddress( $link ), (string)$id === $currentId );

			// Choosing it would lead nowhere.
			if ( $place->url !== null || $place->isCurrent ) {
				$places[] = $place;
			}
		}

		return $places;
	}

	/**
	 * @return string[] Short and long names of everything in the three lists, in lower case
	 */
	public function getPlaceNames(): array {
		$names = [];
		foreach ( self::LEVELS as $setting ) {
			foreach ( (array)$this->context->getConfig()->get( $setting ) as $entry ) {
				array_push( $names, ...array_slice( array_values( (array)$entry ), 0, 2 ) );
			}
		}

		return self::normalize( $names );
	}

	/**
	 * Names in the settings that are headings in every menu, in lower case.
	 *
	 * @return string[]
	 */
	public function getExtraHeadings(): array {
		return self::normalize( (array)$this->context->getConfig()->get( 'CrosswalkExtraMenuSections' ) );
	}

	/**
	 * @return string[]
	 */
	private static function normalize( array $names ): array {
		return array_filter( array_map( static fn ( $name ) => mb_strtolower( trim( (string)$name ) ), $names ) );
	}

	public function getCurrentSite(): Site {
		return $this->currentSite;
	}

	public function getCurrentProcess(): ?Process {
		return $this->currentProcess;
	}

	public function hasMenuPage( string $mode ): bool {
		return $this->pages[$mode] !== null;
	}

	/**
	 * Address of a process at a site, or of the site's main page.
	 */
	public function getUrl( Site $site, ?Process $process ): string {
		if ( $site->isThis ) {
			return ( $process->page ?? Title::newMainPage() )->getLocalURL();
		}

		return Title::makeTitle( NS_MAIN, $process ? $process->page->getDBkey() : '', '', $site->id )->getFullURL();
	}

	/**
	 * Address that choosing a site leads to.
	 */
	public function getLandingUrl( Site $site ): string {
		$title = $this->context->getTitle();

		if ( $site->landing === null ) {
			return $this->getUrl( $site, $this->currentProcess );
		}

		if ( $site->landing !== '' ) {
			$page = Title::newFromText( $site->landing );
			if ( $site->isThis ) {
				return ( $page ?? Title::newMainPage() )->getLocalURL();
			}
			[ $name, $fragment ] = array_pad( explode( '#', $site->landing, 2 ), 2, '' );
			return Title::makeTitle( NS_MAIN, $name, $fragment, $site->id )->getFullURL();
		}

		// Main pages have a different name on each wiki.
		if ( !$title || $title->isMainPage() || $title->isSpecial( 'Badtitle' ) ) {
			return $this->getUrl( $site, null );
		}

		if ( $site->isThis ) {
			return $title->getLocalURL();
		}

		// "Project" and other namespaces can have a different name there. The names in English always work.
		$namespace = $this->namespaceInfo->getCanonicalName( $title->getNamespace() ) ?: $title->getNsText();
		$name = ( $namespace === '' ? '' : "$namespace:" ) . $title->getDBkey();
		$url = Title::makeTitle( NS_MAIN, $name, '', $site->id )->getFullURL();

		// If the page does not exist there, nothing on it tells its process. See resources/start.js.
		return $this->currentProcess && !$title->equals( $this->currentProcess->page )
			? $url . self::PROCESS_FRAGMENT . $this->currentProcess->page->getPrefixedURL()
			: $url;
	}

	/**
	 * Address of any page at a site, with $1 for the page name.
	 */
	public function getUrlPattern( Site $site ): string {
		return $site->isThis
			? $this->context->getConfig()->get( 'ArticlePath' )
			: $this->interwikiLookup->fetch( $site->id )->getURL();
	}

	/**
	 * The groups of the menu for a mode.
	 *
	 * @param string $mode "site" or "process"
	 * @return array[] Each with "name", "key" (the name as on the menu page), "own" (the person's
	 *  own menus), "open" and "sections";
	 *  each section with "name" (null for the links before the first heading), "link" (of the heading,
	 *  or null) and "items"; each link with "label", "url", "current" and "external"
	 */
	public function getMenu( string $mode ): array {
		$menu = [];

		foreach ( $this->pages[$mode] ?? [] as $group ) {
			if ( in_array( $group['name'], self::OWN, true ) ) {
				foreach ( $this->menuPages->getOwnMenus( $group['name'], $this->context, $this->categories ) as $text ) {
					foreach ( MenuReader::read( $text ) as $ownGroup ) {
						$menu[] = $this->makeGroup( $ownGroup, $mode, true );
					}
				}
			} elseif ( in_array( $group['name'], [ self::RELATED, self::OLD_RELATED ], true ) ) {
				$menu[] = $this->makeRelated();
			} elseif ( !in_array( $group['name'], self::IGNORED, true ) ) {
				$menu[] = $this->makeGroup( $group, $mode, false );
			}
		}

		return array_values( array_filter( $menu, static fn ( $group ) => $group['sections'] !== [] ) );
	}

	/**
	 * The groups of a menu beside the user menu, as in getMenu().
	 *
	 * @param string $name Message with the menu, which a page in the MediaWiki namespace can replace
	 * @return array[]
	 */
	public function getExtraMenu( string $name ): array {
		$groups = array_map(
			fn ( $group ) => $this->makeGroup( $group, 'site', true ),
			MenuReader::read( $this->menuPages->getMenu( $name, $this->context ) ?? '' )
		);

		return array_values( array_filter( $groups, static fn ( $group ) => $group['sections'] !== [] ) );
	}

	private function makeGroup( array $group, string $mode, bool $own ): array {
		$entries = [];
		$chosen = 0;

		foreach ( $group['lines'] as $line ) {
			$site = $this->findSiteOfLine( $line );
			$process = $own ? null : $this->findProcessOfLine( $line );
			$link = null;

			if ( $site ) {
				$link = $this->makeLink( $this->getText( $line['label'] ),
					// The menu of a process always leads to the process.
					$this->currentProcess ? $this->getUrl( $site, $this->currentProcess ) : $this->getLandingUrl( $site ),
					$site->isThis );
				$chosen += $site->isThis ? 10 : 0;
			} elseif ( $process ) {
				$link = $this->makeLink( $process->label, $process->page->getLocalURL(), $process === $this->currentProcess );
				$chosen++;
			} elseif ( $line['target'] !== '' && $this->getSitePrefix( $line['target'] ) === null ) {
				$link = $this->makePlainLink( $line );
			}
			// What is left is a site of another office, or one that the wiki does not know.

			// As a heading, it still says what the lines below it are about.
			if ( $link || $line['level'] === 2 ) {
				$entries[] = [ $line['level'], $link['label'] ?? $this->getText( $line['label'] ), $link ];
			}
		}

		return [
			'name' => $this->getText( $group['name'] ),
			'key' => $group['name'],
			'own' => $own,
			'open' => $own || $chosen > 2,
			// On the menu pages of the skin, a site can have the name of an office.
			'sections' => SidebarSections::split( $entries,
				array_merge( $this->getExtraHeadings(), $own ? $this->getPlaceNames() : [] ) )
		];
	}

	private function makeRelated(): array {
		$links = [];
		foreach ( $this->processes as $process ) {
			if ( $this->currentProcess && $process !== $this->currentProcess &&
				$process->group === $this->currentProcess->group ) {
				$links[] = $this->makeLink( $process->label, $process->page->getLocalURL(), false );
			}
		}

		return [
			'name' => $this->context->msg( 'crosswalk-related-processes' )->text(),
			'key' => self::RELATED,
			'own' => false,
			'open' => true,
			'sections' => $links === [] ? [] : [ [ 'name' => null, 'link' => null, 'items' => $links ] ]
		];
	}

	private function makeLink( string $label, string $url, bool $current, bool $external = false ): array {
		return [ 'label' => $label, 'url' => $url, 'current' => $current, 'external' => $external ];
	}

	/**
	 * A web address, or a page here or on another wiki.
	 */
	private function makePlainLink( array $line ): ?array {
		$target = $this->getText( $line['target'], true );
		$label = $this->getText( $line['label'] );

		if ( preg_match( self::WEB_ADDRESS, $target ) ) {
			$here = parse_url( $this->context->getConfig()->get( 'CanonicalServer' ), PHP_URL_HOST );
			return $this->makeLink( $label, $target, false, parse_url( $target, PHP_URL_HOST ) !== $here );
		}

		$title = $target === '-' ? null : Title::newFromText( $target );

		return $title ? $this->makeLink( $label, $title->getLinkURL(), false ) : null;
	}

	/**
	 * As in MediaWiki:Sidebar, a word can be the name of an interface message. Only words that
	 * start in lower case are looked up, so that a label such as "Forms" stays as written.
	 */
	private function getText( string $text, bool $isTarget = false ): string {
		if ( !preg_match( '/^[a-z][\w-]*$/', $text ) ) {
			return $text;
		}

		$message = $this->context->msg( $text );
		if ( $isTarget ) {
			$message->inContentLanguage();
		}

		return $message->exists() ? $message->text() : $text;
	}

	private function findSites(): void {
		$config = $this->context->getConfig();
		$names = (array)$config->get( 'CrosswalkSites' );
		$thisId = (string)$config->get( 'CrosswalkThisSite' ) ?: WikiMap::getCurrentWikiId();
		$listed = [];

		foreach ( $this->pages['process'] ?? [] as $group ) {
			foreach ( $group['lines'] as $line ) {
				$id = $this->getSitePrefix( $line['target'] );
				if ( $id !== null && !isset( $listed[$id] ) ) {
					$listed[$id] = [ $this->getText( $line['label'] ), $this->getText( $group['name'] ) ];
				}
			}
		}

		// Without a list on the menu page, the sites in the settings are offered.
		if ( $listed === [] ) {
			$listed = array_fill_keys( array_keys( $names ), [ '', '' ] );
		}

		// This wiki is always there, first if nothing lists it.
		if ( !isset( $listed[$thisId] ) ) {
			$listed = [ $thisId => [ '', '' ] ] + $listed;
		}

		$known = array_map( 'strval', array_keys( (array)$config->get( 'CrosswalkOffices' ) ) );
		$this->currentOffice = array_values( array_intersect( $this->getOffices( $names[$thisId] ?? '' ), $known ) )[0]
			?? null;

		foreach ( $listed as $id => [ $label, $group ] ) {
			$id = (string)$id;
			$isThis = $id === $thisId;
			$offices = $this->getOffices( $names[$id] ?? '' );

			// Only the sites of the current office, and those that belong to none
			if ( !$isThis && $this->currentOffice !== null && $offices !== [] &&
				!in_array( $this->currentOffice, $offices, true )
			) {
				continue;
			}

			if ( !$isThis && !$this->interwikiLookup->isValidInterwiki( $id ) ) {
				continue;
			}

			$name = $names[$id] ?? '';
			[ $short, $long ] = is_array( $name ) ? array_pad( array_values( $name ), 2, '' ) : [ '', $name ];
			[ $short, $long ] = [ $this->getText( (string)$short ), $this->getText( (string)$long ) ];
			$short = $label ?: $short ?: ( $isThis ? $config->get( 'Sitename' ) : $id );
			$landing = is_array( $name ) ? array_values( $name )[2] ?? null : null;
			$site = new Site( $id, $short, $long, $group, $isThis, $landing === null ? null : trim( $landing ) );
			$this->sites[] = $site;

			if ( $isThis ) {
				$this->currentSite = $site;
			}
		}
	}

	/**
	 * @param array|string $entry Of the setting CrosswalkSites
	 * @return string[]
	 */
	private function getOffices( $entry ): array {
		return is_array( $entry ) ? array_map( 'strval', (array)( array_values( $entry )[3] ?? [] ) ) : [];
	}

	private function findProcesses(): void {
		$notProcesses = array_merge(
			(array)$this->context->getConfig()->get( 'CrosswalkNonProcessHeadings' ),
			(array)$this->context->getConfig()->get( 'CrosswalkNonToolHeadings' ),
			self::OWN,
			self::IGNORED,
			[ self::RELATED, self::OLD_RELATED ]
		);
		$seen = [];

		foreach ( $this->pages['site'] ?? [] as $group ) {
			if ( in_array( $group['name'], $notProcesses, true ) ) {
				continue;
			}

			foreach ( $group['lines'] as $line ) {
				// Web addresses, pages of other wikis or namespaces, and names of messages such as
				// "mainpage" are not processes.
				$isPage = $line['target'] !== '-' && !str_contains( $line['target'], ':' ) &&
					!str_starts_with( $line['target'], '//' ) &&
					$this->getText( $line['target'], true ) === $line['target'];
				$title = $isPage ? Title::newFromText( $line['target'] ) : null;

				if ( !$title || $title->hasFragment() || $title->isMainPage() || isset( $seen[$title->getDBkey()] )
				) {
					continue;
				}

				$seen[$title->getDBkey()] = true;
				$category = Title::makeTitleSafe( NS_CATEGORY, $line['category'] );
				$this->processes[] = new Process( $title, $this->getText( $line['label'] ),
					$category ? $category->getText() : '', $this->getText( $group['name'] ) );
			}
		}
	}

	private function findCurrentProcess(): ?Process {
		$title = $this->context->getTitle();
		$title = $title && $title->isTalkPage() ? $title->getSubjectPage() : $title;

		foreach ( $this->processes as $process ) {
			if ( ( $title && $title->equals( $process->page ) ) ||
				( $process->category !== '' && in_array( $process->category, $this->categories, true ) )
			) {
				return $process;
			}
		}

		return null;
	}

	private function getSitePrefix( string $target ): ?string {
		$parts = explode( ':', $target, 2 );

		return ( $parts[1] ?? '' ) === self::SITE_PAGE ? strtolower( $parts[0] ) : null;
	}

	private function findSiteOfLine( array $line ): ?Site {
		$id = $this->getSitePrefix( $line['target'] );

		foreach ( $id === null ? [] : $this->sites as $site ) {
			if ( $site->id === $id ) {
				return $site;
			}
		}

		return null;
	}

	private function findProcessOfLine( array $line ): ?Process {
		$title = Title::newFromText( $line['target'] );

		foreach ( $title ? $this->processes : [] as $process ) {
			if ( $title->equals( $process->page ) ) {
				return $process;
			}
		}

		return null;
	}
}
