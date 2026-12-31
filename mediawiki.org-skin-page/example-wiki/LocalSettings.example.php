<?php
// The settings behind the screenshots on the skin's page. The company, people and pages are made up.
wfLoadExtension( 'Bootstrap' );
wfLoadExtension( 'DynamicSidebar' );
wfLoadExtension( 'CommentStreams' );
wfLoadExtension( 'Echo' );
wfLoadExtension( 'Flow' );
wfLoadExtension( 'InPagePlots' );
wfLoadSkin( 'chameleon' );
wfLoadSkin( 'Crosswalk' );
$wgDefaultSkin = 'crosswalk';

$wgCrosswalkName = 'Acme Wikis';

// Levels above the sites. This is the server for North America; Europe has its own, with its own lists.
$wgCrosswalkCorporations = [
	'acme' => [ 'Acme', 'Acme Corporation', 'https://acme.example/' ],
];
$wgCrosswalkThisCorporation = 'acme';
$wgCrosswalkRegions = [
	'na' => [ 'N. America', 'North America', 'https://na.acme.example/' ],
	'eu' => [ 'Europe', 'Europe', 'https://eu.acme.example/' ],
];
$wgCrosswalkThisRegion = 'na';
$wgCrosswalkOffices = [
	'sales' => [ 'Sales', 'Sales Office', 'https://na.acme.example/sales-new/' ],
	'research' => [ 'Research', 'Research Office', 'https://na.acme.example/research-anvils/' ],
	'products' => [ 'Products', 'Products Office', 'https://na.acme.example/products-anvils/' ],
];

$wgCrosswalkPolicies = [
	// ID => [ text, text color, background color, link ]
	'internal' => [ 'INTERNAL USE ONLY', '#ffffff', '#1f5fa8', 'https://acme.example/policy/internal' ],
	'secret' => [ 'TRADE SECRET', '#ffffff', '#8b1e1e', 'https://acme.example/policy/trade-secret' ],
	'public' => [ 'PUBLIC', '#ffffff', '#3f7a47', 'https://acme.example/policy/public' ],
];
$wgCrosswalkMarking = 'TRADE SECRET'; // for a wiki without a policy

$wgCrosswalkSites = [
	// prefix => [ short name, long name, landing page, office, policy ]
	'sales-new' => [ 'New', 'New Clients', null, 'sales', 'internal' ],
	'sales-existing' => [ 'Existing', 'Existing Clients', null, 'sales', 'internal' ],
	'research-anvils' => [ 'Anvils', 'Anvil Research', null, 'research', 'secret' ],
	'research-rockets' => [ 'Rockets', 'Rocket Research', null, 'research', 'secret' ],
	'research-electronics' => [ 'Electronics', 'Electronics Research', null, 'research', 'secret' ],
	'products-anvils' => [ 'Anvils', 'Anvil Products', null, 'products', 'public' ],
	'products-rockets' => [ 'Rockets', 'Rocket Products', null, 'products', 'public' ],
	'products-electronics' => [ 'Electronics', 'Electronics Products', null, 'products', 'public' ],
];
// Each wiki has its own value here. The header lets one test wiki play all of them for the pictures.
$wgCrosswalkThisSite = $_SERVER['HTTP_X_SITE'] ?? 'research-rockets';
$wgSitename = $wgCrosswalkSites[$wgCrosswalkThisSite][1];

$wgCrosswalkNonProcessHeadings = [ 'Help' ];
$wgCrosswalkMenuIcons = [
	'Plan' => 'calendar',
	'Work' => 'wrench',
	'People' => 'people',
	'Help' => 'book',
	'Acme' => 'globe',
	'N. America' => 'map',
	'Sales' => 'briefcase',
	'Research' => 'factory',
	'Products' => 'factory',
	'Reports' => 'document',
	'Related processes' => 'link',
];
$wgCrosswalkCommentsNote = 'Comments are for quick questions about this page. Put decisions on the page itself.';

// Comments on content pages, menus that follow the page's categories, and talk pages with topics
$wgCommentStreamsAllowedNamespaces = $wgContentNamespaces;
$wgDynamicSidebarUsePageCategories = true;
$wgNamespaceContentModels[NS_TALK] = 'flow-board';
