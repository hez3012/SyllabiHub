<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureFrrsContextIsValid;
use App\Http\Middleware\EnsurePermission;
use App\Http\Middleware\FinalizeFrrsHandoff;
use App\Http\Middleware\SyllabiHubRequestForgery;
use App\Models\AuthContext;
use App\Models\ExternalIdentity;
use App\Support\Audit\AuditService;
use Database\Seeders\RbacPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditTrailTest extends TestCase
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

    public function test_a_super_admin_sees_every_event_with_its_detail(): void
    {
        $this->record('SYLLABUS_WORKSPACE_CREATED', '88', 'admin', ['title' => 'COMP 001']);
        $this->record('SYLLABUS_RETURNED_TO_FACULTY', '12', 'faculty', ['note' => 'Fix the outline.']);

        $this->actingAsRole('superadmin');

        $this->get('/audit')
            ->assertOk()
            ->assertSee('Started a syllabus workspace')
            ->assertSee('Returned a syllabus to the faculty')
            ->assertSee('Read-only record.');
    }

    public function test_an_admin_sees_the_operational_stream(): void
    {
        $this->record('SYLLABUS_WORKSPACE_CREATED', '88', 'admin');

        $this->actingAsRole('admin');

        $this->get('/audit')
            ->assertOk()
            ->assertSee('Operational events')
            ->assertSee('Started a syllabus workspace');
    }

    public function test_a_director_sees_a_summary_instead_of_rows(): void
    {
        $this->record('SYLLABUS_APPROVED_AND_PUBLISHED', '2', 'director');
        $this->record('SYLLABUS_APPROVED_AND_PUBLISHED', '2', 'director');

        $this->actingAsRole('director');

        $response = $this->get('/audit')->assertOk();

        $response->assertSee('Event totals for the last 30 days', false);
        $response->assertSee('Approved and published a syllabus');
        $response->assertDontSee('Read-only record.');
    }

    public function test_faculty_only_see_their_own_events(): void
    {
        $this->record('SYLLABUS_WORKSPACE_CREATED', '12', 'faculty');
        $this->record('TEMPLATE_SYNC_COMPLETED', '88', 'admin');

        $this->actingAsRole('faculty');

        $this->get('/audit')
            ->assertOk()
            ->assertSee('Action SYLLABUS_WORKSPACE_CREATED')
            ->assertDontSee('Action TEMPLATE_SYNC_COMPLETED');
    }

    public function test_events_can_be_filtered_by_key(): void
    {
        $this->record('SYLLABUS_WORKSPACE_CREATED', '88', 'admin');
        $this->record('SYLLABUS_PUSHED_TO_FRRS', '88', 'admin');

        $this->actingAsRole('superadmin');

        $this->get('/audit?event_key=SYLLABUS_PUSHED_TO_FRRS')
            ->assertOk()
            ->assertSee('Action SYLLABUS_PUSHED_TO_FRRS')
            ->assertDontSee('Action SYLLABUS_WORKSPACE_CREATED');
    }

    public function test_failures_can_be_filtered(): void
    {
        $this->record('SYLLABUS_DECISION_FAILED', '2', 'director', [], 'failure');

        $this->actingAsRole('superadmin');

        $this->get('/audit?result=failure')
            ->assertOk()
            ->assertSee('A review decision could not be applied')
            ->assertSee('Failed');
    }

    public function test_the_search_suggests_event_names(): void
    {
        $this->record('SYLLABUS_APPROVED_AND_PUBLISHED', '2', 'director');

        $this->actingAsRole('superadmin');

        $this->getJson('/audit/suggest?q=approv')
            ->assertOk()
            ->assertJsonFragment(['label' => 'Approved and published a syllabus']);
    }

    public function test_the_pagination_shows_page_numbers(): void
    {
        for ($i = 0; $i < 25; $i++) {
            $this->record('SYLLABUS_WORKSPACE_CREATED', '88', 'admin');
        }

        $this->actingAsRole('superadmin');

        $this->get('/audit')
            ->assertOk()
            ->assertSee('aria-label="Audit trail pages"', false)
            ->assertSee('Page 1 of 2');
    }

    public function test_a_reversed_date_range_is_swapped(): void
    {
        $this->record('SYLLABUS_WORKSPACE_CREATED', '88', 'admin');

        $this->actingAsRole('superadmin');

        $this->get('/audit?from=2026-12-31&to=2026-01-01')
            ->assertOk()
            ->assertSee('Started a syllabus workspace');
    }

    private function record(string $key, string $subject, string $role, array $metadata = [], string $result = 'success'): void
    {
        AuditService::record(
            $key,
            'Action '.$key,
            ['issuer' => 'http://localhost:8000', 'subject' => $subject, 'role_key' => $role],
            $metadata,
            result: $result,
            resourceType: 'syllabus_workspace',
            resourceRef: '1',
        );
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
