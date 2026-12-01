<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One attempt to send a saved revision to FRRS as a draft (DEC-155, DEC-158).
 */
class SyllabusPush extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_SUCCEEDED = 'succeeded';

    public const STATUS_FAILED = 'failed';

    public const STATUS_REMOVED = 'removed';

    protected $fillable = [
        'workspace_id',
        'revision_id',
        'course_code',
        'program_key',
        'frrs_program_id',
        'status',
        'frrs_syllabus_id',
        'response',
        'error',
        'actor_issuer',
        'actor_subject',
        'actor_role',
    ];

    protected $casts = [
        'response' => 'array',
        'frrs_program_id' => 'integer',
        'frrs_syllabus_id' => 'integer',
    ];

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(SyllabusWorkspace::class, 'workspace_id');
    }

    public function revision(): BelongsTo
    {
        return $this->belongsTo(SyllabusWorkspaceRevision::class, 'revision_id');
    }

    public function succeeded(): bool
    {
        return $this->status === self::STATUS_SUCCEEDED;
    }
}
