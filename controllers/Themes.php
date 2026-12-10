<?php namespace LucasPalomba\Backskin\Controllers;

use File;
use Site;
use Url;
use Flash;
use BackendAuth;
use BackendMenu;
use Throwable;
use ApplicationException;
use Backend\Classes\Controller;
use System\Classes\SettingsManager;
use System\Models\SiteDefinition;
use October\Rain\Exception\ForbiddenException;
use LucasPalomba\Backskin\Classes\BackendTheme;
use LucasPalomba\Backskin\Classes\ThemeManager;
use LucasPalomba\Backskin\Classes\ThemeRegistry;
use LucasPalomba\Backskin\Classes\ThemeColors;
use LucasPalomba\Backskin\Classes\ThemeCatalog;
use LucasPalomba\Backskin\Classes\SiteThemes;
use LucasPalomba\Backskin\Classes\Backskin;
use LucasPalomba\Backskin\Models\Settings;

/**
 * Themes is the "Backend themes" screen in Settings: installed themes and the theme of each site.
 * The layout reuses the markup and stylesheet of the CMS theme selector (modules/cms).
 */
class Themes extends Controller
{
    public $requiredPermissions = ['lucaspalomba.backskin.manage_themes'];

    public function __construct()
    {
        parent::__construct();

        // Same stylesheet as Settings > Frontend theme; the page stays usable without it.
        if (File::isFile(base_path('modules/cms/assets/css/themes.css'))) {
            $this->addCss('/modules/cms/assets/css/themes.css');
        }

        BackendMenu::setContext('October.System', 'system', 'settings');
        SettingsManager::setContext('LucasPalomba.Backskin', 'themes');
    }

    public function index()
    {
        $this->pageTitle = 'lucaspalomba.backskin::lang.themes.title';
        $this->bodyClass = 'compact-container';
        $this->prepareVars();
    }

    /**
     * docs shows the theme authoring guide, in the backend language when it exists.
     */
    public function docs()
    {
        $this->pageTitle = 'lucaspalomba.backskin::lang.docs.title';
        $this->bodyClass = 'compact-container';

        $dir = Backskin::path('docs');
        $locale = preg_replace('/[^a-z]/', '', strtolower(substr((string) \App::getLocale(), 0, 2)));
        $file = File::isFile("{$dir}/{$locale}/themes.md") ? "{$dir}/{$locale}/themes.md" : "{$dir}/fr/themes.md";

        $this->vars['html'] = File::isFile($file) ? \Markdown::parse(File::get($file)) : '';
    }

    /**
     * onUseTheme assigns one theme (or the standard skin) to the site the button was rendered for.
     */
    public function onUseTheme()
    {
        $this->checkManageAccess();

        $code = $this->validThemeCode(post('theme'));
        $site = SiteDefinition::find((int) post('site_id'));
        if (!$site) {
            throw new ApplicationException(__('lucaspalomba.backskin::lang.themes.unknown_site'));
        }

        ThemeManager::instance()->assign($site, $code);

        Flash::success(__('lucaspalomba.backskin::lang.themes.applied', [
            'theme' => $this->themeLabel($code),
            'site' => $site->name,
        ]));

        // The skin itself changes: a full reload is needed to see the new look.
        return redirect()->refresh();
    }

    /**
     * onSetStandardPalette turns the page finder of the standard skin on or off (all sites).
     */
    public function onSetStandardPalette()
    {
        $this->checkManageAccess();

        $on = (bool) post('standard_palette');
        Settings::set('standard_palette', $on);

        Flash::success(__('lucaspalomba.backskin::lang.standard_palette.' . ($on ? 'saved_on' : 'saved_off')));
    }

    /**
     * onLoadSitesForm opens the per-site table in a popup.
     */
    public function onLoadSitesForm()
    {
        $this->checkManageAccess();
        $this->prepareVars();

        return $this->makePartial('sites_form');
    }

