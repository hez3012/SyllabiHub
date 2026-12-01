<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureFrrsContextIsValid;
use App\Http\Middleware\EnsurePermission;
use App\Http\Middleware\FinalizeFrrsHandoff;
use App\Http\Middleware\SyllabiHubRequestForgery;
use App\Models\AuthContext;
use App\Models\ExternalIdentity;
use App\Models\TemplatePackage;
use App\Models\TemplatePackageTransition;
use Database\Seeders\RbacPermissionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TemplateRetrievalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacPermissionSeeder::class);
        Storage::fake('local');

        $this->withoutMiddleware([
            EnsureFrrsContextIsValid::class,
            EnsurePermission::class,
            FinalizeFrrsHandoff::class,
            SyllabiHubRequestForgery::class,
        ]);
    }

    public function test_sync_stores_a_private_docx_snapshot_with_a_transition_and_audit_event(): void
    {
        $this->fakeFrrs([$this->source()], 'DOCX-BODY');

        $this->actingAsRole('admin');

        $this->post('/templates/sync')->assertRedirect();

        $package = TemplatePackage::firstOrFail();

        $this->assertSame('INTE 202', $package->course_code);
        $this->assertSame('BSIT', $package->program_key);
        $this->assertSame('docx', $package->file_extension);
        $this->assertSame(TemplatePackage::STATUS_READY, $package->readiness_status);
        $this->assertNull($package->blocked_reason);
        $this->assertSame(hash('sha256', 'DOCX-BODY'), $package->checksum_sha256);
        $this->assertSame(9, $package->byte_size);
        $this->assertFalse($package->isOfficial());
        $this->assertStringStartsWith('templates/inte-202/', $package->stored_path);
        $this->assertStringNotContainsString('..', $package->stored_path);

        Storage::disk('local')->assertExists($package->stored_path);
        $this->assertSame('DOCX-BODY', Storage::disk('local')->get($package->stored_path));

        $this->assertDatabaseHas('template_package_transitions', [
            'template_package_id' => $package->id,
            'to_status' => TemplatePackage::STATUS_READY,
        ]);
        $this->assertDatabaseHas('audit_events', ['event_key' => 'TEMPLATE_RETRIEVED']);
        $this->assertDatabaseHas('audit_events', ['event_key' => 'TEMPLATE_SYNC_COMPLETED']);
    }

    public function test_a_pdf_template_is_recorded_as_unsupported_format(): void
    {
        $this->fakeFrrs([
            $this->source([
                'file_name' => 'FIMA011.pdf',
                'file_extension' => 'pdf',
            ]),
        ], 'PDF-BODY');

        $this->actingAsRole('admin');

        $this->post('/templates/sync')->assertRedirect();

        $package = TemplatePackage::firstOrFail();

        $this->assertSame('pdf', $package->file_extension);
        $this->assertSame(TemplatePackage::STATUS_UNSUPPORTED_FORMAT, $package->readiness_status);
        $this->assertSame(TemplatePackage::BLOCKED_NOT_DOCX, $package->blocked_reason);
        $this->assertFalse($package->supportsPreparation());
    }

    public function test_an_unsupported_format_cannot_be_moved_through_readiness(): void
    {
        $this->fakeFrrs([
            $this->source(['file_extension' => 'pdf', 'file_name' => 'FIMA011.pdf']),
        ], 'PDF-BODY');

        $this->actingAsRole('superadmin');
        $this->post('/templates/sync');

        $package = TemplatePackage::firstOrFail();

        $this->post("/templates/{$package->id}/readiness", ['status' => 'ready'])
            ->assertSessionHasErrors('status');

        $this->assertSame(TemplatePackage::STATUS_UNSUPPORTED_FORMAT, $package->fresh()->readiness_status);
    }

    public function test_the_same_checksum_is_not_retrieved_twice(): void
    {
        $this->fakeFrrs([$this->source()], 'DOCX-BODY');

        $this->actingAsRole('admin');

        $this->post('/templates/sync');
        $this->post('/templates/sync');

        $this->assertSame(1, TemplatePackage::count());
        $this->assertSame(1, TemplatePackageTransition::count());
    }

    public function test_a_course_offered_in_two_programs_creates_one_package_per_program(): void
    {
        $this->fakeFrrs([
            $this->source([
                'programs' => [
                    ['program_id' => 3, 'program_code' => 'BSIT', 'program_title' => 'BS Information Technology'],
                    ['program_id' => 4, 'program_code' => 'BSCS', 'program_title' => 'BS Computer Science'],
                ],
            ]),
        ], 'DOCX-BODY');

        $this->actingAsRole('admin');
        $this->post('/templates/sync');

        $this->assertSame(2, TemplatePackage::count());
        $this->assertSame(['BSCS', 'BSIT'], TemplatePackage::orderBy('program_key')->pluck('program_key')->all());
        $this->assertSame(
            1,
            TemplatePackage::distinct()->count('stored_path'),
            'Both program packages should share one stored file.'
        );
    }

    public function test_a_course_without_a_program_mapping_is_blocked_not_ready(): void
    {
        $this->fakeFrrs([$this->source(['programs' => []])], 'DOCX-BODY');

        $this->actingAsRole('admin');
        $this->post('/templates/sync');

        $package = TemplatePackage::firstOrFail();

        $this->assertSame(TemplatePackage::PROGRAM_UNRESOLVED, $package->program_key);
        $this->assertSame(TemplatePackage::BLOCKED_NO_PROGRAM, $package->blocked_reason);
        $this->assertFalse($package->supportsPreparation());
        $this->assertSame(TemplatePackage::STATUS_RETRIEVED, $package->readiness_status);
    }

    public function test_a_failed_download_is_reported_without_creating_a_package(): void
    {
        Http::fake(function (Request $request) {
            if (str_ends_with($request->url(), '/file')) {
                return Http::response(['error' => 'template_file_missing'], 404);
            }

            return Http::response(['data' => [$this->source()]], 200);
        });

        $this->actingAsRole('admin');

        $this->post('/templates/sync')->assertRedirect();

        $report = collect(session('retrieval_report'));

        $this->assertSame('failed', $report->first()['outcome']);
        $this->assertSame(0, TemplatePackage::count());
        $this->assertDatabaseHas('audit_events', ['event_key' => 'TEMPLATE_SYNC_COMPLETED', 'result' => 'partial']);
    }

    public function test_a_source_file_missing_in_frrs_is_skipped_without_an_error(): void
    {
        $this->fakeFrrs([
            $this->source(['file_available' => false]),
            $this->source([
                'course_id' => 78,
                'course_code' => 'ACCO 013',
                'course_subject' => 'Taxation',
                'source' => 'faculty_finalized',
                'syllabus_id' => 10,
            ]),
        ], 'DOCX-BODY');

        $this->actingAsRole('admin');

        $this->post('/templates/sync')
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(1, TemplatePackage::count());

        $package = TemplatePackage::firstOrFail();
        $this->assertSame('ACCO 013', $package->course_code);
        $this->assertSame(TemplatePackage::SOURCE_FACULTY_FINALIZED, $package->source_kind);
        $this->assertSame(10, $package->source_syllabus_id);
    }

    public function test_a_finalized_faculty_file_is_downloaded_with_its_syllabus_id(): void
    {
        Http::fake(function (Request $request) {
            if (str_ends_with($request->url(), '/file?syllabus_id=10')) {
                return Http::response('DOCX-BODY', 200);
            }

            return Http::response(['data' => [
                $this->source([
                    'source' => 'faculty_finalized',
                    'syllabus_id' => 10,
                ]),
            ]], 200);
        });

        $this->actingAsRole('admin');

        $this->post('/templates/sync')->assertRedirect();

        $this->assertSame(1, TemplatePackage::count());
        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/file?syllabus_id=10'));
    }

    public function test_a_retrieved_docx_is_ready_for_faculty_use(): void
    {
        $package = $this->retrievedPackage();

        $this->assertSame(TemplatePackage::STATUS_READY, $package->readiness_status);
    }

    public function test_admin_cannot_mark_a_version_ready(): void
    {
        $package = $this->retrievedPackage();
        $package->update(['readiness_status' => TemplatePackage::STATUS_RETRIEVED]);

        $this->actingAsRole('admin');

        $this->post("/templates/{$package->id}/readiness", ['status' => 'ready'])->assertForbidden();
        $this->assertSame(TemplatePackage::STATUS_RETRIEVED, $package->fresh()->readiness_status);
    }

    public function test_super_admin_can_mark_a_retrieved_version_ready(): void
    {
        $package = $this->retrievedPackage();
        $package->update(['readiness_status' => TemplatePackage::STATUS_RETRIEVED]);

        $this->actingAsRole('superadmin');

        $this->post("/templates/{$package->id}/readiness", ['status' => 'ready'])->assertRedirect();

        $this->assertSame(TemplatePackage::STATUS_READY, $package->fresh()->readiness_status);
        $this->assertDatabaseHas('audit_events', ['event_key' => 'TEMPLATE_READINESS_CHANGED']);
    }

    public function test_marking_a_new_version_official_archives_the_previous_one(): void
    {
        $older = $this->retrievedPackage(['checksum_sha256' => str_repeat('a', 64), 'retrieved_at' => now()->subDay()]);
        $older->update(['official_slot' => TemplatePackage::OFFICIAL_SLOT, 'official_since' => now()->subDay()]);

        $newer = $this->retrievedPackage(['checksum_sha256' => str_repeat('b', 64)]);

        $this->actingAsRole('admin');

        $this->post("/templates/{$newer->id}/official")->assertRedirect();

        $this->assertTrue($newer->fresh()->isOfficial());
        $this->assertFalse($older->fresh()->isOfficial());
        $this->assertSame(1, TemplatePackage::official()->count());
        $this->assertDatabaseHas('audit_events', ['event_key' => 'TEMPLATE_OFFICIAL_SET']);
    }

    public function test_an_official_version_can_be_reverted(): void
    {
        $package = $this->retrievedPackage();
        $package->update(['official_slot' => TemplatePackage::OFFICIAL_SLOT, 'official_since' => now()]);

        $this->actingAsRole('admin');

        $this->post("/templates/{$package->id}/official/revoke")->assertRedirect();

        $package->refresh();

        $this->assertFalse($package->isOfficial());
        $this->assertNull($package->official_since);
        $this->assertSame(0, TemplatePackage::official()->count());
        $this->assertDatabaseHas('audit_events', ['event_key' => 'TEMPLATE_OFFICIAL_REVOKED']);

        // The version itself is kept.
        $this->assertDatabaseHas('template_packages', ['id' => $package->id]);
    }

    public function test_a_non_official_version_cannot_be_reverted(): void
    {
        $package = $this->retrievedPackage();

        $this->actingAsRole('admin');

        $this->post("/templates/{$package->id}/official/revoke")
            ->assertRedirect()
            ->assertSessionHas('status', 'That template is not marked official.');

        $this->assertDatabaseMissing('audit_events', ['event_key' => 'TEMPLATE_OFFICIAL_REVOKED']);
    }

    public function test_faculty_cannot_revert_an_official_version(): void
    {
        $package = $this->retrievedPackage();
        $package->update(['official_slot' => TemplatePackage::OFFICIAL_SLOT, 'official_since' => now()]);

        $this->actingAsRole('faculty');

        $this->post("/templates/{$package->id}/official/revoke")->assertForbidden();

        $this->assertTrue($package->fresh()->isOfficial());
    }

    public function test_the_database_refuses_two_official_versions_for_the_same_pair(): void
    {
        $first = $this->retrievedPackage(['checksum_sha256' => str_repeat('a', 64)]);
        $second = $this->retrievedPackage(['checksum_sha256' => str_repeat('b', 64)]);

        $first->update(['official_slot' => TemplatePackage::OFFICIAL_SLOT]);

        $this->expectException(QueryException::class);

        $second->update(['official_slot' => TemplatePackage::OFFICIAL_SLOT]);
    }

    public function test_retiring_an_official_template_clears_the_official_slot(): void
    {
        $package = $this->retrievedPackage();
        $package->update(['official_slot' => TemplatePackage::OFFICIAL_SLOT, 'official_since' => now()]);

        $this->actingAsRole('superadmin');

        $this->post("/templates/{$package->id}/readiness", ['status' => 'retired'])->assertRedirect();

        $this->assertTrue($package->fresh()->isRetired());
        $this->assertFalse($package->fresh()->isOfficial());
    }

    public function test_faculty_cannot_open_the_template_management_surface(): void
    {
        config(['services.frrs.enabled' => true]);

        $this->actingAsRole('faculty');

        $this->get('/templates')->assertForbidden();
    }

    public function test_the_template_page_renders_the_official_and_archived_sections(): void
    {
        $this->retrievedPackage();

        $this->actingAsRole('admin');

        $this->get('/templates')
            ->assertOk()
            ->assertSee('Course templates')
            ->assertSee('INTE 202')
            ->assertSee('INTE 202.docx')
            ->assertSee('Uploaded')
            ->assertSee('Retrieved')
            ->assertSee('Not official')
            ->assertSee('Make official')
            ->assertSee('Make this version official?')
            ->assertSee('Remove the official marking?')
            ->assertSee('Read the template status guide');
    }

    public function test_the_retrieval_modal_renders_after_a_sync(): void
    {
        $this->fakeFrrs([$this->source()], 'DOCX-BODY');

        $this->actingAsRole('admin');
        $this->post('/templates/sync');

        $this->get('/templates')
            ->assertOk()
            ->assertSee('Retrieval result')
            ->assertSee('New snapshot stored.');
    }

    public function test_the_template_module_shell_links_to_the_template_page(): void
    {
        $this->actingAsRole('admin');

        $this->get('/modules/template_document')
            ->assertOk()
            ->assertSee('Course templates');
    }

    public function test_a_deleted_frrs_source_removes_the_snapshot_from_the_active_lists(): void
    {
        $state = ['sources' => [$this->source()]];
        $this->fakeFrrsDynamic(function () use (&$state): array {
            return $state['sources'];
        }, 'DOCX-BODY');

        $this->actingAsRole('admin');
        $this->post('/templates/sync');

        $package = TemplatePackage::firstOrFail();
        $package->update(['official_slot' => TemplatePackage::OFFICIAL_SLOT, 'official_since' => now()]);

        // FRRS now returns nothing: the course or file was deleted.
        $state['sources'] = [];

        $this->post('/templates/sync')->assertRedirect();

        $package->refresh();

        $this->assertTrue($package->isRemoved());
        $this->assertFalse($package->isOfficial());
        $this->assertNull($package->official_slot);
        $this->assertSame(0, TemplatePackage::official()->count());
        $this->assertDatabaseHas('audit_events', ['event_key' => 'TEMPLATE_SOURCE_REMOVED']);
    }

    public function test_a_source_that_became_unavailable_is_treated_as_removed(): void
    {
        $state = ['sources' => [$this->source()]];
        $this->fakeFrrsDynamic(function () use (&$state): array {
            return $state['sources'];
        }, 'DOCX-BODY');

        $this->actingAsRole('admin');
        $this->post('/templates/sync');

        $this->assertSame(1, TemplatePackage::count());

        $state['sources'] = [$this->source(['file_available' => false])];
        $this->post('/templates/sync');

        $this->assertTrue(TemplatePackage::firstOrFail()->isRemoved());
        $this->assertSame(1, TemplatePackage::count(), 'The snapshot is kept as history.');
    }

    public function test_a_removed_snapshot_returns_when_frrs_holds_the_file_again(): void
    {
        $state = ['sources' => [$this->source()]];
        $this->fakeFrrsDynamic(function () use (&$state): array {
            return $state['sources'];
        }, 'DOCX-BODY');

        $this->actingAsRole('admin');
        $this->post('/templates/sync');

        $state['sources'] = [$this->source(['file_available' => false])];
        $this->post('/templates/sync');
        $this->assertTrue(TemplatePackage::firstOrFail()->isRemoved());

        $state['sources'] = [$this->source()];
        $this->post('/templates/sync');

        $this->assertSame(0, TemplatePackage::whereNotNull('source_removed_at')->count());
        $this->assertSame(1, TemplatePackage::count(), 'The same checksum is restored, not duplicated.');
    }

    public function test_the_retrieval_report_lists_each_course_outcome(): void
    {
        $this->fakeFrrs([
            $this->source(),
            $this->source([
                'course_id' => 78,
                'course_code' => 'FIMA 011',
                'file_available' => false,
            ]),
        ], 'DOCX-BODY');

        $this->actingAsRole('admin');

        $this->post('/templates/sync')
            ->assertRedirect()
            ->assertSessionHas('retrieval_report');

        $report = collect(session('retrieval_report'));

        $this->assertSame(2, $report->count());
        $this->assertSame('created', $report->firstWhere('course_code', 'INTE 202')['outcome']);
        $this->assertSame('missing', $report->firstWhere('course_code', 'FIMA 011')['outcome']);
    }

    public function test_the_template_table_can_be_searched(): void
    {
        $this->retrievedPackage(['course_code' => 'INTE 202', 'file_name' => 'INTE202.docx']);
        $this->retrievedPackage([
            'course_code' => 'FIMA 011',
            'program_key' => 'BSBA-MM',
            'program_code' => 'BSBA-MM',
            'file_name' => 'FIMA011.docx',
        ]);

        $this->actingAsRole('admin');

        $this->get('/templates?q=FIMA')
            ->assertOk()
            ->assertSee('FIMA 011')
            ->assertDontSee('INTE 202');
    }

    public function test_the_template_table_filters_by_status(): void
    {
        $this->retrievedPackage([
            'course_code' => 'AAAA 100',
            'readiness_status' => TemplatePackage::STATUS_READY,
        ]);
        $this->retrievedPackage([
            'course_code' => 'BBBB 200',
            'program_key' => 'BSIT-2',
            'program_code' => 'BSIT-2',
            'readiness_status' => TemplatePackage::STATUS_RETRIEVED,
        ]);

        $this->actingAsRole('admin');

        $this->get('/templates?status=ready')
            ->assertOk()
            ->assertSee('AAAA 100')
            ->assertDontSee('BBBB 200');
    }

    public function test_the_template_table_sorts_by_course_descending(): void
    {
        $this->retrievedPackage(['course_code' => 'AAAA 100']);
        $this->retrievedPackage([
            'course_code' => 'ZZZZ 900',
            'program_key' => 'BSIT-2',
            'program_code' => 'BSIT-2',
        ]);

        $this->actingAsRole('admin');

        $this->get('/templates?sort=course_desc')
            ->assertOk()
            ->assertSeeInOrder(['ZZZZ 900', 'AAAA 100']);
    }

    public function test_an_admin_can_restore_a_retired_version(): void
    {
        $package = $this->retrievedPackage();
        $package->update([
            'readiness_status' => TemplatePackage::STATUS_RETIRED,
            'retired_from_status' => TemplatePackage::STATUS_READY,
        ]);

        $this->actingAsRole('admin');

        $this->post("/templates/{$package->id}/restore")->assertRedirect();

        $fresh = $package->fresh();

        $this->assertSame(TemplatePackage::STATUS_RETRIEVED, $fresh->readiness_status);
        $this->assertNull($fresh->retired_from_status);
        $this->assertDatabaseHas('audit_events', ['event_key' => 'TEMPLATE_RESTORED']);
    }

    public function test_restoring_a_retired_version_as_super_admin_makes_it_ready(): void
    {
        $package = $this->retrievedPackage();
        $package->update([
            'readiness_status' => TemplatePackage::STATUS_RETIRED,
            'retired_from_status' => TemplatePackage::STATUS_READY,
        ]);

        $this->actingAsRole('superadmin');

        $this->post("/templates/{$package->id}/restore")->assertRedirect();

        $this->assertSame(TemplatePackage::STATUS_READY, $package->fresh()->readiness_status);
    }

    public function test_an_active_version_cannot_be_restored(): void
    {
        $package = $this->retrievedPackage();

        $this->actingAsRole('admin');

        $this->post("/templates/{$package->id}/restore")->assertSessionHas('error');

        $this->assertFalse($package->fresh()->isRetired());
    }

    public function test_only_an_archived_version_can_be_permanently_deleted(): void
    {
        $package = $this->retrievedPackage();

        $this->actingAsRole('admin');

        $this->delete("/templates/{$package->id}")->assertSessionHas('error');

        $this->assertSame(1, TemplatePackage::count());
    }

    public function test_a_retired_version_and_its_file_can_be_permanently_deleted(): void
    {
        Storage::disk('local')->put('templates/inte-202/file.docx', 'BODY');

        $package = $this->retrievedPackage([
            'readiness_status' => TemplatePackage::STATUS_RETIRED,
            'stored_path' => 'templates/inte-202/file.docx',
        ]);

        $this->actingAsRole('admin');

        $this->delete("/templates/{$package->id}")->assertRedirect();

        $this->assertSame(0, TemplatePackage::count());
        $this->assertDatabaseMissing('template_package_transitions', [
            'template_package_id' => $package->id,
        ]);
        Storage::disk('local')->assertMissing('templates/inte-202/file.docx');
        $this->assertDatabaseHas('audit_events', ['event_key' => 'TEMPLATE_DELETED_PERMANENTLY']);
    }

    public function test_a_shared_stored_file_is_kept_when_one_version_is_deleted(): void
    {
        Storage::disk('local')->put('templates/inte-202/shared.docx', 'BODY');

        $first = $this->retrievedPackage([
            'readiness_status' => TemplatePackage::STATUS_RETIRED,
            'stored_path' => 'templates/inte-202/shared.docx',
        ]);

        $this->retrievedPackage([
            'checksum_sha256' => str_repeat('d', 64),
            'stored_path' => 'templates/inte-202/shared.docx',
        ]);

        $this->actingAsRole('admin');
        $this->delete("/templates/{$first->id}")->assertRedirect();

        Storage::disk('local')->assertExists('templates/inte-202/shared.docx');
    }

    public function test_faculty_cannot_permanently_delete_a_version(): void
    {
        $package = $this->retrievedPackage(['readiness_status' => TemplatePackage::STATUS_RETIRED]);

        $this->actingAsRole('faculty');

        $this->delete("/templates/{$package->id}")->assertForbidden();

        $this->assertSame(1, TemplatePackage::count());
    }

    /**
     * The no-session redirect is covered by `PublicShellTest` because this class
     * disables the FRRS context middleware.
     *
     * @param  list<array<string, mixed>>  $sources
     */
    private function fakeFrrs(array $sources, string $bytes): void
    {
        $this->fakeFrrsDynamic(fn (): array => $sources, $bytes);
    }

    /**
     * A fake whose source list can change between syncs in the same test.
     *
     * `Http::fake()` merges stubs, so a later call cannot replace an earlier
     * one. A mutable closure keeps a single stub in charge.
     *
     * @param  callable(): list<array<string, mixed>>  $sources
     */
    private function fakeFrrsDynamic(callable $sources, string $bytes): void
    {
        Http::fake(function (Request $request) use ($sources, $bytes) {
            $list = $sources();

            if (preg_match('#/course-templates/(\d+)/file(\?.*)?$#', $request->url(), $matches)) {
                $courseId = (int) $matches[1];
                $source = collect($list)->firstWhere('course_id', $courseId);

                return $source === null
                    ? Http::response(['error' => 'template_file_missing'], 404)
                    : Http::response($bytes, 200);
            }

            if (str_ends_with($request->url(), '/course-templates')) {
                return Http::response(['data' => array_values($list)], 200);
            }

            return Http::response(['error' => 'unexpected'], 500);
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function source(array $overrides = []): array
    {
        return array_merge([
            'course_id' => 77,
            'course_code' => 'INTE 202',
            'course_subject' => 'Integrative Programming and Technologies',
            'file_name' => 'INTE 202 - Integrative Programming.docx',
            'file_extension' => 'docx',
            'status' => 'template',
            'updated_at' => '2026-11-20T10:00:00+08:00',
            'source' => 'course_level',
            'syllabus_id' => null,
            'file_available' => true,
            'programs' => [
                ['program_id' => 3, 'program_code' => 'BSIT', 'program_title' => 'BS Information Technology'],
            ],
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function retrievedPackage(array $overrides = []): TemplatePackage
    {
        return TemplatePackage::create(array_merge([
            'source_course_id' => 77,
            'course_code' => 'INTE 202',
            'course_subject' => 'Integrative Programming and Technologies',
            'source_program_id' => 3,
            'program_code' => 'BSIT',
            'program_title' => 'BS Information Technology',
            'program_key' => 'BSIT',
            'file_name' => 'INTE 202.docx',
            'file_extension' => 'docx',
            'stored_path' => 'templates/inte-202/'.str_repeat('c', 64).'.docx',
            'checksum_sha256' => str_repeat('c', 64),
            'byte_size' => 1024,
            'readiness_status' => TemplatePackage::STATUS_READY,
            'retrieved_at' => now(),
            'retrieved_by_issuer' => 'http://localhost:8000',
            'retrieved_by_subject' => '1',
            'retrieved_by_role' => 'admin',
        ], $overrides));
    }

    private function actingAsRole(string $role): AuthContext
    {
        $identity = ExternalIdentity::create([
            'issuer' => 'http://localhost:8000',
            'subject' => $role === 'admin' ? '88' : ($role === 'faculty' ? '12' : '1'),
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
