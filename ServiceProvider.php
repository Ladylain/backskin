<?php namespace LucasPalomba\Backskin;

use App;
use Event;
use Config;
use Route;
use Response;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;
use System\Models\SiteDefinition;
use System\Classes\SettingsManager;
use Backend\Models\BrandSetting;
use LucasPalomba\Backskin\Classes\Backskin;
use LucasPalomba\Backskin\Classes\SiteThemes;
use LucasPalomba\Backskin\Classes\ThemeManager;
use LucasPalomba\Backskin\Classes\ThemeColors;
use LucasPalomba\Backskin\Classes\ColorModePreference;
use LucasPalomba\Backskin\Classes\ThemeRegistry;
use LucasPalomba\Backskin\Classes\LayoutContext;
use LucasPalomba\Backskin\Models\Settings;

/**
 * BackSkin: backend themes for October CMS, chosen per site.
 *
 * BackSkin is a Composer library, not a plugin: theme plugins require it in their composer.json
 * and Laravel discovers this provider (extra.laravel.providers). It registers once, whatever
 * the number of theme plugins installed, and does with documented hooks what October does for
 * a plugin: language and configuration namespaces, settings entries, permission.
 */
class ServiceProvider extends BaseServiceProvider
{
    /**
     * @var array Theme codes posted with a site form, by model object id, until the site is saved.
     */
    protected static $pendingThemes = [];

    public function register()
    {
        $namespace = strtolower(Backskin::OWNER);

        if (!$this->app->configurationIsCached()) {
            Config::package($namespace, Backskin::path('config'));
        }

        $this->callAfterResolving('translator', function ($translator) use ($namespace) {
            $translator->addNamespace($namespace, Backskin::path('lang'));
            if (App::runningInBackend()) {
                $translator->addJsonPath(Backskin::path('lang'));
            }
        });

        if ($this->app->runningInConsole()) {
            $this->commands([
                \LucasPalomba\Backskin\Console\ThemeList::class,
                \LucasPalomba\Backskin\Console\ThemeValidate::class,
                \LucasPalomba\Backskin\Console\ThemeCreate::class,
            ]);
        }
    }

    public function boot()
    {
        // The dispatcher behaves like the standard skin while no theme is active.
        Config::set('backend.skin', \LucasPalomba\Backskin\Skins\Dispatcher::class);

        $this->registerAssetRoute();
        $this->registerBackendEntries();
        $this->extendSiteForm();
        $this->injectThemeAssets();
        $this->keepColorModePerSite();
        $this->placeScoreboard();
        $this->addStandardPalette();
        $this->pointContentMenuAtFirstSection();

        // Layouts read their data from $backskinLayout instead of computing it in the markup.
        // The listener returns nothing: a value would replace the page.
        Event::listen('backend.page.beforeDisplay', function ($controller, $action, $params) {
            $controller->vars['backskinLayout'] = new LayoutContext($controller);
        });

        // Runs before October's own error page: a theme that crashes is set aside instead of locking admins out.
        Event::listen('exception.beforeRender', function ($exception, $httpCode, $request) {
            return ThemeManager::instance()->handleLayoutFailure($exception, $request);
        }, 100);
    }

    /**
     * pointContentMenuAtFirstSection: Tailor links its Content menu to tailor/entries, a URL that only
     * exists followed by a section (tailor/entries/<section>) and answers 404 on its own. The menus of
     * the themes follow the item's URL, so it is pointed at its first section the user may open.
     */
    protected function pointContentMenuAtFirstSection(): void
    {
        Event::listen('backend.page.beforeDisplay', function () {
            $index = rtrim(\Backend::url('tailor/entries'), '/');
            foreach (\BackendMenu::listMainMenuItems() as $item) {
                $sideMenu = (array) $item->sideMenu;
                if (rtrim((string) $item->url, '/') !== $index || !$sideMenu) {
                    continue;
                }
                $first = reset($sideMenu);
                if ($first && $first->url) {
                    $item->url = $first->url;
                }
            }
        });
    }

    /**
     * registerBackendEntries adds the permission and the settings entries, and makes the
     * Themes controller reachable: October looks backend controllers up from the URL in
     * lower case, which Composer's autoloader cannot match, so the class is loaded first.
     */
    protected function registerBackendEntries(): void
    {
        Event::listen('backend.roles.extendPermissions', function ($manager) {
            $manager->registerPermissions(Backskin::OWNER, $this->permissions());
        });

        Event::listen('system.settings.extendItems', function ($manager) {
            $manager->registerSettingItems(Backskin::OWNER, $this->settingItems());
        });

        if (App::runningInBackend()) {
            class_exists(\LucasPalomba\Backskin\Controllers\Themes::class);
        }
    }

