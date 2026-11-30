<?php

namespace Tests\Feature;

use App\Models\CatalogueEntry;
use App\Models\DocumentArtifact;
use App\Models\HandoffAttempt;
use App\Models\MaintenanceNotice;
use App\Models\SyllabusRevision;
use App\Models\SystemSetting;
use App\Models\TemplatePackage;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\BuildsRbacActors;
use Tests\TestCase;

/**
 * End-to-end module behaviour for workspace, templates, documents, handoff,
 * oversight, maintenance, configuration and catalogue.
 */
class SyllabusWorkflowTest extends TestCase
{
    use BuildsRbacActors;
    use RefreshDatabase;

    private function asRole(string $roleKey, string $subject = '100'): self
    {
        $this->enableIntegration();
        Http::fake(['*' => Http::response(['active' => true], 200)]);

        $actor = $this->actor($roleKey, $subject);
        $context = $this->createActiveContext($actor);

        $this->withSession(['auth_context_id' => $context->id]);

        return $this;
    }

    private function readyTemplate(): TemplatePackage
    {
        return TemplatePackage::create([
            'title' => 'Approved HAP Template',
            'source_reference' => 'FRRS-HAP-2026',
            'source_version' => 'v3',
            'mapping_version' => 'm1',
            'status' => TemplatePackage::STATUS_READY,
            'retrieved_at' => now(),
            'ready_at' => now(),
        ]);
    }

    private function makeWorkspace(string $subject, ?TemplatePackage $template = null): Workspace
    {
        $workspace = Workspace::create([
            'owner_issuer' => 'http://localhost:8000',
            'owner_subject' => $subject,
            'course_code' => 'IT 101',
            'course_title' => 'Introduction to Computing',
            'program' => 'BSIT',
            'academic_term' => 'First Semester 2026-2027',
            'status' => Workspace::STATUS_ACTIVE,
            'template_package_id' => $template?->id,
        ]);

        $workspace->document()->create([
            'content_html' => '<h1>Introduction to Computing</h1><p>Course description.</p>',
            'save_state' => 'saved',
            'last_saved_at' => now(),
        ]);

        return $workspace;
    }

    private function withDocx(Workspace $workspace, string $content = 'docx-bytes'): DocumentArtifact
    {
        Storage::disk('local')->put('artifacts/'.$workspace->document->id.'/syllabus.docx', $content);

        return DocumentArtifact::create([
            'syllabus_document_id' => $workspace->document->id,
            'format' => DocumentArtifact::FORMAT_DOCX,
            'source' => DocumentArtifact::SOURCE_GENERATED,
            'status' => DocumentArtifact::STATUS_AVAILABLE,
            'storage_path' => 'artifacts/'.$workspace->document->id.'/syllabus.docx',
            'original_name' => 'syllabus.docx',
            'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'size_bytes' => strlen($content),
            'checksum' => hash('sha256', $content),
            'created_by_subject' => (string) $workspace->owner_subject,
        ]);
    }

    public function test_homepage_shows_the_three_approved_access_choices(): void
    {
        $response = $this->get('/');
        $response->assertOk()
            ->assertSee('Login Locally via FRRS')
            ->assertSee('Login SyllabiHub via FRRS (IDP)')
            ->assertSee('Public View Access');
    }

    public function test_faculty_creates_and_lists_own_workspace_and_duplicate_is_rejected(): void
    {
        $this->asRole('faculty', '110');

        $this->post('/workspaces', [
            'course_code' => 'IT 201',
            'course_title' => 'Data Structures',
            'program' => 'BSIT',
            'academic_term' => 'First Semester 2026-2027',
        ])->assertRedirect();

        $this->assertSame(1, Workspace::query()->where('owner_subject', '110')->count());

        $this->post('/workspaces', [
            'course_code' => 'IT 201',
            'course_title' => 'Data Structures',
            'academic_term' => 'First Semester 2026-2027',
        ])->assertRedirect();

        $this->assertSame(1, Workspace::query()->where('owner_subject', '110')->count(), 'Duplicate must be rejected.');

        $this->get('/workspaces')->assertOk()->assertSee('IT 201')->assertSee('Data Structures');
    }

