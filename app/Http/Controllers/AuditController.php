<?php

namespace App\Http\Controllers;

use App\Models\SyllabihubAuditEvent;
use App\Support\Audit\SyllabiHubAudit;
use App\Support\Http\ActorContext;
use App\Support\Rbac\PermissionEvaluator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Audit trail access (Module 7).
 *
 * Visibility is decided by the effective permission, not by the URL:
 *  - audit.view             — broader SyllabiHub records
 *  - audit.operational.view — the actor's own operational records
 *  - audit.view.own         — the actor's own activity history
 *  - audit.summary.view     — aggregate counts only, no rows
 *
 * Rows are never editable or deletable from the application.
 */
final class AuditController extends Controller
{
    public function __construct(private readonly PermissionEvaluator $permissions) {}

    public function index(Request $request): View
    {
        $actor = ActorContext::actor($request, $this->permissions);

        if (! $this->canViewAny($actor)) {
            $this->deny($request);
        }

        $events = $this->visibleEvents($actor);
        $summaryOnly = $events === null;

        return view('audit.index', [
            'actor' => $actor,
            'profile' => $actor === null ? 'Unknown' : $actor['role_key'],
            'events' => $events ?? [],
            'summaryOnly' => $summaryOnly,
            'counts' => [
                'total' => SyllabihubAuditEvent::query()->count(),
                'allowed' => SyllabihubAuditEvent::query()->where('result', 'success')->count(),
                'denied' => SyllabihubAuditEvent::query()->where('result', 'denied')->count(),
            ],
            'canExport' => $this->permissions->allowsActor($actor, 'audit.export')
                || $this->permissions->allowsActor($actor, 'audit.summary.export'),
        ]);
    }

    /**
     * CSV export obeys exactly the same visibility rules as the list. An
     * export can never widen the rows an actor may see.
     */
    public function export(Request $request): StreamedResponse
    {
        $actor = ActorContext::actor($request, $this->permissions);

        $canExportEverything = $this->permissions->allowsActor($actor, 'audit.export');
        $canExportSummary = $this->permissions->allowsActor($actor, 'audit.summary.export');

        if (! $canExportEverything && ! $canExportSummary) {
            $this->deny($request);
        }

        $summary = ! $canExportEverything;
        $events = $summary ? [] : $this->visibleEvents($actor);

        SyllabiHubAudit::record(
            'AUD-020',
            'audit.export',
            'success',
            $request,
            $actor,
            'audit_trail',
            'export',
            null,
            ['summary_only' => $summary]
        );

        $filename = 'syllabihub-audit-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($events, $summary): void {
            $handle = fopen('php://output', 'w');

            if ($summary) {
                fputcsv($handle, ['metric', 'value']);
                fputcsv($handle, ['total_events', \App\Models\SyllabihubAuditEvent::query()->count()]);
                fputcsv($handle, ['success_events', \App\Models\SyllabihubAuditEvent::query()->where('result', 'success')->count()]);
                fputcsv($handle, ['denied_events', \App\Models\SyllabihubAuditEvent::query()->where('result', 'denied')->count()]);
                fclose($handle);

                return;
            }

            fputcsv($handle, ['occurred_at', 'event_type', 'action', 'result', 'reason', 'resource_type', 'resource_ref']);

            foreach ($events ?? [] as $event) {
                fputcsv($handle, [
                    (string) $event->occurred_at,
                    (string) $event->event_type,
                    (string) $event->action,
                    (string) $event->result,
                    (string) $event->reason_code,
                    (string) $event->resource_type,
                    (string) $event->resource_ref,
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function canViewAny(?array $actor): bool
    {
        foreach (['audit.view', 'audit.operational.view', 'audit.view.own', 'audit.summary.view'] as $key) {
            if ($this->permissions->allowsActor($actor, $key)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int, SyllabihubAuditEvent>|null Null means aggregate-only.
     */
    private function visibleEvents(?array $actor): ?array
    {
        if ($actor === null) {
            return [];
        }

        if ($this->permissions->allowsActor($actor, 'audit.view')) {
            return SyllabihubAuditEvent::query()->latest('occurred_at')->limit(200)->get()->all();
        }

        if (
            $this->permissions->allowsActor($actor, 'audit.view.own')
            || $this->permissions->allowsActor($actor, 'audit.operational.view')
        ) {
            return SyllabihubAuditEvent::query()
                ->where('actor_subject', (string) $actor['subject'])
                ->where('actor_issuer', (string) $actor['issuer'])
                ->latest('occurred_at')
                ->limit(200)
                ->get()
                ->all();
        }

        if ($this->permissions->allowsActor($actor, 'audit.summary.view')) {
            return null;
        }

        return [];
    }

    private function deny(Request $request): never
    {
        $actor = ActorContext::actor($request, $this->permissions);

        SyllabiHubAudit::record(
            'AUD-019',
            'audit.view.denied',
            'denied',
            $request,
            $actor,
            'audit_trail',
            'index',
            'permission_denied'
        );

        abort(403, 'Audit trail access is not authorized for the current profile.');
    }
}
