@extends('layouts.app')

@section('title', 'Public catalogue administration')
@section('heading', 'Public catalogue')

@section('content')
    <div class="sh-stack" style="gap: var(--sh-space-5);">
        <div class="sh-stack" style="max-width: 720px; gap: 8px;">
            <span class="sh-eyebrow">Publication</span>
            <h1 class="sh-title-sm" style="font-size: 22px;">Public catalogue</h1>
            <p class="sh-muted" style="font-size: 13px; margin: 0;">
                Every version that reached the public catalogue. Withdrawing hides a version from
                anonymous visitors; the files and the history are kept, and you can publish it again.
            </p>
        </div>

        <div class="sh-table-scroll">
            <table class="sh-table">
                <thead>
                    <tr>
                        <th scope="col">Course</th>
                        <th scope="col">Program</th>
                        <th scope="col">Published</th>
                        <th scope="col">State</th>
                        <th scope="col" style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($versions as $version)
                        <tr>
                            <td style="font-size: 13px;">
                                <strong>{{ $version->course_code }}</strong>
                                @if($version->isOfficial())
                                    <span class="sh-badge sh-badge-brand" style="margin-left: 6px;">Current</span>
                                @endif
                            </td>
                            <td style="font-size: 13px;">{{ $version->program_key ?: '—' }}</td>
                            <td class="sh-muted" style="font-size: 12px; white-space: nowrap;">
                                {{ $version->published_at?->format('M d, Y · g:i A') ?? '—' }}
                            </td>
                            <td>
                                @if($version->isPublished())
                                    <span class="sh-badge sh-badge-success">In catalogue</span>
                                @else
                                    <span class="sh-badge sh-badge-warning">Withdrawn</span>
                                @endif
                            </td>
                            <td style="text-align: right;">
                                @if($version->isPublished())
                                    <form method="POST" action="{{ route('public-catalogue.withdraw', $version) }}"
                                          onsubmit="return confirm('Remove this version from the public catalogue? The history is kept.')">
                                        @csrf
                                        <button class="sh-action-btn sh-action-btn-danger" type="submit">
                                            <i data-lucide="eye-off" aria-hidden="true"></i>
                                            Withdraw
                                        </button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('public-catalogue.restore', $version) }}">
                                        @csrf
                                        <button class="sh-action-btn" type="submit">
                                            <i data-lucide="eye" aria-hidden="true"></i>
                                            Publish again
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="sh-muted" style="font-size: 13px;">
                                Nothing has been published yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
