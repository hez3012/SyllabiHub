<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureFrrsContextIsValid;
use App\Http\Middleware\EnsurePermission;
use App\Http\Middleware\FinalizeFrrsHandoff;
use App\Http\Middleware\SyllabiHubRequestForgery;
use App\Models\AuthContext;
use App\Models\ExternalIdentity;
use Database\Seeders\RbacPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UmoPocTest extends TestCase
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

    public function test_the_poc_page_renders_the_isolated_iframe(): void
    {
        $this->actingAsRole('admin');

        $this->get('/poc/umo')
            ->assertOk()
            ->assertSee('Umo proof of concept')
            ->assertSee('poc/umo-app/index.html');
    }

    public function test_the_poc_generates_a_docx_from_editor_html(): void
    {
        $this->actingAsRole('admin');

        $response = $this->post('/poc/umo/docx', [
            'html' => '<h1>Course Syllabus</h1><p>Body text</p>'
                .'<table><tbody>'
                .'<tr><td>A</td><td>B</td></tr>'
                .'<tr><td>1</td><td>2</td></tr>'
                .'</tbody></table>',
            'title' => 'Course Syllabus',
        ]);

        $response->assertOk();
        $response->assertHeader(
            'content-type',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        );

        $binary = $response->streamedContent();
        $this->assertGreaterThan(2000, strlen($binary));

        $path = tempnam(sys_get_temp_dir(), 'poc-test-').'.docx';
        file_put_contents($path, $binary);

        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($path));
        $document = $zip->getFromName('word/document.xml');
        $zip->close();

        $properties = strpos($document, '<w:tblPr');
        $grid = strpos($document, '<w:tblGrid');

        $this->assertNotFalse($properties);
        $this->assertNotFalse($grid);
        $this->assertLessThan($grid, $properties, 'w:tblPr must precede w:tblGrid');

        // Tables wrapped in <tbody> (the editor's output) must still render.
        $this->assertGreaterThanOrEqual(1, substr_count($document, '<w:tbl>'));
        $this->assertStringContainsString('1', $document);

        unlink($path);
    }

    public function test_the_poc_rejects_an_empty_payload(): void
    {
        $this->actingAsRole('admin');

        $this->post('/poc/umo/docx', ['html' => ''])
            ->assertSessionHasErrors('html');
    }

    public function test_the_poc_accepts_html_with_unclosed_tags_from_the_editor(): void
    {
        $this->actingAsRole('admin');

        $html = '<h1>COURSE SYLLABUS</h1><p>Line one<br>Line two<br></p>'
            .'<table><tr><td colspan="2">Merged</td></tr><tr><td>A</td><td>B</td></tr></table>'
            .'<p><span style="color: #ff0000;">red</span></p>';

        $this->post('/poc/umo/docx', ['html' => $html])
            ->assertOk()
            ->assertHeader(
                'content-type',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
            );
    }

    public function test_the_poc_generates_a_pdf(): void
    {
        $this->actingAsRole('admin');

        $response = $this->post('/poc/umo/pdf', [
            'html' => '<h1>Course Syllabus</h1><p>Body text</p><table><tr><td>A</td></tr></table>',
        ]);

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');

        $body = $response->streamedContent();

        $this->assertStringStartsWith('%PDF', $body);
        $this->assertGreaterThan(1000, strlen($body));
    }

    private function actingAsRole(string $role): AuthContext
    {
        $identity = ExternalIdentity::create([
            'issuer' => 'http://localhost:8000',
            'subject' => '1',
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
