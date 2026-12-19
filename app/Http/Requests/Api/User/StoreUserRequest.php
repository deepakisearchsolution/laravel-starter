<?php

namespace App\Http\Requests\Api\User;

use App\Enums\UserType;
use App\Http\Requests\Api\BaseRequest;
use App\Models\User;
use App\Support\ValidationRules;

class StoreUserRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            User::NAME => ValidationRules::name(),
            User::EMAIL => ValidationRules::email(User::TABLE),
            User::PHONE => ValidationRules::phone(User::TABLE),
            User::PASSWORD => ValidationRules::password(),
            User::AVATAR => ValidationRules::image(),
            User::TYPE => ValidationRules::enum(UserType::class, required: false),
            User::STATUS => ValidationRules::status(),
            'roles' => ValidationRules::rolesArray(),
            'roles.*' => ValidationRules::roleItem(),
        ];
    }
}
