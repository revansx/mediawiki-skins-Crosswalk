# Page and pictures for mediawiki.org

The source of `Skin:Crosswalk` on mediawiki.org.

| File | What it is |
| --- | --- |
| `mediawiki.org-skins-Crosswalk.txt` | The page, ready to paste |
| `images/` | The pictures, named as in the page |
| `image-description.txt` | Text for the description pages of the pictures |
| `example-wiki/` | The menu pages, settings, logo and sample page behind the pictures. File names are page names with `_` for spaces, `:` and `/`. Everything in them is invented. |
| `make-images.mjs` | Takes the pictures |

## Taking the pictures again

Use an empty test wiki, never one with real content.

1. Add `example-wiki/LocalSettings.example.php` to its settings, and save the pages in `example-wiki/`. The sites need interwiki prefixes (`city`, `harbor`, `rail`, `science`, `archive`, `shared`).
2. Create a user "Sam Rivera" in the `sysop` group, and add a few comments to "Tides and Currents".
3. With Node.js and Playwright:

   ```sh
   CW_WIKI_URL=https://wiki.example/w node make-images.mjs images               # all of them
   CW_WIKI_URL=https://wiki.example/w node make-images.mjs images "site list"   # one
   ```

   Take them signed in as Sam Rivera: visitors have no user menu and always get the default mode. Pass the headers of the session as JSON in `CW_HEADERS`.
4. Look at every picture before using it.
