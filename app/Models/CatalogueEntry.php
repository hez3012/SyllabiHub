<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * SyllabiHub catalogue presentation record.
 *
 * Listing here is a SyllabiHub presentation decision only. It is NOT an
 * institutional publication/eligibility decision; OPEN-012 remains unresolved
 * and no FRRS approval is inferred.
 */
class CatalogueEntry extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_LISTED = 'listed';

    public const STATUS_UNLISTED = 'unlisted';

    protected $fillable = [
        'workspace_id',
        'course_code',
        'course_title',
        'program',
        'academic_term',
        'summary',
        'status',
        'listed_by_subject',
        'listed_at',
    ];

    protected function casts(): array
    {
        return [
            'listed_at' => 'datetime',
        ];
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function scopeListed($query)
    {
        return $query->where('status', self::STATUS_LISTED);
    }
}
