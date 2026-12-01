<?php

namespace App\Support\Templates;

use App\Models\TemplatePackage;
use App\Models\TemplatePackageTransition;
use App\Support\Audit\AuditService;
use App\Support\Frrs\FrrsClient;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Retrieves FRRS course master templates into versioned SyllabiHub snapshots.
 *
 * FRRS stays authoritative for the source template. SyllabiHub only stores a
 * private copy plus its own readiness lifecycle (BR-067, DEC-099, DEC-141).
 */
final class TemplateRetrievalService
{
    public const DISK = 'local';

    public const MAX_BYTES = 104_857_600; // 100 MB, DEC-087

    public function __construct(private readonly FrrsClient $frrs) {}

    /**
     * @param  array{issuer: string, subject: string, role_key: string}  $actor
     * @return array{created: int, unchanged: int, unsupported: int, missing: int, failed: int, unresolved: int, errors: list<string>}
     */
    public function sync(array $actor): array
    {
        $summary = [
            'created' => 0,
            'unchanged' => 0,
            'unsupported' => 0,
            'missing' => 0,
            'failed' => 0,
            'unresolved' => 0,
            'errors' => [],
        ];

        foreach ($this->frrs->courseTemplates() as $source) {
            try {
                $this->retrieve($source, $actor, $summary);
            } catch (\Throwable $exception) {
                $summary['failed']++;
                $summary['errors'][] = sprintf(
                    '%s: %s',
                    (string) ($source['course_code'] ?? 'unknown course'),
                    $exception->getMessage()
                );
            }
        }

        AuditService::record(
            'TEMPLATE_SYNC_COMPLETED',
            'Retrieved FRRS course templates',
            $actor,
            [
                'created' => $summary['created'],
                'unchanged' => $summary['unchanged'],
                'unsupported' => $summary['unsupported'],
                'missing' => $summary['missing'],
                'failed' => $summary['failed'],
                'unresolved' => $summary['unresolved'],
            ],
            $summary['failed'] > 0 ? 'partial' : 'success',
            resourceType: 'template_package',
        );

        return $summary;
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

        if (($source['file_available'] ?? true) === false) {
            $summary['missing']++;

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

            $alreadyStored = TemplatePackage::query()
                ->forPair($courseCode, $programKey)
                ->where('checksum_sha256', $checksum)
                ->exists();

            if ($alreadyStored) {
                $summary['unchanged']++;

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
            } elseif ($blockedReason === TemplatePackage::BLOCKED_NO_PROGRAM) {
                $summary['unresolved']++;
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
