<?php

namespace App\Http\Requests\Api\User;

use App\Enums\UserType;
use App\Http\Requests\Api\BaseRequest;
use App\Models\User;
use App\Support\ValidationRules;

class UpdateUserRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $routeUser = $this->route('user');
        $ignoreId = $routeUser instanceof User ? $routeUser->id : (is_numeric($routeUser) ? (int) $routeUser : null);

        return [
            User::NAME => ValidationRules::name(required: false),
            User::EMAIL => ValidationRules::email(User::TABLE, $ignoreId, required: false),
            User::PHONE => ValidationRules::phone(User::TABLE, $ignoreId, required: false),
            User::PASSWORD => ValidationRules::password(required: false),
            User::AVATAR => ValidationRules::image(),
            User::TYPE => ValidationRules::enum(UserType::class, required: false),
            User::STATUS => ValidationRules::status(),
            'roles' => ValidationRules::rolesArray(),
            'roles.*' => ValidationRules::roleItem(),
        ];
    }
}
