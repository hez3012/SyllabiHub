<?php

namespace Tests\Feature;

use App\Models\PermissionOverride;
use App\Models\RbacDelegation;
use App\Models\RolePermissionDefault;
use App\Support\Rbac\PermissionEvaluator;
use App\Support\Rbac\PermissionRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\BuildsRbacActors;
use Tests\TestCase;

/**
 * Catalogue, scope and governance invariants for the granular permission
 * model (OPEN-030 / OPEN-031 / DEC-073 / DEC-074).
 */
class PermissionCatalogueTest extends TestCase
{
    use BuildsRbacActors;
    use RefreshDatabase;

    public function test_catalogue_covers_all_nine_categories_with_granular_scoped_actions(): void
    {
        $catalogue = PermissionRegistry::all();

        $this->assertGreaterThanOrEqual(55, count($catalogue), 'The catalogue must stay granular.');
        $this->assertSame(
            [
                'syllabus_workspace',
                'template_document',
                'submission_handoff',
                'academic_oversight',
                'user_permission',
                'maintenance',
                'audit',
                'system_configuration',
                'public_catalogue',
            ],
            array_keys(PermissionRegistry::CATEGORIES),
            'The nine approved categories must keep their order.'
        );

        $counts = [];

        foreach ($catalogue as $key => $definition) {
            $this->assertArrayHasKey($definition['category'], PermissionRegistry::CATEGORIES, $key);
            $this->assertNotSame('', trim($definition['description']), $key.' needs a description');
            $this->assertArrayHasKey($definition['scope'], PermissionRegistry::SCOPE_LABELS, $key);
            $this->assertSame(
                ['faculty', 'admin', 'director', 'superadmin'],
                array_keys($definition['defaults']),
                $key.' must define a default for every mapped profile'
            );

            foreach ($definition['defaults'] as $profileKey => $effect) {
                $this->assertContains($effect, ['allow', 'deny'], $key.'/'.$profileKey);
            }

            $counts[$definition['category']] = ($counts[$definition['category']] ?? 0) + 1;
        }

        foreach (array_keys(PermissionRegistry::CATEGORIES) as $category) {
            $this->assertGreaterThan(0, $counts[$category] ?? 0, $category.' has no action key');
        }

        // Every module has at least one own/oversight/global scope, so no
        // category is a single blanket checkbox.
        $this->assertGreaterThan(0, count(PermissionRegistry::keysForScope(PermissionRegistry::SCOPE_OWN)));
        $this->assertGreaterThan(0, count(PermissionRegistry::keysForScope(PermissionRegistry::SCOPE_DELEGATED)));
        $this->assertGreaterThan(0, count(PermissionRegistry::keysForScope(PermissionRegistry::SCOPE_GLOBAL)));
    }

