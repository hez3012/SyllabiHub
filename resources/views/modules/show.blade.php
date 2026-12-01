@extends('layouts.app')

@section('title', $definition['label'])
@section('heading', $definition['label'])

@section('content')
    @php($permissions = app(\App\Support\Rbac\PermissionEvaluator::class))

    <div class="sh-stack" style="max-width: 900px;">
        <div class="sh-row">
            <span class="sh-badge {{ $definition['status'] === 'ACTIVE' ? 'sh-badge-success' : 'sh-badge-neutral' }}">
                {{ $definition['status'] }}
            </span>
            <span class="sh-badge sh-badge-neutral">{{ $definition['phase'] }}</span>
        </div>

        <p class="sh-lead">{{ $definition['description'] }}</p>

        @if($definition['status'] === 'ACTIVE')
            <div class="sh-notice sh-notice-success">
                <div>
                    <div class="sh-notice-title">Available now</div>
                    <div>This module's controls are available through the pages below.</div>
                </div>
            </div>

            @if($module === 'user_permission')
                <div class="sh-row">
                    @if($permissions->allows($actor, 'rbac.profiles.view'))
                        <a class="sh-btn sh-btn-secondary sh-btn-sm" href="{{ route('rbac.checklists') }}">Permission checklists</a>
                    @endif
                    @if($permissions->allows($actor, 'rbac.overrides.view'))
                        <a class="sh-btn sh-btn-secondary sh-btn-sm" href="{{ route('rbac.overrides') }}">Account overrides</a>
                    @endif
                    @if($permissions->allows($actor, 'rbac.overrides.delegate'))
                        <a class="sh-btn sh-btn-secondary sh-btn-sm" href="{{ route('rbac.delegations') }}">Delegations</a>
                    @endif
                </div>
            @endif

            @if($module === 'syllabus_workspace')
                <div class="sh-row">
                    @if($permissions->allows($actor, 'syllabus_authoring.view') || $permissions->allows($actor, 'workspace.view'))
                        <a class="sh-btn sh-btn-secondary sh-btn-sm" href="{{ route('workspace.index') }}">
                            Open workspace
                        </a>
                    @endif
                </div>
            @endif

            @if($module === 'academic_oversight')
                <div class="sh-row">
                    @if($permissions->allows($actor, 'oversight.review.decide'))
                        <a class="sh-btn sh-btn-secondary sh-btn-sm" href="{{ route('oversight.index') }}">
                            Open review queue
                        </a>
                    @endif
                </div>
            @endif

            @if($module === 'template_document')                <div class="sh-row">
                    @if($permissions->allows($actor, 'templates.readiness.manage'))
                        <a class="sh-btn sh-btn-secondary sh-btn-sm" href="{{ route('templates.index') }}">Course templates</a>
                    @endif
                </div>

                <div class="sh-notice sh-notice-info">
                    <div>
                        <div class="sh-notice-title">Available in Phase 5</div>
                        <div>
                            Template retrieval, official/archived versioning and the readiness lifecycle.
                            Template mapping, PDF preview and DOCX generation arrive in Phase 8.
                        </div>
                    </div>
                </div>
            @endif
        @else
            <div class="sh-notice sh-notice-info">
                <div>
                    <div class="sh-notice-title">Planned module</div>
                    <div>
                        This module is scheduled for {{ $definition['phase'] }}. Its permission gate
                        is already enforced; the feature surface will be added in that phase.
                    </div>
                </div>
            </div>
        @endif

        <section class="sh-card">
            <div class="sh-card-head">
                <h2 class="sh-title-sm">Permission keys</h2>
                <span class="sh-badge sh-badge-neutral">{{ count($definition['keys']) }}</span>
            </div>
            <div class="sh-card-body">
                <div class="sh-status-list">
                    @foreach($definition['keys'] as $key)
                        <div class="sh-status-row">
                            <span class="sh-mono">{{ $key }}</span>
                            @if($permissions->allows($actor, $key))
                                <span class="sh-badge sh-badge-success">Allowed</span>
                            @else
                                <span class="sh-badge sh-badge-neutral">Denied</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    </div>
@endsection
