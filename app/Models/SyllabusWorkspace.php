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

    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const KIND_AUTHORING = 'authoring';

    public const KIND_FACULTY = 'faculty';

    public const OFFICIAL_SLOT = 'official';

    /** @var array<string, string> */
    public const STATUS_LABELS = [
        self::STATUS_DRAFT => 'Draft',
        self::STATUS_IN_REVIEW => 'In review',
        self::STATUS_SENT => 'Sent to FRRS',
        self::STATUS_ARCHIVED => 'Archived',
        self::STATUS_SUBMITTED => 'Sent to Director',
        self::STATUS_APPROVED => 'Approved',
        self::STATUS_REJECTED => 'Returned',
    ];

    protected $fillable = [
        'title',
        'course_code',
        'program_key',
        'kind',
        'source_template_package_id',
        'frrs_course_id',
        'frrs_program_id',
        'frrs_section_id',
        'status',
        'official_slot',
        'published_at',
        'withdrawn_at',
        'reviewed_at',
        'reviewed_by_subject',
        'review_note',
        'preset_id',
        'current_revision_id',
        'draft_content',
        'draft_saved_at',
        'submitted_at',
        'submitted_revision_id',
        'submission_note',
        'submitted_docx_path',
        'submitted_pdf_path',
        'published_pdf_path',
        'published_docx_path',
        'owner_issuer',
        'owner_subject',
        'owner_role',
        'last_saved_at',
    ];

    protected $casts = [
        'last_saved_at' => 'datetime',
        'draft_saved_at' => 'datetime',
        'submitted_at' => 'datetime',
        'published_at' => 'datetime',
        'withdrawn_at' => 'datetime',
        'reviewed_at' => 'datetime',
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

    public function sourceTemplate(): BelongsTo
    {
        return $this->belongsTo(TemplatePackage::class, 'source_template_package_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(SyllabusWorkspaceRevision::class, 'workspace_id')->orderByDesc('revision_no');
    }

    public function currentRevision(): BelongsTo
    {
        return $this->belongsTo(SyllabusWorkspaceRevision::class, 'current_revision_id');
    }

    public function submittedRevision(): BelongsTo
    {
        return $this->belongsTo(SyllabusWorkspaceRevision::class, 'submitted_revision_id');
    }

    public function pushes(): HasMany
    {
        return $this->hasMany(SyllabusPush::class, 'workspace_id')->latest('id');
    }

    /**
     * True while the Director is reviewing; such a workspace is frozen.
     */
    public function isAwaitingReview(): bool
    {
        return $this->status === self::STATUS_SUBMITTED;
    }

    public function isOfficial(): bool
    {
        return $this->official_slot === self::OFFICIAL_SLOT;
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null && $this->withdrawn_at === null;
    }

    /**
     * The frozen artefact served by the public catalogue.
     */
    public function publishedPdfPath(): ?string
    {
        return $this->published_pdf_path ?? $this->submitted_pdf_path;
    }

    public function publishedDocxPath(): ?string
    {
        return $this->published_docx_path ?? $this->submitted_docx_path;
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
