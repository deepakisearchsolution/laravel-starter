<?php

namespace App\Http\Resources;

use App\Models\LoginHistory;
use App\Models\User;
use Illuminate\Http\Request;

class LoginHistoryResource extends BaseResource
{
    /**
     * Lightweight payload for list endpoints.
     *
     * @return array<string, mixed>
     */
    protected function toList(Request $request): array
    {
        return [
            LoginHistory::ID => $this->{LoginHistory::ID},
            LoginHistory::USER_ID => $this->{LoginHistory::USER_ID},
            'user_name' => $this->whenLoaded('user', fn () => $this->user?->{User::NAME}),
            LoginHistory::EMAIL => $this->{LoginHistory::EMAIL},
            LoginHistory::LOGIN_STATUS => $this->{LoginHistory::LOGIN_STATUS},
            LoginHistory::IP_ADDRESS => $this->{LoginHistory::IP_ADDRESS},
            LoginHistory::DEVICE_TYPE => $this->{LoginHistory::DEVICE_TYPE},
            LoginHistory::BROWSER => $this->{LoginHistory::BROWSER},
            LoginHistory::PLATFORM => $this->{LoginHistory::PLATFORM},
            LoginHistory::LOCATION => $this->{LoginHistory::LOCATION},
            LoginHistory::LOGGED_IN_AT => formatAppDate($this->{LoginHistory::LOGGED_IN_AT}, 'display'),
            LoginHistory::LOGGED_OUT_AT => formatAppDate($this->{LoginHistory::LOGGED_OUT_AT}, 'display'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function toDetail(Request $request): array
    {
        return [
            LoginHistory::ID => $this->{LoginHistory::ID},
            LoginHistory::USER_ID => $this->{LoginHistory::USER_ID},
            'user' => $this->whenLoaded('user', fn () => [
                User::ID => $this->user->{User::ID},
                User::NAME => $this->user->{User::NAME},
                User::EMAIL => $this->user->{User::EMAIL},
                User::PHONE => $this->user->{User::PHONE},
                User::TYPE => $this->user->{User::TYPE},
            ]),
            LoginHistory::EMAIL => $this->{LoginHistory::EMAIL},
            LoginHistory::TOKEN_ID => $this->{LoginHistory::TOKEN_ID},
            LoginHistory::LOGIN_STATUS => $this->{LoginHistory::LOGIN_STATUS},
            LoginHistory::FAILURE_REASON => $this->{LoginHistory::FAILURE_REASON},
            LoginHistory::IP_ADDRESS => $this->{LoginHistory::IP_ADDRESS},
            LoginHistory::USER_AGENT => $this->{LoginHistory::USER_AGENT},
            LoginHistory::DEVICE_NAME => $this->{LoginHistory::DEVICE_NAME},
            LoginHistory::DEVICE_TYPE => $this->{LoginHistory::DEVICE_TYPE},
            LoginHistory::BROWSER => $this->{LoginHistory::BROWSER},
            LoginHistory::PLATFORM => $this->{LoginHistory::PLATFORM},
            LoginHistory::COUNTRY => $this->{LoginHistory::COUNTRY},
            LoginHistory::CITY => $this->{LoginHistory::CITY},
            LoginHistory::LOCATION => $this->{LoginHistory::LOCATION},
            LoginHistory::METADATA => $this->{LoginHistory::METADATA},
            LoginHistory::LOGGED_IN_AT => formatAppDate($this->{LoginHistory::LOGGED_IN_AT}, 'datetime'),
            'logged_in_at_formatted' => formatAppDate($this->{LoginHistory::LOGGED_IN_AT}, 'display'),
            LoginHistory::LOGGED_OUT_AT => formatAppDate($this->{LoginHistory::LOGGED_OUT_AT}, 'datetime'),
            'logged_out_at_formatted' => formatAppDate($this->{LoginHistory::LOGGED_OUT_AT}, 'display'),
        ];
    }
}
