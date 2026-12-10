# Creating a backend theme

A BackSkin theme **skins** the October back-office: it changes the layout, colors and styles, but menus, forms, lists, permissions and settings remain October's own. A theme never copies an October widget, it restyles it.

## Two kinds of themes

| Kind | `kind` | Allowed content | Use |
| --- | --- | --- | --- |
| Skin | `declarative` | YAML, CSS, raster images, fonts. **No PHP, no JS, no SVG, no HTML.** | Change the colors and styles of the standard back-office. |
| Full layout | `full` | Everything, including PHP layouts and JavaScript. | Change the page structure (sidebar, header…). |

A `full` theme contains code that runs with the administrator's session: it can only be installed through a trusted plugin.

## Where to put a theme

A theme lives in an October plugin that declares it. BackSkin is a Composer library, not a plugin: the plugin requires it in its `composer.json` (no `$require` in `Plugin.php`).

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

The theme then appears in **Settings → Backend themes**. `php artisan backskin:list` lists the themes found and any loading errors.

### Starting from a skeleton

```bash
php artisan create:plugin Acme.Nordskin            # if the provider plugin does not exist yet
php artisan backskin:create nord --plugin=Acme.Nordskin --name="Nord"
```

The command writes `plugins/acme/nordskin/themes/nord/` and then prints the lines to add to the provider's `Plugin.php` (it does not modify any existing file). Without `--plugin`, the theme is created in BackSkin's `themes/` folder.

| Option | Skeleton |
| --- | --- |
| *(none)* | `full` theme: manifest, a `layouts/default.php` that honors the contract, a `_<code>_bar.php` partial (top bar built from `$backskinLayout->menu()`), scoped CSS and JS. |
| `--declarative` | skin: manifest and CSS only. |
| `--parent=azur` | skin that reuses another theme's layouts: manifest (with `parent`) and CSS only. |

## Structure of a theme folder

```text
nord/
├── theme.yaml               manifest (required)
├── layouts/                 "full" themes only
│   ├── default.php          replaces October's main layout
│   ├── _nd_bar.php          theme-specific partials (prefixed)
│   └── _mainmenu.php        any October _x.php partial can be replaced
└── assets/
    ├── css/theme.css
    ├── js/theme.js          "full" themes only
    └── images/preview.png   thumbnail for the themes screen
```

Files served to the browser (CSS, JS, images, fonts) must be under `assets/`: it is the only plugin folder that October's web configuration makes public.

## The `theme.yaml` manifest

```yaml
code: nord                     # required, [a-z0-9-], same as the key in registerBackendThemes() (or the folder name)
name: Nord                     # required
version: 1.0.0                 # required
description: Dark theme with compact navigation
author: Acme
manifest: 1                    # manifest format version
kind: full                     # full | declarative (full by default)
parent: azur                   # optional: inherits from another theme
requires:
  october: ">=4.0 <5.0"        # optional: supported October versions
preview: assets/images/preview.png
assets:
  css: [assets/css/theme.css]
  js: [assets/js/theme.js]     # ignored for a declarative theme
variables:
  accent: { type: color, default: "#5e81ac", label: Accent }
  link: { type: color, default: "#3b5b80", label: Links, contrast: "#ffffff" }   # contrast: optional
```

### `name` and `description`

Plain text is displayed as is. For a translated theme, give a language key from your plugin (`acme.nordskin::lang.theme.name`): BackSkin displays it in the administrator's language. The themes bundled with BackSkin are in English by default and translated into French.

### `requires.october`

A constraint in Composer format (`>=4.0 <5.0`, `^4.4`…). October only exposes its major and minor version (for example `4.4`): do not write a patch number in the constraint.

An incompatible theme stays listed with a warning, but it cannot be selected. If a site was already using it, that site falls back to the standard back-office. A badly written constraint makes the manifest invalid.

### `parent`

A theme can inherit from another. For each layout, partial or file, BackSkin searches in this order:

```text
active theme → parent theme → … → October layouts
```

A file missing from the theme therefore always falls back to the parent's, then to October's. CSS files are loaded from parent to child: the child has the last word.

