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
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RoleSwitchTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<array{role_id:int, role_key:string, label:string, active:bool}> */
    private array $roles = [];

    /** @var array{status:int, body:array<string, mixed>} */
    private array $switchResponse = [];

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

        $this->roles = [
            ['role_id' => 1, 'role_key' => 'faculty', 'label' => 'Faculty', 'active' => false],
            ['role_id' => 3, 'role_key' => 'director', 'label' => 'Director', 'active' => true],
        ];

        $this->switchResponse = [
            'status' => 200,
            'body' => ['data' => ['role_id' => 1, 'role_key' => 'faculty']],
        ];

        Http::fake(function ($request) {
            if (str_contains($request->url(), '/switch-role')) {
                return Http::response($this->switchResponse['body'], $this->switchResponse['status']);
            }

            if (str_contains($request->url(), '/api/syllabihub/roles')) {
                return Http::response(['data' => $this->roles], 200);
            }

            return Http::response([], 200);
        });
    }

    public function test_the_role_list_is_proxied_from_frrs(): void
    {
        $this->actingAsRole('director');

        $this->getJson('/session/roles')
            ->assertOk()
            ->assertJsonPath('data.0.role_key', 'faculty')
            ->assertJsonPath('data.1.role_key', 'director')
            ->assertJsonPath('data.1.active', true);
    }

    public function test_switching_updates_the_local_profile(): void
    {
        $context = $this->actingAsRole('director');

        $this->post('/session/switch-role', ['role_id' => 1])
            ->assertRedirect(route('workspace.index'))
            ->assertSessionHas('status');

        $this->assertSame('faculty', $context->fresh()->role_key);
        $this->assertDatabaseHas('audit_events', ['event_key' => 'FRRS_ROLE_SWITCHED']);
    }

    public function test_a_refused_switch_keeps_the_current_profile(): void
    {
        $context = $this->actingAsRole('director');

        $this->switchResponse = [
            'status' => 403,
            'body' => ['error' => 'access_denied'],
        ];

        $this->post('/session/switch-role', ['role_id' => 1])
            ->assertSessionHas('error');

        $this->assertSame('director', $context->fresh()->role_key);
        $this->assertDatabaseMissing('audit_events', ['event_key' => 'FRRS_ROLE_SWITCHED']);
    }

    public function test_a_role_without_a_syllabihub_profile_is_refused(): void
    {
        $context = $this->actingAsRole('director');

        $this->switchResponse = [
            'status' => 200,
            'body' => ['data' => ['role_id' => 9, 'role_key' => 'registrar']],
        ];

        $this->post('/session/switch-role', ['role_id' => 9])
            ->assertSessionHas('error');

        $this->assertSame('director', $context->fresh()->role_key);
    }

    public function test_the_top_bar_offers_the_switch_control_to_a_governance_account(): void
    {
        $this->actingAsRole('admin');

        $this->get('/modules')
            ->assertOk()
            ->assertSee('Switch role')
            ->assertSee('Switch role</h2>', false);
    }

    public function test_a_faculty_only_account_has_no_switch_control(): void
    {
        $this->roles = [
            ['role_id' => 1, 'role_key' => 'faculty', 'label' => 'Faculty', 'active' => true],
        ];

        $this->actingAsRole('faculty');

        $this->get('/modules')
            ->assertOk()
            ->assertDontSee('Switch role');
    }

    public function test_a_faculty_session_of_a_governance_account_keeps_the_switch(): void
    {
        $this->roles = [
            ['role_id' => 1, 'role_key' => 'faculty', 'label' => 'Faculty', 'active' => true],
            ['role_id' => 3, 'role_key' => 'director', 'label' => 'Director', 'active' => false],
        ];

        $this->actingAsRole('faculty');

        $this->get('/modules')->assertOk()->assertSee('Switch role');
    }

    public function test_a_faculty_only_account_cannot_switch_roles(): void
    {
        $this->roles = [
            ['role_id' => 1, 'role_key' => 'faculty', 'label' => 'Faculty', 'active' => true],
        ];

        $context = $this->actingAsRole('faculty');

        $this->post('/session/switch-role', ['role_id' => 3])
            ->assertSessionHas('error');

        $this->assertSame('faculty', $context->fresh()->role_key);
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
