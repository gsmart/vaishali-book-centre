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
            'boxes' => ['/admin/boxes', ['admin', 'box_manager']],
            'new box' => ['/admin/boxes/create', ['admin', 'box_manager']],
            'categories' => ['/admin/categories', ['admin', 'box_manager']],
            'trending' => ['/admin/trending', ['admin']],
            'enquiries' => ['/admin/enquiries', ['admin', 'box_manager']],
        ];
    }

    #[DataProvider('sections')]
    public function test_guests_are_sent_to_login(string $url, array $allowed): void
    {
        $this->get($url)->assertRedirect('/login');
    }

    #[DataProvider('sections')]
    public function test_each_role_only_reaches_its_own_sections(string $url, array $allowed): void
    {
        foreach (['admin', 'designer', 'box_manager', 'jeweller'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $response = $this->actingAs($user)->get($url);

            in_array($role, $allowed, true)
                ? $response->assertOk()
                : $response->assertForbidden();
        }
    }

    public function test_dashboard_works_for_every_role(): void
    {
        foreach (['admin', 'designer', 'box_manager', 'jeweller'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->get('/dashboard')
                ->assertOk();
        }
    }
}