    public function test_role_defaults_follow_the_approved_matrix(): void
    {
        // launch.access is enabled for all four profiles (DEC-069).
        foreach (array_keys(PermissionRegistry::PROFILES) as $profileKey) {
            $this->assertSame('allow', PermissionRegistry::defaultEffect($profileKey, 'launch.access'));
        }

        // Module 1 — Faculty owns, Director/Admin/SA are scoped viewers.
        $this->assertSame('allow', PermissionRegistry::defaultEffect('faculty', 'workspace.create'));
        $this->assertSame('allow', PermissionRegistry::defaultEffect('faculty', 'workspace.update.own'));
        $this->assertSame('deny', PermissionRegistry::defaultEffect('director', 'workspace.update.own'));
        $this->assertSame('allow', PermissionRegistry::defaultEffect('director', 'workspace.oversight.view'));
        $this->assertSame('allow', PermissionRegistry::defaultEffect('admin', 'workspace.metadata.view'));
        $this->assertSame('deny', PermissionRegistry::defaultEffect('admin', 'workspace.view'));
        $this->assertSame('allow', PermissionRegistry::defaultEffect('superadmin', 'workspace.support.access'));

        // Module 2 — Faculty composes, Admin prepares technical packages, SA publishes.
        $this->assertSame('deny', PermissionRegistry::defaultEffect('admin', 'documents.view'));
        $this->assertSame('allow', PermissionRegistry::defaultEffect('admin', 'templates.mapping.manage'));
        $this->assertSame('deny', PermissionRegistry::defaultEffect('admin', 'template.package.validate'));
        $this->assertSame('allow', PermissionRegistry::defaultEffect('superadmin', 'template.package.validate'));
        $this->assertSame('allow', PermissionRegistry::defaultEffect('superadmin', 'template.package.publish'));

        // Module 3/4 — Faculty initiates only own, Director reads, Admin retries.
        $this->assertSame('allow', PermissionRegistry::defaultEffect('faculty', 'handoff.initiate'));
        $this->assertSame('deny', PermissionRegistry::defaultEffect('admin', 'handoff.initiate'));
        $this->assertSame('allow', PermissionRegistry::defaultEffect('admin', 'handoff.retry.manage'));
        $this->assertSame('allow', PermissionRegistry::defaultEffect('director', 'oversight.reports.export'));

        // Module 5 — only Super Admin holds global governance by default.
        $this->assertSame('allow', PermissionRegistry::defaultEffect('superadmin', 'rbac.profiles.manage'));
        $this->assertSame('deny', PermissionRegistry::defaultEffect('admin', 'rbac.profiles.manage'));
        $this->assertSame('deny', PermissionRegistry::defaultEffect('admin', 'rbac.overrides.manage'));
        $this->assertSame('allow', PermissionRegistry::defaultEffect('faculty', 'rbac.profile.self.view'));

        // Module 6 — every profile may read maintenance notices.
        foreach (array_keys(PermissionRegistry::PROFILES) as $profileKey) {
            $this->assertSame('allow', PermissionRegistry::defaultEffect($profileKey, 'maintenance.view'));
        }

        // Module 7 — own history, summary export, operational, broader.
        $this->assertSame('allow', PermissionRegistry::defaultEffect('faculty', 'audit.view.own'));
        $this->assertSame('deny', PermissionRegistry::defaultEffect('faculty', 'audit.view'));
        $this->assertSame('allow', PermissionRegistry::defaultEffect('director', 'audit.summary.view'));
        $this->assertSame('allow', PermissionRegistry::defaultEffect('admin', 'audit.operational.view'));

        // Module 8 — configuration is Super Admin only.
        foreach (['faculty', 'admin', 'director'] as $profileKey) {
            $this->assertSame('deny', PermissionRegistry::defaultEffect($profileKey, 'system_config.view'));
        }

        // Module 9 — public catalogue read for all, management for SA.
        foreach (array_keys(PermissionRegistry::PROFILES) as $profileKey) {
            $this->assertSame('allow', PermissionRegistry::defaultEffect($profileKey, 'public_catalogue.view'));
        }
        $this->assertSame('deny', PermissionRegistry::defaultEffect('admin', 'public_catalogue.maintenance.manage'));
    }

    public function test_governance_keys_are_protected_and_cannot_be_removed_by_a_crafted_post(): void
    {
        $this->enableIntegration();
        \Illuminate\Support\Facades\Http::fake(['*' => \Illuminate\Support\Facades\Http::response(['active' => true])]);

        $super = $this->actor('superadmin', '1');
        $context = $this->createActiveContext($super);

        foreach (PermissionRegistry::GOVERNANCE_KEYS as $key) {
            $this->assertTrue(PermissionRegistry::isProtected($key));
            $this->assertFalse(PermissionRegistry::isOverrideable($key));
        }

        $payload = [];

        foreach (array_keys(PermissionRegistry::PROFILES) as $profileKey) {
            foreach (array_keys(PermissionRegistry::all()) as $permissionKey) {
                $payload[$profileKey][$permissionKey] = 'deny';
            }
        }

        foreach (PermissionRegistry::GOVERNANCE_KEYS as $key) {
            $payload['superadmin'][$key] = 'deny';
            $payload['faculty'][$key] = 'allow';
        }

        $this->withSession(['auth_context_id' => $context->id])
            ->post('/rbac/checklists', ['defaults' => $payload])
            ->assertRedirect('/rbac/checklists');

        foreach (PermissionRegistry::GOVERNANCE_KEYS as $key) {
            $this->assertSame(
                'allow',
                RolePermissionDefault::query()
                    ->where('profile_key', 'superadmin')
                    ->where('permission_key', $key)
                    ->value('effect'),
                $key.' must stay allowed for Super Admin'
            );
            $this->assertSame(
                'deny',
                RolePermissionDefault::query()
                    ->where('profile_key', 'faculty')
                    ->where('permission_key', $key)
                    ->value('effect'),
                $key.' must never be granted to Faculty by a checklist edit'
            );
        }

        $this->assertTrue(app(PermissionEvaluator::class)->governancePathIsIntact());
    }