### `variables`

Each variable becomes a `--backskin-<name>` CSS property set on the page:

```css
html.backskin-theme-nord .az-link.is-active { color: var(--backskin-accent); }
```

Values may only contain harmless characters (letters, digits, `#`, spaces, `. , % ( ) ' " -`); any other value is ignored. The `color-` prefix is reserved for the shared colors (see [Colors shared with plugins](#colors-shared-with-plugins)): a `color-…` variable would be masked by them.

#### Per-site customization

`type: color` variables whose default value is a hexadecimal color (`#rgb` or `#rrggbb`) appear in the **Backend themes → Customise colours** screen. The administrator can change each color there, **for a given site and theme**; BackSkin only stores the values that differ from the manifest's, and applies them in place of the defaults when that site is being edited. A variable of another type, or whose value is not hexadecimal (`rgb()`, color name…), is still injected but cannot be customized.

* `label`: plain text or a language key (`acme.nordskin::lang.vars.link`), translated like `name`.
* `contrast` (optional): the background color on which the variable must remain readable, in hexadecimal. If the contrast falls below 4.5:1 (WCAG AA), the customization screen shows a warning and suggests a darker or lighter color that reaches it. It is advice only: saving is never blocked. Reserve it for text colors (links, active labels); a background or fill color does not need it. A badly written value is ignored (`backskin:validate` reports it).

The theme should therefore read its colors through `var(--backskin-<name>, <fallback>)` rather than hard-coding them: this is what makes customization and live preview possible.

#### Order in which colors are applied

```text
Branding & Appearance palette (October's fallback) → theme defaults (and its parents') → site customization → Branding custom CSS (Styles tab)
```

Each step overrides the previous one. Logo, site name, login screen and light/dark mode remain set in Branding & Appearance, for all themes: the customization screen does not duplicate them.

The palette chosen in **Settings → Branding & Appearance → Colors** never replaces a theme's colors: they are part of its identity. It only remains October's fallback value for whatever the theme does not style. The `backskin-brand-colors` class is no longer set (as of this version): rules written under `.backskin-brand-colors` no longer apply, while those under `:not(.backskin-brand-colors)` still do.

## Writing the CSS

* **Scope everything** under the theme class, set on `<html>`: `html.backskin-theme-<code>`. `<html>` also carries the `backskin` class.
* October's light/dark mode is on `<html data-bs-theme="light|dark">`: declare your dark colors under `html.backskin-theme-<code>[data-bs-theme="dark"]`.
* Use CSS variables rather than hard-coded values.
* Restyle October's classes (`.btn`, `.form-control`, `.control-list`…), without copying their HTML.
* List scoreboard: a developer can place it to the right of the list with `scoreboardPosition: right` in their controller's `config_list.yaml` (BackSkin then sets `backskin-scoreboard-right` on `<body>`), or with `class="scoreboard backskin-side"` in their view. The column layout (from 992 px; below that it goes back above the list) is provided by BackSkin; the theme only styles the scoreboard's appearance in both positions.
* Login pages (`body.outer`) use October's `auth.php` layout: restyle it in CSS rather than replacing it, since it evolves with October.

## Colors shared with plugins

Variable names differ from one theme to another. So that a plugin can style its own interface in the theme's colors, whichever theme it is, BackSkin sets a fixed set of ten colors on `<html>`:

| CSS property | Role |
| --- | --- |
| `--backskin-color-accent` | action color, that of primary buttons |
| `--backskin-color-on-accent` | text placed on the accent |
| `--backskin-color-page` | page background |
| `--backskin-color-surface` | background of cards and panels |
| `--backskin-color-text` | body text |
| `--backskin-color-muted` | secondary text |
| `--backskin-color-border` | lines and borders |
| `--backskin-color-success` | success |
| `--backskin-color-warning` | warning |
| `--backskin-color-danger` | error, deletion |

### Theme side: declaring its colors

Map each color to your own variables, once, at the end of your CSS. If your variables change in dark mode on `<html>`, the shared colors follow on their own:

```css
html.backskin-theme-nord {
    --backskin-color-accent: var(--nd-accent);
    --backskin-color-on-accent: #ffffff;
    --backskin-color-page: var(--nd-page);
    --backskin-color-surface: var(--nd-card);
    /* … */
}
```

A color that the theme does not declare takes the matching Bootstrap variable (`--bs-primary`, `--bs-body-bg`, `--bs-danger`…, see the plugin's `assets/css/colors.css`). A child theme inherits its parent's declaration. `backskin:validate` reports a theme that declares none.

### Plugin side: reading the colors

In CSS, **always** give a fallback value: under October's standard skin and in safe mode, these properties do not exist. Bootstrap variables are the best fallback, since they also follow the standard skin's dark mode:

```css
.acme-badge {
    background: var(--backskin-color-accent, var(--bs-primary));
    color: var(--backskin-color-on-accent, #fff);
    border: 1px solid var(--backskin-color-border, var(--bs-border-color));
}
```

In JavaScript (charts, canvas), read the computed value on `<html>`:

```js
const accent = getComputedStyle(document.documentElement).getPropertyValue('--backskin-color-accent').trim() || '#3b6cf6';
```

Some values are CSS expressions (`color-mix(…)`): to get an `rgb()` color, apply it to an element and read its computed `color`. Read it again when `data-bs-theme` changes on `<html>` if your rendering does not update on its own.

In PHP, `LucasPalomba\Backskin\Classes\ThemeColors::active()` returns the variables of the theme carried by the site being edited, as the page receives them: manifest values (parents included), then the site's customization. The keys are the theme's own names (`accent`, `sidebar`…), and the array is empty under the standard skin and in safe mode. These values do not follow light/dark mode: for an interface, prefer CSS.

### Plugin side: declaring its own colors

A plugin can also declare colors of its own (statuses, categories, labels…). They appear in **Backend themes → Customise colours**, under the plugin's name, and are customized like the theme's, for a given site and theme:

```php
// plugins/acme/shop/Plugin.php
public function registerBackskinColors()
{
    return [
        'status_new' => ['label' => 'acme.shop::lang.colors.new', 'default' => '#2563eb', 'contrast' => '#ffffff'],
        'status_late' => ['label' => 'acme.shop::lang.colors.late', 'default' => '#e11d48'],
    ];
}
```

* The name only uses `a-z`, `0-9`, `_` and `-`; `default` is required, in hexadecimal. An invalid declaration is ignored.
* `label` and `contrast` work as they do for manifest variables.
* Each color becomes the `--backskin-plugin-<author>-<plugin>-<name>` property (here `--backskin-plugin-acme-shop-status_new`). Read it with a fallback, since it does not exist under the standard skin:

```css
.acme-order.is-new { background: var(--backskin-plugin-acme-shop-status_new, #2563eb); }
```

A theme can give a plugin's color its own default value, to match its palette: it declares in its manifest a `type: color` variable with the same name (`plugin-acme-shop-status_new`). The administrator can still customize it afterwards. In PHP, `ThemeColors::active()` also returns these colors, under the same `plugin-…` names.

## Adding entries to the palette (Ctrl K)

The palette lists menu pages, settings and the account by default. A plugin can add its own entries, with an optional keyboard shortcut. The entries appear in every theme that uses the common palette; shortcuts work in all themes. October's standard skin also has the palette (magnifier button in the top bar, Ctrl K), unless the administrator disables it on the **Backend themes** screen. In safe mode, or with the palette disabled, nothing is called: a plugin that declares entries still works, just without them.

### Fixed entries: `registerBackskinPalette()`

```php
// plugins/acme/blog/Plugin.php
public function registerBackskinPalette()
{
    return [
        'acme.blog.new_post' => [
            'label'       => 'acme.blog::lang.palette.new_post',
            'url'         => Backend::url('acme/blog/posts/create'),
            'icon'        => 'icon-plus',
            'keywords'    => ['article', 'write'],
            'shortcut'    => 'alt+n',
            'permissions' => ['acme.blog.access_posts'],
        ],
    ];
}
```

| Key | | Role |
|---|---|---|
| `label` | required | Text or language key. |
| `url` | required | An `http(s)://` address or a path starting with `/`. Any other scheme (`javascript:`, `data:`…) is rejected. |
| `icon` | | October icon class (`icon-plus`). |
| `group` | | Text or language key displayed on the right; by default, the plugin name. |
| `keywords` | | Words matched by the search without being displayed. |
| `shortcut` | | Keyboard shortcut, see below. |
| `permissions` | | The entry is only sent to users who have **at least one** of these permissions. |

The entry code (`acme.blog.new_post`) only uses letters, digits, `.`, `_` and `-`. Prefix it with your plugin to avoid collisions.

### Context-dependent entries: the `backskin.palette.extendItems` event

For entries that depend on the site, the user or the data:

```php
Event::listen('backskin.palette.extendItems', function ($palette) {
    $palette->addItem('acme.reports.today', [
        'label' => 'acme.reports::lang.palette.today',
        'url'   => Backend::url('acme/reports/daily'),
    ]);
});
```

* `addItem($code, $entry)` accepts the same keys; an existing code is replaced, which lets you adjust another plugin's entry.
* `removeItem($code)` and `hasItem($code)` are also available.
* The default group of an entry added by the event is empty: give a `group` if you want one.

### Shortcuts

* Form: **Alt + a letter or a digit**, optionally with Shift: `alt+n`, `alt+shift+2`. On Mac, Alt is the Option key (`option+n` is also accepted). Order and case do not matter.
* Rejected: Ctrl or ⌘ (reserved for the browser and October), Ctrl + Alt (it is AltGr on Windows keyboards), and Alt + D, E, F (browser menus).
* A shortcut is ignored while the cursor is in an input field.
* Two entries with the same shortcut: the first one registered keeps it, the other stays in the palette without a shortcut.
* The palette shows the shortcut to the right of the entry (⌥N on Mac).

### Checks done by BackSkin

Everything is checked server-side before reaching the page: permissions, address, shortcut. An invalid entry is ignored and the problem is logged once a day (`BackSkin palette: …`), with the entry's code. A plugin error only costs it its own entries: the page still renders. Labels and addresses are escaped on output.

In PHP, `$backskinLayout->paletteItems()` returns the entries retained for the logged-in user (objects with `code`, `label`, `url`, `icon`, `group`, `keywords`, `shortcut`).

## Layout contract (`layouts/default.php`)

A theme layout must keep:

* the `head`, `footer` and `sidenav` partials (or their equivalent, called the same way);
* the `backend.layout.extendHead` and `backend.layout.extendFooter` events;
* `#layout-canvas` and `#layout-body.layout-container`;
* the `sidepanel` placeholder;
* navigation built from `BackendMenu` (NavigationManager), never a hard-coded menu: the menus and permissions of other plugins must appear.

### Splitting the layout

Like October's, a theme's `default.php` should stay short: it carries the contract above and calls partials for the rest (`$this->makeLayoutPartial('nd_bar')` renders `layouts/_nd_bar.php`).

* **Prefix the theme's own partials** (`_nd_*` for a `nord` theme). A partial that bears the name of an October partial (`_mainmenu`, `_sidenav`, `_submenu_items`…) also replaces it for every October screen that calls it.
* A partial does not see `default.php`'s local variables: pass them as parameters (`makeLayoutPartial('nd_header', ['breadcrumbContent' => Block::placeholder('breadcrumb')])`). Read each `Block::placeholder()` only once.
* The data to display comes from `$backskinLayout`, which BackSkin provides to every page and every partial. Its values are computed once per request:

| Method | Returns |
| --- | --- |
| `appName()`, `navLogo()` | name and logo from the brand settings |
| `editSite()`, `siteUrl()`, `siteSwitcher()` | the site being edited, its public address, October's site switcher (or `null` if there is only one site) |
| `menu()` | the menu sections: `item`, `active`, `dropdown`, `subs` (visible submenus, titles and separators included), `links` (without titles or separators) |
| `isSubActive($entry, $sub)` | the submenu is the current page |
| `activeMain()`, `tabs()`, `activeSub()` | current section, its submenus to display as tabs (empty if the controller has its own side navigation), the current tab |
| `hasContextSidenav()` | the controller brings its own side navigation (Editor, CMS, Settings…) |
| `mySettings()`, `accountLinks()`, `isAccountItemActive($item)` | the account menu, its links to a page, the current entry |
| `isScripted($entry)` | the section is driven by its own script (Builder): its links lead nowhere outside its page |
| `icon($item, 'nd-icon', $extra = '')` | a menu item's icon in a `<span>` of the given class |

Known pitfalls:

* `.layout-container` has zero width by default: in a flex column (mobile), force `width: 100%`, otherwise the screen stays empty;
* flash messages use `.jax-flash-message`, not `.oc-flash-message`.

### Page palette (Ctrl K)

BackSkin provides a page search palette common to all themes: the plugin's `_backskin_palette.php` partial and its `assets/js/palette.js` script, injected by BackSkin. The theme only brings the CSS:

```php
<?= $this->makeLayoutPartial('backskin_palette', ['prefix' => 'nd']) ?>
```

* `prefix` (lowercase letters and digits) prefixes the emitted classes: `nd-palette` (root, `hidden` attribute when closed), `nd-palette-box`, `nd-palette-field` (magnifier icon, `input`, `<kbd>Esc</kbd>`), `nd-palette-list` (`li` › `a` › `nd-icon`, `nd-entry-label`, `nd-entry-group`, and `nd-entry-kbd` for the shortcut of a plugin-added entry), `nd-palette-empty`, `nd-palette-foot`. The shortcut has a shared neutral style (`backskin-entry-kbd`, the entry's color) that the theme can refine.
* States set by the script: `nd-palette-open` on `<html>` while it is open, `is-cursor` on the highlighted entry, `hidden` on filtered-out entries.
* A button carrying `data-nd-palette-open` (or `data-backskin-palette-open`) opens the palette; a `<kbd data-nd-kbd>` (or `data-backskin-kbd`) shows ⌘K on Mac.
* The entries: every section that has its own page, every submenu (with its section's name), the Settings pages the user can open (with their category), the account links. Submenus of a script-driven section (Builder) are omitted.

For a different palette, ship your own `layouts/_backskin_palette.php` (it takes precedence over the plugin's) keeping the `data-backskin-palette`, `data-backskin-palette-input`, `data-backskin-palette-empty` and `data-backskin-entry` attributes if you want to keep the common script. A fully custom palette (another partial, without `data-backskin-palette`) keeps its own script: BackSkin's then does nothing. It must then display the plugin-added entries itself, read from `$backskinLayout->paletteItems()` (see above). Shortcuts work without the palette.

## Checking a theme

```bash
php artisan backskin:validate nord     # one theme; without a code: all themes
```

The command checks the manifest, the declared CSS and JS files, the variables, the parent, the thumbnail, the CSS scope and, for a `full` theme, the presence of each element of the layout contract in `default.php`. It also reports an `auth.php` or a partial that bears the name of an October partial. It returns exit code 1 if there is an error: it can be run in CI. It reads files as text: it does not replace testing the pages.

Test at the very least: login and forgotten password, dashboard, a list with filters and search, a form with tabs and file upload, Settings, user account, media library, CMS editor, popups and flash messages, mobile display, in light and dark.

The plugin's `tests/visual/reference-pages.js` script captures some of these pages (login, dashboard, Settings, account, media library, editor, themes screen; your lists and forms via `BACKSKIN_EXTRA`) in light, dark and on mobile, and reports HTTP and JavaScript errors. It does not replace a look at the screenshots or hand-testing popups, flash messages and validation errors. Run it after every October update too.

## When a theme crashes

* **Automatic fallback**: if an error originates in one of the theme's files, BackSkin sets that theme aside and shows the standard back-office. The theme comes back as soon as one of its files is modified, or after 24 hours at the latest. The error is written to the event log.
* **Safe mode**: `BACKSKIN_SAFE_MODE=true` in the `.env` file forces the standard back-office on all sites, without going through the interface.
