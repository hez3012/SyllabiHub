@php
    $transitions = collect($package->availableTransitions())
        ->filter(fn (string $target): bool => $canMoveTo($package, $target)
            && ($target === \App\Models\TemplatePackage::STATUS_RETIRED || $package->supportsPreparation()));

    $canSetOfficialNow = $showOfficialAction
        && $canSetOfficial
        && ! $package->isRetired()
        && ! $package->isOfficial();

    $hasMore = $canSetOfficialNow || $transitions->isNotEmpty();
@endphp

<div class="sh-row" style="gap: 6px; flex-wrap: nowrap; justify-content: flex-end; align-items: center;">
    <a class="sh-icon-btn"
       href="{{ route('templates.download', $package) }}"
       title="Download snapshot"
       aria-label="Download {{ $package->file_name }}">
        <i data-lucide="download" aria-hidden="true"></i>
    </a>

    @unless($hasMore)
        <span class="sh-muted" style="font-size: 12px; white-space: nowrap;">Read-only</span>
    @endunless

    @if($canSetOfficialNow)
        <form method="POST" action="{{ route('templates.official', $package) }}">
            @csrf
            <button class="sh-btn sh-btn-secondary sh-btn-sm" type="submit">Set as official</button>
        </form>
    @endif

    @if($transitions->isNotEmpty())
        <div class="sh-menu" x-data="{ open: false }" @click.outside="open = false">
            <button class="sh-btn sh-btn-ghost sh-btn-sm" type="button"
                    @click="open = !open" :aria-expanded="open" aria-haspopup="true">
                Actions
                <i data-lucide="chevron-down" aria-hidden="true" style="width: 14px; height: 14px;"></i>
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
