<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AuthTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('users');
        Schema::create('users', function (Blueprint $table): void {
            $table->id('id_user');
            $table->string('username', 20)->unique();
            $table->string('password');
            $table->string('role');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('posted_by')->nullable();
            $table->string('remember_token', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('vehicles', function (Blueprint $table): void {
            $table->id('id_vehicle');
            $table->string('plat_kendaraan');
            $table->string('merek_kendaraan');
            $table->string('nomor_body');
        });

        Schema::create('service_requests', function (Blueprint $table): void {
            $table->string('request_number')->primary();
            $table->unsignedBigInteger('id_vehicle');
            $table->string('department')->nullable();
            $table->string('complaint')->nullable();
            $table->string('servis_request_status');
            $table->string('servis_status');
            $table->text('note');
            $table->unsignedBigInteger('created_by');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

        Schema::create('service_request_items', function (Blueprint $table): void {
            $table->id('id_sri');
            $table->string('request_number');
        });
    }

    public function test_first_admin_can_be_created_and_is_logged_in(): void
    {
        $this->get(route('setup'))
            ->assertOk()
            ->assertSee('Buat Admin Pertama');

        $this->post(route('setup.store'), [
            'username' => 'first-admin',
            'password' => 'secure-pass-123',
            'password_confirmation' => 'secure-pass-123',
        ])->assertRedirect(route('home'));

        $admin = DB::table('users')->where('username', 'first-admin')->first();

        $this->assertNotNull($admin);
        $this->assertSame('admin', $admin->role);
        $this->assertTrue(Hash::check('secure-pass-123', $admin->password));
        $this->assertNull($admin->created_by);
        $this->assertNull($admin->updated_by);
        $this->assertNull($admin->posted_by);
        $this->assertAuthenticatedAs(User::query()->findOrFail($admin->id_user));
        $this->get(route('setup'))->assertRedirect(route('home'));
    }

    public function test_login_redirects_by_role_and_restricts_user_management_to_admin(): void
    {
        $adminId = $this->createUser('admin-user', 'admin-pass-123', 'admin');
        $this->createUser('accounting-user', 'accounting-pass-123', 'accounting');

        $this->post(route('login.store'), [
            'username' => 'accounting-user',
            'password' => 'accounting-pass-123',
        ])->assertRedirect(route('home'));

        $this->get(route('home'))->assertRedirect(route('pengajuan'));
        $this->get(route('pengajuan'))
            ->assertOk()
            ->assertSee('accounting-user')
            ->assertSee('Accounting')
            ->assertDontSee(route('users.index'));
        $this->get(route('users.index'))->assertForbidden();

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->post(route('login.store'), [
            'username' => 'admin-user',
            'password' => 'admin-pass-123',
        ])->assertRedirect(route('home'));

        $this->get(route('home'))->assertRedirect(route('users.index'));
        $this->get(route('users.index'))
            ->assertOk()
            ->assertSee('admin-user')
            ->assertSee('Admin')
            ->assertSee('accounting-user');
        $this->assertAuthenticatedAs(User::query()->findOrFail($adminId));
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        $this->createUser('admin-user', 'admin-pass-123', 'admin');

        $this->from(route('login'))->post(route('login.store'), [
            'username' => 'admin-user',
            'password' => 'wrong-password',
        ])->assertRedirect(route('login'))
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_login_remember_me_persists_a_remember_token(): void
    {
        $userId = $this->createUser('remembered-user', 'remember-pass-123', 'admin');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('name="remember"', false)
            ->assertSee('Ingat saya');

        $this->post(route('login.store'), [
            'username' => 'remembered-user',
            'password' => 'remember-pass-123',
            'remember' => '1',
        ])->assertRedirect(route('home'));

        $this->assertNotEmpty(DB::table('users')->where('id_user', $userId)->value('remember_token'));
        $this->assertAuthenticatedAs(User::query()->findOrFail($userId));
    }

    public function test_it_support_can_access_admin_routes_and_sees_all_application_sections(): void
    {
        $this->createUser('it-support', 'it-support-pass-123', 'it_support');

        $this->post(route('login.store'), [
            'username' => 'it-support',
            'password' => 'it-support-pass-123',
        ])->assertRedirect(route('home'));

        $this->get(route('home'))->assertRedirect(route('users.index'));
        $this->get(route('users.index'))
            ->assertOk()
            ->assertSee('IT Support')
            ->assertSee(route('vehicles.index'))
            ->assertSee(route('items.index'))
            ->assertSee(route('pengajuan'));
    }

    public function test_session_table_migration_creates_database_session_storage(): void
    {
        Schema::dropIfExists('sessions');

        $migration = require database_path('migrations/2026_11_11_000000_create_sessions_table.php');
        $migration->up();

        $this->assertTrue(Schema::hasTable('sessions'));
        $this->assertTrue(Schema::hasColumns('sessions', [
            'id',
            'user_id',
            'ip_address',
            'user_agent',
            'payload',
            'last_activity',
        ]));
    }

    public function test_remember_me_migration_updates_existing_users_table(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('remember_token');
            $table->unsignedBigInteger('created_by')->nullable(false)->change();
            $table->unsignedBigInteger('updated_by')->nullable(false)->change();
            $table->unsignedBigInteger('posted_by')->nullable(false)->change();
        });

        $migration = require database_path('migrations/2026_11_13_131200_add_remember_me_and_nullable_user_audit_fields.php');
        $migration->up();

        $this->assertTrue(Schema::hasColumn('users', 'remember_token'));
        $this->assertTrue(collect(Schema::getColumns('users'))->firstWhere('name', 'created_by')['nullable']);

        $migration->down();

        $this->assertFalse(Schema::hasColumn('users', 'remember_token'));
        $this->assertFalse(collect(Schema::getColumns('users'))->firstWhere('name', 'created_by')['nullable']);
    }

    private function createUser(string $username, string $password, string $role): int
    {
        $userId = DB::table('users')->insertGetId([
            'username' => $username,
            'password' => Hash::make($password),
            'role' => $role,
            'created_by' => 1,
            'updated_by' => 1,
            'posted_by' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_user');

        return $userId;
    }
}
