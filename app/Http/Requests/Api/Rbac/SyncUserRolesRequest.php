<?php

namespace App\Http\Requests\Api\Rbac;

use App\Http\Requests\Api\BaseRequest;
use App\Support\ValidationRules;

class SyncUserRolesRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'roles' => ValidationRules::rolesArray(required: true),
            'roles.*' => ValidationRules::roleItem(),
        ];
    }
}