    public function test_own_scope_requires_matching_record_owner(): void
    {
        $evaluator = app(PermissionEvaluator::class);
        $faculty = $this->actor('faculty', '77');

        $this->assertTrue($evaluator->allowsOwnedResource($faculty, 'workspace.update.own', '77'));
        $this->assertFalse($evaluator->allowsOwnedResource($faculty, 'workspace.update.own', '78'));
        $this->assertFalse($evaluator->allowsOwnedResource($faculty, 'workspace.update.own', '77 '));

        // A global-scope key is not an ownership grant.
        $this->assertFalse($evaluator->allowsOwnedResource($faculty, 'public_catalogue.view', '77'));

        // An explicit denial on the own-scope key wins even for the owner.
        PermissionOverride::create([
            'issuer' => $faculty['issuer'],
            'external_subject' => '77',
            'role_key' => 'faculty',
            'permission_key' => 'workspace.update.own',
            'effect' => 'deny',
            'granted_by_issuer' => $faculty['issuer'],
            'granted_by_subject' => '1',
            'reason' => 'test denial',
            'expires_at' => now()->addDay(),
        ]);

        $this->assertFalse($evaluator->allowsOwnedResource($faculty, 'workspace.update.own', '77'));
    }

    public function test_assigned_scope_requires_an_explicit_assignment(): void
    {
        $evaluator = app(PermissionEvaluator::class);
        $faculty = $this->actor('faculty', '80');

        $this->assertTrue($evaluator->allowsAssignedResource($faculty, 'documents.create', true));
        $this->assertFalse($evaluator->allowsAssignedResource($faculty, 'documents.create', false));
        $this->assertFalse($evaluator->allowsAssignedResource($faculty, 'workspace.create', true));
    }

    public function test_delegated_scope_expires_and_revocation_is_immediate(): void
    {
        $evaluator = app(PermissionEvaluator::class);
        $admin = $this->actor('admin', '20');

        $delegation = RbacDelegation::create([
            'grantor_issuer' => $admin['issuer'],
            'grantor_subject' => '1',
            'delegatee_issuer' => $admin['issuer'],
            'delegatee_subject' => $admin['subject'],
            'target_profile_keys' => ['faculty'],
            'target_subjects' => ['21'],
            'permission_keys' => ['audit.operational.view'],
            'expires_at' => now()->addHour(),
            'reason' => 'bounded test delegation',
        ]);

        $this->assertTrue($evaluator->canInspectAccount($admin, '21', 'faculty'));
        $this->assertTrue($evaluator->allowsDelegatedResource($admin, 'audit.operational.view', '21', 'faculty'));
        $this->assertFalse($evaluator->allowsDelegatedResource($admin, 'audit.summary.view', '21', 'faculty'));

        $this->travel(2)->hours();

        $this->assertFalse($evaluator->canInspectAccount($admin, '21', 'faculty'));
        $this->assertFalse($evaluator->allowsDelegatedResource($admin, 'audit.operational.view', '21', 'faculty'));

        $this->travelBack();
        $delegation->update(['revoked_at' => now(), 'revoked_reason' => 'test']);

        $this->assertFalse($evaluator->canInspectAccount($admin, '21', 'faculty'));
    }

    public function test_effective_permissions_reflect_changes_without_caching(): void
    {
        $evaluator = app(PermissionEvaluator::class);
        $faculty = $this->actor('faculty', '90');

        $this->assertContains('workspace.create', $evaluator->effectivePermissions($faculty));
        $this->assertNotContains('rbac.profiles.manage', $evaluator->effectivePermissions($faculty));

        RolePermissionDefault::query()
            ->where('profile_key', 'faculty')
            ->where('permission_key', 'workspace.create')
            ->update(['effect' => 'deny']);

        $this->assertNotContains('workspace.create', $evaluator->effectivePermissions($faculty));
    }
}
