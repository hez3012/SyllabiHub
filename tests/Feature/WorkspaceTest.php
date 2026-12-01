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
use Database\Seeders\RbacPermissionSeeder;
use Database\Seeders\SyllabusPresetSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkspaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacPermissionSeeder::class);
        $this->seed(SyllabusPresetSeeder::class);

        $this->withoutMiddleware([
            EnsureFrrsContextIsValid::class,
            EnsurePermission::class,
            FinalizeFrrsHandoff::class,
            SyllabiHubRequestForgery::class,
        ]);
    }

    public function test_an_admin_can_open_the_workspace_list(): void
    {
        $this->actingAsRole('admin');

        $this->get('/workspace')
            ->assertOk()
            ->assertSee('Syllabus workspace')
            ->assertSee('New template');
    }

    public function test_faculty_cannot_open_the_authoring_workspace(): void
    {
        $this->actingAsRole('faculty');

        $this->get('/workspace')->assertForbidden();
    }

    public function test_creating_a_workspace_stores_the_first_revision(): void
    {
        $this->actingAsRole('admin');

        $this->post('/workspace', [
            'title' => 'INTE 403 Template',
            'course_code' => 'INTE 403',
            'program_key' => 'BSIT',
        ])->assertRedirect();

        $workspace = SyllabusWorkspace::firstOrFail();

        $this->assertSame('INTE 403 Template', $workspace->title);
        $this->assertSame(SyllabusWorkspace::STATUS_DRAFT, $workspace->status);
        $this->assertSame(1, SyllabusWorkspaceRevision::count());
        $this->assertNotNull($workspace->current_revision_id);
        $this->assertStringContainsString('VISION', $workspace->currentRevision->content);

        $this->assertDatabaseHas('audit_events', ['event_key' => 'SYLLABUS_WORKSPACE_CREATED']);
    }

    public function test_a_workspace_only_lists_for_its_owner(): void
    {
        $this->actingAsRole('admin');
        $this->post('/workspace', ['title' => 'Own template']);

        // A different admin identity must not see it.
        $this->actingAsRole('superadmin');

        $this->get('/workspace')
            ->assertOk()
            ->assertDontSee('Own template');
    }

    public function test_a_workspace_can_be_archived_and_restored(): void
    {
        $this->actingAsRole('admin');
        $this->post('/workspace', ['title' => 'Archive me']);

        $workspace = SyllabusWorkspace::firstOrFail();

        $this->post("/workspace/{$workspace->id}/archive")->assertRedirect();
        $this->assertSame(SyllabusWorkspace::STATUS_ARCHIVED, $workspace->fresh()->status);

        $this->post("/workspace/{$workspace->id}/restore")->assertRedirect();
        $this->assertSame(SyllabusWorkspace::STATUS_DRAFT, $workspace->fresh()->status);

        $this->assertDatabaseHas('audit_events', ['event_key' => 'SYLLABUS_WORKSPACE_STATUS_CHANGED']);
    }

    public function test_the_workspace_page_shows_the_revision_history(): void
    {
        $this->actingAsRole('admin');
        $this->post('/workspace', ['title' => 'History template']);

        $workspace = SyllabusWorkspace::firstOrFail();

        $this->get("/workspace/{$workspace->id}")
            ->assertOk()
            ->assertSee('History template')
            ->assertSee('Revisions')
            ->assertSee('v1');
    }

    public function test_another_owner_cannot_open_the_workspace(): void
    {
        $this->actingAsRole('admin');
        $this->post('/workspace', ['title' => 'Private template']);

        $workspace = SyllabusWorkspace::firstOrFail();

        $this->actingAsRole('superadmin');
        $this->get("/workspace/{$workspace->id}")->assertNotFound();
    }

    private function actingAsRole(string $role): AuthContext
    {
        $subjects = ['admin' => '88', 'faculty' => '12', 'superadmin' => '1', 'director' => '2'];

        $identity = ExternalIdentity::create([
            'issuer' => 'http://localhost:8000',
            'subject' => $subjects[$role] ?? '1',
            'first_seen_at' => now(),
            'last_seen_at' => now(),
        ]);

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
