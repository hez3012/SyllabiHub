<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Workspace extends Model
{
    public const STATUS_ACTIVE = 'active';

    public const STATUS_ARCHIVED = 'archived';

    protected $fillable = [
        'owner_issuer',
        'owner_subject',
        'course_code',
        'course_title',
        'program',
        'academic_term',
        'status',
        'template_package_id',
        'archived_at',
        'archived_by_subject',
    ];

    protected function casts(): array
    {
        return [
            'archived_at' => 'datetime',
        ];
    }

    public function templatePackage(): BelongsTo
    {
        return $this->belongsTo(TemplatePackage::class);
    }

    public function document(): HasOne
    {
        return $this->hasOne(SyllabusDocument::class);
    }

    public function isArchived(): bool
    {
        return $this->status === self::STATUS_ARCHIVED;
    }

    public function isOwnedBy(string $issuer, string $subject): bool
    {
        return hash_equals((string) $this->owner_issuer, $issuer)
            && hash_equals((string) $this->owner_subject, $subject);
    }
}
