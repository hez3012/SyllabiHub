@extends('layouts.app')

@section('title', 'User permissions')
@section('heading', 'User permissions')

@section('content')
    <div class="sh-stack" style="gap: var(--sh-space-5);">
        <div class="sh-stack" style="max-width: 720px; gap: 8px;">
            <span class="sh-eyebrow">Access control</span>
            <h1 class="sh-title-sm" style="font-size: 22px;">User permissions</h1>
            <p class="sh-muted" style="font-size: 13px; margin: 0;">
                Choose an account, then adjust that account's checklist. The Super Admin owns the
                global role defaults; here you only change one account. Anything left at the default
                follows the role.
            </p>
        </div>

        <div class="sh-table-scroll">
            <table class="sh-table">
                <thead>
                    <tr>
                        <th scope="col">Account</th>
                        <th scope="col">Roles</th>
                        <th scope="col">Last seen</th>
                        <th scope="col" style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($identities as $identity)
                        @php
                            $roles = $identity->contexts->pluck('role_key')->filter()->unique()->values();
                            $manageable = $roles->intersect(['faculty', 'director'])->isNotEmpty();
                        @endphp
                        <tr>
                            <td>
                                <strong style="font-size: 13px;">{{ $identity->subject }}</strong>
                                <span class="sh-cell-note">{{ $identity->issuer }}</span>
                            </td>
                            <td>
                                @forelse($roles as $role)
                                    <span class="sh-badge sh-badge-neutral">{{ ucfirst($role) }}</span>
                                @empty
                                    <span class="sh-muted" style="font-size: 12px;">No role yet</span>
                                @endforelse
                            </td>
                            <td class="sh-muted" style="font-size: 12px; white-space: nowrap;">
                                {{ $identity->last_seen_at?->format('M d, Y · g:i A') ?? '—' }}
                            </td>
                            <td style="text-align: right;">
                                @if($manageable)
                                    <a class="sh-action-btn" href="{{ route('rbac.users.show', $identity) }}">
                                        <i data-lucide="list-checks" aria-hidden="true"></i>
                                        Open permissions
                                    </a>
                                @else
                                    <span class="sh-cell-note" style="white-space: nowrap;">
                                        Locked · role checklist only
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="sh-muted" style="font-size: 13px;">
                                No account has signed in yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
