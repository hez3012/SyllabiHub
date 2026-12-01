@php
    $transitions = collect($package->availableTransitions())
        ->filter(fn (string $target): bool => $canMoveTo($package, $target)
            && ($target === \App\Models\TemplatePackage::STATUS_RETIRED || $package->supportsPreparation()));

    $canSetOfficialNow = $showOfficialAction
        && $canSetOfficial
        && $package->isReady()
        && $package->blocked_reason === null
        && ! $package->isRemoved()
        && ! $package->isOfficial();

    $canRevokeOfficialNow = $showOfficialAction
        && $canSetOfficial
        && $package->isOfficial();

    $canRestoreNow = $package->isRetired() && $canManageReadiness;
    $canDeleteNow = ($package->isRetired() || $package->isRemoved()) && $canDelete;
@endphp

<div class="sh-action-group">
    <a class="sh-action-btn" href="{{ route('templates.download', $package) }}" title="Download snapshot">
        <i data-lucide="download" aria-hidden="true"></i>
        Download
    </a>

    @if($canSetOfficialNow)
        <button class="sh-action-btn" type="button"
                @click="$dispatch('confirm-official', {
                    url: '{{ route('templates.official', $package) }}',
                    course: @js($package->course_code),
                    program: @js($package->programLabel()),
                    file: @js($package->file_name)
                })">
            <i data-lucide="check" aria-hidden="true"></i>
            Make official
        </button>
    @endif

    @if($canRevokeOfficialNow)
        <button class="sh-action-btn" type="button"
                @click="$dispatch('confirm-official-revoke', {
                    url: '{{ route('templates.official.revoke', $package) }}',
                    course: @js($package->course_code),
                    program: @js($package->programLabel()),
                    file: @js($package->file_name)
                })">
            <i data-lucide="x-circle" aria-hidden="true"></i>
            Remove official
        </button>
    @endif

    @if($canRestoreNow)
        <form method="POST" action="{{ route('templates.restore', $package) }}">
            @csrf
            <button class="sh-action-btn" type="submit">
                <i data-lucide="rotate-ccw" aria-hidden="true"></i>
                Restore
            </button>
        </form>
    @endif

    @if($canDeleteNow)
        <button class="sh-action-btn sh-action-btn-danger" type="button"
                @click="$dispatch('confirm-delete', {
                    url: '{{ route('templates.destroy', $package) }}',
                    label: @js($package->course_code.' · '.$package->programLabel().' · '.$package->file_name)
                })">
            <i data-lucide="trash-2" aria-hidden="true"></i>
            Delete
        </button>
    @endif

    @if($transitions->isNotEmpty())
        <div class="sh-menu" x-data="{ open: false }" @click.outside="open = false">
            <button class="sh-action-btn" type="button"
                    @click="open = !open" :aria-expanded="open" aria-haspopup="true">
                Actions
                <i data-lucide="chevron-down" aria-hidden="true"></i>
            </button>

            <div class="sh-menu-panel" x-show="open" x-cloak>
                @foreach($transitions as $target)
                    <form method="POST" action="{{ route('templates.readiness', $package) }}">
                        @csrf
                        <input type="hidden" name="status" value="{{ $target }}">
                        <button class="sh-menu-item" type="submit">
                            {{ \App\Models\TemplatePackage::TRANSITION_LABELS[$target] ?? $target }}
                        </button>
                    </form>
                @endforeach
            </div>
        </div>
    @endif
</div>
