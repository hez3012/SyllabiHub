<?php

namespace App\Http\Controllers;

use App\Models\DocumentArtifact;
use App\Models\HandoffAttempt;
use App\Models\Workspace;
use App\Support\Audit\SyllabiHubAudit;
use App\Support\Handoff\HandoffService;
use App\Support\Http\ActorContext;
use App\Support\Rbac\PermissionEvaluator;
use App\Support\Rbac\PermissionRegistry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Module 3 — handoff monitoring and authorised retry.
 *
 * A handoff attempt is not an FRRS receipt and a receipt is not an approval.
 * Only FRRS may confirm receipt or decide the official outcome.
 */
final class HandoffController extends Controller
{
    public function __construct(
        private readonly PermissionEvaluator $permissions,
        private readonly HandoffService $handoffs
    ) {}

    public function index(Request $request): View
    {
        $actor = ActorContext::actor($request, $this->permissions);
        $canOversee = in_array('handoff.oversight.view', ActorContext::effective($request, $this->permissions), true);

        $query = HandoffAttempt::query()->with(['document.workspace', 'revision'])->latest('id');

        if (! $canOversee) {
            $workspaceIds = Workspace::query()
                ->where('owner_issuer', $actor['issuer'])
                ->where('owner_subject', $actor['subject'])
                ->pluck('id');

            $documentIds = \App\Models\SyllabusDocument::query()
                ->whereIn('workspace_id', $workspaceIds->all() ?: [-1])
                ->pluck('id');

            $query->whereIn('syllabus_document_id', $documentIds->all() ?: [-1]);
        }

        return view('handoffs.index', [
            'actor' => $actor,
            'profile' => $this->profile($actor),
            'attempts' => $query->paginate(20),
            'canOversee' => $canOversee,
            'submissionConfigured' => (string) config('services.frrs.submission_endpoint', '') !== '',
        ]);
    }

    public function retry(Request $request, HandoffAttempt $attempt): RedirectResponse
    {
        $actor = ActorContext::actor($request, $this->permissions);
        $workspace = $attempt->document?->workspace;

        if ($workspace === null) {
            abort(404);
        }

        $isOwner = $workspace->isOwnedBy((string) $actor['issuer'], (string) $actor['subject']);

        if (! $isOwner || ! in_array('handoff.retry_own', ActorContext::effective($request, $this->permissions), true)) {
            SyllabiHubAudit::record('PERMISSION_DENIED', 'handoff.retry_own', 'denied', $request, $actor, 'handoff_attempt', (string) $attempt->id, 'permission_or_scope_denied');
            abort(403, 'Only the owning faculty member may retry this handoff.');
        }

        if ($attempt->status !== HandoffAttempt::STATUS_FAILED) {
            return redirect('/handoffs')->with('error', 'Only a failed or unconfirmed attempt may be retried.');
        }

        $document = $attempt->document;
        $revision = $document?->latestRevision();
        $docx = $document?->artifact(DocumentArtifact::FORMAT_DOCX);

        $preflight = $this->handoffs->preflight($workspace, $revision, $docx);

        if (! $preflight['passed'] || $revision === null || $docx === null) {
            return redirect('/handoffs')->with('error', 'Retry blocked: '.implode(' ', $preflight['issues']));
        }

        $newAttempt = $this->handoffs->attempt($workspace, $revision, $docx, (string) $actor['subject']);

        SyllabiHubAudit::record(
            'AUD-301',
            'handoff.retried',
            'success',
            $request,
            $actor,
            'handoff_attempt',
            (string) $newAttempt->id,
            null,
            ['previous' => $attempt->id, 'status' => $newAttempt->status]
        );

        return redirect('/handoffs')->with(
            $newAttempt->status === HandoffAttempt::STATUS_RECEIVED ? 'status' : 'error',
            $newAttempt->message ?? 'Retry recorded.'
        );
    }

    private function profile(array $actor): string
    {
        return PermissionRegistry::PROFILES[$actor['role_key']] ?? $actor['role_key'];
    }
}
