@extends('layouts.app')

@section('title', 'Permission checklists')
@section('heading', 'Permission checklists')

@section('content')
    <div class="sh-stack">
        <p class="sh-lead">
            Global role defaults. Only the mapped Super Admin can edit these.
            Protected governance keys are locked.
        </p>

        <div class="sh-row">
            @foreach($profiles as $p)
                <a class="sh-btn {{ $p === $profile ? 'sh-btn-primary' : 'sh-btn-secondary' }} sh-btn-sm"
                   href="{{ route('rbac.checklists', ['profile' => $p]) }}">
                    {{ ucfirst($p) }}
                </a>
            @endforeach
        </div>

        <form method="POST" action="{{ route('rbac.checklists.update') }}" class="sh-stack">
            @csrf
            <input type="hidden" name="profile" value="{{ $profile }}">

            @foreach($categories as $categoryKey => $categoryLabel)
                <section class="sh-card">
                    <div class="sh-card-head">
                        <h2 class="sh-title-sm">{{ $categoryLabel }}</h2>
                        <span class="sh-badge sh-badge-neutral">{{ ucfirst($profile) }}</span>
                    </div>
                    <div class="sh-card-body">
                        @foreach($keys as $key => $definition)
                            @if($definition['category'] === $categoryKey)
                                <div class="sh-status-row">
                                    <div>
                                        <div><strong>{{ $definition['label'] }}</strong></div>
                                        <div class="sh-muted sh-mono" style="font-size: 12px;">
                                            {{ $key }} · {{ $definition['scope'] }}
                                        </div>
                                    </div>
                                    <div class="sh-row">
                                        @if($definition['protected'])
                                            <span class="sh-badge sh-badge-warning">Protected</span>
                                            <input type="hidden" name="permissions[{{ $key }}]" value="{{ $defaults[$key] ?? 'deny' }}">
                                            <span class="sh-badge sh-badge-neutral">{{ $defaults[$key] ?? 'deny' }}</span>
                                        @else
                                            <select class="sh-select" name="permissions[{{ $key }}]" style="width: 130px;">
                                                <option value="allow" @selected(($defaults[$key] ?? 'deny') === 'allow')>Allow</option>
                                                <option value="deny" @selected(($defaults[$key] ?? 'deny') === 'deny')>Deny</option>
                                            </select>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </section>
            @endforeach

            <div>
                <button class="sh-btn sh-btn-primary" type="submit">
                    Save {{ ucfirst($profile) }} checklist
                </button>
            </div>
        </form>
    </div>
@endsection
