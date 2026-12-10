<?php namespace LucasPalomba\Backskin\Skins;

use File;
use Backend\Skins\Standard;
use LucasPalomba\Backskin\Classes\ThemeManager;

/**
 * Dispatcher is the only skin BackSkin registers: it serves the files of the
 * active theme and its parents, then falls back on October's own layouts.
 */
class Dispatcher extends Standard
{
    public function skinDetails()
    {
        return ['name' => 'BackSkin'];
    }

    public function getLayoutPaths()
    {
        $paths = [];
        foreach (ThemeManager::instance()->chain() as $theme) {
            if (!$theme->isDeclarative() && File::isDirectory($theme->layoutPath())) {
                $paths[] = $theme->layoutPath();
            }
        }

        // BackSkin's own partials (_backskin_*.php only), after the themes so a theme can override them.
        $paths[] = dirname(__DIR__) . '/layouts';
        $paths[] = $this->defaultSkinPath . '/layouts';
        return $paths;
    }

    public function getPath($path = null, $isPublic = false)
    {
        $relative = ltrim((string) $path, '/');

        if ($relative !== '' && !str_contains($relative, '..')) {
            foreach (ThemeManager::instance()->chain() as $theme) {
                if (File::isFile($theme->path . '/' . $relative)) {
                    return $isPublic
                        ? File::localToPublic($theme->path) . '/' . $relative
                        : $theme->path . '/' . $relative;
                }
            }
        }

        return parent::getPath($path, $isPublic);
    }
}
