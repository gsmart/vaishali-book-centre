<?php

namespace Tests\Feature\Auth;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationRoleTest extends TestCase
{
    use RefreshDatabase;

    private function register(array $extra = []): void
    {
        $this->post('/register', array_merge([
            'name' => 'Test', 'email' => 'test@example.com',
            'password' => 'password', 'password_confirmation' => 'password',
        ], $extra));
    }

    public function test_new_users_are_jewellers_by_default(): void
    {
        $this->register();
        $this->assertSame(Role::Jeweller, User::sole()->role);
    }

    public function test_visitor_can_register_as_a_designer(): void
    {
        $this->register(['role' => 'designer']);
        $this->assertSame(Role::Designer, User::sole()->role);
    }

    public function test_visitor_cannot_register_as_owner_or_box_manager(): void
    {
        foreach (['admin', 'box_manager'] as $role) {
            $this->register(['role' => $role]);
            $this->assertDatabaseCount('users', 0);
        }
    }
}