    public function onSave()
    {
        $this->checkManageAccess();

        $choices = (array) post('site_themes', []);
        $manager = ThemeManager::instance();

        // Validate every choice before saving any of them.
        $codes = [];
        foreach ($choices as $siteId => $code) {
            $codes[$siteId] = $this->validThemeCode($code);
        }

        foreach (SiteDefinition::all() as $site) {
            if (array_key_exists($site->id, $codes)) {
                $manager->assign($site, $codes[$site->id]);
            }
        }

        Flash::success(__('lucaspalomba.backskin::lang.themes.saved'));

        // Reload so the new theme of the edited site is visible at once.
        return redirect()->refresh();
    }

    /**
     * customize edits the colours of one theme for one site: ?site=<id>&theme=<code>.
     * Without parameters, the site being edited and its theme are used.
     */
    public function customize()
    {
        $this->checkManageAccess();
        $this->pageTitle = 'lucaspalomba.backskin::lang.customize.title';
        // Highlight the "Customise colours" entry of the Settings menu rather than the themes list.
        SettingsManager::setContext('LucasPalomba.Backskin', 'theme_colors');
        $this->addJs(Backskin::assetUrl('assets/js/customize.js'));

        $registry = ThemeRegistry::instance();
        $sites = SiteDefinition::orderBy('sort_order')->get();
        $notice = null;

        $site = get('site') !== null ? $sites->firstWhere('id', (int) get('site')) : null;
        if (get('site') !== null && !$site) {
            $notice = __('lucaspalomba.backskin::lang.themes.unknown_site');
        }
        if (!$site) {
            try {
                $site = Site::getEditSite();
            }
            catch (Throwable $ex) {
                $site = null;
            }
            $site = $site ? $sites->firstWhere('id', $site->id) : null;
            $site = $site ?: $sites->first();
        }

        $themes = array_filter($registry->all(), fn($theme) => $theme->isCompatible());

        $theme = null;
        if (get('theme') !== null) {
            $code = (string) get('theme');
            $theme = BackendTheme::isValidCode($code) ? ($themes[$code] ?? null) : null;
            if (!$theme) {
                $notice = __('lucaspalomba.backskin::lang.themes.unknown_theme');
            }
        }
        if (!$theme && $site) {
            $theme = $themes[(string) SiteThemes::theme($site)] ?? null;
        }
        if (!$theme) {
            foreach ($themes as $candidate) {
                if (ThemeColors::definitions($candidate)) {
                    $theme = $candidate;
                    break;
                }
            }
        }

        $definitions = $theme ? ThemeColors::definitions($theme) : [];
        $stored = $theme ? array_intersect_key(ThemeColors::stored($site, $theme->code), $definitions) : [];

        $fields = [];
        foreach ($definitions as $name => $def) {
            $fields[$name] = $def + ['value' => $stored[$name] ?? $def['default']];
        }

        $this->vars['sites'] = $sites;
        $this->vars['site'] = $site;
        $this->vars['themes'] = $themes;
        $this->vars['theme'] = $theme;
        $this->vars['fields'] = $fields;
        $this->vars['customised'] = (bool) $stored;
        $this->vars['notice'] = $notice;
        $this->vars['isCurrent'] = $site && $theme && (string) SiteThemes::theme($site) === $theme->code;
        $this->vars['previewUrl'] = $site ? \Backend::url('dashboard') . '?_site_id=' . (int) $site->id : null;
        $this->vars['brandingUrl'] = $this->brandingUrl();
        $this->vars['safeMode'] = ThemeManager::instance()->isSafeMode();
    }

