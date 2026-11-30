<?php

namespace App\Http\Controllers;

use App\Support\Http\ActorContext;
use App\Support\Modules\ModuleRegistry;
use App\Support\Rbac\PermissionEvaluator;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class ModuleController extends Controller
{
    public function __construct(private readonly PermissionEvaluator $permissions) {}

    public function index(Request $request): View
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);

        return view('modules.index', [
            'actor' => $actor,
            'modules' => array_filter(
                ModuleRegistry::MODULES,
                fn (array $definition): bool => $this->canAccess($actor, $definition)
            ),
        ]);
    }

    public function show(Request $request, string $module): View
    {
        abort_unless(ModuleRegistry::has($module), 404);

        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);

        $definition = ModuleRegistry::MODULES[$module];
        abort_unless($this->canAccess($actor, $definition), 403);

        return view('modules.show', [
            'actor' => $actor,
            'module' => $module,
            'definition' => $definition,
        ]);
    }

    /**
     * @param  array{issuer?: string, subject?: string, role_key?: string}  $actor
     */
    private function canAccess(array $actor, array $definition): bool
    {
        foreach ($definition['keys'] as $key) {
            if ($this->permissions->allows($actor, $key)) {
                return true;
            }
        }

        return false;
    }
}
