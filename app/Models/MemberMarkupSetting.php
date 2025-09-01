<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MemberMarkupSetting extends Model
{
    protected $fillable = ['markup_percentage'];

    protected $casts = [
        'markup_percentage' => 'decimal:2',
    ];

    public static function getMarkupPercentage(): float
    {
        return static::first()->markup_percentage;
    }

    public static function setMarkupPercentage(float $percentage): void
    {
        $setting = static::first();
        $setting->markup_percentage = $percentage;
        $setting->save();
    }
} 