<?php

namespace Tests\Feature\Concerns;

use App\Models\AuthContext;
use App\Models\ExternalIdentity;

/**
 * Shared synthetic actor setup for SyllabiHub RBAC tests.
 *
 * These helpers never touch a real FRRS user; they only build the local
 * SyllabiHub context rows that a verified handoff would have produced.
 */
trait BuildsRbacActors
{
    /** @return array{issuer:string,subject:string,role_key:string,context_id:string} */
    protected function actor(string $roleKey, string $subject = '99'): array
    {
        return [
            'issuer' => 'http://localhost:8000',
            'subject' => $subject,
            'role_key' => $roleKey,
            'context_id' => bin2hex(random_bytes(16)),
        ];
    }

    protected function enableIntegration(): void
    {
        config([
            'services.frrs.enabled' => true,
            'services.frrs.issuer' => 'http://localhost:8000',
            'services.frrs.revocation_secret' => 'test-only-revocation-secret',
            'services.frrs.client_id' => 'syllabihub-local',
        ]);
    }

    /** @param array{issuer:string,subject:string,role_key:string,context_id:string} $actor */
    protected function createActiveContext(array $actor): AuthContext
    {
        $identity = ExternalIdentity::firstOrCreate([
            'issuer' => $actor['issuer'],
            'subject' => $actor['subject'],
        ]);

        return AuthContext::create([
            'external_identity_id' => $identity->id,
            'role_key' => $actor['role_key'],
            'context_id' => $actor['context_id'],
            'status' => AuthContext::STATUS_ACTIVE,
            'issued_at' => now(),
            'activated_at' => now(),
        ]);
    }
}
