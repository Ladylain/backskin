# Changelog

*[Version française](CHANGELOG.fr.md)*

## 1.0.2

* The *Content* menu of Tailor opens its first section: its own address (`tailor/entries`) answers 404 without a section, and the themes' menus follow it.
* List filter popovers (Author, Categories, dates…) take the theme's menu colours in every theme: rounded box, inset search field, rows highlighted in the accent colour, no empty band above Apply and Clear (`assets/css/filter.css`).

## 1.0.1

* *More BackSkin themes* now lists all 24 paid themes: the 12 new ones (Glacier, Lavender, Pebble, Orchid, Mint, Pastel, Notebook, Canopy, Mosaic, Cobalt, Sonar and Marshmallow) are added to the catalogue, with their preview.

## 1.0.0 — first release as a Composer library

* **BackSkin becomes a Composer library** (`lucaspalomba/backskin`) instead of an October plugin. Laravel discovers its service provider; theme plugins require it in their `composer.json` and no longer declare `$require = ['LucasPalomba.Backskin']`. `backskin:create` now needs `--plugin` and reminds you of that line.
* **Azure and Ink leave the library** and become two free plugins, `LucasPalomba.AzureSkin` and `LucasPalomba.InkSkin`. Like the paid themes, they are listed under *More BackSkin themes* until installed.
* The theme and colours of each site are kept in BackSkin's settings record instead of two columns of the sites table: the library has no migration.
* The library's own styles and scripts are served by a versioned route (`/backskin-assets/…`, cached for a year), since `vendor/` is not public.
* Settings entries and the permission are registered through October's `system.settings.extendItems` and `backend.roles.extendPermissions` events.
* Scoreboard right of the list: the container's other children are reached through their scoreboard sibling (`.scoreboard ~ …`) instead of a `:has()` on their parent, which restyled every sibling on each DOM insertion (about 85% of the style cost of a large page in the PageTree Editor, in every theme; combined with the flag rule of nine themes, about 700 elements restyled on every class change on a list page). Same elements, same specificity, same look.
* Ink: site flags in submenus are recognised by the `nav-icon-flag` class October sets, no longer by `:not(:has([class^="flag-"]))`, costly on every class change. Same look.

## Before the library: the BackSkin plugin

The entries below describe BackSkin when it was an October plugin (`LucasPalomba.Backskin`, plugin version 1.0.3 in `updates/version.yaml`).

* Backend themes for October CMS 4.x, chosen per site in *Settings → Backend themes* or *Settings → Sites*.
* Two themes included: **Azure** and **Ink**, light and dark.
* Colours customised per site and per theme, with a live preview.
* Page finder (Ctrl K) shared by the themes, extensible by plugins (`registerBackskinPalette()`, `backskin.palette.extendItems`).
* Colours shared with plugins through CSS variables.
* Automatic fallback to the standard back-office when a theme fails, and `BACKSKIN_SAFE_MODE`.
* Artisan commands `backskin:list`, `backskin:validate` and `backskin:create`.
* Theme guide for authors, in English and French.
* The twelve other themes (Amethyst, Frost, Graphite, Magenta, Mono, Onyx, Paper, Peach, Pitaya, Sky, Studio, Terracotta) are separate plugins, `LucasPalomba.<Name>Skin`. A site that used one of them shows the standard back-office until its plugin is installed; the theme code is unchanged, so the site's choice comes back by itself.
* *Settings → Backend themes*: a search field filters the themes as you type, by name, description or author, ignoring case and accents.
* *Settings → Backend themes*: a *More BackSkin themes* section lists the official themes that are not installed, with a link to their October Marketplace page (*Coming soon* until it is online). The list lives in `catalog.yaml`.
