<?php

namespace App\Support\Syllabus;

use App\Models\SyllabusPreset;
use App\Models\SyllabusWorkspace;
use App\Models\SyllabusWorkspaceRevision;
use App\Support\Audit\AuditService;
use App\Support\Documents\PupSyllabusTemplate;
use Illuminate\Support\Facades\DB;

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
                'Restored from '.$revision->label().'.',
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
