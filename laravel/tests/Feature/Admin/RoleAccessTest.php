<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public static function sections(): array
    {
        // [url, roles allowed]
        return [
            'designs' => ['/admin/designs', ['admin', 'designer']],
            'new design' => ['/admin/designs/create', ['admin', 'designer']],
            'boxes' => ['/admin/boxes', ['admin', 'staff']],
            'new box' => ['/admin/boxes/create', ['admin', 'staff']],
            'categories' => ['/admin/categories', ['admin', 'staff']],
            'trending' => ['/admin/trending', ['admin']],
            'customers' => ['/admin/users', ['admin']],
            'team' => ['/admin/users?group=team', ['admin']],
            'features' => ['/admin/features', ['admin']],
            'outbox' => ['/admin/outbox', ['admin']],
            'activity' => ['/admin/activity', ['admin']],
            'digital catalogues' => ['/admin/digital-titles', ['admin']],
            'orders' => ['/admin/orders', ['admin']],
            'new order' => ['/admin/orders/create', ['admin']],
            'access' => ['/admin/access', ['admin']],
            'plans' => ['/admin/plans', ['admin']],
            'payment settings' => ['/admin/payment-settings', ['admin']],
            'enquiries' => ['/admin/enquiries', ['admin', 'staff']],
        ];
    }

    #[DataProvider('sections')]
    public function test_guests_are_sent_to_login(string $url, array $allowed): void
    {
        $this->get($url)->assertRedirect('/team/login');
    }

    #[DataProvider('sections')]
    public function test_each_role_only_reaches_its_own_sections(string $url, array $allowed): void
    {
        foreach (['admin', 'designer', 'staff', 'jeweller'] as $role) {
            $user = User::factory()->create(['role' => $role, 'permissions' => $role === 'staff' ? ['boxes', 'enquiries'] : null]);

            $response = $this->actingAs($user)->get($url);

            in_array($role, $allowed, true)
                ? $response->assertOk()
                : $response->assertForbidden();
        }
    }

    public function test_customers_go_to_their_account_instead_of_the_dashboard(): void
    {
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertRedirect('/account');
        $this->get('/account')->assertOk();
    }

    public function test_dashboard_works_for_every_team_role(): void
    {
        foreach (['admin', 'designer', 'staff'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role, 'permissions' => $role === 'staff' ? ['boxes', 'enquiries'] : null]))
                ->get('/dashboard')
                ->assertOk();
        }
    }
}
