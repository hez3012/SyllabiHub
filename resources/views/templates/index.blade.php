@extends('layouts.app')

@section('title', 'Templates')
@section('heading', 'Templates')

@php
    $readyStatus = \App\Models\TemplatePackage::STATUS_READY;
    $unsupportedStatus = \App\Models\TemplatePackage::STATUS_UNSUPPORTED_FORMAT;
    $retiredStatus = \App\Models\TemplatePackage::STATUS_RETIRED;
    $validatingStatus = \App\Models\TemplatePackage::STATUS_UNDER_VALIDATION;
    $preparingStatus = \App\Models\TemplatePackage::STATUS_UNDER_PREPARATION;

    $badge = fn (string $status): string => match ($status) {
        $readyStatus => 'sh-badge-success',
        $unsupportedStatus => 'sh-badge-danger',
        $retiredStatus => 'sh-badge-neutral',
        $validatingStatus, $preparingStatus => 'sh-badge-warning',
        default => 'sh-badge-info',
    };

    $outcomeBadge = fn (string $outcome): string => match ($outcome) {
        'created', 'restored' => 'sh-badge-success',
        'unchanged', 'draft' => 'sh-badge-neutral',
        'unsupported', 'failed' => 'sh-badge-danger',
        'missing', 'unresolved', 'removed' => 'sh-badge-warning',
        default => 'sh-badge-info',
    };

    $canMoveTo = function ($package, string $target) use ($canManageReadiness, $canPublish, $canRetire, $readyStatus, $retiredStatus): bool {
        return match ($target) {
            $readyStatus => $canPublish,
            $retiredStatus => $canRetire,
            default => $canManageReadiness,
        };
    };
@endphp

