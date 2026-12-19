<?php

namespace App\Http\Requests\Api\LoginHistory;

use App\Http\Requests\Api\BaseRequest;
use App\Models\LoginHistory;
use App\Support\ValidationRules;
use Illuminate\Validation\Rule;

class LoginHistoryExportRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_merge(ValidationRules::tableQuery(), [
            'format' => ValidationRules::exportFormat(),
            'user_id' => ['nullable', 'integer', 'min:1'],
            'login_status' => ['nullable', Rule::in([
                LoginHistory::STATUS_SUCCESS,
                LoginHistory::STATUS_FAILED,
                LoginHistory::STATUS_LOGGED_OUT,
            ])],
            'ip_address' => ['nullable', 'string', 'max:45'],
            'device_type' => ['nullable', 'string', 'max:30'],
        ]);
    }
}
