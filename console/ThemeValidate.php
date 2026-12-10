<?php namespace LucasPalomba\Backskin\Console;

use Illuminate\Console\Command;
use LucasPalomba\Backskin\Classes\ThemeRegistry;
use LucasPalomba\Backskin\Classes\ThemeValidator;

/**
 * backskin:validate checks the manifest, files and layout contract of one theme or of all of them.
 * It exits with 1 when a theme has errors, so it can run in a CI.
 */
class ThemeValidate extends Command
{
    protected $signature = 'backskin:validate {code? : Theme code; every theme when omitted}';
    protected $description = 'Check BackSkin backend themes: manifest, declared files and layout contract.';

    public function handle()
    {
        $registry = ThemeRegistry::instance();
        $codes = $this->argument('code')
            ? [$this->argument('code')]
            : array_unique(array_merge(array_keys($registry->all()), array_keys($registry->errors())));

        $validator = new ThemeValidator;
        $failed = 0;

        foreach ($codes as $code) {
            $result = $validator->validate($code);
            $theme = $registry->find($code);
            $this->line('');
            $this->line("<options=bold>{$code}</>" . ($theme ? '  ' . $theme->path : ''));

            foreach ($result['errors'] as $error) {
                $this->line("  <fg=red>error</>    {$error}");
            }
            foreach ($result['warnings'] as $warning) {
                $this->line("  <fg=yellow>warning</>  {$warning}");
            }
            if (!$result['errors'] && !$result['warnings']) {
                $this->line('  <fg=green>ok</>');
            }

            $failed += $result['errors'] ? 1 : 0;
        }

        $this->line('');
        if ($failed) {
            $this->error("{$failed} theme(s) with errors.");
            return 1;
        }

        $this->info(count($codes) . ' theme(s) checked, no error.');
        return 0;
    }
}
