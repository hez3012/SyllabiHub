@extends('layouts.app')

@section('title', 'System configuration')
@section('heading', 'System configuration')

@section('content')
    <div class="sh-stack" style="gap: var(--sh-space-6); max-width: 980px;">
        <div class="sh-stack" style="gap: 8px;">
            <span class="sh-eyebrow">Operations</span>
            <h1 class="sh-title-sm" style="font-size: 22px;">System configuration</h1>
            <p class="sh-muted" style="font-size: 13px; margin: 0;">
                Read-only status plus a small allow-listed set of text settings. Secrets are never shown;
                only whether they are configured.
            </p>
        </div>

        <section class="sh-stack" style="gap: var(--sh-space-3);">
            <h2 class="sh-title-sm" style="font-size: 16px;">Environment</h2>

            <div class="sh-table-scroll">
                <table class="sh-table">
                    <thead>
                        <tr>
                            <th scope="col">Setting</th>
                            <th scope="col">Current</th>
                            <th scope="col">Note</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($status as [$label, $value, $note])
                            <tr>
                                <td style="font-size: 13px;">{{ $label }}</td>
                                <td style="font-size: 13px;"><span class="sh-mono">{{ $value }}</span></td>
                                <td class="sh-muted" style="font-size: 12px;">{{ $note }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <form method="POST" action="{{ route('system-config.update') }}" class="sh-card">
            @csrf

            <div class="sh-card-body sh-stack" style="gap: var(--sh-space-5);">
                <section class="sh-stack" style="gap: 8px;">
                    <h2 class="sh-title-sm" style="font-size: 15px;">Public catalogue introduction</h2>
                    <p class="sh-muted" style="font-size: 12px; margin: 0;">
                        Shown under “Published syllabi.” on the anonymous catalogue.
                    </p>
                    <textarea class="sh-textarea" name="public_intro" rows="3" maxlength="300"
                              @disabled(! $canManage)>{{ $values['public_intro'] }}</textarea>
                </section>

                <section class="sh-stack" style="gap: 8px;">
                    <h2 class="sh-title-sm" style="font-size: 15px;">Workspace introduction</h2>
                    <p class="sh-muted" style="font-size: 12px; margin: 0;">
                        Shown at the top of the syllabus workspace.
                    </p>
                    <textarea class="sh-textarea" name="workspace_intro" rows="3" maxlength="300"
                              @disabled(! $canManage)>{{ $values['workspace_intro'] }}</textarea>
                </section>

                <section class="sh-stack" style="gap: 8px;">
                    <h2 class="sh-title-sm" style="font-size: 15px;">Support contact</h2>
                    <p class="sh-muted" style="font-size: 12px; margin: 0;">
                        Shown in the public footer. Never a password or a secret.
                    </p>
                    <input class="sh-input" type="text" name="support_contact" maxlength="120"
                           value="{{ $values['support_contact'] }}" @disabled(! $canManage)>
                </section>
            </div>

            <div style="display: flex; justify-content: flex-end; padding: 12px 16px; border-top: 1px solid var(--sh-border);">
                @if($canManage)
                    <button class="sh-btn sh-btn-primary sh-btn-sm" type="submit">Save configuration</button>
                @else
                    <span class="sh-cell-note">Only a Super Admin can change these values.</span>
                @endif
            </div>
        </form>
    </div>
@endsection
