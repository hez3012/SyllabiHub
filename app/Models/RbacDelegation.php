<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RbacDelegation extends Model
{
    protected $fillable = [
        'grantor_issuer',
        'grantor_subject',
        'delegatee_issuer',
        'delegatee_subject',
        'target_profile_keys',
        'target_subjects',
        'permission_keys',
        'expires_at',
        'revoked_at',
        'revoked_reason',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'target_profile_keys' => 'array',
            'target_subjects' => 'array',
            'permission_keys' => 'array',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function isActive(): bool
    {
        return $this->revoked_at === null
            && $this->expires_at !== null
            && $this->expires_at->isFuture();
    }
}
