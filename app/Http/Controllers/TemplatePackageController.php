<?php

namespace App\Http\Controllers;

use App\Models\TemplatePackage;
use App\Support\Audit\SyllabiHubAudit;
use App\Support\Http\ActorContext;
use App\Support\Rbac\PermissionEvaluator;
use App\Support\Rbac\PermissionRegistry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Module 2 — SyllabiHub technical template-readiness lifecycle.
 *
 * FRRS remains authoritative for the official HAP master template and its
 * institutional status. These records are the SyllabiHub technical package
 * only, with an explicit source reference/version.
 */
final class TemplatePackageController extends Controller
{
    private const TRANSITIONS = [
        'prepare' => ['from' => TemplatePackage::STATUS_RETRIEVED, 'to' => TemplatePackage::STATUS_UNDER_PREPARATION, 'permission' => 'templates.mapping.manage', 'stamp' => 'prepared_at'],
        'validate' => ['from' => TemplatePackage::STATUS_UNDER_PREPARATION, 'to' => TemplatePackage::STATUS_UNDER_VALIDATION, 'permission' => 'templates.readiness.manage', 'stamp' => null],
        'ready' => ['from' => TemplatePackage::STATUS_UNDER_VALIDATION, 'to' => TemplatePackage::STATUS_READY, 'permission' => 'template.package.publish', 'stamp' => 'ready_at'],
        'retire' => ['from' => null, 'to' => TemplatePackage::STATUS_RETIRED, 'permission' => 'template.package.retire', 'stamp' => 'retired_at'],
    ];

    public function __construct(private readonly PermissionEvaluator $permissions) {}

    public function index(Request $request): View
    {
        $actor = ActorContext::actor($request, $this->permissions);

        return view('templates.index', [
            'actor' => $actor,
            'profile' => $this->profile($actor),
            'packages' => TemplatePackage::query()->latest('id')->paginate(20),
            'canCreate' => $this->allowed($request, 'template.package.create'),
            'permissions' => [
                'prepare' => $this->allowed($request, 'templates.mapping.manage'),
                'validate' => $this->allowed($request, 'templates.readiness.manage'),
                'ready' => $this->allowed($request, 'template.package.publish'),
                'retire' => $this->allowed($request, 'template.package.retire'),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        $this->require($request, 'template.package.create');
        $actor = ActorContext::actor($request, $this->permissions);

        return view('templates.create', ['actor' => $actor, 'profile' => $this->profile($actor)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $actor = ActorContext::actor($request, $this->permissions);
        $this->require($request, 'template.package.create');

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'source_reference' => ['required', 'string', 'max:255'],
            'source_version' => ['nullable', 'string', 'max:64'],
            'mapping_version' => ['nullable', 'string', 'max:64'],
            'notes' => ['nullable', 'string', 'max:4000'],
        ]);

        $package = TemplatePackage::create([
            ...$data,
            'status' => TemplatePackage::STATUS_RETRIEVED,
            'created_by_issuer' => $actor['issuer'],
            'created_by_subject' => $actor['subject'],
            'retrieved_at' => now(),
        ]);

        SyllabiHubAudit::record('AUD-201', 'template.package.created', 'success', $request, $actor, 'template_package', (string) $package->id);

        return redirect('/templates/'.$package->id)->with('status', 'Template package retrieved into SyllabiHub.');
    }

    public function show(Request $request, TemplatePackage $package): View
    {
        $actor = ActorContext::actor($request, $this->permissions);

        return view('templates.show', [
            'actor' => $actor,
            'profile' => $this->profile($actor),
            'package' => $package,
            'workspaces' => $package->workspaces()->latest('id')->limit(10)->get(),
            'can' => [
                'prepare' => $this->allowed($request, 'templates.mapping.manage'),
                'validate' => $this->allowed($request, 'templates.readiness.manage'),
                'ready' => $this->allowed($request, 'template.package.publish'),
                'retire' => $this->allowed($request, 'template.package.retire'),
            ],
        ]);
    }

    public function transition(Request $request, TemplatePackage $package): RedirectResponse
    {
        $action = (string) $request->input('action');
        $transition = self::TRANSITIONS[$action] ?? null;
        $actor = ActorContext::actor($request, $this->permissions);

        if ($transition === null) {
            throw new HttpException(422, 'Unknown template transition.');
        }

        $this->require($request, $transition['permission']);

        if ($package->status === TemplatePackage::STATUS_RETIRED) {
            throw new HttpException(422, 'A retired package cannot be transitioned.');
        }

        if ($transition['from'] !== null && $package->status !== $transition['from']) {
            throw new HttpException(422, 'Invalid lifecycle transition.');
        }

        $findings = null;

        if ($action === 'validate') {
            $validated = $request->validate([
                'findings' => ['nullable', 'string', 'max:4000'],
            ]);
            $findings = $validated['findings'] ?? null;
        }

        $updates = ['status' => $transition['to']];

        if ($transition['stamp'] !== null) {
            $updates[$transition['stamp']] = now();
        }

        if ($action === 'validate') {
            $updates['validation_findings'] = ['recorded_at' => now()->toIso8601String(), 'notes' => $findings];
            $updates['validated_at'] = now();
        }

        $package->update($updates);

        SyllabiHubAudit::record(
            'AUD-202',
            'template.package.'.$action,
            'success',
            $request,
            $actor,
            'template_package',
            (string) $package->id,
            null,
            ['to' => $transition['to']]
        );

        return redirect('/templates/'.$package->id)->with('status', 'Template package is now '.$package->statusLabel().'.');
    }

    private function requireTemplateView(Request $request): void
    {
        foreach (['templates.source.view', 'templates.mapping.view', 'templates.readiness.view', 'template.package.create'] as $permission) {
            if ($this->allowed($request, $permission)) {
                return;
            }
        }

        SyllabiHubAudit::record('PERMISSION_DENIED', 'templates.view', 'denied', $request, ActorContext::actor($request, $this->permissions), 'template_package', null, 'permission_denied');
        abort(403, 'Template information is not authorized for the current profile.');
    }

    private function require(Request $request, string $permission): void
    {
        if (! $this->allowed($request, $permission)) {
            SyllabiHubAudit::record('PERMISSION_DENIED', $permission, 'denied', $request, ActorContext::actor($request, $this->permissions), 'template_package', null, 'permission_denied');
            abort(403, 'This template action is not authorized for the current profile.');
        }
    }

    private function allowed(Request $request, string $permission): bool
    {
        return in_array($permission, ActorContext::effective($request, $this->permissions), true);
    }

    private function profile(array $actor): string
    {
        return PermissionRegistry::PROFILES[$actor['role_key']] ?? $actor['role_key'];
    }
}
