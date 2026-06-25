<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TransformSpaceSetting extends Model
{
    use HasFactory;
    protected $fillable = [
        'lang',
        'type',
        'value'
    ];

    protected $casts = [
        'value' => 'string'
    ];

    /**
     * Get setting by type and language
     */
    public static function getSetting($type, $lang = 'en', $default = null)
    {
        $setting = self::where('type', $type)
            ->where('lang', $lang)
            ->first();

        return $setting ? $setting->value : $default;
    }

    /**
     * Set or update setting
     */
    public static function setSetting($type, $value, $lang = 'en')
    {
        return self::updateOrCreate(
            ['type' => $type, 'lang' => $lang],
            ['value' => $value]
        );
    }
}
