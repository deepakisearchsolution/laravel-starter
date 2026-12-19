<?php

namespace App\Http\Requests\Api\Smtp;

use App\Http\Requests\Api\BaseRequest;
use App\Models\SmtpSetting;
use App\Support\ValidationRules;
use Illuminate\Validation\Rule;

class UpdateSmtpSettingRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $routeModel = $this->route('smtpSetting');
        $ignoreId = $routeModel instanceof SmtpSetting
            ? $routeModel->id
            : (is_numeric($routeModel) ? (int) $routeModel : null);

        return [
            SmtpSetting::KEY => ['sometimes', 'string', 'max:60', Rule::unique(SmtpSetting::TABLE, SmtpSetting::KEY)->ignore($ignoreId)],
            SmtpSetting::MAILER => ['sometimes', 'string', Rule::in(['smtp', 'sendmail', 'log', 'array'])],
            SmtpSetting::HOST => ['sometimes', 'string', 'max:255'],
            SmtpSetting::PORT => ['sometimes', 'integer', 'min:1', 'max:65535'],
            SmtpSetting::USERNAME => ['nullable', 'string', 'max:255'],
            SmtpSetting::PASSWORD => ['nullable', 'string', 'max:255'],
            SmtpSetting::ENCRYPTION => ['nullable', 'string', Rule::in(['tls', 'ssl', 'starttls'])],
            SmtpSetting::FROM_ADDRESS => ['sometimes', 'string', 'email', 'max:255'],
            SmtpSetting::FROM_NAME => ValidationRules::name(required: false),
            SmtpSetting::REPLY_TO_ADDRESS => ['nullable', 'string', 'email', 'max:255'],
            SmtpSetting::REPLY_TO_NAME => ['nullable', 'string', 'max:255'],
            SmtpSetting::IS_DEFAULT => ['sometimes', 'boolean'],
            SmtpSetting::STATUS => ValidationRules::status(),
        ];
    }
}
