<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An immutable snapshot of a workspace (DEC-151).
 */
class SyllabusWorkspaceRevision extends Model
{
    protected $fillable = [
        'workspace_id',
        'revision_no',
        'content',
        'checksum_sha256',
        'note',
        'created_by_issuer',
        'created_by_subject',
        'created_by_role',
    ];

    protected $casts = [
        'revision_no' => 'integer',
    ];

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(SyllabusWorkspace::class, 'workspace_id');
    }

    public function label(): string
    {
        return 'v'.$this->revision_no;
    }

    public function byteSize(): int
    {
        return strlen((string) $this->content);
    }
}
