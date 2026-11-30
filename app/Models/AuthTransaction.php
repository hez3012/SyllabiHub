<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

/**
 * A pending SyllabiHub-initiated handoff (entry A / entry B).
 *
 * `state_hash` and `nonce_digest` are commitments; the raw `state` and nonce
 * never reach this table. `code_verifier` is encrypted at rest by the cast.
 * `session_id_hash` binds the transaction to SyllabiHub's own browser session.
 *
 * Specification: contract section 6.3 (revision 8).
 *
 * @property int $id
 * @property string $state_hash
 * @property string $nonce_digest
 * @property string $code_verifier
 * @property string $redirect_uri
 * @property string $entry
 * @property string $session_id_hash
 */
#[Fillable([
    'state_hash',
    'nonce_digest',
    'code_verifier',
    'redirect_uri',
    'entry',
    'session_id_hash',
    'expires_at',
    'consumed_at',
    'nonce_consumed_at',
    'created_at',
])]
#[Hidden(['code_verifier'])]
class AuthTransaction extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'code_verifier' => 'encrypted',
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
            'nonce_consumed_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }
}
