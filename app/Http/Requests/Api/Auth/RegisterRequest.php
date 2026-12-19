<?php

namespace App\Http\Requests\Api\Auth;

use App\Http\Requests\Api\BaseRequest;
use App\Models\User;
use App\Support\ValidationRules;

class RegisterRequest extends BaseRequest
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
            'device_name' => ValidationRules::deviceName(),
        ];
    }
}