    /**
     * onSaveColors stores the colours of one theme for one site. Values are checked against the
     * theme manifest; a low contrast is reported but never blocks the save.
     */
    public function onSaveColors()
    {
        $this->checkManageAccess();
        [$site, $theme] = $this->colorTarget();

        [$values, $errors] = ThemeColors::validate($theme, post('colors', []));
        if ($errors) {
            throw new ApplicationException(implode(' ', $errors));
        }

        ThemeColors::save($site, $theme, $values);

        $low = ThemeColors::lowContrast($theme, $values);
        if ($low) {
            Flash::warning(__('lucaspalomba.backskin::lang.customize.saved_low_contrast', ['labels' => implode(', ', $low)]));
        }
        else {
            Flash::success(__('lucaspalomba.backskin::lang.customize.saved', ['theme' => $theme->name(), 'site' => $site->name]));
        }

        return redirect()->refresh();
    }

    /**
     * onResetColors forgets every colour customised for one theme on one site.
     */
    public function onResetColors()
    {
        $this->checkManageAccess();
        [$site, $theme] = $this->colorTarget();

        ThemeColors::save($site, $theme, []);

        Flash::success(__('lucaspalomba.backskin::lang.customize.reset_done', ['theme' => $theme->name(), 'site' => $site->name]));

        return redirect()->refresh();
    }

    /**
     * colorTarget returns the site and the theme posted with a colour form.
     */
    protected function colorTarget(): array
    {
        $code = $this->validThemeCode(post('theme'));
        if ($code === null) {
            // The standard skin has no colours of its own to customise.
            throw new ApplicationException(__('lucaspalomba.backskin::lang.themes.unknown_theme'));
        }

        $site = SiteDefinition::find((int) post('site_id'));
        if (!$site) {
            throw new ApplicationException(__('lucaspalomba.backskin::lang.themes.unknown_site'));
        }

        return [$site, ThemeRegistry::instance()->find($code)];
    }

    /**
     * brandingUrl returns the Branding & Appearance page, or null when the user may not open it.
     */
    protected function brandingUrl(): ?string
    {
        try {
            $item = SettingsManager::instance()->findSettingItem('October.Backend', 'branding');
        }
        catch (Throwable $ex) {
            return null;
        }

        if (!$item || ($item->permissions && !BackendAuth::userHasAccess($item->permissions, false))) {
            return null;
        }

        return $item->url;
    }

    protected function prepareVars(): void
    {
        $registry = ThemeRegistry::instance();
        $sites = SiteDefinition::orderBy('sort_order')->get();

        try {
            $editSite = Site::getEditSite();
        }
        catch (Throwable $ex) {
            $editSite = null;
        }

        $themes = [];
        foreach ($registry->all() as $code => $theme) {
            $parent = $theme->parentCode() ? $registry->find($theme->parentCode()) : null;
            $themes[$code] = [
                'code' => $code,
                'name' => $theme->name(),
                'author' => (string) ($theme->manifest['author'] ?? ''),
                'description' => $theme->description(),
                'version' => (string) ($theme->manifest['version'] ?? ''),
                'kind' => $theme->isDeclarative() ? 'declarative' : 'full',
                'parent' => $theme->parentCode() ? ($parent ? $parent->name() : $theme->parentCode()) : null,
                'preview' => $this->previewUrl($theme),
                'colors' => $this->previewColors($theme),
                'incompatible' => $theme->isCompatible() ? null : __('lucaspalomba.backskin::lang.themes.incompatible', [
                    'required' => $theme->requiredOctober(),
                    'version' => BackendTheme::octoberVersion(),
                ]),
                'broken' => ThemeManager::instance()->isBroken($theme),
                'usedBy' => $sites->filter(fn($s) => (string) SiteThemes::theme($s) === (string) $code)->pluck('name')->all(),
                'hasColors' => $theme->isCompatible() && (bool) ThemeColors::definitions($theme),
                'customizeUrl' => \Backend::url('lucaspalomba/backskin/themes/customize') . '?' . http_build_query(array_filter([
                    'site' => $editSite ? $editSite->id : null,
                    'theme' => $code,
                ])),
            ];
        }

        $this->vars['themes'] = $themes;
        $this->vars['standardUsedBy'] = $sites->filter(fn($s) => !$registry->find(SiteThemes::theme($s)))->pluck('name')->all();
        $this->vars['errors'] = array_map([$this, 'publicMessage'], $registry->errors());
        // Official themes not installed here; a theme that failed to load is installed all the same.
        $this->vars['catalog'] = ThemeCatalog::missing(array_merge(array_keys($themes), array_keys($registry->errors())));
        $this->vars['sites'] = $sites;
        $this->vars['editSite'] = $editSite;
        $this->vars['editCode'] = $editSite ? ($registry->find(SiteThemes::theme($editSite)) ? SiteThemes::theme($editSite) : '') : null;
        $this->vars['options'] = ThemeManager::instance()->options();
        $this->vars['safeMode'] = ThemeManager::instance()->isSafeMode();
        $this->vars['standardPalette'] = Settings::standardPalette();
        $this->vars['brandingUrl'] = $this->brandingUrl();
    }

