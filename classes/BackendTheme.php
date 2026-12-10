<?php namespace LucasPalomba\Backskin\Classes;

use File;
use Yaml;
use ApplicationException;

/**
 * BackendTheme is one theme folder described by its theme.yaml manifest.
 */
class BackendTheme
{
    const MANIFEST_VERSION = 1;

    public string $code;
    public string $path;
    public array $manifest;

    public function __construct(string $code, string $path, array $manifest)
    {
        $this->code = $code;
        $this->path = rtrim($path, '/');
        $this->manifest = $manifest;
    }

    /**
     * load reads and validates the manifest of a theme folder.
     * @throws ApplicationException when the manifest is missing or invalid.
     */
    public static function load(string $code, string $path): static
    {
        if (!static::isValidCode($code)) {
            throw new ApplicationException("BackSkin: invalid theme code [{$code}].");
        }

        $file = rtrim($path, '/') . '/theme.yaml';
        if (!File::isFile($file)) {
            throw new ApplicationException("BackSkin: missing manifest {$file}.");
        }

        $manifest = Yaml::parseFile($file) ?: [];

        foreach (['code', 'name', 'version'] as $key) {
            if (empty($manifest[$key])) {
                throw new ApplicationException("BackSkin: [{$key}] is required in {$file}.");
            }
        }

        if ($manifest['code'] !== $code) {
            throw new ApplicationException("BackSkin: {$file} declares code [{$manifest['code']}] but is registered as [{$code}].");
        }

        if ((int) ($manifest['manifest'] ?? 1) > static::MANIFEST_VERSION) {
            throw new ApplicationException("BackSkin: {$file} needs a newer BackSkin (manifest {$manifest['manifest']}).");
        }

        $constraint = $manifest['requires']['october'] ?? null;
        if ($constraint !== null && (!is_string($constraint) || !static::isValidConstraint($constraint))) {
            throw new ApplicationException("BackSkin: [requires.october] in {$file} is not a valid version constraint.");
        }

        $theme = new static($code, $path, $manifest);

        if ($theme->isDeclarative() && $theme->containsCode()) {
            throw new ApplicationException("BackSkin: declarative theme [{$code}] must not contain PHP, JS, SVG or HTML files.");
        }

        return $theme;
    }

    public static function isValidCode($code): bool
    {
        return is_string($code) && preg_match('/^[a-z0-9][a-z0-9-]{0,63}$/', $code) === 1;
    }

    /**
     * requiredOctober returns the October version constraint of the manifest, if any.
     */
    public function requiredOctober(): ?string
    {
        $constraint = $this->manifest['requires']['october'] ?? null;
        return is_string($constraint) && trim($constraint) !== '' ? $constraint : null;
    }

    /**
     * isCompatible tells whether the installed October satisfies requires.october.
     * October only exposes major.minor (System::VERSION), so patch numbers in a constraint are not meaningful.
     */
    public function isCompatible(): bool
    {
        $constraint = $this->requiredOctober();
        if ($constraint === null || !class_exists(\Composer\Semver\Semver::class)) {
            return true;
        }

        try {
            return \Composer\Semver\Semver::satisfies(static::octoberVersion(), $constraint);
        }
        catch (\Throwable $ex) {
            return false;
        }
    }

    public static function octoberVersion(): string
    {
        return defined('System::VERSION') ? (string) constant('System::VERSION') : '0';
    }

    protected static function isValidConstraint(string $constraint): bool
    {
        if (!class_exists(\Composer\Semver\VersionParser::class)) {
            return true;
        }

        try {
            (new \Composer\Semver\VersionParser)->parseConstraints($constraint);
            return true;
        }
        catch (\Throwable $ex) {
            return false;
        }
    }

    /**
     * name is the manifest name, translated when it is a language key (author.plugin::lang.key).
     */
    public function name(): string
    {
        return (string) __((string) $this->manifest['name']);
    }

    /**
     * description is the manifest description, translated like the name. Empty when there is none.
     */
    public function description(): string
    {
        $description = $this->manifest['description'] ?? '';
        return is_string($description) ? (string) __($description) : '';
    }

    public function parentCode(): ?string
    {
        return $this->manifest['parent'] ?? null;
    }

    public function isDeclarative(): bool
    {
        return ($this->manifest['kind'] ?? 'full') === 'declarative';
    }

    public function layoutPath(): string
    {
        return $this->path . '/layouts';
    }

    /**
     * cssFiles returns the stylesheets declared in the manifest, relative to the theme.
     */
    public function cssFiles(): array
    {
        return $this->safeRelativePaths($this->manifest['assets']['css'] ?? []);
    }

    /**
     * jsFiles returns the scripts declared in the manifest; never for declarative themes.
     */
    public function jsFiles(): array
    {
        return $this->isDeclarative() ? [] : $this->safeRelativePaths($this->manifest['assets']['js'] ?? []);
    }

    /**
     * variables returns [name => default value] for the declared customisation variables.
     */
    public function variables(): array
    {
        $result = [];
        foreach ((array) ($this->manifest['variables'] ?? []) as $name => $def) {
            if (preg_match('/^[a-z0-9_-]+$/', (string) $name) && isset($def['default'])) {
                $result[$name] = (string) $def['default'];
            }
        }
        return $result;
    }

    protected function safeRelativePaths(array $paths): array
    {
        return array_values(array_filter($paths, function ($path) {
            return is_string($path)
                && !str_contains($path, '..')
                && !str_starts_with($path, '/')
                && File::isFile($this->path . '/' . $path);
        }));
    }

    protected function containsCode(): bool
    {
        foreach (File::allFiles($this->path) as $file) {
            if (in_array(strtolower($file->getExtension()), ['php', 'js', 'mjs', 'svg', 'html', 'htm', 'phtml'])) {
                return true;
            }
        }
        return false;
    }
}
