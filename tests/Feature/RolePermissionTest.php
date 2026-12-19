<?php

namespace Tests\Feature;

use App\Enums\UserType;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_employee_cannot_access_rbac_management_endpoints(): void
    {
        $employee = User::factory()->create(['type' => UserType::EMPLOYEE->value]);
        $employee->assignRole('employee');

        Sanctum::actingAs($employee);

        $this->getJson('/api/rbac/roles')
            ->assertForbidden()
            ->assertJsonPath('success', false);
    }

    public function test_super_admin_can_list_create_and_sync_roles_and_permissions(): void
    {
        $superAdmin = User::factory()->create(['type' => UserType::SUPER_ADMIN->value]);
        $superAdmin->assignRole('super_admin');

        Sanctum::actingAs($superAdmin);

        $this->getJson('/api/rbac/roles')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->getJson('/api/rbac/roles/dropdown')
            ->assertOk()
            ->assertJsonStructure(['data' => [['id', 'value']]]);

        $this->getJson('/api/rbac/permissions')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->postJson('/api/rbac/roles', [
            'name' => 'manager',
            'permissions' => ['users.view', 'users.update'],
        ])->assertCreated()
            ->assertJsonPath('data.role.name', 'manager');

        $targetUser = User::factory()->create();
        $this->putJson("/api/rbac/users/{$targetUser->id}/roles", [
            'roles' => ['manager'],
        ])->assertOk()
            ->assertJsonPath('data.roles', ['manager']);

        $role = Role::findByName('manager', 'web');
        $this->putJson("/api/rbac/roles/{$role->id}/permissions", [
            'permissions' => ['users.view', 'users.export'],
        ])->assertOk();

        $this->assertTrue($role->fresh()->hasPermissionTo('users.export'));
    }
}
