<?php

namespace App\Support\Syllabus;

use App\Models\SyllabusPush;
use App\Models\SyllabusWorkspace;
use App\Support\Audit\AuditService;
use App\Support\Frrs\FrrsClient;

/**
 * Detects pushed FRRS drafts that were deleted there and returns their workspace
 * to Draft (DEC-169).
 */
final class SyllabusPushReconciler
{
    public function __construct(private readonly FrrsClient $frrs) {}

    /**
     * @param  array{issuer: string, subject: string, role_key: string}  $actor
     * @param  list<int>|null  $workspaceIds  Limit the check to these workspaces.
     * @return list<SyllabusPush>
     */
    public function reconcile(array $actor, ?array $workspaceIds = null): array
    {
        try {
            $catalogue = $this->frrs->courseCatalogue();
        } catch (\Throwable) {
            return [];
        }

        if (! array_key_exists('syllabi', $catalogue)) {
            return [];
        }

        $liveIds = array_map(
            static fn (array $syllabus): int => (int) ($syllabus['id'] ?? 0),
            array_filter($catalogue['syllabi'], 'is_array'),
        );

        // A workspace stays locked while its course and program still has at
        // least one available upload in FRRS.
        $pairsWithFiles = [];

        foreach ($catalogue['syllabi'] as $syllabus) {
            if (! is_array($syllabus) || ($syllabus['file_available'] ?? false) !== true) {
                continue;
            }

            $pairsWithFiles[$syllabus['course_id'].'|'.($syllabus['program_id'] ?? 'null')] = true;
        }

        $query = SyllabusPush::query()
            ->where('status', SyllabusPush::STATUS_SUCCEEDED)
            ->whereNotNull('frrs_syllabus_id')
            ->with('workspace');

        if ($workspaceIds !== null) {
            $query->whereIn('workspace_id', $workspaceIds);
        }

        $removed = [];

        foreach ($query->get() as $push) {
            $workspace = $push->workspace;

            $courseId = $workspace?->frrs_course_id;
            $programId = $workspace?->frrs_program_id;

            // Still uploaded for this course and program? Keep it locked.
            if ($courseId && $programId !== null
                && isset($pairsWithFiles[$courseId.'|'.$programId])) {
                continue;
            }

            if (! $courseId && in_array((int) $push->frrs_syllabus_id, $liveIds, true)) {
                continue;
            }

            $push->update(['status' => SyllabusPush::STATUS_REMOVED]);
            $removed[] = $push;

            if ($workspace !== null && $workspace->status === SyllabusWorkspace::STATUS_SENT) {
                $workspace->update(['status' => SyllabusWorkspace::STATUS_DRAFT]);

                AuditService::record(
                    'SYLLABUS_PUSH_REMOVED_IN_FRRS',
                    'No upload remains in FRRS; workspace returned to draft',
                    $actor,
                    ['workspace' => $workspace->title],
                    resourceType: 'syllabus_workspace',
                    resourceRef: (string) $workspace->id,
                );
            }
        }

        return $removed;
    }
}
