# Crosswalk

A MediaWiki skin for a family of wikis. It extends the
[Chameleon](https://www.mediawiki.org/wiki/Skin:Chameleon) skin and adds:

- a top bar with a toggle and a drop-down for moving between sites (wikis) and processes (kinds of pages
  that every wiki has under the same name)
- a **Page Menu** on the left, with search, menus and notifications
- **Page Comments** on the right, using Extension:CommentStreams
- Talk pages with Extension:Flow (StructuredDiscussions) in the style of Page Comments, with their topics in
  the Page Menu
- Tabs of Extension:HeaderTabs, and icons for the menu items of AdminLinks and FlexDiagrams, in the look of the
  skin
- a **bullhorn** and a **question mark** beside the user menu, with menus for reporting something and for help,
  and icons for watching, history and refreshing beside the page tools
- an optional information marking, and dark, light and mixed mode
- an optional System Use Notification that people acknowledge once for all wikis

Requires MediaWiki 1.43 or later and Chameleon 6. Tested on 1.43 and 1.47.

```php
wfLoadSkin( 'Crosswalk' );
```

Nothing about your site is built in. All settings are optional:

| Setting | Default | Purpose |
| --- | --- | --- |
| `$wgCrosswalkName` | the wiki's name | Name in the top bar |
| `$wgCrosswalkNameFont` | the skin's font | Font of that name, for example `'Georgia'`, or several separated by commas. Shows on computers that have the font. |
| `$wgCrosswalkNameFontFile` | none | Web address of a font file for that name, for example `'/fonts/example.woff2'`, so everyone sees it. The font's license must allow use on websites. |
| `$wgCrosswalkNameImage` | none | Web address of a picture of that name, for example an SVG file, shown in place of the text. Only its shape counts: it is white on dark bars and black on light ones. Crop it to the letters and leave the background transparent. `$wgCrosswalkName` stays as its text for screen readers. |
| `$wgCrosswalkHomePage` | `'Main Page'` | Page that the logo and the name link to |
| `$wgCrosswalkSiteLogoLink` | none | Web address or page that only the logo links to, for example `'https://example.org/'`. The name keeps `$wgCrosswalkHomePage`. |
| `$wgCrosswalkMenuItemMaxWidth` | `170` | Widest a menu name in the wiki header gets, in pixels. Longer names wrap and are centered. The same at every menu text size. `0` keeps every name on one line. Does not affect the folded menu of small windows. |
| `$wgCrosswalkPolicies` | none | Content use policies for the stripe at the top of every page: `[ 'internal' => [ 'INTERNAL USE ONLY', '#ffffff', '#7a1f1f', 'Project:Content use' ] ]`, that is text, text color, background color, and the web address or page that explains the policy, which the text links to. An empty text shows no stripe. Without colors it is white on gray. A site names its policy in `$wgCrosswalkSites`. A label, not an access control. |
| `$wgCrosswalkMarking` | `"YOUR SITE'S CONTENT USE POLICY"` | Text in the stripe if the wiki has no policy in `$wgCrosswalkSites`, or one that is not in `$wgCrosswalkPolicies`. `''` shows no stripe. |
| `$wgCrosswalkDefaultMode` | `'mixed'` | Mode for signed-out readers and for people who have not chosen one: `'dark'`, `'light'`, `'mixed'` (dark bars and side panes around a light page), or `'auto'` to follow the browser. People who are signed in choose with "UI Mode" in the user menu. |
| `$wgCrosswalkPrintAllTabs` | `false` | `true` prints all tabs of Extension:HeaderTabs, one below the other. `false` prints only the selected one. |
| `$wgCrosswalkFooterLinks` | none | Extra footer links: `[ 'Example' => 'https://example.org/' ]` |
| `$wgCrosswalkNameProperty` | none | Semantic MediaWiki property on user pages with the person's name. Without it, the real name of the account shows. |
| `$wgCrosswalkOrgProperty` | none | Semantic MediaWiki property on user pages with the person's organization code. The user menu links to the page `Employer/Code`. |
| `$wgCrosswalkEmployerProperty` | none | The same for the person's employer. The user menu links to the page `Employer`. |
| `$wgCrosswalkSites` | none | The sites, by interwiki prefix: `[ 'abc' => [ 'ABC', 'Long name', 'Main Page' ] ]`. The third value is the page that choosing the site opens: `''` is the page the reader is on, and without it (or `null`), it is the current process. The fourth is the site's office, an ID in `$wgCrosswalkOffices` or a list of them: only the sites of the current office and those without one are listed. The fifth is the site's policy, an ID in `$wgCrosswalkPolicies`. Also the list of sites if the menu page has none. |
| `$wgCrosswalkThisSite` | the wiki's ID | Interwiki prefix of this wiki |
| `$wgCrosswalkCorporations` | none | First of three drop-downs at the start of the wiki header, for the levels above the sites: `[ 'id' => [ 'Short', 'Long name', 'https://example.org/' ] ]`. The third value is the web address or page that choosing it opens. One entry alone is a plain link. |
| `$wgCrosswalkThisCorporation` | none | ID of the corporation of this wiki |
| `$wgCrosswalkRegions` | none | Second drop-down, in the same form |
| `$wgCrosswalkThisRegion` | none | ID of the region of this wiki |
| `$wgCrosswalkOffices` | none | Third drop-down, in the same form. The office of this wiki is the one in its entry in `$wgCrosswalkSites`. |
| `$wgCrosswalkNonProcessHeadings` | none | Menu headings whose pages are not processes |
| `$wgCrosswalkMenuIcons` | none | Icons of the headings in the Page Menu, the Browse By drop-downs and the menus of `MediaWiki:Sidebar`: `[ 'Heading' => 'calendar' ]`. Names are in `src/Components/Icon.php`. |
| `$wgCrosswalkExtraMenuSections` | none | Names of links that are section headings in every menu, for the links after them: `[ 'Reports', 'Dashboards' ]`. One wiki can add its own with `$wgCrosswalkExtraMenuSections[] = 'Calibration';`. |
| `$wgCrosswalkPageTalk` | `true` | Show the switch between a page and its talk page in the wiki header |
| `$wgCrosswalkPageComments` | `true` | Show Page Comments |
| `$wgCrosswalkReportMenu` | `true` | Show the bullhorn beside the user menu. See [below](#the-report-and-help-menus). |
| `$wgCrosswalkHelpMenu` | `true` | Show the question mark beside the user menu |
| `$wgCrosswalkWatchButton` | `true` | Show a star before the page tools, which watches the page or stops watching it |
| `$wgCrosswalkHistoryButton` | `true` | Show an icon for the page history before the page tools |
| `$wgCrosswalkPurgeButton` | `true` | Show an icon that refreshes the page before the page tools. Needs Semantic MediaWiki. |
| `$wgCrosswalkMenuHelpPage` | none | Your own guide to the Page Menu, linked from the note at its top: a page of the wiki, a page of another wiki with its interwiki prefix, or a web address |
| `$wgCrosswalkCommentsNamespaces` | content namespaces | Namespaces with Page Comments when `$wgCommentStreamsAllowedNamespaces` is `-1`. `[]` leaves them to pages with `<comment-streams/>` |
| `$wgCrosswalkCommentsNote` | a standard text | Note at the top of Page Comments. Each person can collapse it to one line, "Learn about Page Comments..." |
| `$wgCrosswalkDefaultStreamNamespaces` | none | Namespaces where the normal stream of CommentStreams also appears |
| `$wgCrosswalkSunEnabled` | `false` | Show a System Use Notification, which people must acknowledge once per login before they can read a page. See [below](#system-use-notification). |
| `$wgCrosswalkSystemNoticeFile` | none | Path of a text file with its text |
| `$wgCrosswalkSystemNotice` | none | Its text, if there is no file. Without either it is only the heading and the button. |
| `$wgCrosswalkSystemNoticeHeading` | "System Use Notification" | Its heading |
| `$wgCrosswalkSystemNoticeHours` | `19` | Hours without loading a page on any of the wikis after which it shows again |
| `$wgCrosswalkSystemNoticeExemptPages` | none | Pages that can be read without acknowledging it, such as the policy it is based on |
| `$wgCrosswalkSystemNoticeLoginClaims` | `'sid,auth_time'` | With Extension:OpenIDConnect, the claims in the ID token that identify a login at the single sign-on. The first one that the token has counts. `''` does not look at the login. |

People who are signed in can set the size of the menu text in the wiki header with "Menu Text Size" in the user menu, from 40 to 200% in steps of 5. It works like a browser's zoom: the − and + buttons change the size and the percentage between them goes back to 100%. The keys `-`, `+` and `0` do the same while the user menu is open. Like "UI Mode", the choice is kept in the browser and applies on all wikis at the same web address.

## Texts

Every text is a page in the MediaWiki namespace, such as `MediaWiki:Crosswalk-by-site`, so a wiki can change or translate it. `Special:AllMessages` lists them with the prefix "crosswalk". `MediaWiki:Crosswalk-name` takes the place of `$wgCrosswalkName` if that page exists; `-` goes back to the setting. The note in Page Comments comes from `MediaWiki:Crosswalk-comments-note`, or else from `$wgCrosswalkCommentsNote`, or else it is a standard text. `-` in `MediaWiki:Crosswalk-comments-note` or `MediaWiki:Crosswalk-menu-note` removes the note from that pane.

## Upgrading to 0.4.0

`MediaWiki:Crosswalk-marking` is no longer used. Before you upgrade, put its text in `$wgCrosswalkMarking`, or set `$wgCrosswalkPolicies` and name a policy in each entry of `$wgCrosswalkSites`. The stripe is gray until a policy sets its colors. The default mode is now `'mixed'`; `$wgCrosswalkDefaultMode = 'dark'` brings back the dark one.

## Upgrading from 0.2.0

"Tool" is now "process". The old names `MediaWiki:Sidebar-tool-options`, `RELATED-TOOLS` and `$wgCrosswalkNonToolHeadings` still work; the new ones are `MediaWiki:Sidebar-process-options`, `RELATED-PROCESSES` and `$wgCrosswalkNonProcessHeadings`. In `$wgCrosswalkMenuIcons`, change "Related tools" to `RELATED-PROCESSES`.

## Menus

Two pages, written like `MediaWiki:Sidebar`:

| Page | Fills the Page Menu for | And lists the |
| --- | --- | --- |
| `MediaWiki:Sidebar-site-options` | a site | processes |
| `MediaWiki:Sidebar-process-options` | a process | sites |

```
* Work
** Schedules|Schedules|Schedule
** abc:wikiPageName|ABC
** abc:Some page|A page on one wiki
** https://example.org|A web address
```

The first line is a process: its page, its label, and the category of its pages, which tells the skin
which process a page belongs to. The second is a site, by its interwiki prefix. `GROUP-SIDEBAR`,
`USER-SIDEBAR` and `CATEGORY-SIDEBAR` work as in Extension:DynamicSidebar, and `RELATED-PROCESSES` lists
the other processes under the same heading.

Menus can have sections. A `**` line with `***` lines below it is their heading, as a link or only a word:

```
* Work
** Reports
*** Special:RecentChanges|Recent changes
*** Special:Log|Logs
```

A `**` line with a name from `$wgCrosswalkExtraMenuSections` is the heading of the `**` lines after it. In the menus of
groups, users and categories, so is one named like a corporation, region or office.

Page Comments appear in the namespaces that `$wgCommentStreamsAllowedNamespaces` allows. If that is `-1`
(comments only on pages with `<comment-streams/>`), they appear in the content namespaces, or in those of
`$wgCrosswalkCommentsNamespaces`. Other skins keep to `-1`, so they get no comments at the end of every page.
A page with `<no-comment-streams/>` has none. Comments are stored in a stream named `skin-comments`.

If a script gets lost on the way, the skin asks for it again.
If the comments still do not come, the pane says so, names what is missing and offers to try again.

The menus of `MediaWiki:Sidebar` itself can have the same sections, side by side in columns, also named like a corporation, region or office.

## Content from a page in the Page Menu

A page or template can put something at the top of the Page Menu, such as the results of a query:

```html
<div id="CrosswalkInPageMenuContent" style="display:none">...</div>
```

Once the page has loaded, the skin moves it there and shows it. In other skins it stays on the page; the `style` hides it
there. It prints only when the Page Menu does.

## The report and help menus

The bullhorn and the question mark beside the user menu open the menus on `MediaWiki:Crosswalk-sidebar-reporting`
and `MediaWiki:Crosswalk-sidebar-help`. They are written like the pages above:

```
* Report
** Project:Report a problem|Report a problem with this wiki
** {{fullurl:Project:Report a problem|from={{FULLPAGENAMEE}}}}|Report a problem with this page
```

A wiki without these pages gets the menus that come with the skin. The one for reporting leads to
`Project:Report a problem`, which you have to create. `-` as the whole text of a page removes the icon.

## Icons that people can turn off

The settings `$wgCrosswalkReportMenu`, `$wgCrosswalkHelpMenu`, `$wgCrosswalkWatchButton`, `$wgCrosswalkHistoryButton`
and `$wgCrosswalkPurgeButton` are defaults. People who are signed in can choose otherwise in `Special:Preferences`, under
Appearance. Like the other choices of the skin, it is kept in a cookie, so it applies to all wikis on the server, in that
browser. The menu of page tools always has every tool, whether its icon shows or not.

## System Use Notification

```php
$wgCrosswalkSunEnabled = true;
$wgCrosswalkSystemNoticeFile = __DIR__ . '/crosswalk-system-use-notice.txt';
```

```
This system is for authorized use only. By using it you agree that:

# your use may be monitored
# misuse may have consequences
```

People who are signed in see it in place of the first page they open, in every skin. "Acknowledge" takes them
on to that page. If the text is longer than the window, the button works once they have scrolled to its end (this part
needs JavaScript). Put the setting where all wikis read it: wikis with the same web address and the same session store
(`$wgSessionCacheType`) share one acknowledgement.

Instead of a file, the text can be in `$wgCrosswalkSystemNotice`. Without a text, people see the heading "System Use
Notification" and the button, so a missing file does not turn the notice off.

The text is plain text. Empty lines separate paragraphs. As in wikitext, lines that start with `*` or `#` are a list,
and lines that start with a space are shown as they are.

It shows again after signing out of any of the wikis, closing the browser, a new login at the single sign-on, a
number of hours without loading a page, or a change of the text. Typing counts as activity in this skin.

It never stops anything that is being sent to the wiki, so a page that someone is editing can always be previewed and
saved. It also does not stop the API or files opened by their own address, and signed-out readers do not see it. It
is a notice, not an access control.

## Look

The logo is the wiki's own (`$wgLogos`). Colors are CSS variables named `--crosswalk-…`, listed in
`resources/palette.less`; templates can use them, and a wiki can change them in `MediaWiki:Common.css`.

Pages in the main namespace have a limited width for reading, and for editing with VisualEditor.
Everything else uses the whole screen width: editing wikitext or with a form, history, comparing versions,
special pages and all other namespaces.

An editor can give one page in the main namespace the whole width too, by writing `__WIDE__` anywhere in its
wikitext. In a template, the word widens every page that uses the template; inside `<noinclude>` it only
counts for the template's own page. The word itself is never shown.

In the main namespace, a page looks like a sheet of paper on a desk, for reading and in VisualEditor. Everything
else is flat: other namespaces, special pages, editing wikitext, history, small screens and printouts.

The headers of Extension:HeaderFooter (`MediaWiki:Hf-nsheader-` for the whole main namespace,
`MediaWiki:Hf-header-Page_name` for one page) are above the title in the main namespace, like the head of a
letter. Elsewhere they stay where the extension puts them, below the title.

In every table on a page, with or without a class such as `wikitable`, cells start at the top left, headings
are at the bottom left, and the caption is below the table. Styles and attributes in the wikitext come first,
on a cell, a row or the whole table. Apart from that, a table without a class has no styles at all. It has
no space in or between its cells, and its lines are close together.

Tables with the class `wikitable`, and the result tables of Semantic MediaWiki, have quiet headings over one
strong line, thin lines between the rows, and no box. A row counts as headings if all its cells are written
with `!`. If an editor gives a table, a row or a cell a background but no text color, its text is dark in every
mode, because such backgrounds are nearly always light. With a dark background, set a text color too:
`style="background:#036; color:#fff"`. This works for `style` and `bgcolor`, not for a background from a class.

The class `HideMe` hides any element, for example the diagnostics of a template:
`<span class="HideMe">…</span>`. The text is still in the source of the page, so it is not for secrets.

View any page with `?useskin=crosswalk`.

For development, `scripts/install-dev.sh` checks the working tree and copies it into a local wiki.

The font is Inter, under the SIL Open Font License (`resources/fonts/LICENSE.txt`).

Licensed under GPL-3.0-or-later. `layouts/crosswalk.xml` is based on Chameleon's `fixedhead.xml`.
