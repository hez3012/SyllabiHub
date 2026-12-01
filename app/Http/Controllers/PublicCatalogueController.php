<?php

namespace App\Http\Controllers;

use App\Models\SyllabusWorkspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Anonymous public catalogue of approved syllabi.
 *
 * Only a workspace that carries `published_at` and no `withdrawn_at` is ever
 * exposed. Drafts, private approvals, returned work and withdrawn versions are
 * never reachable from here.
 */
final class PublicCatalogueController extends Controller
{
    private const SUBMISSION_DIRECTORY = 'syllabus-submissions/';

    private const PUBLISHED_DIRECTORY = 'syllabus-published/';

    public function index(Request $request): View
    {
        $term = trim((string) $request->query('q', ''));

        $published = $this->publishedQuery()
            ->when($term !== '', function ($query) use ($term): void {
                $like = '%'.mb_strtolower($term).'%';

                $query->where(function ($inner) use ($like): void {
                    $inner->whereRaw('LOWER(course_code) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(program_key) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(title) LIKE ?', [$like]);
                });
            })
            ->orderByDesc('published_at')
            ->get();

        $groups = $published
            ->groupBy(fn (SyllabusWorkspace $workspace): string => mb_strtolower(trim((string) $workspace->course_code))
                .'|'.mb_strtolower(trim((string) $workspace->program_key)))
            ->map(function ($versions): array {
                $current = $versions->firstWhere('official_slot', SyllabusWorkspace::OFFICIAL_SLOT)
                    ?? $versions->first();

                return [
                    'current' => $current,
                    'previous' => $versions
                        ->reject(fn (SyllabusWorkspace $version): bool => $version->id === $current->id)
                        ->values(),
                ];
            })
            ->sortByDesc(fn (array $group) => $group['current']->published_at?->getTimestamp() ?? 0)
            ->values();

        return view('public.index', [
            'groups' => $groups,
            'term' => $term,
            'programs' => $groups
                ->map(fn (array $group): string => (string) $group['current']->program_key)
                ->filter()
                ->unique()
                ->sort()
                ->values()
                ->all(),
            'catalogue' => $groups->map(function (array $group): array {
                $current = $group['current'];
                $subject = $current->sourceTemplate?->course_subject ?: $current->title;

                return [
                    'code' => (string) $current->course_code,
                    'meta' => trim(($current->program_key ?: '—').' · '.$subject, ' ·'),
                    'program' => (string) $current->program_key,
                    'url' => route('public.show', $current),
                    'haystack' => mb_strtolower(trim($current->course_code.' '.$current->program_key.' '.$current->title.' '.$subject)),
                ];
            })->values()->all(),
        ]);
    }

    public function show(SyllabusWorkspace $workspace): View
    {
        $this->assertVisible($workspace);

        $previous = $this->publishedQuery()
            ->where('course_code', $workspace->course_code)
            ->where('program_key', $workspace->program_key)
            ->whereKeyNot($workspace->id)
            ->orderByDesc('published_at')
            ->get();

        return view('public.show', [
            'workspace' => $workspace,
            'previous' => $previous,
            'hasPdf' => $this->fileExists($workspace->publishedPdfPath()),
            'hasDocx' => $this->fileExists($workspace->publishedDocxPath()),
        ]);
    }

    public function pdf(SyllabusWorkspace $workspace): BinaryFileResponse
    {
        $this->assertVisible($workspace);

        return $this->serve($workspace->publishedPdfPath(), 'application/pdf', inline: true);
    }

    public function docx(SyllabusWorkspace $workspace): BinaryFileResponse
    {
        $this->assertVisible($workspace);

        return $this->serve(
            $workspace->publishedDocxPath(),
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            inline: false,
        );
    }

    private function publishedQuery()
    {
        return SyllabusWorkspace::query()
            ->where('kind', SyllabusWorkspace::KIND_FACULTY)
            ->whereNotNull('published_at')
            ->whereNull('withdrawn_at')
            ->with('sourceTemplate');
    }

    private function assertVisible(SyllabusWorkspace $workspace): void
    {
        abort_unless(
            $workspace->kind === SyllabusWorkspace::KIND_FACULTY && $workspace->isPublished(),
            404,
        );
    }

    private function fileExists(?string $path): bool
    {
        // An approved syllabus serves the frozen copy under syllabus-published/;
        // older rows may still point at the submitted file.
        $allowed = filled($path)
            && (Str::startsWith((string) $path, self::SUBMISSION_DIRECTORY)
                || Str::startsWith((string) $path, self::PUBLISHED_DIRECTORY));

        return $allowed && Storage::disk('local')->exists((string) $path);
    }

    private function serve(?string $path, string $mime, bool $inline): BinaryFileResponse
    {
        abort_unless($this->fileExists($path), 404);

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
