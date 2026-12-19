<?php

namespace App\Http\Requests\Api\Auth;

use App\Http\Requests\Api\BaseRequest;
use App\Models\User;
use App\Support\ValidationRules;

class LoginRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            User::EMAIL => ValidationRules::loginEmail(),
            User::PASSWORD => ValidationRules::loginPassword(),
            'device_name' => ValidationRules::deviceName(),
        ];
    }
}
