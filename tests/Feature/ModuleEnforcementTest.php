<?php

namespace Tests\Feature;

use App\Models\PermissionOverride;
use App\Models\RbacDelegation;
use App\Models\SyllabihubAuditEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Concerns\BuildsRbacActors;
use Tests\TestCase;

/**
 * Module and action enforcement for the nine approved SyllabiHub modules.
 *
 * Every assertion is a real HTTP request through the middleware stack; no
 * controller method is called directly.
 */
class ModuleEnforcementTest extends TestCase
{
    use BuildsRbacActors;
    use RefreshDatabase;

    private function as(string $roleKey, string $subject = '50'): self
    {
        $this->enableIntegration();
        Http::fake(['*' => Http::response(['active' => true], 200)]);

        $actor = $this->actor($roleKey, $subject);
        $context = $this->createActiveContext($actor);

        $this->withSession(['auth_context_id' => $context->id]);

        return $this;
    }

    public function test_faculty_module_surface_is_limited_to_own_work_and_blocked_elsewhere(): void
    {
        $this->as('faculty', '60');

        $this->get('/modules/workspace')->assertOk();
        $this->get('/modules/templates')->assertOk();
        $this->get('/modules/handoffs')->assertOk();
        $this->get('/modules/oversight')->assertOk();
        $this->get('/modules/maintenance')->assertOk();
        $this->get('/modules/audit')->assertOk();
        $this->get('/modules/catalogue')->assertOk();

        // Module 5 grants Faculty visibility of its own mapped profile only.
        $this->get('/modules/users')->assertOk()
            ->assertSee('Your mapped profile')
            ->assertDontSee('Stored role-default rows')
            ->assertDontSee('Active Admin delegations');

        $this->get('/modules/configuration')->assertStatus(403);
        $this->get('/modules/not-a-module')->assertStatus(404);

        // Direct navigation cannot reach governance operations.
        $this->get('/rbac/checklists')->assertStatus(403);
        $this->get('/rbac/overrides')->assertStatus(403);
        $this->get('/rbac/delegations')->assertStatus(403);
        $this->get('/rbac/history')->assertStatus(403);
    }

    public function test_director_sees_oversight_but_no_permission_management(): void
    {
        $this->as('director', '61');

        $this->get('/modules/workspace')->assertOk()->assertSee('Syllabus Workspace Management');
        $this->get('/modules/oversight')->assertOk();
        $this->get('/modules/audit')->assertOk();
        $this->get('/modules/users')->assertStatus(403);
        $this->get('/modules/handoffs')->assertOk();
        $this->get('/rbac/checklists')->assertStatus(403);
        $this->get('/rbac/overrides')->assertStatus(403);
    }

    public function test_admin_has_no_global_permission_authority_without_a_delegation(): void
    {
        $this->as('admin', '62');

        $this->get('/modules/workspace')->assertOk();
        $this->get('/modules/maintenance')->assertOk();
        $this->get('/modules/users')->assertStatus(403);
        $this->get('/modules/configuration')->assertStatus(403);
        $this->get('/rbac/overrides')->assertStatus(403);
        $this->get('/rbac/checklists')->assertStatus(403);
        $this->get('/rbac/delegations')->assertStatus(403);
    }

    public function test_delegated_admin_can_reach_only_the_bounded_override_scope(): void
    {
        $admin = $this->actor('admin', '63');

        RbacDelegation::create([
            'grantor_issuer' => $admin['issuer'],
            'grantor_subject' => '1',
            'delegatee_issuer' => $admin['issuer'],
            'delegatee_subject' => $admin['subject'],
            'target_profile_keys' => ['faculty'],
            'target_subjects' => ['640'],
            'permission_keys' => ['workspace.view', 'documents.view'],
            'expires_at' => now()->addDay(),
            'reason' => 'bounded test delegation',
        ]);

        $this->as('admin', '63');

        $this->get('/modules/users')->assertOk();
        $this->get('/rbac/overrides')->assertOk()
            ->assertSee('Delegated Admin scope')
            ->assertSee('640');

        // The delegation never becomes a workspace, document or configuration grant.
        $this->get('/modules/configuration')->assertStatus(403);
    }

    public function test_unauthorized_override_post_is_rejected_and_writes_nothing(): void
    {
        $this->as('faculty', '65');

        $this->post('/rbac/overrides', [
            'target_subject' => '99',
            'target_role_key' => 'faculty',
            'permission_key' => 'rbac.profiles.manage',
            'effect' => 'allow',
            'reason' => 'self escalation attempt',
            'expires_at' => now()->addDay()->format('Y-m-d\TH:i'),
        ])->assertStatus(403);

        $this->assertSame(0, PermissionOverride::query()->count());
    }

