<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuthTransaction extends Model
{
    protected $fillable = [
        'state_hash',
        'nonce_digest',
        'code_verifier',
        'redirect_uri',
        'entry',
        'session_id_hash',
        'expires_at',
        'consumed_at',
        'nonce_consumed_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
            'nonce_consumed_at' => 'datetime',
        ];
    }

    public function isLive(): bool
    {
        return $this->consumed_at === null && $this->expires_at->isFuture();
    }
}
