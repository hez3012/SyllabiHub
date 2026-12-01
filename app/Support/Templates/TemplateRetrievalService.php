<?php

namespace App\Support\Templates;

use App\Models\SyllabusPush;
use App\Models\SyllabusWorkspace;
use App\Models\TemplatePackage;
use App\Models\TemplatePackageTransition;
use App\Support\Audit\AuditService;
use App\Support\Frrs\FrrsClient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Retrieves FRRS course master templates into versioned SyllabiHub snapshots.
 *
 * FRRS stays authoritative for the source template. SyllabiHub only stores a
 * private copy plus its own readiness lifecycle (BR-067, DEC-099, DEC-142).
 *
 * A sync also reconciles removals: when FRRS no longer holds an available
 * source for a course and program, the stored snapshot is marked as removed
 * and loses any official marker (DEC-143).
 */
final class TemplateRetrievalService
{
    public const DISK = 'local';

    public const MAX_BYTES = 104_857_600; // 100 MB, DEC-087

    public function __construct(private readonly FrrsClient $frrs) {}

    /**
     * @param  array{issuer: string, subject: string, role_key: string}  $actor
     * @return array{
     *     created: int,
     *     unchanged: int,
     *     unsupported: int,
     *     missing: int,
     *     removed: int,
     *     failed: int,
     *     unresolved: int,
     *     errors: list<string>,
     *     rows: list<array{course_code: string, program: string, outcome: string, message: string}>
     * }
     */
    public function sync(array $actor): array
    {
        $summary = [
            'created' => 0,
            'unchanged' => 0,
            'restored' => 0,
            'unsupported' => 0,
            'missing' => 0,
            'removed' => 0,
            'push_removed' => 0,
            'failed' => 0,
            'unresolved' => 0,
            'errors' => [],
            'rows' => [],
        ];

        /** @var array<string, bool> $live */
        $live = [];

        $catalogue = $this->frrs->courseCatalogue();

        foreach ($catalogue['data'] ?? [] as $source) {
            if (! is_array($source)) {
                continue;
            }
            $this->recordLiveSource($source, $live);

            try {
                $this->retrieve($source, $actor, $summary);
            } catch (\Throwable $exception) {
                $summary['failed']++;
                $summary['errors'][] = sprintf(
                    '%s: %s',
                    (string) ($source['course_code'] ?? 'unknown course'),
                    $exception->getMessage()
                );
                $summary['rows'][] = [
                    'course_code' => (string) ($source['course_code'] ?? 'Unknown course'),
                    'program' => $this->programLabel($source),
                    'outcome' => 'failed',
                    'message' => $exception->getMessage(),
                ];
            }
        }

        $summary['removed'] = $this->reconcileRemovedSources($actor, $live, $summary['rows']);
        $summary['push_removed'] = array_key_exists('syllabi', $catalogue)
            ? $this->reconcilePushes($catalogue['syllabi'], $actor, $summary['rows'])
            : 0;

        AuditService::record(
            'TEMPLATE_SYNC_COMPLETED',
            'Retrieved FRRS course templates',
            $actor,
            [
                'created' => $summary['created'],
                'unchanged' => $summary['unchanged'],
                'restored' => $summary['restored'],
                'unsupported' => $summary['unsupported'],
                'missing' => $summary['missing'],
                'removed' => $summary['removed'],
                'push_removed' => $summary['push_removed'],
                'failed' => $summary['failed'],
                'unresolved' => $summary['unresolved'],
            ],
            $summary['failed'] > 0 ? 'partial' : 'success',
            resourceType: 'template_package',
        );

        return $summary;
    }

