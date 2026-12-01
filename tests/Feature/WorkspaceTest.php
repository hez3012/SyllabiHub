<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureFrrsContextIsValid;
use App\Http\Middleware\EnsurePermission;
use App\Http\Middleware\FinalizeFrrsHandoff;
use App\Http\Middleware\SyllabiHubRequestForgery;
use App\Models\AuthContext;
use App\Models\ExternalIdentity;
use App\Models\SyllabusPush;
use App\Models\SyllabusWorkspace;
use App\Models\SyllabusWorkspaceRevision;
use App\Support\Documents\SyllabusDocxBuilder;
use App\Support\Syllabus\SyllabusPushReconciler;
use App\Support\Syllabus\SyllabusWorkspaceService;
use Database\Seeders\RbacPermissionSeeder;
use Database\Seeders\SyllabusPresetSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class WorkspaceTest extends TestCase
{
    use RefreshDatabase;

    private array $frrsSyllabi = [];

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

        $this->frrsSyllabi = [];

        Http::fake(function ($request) {
            if ($request->method() === 'POST') {
                return Http::response([
                    'data' => [
                        'syllabus_id' => 501,
                        'course_code' => 'COMP 001',
                        'program_id' => 1,
                        'syllabus_status' => 'draft',
                        'file_name' => 'push.docx',
                    ],
                ], 201);
            }

            return Http::response([
                'data' => [],
                'courses' => [],
                'syllabi' => $this->frrsSyllabi,
            ], 200);
        });
    }

    public function test_an_admin_can_open_the_workspace_list(): void
    {
        $this->actingAsRole('admin');

        $this->get('/workspace')
            ->assertOk()
            ->assertSee('Syllabus workspace')
            ->assertSee('New template');
    }

    public function test_faculty_can_open_the_workspace_and_cannot_create_an_authoring_template(): void
    {
        $this->actingAsRole('faculty');

        $this->get('/workspace')->assertOk();

        $this->post('/workspace', [
            'title' => 'Nope',
            'course_code' => 'COMP 001',
            'program_key' => 'BSIT 3-1',
            'frrs_course_id' => 1,
            'frrs_program_id' => 1,
        ])->assertForbidden();

        $this->assertSame(0, SyllabusWorkspace::count());
    }

    public function test_faculty_sees_the_faculty_copy_on_the_workspace_page(): void
    {
        $this->actingAsRole('faculty');

        $this->get('/workspace')
            ->assertOk()
            ->assertSee('Faculty workspace')
            ->assertSee('Director for approval')
            ->assertDontSee('FRRS as a draft');
    }

    public function test_the_sidebar_links_the_workspace_module_to_the_workspace_page(): void
    {
        $this->actingAsRole('faculty');

        $this->get('/workspace')
            ->assertOk()
            ->assertSee('href="'.route('workspace.index').'"', false);
    }

    public function test_faculty_can_start_a_workspace_from_the_finalized_frrs_syllabus(): void
    {
        $path = (new SyllabusDocxBuilder)->build(
            '<h1>COURSE SYLLABUS</h1><p>Body text</p>',
            'PUP-TAGUIG - COURSE SYLLABUS',
        );

        $bytes = file_get_contents($path);
        unlink($path);

        Http::swap(new Factory);
        Http::fake([
            '*/course-templates/*/file*' => Http::response($bytes, 200),
            '*' => Http::response([], 200),
        ]);

        $this->actingAsRole('faculty');

        $this->post('/workspace/from-template', [
            'course_id' => 232,
            'course_code' => 'COMP 001',
            'course_subject' => 'Computer Fundamentals',
            'program_id' => 2,
            'program_key' => 'DIT 1-1',
            'section_id' => 4,
            'syllabus_id' => 20,
        ])->assertRedirect();

        if (session('error')) {
            $this->fail(session('error'));
        }

        $workspace = SyllabusWorkspace::firstOrFail();

        $this->assertSame(SyllabusWorkspace::KIND_FACULTY, $workspace->kind);
        $this->assertSame(232, $workspace->frrs_course_id);
        $this->assertSame('DIT 1-1', $workspace->program_key);
        $this->assertStringContainsString('COURSE SYLLABUS', $workspace->currentRevision->content);
    }

    public function test_a_revision_is_named_with_its_version_and_saved_time(): void
    {
        $this->actingAsRole('admin');
        $this->createWorkspace('Named revisions');

        $workspace = SyllabusWorkspace::firstOrFail();

        $label = $this->getJson("/workspace/{$workspace->id}/revisions")
            ->assertOk()
            ->json('revisions.0.label');

        $this->assertMatchesRegularExpression(
            '/^v1 · [A-Z][a-z]{2} \d{2}, \d{4} · \d{1,2}:\d{2} [AP]M$/',
            (string) $label,
        );
    }

    public function test_a_faculty_copy_and_its_finalized_source_share_one_row(): void
    {
        Http::swap(new Factory);
        Http::fake([
            '*' => Http::response([
                'data' => [[
                    'course_id' => 232,
                    'course_code' => 'COMP 001',
                    'course_subject' => 'Computer Fundamentals',
                    'file_name' => 'comp.docx',
                    'status' => 'finalized',
                    'source' => 'course_level',
                    'syllabus_id' => 20,
                    'file_available' => true,
                    'updated_at' => now()->toIso8601String(),
                    'offerings' => [[
                        'program_id' => 2,
                        'program_code' => 'DIT',
                        'year_section' => '1-1',
                        'section_id' => 4,
                    ]],
                    'programs' => [],
                ]],
                'courses' => [],
                'syllabi' => [],
            ], 200),
        ]);

        $this->actingAsRole('faculty');
        $this->facultyWorkspace('COMP 001', 'DIT 1-1');

        $html = $this->get('/workspace')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<tbody x-data'));
        $this->assertStringContainsString('See official template', $html);
        $this->assertStringContainsString('Finalized in FRRS', $html);
        $this->assertStringContainsString('My workspace', $html);
    }

    public function test_an_archived_copy_collapses_under_the_active_one(): void
    {
        $this->actingAsRole('admin');
        $this->createWorkspace('First copy');
        $first = SyllabusWorkspace::firstOrFail();
        $this->post("/workspace/{$first->id}/archive")->assertRedirect();

        $this->createWorkspace('Second copy');

        $html = $this->get('/workspace')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<tbody x-data'));
        $this->assertStringContainsString('See archived copies', $html);
        $this->assertStringContainsString('Archived', $html);
    }

    public function test_the_workspace_list_shows_the_version_name_with_its_date(): void
    {
        $this->actingAsRole('admin');
        $this->createWorkspace('Versions column');

        $workspace = SyllabusWorkspace::firstOrFail();
        $title = $workspace->currentRevision->title();

        $this->assertStringStartsWith('v1 · ', $title);

        $this->get('/workspace')
            ->assertOk()
            ->assertSee('Versions')
            ->assertSee($title);
    }

    public function test_the_editor_send_modal_uses_the_live_revision_list(): void
    {
        $this->actingAsRole('faculty');
        $workspace = $this->facultyWorkspace();

        $this->postJson("/workspace/{$workspace->id}/revisions", [
            'content' => '<p>Second pass</p>',
            'note' => 'Second pass',
        ])->assertOk();

        $this->get("/workspace/{$workspace->id}/editor")
            ->assertOk()
            ->assertSee('x-for="revision in revisions"', false)
            ->assertSee('name="revision_id"', false);
    }

    public function test_a_returned_workspace_shows_the_note_and_a_modal(): void
    {
        $this->actingAsRole('faculty');
        $workspace = $this->facultyWorkspace();
        $workspace->update([
            'status' => SyllabusWorkspace::STATUS_REJECTED,
            'review_note' => 'Please add the course outcomes.',
        ]);

        $this->get('/workspace')
            ->assertOk()
            ->assertSee('Returned')
            ->assertSee('Please add the course outcomes.');

        $this->get("/workspace/{$workspace->id}/editor")
            ->assertOk()
            ->assertSee('Returned by the Director')
            ->assertSee('Please add the course outcomes.')
            ->assertSee('Start editing')
            ->assertDontSee('Waiting for the Director');
    }

    public function test_revision_actions_are_hidden_while_sent_to_the_director(): void
    {
        $this->actingAsRole('faculty');
        $workspace = $this->facultyWorkspace();
        $workspace->update(['status' => SyllabusWorkspace::STATUS_SUBMITTED]);

        $this->get("/workspace/{$workspace->id}/editor")
            ->assertOk()
            ->assertDontSee('confirmDelete(revision)', false)
            ->assertDontSee('restore(revision)', false);
    }

    public function test_faculty_can_send_a_workspace_to_the_director(): void
    {
        $this->actingAsRole('faculty');
        $workspace = $this->facultyWorkspace();

        $this->post("/workspace/{$workspace->id}/submit", [
            'revision_id' => $workspace->current_revision_id,
            'note' => 'For your review, sir.',
        ])->assertRedirect(route('workspace.editor', $workspace));

        $workspace->refresh();

        $this->assertSame(SyllabusWorkspace::STATUS_SUBMITTED, $workspace->status);
        $this->assertNotNull($workspace->submitted_at);
        $this->assertSame($workspace->current_revision_id, $workspace->submitted_revision_id);
        $this->assertSame('For your review, sir.', $workspace->submission_note);
        $this->assertTrue(Storage::disk('local')->exists((string) $workspace->submitted_docx_path));
        $this->assertTrue(Storage::disk('local')->exists((string) $workspace->submitted_pdf_path));
        $this->assertDatabaseHas('audit_events', ['event_key' => 'SYLLABUS_SENT_TO_DIRECTOR']);
    }

    public function test_a_submitted_workspace_is_read_only(): void
    {
        $this->actingAsRole('faculty');
        $workspace = $this->facultyWorkspace();
        $workspace->update(['status' => SyllabusWorkspace::STATUS_SUBMITTED]);

        $this->postJson("/workspace/{$workspace->id}/draft", ['content' => '<p>Edited</p>'])
            ->assertStatus(423);

        $this->postJson("/workspace/{$workspace->id}/revisions", ['content' => '<p>Edited</p>'])
            ->assertStatus(423);

        $this->post("/workspace/{$workspace->id}/archive")->assertSessionHas('error');
        $this->delete("/workspace/{$workspace->id}")->assertSessionHas('error');

        $this->assertSame(SyllabusWorkspace::STATUS_SUBMITTED, $workspace->fresh()->status);

        $this->get("/workspace/{$workspace->id}/editor")
            ->assertOk()
            ->assertSee('readonly=1', false)
            ->assertSee('Waiting for the Director');
    }

    public function test_faculty_can_edit_their_own_faculty_workspace(): void
    {
        $this->actingAsRole('faculty');
        $workspace = $this->facultyWorkspace();

        $this->postJson("/workspace/{$workspace->id}/draft", ['content' => '<p>Edited</p>'])
            ->assertOk()
            ->assertJson(['saved' => true]);

        $this->postJson("/workspace/{$workspace->id}/revisions", [
            'content' => '<p>Edited</p>',
            'note' => 'My changes',
        ])->assertOk()->assertJson(['saved' => true, 'created' => true]);

        $this->assertSame(2, $workspace->revisions()->count());
    }

    public function test_an_authoring_workspace_cannot_be_sent_to_the_director(): void
    {
        $this->actingAsRole('admin');
        $this->createWorkspace('Authoring');

        $workspace = SyllabusWorkspace::firstOrFail();

        $this->post("/workspace/{$workspace->id}/submit", [
            'revision_id' => $workspace->current_revision_id,
        ])->assertForbidden();
    }

    public function test_creating_a_workspace_stores_the_first_revision(): void
    {
        $this->actingAsRole('admin');

        $this->post('/workspace', [
            'title' => 'INTE 403 Template',
            'course_code' => 'INTE 403',
            'program_key' => 'BSIT 3-1',
            'frrs_course_id' => 77,
            'frrs_program_id' => 3,
            'frrs_section_id' => 12,
        ])->assertRedirect();

        $workspace = SyllabusWorkspace::firstOrFail();

        $this->assertSame('INTE 403 Template', $workspace->title);
        $this->assertSame(SyllabusWorkspace::STATUS_DRAFT, $workspace->status);
        $this->assertSame(77, $workspace->frrs_course_id);
        $this->assertSame(3, $workspace->frrs_program_id);
        $this->assertSame(1, SyllabusWorkspaceRevision::count());
        $this->assertNotNull($workspace->current_revision_id);
        $this->assertStringContainsString('VISION', $workspace->currentRevision->content);

        $this->assertDatabaseHas('audit_events', ['event_key' => 'SYLLABUS_WORKSPACE_CREATED']);
    }

    public function test_a_workspace_only_lists_for_its_owner(): void
    {
        $this->actingAsRole('admin');
        $this->createWorkspace('Own template');

        // A different admin identity must not see it.
        $this->actingAsRole('superadmin');

        $this->get('/workspace')
            ->assertOk()
            ->assertDontSee('Own template');
    }

    public function test_a_workspace_can_be_archived_and_restored(): void
    {
        $this->actingAsRole('admin');
        $this->createWorkspace('Archive me');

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
        $this->createWorkspace('History template');

        $workspace = SyllabusWorkspace::firstOrFail();

        $this->get("/workspace/{$workspace->id}")
            ->assertOk()
            ->assertSee('History template')
            ->assertSee('Revisions')
            ->assertSee('v1');
    }

    public function test_the_editor_page_renders_the_frame(): void
    {
        $this->actingAsRole('admin');
        $this->createWorkspace('Editor template');

        $workspace = SyllabusWorkspace::firstOrFail();

        $this->get("/workspace/{$workspace->id}/editor")
            ->assertOk()
            ->assertSee('workspace-frame')
            ->assertSee('poc/umo-app/index.html')
            ->assertSeeInOrder([
                route('workspace.push', $workspace),
                'name="revision_id"',
            ]);
    }

    public function test_the_content_endpoint_returns_the_draft(): void
    {
        $this->actingAsRole('admin');
        $this->createWorkspace('Content template');

        $workspace = SyllabusWorkspace::firstOrFail();

        $this->getJson("/workspace/{$workspace->id}/content")
            ->assertOk()
            ->assertJsonPath('workspace.id', $workspace->id)
            ->assertJsonPath('workspace.current_revision', 1)
            ->assertJsonStructure(['workspace' => ['title', 'status'], 'header', 'content']);
    }

    public function test_autosave_writes_the_draft_without_a_revision(): void
    {
        $this->actingAsRole('admin');
        $this->createWorkspace('Autosave template');

        $workspace = SyllabusWorkspace::firstOrFail();

        $this->postJson("/workspace/{$workspace->id}/draft", ['content' => '<p>Draft text</p>'])
            ->assertOk()
            ->assertJsonPath('saved', true);

        $this->assertSame('<p>Draft text</p>', $workspace->fresh()->draft_content);
        $this->assertSame(1, SyllabusWorkspaceRevision::count());
    }

    public function test_manual_save_creates_the_next_revision(): void
    {
        $this->actingAsRole('admin');
        $this->createWorkspace('Save template');

        $workspace = SyllabusWorkspace::firstOrFail();

        $this->postJson("/workspace/{$workspace->id}/revisions", ['content' => '<p>Saved</p>'])
            ->assertOk()
            ->assertJsonPath('created', true)
            ->assertJsonPath('revision', 2);

        $this->assertSame(2, SyllabusWorkspaceRevision::count());
        $this->assertSame(2, $workspace->fresh()->currentRevision->revision_no);
        $this->assertDatabaseHas('audit_events', ['event_key' => 'SYLLABUS_REVISION_CREATED']);
    }

    public function test_restoring_a_revision_creates_a_new_revision(): void
    {
        $this->actingAsRole('admin');
        $this->createWorkspace('Restore template');

        $workspace = SyllabusWorkspace::firstOrFail();
        $original = $workspace->currentRevision;

        $this->postJson("/workspace/{$workspace->id}/revisions", ['content' => '<p>Changed</p>']);
        $this->post("/workspace/{$workspace->id}/revisions/{$original->id}/restore")->assertRedirect();

        $fresh = $workspace->fresh();

        $this->assertSame(3, $fresh->currentRevision->revision_no);
        $this->assertSame($original->content, $fresh->currentRevision->content);
        $this->assertSame(3, SyllabusWorkspaceRevision::count());
    }

    public function test_deleting_a_revision_removes_it_and_keeps_the_history_consistent(): void
    {
        $this->actingAsRole('admin');
        $this->createWorkspace('Delete revision');
        $workspace = SyllabusWorkspace::firstOrFail();

        $this->postJson("/workspace/{$workspace->id}/revisions", ['content' => '<p>Second</p>']);
        $second = $workspace->fresh()->currentRevision;

        $this->delete("/workspace/{$workspace->id}/revisions/{$second->id}")->assertRedirect();

        $this->assertSame(1, SyllabusWorkspaceRevision::count());
        $this->assertSame(1, $workspace->fresh()->currentRevision->revision_no);
        $this->assertDatabaseHas('audit_events', ['event_key' => 'SYLLABUS_REVISION_DELETED']);
    }

    public function test_the_last_revision_cannot_be_deleted(): void
    {
        $this->actingAsRole('admin');
        $this->createWorkspace('Only one');
        $workspace = SyllabusWorkspace::firstOrFail();
        $revision = $workspace->currentRevision;

        $this->delete("/workspace/{$workspace->id}/revisions/{$revision->id}")
            ->assertSessionHas('error');

        $this->assertSame(1, SyllabusWorkspaceRevision::count());
    }

    public function test_a_revision_sent_to_frrs_cannot_be_deleted(): void
    {
        $this->actingAsRole('admin');
        $this->createWorkspace('Pushed');
        $workspace = SyllabusWorkspace::firstOrFail();
        $revision = $workspace->currentRevision;

        SyllabusPush::create([
            'workspace_id' => $workspace->id,
            'revision_id' => $revision->id,
            'course_code' => 'COMP 001',
            'status' => SyllabusPush::STATUS_SUCCEEDED,
            'actor_issuer' => 'http://localhost:8000',
            'actor_subject' => '1',
            'actor_role' => 'admin',
        ]);

        $this->postJson("/workspace/{$workspace->id}/revisions", ['content' => '<p>Second</p>']);

        $this->delete("/workspace/{$workspace->id}/revisions/{$revision->id}")
            ->assertSessionHas('error');

        $this->assertSame(2, SyllabusWorkspaceRevision::count());
    }

    public function test_the_preview_endpoint_renders_the_document(): void
    {
        $this->actingAsRole('admin');
        $this->createWorkspace('Preview template');

        $workspace = SyllabusWorkspace::firstOrFail();

        $this->get("/workspace/{$workspace->id}/preview")
            ->assertOk()
            ->assertSee('VISION')
            ->assertSee('COURSE SYLLABUS');
    }

    public function test_creating_a_workspace_goes_straight_to_the_editor(): void
    {
        $this->actingAsRole('admin');

        $response = $this->createWorkspace('Straight to editor');

        $workspace = SyllabusWorkspace::firstOrFail();

        $response->assertRedirect('/workspace/'.$workspace->id.'/editor');
    }

    public function test_deleting_a_workspace_removes_it_and_its_revisions(): void
    {
        $this->actingAsRole('admin');
        $this->createWorkspace('Delete me');

        $workspace = SyllabusWorkspace::firstOrFail();

        $this->delete("/workspace/{$workspace->id}")->assertRedirect('/workspace');

        $this->assertSame(0, SyllabusWorkspace::count());
        $this->assertSame(0, SyllabusWorkspaceRevision::count());
        $this->assertDatabaseHas('audit_events', ['event_key' => 'SYLLABUS_WORKSPACE_DELETED']);
    }

    public function test_another_owner_cannot_delete_the_workspace(): void
    {
        $this->actingAsRole('admin');
        $this->createWorkspace('Protected');

        $workspace = SyllabusWorkspace::firstOrFail();

        $this->actingAsRole('superadmin');

        $this->delete("/workspace/{$workspace->id}")->assertNotFound();
        $this->assertSame(1, SyllabusWorkspace::count());
    }

    public function test_an_imported_revision_records_the_source_note(): void
    {
        $this->actingAsRole('admin');
        $this->createWorkspace('Import template');

        $workspace = SyllabusWorkspace::firstOrFail();

        $this->postJson("/workspace/{$workspace->id}/revisions", [
            'content' => '<p>Imported body</p>',
            'note' => 'Imported from INTE403.docx',
        ])->assertOk();

        $this->assertDatabaseHas('syllabus_workspace_revisions', [
            'workspace_id' => $workspace->id,
            'note' => 'Imported from INTE403.docx',
        ]);
    }

    public function test_the_workspace_exports_a_docx(): void
    {
        $this->actingAsRole('admin');
        $this->createWorkspace('Export DOCX');
        $workspace = SyllabusWorkspace::firstOrFail();

        $response = $this->get("/workspace/{$workspace->id}/export/docx");

        $response->assertOk();
        $response->assertHeader(
            'content-type',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        );

        $this->assertGreaterThan(2000, strlen($response->streamedContent()));
    }

    public function test_the_workspace_exports_a_pdf(): void
    {
        $this->actingAsRole('admin');
        $this->createWorkspace('Export PDF');
        $workspace = SyllabusWorkspace::firstOrFail();

        $response = $this->get("/workspace/{$workspace->id}/export/pdf");

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');

        $body = $response->streamedContent();

        $this->assertStringStartsWith('%PDF', $body);
        $this->assertGreaterThan(1000, strlen($body));
    }

    public function test_faculty_cannot_export_a_workspace(): void
    {
        $this->actingAsRole('admin');
        $this->createWorkspace('Protected export');
        $workspace = SyllabusWorkspace::firstOrFail();

        $this->actingAsRole('faculty');

        $this->get("/workspace/{$workspace->id}/export/docx")->assertForbidden();
        $this->get("/workspace/{$workspace->id}/export/pdf")->assertForbidden();
    }

    public function test_a_bound_workspace_pushes_a_draft_to_frrs(): void
    {
        $this->actingAsRole('admin');
        $this->createWorkspace('Push me');

        $workspace = SyllabusWorkspace::firstOrFail();

        $this->post("/workspace/{$workspace->id}/push", [
            'revision_id' => $workspace->current_revision_id,
        ])
            ->assertRedirect('http://localhost:8000/course-syllabus-template?search=COMP+001')
            ->assertSessionHas('status');

        $this->assertDatabaseHas('syllabus_pushes', [
            'workspace_id' => $workspace->id,
            'status' => 'succeeded',
            'frrs_syllabus_id' => 501,
        ]);
        $this->assertSame(SyllabusWorkspace::STATUS_SENT, $workspace->fresh()->status);
        $this->assertDatabaseHas('audit_events', ['event_key' => 'SYLLABUS_PUSHED_TO_FRRS']);
    }

    public function test_an_unbound_workspace_cannot_be_pushed(): void
    {
        $actor = [
            'issuer' => 'http://localhost:8000',
            'subject' => '88',
            'role_key' => 'admin',
        ];

        $workspace = app(SyllabusWorkspaceService::class)
            ->create($actor, 'Unbound');

        $this->actingAsRole('admin');

        $this->post("/workspace/{$workspace->id}/push")
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(0, SyllabusPush::count());
    }

    public function test_faculty_cannot_push_to_frrs(): void
    {
        $this->actingAsRole('admin');
        $this->createWorkspace('Push protected');
        $workspace = SyllabusWorkspace::firstOrFail();

        $this->actingAsRole('faculty');

        $this->post("/workspace/{$workspace->id}/push")->assertForbidden();
    }

    public function test_a_sent_workspace_cannot_be_archived_or_deleted(): void
    {
        $this->actingAsRole('admin');
        $this->createWorkspace('Sent workspace');
        $workspace = SyllabusWorkspace::firstOrFail();
        $workspace->update(['status' => SyllabusWorkspace::STATUS_SENT]);

        $this->post("/workspace/{$workspace->id}/archive")->assertSessionHas('error');
        $this->assertSame(SyllabusWorkspace::STATUS_SENT, $workspace->fresh()->status);

        $this->delete("/workspace/{$workspace->id}")->assertSessionHas('error');
        $this->assertSame(1, SyllabusWorkspace::count());
    }

    public function test_a_deleted_frrs_draft_returns_the_workspace_to_draft(): void
    {
        $this->actingAsRole('admin');
        $this->createWorkspace('Removed in FRRS');
        $workspace = SyllabusWorkspace::firstOrFail();
        $workspace->update(['status' => SyllabusWorkspace::STATUS_SENT]);

        SyllabusPush::create([
            'workspace_id' => $workspace->id,
            'revision_id' => $workspace->current_revision_id,
            'course_code' => 'COMP 001',
            'program_key' => 'BSIT 3-1',
            'frrs_program_id' => 1,
            'status' => SyllabusPush::STATUS_SUCCEEDED,
            'frrs_syllabus_id' => 501,
            'actor_issuer' => 'http://localhost:8000',
            'actor_subject' => '88',
            'actor_role' => 'admin',
        ]);

        app(SyllabusPushReconciler::class)->reconcile([
            'issuer' => 'http://localhost:8000',
            'subject' => '88',
            'role_key' => 'admin',
        ]);

        $this->assertSame(SyllabusWorkspace::STATUS_DRAFT, $workspace->fresh()->status);
        $this->assertDatabaseHas('syllabus_pushes', [
            'workspace_id' => $workspace->id,
            'status' => SyllabusPush::STATUS_REMOVED,
        ]);
        $this->assertDatabaseHas('audit_events', ['event_key' => 'SYLLABUS_PUSH_REMOVED_IN_FRRS']);
    }

    public function test_opening_the_workspace_list_reconciles_removed_pushes(): void
    {
        $this->actingAsRole('admin');
        $this->createWorkspace('List reconciliation');
        $workspace = SyllabusWorkspace::firstOrFail();
        $workspace->update(['status' => SyllabusWorkspace::STATUS_SENT]);

        SyllabusPush::create([
            'workspace_id' => $workspace->id,
            'revision_id' => $workspace->current_revision_id,
            'course_code' => 'COMP 001',
            'program_key' => 'BSIT 3-1',
            'frrs_program_id' => 1,
            'status' => SyllabusPush::STATUS_SUCCEEDED,
            'frrs_syllabus_id' => 777,
            'actor_issuer' => 'http://localhost:8000',
            'actor_subject' => '88',
            'actor_role' => 'admin',
        ]);

        $this->get('/workspace')->assertOk();

        $this->assertSame(SyllabusWorkspace::STATUS_DRAFT, $workspace->fresh()->status);
    }

    public function test_a_workspace_stays_locked_while_frrs_still_has_an_upload(): void
    {
        $this->actingAsRole('admin');
        $this->createWorkspace('Still uploaded');
        $workspace = SyllabusWorkspace::firstOrFail();
        $workspace->update(['status' => SyllabusWorkspace::STATUS_SENT]);

        SyllabusPush::create([
            'workspace_id' => $workspace->id,
            'revision_id' => $workspace->current_revision_id,
            'course_code' => 'COMP 001',
            'program_key' => 'BSIT 3-1',
            'frrs_program_id' => 1,
            'status' => SyllabusPush::STATUS_SUCCEEDED,
            'frrs_syllabus_id' => 900,
            'actor_issuer' => 'http://localhost:8000',
            'actor_subject' => '88',
            'actor_role' => 'admin',
        ]);

        $this->frrsSyllabi = [
            ['id' => 900, 'course_id' => 1, 'program_id' => 1, 'file_available' => true],
        ];

        $this->get('/workspace')->assertOk();

        $this->assertSame(SyllabusWorkspace::STATUS_SENT, $workspace->fresh()->status);
    }

    public function test_a_row_without_a_file_does_not_keep_the_workspace_locked(): void
    {
        $this->actingAsRole('admin');
        $this->createWorkspace('Missing file');
        $workspace = SyllabusWorkspace::firstOrFail();
        $workspace->update(['status' => SyllabusWorkspace::STATUS_SENT]);

        SyllabusPush::create([
            'workspace_id' => $workspace->id,
            'revision_id' => $workspace->current_revision_id,
            'course_code' => 'COMP 001',
            'program_key' => 'BSIT 3-1',
            'frrs_program_id' => 1,
            'status' => SyllabusPush::STATUS_SUCCEEDED,
            'frrs_syllabus_id' => 901,
            'actor_issuer' => 'http://localhost:8000',
            'actor_subject' => '88',
            'actor_role' => 'admin',
        ]);

        $this->frrsSyllabi = [
            ['id' => 901, 'course_id' => 1, 'program_id' => 1, 'file_available' => false],
        ];

        $this->get('/workspace')->assertOk();

        $this->assertSame(SyllabusWorkspace::STATUS_DRAFT, $workspace->fresh()->status);
    }

    public function test_faculty_cannot_use_the_editor_endpoints(): void
    {
        $this->actingAsRole('admin');
        $this->createWorkspace('Private editor');
        $workspace = SyllabusWorkspace::firstOrFail();

        $this->actingAsRole('faculty');

        $this->get("/workspace/{$workspace->id}/editor")->assertForbidden();
        $this->postJson("/workspace/{$workspace->id}/draft", ['content' => 'x'])->assertForbidden();
    }

    public function test_another_owner_cannot_open_the_workspace(): void
    {
        $this->actingAsRole('admin');
        $this->createWorkspace('Private template');

        $workspace = SyllabusWorkspace::firstOrFail();

        $this->actingAsRole('superadmin');
        $this->get("/workspace/{$workspace->id}")->assertNotFound();
    }

    private function facultyWorkspace(string $courseCode = 'COMP 001', string $programKey = 'BSIT 3-1'): SyllabusWorkspace
    {
        $workspace = SyllabusWorkspace::create([
            'title' => $courseCode.' Course Syllabus',
            'course_code' => $courseCode,
            'program_key' => $programKey,
            'kind' => SyllabusWorkspace::KIND_FACULTY,
            'status' => SyllabusWorkspace::STATUS_DRAFT,
            'frrs_course_id' => 1,
            'frrs_program_id' => 1,
            'frrs_section_id' => 1,
            'owner_issuer' => 'http://localhost:8000',
            'owner_subject' => '12',
            'owner_role' => 'faculty',
            'last_saved_at' => now(),
        ]);

        $revision = SyllabusWorkspaceRevision::create([
            'workspace_id' => $workspace->id,
            'revision_no' => 1,
            'content' => '<h1>COURSE SYLLABUS</h1><p>Body text</p>',
            'checksum_sha256' => hash('sha256', 'body'),
            'note' => 'Started from the finalized FRRS syllabus.',
            'created_by_issuer' => 'http://localhost:8000',
            'created_by_subject' => '12',
            'created_by_role' => 'faculty',
        ]);

        $workspace->update(['current_revision_id' => $revision->id]);

        return $workspace->refresh();
    }

    /**
     * @return TestResponse
     */
    private function createWorkspace(string $title)
    {
        return $this->post('/workspace', [
            'title' => $title,
            'course_code' => 'COMP 001',
            'program_key' => 'BSIT 3-1',
            'frrs_course_id' => 1,
            'frrs_program_id' => 1,
            'frrs_section_id' => 1,
        ]);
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