    public function test_faculty_cannot_read_or_edit_another_faculty_workspace(): void
    {
        $template = $this->readyTemplate();
        $other = $this->makeWorkspace('200', $template);

        $this->asRole('faculty', '201');

        $this->get('/workspaces/'.$other->id)->assertStatus(403);
        $this->get('/workspaces/'.$other->id.'/edit')->assertStatus(403);
        $this->post('/workspaces/'.$other->id.'/save', ['content_html' => '<p>hacked</p>'])->assertStatus(403);

        $this->assertStringContainsString('Course description', $other->document->fresh()->content_html);
    }

    public function test_director_oversight_sees_metadata_but_never_content_or_editing(): void
    {
        $template = $this->readyTemplate();
        $workspace = $this->makeWorkspace('210', $template);

        $this->asRole('director', '211');

        $this->get('/workspaces/'.$workspace->id)->assertOk()
            ->assertSee('Oversight view')
            ->assertDontSee('Course description');
        $this->get('/workspaces/'.$workspace->id.'/edit')->assertStatus(403);
    }

    public function test_save_sanitizes_content_and_creates_a_revision(): void
    {
        $template = $this->readyTemplate();
        $workspace = $this->makeWorkspace('220', $template);

        $this->asRole('faculty', '220');

        $this->post('/workspaces/'.$workspace->id.'/save', [
            'content_html' => '<h2>Objectives</h2><p onclick="steal()">Safe<script>alert(1)</script></p>',
            'checkpoint' => '1',
        ])->assertRedirect();

        $document = $workspace->document->fresh();
        $this->assertStringContainsString('<h2>Objectives</h2>', $document->content_html);
        $this->assertStringNotContainsString('<script', $document->content_html);
        $this->assertStringNotContainsString('onclick', $document->content_html);
        $this->assertSame(1, $document->revisions()->count());
        $this->assertSame(1, (int) $document->current_revision_number);
    }

    public function test_autosave_json_acknowledges_only_after_persistence(): void
    {
        $template = $this->readyTemplate();
        $workspace = $this->makeWorkspace('221', $template);

        $this->asRole('faculty', '221');

        $this->postJson('/workspaces/'.$workspace->id.'/save', [
            'content_html' => '<h1>Autosaved</h1>',
            'checkpoint' => 0,
        ])->assertOk()->assertJson(['saved' => true]);

        $this->assertStringContainsString('Autosaved', $workspace->document->fresh()->content_html);
    }

    public function test_revision_restore_creates_a_new_revision_and_preserves_history(): void
    {
        $template = $this->readyTemplate();
        $workspace = $this->makeWorkspace('230', $template);

        $this->asRole('faculty', '230');

        $this->post('/workspaces/'.$workspace->id.'/save', [
            'content_html' => '<h1>Version one</h1>',
            'checkpoint' => '1',
        ]);

        $first = SyllabusRevision::query()->where('syllabus_document_id', $workspace->document->id)->firstOrFail();

        $this->post('/workspaces/'.$workspace->id.'/save', [
            'content_html' => '<h1>Version two</h1>',
            'checkpoint' => '1',
        ]);

        $this->post('/workspaces/'.$workspace->id.'/revisions/'.$first->id.'/restore')->assertRedirect();

        $document = $workspace->document->fresh();
        $this->assertSame(3, $document->revisions()->count());
        $this->assertStringContainsString('Version one', $document->content_html);
        $this->assertStringContainsString('Version one', $first->fresh()->content_html, 'History must be immutable.');
        $this->assertSame(3, (int) $document->current_revision_number);
    }

