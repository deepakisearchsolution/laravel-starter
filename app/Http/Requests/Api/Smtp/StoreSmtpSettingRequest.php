<?php

namespace App\Http\Requests\Api\Smtp;

use App\Http\Requests\Api\BaseRequest;
use App\Models\SmtpSetting;
use App\Support\ValidationRules;
use Illuminate\Validation\Rule;

class StoreSmtpSettingRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            SmtpSetting::KEY => ['required', 'string', 'max:60', Rule::unique(SmtpSetting::TABLE, SmtpSetting::KEY)],
            SmtpSetting::MAILER => ['sometimes', 'string', Rule::in(['smtp', 'sendmail', 'log', 'array'])],
            SmtpSetting::HOST => ['required', 'string', 'max:255'],
            SmtpSetting::PORT => ['required', 'integer', 'min:1', 'max:65535'],
            SmtpSetting::USERNAME => ['nullable', 'string', 'max:255'],
            SmtpSetting::PASSWORD => ['nullable', 'string', 'max:255'],
            SmtpSetting::ENCRYPTION => ['nullable', 'string', Rule::in(['tls', 'ssl', 'starttls'])],
            SmtpSetting::FROM_ADDRESS => ['required', 'string', 'email', 'max:255'],
            SmtpSetting::FROM_NAME => ValidationRules::name(),
            SmtpSetting::REPLY_TO_ADDRESS => ['nullable', 'string', 'email', 'max:255'],
            SmtpSetting::REPLY_TO_NAME => ['nullable', 'string', 'max:255'],
            SmtpSetting::IS_DEFAULT => ['sometimes', 'boolean'],
            SmtpSetting::STATUS => ValidationRules::status(),
        ];
    }
}
