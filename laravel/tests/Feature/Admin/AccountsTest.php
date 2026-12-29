<?php

namespace Tests\Feature\Admin;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\Activity;
use App\Models\Design;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountsTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $extra = []): array
    {
        return $extra + ['name' => 'Asha', 'email' => 'Asha@Example.com', 'phone' => '98200 12345', 'role' => 'designer'];
    }

    public function test_owner_creates_an_account_and_the_person_chooses_a_password_with_the_link(): void
    {
        $owner = User::factory()->admin()->create();
        $response = $this->actingAs($owner)->post('/admin/users', $this->payload())->assertSessionHasNoErrors();

        $user = User::firstWhere('email', 'asha@example.com');
        $response->assertRedirect("/admin/users/{$user->id}/edit");
        $this->assertSame(Role::Designer, $user->role);
        $this->assertTrue($user->creator->is($owner));

        $link = session('password_link');
        $this->get("/admin/users/{$user->id}/edit")->assertOk()->assertSee($link)->assertSee('https://wa.me/919820012345?text=', false);
        $this->get("/admin/users/{$user->id}/edit")->assertOk()->assertDontSee('/reset-password/');

        $this->post('/logout');
        $this->travel(2)->days();
        $this->get($link)->assertOk()->assertSee('name="invite"', false);
        $reset = ['token' => basename(parse_url($link, PHP_URL_PATH)), 'email' => $user->email, 'password' => 'new-password', 'password_confirmation' => 'new-password'];

        // A team link is not valid as a "forgot password" link, works once, and then the login works.
        $this->post('/reset-password', $reset)->assertSessionHasErrors('email');
        $this->post('/reset-password', $reset + ['invite' => 1])->assertSessionHasNoErrors()->assertRedirect('/designer/login');
        $this->post('/reset-password', $reset + ['invite' => 1])->assertSessionHasErrors('email');
        $this->post('/designer/login', ['email' => $user->email, 'password' => 'new-password'])->assertRedirect('/dashboard');
        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_password_link_expires_after_three_days(): void
    {
        $user = User::factory()->create();
        $this->actingAs(User::factory()->admin()->create())->post("/admin/users/{$user->id}/link");
        $token = basename(parse_url(session('password_link'), PHP_URL_PATH));
        $this->post('/logout');
        $this->travel(73)->hours();

        $this->post('/reset-password', ['invite' => 1, 'token' => $token, 'email' => $user->email, 'password' => 'new-password', 'password_confirmation' => 'new-password'])
            ->assertSessionHasErrors('email');
    }

    public function test_staff_only_reach_the_areas_the_owner_ticked(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post('/admin/users', $this->payload(['role' => 'staff', 'permissions' => ['designs']]))->assertSessionHasNoErrors();

        $staff = User::firstWhere('email', 'asha@example.com');
        $design = Design::factory()->create();
        $this->actingAs($staff);

        $this->get('/admin/designs')->assertOk()->assertSee($design->title);
        $this->post("/admin/designs/{$design->id}/approve")->assertRedirect();
        $this->get('/admin/categories')->assertOk();
        foreach (['boxes', 'enquiries', 'catalogues', 'trending', 'reviews', 'users', 'features', 'outbox', 'activity'] as $page) {
            $this->get("/admin/{$page}")->assertForbidden();
        }
        $this->get('/dashboard')->assertSee('Designs')->assertDontSee('Activity log')->assertDontSee('Enquiries');
    }

    public function test_staff_with_people_manage_customers_and_designers_but_never_the_team(): void
    {
        $staff = User::factory()->staff(Permission::People)->create();
        $owner = User::factory()->admin()->create();
        $customer = User::factory()->jeweller()->create();
        $this->actingAs($staff);

        $this->get('/admin/users?group=designers')->assertOk();
        $this->get('/admin/users?group=team')->assertForbidden();
        $this->post('/admin/users', $this->payload(['role' => 'admin']))->assertSessionHasErrors('role');
        $this->put("/admin/users/{$customer->id}", $this->payload(['role' => 'staff', 'permissions' => ['people']]))->assertSessionHasErrors('role');
        $this->put("/admin/users/{$customer->id}", $this->payload(['role' => 'jeweller']))->assertSessionHasNoErrors();

        foreach ([$owner, $staff] as $member) {
            $this->get("/admin/users/{$member->id}/edit")->assertForbidden();
            $this->post("/admin/users/{$member->id}/link")->assertForbidden();
            $this->put("/admin/users/{$member->id}", $this->payload())->assertForbidden();
            $this->put("/admin/users/{$member->id}/status", ['status' => 'suspended'])->assertForbidden();
        }
    }

    public function test_suspended_account_is_logged_out_and_can_come_back(): void
    {
        $owner = User::factory()->admin()->create();
        $user = User::factory()->jeweller()->create();

        $this->actingAs($owner)->put("/admin/users/{$user->id}/status", ['status' => 'suspended', 'note' => 'Shared password']);
        $this->assertDatabaseHas('activities', ['user_id' => $owner->id, 'subject_type' => 'user', 'subject_id' => $user->id, 'note' => 'Shared password']);

        $this->actingAs($user->fresh())->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($owner)->put("/admin/users/{$user->id}/status", ['status' => 'active']);
        $this->post('/logout');
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/dashboard');
    }

    public function test_owner_cannot_suspend_themselves_or_change_their_own_kind_of_account(): void
    {
        $owner = User::factory()->admin()->create();
        $this->actingAs($owner);

        $this->put("/admin/users/{$owner->id}/status", ['status' => 'suspended'])->assertForbidden();
        $this->put("/admin/users/{$owner->id}", $this->payload(['role' => 'jeweller']))->assertSessionHasErrors('role');
        $this->delete('/profile', ['password' => 'password'])->assertSessionHasErrorsIn('userDeletion', 'password');
        $this->assertTrue($owner->fresh()->isAdmin());
    }

    public function test_designer_with_designs_gets_a_message_instead_of_an_error_when_deleting_the_account(): void
    {
        $design = Design::factory()->create();

        $this->actingAs($design->designer)->delete('/profile', ['password' => 'password'])->assertSessionHasErrorsIn('userDeletion', 'password');
        $this->assertModelExists($design->designer);
    }

    public function test_leaving_the_team_removes_the_areas(): void
    {
        $staff = User::factory()->staff(Permission::Boxes)->create();
        $this->actingAs(User::factory()->admin()->create())
            ->put("/admin/users/{$staff->id}", $this->payload(['role' => 'jeweller', 'permissions' => ['boxes'], 'note' => 'Left the team']))->assertSessionHasNoErrors();

        $this->assertNull($staff->fresh()->permissions);
        $this->assertFalse($staff->fresh()->hasPermission(Permission::Boxes));
        $this->assertSame('Left the team', Activity::latest('id')->first()->note);
    }

    public function test_registration_and_profile_cannot_set_protected_fields(): void
    {
        $this->post('/register', ['name' => 'X', 'email' => 'x@example.com', 'password' => 'password', 'password_confirmation' => 'password', 'permissions' => ['boxes'], 'status' => 'suspended']);
        $user = User::sole();
        $this->patch('/profile', ['name' => 'X', 'email' => 'x@example.com', 'role' => 'admin', 'permissions' => ['boxes']]);

        $this->assertSame(Role::Jeweller, $user->fresh()->role);
        $this->assertNull($user->fresh()->permissions);
        $this->assertFalse($user->fresh()->isSuspended());
    }
}