    public function test_docx_generation_and_authorized_download(): void
    {
        Storage::fake('local');

        $template = $this->readyTemplate();
        $workspace = $this->makeWorkspace('240', $template);

        $this->asRole('faculty', '240');

        $this->post('/workspaces/'.$workspace->id.'/save', [
            'content_html' => '<h1>Course</h1><p>Content for the DOCX.</p>',
            'checkpoint' => '1',
        ]);

        $this->post('/workspaces/'.$workspace->id.'/artifacts/docx')->assertRedirect();

        $artifact = DocumentArtifact::query()
            ->where('syllabus_document_id', $workspace->document->id)
            ->where('format', DocumentArtifact::FORMAT_DOCX)
            ->where('status', DocumentArtifact::STATUS_AVAILABLE)
            ->firstOrFail();

        Storage::disk('local')->assertExists($artifact->storage_path);

        $this->get('/workspaces/'.$workspace->id.'/artifacts/'.$artifact->id.'/download')->assertOk();

        // Another faculty member cannot download the same artifact.
        $this->asRole('faculty', '241');
        $this->get('/workspaces/'.$workspace->id.'/artifacts/'.$artifact->id.'/download')->assertStatus(403);
    }

    public function test_handoff_requires_prerequisites_and_never_claims_receipt(): void
    {
        $template = $this->readyTemplate();
        $workspace = $this->makeWorkspace('250', $template);

        $this->asRole('faculty', '250');

        // No DOCX yet: blocked by prerequisites, no attempt row.
        $this->post('/workspaces/'.$workspace->id.'/handoff', ['confirm' => '1'])->assertRedirect();
        $this->assertSame(0, HandoffAttempt::query()->count());

        $this->post('/workspaces/'.$workspace->id.'/save', [
            'content_html' => '<h1>Complete</h1><p>Everything required.</p>',
            'checkpoint' => '1',
        ]);

        $this->withDocx($workspace);

        $this->post('/workspaces/'.$workspace->id.'/handoff', ['confirm' => '1'])->assertRedirect();

        $attempt = HandoffAttempt::query()->firstOrFail();
        $this->assertSame(HandoffAttempt::STATUS_BLOCKED, $attempt->status);
        $this->assertStringContainsString('No authorised FRRS submission-receipt endpoint', (string) $attempt->message);
        $this->assertNull($attempt->receipt_reference);
    }

    public function test_template_lifecycle_respects_role_boundaries(): void
    {
        $this->asRole('admin', '300');

        $this->post('/templates', [
            'title' => 'Technical Package',
            'source_reference' => 'FRRS-HAP-1',
            'source_version' => 'v1',
            'mapping_version' => 'm1',
        ])->assertRedirect();

        $package = TemplatePackage::query()->firstOrFail();
        $this->assertSame(TemplatePackage::STATUS_RETRIEVED, $package->status);

        $this->post('/templates/'.$package->id.'/transition', ['action' => 'prepare'])->assertRedirect();
        $this->assertSame(TemplatePackage::STATUS_UNDER_PREPARATION, $package->fresh()->status);

        $this->post('/templates/'.$package->id.'/transition', ['action' => 'validate', 'findings' => 'ok'])->assertRedirect();
        $this->assertSame(TemplatePackage::STATUS_UNDER_VALIDATION, $package->fresh()->status);

        // Admin may not publish readiness.
        $this->post('/templates/'.$package->id.'/transition', ['action' => 'ready'])->assertStatus(403);
        $this->assertSame(TemplatePackage::STATUS_UNDER_VALIDATION, $package->fresh()->status);

        $this->asRole('superadmin', '301');
        $this->post('/templates/'.$package->id.'/transition', ['action' => 'ready'])->assertRedirect();
        $this->assertSame(TemplatePackage::STATUS_READY, $package->fresh()->status);

        $this->post('/templates/'.$package->id.'/transition', ['action' => 'retire'])->assertRedirect();
        $this->assertSame(TemplatePackage::STATUS_RETIRED, $package->fresh()->status);
    }

