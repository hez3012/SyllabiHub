<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A single allow-listed setting. Values are always JSON objects.
 */
class SystemSetting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'key',
        'value',
        'updated_by_subject',
        'updated_by_role',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }
}
