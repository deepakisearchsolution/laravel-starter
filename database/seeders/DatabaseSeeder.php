<?php

namespace Database\Seeders;

use App\Enums\Status;
use App\Enums\UserType;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        $defaultUsers = [
            [
                User::NAME => 'Super Admin',
                User::EMAIL => 'superadmin@example.com',
                User::PHONE => '9000000001',
                User::TYPE => UserType::SUPER_ADMIN->value,
                User::STATUS => Status::ACTIVE->value,
            ],
            [
                User::NAME => 'Admin User',
                User::EMAIL => 'admin@example.com',
                User::PHONE => '9000000002',
                User::TYPE => UserType::ADMIN->value,
                User::STATUS => Status::ACTIVE->value,
            ],
            [
                User::NAME => 'Employee User',
                User::EMAIL => 'employee@example.com',
                User::PHONE => '9000000003',
                User::TYPE => UserType::EMPLOYEE->value,
                User::STATUS => Status::ACTIVE->value,
            ],
        ];

        foreach ($defaultUsers as $userData) {
            $user = User::firstOrCreate(
                [User::EMAIL => $userData[User::EMAIL]],
                array_merge($userData, [User::PASSWORD => 'password'])
            );

            $type = $userData[User::TYPE];
            $user->syncRoles([$type]);
        }
    }
}
