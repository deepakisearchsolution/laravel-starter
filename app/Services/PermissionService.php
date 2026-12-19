<?php

namespace App\Services;

use Spatie\Permission\Models\Permission;

class PermissionService extends BaseService
{
    protected array $searchableColumns = ['name'];

    protected array $sortableColumns = ['id', 'name', 'created_at'];

    protected string $defaultSortColumn = 'name';

    protected string $defaultSortDirection = 'asc';

    public function __construct(Permission $model)
    {
        parent::__construct($model);
    }
}
