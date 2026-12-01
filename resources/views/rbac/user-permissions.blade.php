@extends('layouts.app')

@section('title', 'User permissions')
@section('heading', 'User permissions')

@section('content')
    <div class="sh-stack" style="gap: var(--sh-space-5);">
        <div class="sh-stack" style="gap: 6px;">
            <a class="sh-btn sh-btn-ghost sh-btn-sm" href="{{ route('rbac.users') }}" style="align-self: flex-start;">
                <i data-lucide="arrow-left" aria-hidden="true" style="width: 15px; height: 15px;"></i>
                All accounts
            </a>
            <h1 class="sh-title-sm" style="font-size: 20px;">Account {{ $identity->subject }}</h1>
            <span class="sh-muted" style="font-size: 12px;">{{ $identity->issuer }}</span>
            <p class="sh-muted" style="font-size: 13px; margin: 6px 0 0; max-width: 640px;">
                Adjust what this account can do in the selected role. Values left at the default follow
                the role. Admin and Super Admin permissions are locked and are managed only through the
                role checklist.
            </p>
        </div>

        @if($roles->isNotEmpty())
            <div class="sh-row" style="gap: 8px; flex-wrap: wrap;">
                @foreach($roles as $availableRole)
                    <a class="sh-btn {{ $availableRole === $role ? 'sh-btn-primary' : 'sh-btn-secondary' }} sh-btn-sm"
                       href="{{ route('rbac.users.show', ['identity' => $identity->id, 'role' => $availableRole]) }}">
                        {{ ucfirst($availableRole) }}
                    </a>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('rbac.users.update', $identity) }}" class="sh-stack">
            @csrf
            <input type="hidden" name="role" value="{{ $role }}">

            @foreach($categories as $categoryKey => $categoryLabel)
                <section class="sh-card">
                    <div class="sh-card-head">
                        <h2 class="sh-title-sm">{{ $categoryLabel }}</h2>
                        <span class="sh-badge sh-badge-neutral">{{ ucfirst($role) }}</span>
                    </div>
                    <div class="sh-card-body">
                        @foreach($keys as $key => $definition)
                            @if($definition['category'] === $categoryKey)
                                <div class="sh-status-row">
                                    <div>
                                        <div><strong>{{ $definition['label'] }}</strong></div>
                                        <div class="sh-muted" style="font-size: 12px;">
                                            {{ $definition['description'] }}
                                            @if(array_key_exists($key, $overrides))
                                                <span class="sh-badge sh-badge-warning" style="margin-left: 6px;">Changed for this account</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="sh-row">
                                        @if($definition['protected'])
                                            <span class="sh-badge sh-badge-warning">Locked</span>
                                            <input type="hidden" name="permissions[{{ $key }}]" value="{{ $effective[$key] }}">
                                            <span class="sh-badge sh-badge-neutral">{{ $effective[$key] }}</span>
                                        @else
                                            <select class="sh-select" name="permissions[{{ $key }}]" style="width: 140px;">
                                                <option value="allow" @selected($effective[$key] === 'allow')>Allowed</option>
                                                <option value="deny" @selected($effective[$key] === 'deny')>Not allowed</option>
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
                    Save {{ ucfirst($role) }} permissions for this account
                </button>
            </div>
        </form>
    </div>
@endsection
