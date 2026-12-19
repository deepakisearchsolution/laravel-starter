<?php

namespace App\Http\Requests\Api\Rbac;

use App\Http\Requests\Api\BaseRequest;
use App\Support\ValidationRules;

class SyncRolePermissionsRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'permissions' => ValidationRules::permissionsArray(required: true),
            'permissions.*' => ValidationRules::permissionItem(),
        ];
    }
}
