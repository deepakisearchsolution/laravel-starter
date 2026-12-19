<?php

namespace App\Http\Requests\Api\Rbac;

use App\Http\Requests\Api\BaseRequest;
use App\Support\ValidationRules;

class CreateRoleRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ValidationRules::roleName(),
            'permissions' => ValidationRules::permissionsArray(),
            'permissions.*' => ValidationRules::permissionItem(),
        ];
    }
}
