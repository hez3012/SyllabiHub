<?php

namespace App\Support\Handoff;

use App\Models\DocumentArtifact;
use App\Models\HandoffAttempt;
use App\Models\SyllabusRevision;
use App\Models\Workspace;
use App\Support\Documents\ReadinessChecker;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Syllabus submission handoff.
 *
 * FRRS has no authorised submission-receipt endpoint in the inspected local
 * checkout (only token and introspection exist). SyllabiHub therefore records
 * its own attempt and refuses to claim receipt when no endpoint is configured.
 * A configured endpoint must return an explicit receipt reference before the
 * attempt can be marked `received`; no local success is ever invented.
 */
final class HandoffService
{
    /**
     * @return array{passed:bool, issues:array<int,string>, duplicate:?HandoffAttempt}
     */
    public function preflight(Workspace $workspace, ?SyllabusRevision $revision, ?DocumentArtifact $docx): array
    {
        $readiness = ReadinessChecker::check($workspace, $revision, $docx);
        $duplicate = null;

        if ($revision !== null) {
            $duplicate = HandoffAttempt::query()
                ->where('syllabus_document_id', $workspace->document?->id)
                ->where('syllabus_revision_id', $revision->id)
                ->whereIn('status', [
                    HandoffAttempt::STATUS_ATTEMPTED,
                    HandoffAttempt::STATUS_PENDING_RECEIPT,
                    HandoffAttempt::STATUS_RECEIVED,
                ])
                ->latest('id')
                ->first();
        }

        $issues = $readiness['issues'];

        if ($duplicate !== null) {
            $issues[] = 'This exact revision already has a handoff attempt. Duplicate submission is prevented.';
        }

        return [
            'passed' => $readiness['passed'] && $duplicate === null,
            'issues' => $issues,
            'duplicate' => $duplicate,
        ];
    }

    /**
     * Record and, when configured, transmit one handoff attempt.
     */
    public function attempt(
        Workspace $workspace,
        SyllabusRevision $revision,
        DocumentArtifact $docx,
        string $confirmedBySubject
    ): HandoffAttempt {
        $correlationId = (string) Str::uuid();
        $endpoint = (string) config('services.frrs.submission_endpoint', '');

        $attempt = new HandoffAttempt([
            'syllabus_document_id' => $workspace->document->id,
            'syllabus_revision_id' => $revision->id,
            'document_artifact_id' => $docx->id,
            'correlation_id' => $correlationId,
            'confirmed_by_subject' => $confirmedBySubject,
            'confirmed_at' => now(),
        ]);

        if ($endpoint === '') {
            $attempt->fill([
                'status' => HandoffAttempt::STATUS_BLOCKED,
                'message' => 'No authorised FRRS submission-receipt endpoint is configured. '
                    .'The attempt was recorded locally; FRRS receipt cannot be verified.',
            ])->save();

            return $attempt;
        }

        $attempt->status = HandoffAttempt::STATUS_ATTEMPTED;
        $attempt->attempted_at = now();
        $attempt->save();

        try {
            $request = Http::withBasicAuth(
                (string) config('services.frrs.client_id'),
                (string) config('services.frrs.client_secret')
            )->timeout((int) config('services.frrs.timeout', 10))
                ->acceptJson();

            $file = Storage::disk('local')->exists((string) $docx->storage_path)
                ? Storage::disk('local')->get((string) $docx->storage_path)
                : null;

            $response = $request->post($endpoint, array_filter([
                'correlation_id' => $correlationId,
                'course_code' => $workspace->course_code,
                'course_title' => $workspace->course_title,
                'academic_term' => $workspace->academic_term,
                'revision_hash' => $revision->content_hash,
                'docx_base64' => $file === null ? null : base64_encode($file),
            ]));

            if (! $response->successful()) {
                $attempt->fill([
                    'status' => HandoffAttempt::STATUS_FAILED,
                    'message' => 'FRRS rejected the handoff transport with HTTP '.$response->status().'.',
                ])->save();

                return $attempt;
            }

            $receipt = trim((string) ($response->json('receipt_reference') ?? ''));

            if ($receipt === '') {
                $attempt->fill([
                    'status' => HandoffAttempt::STATUS_PENDING_RECEIPT,
                    'message' => 'FRRS accepted the transport but returned no receipt reference. '
                        .'Receipt remains unconfirmed until FRRS provides it.',
                ])->save();

                return $attempt;
            }

            $attempt->fill([
                'status' => HandoffAttempt::STATUS_RECEIVED,
                'receipt_reference' => $receipt,
                'message' => 'FRRS returned a receipt reference. Official review and approval remain FRRS decisions.',
            ])->save();
        } catch (\Throwable $exception) {
            $attempt->fill([
                'status' => HandoffAttempt::STATUS_FAILED,
                'message' => 'The FRRS handoff could not be completed. The revision and DOCX were retained.',
            ])->save();
        }

        return $attempt;
    }
}
