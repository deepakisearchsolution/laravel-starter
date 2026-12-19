<?php

namespace App\Services;

use App\Models\LoginHistory;
use App\Models\User;
use App\Support\DeviceInfo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

class LoginHistoryService extends BaseService
{
    /**
     * Eager load user summary to prevent N+1 queries.
     *
     * @var list<string>
     */
    protected array $defaultRelations = ['user:id,name,email,phone,type'];

    /**
     * @var list<string>
     */
    protected array $searchableColumns = [
        LoginHistory::EMAIL,
        LoginHistory::IP_ADDRESS,
        LoginHistory::DEVICE_NAME,
        LoginHistory::BROWSER,
        LoginHistory::PLATFORM,
        LoginHistory::CITY,
        LoginHistory::COUNTRY,
    ];

    /**
     * @var list<string>
     */
    protected array $sortableColumns = [
        LoginHistory::ID,
        LoginHistory::USER_ID,
        LoginHistory::EMAIL,
        LoginHistory::LOGIN_STATUS,
        LoginHistory::IP_ADDRESS,
        LoginHistory::LOGGED_IN_AT,
        LoginHistory::LOGGED_OUT_AT,
        LoginHistory::CREATED_AT_COL,
    ];

    public function __construct(LoginHistory $model)
    {
        parent::__construct($model);
    }

    /**
     * Record a successful login entry.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function recordSuccess(
        User $user,
        int|string|null $tokenId = null,
        ?Request $request = null,
        array $metadata = []
    ): LoginHistory {
        $info = DeviceInfo::fromRequest($request);

        /** @var LoginHistory */
        return $this->create([
            LoginHistory::USER_ID => $user->id,
            LoginHistory::EMAIL => $user->email,
            LoginHistory::TOKEN_ID => $tokenId,
            LoginHistory::LOGIN_STATUS => LoginHistory::STATUS_SUCCESS,
            LoginHistory::IP_ADDRESS => $info['ip_address'],
            LoginHistory::USER_AGENT => $info['user_agent'],
            LoginHistory::DEVICE_NAME => $info['device_name'],
            LoginHistory::DEVICE_TYPE => $info['device_type'],
            LoginHistory::BROWSER => $info['browser'],
            LoginHistory::PLATFORM => $info['platform'],
            LoginHistory::COUNTRY => $info['country'],
            LoginHistory::CITY => $info['city'],
            LoginHistory::LOCATION => $info['location'],
            LoginHistory::METADATA => $metadata !== [] ? $metadata : null,
            LoginHistory::LOGGED_IN_AT => now(),
            LoginHistory::CREATED_BY => $user->id,
        ]);
    }

    /**
     * Record a failed login attempt.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function recordFailure(
        string $email,
        ?User $user = null,
        string $reason = 'invalid_credentials',
        ?Request $request = null,
        array $metadata = []
    ): LoginHistory {
        $info = DeviceInfo::fromRequest($request);

        /** @var LoginHistory */
        return $this->create([
            LoginHistory::USER_ID => $user?->id,
            LoginHistory::EMAIL => $email,
            LoginHistory::LOGIN_STATUS => LoginHistory::STATUS_FAILED,
            LoginHistory::FAILURE_REASON => $reason,
            LoginHistory::IP_ADDRESS => $info['ip_address'],
            LoginHistory::USER_AGENT => $info['user_agent'],
            LoginHistory::DEVICE_NAME => $info['device_name'],
            LoginHistory::DEVICE_TYPE => $info['device_type'],
            LoginHistory::BROWSER => $info['browser'],
            LoginHistory::PLATFORM => $info['platform'],
            LoginHistory::COUNTRY => $info['country'],
            LoginHistory::CITY => $info['city'],
            LoginHistory::LOCATION => $info['location'],
            LoginHistory::METADATA => $metadata !== [] ? $metadata : null,
            LoginHistory::LOGGED_IN_AT => now(),
        ]);
    }

    /**
     * Mark the active session's login history record as logged out.
     */
    public function markLoggedOut(User $user, int|string|null $tokenId = null): void
    {
        $query = $this->model->newQuery()
            ->where(LoginHistory::USER_ID, $user->id)
            ->whereNull(LoginHistory::LOGGED_OUT_AT);

        if ($tokenId !== null) {
            $query->where(LoginHistory::TOKEN_ID, $tokenId);
        } else {
            $query->latest(LoginHistory::ID)->limit(1);
        }

        $query->update([
            LoginHistory::LOGIN_STATUS => LoginHistory::STATUS_LOGGED_OUT,
            LoginHistory::LOGGED_OUT_AT => now(),
            LoginHistory::UPDATED_BY => $user->id,
        ]);
    }

    /**
     * Fetch login history scoped to the authenticated user.
     *
     * @return Collection<int, LoginHistory>
     */
    public function myHistory(User $user): Collection
    {
        $filters = array_merge($this->resolveInput(), [
            'user_id' => $user->id,
        ]);

        /** @var Collection<int, LoginHistory> */
        return $this->list($filters);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function applyCustomFilters(Builder $query, array $filters): Builder
    {
        if (! empty($filters['user_id'])) {
            $query->where(LoginHistory::USER_ID, (int) $filters['user_id']);
        }

        if (! empty($filters['login_status'])) {
            $query->where(LoginHistory::LOGIN_STATUS, (string) $filters['login_status']);
        }

        if (! empty($filters['ip_address'])) {
            $query->where(LoginHistory::IP_ADDRESS, (string) $filters['ip_address']);
        }

        if (! empty($filters['device_type'])) {
            $query->where(LoginHistory::DEVICE_TYPE, (string) $filters['device_type']);
        }

        return $query;
    }
}
