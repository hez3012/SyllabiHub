@extends('layouts.app')

@section('title', 'Maintenance')
@section('heading', 'Maintenance')

@section('content')
    <div class="sh-stack" style="gap: var(--sh-space-6); max-width: 760px;">
        <div class="sh-stack" style="gap: 8px;">
            <span class="sh-eyebrow">Operations</span>
            <h1 class="sh-title-sm" style="font-size: 22px;">Maintenance</h1>
            <p class="sh-muted" style="font-size: 13px; margin: 0;">
                Announce work, pause saving, or close the public catalogue. Nothing here changes FRRS.
            </p>
        </div>

        @if($canBypass)
            <div class="sh-notice sh-notice-info" style="margin: 0;">
                <div>
                    <div class="sh-notice-title">You can bypass maintenance</div>
                    <div>
                        Your profile holds <span class="sh-mono">maintenance.bypass</span>, so you can keep
                        working while read-only mode is on.
                    </div>
                </div>
            </div>
        @endif

        <div class="sh-row" style="gap: 8px; flex-wrap: wrap;">
            <span class="sh-badge {{ $settings['notices']['enabled'] ? 'sh-badge-warning' : 'sh-badge-neutral' }}">
                Notice {{ $settings['notices']['enabled'] ? 'on' : 'off' }}
            </span>
            <span class="sh-badge {{ $settings['workspace_readonly']['enabled'] ? 'sh-badge-danger' : 'sh-badge-neutral' }}">
                Workspace {{ $settings['workspace_readonly']['enabled'] ? 'read-only' : 'editable' }}
            </span>
            <span class="sh-badge {{ $settings['public_paused']['enabled'] ? 'sh-badge-danger' : 'sh-badge-neutral' }}">
                Public catalogue {{ $settings['public_paused']['enabled'] ? 'paused' : 'open' }}
            </span>
        </div>

        <form method="POST" action="{{ route('maintenance.update') }}" class="sh-card">
            @csrf

            <div class="sh-card-body sh-stack" style="gap: var(--sh-space-5);">
                <section class="sh-stack" style="gap: 8px;">
                    <h2 class="sh-title-sm" style="font-size: 15px;">Notice banner</h2>
                    <p class="sh-muted" style="font-size: 12px; margin: 0;">
                        Shows at the top of every authenticated page and the public catalogue.
                    </p>

                    <label style="display: flex; gap: 10px; align-items: center; font-size: 13px;">
                        <input type="checkbox" name="notice_enabled" value="1"
                               @checked($settings['notices']['enabled']) @disabled(! $canManage)>
                        <span>Show the notice</span>
                    </label>

                    <label class="sh-label" for="notice-message">Message</label>
                    <textarea class="sh-textarea" id="notice-message" name="notice_message" rows="2" maxlength="200"
                              @disabled(! $canManage)
                              placeholder="e.g. SyllabiHub will be unavailable tonight from 8:00 PM to 9:00 PM.">{{ $settings['notices']['message'] }}</textarea>
                </section>

                <hr class="sh-divider" style="margin: 0;">

                <section class="sh-stack" style="gap: 8px;">
                    <h2 class="sh-title-sm" style="font-size: 15px;">Workspace read-only</h2>
                    <p class="sh-muted" style="font-size: 12px; margin: 0;">
                        Blocks saving, submitting, pushing and management writes. Reading keeps working, and
                        profiles with <span class="sh-mono">maintenance.bypass</span> are unaffected.
                    </p>

                    <label style="display: flex; gap: 10px; align-items: center; font-size: 13px;">
                        <input type="checkbox" name="workspace_readonly" value="1"
                               @checked($settings['workspace_readonly']['enabled']) @disabled(! $canManage)>
                        <span>Make the workspace read-only</span>
                    </label>
                </section>

                <hr class="sh-divider" style="margin: 0;">

                <section class="sh-stack" style="gap: 8px;">
                    <h2 class="sh-title-sm" style="font-size: 15px;">Public catalogue</h2>
                    <p class="sh-muted" style="font-size: 12px; margin: 0;">
                        Replaces the anonymous catalogue with a maintenance page.
                    </p>

                    <label style="display: flex; gap: 10px; align-items: center; font-size: 13px;">
                        <input type="checkbox" name="public_paused" value="1"
                               @checked($settings['public_paused']['enabled']) @disabled(! $canManage)>
                        <span>Pause the public catalogue</span>
                    </label>
                </section>
            </div>

            <div class="sh-card-foot" style="display: flex; justify-content: flex-end; gap: 8px; padding: 12px 16px; border-top: 1px solid var(--sh-border);">
                @if($canManage)
                    <button class="sh-btn sh-btn-primary sh-btn-sm" type="submit">Save settings</button>
                @else
                    <span class="sh-cell-note">Only a Super Admin can change these switches.</span>
                @endif
            </div>
        </form>
    </div>
@endsection
