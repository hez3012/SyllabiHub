<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExternalIdentity extends Model
{
    protected $fillable = [
        'issuer',
        'subject',
        'first_seen_at',
        'last_seen_at',
    ];

    protected function casts(): array
    {
        return [
            'first_seen_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    public function contexts(): HasMany
    {
        return $this->hasMany(AuthContext::class);
    }
}
