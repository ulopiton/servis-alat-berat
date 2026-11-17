<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UserCrudTest extends TestCase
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
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by');
            $table->unsignedBigInteger('posted_by');
            $table->timestamps();
        });

        $adminId = DB::table('users')->insertGetId([
            'username' => 'admin',
            'password' => Hash::make('admin-secret'),
            'role' => 'admin',
            'created_by' => 1,
            'updated_by' => 1,
            'posted_by' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_user');

        $this->actingAs(User::query()->findOrFail($adminId));
    }

    public function test_user_can_be_created_updated_and_deleted(): void
    {
        $this->post(route('users.store'), [
            'username' => 'operator',
            'password' => 'secret-123',
            'role' => 'it_support',
        ])->assertRedirect(route('users.index'));

        $user = DB::table('users')->where('username', 'operator')->first();

        $this->assertNotNull($user);
        $this->assertSame('it_support', $user->role);
        $this->assertTrue(Hash::check('secret-123', $user->password));
        $this->assertSame(1, (int) $user->created_by);
        $this->assertSame(1, (int) $user->posted_by);

        $this->get(route('users.create'))->assertOk()->assertSee('Tambah User');
        $this->get(route('users.index'))
            ->assertOk()
            ->assertSee('operator')
            ->assertSee('IT Support')
            ->assertDontSee($user->password);
        $this->get(route('users.edit', $user->id_user))->assertOk()->assertSee('Edit User');

        $this->put(route('users.update', $user->id_user), [
            'username' => 'accounting-user',
            'password' => '',
            'role' => 'accounting',
        ])->assertRedirect(route('users.index'));

        $updated = DB::table('users')->where('id_user', $user->id_user)->first();
        $this->assertSame('accounting-user', $updated->username);
        $this->assertSame('accounting', $updated->role);
        $this->assertSame($user->password, $updated->password);

        $this->put(route('users.update', $user->id_user), [
            'username' => 'accounting-user',
            'password' => 'new-secret-123',
            'role' => 'accounting',
        ])->assertRedirect(route('users.index'));
        $updated = DB::table('users')->where('id_user', $user->id_user)->first();
        $this->assertTrue(Hash::check('new-secret-123', $updated->password));

        $this->delete(route('users.destroy', $user->id_user))
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseMissing('users', ['id_user' => $user->id_user]);
    }

    public function test_user_input_is_validated(): void
    {
        DB::table('users')->insert([
            'username' => 'operator',
            'password' => Hash::make('secret-123'),
            'role' => 'admin',
            'created_by' => 1,
            'updated_by' => 1,
            'posted_by' => 1,
        ]);

        $this->from(route('users.create'))->post(route('users.store'), [
            'username' => 'operator',
            'password' => 'short',
            'role' => 'unknown',
        ])->assertRedirect(route('users.create'))
            ->assertSessionHasErrors(['username', 'password', 'role']);
    }

    public function test_user_index_uses_modals_and_reopens_the_correct_modal_after_validation_errors(): void
    {
        $this->get(route('users.index'))
            ->assertOk()
            ->assertSee('data-modal-open="create-user-modal"', false)
            ->assertSee('<dialog id="create-user-modal"', false)
            ->assertSee('placeholder="Masukkan username"', false)
            ->assertSee('placeholder="Masukkan password"', false)
            ->assertSee('form.reset()', false)
            ->assertSee("dialog.addEventListener('close'", false);

        $this->from(route('users.index'))->post(route('users.store'), [
            'username' => '',
            'password' => 'short',
            'role' => '',
            'editing_user_id' => '',
        ])->assertRedirect(route('users.index'))
            ->assertSessionHasErrors(['username', 'password', 'role']);

        $this->get(route('users.index'))
            ->assertOk()
            ->assertSee('data-auto-open="true"', false);

        $userId = DB::table('users')->insertGetId([
            'username' => 'operator',
            'password' => Hash::make('secret-123'),
            'role' => 'admin',
            'created_by' => 1,
            'updated_by' => 1,
            'posted_by' => 1,
        ], 'id_user');

        $this->from(route('users.index'))->put(route('users.update', $userId), [
            'username' => 'operator',
            'password' => 'short',
            'role' => 'unknown',
            'editing_user_id' => $userId,
        ])->assertRedirect(route('users.index'))
            ->assertSessionHasErrors(['password', 'role']);

        $this->get(route('users.index'))
            ->assertOk()
            ->assertSee('id="edit-user-modal-'.$userId.'"', false)
            ->assertSee('data-original-username="operator"', false)
            ->assertSee('data-validation-error', false)
            ->assertSee('data-auto-open="true"', false);
    }

    public function test_user_with_operational_references_cannot_be_deleted(): void
    {
        $userId = DB::table('users')->insertGetId([
            'username' => 'operator',
            'password' => Hash::make('secret-123'),
            'role' => 'admin',
            'created_by' => 1,
            'updated_by' => 1,
            'posted_by' => 1,
        ], 'id_user');

        Schema::create('service_requests', function (Blueprint $table): void {
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('posted_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
        });
        DB::table('service_requests')->insert(['created_by' => $userId]);

        $this->delete(route('users.destroy', $userId))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id_user' => $userId]);
    }

    public function test_user_who_completed_a_work_order_cannot_be_deleted(): void
    {
        $userId = DB::table('users')->insertGetId([
            'username' => 'completer',
            'password' => Hash::make('secret-123'),
            'role' => 'admin',
            'created_by' => 1,
            'updated_by' => 1,
            'posted_by' => 1,
        ], 'id_user');

        Schema::create('work_orders', function (Blueprint $table): void {
            $table->unsignedBigInteger('completed_by')->nullable();
        });
        DB::table('work_orders')->insert(['completed_by' => $userId]);

        $this->delete(route('users.destroy', $userId))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id_user' => $userId]);
    }
}
