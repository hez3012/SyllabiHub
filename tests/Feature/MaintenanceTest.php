<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureFrrsContextIsValid;
use App\Http\Middleware\EnsurePermission;
use App\Http\Middleware\FinalizeFrrsHandoff;
use App\Http\Middleware\SyllabiHubRequestForgery;
use App\Models\AuthContext;
use App\Models\ExternalIdentity;
use App\Models\SyllabusWorkspace;
use App\Models\SyllabusWorkspaceRevision;
use App\Support\Maintenance\MaintenanceService;
use Database\Seeders\RbacPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaintenanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacPermissionSeeder::class);

        // The maintenance middleware is exercised deliberately in the write
        // blocking tests, so it is not disabled here.
        $this->withoutMiddleware([
            EnsureFrrsContextIsValid::class,
            EnsurePermission::class,
            FinalizeFrrsHandoff::class,
            SyllabiHubRequestForgery::class,
        ]);
    }

    public function test_a_super_admin_can_save_the_switches_and_the_change_is_audited(): void
    {
        $this->actingAsRole('superadmin');

        $this->get('/maintenance')->assertOk()->assertSee('Maintenance');

        $this->post('/maintenance', [
            'notice_enabled' => '1',
            'notice_message' => 'Tonight from 8 PM.',
            'workspace_readonly' => '1',
            'public_paused' => '1',
        ])->assertRedirect();

        $maintenance = app(MaintenanceService::class);

        $this->assertTrue($maintenance->workspaceReadOnly());
        $this->assertTrue($maintenance->publicPaused());
        $this->assertSame('Tonight from 8 PM.', $maintenance->noticeMessage());
        $this->assertDatabaseHas('audit_events', ['event_key' => 'MAINTENANCE_SETTINGS_UPDATED']);
    }

    public function test_an_admin_can_view_but_not_change_the_switches(): void
    {
        $this->actingAsRole('admin');

        $this->get('/maintenance')->assertOk()->assertSee('Only a Super Admin can change these switches.');

        $this->post('/maintenance', ['workspace_readonly' => '1'])->assertForbidden();

        $this->assertFalse(app(MaintenanceService::class)->workspaceReadOnly());
    }

    public function test_the_notice_banner_is_rendered(): void
    {
        app(MaintenanceService::class)->update(
            ['issuer' => 'http://localhost:8000', 'subject' => '1', 'role_key' => 'superadmin'],
            true,
            'Scheduled work tonight.',
            false,
            false,
        );

        $this->actingAsRole('admin');

        $this->get('/modules')->assertOk()->assertSee('Scheduled work tonight.');
    }

    public function test_workspace_writes_are_blocked_in_read_only_mode(): void
    {
        $workspace = $this->workspaceFor('12', 'faculty');

        app(MaintenanceService::class)->update(
            ['issuer' => 'http://localhost:8000', 'subject' => '1', 'role_key' => 'superadmin'],
            false,
            '',
            true,
            false,
        );

        $this->actingAsRole('faculty');

        $this->postJson("/workspace/{$workspace->id}/draft", ['content' => '<p>Edited</p>'])
            ->assertStatus(423);

        $this->assertSame('<p>Original</p>', $workspace->fresh()->draft_content);
    }

    public function test_a_profile_with_bypass_can_still_write(): void
    {
        app(MaintenanceService::class)->update(
            ['issuer' => 'http://localhost:8000', 'subject' => '1', 'role_key' => 'superadmin'],
            false,
            '',
            true,
            false,
        );

        $this->actingAsRole('superadmin');

        $this->post('/maintenance', [
            'notice_enabled' => '1',
            'notice_message' => 'Still editable by the bypass profile.',
        ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame('Still editable by the bypass profile.', app(MaintenanceService::class)->noticeMessage());
    }

    public function test_the_public_catalogue_is_paused(): void
    {
        app(MaintenanceService::class)->update(
            ['issuer' => 'http://localhost:8000', 'subject' => '1', 'role_key' => 'superadmin'],
            false,
            '',
            false,
            true,
        );

        $this->get('/public')
            ->assertStatus(503)
            ->assertSee('The public catalogue is paused.');
    }

    private function workspaceFor(string $subject, string $role): SyllabusWorkspace
    {
        $workspace = SyllabusWorkspace::create([
            'title' => 'COMP 001 Course Syllabus',
            'course_code' => 'COMP 001',
            'program_key' => 'BSIT 3-1',
            'kind' => SyllabusWorkspace::KIND_FACULTY,
            'status' => SyllabusWorkspace::STATUS_DRAFT,
            'frrs_course_id' => 1,
            'frrs_program_id' => 1,
            'frrs_section_id' => 1,
            'draft_content' => '<p>Original</p>',
            'owner_issuer' => 'http://localhost:8000',
            'owner_subject' => $subject,
            'owner_role' => $role,
            'last_saved_at' => now(),
        ]);

        $revision = SyllabusWorkspaceRevision::create([
            'workspace_id' => $workspace->id,
            'revision_no' => 1,
            'content' => '<p>Original</p>',
            'checksum_sha256' => hash('sha256', 'original'),
            'note' => 'Seed',
            'created_by_issuer' => 'http://localhost:8000',
            'created_by_subject' => $subject,
            'created_by_role' => $role,
        ]);

        $workspace->update(['current_revision_id' => $revision->id]);

        return $workspace->refresh();
    }

    private function actingAsRole(string $role): AuthContext
    {
        $subjects = ['admin' => '88', 'faculty' => '12', 'superadmin' => '1', 'director' => '2'];

        $identity = ExternalIdentity::firstOrCreate(
            ['issuer' => 'http://localhost:8000', 'subject' => $subjects[$role] ?? '1'],
            ['first_seen_at' => now(), 'last_seen_at' => now()],
        );

        $context = AuthContext::create([
            'external_identity_id' => $identity->id,
            'role_key' => $role,
            'context_id' => str_pad($role, 32, 'x'),
            'status' => AuthContext::STATUS_ACTIVE,
            'issued_at' => now(),
            'activated_at' => now(),
        ]);

        $this->withSession(['frrs_auth_context_id' => $context->id]);

        return $context;
    }
}
