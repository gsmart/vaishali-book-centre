<?php

namespace Database\Seeders;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * One customer, designer and staff account for a test run: php artisan db:seed --class=TestUsersSeeder --force
 * Their password is TEST_USERS_PASSWORD. Running it again sets the current value. It never touches the owner.
 */
class TestUsersSeeder extends Seeder
{
    public function run(): void
    {
        $password = config('vbc.test_users_password') ?: (app()->isLocal() ? 'password' : null);

        if (! $password) {
            $this->command?->error('Set TEST_USERS_PASSWORD first. No accounts were made.');

            return;
        }

        foreach ([
            ['Test Customer', 'customer@example.com', Role::Jeweller, null],
            ['Test Designer', 'designer@example.com', Role::Designer, null],
            ['Test Staff', 'staff@example.com', Role::Staff, [Permission::Requests, Permission::Designs, Permission::Enquiries, Permission::Boxes]],
        ] as [$name, $email, $role, $permissions]) {
            User::firstOrNew(['email' => $email])->forceFill([
                'name' => $name, 'role' => $role, 'permissions' => $permissions, 'password' => $password, 'email_verified_at' => now(),
            ])->save();
        }

        $this->command?->info('Test accounts are ready: customer@, designer@ and staff@example.com.');
    }
}
