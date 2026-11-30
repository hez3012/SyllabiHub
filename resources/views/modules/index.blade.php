@extends('layouts.app')

@section('title', 'Modules')
@section('heading', 'Modules')

@section('content')
    <div class="sh-stack">
        <p class="sh-lead">
            The modules available to your mapped profile. Planned modules are listed honestly and
            contain no fake controls.
        </p>

        <div class="row g-4">
            @foreach($modules as $key => $module)
                <div class="col-md-6 col-xl-4">
                    <article class="sh-card h-100">
                        <div class="sh-card-body sh-stack">
                            <div class="sh-row" style="justify-content: space-between;">
                                <span class="sh-badge {{ $module['status'] === 'ACTIVE' ? 'sh-badge-success' : 'sh-badge-neutral' }}">
                                    {{ $module['status'] }}
                                </span>
                                <span class="sh-muted" style="font-size: 12px;">{{ $module['phase'] }}</span>
                            </div>
                            <h3 class="sh-title-sm">{{ $module['label'] }}</h3>
                            <p class="sh-muted" style="font-size: 14px;">{{ $module['description'] }}</p>
                            <div style="margin-top: auto;">
                                <a class="sh-btn sh-btn-secondary sh-btn-sm" href="{{ route('modules.show', $key) }}">
                                    Open module
                                </a>
                            </div>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
    </div>
@endsection
