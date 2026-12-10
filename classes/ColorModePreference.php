<?php namespace LucasPalomba\Backskin\Classes;

use Site;
use Request;
use Throwable;
use BackendAuth;
use Backend\Models\UserPreference;

/**
 * ColorModePreference keeps each administrator's light / dark / auto choice per site.
 *
 * October only keeps that choice in the browser cookie admin_color_mode_user, so it follows the
 * browser, not the user, and is shared by every site. BackSkin stores it in the user preferences,
 * keyed by site id, and puts it back in the cookie before October reads it.
 */
class ColorModePreference
{
    const KEY = 'lucaspalomba.backskin::appearance.color_mode';
    const COOKIE = 'admin_color_mode_user';
    const MODES = ['auto', 'light', 'dark'];

    /**
     * apply runs before a backend page is displayed: the stored choice for the site being edited
     * replaces the cookie that BrandSetting::getColorMode() is about to read.
     */
    public static function apply(): void
    {
        try {
            if (Request::ajax() || !BackendAuth::check()) {
                return;
            }

            $all = static::all();
            if (!$all) {
                // The user never used the switcher since BackSkin is installed: October's behaviour stays untouched.
                return;
            }

            $mode = $all[static::siteId()] ?? null;
            if (!in_array($mode, static::MODES, true)) {
                // Nothing chosen for this site yet: the cookie left by another site must not apply,
                // the site falls back to the mode of Branding & Appearance.
                if (isset($_COOKIE[static::COOKIE])) {
                    unset($_COOKIE[static::COOKIE]);
                    if (!headers_sent()) {
                        setcookie(static::COOKIE, '', ['expires' => time() - 3600, 'path' => '/', 'samesite' => 'Lax']);
                    }
                }
                return;
            }

            if (($_COOKIE[static::COOKIE] ?? null) !== $mode) {
                $_COOKIE[static::COOKIE] = $mode;
                // October's switcher reads the browser cookie, which must hold the same value.
                // Plain setcookie(): it is read raw by October, a Laravel cookie would be encrypted.
                if (!headers_sent()) {
                    setcookie(static::COOKIE, $mode, [
                        'expires' => time() + 365 * 86400,
                        'path' => '/',
                        'samesite' => 'Lax',
                    ]);
                }
            }
        }
        catch (Throwable $ex) {
            // A preference must never keep anyone out of the back-office.
        }
    }

    /**
     * save stores the mode the user just picked with October's switcher, for the site being edited.
     */
    public static function save($mode): bool
    {
        if (!in_array($mode, static::MODES, true) || !BackendAuth::check()) {
            return false;
        }

        $siteId = static::siteId();
        if (!$siteId) {
            return false;
        }

        $all = static::all();
        $all[$siteId] = $mode;
        UserPreference::forUser()->set(static::KEY, $all);
        return true;
    }

    protected static function all(): array
    {
        $value = UserPreference::forUser()->get(static::KEY, []);
        return is_array($value) ? $value : [];
    }

    protected static function siteId(): int
    {
        // getEditSite() falls back to a site the user may edit, like October's own site switcher.
        $site = Site::getEditSite();
        return $site ? (int) $site->id : 0;
    }
}
