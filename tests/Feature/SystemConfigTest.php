<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureFrrsContextIsValid;
use App\Http\Middleware\EnsurePermission;
use App\Http\Middleware\FinalizeFrrsHandoff;
use App\Http\Middleware\SyllabiHubRequestForgery;
use App\Models\AuthContext;
use App\Models\ExternalIdentity;
use App\Support\Configuration\ConfigurationService;
use Database\Seeders\RbacPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SystemConfigTest extends TestCase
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

    public function test_a_super_admin_sees_status_and_saves_the_text_settings(): void
    {
        $this->actingAsRole('superadmin');

        $response = $this->get('/system-config');

        $response->assertOk()
            ->assertSee('Environment')
            ->assertSee('FRRS client secret');

        $secret = (string) config('services.frrs.client_secret');

        if ($secret !== '') {
            $response->assertDontSee($secret);
        }

        $this->post('/system-config', [
            'public_intro' => 'Browse the approved syllabi of PUP-Taguig.',
            'support_contact' => 'help@pup.edu.ph',
            'workspace_intro' => 'Edit your syllabus and send it to the Director.',
        ])->assertRedirect();

        $this->assertSame(
            'Browse the approved syllabi of PUP-Taguig.',
            app(ConfigurationService::class)->values()['public_intro'],
        );

        $this->assertDatabaseHas('audit_events', ['event_key' => 'SYSTEM_CONFIG_UPDATED']);

        $this->get('/public')->assertOk()->assertSee('Browse the approved syllabi of PUP-Taguig.');
    }

    public function test_an_admin_cannot_open_system_configuration(): void
    {
        $this->actingAsRole('admin');

        $this->get('/system-config')->assertForbidden();
        $this->post('/system-config', ['public_intro' => 'x'])->assertForbidden();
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
