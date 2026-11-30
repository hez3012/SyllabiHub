<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemSetting extends Model
{
    /**
     * Allow-list of SyllabiHub-owned settings. Never include credentials,
     * keys, integration secrets or FRRS-owned values.
     */
    public const ALLOWED = [
        'workspace.default_readiness_notice',
        'catalogue.intro_notice',
        'catalogue.require_listing_confirmation',
        'handoff.require_readiness_check',
        'document.max_upload_kb',
        'maintenance.read_only',
        'maintenance.message',
        'maintenance.scheduled_note',
    ];

    protected $fillable = ['key', 'value', 'updated_by_subject'];

    public static function value(string $key, ?string $default = null): ?string
    {
        if (! in_array($key, self::ALLOWED, true)) {
            return $default;
        }

        return static::query()->where('key', $key)->value('value') ?? $default;
    }
}
