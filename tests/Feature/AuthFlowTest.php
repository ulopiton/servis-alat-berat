<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    private function makeUser(string $role, string $username): User
    {
        $id = DB::table('users')->insertGetId([
            'username' => $username,
            'password' => Hash::make('secret-password'),
            'role' => $role,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_user');
        $user = User::query()->findOrFail($id);
        $user->syncRoles([$role]);

        return $user;
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_valid_credentials_log_the_user_in_and_wrong_ones_do_not(): void
    {
        $this->makeUser('admin', 'andi');

        $this->post(route('login.store'), ['username' => 'andi', 'password' => 'wrong'])
            ->assertSessionHasErrors('username');
        $this->assertGuest();

        $this->post(route('login.store'), ['username' => 'andi', 'password' => 'secret-password'])
            ->assertRedirect(route('home'));
        $this->assertAuthenticated();
    }

    public function test_login_is_rate_limited(): void
    {
        $this->makeUser('admin', 'andi');

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post(route('login.store'), ['username' => 'andi', 'password' => 'wrong']);
        }

        $this->post(route('login.store'), ['username' => 'andi', 'password' => 'secret-password'])->assertStatus(429);
    }

    public function test_first_run_setup_creates_a_super_admin_with_all_permissions(): void
    {
        $this->get(route('setup'))->assertOk()->assertSee('Super Admin');

        $this->post(route('setup.store'), [
            'username' => 'owner', 'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertRedirect(route('home'));

        $owner = User::query()->where('username', 'owner')->firstOrFail();
        $this->assertSame('super_admin', $owner->role);
        $this->assertTrue($owner->can('roles.manage'));
        $this->assertAuthenticatedAs($owner);
    }

    public function test_accounting_can_view_but_not_manage_users_or_master_data(): void
    {
        $accounting = $this->makeUser('accounting', 'rina');

        $this->actingAs($accounting)->get(route('users.index'))->assertOk();
        $this->actingAs($accounting)->get(route('users.create'))->assertForbidden();
        $this->actingAs($accounting)->post(route('vehicles.store'), [])->assertForbidden();
        $this->actingAs($accounting)->post(route('work_orders.store'), [])->assertForbidden();
        $this->actingAs($accounting)->get(route('approvals.index'))->assertOk();
    }

    public function test_admin_has_no_approval_access_and_cannot_manage_roles(): void
    {
        $admin = $this->makeUser('admin', 'andi');

        $this->actingAs($admin)->get(route('approvals.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('permissions.index'))->assertForbidden();
    }
}
