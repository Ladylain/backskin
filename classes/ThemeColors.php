<?php namespace LucasPalomba\Backskin\Classes;

use System\Models\SiteDefinition;
use System\Classes\PluginManager;

/**
 * ThemeColors handles the colours an administrator customises for one site and one theme.
 *
 * They are stored per site by SiteThemes: {themeCode: {variable: "#rrggbb"}}.
 * Only colour variables declared by the theme manifests (or their parents) can be customised,
 * and only values that differ from the theme default are kept.
 */
class ThemeColors
{
    /**
     * minimum contrast ratio expected for text (WCAG AA, normal text).
     */
    const MIN_CONTRAST = 4.5;

    /**
     * definitions returns the customisable colours of a theme: those of its manifest and its parents
     * (the theme having the last word), then those declared by plugins through registerBackskinColors().
     * [name => ['default' => '#rrggbb', 'label' => string, 'contrast' => '#rrggbb'|null, 'group' => string|null]],
     * group being the plugin name for a plugin colour. A theme may give a plugin colour its own default
     * by declaring a variable of the same name in its manifest.
     */
    public static function definitions(BackendTheme $theme): array
    {
        $plugins = static::pluginColors();
        $result = [];
        foreach (array_reverse(ThemeRegistry::instance()->chain($theme)) as $item) {
            foreach ((array) ($item->manifest['variables'] ?? []) as $name => $def) {
                if (!is_array($def) || ($def['type'] ?? null) !== 'color' || !$parsed = static::parse($name, $def)) {
                    continue;
                }
                if (isset($plugins[$name])) {
                    $plugins[$name]['default'] = $parsed['default'];
                    continue;
                }
                $result[$name] = $parsed + ['group' => null];
            }
        }
        return $result + $plugins;
    }

    /**
     * pluginColors returns the colours declared by plugins in a registerBackskinColors() method:
     *
     *     public function registerBackskinColors()
     *     {
     *         return ['status_new' => ['label' => 'acme.blog::lang.colors.new', 'default' => '#2563eb']];
     *     }
     *
     * Each one is named plugin-<author>-<plugin>-<name> (plugin-acme-blog-status_new), the name of
     * its --backskin-* CSS property. Same shape as definitions().
     */
    public static function pluginColors(): array
    {
        $result = [];
        try {
            $manager = PluginManager::instance();
            foreach ($manager->getRegistrationMethodValues('registerBackskinColors') as $code => $colors) {
                if (!is_array($colors)) {
                    continue;
                }
                $prefix = 'plugin-' . trim(preg_replace('/[^a-z0-9]+/', '-', strtolower((string) $code)), '-') . '-';
                $plugin = $manager->findByIdentifier($code);
                $details = $plugin ? (array) $plugin->pluginDetails() : [];
                $group = (string) __((string) ($details['name'] ?? $code));
                foreach ($colors as $name => $def) {
                    if ($parsed = static::parse($name, $def)) {
                        $result[$prefix . $name] = $parsed + ['group' => $group];
                    }
                }
            }
        }
        catch (\Throwable $ex) {
            // A plugin with a broken declaration never takes the theme screens down.
            \Log::warning('BackSkin: colours declared by a plugin could not be read: ' . $ex->getMessage());
        }
        return $result;
    }

    /**
     * parse reads one colour declaration; null when its name or hex default is not valid.
     */
    protected static function parse($name, $def): ?array
    {
        if (!is_array($def) || !preg_match('/^[a-z0-9_-]+$/', (string) $name)) {
            return null;
        }
        $default = static::normalise($def['default'] ?? null);
        if ($default === null) {
            return null;
        }
        return [
            'default' => $default,
            'label' => is_string($def['label'] ?? null) && $def['label'] !== '' ? (string) __($def['label']) : (string) $name,
            'contrast' => static::normalise($def['contrast'] ?? null),
        ];
    }

    /**
     * stored returns the customised values of a site for one theme. The stored record is read as
     * untrusted data: anything that is not a known name with a hex colour is dropped.
     */
    public static function stored(?SiteDefinition $site, string $code): array
    {
        $all = SiteThemes::colors($site);
        if (!is_array($all) || !is_array($all[$code] ?? null)) {
            return [];
        }

        $result = [];
        foreach ($all[$code] as $name => $value) {
            $value = static::normalise($value);
            if ($value !== null && is_string($name) && preg_match('/^[a-z0-9_-]+$/', $name)) {
                $result[$name] = $value;
            }
        }
        return $result;
    }

    /**
     * isCustomised tells whether the site keeps at least one colour of its own for the theme.
     */
    public static function isCustomised(?SiteDefinition $site, BackendTheme $theme): bool
    {
        return (bool) array_intersect_key(static::stored($site, $theme->code), static::definitions($theme));
    }

