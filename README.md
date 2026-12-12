# BackSkin — backend themes for October CMS

*[Version française](README.fr.md)*

BackSkin brings to the October CMS back-office what CMS themes bring to the front end: **installable, switchable backend themes**. Each site of a multisite install can wear its own theme, and every theme can look completely different from the standard back-office.

A BackSkin theme **dresses** October; it does not replace it. Navigation, forms, lists, widgets, the toolbar, permissions and settings remain October's own, so every plugin you already use keeps working under every theme.

## Features

* **26 themes**, light and dark, each in its own plugin: Azure and Ink are free, the 24 others are paid, on the October Marketplace. Try them all in the [online demo](https://demo.backskin.digitalsky.fr/).
* **A theme per site**: each site of the back-office wears its own theme, chosen in *Settings → Backend themes* or in *Settings → Sites*.
* **Colour customisation per site**: change the colours a theme exposes (accent, sidebar, text…) without touching code, with a live preview.
* **Light, dark and automatic modes**, following October's *Branding & Appearance* settings and each user's choice.
* **Page finder (Ctrl K)** shared by the themes, which other plugins can extend.
* **Never locked out**: a theme that throws an error is set aside automatically and the standard back-office is shown; `BACKSKIN_SAFE_MODE=true` forces the standard back-office from the `.env` file.
* **Theme authoring tools**: `backskin:create`, `backskin:validate`, `backskin:list`, and a full guide for theme authors.
* **English and French** interface.

## Requirements

* October CMS 4.x
* PHP 8.1 or later

## Installation

BackSkin is a Composer library (`lucaspalomba/backskin`), not a plugin: every theme plugin requires it, so installing a theme installs BackSkin. Start with one of the free themes, from the October marketplace or with Composer:

```bash
composer require lucaspalomba/azureskin-plugin
php artisan october:migrate
```

Theme choices and colours are kept in BackSkin's own settings record: the library adds no table and no column.

## Choosing a theme

1. Open **Settings → Backend themes**.
2. Pick a theme for each site, then save. The theme applies while that site is being edited in the back-office.
3. Optionally open **Settings → Customise colours** to adjust the theme's colours for the current site.

A search field above the list filters the themes as you type, by name, description or author (case and accents ignored; Escape clears it).

Managing themes requires the **BackSkin → Admin panel theme** permission.

The same choice is available on each site's form, in **Settings → Sites**, tab *Backend theme*.

## More themes

Each theme is a separate plugin: Azure and Ink are free, the 24 others are paid, on the October Marketplace. You can try them all in the [online demo](https://demo.backskin.digitalsky.fr/), in a temporary back-office of your own. Install one and it appears in *Settings → Backend themes*. Until then, the same page lists it under *More BackSkin themes*, with a link to its October Marketplace page (or *Coming soon* while the plugin is not online yet).

This list comes from `catalog.yaml` at the root of the library: one entry per theme code, with its name, plugin code, accent colour, Marketplace URL (`marketplace`) and an English and French description. Installed themes are left out.

| Theme | Plugin | |
| --- | --- | --- |
| Azure | `LucasPalomba.AzureSkin` | Free. Light sidebar, content in bordered cards |
| Ink | `LucasPalomba.InkSkin` | Free. Near-black sidebar and a single emerald |
| Amethyst | `LucasPalomba.AmethystSkin` | Soft violet fintech look, floating icon rail |
| Canopy | `LucasPalomba.CanopySkin` | Green gradient header, white cards overlapping it |
| Cobalt | `LucasPalomba.CobaltSkin` | Bold royal blue on a grid-ruled page |
| Frost | `LucasPalomba.FrostSkin` | Warm frosted glass on a cream page |
| Glacier | `LucasPalomba.GlacierSkin` | Frosted blue glass over a pastel sky |
| Graphite | `LucasPalomba.GraphiteSkin` | Charcoal with a single hot pink |
| Lavender | `LucasPalomba.LavenderSkin` | Soft lavender relief, a floating panel per section |
| Magenta | `LucasPalomba.MagentaSkin` | Premium dark anthracite with a hot pink accent |
| Marshmallow | `LucasPalomba.MarshmallowSkin` | Puffy, candy-coloured shapes like modelling clay |
| Mint | `LucasPalomba.MintSkin` | Deep green with mint and lime, top navigation |
| Mono | `LucasPalomba.MonoSkin` | Minimal, near-monochrome, very airy |
| Mosaic | `LucasPalomba.MosaicSkin` | Soft gradient tiles and dot-matrix figures |
| Notebook | `LucasPalomba.NotebookSkin` | Warm and airy, your profile in the sidebar, fir green |
| Onyx | `LucasPalomba.OnyxSkin` | Deep black and one-pixel rules |
| Orchid | `LucasPalomba.OrchidSkin` | Colourful soft relief, section icons in coloured badges |
| Paper | `LucasPalomba.PaperSkin` | Editorial monochrome, newspaper masthead |
| Pastel | `LucasPalomba.PastelSkin` | Lavender and peach, very rounded cards |
| Peach | `LucasPalomba.PeachSkin` | Warm and airy, soft orange accents |
| Pebble | `LucasPalomba.PebbleSkin` | Monochrome grey relief, the active item pressed in |
| Pitaya | `LucasPalomba.PitayaSkin` | Ripe-fruit workspace in deep plum |
| Sky | `LucasPalomba.SkySkin` | Two soft floating panels on pale blue-grey |
| Sonar | `LucasPalomba.SonarSkin` | Control screen in blue-black and lime |
| Studio | `LucasPalomba.StudioSkin` | Calm, dense CRM workspace in indigo |
| Terracotta | `LucasPalomba.TerracottaSkin` | White sidebar with a soft terracotta pill |

## When something goes wrong

* **Automatic fallback**: when an error comes from a theme file, BackSkin sets that theme aside and shows the standard back-office. The theme comes back as soon as one of its files changes, or after 24 hours at most. The error is written to the event log.
* **Safe mode**: add `BACKSKIN_SAFE_MODE=true` to the `.env` file to force the standard October back-office on every site, without going through the interface.

```bash
php artisan backskin:list        # themes found, loading errors, theme of each site
php artisan backskin:validate    # check every theme (or one: backskin:validate azur)
```

## Creating a theme

A theme is a folder with a `theme.yaml` manifest, layouts and assets, shipped inside a small October plugin that declares it. The plugin requires the BackSkin library in its `composer.json`:

```json
"require": {
    "lucaspalomba/backskin": "^1.0"
}
```

```php
public function registerBackendThemes()
{
    return [
        'nord' => '$/acme/nordskin/themes/nord',
    ];
}
```

```bash
php artisan create:plugin Acme.Nordskin
php artisan backskin:create nord --plugin=Acme.Nordskin --name="Nord"
```

The full guide — manifest, layout contract, colours shared with plugins, page finder, checks — is in [docs/en/themes.md](docs/en/themes.md), and in the back-office under *Settings → Backend themes → Theme guide*.

## Security

A theme with PHP layouts or JavaScript runs with the administrator's session: install themes only from plugins you trust. Declarative themes (`kind: declarative`) may contain only YAML, CSS, raster images and fonts; BackSkin refuses them if they hold PHP, JavaScript, SVG or HTML files.

## License

Free to use, including on commercial websites, but not free software: BackSkin remains the property of DigitalSky.fr and may not be redistributed, resold or presented as someone else's work. See [LICENSE.md](LICENSE.md). The free Azure and Ink plugins use this same licence; the paid themes have their own.
