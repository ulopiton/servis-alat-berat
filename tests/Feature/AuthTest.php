<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_setup_page_returns_404(): void
    {
        $this->get('/setup')->assertNotFound();
        $this->post('/setup', ['username' => 'admin', 'password' => 'password', 'password_confirmation' => 'password'])
            ->assertNotFound();

        $this->assertDatabaseEmpty('users');
    }

    public function test_login_page_only_offers_the_login_form(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee(['name="username"', 'name="password"', 'Ingat saya', 'Masuk'], false)
            ->assertDontSee('Daftar sebagai Admin')
            ->assertDontSee('Lupa');
    }

    public function test_manually_inserted_super_admin_can_log_in_while_the_roles_table_is_empty(): void
    {
        $user = $this->insertUser('super_admin', 'bos', 'rahasia123');
        $this->assertDatabaseEmpty('roles');

        $this->post('/login', ['username' => 'bos', 'password' => 'rahasia123'])
            ->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame(1, DB::table('model_has_roles')->where('id_user', $user->id_user)->count());
        $this->get('/dashboard')->assertOk();
        $this->get('/permission-matrix')->assertOk();
    }

    public function test_admin_can_still_log_in(): void
    {
        $user = $this->userWithRole('admin');

        $this->post('/login', ['username' => 'admin', 'password' => 'password'])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
    }
}