    /**
     * registerAssetRoute serves the library's own stylesheets, scripts and images, which live in
     * vendor/ where the web server does not look. URLs carry the file date (Backskin::assetUrl),
     * so a versioned file is cached for a year.
     */
    protected function registerAssetRoute(): void
    {
        if ($this->app->routesAreCached()) {
            return;
        }

        Route::get(Backskin::ASSET_ROUTE . '/{path}', function ($path) {
            $file = Backskin::assetFile((string) $path);
            if ($file === null) {
                abort(404);
            }
            $type = Backskin::ASSET_TYPES[strtolower(pathinfo($file, PATHINFO_EXTENSION))];
            return Response::file($file, [
                'Content-Type' => $type,
                'Cache-Control' => request()->has('v') ? 'public, max-age=31536000, immutable' : 'public, max-age=3600',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        })->where('path', 'assets/.+');
    }

    protected function permissions(): array
    {
        return [
            'lucaspalomba.backskin.manage_themes' => [
                'tab' => 'lucaspalomba.backskin::lang.plugin.name',
                'label' => 'lucaspalomba.backskin::lang.site.theme',
            ],
        ];
    }

    protected function settingItems(): array
    {
        return [
            'themes' => [
                'label' => 'lucaspalomba.backskin::lang.themes.title',
                'description' => 'lucaspalomba.backskin::lang.themes.description',
                'category' => SettingsManager::CATEGORY_BACKEND,
                'icon' => 'icon-paint-brush',
                'url' => \Backend::url('lucaspalomba/backskin/themes'),
                'permissions' => ['lucaspalomba.backskin.manage_themes'],
                'order' => 505,
            ],
            // Shortcut to the colours of the theme worn by the site being edited.
            'theme_colors' => [
                'label' => 'lucaspalomba.backskin::lang.customize.link',
                'description' => 'lucaspalomba.backskin::lang.customize.menu_description',
                'category' => SettingsManager::CATEGORY_BACKEND,
                'icon' => 'icon-tint',
                'url' => \Backend::url('lucaspalomba/backskin/themes/customize'),
                'permissions' => ['lucaspalomba.backskin.manage_themes'],
                'order' => 506,
            ],
        ];
    }

    /**
     * extendSiteForm adds the backend theme choice to Settings → Sites.
     */
    protected function extendSiteForm(): void
    {
        Event::listen('backend.form.extendFields', function ($widget) {
            if ($widget->isNested || !$widget->model instanceof SiteDefinition) {
                return;
            }

            if (!ThemeManager::instance()->canManage()) {
                return;
            }

            $options = ThemeManager::instance()->options();

            // No column holds the theme: the form reads it from SiteThemes.
            if ($widget->model->exists) {
                $widget->model->setAttribute('backskin_theme', SiteThemes::theme($widget->model));
            }

            $widget->addTabFields([
                'backskin_theme' => [
                    'tab' => 'lucaspalomba.backskin::lang.site.tab',
                    'label' => 'lucaspalomba.backskin::lang.site.theme',
                    'comment' => 'lucaspalomba.backskin::lang.site.theme_comment',
                    'type' => 'dropdown',
                    'options' => $options,
                ],
            ]);
        });

        // The field is not a column: it is taken out of the attributes before the site is saved,
        // then stored by ThemeManager::assign() (which drops unknown codes) once the site has an id.
        SiteDefinition::extend(function ($model) {
            $model->addFillable('backskin_theme');

            $model->bindEvent('model.beforeSave', function () use ($model) {
                if (!array_key_exists('backskin_theme', $model->getAttributes())) {
                    return;
                }
                // Kept aside, not on the model: any property set on a model becomes an attribute.
                static::$pendingThemes[spl_object_id($model)] = (string) $model->getAttribute('backskin_theme');
                unset($model->backskin_theme);
            });

            $model->bindEvent('model.afterSave', function () use ($model) {
                $key = spl_object_id($model);
                if (!array_key_exists($key, static::$pendingThemes)) {
                    return;
                }
                $code = static::$pendingThemes[$key];
                unset(static::$pendingThemes[$key]);
                ThemeManager::instance()->assign($model, $code !== '' ? $code : null);
            });
        });
    }

    /**
     * keepColorModePerSite remembers October's light / dark / auto switch per user and per site,
     * under every theme and under the standard skin.
     */
    protected function keepColorModePerSite(): void
    {
        Event::listen('backend.page.beforeDisplay', function ($controller, $action, $params) {
            ColorModePreference::apply();
        });

        // Runs after the auth check of Controller::run(): only signed-in users get here.
        Event::listen('backend.ajax.beforeRunHandler', function ($controller, $handler) {
            if ($handler === 'onBackskinSaveColorMode') {
                return ['saved' => ColorModePreference::save(post('mode'))];
            }
        });

        Event::listen('backend.layout.extendHead', function ($controller, $layout) {
            // October's switcher writes its cookie on click; send the new value once it is set.
            return '<script>document.addEventListener("click",function(e){'
                . 'if(!e.target.closest(\'[data-control="color-mode-switcher"] a\'))return;'
                . 'setTimeout(function(){var m=(document.cookie.match(/(?:^|; )admin_color_mode_user=([^;]*)/)||[])[1];'
                . 'if(m&&window.jQuery&&jQuery.request)jQuery.request("onBackskinSaveColorMode",{data:{mode:m},loading:false});},0);});</script>';
        });
    }

    /**
     * placeScoreboard reads the optional `scoreboardPosition` key of a list configuration
     * (top, the default, or right) and exposes it to the theme as a body class. October ignores
     * keys it does not know, so the key is harmless under the standard skin and in safe mode.
     */
    protected function placeScoreboard(): void
    {
        Event::listen('backend.page.beforeDisplay', function ($controller, $action, $params) {
            if (!ThemeManager::instance()->chain()
                || !$controller->isClassExtendedWith(\Backend\Behaviors\ListController::class)) {
                return;
            }
            try {
                $position = $controller->listGetConfig()->scoreboardPosition ?? null;
            } catch (\Throwable $e) {
                // A list configuration October cannot read fails later with October's own message.
                return;
            }
            if ($position === 'right') {
                $controller->bodyClass = trim($controller->bodyClass . ' backskin-scoreboard-right');
            }
        });
    }

    /**
     * injectThemeAssets adds the active theme stylesheets, scripts and variables to every layout.
     */
    protected function injectThemeAssets(): void
    {
        Event::listen('backend.layout.extendHead', function ($controller, $layout) {
            $chain = array_reverse(ThemeManager::instance()->chain());
            if (!$chain) {
                return $this->standardPaletteHead($controller, $layout);
            }

            // Page finder shared by the themes (layouts/_backskin_palette.php); inert without its markup.
            $html = '<script type="module" src="' . e(Backskin::assetUrl('assets/js/palette.js')) . '"></script>' . PHP_EOL;
            // Scoreboard placement shared by the themes; each theme then restyles the scoreboard itself.
            $html .= '<link rel="stylesheet" href="' . e(Backskin::assetUrl('assets/css/scoreboard.css')) . '">' . PHP_EOL;
            // Dropdown menus with submenus stay unclipped in every theme.
            $html .= '<link rel="stylesheet" href="' . e(Backskin::assetUrl('assets/css/dropdown.css')) . '">' . PHP_EOL;
            // List filter popovers in the theme's menu colours.
            $html .= '<link rel="stylesheet" href="' . e(Backskin::assetUrl('assets/css/filter.css')) . '">' . PHP_EOL;
            // Tree section actions (Editor, Pages…) kept visible in every theme.
            $html .= '<link rel="stylesheet" href="' . e(Backskin::assetUrl('assets/css/treeview.css')) . '">' . PHP_EOL;
            // Settings menu: no second search box where the page finder already searches settings.
            $html .= '<link rel="stylesheet" href="' . e(Backskin::assetUrl('assets/css/settingsnav.css')) . '">' . PHP_EOL;
            // Shortcut keys shown beside the page finder entries added by plugins.
            $html .= '<link rel="stylesheet" href="' . e(Backskin::assetUrl('assets/css/palette.css')) . '">' . PHP_EOL;
            // Colour tokens other plugins can read (--backskin-color-*); each theme maps them after this file.
            $html .= '<link rel="stylesheet" href="' . e(Backskin::assetUrl('assets/css/colors.css')) . '">' . PHP_EOL;
            foreach ($chain as $theme) {
                $base = \File::localToPublic($theme->path);
                // Theme files are served as static files: version them so browsers drop stale copies after an update.
                $url = function ($file) use ($theme, $base) {
                    $mtime = @filemtime($theme->path . '/' . $file);
                    return \Url::asset($base . '/' . $file) . ($mtime ? '?v=' . $mtime : '');
                };
                foreach ($theme->cssFiles() as $css) {
                    $html .= '<link rel="stylesheet" href="' . e($url($css)) . '">' . PHP_EOL;
                }
                foreach ($theme->jsFiles() as $js) {
                    $html .= '<script type="module" src="' . e($url($js)) . '"></script>' . PHP_EOL;
                }
            }

            $html .= $this->shortcutsJson($controller);

            // Theme defaults, then the colours customised for the site being edited.
            $vars = ThemeColors::active();

            $css = '';
            foreach ($vars as $name => $value) {
                // Values end up inside a <style> block: keep only harmless characters.
                if (preg_match('/^[#a-zA-Z0-9 .,%()\'"-]+$/', $value)) {
                    $css .= "--backskin-{$name}:{$value};";
                }
            }

            $classes = array_map(fn($theme) => '"backskin-theme-' . e($theme->code) . '"', $chain);

            // A theme's colors are part of its identity: the Branding & Appearance palette never
            // replaces them. It only remains as October's own fallback for what a theme leaves unstyled.
            $brandCss = '';
            try {
                // October prints its brand styles before this event; repeat them after the theme
                // so the custom stylesheet of the Styles tab still wins at equal specificity.
                if (trim((string) BrandSetting::get('custom_css')) !== '') {
                    $brandCss = '<style>' . BrandSetting::renderCss() . '</style>' . PHP_EOL;
                }
            }
            catch (\Throwable $ex) {
                // Branding must never take the back-office down.
            }

            $classes = implode(',', $classes);

            return $html
                . $brandCss
                . '<style>:root{' . $css . '}</style>' . PHP_EOL
                // Every theme of the chain gets its class, so a parent's scoped CSS keeps applying to its children.
                . '<script>document.documentElement.classList.add("backskin",' . $classes . ')</script>';
        });
    }

    /**
     * addStandardPalette gives October's standard skin the page finder (Ctrl K) of the themes:
     * a search button in the main menu toolbar and the finder at the end of the page.
     * Never in safe mode, never under a theme (the theme renders its own), and only when
     * the option is on (Settings, see the Backend themes screen).
     */
    protected function addStandardPalette(): void
    {
        Event::listen('backend.layout.extendMainMenuToolbar', function () {
            if (!$this->wantsStandardPalette()) {
                return;
            }
            // October's own "taskbar item" sample (layouts/_mainmenu.php); its styles need data-main-menu,
            // which no script reads. _mainmenu is rendered twice (inline and vertical), so no id.
            $label = e(__('lucaspalomba.backskin::lang.standard_palette.open'));
            return '<div class="toolbar-item fix-width backskin-standard-search"><ul class="mainmenu-items mainmenu-extras" data-main-menu>'
                . '<li class="mainmenu-item mainmenu-taskbar has-nolabel"><a href="#" role="button" data-backskin-palette-open title="' . $label . '" aria-label="' . $label . '">'
                . '<span class="nav-icon"><i class="icon-search"></i></span><span class="nav-label">' . e(__('lucaspalomba.backskin::lang.standard_palette.button')) . '</span></a></li></ul></div>';
        });

        Event::listen('backend.layout.extendFooter', function ($controller, $layout = null) {
            if ($layout !== 'default' || !$this->wantsStandardPalette()) {
                return;
            }
            try {
                return $controller->makeLayoutPartial('backskin_palette', ['prefix' => 'backskin']);
            }
            catch (\Throwable $ex) {
                // The standard skin is the way back when something fails: it never breaks because of the finder.
                \Log::warning('BackSkin: the page finder could not be added to the standard skin: ' . $ex->getMessage());
                return '';
            }
        });
    }

    protected function wantsStandardPalette(): bool
    {
        $manager = ThemeManager::instance();
        return !$manager->isSafeMode() && !$manager->chain() && \BackendAuth::getUser() && Settings::standardPalette();
    }

    /**
     * standardPaletteHead returns the scripts and styles of the page finder under the standard skin.
     */
    protected function standardPaletteHead($controller, $layout): string
    {
        if ($layout !== 'default' || !$this->wantsStandardPalette()) {
            return '';
        }
        $html = '';
        foreach (['assets/js/palette.js', 'assets/css/palette.css', 'assets/css/standard-palette.css'] as $file) {
            $src = e(Backskin::assetUrl($file));
            $html .= str_ends_with($file, '.js')
                ? '<script type="module" src="' . $src . '"></script>' . PHP_EOL
                : '<link rel="stylesheet" href="' . $src . '">' . PHP_EOL;
        }
        return $html
            . $this->shortcutsJson($controller)
            // Not "backskin": the themes' shared sheets key on it, and the standard skin has no theme.
            . '<script>document.documentElement.classList.add("backskin-standard")</script>';
    }

    /**
     * shortcutsJson returns the shortcuts of the page finder entries added by plugins
     * (assets/js/palette.js reads them), or nothing.
     */
    protected function shortcutsJson($controller): string
    {
        $shortcuts = [];
        try {
            $context = $controller->vars['backskinLayout'] ??= new LayoutContext($controller);
            foreach ($context->paletteItems() as $item) {
                if ($item->shortcut) {
                    $shortcuts[$item->shortcut] = $item->url;
                }
            }
        }
        catch (\Throwable $ex) {
            // Shortcuts must never take the back-office down.
        }
        if (!$shortcuts) {
            return '';
        }
        return '<script type="application/json" id="backskin-shortcuts">'
            . json_encode($shortcuts, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES)
            . '</script>' . PHP_EOL;
    }
}
