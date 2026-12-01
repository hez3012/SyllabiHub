<div class="sh-table-wrap">
    <table class="sh-table">
        <thead>
            <tr>
                <th scope="col">Course</th>
                <th scope="col">Program</th>
                <th scope="col">Source file</th>
                <th scope="col">Source updated</th>
                <th scope="col">Readiness</th>
                <th scope="col">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($packages as $package)
                <tr>
                    <td>
                        <div style="font-weight: 600;">{{ $package->course_code }}</div>
                        <div class="sh-muted" style="font-size: 12px;">{{ $package->course_subject }}</div>
                    </td>
                    <td>
                        <div>{{ $package->programLabel() }}</div>
                        @if($package->program_title)
                            <div class="sh-muted" style="font-size: 12px;">{{ $package->program_title }}</div>
                        @endif
                    </td>
                    <td>
                        <div style="display: flex; align-items: center; gap: 6px;">
                            <span class="sh-badge {{ $package->file_extension === 'docx' ? 'sh-badge-success' : 'sh-badge-danger' }}">
                                {{ strtoupper($package->file_extension) }}
                            </span>
                            <span class="sh-muted" style="font-size: 12px;">
                                {{ number_format($package->byte_size / 1024, 1) }} KB
                            </span>
                        </div>
                        <div class="sh-muted" style="font-size: 12px; margin-top: 4px;">
                            {{ \Illuminate\Support\Str::limit($package->file_name, 34) }}
                        </div>
                    </td>
                    <td class="sh-muted" style="font-size: 13px;">
                        {{ $package->source_updated_at?->format('M d, Y') ?? '—' }}
                    </td>
                    <td>
                        <span class="sh-badge {{ $badge($package->readiness_status) }}">
                            {{ $package->statusLabel() }}
                        </span>

                        @if($package->blocked_reason === \App\Models\TemplatePackage::BLOCKED_NOT_DOCX)
                            <div class="sh-error" style="font-size: 12px; margin-top: 4px;">
                                DOCX required — this source cannot be prepared.
                            </div>
                        @elseif($package->blocked_reason === \App\Models\TemplatePackage::BLOCKED_NO_PROGRAM)
                            <div class="sh-muted" style="font-size: 12px; margin-top: 4px;">
                                Program unresolved in FRRS.
                            </div>
                        @endif
                    </td>
                    <td>
                        <div style="display: flex; flex-direction: column; gap: 6px; min-width: 190px;">
                            <a class="sh-btn sh-btn-ghost sh-btn-sm" href="{{ route('templates.download', $package) }}">
                                Download snapshot
                            </a>

                            @if($showOfficialAction && $canSetOfficial && ! $package->isRetired())
                                <form method="POST" action="{{ route('templates.official', $package) }}">
                                    @csrf
                                    <button class="sh-btn sh-btn-secondary sh-btn-sm" type="submit" style="width: 100%;">
                                        Set as official
                                    </button>
                                </form>
                            @endif

                            @foreach($package->availableTransitions() as $target)
                                @continue(! $canMoveTo($package, $target))
                                @continue($target !== \App\Models\TemplatePackage::STATUS_RETIRED && ! $package->supportsPreparation())

                                <form method="POST" action="{{ route('templates.readiness', $package) }}">
                                    @csrf
                                    <input type="hidden" name="status" value="{{ $target }}">
                                    <button class="sh-btn sh-btn-ghost sh-btn-sm" type="submit" style="width: 100%; text-align: left;">
                                        Move to {{ \App\Models\TemplatePackage::STATUS_LABELS[$target] }}
                                    </button>
                                </form>
                            @endforeach
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
