<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureFrrsContextIsValid;
use App\Http\Middleware\EnsurePermission;
use App\Http\Middleware\FinalizeFrrsHandoff;
use App\Http\Middleware\SyllabiHubRequestForgery;
use App\Models\AuthContext;
use App\Models\ExternalIdentity;
use App\Models\SyllabusWorkspace;
use Database\Seeders\RbacPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicCatalogueAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacPermissionSeeder::class);

        $this->withoutMiddleware([
            EnsureFrrsContextIsValid::class,
            EnsurePermission::class,
            FinalizeFrrsHandoff::class,
            SyllabiHubRequestForgery::class,
        ]);
    }

    public function test_a_super_admin_can_withdraw_and_republish(): void
    {
        $workspace = $this->publishedWorkspace();

        $this->actingAsRole('superadmin');

        $this->get('/public-catalogue')->assertOk()->assertSee($workspace->course_code);

        $this->post('/public-catalogue/'.$workspace->id.'/withdraw')->assertRedirect();
        $this->assertNotNull($workspace->fresh()->withdrawn_at);

        $this->get('/public')->assertDontSee($workspace->course_code);
        $this->get('/public/'.$workspace->id)->assertNotFound();

        $this->post('/public-catalogue/'.$workspace->id.'/restore')->assertRedirect();
        $this->assertNull($workspace->fresh()->withdrawn_at);

        $this->get('/public')->assertSee($workspace->course_code);
        $this->assertDatabaseHas('audit_events', ['event_key' => 'SYLLABUS_WITHDRAWN']);
        $this->assertDatabaseHas('audit_events', ['event_key' => 'SYLLABUS_REPUBLISHED']);
    }

    public function test_an_admin_cannot_manage_the_public_catalogue(): void
    {
        $workspace = $this->publishedWorkspace();

        $this->actingAsRole('admin');

        $this->get('/public-catalogue')->assertForbidden();
        $this->post('/public-catalogue/'.$workspace->id.'/withdraw')->assertForbidden();
    }

    private function publishedWorkspace(): SyllabusWorkspace
    {
        $pdf = 'syllabus-published/tests/withdraw-'.uniqid().'.pdf';
        Storage::disk('local')->put($pdf, '%PDF-1.4 published');

        return SyllabusWorkspace::create([
            'title' => 'COMP 001 Course Syllabus',
            'course_code' => 'COMP 001',
            'program_key' => 'BSIT 3-1',
            'kind' => SyllabusWorkspace::KIND_FACULTY,
            'status' => SyllabusWorkspace::STATUS_APPROVED,
            'official_slot' => SyllabusWorkspace::OFFICIAL_SLOT,
            'published_at' => now(),
            'published_pdf_path' => $pdf,
            'reviewed_at' => now(),
            'owner_issuer' => 'http://localhost:8000',
            'owner_subject' => '12',
            'owner_role' => 'faculty',
            'last_saved_at' => now(),
        ]);
    }

    private function actingAsRole(string $role): AuthContext
    {
        $identity = ExternalIdentity::create([
            'issuer' => 'http://localhost:8000',
            'subject' => $role === 'superadmin' ? '1' : '88',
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
