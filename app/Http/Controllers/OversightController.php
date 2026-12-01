<?php

namespace App\Http\Controllers;

use App\Models\SyllabusWorkspace;
use App\Support\Audit\AuditService;
use App\Support\Http\ActorContext;
use App\Support\Rbac\PermissionEvaluator;
use App\Support\Syllabus\SyllabusReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Director review of submitted faculty syllabi (DEC-165).
 */
final class OversightController extends Controller
{
    private const SUBMISSION_DIRECTORY = 'syllabus-submissions/';

    public function __construct(
        private readonly PermissionEvaluator $permissions,
        private readonly SyllabusReviewService $reviews,
    ) {}

    public function index(Request $request): View
    {
        $actor = $this->authorise($request);

        $queue = SyllabusWorkspace::query()
            ->where('kind', SyllabusWorkspace::KIND_FACULTY)
            ->where('status', SyllabusWorkspace::STATUS_SUBMITTED)
            ->with(['currentRevision', 'submittedRevision'])
            ->orderBy('submitted_at')
            ->get();

        $decided = SyllabusWorkspace::query()
            ->where('kind', SyllabusWorkspace::KIND_FACULTY)
            ->whereIn('status', [
                SyllabusWorkspace::STATUS_APPROVED,
                SyllabusWorkspace::STATUS_REJECTED,
                SyllabusWorkspace::STATUS_ARCHIVED,
            ])
            ->whereNotNull('reviewed_at')
            ->with('currentRevision')
            ->latest('reviewed_at')
            ->limit(20)
            ->get();

        return view('oversight.index', [
            'actor' => $actor,
            'queue' => $queue,
            'decided' => $decided,
        ]);
    }

    public function show(Request $request, SyllabusWorkspace $workspace): View
    {
        $actor = $this->authorise($request);

        abort_unless($workspace->kind === SyllabusWorkspace::KIND_FACULTY, 404);

        $workspace->load(['currentRevision', 'submittedRevision', 'sourceTemplate']);

        return view('oversight.show', [
            'actor' => $actor,
            'workspace' => $workspace,
            'hasPdf' => $this->submissionExists($workspace->submitted_pdf_path),
            'hasDocx' => $this->submissionExists($workspace->submitted_docx_path),
        ]);
    }

    public function setPublication(Request $request, SyllabusWorkspace $workspace): RedirectResponse
    {
        $actor = $this->authorise($request);

        $data = $request->validate([
            'publish' => ['required', 'boolean'],
        ]);

        try {
            $this->reviews->setPublication($workspace, $actor, $request->boolean('publish'));
        } catch (\Throwable $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('status', $request->boolean('publish')
            ? 'Published to the public catalogue.'
            : 'Removed from the public catalogue.');
    }

    /**
     * Stream the submitted PDF, which is the frozen artefact the Director reviews.
     */
    public function pdf(Request $request, SyllabusWorkspace $workspace): BinaryFileResponse
    {
        $this->authorise($request);

        return $this->serve($workspace->submitted_pdf_path, 'application/pdf', inline: true);
    }

    public function docx(Request $request, SyllabusWorkspace $workspace): BinaryFileResponse
    {
        $this->authorise($request);

        return $this->serve(
            $workspace->submitted_docx_path,
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            inline: false,
        );
    }

    public function approve(Request $request, SyllabusWorkspace $workspace): RedirectResponse
    {
        $actor = $this->authorise($request);

        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
            'publish' => ['nullable', 'boolean'],
        ]);

        try {
            $this->reviews->approve(
                $workspace,
                $actor,
                (bool) $request->boolean('publish'),
                $data['note'] ?? null,
            );
        } catch (\Throwable $exception) {
            $this->recordFailure($actor, $workspace, 'approve', $exception->getMessage());

            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('oversight.index')
            ->with('status', $request->boolean('publish')
                ? 'Approved and published to the public catalogue.'
                : 'Approved. It stays private until someone publishes it.');
    }

    public function returnToFaculty(Request $request, SyllabusWorkspace $workspace): RedirectResponse
    {
        $actor = $this->authorise($request);

        $data = $request->validate([
            'note' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        try {
            $this->reviews->returnToFaculty($workspace, $actor, trim($data['note']));
        } catch (\Throwable $exception) {
            $this->recordFailure($actor, $workspace, 'return', $exception->getMessage());

            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('oversight.index')
            ->with('status', 'Returned to the faculty member with your note.');
    }

    /**
     * Record a decision that could not be applied, so a stuck submission is
     * visible in the audit trail instead of failing silently.
     *
     * @param  array{issuer: string, subject: string, role_key: string}  $actor
     */
    private function recordFailure(array $actor, SyllabusWorkspace $workspace, string $decision, string $message): void
    {
        AuditService::record(
            'SYLLABUS_DECISION_FAILED',
            'Review decision could not be applied',
            $actor,
            [
                'decision' => $decision,
                'status' => $workspace->status,
                'message' => $message,
            ],
            result: 'failure',
            reasonCode: 'not_reviewable',
            resourceType: 'syllabus_workspace',
            resourceRef: (string) $workspace->id,
        );
    }

    /**
     * @return array{issuer: string, subject: string, role_key: string}
     */
    private function authorise(Request $request): array
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);
        abort_unless($this->permissions->allows($actor, 'oversight.review.decide'), 403);

        return $actor;
    }

    private function submissionExists(?string $path): bool
    {
        return filled($path)
            && Str::startsWith((string) $path, self::SUBMISSION_DIRECTORY)
            && Storage::disk('local')->exists((string) $path);
    }

    private function serve(?string $path, string $mime, bool $inline): BinaryFileResponse
    {
        abort_unless($this->submissionExists($path), 404);

        $name = Str::slug(pathinfo((string) $path, PATHINFO_FILENAME)) ?: 'syllabus';

        return response()
            ->file(Storage::disk('local')->path((string) $path), [
                'Content-Type' => $mime,
                'Content-Disposition' => ($inline ? 'inline' : 'attachment')
                    .'; filename="'.$name.'.'.pathinfo((string) $path, PATHINFO_EXTENSION).'"',
                'X-Content-Type-Options' => 'nosniff',
            ]);
    }
}
