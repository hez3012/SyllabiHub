<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PermissionOverride extends Model
{
    protected $fillable = [
        'rbac_delegation_id',
        'issuer',
        'external_subject',
        'role_key',
        'permission_key',
        'effect',
        'granted_by_issuer',
        'granted_by_subject',
        'reason',
        'expires_at',
        'revoked_at',
        'revoked_reason',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function delegation(): BelongsTo
    {
        return $this->belongsTo(RbacDelegation::class, 'rbac_delegation_id');
    }

    public function isActive(): bool
    {
        return $this->revoked_at === null
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }
}
