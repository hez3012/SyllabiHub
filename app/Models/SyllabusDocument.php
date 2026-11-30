<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SyllabusDocument extends Model
{
    protected $fillable = [
        'workspace_id',
        'content_html',
        'current_revision_number',
        'save_state',
        'last_saved_at',
        'last_saved_by_subject',
    ];

    protected function casts(): array
    {
        return [
            'last_saved_at' => 'datetime',
        ];
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(SyllabusRevision::class)->orderByDesc('revision_number');
    }

    public function artifacts(): HasMany
    {
        return $this->hasMany(DocumentArtifact::class);
    }

    public function latestRevision(): ?SyllabusRevision
    {
        return $this->revisions()->first();
    }

    public function artifact(string $format): ?DocumentArtifact
    {
        return $this->artifacts()
            ->where('format', $format)
            ->where('status', DocumentArtifact::STATUS_AVAILABLE)
            ->latest('id')
            ->first();
    }
}
