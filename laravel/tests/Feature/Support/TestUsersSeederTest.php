<?php

namespace Tests\Feature\Support;

use App\Models\User;
use Database\Seeders\TestUsersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TestUsersSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_makes_no_accounts_without_a_password(): void
    {
        $this->seed(TestUsersSeeder::class);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_the_accounts_use_the_chosen_password_and_the_owner_is_left_alone(): void
    {
        $owner = User::factory()->admin()->create(['email' => 'owner@example.com']);
        config(['vbc.test_users_password' => 'chosen-by-vbc']);

        $this->seed(TestUsersSeeder::class);
        $this->seed(TestUsersSeeder::class);

        $this->assertDatabaseCount('users', 4);
        $this->assertSame($owner->password, $owner->fresh()->password);

        foreach (['/login' => 'customer', '/designer/login' => 'designer', '/team/login' => 'staff'] as $page => $name) {
            $this->post($page, ['email' => "{$name}@example.com", 'password' => 'chosen-by-vbc'])->assertRedirect('/dashboard');
            $this->post('/logout');
        }
    }
}
