<?php namespace LucasPalomba\Backskin\Models;

use Model;

/**
 * Settings holds BackSkin options shared by every site (October's settings model, no table of its own).
 *
 * standard_palette: the page finder (Ctrl K) is added to October's standard skin. On by default;
 * never in safe mode, whatever its value.
 */
class Settings extends Model
{
    public $implement = [\System\Behaviors\SettingsModel::class];

    public $settingsCode = 'lucaspalomba_backskin_settings';

    public $settingsFields = 'fields.yaml';

    protected $fillable = ['standard_palette'];

    /**
     * standardPalette tells whether the standard skin gets the page finder; a broken store keeps the default.
     */
    public static function standardPalette(): bool
    {
        try {
            return (bool) static::get('standard_palette', true);
        }
        catch (\Throwable $ex) {
            return true;
        }
    }
}
