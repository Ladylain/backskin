<?php namespace LucasPalomba\Backskin\Console;

use File;
use Illuminate\Console\Command;
use LucasPalomba\Backskin\Classes\BackendTheme;
use LucasPalomba\Backskin\Classes\ThemeRegistry;

/**
 * backskin:create writes the skeleton of a new backend theme in a provider plugin.
 * BackSkin is a Composer library: every theme lives in a plugin, which requires the library.
 *
 *  - full (default): manifest, a layout that keeps the contract, a top bar partial, CSS and JS;
 *  - --declarative: manifest and CSS only, over the standard back-office;
 *  - --parent=code: manifest and CSS only, inheriting the layouts of another theme.
 *
 * It never edits an existing file: the line to add to the provider plugin is printed instead.
 */
class ThemeCreate extends Command
{
    protected $signature = 'backskin:create
        {code : Theme code, a-z 0-9 and -}
        {--plugin= : Provider plugin that will hold the theme, e.g. Acme.Nordskin (required)}
        {--name= : Name shown in the theme screen}
        {--parent= : Inherit the layouts of this theme}
        {--declarative : Styles only, over the standard back-office}';

    protected $description = 'Create the skeleton of a BackSkin backend theme.';

    public function handle()
    {
        $code = (string) $this->argument('code');
        if (!BackendTheme::isValidCode($code)) {
            $this->error("Invalid theme code [{$code}]: use lowercase letters, digits and -.");
            return 1;
        }

        $registry = ThemeRegistry::instance();
        if ($registry->find($code) || isset($registry->errors()[$code])) {
            $this->error("A theme [{$code}] is already registered.");
            return 1;
        }

        $parent = $this->option('parent');
        if ($parent && !$registry->find($parent)) {
            $this->error("Parent theme [{$parent}] is not registered.");
            return 1;
        }

        [$base, $symbol] = $this->targetFolder();
        if (!$base) {
            return 1;
        }

        $target = $base . '/themes/' . $code;
        if (File::exists($target)) {
            $this->error("{$target} already exists.");
            return 1;
        }

        $kind = ($parent || $this->option('declarative')) ? 'declarative' : 'full';
        $vars = [
            '{{code}}' => $code,
            '{{name}}' => $this->option('name') ?: ucwords(str_replace('-', ' ', $code)),
            '{{prefix}}' => $code,
            '{{parent}}' => $parent ? "parent: {$parent}\n" : '',
        ];

        $stubs = __DIR__ . '/stubs/' . $kind;
        foreach (File::allFiles($stubs) as $file) {
            $path = $target . '/' . strtr($file->getRelativePathname(), $vars);
            File::makeDirectory(dirname($path), 0755, true, true);
            File::put($path, strtr($file->getContents(), $vars));
            $this->line('  created ' . $path);
        }

        $this->info("Theme [{$code}] created ({$kind}" . ($parent ? ", parent {$parent}" : '') . ').');

        if ($symbol) {
            $this->line('');
            $this->line('Require the library in the composer.json of ' . $this->option('plugin') . ':');
            $this->line('');
            $this->line('    "require": { "lucaspalomba/backskin": "^1.0" }');
            $this->line('');
            $this->line('Then declare the theme in its Plugin.php:');
            $this->line('');
            $this->line('    public function registerBackendThemes()');
            $this->line('    {');
            $this->line('        return [');
            $this->line("            '{$code}' => '{$symbol}/themes/{$code}',");
            $this->line('        ];');
            $this->line('    }');
        }

        $this->line('');
        $this->line("Then: php artisan backskin:validate {$code}, and pick it in Settings → Backend themes.");
        return 0;
    }

    /**
     * targetFolder returns [folder, symbolized folder] of the provider plugin.
     */
    protected function targetFolder(): array
    {
        if (!$plugin = $this->option('plugin')) {
            $this->error('A theme lives in a provider plugin: add --plugin=Author.Plugin (create it first with php artisan create:plugin).');
            return [null, null];
        }

        if (!preg_match('/^[A-Za-z0-9_]+\.[A-Za-z0-9_]+$/', $plugin)) {
            $this->error("Invalid plugin code [{$plugin}]: use Author.Plugin.");
            return [null, null];
        }

        $relative = strtolower(str_replace('.', '/', $plugin));
        $folder = plugins_path($relative);
        if (!File::isFile($folder . '/Plugin.php')) {
            $this->error("Plugin {$plugin} not found in plugins/{$relative}. Create it first: php artisan create:plugin {$plugin}");
            return [null, null];
        }

        return [$folder, '$/' . $relative];
    }
}
