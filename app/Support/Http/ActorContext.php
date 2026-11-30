<?php

namespace App\Support\Http;

use App\Models\AuthContext;
use Illuminate\Http\Request;

final class ActorContext
{
    /**
     * @return array{issuer: string, subject: string, role_key: string, context_id: string, context_db_id: int}|null
     */
    public static function fromRequest(Request $request): ?array
    {
        $context = $request->attributes->get('frrs_context');

        if (! $context instanceof AuthContext) {
            $contextId = $request->hasSession() ? $request->session()->get('frrs_auth_context_id') : null;

            if (! $contextId) {
                return null;
            }

            $context = AuthContext::with('externalIdentity')->find($contextId);
        }

        if (! $context || ! $context->externalIdentity) {
            return null;
        }

        return [
            'issuer' => (string) $context->externalIdentity->issuer,
            'subject' => (string) $context->externalIdentity->subject,
            'role_key' => (string) $context->role_key,
            'context_id' => (string) $context->context_id,
            'context_db_id' => (int) $context->id,
        ];
    }
}
