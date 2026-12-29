<?php

namespace Tests\Feature\Auth;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LoginAreaTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{Role, string}> */
    public static function accounts(): array
    {
        return [
            'customer' => [Role::Jeweller, '/login'],
            'designer' => [Role::Designer, '/designer/login'],
            'staff' => [Role::Staff, '/team/login'],
            'owner' => [Role::Admin, '/team/login'],
        ];
    }

    #[DataProvider('accounts')]
    public function test_an_account_can_log_in_only_on_its_own_page(Role $role, string $ownPage): void
    {
        $user = User::factory()->create(['role' => $role]);
        $form = ['email' => $user->email, 'password' => 'password', 'remember' => '1'];

        foreach (array_diff(['/login', '/designer/login', '/team/login'], [$ownPage]) as $page) {
            $this->post($page, $form)->assertSessionHasErrors('email');
            $this->assertGuest();
        }

        $this->post($ownPage, $form)->assertSessionHasNoErrors()->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_the_wrong_page_names_the_right_one_only_when_the_password_is_right(): void
    {
        $owner = User::factory()->admin()->create();

        $this->postJson('/login', ['email' => $owner->email, 'password' => 'password'])
            ->assertUnprocessable()->assertJsonFragment(['This is a VBC team account. Please use the VBC team login page.']);
        $this->postJson('/login', ['email' => $owner->email, 'password' => 'wrong'])
            ->assertUnprocessable()->assertDontSee('VBC team');
    }

    public function test_each_page_shows_its_own_name_and_registration_link(): void
    {
        $this->get('/login')->assertOk()->assertSee('Customer login')->assertSee('href="'.route('register').'"', false);
        $this->get('/designer/login')->assertOk()->assertSee('Designer login')->assertSee('href="'.route('designer.register').'"', false);
        $this->get('/team/login')->assertOk()->assertSee('VBC team login')->assertDontSee('New here?');
        $this->get('/team/register')->assertNotFound();
    }

    public function test_a_guest_in_the_admin_panel_logs_in_as_team_and_returns_to_the_same_page(): void
    {
        $staff = User::factory()->staff(Permission::Sales)->create();

        $this->get('/admin/orders')->assertRedirect('/team/login');
        $this->post('/team/login', ['email' => $staff->email, 'password' => 'password'])->assertRedirect('/admin/orders');
    }

    public function test_the_designer_page_registers_a_designer(): void
    {
        $this->get('/designer/register')->assertOk()->assertSee('name="role" value="designer"', false);
        $this->get('/register')->assertOk()->assertSee('name="role" value="jeweller"', false);
    }
}
