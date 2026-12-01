<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Support\Audit\AuditPresenter;
use App\Support\Http\ActorContext;
use App\Support\Rbac\PermissionEvaluator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Read-only audit trail (FoR Module 1).
 *
 * Four scopes: Super Admin sees everything, Admin sees the operational stream,
 * Director sees a summary, Faculty sees only their own events. Nothing is ever
 * editable from here and no secrets are stored in an audit row.
 */
final class AuditController extends Controller
{
    private const PER_PAGE = 20;

    public function __construct(private readonly PermissionEvaluator $permissions) {}

    public function suggest(Request $request): JsonResponse
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);
        abort_if($this->mode($actor) === null, 403);

        $term = trim((string) $request->query('q', ''));

        if (mb_strlen($term) < 3) {
            return response()->json(['data' => []]);
        }

        $needle = mb_strtolower($term);

        $matches = AuditEvent::query()
            ->select('event_key')
            ->distinct()
            ->orderBy('event_key')
            ->limit(200)
            ->pluck('event_key')
            ->filter(function (string $key) use ($needle): bool {
                $label = mb_strtolower(AuditPresenter::label($key));

                return str_contains($label, $needle) || str_contains(mb_strtolower($key), $needle);
            })
            ->take(8)
            ->values()
            ->map(fn (string $key): array => [
                'key' => $key,
                'label' => AuditPresenter::label($key),
            ]);

        return response()->json(['data' => $matches]);
    }

    public function index(Request $request): View
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);

        $mode = $this->mode($actor);

        abort_if($mode === null, 403);

        $filters = [
            'event_key' => trim((string) $request->query('event_key', '')),
            'result' => trim((string) $request->query('result', '')),
            'q' => trim((string) $request->query('q', '')),
            'from' => trim((string) $request->query('from', '')),
            'to' => trim((string) $request->query('to', '')),
        ];

        // A reversed range is almost always a slip: swap it instead of returning
        // an empty page.
        if ($filters['from'] !== '' && $filters['to'] !== '' && $filters['from'] > $filters['to']) {
            [$filters['from'], $filters['to']] = [$filters['to'], $filters['from']];
        }

        $eventKeys = AuditEvent::query()
            ->select('event_key')
            ->distinct()
            ->orderBy('event_key')
            ->limit(200)
            ->pluck('event_key');

        $summary = $mode === 'summary' ? $this->summary() : null;

        $events = $mode === 'summary'
            ? null
            : $this->events($mode, $actor, $filters)->paginate(self::PER_PAGE)->withQueryString();

        return view('audit.index', [
            'actor' => $actor,
            'mode' => $mode,
            'filters' => $filters,
            'eventKeys' => AuditPresenter::options($eventKeys),
            'events' => $events,
            'summary' => $summary,
        ]);
    }

    /**
     * @param  array{issuer: string, subject: string, role_key: string}  $actor
     */
    private function mode(array $actor): ?string
    {
        return match (true) {
            $this->permissions->allows($actor, 'audit.view') => 'full',
            $this->permissions->allows($actor, 'audit.operational.view') => 'operational',
            $this->permissions->allows($actor, 'audit.summary.view') => 'summary',
            $this->permissions->allows($actor, 'audit.view.own') => 'own',
            default => null,
        };
    }

    /**
     * @param  array{issuer: string, subject: string, role_key: string}  $actor
     * @param  array<string, string>  $filters
     */
    private function events(string $mode, array $actor, array $filters)
    {
        return AuditEvent::query()
            ->when($mode === 'own', function ($query) use ($actor): void {
                $query->where('actor_issuer', $actor['issuer'])
                    ->where('actor_subject', $actor['subject']);
            })
            ->when($filters['event_key'] !== '', fn ($query) => $query->where('event_key', $filters['event_key']))
            ->when($filters['result'] !== '', fn ($query) => $query->where('result', $filters['result']))
            ->when($filters['q'] !== '', function ($query) use ($filters): void {
                $term = '%'.mb_strtolower($filters['q']).'%';

                $query->where(function ($inner) use ($term): void {
                    $inner->whereRaw('LOWER(action) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(event_key) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(resource_ref) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(actor_subject) LIKE ?', [$term]);
                });
            })
            ->when($filters['from'] !== '', fn ($query) => $query->whereDate('created_at', '>=', $filters['from']))
            ->when($filters['to'] !== '', fn ($query) => $query->whereDate('created_at', '<=', $filters['to']))
            ->orderByDesc('id');
    }

    /**
     * @return Collection<int, array{event_key: string, total: int, last_seen: mixed}>
     */
    private function summary()
    {
        return AuditEvent::query()
            ->where('created_at', '>=', now()->subDays(30))
            ->selectRaw('event_key, COUNT(*) as total, MAX(created_at) as last_seen')
            ->groupBy('event_key')
            ->orderByDesc('total')
            ->get();
    }
}
