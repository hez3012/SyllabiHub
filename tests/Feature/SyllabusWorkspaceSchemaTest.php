<?php

namespace Tests\Feature;

use App\Models\SyllabusPreset;
use App\Models\SyllabusPush;
use App\Models\SyllabusWorkspace;
use App\Models\SyllabusWorkspaceRevision;
use App\Support\Documents\PupSyllabusTemplate;
use App\Support\Syllabus\SyllabusWorkspaceService;
use Database\Seeders\SyllabusPresetSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SyllabusWorkspaceSchemaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SyllabusPresetSeeder::class);
    }

    public function test_the_default_preset_seeds_every_section(): void
    {
        $preset = SyllabusPreset::where('key', SyllabusPreset::DEFAULT_KEY)->firstOrFail();

        $this->assertSame('PUP Course Syllabus', $preset->name);
        $this->assertTrue($preset->is_default);
        $this->assertCount(count(PupSyllabusTemplate::sections()), $preset->sections());

        $keys = array_column($preset->sections(), 'key');

        $this->assertContains('course_information', $keys);
        $this->assertContains('institutional', $keys);
        $this->assertContains('program_learning_outcomes', $keys);
        $this->assertContains('obtl_plan', $keys);
        $this->assertContains('signatories', $keys);
    }

    public function test_the_preset_carries_the_institutional_content(): void
    {
        $preset = SyllabusPreset::where('key', SyllabusPreset::DEFAULT_KEY)->firstOrFail();
        $html = $preset->html();

        $this->assertStringContainsString('VISION', $html);
        $this->assertStringContainsString('A Leading Comprehensive Polytechnic University in Asia', $html);
        $this->assertStringContainsString('QUALITY POLICY STATEMENT', $html);
        $this->assertStringContainsString('Critical and Creative Thinking', $html);
        $this->assertStringContainsString('COLLEGE GOALS AND OBJECTIVES', $html);
        $this->assertStringContainsString('COURSE SYLLABUS', $html);
    }

    public function test_the_preset_keeps_the_page_and_font_specification(): void
    {
        $preset = SyllabusPreset::where('key', SyllabusPreset::DEFAULT_KEY)->firstOrFail();
        $structure = $preset->structure;

        $this->assertSame(13, $structure['page']['width_in']);
        $this->assertSame(8.5, $structure['page']['height_in']);
        $this->assertSame('landscape', $structure['page']['orientation']);
        $this->assertSame('Verdana', $structure['fonts']['body']['name']);
        $this->assertSame('Calibri', $structure['fonts']['header']['name']);
        $this->assertSame('Arial', $structure['fonts']['footer']['name']);
        $this->assertSame('PUP-TAGUIG - COURSE SYLLABUS', $preset->headerText());
    }

    public function test_creating_a_workspace_creates_its_first_revision(): void
    {
        $workspace = app(SyllabusWorkspaceService::class)->create(
            $this->actor(),
            'INTE 403 Template',
            'INTE 403',
            'BSIT',
        );

        $this->assertSame(SyllabusWorkspace::STATUS_DRAFT, $workspace->status);
        $this->assertNotNull($workspace->current_revision_id);

        $revision = $workspace->currentRevision;

        $this->assertSame(1, $revision->revision_no);
        $this->assertSame(hash('sha256', $revision->content), $revision->checksum_sha256);
        $this->assertStringContainsString('VISION', $revision->content);
        $this->assertSame(1, SyllabusWorkspaceRevision::count());
    }

    public function test_saving_the_same_content_does_not_create_a_revision(): void
    {
        $service = app(SyllabusWorkspaceService::class);
        $workspace = $service->create($this->actor(), 'Draft', 'INTE 403', 'BSIT');

        $content = $workspace->currentRevision->content;

        $this->assertNull($service->saveRevision($workspace, $content, $this->actor()));
        $this->assertSame(1, SyllabusWorkspaceRevision::count());
    }

    public function test_changed_content_creates_the_next_revision(): void
    {
        $service = app(SyllabusWorkspaceService::class);
        $workspace = $service->create($this->actor(), 'Draft', 'INTE 403', 'BSIT');

        $revision = $service->saveRevision($workspace, '<p>Edited</p>', $this->actor(), 'Edited');

        $this->assertNotNull($revision);
        $this->assertSame(2, $revision->revision_no);
        $this->assertSame($revision->id, $workspace->fresh()->current_revision_id);
        $this->assertSame(2, SyllabusWorkspaceRevision::count());
    }

    public function test_a_push_records_the_exact_revision(): void
    {
        $workspace = app(SyllabusWorkspaceService::class)->create(
            $this->actor(),
            'Draft',
            'INTE 403',
            'BSIT',
        );

        $revision = $workspace->currentRevision;

        $push = SyllabusPush::create([
            'workspace_id' => $workspace->id,
            'revision_id' => $revision->id,
            'course_code' => 'INTE 403',
            'program_key' => 'BSIT',
            'frrs_program_id' => 3,
            'status' => SyllabusPush::STATUS_SUCCEEDED,
            'frrs_syllabus_id' => 501,
            'actor_issuer' => 'http://localhost:8000',
            'actor_subject' => '1',
            'actor_role' => 'admin',
        ]);

        $this->assertTrue($push->succeeded());
        $this->assertSame($revision->id, $push->revision->id);
        $this->assertSame($workspace->id, $push->workspace->id);
    }

    /**
     * @return array{issuer: string, subject: string, role_key: string}
     */
    private function actor(): array
    {
        return [
            'issuer' => 'http://localhost:8000',
            'subject' => '1',
            'role_key' => 'admin',
        ];
    }
}
