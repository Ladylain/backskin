<?php namespace LucasPalomba\Backskin\Classes;

use File;

/**
 * ThemeValidator checks a theme beyond what loading it requires: declared files, variables,
 * parent, and the layout contract of its default.php. Errors make the theme unsafe or unusable;
 * warnings point at what usually goes wrong for authors.
 *
 * The contract check reads the layout as text: it proves the elements are written there,
 * not that every code path renders them.
 */
class ThemeValidator
{
    /**
     * @var array contract element => pattern searched in default.php.
     */
    const CONTRACT = [
        "partial 'head'" => "/makeLayoutPartial\(\s*['\"]head['\"]/",
        "partial 'footer'" => "/makeLayoutPartial\(\s*['\"]footer['\"]/",
        "partial 'sidenav'" => "/makeLayoutPartial\(\s*['\"]sidenav['\"]/",
        "event 'backend.layout.extendHead'" => "/fireViewEvent\(\s*['\"]backend\.layout\.extendHead['\"]/",
        "event 'backend.layout.extendFooter'" => "/fireViewEvent\(\s*['\"]backend\.layout\.extendFooter['\"]/",
        "#layout-canvas" => "/id=[\"']layout-canvas[\"']/",
        "#layout-body.layout-container" => "/<[^>]*id=[\"']layout-body[\"'][^>]*class=[\"'][^\"']*\blayout-container\b|<[^>]*class=[\"'][^\"']*\blayout-container\b[^>]*id=[\"']layout-body[\"']/",
        "placeholder 'body'" => "/Block::placeholder\(\s*['\"]body['\"]/",
        "placeholder 'sidepanel'" => "/Block::placeholder\(\s*['\"]sidepanel['\"]/",
    ];

    protected array $errors = [];

    protected array $warnings = [];

    /**
     * validate returns ['errors' => [...], 'warnings' => [...]] for a theme code.
     */
    public function validate(string $code): array
    {
        $this->errors = $this->warnings = [];
        $registry = ThemeRegistry::instance();

        if (!$theme = $registry->find($code)) {
            $this->errors[] = $registry->errors()[$code] ?? "Theme [{$code}] is not registered.";
            return $this->result();
        }

        $file = 'theme.yaml';

        if (!$theme->isCompatible()) {
            $this->errors[] = "{$file}: requires October {$theme->requiredOctober()}, this site runs " . BackendTheme::octoberVersion() . '.';
        }

        if (($parent = $theme->parentCode()) && !$registry->find($parent)) {
            $this->errors[] = "{$file}: parent theme [{$parent}] is not registered.";
        }

        $this->checkAssets($theme, 'css', $theme->cssFiles());
        if ($theme->isDeclarative() && !empty($theme->manifest['assets']['js'])) {
            $this->warnings[] = "{$file}: assets.js is ignored for a declarative theme.";
        }
        else {
            $this->checkAssets($theme, 'js', $theme->jsFiles());
        }

        $this->checkVariables($theme);

        $preview = $theme->manifest['preview'] ?? 'assets/images/preview.png';
        if (!File::isFile($theme->path . '/' . $preview)) {
            $this->warnings[] = "{$preview}: no thumbnail, the theme screen shows its colors instead.";
        }

        if (!$this->cssMentionsScope($theme)) {
            $this->warnings[] = "assets/css: no rule is scoped under html.backskin-theme-{$code}; styles would leak into other themes' previews.";
        }

        // A child theme inherits the mapping of its parent.
        if (empty($theme->manifest['parent']) && $theme->cssFiles() && !$this->cssMentions($theme, '--backskin-color-')) {
            $this->warnings[] = "assets/css: no --backskin-color-* token is mapped; other plugins get Bootstrap's colours instead of this theme's.";
        }

        if (!$theme->isDeclarative()) {
            $this->checkLayouts($theme);
        }

        return $this->result();
    }

    protected function checkAssets(BackendTheme $theme, string $type, array $kept): void
    {
        foreach ((array) ($theme->manifest['assets'][$type] ?? []) as $path) {
            if (!in_array($path, $kept, true)) {
                $this->errors[] = "theme.yaml: assets.{$type} entry [" . (is_string($path) ? $path : gettype($path)) . '] is missing or not a relative path inside the theme.';
            }
        }
    }

    protected function checkVariables(BackendTheme $theme): void
    {
        $kept = $theme->variables();
        foreach ((array) ($theme->manifest['variables'] ?? []) as $name => $def) {
            if (!array_key_exists($name, $kept)) {
                $this->errors[] = "theme.yaml: variable [{$name}] needs a name made of a-z, 0-9, _ or - and a default value.";
            }
            elseif (!preg_match('/^[#a-zA-Z0-9 .,%()\'"-]+$/', $kept[$name])) {
                $this->errors[] = "theme.yaml: default of variable [{$name}] contains characters that are not allowed in CSS values.";
            }
            if (is_array($def) && array_key_exists('contrast', $def)
                && !preg_match('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', (string) $def['contrast'])) {
                $this->warnings[] = "theme.yaml: contrast of variable [{$name}] must be a hex colour such as \"#ffffff\"; it is ignored.";
            }
            if (str_starts_with((string) $name, 'color-')) {
                $this->warnings[] = "theme.yaml: variable [{$name}]: the color- prefix is reserved for the --backskin-color-* tokens; this variable is overridden by them.";
            }
        }
    }

    protected function cssMentionsScope(BackendTheme $theme): bool
    {
        $files = $theme->cssFiles();
        if (!$files) {
            return true;
        }
        foreach ($files as $css) {
            if (str_contains((string) File::get($theme->path . '/' . $css), 'backskin-theme-' . $theme->code)) {
                return true;
            }
        }
        return false;
    }

    protected function cssMentions(BackendTheme $theme, string $needle): bool
    {
        foreach ($theme->cssFiles() as $css) {
            if (str_contains((string) File::get($theme->path . '/' . $css), $needle)) {
                return true;
            }
        }
        return false;
    }

    protected function checkLayouts(BackendTheme $theme): void
    {
        $dir = $theme->layoutPath();
        if (!File::isDirectory($dir)) {
            return;
        }

        $default = $dir . '/default.php';
        if (File::isFile($default)) {
            $source = (string) File::get($default);
            foreach (static::CONTRACT as $element => $pattern) {
                if (!preg_match($pattern, $source)) {
                    $this->errors[] = "layouts/default.php: layout contract element {$element} not found.";
                }
            }
        }

        if (File::isFile($dir . '/auth.php')) {
            $this->warnings[] = 'layouts/auth.php: replaces October\'s sign-in layout, which changes with October; restyle it in CSS instead.';
        }

        $octoberPartials = array_map('basename', glob(base_path('modules/backend/layouts/_*.php')) ?: []);
        foreach (glob($dir . '/_*.php') ?: [] as $partial) {
            $name = basename($partial);
            if (in_array($name, $octoberPartials, true)) {
                $this->warnings[] = "layouts/{$name}: also replaces October's partial for every October screen that calls it. Use a prefixed name for a partial of your own.";
            }
        }
    }

    protected function result(): array
    {
        return ['errors' => $this->errors, 'warnings' => $this->warnings];
    }
}
