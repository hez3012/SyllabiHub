@extends('layouts.app')

@section('title', 'Templates')
@section('heading', 'Templates')

@php
    $readyStatus = \App\Models\TemplatePackage::STATUS_READY;
    $unsupportedStatus = \App\Models\TemplatePackage::STATUS_UNSUPPORTED_FORMAT;
    $retiredStatus = \App\Models\TemplatePackage::STATUS_RETIRED;
    $validatingStatus = \App\Models\TemplatePackage::STATUS_UNDER_VALIDATION;
    $preparingStatus = \App\Models\TemplatePackage::STATUS_UNDER_PREPARATION;
    $officialSlot = \App\Models\TemplatePackage::OFFICIAL_SLOT;

    $badge = fn (string $status): string => match ($status) {
        $readyStatus => 'sh-badge-success',
        $unsupportedStatus => 'sh-badge-danger',
        $retiredStatus => 'sh-badge-neutral',
        $validatingStatus, $preparingStatus => 'sh-badge-warning',
        default => 'sh-badge-info',
    };

    $all = $official->concat($archived);
    $pairs = $all->groupBy(fn ($package): string => $package->course_code.'|'.$package->program_key);
    $missingOfficial = $pairs->filter(
        fn ($group) => $group->where('official_slot', $officialSlot)->isEmpty()
    );

    $canMoveTo = function ($package, string $target) use ($canManageReadiness, $canPublish, $canRetire, $readyStatus, $retiredStatus): bool {
        return match ($target) {
            $readyStatus => $canPublish,
            $retiredStatus => $canRetire,
            default => $canManageReadiness,
        };
    };
@endphp

@section('content')
    <div class="sh-stack" style="gap: var(--sh-space-6);">
        <div class="sh-row" style="justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap;">
            <div class="sh-stack" style="max-width: 640px; gap: 8px;">
                <span class="sh-eyebrow">Template and document management</span>
                <h1 class="sh-title-sm" style="font-size: 22px;">Course templates</h1>
                <p class="sh-muted" style="font-size: 14px;">
                    FRRS stays the source of truth for HAP master templates. SyllabiHub stores a private
                    snapshot of each template and tracks its own readiness lifecycle.
                </p>
            </div>

            @if($canSync)
                <form method="POST" action="{{ route('templates.sync') }}">
                    @csrf
                    <button class="sh-btn sh-btn-primary" type="submit">
                        <i data-lucide="refresh-cw" style="width: 16px; height: 16px;" aria-hidden="true"></i>
                        Retrieve from FRRS
                    </button>
                </form>
            @endif
        </div>

        <div class="sh-notice sh-notice-info">
            <div>
                <div class="sh-notice-title">FRRS remains authoritative</div>
                <div>
                    A SyllabiHub readiness status never changes FRRS's official template status.
                    Only a <strong>.docx</strong> source can be prepared and marked Ready for Faculty Use.
                    PDF and DOC templates stay archived as unsupported format.
                </div>
            </div>
        </div>

        @if($missingOfficial->isNotEmpty())
            <div class="sh-notice sh-notice-warning">
                <div>
                    <div class="sh-notice-title">No official template yet</div>
                    <div>
                        {{ $missingOfficial->count() }} course and program
                        {{ $missingOfficial->count() === 1 ? 'pair has' : 'pairs have' }} no official
                        template. Faculty workspaces will not default to a template until one is marked official.
                    </div>
                </div>
            </div>
        @endif

        <section class="sh-card">
            <div class="sh-card-head">
                <h2 class="sh-title-sm">Official templates</h2>
                <span class="sh-badge sh-badge-neutral">{{ $official->count() }}</span>
            </div>

            @if($official->isEmpty())
                <div class="sh-card-body">
                    <div class="sh-empty">
                        <div class="sh-empty-icon">
                            <i data-lucide="file-stack" aria-hidden="true"></i>
                        </div>
                        <div class="sh-empty-title">No official template stored yet.</div>
                        <div>
                            @if($canSync)
                                Retrieve the course templates from FRRS, then mark one official.
                            @else
                                A HAP administrator must retrieve and prepare the course templates.
                            @endif
                        </div>
                    </div>
                </div>
            @else
                @include('templates._table', ['packages' => $official, 'showOfficialAction' => false])
            @endif
        </section>

        <details class="sh-card">
            <summary style="cursor: pointer; padding: var(--sh-space-4) var(--sh-space-5); display: flex; align-items: center; justify-content: space-between;">
                <span class="sh-title-sm" style="font-size: 15px;">Archived and pending versions</span>
                <span class="sh-badge sh-badge-neutral">{{ $archived->count() }}</span>
            </summary>

            @if($archived->isEmpty())
                <div class="sh-card-body">
                    <p class="sh-muted" style="font-size: 14px;">
                        No archived versions. Older versions appear here after a newer one is marked official.
                    </p>
                </div>
            @else
                @include('templates._table', ['packages' => $archived, 'showOfficialAction' => true])
            @endif
        </details>
    </div>
@endsection
