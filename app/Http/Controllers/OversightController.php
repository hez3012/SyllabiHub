<?php

namespace App\Http\Controllers;

use App\Models\CatalogueEntry;
use App\Models\HandoffAttempt;
use App\Models\SyllabihubAuditEvent;
use App\Models\TemplatePackage;
use App\Models\Workspace;
use App\Support\Audit\SyllabiHubAudit;
use App\Support\Http\ActorContext;
use App\Support\Rbac\PermissionEvaluator;
use App\Support\Rbac\PermissionRegistry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Module 4 — read-only academic/operational oversight.
 *
 * Aggregates only. No syllabus body content is ever read here, regardless of
 * profile. Exports obey the same scope as the screen.
 */
final class OversightController extends Controller
{
    public function __construct(private readonly PermissionEvaluator $permissions) {}

    public function index(Request $request): View
    {
        $actor = ActorContext::actor($request, $this->permissions);

        if (! $this->allowed($request, 'oversight.reports.view')
            && ! $this->allowed($request, 'oversight.operational.view')
            && ! $this->allowed($request, 'oversight.progress.view_own')
        ) {
            SyllabiHubAudit::record('PERMISSION_DENIED', 'oversight.view', 'denied', $request, $actor, 'oversight', null, 'permission_denied');
            abort(403, 'Oversight is not authorized for the current profile.');
        }

        return view('oversight.index', [
            'actor' => $actor,
            'profile' => $this->profile($actor),
            'ownOnly' => ! $this->allowed($request, 'oversight.reports.view')
                && ! $this->allowed($request, 'oversight.operational.view'),
            'metrics' => $this->metrics($request),
            'canExport' => $this->allowed($request, 'oversight.reports.export'),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $actor = ActorContext::actor($request, $this->permissions);

        if (! $this->allowed($request, 'oversight.reports.export')) {
            SyllabiHubAudit::record('PERMISSION_DENIED', 'oversight.reports.export', 'denied', $request, $actor, 'oversight', null, 'permission_denied');
            abort(403, 'Oversight export is not authorized for the current profile.');
        }

        $metrics = $this->metrics($request);

        SyllabiHubAudit::record('AUD-401', 'oversight.export', 'success', $request, $actor, 'oversight', 'summary');

        return response()->streamDownload(function () use ($metrics): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['metric', 'value']);

            foreach ($metrics as $metric) {
                fputcsv($handle, [$metric['label'], $metric['value']]);
            }

            fclose($handle);
        }, 'syllabihub-oversight-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv']);
    }

    /**
     * @return array<int, array{label:string,value:int|string,group:string}>
     */
    private function metrics(Request $request): array
    {
        $actor = ActorContext::actor($request, $this->permissions);
        $ownOnly = ! $this->allowed($request, 'oversight.reports.view')
            && ! $this->allowed($request, 'oversight.operational.view');

        $workspaceQuery = Workspace::query();

        if ($ownOnly) {
            $workspaceQuery->where('owner_issuer', $actor['issuer'])->where('owner_subject', $actor['subject']);
        }

        $workspaces = $workspaceQuery->with('document')->get();
        $active = $workspaces->where('status', Workspace::STATUS_ACTIVE)->count();
        $archived = $workspaces->where('status', Workspace::STATUS_ARCHIVED)->count();

        $metrics = [
            ['group' => 'Workspaces', 'label' => 'Active workspaces', 'value' => $active],
            ['group' => 'Workspaces', 'label' => 'Archived workspaces', 'value' => $archived],
            ['group' => 'Workspaces', 'label' => 'Distinct academic terms', 'value' => $workspaces->pluck('academic_term')->unique()->count()],
        ];

        if ($ownOnly) {
            $documentIds = $workspaces->pluck('document.id')->filter()->all();
            $handoffs = HandoffAttempt::query()->whereIn('syllabus_document_id', $documentIds ?: [-1]);
        } else {
            $handoffs = HandoffAttempt::query();
        }

        $metrics[] = ['group' => 'Handoffs', 'label' => 'Total handoff attempts', 'value' => (clone $handoffs)->count()];
        $metrics[] = ['group' => 'Handoffs', 'label' => 'Pending FRRS receipt', 'value' => (clone $handoffs)->where('status', HandoffAttempt::STATUS_PENDING_RECEIPT)->count()];
        $metrics[] = ['group' => 'Handoffs', 'label' => 'Recorded FRRS receipts', 'value' => (clone $handoffs)->where('status', HandoffAttempt::STATUS_RECEIVED)->count()];
        $metrics[] = ['group' => 'Handoffs', 'label' => 'Failed / unconfirmed', 'value' => (clone $handoffs)->where('status', HandoffAttempt::STATUS_FAILED)->count()];

        if (! $ownOnly) {
            foreach (TemplatePackage::STATUSES as $status => $label) {
                $metrics[] = [
                    'group' => 'Template readiness (SyllabiHub)',
                    'label' => $label,
                    'value' => TemplatePackage::query()->where('status', $status)->count(),
                ];
            }

            $metrics[] = ['group' => 'Catalogue', 'label' => 'Listed presentation entries', 'value' => CatalogueEntry::query()->listed()->count()];
            $metrics[] = ['group' => 'Audit', 'label' => 'Audit events (7 days)', 'value' => SyllabihubAuditEvent::query()->where('occurred_at', '>=', now()->subDays(7))->count()];
        }

        return $metrics;
    }

    private function allowed(Request $request, string $permission): bool
    {
        return in_array($permission, ActorContext::effective($request, $this->permissions), true);
    }

    private function profile(array $actor): string
    {
        return PermissionRegistry::PROFILES[$actor['role_key']] ?? $actor['role_key'];
    }
}
