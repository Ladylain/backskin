<?php namespace LucasPalomba\Backskin\Classes;

use LucasPalomba\Backskin\Models\Settings;
use System\Models\SiteDefinition;
use Throwable;

/**
 * SiteThemes stores the backend theme and the customised colours of each site.
 *
 * BackSkin is a Composer library, not a plugin: it has no migrations, so nothing is added to
 * the sites table. Everything lives in BackSkin's settings record (October's system_settings
 * table), under "sites": {siteId: {theme: code, colors: {themeCode: {variable: "#rrggbb"}}}}.
 * The record is read as untrusted data by the callers (ThemeRegistry::find, ThemeColors::stored).
 */
class SiteThemes
{
    /**
     * theme returns the theme code stored for a site, or null for the standard skin.
     */
    public static function theme(?SiteDefinition $site): ?string
    {
        $code = static::entry($site)['theme'] ?? null;
        return is_string($code) && $code !== '' ? $code : null;
    }

    /**
     * setTheme stores the theme code of a site; null brings back the standard skin.
     */
    public static function setTheme(SiteDefinition $site, ?string $code): void
    {
        static::update($site, function (array $entry) use ($code) {
            $entry['theme'] = $code ?: null;
            return $entry;
        });
    }

    /**
     * colors returns every customised colour of a site, by theme code.
     */
    public static function colors(?SiteDefinition $site): array
    {
        $colors = static::entry($site)['colors'] ?? null;
        return is_array($colors) ? $colors : [];
    }

    /**
     * setColors replaces every customised colour of a site, by theme code.
     */
    public static function setColors(SiteDefinition $site, array $colors): void
    {
        static::update($site, function (array $entry) use ($colors) {
            $entry['colors'] = $colors ?: null;
            return $entry;
        });
    }

    /**
     * all returns the stored entries by site id.
     */
    public static function all(): array
    {
        try {
            $sites = Settings::get('sites', []);
        }
        catch (Throwable $ex) {
            // A broken store keeps every site on the standard skin.
            return [];
        }
        return is_array($sites) ? $sites : [];
    }

    protected static function entry(?SiteDefinition $site): array
    {
        if (!$site || !$site->id) {
            return [];
        }
        $entry = static::all()[$site->id] ?? null;
        return is_array($entry) ? $entry : [];
    }

    protected static function update(SiteDefinition $site, callable $change): void
    {
        $sites = static::all();
        $entry = $change(is_array($sites[$site->id] ?? null) ? $sites[$site->id] : []);
        $entry = array_filter($entry, fn($value) => $value !== null);

        if ($entry) {
            $sites[$site->id] = $entry;
        }
        else {
            unset($sites[$site->id]);
        }

        // Written on the instance, not through Settings::set(): set() fills, and "sites" stays out
        // of $fillable so no settings form can mass assign it.
        $settings = Settings::instance();
        $settings->sites = $sites;
        $settings->save();
    }
}
