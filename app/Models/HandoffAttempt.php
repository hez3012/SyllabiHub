<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HandoffAttempt extends Model
{
    public const STATUS_BLOCKED = 'blocked';

    public const STATUS_ATTEMPTED = 'attempted';

    public const STATUS_FAILED = 'failed';

    public const STATUS_PENDING_RECEIPT = 'pending_receipt';

    public const STATUS_RECEIVED = 'received';

    public const STATUSES = [
        self::STATUS_BLOCKED => 'Blocked',
        self::STATUS_ATTEMPTED => 'Attempted',
        self::STATUS_FAILED => 'Failed / unconfirmed',
        self::STATUS_PENDING_RECEIPT => 'Pending FRRS receipt',
        self::STATUS_RECEIVED => 'FRRS receipt recorded',
    ];

    protected $fillable = [
        'syllabus_document_id',
        'syllabus_revision_id',
        'document_artifact_id',
        'status',
        'correlation_id',
        'message',
        'receipt_reference',
        'confirmed_by_subject',
        'confirmed_at',
        'attempted_at',
    ];

    protected function casts(): array
    {
        return [
            'confirmed_at' => 'datetime',
            'attempted_at' => 'datetime',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(SyllabusDocument::class, 'syllabus_document_id');
    }

    public function revision(): BelongsTo
    {
        return $this->belongsTo(SyllabusRevision::class, 'syllabus_revision_id');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
