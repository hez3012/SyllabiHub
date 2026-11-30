<?php

namespace App\Support\Audit;

use App\Models\SyllabihubAuditEvent;
use Illuminate\Http\Request;

/**
 * Durable, redaction-first SyllabiHub audit writer.
 *
 * Callers pass already-safe references and reason codes. No request body,
 * token, code, cookie, password or document content is persisted here.
 */
final class SyllabiHubAudit
{
    /** @param array<string, mixed> $metadata */
    public static function record(
        string $eventType,
        string $action,
        string $result,
        ?Request $request = null,
        ?array $actor = null,
        ?string $resourceType = null,
        ?string $resourceRef = null,
        ?string $reasonCode = null,
        array $metadata = []
    ): SyllabihubAuditEvent {
        if ($request !== null && $actor === null) {
            $actor = app(\App\Support\Rbac\PermissionEvaluator::class)->subjectFromRequest($request);
        }

        return SyllabihubAuditEvent::create([
            'event_id' => bin2hex(random_bytes(16)),
            'event_type' => $eventType,
            'occurred_at' => now()->toIso8601String(),
            'actor_issuer' => $actor['issuer'] ?? null,
            'actor_subject' => $actor['subject'] ?? null,
            'actor_role_key' => $actor['role_key'] ?? null,
            'actor_context_id' => $actor['context_id'] ?? null,
            'action' => $action,
            'resource_type' => $resourceType,
            'resource_ref' => $resourceRef,
            'result' => $result,
            'reason_code' => $reasonCode,
            'correlation_id' => $request?->header('X-Correlation-ID'),
            'metadata' => $metadata === [] ? null : $metadata,
        ]);
    }
}
