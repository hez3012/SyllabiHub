<?php

namespace App\Support\Audit;

use App\Models\AuditEvent;
use Illuminate\Support\Str;

/**
 * Turns raw audit rows into readable English so the viewer never shows database
 * naming or raw JSON.
 */
final class AuditPresenter
{
    /** @var array<string, string> */
    private const LABELS = [
        'SYLLABUS_WORKSPACE_CREATED' => 'Started a syllabus workspace',
        'SYLLABUS_REVISION_CREATED' => 'Saved a new revision',
        'SYLLABUS_REVISION_RESTORED' => 'Restored an earlier revision',
        'SYLLABUS_REVISION_DELETED' => 'Deleted a revision',
        'SYLLABUS_WORKSPACE_DELETED' => 'Deleted a syllabus workspace',
        'SYLLABUS_WORKSPACE_STATUS_CHANGED' => 'Changed the workspace status',
        'SYLLABUS_PUSHED_TO_FRRS' => 'Sent a syllabus to FRRS as a draft',
        'SYLLABUS_PUSH_FAILED' => 'A syllabus could not be sent to FRRS',
        'SYLLABUS_PUSH_REMOVED_IN_FRRS' => 'The FRRS draft was deleted, so the workspace returned to draft',
        'SYLLABUS_SENT_TO_DIRECTOR' => 'Sent a syllabus to the Director',
        'SYLLABUS_APPROVED_AND_PUBLISHED' => 'Approved and published a syllabus',
        'SYLLABUS_APPROVED_PRIVATE' => 'Approved a syllabus privately',
        'SYLLABUS_RETURNED_TO_FACULTY' => 'Returned a syllabus to the faculty',
        'SYLLABUS_DECISION_FAILED' => 'A review decision could not be applied',
        'SYLLABUS_PUBLISHED' => 'Published a syllabus to the public catalogue',
        'SYLLABUS_UNPUBLISHED' => 'Removed a syllabus from the public catalogue',
        'FRRS_ROLE_SWITCHED' => 'Switched the active role',
        'MAINTENANCE_SETTINGS_UPDATED' => 'Updated the maintenance settings',
        'TEMPLATE_RETRIEVED' => 'Retrieved a template from FRRS (legacy)',
        'TEMPLATE_SYNC_COMPLETED' => 'Finished a template retrieval (legacy)',
        'TEMPLATE_READINESS_CHANGED' => 'Changed a template readiness state (legacy)',
        'TEMPLATE_OFFICIAL_SET' => 'Marked a template official (legacy)',
        'TEMPLATE_OFFICIAL_REVOKED' => 'Removed an official template marker (legacy)',
        'TEMPLATE_RESTORED' => 'Restored a template (legacy)',
        'TEMPLATE_DELETED' => 'Deleted a template (legacy)',
        'FRRS_HANDOFF_COMPLETED' => 'Signed in through FRRS',
        'FRRS_ROLE_SWITCH_DENIED' => 'A role switch was refused',
    ];

    public static function label(string $eventKey): string
    {
        return self::LABELS[$eventKey] ?? Str::headline(str_replace('_', ' ', $eventKey));
    }

    /**
     * @return list<array{key: string, label: string}>
     */
    public static function options(iterable $keys): array
    {
        $options = [];

        foreach ($keys as $key) {
            $options[] = ['key' => (string) $key, 'label' => self::label((string) $key)];
        }

        return $options;
    }

    public static function sentence(AuditEvent $event): string
    {
        $who = $event->actor_role_key
            ? ucfirst((string) $event->actor_role_key).' account #'.$event->actor_subject
            : 'SyllabiHub';

        $when = $event->created_at?->format('M d, Y \a\t g:i A') ?? 'an unknown time';

        $outcome = $event->result === 'failure'
            ? ' The action did not complete.'
            : ' The action completed successfully.';

        return sprintf('%s. Recorded on %s for the %s.%s', self::label($event->event_key), $when, $who, $outcome);
    }

    /**
     * Readable detail rows for the modal.
     *
     * @return list<array{0: string, 1: string}>
     */
    public static function details(AuditEvent $event): array
    {
        $rows = [
            ['Action', (string) $event->action],
            ['Outcome', $event->result === 'failure' ? 'Failed' : 'Succeeded'],
        ];

        if (filled($event->reason_code)) {
            $rows[] = ['Reason', Str::headline((string) $event->reason_code)];
        }

        if (filled($event->resource_type)) {
            $rows[] = [
                'Applies to',
                Str::headline((string) $event->resource_type)
                    .(filled($event->resource_ref) ? ' #'.$event->resource_ref : ''),
            ];
        }

        if (filled($event->correlation_id)) {
            $rows[] = ['Reference', (string) $event->correlation_id];
        }

        foreach ((array) ($event->metadata ?? []) as $key => $value) {
            $rows[] = [Str::headline((string) $key), self::value($value)];
        }

        return $rows;
    }

    private static function value(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }

        if ($value === null) {
            return 'Not set';
        }

        if (is_array($value)) {
            $flat = array_filter($value, static fn ($item): bool => ! is_array($item));

            return $flat === [] ? '—' : implode(', ', array_map('strval', $flat));
        }

        return Str::limit((string) $value, 160);
    }
}