@section('content')
    <div class="sh-stack" x-data style="gap: var(--sh-space-6);">
        <div class="sh-row" style="justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap;">
            <div class="sh-stack" style="max-width: 620px; gap: 8px;">
                <span class="sh-eyebrow">Template and document management</span>
                <h1 class="sh-title-sm" style="font-size: 22px;">Course templates</h1>
                <p class="sh-muted" style="font-size: 13px; margin: 0;">
                    Source: the course-level file when one exists, otherwise the latest
                    <strong>Finalized</strong> file per program. Drafts are never used.
                </p>
            </div>

            <div class="sh-row" style="gap: 8px;">
                @if(! empty($retrievalReport))
                    <button class="sh-btn sh-btn-ghost sh-btn-sm" type="button" @click="$dispatch('open-retrieval')">
                        Last retrieval
                    </button>
                @endif

                @if($canSync)
                    <form method="POST" action="{{ route('templates.sync') }}"
                          x-data="{ busy: false }"
                          @submit="busy = true">
                        @csrf
                        <button class="sh-btn sh-btn-primary" type="submit" :disabled="busy" x-bind:aria-busy="busy">
                            <i data-lucide="refresh-cw" style="width: 16px; height: 16px;" aria-hidden="true"></i>
                            <span x-text="busy ? 'Retrieving…' : 'Retrieve from FRRS'">Retrieve from FRRS</span>
                        </button>
                    </form>
                @endif
            </div>
        </div>

        @if($groups->isEmpty())
            <div class="sh-card">
                <div class="sh-card-body">
                    <div class="sh-empty">
                        <div class="sh-empty-icon">
                            <i data-lucide="folder" aria-hidden="true"></i>
                        </div>
                        <div class="sh-empty-title">No course template stored yet.</div>
                        <div>
                            @if($canSync)
                                Retrieve the course templates from FRRS, then mark one official.
                            @else
                                A HAP administrator must retrieve and prepare the course templates.
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @else
            <div class="sh-table-wrap">
                <table class="sh-table">
                    <thead>
                        <tr>
                            <th scope="col">Course and program</th>
                            <th scope="col">Template file</th>
                            <th scope="col">Uploaded</th>
                            <th scope="col">Status</th>
                            <th scope="col">Versions</th>
                            <th scope="col" style="text-align: right;">Actions</th>
                        </tr>
                    </thead>

                    @foreach($groups as $group)
                        @php($primary = $group['primary'])

                        <tbody x-data="{ open: false }">
                            <tr>
                                <td>
                                    <strong style="font-size: 14px;">{{ $primary->course_code }}</strong>
                                    <span class="sh-cell-note">{{ $primary->course_subject }}</span>
                                    <span class="sh-badge sh-badge-neutral" style="margin-top: 6px;">
                                        {{ $primary->programLabel() }}
                                    </span>
                                </td>

                                <td>
                                    <div class="sh-file" style="gap: 8px;">
                                        <span class="sh-file-icon" style="width: 34px; height: 34px;" aria-hidden="true">
                                            <i data-lucide="folder" style="width: 17px; height: 17px;"></i>
                                        </span>
                                        <div class="sh-file-body">
                                            <div class="sh-file-name">{{ $primary->file_name }}</div>
                                            <span class="sh-cell-note">
                                                {{ strtoupper($primary->file_extension) }} ·
                                                {{ number_format($primary->byte_size / 1024, 1) }} KB ·
                                                {{ $primary->sourceLabel() }}
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <td class="sh-muted" style="font-size: 13px; white-space: nowrap;">
                                    {{ $primary->source_updated_at?->format('M d, Y') ?? '—' }}
                                </td>

                                <td>
                                    <span class="sh-badge {{ $badge($primary->readiness_status) }}">
                                        {{ $primary->statusLabel() }}
                                    </span>
                                    <span class="sh-cell-note" style="margin-top: 6px;">
                                        @if($primary->isOfficial())
                                            <span class="sh-badge sh-badge-brand">Official</span>
                                        @else
                                            <span class="sh-badge sh-badge-warning">Not official</span>
                                        @endif
                                    </span>
                                </td>

                                <td>
                                    @if($group['others']->isNotEmpty())
                                        <button class="sh-btn sh-btn-ghost sh-btn-sm" type="button"
                                                @click="open = !open" :aria-expanded="open">
                                            {{ $group['others']->count() }}
                                            {{ $group['others']->count() === 1 ? 'older version' : 'older versions' }}
                                            <i data-lucide="chevron-down" aria-hidden="true" style="width: 14px; height: 14px;"></i>
                                        </button>
                                    @else
                                        <span class="sh-muted" style="font-size: 13px;">—</span>
                                    @endif
                                </td>

                                <td>
                                    @include('templates._actions', ['package' => $primary, 'showOfficialAction' => true])
                                </td>
                            </tr>

                            @if($group['others']->isNotEmpty())
                                <tr x-show="open" x-cloak>
                                    <td colspan="6" style="background: var(--sh-surface-soft);">
                                        <table class="sh-table sh-table-compact sh-table-quiet">
                                            <thead>
                                                <tr>
                                                    <th scope="col">Version</th>
                                                    <th scope="col">Template file</th>
                                                    <th scope="col">Uploaded</th>
                                                    <th scope="col">Status</th>
                                                    <th scope="col" style="text-align: right;">Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($group['others'] as $other)
                                                    <tr>
                                                        <td class="sh-muted">#{{ $other->id }}</td>
                                                        <td>
                                                            <div class="sh-file-name" style="font-size: 13px;">
                                                                {{ $other->file_name }}
                                                            </div>
                                                            <span class="sh-cell-note">
                                                                {{ strtoupper($other->file_extension) }} ·
                                                                {{ number_format($other->byte_size / 1024, 1) }} KB
                                                            </span>
                                                        </td>
                                                        <td class="sh-muted" style="white-space: nowrap;">
                                                            {{ $other->source_updated_at?->format('M d, Y') ?? '—' }}
                                                        </td>
                                                        <td>
                                                            <span class="sh-badge {{ $badge($other->readiness_status) }}">
                                                                {{ $other->statusLabel() }}
                                                            </span>
                                                        </td>
                                                        <td>
                                                            @include('templates._actions', ['package' => $other, 'showOfficialAction' => true])
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    @endforeach
                </table>
            </div>
        @endif

        <div class="sh-page-help">
            <i data-lucide="info" aria-hidden="true" style="width: 15px; height: 15px;"></i>
            <span>
                Not sure what a status means?
                <button class="sh-link-button" type="button" @click="$dispatch('open-help')">
                    Read the template status guide
                </button>
            </span>
        </div>
    </div>

    {{-- Retrieval result modal ------------------------------------------------- --}}
    @if(! empty($retrievalReport))
        <div class="sh-modal-backdrop"
             x-data="{ open: {{ $openRetrievalModal ? 'true' : 'false' }} }"
             x-show="open"
             x-cloak
             @keydown.escape.window="open = false"
             @click.self="open = false"
             @open-retrieval.window="open = true"
             role="dialog"
             aria-modal="true"
             aria-labelledby="retrieval-title">
            <div class="sh-modal sh-modal-lg">
                <div class="sh-modal-head">
                    <div>
                        <h2 class="sh-modal-title" id="retrieval-title">Retrieval result</h2>
                        <div class="sh-modal-subtitle">
                            Latest run against FRRS. Closing this window does not change anything.
                        </div>
                    </div>

                    <button class="sh-icon-btn" type="button" @click="open = false" aria-label="Close">
                        <i data-lucide="x" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="sh-modal-body sh-stack" style="gap: var(--sh-space-4);">
                    @if(! empty($retrievalSummary))
                        <div class="sh-row" style="flex-wrap: wrap; gap: 6px;">
                            @foreach([
                                'created' => ['New', 'sh-badge-success'],
                                'restored' => ['Restored', 'sh-badge-success'],
                                'unchanged' => ['Up to date', 'sh-badge-neutral'],
                                'unsupported' => ['Needs DOCX', 'sh-badge-danger'],
                                'missing' => ['Unavailable', 'sh-badge-warning'],
                                'removed' => ['Removed', 'sh-badge-warning'],
                                'failed' => ['Failed', 'sh-badge-danger'],
                            ] as $key => $chip)
                                <span class="sh-badge {{ $chip[1] }}">
                                    {{ $chip[0] }} {{ $retrievalSummary[$key] ?? 0 }}
                                </span>
                            @endforeach
                        </div>
                    @endif

                    <div class="sh-status-list">
                        @foreach($retrievalReport as $row)
                            <div class="sh-status-row">
                                <div style="min-width: 0;">
                                    <div style="font-weight: 600; font-size: 13px;">
                                        {{ $row['course_code'] }}
                                        <span class="sh-muted" style="font-weight: 400;">· {{ $row['program'] }}</span>
                                    </div>
                                    <div class="sh-muted" style="font-size: 12px; margin-top: 2px;">
                                        {{ $row['message'] }}
                                    </div>
                                </div>
                                <span class="sh-badge {{ $outcomeBadge($row['outcome']) }}">
                                    {{ ucfirst($row['outcome']) }}
                                </span>
                            </div>
                        @endforeach
                    </div>

                    @if($removed->isNotEmpty())
                        <div class="sh-divider"></div>

                        <div>
                            <div class="sh-notice-title" style="margin-bottom: 8px;">Removed at source</div>
                            <p class="sh-muted" style="font-size: 13px; margin: 0 0 10px;">
                                These versions lost their FRRS source and are no longer official or pending.
                                They stay as history.
                            </p>
                            <div class="sh-status-list">
                                @foreach($removed as $package)
                                    <div class="sh-status-row">
                                        <div style="min-width: 0;">
                                            <div style="font-size: 13px;">
                                                <strong>{{ $package->course_code }}</strong>
                                                <span class="sh-muted">· {{ $package->programLabel() }}</span>
                                            </div>
                                            <div class="sh-muted" style="font-size: 12px; margin-top: 2px;">
                                                {{ $package->file_name }}
                                            </div>
                                        </div>
                                        <span class="sh-badge sh-badge-danger">Removed</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <div class="sh-modal-foot">
                    <button class="sh-btn sh-btn-secondary" type="button" @click="open = false">
                        Close
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Template status guide ------------------------------------------------- --}}
    <div class="sh-modal-backdrop"
         x-data="{ open: false }"
         x-show="open"
         x-cloak
         @keydown.escape.window="open = false"
         @click.self="open = false"
         @open-help.window="open = true"
         role="dialog"
         aria-modal="true"
         aria-labelledby="guide-title">
        <div class="sh-modal">
            <div class="sh-modal-head">
                <div>
                    <h2 class="sh-modal-title" id="guide-title">Template status guide</h2>
                    <div class="sh-modal-subtitle">What each status does inside SyllabiHub.</div>
                </div>

                <button class="sh-icon-btn" type="button" @click="open = false" aria-label="Close">
                    <i data-lucide="x" aria-hidden="true"></i>
                </button>
            </div>

            <div class="sh-modal-body sh-stack" style="gap: var(--sh-space-4);">
                <div class="sh-status-list">
                    @foreach(\App\Models\TemplatePackage::STATUS_MEANINGS as $status => $meaning)
                        <div class="sh-status-row">
                            <span class="sh-badge {{ $badge($status) }}">
                                {{ \App\Models\TemplatePackage::STATUS_LABELS[$status] }}
                            </span>
                            <span class="sh-muted" style="font-size: 12px; text-align: right; max-width: 62%;">
                                {{ $meaning }}
                            </span>
                        </div>
                    @endforeach
                </div>

                <div class="sh-divider"></div>

                <p class="sh-muted" style="font-size: 13px; margin: 0;">
                    <strong>Ready for Faculty Use</strong> and <strong>Official</strong> are different things.
                    Readiness says how prepared a template is. <strong>Official</strong> decides which version
                    faculty get by default. Only one version per course and program can be official.
                </p>
            </div>

            <div class="sh-modal-foot">
                <button class="sh-btn sh-btn-secondary" type="button" @click="open = false">
                    Close
                </button>
            </div>
        </div>
    </div>
@endsection
