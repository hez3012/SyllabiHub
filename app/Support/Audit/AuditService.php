<?php

namespace App\Support\Audit;

use App\Models\AuditEvent;

final class AuditService
{
    /**
     * @param  array{issuer?: string, subject?: string, role_key?: string}  $actor
     * @param  array<string, mixed>  $metadata
     */
    public static function record(
        string $eventKey,
        string $action,
        array $actor = [],
        array $metadata = [],
        string $result = 'success',
        ?string $reasonCode = null,
        ?string $resourceType = null,
        ?string $resourceRef = null,
        ?string $correlationId = null,
    ): void {
        AuditEvent::create([
            'event_key' => $eventKey,
            'actor_issuer' => $actor['issuer'] ?? null,
            'actor_subject' => $actor['subject'] ?? null,
            'actor_role_key' => $actor['role_key'] ?? null,
            'action' => $action,
            'resource_type' => $resourceType,
            'resource_ref' => $resourceRef,
            'result' => $result,
            'reason_code' => $reasonCode,
            'correlation_id' => $correlationId,
            'metadata' => $metadata,
        ]);
    }
}
