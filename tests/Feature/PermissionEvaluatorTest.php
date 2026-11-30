<?php

namespace Tests\Feature;

use App\Models\PermissionOverride;
use App\Models\RbacDelegation;
use App\Models\RolePermissionDefault;
use App\Support\Rbac\PermissionEvaluator;
use App\Support\Rbac\PermissionRegistry;
use Database\Seeders\RbacPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermissionEvaluatorTest extends TestCase
{
    use RefreshDatabase;

    private PermissionEvaluator $evaluator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacPermissionSeeder::class);
        $this->evaluator = app(PermissionEvaluator::class);
    }

    public function test_faculty_defaults_are_scoped(): void
    {
        $actor = $this->actor('faculty');

        $this->assertTrue($this->evaluator->allows($actor, 'workspace.view'));
        $this->assertTrue($this->evaluator->allows($actor, 'workspace.archive.own'));
        $this->assertFalse($this->evaluator->allows($actor, 'rbac.profiles.manage'));
        $this->assertFalse($this->evaluator->allows($actor, 'system_config.manage'));
    }

    public function test_director_can_record_a_review_decision(): void
    {
        $this->assertTrue($this->evaluator->allows($this->actor('director'), 'oversight.review.decide'));
        $this->assertFalse($this->evaluator->allows($this->actor('admin'), 'oversight.review.decide'));
    }

    public function test_admin_can_manage_only_its_module_scope(): void
    {
        $admin = $this->actor('admin');

        $this->assertTrue($this->evaluator->canManageOverrides($admin, 'faculty', 'templates.mapping.manage'));
        $this->assertFalse($this->evaluator->canManageOverrides($admin, 'faculty', 'oversight.review.decide'));
        $this->assertFalse($this->evaluator->canManageOverrides($admin, 'superadmin', 'templates.mapping.manage'));
        $this->assertFalse($this->evaluator->canManageOverrides($admin, 'faculty', 'rbac.profiles.manage'));
    }

    public function test_an_explicit_deny_override_wins(): void
    {
        $actor = $this->actor('faculty');

        PermissionOverride::create($this->override($actor, 'workspace.view', 'deny'));

        $this->assertFalse($this->evaluator->allows($actor, 'workspace.view'));
    }

    public function test_super_admin_can_grant_an_override(): void
    {
        $actor = $this->actor('faculty');

        PermissionOverride::create($this->override($actor, 'audit.view', 'allow', [
            'grantor_subject' => '1',
            'grantor_role_key' => 'superadmin',
        ]));

        $this->assertTrue($this->evaluator->allows($actor, 'audit.view'));
    }

    public function test_a_self_granted_override_is_denied(): void
    {
        $actor = $this->actor('faculty');

        PermissionOverride::create($this->override($actor, 'audit.view', 'allow'));

        $this->assertFalse($this->evaluator->allows($actor, 'audit.view'));
    }

    public function test_protected_keys_ignore_overrides(): void
    {
        $actor = $this->actor('faculty');

        PermissionOverride::create($this->override($actor, 'maintenance.bypass', 'allow', [
            'grantor_subject' => '1',
            'grantor_role_key' => 'superadmin',
        ]));

        $this->assertFalse($this->evaluator->allows($actor, 'maintenance.bypass'));
    }

    public function test_ambiguous_overrides_are_denied(): void
    {
        $actor = $this->actor('faculty');

        PermissionOverride::create($this->override($actor, 'audit.view', 'allow', ['grantor_subject' => '1']));
        PermissionOverride::create($this->override($actor, 'audit.view', 'allow', ['grantor_subject' => '2']));

        $this->assertFalse($this->evaluator->allows($actor, 'audit.view'));
    }

    public function test_a_broken_governance_path_is_detected(): void
    {
        RolePermissionDefault::query()
            ->where('profile_key', 'superadmin')
            ->where('permission_key', 'rbac.profiles.manage')
            ->update(['effect' => PermissionRegistry::DENY]);

        $this->assertFalse($this->evaluator->governancePathIsIntact());
    }

    public function test_a_live_delegation_expands_admin_scope_and_revocation_removes_it(): void
    {
        $admin = $this->actor('admin');

        $this->assertFalse($this->evaluator->canManageOverrides($admin, 'faculty', 'oversight.review.decide'));

        $delegation = RbacDelegation::create([
            'grantor_issuer' => 'http://localhost:8000',
            'grantor_subject' => '1',
            'delegated_issuer' => $admin['issuer'],
            'delegated_subject' => $admin['subject'],
            'delegated_role_key' => 'admin',
            'target_profiles' => ['faculty'],
            'permission_keys' => ['oversight.review.decide'],
            'modules' => ['academic_oversight'],
            'expires_at' => now()->addDay(),
        ]);

        $this->assertTrue($this->evaluator->canManageOverrides($admin, 'faculty', 'oversight.review.decide'));
        $this->assertSame($delegation->id, $this->evaluator->delegationFor($admin, 'faculty', 'oversight.review.decide')?->id);

        $delegation->update(['revoked_at' => now()]);

        $this->assertFalse($this->evaluator->canManageOverrides($admin, 'faculty', 'oversight.review.decide'));
    }

    /**
     * @return array{issuer: string, subject: string, role_key: string}
     */
    private function actor(string $role): array
    {
        return [
            'issuer' => 'http://localhost:8000',
            'subject' => '12',
            'role_key' => $role,
        ];
    }

    /**
     * @param  array{issuer: string, subject: string, role_key: string}  $actor
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function override(array $actor, string $key, string $effect, array $extra = []): array
    {
        return array_merge([
            'issuer' => $actor['issuer'],
            'subject' => $actor['subject'],
            'role_key' => $actor['role_key'],
            'permission_key' => $key,
            'effect' => $effect,
            'grantor_issuer' => $actor['issuer'],
            'grantor_subject' => $actor['subject'],
            'grantor_role_key' => $actor['role_key'],
        ], $extra);
    }
}
