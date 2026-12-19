<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $guard = (string) config('permissions.guard', 'web');
        $groupedPermissions = (array) config('permissions.permissions', []);

        $allPermissionNames = collect($groupedPermissions)->flatten()->unique()->values();
        $permissionModels = $allPermissionNames->mapWithKeys(
            fn (string $name): array => [$name => Permission::findOrCreate($name, $guard)]
        );

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $rolesConfig = (array) config('permissions.roles', []);

        foreach ($rolesConfig as $roleName => $assignedPermissions) {
            $role = Role::findOrCreate((string) $roleName, $guard);

            if ($assignedPermissions === ['*']) {
                $role->syncPermissions($permissionModels->values());

                continue;
            }

            $matched = collect($assignedPermissions)
                ->map(fn (string $perm): ?Permission => $permissionModels->get($perm))
                ->filter();

            $role->syncPermissions($matched);
        }
    }
}
