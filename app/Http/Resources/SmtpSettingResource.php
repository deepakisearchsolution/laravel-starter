<?php

namespace App\Http\Resources;

use App\Enums\Status;
use App\Models\SmtpSetting;
use Illuminate\Http\Request;

class SmtpSettingResource extends BaseResource
{
    /**
     * Lightweight payload for list endpoints.
     *
     * @return array<string, mixed>
     */
    protected function toList(Request $request): array
    {
        $status = $this->resolveStatus();

        return [
            SmtpSetting::ID => $this->{SmtpSetting::ID},
            SmtpSetting::KEY => $this->{SmtpSetting::KEY},
            SmtpSetting::MAILER => $this->{SmtpSetting::MAILER},
            SmtpSetting::HOST => $this->{SmtpSetting::HOST},
            SmtpSetting::PORT => (int) $this->{SmtpSetting::PORT},
            SmtpSetting::FROM_ADDRESS => $this->{SmtpSetting::FROM_ADDRESS},
            SmtpSetting::IS_DEFAULT => (bool) $this->{SmtpSetting::IS_DEFAULT},
            SmtpSetting::STATUS => $status?->value ?? (int) $this->{SmtpSetting::STATUS},
            'status_label' => $status?->label(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function toDetail(Request $request): array
    {
        $status = $this->resolveStatus();

        return [
            SmtpSetting::ID => $this->{SmtpSetting::ID},
            SmtpSetting::KEY => $this->{SmtpSetting::KEY},
            SmtpSetting::MAILER => $this->{SmtpSetting::MAILER},
            SmtpSetting::HOST => $this->{SmtpSetting::HOST},
            SmtpSetting::PORT => (int) $this->{SmtpSetting::PORT},
            SmtpSetting::USERNAME => $this->{SmtpSetting::USERNAME},
            'has_password' => isset($this->{SmtpSetting::PASSWORD}) && $this->{SmtpSetting::PASSWORD} !== '',
            SmtpSetting::ENCRYPTION => $this->{SmtpSetting::ENCRYPTION},
            SmtpSetting::FROM_ADDRESS => $this->{SmtpSetting::FROM_ADDRESS},
            SmtpSetting::FROM_NAME => $this->{SmtpSetting::FROM_NAME},
            SmtpSetting::REPLY_TO_ADDRESS => $this->{SmtpSetting::REPLY_TO_ADDRESS},
            SmtpSetting::REPLY_TO_NAME => $this->{SmtpSetting::REPLY_TO_NAME},
            SmtpSetting::IS_DEFAULT => (bool) $this->{SmtpSetting::IS_DEFAULT},
            SmtpSetting::STATUS => $status?->value ?? (int) $this->{SmtpSetting::STATUS},
            'status_label' => $status?->label(),
            SmtpSetting::CREATED_AT_COL => formatAppDate($this->{SmtpSetting::CREATED_AT_COL}, 'datetime'),
            'created_at_formatted' => formatAppDate($this->{SmtpSetting::CREATED_AT_COL}, 'display'),
        ];
    }

    private function resolveStatus(): ?Status
    {
        $value = $this->{SmtpSetting::STATUS};

        return $value instanceof Status ? $value : Status::tryFrom((int) $value);
    }
}