    /**
     * save replaces the customised values of a site for one theme. Values equal to the theme
     * default are not kept, so a theme that is back to its defaults leaves nothing behind.
     * The values must have been validated (see validate()).
     */
    public static function save(SiteDefinition $site, BackendTheme $theme, array $values): void
    {
        $definitions = static::definitions($theme);
        $kept = [];
        foreach ($values as $name => $value) {
            if (isset($definitions[$name]) && $value !== $definitions[$name]['default']) {
                $kept[$name] = $value;
            }
        }

        $all = SiteThemes::colors($site);
        unset($all[$theme->code]);
        if ($kept) {
            $all[$theme->code] = $kept;
        }

        SiteThemes::setColors($site, $all);
    }

    /**
     * validate checks posted values against the theme definitions.
     * Returns [values, errors]: normalised values by name, and error messages.
     */
    public static function validate(BackendTheme $theme, $posted): array
    {
        $definitions = static::definitions($theme);
        $values = [];
        $errors = [];

        if (!is_array($posted)) {
            return [[], [__('lucaspalomba.backskin::lang.customize.invalid_request')]];
        }

        foreach ($posted as $name => $value) {
            if (!is_string($name) || !isset($definitions[$name])) {
                $errors[] = __('lucaspalomba.backskin::lang.customize.unknown_variable', ['name' => is_string($name) ? $name : '?']);
                continue;
            }
            $hex = static::normalise($value);
            if ($hex === null) {
                $errors[] = __('lucaspalomba.backskin::lang.customize.invalid_color', ['label' => $definitions[$name]['label']]);
                continue;
            }
            $values[$name] = $hex;
        }

        return [$values, $errors];
    }

    /**
     * lowContrast returns the labels of the values that are hard to read on the background
     * declared by the manifest `contrast` key. Advisory only: the values are still saved.
     */
    public static function lowContrast(BackendTheme $theme, array $values): array
    {
        $labels = [];
        foreach (static::definitions($theme) as $name => $def) {
            $value = $values[$name] ?? $def['default'];
            if ($def['contrast'] && static::contrastRatio($value, $def['contrast']) < static::MIN_CONTRAST) {
                $labels[] = $def['label'];
            }
        }
        return $labels;
    }

    /**
     * overrides returns the customised values of a site for a theme chain (most specific first,
     * as ThemeManager::chain() returns it), limited to the variables the chain declares.
     */
    public static function overrides(?SiteDefinition $site, array $chain, array $defaults): array
    {
        $result = [];
        foreach (array_reverse($chain) as $theme) {
            foreach (static::stored($site, $theme->code) as $name => $value) {
                if (array_key_exists($name, $defaults)) {
                    $result[$name] = $value;
                }
            }
        }
        return $result;
    }

    /**
     * active returns the variables of the theme worn by the site being edited, as the page receives
     * them: the manifest defaults of the theme chain, then the colours customised for the site.
     * Keys are the theme's own variable names (see its theme.yaml), then plugin-* for the colours
     * declared by plugins (see pluginColors()). Empty under the standard skin
     * and in safe mode. Values do not follow the light / dark mode: for colours that do, read the
     * --backskin-color-* CSS tokens (assets/css/colors.css) instead.
     */
    public static function active(): array
    {
        $chain = ThemeManager::instance()->chain();
        if (!$chain) {
            return [];
        }
        $vars = array_map(fn($def) => $def['default'], static::pluginColors());
        foreach (array_reverse($chain) as $theme) {
            $vars = array_merge($vars, $theme->variables());
        }
        try {
            $vars = array_merge($vars, static::overrides(\Site::getEditSite(), $chain, $vars));
        }
        catch (\Throwable $ex) {
            // A damaged customisation falls back to the theme colours.
        }
        return $vars;
    }

    /**
     * normalise returns a lowercase #rrggbb colour, or null when the value is not a hex colour.
     * Three-digit colours are expanded and a missing "#" is added, as the page's script does.
     */
    public static function normalise($value): ?string
    {
        if (!is_string($value)) {
            return null;
        }
        $value = strtolower(trim($value));
        if ($value !== '' && $value[0] !== '#') {
            $value = '#' . $value;
        }
        if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $value, $m)) {
            return '#' . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3];
        }
        return preg_match('/^#[0-9a-f]{6}$/', $value) ? $value : null;
    }

    /**
     * contrastRatio returns the WCAG contrast ratio between two #rrggbb colours (1 to 21).
     */
    public static function contrastRatio(string $a, string $b): float
    {
        $la = static::luminance($a);
        $lb = static::luminance($b);
        return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
    }

    protected static function luminance(string $hex): float
    {
        $channels = [];
        foreach ([1, 3, 5] as $offset) {
            $c = hexdec(substr($hex, $offset, 2)) / 255;
            $channels[] = $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }
        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }
}
