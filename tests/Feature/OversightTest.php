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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OversightTest extends TestCase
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

    public function test_the_director_sees_a_submitted_syllabus_in_the_queue(): void
    {
        $workspace = $this->submittedWorkspace();

        $this->actingAsRole('director');

        $this->get('/oversight')
            ->assertOk()
            ->assertSee('Waiting for review')
            ->assertSee($workspace->course_code)
            ->assertSee('Review');
    }

    public function test_a_faculty_member_cannot_open_the_review_queue(): void
    {
        $this->actingAsRole('faculty');

        $this->get('/oversight')->assertForbidden();
    }

    public function test_an_admin_cannot_open_the_review_queue(): void
    {
        $this->actingAsRole('admin');

        $this->get('/oversight')->assertForbidden();
    }

    public function test_the_review_screen_renders_the_document_viewer(): void
    {
        $workspace = $this->submittedWorkspace();

        $this->actingAsRole('director');

        $this->get("/oversight/{$workspace->id}")
            ->assertOk()
            ->assertSee('sh-docview', false)
            ->assertSee('toolbar=0', false)
            ->assertSee('Approve')
            ->assertSee('Return to faculty');
    }

    public function test_the_director_can_approve_and_publish(): void
    {
        $workspace = $this->submittedWorkspace();

        $this->actingAsRole('director');

        $this->post("/oversight/{$workspace->id}/approve", [
            'publish' => '1',
            'note' => 'Well prepared.',
        ])->assertRedirect(route('oversight.index'));

        $workspace->refresh();

        $this->assertSame(SyllabusWorkspace::STATUS_APPROVED, $workspace->status);
        $this->assertTrue($workspace->isOfficial());
        $this->assertNotNull($workspace->published_at);
        $this->assertSame('Well prepared.', $workspace->review_note);
        $this->assertNotNull($workspace->reviewed_at);
        $this->assertDatabaseHas('audit_events', ['event_key' => 'SYLLABUS_APPROVED_AND_PUBLISHED']);
    }

    public function test_approving_a_new_version_archives_the_previous_official(): void
    {
        $previous = $this->submittedWorkspace();
        $previous->update([
            'status' => SyllabusWorkspace::STATUS_APPROVED,
            'official_slot' => SyllabusWorkspace::OFFICIAL_SLOT,
            'published_at' => now()->subMonth(),
            'reviewed_at' => now()->subMonth(),
        ]);

        $next = $this->submittedWorkspace();

        $this->actingAsRole('director');
        $this->post("/oversight/{$next->id}/approve", ['publish' => '1'])->assertRedirect();

        $previous->refresh();
        $next->refresh();

        $this->assertTrue($next->isOfficial());
        $this->assertSame(SyllabusWorkspace::STATUS_ARCHIVED, $previous->status);
        $this->assertFalse($previous->isOfficial());

        // The older version keeps its publication date, so it stays visible.
        $this->assertNotNull($previous->published_at);
        $this->assertTrue($previous->isPublished());
    }

    public function test_approving_privately_keeps_the_syllabus_out_of_the_catalogue(): void
    {
        $workspace = $this->submittedWorkspace();

        $this->actingAsRole('director');
        $this->post("/oversight/{$workspace->id}/approve", ['note' => 'Internal only.'])->assertRedirect();

        $workspace->refresh();

        $this->assertSame(SyllabusWorkspace::STATUS_APPROVED, $workspace->status);
        $this->assertFalse($workspace->isOfficial());
        $this->assertNull($workspace->published_at);
        $this->assertFalse($workspace->isPublished());
    }

    public function test_returning_a_syllabus_unlocks_it_with_the_note(): void
    {
        $workspace = $this->submittedWorkspace();

        $this->actingAsRole('director');
        $this->post("/oversight/{$workspace->id}/return", [
            'note' => 'Please add the course outcomes.',
        ])->assertRedirect();

        $workspace->refresh();

        $this->assertSame(SyllabusWorkspace::STATUS_REJECTED, $workspace->status);
        $this->assertSame('Please add the course outcomes.', $workspace->review_note);
        $this->assertDatabaseHas('audit_events', ['event_key' => 'SYLLABUS_RETURNED_TO_FACULTY']);
    }

    public function test_returning_requires_a_note(): void
    {
        $workspace = $this->submittedWorkspace();

        $this->actingAsRole('director');

        $this->post("/oversight/{$workspace->id}/return", ['note' => ''])
            ->assertSessionHasErrors('note');

        $this->assertSame(SyllabusWorkspace::STATUS_SUBMITTED, $workspace->fresh()->status);
    }

    public function test_a_returned_syllabus_becomes_a_draft_on_the_next_save(): void
    {
        $workspace = $this->submittedWorkspace();
        $workspace->update([
            'status' => SyllabusWorkspace::STATUS_REJECTED,
            'review_note' => 'Fix the outline.',
        ]);

        $this->actingAsRole('faculty');

        $this->postJson("/workspace/{$workspace->id}/draft", ['content' => '<p>Fixed</p>'])
            ->assertOk();

        $this->assertSame(SyllabusWorkspace::STATUS_DRAFT, $workspace->fresh()->status);
    }

    public function test_only_a_submitted_syllabus_can_be_decided(): void
    {
        $workspace = $this->submittedWorkspace();
        $workspace->update(['status' => SyllabusWorkspace::STATUS_DRAFT]);

        $this->actingAsRole('director');

        $this->post("/oversight/{$workspace->id}/approve", ['publish' => '1'])
            ->assertSessionHas('error');

        $this->assertSame(SyllabusWorkspace::STATUS_DRAFT, $workspace->fresh()->status);
        $this->assertDatabaseHas('audit_events', [
            'event_key' => 'SYLLABUS_DECISION_FAILED',
            'result' => 'failure',
        ]);
    }

    public function test_the_director_can_publish_a_private_approval(): void
    {
        $workspace = $this->submittedWorkspace();

        $this->actingAsRole('director');
        $this->post("/oversight/{$workspace->id}/approve", ['note' => 'Internal only.'])->assertRedirect();

        $this->assertNull($workspace->fresh()->published_at);

        $this->post("/oversight/{$workspace->id}/publication", ['publish' => '1'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $workspace->refresh();

        $this->assertTrue($workspace->isPublished());
        $this->assertDatabaseHas('audit_events', ['event_key' => 'SYLLABUS_PUBLISHED']);
    }

    public function test_the_director_can_unpublish_an_approved_syllabus(): void
    {
        $workspace = $this->submittedWorkspace();

        $this->actingAsRole('director');
        $this->post("/oversight/{$workspace->id}/approve", ['publish' => '1'])->assertRedirect();

        $this->assertTrue($workspace->fresh()->isPublished());

        $this->post("/oversight/{$workspace->id}/publication", ['publish' => '0'])
            ->assertRedirect();

        $workspace->refresh();

        $this->assertFalse($workspace->isPublished());
        $this->assertNull($workspace->published_at);
        $this->assertDatabaseHas('audit_events', ['event_key' => 'SYLLABUS_UNPUBLISHED']);

        // The decision itself is kept.
        $this->assertSame(SyllabusWorkspace::STATUS_APPROVED, $workspace->status);
    }

    public function test_publication_is_refused_before_a_decision(): void
    {
        $workspace = $this->submittedWorkspace();

        $this->actingAsRole('director');

        $this->post("/oversight/{$workspace->id}/publication", ['publish' => '1'])
            ->assertSessionHas('error');

        $this->assertFalse($workspace->fresh()->isPublished());
    }

    public function test_an_unpublished_syllabus_disappears_from_the_catalogue(): void
    {
        $workspace = $this->submittedWorkspace();

        $this->actingAsRole('director');
        $this->post("/oversight/{$workspace->id}/approve", ['publish' => '1']);

        $this->get('/public')->assertSee($workspace->course_code);

        $this->post("/oversight/{$workspace->id}/publication", ['publish' => '0']);

        $this->get('/public')->assertDontSee($workspace->course_code);
        $this->get("/public/{$workspace->id}")->assertNotFound();
    }

    public function test_the_submitted_pdf_is_served_to_the_director(): void
    {
        $workspace = $this->submittedWorkspace();

        $this->actingAsRole('director');

        $response = $this->get("/oversight/{$workspace->id}/submission.pdf");

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
    }

    public function test_a_missing_submission_file_returns_not_found(): void
    {
        $workspace = $this->submittedWorkspace();
        $workspace->update(['submitted_pdf_path' => 'syllabus-submissions/missing.pdf']);

        $this->actingAsRole('director');

        $this->get("/oversight/{$workspace->id}/submission.pdf")->assertNotFound();
    }

    private function submittedWorkspace(string $courseCode = 'COMP 001', string $programKey = 'BSIT 3-1'): SyllabusWorkspace
    {
        $pdf = 'syllabus-submissions/tests/'.uniqid('syllabus-', true).'.pdf';
        $docx = str_replace('.pdf', '.docx', $pdf);

        Storage::disk('local')->put($pdf, '%PDF-1.4 test syllabus');
        Storage::disk('local')->put($docx, 'docx body');

        $workspace = SyllabusWorkspace::create([
            'title' => $courseCode.' Course Syllabus',
            'course_code' => $courseCode,
            'program_key' => $programKey,
            'kind' => SyllabusWorkspace::KIND_FACULTY,
            'status' => SyllabusWorkspace::STATUS_SUBMITTED,
            'submitted_at' => now(),
            'submission_note' => 'For your review.',
            'submitted_pdf_path' => $pdf,
            'submitted_docx_path' => $docx,
            'owner_issuer' => 'http://localhost:8000',
            'owner_subject' => '12',
            'owner_role' => 'faculty',
            'last_saved_at' => now(),
        ]);

        $revision = SyllabusWorkspaceRevision::create([
            'workspace_id' => $workspace->id,
            'revision_no' => 1,
            'content' => '<h1>COURSE SYLLABUS</h1><p>Body</p>',
            'checksum_sha256' => hash('sha256', 'body'),
            'note' => 'Started from the official template.',
            'created_by_issuer' => 'http://localhost:8000',
            'created_by_subject' => '12',
            'created_by_role' => 'faculty',
        ]);

        $workspace->update([
            'current_revision_id' => $revision->id,
            'submitted_revision_id' => $revision->id,
        ]);

        return $workspace->refresh();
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
