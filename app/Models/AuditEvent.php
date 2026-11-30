<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditEvent extends Model
{
    protected $fillable = [
        'event_key',
        'actor_issuer',
        'actor_subject',
        'actor_role_key',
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
            'metadata' => 'array',
        ];
    }
}
