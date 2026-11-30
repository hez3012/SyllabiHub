<?php

namespace Database\Seeders;

use App\Models\RolePermissionDefault;
use App\Support\Rbac\PermissionRegistry;
use Illuminate\Database\Seeder;

class RbacPermissionSeeder extends Seeder
{
    public function run(): void
    {
        foreach (PermissionRegistry::keys() as $key => $definition) {
            foreach (PermissionRegistry::PROFILES as $profile) {
                RolePermissionDefault::updateOrCreate(
                    [
                        'profile_key' => $profile,
                        'permission_key' => $key,
                    ],
                    [
                        'effect' => $definition['defaults'][$profile] ?? PermissionRegistry::DENY,
                    ]
                );
            }
        }
    }
}
