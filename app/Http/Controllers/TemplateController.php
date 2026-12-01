<?php

namespace App\Http\Controllers;

use App\Models\TemplatePackage;
use App\Models\TemplatePackageTransition;
use App\Support\Audit\AuditService;
use App\Support\Http\ActorContext;
use App\Support\Rbac\PermissionEvaluator;
use App\Support\Templates\TemplateRetrievalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin surface for versioned FRRS course templates (Phase 5).
 */
final class TemplateController extends Controller
{
    public function __construct(
        private readonly TemplateRetrievalService $retrieval,
        private readonly PermissionEvaluator $permissions,
    ) {}

    public function index(Request $request): View
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);

        // Defence in depth: the route is also gated by `frrs.permission`.
        abort_unless(
            $this->permissions->allows($actor, 'templates.readiness.manage'),
            403,
            'This action is not authorized.'
        );

        $packages = TemplatePackage::query()
            ->withCount('transitions')
            ->orderBy('course_code')
            ->orderByDesc('retrieved_at')
            ->get();

        $active = $packages->whereNull('source_removed_at')->values();

        $groups = $active
            ->groupBy(fn (TemplatePackage $package): string => $package->course_code.'|'.$package->program_key)
            ->map(function ($group): array {
                $official = $group->firstWhere('official_slot', TemplatePackage::OFFICIAL_SLOT);
                $rest = $group
                    ->reject(fn (TemplatePackage $package): bool => $official !== null && $package->is($official))
                    ->sortByDesc('retrieved_at')
                    ->values();

                $primary = $official ?? $rest->first();

                $searchable = array_filter(array_merge(
                    [
                        $primary->course_code,
                        $primary->course_subject,
                        $primary->program_code,
                        $primary->program_title,
                    ],
                    $group->pluck('file_name')->all(),
                ));

                return [
                    'primary' => $primary,
                    'others' => $official !== null ? $rest : $rest->slice(1)->values(),
                    'hasOfficial' => $official !== null,
                    'search' => mb_strtolower(implode(' ', $searchable)),
                ];
            })
            ->values();

        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'program' => (string) $request->query('program', ''),
            'status' => (string) $request->query('status', ''),
            'sort' => (string) $request->query('sort', 'course_asc'),
        ];

        $totalGroups = $groups->count();
        $groups = $this->filterGroups($groups, $filters);
        $groups = $this->sortGroups($groups, $filters['sort']);

        return view('templates.index', [
            'actor' => $actor,
            'groups' => $groups,
            'groupSearches' => $groups->pluck('search')->values()->all(),
            'totalGroups' => $totalGroups,
            'filters' => $filters,
            'programOptions' => $active
                ->map(fn (TemplatePackage $package): array => [
                    'value' => $package->program_key,
                    'label' => $package->programLabel(),
                ])
                ->unique('value')
                ->sortBy('label')
                ->values(),
            'sortOptions' => [
                'course_asc' => 'Course (A–Z)',
                'course_desc' => 'Course (Z–A)',
                'uploaded_desc' => 'Uploaded (newest first)',
                'uploaded_asc' => 'Uploaded (oldest first)',
            ],
            'officialCount' => $active->where('official_slot', TemplatePackage::OFFICIAL_SLOT)->count(),
            'removed' => $packages->whereNotNull('source_removed_at')->values(),
            'retrievalReport' => (array) session('retrieval_report', []),
            'retrievalSummary' => (array) session('retrieval_summary', []),
            'openRetrievalModal' => (bool) session('retrieval_open', false),
            'canSync' => $this->permissions->allows($actor, 'templates.mapping.manage'),
            'canManageReadiness' => $this->permissions->allows($actor, 'templates.readiness.manage'),
            'canPublish' => $this->permissions->allows($actor, 'template.package.publish'),
            'canRetire' => $this->permissions->allows($actor, 'template.package.retire'),
            'canDelete' => $this->permissions->allows($actor, 'template.package.delete'),
            'canSetOfficial' => $this->permissions->allows($actor, 'templates.mapping.manage'),
        ]);
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $groups
     * @param  array{q: string, program: string, status: string, sort: string}  $filters
     * @return Collection<int, array<string, mixed>>
     */
    private function filterGroups($groups, array $filters)
    {
        $needle = mb_strtolower($filters['q']);

        return $groups
            ->filter(function (array $group) use ($needle, $filters): bool {
                $primary = $group['primary'];

                if ($filters['program'] !== '' && $primary->program_key !== $filters['program']) {
                    return false;
                }

                if ($filters['status'] !== '' && $primary->readiness_status !== $filters['status']) {
                    return false;
                }

                if ($needle === '') {
                    return true;
                }

                $haystack = [
                    $primary->course_code,
                    $primary->course_subject,
                    $primary->program_code,
                    $primary->program_title,
                ];

                foreach (collect([$primary])->merge($group['others']) as $package) {
                    $haystack[] = $package->file_name;
                }

                return str_contains(mb_strtolower(implode(' ', array_filter($haystack))), $needle);
            })
            ->values();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $groups
     * @return Collection<int, array<string, mixed>>
     */
    private function sortGroups($groups, string $sort)
    {
        return match ($sort) {
            'course_desc' => $groups->sortByDesc(fn (array $group): string => $group['primary']->course_code)->values(),
            'uploaded_desc' => $groups->sortByDesc(fn (array $group): int => $group['primary']->source_updated_at?->timestamp ?? 0)->values(),
            'uploaded_asc' => $groups->sortBy(fn (array $group): int => $group['primary']->source_updated_at?->timestamp ?? PHP_INT_MAX)->values(),
            default => $groups->sortBy(fn (array $group): string => $group['primary']->course_code)->values(),
        };
    }

    public function sync(Request $request): RedirectResponse
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);

        if (! $this->permissions->allows($actor, 'template.package.create')) {
            abort(403, 'This action is not authorized.');
        }

        try {
            $summary = $this->retrieval->sync($actor);
        } catch (\Throwable $exception) {
            AuditService::record(
                'TEMPLATE_SYNC_FAILED',
                'Retrieve FRRS course templates',
                $actor,
                ['error' => class_basename($exception)],
                'failure',
                'frrs_unavailable',
            );

            session()->put('retrieval_report', [[
                'course_code' => 'FRRS',
                'program' => '—',
                'outcome' => 'failed',
                'message' => 'FRRS could not be reached or refused the request: '.$exception->getMessage(),
            ]]);
            session()->flash('retrieval_open', true);

            return back();
        }

        session()->put('retrieval_report', $summary['rows']);
        session()->put('retrieval_summary', [
            'created' => $summary['created'],
            'restored' => $summary['restored'],
            'unchanged' => $summary['unchanged'],
            'unsupported' => $summary['unsupported'],
            'missing' => $summary['missing'],
            'removed' => $summary['removed'],
            'push_removed' => $summary['push_removed'],
            'failed' => $summary['failed'],
        ]);
        session()->flash('retrieval_open', true);

        return back();
    }

    public function transition(Request $request, TemplatePackage $package): RedirectResponse
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(TemplatePackage::STATUS_LABELS))],
        ]);

        $target = (string) $data['status'];

        $requiredKey = match ($target) {
            TemplatePackage::STATUS_READY => 'template.package.publish',
            TemplatePackage::STATUS_RETIRED => 'template.package.retire',
            default => 'templates.readiness.manage',
        };

        if (! $this->permissions->allows($actor, $requiredKey)) {
            abort(403, 'This lifecycle action is not authorized.');
        }

        if (! $package->canTransitionTo($target)) {
            return back()->withErrors([
                'status' => sprintf('"%s" cannot move to "%s".', $package->statusLabel(), TemplatePackage::STATUS_LABELS[$target]),
            ]);
        }

        if ($target !== TemplatePackage::STATUS_RETIRED && ! $package->supportsPreparation()) {
            return back()->withErrors([
                'status' => sprintf(
                    'DOCX required: a %s source cannot move through readiness. Upload a .docx template in FRRS.',
                    strtoupper($package->file_extension)
                ),
            ]);
        }

        $from = $package->readiness_status;

        DB::transaction(function () use ($package, $actor, $from, $target): void {
            $attributes = ['readiness_status' => $target];

            if ($target === TemplatePackage::STATUS_RETIRED) {
                $attributes['retired_from_status'] = $from;
            }

            $package->update($attributes);

            if ($target === TemplatePackage::STATUS_RETIRED && $package->isOfficial()) {
                $package->update(['official_slot' => null, 'official_since' => null]);
            }

            TemplatePackageTransition::create([
                'template_package_id' => $package->id,
                'from_status' => $from,
                'to_status' => $target,
                'actor_issuer' => $actor['issuer'],
                'actor_subject' => $actor['subject'],
                'actor_role' => $actor['role_key'],
                'note' => 'Readiness moved to '.TemplatePackage::STATUS_LABELS[$target].'.',
            ]);
        });

        AuditService::record(
            'TEMPLATE_READINESS_CHANGED',
            'Move template package readiness',
            $actor,
            [
                'course_code' => $package->course_code,
                'program' => $package->program_key,
                'from' => $from,
                'to' => $target,
            ],
            resourceType: 'template_package',
            resourceRef: (string) $package->id,
        );

        return back()->with('status', sprintf(
            '%s (%s) is now "%s".',
            $package->course_code,
            $package->programLabel(),
            TemplatePackage::STATUS_LABELS[$target],
        ));
    }

    public function setOfficial(Request $request, TemplatePackage $package): RedirectResponse
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);

        if (! $this->permissions->allows($actor, 'templates.mapping.manage')) {
            abort(403, 'This action is not authorized.');
        }

        if ($package->isRetired()) {
            return back()->withErrors(['official' => 'A retired template cannot be set as official.']);
        }

        if ($package->blocked_reason !== null) {
            return back()->withErrors(['official' => 'This file cannot be official: '.$package->blocked_reason.'.']);
        }

        if (! $package->isReady()) {
            return back()->withErrors(['official' => 'Mark the version Ready for Faculty Use before making it official.']);
        }

        if ($package->isOfficial()) {
            return back()->with('status', 'That template is already the official version.');
        }

        DB::transaction(function () use ($package, $actor): void {
            TemplatePackage::query()
                ->forPair($package->course_code, $package->program_key)
                ->official()
                ->update(['official_slot' => null, 'official_since' => null]);

            $package->update([
                'official_slot' => TemplatePackage::OFFICIAL_SLOT,
                'official_since' => now(),
            ]);

            TemplatePackageTransition::create([
                'template_package_id' => $package->id,
                'from_status' => $package->readiness_status,
                'to_status' => $package->readiness_status,
                'actor_issuer' => $actor['issuer'],
                'actor_subject' => $actor['subject'],
                'actor_role' => $actor['role_key'],
                'note' => 'Marked official; the previous official version was archived.',
            ]);
        });

        AuditService::record(
            'TEMPLATE_OFFICIAL_SET',
            'Mark template package official',
            $actor,
            [
                'course_code' => $package->course_code,
                'program' => $package->program_key,
            ],
            resourceType: 'template_package',
            resourceRef: (string) $package->id,
        );

        return back()->with('status', sprintf(
            '%s (%s) is now the official template.',
            $package->course_code,
            $package->programLabel(),
        ));
    }

    public function revokeOfficial(Request $request, TemplatePackage $package): RedirectResponse
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);

        if (! $this->permissions->allows($actor, 'templates.mapping.manage')) {
            abort(403, 'This action is not authorized.');
        }

        if (! $package->isOfficial()) {
            return back()->with('status', 'That template is not marked official.');
        }

        DB::transaction(function () use ($package, $actor): void {
            $package->update([
                'official_slot' => null,
                'official_since' => null,
            ]);

            TemplatePackageTransition::create([
                'template_package_id' => $package->id,
                'from_status' => $package->readiness_status,
                'to_status' => $package->readiness_status,
                'actor_issuer' => $actor['issuer'],
                'actor_subject' => $actor['subject'],
                'actor_role' => $actor['role_key'],
                'note' => 'Official marking removed; the version itself is kept.',
            ]);
        });

        AuditService::record(
            'TEMPLATE_OFFICIAL_REVOKED',
            'Remove the official marking from a template package',
            $actor,
            [
                'course_code' => $package->course_code,
                'program' => $package->program_key,
            ],
            resourceType: 'template_package',
            resourceRef: (string) $package->id,
        );

        return back()->with('status', sprintf(
            '%s (%s) is no longer official. The version and its history are kept.',
            $package->course_code,
            $package->programLabel(),
        ));
    }

    public function restore(Request $request, TemplatePackage $package): RedirectResponse
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);

        if (! $this->permissions->allows($actor, 'templates.readiness.manage')) {
            abort(403, 'This action is not authorized.');
        }

        if (! $package->isRetired()) {
            return back()->with('error', 'Only a retired version can be restored from the archive.');
        }

        $target = $package->restoreTarget();

        // Restoring an old version must not silently re-publish it: an actor
        // without the publish key gets it back as Retrieved.
        if ($target === TemplatePackage::STATUS_READY && ! $this->permissions->allows($actor, 'template.package.publish')) {
            $target = TemplatePackage::STATUS_RETRIEVED;
        }

        DB::transaction(function () use ($package, $actor, $target): void {
            $package->update([
                'readiness_status' => $target,
                'retired_from_status' => null,
            ]);

            TemplatePackageTransition::create([
                'template_package_id' => $package->id,
                'from_status' => TemplatePackage::STATUS_RETIRED,
                'to_status' => $target,
                'actor_issuer' => $actor['issuer'],
                'actor_subject' => $actor['subject'],
                'actor_role' => $actor['role_key'],
                'note' => 'Restored from the archive.',
            ]);
        });

        AuditService::record(
            'TEMPLATE_RESTORED',
            'Restore template package from archive',
            $actor,
            [
                'course_code' => $package->course_code,
                'program' => $package->program_key,
                'to' => $target,
            ],
            resourceType: 'template_package',
            resourceRef: (string) $package->id,
        );

        return back()->with('status', sprintf(
            '%s (%s) was restored to "%s".',
            $package->course_code,
            $package->programLabel(),
            TemplatePackage::STATUS_LABELS[$target],
        ));
    }

    /**
     * Permanently delete an archived or removed version. This is the only hard
     * delete in the template lifecycle and it is never available for an active
     * version (DEC-085).
     */
    public function destroy(Request $request, TemplatePackage $package): RedirectResponse
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);

        if (! $this->permissions->allows($actor, 'template.package.delete')) {
            abort(403, 'This action is not authorized.');
        }

        if (! $package->isRetired() && ! $package->isRemoved()) {
            return back()->with('error', 'Only an archived or removed version can be permanently deleted.');
        }

        $storedPath = $package->stored_path;
        $label = sprintf('%s (%s) · %s', $package->course_code, $package->programLabel(), $package->file_name);

        DB::transaction(function () use ($package, $storedPath): void {
            $sharedFile = TemplatePackage::query()
                ->where('stored_path', $storedPath)
                ->whereKeyNot($package->id)
                ->exists();

            if (! $sharedFile && filled($storedPath)) {
                Storage::disk(TemplateRetrievalService::DISK)->delete($storedPath);
            }

            $package->transitions()->delete();
            $package->delete();
        });

        AuditService::record(
            'TEMPLATE_DELETED_PERMANENTLY',
            'Permanently delete template package',
            $actor,
            [
                'course_code' => $package->course_code,
                'program' => $package->program_key,
                'file_name' => $package->file_name,
            ],
            resourceType: 'template_package',
            resourceRef: (string) $package->id,
        );

        return back()->with('status', 'Permanently deleted '.$label.'. This cannot be undone.');
    }

    public function download(Request $request, TemplatePackage $package): StreamedResponse
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);

        abort_unless(
            $this->permissions->allows($actor, 'templates.mapping.view'),
            403,
            'This action is not authorized.'
        );

        if (! Storage::disk(TemplateRetrievalService::DISK)->exists($package->stored_path)) {
            abort(404, 'The stored template snapshot is missing.');
        }

        return Storage::disk(TemplateRetrievalService::DISK)->download(
            $package->stored_path,
            $package->file_name,
            ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'no-store'],
        );
    }
}
