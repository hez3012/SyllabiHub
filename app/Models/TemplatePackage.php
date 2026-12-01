<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A versioned SyllabiHub snapshot of an FRRS HAP course template.
 *
 * This never changes FRRS's own template status. It records the source
 * identity, the stored private copy, the SyllabiHub readiness lifecycle and
 * the official/archived lineage marker (BR-067).
 */
class TemplatePackage extends Model
{
    use HasFactory;

    public const STATUS_RETRIEVED = 'retrieved';

    public const STATUS_UNDER_PREPARATION = 'under_preparation';

    public const STATUS_UNDER_VALIDATION = 'under_validation';

    public const STATUS_READY = 'ready';

    public const STATUS_RETIRED = 'retired';

    public const STATUS_UNSUPPORTED_FORMAT = 'unsupported_format';

    public const OFFICIAL_SLOT = 'official';

    public const PROGRAM_UNRESOLVED = 'unresolved';

    public const BLOCKED_NOT_DOCX = 'source_not_docx';

    public const BLOCKED_NO_PROGRAM = 'program_unresolved';

    public const SOURCE_COURSE_LEVEL = 'course_level';

    public const SOURCE_FACULTY_FINALIZED = 'faculty_finalized';

    /** @var array<string, string> */
    public const STATUS_LABELS = [
        self::STATUS_RETRIEVED => 'Retrieved',
        self::STATUS_UNDER_PREPARATION => 'Under Preparation',
        self::STATUS_UNDER_VALIDATION => 'Under Validation',
        self::STATUS_READY => 'Ready for Faculty Use',
        self::STATUS_RETIRED => 'Retired',
        self::STATUS_UNSUPPORTED_FORMAT => 'Unsupported Format',
    ];

    /**
     * Allowed lifecycle moves. Retirement is always available while a package
     * is not already retired; nothing leaves `retired`.
     *
     * @var array<string, list<string>>
     */
    public const TRANSITIONS = [
        self::STATUS_RETRIEVED => [self::STATUS_UNDER_PREPARATION, self::STATUS_RETIRED],
        self::STATUS_UNDER_PREPARATION => [self::STATUS_UNDER_VALIDATION, self::STATUS_RETIRED],
        self::STATUS_UNDER_VALIDATION => [self::STATUS_READY, self::STATUS_UNDER_PREPARATION, self::STATUS_RETIRED],
        self::STATUS_READY => [self::STATUS_UNDER_VALIDATION, self::STATUS_RETIRED],
        self::STATUS_UNSUPPORTED_FORMAT => [self::STATUS_RETIRED],
        self::STATUS_RETIRED => [],
    ];

    /** @var array<string, string> */
    public const TRANSITION_LABELS = [
        self::STATUS_UNDER_PREPARATION => 'Start preparation',
        self::STATUS_UNDER_VALIDATION => 'Send for validation',
        self::STATUS_READY => 'Mark Ready for Faculty Use',
        self::STATUS_RETIRED => 'Retire this version',
    ];

    /** @var array<string, string> */
    public const STATUS_MEANINGS = [
        self::STATUS_RETRIEVED => 'Copied from FRRS. Nothing has been reviewed or changed here yet.',
        self::STATUS_UNDER_PREPARATION => 'Someone is still editing or cleaning this file, so it is not ready to hand to faculty.',
        self::STATUS_UNDER_VALIDATION => 'The file is being checked against the required sections before it is released.',
        self::STATUS_READY => 'Checked and released: it may be marked official for faculty.',
        self::STATUS_RETIRED => 'No longer offered. Kept only as history.',
        self::STATUS_UNSUPPORTED_FORMAT => 'Not a .docx source, so it cannot be prepared. Upload a .docx in FRRS.',
    ];

    protected $fillable = [
        'source_course_id',
        'course_code',
        'course_subject',
        'source_program_id',
        'program_code',
        'program_title',
        'program_key',
        'source_kind',
        'source_syllabus_id',
        'file_name',
        'file_extension',
        'stored_path',
        'checksum_sha256',
        'byte_size',
        'readiness_status',
        'retired_from_status',
        'blocked_reason',
        'official_slot',
        'official_since',
        'source_removed_at',
        'source_updated_at',
        'retrieved_at',
        'retrieved_by_issuer',
        'retrieved_by_subject',
        'retrieved_by_role',
    ];

    protected $casts = [
        'source_updated_at' => 'datetime',
        'retrieved_at' => 'datetime',
        'official_since' => 'datetime',
        'source_removed_at' => 'datetime',
        'byte_size' => 'integer',
    ];

    public function transitions(): HasMany
    {
        return $this->hasMany(TemplatePackageTransition::class);
    }

    public function scopeForPair(Builder $query, string $courseCode, string $programKey): Builder
    {
        return $query->where('course_code', $courseCode)->where('program_key', $programKey);
    }

    public function scopeOfficial(Builder $query): Builder
    {
        return $query->where('official_slot', self::OFFICIAL_SLOT);
    }

    public function isOfficial(): bool
    {
        return $this->official_slot === self::OFFICIAL_SLOT;
    }

    public function isRetired(): bool
    {
        return $this->readiness_status === self::STATUS_RETIRED;
    }

    public function isRemoved(): bool
    {
        return $this->source_removed_at !== null;
    }

    public function isActive(): bool
    {
        return ! $this->isRemoved() && ! $this->isRetired();
    }

    public function isReady(): bool
    {
        return $this->readiness_status === self::STATUS_READY;
    }

    /**
     * Only a DOCX snapshot can be prepared, validated or marked Ready
     * (BR-065). PDF/DOC sources stay in `unsupported_format`.
     */
    public function supportsPreparation(): bool
    {
        return $this->file_extension === 'docx'
            && $this->blocked_reason === null
            && $this->readiness_status !== self::STATUS_UNSUPPORTED_FORMAT;
    }

    public function canTransitionTo(string $status): bool
    {
        return in_array($status, self::TRANSITIONS[$this->readiness_status] ?? [], true);
    }

    /**
     * @return list<string>
     */
    public function availableTransitions(): array
    {
        return self::TRANSITIONS[$this->readiness_status] ?? [];
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->readiness_status] ?? $this->readiness_status;
    }

    /**
     * Where a retired version returns to when restored.
     */
    public function restoreTarget(): string
    {
        $target = (string) $this->retired_from_status;

        if ($target === '' || ! isset(self::STATUS_LABELS[$target]) || $target === self::STATUS_RETIRED) {
            return self::STATUS_UNDER_VALIDATION;
        }

        return $target;
    }

    public function programLabel(): string
    {
        return $this->program_code ?: 'Program unresolved';
    }

    public function sourceLabel(): string
    {
        return $this->source_kind === self::SOURCE_FACULTY_FINALIZED
            ? 'Finalized faculty syllabus'
            : 'Course-level template';
    }
}
