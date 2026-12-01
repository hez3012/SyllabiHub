@extends('layouts.app')

@section('title', 'Academic oversight')
@section('heading', 'Academic oversight')

@section('content')
    <div class="sh-stack" style="gap: var(--sh-space-6);">
        <div class="sh-stack" style="max-width: 680px; gap: 8px;">
            <span class="sh-eyebrow">Director review</span>
            <h1 class="sh-title-sm" style="font-size: 22px;">Submitted syllabi</h1>
            <p class="sh-muted" style="font-size: 13px; margin: 0;">
                Faculty send a saved revision here. Approving makes it the official syllabus for the
                course and program; returning it lets the faculty member revise and resend.
            </p>
        </div>

        <section class="sh-stack" style="gap: var(--sh-space-3);">
            <div class="sh-row" style="justify-content: space-between;">
                <h2 class="sh-title-sm" style="font-size: 16px;">Waiting for review</h2>
                <span class="sh-badge {{ $queue->isEmpty() ? 'sh-badge-neutral' : 'sh-badge-warning' }}">
                    {{ $queue->count() }}
                </span>
            </div>

            @if($queue->isEmpty())
                <div class="sh-card">
                    <div class="sh-card-body">
                        <div class="sh-empty">
                            <div class="sh-empty-icon">
                                <i data-lucide="check-circle-2" aria-hidden="true"></i>
                            </div>
                            <div class="sh-empty-title">Nothing is waiting.</div>
                            <div>Submitted syllabi appear here as soon as a faculty member sends one.</div>
                        </div>
                    </div>
                </div>
            @else
                <div class="sh-table-wrap sh-table-bordered">
                    <table class="sh-table">
                        <thead>
                            <tr>
                                <th scope="col">Course</th>
                                <th scope="col">Program</th>
                                <th scope="col">Faculty reference</th>
                                <th scope="col">Revision</th>
                                <th scope="col">Submitted</th>
                                <th scope="col" style="text-align: right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($queue as $workspace)
                                <tr>
                                    <td>
                                        <strong style="font-size: 14px;">{{ $workspace->course_code }}</strong>
                                        <span class="sh-cell-note">
                                            {{ $workspace->title }}
                                        </span>
                                    </td>
                                    <td style="font-size: 13px;">{{ $workspace->program_key ?: '—' }}</td>
                                    <td class="sh-muted" style="font-size: 13px;">
                                        Faculty #{{ $workspace->owner_subject }}
                                    </td>
                                    <td style="font-size: 13px; white-space: nowrap;">
                                        {{ $workspace->submittedRevision?->title() ?? $workspace->currentRevision?->title() ?? '—' }}
                                    </td>
                                    <td class="sh-muted" style="font-size: 13px; white-space: nowrap;">
                                        {{ $workspace->submitted_at?->format('M d, Y · g:i A') ?? '—' }}
                                    </td>
                                    <td>
                                        <div class="sh-action-group" style="justify-content: flex-end;">
                                            <a class="sh-action-btn" href="{{ route('oversight.show', $workspace) }}">
                                                <i data-lucide="eye" aria-hidden="true"></i>
                                                Review
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        @if($decided->isNotEmpty())
            <section class="sh-stack" style="gap: var(--sh-space-3);">
                <h2 class="sh-title-sm" style="font-size: 16px;">Recently decided</h2>

                <div class="sh-table-wrap sh-table-bordered">
                    <table class="sh-table">
                        <thead>
                            <tr>
                                <th scope="col">Course</th>
                                <th scope="col">Program</th>
                                <th scope="col">Decision</th>
                                <th scope="col">Publication</th>
                                <th scope="col">Decided</th>
                                <th scope="col" style="text-align: right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($decided as $workspace)
                                @php
                                    $decisionBadge = match ($workspace->status) {
                                        'approved' => 'sh-badge-success',
                                        'rejected' => 'sh-badge-warning',
                                        default => 'sh-badge-neutral',
                                    };
                                @endphp
                                <tr>
                                    <td>
                                        <strong style="font-size: 14px;">{{ $workspace->course_code }}</strong>
                                        <span class="sh-cell-note">{{ $workspace->title }}</span>
                                    </td>
                                    <td style="font-size: 13px;">{{ $workspace->program_key ?: '—' }}</td>
                                    <td>
                                        <span class="sh-badge {{ $decisionBadge }}">{{ $workspace->statusLabel() }}</span>
                                    </td>
                                    <td style="font-size: 13px;">
                                        @if($workspace->isPublished())
                                            <span class="sh-badge sh-badge-brand">Public</span>
                                            @if($workspace->isOfficial())
                                                <span class="sh-cell-note">Official</span>
                                            @endif
                                        @elseif($workspace->status === 'approved')
                                            <span class="sh-badge sh-badge-neutral">Private</span>
                                        @else
                                            <span class="sh-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="sh-muted" style="font-size: 13px; white-space: nowrap;">
                                        {{ $workspace->reviewed_at?->format('M d, Y · g:i A') ?? '—' }}
                                    </td>
                                    <td>
                                        <div class="sh-action-group" style="justify-content: flex-end;">
                                            <a class="sh-action-btn" href="{{ route('oversight.show', $workspace) }}">
                                                <i data-lucide="eye" aria-hidden="true"></i>
                                                View
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
@endsection
