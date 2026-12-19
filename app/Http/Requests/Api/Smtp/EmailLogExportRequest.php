<?php

namespace App\Http\Requests\Api\Smtp;

use App\Http\Requests\Api\BaseRequest;
use App\Models\EmailLog;
use App\Support\ValidationRules;
use Illuminate\Validation\Rule;

class EmailLogExportRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_merge(ValidationRules::tableQuery(), [
            'format' => ValidationRules::exportFormat(),
            'mail_status' => ['nullable', Rule::in([
                EmailLog::STATUS_PENDING,
                EmailLog::STATUS_PROCESSING,
                EmailLog::STATUS_SENT,
                EmailLog::STATUS_FAILED,
            ])],
            'smtp_key' => ['nullable', 'string', 'max:60'],
        ]);
    }
}
