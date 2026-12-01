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

class RbacGovernanceTest extends TestCase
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

    public function test_super_admin_can_save_a_checklist_change(): void
    {
        $this->actingAsRole('superadmin');

        $this->post('/rbac/checklists', [
            'profile' => 'faculty',
            'permissions' => ['workspace.view' => 'deny'],
        ])->assertRedirect();

        $this->assertDatabaseHas('role_permission_defaults', [
            'profile_key' => 'faculty',
            'permission_key' => 'workspace.view',
            'effect' => 'deny',
        ]);
        $this->assertDatabaseHas('audit_events', ['event_key' => 'RBAC_CHECKLIST_UPDATED']);
    }

    public function test_protected_keys_cannot_be_changed_through_the_checklist(): void
    {
        $this->actingAsRole('superadmin');

        $this->post('/rbac/checklists', [
            'profile' => 'superadmin',
            'permissions' => ['rbac.profiles.manage' => 'deny'],
        ])->assertRedirect();

        $this->assertDatabaseHas('role_permission_defaults', [
            'profile_key' => 'superadmin',
            'permission_key' => 'rbac.profiles.manage',
            'effect' => 'allow',
        ]);
    }

    public function test_faculty_cannot_view_global_checklists(): void
    {
        $this->actingAsRole('faculty');

        $this->get('/rbac/checklists')->assertForbidden();
    }

    public function test_admin_can_open_the_user_permission_list(): void
    {
        $this->actingAsRole('admin');

        $this->get('/rbac/users')->assertOk()->assertSee('User permissions');
    }

    public function test_admin_can_save_a_user_checklist(): void
    {
        $this->actingAsRole('admin');

        $target = ExternalIdentity::create([
            'issuer' => 'http://localhost:8000',
            'subject' => '99',
            'first_seen_at' => now(),
            'last_seen_at' => now(),
        ]);

        AuthContext::create([
            'external_identity_id' => $target->id,
            'role_key' => 'faculty',
            'context_id' => str_pad('faculty-99', 32, 'x'),
            'status' => AuthContext::STATUS_ACTIVE,
            'issued_at' => now(),
            'activated_at' => now(),
        ]);

        $this->get('/rbac/users/'.$target->id)->assertOk()->assertSee('Account 99');

        $this->post('/rbac/users/'.$target->id, [
            'role' => 'faculty',
            'permissions' => [
                'workspace.view' => 'deny',
                'syllabus_authoring.view' => 'deny',
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('permission_overrides', [
            'issuer' => 'http://localhost:8000',
            'subject' => '99',
            'role_key' => 'faculty',
            'permission_key' => 'workspace.view',
            'effect' => 'deny',
        ]);

        $this->assertDatabaseHas('audit_events', ['event_key' => 'RBAC_USER_CHECKLIST_UPDATED']);
    }

    public function test_admin_cannot_target_the_super_admin_profile(): void
    {
        $this->actingAsRole('admin');

        $target = ExternalIdentity::create([
            'issuer' => 'http://localhost:8000',
            'subject' => '99',
            'first_seen_at' => now(),
            'last_seen_at' => now(),
        ]);

        $this->post('/rbac/users/'.$target->id, [
            'role' => 'superadmin',
            'permissions' => ['workspace.view' => 'allow'],
        ])->assertSessionHas('error');

        $this->assertSame(0, PermissionOverride::count());
    }

    public function test_admin_cannot_target_an_admin_profile(): void
    {
        $this->actingAsRole('admin');

        $target = ExternalIdentity::create([
            'issuer' => 'http://localhost:8000',
            'subject' => '99',
            'first_seen_at' => now(),
            'last_seen_at' => now(),
        ]);

        $this->post('/rbac/users/'.$target->id, [
            'role' => 'admin',
            'permissions' => ['workspace.view' => 'allow'],
        ])->assertSessionHas('error');

        $this->assertSame(0, PermissionOverride::count());
    }

    public function test_admin_cannot_change_its_own_checklist(): void
    {
        $context = $this->actingAsRole('admin');

        $this->post('/rbac/users/'.$context->externalIdentity->id, [
            'role' => 'faculty',
            'permissions' => ['workspace.view' => 'allow'],
        ])->assertSessionHas('error');

        $this->assertSame(0, PermissionOverride::count());
    }

    public function test_permission_history_is_visible_to_super_admin(): void
    {
        $this->actingAsRole('superadmin');

        $this->get('/rbac/history')->assertOk();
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
