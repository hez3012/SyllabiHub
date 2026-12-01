<?php

namespace App\Support\Syllabus;

use App\Models\SyllabusWorkspace;
use App\Support\Audit\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * The Director decision on a submitted syllabus (DEC-165).
 */
final class SyllabusReviewService
{
    /**
     * Approve a submission. It becomes the official syllabus for the course and
     * program and is published immediately; the previous official steps down to
     * archived but keeps `published_at`, so it stays visible as a previous
     * version.
     *
     * @param  array{issuer: string, subject: string, role_key: string}  $actor
     */
    public function approve(
        SyllabusWorkspace $workspace,
        array $actor,
        bool $publish = true,
        ?string $note = null,
    ): SyllabusWorkspace {
        $this->assertSubmitted($workspace);

        return DB::transaction(function () use ($workspace, $actor, $note): SyllabusWorkspace {
            SyllabusWorkspace::query()
                ->where('course_code', $workspace->course_code)
                ->where('program_key', $workspace->program_key)
                ->where('official_slot', SyllabusWorkspace::OFFICIAL_SLOT)
                ->whereKeyNot($workspace->id)
                ->update([
                    'official_slot' => null,
                    'status' => SyllabusWorkspace::STATUS_ARCHIVED,
                ]);

            // Freeze the published artefacts so later edits and resubmissions
            // never change what the public catalogue serves.
            [$pdfPath, $docxPath] = $this->freezePublishedFiles($workspace);

            $workspace->update([
                'status' => SyllabusWorkspace::STATUS_APPROVED,
                'official_slot' => SyllabusWorkspace::OFFICIAL_SLOT,
                'published_at' => now(),
                'published_pdf_path' => $pdfPath,
                'published_docx_path' => $docxPath,
                'withdrawn_at' => null,
                'reviewed_at' => now(),
                'reviewed_by_subject' => (string) $actor['subject'],
                'review_note' => $note,
            ]);

            AuditService::record(
                'SYLLABUS_APPROVED_AND_PUBLISHED',
                'Approve a submitted syllabus and publish it',
                $actor,
                [
                    'course_code' => $workspace->course_code,
                    'program' => $workspace->program_key,
                    'note' => $note,
                ],
                resourceType: 'syllabus_workspace',
                resourceRef: (string) $workspace->id,
            );

            return $workspace->refresh();
        });
    }

    /**
     * Copy the submitted artefacts into a published copy.
     *
     * @return array{0: string|null, 1: string|null}
     */
    private function freezePublishedFiles(SyllabusWorkspace $workspace): array
    {
        $disk = Storage::disk('local');
        $directory = 'syllabus-published/'.$workspace->id;
        $stem = now()->format('YmdHis');

        $copied = [];

        foreach ([
            'pdf' => [$workspace->submitted_pdf_path, '.pdf'],
            'docx' => [$workspace->submitted_docx_path, '.docx'],
        ] as $key => [$source, $extension]) {
            if (! filled($source) || ! $disk->exists((string) $source)) {
                $copied[$key] = null;

                continue;
            }

            $target = $directory.'/'.$stem.$extension;
            $disk->copy((string) $source, $target);
            $copied[$key] = $target;
        }

        return [$copied['pdf'], $copied['docx']];
    }

    /**
     * Return a submission to the faculty member with a note. The workspace
     * becomes editable again.
     *
     * @param  array{issuer: string, subject: string, role_key: string}  $actor
     */
    public function returnToFaculty(
        SyllabusWorkspace $workspace,
        array $actor,
        string $note,
    ): SyllabusWorkspace {
        $this->assertSubmitted($workspace);

        $workspace->update([
            'status' => SyllabusWorkspace::STATUS_REJECTED,
            'reviewed_at' => now(),
            'reviewed_by_subject' => (string) $actor['subject'],
            'review_note' => $note,
        ]);

        AuditService::record(
            'SYLLABUS_RETURNED_TO_FACULTY',
            'Return a submitted syllabus to the faculty member',
            $actor,
            [
                'course_code' => $workspace->course_code,
                'program' => $workspace->program_key,
                'note' => $note,
            ],
            resourceType: 'syllabus_workspace',
            resourceRef: (string) $workspace->id,
        );

        return $workspace->refresh();
    }

    /**
     * Withdraw an approved syllabus from the public catalogue. The version, its
     * files and its history stay untouched.
     *
     * @param  array{issuer: string, subject: string, role_key: string}  $actor
     */
    public function withdraw(SyllabusWorkspace $workspace, array $actor): SyllabusWorkspace
    {
        if (! $workspace->isPublished()) {
            throw new \RuntimeException('This syllabus is not in the public catalogue.');
        }

        $workspace->update(['withdrawn_at' => now()]);

        AuditService::record(
            'SYLLABUS_WITHDRAWN',
            'Withdraw a published syllabus from the public catalogue',
            $actor,
            [
                'course_code' => $workspace->course_code,
                'program' => $workspace->program_key,
            ],
            resourceType: 'syllabus_workspace',
            resourceRef: (string) $workspace->id,
        );

        return $workspace->refresh();
    }

    /**
     * @param  array{issuer: string, subject: string, role_key: string}  $actor
     */
    public function restoreToCatalogue(SyllabusWorkspace $workspace, array $actor): SyllabusWorkspace
    {
        if ($workspace->published_at === null) {
            throw new \RuntimeException('This syllabus was never published.');
        }

        $workspace->update(['withdrawn_at' => null]);

        AuditService::record(
            'SYLLABUS_REPUBLISHED',
            'Restore a withdrawn syllabus to the public catalogue',
            $actor,
            [
                'course_code' => $workspace->course_code,
                'program' => $workspace->program_key,
            ],
            resourceType: 'syllabus_workspace',
            resourceRef: (string) $workspace->id,
        );

        return $workspace->refresh();
    }

    private function assertSubmitted(SyllabusWorkspace $workspace): void
    {
        if ($workspace->status !== SyllabusWorkspace::STATUS_SUBMITTED) {
            throw new \RuntimeException('Only a syllabus that is waiting for review can be decided.');
        }

        if ($workspace->kind !== SyllabusWorkspace::KIND_FACULTY) {
            throw new \RuntimeException('Only a faculty syllabus can be reviewed.');
        }
    }
}
