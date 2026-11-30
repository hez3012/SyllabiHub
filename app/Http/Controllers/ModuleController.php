<?php

namespace App\Http\Controllers;

use App\Models\PermissionOverride;
use App\Models\RbacDelegation;
use App\Models\RolePermissionDefault;
use App\Models\SyllabihubAuditEvent;
use App\Support\Modules\ModuleRegistry;
use App\Support\Http\ActorContext;
use App\Support\Rbac\PermissionEvaluator;
use App\Support\Rbac\PermissionRegistry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Read-only module surfaces for the nine approved SyllabiHub modules.
 *
 * Each page is guarded by EnsureModuleAccess and then by the individual action
 * keys it renders. Nothing here is an authorization boundary by itself.
 */
final class ModuleController extends Controller
{
    public function __construct(private readonly PermissionEvaluator $permissions) {}

    public function index(Request $request): View
    {
        $actor = ActorContext::actor($request, $this->permissions);
        $effective = ActorContext::effective($request, $this->permissions);

        return view('modules.index', [
            'actor' => $actor,
            'profile' => $this->profileLabel($actor),
            'modules' => ModuleRegistry::all(),
            'accessible' => array_keys(ModuleRegistry::accessibleForActor($effective, $this->hasActiveDelegation($actor))),
            'effective' => $effective,
            'notices' => \App\Models\MaintenanceNotice::query()->currentlyVisible()->latest('id')->limit(3)->get(),
            'workspaceCount' => \App\Models\Workspace::query()
                ->where('owner_issuer', $actor['issuer'] ?? '')
                ->where('owner_subject', $actor['subject'] ?? '')
                ->where('status', \App\Models\Workspace::STATUS_ACTIVE)
                ->count(),
            'handoffCount' => \App\Models\HandoffAttempt::query()
                ->whereIn('syllabus_document_id', function ($query) use ($actor): void {
                    $query->select('syllabus_documents.id')
                        ->from('syllabus_documents')
                        ->join('workspaces', 'workspaces.id', '=', 'syllabus_documents.workspace_id')
                        ->where('workspaces.owner_issuer', $actor['issuer'] ?? '')
                        ->where('workspaces.owner_subject', $actor['subject'] ?? '');
                })
                ->count(),
        ]);
    }

    public function show(Request $request, string $moduleKey): View
    {
        $module = ModuleRegistry::MODULES[$moduleKey];
        $actor = ActorContext::actor($request, $this->permissions);
        $effective = ActorContext::effective($request, $this->permissions);
        $categoryPermissions = PermissionRegistry::byCategory()[$module['category']] ?? [];

        $facts = [
            'Module status' => ModuleRegistry::STATUS_LABELS[$module['status']] ?? $module['status'],
            'Permission category' => PermissionRegistry::CATEGORIES[$module['category']],
            'Resource boundary' => $module['boundary'],
        ];

        $events = [];

        switch ($moduleKey) {
            case 'users':
                $facts['Your mapped profile'] = $this->profileLabel($actor);

                if ($this->permissions->canManageDefaults($actor)
                    || $this->permissions->allowsActor($actor, 'rbac.overrides.view')
                ) {
                    $facts['Mapped profiles'] = (string) count(PermissionRegistry::PROFILES);
                    $facts['Catalogue keys'] = (string) count(PermissionRegistry::all());
                    $facts['Stored role-default rows'] = (string) RolePermissionDefault::query()->count();
                    $facts['Active account overrides'] = (string) PermissionOverride::query()
                        ->whereNull('revoked_at')
                        ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                        ->count();
                }

                if ($this->permissions->canManageDelegations($actor)) {
                    $facts['Active Admin delegations'] = (string) RbacDelegation::query()
                        ->whereNull('revoked_at')
                        ->where('expires_at', '>', now())
                        ->count();
                }

                if ($actor !== null && $actor['role_key'] === 'admin') {
                    $delegations = $this->permissions->activeDelegationsForActor($actor);
                    $facts['Your delegation'] = $delegations === []
                        ? 'None active - no override authority'
                        : count($delegations).' active bounded delegation(s)';
                }
                break;

            case 'audit':
                $events = $this->visibleAuditEvents($request, $actor);
                $facts['Visible audit events'] = (string) count($events);
                break;

            case 'maintenance':
                $facts['SyllabiHub maintenance mode'] = app()->isDownForMaintenance() ? 'Active' : 'Not active';
                $facts['Maintenance bypass'] = $this->permissions->allowsActor($actor, 'maintenance.bypass')
                    ? 'Held by the current profile'
                    : 'Not held';
                break;

            case 'configuration':
                $facts['Application environment'] = (string) app()->environment();
                $facts['Locale / timezone'] = config('app.locale').' / '.config('app.timezone');
                $facts['Session driver'] = (string) config('session.driver');
                $facts['Session cookie'] = (string) config('session.cookie');
                $facts['FRRS integration'] = config('services.frrs.enabled') ? 'Enabled in this process' : 'Disabled in this process';
                $facts['Secrets exposure'] = 'Credentials, keys and tokens are never rendered';
                break;

            case 'handoffs':
                $facts['Handoff audit events'] = (string) SyllabihubAuditEvent::query()
                    ->where('event_type', 'like', 'HANDOFF%')
                    ->count();
                break;

            case 'catalogue':
                $facts['Eligibility policy'] = 'OPEN-012 unresolved - SyllabiHub does not invent an eligibility rule';
                break;
        }

        return view('modules.show', [
            'moduleKey' => $moduleKey,
            'module' => $module,
            'actor' => $actor,
            'profile' => $this->profileLabel($actor),
            'effective' => $effective,
            'categoryPermissions' => $categoryPermissions,
            'facts' => $facts,
            'events' => $events,
        ]);
    }

    /**
     * Audit visibility is evaluated per request:
     *  - audit.view           : broader records
     *  - audit.operational.view: own operational records
     *  - audit.summary.view    : aggregate only (no rows)
     *  - audit.view.own        : own activity rows
     *
     * @return array<int, SyllabihubAuditEvent>
     */
    private function visibleAuditEvents(Request $request, ?array $actor): array
    {
        if ($actor === null) {
            return [];
        }

        if ($this->permissions->allowsActor($actor, 'audit.view')) {
            return SyllabihubAuditEvent::query()->latest('occurred_at')->limit(25)->get()->all();
        }

        if (
            $this->permissions->allowsActor($actor, 'audit.view.own')
            || $this->permissions->allowsActor($actor, 'audit.operational.view')
        ) {
            return SyllabihubAuditEvent::query()
                ->where('actor_subject', (string) $actor['subject'])
                ->where('actor_issuer', (string) $actor['issuer'])
                ->latest('occurred_at')
                ->limit(25)
                ->get()
                ->all();
        }

        return [];
    }

    private function hasActiveDelegation(?array $actor): bool
    {
        return $actor !== null
            && $actor['role_key'] === 'admin'
            && $this->permissions->activeDelegationsForActor($actor) !== [];
    }

    private function profileLabel(?array $actor): string
    {
        if ($actor === null) {
            return 'Unknown';
        }

        return PermissionRegistry::PROFILES[$actor['role_key']] ?? $actor['role_key'];
    }
}
