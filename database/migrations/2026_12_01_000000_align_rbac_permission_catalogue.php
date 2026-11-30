<?php

use App\Support\Rbac\PermissionRegistry;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Aligns `role_permission_defaults` with the granular permission catalogue.
 *
 * Revision 10 of the RBAC matrix replaced the original 37 broad keys with the
 * module/action catalogue (workspace.update.own, template.package.validate,
 * permission-scoped audit keys, ...). This migration only adds the missing
 * rows, so an existing Super Admin customization is never overwritten.
 *
 * Protected governance rows are the one exception: they are not editable by
 * design, so their stored effect is re-asserted from the registry to keep the
 * Super Admin recovery path intact.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! DB::getSchemaBuilder()->hasTable('role_permission_defaults')) {
            return;
        }

        $now = now();

        foreach (PermissionRegistry::PROFILES as $profileKey => $label) {
            foreach (PermissionRegistry::all() as $permissionKey => $definition) {
                $effect = $definition['defaults'][$profileKey] ?? PermissionRegistry::EFFECT_DENY;

                $existing = DB::table('role_permission_defaults')
                    ->where('profile_key', $profileKey)
                    ->where('permission_key', $permissionKey)
                    ->first();

                if ($existing === null) {
                    DB::table('role_permission_defaults')->insert([
                        'profile_key' => $profileKey,
                        'permission_key' => $permissionKey,
                        'effect' => $effect,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);

                    continue;
                }

                if ($definition['protected'] && $existing->effect !== $effect) {
                    DB::table('role_permission_defaults')
                        ->where('id', $existing->id)
                        ->update(['effect' => $effect, 'updated_at' => $now]);
                }
            }
        }
    }

    public function down(): void
    {
        // Permission defaults are governance configuration, never rolled back
        // automatically. Removing historical rows would silently change access.
    }
};