    /**
     * Marks every stored snapshot whose course and program no longer has an
     * available source in FRRS.
     *
     * @param  array{issuer: string, subject: string, role_key: string}  $actor
     * @param  array<string, bool>  $live
     * @param  list<array{course_code: string, program: string, outcome: string, message: string}>  $rows
     */
    private function reconcileRemovedSources(array $actor, array $live, array &$rows): int
    {
        $removed = 0;
        $reported = [];

        $packages = TemplatePackage::query()
            ->whereNull('source_removed_at')
            ->where('readiness_status', '!=', TemplatePackage::STATUS_RETIRED)
            ->get();

        foreach ($packages as $package) {
            $key = $package->course_code.'|'.$package->program_key;

            if (($live[$key] ?? false) === true) {
                continue;
            }

            $wasOfficial = $package->isOfficial();

            DB::transaction(function () use ($package, $actor, $wasOfficial): void {
                $package->update([
                    'official_slot' => null,
                    'official_since' => null,
                    'source_removed_at' => now(),
                ]);

                TemplatePackageTransition::create([
                    'template_package_id' => $package->id,
                    'from_status' => $package->readiness_status,
                    'to_status' => $package->readiness_status,
                    'actor_issuer' => $actor['issuer'],
                    'actor_subject' => $actor['subject'],
                    'actor_role' => $actor['role_key'],
                    'note' => $wasOfficial
                        ? 'Source removed in FRRS. The official marker was cleared.'
                        : 'Source removed in FRRS.',
                ]);
            });

            $removed++;

            if (! isset($reported[$key])) {
                $reported[$key] = true;
                $rows[] = [
                    'course_code' => $package->course_code,
                    'program' => $package->programLabel(),
                    'outcome' => 'removed',
                    'message' => 'No available source in FRRS anymore. Removed from the active lists.',
                ];
            }

            AuditService::record(
                'TEMPLATE_SOURCE_REMOVED',
                'Mark template package as removed at source',
                $actor,
                [
                    'course_code' => $package->course_code,
                    'program' => $package->program_key,
                    'was_official' => $wasOfficial,
                ],
                resourceType: 'template_package',
                resourceRef: (string) $package->id,
            );
        }

        return $removed;
    }

    /**
     * @param  array<string, mixed>  $source
     * @param  array<string, bool>  $live
     */
    private function recordLiveSource(array $source, array &$live): void
    {
        $courseCode = trim((string) ($source['course_code'] ?? ''));

        if ($courseCode === '') {
            return;
        }

        $available = ($source['file_available'] ?? true) !== false;

        $programs = array_values(array_filter(
            (array) ($source['programs'] ?? []),
            static fn ($program): bool => is_array($program)
        ));

        if ($programs === []) {
            $key = $courseCode.'|'.TemplatePackage::PROGRAM_UNRESOLVED;
            $live[$key] = ($live[$key] ?? false) || $available;

            return;
        }

        foreach ($programs as $program) {
            $programCode = trim((string) ($program['program_code'] ?? ''));
            $key = $courseCode.'|'.($programCode !== '' ? $programCode : TemplatePackage::PROGRAM_UNRESOLVED);
            $live[$key] = ($live[$key] ?? false) || $available;
        }
    }

    /**
     * When a pushed FRRS draft no longer exists, the workspace returns to Draft.
     *
     * @param  list<array<string, mixed>>  $syllabi
     * @param  array{issuer: string, subject: string, role_key: string}  $actor
     * @param  list<array{course_code: string, program: string, outcome: string, message: string}>  $rows
     */
    private function reconcilePushes(array $syllabi, array $actor, array &$rows): int
    {
        $liveIds = array_map(
            static fn (array $syllabus): int => (int) ($syllabus['id'] ?? 0),
            array_filter($syllabi, 'is_array'),
        );

        $removed = 0;

        $pushes = SyllabusPush::query()
            ->where('status', SyllabusPush::STATUS_SUCCEEDED)
            ->whereNotNull('frrs_syllabus_id')
            ->with('workspace')
            ->get();

        foreach ($pushes as $push) {
            if (in_array((int) $push->frrs_syllabus_id, $liveIds, true)) {
                continue;
            }

            $push->update(['status' => SyllabusPush::STATUS_REMOVED]);
            $removed++;

            $workspace = $push->workspace;

            if ($workspace !== null && $workspace->status === SyllabusWorkspace::STATUS_SENT) {
                $workspace->update(['status' => SyllabusWorkspace::STATUS_DRAFT]);

                AuditService::record(
                    'SYLLABUS_PUSH_REMOVED_IN_FRRS',
                    'FRRS draft deleted; workspace returned to draft',
                    $actor,
                    ['workspace' => $workspace->title],
                    resourceType: 'syllabus_workspace',
                    resourceRef: (string) $workspace->id,
                );
            }

            $rows[] = [
                'course_code' => (string) ($push->course_code ?? 'FRRS'),
                'program' => (string) ($push->program_key ?? '—'),
                'outcome' => 'removed',
                'message' => 'The FRRS draft was deleted there; the workspace returned to Draft.',
            ];
        }

        return $removed;
    }

