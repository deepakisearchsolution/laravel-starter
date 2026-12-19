<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\Rbac\CreateRoleRequest;
use App\Http\Requests\Api\Rbac\SyncRolePermissionsRequest;
use App\Http\Requests\Api\Rbac\SyncUserRolesRequest;
use App\Http\Resources\DropdownResource;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\PermissionService;
use App\Services\RoleService;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Spatie\Permission\Models\Role;

class RolePermissionController extends BaseController
{
    private RoleService $roleService;

    private PermissionService $permissionService;

    private UserService $userService;

    public function __construct(
        RoleService $roleService,
        PermissionService $permissionService,
        UserService $userService
    ) {
        $this->roleService = $roleService;
        $this->permissionService = $permissionService;
        $this->userService = $userService;
    }

    public function roles(): JsonResponse
    {
        $data = $this->roleService->list();

        return apiListResponse($data, __('messages.rbac.roles_fetched'));
    }

    public function rolesDropdown(): JsonResponse
    {
        $data = DropdownResource::collection($this->roleService->dropdown());

        return apiSuccessResponse($data, __('messages.rbac.roles_dropdown_fetched'));
    }

    public function permissions(): JsonResponse
    {
        $data = $this->permissionService->list();

        return apiListResponse($data, __('messages.rbac.permissions_fetched'));
    }

    public function createRole(CreateRoleRequest $request): JsonResponse
    {
        $data = [
            'role' => $this->roleService->create(),
        ];

        return apiSuccessResponse($data, __('messages.rbac.role_created'), 201);
    }

    public function syncRolePermissions(SyncRolePermissionsRequest $request, Role $role): JsonResponse
    {
        $data = [
            'role' => $this->roleService->syncPermissions($role),
        ];

        return apiSuccessResponse($data, __('messages.rbac.role_permissions_updated'));
    }

    public function syncUserRoles(SyncUserRolesRequest $request, User $user): JsonResponse
    {
        $data = new UserResource($this->userService->update($user));

        return apiSuccessResponse($data, __('messages.rbac.user_roles_updated'));
    }
}
