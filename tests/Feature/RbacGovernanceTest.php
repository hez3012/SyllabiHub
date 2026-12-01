<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureFrrsContextIsValid;
use App\Http\Middleware\EnsurePermission;
use App\Http\Middleware\FinalizeFrrsHandoff;
use App\Http\Middleware\SyllabiHubRequestForgery;
use App\Models\AuthContext;
use App\Models\ExternalIdentity;
use App\Models\PermissionOverride;
use App\Models\RbacDelegation;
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

    public function test_admin_can_view_overrides_and_create_an_in_scope_override(): void
    {
        $this->actingAsRole('admin');

        $this->get('/rbac/overrides')->assertOk();

        $this->post('/rbac/overrides', [
            'target_issuer' => 'http://localhost:8000',
            'target_subject' => '99',
            'target_role' => 'faculty',
            'permission_key' => 'templates.mapping.manage',
            'effect' => 'allow',
        ])->assertRedirect();

        $this->assertSame(1, PermissionOverride::count());
        $this->assertDatabaseHas('audit_events', ['event_key' => 'RBAC_OVERRIDE_CREATED']);
    }

    public function test_admin_cannot_grant_the_director_review_decision(): void
    {
        $this->actingAsRole('admin');

        $this->post('/rbac/overrides', [
            'target_issuer' => 'http://localhost:8000',
            'target_subject' => '99',
            'target_role' => 'faculty',
            'permission_key' => 'oversight.review.decide',
            'effect' => 'allow',
        ])->assertForbidden();

        $this->assertSame(0, PermissionOverride::count());
    }

    public function test_admin_cannot_target_the_super_admin_profile(): void
    {
        $this->actingAsRole('admin');

        $this->post('/rbac/overrides', [
            'target_issuer' => 'http://localhost:8000',
            'target_subject' => '99',
            'target_role' => 'superadmin',
            'permission_key' => 'templates.mapping.manage',
            'effect' => 'allow',
        ])->assertForbidden();
    }

    public function test_admin_cannot_override_itself(): void
    {
        $context = $this->actingAsRole('admin');

        $this->post('/rbac/overrides', [
            'target_issuer' => 'http://localhost:8000',
            'target_subject' => $context->externalIdentity->subject,
            'target_role' => 'admin',
            'permission_key' => 'templates.mapping.manage',
            'effect' => 'allow',
        ])->assertSessionHasErrors('target_subject');

        $this->assertSame(0, PermissionOverride::count());
    }

    public function test_super_admin_can_create_and_revoke_a_delegation(): void
    {
        $this->actingAsRole('superadmin');

        $this->post('/rbac/delegations', [
            'delegated_issuer' => 'http://localhost:8000',
            'delegated_subject' => '88',
            'target_profiles' => ['faculty', 'director'],
            'permission_keys' => 'templates.mapping.manage, handoff.retry.manage',
            'modules' => 'syllabus_workspace, submission_handoff',
        ])->assertRedirect();

        $delegation = RbacDelegation::first();
        $this->assertNotNull($delegation);

        $this->post(route('rbac.delegations.revoke', $delegation))->assertRedirect();

        $this->assertNotNull($delegation->fresh()->revoked_at);
        $this->assertDatabaseHas('audit_events', ['event_key' => 'RBAC_DELEGATION_REVOKED']);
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
