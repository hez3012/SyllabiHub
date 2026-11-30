<?php

namespace App\Http\Controllers;

use App\Models\DocumentArtifact;
use App\Models\HandoffAttempt;
use App\Models\SyllabusDocument;
use App\Models\SyllabusRevision;
use App\Models\TemplatePackage;
use App\Models\Workspace;
use App\Support\Audit\SyllabiHubAudit;
use App\Support\Documents\ContentSanitizer;
use App\Support\Documents\DocxWriter;
use App\Support\Documents\ReadinessChecker;
use App\Support\Handoff\HandoffService;
use App\Support\Http\ActorContext;
use App\Support\Rbac\PermissionEvaluator;
use App\Support\Rbac\PermissionRegistry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Module 1 (workspace/draft/revision) and Module 2 (documents) actions.
 *
 * Every action resolves the actor from the verified FRRS context, checks the
 * action permission, and then checks ownership of the concrete record. An
 * oversight profile can read metadata but never the syllabus body.
 */
final class WorkspaceController extends Controller
{
    private const MAX_CONTENT_BYTES = 512000;

    public function __construct(
        private readonly PermissionEvaluator $permissions,
        private readonly HandoffService $handoffs
    ) {}

    public function index(Request $request): View
    {
        $actor = ActorContext::actor($request, $this->permissions);
        $query = Workspace::query()
            ->where('owner_issuer', $actor['issuer'])
            ->where('owner_subject', $actor['subject'])
            ->with(['document', 'templatePackage'])
            ->latest('id');

        $workspaces = $query->get();

        return view('workspaces.index', [
            'actor' => $actor,
            'profile' => $this->profile($actor),
            'workspaces' => $workspaces,
            'effective' => ActorContext::effective($request, $this->permissions),
            'canCreate' => $this->allowed($request, 'workspace.create'),
        ]);
    }

