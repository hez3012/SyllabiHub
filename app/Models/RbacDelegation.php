<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RbacDelegation extends Model
{
    protected $fillable = [
        'grantor_issuer',
        'grantor_subject',
        'delegated_issuer',
        'delegated_subject',
        'delegated_role_key',
        'target_profiles',
        'permission_keys',
        'modules',
        'expires_at',
        'revoked_at',
        'revoked_reason',
    ];

    protected function casts(): array
    {
        return [
            'target_profiles' => 'array',
            'permission_keys' => 'array',
            'modules' => 'array',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function isActive(): bool
    {
        return $this->revoked_at === null
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }
}
