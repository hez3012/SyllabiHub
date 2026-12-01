<?php

namespace App\Support\Syllabus;

use App\Models\SyllabusPreset;
use App\Models\SyllabusWorkspace;
use App\Models\SyllabusWorkspaceRevision;
use App\Support\Audit\AuditService;
use App\Support\Documents\DocxToHtml;
use App\Support\Documents\PupSyllabusTemplate;
use App\Support\Documents\SyllabusDocxBuilder;
use App\Support\Documents\SyllabusPdfRenderer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Creates authoring workspaces and their immutable revisions (DEC-151).
 */
final class SyllabusWorkspaceService
{
    /**
     * @param  array{issuer: string, subject: string, role_key: string}  $actor
     */
    public function create(
        array $actor,
        string $title,
        ?string $courseCode = null,
        ?string $programKey = null,
        ?SyllabusPreset $preset = null,
    ): SyllabusWorkspace {
        $preset ??= $this->defaultPreset();

        return DB::transaction(function () use ($actor, $title, $courseCode, $programKey, $preset): SyllabusWorkspace {
            $workspace = SyllabusWorkspace::create([
                'title' => $title,
                'course_code' => $courseCode,
                'program_key' => $programKey,
                'status' => SyllabusWorkspace::STATUS_DRAFT,
                'preset_id' => $preset?->id,
                'owner_issuer' => $actor['issuer'],
                'owner_subject' => $actor['subject'],
                'owner_role' => $actor['role_key'],
                'last_saved_at' => now(),
            ]);

            $content = $preset?->html() ?? PupSyllabusTemplate::html();

            $revision = $this->appendRevision($workspace, $content, $actor, 'Created from the PUP template.');

            $workspace->update(['current_revision_id' => $revision->id]);

            AuditService::record(
                'SYLLABUS_WORKSPACE_CREATED',
                'Create syllabus authoring workspace',
                $actor,
                ['title' => $title, 'course_code' => $courseCode, 'program' => $programKey],
                resourceType: 'syllabus_workspace',
                resourceRef: (string) $workspace->id,
            );

            return $workspace->refresh();
        });
    }

    /**
     * Create a faculty workspace from the finalized FRRS course syllabus the
     * faculty member started from (DEC-181). The content is copied, so later
     * FRRS changes never rebase an existing draft.
     *
     * @param  array{issuer: string, subject: string, role_key: string}  $actor
     */
    public function createFromFrrs(
        array $actor,
        string $title,
        string $courseCode,
        string $programKey,
        string $docxBytes,
        ?int $courseId = null,
        ?int $programId = null,
        ?int $sectionId = null,
        ?int $syllabusId = null,
    ): SyllabusWorkspace {
        $html = $this->convertBytes($docxBytes);

        return DB::transaction(function () use ($actor, $title, $courseCode, $programKey, $courseId, $programId, $sectionId, $syllabusId, $html): SyllabusWorkspace {
            $workspace = SyllabusWorkspace::create([
                'title' => $title,
                'course_code' => $courseCode,
                'program_key' => $programKey,
                'kind' => SyllabusWorkspace::KIND_FACULTY,
                'frrs_course_id' => $courseId,
                'frrs_program_id' => $programId,
                'frrs_section_id' => $sectionId,
                'status' => SyllabusWorkspace::STATUS_DRAFT,
                'owner_issuer' => $actor['issuer'],
                'owner_subject' => $actor['subject'],
                'owner_role' => $actor['role_key'],
                'last_saved_at' => now(),
            ]);

            $revision = $this->appendRevision(
                $workspace,
                $html,
                $actor,
                'Started from the finalized FRRS syllabus.',
            );

            $workspace->update(['current_revision_id' => $revision->id]);

            AuditService::record(
                'SYLLABUS_WORKSPACE_CREATED',
                'Start a faculty workspace from the finalized FRRS syllabus',
                $actor,
                [
                    'title' => $title,
                    'course_code' => $courseCode,
                    'program' => $programKey,
                    'frrs_syllabus_id' => $syllabusId,
                ],
                resourceType: 'syllabus_workspace',
                resourceRef: (string) $workspace->id,
            );

            return $workspace->refresh();
        });
    }

    private function convertBytes(string $docxBytes): string
    {
        $temporary = tempnam(sys_get_temp_dir(), 'syllabus-frrs-');

        if ($temporary === false) {
            throw new \RuntimeException('Could not prepare the FRRS file for editing.');
        }

        // PHPWord picks its reader from the file extension, so the temporary
        // file must still end in `.docx`.
        $docxPath = $temporary.'.docx';

        try {
            file_put_contents($docxPath, $docxBytes);
            $html = (new DocxToHtml)->convert($docxPath);
        } finally {
            foreach ([$docxPath, $temporary] as $path) {
                if (is_file($path)) {
                    unlink($path);
                }
            }
        }

        if (trim(strip_tags($html)) === '') {
            throw new \RuntimeException('The FRRS syllabus could not be converted for editing.');
        }

        return $html;
    }