    protected function checkManageAccess(): void
    {
        if (!BackendAuth::userHasAccess('lucaspalomba.backskin.manage_themes')) {
            throw new ForbiddenException;
        }
    }

    /**
     * validThemeCode returns null for the standard skin, or a code known to the registry.
     */
    protected function validThemeCode($code): ?string
    {
        $code = is_string($code) ? trim($code) : '';
        if ($code === '') {
            return null;
        }

        $theme = BackendTheme::isValidCode($code) ? ThemeRegistry::instance()->find($code) : null;
        if (!$theme) {
            throw new ApplicationException(__('lucaspalomba.backskin::lang.themes.unknown_theme'));
        }
        if (!$theme->isCompatible()) {
            throw new ApplicationException(__('lucaspalomba.backskin::lang.themes.incompatible_theme'));
        }

        return $code;
    }

    protected function themeLabel(?string $code): string
    {
        return $code
            ? ThemeRegistry::instance()->find($code)->name()
            : __('lucaspalomba.backskin::lang.site.standard');
    }

    /**
     * previewUrl returns the URL of the theme thumbnail: the manifest "preview" path,
     * else assets/images/preview.png. Only raster images under the theme assets/ folder are
     * accepted: October's default web server rules only serve plugin files from assets/.
     */
    protected function previewUrl(BackendTheme $theme): ?string
    {
        $candidates = [];
        if (is_string($theme->manifest['preview'] ?? null)) {
            $candidates[] = $theme->manifest['preview'];
        }
        $candidates[] = 'assets/images/preview.png';

        foreach ($candidates as $path) {
            if (str_contains($path, '..') || !str_starts_with($path, 'assets/')
                || !preg_match('/\.(png|jpe?g|webp|gif)$/i', $path)
                || !File::isFile($theme->path . '/' . $path)) {
                continue;
            }

            $base = File::localToPublic($theme->path);
            if ($base) {
                return Url::asset($base . '/' . $path);
            }
        }

        return null;
    }

    /**
     * previewColors returns the ink / paper / accent colors used by the placeholder
     * thumbnail, inherited from parent themes like the injected CSS variables.
     */
    protected function previewColors(BackendTheme $theme): array
    {
        $vars = [];
        foreach (array_reverse(ThemeRegistry::instance()->chain($theme)) as $item) {
            $vars = array_merge($vars, $item->variables());
        }

        $colors = [];
        foreach (['ink', 'paper', 'accent'] as $name) {
            if (isset($vars[$name]) && preg_match('/^#[0-9a-fA-F]{3,8}$/', $vars[$name])) {
                $colors[$name] = $vars[$name];
            }
        }

        return $colors;
    }

    /**
     * publicMessage hides the server path in theme loading errors.
     */
    protected function publicMessage(string $message): string
    {
        return str_replace([base_path() . '/', 'BackSkin: '], '', $message);
    }
}
