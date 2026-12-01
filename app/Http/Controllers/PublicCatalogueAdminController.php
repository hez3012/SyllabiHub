<?php

namespace App\Http\Controllers;

use App\Models\SyllabusWorkspace;
use App\Support\Http\ActorContext;
use App\Support\Rbac\PermissionEvaluator;
use App\Support\Syllabus\SyllabusReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Published-syllabus administration (FoR, Phase 10 remaining).
 *
 * A Super Admin can withdraw a published version from the public catalogue and
 * restore it later. Nothing is deleted; the history is kept.
 */
final class PublicCatalogueAdminController extends Controller
{
    public function __construct(
        private readonly PermissionEvaluator $permissions,
        private readonly SyllabusReviewService $reviews,
    ) {}

    public function index(Request $request): View
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);
        abort_unless($this->permissions->allows($actor, 'public_catalogue.withdraw'), 403);

        $versions = SyllabusWorkspace::query()
            ->where('kind', SyllabusWorkspace::KIND_FACULTY)
            ->whereNotNull('published_at')
            ->orderByDesc('published_at')
            ->limit(200)
            ->get();

        return view('public-catalogue.index', [
            'actor' => $actor,
            'versions' => $versions,
        ]);
    }

    public function withdraw(Request $request, SyllabusWorkspace $workspace): RedirectResponse
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);
        abort_unless($this->permissions->allows($actor, 'public_catalogue.withdraw'), 403);

        try {
            $this->reviews->withdraw($workspace, $actor);
        } catch (\Throwable $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('status', 'Removed from the public catalogue. The history is kept.');
    }

    public function restore(Request $request, SyllabusWorkspace $workspace): RedirectResponse
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);
        abort_unless($this->permissions->allows($actor, 'public_catalogue.withdraw'), 403);

        try {
            $this->reviews->restoreToCatalogue($workspace, $actor);
        } catch (\Throwable $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('status', 'Published again to the public catalogue.');
    }
}
