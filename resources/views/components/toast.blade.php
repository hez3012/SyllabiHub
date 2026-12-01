{{--
    Top-right toast notifications.

    Success and info messages auto-dismiss with a countdown bar; warnings and
    errors stay until the user dismisses them so nothing important disappears.
--}}
@php
    $toasts = [];

    if (session('status')) {
        $toasts[] = ['type' => 'success', 'message' => session('status'), 'auto' => true, 'duration' => 15000];
    }

    if (session('warning')) {
        $toasts[] = ['type' => 'warning', 'message' => session('warning'), 'auto' => true, 'duration' => 15000];
    }

    if (session('error')) {
        $toasts[] = ['type' => 'danger', 'message' => session('error'), 'auto' => false, 'duration' => 0];
    }

    if ($errors->any()) {
        $toasts[] = ['type' => 'danger', 'message' => $errors->first(), 'auto' => false, 'duration' => 0];
    }

    $titles = [
        'success' => 'Done',
        'warning' => 'Needs attention',
        'danger' => 'Action not completed',
        'info' => 'Notice',
    ];

    $icons = [
        'success' => 'check-circle-2',
        'warning' => 'triangle-alert',
        'danger' => 'circle-alert',
        'info' => 'info',
    ];
@endphp

@if($toasts !== [])
    <div class="sh-toast-stack" aria-live="polite" aria-atomic="false">
        @foreach($toasts as $toast)
            <div
                class="sh-toast sh-toast-{{ $toast['type'] }}"
                role="{{ $toast['type'] === 'danger' ? 'alert' : 'status' }}"
                x-data="{ open: true }"
                @if($toast['auto'])
                    x-init="setTimeout(() => { open = false }, {{ $toast['duration'] }})"
                @endif
                x-show="open"
                x-transition:enter="sh-toast-enter"
                x-transition:enter-start="sh-toast-enter-start"
                x-transition:enter-end="sh-toast-enter-end"
                x-transition:leave="sh-toast-leave"
                x-transition:leave-start="sh-toast-leave-start"
                x-transition:leave-end="sh-toast-leave-end"
            >
                <span class="sh-toast-icon">
                    <i data-lucide="{{ $icons[$toast['type']] }}" aria-hidden="true"></i>
                </span>

                <div class="sh-toast-body">
                    <div class="sh-toast-title">{{ $titles[$toast['type']] }}</div>
                    <div class="sh-toast-message">{{ $toast['message'] }}</div>
                </div>

                <button
                    type="button"
                    class="sh-toast-close"
                    aria-label="Dismiss notification"
                    @click="open = false"
                >
                    <i data-lucide="x" aria-hidden="true" style="width: 16px; height: 16px;"></i>
                </button>

                @if($toast['auto'])
                    <div class="sh-toast-progress" style="animation-duration: {{ $toast['duration'] }}ms;"></div>
                @endif
            </div>
        @endforeach
    </div>
@endif
