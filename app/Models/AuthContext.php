<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The SyllabiHub-side authenticated context for one mapped FRRS role.
 *
 * Implements the approved pending-to-active lifecycle (`D-49`): a row is created
 * as `pending_session_persistence` and may only become `active` after an
 * authoritative read-after-write verification of the persisted SyllabiHub
 * session. Only `active` contexts authorize access.
 *
 * No FRRS session reference is stored in SyllabiHub.
 *
 * Specification: contract sections 5.10.1 and 6.3 (revision 8).
 *
 * @property int $id
 * @property int $external_identity_id
 * @property string $role_key
 * @property string $context_id
 * @property string $status
 */
#[Fillable([
    'external_identity_id',
    'role_key',
    'context_id',
    'status',
    'issued_at',
    'activated_at',
    'last_checked_at',
    'revoked_at',
    'revoked_reason',
])]
class AuthContext extends Model
{
    public const STATUS_PENDING = 'pending_session_persistence';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_REVOKED = 'revoked';

    public $timestamps = false;

    /** New contexts are never authorizing until activation. */
    protected $attributes = [
        'status' => self::STATUS_PENDING,
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
            'activated_at' => 'datetime',
            'last_checked_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function externalIdentity(): BelongsTo
    {
        return $this->belongsTo(ExternalIdentity::class);
    }

    /** Only an active, unrevoked context may authorize a protected request. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE)->whereNull('revoked_at');
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE && $this->revoked_at === null;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }
}
