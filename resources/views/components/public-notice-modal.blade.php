@php
    $publicNotice = app(\App\Support\Maintenance\MaintenanceService::class)->noticeMessage();
@endphp

@if($publicNotice !== null)
    <div class="sh-modal-backdrop"
         x-data="{ open: true }"
         x-show="open" x-cloak
         @keydown.escape.window="open = false"
         @click.self="open = false"
         role="dialog" aria-modal="true" aria-labelledby="public-notice-title">
        <div class="sh-modal">
            <div class="sh-modal-head">
                <div>
                    <h2 class="sh-modal-title" id="public-notice-title">Scheduled maintenance</h2>
                    <div class="sh-modal-subtitle">A short message from the SyllabiHub team.</div>
                </div>
                <button class="sh-icon-btn" type="button" @click="open = false" aria-label="Close">
                    <i data-lucide="x" aria-hidden="true"></i>
                </button>
            </div>

            <div class="sh-modal-body">
                <p style="margin: 0; font-size: 14px; line-height: 1.6;">{{ $publicNotice }}</p>
            </div>

            <div class="sh-modal-foot">
                <button class="sh-btn sh-btn-primary" type="button" @click="open = false">
                    Continue
                </button>
            </div>
        </div>
    </div>
@endif
