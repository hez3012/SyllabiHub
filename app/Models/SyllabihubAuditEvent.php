<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SyllabihubAuditEvent extends Model
{
    protected $table = 'syllabihub_audit_events';

    protected $fillable = [
        'event_id',
        'event_type',
        'occurred_at',
        'actor_issuer',
        'actor_subject',
        'actor_role_key',
        'actor_context_id',
        'action',
        'resource_type',
        'resource_ref',
        'result',
        'reason_code',
        'correlation_id',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'metadata' => 'array',
        ];
    }
}
