# Crosswalk

A MediaWiki skin for a family of wikis. It extends the
[Chameleon](https://www.mediawiki.org/wiki/Skin:Chameleon) skin and will add menus for moving
between sites and tools. This is an early trial: so far it adds only an optional marking bar.

Requires MediaWiki 1.43 and Chameleon 6.

```php
wfLoadSkin( 'Crosswalk' );
$wgCrosswalkMarking = 'CUI'; // optional
```

View any page with `?useskin=crosswalk`.

For development, `scripts/install-dev.sh` copies the working tree into a local wiki.

Licensed under GPL-3.0-or-later. `layouts/crosswalk.xml` is based on Chameleon's `fixedhead.xml`.
