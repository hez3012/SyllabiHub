<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TemplatePackage extends Model
{
    public const STATUS_RETRIEVED = 'retrieved';

    public const STATUS_UNDER_PREPARATION = 'under_preparation';

    public const STATUS_UNDER_VALIDATION = 'under_validation';

    public const STATUS_READY = 'ready';

    public const STATUS_RETIRED = 'retired';

    public const STATUSES = [
        self::STATUS_RETRIEVED => 'Retrieved',
        self::STATUS_UNDER_PREPARATION => 'Under Preparation',
        self::STATUS_UNDER_VALIDATION => 'Under Validation',
        self::STATUS_READY => 'Ready for Faculty Use',
        self::STATUS_RETIRED => 'Retired',
    ];

    protected $fillable = [
        'title',
        'source_reference',
        'source_version',
        'mapping_version',
        'status',
        'notes',
        'validation_findings',
        'created_by_issuer',
        'created_by_subject',
        'retrieved_at',
        'prepared_at',
        'validated_at',
        'ready_at',
        'retired_at',
    ];

    protected function casts(): array
    {
        return [
            'validation_findings' => 'array',
            'retrieved_at' => 'datetime',
            'prepared_at' => 'datetime',
            'validated_at' => 'datetime',
            'ready_at' => 'datetime',
            'retired_at' => 'datetime',
        ];
    }

    public function workspaces(): HasMany
    {
        return $this->hasMany(Workspace::class);
    }

    public function isReady(): bool
    {
        return $this->status === self::STATUS_READY;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
