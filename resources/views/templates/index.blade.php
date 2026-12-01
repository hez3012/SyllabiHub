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
    $pendingCount = $archived->where('readiness_status', '!=', $retiredStatus)->count();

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
            <div class="sh-stack" style="max-width: 620px; gap: 8px;">
                <span class="sh-eyebrow">Template and document management</span>
                <h1 class="sh-title-sm" style="font-size: 22px;">Course templates</h1>
                <p class="sh-muted" style="font-size: 14px;">
                    FRRS stays the source of truth for HAP master templates. SyllabiHub stores a private
                    snapshot of each template and tracks its own readiness lifecycle.
                </p>
            </div>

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

        <div class="sh-notice sh-notice-info">
            <div>
                <div class="sh-notice-title">Where SyllabiHub gets the file</div>
                <div>
                    A course-level template file is used first. When a course has none, SyllabiHub falls
                    back to the latest <strong>Finalized</strong> syllabus file for each program. Draft
                    files are never retrieved. Only a <strong>.docx</strong> source can move forward.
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

        <section class="sh-stack" style="gap: var(--sh-space-4);">
            <div class="sh-row" style="justify-content: space-between;">
                <h2 class="sh-title-sm" style="font-size: 16px;">Official templates</h2>
                <span class="sh-badge sh-badge-neutral">{{ $official->count() }}</span>
            </div>

            @if($official->isEmpty())
                <div class="sh-card">
                    <div class="sh-card-body">
                        <div class="sh-empty">
                            <div class="sh-empty-icon">
                                <i data-lucide="folder" aria-hidden="true"></i>
                            </div>
                            <div class="sh-empty-title">No official template stored yet.</div>
                            <div>
                                @if($pendingCount > 0)
                                    {{ $pendingCount }} retrieved
                                    {{ $pendingCount === 1 ? 'version is' : 'versions are' }} waiting below.
                                    Use <strong>Set as official</strong> on one of them.
                                @elseif($canSync)
                                    Retrieve the course templates from FRRS, then mark one official.
                                @else
                                    A HAP administrator must retrieve and prepare the course templates.
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @else
                <div class="sh-card-grid">
                    @foreach($official as $package)
                        @include('templates._card', ['package' => $package, 'showOfficialAction' => false])
                    @endforeach
                </div>
            @endif
        </section>

        <section class="sh-stack" style="gap: var(--sh-space-4);">
            <div class="sh-row" style="justify-content: space-between;">
                <h2 class="sh-title-sm" style="font-size: 16px;">Pending and archived versions</h2>
                <span class="sh-badge sh-badge-neutral">{{ $archived->count() }}</span>
            </div>

            @if($archived->isEmpty())
                <div class="sh-card">
                    <div class="sh-card-body">
                        <p class="sh-muted" style="font-size: 14px; margin: 0;">
                            No pending or archived versions. A retrieved template appears here until an
                            admin marks it official, and an older official version appears here after a
                            newer one replaces it.
                        </p>
                    </div>
                </div>
            @else
                <div class="sh-card-grid">
                    @foreach($archived as $package)
                        @include('templates._card', ['package' => $package, 'showOfficialAction' => true])
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