    /**
     * Send a revision to the Director (DEC-165). The revision and its generated
     * DOCX/PDF are frozen so a later edit cannot change what is reviewed.
     *
     * @param  array{issuer: string, subject: string, role_key: string}  $actor
     */
    public function submitToDirector(
        SyllabusWorkspace $workspace,
        SyllabusWorkspaceRevision $revision,
        array $actor,
        ?string $note = null,
    ): SyllabusWorkspace {
        $header = $workspace->preset?->headerText() ?? 'PUP-TAGUIG - COURSE SYLLABUS';
        $content = (string) $revision->content;

        $directory = 'syllabus-submissions/'.$workspace->id;
        $stem = now()->format('YmdHis').'-'.$revision->revision_no;

        $docx = (new SyllabusDocxBuilder)->build($content, $header);
        $pdf = (new SyllabusPdfRenderer)->render($content, $header);

        $docxPath = $directory.'/'.$stem.'.docx';
        $pdfPath = $directory.'/'.$stem.'.pdf';

        try {
            Storage::disk('local')->put($docxPath, file_get_contents($docx));
            Storage::disk('local')->put($pdfPath, file_get_contents($pdf));
        } finally {
            foreach ([$docx, $pdf] as $temporary) {
                if (is_file($temporary)) {
                    unlink($temporary);
                }
            }
        }

        $workspace->update([
            'status' => SyllabusWorkspace::STATUS_SUBMITTED,
            'submitted_at' => now(),
            'submitted_revision_id' => $revision->id,
            'submission_note' => $note,
            'submitted_docx_path' => $docxPath,
            'submitted_pdf_path' => $pdfPath,
            'last_saved_at' => now(),
        ]);

        AuditService::record(
            'SYLLABUS_SENT_TO_DIRECTOR',
            'Send syllabus revision to the Director for approval',
            $actor,
            [
                'revision' => $revision->revision_no,
                'note' => $note,
                'docx' => $docxPath,
                'pdf' => $pdfPath,
            ],
            resourceType: 'syllabus_workspace',
            resourceRef: (string) $workspace->id,
        );

        return $workspace->refresh();
    }

    /**
     * Save a new revision when the content actually changed.
     *
     * @param  array{issuer: string, subject: string, role_key: string}  $actor
     */
    public function saveRevision(
        SyllabusWorkspace $workspace,
        string $content,
        array $actor,
        string $note = 'Autosave',
    ): ?SyllabusWorkspaceRevision {
        $checksum = hash('sha256', $content);

        if ($workspace->currentRevision?->checksum_sha256 === $checksum) {
            return null;
        }

        return DB::transaction(function () use ($workspace, $content, $actor, $note, $checksum): SyllabusWorkspaceRevision {
            $revision = $this->appendRevision($workspace, $content, $actor, $note, $checksum);

            $workspace->update([
                'current_revision_id' => $revision->id,
                'draft_content' => $content,
                'draft_saved_at' => now(),
                'last_saved_at' => now(),
                'status' => $workspace->status === SyllabusWorkspace::STATUS_REJECTED
                    ? SyllabusWorkspace::STATUS_DRAFT
                    : $workspace->status,
            ]);

            AuditService::record(
                'SYLLABUS_REVISION_CREATED',
                'Create syllabus workspace revision',
                $actor,
                ['revision_no' => $revision->revision_no, 'note' => $note],
                resourceType: 'syllabus_workspace',
                resourceRef: (string) $workspace->id,
            );

            return $revision;
        });
    }

    /**
     * Continuous autosave: updates the draft only, never a revision.
     *
     * @param  array{issuer: string, subject: string, role_key: string}  $actor
     */
    public function saveDraft(SyllabusWorkspace $workspace, string $content): bool
    {
        if ($workspace->draft_content === $content) {
            return false;
        }

        $workspace->update([
            'draft_content' => $content,
            'draft_saved_at' => now(),
            'status' => $workspace->status === SyllabusWorkspace::STATUS_REJECTED
                ? SyllabusWorkspace::STATUS_DRAFT
                : $workspace->status,
        ]);

        return true;
    }

    /**
     * Restore an older revision by creating a new revision from it.
     *
     * @param  array{issuer: string, subject: string, role_key: string}  $actor
     */
    public function restoreRevision(
        SyllabusWorkspace $workspace,
        SyllabusWorkspaceRevision $revision,
        array $actor,
    ): SyllabusWorkspaceRevision {
        return DB::transaction(function () use ($workspace, $revision, $actor): SyllabusWorkspaceRevision {
            $restored = $this->appendRevision(
                $workspace,
                (string) $revision->content,
                $actor,
                'Restored from '.$revision->title().'.',
            );

            $workspace->update([
                'current_revision_id' => $restored->id,
                'draft_content' => $revision->content,
                'draft_saved_at' => now(),
                'last_saved_at' => now(),
            ]);

            AuditService::record(
                'SYLLABUS_REVISION_RESTORED',
                'Restore syllabus workspace revision',
                $actor,
                ['from' => $revision->revision_no, 'to' => $restored->revision_no],
                resourceType: 'syllabus_workspace',
                resourceRef: (string) $workspace->id,
            );

            return $restored;
        });
    }

    private function appendRevision(
        SyllabusWorkspace $workspace,
        string $content,
        array $actor,
        string $note,
        ?string $checksum = null,
    ): SyllabusWorkspaceRevision {
        $next = (int) $workspace->revisions()->max('revision_no') + 1;

        return SyllabusWorkspaceRevision::create([
            'workspace_id' => $workspace->id,
            'revision_no' => $next,
            'content' => $content,
            'checksum_sha256' => $checksum ?? hash('sha256', $content),
            'note' => $note,
            'created_by_issuer' => $actor['issuer'],
            'created_by_subject' => $actor['subject'],
            'created_by_role' => $actor['role_key'],
        ]);
    }

    private function defaultPreset(): ?SyllabusPreset
    {
        return SyllabusPreset::query()
            ->where('key', SyllabusPreset::DEFAULT_KEY)
            ->first();
    }
}
