<?php

namespace Skins\Crosswalk\Navigation;

use MediaWiki\Context\IContextSource;
use MediaWiki\Config\Config;
use MediaWiki\Content\TextContent;
use MediaWiki\HookContainer\HookContainer;
use MediaWiki\Page\WikiPageFactory;
use MediaWiki\Registration\ExtensionRegistry;
use MediaWiki\Title\Title;
use MediaWiki\User\UserGroupManager;
use MessageCache;

/**
 * Finds the pages that menus are written on and returns their text, with templates and magic
 * words expanded.
 *
 * @license GPL-3.0-or-later
 */
class MenuPages {

	public function __construct(
		private readonly WikiPageFactory $wikiPageFactory,
		private readonly MessageCache $messageCache,
		private readonly UserGroupManager $userGroupManager,
		private readonly HookContainer $hookContainer
	) {
	}

	/**
	 * @param string $name Page name in the MediaWiki namespace
	 * @param IContextSource $context
	 * @return string|null Null if there is no such page
	 */
	public function getMenu( string $name, IContextSource $context ): ?string {
		$message = $context->msg( lcfirst( $name ) )->inContentLanguage();

		return $message->isDisabled() ? null : $this->expand( $message->plain(), $context );
	}

	/**
	 * The menus of the person's groups, the person, or the classes of the page, one text for each.
	 * They follow the settings of Extension:DynamicSidebar and are left out without it.
	 *
	 * @param string $keyword
	 * @param IContextSource $context
	 * @param string[] $pageCategories
	 * @return string[]
	 */
	public function getOwnMenus( string $keyword, IContextSource $context, array $pageCategories ): array {
		if ( !ExtensionRegistry::getInstance()->isLoaded( 'DynamicSidebar' ) ) {
			return [];
		}

		$config = $context->getConfig();
		$user = $context->getUser();
		$titles = [];

		if ( $keyword === 'USER-SIDEBAR' ) {
			$titles = $config->get( 'DynamicSidebarUseUserpages' ) && $user->isRegistered()
				? [ Title::makeTitle( NS_USER, $user->getName() . '/Sidebar' ) ] : [];
		} elseif ( $keyword === 'GROUP-SIDEBAR' && $config->get( 'DynamicSidebarUseGroups' ) ) {
			$groups = $this->userGroupManager->getUserEffectiveGroups( $user );
			$this->hookContainer->run( 'DynamicSidebarGetGroups', [ &$groups ] );
			$titles = array_map(
				static fn ( $group ) => Title::makeTitle( NS_MEDIAWIKI, "Sidebar/Group:$group" ), $groups );
		} elseif ( $keyword === 'CATEGORY-SIDEBAR' ) {
			$categories = array_merge(
				$this->isOn( $config, 'DynamicSidebarUseCategories' ) && $user->isRegistered()
					? self::getCategories( $user->getUserPage() ) : [],
				$this->isOn( $config, 'DynamicSidebarUsePageCategories' ) ? $pageCategories : []
			);
			$titles = array_map(
				static fn ( $name ) => Title::makeTitle( NS_MEDIAWIKI, "Sidebar/Category:$name" ),
				array_unique( $categories )
			);
		}

		$texts = [];
		foreach ( $titles as $title ) {
			$content = $title->exists() ? $this->wikiPageFactory->newFromTitle( $title )->getContent() : null;
			if ( $content instanceof TextContent ) {
				$texts[] = $this->expand( $content->getText(), $context );
			}
		}
		return $texts;
	}

	/**
	 * @param Title $title
	 * @return string[] Category names without the namespace, with spaces
	 */
	public static function getCategories( Title $title ): array {
		if ( !$title->canExist() ) {
			return [];
		}

		return array_map(
			static fn ( $name ) => str_replace( '_', ' ', explode( ':', $name, 2 )[1] ?? '' ),
			array_keys( $title->getParentCategories() )
		);
	}

	private function isOn( Config $config, string $name ): bool {
		return $config->has( $name ) && $config->get( $name );
	}

	private function expand( string $text, IContextSource $context ): string {
		return str_contains( $text, '{{' )
			? $this->messageCache->transform( $text, true, $context->getLanguage(), $context->getTitle() )
			: $text;
	}
}
