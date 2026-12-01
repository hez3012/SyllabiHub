<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureFrrsContextIsValid;
use App\Http\Middleware\EnsurePermission;
use App\Http\Middleware\FinalizeFrrsHandoff;
use App\Http\Middleware\SyllabiHubRequestForgery;
use App\Models\AuthContext;
use App\Models\ExternalIdentity;
use App\Models\PermissionOverride;
use Database\Seeders\RbacPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Functional simulation: drive the real endpoints and assert that permission
 * changes actually change access, not just the UI.
 */
class RbacSimulationTest extends TestCase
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

    public function test_a_per_user_deny_really_blocks_that_user_only(): void
    {
        $admin = $this->sessionFor('admin', '88');
        $facultyA = $this->sessionFor('faculty', '12');
        $facultyB = $this->sessionFor('faculty', '13');

        $this->actingAsContext($facultyA);
        $this->get('/workspace')->assertOk();

        $this->actingAsContext($facultyB);
        $this->get('/workspace')->assertOk();

        $this->actingAsContext($admin);
        $this->post('/rbac/users/'.$facultyA->externalIdentity->id, [
            'role' => 'faculty',
            'permissions' => ['workspace.view' => 'deny'],
        ])->assertRedirect();

        $this->assertDatabaseHas('permission_overrides', [
            'subject' => '12',
            'role_key' => 'faculty',
            'permission_key' => 'workspace.view',
            'effect' => 'deny',
        ]);

        $this->actingAsContext($facultyA);
        $this->get('/workspace')->assertForbidden();

        $this->actingAsContext($facultyB);
        $this->get('/workspace')->assertOk();
    }

    public function test_a_role_default_change_applies_to_everyone_in_that_role(): void
    {
        $superadmin = $this->sessionFor('superadmin', '1');
        $facultyA = $this->sessionFor('faculty', '12');
        $facultyB = $this->sessionFor('faculty', '13');

        $this->actingAsContext($superadmin);
        $this->post('/rbac/checklists', [
            'profile' => 'faculty',
            'permissions' => ['workspace.view' => 'deny'],
        ])->assertRedirect();

        $this->actingAsContext($facultyA);
        $this->get('/workspace')->assertForbidden();

        $this->actingAsContext($facultyB);
        $this->get('/workspace')->assertForbidden();
    }

    public function test_a_per_user_allow_beats_a_role_deny(): void
    {
        $superadmin = $this->sessionFor('superadmin', '1');
        $facultyA = $this->sessionFor('faculty', '12');
        $facultyB = $this->sessionFor('faculty', '13');

        $this->actingAsContext($superadmin);
        $this->post('/rbac/checklists', [
            'profile' => 'faculty',
            'permissions' => ['workspace.view' => 'deny'],
        ]);

        $this->post('/rbac/users/'.$facultyA->externalIdentity->id, [
            'role' => 'faculty',
            'permissions' => ['workspace.view' => 'allow'],
        ]);

        $this->actingAsContext($facultyA);
        $this->get('/workspace')->assertOk();

        $this->actingAsContext($facultyB);
        $this->get('/workspace')->assertForbidden();
    }

    public function test_returning_to_the_default_revokes_the_override(): void
    {
        $admin = $this->sessionFor('admin', '88');
        $faculty = $this->sessionFor('faculty', '12');

        $this->actingAsContext($admin);

        $this->post('/rbac/users/'.$faculty->externalIdentity->id, [
            'role' => 'faculty',
            'permissions' => ['audit.view.own' => 'deny'],
        ])->assertRedirect();

        $this->assertSame(1, PermissionOverride::query()->whereNull('revoked_at')->count());

        // faculty allowed by default, so setting it back to allow removes the override
        $this->post('/rbac/users/'.$faculty->externalIdentity->id, [
            'role' => 'faculty',
            'permissions' => ['audit.view.own' => 'allow'],
        ]);

        $this->assertSame(0, PermissionOverride::query()->whereNull('revoked_at')->count());

        $this->actingAsContext($faculty);
        $this->get('/audit')->assertOk();
    }

    public function test_the_director_review_gate_is_real(): void
    {
        $director = $this->sessionFor('director', '2');
        $faculty = $this->sessionFor('faculty', '12');

        $this->actingAsContext($director);
        $this->get('/oversight')->assertOk();

        $this->actingAsContext($faculty);
        $this->get('/oversight')->assertForbidden();
    }

    public function test_admin_and_super_admin_permissions_are_locked_everywhere(): void
    {
        $superadmin = $this->sessionFor('superadmin', '1');
        $adminIdentity = $this->sessionFor('admin', '88');
        $faculty = $this->sessionFor('faculty', '12');

        $this->actingAsContext($superadmin);

        $this->post('/rbac/checklists', [
            'profile' => 'admin',
            'permissions' => ['workspace.view' => 'allow'],
        ])->assertSessionHas('error');

        $this->post('/rbac/checklists', [
            'profile' => 'superadmin',
            'permissions' => ['workspace.view' => 'allow'],
        ])->assertSessionHas('error');

        $this->post('/rbac/users/'.$adminIdentity->externalIdentity->id, [
            'role' => 'admin',
            'permissions' => ['workspace.view' => 'allow'],
        ])->assertSessionHas('error');

        $this->assertSame(0, PermissionOverride::count());

        // The faculty profile is still editable.
        $this->post('/rbac/users/'.$faculty->externalIdentity->id, [
            'role' => 'faculty',
            'permissions' => ['workspace.view' => 'deny'],
        ])->assertRedirect();

        $this->assertSame(1, PermissionOverride::query()->whereNull('revoked_at')->count());
    }

    private function sessionFor(string $role, string $subject): AuthContext
    {
        $identity = ExternalIdentity::firstOrCreate(
            ['issuer' => 'http://localhost:8000', 'subject' => $subject],
            ['first_seen_at' => now(), 'last_seen_at' => now()],
        );

        return AuthContext::create([
            'external_identity_id' => $identity->id,
            'role_key' => $role,
            'context_id' => str_pad($role.$subject, 32, 'x'),
            'status' => AuthContext::STATUS_ACTIVE,
            'issued_at' => now(),
            'activated_at' => now(),
        ]);
    }

    private function actingAsContext(AuthContext $context): void
    {
        $this->withSession(['frrs_auth_context_id' => $context->id]);
    }
}
