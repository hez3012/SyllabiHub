<?php

namespace App\Http\Controllers;

use App\Models\SyllabusWorkspace;
use App\Support\Audit\AuditService;
use App\Support\Http\ActorContext;
use App\Support\Rbac\PermissionEvaluator;
use App\Support\Syllabus\SyllabusWorkspaceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Template authoring workspace (Phase 5B.2).
 */
final class WorkspaceController extends Controller
{
    public function __construct(
        private readonly SyllabusWorkspaceService $service,
        private readonly PermissionEvaluator $permissions,
    ) {}

    public function index(Request $request): View
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);
        abort_unless($this->permissions->allows($actor, 'syllabus_authoring.view'), 403);

        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'status' => (string) $request->query('status', ''),
            'sort' => (string) $request->query('sort', 'updated_desc'),
        ];

        $workspaces = SyllabusWorkspace::query()
            ->ownedBy($actor)
            ->withCount('revisions')
            ->when($filters['q'] !== '', function ($query) use ($filters): void {
                $term = '%'.mb_strtolower($filters['q']).'%';

                $query->where(function ($inner) use ($term): void {
                    $inner->whereRaw('LOWER(title) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(course_code) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(program_key) LIKE ?', [$term]);
                });
            })
            ->when($filters['status'] !== '', fn ($query) => $query->where('status', $filters['status']));

        $workspaces = match ($filters['sort']) {
            'updated_asc' => $workspaces->orderBy('last_saved_at')->get(),
            'title_asc' => $workspaces->orderBy('title')->get(),
            default => $workspaces->orderByDesc('last_saved_at')->get(),
        };

        return view('workspace.index', [
            'actor' => $actor,
            'workspaces' => $workspaces,
            'filters' => $filters,
            'statusOptions' => SyllabusWorkspace::STATUS_LABELS,
            'canManage' => $this->permissions->allows($actor, 'syllabus_authoring.manage'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);
        abort_unless($this->permissions->allows($actor, 'syllabus_authoring.manage'), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'course_code' => ['nullable', 'string', 'max:50'],
            'program_key' => ['nullable', 'string', 'max:60'],
        ]);

        $workspace = $this->service->create(
            $actor,
            $data['title'],
            ($data['course_code'] ?? null) ?: null,
            ($data['program_key'] ?? null) ?: null,
        );

        return redirect()
            ->route('workspace.show', $workspace)
            ->with('status', 'Workspace created from the PUP template.');
    }

    public function show(Request $request, SyllabusWorkspace $workspace): View
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);
        abort_unless($this->permissions->allows($actor, 'syllabus_authoring.view'), 403);
        abort_unless($this->owned($workspace, $actor), 404);

        $workspace->load(['revisions', 'currentRevision', 'preset', 'pushes']);

        return view('workspace.show', [
            'actor' => $actor,
            'workspace' => $workspace,
            'canManage' => $this->permissions->allows($actor, 'syllabus_authoring.manage'),
        ]);
    }

    public function archive(Request $request, SyllabusWorkspace $workspace): RedirectResponse
    {
        return $this->changeStatus($request, $workspace, SyllabusWorkspace::STATUS_ARCHIVED, 'Workspace archived.');
    }

    public function restore(Request $request, SyllabusWorkspace $workspace): RedirectResponse
    {
        return $this->changeStatus($request, $workspace, SyllabusWorkspace::STATUS_DRAFT, 'Workspace restored to draft.');
    }

    private function changeStatus(Request $request, SyllabusWorkspace $workspace, string $status, string $message): RedirectResponse
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);
        abort_unless($this->permissions->allows($actor, 'syllabus_authoring.manage'), 403);
        abort_unless($this->owned($workspace, $actor), 404);

        $workspace->update(['status' => $status]);

        AuditService::record(
            'SYLLABUS_WORKSPACE_STATUS_CHANGED',
            'Change syllabus workspace status',
            $actor,
            ['status' => $status],
            resourceType: 'syllabus_workspace',
            resourceRef: (string) $workspace->id,
        );

        return back()->with('status', $message);
    }

    /**
     * @param  array{issuer: string, subject: string}  $actor
     */
    private function owned(SyllabusWorkspace $workspace, array $actor): bool
    {
        return $workspace->owner_issuer === (string) $actor['issuer']
            && $workspace->owner_subject === (string) $actor['subject'];
    }
}
