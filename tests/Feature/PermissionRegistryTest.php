<?php

namespace Tests\Feature;

use App\Models\RolePermissionDefault;
use App\Support\Rbac\PermissionEvaluator;
use App\Support\Rbac\PermissionRegistry;
use Database\Seeders\RbacPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermissionRegistryTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_catalogue_has_the_approved_shape(): void
    {
        $keys = PermissionRegistry::keys();

        $this->assertCount(65, $keys);
        $this->assertCount(9, PermissionRegistry::CATEGORY_LABELS);
        $this->assertCount(6, PermissionRegistry::SCOPES);

        foreach ($keys as $key => $definition) {
            $this->assertArrayHasKey($definition['category'], PermissionRegistry::CATEGORY_LABELS, $key);
            $this->assertContains($definition['scope'], PermissionRegistry::SCOPES, $key);

            foreach ($definition['defaults'] as $profile => $effect) {
                $this->assertContains($profile, PermissionRegistry::PROFILES, $key);
                $this->assertContains($effect, [PermissionRegistry::ALLOW, PermissionRegistry::DENY], $key);
            }
        }
    }

    public function test_the_seeder_creates_260_defaults(): void
    {
        $this->seed(RbacPermissionSeeder::class);

        $this->assertSame(260, RolePermissionDefault::count());
    }

    public function test_the_governance_path_is_intact_after_seeding(): void
    {
        $this->seed(RbacPermissionSeeder::class);

        $this->assertTrue(app(PermissionEvaluator::class)->governancePathIsIntact());
    }

    public function test_protected_keys_are_never_admin_overrideable(): void
    {
        foreach (PermissionRegistry::PROTECTED_KEYS as $key) {
            $this->assertTrue(PermissionRegistry::isProtected($key));
            $this->assertFalse(PermissionRegistry::isAdminOverrideable($key));
        }
    }
}