    public function test_admin_cannot_exceed_the_delegated_permission_key(): void
    {
        $admin = $this->actor('admin', '66');

        RbacDelegation::create([
            'grantor_issuer' => $admin['issuer'],
            'grantor_subject' => '1',
            'delegatee_issuer' => $admin['issuer'],
            'delegatee_subject' => $admin['subject'],
            'target_profile_keys' => ['faculty'],
            'target_subjects' => ['670'],
            'permission_keys' => ['workspace.view'],
            'expires_at' => now()->addDay(),
            'reason' => 'bounded test delegation',
        ]);

        $this->as('admin', '66');

        $this->post('/rbac/overrides', [
            'target_subject' => '670',
            'target_role_key' => 'faculty',
            'permission_key' => 'documents.view',
            'effect' => 'allow',
            'reason' => 'out of scope',
            'expires_at' => now()->addDay()->format('Y-m-d\TH:i'),
        ])->assertStatus(403);

        $this->post('/rbac/overrides', [
            'target_subject' => '670',
            'target_role_key' => 'faculty',
            'permission_key' => 'workspace.view',
            'effect' => 'deny',
            'reason' => 'in scope',
            'expires_at' => now()->addDay()->format('Y-m-d\TH:i'),
        ])->assertRedirect('/rbac/overrides');

        $this->assertSame(1, PermissionOverride::query()->count());
    }

    public function test_audit_rows_are_scoped_by_permission(): void
    {
        SyllabihubAuditEvent::create([
            'event_id' => bin2hex(random_bytes(8)),
            'event_type' => 'TEST',
            'occurred_at' => now(),
            'actor_issuer' => 'http://localhost:8000',
            'actor_subject' => '700',
            'actor_role_key' => 'faculty',
            'action' => 'faculty-own-action',
            'result' => 'success',
        ]);

        SyllabihubAuditEvent::create([
            'event_id' => bin2hex(random_bytes(8)),
            'event_type' => 'TEST',
            'occurred_at' => now(),
            'actor_issuer' => 'http://localhost:8000',
            'actor_subject' => '701',
            'actor_role_key' => 'faculty',
            'action' => 'other-faculty-action',
            'result' => 'success',
        ]);

        $this->as('faculty', '700');
        $this->get('/audit')->assertOk()
            ->assertSee('faculty-own-action')
            ->assertDontSee('other-faculty-action');

        // Director holds summary-level reporting only: no individual rows.
        $this->as('director', '702');
        $this->get('/audit')->assertOk()
            ->assertSee('Summary view')
            ->assertDontSee('other-faculty-action');

        $this->as('superadmin', '703');
        $this->get('/audit')->assertOk()
            ->assertSee('faculty-own-action')
            ->assertSee('other-faculty-action');
    }

    public function test_audit_export_obeys_permission_and_scope(): void
    {
        foreach (['800' => 'own-export-row', '801' => 'other-export-row'] as $subject => $action) {
            SyllabihubAuditEvent::create([
                'event_id' => bin2hex(random_bytes(8)),
                'event_type' => 'TEST',
                'occurred_at' => now(),
                'actor_issuer' => 'http://localhost:8000',
                'actor_subject' => $subject,
                'actor_role_key' => 'faculty',
                'action' => $action,
                'result' => 'success',
            ]);
        }

        // Faculty may read its own history but has no export grant.
        $this->as('faculty', '800');
        $this->get('/audit/export')->assertStatus(403);

        // Director has summary export only: aggregate metrics, never rows.
        $this->as('director', '802');
        $summary = $this->get('/audit/export');
        $summary->assertOk();
        $summaryCsv = $summary->streamedContent();
        $this->assertStringContainsString('total_events', $summaryCsv);
        $this->assertStringNotContainsString('other-export-row', $summaryCsv);

        // Super Admin holds the broader export grant.
        $this->as('superadmin', '803');
        $full = $this->get('/audit/export');
        $full->assertOk();
        $csv = $full->streamedContent();
        $this->assertStringContainsString('own-export-row', $csv);
        $this->assertStringContainsString('other-export-row', $csv);
    }

    public function test_permission_change_applies_on_the_next_request(): void
    {
        $this->as('faculty', '900');
        $this->get('/modules/workspace')->assertOk();

        \App\Models\RolePermissionDefault::query()
            ->where('profile_key', 'faculty')
            ->where('permission_key', 'workspace.view')
            ->update(['effect' => 'deny']);

        // The previous allow is not cached: the very next request is denied.
        $this->get('/modules/workspace')->assertStatus(403);
    }

    public function test_superadmin_reaches_every_module_and_the_governance_surfaces(): void
    {
        $this->as('superadmin', '910');

        foreach (['workspace', 'templates', 'handoffs', 'oversight', 'users', 'maintenance', 'audit', 'configuration', 'catalogue'] as $module) {
            $this->get('/modules/'.$module)->assertOk();
        }

        $this->get('/rbac/checklists')->assertOk();
        $this->get('/rbac/overrides')->assertOk();
        $this->get('/rbac/delegations')->assertOk();
        $this->get('/rbac/history')->assertOk();
        $this->get('/audit')->assertOk();
    }
}
