<?php

namespace App\Http\Controllers;

use App\Models\CatalogueEntry;
use App\Support\Audit\SyllabiHubAudit;
use App\Support\Http\ActorContext;
use App\Support\Rbac\PermissionEvaluator;
use App\Support\Rbac\PermissionRegistry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Module 9 — catalogue administration and public browsing.
 *
 * OPEN-012 remains unresolved: SyllabiHub does not decide institutional
 * publication or public eligibility. An entry is listed only by an explicitly
 * authorized SyllabiHub presentation action, and the public view always states
 * that official FRRS approval/eligibility is required and unverified locally.
 */
final class CatalogueController extends Controller
{
    public function __construct(private readonly PermissionEvaluator $permissions) {}

    public function index(Request $request): View
    {
        $actor = ActorContext::actor($request, $this->permissions);
        $canManage = $this->allowed($request, 'public_catalogue.maintenance.manage');

        $query = $canManage
            ? CatalogueEntry::query()
            : CatalogueEntry::query()->listed();

        return view('catalogue.index', [
            'actor' => $actor,
            'profile' => $this->profile($actor),
            'entries' => $query->latest('id')->paginate(20),
            'canManage' => $canManage,
            'introNotice' => \App\Models\SystemSetting::value('catalogue.intro_notice', ''),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $actor = ActorContext::actor($request, $this->permissions);

        if (! $this->allowed($request, 'public_catalogue.maintenance.manage')) {
            abort(403, 'Catalogue presentation management is not authorized.');
        }

        $data = $request->validate([
            'course_code' => ['required', 'string', 'max:32'],
            'course_title' => ['required', 'string', 'max:255'],
            'program' => ['nullable', 'string', 'max:128'],
            'academic_term' => ['required', 'string', 'max:64'],
            'summary' => ['nullable', 'string', 'max:2000'],
        ]);

        $entry = CatalogueEntry::query()->updateOrCreate(
            [
                'course_code' => strtoupper(trim($data['course_code'])),
                'academic_term' => trim($data['academic_term']),
                'program' => $data['program'] ?? null,
            ],
            [
                'course_title' => trim($data['course_title']),
                'summary' => $data['summary'] ?? null,
            ]
        );

        SyllabiHubAudit::record('AUD-901', 'catalogue.entry.saved', 'success', $request, $actor, 'catalogue_entry', (string) $entry->id);

        return redirect('/catalogue')->with('status', 'Catalogue entry saved as draft.');
    }

    public function toggle(Request $request, CatalogueEntry $entry): RedirectResponse
    {
        $actor = ActorContext::actor($request, $this->permissions);

        if (! $this->allowed($request, 'public_catalogue.maintenance.manage')) {
            abort(403, 'Catalogue presentation management is not authorized.');
        }

        $listed = $entry->status === CatalogueEntry::STATUS_LISTED;

        $entry->update([
            'status' => $listed ? CatalogueEntry::STATUS_UNLISTED : CatalogueEntry::STATUS_LISTED,
            'listed_at' => $listed ? $entry->listed_at : now(),
            'listed_by_subject' => $listed ? $entry->listed_by_subject : $actor['subject'],
        ]);

        SyllabiHubAudit::record(
            'AUD-902',
            $listed ? 'catalogue.entry.unlisted' : 'catalogue.entry.listed',
            'success',
            $request,
            $actor,
            'catalogue_entry',
            (string) $entry->id
        );

        return redirect('/catalogue')->with(
            'status',
            $listed
                ? 'Entry removed from the SyllabiHub presentation list.'
                : 'Entry listed. This is a SyllabiHub presentation action, not an institutional eligibility decision.'
        );
    }

    public function publicIndex(Request $request): View
    {
        $query = CatalogueEntry::query()->listed();
        $search = trim((string) $request->query('q', ''));

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder->where('course_code', 'like', '%'.$search.'%')
                    ->orWhere('course_title', 'like', '%'.$search.'%');
            });
        }

        return view('catalogue.public-index', [
            'entries' => $query->orderBy('course_code')->paginate(20),
            'search' => $search,
            'introNotice' => \App\Models\SystemSetting::value('catalogue.intro_notice', ''),
        ]);
    }

    public function publicShow(CatalogueEntry $entry): View
    {
        if ($entry->status !== CatalogueEntry::STATUS_LISTED) {
            abort(404);
        }

        return view('catalogue.public-show', [
            'entry' => $entry,
        ]);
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
