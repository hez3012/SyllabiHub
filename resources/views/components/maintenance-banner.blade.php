@php
    $maintenanceNotice = app(\App\Support\Maintenance\MaintenanceService::class)->noticeMessage();
@endphp

@if($maintenanceNotice !== null)
    <div class="sh-notice sh-notice-warning" role="status" style="margin: 0 0 var(--sh-space-4);">
        <div>
            <div class="sh-notice-title">Scheduled maintenance</div>
            <div>{{ $maintenanceNotice }}</div>
        </div>
    </div>
@endif
