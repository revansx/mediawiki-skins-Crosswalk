<?php

namespace Skins\Crosswalk\Navigation;

use MediaWiki\Context\IContextSource;
use MediaWiki\Interwiki\InterwikiLookup;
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

	private const OWN = [ 'GROUP-SIDEBAR', 'USER-SIDEBAR', 'CATEGORY-SIDEBAR' ];
	private const RELATED = 'RELATED-PROCESSES';
	private const IGNORED = [ 'SEARCH', 'TOOLBOX', 'LANGUAGES' ];

	private const WEB_ADDRESS = '#^((https?:)?//|mailto:)#i';

	/** What follows a site's prefix on a line that stands for the site itself */
	private const SITE_PAGE = 'wikiPageName';

	/** @var array<string,array[]|null> Groups of each menu page, null if the page does not exist */
	private array $pages = [];

	/** @var Site[] */
	private array $sites = [];

	/** @var Process[] */
	private array $processes = [];

	/** @var string[] Categories of the page, empty if the reader may not read it */
	private array $categories = [];

	private Site $currentSite;
	private ?Process $currentProcess;

	public function __construct(
		private readonly IContextSource $context,
		private readonly MenuPages $menuPages,
		private readonly InterwikiLookup $interwikiLookup
	) {
		$title = $context->getTitle();

		// The class of a page must not be shown to someone who cannot read the page.
		if ( $title && $title->canExist() && $context->getAuthority()->definitelyCan( 'read', $title ) ) {
			$this->categories = MenuPages::getCategories( $title );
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
	 *  own menus), "open" and "links";
	 *  each link with "label", "url", "current" and "external"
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

		return array_values( array_filter( $menu, static fn ( $group ) => $group['links'] !== [] ) );
	}

	private function makeGroup( array $group, string $mode, bool $own ): array {
		$links = [];
		$chosen = 0;

		foreach ( $group['lines'] as $line ) {
			$site = $this->findSiteOfLine( $line );
			$process = $own ? null : $this->findProcessOfLine( $line );

			if ( $site ) {
				$link = $this->makeLink( $this->getText( $line['label'] ),
					$this->getUrl( $site, $this->currentProcess ), $site->isThis );
				$chosen += $site->isThis ? 10 : 0;
			} elseif ( $process ) {
				$link = $this->makeLink( $process->label, $process->page->getLocalURL(), $process === $this->currentProcess );
				$chosen++;
			} else {
				$link = $this->makePlainLink( $line );
			}

			if ( $link ) {
				$links[] = $link;
			}
		}

		return [
			'name' => $this->getText( $group['name'] ),
			'key' => $group['name'],
			'own' => $own,
			'open' => $own || $chosen > 2,
			'links' => $links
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
			'links' => $links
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

		foreach ( $listed as $id => [ $label, $group ] ) {
			$id = (string)$id;
			$isThis = $id === $thisId;

			if ( !$isThis && !$this->interwikiLookup->isValidInterwiki( $id ) ) {
				continue;
			}

			$name = $names[$id] ?? '';
			[ $short, $long ] = is_array( $name ) ? array_pad( array_values( $name ), 2, '' ) : [ '', $name ];
			[ $short, $long ] = [ $this->getText( (string)$short ), $this->getText( (string)$long ) ];
			$short = $label ?: $short ?: ( $isThis ? $config->get( 'Sitename' ) : $id );
			$site = new Site( $id, $short, $long, $group, $isThis );
			$this->sites[] = $site;

			if ( $isThis ) {
				$this->currentSite = $site;
			}
		}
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
