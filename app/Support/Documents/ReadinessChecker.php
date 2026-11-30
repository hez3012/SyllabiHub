<?php

namespace App\Support\Documents;

use App\Models\DocumentArtifact;
use App\Models\SyllabusRevision;
use App\Models\TemplatePackage;
use App\Models\Workspace;

/**
 * Deterministic SyllabiHub readiness checks.
 *
 * These are internal completeness checks, never FRRS official validation.
 */
final class ReadinessChecker
{
    /**
     * @return array{passed:bool, issues:array<int,string>}
     */
    public static function check(
        Workspace $workspace,
        ?SyllabusRevision $revision,
        ?DocumentArtifact $docx
    ): array {
        $issues = [];

        if ($revision === null) {
            $issues[] = 'No saved revision exists yet. Use Save Now to create the first revision.';
        }

        $content = trim((string) ($revision?->content_html ?? ''));

        if ($revision !== null && $content === '') {
            $issues[] = 'The saved revision is empty.';
        }

        if ($content !== '' && ! preg_match('/<h[1-4][^>]*>/i', $content)) {
            $issues[] = 'Add at least one section heading (H1-H4) so the syllabus structure is identifiable.';
        }

        if (preg_match('/\{\{[^}]+\}\}/', $content) === 1) {
            $issues[] = 'Resolve unresolved template placeholders such as {{field}} before handoff.';
        }

        $package = $workspace->templatePackage;

        if ($package === null) {
            $issues[] = 'No SyllabiHub template package is linked to this workspace.';
        } elseif ($package->status !== TemplatePackage::STATUS_READY) {
            $issues[] = 'The linked template package is not in Ready for Faculty Use state.';
        }

        if ($docx === null || ! $docx->isAvailable()) {
            $issues[] = 'A successfully generated and stored DOCX is required before handoff.';
        }

        if ($workspace->isArchived()) {
            $issues[] = 'An archived workspace cannot be submitted.';
        }

        return ['passed' => $issues === [], 'issues' => $issues];
    }
}
