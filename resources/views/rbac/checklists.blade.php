@extends('layouts.app')

@section('title', 'Role permissions')
@section('heading', 'Role permissions')

@section('content')
    <div class="sh-stack">
        <div class="sh-stack" style="max-width: 720px; gap: 8px;">
            <span class="sh-eyebrow">Access control</span>
            <h1 class="sh-title-sm" style="font-size: 22px;">Role permissions</h1>
            <p class="sh-muted" style="font-size: 13px; margin: 0;">
                Choose what each role can do by default. Only the Super Admin can change this list.
                Protected keys decide who may manage permissions, so they stay locked.
            </p>
        </div>

        <div class="sh-row">
            @foreach($profiles as $p)
                <a class="sh-btn {{ $p === $profile ? 'sh-btn-primary' : 'sh-btn-secondary' }} sh-btn-sm"
                   href="{{ route('rbac.checklists', ['profile' => $p]) }}">
                    {{ ucfirst($p) }}
                </a>
            @endforeach
        </div>

        @if($profileLocked)
            <div class="sh-notice sh-notice-warning" style="margin: 0;">
                <div>
                    <div class="sh-notice-title">{{ ucfirst($profile) }} permissions are locked</div>
                    <div>
                        Admin and Super Admin permissions cannot be changed here. Only the Faculty and
                        Director role checklists are editable.
                    </div>
                </div>
            </div>
        @endif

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
                                        <div class="sh-muted" style="font-size: 12px;">
                                            {{ $definition['description'] }}
                                        </div>
                                    </div>
                                    <div class="sh-row">
                                        @if($definition['protected'])
                                            <span class="sh-badge sh-badge-warning">Locked</span>
                                            <input type="hidden" name="permissions[{{ $key }}]" value="{{ $defaults[$key] ?? 'deny' }}">
                                            <span class="sh-badge sh-badge-neutral">{{ $defaults[$key] ?? 'deny' }}</span>
                                        @else
                                            <select class="sh-select" name="permissions[{{ $key }}]" style="width: 130px;"
                                                    @disabled($profileLocked)>
                                                <option value="allow" @selected(($defaults[$key] ?? 'deny') === 'allow')>Allowed</option>
                                                <option value="deny" @selected(($defaults[$key] ?? 'deny') === 'deny')>Not allowed</option>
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
                @if($profileLocked)
                    <span class="sh-cell-note">This checklist is locked and cannot be saved.</span>
                @else
                    <button class="sh-btn sh-btn-primary" type="submit">
                        Save {{ ucfirst($profile) }} permissions
                    </button>
                @endif
            </div>
        </form>
    </div>
@endsection
