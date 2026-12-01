<?php

namespace App\Http\Controllers;

use App\Models\SyllabusPush;
use App\Models\SyllabusWorkspace;
use App\Models\SyllabusWorkspaceRevision;
use App\Models\TemplatePackage;
use App\Support\Audit\AuditService;
use App\Support\Documents\SyllabusDocxBuilder;
use App\Support\Documents\SyllabusPdfRenderer;
use App\Support\Frrs\FrrsClient;
use App\Support\Http\ActorContext;
use App\Support\Rbac\PermissionEvaluator;
use App\Support\Syllabus\SyllabusPushReconciler;
use App\Support\Syllabus\SyllabusWorkspaceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Template authoring workspace (Phase 5B.2).
 */
final class WorkspaceController extends Controller
{
    public function __construct(
        private readonly SyllabusWorkspaceService $service,
        private readonly PermissionEvaluator $permissions,
        private readonly FrrsClient $frrs,
    ) {}

    private function isFacultyWorkspace(?SyllabusWorkspace $workspace): bool
    {
        return $workspace !== null && $workspace->kind === SyllabusWorkspace::KIND_FACULTY;
    }

    /**
     * @param  array{issuer: string, subject: string, role_key: string}  $actor
     */
    private function authoriseView(array $actor, ?SyllabusWorkspace $workspace): void
    {
        $key = $this->isFacultyWorkspace($workspace) ? 'workspace.view' : 'syllabus_authoring.view';

        abort_unless($this->permissions->allows($actor, $key), 403);
    }

    /**
     * @param  array{issuer: string, subject: string, role_key: string}  $actor
     */
    private function authoriseManage(array $actor, ?SyllabusWorkspace $workspace): void
    {
        $key = $this->isFacultyWorkspace($workspace) ? 'workspace.view' : 'syllabus_authoring.manage';

        abort_unless($this->permissions->allows($actor, $key), 403);
    }

    /**
     * @param  array{issuer: string, subject: string, role_key: string}  $actor
     */
    private function canManage(array $actor, ?SyllabusWorkspace $workspace): bool
    {
        $key = $this->isFacultyWorkspace($workspace) ? 'workspace.view' : 'syllabus_authoring.manage';

        return $this->permissions->allows($actor, $key);
    }

    /**
     * The message to show when a workspace may not be edited (null when it may).
     */
    private function lockedMessage(SyllabusWorkspace $workspace): ?string
    {
        return $workspace->isAwaitingReview()
            ? 'This syllabus was sent to the Director and is read-only until it is reviewed.'
            : null;
    }

