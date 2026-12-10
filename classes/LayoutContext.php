<?php namespace LucasPalomba\Backskin\Classes;

use Url;
use Site;
use BackendMenu;
use Backend\Models\BrandSetting;
use System\Classes\SettingsManager;

/**
 * LayoutContext gathers what a theme layout shows: brand, sites, account menu and the navigation
 * with its active states. Layouts and their partials only read it, so they hold no logic.
 *
 * BackSkin gives one to every backend page as $backskinLayout (see Plugin::boot). Every value is
 * computed on first use and kept for the request. It only reads October's APIs: the navigation
 * always comes from BackendMenu, with the visibility rules and permissions October applies.
 */
class LayoutContext
{
    protected $controller;

    protected array $cache = [];

    public function __construct($controller)
    {
        $this->controller = $controller;
    }

    /**
     * appName is the name from the brand settings.
     */
    public function appName(): string
    {
        return $this->remember(__FUNCTION__, fn() => BrandSetting::get('app_name') ?: 'October CMS');
    }

    /**
     * navLogo is the menu logo URL from the brand settings, or null.
     */
    public function navLogo(): ?string
    {
        return $this->remember(__FUNCTION__, fn() => BrandSetting::getNavLogo() ?: null);
    }

    public function editSite()
    {
        return $this->remember(__FUNCTION__, fn() => Site::getEditSite());
    }

    /**
     * siteUrl is the public address of the site being edited.
     */
    public function siteUrl(): string
    {
        return $this->remember(__FUNCTION__, fn() => $this->editSite()?->base_url ?: Url::to('/'));
    }

    /**
     * siteSwitcher is October's site switcher widget, or null when there is a single site.
     */
    public function siteSwitcher()
    {
        return $this->remember(__FUNCTION__, fn() => Site::hasMultiEditSite() ? $this->controller->getWidget('siteSwitcher') : null);
    }

    /**
     * mySettings lists the account menu items, grouped by category (as SettingsManager returns them).
     */
    public function mySettings(): array
    {
        return $this->remember(__FUNCTION__, fn() => (array) SettingsManager::instance()->listItems('mysettings'));
    }

    /**
     * hasContextSidenav tells whether the controller brings its own side navigation
     * (Editor, CMS, Settings…) instead of the side menu items of its section.
     */
    public function hasContextSidenav(): bool
    {
        return $this->remember(__FUNCTION__, function () {
            $context = BackendMenu::getContext();
            return (bool) BackendMenu::getContextSidenavPartial($context->owner, $context->mainMenuCode);
        });
    }

    public function activeMain()
    {
        return $this->remember(__FUNCTION__, fn() => BackendMenu::getActiveMainMenuItem());
    }

    /**
     * menu lists the main menu: one object per section with
     *  - item:     the main menu item;
     *  - active:   whether it is the current section;
     *  - dropdown: whether its items open in a menu (declared as a dropdown, no page of its own);
     *  - subs:     its visible side menu items, sections and rulers included;
     *  - links:    the same without sections and rulers.
     */
    public function menu(): array
    {
        return $this->remember(__FUNCTION__, function () {
            $tree = BackendMenu::listMainMenuItemsWithSubitems();

            // getActiveMainMenuItem() runs listMainMenuItems() again, which turns a zero counter into
            // null. Layouts always called it right after the tree: keep that order so counters render the same.
            $this->activeMain();

            $menu = [];
            foreach ($tree as $info) {
                $main = $info->mainMenuItem;
                $subs = array_filter($info->subMenuItems, fn($s) => BackendMenu::isSideMenuItemVisible($s));
                $menu[] = (object) [
                    'item' => $main,
                    'active' => BackendMenu::isMainMenuItemActive($main),
                    'dropdown' => (bool) $info->subMenuHasDropdown,
                    'subs' => $subs,
                    'links' => array_filter($subs, fn($s) => !static::isDivider($s)),
                ];
            }
            return $menu;
        });
    }

