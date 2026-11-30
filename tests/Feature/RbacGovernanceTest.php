<?php

namespace Tests\Feature;

use App\Models\AuthContext;
use App\Models\ExternalIdentity;
use App\Models\PermissionOverride;
use App\Models\RbacDelegation;
use App\Models\RolePermissionDefault;
use App\Models\SyllabihubAuditEvent;
use App\Support\Rbac\PermissionEvaluator;
use App\Support\Rbac\PermissionRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RbacGovernanceTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{issuer:string,subject:string,role_key:string,context_id:string} */
    private function actor(string $roleKey, string $subject = '99'): array
    {
        return [
            'issuer' => 'http://localhost:8000',
            'subject' => $subject,
            'role_key' => $roleKey,
            'context_id' => bin2hex(random_bytes(16)),
        ];
    }

    private function enableIntegration(): void
    {
        config([
            'services.frrs.enabled' => true,
            'services.frrs.issuer' => 'http://localhost:8000',
            'services.frrs.revocation_secret' => 'test-only-revocation-secret',
            'services.frrs.client_id' => 'syllabihub-local',
        ]);
    }

    private function createActiveContext(array $actor): AuthContext
    {
        $identity = ExternalIdentity::firstOrCreate([
            'issuer' => $actor['issuer'],
            'subject' => $actor['subject'],
        ]);

        return AuthContext::create([
            'external_identity_id' => $identity->id,
            'role_key' => $actor['role_key'],
            'context_id' => $actor['context_id'],
            'status' => AuthContext::STATUS_ACTIVE,
            'issued_at' => now(),
            'activated_at' => now(),
        ]);
    }

    private function signedLaunchAccessHeaders(string $subject, string $role): array
    {
        $timestamp = (string) time();
        $signature = rtrim(strtr(base64_encode(hash_hmac(
            'sha256',
            $timestamp.'.'.$subject.'.'.$role,
            'test-only-revocation-secret',
            true
        )), '+/', '-_'), '=');

        return [
            'X-SyllabiHub-Timestamp' => $timestamp,
            'X-SyllabiHub-Signature' => $signature,
        ];
    }

    public function test_launch_access_defaults_are_enabled_for_all_four_profiles(): void
    {
        $evaluator = app(PermissionEvaluator::class);

        foreach (array_keys(PermissionRegistry::PROFILES) as $profileKey) {
            $this->assertTrue(
                $evaluator->allowsFor('http://localhost:8000', '99', $profileKey, 'launch.access'),
                $profileKey.' should allow launch.access by default'
            );
        }
    }

    public function test_deny_overrides_allow_and_ambiguous_or_missing_grants_fail_closed(): void
    {
        $evaluator = app(PermissionEvaluator::class);
        $actor = $this->actor('director');

        // Directory default is DENY; an authorized explicit ALLOW grants access.
        PermissionOverride::create([
            'issuer' => $actor['issuer'],
            'external_subject' => $actor['subject'],
            'role_key' => 'director',
            'permission_key' => 'workspace.view',
            'effect' => 'allow',
            'granted_by_issuer' => $actor['issuer'],
            'granted_by_subject' => '1',
            'reason' => 'test grant',
            'expires_at' => now()->addDay(),
        ]);
        $this->assertTrue($evaluator->allowsActor($actor, 'workspace.view'));

        // Any DENY wins, even when another ALLOW exists.
        PermissionOverride::create([
            'issuer' => $actor['issuer'],
            'external_subject' => $actor['subject'],
            'role_key' => 'director',
            'permission_key' => 'workspace.view',
            'effect' => 'deny',
            'granted_by_issuer' => $actor['issuer'],
            'granted_by_subject' => '1',
            'reason' => 'test deny',
            'expires_at' => now()->addDay(),
        ]);
        $this->assertFalse($evaluator->allowsActor($actor, 'workspace.view'));

        // Two active ALLOW decisions are ambiguous and deny.
        PermissionOverride::query()->where('effect', 'deny')->delete();
        PermissionOverride::create([
            'issuer' => $actor['issuer'],
            'external_subject' => $actor['subject'],
            'role_key' => 'director',
            'permission_key' => 'workspace.view',
            'effect' => 'allow',
            'granted_by_issuer' => $actor['issuer'],
            'granted_by_subject' => '2',
            'reason' => 'second grant',
            'expires_at' => now()->addDay(),
        ]);
        $this->assertFalse($evaluator->allowsActor($actor, 'workspace.view'));

        // Unknown keys and deleted default rows fail closed.
        $this->assertFalse($evaluator->allowsActor($actor, 'not.a.permission'));
        RolePermissionDefault::query()->where('profile_key', 'director')->delete();
        $this->assertFalse($evaluator->allowsActor($actor, 'handoff.oversight.view'));
    }

    public function test_admin_override_authority_requires_exact_bounded_delegation(): void
    {
        $evaluator = app(PermissionEvaluator::class);
        $admin = $this->actor('admin', '20');
        $target = '21';

        $this->assertFalse($evaluator->canManageOverrides($admin, $target, 'faculty', 'workspace.view'));

        $delegation = RbacDelegation::create([
            'grantor_issuer' => $admin['issuer'],
            'grantor_subject' => '1',
            'delegatee_issuer' => $admin['issuer'],
            'delegatee_subject' => $admin['subject'],
            'target_profile_keys' => ['faculty'],
            'target_subjects' => [$target],
            'permission_keys' => ['workspace.view'],
            'expires_at' => now()->addDay(),
            'reason' => 'bounded test delegation',
        ]);

        $this->assertTrue($evaluator->canManageOverrides($admin, $target, 'faculty', 'workspace.view'));
        $this->assertFalse($evaluator->canManageOverrides($admin, $target, 'director', 'workspace.view'));
        $this->assertFalse($evaluator->canManageOverrides($admin, $target, 'faculty', 'workspace.create'));
        $this->assertFalse($evaluator->canManageOverrides($admin, $admin['subject'], 'faculty', 'workspace.view'));
        $this->assertFalse($evaluator->canManageOverrides($admin, $target, 'superadmin', 'workspace.view'));
        $this->assertFalse($evaluator->canManageOverrides($admin, $target, 'faculty', 'rbac.profiles.manage'));
        $this->assertFalse($evaluator->canManageDelegations($admin));
        $this->assertFalse($evaluator->canManageDefaults($admin));

        $delegation->update(['revoked_at' => now(), 'revoked_reason' => 'test']);
        $this->assertFalse($evaluator->canManageOverrides($admin, $target, 'faculty', 'workspace.view'));
    }

    public function test_super_admin_governance_is_protected_and_self_escalation_is_denied(): void
    {
        $evaluator = app(PermissionEvaluator::class);
        $super = $this->actor('superadmin', '1');

        $this->assertTrue($evaluator->canManageDefaults($super));
        $this->assertTrue($evaluator->canManageDelegations($super));
        $this->assertFalse($evaluator->canManageOverrides($super, '1', 'faculty', 'workspace.view'));
        $this->assertFalse($evaluator->canManageOverrides($super, '2', 'faculty', 'rbac.profiles.manage'));
        $this->assertFalse($evaluator->canManageOverrides($super, '2', 'superadmin', 'workspace.view'));

        PermissionOverride::create([
            'issuer' => $super['issuer'],
            'external_subject' => '2',
            'role_key' => 'faculty',
            'permission_key' => 'rbac.profiles.manage',
            'effect' => 'allow',
            'granted_by_issuer' => $super['issuer'],
            'granted_by_subject' => '1',
            'reason' => 'protected key attempt',
            'expires_at' => now()->addDay(),
        ]);
        $this->assertFalse($evaluator->allowsFor($super['issuer'], '2', 'faculty', 'rbac.profiles.manage'));
    }

    public function test_protected_routes_enforce_backend_permissions(): void
    {
        $this->enableIntegration();
        Http::fake(['*' => Http::response(['active' => true], 200)]);

        $director = $this->actor('director', '30');
        $directorContext = $this->createActiveContext($director);
        $this->withSession(['auth_context_id' => $directorContext->id])
            ->get('/workspace')
            ->assertOk()
            ->assertSee('Director');
        $this->withSession(['auth_context_id' => $directorContext->id])
            ->get('/rbac/checklists')
            ->assertStatus(403);

        RolePermissionDefault::query()
            ->where('profile_key', 'director')
            ->where('permission_key', 'launch.access')
            ->update(['effect' => 'deny']);
        $this->withSession(['auth_context_id' => $directorContext->id])
            ->get('/workspace')
            ->assertStatus(403);

        $super = $this->actor('superadmin', '31');
        $superContext = $this->createActiveContext($super);
        $this->withSession(['auth_context_id' => $superContext->id])
            ->get('/rbac/checklists')
            ->assertOk();
    }

    public function test_global_default_update_is_audited(): void
    {
        $this->enableIntegration();
        Http::fake(['*' => Http::response(['active' => true], 200)]);

        $super = $this->actor('superadmin', '40');
        $context = $this->createActiveContext($super);

        $defaults = [];
        foreach (array_keys(PermissionRegistry::PROFILES) as $profileKey) {
            foreach (array_keys(PermissionRegistry::all()) as $permissionKey) {
                if (! PermissionRegistry::isProtected($permissionKey)) {
                    $defaults[$profileKey][$permissionKey] = 'allow';
                }
            }
        }
        $defaults['faculty']['documents.create'] = 'deny';

        $this->withSession(['auth_context_id' => $context->id])
            ->post('/rbac/checklists', ['defaults' => $defaults])
            ->assertRedirect('/rbac/checklists');

        $this->assertSame(
            'deny',
            RolePermissionDefault::query()
                ->where('profile_key', 'faculty')
                ->where('permission_key', 'documents.create')
                ->value('effect')
        );
        $this->assertSame(1, SyllabihubAuditEvent::query()->where('event_type', 'AUD-003')->count());
    }

    public function test_signed_launch_access_endpoint_reports_effective_permission(): void
    {
        $this->enableIntegration();

        $this->withHeaders($this->signedLaunchAccessHeaders('50', 'faculty'))
            ->getJson('/api/syllabihub/launch-access?subject=50&role=faculty')
            ->assertOk()
            ->assertJson(['active' => true, 'allow' => true]);

        RolePermissionDefault::query()
            ->where('profile_key', 'faculty')
            ->where('permission_key', 'launch.access')
            ->update(['effect' => 'deny']);

        $this->withHeaders($this->signedLaunchAccessHeaders('50', 'faculty'))
            ->getJson('/api/syllabihub/launch-access?subject=50&role=faculty')
            ->assertOk()
            ->assertJson(['active' => true, 'allow' => false]);

        $this->withHeaders([
            'X-SyllabiHub-Timestamp' => (string) time(),
            'X-SyllabiHub-Signature' => 'invalid',
        ])->getJson('/api/syllabihub/launch-access?subject=50&role=faculty')
            ->assertStatus(401);
    }
}
