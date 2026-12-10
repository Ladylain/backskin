<?php namespace LucasPalomba\Backskin\Classes;

use Cache;
use File;
use Log;
use Throwable;
use System\Classes\PluginManager;

/**
 * ThemeRegistry discovers the backend themes shipped with BackSkin and
 * those declared by other plugins through registerBackendThemes().
 */
class ThemeRegistry
{
    use \October\Rain\Support\Traits\Singleton;

    /**
     * @var BackendTheme[]|null themes indexed by code, built once per request.
     */
    protected ?array $themes = null;

    /**
     * @var array errors indexed by code, for themes that failed to load.
     */
    protected array $errors = [];

    public function all(): array
    {
        if ($this->themes === null) {
            $this->discover();
        }
        return $this->themes;
    }

    public function find(?string $code): ?BackendTheme
    {
        return $code ? ($this->all()[$code] ?? null) : null;
    }

    public function errors(): array
    {
        $this->all();
        return $this->errors;
    }

    /**
     * chain returns the theme followed by its parents, stopping on loops or missing parents.
     */
    public function chain(BackendTheme $theme): array
    {
        $chain = [$theme];
        $seen = [$theme->code => true];

        while (($parent = $theme->parentCode()) && !isset($seen[$parent]) && ($theme = $this->find($parent))) {
            $chain[] = $theme;
            $seen[$parent] = true;
        }

        return $chain;
    }

    protected function discover(): void
    {
        $this->themes = [];

        foreach (PluginManager::instance()->getRegistrationMethodValues('registerBackendThemes') as $pluginCode => $themes) {
            foreach ((array) $themes as $code => $path) {
                if (isset($this->themes[$code])) {
                    $this->errors[$code] = "Theme [{$code}] from {$pluginCode} is already registered.";
                    continue;
                }
                $this->add((string) $code, File::symbolizePath($path));
            }
        }
    }

    protected function add(string $code, string $path): void
    {
        try {
            $this->themes[$code] = BackendTheme::load($code, $path);
        }
        catch (Throwable $ex) {
            $this->errors[$code] = $ex->getMessage();
            // Once a day per theme and message: the registry is rebuilt on every request.
            if (Cache::add('lucaspalomba.backskin.logged.registry.' . md5($code . $ex->getMessage()), true, now()->addDay())) {
                Log::warning($ex->getMessage());
            }
        }
    }
}
