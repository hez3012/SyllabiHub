@extends('layouts.app')

@section('title', 'Audit trail')
@section('heading', 'Audit trail')

@section('content')
    @php
        use App\Support\Audit\AuditPresenter;
    @endphp

    <div class="sh-stack"
         x-data="{
            open: false,
            sentence: '',
            detail: [],
            q: @js($filters['q']),
            suggestions: [],
            searching: false,
            async search() {
                const term = this.q.trim();
                if (term.length < 3) { this.suggestions = []; return; }
                this.searching = true;
                try {
                    const response = await fetch(@js(route('audit.suggest')) + '?q=' + encodeURIComponent(term), { headers: { Accept: 'application/json' } });
                    const data = await response.json();
                    this.suggestions = data.data || [];
                } catch (error) {
                    this.suggestions = [];
                } finally {
                    this.searching = false;
                }
            },
            choose(suggestion) {
                const form = document.getElementById('audit-form');
                form.event_key.value = suggestion.key;
                form.q.value = '';
                this.suggestions = [];
                form.submit();
            },
            show(event) {
                this.sentence = event.dataset.sentence;
                this.detail = JSON.parse(event.dataset.detail);
                this.open = true;
            }
         }"
         style="gap: var(--sh-space-6);">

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
            <div class="sh-table-scroll">
                <table class="sh-table">
                    <thead>
                        <tr>
                            <th scope="col">What happened</th>
                            <th scope="col">Count</th>
                            <th scope="col">Last seen</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($summary as $row)
                            <tr>
                                <td style="font-size: 13px;">{{ AuditPresenter::label($row->event_key) }}</td>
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
            <form method="GET" action="{{ route('audit.index') }}" id="audit-form" class="sh-filter-bar" role="search"
                  style="max-width: 1080px;">
                <div class="sh-filter-search" style="position: relative;">
                    <i data-lucide="search" aria-hidden="true"></i>
                    <label class="visually-hidden" for="audit-q">Search events</label>
                    <input class="sh-input" id="audit-q" type="search" name="q" x-model="q"
                           @input.debounce.300ms="search()"
                           @keydown.enter.prevent="$el.form.submit()"
                           autocomplete="off"
                           placeholder="Type 3 or more letters, e.g. approved">

                    <div class="sh-combobox-panel" x-show="suggestions.length > 0" x-cloak>
                        <template x-for="suggestion in suggestions" :key="suggestion.key">
                            <button class="sh-combobox-option" type="button" @click="choose(suggestion)">
                                <span x-text="suggestion.label"></span>
                            </button>
                        </template>
                    </div>
                </div>

                <div class="sh-filter-selects">
                    <div class="sh-filter-field">
                        <label class="sh-filter-caption" for="audit-key">Event</label>
                        <select class="sh-select" id="audit-key" name="event_key" onchange="this.form.submit()">
                            <option value="">All events</option>
                            @foreach($eventKeys as $option)
                                <option value="{{ $option['key'] }}" @selected($filters['event_key'] === $option['key'])>
                                    {{ $option['label'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sh-filter-field">
                        <label class="sh-filter-caption" for="audit-result">Result</label>
                        <select class="sh-select" id="audit-result" name="result" onchange="this.form.submit()">
                            <option value="">Any result</option>
                            <option value="success" @selected($filters['result'] === 'success')>Succeeded</option>
                            <option value="failure" @selected($filters['result'] === 'failure')>Failed</option>
                        </select>
                    </div>

                    <div class="sh-filter-field">
                        <label class="sh-filter-caption" for="audit-from">From date</label>
                        <input class="sh-input" id="audit-from" type="date" name="from" value="{{ $filters['from'] }}"
                               max="{{ now()->toDateString() }}" aria-label="Show events on or after this date"
                               onchange="this.form.submit()">
                    </div>

                    <div class="sh-filter-field">
                        <label class="sh-filter-caption" for="audit-to">To date</label>
                        <input class="sh-input" id="audit-to" type="date" name="to" value="{{ $filters['to'] }}"
                               max="{{ now()->toDateString() }}" aria-label="Show events on or before this date"
                               onchange="this.form.submit()">
                    </div>

                    @if($filters['q'] !== '' || $filters['event_key'] !== '' || $filters['result'] !== '' || $filters['from'] !== '' || $filters['to'] !== '')
                        <div class="sh-filter-field">
                            <span class="sh-filter-caption">&nbsp;</span>
                            <a class="sh-btn sh-btn-ghost sh-btn-sm" href="{{ route('audit.index') }}">Clear</a>
                        </div>
                    @endif
                </div>
            </form>

            <div class="sh-row" style="justify-content: space-between; font-size: 13px;">
                <span class="sh-muted">
                    {{ number_format($events->total()) }} {{ $events->total() === 1 ? 'event' : 'events' }}
                </span>
                <span class="sh-muted">Page {{ $events->currentPage() }} of {{ max(1, $events->lastPage()) }}</span>
            </div>

            <div class="sh-table-scroll">
                <table class="sh-table">
                    <thead>
                        <tr>
                            <th scope="col">When</th>
                            <th scope="col">What happened</th>
                            <th scope="col">Who</th>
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
                                <td style="font-size: 13px;">
                                    {{ AuditPresenter::label($event->event_key) }}
                                    @if($event->resource_type)
                                        <span class="sh-cell-note">
                                            {{ \Illuminate\Support\Str::headline($event->resource_type) }}{{ $event->resource_ref ? ' #'.$event->resource_ref : '' }}
                                        </span>
                                    @endif
                                </td>
                                <td style="font-size: 12px;">
                                    @if($event->actor_subject)
                                        <span>{{ $event->actor_role_key ? ucfirst($event->actor_role_key) : 'Account' }} #{{ $event->actor_subject }}</span>
                                    @else
                                        <span class="sh-muted">SyllabiHub</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="sh-badge {{ $event->result === 'failure' ? 'sh-badge-danger' : 'sh-badge-success' }}">
                                        {{ $event->result === 'failure' ? 'Failed' : 'Succeeded' }}
                                    </span>
                                </td>
                                <td style="text-align: right;">
                                    <button class="sh-action-btn" type="button"
                                            data-sentence="{{ AuditPresenter::sentence($event) }}"
                                            data-detail="{{ json_encode(AuditPresenter::details($event), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}"
                                            @click="show($el)">
                                        <i data-lucide="eye" aria-hidden="true"></i>
                                        View
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="sh-muted" style="font-size: 13px;">
                                    No event matches these filters.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($events->hasPages())
                @php
                    $currentPage = $events->currentPage();
                    $lastPage = $events->lastPage();

                    $start = max(1, $currentPage - 2);
                    $end = min($lastPage, $start + 4);
                    $start = max(1, $end - 4);

                    $pages = [];

                    if ($start > 1) {
                        $pages[] = 1;

                        if ($start > 2) {
                            $pages[] = '…';
                        }
                    }

                    for ($page = $start; $page <= $end; $page++) {
                        $pages[] = $page;
                    }

                    if ($end < $lastPage) {
                        if ($end < $lastPage - 1) {
                            $pages[] = '…';
                        }

                        $pages[] = $lastPage;
                    }
                @endphp

                <nav class="sh-pagination" aria-label="Audit trail pages">
                    @if($events->onFirstPage())
                        <span class="sh-page-btn is-disabled" aria-hidden="true">«</span>
                        <span class="sh-page-btn is-disabled" aria-hidden="true">‹</span>
                    @else
                        <a class="sh-page-btn" href="{{ $events->url(1) }}" aria-label="First page">«</a>
                        <a class="sh-page-btn" href="{{ $events->previousPageUrl() }}" aria-label="Previous page">‹</a>
                    @endif

                    @foreach($pages as $page)
                        @if($page === '…')
                            <span class="sh-page-ellipsis" aria-hidden="true">…</span>
                        @elseif($page === $currentPage)
                            <span class="sh-page-btn is-active" aria-current="page">{{ $page }}</span>
                        @else
                            <a class="sh-page-btn" href="{{ $events->url($page) }}">{{ $page }}</a>
                        @endif
                    @endforeach

                    @if($events->hasMorePages())
                        <a class="sh-page-btn" href="{{ $events->nextPageUrl() }}" aria-label="Next page">›</a>
                        <a class="sh-page-btn" href="{{ $events->url($lastPage) }}" aria-label="Last page">»</a>
                    @else
                        <span class="sh-page-btn is-disabled" aria-hidden="true">›</span>
                        <span class="sh-page-btn is-disabled" aria-hidden="true">»</span>
                    @endif
                </nav>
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
                            <h2 class="sh-modal-title" id="audit-detail-title">What happened</h2>
                            <div class="sh-modal-subtitle">Read-only record.</div>
                        </div>
                        <button class="sh-icon-btn" type="button" @click="open = false" aria-label="Close">
                            <i data-lucide="x" aria-hidden="true"></i>
                        </button>
                    </div>

                    <div class="sh-modal-body sh-stack" style="gap: 14px;">
                        <p style="margin: 0; font-size: 14px; line-height: 1.6;" x-text="sentence"></p>

                        <div class="sh-status-list">
                            <template x-for="row in detail" :key="row[0]">
                                <div class="sh-status-row">
                                    <span x-text="row[0]"></span>
                                    <span class="sh-muted" style="text-align: right; max-width: 62%;" x-text="row[1]"></span>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="sh-modal-foot">
                        <button class="sh-btn sh-btn-secondary" type="button" @click="open = false">Close</button>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection
