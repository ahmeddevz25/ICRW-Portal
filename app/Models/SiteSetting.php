<?php

namespace App\Models;

use App\Services\CmsService;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    use LogsActivity;

    protected $table = 'site_settings';

    protected $fillable = [
        'group',
        'key',
        'label',
        'value',
        'type',
    ];

    protected static function booted(): void
    {
        static::saved(function () {
            CmsService::clearSettingsCache();
        });

        static::deleted(function () {
            CmsService::clearSettingsCache();
        });
    }
}
