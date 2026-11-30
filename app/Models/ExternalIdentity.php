<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An FRRS account as seen by SyllabiHub, keyed by (issuer, subject) - never by email.
 *
 * @property int $id
 * @property string $issuer
 * @property string $subject
 */
#[Fillable(['issuer', 'subject', 'first_seen_at', 'last_seen_at'])]
class ExternalIdentity extends Model
{
    /** The table only stores first/last-seen markers. */
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'first_seen_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    public function authContexts(): HasMany
    {
        return $this->hasMany(AuthContext::class);
    }
}
