<?php namespace LucasPalomba\Backskin\Classes;

use App;
use File;
use Yaml;
use Throwable;

/**
 * ThemeCatalog reads catalog.yaml, the list of official BackSkin themes published as separate plugins.
 */
class ThemeCatalog
{
    /**
     * missing returns the catalog themes whose code is not in $installed, in catalog order:
     * [code => [code, name, author, plugin, accent, url, preview, description]], url being null when not
     * online yet and preview null when assets/images/catalog/<code>.png is missing.
     */
    public static function missing(array $installed): array
    {
        $installed = array_flip(array_map('strval', $installed));
        $locale = strtolower(substr((string) App::getLocale(), 0, 2));

        $result = [];
        foreach (static::entries() as $code => $entry) {
            if (isset($installed[$code])) {
                continue;
            }

            $descriptions = is_array($entry['description'] ?? null) ? $entry['description'] : [];
            $description = $descriptions[$locale] ?? $descriptions['en'] ?? '';
            $accent = (string) ($entry['accent'] ?? '');
            $url = trim((string) ($entry['marketplace'] ?? ''));

            $plugin = (string) ($entry['plugin'] ?? '');
            // The thumbnail ships with BackSkin, as the theme itself is not installed.
            $preview = Backskin::assetUrl('assets/images/catalog/' . $code . '.png');

            $result[$code] = [
                'code' => $code,
                'name' => (string) ($entry['name'] ?? $code),
                'author' => str_contains($plugin, '.') ? strstr($plugin, '.', true) : '',
                'plugin' => $plugin,
                'preview' => $preview,
                // Only a plain hex colour reaches the style attribute.
                'accent' => preg_match('/^#[0-9a-fA-F]{3,8}$/', $accent) ? $accent : null,
                // Only an https link is offered; anything else counts as not online yet.
                'url' => preg_match('#^https://#i', $url) ? $url : null,
                'description' => is_string($description) ? $description : '',
            ];
        }

        return $result;
    }

    /**
     * entries returns the raw catalog, keyed by theme code; empty when the file is missing or invalid.
     */
    protected static function entries(): array
    {
        $file = Backskin::path('catalog.yaml');

        try {
            $data = File::isFile($file) ? Yaml::parseFile($file) : [];
        }
        catch (Throwable $ex) {
            // A broken catalog only hides the "More BackSkin themes" section.
            return [];
        }

        $themes = is_array($data['themes'] ?? null) ? $data['themes'] : [];

        return array_filter($themes, fn($entry, $code) => is_array($entry) && BackendTheme::isValidCode((string) $code), ARRAY_FILTER_USE_BOTH);
    }
}