    public function index(Request $request): View
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);
        $canAuthor = $this->permissions->allows($actor, 'syllabus_authoring.view');
        $canFaculty = $this->permissions->allows($actor, 'workspace.view');

        abort_unless($canAuthor || $canFaculty, 403);

        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'status' => (string) $request->query('status', ''),
            'sort' => (string) $request->query('sort', 'updated_desc'),
        ];

        $this->reconcileSentWorkspaces($actor);

        $workspaces = SyllabusWorkspace::query()
            ->ownedBy($actor)
            ->with('currentRevision')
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

        [$offerings, $frrsOnline] = $this->offerings();

        $availableTemplates = $this->permissions->allows($actor, 'workspace.view')
            ? TemplatePackage::query()
                ->official()
                ->whereNull('source_removed_at')
                ->orderBy('course_code')
                ->get()
            : collect();

        return view('workspace.index', [
            'actor' => $actor,
            'workspaces' => $workspaces,
            'filters' => $filters,
            'statusOptions' => SyllabusWorkspace::STATUS_LABELS,
            'offerings' => $offerings,
            'frrsOnline' => $frrsOnline,
            'availableTemplates' => $availableTemplates,
            'startedTemplateIds' => $workspaces
                ->whereNotNull('source_template_package_id')
                ->pluck('source_template_package_id')
                ->all(),
            'canAuthorView' => $this->permissions->allows($actor, 'syllabus_authoring.view'),
            'canCreate' => $this->permissions->allows($actor, 'syllabus_authoring.manage'),
            'canManage' => $this->permissions->allows($actor, 'syllabus_authoring.manage')
                || $this->permissions->allows($actor, 'workspace.view'),
        ]);
    }

    /**
     * Refresh the status of sent workspaces when the list is opened, so a push
     * deleted in FRRS returns to Draft without pressing Retrieve (DEC-169).
     *
     * @param  array{issuer: string, subject: string, role_key: string}  $actor
     */
    private function reconcileSentWorkspaces(array $actor): void
    {
        $sentIds = SyllabusWorkspace::query()
            ->ownedBy($actor)
            ->where('status', SyllabusWorkspace::STATUS_SENT)
            ->pluck('id')
            ->all();

        if ($sentIds === []) {
            return;
        }

        $stampKey = 'push_check_'.md5($actor['issuer'].'|'.$actor['subject']);
        $lastCheck = session($stampKey);

        if (is_int($lastCheck) && (time() - $lastCheck) < 30) {
            return;
        }

        try {
            app(SyllabusPushReconciler::class)->reconcile($actor, $sentIds);
        } catch (\Throwable) {
            // FRRS unavailable: keep the current status.
        }

        session([$stampKey => time()]);
    }

    public function fromTemplate(Request $request): RedirectResponse
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);
        abort_unless($this->permissions->allows($actor, 'workspace.view'), 403);

        $data = $request->validate([
            'template_package_id' => ['required', 'integer'],
        ]);

        $template = TemplatePackage::query()
            ->official()
            ->whereKey($data['template_package_id'])
            ->first();

        abort_if($template === null, 404);

        $existing = SyllabusWorkspace::query()
            ->ownedBy($actor)
            ->where('source_template_package_id', $template->id)
            ->whereNotIn('status', [SyllabusWorkspace::STATUS_ARCHIVED])
            ->latest('id')
            ->first();

        if ($existing !== null) {
            return redirect()
                ->route('workspace.editor', $existing)
                ->with('status', 'You already have a workspace for this template.');
        }

        try {
            $workspace = $this->service->createFromTemplate(
                $actor,
                $template,
                $template->course_code.' Course Syllabus',
            );
        } catch (\Throwable $exception) {
            return back()->with('error', 'Could not start from that template: '.$exception->getMessage());
        }

        return redirect()
            ->route('workspace.editor', $workspace)
            ->with('status', 'Workspace started from the official template.');
    }

    public function submit(Request $request, SyllabusWorkspace $workspace): RedirectResponse
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);
        $this->authoriseManage($actor, $workspace);
        abort_unless($this->owned($workspace, $actor), 404);

        abort_unless($this->isFacultyWorkspace($workspace), 403, 'Only faculty workspaces are sent to the Director.');

        if ($message = $this->lockedMessage($workspace)) {
            return back()->with('error', $message);
        }

        $data = $request->validate([
            'revision_id' => ['required', 'integer'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $revision = $workspace->revisions()->whereKey($data['revision_id'])->first();

        if ($revision === null) {
            return back()->with('error', 'That revision does not belong to this workspace.');
        }

        $this->service->submitToDirector($workspace, $revision, $actor, $data['note'] ?? null);

        return redirect()
            ->route('workspace.editor', $workspace)
            ->with('status', 'Sent to the Director for approval.');
    }

    public function offeringsSearch(Request $request): JsonResponse
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);
        abort_unless($this->permissions->allows($actor, 'syllabus_authoring.view'), 403);

        $term = trim((string) $request->query('q', ''));

        if (mb_strlen($term) < 3) {
            return response()->json(['data' => []]);
        }

        [$offerings] = $this->offerings();
        $needle = mb_strtolower($term);

        $matches = array_values(array_filter(
            $offerings,
            static fn (array $offering): bool => str_contains(mb_strtolower($offering['label']), $needle)
        ));

        return response()->json(['data' => array_slice($matches, 0, 12)]);
    }

    /**
     * Flat list of FRRS courses with their program, year and section offerings.
     *
     * @return array{0: list<array<string, mixed>>, 1: bool}
     */
    private function offerings(): array
    {
        try {
            $catalogue = $this->frrs->courseCatalogue();
        } catch (\Throwable) {
            return [[], false];
        }

        $offerings = [];

        foreach ($catalogue['courses'] ?? [] as $course) {
            foreach ($course['offerings'] ?? [] as $offering) {
                $programKey = trim($offering['program_code'].' '.$offering['year_section']);

                $offerings[] = [
                    'key' => $course['course_id'].'|'.$offering['program_id'].'|'.$offering['section_id'],
                    'label' => sprintf(
                        '%s — %s — %s',
                        $course['course_code'],
                        $programKey,
                        $course['course_subject'],
                    ),
                    'course_id' => (int) $course['course_id'],
                    'course_code' => (string) $course['course_code'],
                    'course_subject' => (string) $course['course_subject'],
                    'program_id' => (int) $offering['program_id'],
                    'section_id' => (int) $offering['section_id'],
                    'program_key' => $programKey,
                ];
            }
        }

        return [$offerings, true];
    }

    public function store(Request $request): RedirectResponse
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);
        abort_unless($this->permissions->allows($actor, 'syllabus_authoring.manage'), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'course_code' => ['required', 'string', 'max:50'],
            'program_key' => ['required', 'string', 'max:60'],
            'frrs_course_id' => ['required', 'integer'],
            'frrs_program_id' => ['required', 'integer'],
            'frrs_section_id' => ['nullable', 'integer'],
        ]);

        $workspace = $this->service->create(
            $actor,
            $data['title'],
            $data['course_code'],
            $data['program_key'],
        );

        $workspace->update([
            'frrs_course_id' => $data['frrs_course_id'],
            'frrs_program_id' => $data['frrs_program_id'],
            'frrs_section_id' => $data['frrs_section_id'] ?? null,
        ]);

        return redirect()
            ->route('workspace.editor', $workspace)
            ->with('status', 'Workspace created from the PUP template.');
    }

    public function show(Request $request, SyllabusWorkspace $workspace): View
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);
        $this->authoriseView($actor, $workspace ?? null);
        abort_unless($this->owned($workspace, $actor), 404);

        $workspace->load(['revisions', 'currentRevision', 'preset', 'pushes']);

        return view('workspace.show', [
            'actor' => $actor,
            'workspace' => $workspace,
            'canManage' => $this->canManage($actor, $workspace ?? null),
        ]);
    }

    public function editor(Request $request, SyllabusWorkspace $workspace): View
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);
        $this->authoriseView($actor, $workspace ?? null);
        abort_unless($this->owned($workspace, $actor), 404);

        $workspace->load(['currentRevision', 'revisions', 'preset']);

        $editorConfig = [
            'revisions' => $workspace->revisions->take(50)->map(fn ($revision): array => [
                'id' => $revision->id,
                'label' => $revision->title(),
                'note' => $revision->note,
                'current' => $revision->id === $workspace->current_revision_id,
                'restoreUrl' => route('workspace.revisions.restore', [$workspace, $revision]),
                'deleteUrl' => route('workspace.revisions.destroy', [$workspace, $revision]),
            ])->values()->all(),
            'revisionsUrl' => route('workspace.revisions', $workspace),
        ];

        return view('workspace.editor', [
            'actor' => $actor,
            'workspace' => $workspace,
            'csrfToken' => csrf_token(),
            'editorConfig' => $editorConfig,
            'canManage' => $this->canManage($actor, $workspace ?? null),
            'canPush' => $this->permissions->allows($actor, 'syllabus_authoring.push'),
            'canSubmit' => $this->isFacultyWorkspace($workspace) && ! $workspace->isAwaitingReview(),
            'readOnly' => $workspace->isAwaitingReview(),
            'isBound' => (bool) ($workspace->frrs_course_id && $workspace->frrs_program_id),
        ]);
    }

    public function push(Request $request, SyllabusWorkspace $workspace): RedirectResponse
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);
        abort_unless($this->permissions->allows($actor, 'syllabus_authoring.push'), 403);
        abort_unless($this->owned($workspace, $actor), 404);
        abort_if($this->isFacultyWorkspace($workspace), 403, 'Faculty workspaces go to the Director, not FRRS.');

        if (! $workspace->frrs_course_id || ! $workspace->frrs_program_id || ! $workspace->course_code) {
            return back()->with('error', 'This workspace is not bound to an FRRS course and program.');
        }

        $data = $request->validate([
            'revision_id' => ['required', 'integer'],
        ]);

        $revision = $workspace->revisions()->find($data['revision_id']);

        if (! $revision) {
            return back()->with('error', 'That revision does not belong to this workspace.');
        }

        $header = $workspace->preset?->headerText() ?? 'PUP-TAGUIG - COURSE SYLLABUS';
        $path = (new SyllabusDocxBuilder)->build((string) $revision->content, $header);
        $name = (Str::slug($workspace->title, '-') ?: 'course-syllabus').'.docx';
        $checksum = hash_file('sha256', $path);

        $push = SyllabusPush::create([
            'workspace_id' => $workspace->id,
            'revision_id' => $revision->id,
            'course_code' => $workspace->course_code,
            'program_key' => $workspace->program_key,
            'frrs_program_id' => $workspace->frrs_program_id,
            'status' => SyllabusPush::STATUS_PENDING,
            'actor_issuer' => $actor['issuer'],
            'actor_subject' => $actor['subject'],
            'actor_role' => $actor['role_key'],
        ]);

        try {
            $result = $this->frrs->pushCourseTemplate(
                $workspace->course_code,
                (int) $workspace->frrs_program_id,
                $workspace->frrs_section_id ? (int) $workspace->frrs_section_id : null,
                $path,
                $name,
                $checksum,
                (string) $revision->revision_no,
            );

            $push->update([
                'status' => SyllabusPush::STATUS_SUCCEEDED,
                'frrs_syllabus_id' => $result['syllabus_id'] ?? null,
                'response' => $result,
            ]);

            $workspace->update(['status' => SyllabusWorkspace::STATUS_SENT]);

            AuditService::record(
                'SYLLABUS_PUSHED_TO_FRRS',
                'Send syllabus revision to FRRS as a draft',
                $actor,
                ['revision' => $revision->revision_no, 'frrs_syllabus_id' => $result['syllabus_id'] ?? null],
                resourceType: 'syllabus_workspace',
                resourceRef: (string) $workspace->id,
            );

            return redirect()
                ->away(rtrim((string) config('services.frrs.base_url'), '/').'/course-syllabus-template')
                ->with('status', 'Sent to FRRS as draft #'.($result['syllabus_id'] ?? '?').'.');
        } catch (\Throwable $exception) {
            $push->update([
                'status' => SyllabusPush::STATUS_FAILED,
                'error' => $exception->getMessage(),
            ]);

            AuditService::record(
                'SYLLABUS_PUSH_FAILED',
                'Send syllabus revision to FRRS as a draft',
                $actor,
                ['revision' => $revision->revision_no],
                'failure',
                'frrs_rejected',
                'syllabus_workspace',
                (string) $workspace->id,
            );

            return back()->with('error', 'FRRS rejected the push: '.$exception->getMessage());
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function exportDocx(Request $request, SyllabusWorkspace $workspace): BinaryFileResponse
    {
        $this->authoriseExport($request, $workspace);

        $header = $workspace->preset?->headerText() ?? 'PUP-TAGUIG - COURSE SYLLABUS';
        $content = $workspace->editorContent();

        $path = (new SyllabusDocxBuilder)->build($content, $header);

        return response()
            ->download($path, $this->exportName($workspace, 'docx'), [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'X-Content-Type-Options' => 'nosniff',
            ])
            ->deleteFileAfterSend(true);
    }

    public function exportPdf(Request $request, SyllabusWorkspace $workspace): BinaryFileResponse
    {
        $this->authoriseExport($request, $workspace);

        $header = $workspace->preset?->headerText() ?? 'PUP-TAGUIG - COURSE SYLLABUS';
        $content = $workspace->editorContent();

        $path = (new SyllabusPdfRenderer)->render($content, $header);

        return response()
            ->download($path, $this->exportName($workspace, 'pdf'), [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
            ])
            ->deleteFileAfterSend(true);
    }

    private function authoriseExport(Request $request, SyllabusWorkspace $workspace): void
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);
        $this->authoriseView($actor, $workspace);
        abort_unless($this->owned($workspace, $actor), 404);
    }

    private function exportName(SyllabusWorkspace $workspace, string $extension): string
    {
        $base = Str::slug($workspace->title, '-') ?: 'course-syllabus';

        return $base.'.'.$extension;
    }

    public function preview(Request $request, SyllabusWorkspace $workspace): View
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);
        $this->authoriseView($actor, $workspace ?? null);
        abort_unless($this->owned($workspace, $actor), 404);

        $workspace->load('currentRevision');

        return view('workspace.preview', [
            'content' => $workspace->editorContent(),
        ]);
    }

    public function content(Request $request, SyllabusWorkspace $workspace): JsonResponse
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);
        $this->authoriseView($actor, $workspace ?? null);
        abort_unless($this->owned($workspace, $actor), 404);

        $workspace->load('currentRevision');

        return response()->json([
            'workspace' => [
                'id' => $workspace->id,
                'title' => $workspace->title,
                'status' => $workspace->status,
                'draft_saved_at' => $workspace->draft_saved_at?->toIso8601String(),
                'current_revision' => $workspace->currentRevision?->revision_no,
            ],
            'header' => $workspace->preset?->headerText()
                ?? (string) config('services.frrs.issuer', 'PUP-TAGUIG - COURSE SYLLABUS'),
            'content' => $workspace->editorContent(),
        ]);
    }

    public function saveDraft(Request $request, SyllabusWorkspace $workspace): JsonResponse
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);
        $this->authoriseManage($actor, $workspace ?? null);
        abort_unless($this->owned($workspace, $actor), 404);

        $data = $request->validate([
            'content' => ['required', 'string', 'max:4000000'],
        ]);

        if ($message = $this->lockedMessage($workspace)) {
            return response()->json(['saved' => false, 'message' => $message], 423);
        }

        $changed = $this->service->saveDraft($workspace, $data['content']);

        return response()->json([
            'saved' => true,
            'changed' => $changed,
            'saved_at' => now()->toIso8601String(),
        ]);
    }

    public function storeRevision(Request $request, SyllabusWorkspace $workspace): JsonResponse
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);
        $this->authoriseManage($actor, $workspace ?? null);
        abort_unless($this->owned($workspace, $actor), 404);

        $data = $request->validate([
            'content' => ['required', 'string', 'max:4000000'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        if ($message = $this->lockedMessage($workspace)) {
            return response()->json(['saved' => false, 'message' => $message], 423);
        }

        $revision = $this->service->saveRevision(
            $workspace,
            $data['content'],
            $actor,
            $data['note'] ?? 'Manual save',
        );

        return response()->json([
            'saved' => true,
            'created' => $revision !== null,
            'revision' => $revision?->revision_no,
        ]);
    }

    public function revisions(Request $request, SyllabusWorkspace $workspace): JsonResponse
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);
        $this->authoriseView($actor, $workspace ?? null);
        abort_unless($this->owned($workspace, $actor), 404);

        $revisions = $workspace->revisions()
            ->limit(50)
            ->get(['id', 'revision_no', 'note', 'created_at'])
            ->map(fn ($revision): array => [
                'id' => $revision->id,
                'label' => $revision->title(),
                'note' => $revision->note,
                'current' => $revision->id === $workspace->current_revision_id,
            ]);

        return response()->json([
            'revisions' => $revisions,
            'current_revision_id' => $workspace->current_revision_id,
        ]);
    }

    public function restoreRevision(
        Request $request,
        SyllabusWorkspace $workspace,
        SyllabusWorkspaceRevision $revision,
    ): RedirectResponse {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);
        $this->authoriseManage($actor, $workspace ?? null);
        abort_unless($this->owned($workspace, $actor), 404);
        abort_unless($revision->workspace_id === $workspace->id, 404);

        if ($message = $this->lockedMessage($workspace)) {
            return back()->with('error', $message);
        }

        $this->service->restoreRevision($workspace, $revision, $actor);

        return redirect()
            ->route('workspace.editor', $workspace)
            ->with('status', 'Restored from '.$revision->title().' as a new revision.');
    }

    public function destroyRevision(
        Request $request,
        SyllabusWorkspace $workspace,
        SyllabusWorkspaceRevision $revision,
    ): RedirectResponse {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);
        $this->authoriseManage($actor, $workspace ?? null);
        abort_unless($this->owned($workspace, $actor), 404);
        abort_unless($revision->workspace_id === $workspace->id, 404);

        if ($workspace->revisions()->count() <= 1) {
            return back()->with('error', 'A workspace needs at least one revision.');
        }

        if ($message = $this->lockedMessage($workspace)) {
            return back()->with('error', $message);
        }

        if ($workspace->pushes()->where('revision_id', $revision->id)->exists()) {
            return back()->with('error', 'This revision was sent to FRRS and cannot be deleted.');
        }

        $label = $revision->title();

        DB::transaction(function () use ($workspace, $revision): void {
            $wasCurrent = $workspace->current_revision_id === $revision->id;

            $revision->delete();

            if ($wasCurrent) {
                $next = $workspace->revisions()->first();

                $workspace->update([
                    'current_revision_id' => $next?->id,
                    'draft_content' => $next?->content,
                    'draft_saved_at' => $next !== null ? now() : null,
                ]);
            }
        });

        AuditService::record(
            'SYLLABUS_REVISION_DELETED',
            'Delete syllabus workspace revision',
            $actor,
            ['revision' => $label],
            resourceType: 'syllabus_workspace',
            resourceRef: (string) $workspace->id,
        );

        return redirect()
            ->route('workspace.editor', $workspace)
            ->with('status', 'Deleted '.$label.'.');
    }

    public function destroy(Request $request, SyllabusWorkspace $workspace): RedirectResponse
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);
        $this->authoriseManage($actor, $workspace ?? null);
        abort_unless($this->owned($workspace, $actor), 404);

        if ($workspace->status === SyllabusWorkspace::STATUS_SENT) {
            return back()->with('error', 'This workspace was sent to FRRS and cannot be deleted here.');
        }

        if ($workspace->status === SyllabusWorkspace::STATUS_SUBMITTED) {
            return back()->with('error', 'This syllabus is with the Director and cannot be deleted.');
        }

        $title = $workspace->title;
        $revisionCount = $workspace->revisions()->count();

        DB::transaction(function () use ($workspace): void {
            $workspace->delete();
        });

        AuditService::record(
            'SYLLABUS_WORKSPACE_DELETED',
            'Delete syllabus workspace',
            $actor,
            ['title' => $title, 'revisions' => $revisionCount],
            resourceType: 'syllabus_workspace',
            resourceRef: (string) $workspace->id,
        );

        return redirect()
            ->route('workspace.index')
            ->with('status', 'Deleted “'.$title.'” permanently.');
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
        $this->authoriseManage($actor, $workspace ?? null);
        abort_unless($this->owned($workspace, $actor), 404);

        if ($workspace->status === SyllabusWorkspace::STATUS_SENT) {
            return back()->with('error', 'This workspace was sent to FRRS. Manage it in FRRS.');
        }

        if ($workspace->status === SyllabusWorkspace::STATUS_SUBMITTED) {
            return back()->with('error', 'This syllabus is with the Director and cannot be changed.');
        }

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
