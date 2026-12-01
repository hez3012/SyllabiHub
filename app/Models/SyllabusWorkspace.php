<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A HAP Administrator authoring workspace (DEC-151).
 */
class SyllabusWorkspace extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_IN_REVIEW = 'in_review';

    public const STATUS_SENT = 'sent';

    public const STATUS_ARCHIVED = 'archived';

    /** @var array<string, string> */
    public const STATUS_LABELS = [
        self::STATUS_DRAFT => 'Draft',
        self::STATUS_IN_REVIEW => 'In review',
        self::STATUS_SENT => 'Sent to FRRS',
        self::STATUS_ARCHIVED => 'Archived',
    ];

    protected $fillable = [
        'title',
        'course_code',
        'program_key',
        'frrs_course_id',
        'frrs_program_id',
        'frrs_section_id',
        'status',
        'preset_id',
        'current_revision_id',
        'draft_content',
        'draft_saved_at',
        'owner_issuer',
        'owner_subject',
        'owner_role',
        'last_saved_at',
    ];

    protected $casts = [
        'last_saved_at' => 'datetime',
        'draft_saved_at' => 'datetime',
    ];

    /**
     * The content the editor should open: the live draft, else the revision.
     */
    public function editorContent(): string
    {
        if (filled($this->draft_content)) {
            return (string) $this->draft_content;
        }

        return (string) ($this->currentRevision?->content ?? '');
    }

    public function preset(): BelongsTo
    {
        return $this->belongsTo(SyllabusPreset::class, 'preset_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(SyllabusWorkspaceRevision::class, 'workspace_id')->orderByDesc('revision_no');
    }

    public function currentRevision(): BelongsTo
    {
        return $this->belongsTo(SyllabusWorkspaceRevision::class, 'current_revision_id');
    }

    public function pushes(): HasMany
    {
        return $this->hasMany(SyllabusPush::class, 'workspace_id')->latest('id');
    }

    public function scopeOwnedBy(Builder $query, array $actor): Builder
    {
        return $query
            ->where('owner_issuer', (string) ($actor['issuer'] ?? ''))
            ->where('owner_subject', (string) ($actor['subject'] ?? ''));
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }
}
