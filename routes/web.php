<?php

use App\Http\Controllers\Auth\FrrsHandoffController;
use App\Http\Controllers\ModuleController;
use App\Http\Controllers\Poc\UmoPocController;
use App\Http\Controllers\RbacController;
use App\Http\Controllers\TemplateController;
use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('home'))->name('home');
Route::get('/public', fn () => view('public.index'))->name('public.catalogue');

Route::get('/auth/frrs/redirect', [FrrsHandoffController::class, 'redirect'])->name('frrs.redirect');
Route::get('/auth/frrs/callback', [FrrsHandoffController::class, 'callback'])->name('frrs.callback');
Route::get('/auth/frrs/back', [FrrsHandoffController::class, 'back'])->name('frrs.back');

Route::get('/auth/frrs/complete', [FrrsHandoffController::class, 'complete'])
    ->middleware('frrs.context')
    ->name('frrs.complete');

Route::middleware('frrs.context')->group(function (): void {
    Route::get('/modules', [ModuleController::class, 'index'])->name('modules.index');
    Route::get('/modules/{module}', [ModuleController::class, 'show'])->name('modules.show');

    Route::get('/workspace', [WorkspaceController::class, 'index'])
        ->middleware('frrs.permission:syllabus_authoring.view')
        ->name('workspace.index');
    Route::post('/workspace', [WorkspaceController::class, 'store'])
        ->middleware('frrs.permission:syllabus_authoring.manage')
        ->name('workspace.store');
    Route::get('/workspace/{workspace}', [WorkspaceController::class, 'show'])
        ->middleware('frrs.permission:syllabus_authoring.view')
        ->name('workspace.show');
    Route::get('/workspace/{workspace}/editor', [WorkspaceController::class, 'editor'])
        ->middleware('frrs.permission:syllabus_authoring.view')
        ->name('workspace.editor');
    Route::get('/workspace/{workspace}/preview', [WorkspaceController::class, 'preview'])
        ->middleware('frrs.permission:syllabus_authoring.view')
        ->name('workspace.preview');
    Route::get('/workspace/{workspace}/export/docx', [WorkspaceController::class, 'exportDocx'])
        ->middleware('frrs.permission:syllabus_authoring.export')
        ->name('workspace.export.docx');
    Route::get('/workspace/{workspace}/export/pdf', [WorkspaceController::class, 'exportPdf'])
        ->middleware('frrs.permission:syllabus_authoring.export')
        ->name('workspace.export.pdf');
    Route::get('/workspace/{workspace}/content', [WorkspaceController::class, 'content'])
        ->middleware('frrs.permission:syllabus_authoring.view')
        ->name('workspace.content');
    Route::post('/workspace/{workspace}/draft', [WorkspaceController::class, 'saveDraft'])
        ->middleware(['frrs.permission:syllabus_authoring.manage', 'throttle:120,1'])
        ->name('workspace.draft');
    Route::post('/workspace/{workspace}/revisions', [WorkspaceController::class, 'storeRevision'])
        ->middleware('frrs.permission:syllabus_authoring.manage')
        ->name('workspace.revisions.store');
    Route::get('/workspace/{workspace}/revisions', [WorkspaceController::class, 'revisions'])
        ->middleware('frrs.permission:syllabus_authoring.view')
        ->name('workspace.revisions');
    Route::post('/workspace/{workspace}/revisions/{revision}/restore', [WorkspaceController::class, 'restoreRevision'])
        ->middleware('frrs.permission:syllabus_authoring.manage')
        ->name('workspace.revisions.restore');
    Route::delete('/workspace/{workspace}/revisions/{revision}', [WorkspaceController::class, 'destroyRevision'])
        ->middleware('frrs.permission:syllabus_authoring.manage')
        ->name('workspace.revisions.destroy');
    Route::post('/workspace/{workspace}/archive', [WorkspaceController::class, 'archive'])
        ->middleware('frrs.permission:syllabus_authoring.manage')
        ->name('workspace.archive');
    Route::post('/workspace/{workspace}/restore', [WorkspaceController::class, 'restore'])
        ->middleware('frrs.permission:syllabus_authoring.manage')
        ->name('workspace.restore');
    Route::delete('/workspace/{workspace}', [WorkspaceController::class, 'destroy'])
        ->middleware('frrs.permission:syllabus_authoring.manage')
        ->name('workspace.destroy');
    Route::post('/workspace/{workspace}/push', [WorkspaceController::class, 'push'])
        ->middleware('frrs.permission:syllabus_authoring.push')
        ->name('workspace.push');
    Route::get('/workspace-offerings', [WorkspaceController::class, 'offeringsSearch'])
        ->middleware('frrs.permission:syllabus_authoring.view')
        ->name('workspace.offerings');

    Route::get('/templates', [TemplateController::class, 'index'])
        ->middleware('frrs.permission:templates.readiness.manage')
        ->name('templates.index');
    Route::post('/templates/sync', [TemplateController::class, 'sync'])
        ->middleware('frrs.permission:templates.mapping.manage')
        ->name('templates.sync');
    Route::post('/templates/{package}/readiness', [TemplateController::class, 'transition'])
        ->middleware('frrs.permission:templates.readiness.manage')
        ->name('templates.readiness');
    Route::post('/templates/{package}/official', [TemplateController::class, 'setOfficial'])
        ->middleware('frrs.permission:templates.mapping.manage')
        ->name('templates.official');
    Route::post('/templates/{package}/restore', [TemplateController::class, 'restore'])
        ->middleware('frrs.permission:templates.readiness.manage')
        ->name('templates.restore');
    Route::delete('/templates/{package}', [TemplateController::class, 'destroy'])
        ->middleware('frrs.permission:template.package.delete')
        ->name('templates.destroy');
    Route::get('/templates/{package}/download', [TemplateController::class, 'download'])
        ->middleware('frrs.permission:templates.mapping.view')
        ->name('templates.download');

    Route::get('/rbac/checklists', [RbacController::class, 'checklists'])
        ->middleware('frrs.permission:rbac.profiles.view')
        ->name('rbac.checklists');
    Route::post('/rbac/checklists', [RbacController::class, 'updateChecklists'])
        ->middleware('frrs.permission:rbac.profiles.manage')
        ->name('rbac.checklists.update');

    Route::get('/rbac/overrides', [RbacController::class, 'overrides'])
        ->middleware('frrs.permission:rbac.overrides.view')
        ->name('rbac.overrides');
    Route::post('/rbac/overrides', [RbacController::class, 'storeOverride'])
        ->middleware('frrs.permission:rbac.overrides.manage')
        ->name('rbac.overrides.store');
    Route::post('/rbac/overrides/{override}/revoke', [RbacController::class, 'revokeOverride'])
        ->middleware('frrs.permission:rbac.overrides.manage')
        ->name('rbac.overrides.revoke');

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

    // Stage 5B.0 — Umo proof of concept. Local environment only.
    Route::prefix('poc/umo')->group(function (): void {
        Route::get('/', [UmoPocController::class, 'page'])->name('poc.umo');
        Route::post('/docx', [UmoPocController::class, 'docx'])->name('poc.umo.docx');
        Route::post('/pdf', [UmoPocController::class, 'pdf'])->name('poc.umo.pdf');
    });
});
