<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A revocation event received from FRRS. `event_id` is unique so a replayed
 * delivery is idempotent and produces no second side effect.
 *
 * Specification: contract sections 5.12 and 6.3 (revision 8).
 *
 * @property int $id
 * @property string $event_id
 * @property string $context_id
 * @property string $reason
 */
#[Fillable(['event_id', 'context_id', 'reason', 'received_at'])]
class FrrsRevocation extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
        ];
    }
}
