<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_every_role_has_a_demo_user(): void
    {
        foreach (Role::values() as $role) {
            $this->assertSame(1, User::role($role)->count(), "Missing demo user for {$role}");
        }
    }

    public function test_demo_users_can_login_and_see_dashboard(): void
    {
        foreach (['owner', 'manager', 'waiter', 'kitchen', 'cashier'] as $role) {
            $this->post('/login', ['email' => "{$role}@restaurant.test", 'password' => 'password'])
                ->assertRedirect(route('dashboard', absolute: false));

            $this->get('/dashboard')->assertOk();
            $this->post('/logout');
        }
    }

    public function test_only_owner_can_open_users_page(): void
    {
        $owner = User::where('email', 'owner@restaurant.test')->first();
        $this->actingAs($owner)->get('/admin/users')->assertOk()->assertSee('owner@restaurant.test');

        foreach (['manager', 'waiter', 'kitchen', 'cashier'] as $role) {
            $user = User::where('email', "{$role}@restaurant.test")->first();
            $this->actingAs($user)->get('/admin/users')->assertForbidden();
        }
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::where('email', 'waiter@restaurant.test')->update(['is_active' => false]);

        $this->post('/login', ['email' => 'waiter@restaurant.test', 'password' => 'password']);

        $this->assertGuest();
    }

    public function test_public_registration_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
    }
}
