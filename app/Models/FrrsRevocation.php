<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FrrsRevocation extends Model
{
    protected $fillable = [
        'event_id',
        'context_id',
        'reason',
        'received_at',
    ];

    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
        ];
    }
}
