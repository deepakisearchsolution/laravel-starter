<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleService extends BaseService
{
    protected array $defaultRelations = ['permissions:id,name'];

    protected array $searchableColumns = ['name'];

    protected array $sortableColumns = ['id', 'name', 'created_at'];

    public function __construct(Role $model)
    {
        parent::__construct($model);
    }

    protected function beforeCreate(array $data): array
    {
        $data['guard_name'] = (string) config('permissions.guard', 'web');
        unset($data['permissions']);

        return $data;
    }

    protected function afterCreate(Model $record, array $data): void
    {
        if ($record instanceof Role && ! empty($data['permissions'])) {
            $record->syncPermissions($data['permissions']);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function syncPermissions(Role $role, Request|array|null $request = null): Role
    {
        $data = $this->resolveInput($request, ['permissions']);
        $permissions = (array) ($data['permissions'] ?? []);

        return DB::transaction(function () use ($role, $permissions): Role {
            $role->syncPermissions($permissions);
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            return $role->load('permissions:id,name');
        });
    }
}
