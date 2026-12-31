# Page and pictures for mediawiki.org

The source of `Skin:Crosswalk` on mediawiki.org.

| File | What it is |
| --- | --- |
| `mediawiki.org-skins-Crosswalk.txt` | The page, ready to paste |
| `images/` | The pictures, named as in the page |
| `image-description.txt` | Text for the description pages of the pictures |
| `example-wiki/` | The menu pages, settings, logo and sample page behind the pictures. File names are page names with `_` for spaces, `:` and `/`. Everything in them is invented: the Acme Corporation, with a wiki for each of eight teams. |
| `make-images.mjs` | Takes the pictures |

## Taking the pictures again

Use an empty test wiki, never one with real content.

1. Add `example-wiki/LocalSettings.example.php` to its settings, and use `logo.svg` as the logo.
2. Create the users "Sam Rivera" (in the `sysop` group), "Priya Nair", "Jonas Weber" and "Mia Chen", then fill the wiki with pages, links to the other sites, comments and topics:

   ```sh
   php maintenance/run.php /path/to/example-wiki/fill.php
   ```
3. With Node.js and Playwright:

   ```sh
   CW_WIKI_URL=https://wiki.example/w node make-images.mjs images               # all of them
   CW_WIKI_URL=https://wiki.example/w node make-images.mjs images "site list"   # one
   ```

   Take them signed in as Sam Rivera: visitors have no user menu and always get the default mode. Pass the headers of the session as JSON in `CW_HEADERS`.
4. Look at every picture before using it.