    public function create(Request $request): View
    {
        $actor = ActorContext::actor($request, $this->permissions);

        return view('workspaces.create', [
            'actor' => $actor,
            'profile' => $this->profile($actor),
            'templates' => TemplatePackage::query()
                ->where('status', TemplatePackage::STATUS_READY)
                ->orderBy('title')
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $actor = ActorContext::actor($request, $this->permissions);
        $this->requirePermission($request, 'workspace.create');

        $data = $request->validate([
            'course_code' => ['required', 'string', 'max:32'],
            'course_title' => ['required', 'string', 'max:255'],
            'program' => ['nullable', 'string', 'max:128'],
            'academic_term' => ['required', 'string', 'max:64'],
            'template_package_id' => ['nullable', 'integer', 'exists:template_packages,id'],
        ]);

        $template = null;

        if (! empty($data['template_package_id'])) {
            $template = TemplatePackage::query()->findOrFail($data['template_package_id']);

            if (! $template->isReady()) {
                throw new HttpException(422, 'Only a Ready for Faculty Use template may be assigned.');
            }
        }

        $duplicate = Workspace::query()
            ->where('owner_issuer', $actor['issuer'])
            ->where('owner_subject', $actor['subject'])
            ->where('course_code', strtoupper(trim($data['course_code'])))
            ->where('academic_term', trim($data['academic_term']))
            ->exists();

        if ($duplicate) {
            return back()->withInput()->with('error', 'A workspace for this course and term already exists.');
        }

        $workspace = DB::transaction(function () use ($data, $actor, $template): Workspace {
            $workspace = Workspace::create([
                'owner_issuer' => $actor['issuer'],
                'owner_subject' => $actor['subject'],
                'course_code' => strtoupper(trim($data['course_code'])),
                'course_title' => trim($data['course_title']),
                'program' => $data['program'] ?? null,
                'academic_term' => trim($data['academic_term']),
                'status' => Workspace::STATUS_ACTIVE,
                'template_package_id' => $template?->id,
            ]);

            SyllabusDocument::create([
                'workspace_id' => $workspace->id,
                'content_html' => '<h1>'.e($workspace->course_title).'</h1><p></p>',
                'save_state' => 'saved',
            ]);

            return $workspace;
        });

        SyllabiHubAudit::record(
            'AUD-101',
            'workspace.created',
            'success',
            $request,
            $actor,
            'workspace',
            (string) $workspace->id,
            null,
            ['course_code' => $workspace->course_code, 'academic_term' => $workspace->academic_term]
        );

        return redirect('/workspaces/'.$workspace->id.'/edit')->with('status', 'Workspace created.');
    }

    public function show(Request $request, Workspace $workspace): View
    {
        $actor = ActorContext::actor($request, $this->permissions);
        $isOwner = $workspace->isOwnedBy((string) $actor['issuer'], (string) $actor['subject']);

        if (! $isOwner && ! $this->allowed($request, 'workspace.oversight.view')
            && ! $this->allowed($request, 'workspace.metadata.view')
            && ! $this->allowed($request, 'workspace.support.access')
        ) {
            $this->deny($request, $actor, 'workspace.view', (string) $workspace->id);
        }

        $workspace->load(['document', 'templatePackage']);

        return view('workspaces.show', [
            'actor' => $actor,
            'profile' => $this->profile($actor),
            'workspace' => $workspace,
            'isOwner' => $isOwner,
            'canViewContent' => $isOwner && $this->allowed($request, 'documents.view'),
            'canEdit' => $isOwner && $this->allowed($request, 'workspace.update.own') && ! $workspace->isArchived(),
            'canArchive' => $isOwner && $this->allowed($request, 'workspace.archive.own') && ! $workspace->isArchived(),
            'canRecover' => $isOwner && $this->allowed($request, 'workspace.recover.own') && $workspace->isArchived(),
            'revisions' => $isOwner ? $workspace->document?->revisions()->limit(10)->get() : collect(),
            'docx' => $workspace->document?->artifact(DocumentArtifact::FORMAT_DOCX),
            'pdf' => $workspace->document?->artifact(DocumentArtifact::FORMAT_PDF),
            'handoffs' => $isOwner
                ? HandoffAttempt::query()->where('syllabus_document_id', $workspace->document?->id)->latest('id')->limit(10)->get()
                : collect(),
        ]);
    }

    public function edit(Request $request, Workspace $workspace): View
    {
        $actor = $this->authorizeOwned($request, $workspace, 'workspace.update.own');

        $document = $workspace->document()->firstOrCreate(
            ['workspace_id' => $workspace->id],
            ['content_html' => '<h1>'.e($workspace->course_title).'</h1><p></p>', 'save_state' => 'saved']
        );

        $docx = $document->artifact(DocumentArtifact::FORMAT_DOCX);
        $latest = $document->latestRevision();
        $readiness = ReadinessChecker::check($workspace, $latest, $docx);
        $preflight = $this->handoffs->preflight($workspace, $latest, $docx);

        return view('workspaces.edit', [
            'actor' => $actor,
            'profile' => $this->profile($actor),
            'workspace' => $workspace->load('templatePackage'),
            'document' => $document,
            'revisions' => $document->revisions()->limit(20)->get(),
            'docx' => $docx,
            'pdf' => $document->artifact(DocumentArtifact::FORMAT_PDF),
            'readiness' => $readiness,
            'preflight' => $preflight,
            'handoffs' => HandoffAttempt::query()->where('syllabus_document_id', $document->id)->latest('id')->limit(10)->get(),
            'canRestore' => $this->allowed($request, 'revisions.restore'),
            'canHandoff' => $this->allowed($request, 'handoff.initiate'),
            'canGenerateDocx' => $this->allowed($request, 'documents.generate.docx'),
            'canUpload' => $this->allowed($request, 'documents.create'),
            'submissionConfigured' => (string) config('services.frrs.submission_endpoint', '') !== '',
        ]);
    }

    public function save(Request $request, Workspace $workspace): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $actor = $this->authorizeOwned($request, $workspace, 'workspace.update.own');

        if ($workspace->isArchived()) {
            throw new HttpException(422, 'Archived workspaces are read-only until recovered.');
        }

        $data = $request->validate([
            'content_html' => ['nullable', 'string', 'max:'.self::MAX_CONTENT_BYTES],
            'checkpoint' => ['nullable', 'boolean'],
        ]);

        $document = $workspace->document()->firstOrFail();
        $clean = ContentSanitizer::clean((string) ($data['content_html'] ?? ''));
        $hash = hash('sha256', $clean);
        $latest = $document->latestRevision();
        $makeCheckpoint = $request->boolean('checkpoint') || $latest === null || $latest->content_hash !== $hash;

        DB::transaction(function () use ($document, $clean, $hash, $makeCheckpoint, $actor, $workspace): void {
            $document->update([
                'content_html' => $clean,
                'save_state' => 'saved',
                'last_saved_at' => now(),
                'last_saved_by_subject' => $actor['subject'],
            ]);

            if ($makeCheckpoint) {
                $number = (int) $document->revisions()->max('revision_number') + 1;

                SyllabusRevision::create([
                    'syllabus_document_id' => $document->id,
                    'revision_number' => $number,
                    'content_html' => $clean,
                    'content_hash' => $hash,
                    'source_template_package_id' => $workspace->template_package_id,
                    'author_issuer' => $actor['issuer'],
                    'author_subject' => $actor['subject'],
                    'created_at' => now(),
                ]);

                $document->update(['current_revision_number' => $number]);
            }

            // A new content hash makes the previously generated DOCX outdated.
            DocumentArtifact::query()
                ->where('syllabus_document_id', $document->id)
                ->where('format', DocumentArtifact::FORMAT_DOCX)
                ->where('status', DocumentArtifact::STATUS_AVAILABLE)
                ->where('checksum', '!=', null)
                ->update(['status' => DocumentArtifact::STATUS_OUTDATED]);
        });

        SyllabiHubAudit::record(
            'AUD-102',
            'workspace.saved',
            'success',
            $request,
            $actor,
            'workspace',
            (string) $workspace->id,
            null,
            ['checkpoint' => $makeCheckpoint]
        );

        if ($request->expectsJson()) {
            return response()->json(['saved' => true, 'checkpoint' => $makeCheckpoint, 'hash' => $hash])->setStatusCode(200);
        }

        return redirect('/workspaces/'.$workspace->id.'/edit')->with('status', $makeCheckpoint ? 'Saved and checkpointed.' : 'Saved.');
    }

    public function revisions(Request $request, Workspace $workspace): View
    {
        $actor = $this->authorizeOwned($request, $workspace, 'revisions.view');
        $document = $workspace->document()->firstOrFail();

        return view('workspaces.revisions', [
            'actor' => $actor,
            'profile' => $this->profile($actor),
            'workspace' => $workspace,
            'document' => $document,
            'revisions' => $document->revisions()->paginate(20),
            'canRestore' => $this->allowed($request, 'revisions.restore'),
        ]);
    }

    public function revision(Request $request, Workspace $workspace, SyllabusRevision $revision): View
    {
        $actor = $this->authorizeOwned($request, $workspace, 'revisions.view');
        $this->assertRevisionBelongs($revision, $workspace);

        return view('workspaces.revision', [
            'actor' => $actor,
            'profile' => $this->profile($actor),
            'workspace' => $workspace,
            'revision' => $revision,
            'canRestore' => $this->allowed($request, 'revisions.restore'),
        ]);
    }

    public function compare(Request $request, Workspace $workspace, SyllabusRevision $revision): View
    {
        $actor = $this->authorizeOwned($request, $workspace, 'revisions.compare');
        $this->assertRevisionBelongs($revision, $workspace);

        return view('workspaces.compare', [
            'actor' => $actor,
            'profile' => $this->profile($actor),
            'workspace' => $workspace,
            'left' => $revision,
            'right' => $workspace->document->latestRevision(),
        ]);
    }

    public function restore(Request $request, Workspace $workspace, SyllabusRevision $revision): RedirectResponse
    {
        $actor = $this->authorizeOwned($request, $workspace, 'revisions.restore');
        $this->assertRevisionBelongs($revision, $workspace);

        $document = $workspace->document()->firstOrFail();

        DB::transaction(function () use ($document, $revision, $workspace, $actor): void {
            $number = (int) $document->revisions()->max('revision_number') + 1;

            SyllabusRevision::create([
                'syllabus_document_id' => $document->id,
                'revision_number' => $number,
                'content_html' => $revision->content_html,
                'content_hash' => $revision->content_hash,
                'source_template_package_id' => $workspace->template_package_id,
                'author_issuer' => $actor['issuer'],
                'author_subject' => $actor['subject'],
                'created_at' => now(),
            ]);

            $document->update([
                'content_html' => $revision->content_html,
                'current_revision_number' => $number,
                'save_state' => 'saved',
                'last_saved_at' => now(),
                'last_saved_by_subject' => $actor['subject'],
            ]);

            DocumentArtifact::query()
                ->where('syllabus_document_id', $document->id)
                ->where('format', DocumentArtifact::FORMAT_DOCX)
                ->where('status', DocumentArtifact::STATUS_AVAILABLE)
                ->update(['status' => DocumentArtifact::STATUS_OUTDATED]);
        });

        SyllabiHubAudit::record(
            'AUD-103',
            'workspace.revision.restored',
            'success',
            $request,
            $actor,
            'workspace',
            (string) $workspace->id,
            null,
            ['restored_from' => $revision->revision_number]
        );

        return redirect('/workspaces/'.$workspace->id.'/edit')->with('status', 'Revision restored as a new current revision.');
    }

    public function archive(Request $request, Workspace $workspace): RedirectResponse
    {
        $actor = $this->authorizeOwned($request, $workspace, 'workspace.archive.own');

        $workspace->update([
            'status' => Workspace::STATUS_ARCHIVED,
            'archived_at' => now(),
            'archived_by_subject' => $actor['subject'],
        ]);

        SyllabiHubAudit::record('AUD-104', 'workspace.archived', 'success', $request, $actor, 'workspace', (string) $workspace->id);

        return redirect('/workspaces/'.$workspace->id)->with('status', 'Workspace archived. History was preserved.');
    }

    public function recover(Request $request, Workspace $workspace): RedirectResponse
    {
        $actor = $this->authorizeOwned($request, $workspace, 'workspace.recover.own');

        $workspace->update(['status' => Workspace::STATUS_ACTIVE, 'archived_at' => null, 'archived_by_subject' => null]);

        SyllabiHubAudit::record('AUD-105', 'workspace.recovered', 'success', $request, $actor, 'workspace', (string) $workspace->id);

        return redirect('/workspaces/'.$workspace->id)->with('status', 'Workspace recovered.');
    }

    public function uploadArtifact(Request $request, Workspace $workspace): RedirectResponse
    {
        $actor = $this->authorizeOwned($request, $workspace, 'documents.create');

        $data = $request->validate([
            'format' => ['required', 'in:pdf,docx'],
            'file' => ['required', 'file', 'max:20480'],
        ]);

        $file = $data['file'];
        $extension = strtolower($file->getClientOriginalExtension());
        $mime = (string) $file->getMimeType();
        $signature = (string) file_get_contents($file->getRealPath(), false, null, 0, 8);

        $isPdf = $extension === 'pdf' && $mime === 'application/pdf' && str_starts_with($signature, '%PDF-');
        $isDocx = $extension === 'docx'
            && $mime === 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
            && str_starts_with($signature, "PK\x03\x04");

        if (! $isPdf && ! $isDocx) {
            throw new HttpException(422, 'The file extension, MIME type and signature do not agree.');
        }

        if ($extension !== $data['format']) {
            throw new HttpException(422, 'The selected format does not match the uploaded file.');
        }

        $document = $workspace->document()->firstOrFail();
        $path = $file->storeAs(
            'artifacts/'.$document->id,
            Str::uuid().'.'.$extension,
            'local'
        );

        DB::transaction(function () use ($document, $path, $extension, $mime, $file, $actor): void {
            DocumentArtifact::query()
                ->where('syllabus_document_id', $document->id)
                ->where('format', $extension)
                ->where('status', DocumentArtifact::STATUS_AVAILABLE)
                ->update(['status' => DocumentArtifact::STATUS_OUTDATED]);

            DocumentArtifact::create([
                'syllabus_document_id' => $document->id,
                'syllabus_revision_id' => $document->latestRevision()?->id,
                'format' => $extension,
                'source' => DocumentArtifact::SOURCE_UPLOADED,
                'status' => DocumentArtifact::STATUS_AVAILABLE,
                'storage_path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $mime,
                'size_bytes' => $file->getSize(),
                'checksum' => hash_file('sha256', Storage::disk('local')->path($path)) ?: null,
                'created_by_subject' => $actor['subject'],
            ]);
        });

        SyllabiHubAudit::record('AUD-106', 'document.uploaded', 'success', $request, $actor, 'workspace', (string) $workspace->id, null, ['format' => $extension]);

        return redirect('/workspaces/'.$workspace->id.'/edit')->with('status', strtoupper($extension).' file stored.');
    }

    public function generateDocx(Request $request, Workspace $workspace): RedirectResponse
    {
        $actor = $this->authorizeOwned($request, $workspace, 'documents.generate.docx');

        $document = $workspace->document()->firstOrFail();
        $revision = $document->latestRevision();

        if ($revision === null) {
            return redirect('/workspaces/'.$workspace->id.'/edit')
                ->with('error', 'Save the working document before generating a DOCX.');
        }

        try {
            $result = DocxWriter::write(
                $revision->content_html,
                $workspace->course_code.' — '.$workspace->course_title,
                Storage::disk('local')->path('artifacts/'.$document->id)
            );
        } catch (\Throwable $exception) {
            SyllabiHubAudit::record('AUD-107', 'document.docx.failed', 'failed', $request, $actor, 'workspace', (string) $workspace->id);

            return redirect('/workspaces/'.$workspace->id.'/edit')
                ->with('error', 'DOCX generation failed. The saved revision was preserved.');
        }

        $relative = 'artifacts/'.$document->id.'/'.basename($result['path']);

        DB::transaction(function () use ($document, $revision, $relative, $result, $workspace, $actor): void {
            DocumentArtifact::query()
                ->where('syllabus_document_id', $document->id)
                ->where('format', DocumentArtifact::FORMAT_DOCX)
                ->where('status', DocumentArtifact::STATUS_AVAILABLE)
                ->update(['status' => DocumentArtifact::STATUS_OUTDATED]);

            DocumentArtifact::create([
                'syllabus_document_id' => $document->id,
                'syllabus_revision_id' => $revision->id,
                'format' => DocumentArtifact::FORMAT_DOCX,
                'source' => DocumentArtifact::SOURCE_GENERATED,
                'status' => DocumentArtifact::STATUS_AVAILABLE,
                'storage_path' => $relative,
                'original_name' => $workspace->course_code.'-syllabus.docx',
                'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'size_bytes' => $result['size'],
                'checksum' => $result['checksum'],
                'created_by_subject' => $actor['subject'],
            ]);
        });

        SyllabiHubAudit::record('AUD-107', 'document.docx.generated', 'success', $request, $actor, 'workspace', (string) $workspace->id);

        return redirect('/workspaces/'.$workspace->id.'/edit')->with('status', 'DOCX generated and stored.');
    }

    public function downloadArtifact(Request $request, Workspace $workspace, DocumentArtifact $artifact): StreamedResponse
    {
        $this->authorizeOwned($request, $workspace, 'documents.download');
        $this->assertArtifactBelongs($artifact, $workspace);

        if (! Storage::disk('local')->exists((string) $artifact->storage_path)) {
            throw new HttpException(404, 'The stored file is no longer available.');
        }

        $downloadName = $artifact->original_name ?: ('syllabus.'.$artifact->format);

        return Storage::disk('local')->download((string) $artifact->storage_path, $downloadName);
    }

    public function previewArtifact(Request $request, Workspace $workspace, DocumentArtifact $artifact)
    {
        $this->authorizeOwned($request, $workspace, 'documents.download');
        $this->assertArtifactBelongs($artifact, $workspace);

        if ($artifact->format !== DocumentArtifact::FORMAT_PDF) {
            throw new HttpException(404, 'Only a PDF can be previewed inline.');
        }

        if (! Storage::disk('local')->exists((string) $artifact->storage_path)) {
            throw new HttpException(404, 'The stored file is no longer available.');
        }

        return response()->file(Storage::disk('local')->path((string) $artifact->storage_path), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="syllabus.pdf"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function handoff(Request $request, Workspace $workspace): RedirectResponse
    {
        $actor = $this->authorizeOwned($request, $workspace, 'handoff.initiate');

        if (! $request->boolean('confirm')) {
            throw new HttpException(422, 'Explicit faculty confirmation is required before handoff.');
        }

        $document = $workspace->document()->firstOrFail();
        $revision = $document->latestRevision();
        $docx = $document->artifact(DocumentArtifact::FORMAT_DOCX);

        $preflight = $this->handoffs->preflight($workspace, $revision, $docx);

        if (! $preflight['passed']) {
            SyllabiHubAudit::record('AUD-108', 'handoff.blocked', 'denied', $request, $actor, 'workspace', (string) $workspace->id);

            return redirect('/workspaces/'.$workspace->id.'/edit')
                ->with('error', 'Handoff blocked: '.implode(' ', $preflight['issues']));
        }

        $attempt = $this->handoffs->attempt($workspace, $revision, $docx, (string) $actor['subject']);

        SyllabiHubAudit::record(
            'AUD-108',
            'handoff.attempted',
            $attempt->status === HandoffAttempt::STATUS_RECEIVED ? 'success' : 'pending',
            $request,
            $actor,
            'handoff_attempt',
            (string) $attempt->id,
            null,
            ['status' => $attempt->status]
        );

        return redirect('/workspaces/'.$workspace->id.'/edit')->with(
            $attempt->status === HandoffAttempt::STATUS_RECEIVED ? 'status' : 'error',
            $attempt->message ?? 'Handoff attempt recorded.'
        );
    }

    /** @return array{issuer:string,subject:string,role_key:string,context_id:string} */
    private function authorizeOwned(Request $request, Workspace $workspace, string $permission): array
    {
        $actor = ActorContext::actor($request, $this->permissions);

        if (! $workspace->isOwnedBy((string) $actor['issuer'], (string) $actor['subject'])) {
            $this->deny($request, $actor, $permission, (string) $workspace->id);
        }

        $this->requirePermission($request, $permission);

        return $actor;
    }

    private function requirePermission(Request $request, string $permission): void
    {
        $effective = ActorContext::effective($request, $this->permissions);

        if (! in_array($permission, $effective, true)) {
            $this->deny($request, ActorContext::actor($request, $this->permissions), $permission, null);
        }
    }

    private function allowed(Request $request, string $permission): bool
    {
        return in_array($permission, ActorContext::effective($request, $this->permissions), true);
    }

    private function deny(Request $request, ?array $actor, string $permission, ?string $resource): never
    {
        SyllabiHubAudit::record(
            'PERMISSION_DENIED',
            $permission,
            'denied',
            $request,
            $actor,
            'workspace',
            $resource,
            'permission_or_scope_denied'
        );

        abort(403, 'This workspace action is not authorized for the current context.');
    }

    private function assertRevisionBelongs(SyllabusRevision $revision, Workspace $workspace): void
    {
        if ((int) $revision->syllabus_document_id !== (int) $workspace->document?->id) {
            abort(404);
        }
    }

    private function assertArtifactBelongs(DocumentArtifact $artifact, Workspace $workspace): void
    {
        if ((int) $artifact->syllabus_document_id !== (int) $workspace->document?->id) {
            abort(404);
        }
    }

    private function profile(array $actor): string
    {
        return PermissionRegistry::PROFILES[$actor['role_key']] ?? $actor['role_key'];
    }
}
