@php
    $isDocx = $package->file_extension === 'docx';
    $isRemoved = $package->isRemoved();
@endphp

<article class="sh-package-card">
    <div class="sh-package-card-head">
        @if($isRemoved)
            <span class="sh-badge sh-badge-danger">Source removed</span>
        @else
            <span class="sh-badge {{ $badge($package->readiness_status) }}">
                {{ $package->statusLabel() }}
            </span>
        @endif

        <span class="sh-badge {{ $isDocx ? 'sh-badge-neutral' : 'sh-badge-danger' }}">
            {{ strtoupper($package->file_extension) }}
        </span>
    </div>

    <div class="sh-file">
        <span class="sh-file-icon" aria-hidden="true">
            <i data-lucide="folder"></i>
        </span>
        <div class="sh-file-body">
            <div class="sh-file-name">{{ $package->file_name }}</div>
            <div class="sh-file-meta">
                <span>
                    <i data-lucide="calendar-days" aria-hidden="true"></i>
                    Uploaded {{ $package->source_updated_at?->format('M d, Y') ?? 'date unknown' }}
                </span>
                <span>{{ number_format($package->byte_size / 1024, 1) }} KB</span>
            </div>
        </div>
    </div>

    <div class="sh-stack" style="gap: 6px;">
        <div class="sh-row" style="gap: 6px; flex-wrap: wrap;">
            <strong style="font-size: 14px;">{{ $package->course_code }}</strong>
            <span class="sh-muted" style="font-size: 13px;">{{ $package->course_subject }}</span>
        </div>
        <div class="sh-row" style="gap: 6px; flex-wrap: wrap;">
            <span class="sh-badge sh-badge-neutral">{{ $package->programLabel() }}</span>
            <span class="sh-muted" style="font-size: 12px;">{{ $package->sourceLabel() }}</span>
        </div>
    </div>

    @if($isRemoved)
        <div class="sh-muted" style="font-size: 12px; margin: 0;">
            Deleted in FRRS on {{ $package->source_removed_at?->format('M d, Y') }}. It is no longer
            official or pending.
        </div>
    @elseif($package->blocked_reason === \App\Models\TemplatePackage::BLOCKED_NOT_DOCX)
        <div class="sh-error" style="font-size: 12px; margin: 0;">
            DOCX required — this source cannot be prepared or published.
        </div>
    @elseif($package->blocked_reason === \App\Models\TemplatePackage::BLOCKED_NO_PROGRAM)
        <div class="sh-muted" style="font-size: 12px; margin: 0;">
            Program unresolved in FRRS. Readiness is blocked until the course is mapped to a program.
        </div>
    @else
        <div class="sh-muted" style="font-size: 12px; margin: 0;">
            {{ \App\Models\TemplatePackage::STATUS_MEANINGS[$package->readiness_status] ?? '' }}
        </div>
    @endif

    <div class="sh-package-actions">
        <a class="sh-btn sh-btn-ghost sh-btn-sm" href="{{ route('templates.download', $package) }}">
            <i data-lucide="download" aria-hidden="true" style="width: 14px; height: 14px;"></i>
            Download snapshot
        </a>

        @if(! $isRemoved)
            @if($showOfficialAction && $canSetOfficial && ! $package->isRetired())
                <form method="POST" action="{{ route('templates.official', $package) }}">
                    @csrf
                    <button class="sh-btn sh-btn-secondary sh-btn-sm" type="submit">
                        <i data-lucide="check" aria-hidden="true" style="width: 14px; height: 14px;"></i>
                        Set as official
                    </button>
                </form>
            @endif

            @foreach($package->availableTransitions() as $target)
                @continue(! $canMoveTo($package, $target))
                @continue($target !== \App\Models\TemplatePackage::STATUS_RETIRED && ! $package->supportsPreparation())

                <form method="POST" action="{{ route('templates.readiness', $package) }}">
                    @csrf
                    <input type="hidden" name="status" value="{{ $target }}">
                    <button class="sh-btn sh-btn-ghost sh-btn-sm" type="submit">
                        <i data-lucide="arrow-right" aria-hidden="true" style="width: 14px; height: 14px;"></i>
                        {{ \App\Models\TemplatePackage::TRANSITION_LABELS[$target] ?? ('Move to '.$target) }}
                    </button>
                </form>
            @endforeach
        @endif
    </div>
</article>
