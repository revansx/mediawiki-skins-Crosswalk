# Crosswalk

A MediaWiki skin for a family of wikis. It extends the
[Chameleon](https://www.mediawiki.org/wiki/Skin:Chameleon) skin and will add menus for moving
between sites and tools. So far it has the page frame: an optional marking, the top bar with the
signed-in person, the wiki header, the footer, and dark and light mode.

Requires MediaWiki 1.43 and Chameleon 6.

```php
wfLoadSkin( 'Crosswalk' );
```

Nothing about your site is built in. All settings are optional:

| Setting | Default | Purpose |
| --- | --- | --- |
| `$wgCrosswalkName` | the wiki's name | Name in the top bar |
| `$wgCrosswalkMarking` | none | Information marking at the top of every page, such as `'INTERNAL USE'`. A label, not an access control. |
| `$wgCrosswalkDefaultMode` | `'dark'` | `'dark'`, `'light'`, or `'auto'` to follow the reader's computer |
| `$wgCrosswalkFooterLinks` | none | Extra footer links: `[ 'Example' => 'https://example.org/' ]` |
| `$wgCrosswalkOrgProperty` | none | Semantic MediaWiki property on user pages with the person's organization code |
| `$wgCrosswalkEmployerProperty` | none | The same for the person's employer |

The logo is the wiki's own (`$wgLogos`). Colors are CSS variables named `--crosswalk-…`, listed in
`resources/palette.less`; templates can use them, and a wiki can change them in `MediaWiki:Common.css`.

View any page with `?useskin=crosswalk`.

For development, `scripts/install-dev.sh` checks the working tree and copies it into a local wiki.

The font is Inter, under the SIL Open Font License (`resources/fonts/LICENSE.txt`).

Licensed under GPL-3.0-or-later. `layouts/crosswalk.xml` is based on Chameleon's `fixedhead.xml`.
