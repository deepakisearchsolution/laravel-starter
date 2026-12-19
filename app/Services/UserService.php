<?php

namespace App\Services;

use App\Contracts\MediaStorageInterface;
use App\Enums\Status;
use App\Enums\UserType;
use App\Models\User;
use App\Support\DateHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserService extends BaseService
{
    protected array $defaultRelations = ['roles.permissions', 'permissions'];

    protected array $searchableColumns = [
        User::NAME,
        User::EMAIL,
        User::PHONE,
    ];

    protected array $sortableColumns = [
        User::ID,
        User::NAME,
        User::EMAIL,
        User::PHONE,
        User::TYPE,
        User::STATUS,
        User::CREATED_AT_COL,
    ];

    private MediaStorageInterface $mediaStorage;

    private LoginHistoryService $loginHistoryService;

    private SmtpService $smtpService;

    public function __construct(
        User $model,
        MediaStorageInterface $mediaStorage,
        LoginHistoryService $loginHistoryService,
        SmtpService $smtpService
    ) {
        parent::__construct($model);
        $this->mediaStorage = $mediaStorage;
        $this->loginHistoryService = $loginHistoryService;
        $this->smtpService = $smtpService;
    }

    public function register(Request|array|null $request = null): array
    {
        $data = $this->resolveInput($request);
        $httpRequest = $request instanceof Request ? $request : null;

        return DB::transaction(function () use ($data, $httpRequest): array {
            $deviceName = (string) ($data['device_name'] ?? 'api-token');
            unset($data['device_name']);

            $data[User::TYPE] = UserType::EMPLOYEE->value;

            /** @var User $user */
            $user = $this->create($data);
            $newToken = $user->createToken($deviceName ?: 'api-token');

            $this->loginHistoryService->recordSuccess($user, $newToken->accessToken->id, $httpRequest);

            return [
                'user' => $user,
                'token' => $newToken->plainTextToken,
                'token_type' => 'Bearer',
            ];
        });
    }

    public function attemptLogin(Request|array|null $request = null): ?array
    {
        $credentials = $this->resolveInput($request);
        $httpRequest = $request instanceof Request ? $request : null;
        $email = (string) ($credentials[User::EMAIL] ?? '');

        /** @var User|null $user */
        $user = $this->model->newQuery()->where(User::EMAIL, $email)->first();
        $password = (string) ($credentials[User::PASSWORD] ?? '');
        $deviceName = (string) ($credentials['device_name'] ?? 'api-token');

        if (! $user) {
            $this->loginHistoryService->recordFailure($email, null, 'user_not_found', $httpRequest);

            return null;
        }

        if ($user->status !== Status::ACTIVE) {
            $this->loginHistoryService->recordFailure($email, $user, 'inactive_account', $httpRequest);

            return null;
        }

        if (! Hash::check($password, $user->password)) {
            $this->loginHistoryService->recordFailure($email, $user, 'invalid_credentials', $httpRequest);

            return null;
        }

        $newToken = $user->createToken($deviceName ?: 'api-token');
        $this->loginHistoryService->recordSuccess($user, $newToken->accessToken->id, $httpRequest);
        $user->load($this->defaultRelations);

        return [
            'user' => $user,
            'token' => $newToken->plainTextToken,
            'token_type' => 'Bearer',
        ];
    }

    public function profile(User $user): User
    {
        return $user->loadMissing($this->defaultRelations);
    }

    public function logout(User $user): void
    {
        $token = $user->currentAccessToken();
        $tokenId = $token && property_exists($token, 'id') ? $token->id : ($token->id ?? null);

        $this->loginHistoryService->markLoggedOut($user, $tokenId);
        $token?->delete();
    }

    /**
     * Generate a 6-digit password reset code and send it via SMTP if the user is active.
     */
    public function forgotPassword(Request|array|null $request = null): void
    {
        $data = $this->resolveInput($request, [User::EMAIL]);
        $email = (string) ($data[User::EMAIL] ?? '');

        /** @var User|null $user */
        $user = $this->model->newQuery()
            ->where(User::EMAIL, $email)
            ->where(User::STATUS, Status::ACTIVE->value)
            ->first();

        if (! isset($user)) {
            return;
        }

        $otp = (string) random_int(100000, 999999);
        $expiresInMinutes = (int) config('auth.passwords.users.expire', 60);

        DB::transaction(function () use ($email, $otp): void {
            DB::table('password_reset_tokens')->where('email', $email)->delete();
            DB::table('password_reset_tokens')->insert([
                'email' => $email,
                'token' => Hash::make($otp),
                'created_at' => now(),
            ]);
        });

        $this->smtpService->queueMail([
            'to' => [$email],
            'subject' => '['.config('app.name').'] Password Reset Code',
            'view' => 'emails.reset-password',
            'view_data' => [
                'appName' => config('app.name'),
                'userName' => $user->name,
                'token' => $otp,
                'expiresInMinutes' => $expiresInMinutes,
                'sentAt' => DateHelper::format(now(), 'display'),
            ],
            'send_now' => true,
            'metadata' => ['type' => 'password_reset', 'user_id' => $user->id],
        ]);
    }

    /**
     * Verify reset code, update password inside a transaction, and revoke existing tokens.
     *
     * @return array{ok: bool, message: string}
     */
    public function resetPassword(Request|array|null $request = null): array
    {
        $data = $this->resolveInput($request, [User::EMAIL, 'token', User::PASSWORD]);
        $email = (string) ($data[User::EMAIL] ?? '');
        $token = (string) ($data['token'] ?? '');
        $newPassword = (string) ($data[User::PASSWORD] ?? '');

        $record = DB::table('password_reset_tokens')->where('email', $email)->first();

        if (! isset($record) || ! Hash::check($token, (string) $record->token)) {
            return ['ok' => false, 'message' => __('messages.auth.invalid_reset_token')];
        }

        $expireMinutes = (int) config('auth.passwords.users.expire', 60);
        if (Carbon::parse((string) $record->created_at)->addMinutes($expireMinutes)->isPast()) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();

            return ['ok' => false, 'message' => __('messages.auth.reset_token_expired')];
        }

        /** @var User|null $user */
        $user = $this->model->newQuery()->where(User::EMAIL, $email)->first();
        if (! isset($user)) {
            return ['ok' => false, 'message' => __('messages.auth.invalid_reset_token')];
        }

        DB::transaction(function () use ($user, $newPassword, $email): void {
            $user->update([User::PASSWORD => $newPassword]);
            $user->tokens()->delete();
            DB::table('password_reset_tokens')->where('email', $email)->delete();
        });

        return ['ok' => true, 'message' => __('messages.auth.password_reset_success')];
    }

    /**
     * Verify current password for authenticated user and update to the new password.
     *
     * @return array{ok: bool, message: string}
     */
    public function changePassword(User $user, Request|array|null $request = null): array
    {
        $data = $this->resolveInput($request, ['current_password', User::PASSWORD]);
        $currentPassword = (string) ($data['current_password'] ?? '');
        $newPassword = (string) ($data[User::PASSWORD] ?? '');

        if (! Hash::check($currentPassword, $user->password)) {
            return ['ok' => false, 'message' => __('messages.auth.invalid_current_password')];
        }

        DB::transaction(function () use ($user, $newPassword): void {
            $user->update([User::PASSWORD => $newPassword]);

            $currentToken = $user->currentAccessToken();
            $currentTokenId = $currentToken && property_exists($currentToken, 'id') ? $currentToken->id : ($currentToken->id ?? null);

            if ($currentTokenId !== null) {
                $user->tokens()->where('id', '!=', $currentTokenId)->delete();
            }
        });

        return ['ok' => true, 'message' => __('messages.auth.password_changed')];
    }

    protected function applyCustomFilters(Builder $query, array $filters): Builder
    {
        if (! empty($filters['type'])) {
            $query->where(User::TYPE, (string) $filters['type']);
        }

        if (! empty($filters['role'])) {
            $role = (string) $filters['role'];
            $query->whereHas('roles', fn (Builder $q) => $q->where('name', $role));
        }

        return $query;
    }

    protected function beforeCreate(array $data): array
    {
        if (isset($data[User::AVATAR]) && $data[User::AVATAR] instanceof UploadedFile) {
            $data[User::AVATAR] = $this->mediaStorage->upload($data[User::AVATAR], 'avatars');
        }

        if (empty($data[User::TYPE])) {
            $data[User::TYPE] = UserType::EMPLOYEE->value;
        }

        if (! array_key_exists(User::STATUS, $data)) {
            $data[User::STATUS] = Status::ACTIVE->value;
        }

        unset($data['roles']);

        return $data;
    }

    protected function afterCreate(Model $record, array $data): void
    {
        if (! $record instanceof User) {
            return;
        }

        $this->syncUserRoles($record, $data);
    }

    protected function beforeUpdate(Model $existing, array $data): array
    {
        if (isset($data[User::AVATAR]) && $data[User::AVATAR] instanceof UploadedFile) {
            $oldAvatar = $existing instanceof User ? $existing->avatar : null;
            $data[User::AVATAR] = $this->mediaStorage->upload($data[User::AVATAR], 'avatars', $oldAvatar);
        } else {
            unset($data[User::AVATAR]);
        }

        if (empty($data[User::PASSWORD])) {
            unset($data[User::PASSWORD]);
        }

        unset($data['roles']);

        return $data;
    }

    protected function afterUpdate(Model $record, array $data): void
    {
        if (! $record instanceof User) {
            return;
        }

        if (isset($data['roles']) || isset($data[User::TYPE])) {
            $this->syncUserRoles($record, $data);
        }
    }

    protected function afterDelete(Model $existing): void
    {
        if ($existing instanceof User && $existing->isForceDeleting() && $existing->avatar) {
            $this->mediaStorage->delete($existing->avatar);
        }
    }

    private function syncUserRoles(User $user, array $data): void
    {
        $guard = (string) config('permissions.guard', 'web');

        if (! empty($data['roles']) && is_array($data['roles'])) {
            $roles = collect($data['roles'])->map(
                fn (string $roleName): Role => Role::findOrCreate($roleName, $guard)
            );
            $user->syncRoles($roles);

            return;
        }

        $typeValue = $user->type instanceof UserType
            ? $user->type->value
            : (string) ($data[User::TYPE] ?? UserType::EMPLOYEE->value);

        $role = Role::findOrCreate($typeValue, $guard);
        $user->syncRoles([$role]);
    }
}