    public function test_maintenance_notice_and_read_only_mode(): void
    {
        $this->asRole('faculty', '400');
        $this->get('/maintenance')->assertOk();
        $this->post('/maintenance/notices', ['title' => 'x', 'body' => 'y', 'severity' => 'info'])->assertStatus(403);

        $this->asRole('superadmin', '401');
        $this->post('/maintenance/notices', [
            'title' => 'Scheduled maintenance',
            'body' => 'SyllabiHub will be read-only.',
            'severity' => 'warning',
        ])->assertRedirect();

        $this->assertSame(1, MaintenanceNotice::query()->count());

        $this->post('/maintenance/mode', ['read_only' => '1', 'message' => 'Read-only window'])->assertRedirect();
        $this->assertSame('1', SystemSetting::value('maintenance.read_only'));

        $template = $this->readyTemplate();
        $workspace = $this->makeWorkspace('402', $template);

        $this->asRole('faculty', '402');
        $this->post('/workspaces/'.$workspace->id.'/save', ['content_html' => '<p>x</p>'])->assertStatus(503);

        // Reads still work in read-only mode.
        $this->get('/workspaces/'.$workspace->id)->assertOk();

        // Super Admin bypass can restore normal operation.
        $this->asRole('superadmin', '401');
        $this->post('/maintenance/mode', ['read_only' => '0', 'message' => ''])->assertRedirect();
        $this->assertSame('0', SystemSetting::value('maintenance.read_only'));
    }

    public function test_system_configuration_requires_super_admin_and_allowlisted_keys(): void
    {
        $this->asRole('faculty', '500');
        $this->get('/settings')->assertStatus(403);

        $this->asRole('superadmin', '501');
        $this->get('/settings')->assertOk()->assertSee('catalogue.intro_notice');

        $this->post('/settings', [
            'settings' => [
                ['key' => 'catalogue.intro_notice', 'value' => 'Public catalogue notice'],
            ],
        ])->assertRedirect();

        $this->assertSame('Public catalogue notice', SystemSetting::value('catalogue.intro_notice'));

        $this->post('/settings', [
            'settings' => [
                ['key' => 'app.key', 'value' => 'should-not-be-allowed'],
            ],
        ])->assertSessionHasErrors();
    }

    public function test_catalogue_listing_and_public_boundary(): void
    {
        $this->get('/public/catalogue')->assertOk();

        $this->asRole('superadmin', '600');
        $this->post('/catalogue', [
            'course_code' => 'IT 301',
            'course_title' => 'Software Engineering',
            'program' => 'BSIT',
            'academic_term' => 'First Semester 2026-2027',
            'summary' => 'Course summary',
        ])->assertRedirect();

        $entry = CatalogueEntry::query()->firstOrFail();
        $this->assertSame(CatalogueEntry::STATUS_DRAFT, $entry->status);

        $this->post('/catalogue/'.$entry->id.'/toggle')->assertRedirect();
        $this->assertSame(CatalogueEntry::STATUS_LISTED, $entry->fresh()->status);

        $this->get('/public/catalogue')->assertOk()->assertSee('IT 301');
        $this->get('/public/catalogue/'.$entry->id)->assertOk()->assertSee('No approved syllabus file is currently available');

        $this->post('/catalogue/'.$entry->id.'/toggle')->assertRedirect();
        $this->get('/public/catalogue/'.$entry->id)->assertStatus(404);

        // Admin without catalogue management permission cannot manage.
        $this->asRole('admin', '601');
        $this->post('/catalogue/'.$entry->id.'/toggle')->assertStatus(403);
    }

    public function test_oversight_aggregates_and_export_scope(): void
    {
        $template = $this->readyTemplate();
        $this->makeWorkspace('700', $template);
        $this->makeWorkspace('701', $template);

        $this->asRole('faculty', '700');
        $this->get('/oversight')->assertOk()->assertSee('Showing your own progress only');
        $this->get('/oversight/export')->assertStatus(403);

        $this->asRole('director', '702');
        $response = $this->get('/oversight')->assertOk();
        $response->assertSee('Active workspaces')->assertSee('2');
        $this->get('/oversight/export')->assertOk();
    }

    public function test_upload_rejects_signature_mismatch(): void
    {
        $template = $this->readyTemplate();
        $workspace = $this->makeWorkspace('800', $template);

        $this->asRole('faculty', '800');

        $this->post('/workspaces/'.$workspace->id.'/artifacts/upload', [
            'format' => 'pdf',
            'file' => UploadedFile::fake()->createWithContent('fake.pdf', 'not a real pdf'),
        ])->assertStatus(422);
    }
}