    /**
     * @param  array<string, mixed>  $source
     * @param  array{issuer: string, subject: string, role_key: string}  $actor
     * @param  array<string, mixed>  $summary
     */
    private function retrieve(array $source, array $actor, array &$summary): void
    {
        $courseId = (int) ($source['course_id'] ?? 0);
        $courseCode = trim((string) ($source['course_code'] ?? ''));

        if ($courseId <= 0 || $courseCode === '') {
            throw new \RuntimeException('FRRS returned a course without id or code.');
        }

        $draftCount = (int) ($source['draft_count'] ?? 0);

        if ($draftCount > 0) {
            $summary['rows'][] = [
                'course_code' => $courseCode,
                'program' => 'All programs',
                'outcome' => 'draft',
                'message' => $draftCount.' draft '.($draftCount === 1 ? 'file was' : 'files were')
                    .' skipped — only Finalized files are used as templates.',
            ];
        }

        if (($source['file_available'] ?? true) === false) {
            $summary['missing']++;
            $summary['rows'][] = [
                'course_code' => $courseCode,
                'program' => $this->programLabel($source),
                'outcome' => 'missing',
                'message' => 'FRRS has a record, but the file is not on the FRRS disk.',
            ];

            return;
        }

        $sourceKind = (string) ($source['source'] ?? TemplatePackage::SOURCE_COURSE_LEVEL);
        $sourceSyllabusId = (int) ($source['syllabus_id'] ?? 0);

        $bytes = $this->frrs->courseTemplateFile(
            $courseId,
            $sourceSyllabusId > 0 ? $sourceSyllabusId : null,
        );

        if ($bytes === '') {
            throw new \RuntimeException('FRRS returned an empty template file.');
        }

        if (strlen($bytes) > self::MAX_BYTES) {
            throw new \RuntimeException('Template exceeds the 100 MB limit.');
        }

        $fileName = (string) ($source['file_name'] ?? '');
        $extension = strtolower((string) ($source['file_extension'] ?? ''));

        if ($extension === '') {
            $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        }

        if ($fileName === '') {
            $fileName = Str::slug($courseCode).'.'.$extension;
        }

        $checksum = hash('sha256', $bytes);
        $storedPath = $this->store($courseCode, $courseId, $checksum, $extension, $bytes);
        $isDocx = $extension === 'docx';

        $programs = array_values(array_filter(
            (array) ($source['programs'] ?? []),
            static fn ($program): bool => is_array($program)
        ));

        if ($programs === []) {
            $programs = [['program_id' => null, 'program_code' => null, 'program_title' => null]];
        }

        foreach ($programs as $program) {
            $programCode = trim((string) ($program['program_code'] ?? ''));
            $programKey = $programCode !== '' ? $programCode : TemplatePackage::PROGRAM_UNRESOLVED;

            $existing = TemplatePackage::query()
                ->forPair($courseCode, $programKey)
                ->where('checksum_sha256', $checksum)
                ->first();

            if ($existing !== null && $existing->source_removed_at === null) {
                $summary['unchanged']++;
                $summary['rows'][] = [
                    'course_code' => $courseCode,
                    'program' => $programCode !== '' ? $programCode : 'Program unresolved',
                    'outcome' => 'unchanged',
                    'message' => 'Already stored and up to date.',
                ];

                continue;
            }

            if ($existing !== null) {
                $existing->update(['source_removed_at' => null]);

                TemplatePackageTransition::create([
                    'template_package_id' => $existing->id,
                    'from_status' => $existing->readiness_status,
                    'to_status' => $existing->readiness_status,
                    'actor_issuer' => $actor['issuer'],
                    'actor_subject' => $actor['subject'],
                    'actor_role' => $actor['role_key'],
                    'note' => 'Source available in FRRS again. Restored to the active lists.',
                ]);

                $summary['restored']++;
                $summary['rows'][] = [
                    'course_code' => $courseCode,
                    'program' => $programCode !== '' ? $programCode : 'Program unresolved',
                    'outcome' => 'restored',
                    'message' => 'The FRRS source is available again. Restored to the active lists.',
                ];

                continue;
            }

            $status = $isDocx ? TemplatePackage::STATUS_RETRIEVED : TemplatePackage::STATUS_UNSUPPORTED_FORMAT;
            $blockedReason = match (true) {
                ! $isDocx => TemplatePackage::BLOCKED_NOT_DOCX,
                $programKey === TemplatePackage::PROGRAM_UNRESOLVED => TemplatePackage::BLOCKED_NO_PROGRAM,
                default => null,
            };

            $package = TemplatePackage::create([
                'source_course_id' => $courseId,
                'course_code' => $courseCode,
                'course_subject' => (string) ($source['course_subject'] ?? ''),
                'source_program_id' => $program['program_id'] ?? null,
                'program_code' => $programCode !== '' ? $programCode : null,
                'program_title' => $program['program_title'] ?? null,
                'program_key' => $programKey,
                'source_kind' => $sourceKind,
                'source_syllabus_id' => $sourceSyllabusId > 0 ? $sourceSyllabusId : null,
                'file_name' => $fileName,
                'file_extension' => $extension,
                'stored_path' => $storedPath,
                'checksum_sha256' => $checksum,
                'byte_size' => strlen($bytes),
                'readiness_status' => $status,
                'blocked_reason' => $blockedReason,
                'source_updated_at' => $source['updated_at'] ?? null,
                'retrieved_at' => now(),
                'retrieved_by_issuer' => $actor['issuer'],
                'retrieved_by_subject' => $actor['subject'],
                'retrieved_by_role' => $actor['role_key'],
            ]);

            TemplatePackageTransition::create([
                'template_package_id' => $package->id,
                'from_status' => null,
                'to_status' => $status,
                'actor_issuer' => $actor['issuer'],
                'actor_subject' => $actor['subject'],
                'actor_role' => $actor['role_key'],
                'note' => $isDocx ? 'Retrieved from FRRS.' : 'Retrieved from FRRS: DOCX required.',
            ]);

            $summary['created']++;

            if (! $isDocx) {
                $summary['unsupported']++;
                $summary['rows'][] = [
                    'course_code' => $courseCode,
                    'program' => $programCode !== '' ? $programCode : 'Program unresolved',
                    'outcome' => 'unsupported',
                    'message' => 'Stored, but only .docx can be prepared. Upload a .docx in FRRS.',
                ];
            } elseif ($blockedReason === TemplatePackage::BLOCKED_NO_PROGRAM) {
                $summary['unresolved']++;
                $summary['rows'][] = [
                    'course_code' => $courseCode,
                    'program' => 'Program unresolved',
                    'outcome' => 'unresolved',
                    'message' => 'The course has no program mapping in FRRS.',
                ];
            } else {
                $summary['rows'][] = [
                    'course_code' => $courseCode,
                    'program' => $programCode,
                    'outcome' => 'created',
                    'message' => 'New snapshot stored.',
                ];
            }

            AuditService::record(
                'TEMPLATE_RETRIEVED',
                'Retrieved template package snapshot',
                $actor,
                [
                    'course_code' => $courseCode,
                    'program' => $programKey,
                    'extension' => $extension,
                    'status' => $status,
                ],
                resourceType: 'template_package',
                resourceRef: (string) $package->id,
            );
        }
    }

    /**
     * @param  array<string, mixed>  $source
     */
    private function programLabel(array $source): string
    {
        $programs = array_values(array_filter(
            (array) ($source['programs'] ?? []),
            static fn ($program): bool => is_array($program)
        ));

        if ($programs === []) {
            return 'Program unresolved';
        }

        $codes = [];

        foreach ($programs as $program) {
            $code = trim((string) ($program['program_code'] ?? ''));
            $codes[] = $code !== '' ? $code : 'Program unresolved';
        }

        return implode(', ', array_unique($codes));
    }

    private function store(string $courseCode, int $courseId, string $checksum, string $extension, string $bytes): string
    {
        $folder = Str::slug($courseCode, '-');

        if ($folder === '') {
            $folder = 'course-'.$courseId;
        }

        $path = sprintf('templates/%s/%s.%s', $folder, $checksum, $extension);

        if (! Storage::disk(self::DISK)->exists($path)) {
            Storage::disk(self::DISK)->put($path, $bytes);
        }

        return $path;
    }
}
