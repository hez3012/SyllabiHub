<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentArtifact extends Model
{
    public const FORMAT_PDF = 'pdf';

    public const FORMAT_DOCX = 'docx';

    public const STATUS_NOT_GENERATED = 'not_generated';

    public const STATUS_AVAILABLE = 'available';

    public const STATUS_FAILED = 'failed';

    public const STATUS_OUTDATED = 'outdated';

    public const SOURCE_UPLOADED = 'uploaded';

    public const SOURCE_GENERATED = 'generated';

    protected $fillable = [
        'syllabus_document_id',
        'syllabus_revision_id',
        'format',
        'source',
        'status',
        'storage_path',
        'original_name',
        'mime_type',
        'size_bytes',
        'checksum',
        'created_by_subject',
        'error_message',
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(SyllabusDocument::class, 'syllabus_document_id');
    }

    public function revision(): BelongsTo
    {
        return $this->belongsTo(SyllabusRevision::class, 'syllabus_revision_id');
    }

    public function isAvailable(): bool
    {
        return $this->status === self::STATUS_AVAILABLE && $this->storage_path !== null;
    }
}
