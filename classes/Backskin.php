<?php namespace LucasPalomba\Backskin\Classes;

/**
 * Backskin locates the library files. BackSkin is installed by Composer (vendor/), which the
 * web server does not serve: its own stylesheets, scripts and images go through a route of the
 * library (see ServiceProvider::registerAssetRoute), versioned by file date for long caching.
 */
class Backskin
{
    /**
     * Identifier of BackSkin's settings, permission and settings menu entries.
     */
    const OWNER = 'LucasPalomba.Backskin';

    /**
     * Path of the asset route, below the site root.
     */
    const ASSET_ROUTE = 'backskin-assets';

    /**
     * Extensions served by the asset route, with their content type.
     */
    const ASSET_TYPES = [
        'css' => 'text/css; charset=UTF-8',
        'js' => 'text/javascript; charset=UTF-8',
        'png' => 'image/png',
        'svg' => 'image/svg+xml',
        'woff2' => 'font/woff2',
    ];

    /**
     * path returns an absolute path inside the library.
     */
    public static function path(string $relative = ''): string
    {
        $root = dirname(__DIR__);
        return $relative === '' ? $root : $root . '/' . ltrim($relative, '/');
    }

    /**
     * assetUrl returns the public URL of a file of assets/, versioned by its date,
     * or null when the file does not exist.
     */
    public static function assetUrl(string $relative): ?string
    {
        $relative = ltrim($relative, '/');
        $file = static::assetFile($relative);
        if ($file === null) {
            return null;
        }
        return \Url::to(static::ASSET_ROUTE . '/' . $relative) . '?v=' . (int) @filemtime($file);
    }

    /**
     * assetFile returns the absolute path of a file of assets/ that may be served, or null.
     * Only known extensions, only below assets/, never a hidden file or a parent folder.
     */
    public static function assetFile(string $relative): ?string
    {
        if (!preg_match('#^assets/(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_.-]+$#', $relative)
            || str_contains($relative, '..')
            || str_contains($relative, '/.')
            || !isset(static::ASSET_TYPES[strtolower(pathinfo($relative, PATHINFO_EXTENSION))])) {
            return null;
        }
        $file = static::path($relative);
        $real = realpath($file);
        $root = realpath(static::path('assets'));
        if ($real === false || $root === false || !str_starts_with($real, $root . DIRECTORY_SEPARATOR) || !is_file($real)) {
            return null;
        }
        return $real;
    }
}
