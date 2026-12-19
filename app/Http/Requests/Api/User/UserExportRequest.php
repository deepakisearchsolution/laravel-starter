<?php

namespace App\Http\Requests\Api\User;

use App\Enums\UserType;
use App\Http\Requests\Api\BaseRequest;
use App\Support\ValidationRules;

class UserExportRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_merge(ValidationRules::tableQuery(), [
            'format' => ValidationRules::exportFormat(),
            'async' => ['sometimes', 'boolean'],
            'type' => ValidationRules::enumFilter(UserType::class),
            'role' => ['nullable', ...ValidationRules::roleItem()],
        ]);
    }
}
