<?php namespace LucasPalomba\Backskin\Classes;

use Log;
use Site;
use Cache;
use Config;
use Throwable;
use BackendAuth;
use System\Models\SiteDefinition;

/**
 * ThemeManager tells which backend theme applies to the current request.
 */
class ThemeManager
{
    use \October\Rain\Support\Traits\Singleton;

    /**
     * @var array broken state per theme code, read once per request.
     */
    protected array $broken = [];

    /**
     * active returns the theme of the site being edited, or null for the standard skin.
     */
    public function active(): ?BackendTheme
    {
        // Not cached: the skin can be asked before October applies the edit site,
        // and Site::getEditSite() is already cached once applied.
        if ($this->isSafeMode()) {
            return null;
        }

        try {
            $site = Site::getEditSite();
        }
        catch (Throwable $ex) {
            return null;
        }

        if (!$site) {
            return null;
        }

        $registry = ThemeRegistry::instance();
        $theme = $registry->find(SiteThemes::theme($site));
        if (!$theme) {
            return null;
        }

        // An incompatible or crashed theme (or parent) is skipped, never half applied.
        foreach ($registry->chain($theme) as $item) {
            if (!$item->isCompatible()) {
                $this->logOnce('incompatible.' . $item->code . '.' . BackendTheme::octoberVersion(),
                    "BackSkin: theme [{$item->code}] requires October {$item->requiredOctober()}, this site runs " . BackendTheme::octoberVersion() . '. Using the standard skin.');
                return null;
            }
            if ($this->isBroken($item)) {
                return null;
            }
        }

        return $theme;
    }

    /**
     * isBroken tells whether the theme crashed while rendering a layout and has not changed since.
     */
    public function isBroken(BackendTheme $theme): bool
    {
        if (!array_key_exists($theme->code, $this->broken)) {
            $mark = Cache::get($this->brokenKey($theme));
            $this->broken[$theme->code] = $mark !== null && $mark === $this->signature($theme);
        }
        return $this->broken[$theme->code];
    }

    /**
     * handleLayoutFailure is called for any uncaught exception. When it was raised by a file of the
     * active theme, that theme is set aside (until its files change, at most a day) and a GET page
     * reloads itself so the administrator lands on the standard skin instead of an error.
     */
    public function handleLayoutFailure(Throwable $exception, $request): ?string
    {
        if ($this->isSafeMode()) {
            return null;
        }

        try {
            $chain = $this->chain();
        }
        catch (Throwable $ex) {
            return null;
        }

        // Strict: the exception (or the one it wraps) must originate in a theme file,
        // not merely pass through a layout, or any widget error would disable the theme.
        $culprit = null;
        $origin = null;
        for ($ex = $exception; $ex && !$culprit; $ex = $ex->getPrevious()) {
            foreach ($chain as $theme) {
                if (str_starts_with((string) $ex->getFile(), $theme->path . '/')) {
                    $culprit = $theme;
                    $origin = $ex;
                    break;
                }
            }
        }

        if (!$culprit) {
            return null;
        }

        Cache::put($this->brokenKey($culprit), $this->signature($culprit), now()->addDay());
        $this->broken = [];
        $where = substr($origin->getFile(), strlen($culprit->path) + 1) . ':' . $origin->getLine();
        Log::warning("BackSkin: theme [{$culprit->code}] failed in {$where} (" . $origin->getMessage() . '). Using the standard skin until its files change.');

        if (!$request || !$request->isMethod('GET') || $request->ajax()) {
            return null;
        }

        return '<!DOCTYPE html><html><head><meta charset="utf-8"><meta http-equiv="refresh" content="0">'
            . '<title>' . e(__('lucaspalomba.backskin::lang.fallback.title')) . '</title></head><body>'
            . '<p>' . e(__('lucaspalomba.backskin::lang.fallback.message', ['theme' => $culprit->name()])) . '</p>'
            . '<p><a href="">' . e(__('lucaspalomba.backskin::lang.fallback.reload')) . '</a></p></body></html>';
    }

    protected function brokenKey(BackendTheme $theme): string
    {
        return 'lucaspalomba.backskin.broken.' . $theme->code;
    }

    /**
     * signature changes whenever a file of the theme is edited, which lifts the broken mark.
     */
    protected function signature(BackendTheme $theme): string
    {
        $stamp = [];
        foreach (\File::allFiles($theme->path) as $file) {
            $stamp[] = $file->getRelativePathname() . '@' . $file->getMTime();
        }
        sort($stamp);
        return md5(implode('|', $stamp));
    }

    protected function logOnce(string $key, string $message): void
    {
        if (Cache::add('lucaspalomba.backskin.logged.' . $key, true, now()->addDay())) {
            Log::warning($message);
        }
    }

    /**
     * chain returns the active theme and its parents, most specific first.
     */
    public function chain(): array
    {
        $theme = $this->active();
        return $theme ? ThemeRegistry::instance()->chain($theme) : [];
    }

    /**
     * options lists the choices offered to administrators, standard skin first.
     */
    public function options(): array
    {
        $options = ['' => __('lucaspalomba.backskin::lang.site.standard')];
        foreach (ThemeRegistry::instance()->all() as $code => $theme) {
            if (!$theme->isCompatible()) {
                continue;
            }
            $options[$code] = $theme->name();
        }
        return $options;
    }

    /**
     * canManage tells whether the current administrator may choose themes.
     */
    public function canManage(): bool
    {
        return (bool) BackendAuth::userHasAccess('lucaspalomba.backskin.manage_themes');
    }

    /**
     * assign sets the theme of a site. Every screen that changes a theme goes through here.
     * An unknown code falls back to the standard skin.
     */
    public function assign(SiteDefinition $site, ?string $code): void
    {
        $code = $code ?: null;
        // Unknown codes are stored as null rather than trusted.
        if ($code !== null && !ThemeRegistry::instance()->find($code)) {
            $code = null;
        }
        if (SiteThemes::theme($site) === $code) {
            return;
        }

        SiteThemes::setTheme($site, $code);
    }

    public function isSafeMode(): bool
    {
        return (bool) Config::get('lucaspalomba.backskin::safe_mode', false);
    }
}
