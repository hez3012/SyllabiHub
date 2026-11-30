@extends('layouts.app')

@section('title', 'System configuration')

@section('content')
    <section class="sh-card">
        <h1>SyllabiHub configuration</h1>
        <p class="sh-muted">
            Allow-listed SyllabiHub application settings only. Credentials, encryption keys, session values,
            OAuth secrets and FRRS configuration are never displayed or editable here.
        </p>
    </section>

    <section class="sh-card">
        <h2>Environment (read-only)</h2>
        <table class="sh-table">
            <tbody>
            @foreach ($environment as $label => $value)
                <tr><th style="width:260px">{{ $label }}</th><td>{{ $value }}</td></tr>
            @endforeach
            </tbody>
        </table>
    </section>

    <section class="sh-card">
        <h2>Application settings</h2>
        <form method="POST" action="/settings">
            @csrf
            @foreach ($settings as $key => $value)
                <div class="sh-form-row">
                    <label for="setting-{{ $loop->index }}">{{ $key }}</label>
                    <input id="setting-{{ $loop->index }}"
                           name="settings[{{ $loop->index }}][value]"
                           value="{{ $value }}"
                           maxlength="2000"
                           @disabled(! $canManage)>
                    <input type="hidden" name="settings[{{ $loop->index }}][key]" value="{{ $key }}">
                </div>
            @endforeach
            @if ($canManage)
                <button class="sh-btn" type="submit" onsubmit="return confirm('Save SyllabiHub configuration?');">Save configuration</button>
            @else
                <p class="sh-note">Your profile has view-only access to configuration.</p>
            @endif
        </form>
    </section>
@endsection
