<?php

use App\Http\Controllers\AuditController;
use App\Http\Controllers\Auth\FrrsHandoffController;
use App\Http\Controllers\CatalogueController;
use App\Http\Controllers\HandoffController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\ModuleController;
use App\Http\Controllers\OversightController;
use App\Http\Controllers\RbacController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TemplatePackageController;
use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

// Anonymous public catalogue (OPEN-012 boundary is stated on every page).
Route::get('/public/catalogue', [CatalogueController::class, 'publicIndex'])->name('public.catalogue');
Route::get('/public/catalogue/{entry}', [CatalogueController::class, 'publicShow'])->name('public.catalogue.show');

// Sequence 03, contract 5.3. The FRRS integration is disabled by default;
// redirect/callback return a safe 404 until FRRS_INTEGRATION_ENABLED is true.
Route::get('/auth/frrs/redirect', [FrrsHandoffController::class, 'redirect'])
    ->name('frrs.redirect');

Route::get('/auth/frrs/callback', [FrrsHandoffController::class, 'callback'])
    ->name('frrs.callback');

Route::get('/auth/frrs/back', [FrrsHandoffController::class, 'back'])
    ->name('frrs.back');

// FoR M1 authenticated shell and SyllabiHub modules. Every route below first
// verifies the live FRRS context, then independently evaluates SyllabiHub
// permissions. Hiding a control is never the enforcement boundary.
Route::middleware(['frrs.context'])->group(function (): void {
    Route::get('/workspace', [ModuleController::class, 'index'])
        ->middleware('frrs.permission:launch.access')
        ->name('workspace');

    // Nine approved modules.
    Route::get('/modules', [ModuleController::class, 'index'])->name('modules.index');
    Route::get('/modules/{module}', [ModuleController::class, 'show'])
        ->middleware('frrs.module')
        ->name('modules.show');

    Route::middleware(['frrs.writable'])->group(function (): void {
        // Module 1 — workspace, draft and revisions.
        Route::get('/workspaces', [WorkspaceController::class, 'index'])
            ->middleware('frrs.permission:workspace.view')
            ->name('workspaces.index');
        Route::get('/workspaces/create', [WorkspaceController::class, 'create'])
            ->middleware('frrs.permission:workspace.create')
            ->name('workspaces.create');
        Route::post('/workspaces', [WorkspaceController::class, 'store'])
            ->middleware('frrs.permission:workspace.create')
            ->name('workspaces.store');
        Route::get('/workspaces/{workspace}', [WorkspaceController::class, 'show'])->name('workspaces.show');
        Route::get('/workspaces/{workspace}/edit', [WorkspaceController::class, 'edit'])->name('workspaces.edit');
        Route::post('/workspaces/{workspace}/save', [WorkspaceController::class, 'save'])->name('workspaces.save');
        Route::post('/workspaces/{workspace}/archive', [WorkspaceController::class, 'archive'])->name('workspaces.archive');
        Route::post('/workspaces/{workspace}/recover', [WorkspaceController::class, 'recover'])->name('workspaces.recover');
        Route::get('/workspaces/{workspace}/revisions', [WorkspaceController::class, 'revisions'])->name('workspaces.revisions');
        Route::get('/workspaces/{workspace}/revisions/{revision}', [WorkspaceController::class, 'revision'])->name('workspaces.revision');
        Route::get('/workspaces/{workspace}/revisions/{revision}/compare', [WorkspaceController::class, 'compare'])->name('workspaces.compare');
        Route::post('/workspaces/{workspace}/revisions/{revision}/restore', [WorkspaceController::class, 'restore'])->name('workspaces.restore');

        // Module 2 — document artifacts and handoff.
        Route::post('/workspaces/{workspace}/artifacts/upload', [WorkspaceController::class, 'uploadArtifact'])->name('workspaces.artifacts.upload');
        Route::post('/workspaces/{workspace}/artifacts/docx', [WorkspaceController::class, 'generateDocx'])->name('workspaces.artifacts.docx');
        Route::get('/workspaces/{workspace}/artifacts/{artifact}/download', [WorkspaceController::class, 'downloadArtifact'])->name('workspaces.artifacts.download');
        Route::get('/workspaces/{workspace}/artifacts/{artifact}/preview', [WorkspaceController::class, 'previewArtifact'])->name('workspaces.artifacts.preview');
        Route::post('/workspaces/{workspace}/handoff', [WorkspaceController::class, 'handoff'])->name('workspaces.handoff');

        // Module 2 — technical template readiness lifecycle.
        Route::get('/templates', [TemplatePackageController::class, 'index'])->name('templates.index');
        Route::get('/templates/create', [TemplatePackageController::class, 'create'])->name('templates.create');
        Route::post('/templates', [TemplatePackageController::class, 'store'])->name('templates.store');
        Route::get('/templates/{package}', [TemplatePackageController::class, 'show'])->name('templates.show');
        Route::post('/templates/{package}/transition', [TemplatePackageController::class, 'transition'])->name('templates.transition');

        // Module 3 — handoff monitoring.
        Route::get('/handoffs', [HandoffController::class, 'index'])->name('handoffs.index');
        Route::post('/handoffs/{attempt}/retry', [HandoffController::class, 'retry'])->name('handoffs.retry');

        // Module 4 — oversight reporting.
        Route::get('/oversight', [OversightController::class, 'index'])->name('oversight.index');
        Route::get('/oversight/export', [OversightController::class, 'export'])->name('oversight.export');

        // Module 6 — maintenance.
        Route::get('/maintenance', [MaintenanceController::class, 'index'])
            ->middleware('frrs.permission:maintenance.view')
            ->name('maintenance.index');
        Route::post('/maintenance/notices', [MaintenanceController::class, 'storeNotice'])->name('maintenance.notices.store');
        Route::post('/maintenance/notices/{notice}/toggle', [MaintenanceController::class, 'toggleNotice'])->name('maintenance.notices.toggle');
        Route::post('/maintenance/mode', [MaintenanceController::class, 'updateMode'])->name('maintenance.mode');

        // Module 8 — SyllabiHub-owned configuration.
        Route::get('/settings', [SettingsController::class, 'index'])
            ->middleware('frrs.permission:system_config.view')
            ->name('settings.index');
        Route::post('/settings', [SettingsController::class, 'update'])->name('settings.update');

        // Module 9 — catalogue presentation administration.
        Route::get('/catalogue', [CatalogueController::class, 'index'])
            ->middleware('frrs.permission:public_catalogue.view')
            ->name('catalogue.index');
        Route::post('/catalogue', [CatalogueController::class, 'store'])->name('catalogue.store');
        Route::post('/catalogue/{entry}/toggle', [CatalogueController::class, 'toggle'])->name('catalogue.toggle');

        // Module 5 — permission governance.
        Route::get('/rbac/checklists', [RbacController::class, 'checklists'])
            ->middleware('frrs.permission:rbac.profiles.view')
            ->name('rbac.checklists');
        Route::post('/rbac/checklists', [RbacController::class, 'updateChecklists'])
            ->middleware('frrs.permission:rbac.profiles.manage')
            ->name('rbac.checklists.update');

        Route::get('/rbac/overrides', [RbacController::class, 'overrides'])->name('rbac.overrides');
        Route::post('/rbac/overrides', [RbacController::class, 'storeOverride'])->name('rbac.overrides.store');
        Route::post('/rbac/overrides/{override}/revoke', [RbacController::class, 'revokeOverride'])->name('rbac.overrides.revoke');

        Route::get('/rbac/delegations', [RbacController::class, 'delegations'])
            ->middleware('frrs.permission:rbac.overrides.delegate')
            ->name('rbac.delegations');
        Route::post('/rbac/delegations', [RbacController::class, 'storeDelegation'])
            ->middleware('frrs.permission:rbac.overrides.delegate')
            ->name('rbac.delegations.store');
        Route::post('/rbac/delegations/{delegation}/revoke', [RbacController::class, 'revokeDelegation'])
            ->middleware('frrs.permission:rbac.overrides.delegate')
            ->name('rbac.delegations.revoke');

        Route::get('/rbac/history', [RbacController::class, 'history'])
            ->middleware('frrs.permission:rbac.permissions.audit.view')
            ->name('rbac.history');

        // Module 7 — audit trail.
        Route::get('/audit', [AuditController::class, 'index'])->name('audit.index');
        Route::get('/audit/export', [AuditController::class, 'export'])->name('audit.export');
    });
});
