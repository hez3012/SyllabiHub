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

        $active = $packages->whereNull('source_removed_at');

        return view('templates.index', [
            'actor' => $actor,
            'official' => $active->where('official_slot', TemplatePackage::OFFICIAL_SLOT)->values(),
            'archived' => $active->whereNull('official_slot')->values(),
            'removed' => $packages->whereNotNull('source_removed_at')->values(),
            'retrievalReport' => session('retrieval_report', []),
            'canSync' => $this->permissions->allows($actor, 'templates.mapping.manage'),
            'canManageReadiness' => $this->permissions->allows($actor, 'templates.readiness.manage'),
            'canPublish' => $this->permissions->allows($actor, 'template.package.publish'),
            'canRetire' => $this->permissions->allows($actor, 'template.package.retire'),
            'canSetOfficial' => $this->permissions->allows($actor, 'templates.mapping.manage'),
        ]);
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

            return back()->with(
                'error',
                'FRRS could not be reached or refused the request: '.$exception->getMessage()
            );
        }

        $message = sprintf(
            'New %d · Restored %d · Up to date %d · Needs DOCX %d · Unavailable in FRRS %d · Removed %d · Failed %d',
            $summary['created'],
            $summary['restored'],
            $summary['unchanged'],
            $summary['unsupported'],
            $summary['missing'],
            $summary['removed'],
            $summary['failed'],
        );

        if ($summary['failed'] > 0) {
            return back()
                ->with('retrieval_report', $summary['rows'])
                ->with('error', $message.'. Some files could not be downloaded.');
        }

        // Nothing new, nothing removed, only unavailable sources.
        $noChange = $summary['created'] === 0
            && $summary['removed'] === 0
            && $summary['unsupported'] === 0;

        return back()
            ->with('retrieval_report', $summary['rows'])
            ->with($noChange ? 'warning' : 'status', $message);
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
            $package->update(['readiness_status' => $target]);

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
