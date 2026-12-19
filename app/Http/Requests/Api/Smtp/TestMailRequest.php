<?php

namespace App\Http\Requests\Api\Smtp;

use App\Http\Requests\Api\BaseRequest;

class TestMailRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'to' => ['required'],
            'to.*' => ['email'],
            'cc' => ['nullable', 'array'],
            'cc.*' => ['email'],
            'bcc' => ['nullable', 'array'],
            'bcc.*' => ['email'],
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['nullable', 'string', 'max:2000'],
            'smtp_key' => ['nullable', 'string', 'max:60'],
            'send_now' => ['sometimes', 'boolean'],
        ];
    }
}