    /**
     * isScripted tells whether a section of menu() is driven by its own script (Builder): every item
     * is a data-menu-item without a real URL, so its links only work on the section's own page.
     */
    public function isScripted($entry): bool
    {
        foreach ($entry->links as $sub) {
            $url = trim((string) $sub->url);
            $dead = $url === '' || $url === '#' || stripos($url, 'javascript:') === 0;
            if (!$dead || !(((array) $sub->attributes)['data-menu-item'] ?? null)) {
                return false;
            }
        }
        return (bool) $entry->links;
    }

    /**
     * isSubActive tells whether a side menu item is the current page of the current section.
     */
    public function isSubActive($entry, $sub): bool
    {
        return $entry->active && !static::isDivider($sub) && BackendMenu::isSideMenuItemActive($sub);
    }

    /**
     * tabs lists the side menu items of the current section when they are shown in the layout:
     * empty when the controller has its own sidenav or the section is a dropdown.
     */
    public function tabs(): array
    {
        return $this->remember(__FUNCTION__, function () {
            $tabs = [];
            foreach ($this->menu() as $entry) {
                if ($entry->active) {
                    $tabs = ($this->hasContextSidenav() || $entry->dropdown) ? [] : $entry->subs;
                }
            }
            return $tabs;
        });
    }

    /**
     * activeSub is the current item among tabs(), or null.
     */
    public function activeSub()
    {
        return $this->remember(__FUNCTION__, function () {
            $active = null;
            foreach ($this->tabs() as $sub) {
                if (!static::isDivider($sub) && BackendMenu::isSideMenuItemActive($sub)) {
                    $active = $sub;
                }
            }
            return $active;
        });
    }

    /**
     * accountLinks lists the account menu items that lead to a page (no javascript: actions).
     */
    public function accountLinks(): array
    {
        return $this->remember(__FUNCTION__, function () {
            $links = [];
            foreach ($this->mySettings() as $items) {
                foreach ($items as $item) {
                    if ($item->url && !str_starts_with($item->url, 'javascript')) {
                        $links[] = $item;
                    }
                }
            }
            return $links;
        });
    }

    /**
     * paletteItems lists the page finder entries added by plugins (see PaletteItems) that the
     * signed-in user can open.
     */
    public function paletteItems(): array
    {
        return $this->remember(__FUNCTION__, fn() => PaletteItems::forUser(\BackendAuth::getUser()));
    }

    /**
     * settingsLinks lists the Settings pages the user can open, as [category label => items].
     * SettingsManager already drops the items the user has no permission for.
     */
    public function settingsLinks(): array
    {
        return $this->remember(__FUNCTION__, function () {
            $groups = [];
            foreach ((array) SettingsManager::instance()->listItems('system') as $category => $items) {
                foreach ($items as $item) {
                    if ($item->url && !str_starts_with($item->url, 'javascript')) {
                        $groups[$category][] = $item;
                    }
                }
            }
            return $groups;
        });
    }

    /**
     * isAccountItemActive tells whether an account menu item is the current page.
     */
    public function isAccountItemActive($item): bool
    {
        $context = BackendMenu::getContext();
        return $context->owner === $item->owner && $context->sideMenuCode === $item->code;
    }

    /**
     * icon renders a menu item icon: its icon class, else its SVG image, else a dot.
     * $class is the theme's wrapper class; $extra adds classes October controls look for
     * (the color mode switcher looks for .nav-icon).
     */
    public function icon($item, string $class, string $extra = ''): string
    {
        if ($item->icon) {
            return '<span class="' . e($class . $extra) . '" aria-hidden="true"><i class="' . e($item->icon) . '"></i></span>';
        }
        if ($item->iconSvg) {
            return '<span class="' . e($class . ' ' . $class . '-img' . $extra) . '" aria-hidden="true"><img src="' . e(Url::asset($item->iconSvg)) . '" alt=""></span>';
        }
        return '<span class="' . e($class . $extra) . '" aria-hidden="true"><i class="icon-circle-o"></i></span>';
    }

    /**
     * isDivider tells whether a side menu item is a section title or a ruler.
     */
    public static function isDivider($item): bool
    {
        return $item->itemType === 'section' || $item->itemType === 'ruler';
    }

    protected function remember(string $key, callable $resolve)
    {
        if (!array_key_exists($key, $this->cache)) {
            $this->cache[$key] = $resolve();
        }
        return $this->cache[$key];
    }
}
