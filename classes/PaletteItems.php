<?php namespace LucasPalomba\Backskin\Classes;

use Log;
use Event;
use Cache;
use System\Classes\PluginManager;

/**
 * PaletteItems collects the entries that plugins add to the page finder (Ctrl K) and their
 * keyboard shortcuts, for the signed-in user only.
 *
 * Plugins declare static entries in a registerBackskinPalette() method of their Plugin.php,
 * and entries that depend on the context in the `backskin.palette.extendItems` event:
 *
 *     Event::listen('backskin.palette.extendItems', function ($palette) {
 *         $palette->addItem('acme.reports.today', ['label' => '…', 'url' => Backend::url('…')]);
 *     });
 *
 * Every entry is checked here, on the server: an entry the user has no permission for never
 * reaches the page, and an entry with an unsafe URL or an unusable shortcut is dropped.
 * Without BackSkin, in safe mode, or under the standard skin with its page finder turned off
 * (Settings::standardPalette()), nothing calls the method nor fires the event.
 */
class PaletteItems
{
    /**
     * Shortcuts are Alt (Option on a Mac) + a letter or a digit, optionally with Shift.
     * Ctrl + letter belongs to browsers and to October, and Ctrl + Alt is AltGr on Windows
     * keyboards (AltGr + E types €). Alt + D, E and F open browser menus.
     */
    const RESERVED = ['alt+d', 'alt+e', 'alt+f'];

    /**
     * @var array entries by code, in the order they were added.
     */
    protected $items = [];

    /**
     * @var string|null code of the plugin whose registration method is being read.
     */
    protected $pluginCode;

    /**
     * forUser returns the entries the user can open, ready for the page:
     * objects with label, url, icon, group, keywords and shortcut (canonical, or null).
     */
    public static function forUser($user): array
    {
        if (!$user) {
            return [];
        }

        $palette = new static;
        try {
            $manager = PluginManager::instance();
            foreach ($manager->getRegistrationMethodValues('registerBackskinPalette') as $code => $items) {
                $palette->pluginCode = (string) $code;
                foreach (is_array($items) ? $items : [] as $itemCode => $def) {
                    $palette->addItem((string) $itemCode, is_array($def) ? $def : []);
                }
            }
            $palette->pluginCode = null;
            Event::fire('backskin.palette.extendItems', [$palette]);
        }
        catch (\Throwable $ex) {
            // A plugin that fails here costs its entries, never the page.
            $palette->warnOnce('', 'entries could not be collected: ' . $ex->getMessage());
        }

        return $palette->resolve($user);
    }

    /**
     * addItem adds an entry; an existing code is replaced, so a plugin can refine another one's entry.
     *
     * Keys: label (required, text or lang key), url (required, http(s) or starting with /),
     * icon (October icon class), group (text or lang key; the plugin name by default),
     * keywords (extra search words), shortcut (e.g. "alt+n"), permissions (any of them is enough).
     */
    public function addItem(string $code, array $def): void
    {
        if (!preg_match('/^[a-z0-9_.-]{1,100}$/i', $code)) {
            return;
        }
        $def['_plugin'] = $def['_plugin'] ?? $this->pluginCode;
        $this->items[$code] = $def;
    }

    /**
     * removeItem drops an entry added by a plugin.
     */
    public function removeItem(string $code): void
    {
        unset($this->items[$code]);
    }

    /**
     * hasItem tells whether an entry with this code was added.
     */
    public function hasItem(string $code): bool
    {
        return isset($this->items[$code]);
    }

    protected function resolve($user): array
    {
        $result = [];
        $taken = [];
        foreach ($this->items as $code => $def) {
            try {
                if ($item = $this->resolveItem($code, $def, $user, $taken)) {
                    $result[] = $item;
                }
            }
            catch (\Throwable $ex) {
                // A broken entry (translation, permission check, plugin details) costs that entry only.
                $this->warnOnce($code, "entry [{$code}] could not be read: " . $ex->getMessage());
            }
        }
        return $result;
    }

