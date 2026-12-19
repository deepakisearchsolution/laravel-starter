<?php

namespace App\Http\Resources;

use App\Models\EmailLog;
use App\Models\SmtpSetting;
use Illuminate\Http\Request;

class EmailLogResource extends BaseResource
{
    /**
     * Lightweight payload for list endpoints.
     *
     * @return array<string, mixed>
     */
    protected function toList(Request $request): array
    {
        return [
            EmailLog::ID => $this->{EmailLog::ID},
            EmailLog::TRACKING_ID => $this->{EmailLog::TRACKING_ID},
            EmailLog::SMTP_KEY => $this->{EmailLog::SMTP_KEY},
            EmailLog::TO_EMAILS => $this->{EmailLog::TO_EMAILS},
            EmailLog::SUBJECT => $this->{EmailLog::SUBJECT},
            EmailLog::MAIL_STATUS => $this->{EmailLog::MAIL_STATUS},
            EmailLog::OPEN_COUNT => (int) $this->{EmailLog::OPEN_COUNT},
            EmailLog::SENT_AT => formatAppDate($this->{EmailLog::SENT_AT}, 'display'),
            EmailLog::OPENED_AT => formatAppDate($this->{EmailLog::OPENED_AT}, 'display'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function toDetail(Request $request): array
    {
        return [
            EmailLog::ID => $this->{EmailLog::ID},
            EmailLog::TRACKING_ID => $this->{EmailLog::TRACKING_ID},
            EmailLog::SMTP_SETTING_ID => $this->{EmailLog::SMTP_SETTING_ID},
            EmailLog::SMTP_KEY => $this->{EmailLog::SMTP_KEY},
            'smtp_setting' => $this->whenLoaded('smtpSetting', fn () => [
                SmtpSetting::ID => $this->smtpSetting->{SmtpSetting::ID},
                SmtpSetting::KEY => $this->smtpSetting->{SmtpSetting::KEY},
                SmtpSetting::HOST => $this->smtpSetting->{SmtpSetting::HOST},
                SmtpSetting::FROM_ADDRESS => $this->smtpSetting->{SmtpSetting::FROM_ADDRESS},
            ]),
            EmailLog::TO_EMAILS => $this->{EmailLog::TO_EMAILS},
            EmailLog::CC_EMAILS => $this->{EmailLog::CC_EMAILS},
            EmailLog::BCC_EMAILS => $this->{EmailLog::BCC_EMAILS},
            EmailLog::SUBJECT => $this->{EmailLog::SUBJECT},
            EmailLog::MAIL_STATUS => $this->{EmailLog::MAIL_STATUS},
            EmailLog::ATTEMPTS => (int) $this->{EmailLog::ATTEMPTS},
            EmailLog::ERROR_MESSAGE => $this->{EmailLog::ERROR_MESSAGE},
            EmailLog::QUEUED_AT => formatAppDate($this->{EmailLog::QUEUED_AT}, 'datetime'),
            EmailLog::SENT_AT => formatAppDate($this->{EmailLog::SENT_AT}, 'datetime'),
            EmailLog::OPENED_AT => formatAppDate($this->{EmailLog::OPENED_AT}, 'datetime'),
            EmailLog::OPEN_COUNT => (int) $this->{EmailLog::OPEN_COUNT},
            EmailLog::LAST_OPENED_IP => $this->{EmailLog::LAST_OPENED_IP},
            EmailLog::METADATA => $this->{EmailLog::METADATA},
            EmailLog::CREATED_AT_COL => formatAppDate($this->{EmailLog::CREATED_AT_COL}, 'datetime'),
            'created_at_formatted' => formatAppDate($this->{EmailLog::CREATED_AT_COL}, 'display'),
        ];
    }
}
