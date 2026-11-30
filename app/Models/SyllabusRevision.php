<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SyllabusRevision extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'syllabus_document_id',
        'revision_number',
        'content_html',
        'content_hash',
        'source_template_package_id',
        'author_issuer',
        'author_subject',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(SyllabusDocument::class);
    }

    public function artifacts(): HasMany
    {
        return $this->hasMany(DocumentArtifact::class);
    }

    public function sourceTemplate(): BelongsTo
    {
        return $this->belongsTo(TemplatePackage::class, 'source_template_package_id');
    }
}
