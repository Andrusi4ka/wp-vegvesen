<img src="docs/icon.svg" width="96" alt="" align="right">

# WP Vegvesen

WordPress plugin that looks up vehicles in the Statens vegvesen (Norwegian Public Roads Administration) register by registration number or VIN, and shows the technical data on your site.

Made by [Relevant AS](https://relevant.no). Built for a WoodMart / WPBakery site, but the logic lives in the plugin, so it works with any theme.

![The search field and the vehicle card: number plate, key figures, tables, EU inspection with a button](docs/screenshot-card.png)

## Features

- Search field (`[bv_search]`): inline, hero banner or compact (for the header).
- Ready-made vehicle card (`[bv_card]`): number plate, status, picture, key figure tiles and tables.
- Variables for your own layouts:
  - shortcodes for text blocks: `[bv field="merke"]`;
  - tokens for one-line fields (titles, buttons, list items): `{bv:merke}`, `{bv:egenvekt|unit}`.
- Conditions `[bv_if …]` and visibility classes (`bv-if-found`, `bv-if-notfound`, `bv-if-empty`, `bv-if-searched`).
- WPBakery elements (category "Vegvesen") with Design Options.
- Follows the theme's colours and fonts through CSS variables (WoodMart `--wd-*`, with fallbacks).
- Brand logos (`[bv_logo]`, `{bv:merke_logo}`): 387 logos bundled (see `assets/logos/README.md`), your own uploads take priority.
- Templates can be overridden in the theme: `your-theme/bruktdeler-vegvesen/*.php`.
- Response cache, per-IP rate limit, the API key never reaches the browser.
- English source with Norwegian bokmål translation.

## Setup

1. Get an API key from Statens vegvesen ("API for tekniske kjøretøyopplysninger").
2. Add it to `wp-config.php`:
   ```php
   define( 'BV_API_KEY', 'your-key' );
   ```
3. Activate the plugin and go to **WP Vegvesen → Settings**: turn off demo mode and choose the result page.
4. **WP Vegvesen → Variables** lists every field with a live test lookup.

![Settings: the API key, demo mode, limits, the result page](docs/screenshot-settings.png)

![Variables: every field with its shortcode, its token and an example](docs/screenshot-variables.png)

The Vegvesen API allows 50,000 requests per API key per day. Responses are cached (24 h by default) to save the quota. Owner data is not available through the API.

## Requirements

WordPress 6.5+, PHP 7.4+.

## Updates

Sites get new versions under **Plugins** like any other update, with **View details** (filled from `readme.txt`). The plugin reads the latest release's `update.json` through the bundled [Plugin Update Checker](https://github.com/YahnisElsts/plugin-update-checker), not GitHub's API, which allows only 60 requests an hour from one server; the `Update URI` header keeps wordpress.org out of it. A git working copy is never offered updates.

## Reports to Relevant

Once a day, and when one of Relevant's plugins is installed, updated, activated, deactivated or deleted, the site tells Relevant AS its address, its WordPress and PHP versions, the plugin's version and the newer one WordPress offers, how many users of each role have access, and the role (never the name) of the user behind the change; also what the plugin says of itself: its description, author, requirements, latest changes and the pictures of its README. This is how Relevant knows where a fix is needed. Relevant can ask the site to report or to update the plugin. Nothing runs on the site's own pages.

See [beacon/README.md](beacon/README.md).

## Releasing a version

1. Raise the version in three places: the `Version:` header and `BV_VERSION` in `bruktdeler-vegvesen.php`, and `Stable tag:` in `readme.txt`. Add the changes under `== Changelog ==`.
2. Commit, then push a tag: `git tag vX.Y.Z && git push origin main vX.Y.Z`.
3. GitHub Actions (`.github/workflows/release.yml`) checks the PHP syntax and that the tag matches the versions, builds `wp-vegvesen.zip` (without the files marked `export-ignore` in `.gitattributes`) and `update.json` (`.github/update-json.php`, from the header and `readme.txt`) and publishes the release with both. The pictures in this README and `docs/icon.svg` are shown in Relevant's Plugin Monitor.

## User guide (PDF)

`assets/docs/wp-vegvesen-guide-en.pdf` and `-nb.pdf` are built from the plugin's own field list: `sh tools/build-guide.sh /path/to/wordpress [php] [chrome]`. Rebuild them when fields or the version change. `tools/` is left out of the release zip.
