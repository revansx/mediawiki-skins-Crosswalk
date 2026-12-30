<?php
// The settings behind the screenshots on the skin's page. Every name in them is made up.
wfLoadExtension( 'Bootstrap' );
wfLoadExtension( 'DynamicSidebar' );
wfLoadExtension( 'CommentStreams' );
wfLoadExtension( 'Echo' );
wfLoadSkin( 'chameleon' );
wfLoadSkin( 'Crosswalk' );
$wgDefaultSkin = 'crosswalk';

$wgSitename = 'City Museum';
$wgCrosswalkName = 'Example Museums';
$wgCrosswalkMarking = 'INTERNAL USE ONLY';
$wgCrosswalkThisSite = 'city';
$wgCrosswalkSites = [
	'city' => [ 'City', 'City Museum' ],
	'harbor' => [ 'Harbor', 'Harbor Museum' ],
	'rail' => [ 'Rail', 'Rail Museum' ],
	'science' => [ 'Science', 'Science Center' ],
	'archive' => [ 'Archive', 'Group Archive' ],
	'shared' => [ 'Shared', 'Shared Services' ],
];
$wgCrosswalkNonProcessHeadings = [ 'Help' ];
$wgCrosswalkMenuIcons = [
	'Exhibits & Collections' => 'map',
	'Work & Planning' => 'calendar',
	'Safety & Quality' => 'shield',
	'People' => 'people',
	'Help' => 'book',
	'Museums' => 'factory',
	'Group wikis' => 'globe',
	'Related processes' => 'link',
];
$wgCrosswalkCommentsNote = 'Comments are for quick questions about this page. Put decisions on the page itself.';

// Comments on content pages, and menus that follow the page's categories
$wgCommentStreamsAllowedNamespaces = $wgContentNamespaces;
$wgDynamicSidebarUsePageCategories = true;
