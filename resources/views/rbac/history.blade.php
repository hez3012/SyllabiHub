@extends('layouts.app')

@section('title', 'Permission history')
@section('heading', 'Permission history')

@section('content')
    <div class="sh-stack">
        <p class="sh-lead">
            Audit events for checklist changes, overrides and delegations.
            Metadata only; no secrets or document content.
        </p>

        <section class="sh-card">
            <div class="sh-card-head">
                <h2 class="sh-title-sm">Recent events</h2>
                <span class="sh-badge sh-badge-neutral">{{ $events->count() }}</span>
            </div>
            <div class="sh-card-body">
                @if($events->isEmpty())
                    <div class="sh-empty">
                        <div class="sh-empty-title">No permission events yet.</div>
                        <div>Changes will appear here after the first governance action.</div>
                    </div>
                @else
                    <div class="sh-table-wrap">
                        <table class="sh-table">
                            <thead>
                            <tr>
                                <th>When</th>
                                <th>Event</th>
                                <th>Actor</th>
                                <th>Action</th>
                                <th>Resource</th>
                                <th>Result</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($events as $event)
                                <tr>
                                    <td class="sh-mono" style="font-size: 12px;">{{ $event->created_at?->format('Y-m-d H:i') }}</td>
                                    <td class="sh-mono" style="font-size: 12px;">{{ $event->event_key }}</td>
                                    <td>
                                        <div class="sh-mono">{{ $event->actor_subject ?? '—' }}</div>
                                        <div class="sh-muted" style="font-size: 12px;">{{ $event->actor_role_key ?? '' }}</div>
                                    </td>
                                    <td>{{ $event->action }}</td>
                                    <td class="sh-mono" style="font-size: 12px;">{{ $event->resource_ref ?? '—' }}</td>
                                    <td>
                                        <span class="sh-badge {{ $event->result === 'success' ? 'sh-badge-success' : 'sh-badge-danger' }}">
                                            {{ $event->result }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>
    </div>
@endsection
