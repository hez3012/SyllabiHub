@extends('layouts.app')

@section('title', 'Audit trail')
@section('heading', 'Audit trail')

@section('content')
    <div class="sh-stack" x-data="{ open: false, payload: '' }" style="gap: var(--sh-space-6);">
        <div class="sh-stack" style="max-width: 700px; gap: 8px;">
            <span class="sh-eyebrow">Governance</span>
            <h1 class="sh-title-sm" style="font-size: 22px;">Audit trail</h1>
            <p class="sh-muted" style="font-size: 13px; margin: 0;">
                @if($mode === 'own')
                    Significant events recorded for your own actions.
                @elseif($mode === 'summary')
                    Event totals for the last 30 days. Row-level details are restricted.
                @elseif($mode === 'operational')
                    Operational events recorded by SyllabiHub.
                @else
                    Every significant event recorded by SyllabiHub. Read-only.
                @endif
            </p>
        </div>

        @if($mode === 'summary')
            <div class="sh-table-wrap sh-table-bordered">
                <table class="sh-table">
                    <thead>
                        <tr>
                            <th scope="col">Event</th>
                            <th scope="col">Count</th>
                            <th scope="col">Last seen</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($summary as $row)
                            <tr>
                                <td><span class="sh-mono" style="font-size: 12px;">{{ $row->event_key }}</span></td>
                                <td style="font-size: 13px;">{{ number_format($row->total) }}</td>
                                <td class="sh-muted" style="font-size: 13px; white-space: nowrap;">
                                    {{ \Illuminate\Support\Carbon::parse($row->last_seen)->format('M d, Y · g:i A') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="sh-muted" style="font-size: 13px;">
                                    No events in the last 30 days.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @else
            <form method="GET" action="{{ route('audit.index') }}" class="sh-filter-bar" role="search">
                <div class="sh-filter-search">
                    <i data-lucide="search" aria-hidden="true"></i>
                    <label class="visually-hidden" for="audit-q">Search events</label>
                    <input class="sh-input" id="audit-q" type="search" name="q"
                           value="{{ $filters['q'] }}" autocomplete="off"
                           placeholder="Search event, action, resource or actor">
                </div>

                <div class="sh-filter-selects">
                    <label class="visually-hidden" for="audit-key">Event</label>
                    <select class="sh-select" id="audit-key" name="event_key" onchange="this.form.submit()">
                        <option value="">All events</option>
                        @foreach($eventKeys as $key)
                            <option value="{{ $key }}" @selected($filters['event_key'] === $key)>{{ $key }}</option>
                        @endforeach
                    </select>

                    <label class="visually-hidden" for="audit-result">Result</label>
                    <select class="sh-select" id="audit-result" name="result" onchange="this.form.submit()">
                        <option value="">Any result</option>
                        <option value="success" @selected($filters['result'] === 'success')>Success</option>
                        <option value="failure" @selected($filters['result'] === 'failure')>Failure</option>
                    </select>

                    <label class="visually-hidden" for="audit-from">From</label>
                    <input class="sh-input" id="audit-from" type="date" name="from" value="{{ $filters['from'] }}">

                    <label class="visually-hidden" for="audit-to">To</label>
                    <input class="sh-input" id="audit-to" type="date" name="to" value="{{ $filters['to'] }}">

                    <button class="sh-btn sh-btn-secondary sh-btn-sm" type="submit">Apply</button>

                    @if($filters['q'] !== '' || $filters['event_key'] !== '' || $filters['result'] !== '' || $filters['from'] !== '' || $filters['to'] !== '')
                        <a class="sh-btn sh-btn-ghost sh-btn-sm" href="{{ route('audit.index') }}">Reset</a>
                    @endif
                </div>
            </form>

            <div class="sh-row" style="justify-content: space-between; font-size: 13px;">
                <span class="sh-muted">
                    {{ number_format($events->total()) }} {{ $events->total() === 1 ? 'event' : 'events' }}
                </span>
                <span class="sh-muted">Page {{ $events->currentPage() }} of {{ max(1, $events->lastPage()) }}</span>
            </div>

            <div class="sh-table-wrap sh-table-bordered">
                <table class="sh-table">
                    <thead>
                        <tr>
                            <th scope="col">When</th>
                            <th scope="col">Event</th>
                            <th scope="col">Actor</th>
                            <th scope="col">Action</th>
                            <th scope="col">Result</th>
                            <th scope="col" style="text-align: right;">Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($events as $event)
                            <tr>
                                <td class="sh-muted" style="font-size: 12px; white-space: nowrap;">
                                    {{ $event->created_at?->format('M d, Y · g:i A') ?? '—' }}
                                </td>
                                <td>
                                    <span class="sh-mono" style="font-size: 12px;">{{ $event->event_key }}</span>
                                </td>
                                <td style="font-size: 12px;">
                                    @if($event->actor_subject)
                                        <span>#{{ $event->actor_subject }}</span>
                                        <span class="sh-cell-note">{{ $event->actor_role_key ?: '—' }}</span>
                                    @else
                                        <span class="sh-muted">System</span>
                                    @endif
                                </td>
                                <td style="font-size: 13px;">
                                    {{ $event->action }}
                                    @if($event->resource_type)
                                        <span class="sh-cell-note">
                                            {{ $event->resource_type }}{{ $event->resource_ref ? ' #'.$event->resource_ref : '' }}
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <span class="sh-badge {{ $event->result === 'failure' ? 'sh-badge-danger' : 'sh-badge-success' }}">
                                        {{ ucfirst($event->result) }}
                                    </span>
                                </td>
                                <td style="text-align: right;">
                                    <button class="sh-action-btn" type="button"
                                            data-payload="{{ json_encode([
                                                'event' => $event->event_key,
                                                'action' => $event->action,
                                                'result' => $event->result,
                                                'reason' => $event->reason_code,
                                                'correlation' => $event->correlation_id,
                                                'resource' => trim(($event->resource_type ?? '').' '.($event->resource_ref ?? '')),
                                                'metadata' => $event->metadata,
                                            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}"
                                            @click="payload = $el.dataset.payload; open = true">
                                        <i data-lucide="eye" aria-hidden="true"></i>
                                        View
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="sh-muted" style="font-size: 13px;">
                                    No event matches these filters.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($events->hasPages())
                <div class="sh-row" style="justify-content: space-between;">
                    @if($events->onFirstPage())
                        <span></span>
                    @else
                        <a class="sh-btn sh-btn-secondary sh-btn-sm" href="{{ $events->previousPageUrl() }}">Previous</a>
                    @endif

                    @if($events->hasMorePages())
                        <a class="sh-btn sh-btn-secondary sh-btn-sm" href="{{ $events->nextPageUrl() }}">Next</a>
                    @endif
                </div>
            @endif
        @endif

        @if($mode !== 'summary')
        <div class="sh-modal-backdrop"
             x-show="open" x-cloak
             @keydown.escape.window="open = false"
             @click.self="open = false"
             role="dialog" aria-modal="true" aria-labelledby="audit-detail-title">
            <div class="sh-modal">
                <div class="sh-modal-head">
                    <div>
                        <h2 class="sh-modal-title" id="audit-detail-title">Event detail</h2>
                        <div class="sh-modal-subtitle">Read-only record.</div>
                    </div>
                    <button class="sh-icon-btn" type="button" @click="open = false" aria-label="Close">
                        <i data-lucide="x" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="sh-modal-body">
                    <pre class="sh-audit-payload" x-text="payload"></pre>
                </div>

                <div class="sh-modal-foot">
                    <button class="sh-btn sh-btn-secondary" type="button" @click="open = false">Close</button>
                </div>
            </div>
        </div>
        @endif
    </div>
@endsection
