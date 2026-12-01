<?php

namespace App\Support\Syllabus;

use App\Models\SyllabusWorkspace;
use App\Support\Audit\AuditService;
use Illuminate\Support\Facades\DB;

/**
 * The Director decision on a submitted syllabus (DEC-165).
 */
final class SyllabusReviewService
{
    /**
     * Approve a submission. When published it becomes the official syllabus for
     * the course and program; the previous official steps down to archived but
     * stays publicly visible because its `published_at` is kept.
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

        return DB::transaction(function () use ($workspace, $actor, $publish, $note): SyllabusWorkspace {
            if ($publish) {
                SyllabusWorkspace::query()
                    ->where('course_code', $workspace->course_code)
                    ->where('program_key', $workspace->program_key)
                    ->where('official_slot', SyllabusWorkspace::OFFICIAL_SLOT)
                    ->whereKeyNot($workspace->id)
                    ->update([
                        'official_slot' => null,
                        'status' => SyllabusWorkspace::STATUS_ARCHIVED,
                    ]);
            }

            $workspace->update([
                'status' => SyllabusWorkspace::STATUS_APPROVED,
                'official_slot' => $publish ? SyllabusWorkspace::OFFICIAL_SLOT : null,
                'published_at' => $publish ? now() : null,
                'withdrawn_at' => null,
                'reviewed_at' => now(),
                'reviewed_by_subject' => (string) $actor['subject'],
                'review_note' => $note,
            ]);

            AuditService::record(
                $publish ? 'SYLLABUS_APPROVED_AND_PUBLISHED' : 'SYLLABUS_APPROVED_PRIVATE',
                $publish
                    ? 'Approve a submitted syllabus and publish it'
                    : 'Approve a submitted syllabus but keep it private',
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
     * Publish or unpublish an approved syllabus (DEC-180). The Director can flip
     * this any time after the decision, without re-approving.
     *
     * @param  array{issuer: string, subject: string, role_key: string}  $actor
     */
    public function setPublication(
        SyllabusWorkspace $workspace,
        array $actor,
        bool $publish,
    ): SyllabusWorkspace {
        if (! in_array($workspace->status, [
            SyllabusWorkspace::STATUS_APPROVED,
            SyllabusWorkspace::STATUS_ARCHIVED,
        ], true)) {
            throw new \RuntimeException('Only an approved syllabus can be published or unpublished.');
        }

        if ($publish && $workspace->submitted_pdf_path === null) {
            throw new \RuntimeException('This syllabus has no stored PDF, so it cannot be published.');
        }

        $workspace->update([
            'published_at' => $publish ? ($workspace->published_at ?? now()) : null,
            'withdrawn_at' => null,
        ]);

        AuditService::record(
            $publish ? 'SYLLABUS_PUBLISHED' : 'SYLLABUS_UNPUBLISHED',
            $publish
                ? 'Publish an approved syllabus to the public catalogue'
                : 'Remove an approved syllabus from the public catalogue',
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
