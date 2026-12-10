<?php namespace LucasPalomba\Backskin\Console;

use Illuminate\Console\Command;
use System\Models\SiteDefinition;
use LucasPalomba\Backskin\Classes\ThemeRegistry;
use LucasPalomba\Backskin\Classes\ThemeManager;

/**
 * backskin:list shows the available backend themes, load errors and the theme of each site.
 */
class ThemeList extends Command
{
    protected $signature = 'backskin:list';
    protected $description = 'List BackSkin backend themes and the theme used by each site.';

    public function handle()
    {
        $registry = ThemeRegistry::instance();

        $this->table(['Code', 'Name', 'Version', 'Kind', 'Parent', 'Path'], array_map(fn ($t) => [
            $t->code, $t->name(), $t->manifest['version'], $t->isDeclarative() ? 'declarative' : 'full', $t->parentCode() ?: '-', $t->path,
        ], array_values($registry->all())));

        foreach ($registry->errors() as $code => $error) {
            $this->error("{$code}: {$error}");
        }

        $this->table(['Site', 'Backend theme'], SiteDefinition::all()->map(fn ($s) => [
            $s->name, \LucasPalomba\Backskin\Classes\SiteThemes::theme($s) ?: 'standard',
        ])->all());

        if (ThemeManager::instance()->isSafeMode()) {
            $this->warn('Safe mode is ON: every site uses the standard October skin.');
        }
    }
}
