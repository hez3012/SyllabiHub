<?php

namespace Tests\Feature;

use App\Models\SyllabusWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicCatalogueTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_anonymous_visitor_sees_a_published_syllabus(): void
    {
        $workspace = $this->publishedWorkspace();

        $this->get('/public')
            ->assertOk()
            ->assertSee($workspace->course_code)
            ->assertSee('Current');
    }

    public function test_a_private_approval_is_not_listed(): void
    {
        $workspace = $this->publishedWorkspace();
        $workspace->update(['published_at' => null, 'official_slot' => null]);

        $this->get('/public')
            ->assertOk()
            ->assertDontSee($workspace->course_code);
    }

    public function test_a_submitted_or_returned_syllabus_is_not_listed(): void
    {
        $workspace = $this->publishedWorkspace();
        $workspace->update([
            'status' => SyllabusWorkspace::STATUS_SUBMITTED,
            'published_at' => null,
            'official_slot' => null,
        ]);

        $this->get('/public')->assertDontSee($workspace->course_code);

        $workspace->update(['status' => SyllabusWorkspace::STATUS_REJECTED]);

        $this->get('/public')->assertDontSee($workspace->course_code);
    }

    public function test_a_withdrawn_version_is_hidden_and_unreachable(): void
    {
        $workspace = $this->publishedWorkspace();
        $workspace->update(['withdrawn_at' => now()]);

        $this->get('/public')->assertDontSee($workspace->course_code);
        $this->get("/public/{$workspace->id}")->assertNotFound();
        $this->get("/public/{$workspace->id}/file.pdf")->assertNotFound();
    }

    public function test_a_previous_version_stays_visible_with_the_current_one(): void
    {
        $older = $this->publishedWorkspace([
            'official_slot' => null,
            'status' => SyllabusWorkspace::STATUS_ARCHIVED,
            'published_at' => now()->subMonth(),
        ]);
        $newer = $this->publishedWorkspace([
            'published_at' => now(),
        ]);

        $this->get('/public')
            ->assertOk()
            ->assertSee($newer->course_code)
            ->assertSee('See archived versions');

        $this->get("/public/{$older->id}")
            ->assertOk()
            ->assertSee('Previous version');
    }

    public function test_a_draft_workspace_is_not_reachable(): void
    {
        $workspace = $this->publishedWorkspace();
        $workspace->update(['published_at' => null, 'status' => SyllabusWorkspace::STATUS_DRAFT]);

        $this->get("/public/{$workspace->id}")->assertNotFound();
    }

    public function test_the_published_pdf_is_served_anonymously(): void
    {
        $workspace = $this->publishedWorkspace();

        $this->get("/public/{$workspace->id}/file.pdf")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_the_frozen_published_copy_is_served_and_previewed(): void
    {
        $workspace = $this->publishedWorkspace();

        $pdf = 'syllabus-published/'.$workspace->id.'/frozen.pdf';
        $docx = 'syllabus-published/'.$workspace->id.'/frozen.docx';

        Storage::disk('local')->put($pdf, '%PDF-1.4 frozen published copy');
        Storage::disk('local')->put($docx, 'frozen docx body');

        $workspace->update([
            'published_pdf_path' => $pdf,
            'published_docx_path' => $docx,
        ]);

        $this->get('/public/'.$workspace->id)
            ->assertOk()
            ->assertSee($workspace->course_code)
            ->assertDontSee('This version is unavailable');

        $this->get('/public/'.$workspace->id.'/file.pdf')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->get('/public/'.$workspace->id.'/file.docx')->assertOk();
    }

    private function publishedWorkspace(array $overrides = []): SyllabusWorkspace
    {
        $pdf = 'syllabus-submissions/tests/'.uniqid('public-', true).'.pdf';
        $docx = str_replace('.pdf', '.docx', $pdf);

        Storage::disk('local')->put($pdf, '%PDF-1.4 published syllabus');
        Storage::disk('local')->put($docx, 'docx body');

        return SyllabusWorkspace::create(array_merge([
            'title' => 'COMP 001 Course Syllabus',
            'course_code' => 'COMP 001',
            'program_key' => 'BSIT 3-1',
            'kind' => SyllabusWorkspace::KIND_FACULTY,
            'status' => SyllabusWorkspace::STATUS_APPROVED,
            'official_slot' => SyllabusWorkspace::OFFICIAL_SLOT,
            'published_at' => now(),
            'reviewed_at' => now(),
            'submitted_pdf_path' => $pdf,
            'submitted_docx_path' => $docx,
            'owner_issuer' => 'http://localhost:8000',
            'owner_subject' => '12',
            'owner_role' => 'faculty',
            'last_saved_at' => now(),
        ], $overrides));
    }
}