    protected function resolveItem(string $code, array $def, $user, array &$taken): ?object
    {
        $permissions = array_filter((array) ($def['permissions'] ?? []), 'is_string');
        if ($permissions && !$user->hasAnyAccess($permissions)) {
            return null;
        }

        $label = is_string($def['label'] ?? null) ? trim((string) __($def['label'])) : '';
        $url = static::safeUrl($def['url'] ?? null);
        if ($label === '' || $url === null) {
            $this->warnOnce($code, "entry [{$code}] needs a label and an http(s) or relative URL; it is ignored.");
            return null;
        }

        $shortcut = null;
        if (isset($def['shortcut'])) {
            $shortcut = static::normaliseShortcut($def['shortcut']);
            if ($shortcut === null) {
                $this->warnOnce($code, "shortcut of entry [{$code}] must be Alt + a letter or a digit (Shift allowed), and not Alt + D, E or F; it is ignored.");
            }
            elseif (isset($taken[$shortcut])) {
                $this->warnOnce($code, "shortcut {$shortcut} of entry [{$code}] is already used by [{$taken[$shortcut]}]; the first one keeps it.");
                $shortcut = null;
            }
            else {
                $taken[$shortcut] = $code;
            }
        }

        $icon = is_string($def['icon'] ?? null) && preg_match('/^[a-z0-9 _-]{1,60}$/i', $def['icon']) ? $def['icon'] : null;
        $keywords = implode(' ', array_filter((array) ($def['keywords'] ?? []), 'is_string'));

        return (object) [
            'code' => $code,
            'label' => $label,
            'url' => $url,
            'icon' => $icon,
            'iconSvg' => null,
            'group' => $this->groupLabel($def),
            'keywords' => $keywords,
            'shortcut' => $shortcut,
        ];
    }

    /**
     * safeUrl keeps http(s) URLs and paths of this site; anything else (javascript:, data:…) is refused.
     */
    public static function safeUrl($url): ?string
    {
        if (!is_string($url) || ($url = trim($url)) === '' || preg_match('/[\x00-\x1f\s]/', $url)) {
            return null;
        }
        // Browsers read "/\host" like "//host": another site.
        if ($url[0] === '/' && !in_array($url[1] ?? '', ['/', '\\'], true)) {
            return $url;
        }
        return preg_match('#^https?://[^/]#i', $url) ? $url : null;
    }

    /**
     * normaliseShortcut returns a shortcut as "alt+shift+n" (that order), or null when it
     * is not Alt + one letter or digit, or is reserved.
     */
    public static function normaliseShortcut($shortcut): ?string
    {
        if (!is_string($shortcut)) {
            return null;
        }
        $parts = array_map('trim', explode('+', str_replace(['option', 'opt'], 'alt', strtolower($shortcut))));
        $key = array_pop($parts);
        if (!preg_match('/^[a-z0-9]$/', (string) $key) || !in_array('alt', $parts, true)) {
            return null;
        }
        $modifiers = [];
        foreach (['alt', 'shift'] as $modifier) {
            if (in_array($modifier, $parts, true)) {
                $modifiers[] = $modifier;
            }
        }
        if (count($modifiers) !== count(array_unique($parts))) {
            return null;
        }
        $result = implode('+', array_merge($modifiers, [$key]));
        return in_array($result, static::RESERVED, true) ? null : $result;
    }

    protected function groupLabel(array $def): string
    {
        if (is_string($def['group'] ?? null) && $def['group'] !== '') {
            return (string) __($def['group']);
        }
        $plugin = $def['_plugin'] ? PluginManager::instance()->findByIdentifier($def['_plugin']) : null;
        $name = $plugin ? ($plugin->pluginDetails()['name'] ?? null) : null;
        return is_string($name) ? (string) __($name) : '';
    }

    /**
     * warnOnce logs a declaration problem once a day, not on every page.
     */
    protected function warnOnce(string $code, string $message): void
    {
        try {
            if (Cache::add('backskin.palette.warned.' . md5($message), true, 86400)) {
                Log::warning('BackSkin palette: ' . $message);
            }
        }
        catch (\Throwable $ex) {
            // Logging must never take the page down.
        }
    }
}
